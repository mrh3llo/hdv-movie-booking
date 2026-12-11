# BÁO CÁO PHASE 01 — NỀN TẢNG DỰ ÁN VÀ CSDL

> Nghiệm thu chính thức: người dùng đã chấp nhận Phase 01 và cho phép Phase 02 ngày 11/12/2026. Các kết quả bên dưới là bằng chứng lịch sử tại thời điểm Phase 01; Supabase hiện đã có schema/seed theo thông báo mới của người dùng. Không dùng trạng thái remote cũ để chạy lại 001. Kiểm tra lại hiện tại xem REPORT-PHASE-02.md.

- **Ngày:** 11/12/2026
- **Phạm vi:** CIN-006 → CIN-012
- **Kết luận:** 7/7 công việc đạt tiêu chí nghiệm thu local. Phase 02 **chưa bắt đầu**.

> Báo cáo chỉ ghi kết quả đã chạy thật trên máy phát triển. Các hạng mục chưa kiểm chứng được nêu rõ ở mục 8.

## 1. Kết quả tổng hợp

| Hạng mục | Kết quả |
|---|---|
| Cấu trúc backend/frontend | Hoàn thành |
| Cấu hình môi trường tách secrets | Hoàn thành (`Env`, `.env`, `.env.local`, `.env.test`, `.env.example`) |
| API router, JSON envelope, lỗi, health, logging | Hoàn thành |
| Migration PostgreSQL (24 bảng) | Áp dụng thành công trên `cinema_dev` và `cinema_test` |
| Kết nối Supabase PDO_PGSQL + TLS | Kết nối read-only thành công |
| Seed giả lập idempotent | Hoàn thành, chạy lại không đổi số lượng |
| Website PHP + Bootstrap 3 + API client | Hoàn thành, đọc health API thật |
| PHPUnit + smoke test + hướng dẫn | Hoàn thành |

## 2. Lệnh và kết quả kiểm thử

### 2.1 Cú pháp PHP

```powershell
Get-ChildItem -Recurse -Filter *.php -Path src | ForEach-Object { php -l $_.FullName }
```

Kết quả: **0 tệp lỗi cú pháp**.

### 2.2 PHPUnit — unit

```powershell
cd src/backend
php vendor/bin/phpunit --testsuite unit --no-coverage
```

```text
OK (18 tests, 42 assertions)
```

Bao phủ: `Env` parser, `Router` (tham số động, 404, 405 + Allow, HEAD), `Response` envelope, `Request` JSON, guard database test, che dữ liệu nhạy cảm trong log.

### 2.3 PHPUnit — integration (PostgreSQL `cinema_test`)

```powershell
php vendor/bin/phpunit --testsuite integration --no-coverage
```

```text
OK (14 tests, 45 assertions)
```

Bao phủ:

- 24 bảng tồn tại đúng tên.
- Exclusion constraint `screenings_no_overlap` tồn tại.
- Unique index `lower(email)` tồn tại và **chặn email khác hoa/thường** (mã lỗi `23505`).
- Unique `(screening_id, seat_id)` trên `tickets`.
- CHECK `HELD` yêu cầu `hold_id`/`hold_expires_at` (mã lỗi `23514`).
- Chồng giờ suất chiếu bị từ chối (mã `23P01`); suất `CANCELLED` không chặn.
- Seed idempotent; mật khẩu demo verify đúng; giá 3D đúng bội số; mỗi suất materialize đủ ghế.
- Poster seed chỉ dùng HTTPS.

### 2.4 Smoke HTTP API

```powershell
php bin/smoke.php
```

```text
PASS - GET /health trả 200 và database ok
PASS - GET /api/v1 trả thông tin API
PASS - Đường dẫn không tồn tại trả 404 NOT_FOUND
PASS - Sai phương thức trả 405 kèm Allow
PASS - Dấu / cuối được chuẩn hóa
PASS - 404 không lộ stack trace

Smoke test: PASS
```

### 2.5 Smoke website

```powershell
php src/frontend/tests/smoke.php
```

