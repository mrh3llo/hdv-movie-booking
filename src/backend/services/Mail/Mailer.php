<?php

declare(strict_types=1);

namespace App\Services\Mail;

interface Mailer
{
    public function send(string $to, string $subject, string $html, string $text): void;
}
