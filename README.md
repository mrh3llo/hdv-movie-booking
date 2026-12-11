# Hệ thống đặt vé xem phim — PHP RESTful API

Website PHP/Bootstrap 3.4.1/HTML/CSS/JavaScript/jQuery trên InfinityFree; backend PHP 8.2/PDO_PGSQL trên Render; **chỉ dùng Supabase Main hiện hữu**. Email Gmail API OAuth 2.0, catalog Vietnam Provinces Open API v2. Không cần Supabase Test, PostgreSQL local hoặc Docker Desktop. Dockerfile chỉ phục vụ build phía Render.

Phase 00–01 đã được người dùng nghiệm thu. Scope MVP đã được đơn giản hóa còn các bảng nghiệp vụ P1; 16 bảng P2/P3 cũ không thuộc gói triển khai. Phase 02 đang recovery; schema cuối còn chờ đọc Main/phê duyệt/áp dụng/freeze. Tổng thực tế: **12/68**. Khi schema freeze và Phase 02 đạt, tiếp Phase 03; chưa triển khai Phase 04.

## Cấu hình và preflight

Giữ nguyên backend `.env` đã có; người dùng đã hoàn tất Gmail. Checkout mới mới dùng `.env.example` làm mẫu, không ghi đè tệp hiện hữu. Backend lấy kết nối Main từ `.env`, bỏ lớp phủ Docker/local/Test cũ. Trên Render dùng biến môi trường và MAIN_TARGET_FINGERPRINT lấy từ preflight Main, không copy `.env`/credential JSON vào image. Frontend chỉ có cấu hình công khai trong `src/frontend/htdocs/config/app.php`, không dùng `.env` hoặc secret backend.

## Website và InfinityFree

`src/frontend/htdocs/` là nguồn website duy nhất, tự chứa entrypoint, bootstrap, config, lib, pages, layouts và assets. Test/router phát triển ở `src/frontend/tests/`, không upload. Không có gói deploy riêng.

1. Đổi `api_base_url` trong `src/frontend/htdocs/config/app.php` thành URL HTTPS của API Render.
2. Chép toàn bộ nội dung `src/frontend/htdocs/` vào `htdocs/` của InfinityFree, gồm `.htaccess` ẩn.
3. Mở website bằng HTTPS và kiểm tra theo [hướng dẫn InfinityFree](src/docs/guides/INFINITYFREE.md).

Chạy tại máy phát triển bằng hai terminal; terminal frontend đặt URL API qua biến tiến trình:

```powershell
php -S 127.0.0.1:8080 -t src/backend/public src/backend/public/router.php
# Terminal frontend:
$env:API_BASE_URL='http://127.0.0.1:8080'
php -S 127.0.0.1:8081 -t src/frontend/htdocs src/frontend/tests/router.php
```

Không cần Composer CLI, Docker Desktop hoặc cài thêm thư viện trên InfinityFree. Chưa triển khai hay xác minh hosting thật.

```powershell
php src/backend/bin/db-check.php --env=base
php src/backend/bin/db-inspect.php --env=base
php src/backend/bin/mail-check.php --env=base --send-self
git ls-remote origin
```

Gmail gửi thử chỉ tới sender đã cấu hình. Không in secret; OAuth/API thành công và thư đến Inbox là các bằng chứng khác nhau.

## Cổng schema trước nghiệp vụ

Đọc [đặc tả cuối](src/docs/design/DATABASE-FINAL-SPECIFICATION.md) và [quy trình cập nhật Main](src/docs/guides/DATABASE-MAIN-UPDATE.md). db-finalize mặc định chỉ đọc và sinh **một gói review**, không apply:

```powershell
php src/backend/bin/db-finalize.php --env=base
```

Không chạy schema.sql, 001, reset hoặc truncate trên Main. Bản UPDATE-MAIN-PENDING.sql chỉ để đọc, bị khóa chạy; chỉ gói UPDATE-MAIN.sql gắn fingerprint thực tế mới được trình duyệt thi hành. Chưa có kết nối Main thì không khẳng định gói đã sẵn sàng triển khai.

## Kiểm thử

PHP 8.2 cần pdo_pgsql, curl, mbstring, openssl/json; Composer chỉ dùng cho môi trường phát triển/PHPUnit. Không có database thứ hai.

```powershell
cd src/backend
composer install
php vendor/bin/phpunit --testsuite unit --no-coverage
# Chỉ sau Main identity/schema freeze được xác minh:
$env:RUN_MAIN_INTEGRATION='1'
php vendor/bin/phpunit --testsuite integration --no-coverage
cd ../..
php src/frontend/tests/accounts.php
Remove-Item Env:RUN_MAIN_INTEGRATION
# HTTP bảo vệ không cần DB:
php src/frontend/tests/accounts.php --security-only
```

Test ghi Main dùng transaction rollback/fixture riêng, mail fake hoặc capture riêng, không seed toàn cục và không sửa người dùng/phim/rạp/suất thật. Skipped không là PASS. PHP server tạm trong HTTP test không có nghĩa đã deploy Render/InfinityFree.

## Tài liệu và an toàn

- [Database finalization](src/docs/reports/REPORT-DATABASE-FINALIZATION.md), [recovery Phase 02](src/docs/reports/REPORT-PHASE-02-RECOVERY.md), [cổng Phase 03](src/docs/reports/REPORT-PHASE-03.md).
- [Checklist](src/docs/CHECKLIST.md), [roadmap](src/docs/ROADMAP.md), [quyết định](src/docs/decisions/DECISION-LOG.md), [API](src/docs/api/openapi.yaml).
- [Gmail](src/docs/guides/GMAIL-OAUTH.md), [Render](src/docs/guides/RENDER.md), [InfinityFree](src/docs/guides/INFINITYFREE.md), [GitHub](src/docs/guides/GITHUB-SETUP.md).

Repo được duyệt: https://github.com/mrh3llo/hdv-movie-booking.git . Không push khi chưa được phép xuất bản. .gitignore/.dockerignore loại `.env`, credential/token, backup, vendor và logs. Credential Google gốc giữ nguyên; không upload GitHub/Render/InfinityFree. Log mới nằm dưới src/logs; không ghi password/Bearer/verification/reset token.
