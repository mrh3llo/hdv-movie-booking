<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Đồng bộ danh mục tỉnh/thành từ provinces.open-api.vn (API v2).
 *
 * Nguyên tắc:
 * - Kiểm tra toàn bộ dữ liệu trước khi ghi; lỗi thì giữ nguyên danh mục cũ.
 * - Upsert theo external_code, giữ id nội bộ và mọi khóa ngoại của cinemas.
 * - Không xóa bản ghi; chỉ ngừng hoạt động bản ghi không còn trong danh mục.
 */
final class ProvinceSyncService
{
    public const EXPECTED_PROVINCES = 34;

    public const API_URL = 'https://provinces.open-api.vn/api/v2/p/';

    /** @var list<string> */
    private const DIVISION_TYPES = [
        'thành phố trung ương',
        'tỉnh',
    ];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array{data: list<array<string, mixed>>, source: string}
     */
    public static function loadFixture(string $path): array
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Không đọc được tệp snapshot tỉnh/thành: ' . basename($path));
        }

        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Snapshot tỉnh/thành không phải JSON hợp lệ.', 0, $exception);
        }

        if (!is_array($decoded) || !isset($decoded['provinces']) || !is_array($decoded['provinces'])) {
            throw new RuntimeException('Snapshot tỉnh/thành thiếu trường "provinces".');
        }

        $source = (string) ($decoded['source'] ?? 'snapshot');
        $fetchedAt = (string) ($decoded['fetchedAt'] ?? '');
        if ($fetchedAt !== '') {
            $source .= ' (snapshot ' . $fetchedAt . ')';
        }

        return ['data' => $decoded['provinces'], 'source' => $source];
    }

    /**
     * @return array{data: list<array<string, mixed>>, source: string}
     */
    public static function fetchFromApi(int $timeoutSeconds = 20, ?callable $transport = null): array
    {
        if ($transport !== null) {
            [$status, $raw] = $transport(self::API_URL, $timeoutSeconds);
        } else {
        $curl = curl_init(self::API_URL);
        if ($curl === false) {
            throw new RuntimeException('Không khởi tạo được yêu cầu tới API tỉnh/thành.');
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => min(8, $timeoutSeconds),
            CURLOPT_TIMEOUT => $timeoutSeconds,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);

        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($raw === false) {
            throw new RuntimeException('Không kết nối được API tỉnh/thành: ' . $error);
        }
        }
        if ($status !== 200) {
            throw new RuntimeException('API tỉnh/thành trả HTTP ' . $status . '.');
        }

        try {
            $decoded = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('API tỉnh/thành trả JSON không hợp lệ.', 0, $exception);
        }
        if (!is_array($decoded) || !array_is_list($decoded)) {
            throw new RuntimeException('API tỉnh/thành trả cấu trúc không đúng.');
        }

        return ['data' => $decoded, 'source' => self::API_URL];
    }

    /**
     * Kiểm tra cấu trúc, mã, tên và tính duy nhất. Trả dữ liệu đã chuẩn hóa.
     *
     * @param list<array<string, mixed>> $records
     * @return list<array{externalCode: string, name: string, divisionType: string, codename: string|null, phoneCode: int|null}>
     */
    public static function validate(array $records): array
    {
        if (!array_is_list($records)) {
            throw new RuntimeException('Danh mục tỉnh/thành phải là danh sách.');
        }
        $total = count($records);
        if ($total !== self::EXPECTED_PROVINCES) {
            throw new RuntimeException(sprintf(
                'Danh mục phải có đúng %d tỉnh/thành, nhận được %d.',
                self::EXPECTED_PROVINCES,
                $total
            ));
        }

        $normalized = [];
        $codes = [];
        $names = [];

        foreach ($records as $index => $record) {
            if (!is_array($record)) {
                throw new RuntimeException('Bản ghi tỉnh/thành thứ ' . ($index + 1) . ' không phải object.');
            }

            $code = $record['code'] ?? null;
            if (is_string($code) && ctype_digit($code)) {
                $code = (int) $code;
            }
            if (!is_int($code) || $code <= 0 || $code > 99) {
                throw new RuntimeException('Mã tỉnh/thành không hợp lệ tại bản ghi ' . ($index + 1) . '.');
            }

            if (!is_string($record['name'] ?? null) || !is_string($record['division_type'] ?? $record['divisionType'] ?? null)
                || !is_string($record['codename'] ?? null)) {
                throw new RuntimeException('Thiếu trường hoặc sai kiểu dữ liệu tỉnh/thành.');
            }
            $name = trim($record['name']);
            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Tên tỉnh/thành không hợp lệ cho mã ' . $code . '.');
            }

            $divisionType = trim((string) ($record['division_type'] ?? $record['divisionType'] ?? ''));
            if ($divisionType === '' || mb_strlen($divisionType) > 80) {
                throw new RuntimeException('Loại đơn vị hành chính không hợp lệ cho mã ' . $code . '.');
            }
            if (!in_array(mb_strtolower($divisionType), self::DIVISION_TYPES, true)) {
                throw new RuntimeException('Loại đơn vị hành chính không được hỗ trợ: ' . $divisionType);
            }

            $codename = trim((string) ($record['codename'] ?? ''));
            if (preg_match('/^[a-z0-9_]{1,80}$/', $codename) !== 1) {
                throw new RuntimeException('Codename không hợp lệ cho mã ' . $code . '.');
            }

            $phoneCode = $record['phone_code'] ?? $record['phoneCode'] ?? null;
            if ($phoneCode !== null && $phoneCode !== '') {
                if (!(is_int($phoneCode) || is_string($phoneCode) && ctype_digit($phoneCode)) || (int) $phoneCode <= 0 || (int) $phoneCode > 999) {
                    throw new RuntimeException('Mã điện thoại không hợp lệ cho mã ' . $code . '.');
                }
                $phoneCode = (int) $phoneCode;
            } else {
                $phoneCode = null;
            }

            $externalCode = (string) $code;
            if (isset($codes[$externalCode])) {
                throw new RuntimeException('Mã tỉnh/thành bị trùng: ' . $externalCode . '.');
            }
            $lowerName = mb_strtolower($name);
            if (isset($names[$lowerName])) {
                throw new RuntimeException('Tên tỉnh/thành bị trùng: ' . $name . '.');
            }
            $codes[$externalCode] = true;
            $names[$lowerName] = true;

            $normalized[] = [
                'externalCode' => $externalCode,
                'name' => $name,
                'divisionType' => $divisionType,
                'codename' => $codename === '' ? null : $codename,
                'phoneCode' => $phoneCode,
            ];
        }

        usort($normalized, static fn (array $a, array $b): int => strcmp($a['externalCode'], $b['externalCode']));

        return $normalized;
    }

    /**
     * @param list<array<string, mixed>> $records dữ liệu thô từ API hoặc snapshot
     * @return array{total: int, inserted: int, updated: int, deactivated: int}
     */
    public function sync(array $records, string $source): array
    {
        $provinces = self::validate($records);
        $syncedAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));

        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $upsert = $this->pdo->prepare(
                'INSERT INTO provinces
                    (code, name, is_active, external_code, division_type, codename, phone_code, source, synced_at)
                 VALUES
                    (:code, :name, true, :external_code, :division_type, :codename, :phone_code, :source, :synced_at)
                 ON CONFLICT (external_code) DO UPDATE SET
                    name = EXCLUDED.name,
                    is_active = true,
                    division_type = EXCLUDED.division_type,
                    codename = EXCLUDED.codename,
                    phone_code = EXCLUDED.phone_code,
                    source = EXCLUDED.source,
                    synced_at = EXCLUDED.synced_at
                 RETURNING (xmax = 0) AS inserted'
            );

            $inserted = 0;
            $updated = 0;
            foreach ($provinces as $province) {
                $upsert->execute([
                    'code' => $province['externalCode'],
                    'name' => $province['name'],
                    'external_code' => $province['externalCode'],
                    'division_type' => $province['divisionType'],
                    'codename' => $province['codename'],
                    'phone_code' => $province['phoneCode'],
                    'source' => $source,
                    'synced_at' => $syncedAt->format('Y-m-d H:i:sP'),
                ]);
                $row = $upsert->fetch(PDO::FETCH_ASSOC);
                $upsert->closeCursor();
                if (($row['inserted'] ?? false) === true || ($row['inserted'] ?? '') === 't' || ($row['inserted'] ?? 0) == 1) {
                    $inserted++;
                } else {
                    $updated++;
                }
            }

            $codes = array_column($provinces, 'externalCode');
            $deactivate = $this->pdo->prepare(
                'UPDATE provinces SET is_active = false, synced_at = :synced_at
                 WHERE external_code IS NOT NULL
                   AND NOT (external_code = ANY(:codes))'
            );
            $deactivate->execute([
                'synced_at' => $syncedAt->format('Y-m-d H:i:sP'),
                'codes' => '{' . implode(',', array_map(static fn (string $code): string => '"' . $code . '"', $codes)) . '}',
            ]);
            $deactivated = $deactivate->rowCount();

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return [
                'total' => count($provinces),
                'inserted' => $inserted,
                'updated' => $updated,
                'deactivated' => $deactivated,
            ];
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @return array{total: int, inserted: int, updated: int, deactivated: int}
     */
    public function syncFromFixture(string $path): array
    {
        $fixture = self::loadFixture($path);

        return $this->sync($fixture['data'], $fixture['source']);
    }

    /**
     * @return array{total: int, inserted: int, updated: int, deactivated: int}
     */
    public function syncFromApi(int $timeoutSeconds = 20): array
    {
        $response = self::fetchFromApi($timeoutSeconds);

        return $this->sync($response['data'], $response['source']);
    }

    /**
     * @return list<array{id: string, code: string, externalCode: string|null, name: string, divisionType: string|null, isActive: bool}>
     */
    public function listActive(): array
    {
        $rows = $this->pdo->query(
            'SELECT id, code, external_code, name, division_type, is_active
             FROM provinces WHERE is_active = true
             ORDER BY name'
        )->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn (array $row): array => [
            'id' => (string) $row['id'],
            'code' => (string) $row['code'],
            'externalCode' => $row['external_code'] === null ? null : (string) $row['external_code'],
            'name' => (string) $row['name'],
            'divisionType' => $row['division_type'] === null ? null : (string) $row['division_type'],
            'isActive' => (bool) $row['is_active'],
        ], $rows);
    }
}
