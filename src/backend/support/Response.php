<?php

declare(strict_types=1);

namespace App\Support;

final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly mixed $payload,
        public readonly array $headers = []
    ) {
    }

    /**
     * @param array<string, mixed>|null $meta
     * @param array<string, string> $headers
     */
    public static function data(mixed $data, int $status = 200, ?array $meta = null, array $headers = []): self
    {
        $payload = ['data' => $data];
        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return new self($status, $payload, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function error(
        int $status,
        string $code,
        string $message,
        mixed $details = null,
        array $headers = []
    ): self {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== null) {
            $error['details'] = $details;
        }

        return new self($status, ['error' => $error], $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function noContent(array $headers = []): self
    {
        return new self(204, null, $headers);
    }

    public function withHeader(string $name, string $value): self
    {
        $headers = $this->headers;
        $headers[$name] = $value;

        return new self($this->status, $this->payload, $headers);
    }

    /**
     * @param array<string, string> $headers
     */
    public function withHeaders(array $headers): self
    {
        return new self($this->status, $this->payload, array_merge($this->headers, $headers));
    }

    public function send(bool $headOnly = false): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        if ($headOnly || $this->payload === null) {
            return;
        }

        $json = json_encode(
            $this->payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        if ($json === false) {
            http_response_code(500);
            echo '{"error":{"code":"INTERNAL_ERROR","message":"Không thể mã hóa phản hồi."}}';

            return;
        }

        echo $json;
    }
}
