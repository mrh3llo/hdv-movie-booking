<?php

declare(strict_types=1);

namespace App\Services\Mail;

use RuntimeException;

/**
 * Hộp thư cục bộ cho phát triển: ghi .eml vào thư mục ngoài docroot.
 * Chỉ dùng ở local/test; không dùng ở production.
 */
final class FileMailer implements Mailer
{
    public function __construct(private readonly string $directory)
    {
    }

    public function send(string $to, string $subject, string $html, string $text): void
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Không tạo được thư mục outbox email.');
        }

        $safeSubject = str_replace(["\r", "\n"], ' ', $subject);
        $message = "To: {$to}\r\n"
            . "Subject: {$safeSubject}\r\n"
            . "Date: " . date(DATE_RFC2822) . "\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/alternative; boundary=\"cinema-boundary\"\r\n\r\n"
            . "--cinema-boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n{$text}\r\n"
            . "--cinema-boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n{$html}\r\n"
            . "--cinema-boundary--\r\n";

        $name = sprintf('%s-%s.eml', date('Ymd-His'), bin2hex(random_bytes(4)));
        if (file_put_contents($this->directory . DIRECTORY_SEPARATOR . $name, $message) === false) {
            throw new RuntimeException('Không ghi được email vào outbox cục bộ.');
        }
    }
}