```text
PASS - Trang chủ trả 200 và đọc được trạng thái API
PASS - Trang chủ hiển thị trạng thái DB kết nối tốt
PASS - HTML không có lỗi PHP
PASS - HTML không lộ credential/DB host
PASS - Proxy /api.php?path=health trả JSON health
PASS - Proxy từ chối endpoint ngoài danh sách
PASS - Tệp CSS trả đúng MIME
PASS - Thư viện jQuery cục bộ tải được
PASS - Poster dự phòng (SVG) tải được
PASS - Đường dẫn lạ trả 404
PASS - Chặn path traversal qua /assets

Frontend smoke test: PASS
```

Tổng: **32 test PHPUnit (87 assertion), 6 kiểm tra API, 11 kiểm tra website — tất cả PASS.**

## 3. Migration và seed

### 3.1 Migration

```powershell
php bin/migrate.php --env=local
php bin/migrate.php --env=local --status
```

```text
✓ 001_initial_schema
Đã áp dụng 1 migration.

Môi trường: local
Database: cinema_dev

[x] 001_initial_schema

Đã áp dụng: 1/1
```

Áp dụng tương tự trên `cinema_test`.

### 3.2 Seed

| Bảng | Số bản ghi |
|---|---|
| provinces | 3 |
| cinemas | 3 |
| auditoriums | 6 |
| seats | 576 |
| seat_types | 3 |
| genres | 6 |
| movies | 6 |
| screenings | 126 |
| screening_seats | 12.096 |
| users | 4 |
| cinema_policies | 4 |

Chạy `seed` lần hai cho **cùng số lượng** trên cả `cinema_dev` và `cinema_test` → idempotent.

Tài khoản demo: `admin1@example.com`, `staff1@example.com`, `customer1@example.com`, `customer2@example.com`; mật khẩu mặc định ghi trong `LOCAL-SETUP.md`.

## 4. Kết nối Supabase

```powershell
php bin/db-check.php --env=base
```

```text
Môi trường: base
Host: Supabase (đã ẩn)
Database: postgres
SSL mode: require
Kết nối: OK
SSL thực tế: có
PostgreSQL: 17.12
Giờ máy chủ (UTC): 2026-12-11T09:41:52Z
Số bảng public: 0
Migration mới nhất: chưa có
```

Kiểm tra quyền read-only bổ sung (không in credential):

| Thuộc tính | Giá trị |
|---|---|
| Role hiện tại | `postgres` |
| Superuser | không |
| Tạo role/database | có |
| CREATE trên schema `public` | có |
| Số bảng public | 0 |
| Địa chỉ server | IPv6 |

Kết luận:

- Kết nối PDO_PGSQL + TLS hoạt động; không lộ chuỗi kết nối trong output.
- Guard an toàn: `php bin/migrate.php --env=base` từ chối chạy (exit 2) và yêu cầu `--allow-remote` + phê duyệt.
- **Chưa** chạy migration/seed trên Supabase.
- Role hiện tại rộng quyền hơn mức tối thiểu → theo dõi ở O-08.
- Host trực tiếp phân giải IPv6 → khi deploy Render cần session pooler (O-09).

## 5. Website

Đã triển khai:

- `src/frontend/lib/Env.php` — đọc `.env` tối giản, hỗ trợ lớp phủ theo `APP_ENV`.
- `src/frontend/lib/ApiClient.php` — gọi API bằng cURL, timeout, chuẩn hóa lỗi.
- `src/frontend/lib/helpers.php` — escape HTML, URL poster HTTPS + ảnh dự phòng, định dạng tiền/ngày.
- `src/frontend/public/router.php` — tệp tĩnh, `/assets/*`, front controller.
- `src/frontend/public/index.php` — định tuyến theo path, 404 thật.
- `src/frontend/public/api.php` — proxy same-origin, chỉ cho phép `health` và `api/v1`.
- `src/frontend/layouts/main.php`, `pages/home.php`, `assets/css/app.css`, `assets/js/app.js`.
- Bootstrap 3.4.1, jQuery 3.7.1 lưu cục bộ (không phụ thuộc CDN).
- Trạng thái loading/empty/error; nút kiểm tra lại health; ảnh poster dự phòng.
- Đã kiểm tra trạng thái lỗi: khi API tắt, trang chủ vẫn trả 200, hiển thị cảnh báo "Không đọc được trạng thái API" (không có lỗi PHP), proxy `/api.php?path=health` trả 502.

