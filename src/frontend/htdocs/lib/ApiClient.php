<?php

declare(strict_types=1);

namespace Frontend;

/**
 * API client phía máy chủ. Website không bao giờ kết nối PostgreSQL trực tiếp.
 */
final class ApiClient
{
    private readonly string $baseUrl;
    private readonly int $timeoutSeconds;
    private readonly ?string $configurationError;

    public function __construct(string $baseUrl, int $timeoutSeconds = 75, ?string $configurationError = null)
    {
        $this->baseUrl = rtrim(trim($baseUrl), '/');
        $this->timeoutSeconds = max(1, $timeoutSeconds);
        $this->configurationError = $configurationError
            ?? ApiConfig::validationError($this->baseUrl, (string) (getenv('APP_ENV') ?: 'production'));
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
     * @param array<string, mixed> $body
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function put(string $path, array $body = [], ?string $token = null): array
    {
        return $this->request('PUT', $path, $body, $token);
    }

    /**
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function delete(string $path, ?string $token = null): array
    {
        return $this->request('DELETE', $path, null, $token);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, scalar|null> $query
     * @return array{ok: bool, status: int, data: mixed, meta: mixed, error: array<string, mixed>|null, body: array<string, mixed>|null}
     */
    public function request(string $method, string $path, ?array $body = null, ?string $token = null, array $query = []): array
    {
        if ($this->configurationError !== null) {
            return $this->failure('API_CONFIGURATION_ERROR', $this->configurationError);
        }

        $method = strtoupper($method);
        if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $this->failure('API_INVALID_METHOD', 'Phương thức HTTP này chưa được hỗ trợ.');
        }

        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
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
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeoutSeconds),
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
        ];
        if ($body !== null) {
            try {
                $options[CURLOPT_POSTFIELDS] = json_encode(
                    $body,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
                );
            } catch (\JsonException) {
                return $this->failure('API_REQUEST_ENCODING_ERROR', 'Không thể mã hóa dữ liệu gửi tới API.');
            }
        }
        curl_setopt_array($curl, $options);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        $curlErrorNumber = curl_errno($curl);
        curl_close($curl);

        if ($raw === false) {
            if ($curlErrorNumber === CURLE_OPERATION_TIMEDOUT) {
                return $this->failure('API_TIMEOUT', 'API Render chưa phản hồi trong thời gian chờ. Hãy thử tải lại sau.');
            }
            if (in_array($curlErrorNumber, [CURLE_SSL_CONNECT_ERROR, CURLE_SSL_CACERT], true)) {
                return $this->failure('API_TLS_ERROR', 'Không xác minh được kết nối HTTPS tới API. Kiểm tra chứng thư TLS của máy chủ.');
            }

            return $this->failure('API_UNAVAILABLE', 'Không thể kết nối tới API Render. Kiểm tra kết nối mạng hoặc trạng thái dịch vụ.');
        }

        if ($status >= 300 && $status < 400) {
            return $this->failure(
                'API_REDIRECT',
                'API đã chuyển hướng thay vì trả JSON (HTTP ' . $status . '). Kiểm tra API_BASE_URL và cấu hình HTTPS.',
                $status
            );
        }

        if ($status === 204 && trim((string) $raw) === '') {
            return [
                'ok' => true,
                'status' => $status,
                'data' => null,
                'meta' => null,
                'error' => null,
                'body' => null,
            ];
        }

        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));
        if ($mediaType !== 'application/json' && !str_ends_with($mediaType, '+json')) {
            $message = $mediaType === 'text/html'
                ? 'API trả về HTML thay vì JSON (HTTP ' . $status . '). Backend có thể gặp lỗi khi khởi động; kiểm tra nhật ký Render.'
                : 'API không trả Content-Type JSON hợp lệ (HTTP ' . $status . '). Kiểm tra URL và cấu hình dịch vụ Render.';
            return $this->failure('API_INVALID_CONTENT_TYPE', $message, $status);
        }

        try {
            $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->failure(
                'API_INVALID_JSON',
                'API trả JSON không hợp lệ (HTTP ' . $status . '). Kiểm tra nhật ký dịch vụ Render.',
                $status
            );
        }

        if (!is_array($decoded)) {
            return $this->failure(
                'API_UNEXPECTED_RESPONSE',
                'JSON từ API không đúng cấu trúc hợp đồng (HTTP ' . $status . ').',
                $status
            );
        }

        $hasData = array_key_exists('data', $decoded);
        $apiError = $decoded['error'] ?? null;
        if (!$hasData && !is_array($apiError)) {
            return $this->failure(
                'API_UNEXPECTED_RESPONSE',
                'JSON từ API không có trường data hoặc error theo hợp đồng.',
                $status
            );
        }

        if (is_array($apiError)) {
            return [
                'ok' => false,
                'status' => $status,
                'data' => null,
                'meta' => $decoded['meta'] ?? null,
                'error' => $apiError,
                'body' => $decoded,
            ];
        }

        if ($status < 200 || $status >= 300) {
            return $this->failure(
                'API_HTTP_ERROR',
                'API trả về HTTP ' . $status . ' nhưng không có thông tin lỗi theo hợp đồng.',
                $status
            );
        }

        return [
            'ok' => true,
            'status' => $status,
            'data' => $decoded['data'],
            'meta' => $decoded['meta'] ?? null,
            'error' => null,
            'body' => $decoded,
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
