<?php

declare(strict_types=1);

namespace Frontend;

/**
 * API client phía máy chủ. Website không bao giờ kết nối PostgreSQL trực tiếp.
 */
final class ApiClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly int $timeoutSeconds = 6
    ) {
    }

    /**
     * @param array<string, scalar|null> $query
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function get(string $path, array $query = [], ?string $token = null): array
    {
        return $this->request('GET', $path, null, $token, $query);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function post(string $path, array $body = [], ?string $token = null): array
    {
        return $this->request('POST', $path, $body, $token);
    }

    /**
     * @param array<string, mixed> $body
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function patch(string $path, array $body = [], ?string $token = null): array
    {
        return $this->request('PATCH', $path, $body, $token);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, scalar|null> $query
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function request(string $method, string $path, ?array $body = null, ?string $token = null, array $query = []): array
    {
        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $curl = curl_init($url);
        if ($curl === false) {
            return $this->failure('API_UNAVAILABLE', 'Không khởi tạo được yêu cầu tới API.');
        }

        $headers = ['Accept: application/json'];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($token !== null && $token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_CONNECTTIMEOUT => min(3, $this->timeoutSeconds),
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($body !== null) {
            $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $options[CURLOPT_POSTFIELDS] = $encoded === false ? '{}' : $encoded;
        }
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        if ($raw === false) {
            return $this->failure('API_UNAVAILABLE', 'Không kết nối được API. ' . $curlError);
        }

        $decoded = trim((string) $raw) === '' ? null : json_decode((string) $raw, true);
        if (trim((string) $raw) !== '' && (!is_array($decoded) || json_last_error() !== JSON_ERROR_NONE)) {
            return $this->failure('API_INVALID_RESPONSE', 'API trả về dữ liệu không hợp lệ.', $status);
        }

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'data' => is_array($decoded) ? ($decoded['data'] ?? null) : null,
            'meta' => is_array($decoded) ? ($decoded['meta'] ?? null) : null,
            'error' => is_array($decoded) && is_array($decoded['error'] ?? null) ? $decoded['error'] : null,
            'body' => is_array($decoded) ? $decoded : null,
        ];
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    private function failure(string $code, string $message, int $status = 0): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'data' => null,
            'meta' => null,
            'error' => ['code' => $code, 'message' => $message],
            'body' => null,
        ];
    }
}