Website **không** kết nối PostgreSQL và không nhận thông tin database.

## 6. Cấu trúc đã tạo

```text
src/backend/
├── bin/            bootstrap, migrate, seed, db-check, db-reset, smoke
├── config/         Env, config, bootstrap
├── controllers/    Health, ApiInfo
├── middleware/     AccessLog
├── public/         index.php, router.php
├── routes/         api.php
├── services/       DemoSeeder
├── support/        ApiException, Cli, Database, Logger, Migrator, Request, Response, Router
└── tests/          Unit + Integration + Support

src/frontend/
├── assets/         css, js, img, vendor
├── layouts/        main.php
├── lib/            Env, ApiClient, helpers
├── pages/          home.php
├── public/         index.php, api.php, router.php
└── tests/          smoke.php

src/database/
├── migrations/001_initial_schema.sql
├── schema.sql
└── docker/init-test-db.sql
```

## 7. Lỗi phát hiện và đã sửa

| Mã | Nội dung | Trạng thái |
|---|---|---|
| BUG-001 | Image `postgres:16` hỏng (`exec format error`) | Đã sửa, dùng `postgres:16-alpine` |
| BUG-002 | `/assets/*` trả HTML; đường dẫn lạ trả 200 | Đã sửa, có test |
| BUG-003 | Lớp phủ `.env.testing` không được nạp | Đã sửa thành `.env.test` |
| BUG-004 | CLI thiếu autoloader | Đã sửa bằng `bin/bootstrap.php` |

Chi tiết: `src/bugs/`.

## 8. Chưa kiểm chứng / còn mở

Các mục sau **không** được tính là hoàn thành:

1. **Migration/seed trên Supabase:** chưa chạy; chờ phê duyệt ở phase triển khai.
2. **Quyền tối thiểu Supabase:** role hiện tại rộng quyền; chưa tạo user hạn chế (O-08).
3. **Session pooler cho Render:** chưa cấu hình; host hiện tại phân giải IPv6 (O-09).
4. **Gmail API thật:** `GOOGLE_REFRESH_TOKEN` trống; `MAIL_FROM_ADDRESS` là địa chỉ service account; lớp Mailer chưa triển khai (Phase 02). Chưa gửi email thật.
5. **Hosting website:** chưa chọn nhà cung cấp (O-04).
6. **Deploy Render:** chưa thực hiện; Dockerfile API thuộc phase triển khai.
7. **Kiểm thử giao diện bằng ảnh chụp/trình duyệt thật:** Phase 01 mới kiểm tra HTTP; kiểm thử tay theo checklist giao diện thuộc Phase 05.
8. **Tệp credential Google:** trong `src/backend/` có tệp `client_secret_*.json` do người dùng cung cấp, chứa client secret. Tệp nằm ngoài docroot nên không bị phục vụ công khai, nhưng **không** được đưa lên hosting/Render hay chia sẻ. Giá trị đã có trong `.env`; nên xóa tệp JSON sau khi xác nhận, chỉ thực hiện khi người dùng đồng ý.

## 9. Tiến độ checklist

| Phase | Số task | Đạt | Ghi chú |
|---|---|---|---|
| 00 | 5 | 5 | Đã nghiệm thu |
| 01 | 7 | 7 | Báo cáo này |
| **Tổng** | **68** | **12** | **12/68 ≈ 17,6%** |

Không cộng bất kỳ task Phase 02–09 nào.

## 10. Điều kiện qua phase

| Điều kiện | Kết quả |
|---|---|
| API health chạy local | Đạt (`/health` 200, database ok) |
| Migration và seed trên CSDL thử nghiệm | Đạt (`cinema_test`, 24 bảng, seed idempotent) |
| Website gọi API thành công | Đạt (trang chủ đọc health thật, proxy hoạt động) |

**Đề nghị:** nghiệm thu Phase 01 và chuyển Phase 02 (tài khoản và phân quyền). Chưa thực hiện bất kỳ công việc Phase 02 nào.
