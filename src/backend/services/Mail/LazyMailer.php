<?php

declare(strict_types=1);

namespace App\Services\Mail;

use App\Support\Logger;

/**
 * Chỉ khởi tạo provider email ở lần gửi đầu tiên, để lỗi cấu hình Gmail
 * không làm hỏng các endpoint không liên quan (health, đăng nhập...).
 */
final class LazyMailer implements Mailer
{
    private ?Mailer $inner = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly Logger $logger
    ) {
    }

    public function send(string $to, string $subject, string $html, string $text): void
    {
        $this->inner ??= MailerFactory::create($this->config, $this->logger);
        $this->inner->send($to, $subject, $html, $text);
    }
}
