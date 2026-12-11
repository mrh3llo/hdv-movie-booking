<?php

declare(strict_types=1);

namespace App\Services\Mail;

use RuntimeException;

final class NoopMailer implements Mailer
{
    public function send(string $to, string $subject, string $html, string $text): void
    {
        // Không làm gì: dùng khi tắt gửi email có chủ đích.
    }
}
