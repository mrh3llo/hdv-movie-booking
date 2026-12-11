<?php

declare(strict_types=1);

namespace App\Services\Mail;

use RuntimeException;

/**
 * Gửi email qua Gmail API bằng OAuth 2.0 (scope gmail.send).
 * Không dùng thư viện ngoài; không ghi token hay nội dung thư vào log.
 */
final class GmailMailer implements Mailer
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const SEND_URL = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $refreshToken,
        private readonly string $fromAddress,
        private readonly string $fromName,
        private readonly ?\Closure $transport = null
    ) {
    }

    public function send(string $to, string $subject, string $html, string $text): void
    {
        $accessToken = $this->accessToken();
        $raw = self::base64Url($this->mime($to, $subject, $html, $text));

        $payload = json_encode(['raw' => $raw], JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new RuntimeException('Không mã hóa được nội dung email.');
        }

        [$status, $response] = $this->request(self::SEND_URL, [
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Gmail API trả HTTP ' . $status . ' khi gửi email.');
        }
        $decoded = json_decode($response, true);
        if (!is_array($decoded) || !is_string($decoded['id'] ?? null)) {
            throw new RuntimeException('Gmail API thiếu mã thư đã gửi.');
        }
    }

    private function accessToken(): string
    {
        [$status, $response] = $this->request(self::TOKEN_URL, [
            CURLOPT_POSTFIELDS => http_build_query([
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        if ($status !== 200) {
            throw new RuntimeException('Không lấy được access token Gmail (HTTP ' . $status . ').');
        }

        $decoded = json_decode((string) $response, true);
        $token = is_array($decoded) ? ($decoded['access_token'] ?? null) : null;
        if (!is_string($token) || $token === '') {
            throw new RuntimeException('Phản hồi OAuth Gmail thiếu access token.');
        }

        return $token;
    }

    private function request(string $url, array $options): array
    {
        if ($this->transport !== null) {
            return ($this->transport)($url, $options);
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('Không khởi tạo được yêu cầu Gmail.');
        }
        curl_setopt_array($curl, $options + [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $errorNumber = curl_errno($curl);
        curl_close($curl);
        if ($response === false) {
            throw new RuntimeException('Không kết nối được Gmail (cURL ' . $errorNumber . ').');
        }
        return [$status, $response];
    }

    private function mime(string $to, string $subject, string $html, string $text): string
    {
        $cleanTo = self::headerValue($to);
        $cleanSubject = mb_encode_mimeheader(self::headerValue($subject), 'UTF-8', 'B');
        $cleanName = self::headerValue($this->fromName);
        $cleanFrom = self::headerValue($this->fromAddress);

        return "To: {$cleanTo}\r\n"
            . "From: \"{$cleanName}\" <{$cleanFrom}>\r\n"
            . "Subject: {$cleanSubject}\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: multipart/alternative; boundary=\"cinema-alt\"\r\n\r\n"
            . "--cinema-alt\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text), 76, "\r\n")
            . "--cinema-alt\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html), 76, "\r\n")
            . "--cinema-alt--\r\n";
    }

    private static function headerValue(string $value): string
    {
        return trim(str_replace(["\r", "\n"], ' ', $value));
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
