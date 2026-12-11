<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Controllers\AdminUserController;
use App\Controllers\ProfileController;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;
use App\Services\Mail\FakeMailer;
use App\Support\ApiException;
use App\Support\Logger;
use App\Support\Request;
use App\Tests\Support\DatabaseTestCase;

final class AuthWorkflowTest extends DatabaseTestCase
{
    private AuthService $auth;
    private FakeMailer $mail;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mail = new FakeMailer();
        $config = $GLOBALS['test_config'];
        $config['auth']['login_attempts'] = 3;
        $this->auth = new AuthService($this->pdo, $config, $this->mail, new Logger($config['logging']['dir']));
    }

    private function register(bool $verify = true): array
    {
        $email = 'test-' . bin2hex(random_bytes(8)) . '@example.com';
        $user = $this->auth->register(['fullName' => 'Khách thử nghiệm', 'email' => $email, 'password' => 'Test@12345!'], $email);
        if ($verify) {
            $this->auth->verifyEmail($this->mailToken());
        }
        return $user;
    }

    private function mailToken(): string
    {
        preg_match('/token=([a-f0-9]{64})/', $this->mail->last()['text'] ?? '', $match);
        self::assertArrayHasKey(1, $match);
        return $match[1];
    }

    private function expectApi(int $status, string $code, callable $action): void
    {
        try {
            $action();
            self::fail('Yêu cầu phải bị từ chối.');
        } catch (ApiException $error) {
            self::assertSame($status, $error->status);
            self::assertSame($code, $error->errorCode);
        }
    }

    public function testRegistrationDefaultsAndHashStorage(): void
    {
        $user = $this->register(false);
        self::assertSame('CUSTOMER', $user['role']);
        self::assertSame('STANDARD', $user['membershipTier']);
        self::assertFalse($user['emailVerified']);
        self::assertArrayNotHasKey('passwordHash', $user);
        $statement = $this->pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $statement->execute(['id' => $user['id']]);
        self::assertTrue(password_verify('Test@12345!', $statement->fetchColumn()));
        $statement = $this->pdo->prepare('SELECT token_hash FROM email_verification_tokens WHERE user_id = :id');
        $statement->execute(['id' => $user['id']]);
        self::assertSame(hash('sha256', $this->mailToken()), $statement->fetchColumn());
    }

    public function testCaseInsensitiveEmailUniqueness(): void
    {
        $user = $this->register(false);
        $this->expectApi(409, 'EMAIL_EXISTS', fn () => $this->auth->register([
            'fullName' => 'Trùng email', 'email' => strtoupper($user['email']), 'password' => 'Test@12345!',
        ], $this->runId));
    }

    public function testInvalidInputsAndPublicPrivilegeEscalation(): void
    {
        foreach ([['fullName' => ''], ['email' => 'invalid'], ['password' => 'short'], ['phone' => 'abc'], ['role' => 'ADMIN']] as $override) {
            $data = array_merge(['fullName' => 'Khách', 'email' => 'invalid-test@example.com', 'password' => 'Test@12345!'], $override);
            $this->expectApi(400, 'VALIDATION_ERROR', fn () => $this->auth->register($data, 'invalid'));
        }
    }

    public function testVerificationSingleUseAndExpiration(): void
    {
        $user = $this->register(false);
        $token = $this->mailToken();
        self::assertTrue($this->auth->verifyEmail($token)['emailVerified']);
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->verifyEmail($token));
        $user = $this->register(false);
        $token = $this->mailToken();
        $this->pdo->prepare("UPDATE email_verification_tokens SET expires_at = now() - interval '1 minute' WHERE user_id = :id")->execute(['id' => $user['id']]);
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->verifyEmail($token));
    }

    public function testResendInvalidatesPreviousTokenAndIsLimited(): void
    {
        $user = $this->register(false);
        $old = $this->mailToken();
        for ($i = 0; $i < 3; $i++) {
            $this->auth->resendVerification(['email' => $user['email']], $user['email']);
        }
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->verifyEmail($old));
        $this->expectApi(429, 'RATE_LIMITED', fn () => $this->auth->resendVerification(['email' => $user['email']], $user['email']));
    }

    public function testUnverifiedAndDisabledAccountsCannotLogin(): void
    {
        $user = $this->register(false);
        $this->expectApi(403, 'EMAIL_NOT_VERIFIED', fn () => $this->auth->login($user['email'], 'Test@12345!', $user['email']));
        $this->pdo->prepare("UPDATE users SET status = 'LOCKED' WHERE id = :id")->execute(['id' => $user['id']]);
        $this->expectApi(403, 'ACCOUNT_LOCKED', fn () => $this->auth->login($user['email'], 'Test@12345!', $user['email']));
    }

    public function testBearerExpirationRevocationAndLogout(): void
    {
        $user = $this->register();
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $context = $this->auth->authenticate($session['token']);
        self::assertSame($user['id'], $context['user']['id']);
        self::assertSame(hash('sha256', $session['token']), $context['tokenHash']);
        $this->auth->logout($context['tokenHash']);
        self::assertNull($this->auth->authenticate($session['token']));
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $this->pdo->prepare("UPDATE auth_tokens SET expires_at = now() - interval '1 second' WHERE user_id = :id")->execute(['id' => $user['id']]);
        self::assertNull($this->auth->authenticate($session['token']));
    }

    public function testLoginRateLimitAndGenericInvalidCredentials(): void
    {
        $email = 'missing-' . bin2hex(random_bytes(8)) . '@example.com';
        for ($i = 0; $i < 3; $i++) {
            $this->expectApi(401, 'INVALID_CREDENTIALS', fn () => $this->auth->login($email, 'Wrong@123!', $email));
        }
        $this->expectApi(429, 'RATE_LIMITED', fn () => $this->auth->login($email, 'Wrong@123!', $email));
    }

    public function testResetGenericResponseSingleUseAndSessionInvalidation(): void
    {
        $user = $this->register();
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $exists = $this->auth->requestPasswordReset(['email' => $user['email']], $user['email']);
        $token = $this->mailToken();
        $missing = $this->auth->requestPasswordReset(['email' => 'missing-' . bin2hex(random_bytes(5)) . '@example.com'], $this->runId);
        self::assertSame($exists, $missing);
        $this->auth->resetPassword($token, 'Changed@12345!');
        self::assertNull($this->auth->authenticate($session['token']));
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->resetPassword($token, 'Another@12345!'));
        self::assertSame($user['id'], $this->auth->login($user['email'], 'Changed@12345!', $user['email'])['user']['id']);
    }

    public function testExpiredResetAndExcessiveRecoveryRequests(): void
    {
        $user = $this->register();
        $this->auth->requestPasswordReset(['email' => $user['email']], $user['email']);
        $token = $this->mailToken();
        $this->pdo->prepare("UPDATE password_reset_tokens SET expires_at = now() - interval '1 second' WHERE user_id = :id")->execute(['id' => $user['id']]);
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->resetPassword($token, 'Changed@12345!'));
        for ($i = 0; $i < 4; $i++) {
            $this->auth->requestPasswordReset(['email' => $user['email']], $user['email']);
        }
        $this->expectApi(429, 'RATE_LIMITED', fn () => $this->auth->requestPasswordReset(['email' => $user['email']], $user['email']));
    }

    public function testProfileOwnershipAndPrivilegeFields(): void
    {
        $user = $this->register();
        $other = $this->register();
        foreach (['role', 'membershipTier', 'status', 'id', 'cinemaId'] as $field) {
            $this->expectApi(400, 'VALIDATION_ERROR', fn () => $this->auth->updateProfile($user['id'], [$field => $other['id']]));
        }
        $changed = $this->auth->updateProfile($user['id'], ['fullName' => 'Tên mới', 'phone' => '0900000000']);
        self::assertSame('Tên mới', $changed['user']['fullName']);
        self::assertSame('Khách thử nghiệm', $this->auth->profile($other['id'])['fullName']);
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $request = new Request('GET', '/api/v1/me', ['userId' => $other['id']], ['authorization' => 'Bearer ' . $session['token']], '', '127.0.0.1', 'ownership-test');
        $response = (new ProfileController($this->auth))->show($request);
        self::assertSame($user['id'], $response->payload['data']['id']);
    }

    public function testEmailChangeRequiresVerificationAndRevokesSessionsAndOldRecovery(): void
    {
        $user = $this->register();
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $this->auth->requestPasswordReset(['email' => $user['email']], $user['email']);
        $reset = $this->mailToken();
        $email = 'new-' . bin2hex(random_bytes(8)) . '@example.com';
        $result = $this->auth->updateProfile($user['id'], ['email' => $email]);
        self::assertTrue($result['emailVerificationSent']);
        self::assertSame($user['email'], $this->auth->profile($user['id'])['email']);
        $this->auth->verifyEmail($this->mailToken());
        self::assertSame($email, $this->auth->profile($user['id'])['email']);
        self::assertNull($this->auth->authenticate($session['token']));
        $this->expectApi(422, 'TOKEN_INVALID', fn () => $this->auth->resetPassword($reset, 'Changed@12345!'));
    }

    public function testChangePasswordVerifiesCurrentAndRevokesOtherSessions(): void
    {
        $user = $this->register();
        $one = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $two = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $this->expectApi(422, 'INVALID_PASSWORD', fn () => $this->auth->changePassword($user['id'], hash('sha256', $one['token']), 'wrong', 'Changed@123!'));
        $this->auth->changePassword($user['id'], hash('sha256', $one['token']), 'Test@12345!', 'Changed@123!');
        self::assertNotNull($this->auth->authenticate($one['token']));
        self::assertNull($this->auth->authenticate($two['token']));
    }

    public function testRbacGuestCustomerAndStaffCannotListUsers(): void
    {
        $request = new Request('GET', '/api/v1/admin/users', [], [], '', '127.0.0.1', 'rbac-test');
        $controller = new AdminUserController($this->auth);
        $this->expectApi(401, 'UNAUTHENTICATED', fn () => $controller->index($request));
        foreach (['CUSTOMER', 'STAFF'] as $role) {
            $user = $this->register();
            $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id')->execute(['role' => $role, 'id' => $user['id']]);
            $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
            $request = new Request('GET', '/api/v1/admin/users', [], ['authorization' => 'Bearer ' . $session['token']], '', '127.0.0.1', 'rbac-test');
            $this->expectApi(403, 'FORBIDDEN', fn () => $controller->index($request));
        }
    }

    public function testAdminUpdatesAreAuditedAndRevokeTokens(): void
    {
        $admin = $this->register();
        $this->pdo->prepare("UPDATE users SET role = 'ADMIN' WHERE id = :id")->execute(['id' => $admin['id']]);
        $user = $this->register();
        $session = $this->auth->login($user['email'], 'Test@12345!', $user['email']);
        $result = $this->auth->adminUpdateUser($admin['id'], $user['id'], ['status' => 'LOCKED', 'reason' => 'Kiểm thử']);
        self::assertSame('LOCKED', $result['status']);
        self::assertNull($this->auth->authenticate($session['token']));
        $result = $this->auth->adminUpdateUser($admin['id'], $user['id'], ['status' => 'ACTIVE', 'role' => 'STAFF']);
        self::assertSame('STAFF', $result['role']);
        self::assertArrayNotHasKey('password_hash', $result);
        $statement = $this->pdo->prepare("SELECT count(*) FROM audit_logs WHERE actor_user_id = :id AND action = 'USER_ADMIN_UPDATED'");
        $statement->execute(['id' => $admin['id']]);
        self::assertSame(2, (int) $statement->fetchColumn());
        $list = $this->auth->adminListUsers(['q' => $user['email'], 'role' => 'STAFF', 'pageSize' => 1]);
        self::assertCount(1, $list['items']);
        self::assertSame(1, $list['meta']['total']);
        $this->expectApi(422, 'SELF_ADMIN_CHANGE', fn () => $this->auth->adminUpdateUser($admin['id'], $admin['id'], ['role' => 'CUSTOMER']));
    }

    public function testAdminAssignsStaffScopeAndRevokesPreviousToken(): void
    {
        $admin = $this->register();
        $this->pdo->prepare("UPDATE users SET role = 'ADMIN' WHERE id = :id")->execute(['id' => $admin['id']]);
        $staff = $this->register();
        $session = $this->auth->login($staff['email'], 'Test@12345!', $staff['email']);
        $province = $this->insert("INSERT INTO provinces(code,name) VALUES (:code,'Tỉnh test') RETURNING id", ['code' => 'test-' . bin2hex(random_bytes(5))]);
        $cinema = $this->insert("INSERT INTO cinemas(province_id,name,slug,address) VALUES (:province,'Rạp test',:slug,'Địa chỉ test') RETURNING id", ['province' => $province, 'slug' => 'test-' . bin2hex(random_bytes(5))]);
        $this->auth->adminUpdateUser($admin['id'], $staff['id'], ['role' => 'STAFF', 'cinemaId' => $cinema]);
        self::assertNull($this->auth->authenticate($session['token']));
        $newSession = $this->auth->login($staff['email'], 'Test@12345!', $staff['email']);
        $context = $this->auth->authenticate($newSession['token']);
        self::assertSame($cinema, AuthMiddleware::requireCinema($context, $cinema)['user']['cinema_id']);
        $this->expectApi(403, 'FORBIDDEN', fn () => AuthMiddleware::requireCinema($context, Request::uuid()));
    }

    public function testMailFailurePreservesRegistrationAndDoesNotStoreProviderSecrets(): void
    {
        $config = $GLOBALS['test_config'];
        $mailer = new class implements \App\Services\Mail\Mailer {
            public function send(string $to, string $subject, string $html, string $text): void
            {
                throw new \RuntimeException('provider-secret-body-' . $text);
            }
        };
        $auth = new AuthService($this->pdo, $config, $mailer, new Logger($config['logging']['dir']));
        $email = 'failed-mail-' . bin2hex(random_bytes(8)) . '@example.com';
        $user = $auth->register(['fullName' => 'Khách', 'email' => $email, 'password' => 'Test@12345!'], $email);
        self::assertFalse($user['emailVerified']);
        $statement = $this->pdo->prepare('SELECT status,last_error FROM email_deliveries WHERE recipient_email=:email');
        $statement->execute(['email' => $email]);
        $delivery = $statement->fetch();
        self::assertSame('FAILED', $delivery['status']);
        self::assertStringNotContainsString('provider-secret-body', $delivery['last_error']);
        self::assertStringNotContainsString('token=', $delivery['last_error']);
    }
}
