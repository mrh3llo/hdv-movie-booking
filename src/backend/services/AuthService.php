<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Mail\Mailer;
use App\Support\ApiException;
use App\Support\Logger;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use PDOException;
use Throwable;

/**
 * Xác thực, xác minh email, khôi phục mật khẩu, hồ sơ và quản trị tài khoản.
 *
 * Token gửi cho người dùng là chuỗi ngẫu nhiên; database chỉ lưu SHA-256.
 * Không trả hoặc ghi log token thô.
 */
final class AuthService
{
    private const DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private const USER_COLUMNS = 'id, email, password_hash, full_name, phone, role, status, email_verified_at, created_at, cinema_id';

    /** @var array<string, mixed> */
    private readonly array $auth;

    /** @var array<string, mixed> */
    private readonly array $mailConfig;

    private readonly DateTimeZone $timezone;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $config,
        private readonly Mailer $mailer,
        private readonly Logger $logger
    ) {
        $this->auth = $config['auth'];
        $this->mailConfig = $config['mail'];
        $this->timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function register(array $input, string $ip): array
    {
        $this->rejectFields($input, array_values(array_diff(array_keys($input), ['fullName', 'email', 'password', 'phone'])));
        $data = $this->validateRegistration($input);

        $this->hitRateLimit('register', $ip, 20, 60);
        $this->assertEmailAvailable($data['email']);

        $result = $this->transaction(function () use ($data): array {
            $statement = $this->pdo->prepare(
                'INSERT INTO users (email, password_hash, full_name, phone, role, status)
                 VALUES (:email, :password_hash, :full_name, :phone, \'CUSTOMER\', \'ACTIVE\')
                 RETURNING id'
            );
            try {
                $statement->execute([
                    'email' => $data['email'],
                    'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                    'full_name' => $data['fullName'],
                    'phone' => $data['phone'],
                ]);
            } catch (PDOException $exception) {
                if (($exception->getCode() ?? '') === '23505') {
                    throw new ApiException(409, 'EMAIL_EXISTS', 'Email này đã được sử dụng.');
                }
                throw $exception;
            }
            $id = $statement->fetchColumn();
            $statement->closeCursor();

            return ['id' => (string) $id, 'token' => $this->issueVerificationToken((string) $id, $data['email'])];
        });

        $this->sendVerificationEmail($data['email'], $result['token'], false);
        $this->audit(null, 'USER_REGISTERED', 'users', $result['id'], ['email' => $data['email']]);

        return $this->userSummaryById($result['id']);
    }

    /**
     * Gửi lại email xác minh. Luôn trả thông báo chung để tránh dò tài khoản.
     *
     * @param array<string, mixed> $input
     */
    public function resendVerification(array $input, string $ip): string
    {
        $email = $this->validateEmail($input['email'] ?? null, 'email');
        $this->hitRateLimit('verify-resend', $email, (int) $this->auth['verification_resends'], (int) $this->auth['verification_window_minutes']);
        $this->hitRateLimit('verify-resend-ip', $ip, 10, (int) $this->auth['verification_window_minutes']);

        $user = $this->findUserByEmail($email);
        if ($user !== null && $user['status'] === 'ACTIVE' && $user['email_verified_at'] === null) {
            $token = $this->transaction(function () use ($user, $email): string {
                return $this->issueVerificationToken((string) $user['id'], $email);
            });
            $this->sendVerificationEmail($email, $token, false);
        }

        return 'Nếu email cần xác minh, hướng dẫn đã được gửi.';
    }

    /**
     * @return array{emailVerified: bool, email: string}
     */
    public function verifyEmail(string $token): array
    {
        $row = $this->transaction(function () use ($token): array {
            $row = $this->findVerificationToken($token);
            $user = $this->findUserById((string) $row['user_id']);
            if ($user === null || $user['status'] !== 'ACTIVE') {
                throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết xác minh không hợp lệ hoặc đã hết hạn.');
            }

            $newEmail = (string) $row['email'];
            $emailChanged = mb_strtolower($user['email']) !== mb_strtolower($newEmail);

            if ($emailChanged) {
                $this->assertEmailAvailable($newEmail, (string) $user['id']);
                $update = $this->pdo->prepare(
                    'UPDATE users SET email = :email, email_verified_at = now(), updated_at = now() WHERE id = :id'
                );
                try {
                    $update->execute(['email' => $newEmail, 'id' => $user['id']]);
                } catch (PDOException $exception) {
                    if (($exception->getCode() ?? '') === '23505') {
                        throw new ApiException(409, 'EMAIL_EXISTS', 'Email này đã được sử dụng.');
                    }
                    throw $exception;
                }
                $emailChanged = true;
            } else {
                $this->pdo->prepare('UPDATE users SET email_verified_at = COALESCE(email_verified_at, now()), updated_at = now() WHERE id = :id')
                    ->execute(['id' => $user['id']]);
            }

            $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE id = :id')
                ->execute(['id' => $row['id']]);
            $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :user_id AND used_at IS NULL')
                ->execute(['user_id' => $user['id']]);

            if ($emailChanged) {
                $this->revokeAllTokens((string) $user['id']);
                $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')
                    ->execute(['id' => $user['id']]);
            }
            return $row;
        });

        return ['emailVerified' => true, 'email' => (string) $row['email']];
    }

    /**
     * @return array{token: string, expiresAt: string, user: array<string, mixed>}
     */
    public function login(string $email, string $password, string $ip): array
    {
        $email = $this->validateEmail($email, 'email');
        if ($password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new ApiException(401, 'INVALID_CREDENTIALS', 'Email hoặc mật khẩu không đúng.');
        }

        $this->hitRateLimit('login-email', $email, (int) $this->auth['login_attempts'], (int) $this->auth['login_window_minutes']);
        $this->hitRateLimit('login-ip', $ip, (int) $this->auth['login_attempts'] * 3, (int) $this->auth['login_window_minutes']);

        $user = $this->findUserByEmail($email);
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || $user === null) {
            throw new ApiException(401, 'INVALID_CREDENTIALS', 'Email hoặc mật khẩu không đúng.');
        }

        if ($user['status'] !== 'ACTIVE') {
            throw new ApiException(403, 'ACCOUNT_LOCKED', 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
        }
        if ($user['email_verified_at'] === null) {
            throw new ApiException(403, 'EMAIL_NOT_VERIFIED', 'Tài khoản chưa xác minh email. Vui lòng kiểm tra hộp thư.');
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
                ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);
        }

        $token = self::randomToken();
        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->modify('+' . max(1, (int) $this->auth['token_ttl_minutes']) . ' minutes');

        $this->pdo->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
        )->execute([
            'user_id' => $user['id'],
            'token_hash' => self::hashToken($token),
            'expires_at' => $expiresAt->format('Y-m-d H:i:sP'),
        ]);

        return [
            'token' => $token,
            'expiresAt' => $this->iso($expiresAt),
            'user' => $this->userSummary($user),
        ];
    }

    public function logout(string $tokenHash): void
    {
        $this->pdo->prepare('UPDATE auth_tokens SET revoked_at = now() WHERE token_hash = :hash AND revoked_at IS NULL')
            ->execute(['hash' => $tokenHash]);
    }

    /**
     * @return array{user: array<string, mixed>, tokenHash: string}|null
     */
    public function authenticate(string $rawToken): ?array
    {
        if (strlen($rawToken) < 20 || strlen($rawToken) > 200) {
            return null;
        }

        $hash = self::hashToken($rawToken);
        $statement = $this->pdo->prepare(
            'SELECT u.' . str_replace(', ', ', u.', self::USER_COLUMNS) . ', t.id AS token_id
             FROM auth_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :hash
               AND t.revoked_at IS NULL
               AND t.expires_at > now()
             LIMIT 1'
        );
        $statement->execute(['hash' => $hash]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        if (!is_array($row) || $row['status'] !== 'ACTIVE') {
            return null;
        }

        $this->pdo->prepare('UPDATE auth_tokens SET last_used_at = now() WHERE id = :id')
            ->execute(['id' => $row['token_id']]);

        return ['user' => $row, 'tokenHash' => $hash];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function requestPasswordReset(array $input, string $ip): string
    {
        $email = $this->validateEmail($input['email'] ?? null, 'email');
        $this->hitRateLimit('reset-request', $email, (int) $this->auth['reset_requests'], (int) $this->auth['reset_window_minutes']);
        $this->hitRateLimit('reset-request-ip', $ip, 10, (int) $this->auth['reset_window_minutes']);

        $user = $this->findUserByEmail($email);
        if ($user !== null && $user['status'] === 'ACTIVE') {
            $token = $this->transaction(function () use ($user): string {
                $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE user_id = :user_id AND used_at IS NULL')
                    ->execute(['user_id' => $user['id']]);

                $raw = self::randomToken();
                $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
                    ->modify('+' . max(1, (int) $this->auth['reset_ttl_minutes']) . ' minutes');

                $this->pdo->prepare(
                    'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)'
                )->execute([
                    'user_id' => $user['id'],
                    'token_hash' => self::hashToken($raw),
                    'expires_at' => $expiresAt->format('Y-m-d H:i:sP'),
                ]);

                return $raw;
            });

            $this->sendPasswordResetEmail((string) $user['email'], $token);
        }

        return 'Nếu email tồn tại, hướng dẫn đặt lại mật khẩu đã được gửi.';
    }

    public function resetPassword(string $token, string $newPassword): void
    {
        $password = $this->validatePassword($newPassword, 'newPassword');
        $this->transaction(function () use ($token, $password): void {
            $row = $this->findPasswordResetToken($token);
            $user = $this->findUserById((string) $row['user_id']);
            if ($user === null || $user['status'] !== 'ACTIVE') {
                throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            }

            $this->pdo->prepare('UPDATE users SET password_hash = :hash, email_verified_at = COALESCE(email_verified_at, now()), updated_at = now() WHERE id = :id')
                ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user['id']]);

            $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE user_id = :user_id AND used_at IS NULL')
                ->execute(['user_id' => $user['id']]);
            $this->revokeAllTokens((string) $user['id']);
            $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')
                ->execute(['id' => $user['id']]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function profile(string $userId): array
    {
        return $this->userSummaryById($userId);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{user: array<string, mixed>, emailVerificationSent: bool}
     */
    public function updateProfile(string $userId, array $input): array
    {
        $this->rejectFields($input, array_values(array_diff(array_keys($input), ['fullName', 'phone', 'email'])));

        $user = $this->findUserById($userId);
        if ($user === null) {
            throw ApiException::notFound('Không tìm thấy tài khoản.');
        }

        $changes = [];
        $emailVerificationSent = false;

        if (array_key_exists('fullName', $input)) {
            $changes['full_name'] = $this->validateFullName($input['fullName']);
        }
        if (array_key_exists('phone', $input)) {
            $changes['phone'] = $this->validatePhone($input['phone']);
        }

        $newEmail = array_key_exists('email', $input) ? $this->validateEmail($input['email'], 'email') : null;
        if ($newEmail !== null) {
            $this->assertEmailAvailable($newEmail, $userId);
        }

        if ($changes !== []) {
            $assignments = [];
            $params = ['id' => $userId];
            foreach ($changes as $column => $value) {
                $assignments[] = $column . ' = :' . $column;
                $params[$column] = $value;
            }
            $this->pdo->prepare('UPDATE users SET ' . implode(', ', $assignments) . ', updated_at = now() WHERE id = :id')
                ->execute($params);
        }

        if (array_key_exists('email', $input)) {
            $newEmail = $this->validateEmail($input['email'], 'email');
            if (mb_strtolower($newEmail) !== mb_strtolower((string) $user['email'])) {
                $this->assertEmailAvailable($newEmail, $userId);
                $token = $this->transaction(function () use ($userId, $newEmail): string {
                    $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :user_id AND used_at IS NULL')
                        ->execute(['user_id' => $userId]);

                    return $this->issueVerificationToken($userId, $newEmail);
                });
                $this->sendVerificationEmail($newEmail, $token, true);
                $emailVerificationSent = true;
            }
        }

        if ($changes === [] && !$emailVerificationSent && !array_key_exists('email', $input)) {
            throw ApiException::badRequest('Không có trường hồ sơ hợp lệ để cập nhật.');
        }

        return [
            'user' => $this->userSummaryById($userId),
            'emailVerificationSent' => $emailVerificationSent,
        ];
    }

    public function changePassword(string $userId, string $currentTokenHash, string $currentPassword, string $newPassword): void
    {
        $user = $this->findUserById($userId);
        if ($user === null) {
            throw ApiException::notFound('Không tìm thấy tài khoản.');
        }
        if (!password_verify($currentPassword, (string) $user['password_hash'])) {
            throw new ApiException(422, 'INVALID_PASSWORD', 'Mật khẩu hiện tại không đúng.');
        }

        $password = $this->validatePassword($newPassword, 'newPassword');
        if (password_verify($password, (string) $user['password_hash'])) {
            throw ApiException::badRequest('Mật khẩu mới phải khác mật khẩu hiện tại.');
        }

        $this->transaction(function () use ($userId, $currentTokenHash, $password): void {
            $this->pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = now() WHERE id = :id')
                ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $userId]);

            $this->pdo->prepare(
                'UPDATE auth_tokens SET revoked_at = now()
                 WHERE user_id = :user_id AND revoked_at IS NULL AND token_hash <> :current'
            )->execute(['user_id' => $userId, 'current' => $currentTokenHash]);

            $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')
                ->execute(['id' => $userId]);
            $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')
                ->execute(['id' => $userId]);

            $this->audit($userId, 'PASSWORD_CHANGED', 'users', $userId, []);
        });
    }

    /**
     * @param array<string, mixed> $query
     * @return array{items: list<array<string, mixed>>, meta: array<string, int>}
     */
    public function adminListUsers(array $query): array
    {
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
        $pageSize = filter_var($query['pageSize'] ?? 20, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($page === false || $pageSize === false || isset($query['sort']) && $query['sort'] !== '-createdAt') {
            throw ApiException::badRequest('Phân trang hoặc sắp xếp không hợp lệ.');
        }
        $role = isset($query['role']) && is_string($query['role']) && trim($query['role']) !== '' ? strtoupper(trim($query['role'])) : null;
        $status = isset($query['status']) && is_string($query['status']) && trim($query['status']) !== '' ? strtoupper(trim($query['status'])) : null;
        $q = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';

        if ($role !== null && !in_array($role, ['CUSTOMER', 'STAFF', 'ADMIN'], true)) {
            throw ApiException::badRequest('Vai trò lọc không hợp lệ.');
        }
        if ($status !== null && !in_array($status, ['ACTIVE', 'LOCKED'], true)) {
            throw ApiException::badRequest('Trạng thái lọc không hợp lệ.');
        }

        $conditions = [];
        $params = [];
        if ($q !== '') {
            $conditions[] = '(lower(email) LIKE :q1 OR full_name ILIKE :q2 OR phone LIKE :q3)';
            $params['q1'] = '%' . mb_strtolower(mb_substr($q, 0, 100)) . '%';
            $params['q2'] = '%' . mb_substr($q, 0, 100) . '%';
            $params['q3'] = '%' . mb_substr($q, 0, 100) . '%';
        }
        if ($role !== null) {
            $conditions[] = 'role = :role';
            $params['role'] = $role;
        }
        if ($status !== null) {
            $conditions[] = 'status = :status';
            $params['status'] = $status;
        }
        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->pdo->prepare('SELECT count(*) FROM users' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            'SELECT ' . self::USER_COLUMNS . ' FROM users' . $where
            . ' ORDER BY created_at DESC, id LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue(':' . $key, $value);
        }
        $statement->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => array_map(fn (array $row): array => $this->userSummary($row), $rows),
            'meta' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
                'totalPages' => max(1, (int) ceil($total / $pageSize)),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function adminGetUser(string $userId): array
    {
        $user = $this->findUserById($userId);
        if ($user === null) {
            throw ApiException::notFound('Không tìm thấy tài khoản.');
        }

        return $this->userSummary($user);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function adminUpdateUser(string $actorId, string $targetId, array $input): array
    {
        if (!self::validUuid($targetId)) {
            throw ApiException::badRequest('Mã tài khoản không hợp lệ.');
        }
        $allowed = ['status', 'role', 'reason', 'cinemaId'];
        foreach (array_keys($input) as $field) {
            if (!in_array($field, $allowed, true)) {
                throw ApiException::badRequest('Trường không được phép cập nhật: ' . $field . '.');
            }
        }
        if (!array_key_exists('status', $input) && !array_key_exists('role', $input) && !array_key_exists('cinemaId', $input)) {
            throw ApiException::badRequest('Cần cung cấp status hoặc role.');
        }

        return $this->transaction(function () use ($actorId, $targetId, $input): array {
            // Tuần tự hóa kiểm tra quản trị cuối cùng và cập nhật quyền.
            $this->pdo->exec('LOCK TABLE users IN SHARE ROW EXCLUSIVE MODE');
            $actor = $this->findUserById($actorId);
            if ($actor === null || $actor['role'] !== 'ADMIN' || $actor['status'] !== 'ACTIVE') {
                throw ApiException::forbidden();
            }
            $target = $this->findUserById($targetId);
            if ($target === null) {
                throw ApiException::notFound('Không tìm thấy tài khoản.');
            }

            foreach ($input as $field => $value) {
                if (!is_string($value) && !($field === 'cinemaId' && $value === null)) {
                    throw ApiException::badRequest('Kiểu dữ liệu cập nhật không hợp lệ.');
                }
            }
            $newStatus = array_key_exists('status', $input) ? strtoupper((string) $input['status']) : (string) $target['status'];
            $newRole = array_key_exists('role', $input) ? strtoupper((string) $input['role']) : (string) $target['role'];

            if (($input['cinemaId'] ?? null) !== null && $newRole !== 'STAFF') {
                throw ApiException::badRequest('Chỉ nhân viên mới được phân công rạp.');
            }

            if (!in_array($newStatus, ['ACTIVE', 'LOCKED'], true)) {
                throw ApiException::badRequest('Trạng thái tài khoản không hợp lệ.');
            }
            if (!in_array($newRole, ['CUSTOMER', 'STAFF', 'ADMIN'], true)) {
                throw ApiException::badRequest('Vai trò tài khoản không hợp lệ.');
            }
            $cinemaId = $newRole === 'STAFF' ? ($input['cinemaId'] ?? $target['cinema_id']) : null;
            if (array_key_exists('cinemaId', $input) && $input['cinemaId'] === null) {
                $cinemaId = null;
            }
            if ($cinemaId !== null) {
                if ($newRole !== 'STAFF' || !self::validUuid($cinemaId)) {
                    throw ApiException::badRequest('Phân công rạp không hợp lệ.');
                }
                $cinema = $this->pdo->prepare('SELECT 1 FROM cinemas WHERE id = :id AND is_active');
                $cinema->execute(['id' => $cinemaId]);
                if ($cinema->fetchColumn() === false) {
                    throw ApiException::badRequest('Rạp được phân công phải đang hoạt động.');
                }
            }
            if ($actorId === $targetId && ($newRole !== $target['role'] || $newStatus !== $target['status'])) {
                throw new ApiException(422, 'SELF_ADMIN_CHANGE', 'Không thể tự khóa hoặc tự thay đổi quyền quản trị.');
            }

            $losesAdmin = $target['role'] === 'ADMIN'
                && $target['status'] === 'ACTIVE'
                && ($newRole !== 'ADMIN' || $newStatus !== 'ACTIVE');
            if ($losesAdmin) {
                $count = $this->pdo->prepare("SELECT count(*) FROM users WHERE role = 'ADMIN' AND status = 'ACTIVE' AND id <> :id");
                $count->execute(['id' => $targetId]);
                $otherAdmins = (int) $count->fetchColumn();
                if ($otherAdmins === 0) {
                    throw new ApiException(422, 'LAST_ADMIN', 'Không thể khóa hoặc hạ quyền quản trị viên đang hoạt động cuối cùng.');
                }
            }

            $this->pdo->prepare('UPDATE users SET status = :status, role = :role, cinema_id = :cinema, updated_at = now() WHERE id = :id')
                ->execute(['status' => $newStatus, 'role' => $newRole, 'cinema' => $cinemaId, 'id' => $targetId]);

            if ($newStatus === 'LOCKED' || $newRole !== $target['role'] || $cinemaId !== $target['cinema_id']) {
                $this->revokeAllTokens($targetId);
                $this->pdo->prepare('UPDATE password_reset_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')->execute(['id' => $targetId]);
                $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :id AND used_at IS NULL')->execute(['id' => $targetId]);
            }

            $this->audit($actorId, 'USER_ADMIN_UPDATED', 'users', $targetId, [
                'from' => ['status' => $target['status'], 'role' => $target['role']],
                'to' => ['status' => $newStatus, 'role' => $newRole, 'cinemaId' => $cinemaId],
                'reason' => isset($input['reason']) ? mb_substr((string) $input['reason'], 0, 500) : null,
            ]);
            return $this->userSummaryById($targetId);
        });
    }

    // ------------------------------------------------------------------
    // Nội bộ
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $input
     * @return array{fullName: string, email: string, password: string, phone: string|null}
     */
    private function validateRegistration(array $input): array
    {
        return [
            'fullName' => $this->validateFullName($input['fullName'] ?? null),
            'email' => $this->validateEmail($input['email'] ?? null, 'email'),
            'password' => $this->validatePassword($input['password'] ?? null, 'password'),
            'phone' => $this->validatePhone($input['phone'] ?? null),
        ];
    }

    private function validateFullName(mixed $value): string
    {
        $name = is_string($value) ? trim($value) : '';
        if ($name === '' || mb_strlen($name) > 120) {
            throw ApiException::badRequest('Họ tên phải có từ 1 đến 120 ký tự.', [
                ['field' => 'fullName', 'message' => 'Họ tên không hợp lệ.'],
            ]);
        }

        return $name;
    }

    private function validateEmail(mixed $value, string $field): string
    {
        $email = is_string($value) ? mb_strtolower(trim($value)) : '';
        if ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ApiException::badRequest('Email không hợp lệ.', [
                ['field' => $field, 'message' => 'Email không đúng định dạng.'],
            ]);
        }

        return $email;
    }

    private function validatePassword(mixed $value, string $field): string
    {
        $password = is_string($value) ? $value : '';
        $valid = strlen($password) >= 8
            && strlen($password) <= 72
            && !str_contains($password, "\0")
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;

        if (!$valid) {
            throw ApiException::badRequest('Mật khẩu phải từ 8 đến 72 byte UTF-8, có ít nhất một chữ cái và một chữ số.', [
                ['field' => $field, 'message' => 'Mật khẩu không đáp ứng yêu cầu.'],
            ]);
        }

        return $password;
    }

    private function validatePhone(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $phone = is_string($value) ? trim($value) : '';
        if (preg_match('/^[0-9]{9,15}$/', $phone) !== 1) {
            throw ApiException::badRequest('Số điện thoại phải gồm 9 đến 15 chữ số.', [
                ['field' => 'phone', 'message' => 'Số điện thoại không hợp lệ.'],
            ]);
        }

        return $phone;
    }

    /**
     * @param array<string, mixed> $input
     * @param list<string> $fields
     */
    private function rejectFields(array $input, array $fields): void
    {
        $found = array_values(array_intersect(array_keys($input), $fields));
        if ($found !== []) {
            throw ApiException::badRequest('Không được gửi các trường: ' . implode(', ', $found) . '.', array_map(
                static fn (string $field): array => ['field' => $field, 'message' => 'Trường này không được phép thay đổi qua API này.'],
                $found
            ));
        }
    }

    private function assertEmailAvailable(string $email, ?string $exceptUserId = null): void
    {
        $statement = $this->pdo->prepare('SELECT id FROM users WHERE lower(email) = lower(:email) LIMIT 1');
        $statement->execute(['email' => $email]);
        $existing = $statement->fetchColumn();
        $statement->closeCursor();

        if ($existing !== false && ($exceptUserId === null || (string) $existing !== $exceptUserId)) {
            throw new ApiException(409, 'EMAIL_EXISTS', 'Email này đã được sử dụng.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findUserByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare('SELECT ' . self::USER_COLUMNS . ' FROM users WHERE lower(email) = lower(:email) LIMIT 1');
        $statement->execute(['email' => $email]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findUserById(string $id): ?array
    {
        if (!self::validUuid($id)) {
            throw ApiException::badRequest('Mã tài khoản không hợp lệ.');
        }
        $statement = $this->pdo->prepare('SELECT ' . self::USER_COLUMNS . ' FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function userSummaryById(string $id): array
    {
        $user = $this->findUserById($id);
        if ($user === null) {
            throw ApiException::notFound('Không tìm thấy tài khoản.');
        }

        return $this->userSummary($user);
    }

    /**
     * @param array<string, mixed> $user
     * @return array<string, mixed>
     */
    private function userSummary(array $user): array
    {
        return [
            'id' => (string) $user['id'],
            'email' => (string) $user['email'],
            'fullName' => (string) $user['full_name'],
            'phone' => $user['phone'] === null ? null : (string) $user['phone'],
            'role' => (string) $user['role'],
            'membershipTier' => 'STANDARD',
            'cinemaId' => $user['cinema_id'] ?? null,
            'status' => (string) $user['status'],
            'emailVerified' => $user['email_verified_at'] !== null,
            'createdAt' => $this->iso(new DateTimeImmutable((string) $user['created_at'])),
        ];
    }

    private function issueVerificationToken(string $userId, string $email): string
    {
        $this->pdo->prepare('UPDATE email_verification_tokens SET used_at = now() WHERE user_id = :user_id AND used_at IS NULL')
            ->execute(['user_id' => $userId]);

        $raw = self::randomToken();
        $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->modify('+' . max(1, (int) $this->auth['verification_ttl_minutes']) . ' minutes');

        $this->pdo->prepare(
            'INSERT INTO email_verification_tokens (user_id, email, token_hash, expires_at)
             VALUES (:user_id, :email, :token_hash, :expires_at)'
        )->execute([
            'user_id' => $userId,
            'email' => $email,
            'token_hash' => self::hashToken($raw),
            'expires_at' => $expiresAt->format('Y-m-d H:i:sP'),
        ]);

        return $raw;
    }

    /**
     * @return array<string, mixed>
     */
    private function findVerificationToken(string $raw): array
    {
        if (strlen($raw) < 20 || strlen($raw) > 200) {
            throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết xác minh không hợp lệ hoặc đã hết hạn.');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, user_id, email FROM email_verification_tokens
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > now()
             LIMIT 1 FOR UPDATE'
        );
        $statement->execute(['hash' => self::hashToken($raw)]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        if (!is_array($row)) {
            throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết xác minh không hợp lệ hoặc đã hết hạn.');
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function findPasswordResetToken(string $raw): array
    {
        if (strlen($raw) < 20 || strlen($raw) > 200) {
            throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }

        $statement = $this->pdo->prepare(
            'SELECT id, user_id FROM password_reset_tokens
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > now()
             LIMIT 1 FOR UPDATE'
        );
        $statement->execute(['hash' => self::hashToken($raw)]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        $statement->closeCursor();

        if (!is_array($row)) {
            throw new ApiException(422, 'TOKEN_INVALID', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }

        return $row;
    }

    private function revokeAllTokens(string $userId): void
    {
        $this->pdo->prepare('UPDATE auth_tokens SET revoked_at = now() WHERE user_id = :user_id AND revoked_at IS NULL')
            ->execute(['user_id' => $userId]);
    }

    private function sendVerificationEmail(string $email, string $token, bool $isEmailChange): void
    {
        if ($token === '') {
            return;
        }

        $link = (string) $this->config['frontend']['base_url'] . '/verify?token=' . rawurlencode($token);
        $hours = (int) ceil(max(1, (int) $this->auth['verification_ttl_minutes']) / 60);
        $subject = $isEmailChange ? 'Xác minh địa chỉ email mới' : 'Xác minh email đăng ký Cinema Booking';
        $intro = $isEmailChange
            ? 'Bạn yêu cầu đổi địa chỉ email cho tài khoản Cinema Booking.'
            : 'Cảm ơn bạn đã đăng ký tài khoản Cinema Booking.';

        $html = '<p>' . htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Vui lòng bấm liên kết sau để xác minh email:</p>'
            . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Xác minh email</a></p>'
            . '<p>Liên kết hết hạn sau ' . $hours . ' giờ và chỉ dùng được một lần.</p>'
            . '<p>Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email.</p>';
        $text = $intro . "\n\nXác minh email: " . $link . "\nLiên kết hết hạn sau " . $hours . ' giờ và chỉ dùng một lần.';

        $this->deliver($email, $subject, $html, $text, $isEmailChange ? 'EMAIL_CHANGE_VERIFICATION' : 'EMAIL_VERIFICATION');
    }

    private function sendPasswordResetEmail(string $email, string $token): void
    {
        $link = (string) $this->config['frontend']['base_url'] . '/reset-password?token=' . rawurlencode($token);
        $minutes = max(1, (int) $this->auth['reset_ttl_minutes']);
        $subject = 'Đặt lại mật khẩu Cinema Booking';

        $html = '<p>Bạn yêu cầu đặt lại mật khẩu cho tài khoản Cinema Booking.</p>'
            . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Đặt lại mật khẩu</a></p>'
            . '<p>Liên kết hết hạn sau ' . $minutes . ' phút và chỉ dùng được một lần.</p>'
            . '<p>Nếu bạn không thực hiện yêu cầu này, hãy bỏ qua email.</p>';
        $text = "Đặt lại mật khẩu: " . $link . "\nLiên kết hết hạn sau " . $minutes . ' phút và chỉ dùng một lần.';

        $this->deliver($email, $subject, $html, $text, 'PASSWORD_RESET');
    }

    private function deliver(string $email, string $subject, string $html, string $text, string $template): void
    {
        $insert = $this->pdo->prepare(
            'INSERT INTO email_deliveries (template, recipient_email, status, attempts)
             VALUES (:template, :email, \'PENDING\', 0) RETURNING id'
        );
        $insert->execute(['template' => $template, 'email' => $email]);
        $deliveryId = $insert->fetchColumn();
        $insert->closeCursor();

        try {
            $this->mailer->send($email, $subject, $html, $text);
            $this->pdo->prepare(
                'UPDATE email_deliveries SET status = \'SENT\', attempts = attempts + 1, sent_at = now() WHERE id = :id'
            )->execute(['id' => $deliveryId]);
        } catch (Throwable $exception) {
            $this->pdo->prepare(
                'UPDATE email_deliveries SET status = \'FAILED\', attempts = attempts + 1, last_error = :error WHERE id = :id'
            )->execute([
                'id' => $deliveryId,
                'error' => 'Gửi email thất bại; kiểm tra cấu hình provider và thử lại.',
            ]);
            $this->logger->error('mail_delivery_failed', [
                'template' => $template,
                'exception' => $exception::class,
            ]);
        }
    }

    private function hitRateLimit(string $scope, string $identifier, int $max, int $windowMinutes): void
    {
        $windowSeconds = max(60, $windowMinutes * 60);
        $windowStart = (int) (floor(time() / $windowSeconds) * $windowSeconds);
        $runId = $this->config['app']['env'] === 'test' ? (string) ($this->auth['test_run_id'] ?? '') : '';
        if ($this->config['app']['env'] === 'test' && $runId === '') {
            throw new \RuntimeException('Test ghi Main phải có TEST_RUN_ID riêng; không dùng bucket rate limit của người dùng.');
        }
        $bucket = self::rateLimitBucket($scope, $identifier, $runId);

        $statement = $this->pdo->prepare(
            'INSERT INTO rate_limits (bucket, window_start, count, updated_at)
             VALUES (:bucket, to_timestamp(:window_start), 1, now())
             ON CONFLICT (bucket) DO UPDATE SET
                count = CASE WHEN rate_limits.window_start = EXCLUDED.window_start
                             THEN rate_limits.count + 1 ELSE 1 END,
                window_start = EXCLUDED.window_start,
                updated_at = now()
             RETURNING count'
        );
        $statement->execute(['bucket' => $bucket, 'window_start' => $windowStart]);
        $count = (int) $statement->fetchColumn();
        $statement->closeCursor();

        if ($count > max(1, $max)) {
            $retryAfter = max(1, $windowStart + $windowSeconds - time());
            throw new ApiException(
                429,
                'RATE_LIMITED',
                'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau ' . (int) ceil($retryAfter / 60) . ' phút.',
                null,
                ['Retry-After' => (string) $retryAfter]
            );
        }
    }

    /**
     * @param array<string, mixed> $metadata
     */
    private function audit(?string $actorId, string $action, string $entityType, ?string $entityId, array $metadata): void
    {
        $this->pdo->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, metadata)
             VALUES (:actor, :action, :entity_type, :entity_id, :metadata)'
        )->execute([
            'actor' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    private function transaction(callable $callback): mixed
    {
        $owns = !$this->pdo->inTransaction();
        if ($owns) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $callback();
            if ($owns) {
                $this->pdo->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($owns && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function iso(DateTimeImmutable $date): string
    {
        return $date->setTimezone($this->timezone)->format(DATE_ATOM);
    }

    private static function randomToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function rateLimitBucket(string $scope, string $identifier, string $testRunId = ''): string
    {
        if ($testRunId !== '' && preg_match('/^it-[a-f0-9]{24}$/', $testRunId) !== 1) {
            throw new \RuntimeException('TEST_RUN_ID không hợp lệ.');
        }
        return hash('sha256', ($testRunId === '' ? '' : $testRunId . '|') . $scope . '|' . mb_strtolower($identifier));
    }

    private static function validUuid(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id) === 1;
    }

    private static function hashToken(string $raw): string
    {
        return hash('sha256', $raw);
    }
}
