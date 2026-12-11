# Thiết lập phát triển với Supabase Main

Tên file được giữ để các link cũ còn dùng được. Không có yêu cầu PostgreSQL local, Supabase Test hoặc Docker Desktop. CSDL duy nhất là Main hiện hữu.

Giữ nguyên src/backend/.env đã cấu hình và credential Gmail đã hoàn tất. Chỉ checkout mới chưa có .env mới sao chép .env.example rồi điền tại máy riêng. Không in secret hoặc gửi qua chat. Lớp phủ .env.local/.env.test cũ không còn quyết định DB; bản gốc có thể giữ riêng, bị Git/Docker ignore.

PHP 8.2 cần pdo_pgsql, curl, mbstring, openssl/json. Chạy Composer ở src/backend để cài PHPUnit nếu chưa có vendor. Trên InfinityFree không cần Composer CLI; trên Render dùng Docker cloud build.

Preflight: db-check.php --env=base, db-inspect.php --env=base, mail-check.php --env=base --send-self. Cần mạng/DNS tới Main, Google và GitHub. Nếu credential đã có nhưng lỗi mạng, đọc DATABASE-MAIN-UPDATE.md, không tạo project mới hoặc cấp lại OAuth vô cớ.

Cổng schema và test Main: xem DATABASE-MAIN-UPDATE.md/TEST-PLAN.md. Không chạy migrate/seed/reset từ hướng dẫn Phase 01 cũ. seed.php hiện chỉ preview, --apply sau freeze mới cập nhật danh mục tham chiếu hợp lệ, không tạo demo admin.

Có thể chạy PHP HTTP driver tạm tại máy phát triển để tương tác API, dữ liệu vẫn là Main:

```powershell
php -S 127.0.0.1:8080 -t src/backend/public src/backend/public/router.php
# Terminal thứ hai; config/app.php là nguồn cấu hình URL, biến này ghi đè khi phát triển:
$env:API_BASE_URL='http://127.0.0.1:8080'
php -S 127.0.0.1:8081 -t src/frontend/htdocs src/frontend/tests/router.php
```

Đây không phải deployment và không cung cấp DB local. Nếu PHP session.save_path của máy không ghi được, dùng thư mục runtime riêng có đường dẫn ASCII và quyền ghi trong tham số PHP -d session.save_path; không dùng public. Các HTTP test tự tạo/dọn session tạm; log/capture mới dưới src/logs.
