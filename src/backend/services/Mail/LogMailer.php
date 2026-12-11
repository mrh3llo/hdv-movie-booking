<?php

declare(strict_types=1);

namespace App\Services\Mail;

/**
 * Ghi metadata email vào log ứng dụng. Không ghi nội dung, link hay token.
 */
final class LogMailer implements Mailer
{
    public function __construct(private readonly \App\Support\Logger $logger)
    {
    }

    public function send(string $to, string $subject, string $html, string $text): void
    {
        $this->logger->info('mail_sent_log_driver', [
            'to' => self::mask($to),
            'subject' => $subject,
            'bodyBytes' => strlen($html),
        ]);
    }

    private static function mask(string $email): string
    {
        $position = strpos($email, '@');
        if ($position === false || $position < 1) {
            return '***';
        }

        return substr($email, 0, 1) . '***' . substr($email, $position);
    }
}
