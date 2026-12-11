# BUG-004 — CLI script lỗi "Class App\Support\Cli not found"

- **Ngày phát hiện:** 11/12/2026
- **Mức độ:** Cao (không chạy được migration/seed)
- **Trạng thái:** ĐÃ SỬA

## Hiện tượng

```text
PHP Fatal error: Uncaught Error: Class "App\Support\Cli" not found
in src/backend/bin/migrate.php:9
```

## Nguyên nhân

Các script `bin/*.php` gọi `Cli::options()` trước khi nạp Composer autoloader. Autoload chỉ được đăng ký bên trong `config/bootstrap.php`, nhưng bootstrap lại được nạp sau khi đã dùng `Cli`.

## Cách sửa

Thêm `src/backend/bin/bootstrap.php`:

1. Đọc `--env=...` từ `$argv` trước, đặt `APP_ENV` để chọn đúng lớp phủ `.env.<profile>`.
2. Nạp `vendor/autoload.php` nếu có.
3. Trả về cấu hình từ `config/bootstrap.php`.

Các script `migrate.php`, `seed.php`, `db-check.php`, `db-reset.php` dùng chung tệp này. `db-reset.php` vẫn ép `APP_ENV=test` và từ chối chạy ngoài test.

## Xác minh

```powershell
php bin/migrate.php --env=local --status
php bin/migrate.php --env=test
php bin/seed.php --env=test
php bin/db-check.php --env=base
```

Tất cả chạy đúng; migration áp dụng `001_initial_schema`, seed tạo đủ dữ liệu, `db-check` kết nối Supabase read-only.

## Phòng ngừa

- Script CLI mới phải `require __DIR__ . '/bootstrap.php'` trước khi dùng lớp nào.
- Không dùng `Cli` trước khi autoloader sẵn sàng.
