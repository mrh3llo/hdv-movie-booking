# BUG-003 — Lớp phủ môi trường test không được nạp

- **Ngày phát hiện:** 11/12/2026
- **Mức độ:** Trung bình (test trỏ nhầm Supabase, bị guard chặn)
- **Trạng thái:** ĐÃ SỬA

## Hiện tượng

`php bin/migrate.php --env=test` báo:

```text
Từ chối chạy migration trên máy chủ không phải local.
```

`php bin/seed.php --env=test` báo:

```text
Seed thất bại: Môi trường test chỉ được dùng PostgreSQL local và database có chữ "test".
```

Nhưng `.env.testing` có `DB_HOST=127.0.0.1`, `DB_DATABASE=cinema_test`.

## Nguyên nhân

`Env::load()` nạp lớp phủ theo tên `APP_ENV`: `APP_ENV=test` → đọc `.env.test`. Tệp tạo ban đầu tên `.env.testing` nên bị bỏ qua; chương trình dùng `.env` gốc trỏ Supabase.

## Cách sửa

Đổi tên `src/backend/.env.testing` → `src/backend/.env.test`. Cập nhật tài liệu `LOCAL-SETUP.md` và `TEST-PLAN.md` để nêu rõ quy tắc `APP_ENV` ↔ `.env.<APP_ENV>`.

## Xác minh

```text
Môi trường: test
Host: 127.0.0.1
Database: cinema_test
Kết nối: OK
PostgreSQL: 16.16
Số bảng public: 24
Migration mới nhất: 001_initial_schema
```

Migration và seed chạy thành công trên `cinema_test`; PHPUnit integration xanh.

## Phòng ngừa

- Guard của `Database` vẫn giữ nguyên: từ chối host không local hoặc DB không chứa `test` ở `APP_ENV=test`.
- Khi thêm môi trường mới, đặt tên lớp phủ đúng `.env.<profile>`.
