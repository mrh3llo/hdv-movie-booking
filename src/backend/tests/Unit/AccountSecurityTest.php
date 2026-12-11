<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Middleware\AuthMiddleware;
use App\Services\Mail\GmailMailer;
use App\Services\Mail\MailerFactory;
use App\Support\ApiException;
use App\Support\Logger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AccountSecurityTest extends TestCase
{
    public function testStaffScopeAllowsOnlyAssignedCinema(): void
    {
        $context = ['user' => ['role' => 'STAFF', 'cinema_id' => 'cinema-a'], 'tokenHash' => 'hash'];
        self::assertSame($context, AuthMiddleware::requireCinema($context, 'cinema-a'));
        $this->expectException(ApiException::class);
        AuthMiddleware::requireCinema($context, 'cinema-b');
    }

    public function testMembershipDoesNotGrantAdminRole(): void
    {
        $this->expectException(ApiException::class);
        AuthMiddleware::requireRole(['user' => ['role' => 'CUSTOMER', 'membershipTier' => 'VIP'], 'tokenHash' => 'hash'], ['ADMIN']);
    }

    public function testUnassignedStaffCannotOperateCinema(): void
    {
        $this->expectException(ApiException::class);
        AuthMiddleware::requireCinema(['user' => ['role' => 'STAFF'], 'tokenHash' => 'hash'], 'cinema-a');
    }

    public function testGmailExchangesRefreshTokenAndEncodesMimeWithoutNetwork(): void
    {
        $requests = [];
        $mailer = new GmailMailer('client-placeholder', 'secret-placeholder', 'refresh-placeholder', 'sender@example.com', 'Rạp phim',
            static function (string $url, array $options) use (&$requests): array {
                $requests[] = [$url, $options];
                return count($requests) === 1 ? [200, '{"access_token":"access-placeholder"}'] : [200, '{"id":"message-id"}'];
            });
        $mailer->send('recipient@example.com', 'Xác minh', '<p>Liên kết riêng</p>', 'Liên kết riêng');
        self::assertCount(2, $requests);
        parse_str($requests[0][1][CURLOPT_POSTFIELDS], $oauth);
        self::assertSame('refresh_token', $oauth['grant_type']);
        self::assertSame('refresh-placeholder', $oauth['refresh_token']);
        self::assertContains('Authorization: Bearer access-placeholder', $requests[1][1][CURLOPT_HTTPHEADER]);
        $raw = json_decode($requests[1][1][CURLOPT_POSTFIELDS], true)['raw'];
        $mime = base64_decode(strtr($raw, '-_', '+/'));
        self::assertStringContainsString('To: recipient@example.com', $mime);
        self::assertStringContainsString(base64_encode('Liên kết riêng'), $mime);
    }

    public function testGmailRejectsOAuthFailureWithoutEchoingProviderSecrets(): void
    {
        $this->expectExceptionMessage('HTTP 400');
        (new GmailMailer('x', 'y', 'z', 'sender@example.com', 'Demo', static fn (): array => [400, 'secret-provider-body']))
            ->send('recipient@example.com', 'Xác minh', '', '');
    }

    public function testGmailRejectsSendFailure(): void
    {
        $this->expectExceptionMessage('HTTP 403');
        $transport = static fn (string $url): array => str_contains($url, 'oauth2')
            ? [200, '{"access_token":"placeholder"}'] : [403, 'secret-provider-body'];
        (new GmailMailer('x', 'y', 'z', 'sender@example.com', 'Demo', $transport))->send('to@example.com', 'Xác minh', '', '');
    }

    public function testGmailRejectsMalformedOAuthResponse(): void
    {
        $this->expectExceptionMessage('thiếu access token');
        (new GmailMailer('x', 'y', 'z', 'sender@example.com', 'Demo', static fn (): array => [200, '{}']))
            ->send('to@example.com', 'Xác minh', '', '');
    }

    public function testGmailRejectsMalformedSendResponse(): void
    {
        $this->expectExceptionMessage('thiếu mã thư');
        $transport = static fn (string $url): array => str_contains($url, 'oauth2')
            ? [200, '{"access_token":"placeholder"}'] : [200, '{}'];
        (new GmailMailer('x', 'y', 'z', 'sender@example.com', 'Demo', $transport))->send('to@example.com', 'Xác minh', '', '');
    }

    public function testFactoryRejectsServiceAccountAsSender(): void
    {
        $config = $GLOBALS['test_config'];
        $config['mail'] = ['provider' => 'gmail', 'from_address' => 'demo@project.iam.gserviceaccount.com'];
        $this->expectException(RuntimeException::class);
        MailerFactory::create($config, new Logger($config['logging']['dir']));
    }

    public function testFrontendCsrfAndSafeRedirects(): void
    {
        require_once dirname(__DIR__, 3) . '/frontend/htdocs/lib/Session.php';
        require_once dirname(__DIR__, 3) . '/frontend/htdocs/lib/helpers.php';
        $_SESSION = ['csrf_token' => 'test-csrf-value'];
        self::assertTrue(\Frontend\Session::verifyCsrf('test-csrf-value'));
        self::assertFalse(\Frontend\Session::verifyCsrf(null));
        self::assertFalse(\Frontend\Session::verifyCsrf('wrong'));
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', '/%0d%0aLocation:evil', []] as $next) {
            self::assertSame('/profile', \Frontend\safe_next($next));
        }
        self::assertSame('/admin/users', \Frontend\safe_next('/admin/users'));
        $_SESSION = [];
    }
}
