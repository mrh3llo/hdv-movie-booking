<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Support\Logger;
use RuntimeException;

final class MailerFactory
{
    /**
     * @param array<string, mixed> $config
     */
    public static function create(array $config, Logger $logger): Mailer
    {
        $mail = $config['mail'];
        $environment = (string) ($config['app']['env'] ?? 'local');
        $provider = strtolower((string) ($mail['provider'] ?? 'log'));

        if ($environment === 'production' && $provider !== 'gmail') {
            throw new RuntimeException('Production yêu cầu provider Gmail đã được kiểm chứng.');
        }

        return match ($provider) {
            'log' => new LogMailer($logger),
            'noop' => new NoopMailer(),
            'file' => $environment === 'production'
                ? throw new RuntimeException('MAIL_PROVIDER=file không được dùng ở production.')
                : new FileMailer((string) $mail['outbox_dir']),
            'fake' => $environment === 'test'
                ? new FakeMailer()
                : throw new RuntimeException('MAIL_PROVIDER=fake chỉ dùng trong môi trường test.'),
            'gmail' => self::gmail($mail),
            default => throw new RuntimeException('MAIL_PROVIDER không được hỗ trợ: ' . $provider),
        };
    }

    /**
     * @param array<string, mixed> $mail
     */
    private static function gmail(array $mail): GmailMailer
    {
        $sender = (string) ($mail['from_address'] ?? '');
        if (filter_var($sender, FILTER_VALIDATE_EMAIL) === false || str_ends_with(strtolower($sender), '.iam.gserviceaccount.com')) {
            throw new RuntimeException('MAIL_FROM_ADDRESS phải là hộp thư Gmail/Workspace đã cấp quyền OAuth, không phải service account.');
        }
        $required = [
            'google_client_id' => 'GOOGLE_CLIENT_ID',
            'google_client_secret' => 'GOOGLE_CLIENT_SECRET',
            'google_refresh_token' => 'GOOGLE_REFRESH_TOKEN',
            'from_address' => 'MAIL_FROM_ADDRESS',
        ];

        foreach ($required as $key => $name) {
            if (trim((string) ($mail[$key] ?? '')) === '') {
                throw new RuntimeException('Gmail chưa được cấu hình đầy đủ: thiếu ' . $name . '.');
            }
        }

        return new GmailMailer(
            (string) $mail['google_client_id'],
            (string) $mail['google_client_secret'],
            (string) $mail['google_refresh_token'],
            (string) $mail['from_address'],
            (string) ($mail['from_name'] ?? 'Cinema Booking')
        );
    }
}
