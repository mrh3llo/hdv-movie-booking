<?php

declare(strict_types=1);

namespace App\Services\Mail;

/**
 * Bắt email trong bộ nhớ cho kiểm thử tự động.
 */
final class FakeMailer implements Mailer
{
    /** @var list<array{to: string, subject: string, html: string, text: string}> */
    private array $messages = [];

    public function send(string $to, string $subject, string $html, string $text): void
    {
        $this->messages[] = [
            'to' => $to,
            'subject' => $subject,
            'html' => $html,
            'text' => $text,
        ];
    }

    /**
     * @return list<array{to: string, subject: string, html: string, text: string}>
     */
    public function messages(): array
    {
        return $this->messages;
    }

    /**
     * @return array{to: string, subject: string, html: string, text: string}|null
     */
    public function last(): ?array
    {
        return $this->messages === [] ? null : $this->messages[count($this->messages) - 1];
    }

    public function clear(): void
    {
        $this->messages = [];
    }
}
