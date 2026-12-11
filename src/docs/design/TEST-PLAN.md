# Kế hoạch kiểm thử an toàn trên Supabase Main

Quyết định ngày 12/12/2026 thay toàn bộ yêu cầu database Test/local PostgreSQL/Docker Desktop cũ. Main là database duy nhất; kết quả thật ghi ở báo cáo, không ghi PASS suy đoán tại đây.

## Điều kiện trước khi ghi

Database target phải trùng fingerprint từ backend .env Main được duyệt (Render dùng MAIN_TARGET_FINGERPRINT). PDO xác minh database/session role và TLS trước truy vấn nghiệp vụ. Test ghi còn phải đối chiếu freeze.json: FROZEN, đúng source/version, identity và metadata fingerprint triển khai. Không được tự đổi target sang project khác để chạy test.

Unit không gọi Main. `RUN_MAIN_INTEGRATION=1` là bật có chủ đích suite Main; không thay thế identity/freeze gate hoặc phê duyệt DDL. Bootstrap không gọi Migrator/seed. failOnSkipped=true; skipped không là PASS.

## Tách dữ liệu thử

- Cùng connection: begin transaction, synthetic UUID/mã/email riêng, lock_timeout 1 giây, statement_timeout 10 giây, rollback tại teardown kể cả failure. Không update bản ghi người dùng thật để đạt assertion.
- Auth dùng FakeMailer. Namespace TEST_RUN_ID `it-` + 24 hex tách hoàn toàn rate-limit buckets của khách thật. Mọi thay role/status/expiry chỉ nhắm user vừa tạo trong test.
- HTTP E2E có nhiều connection nên tạo fixture commit riêng; giữ ID/email marker và server start time, chỉ dọn user/delivery/audit/bucket của lần chạy, báo FAIL nếu cleanup chưa xong. Không dọn bằng pattern rộng hoặc xóa toàn bộ bảng.
- Email thật chỉ tới sender đã cấu hình qua mail-check --send-self. HTTP E2E dùng file capture cô lập, không gửi tới synthetic address. Không in password/token/cookie; capture/log không vào Git/Docker.
- PHP server tạm để kiểm tra HTTP không phải database khác và không được ghi nhận là đã deploy Render/InfinityFree. Session runtime dùng thư mục tạm riêng, log/capture dưới src/logs.

## Rà soát suite hiện hữu

| Suite/tệp | Cách thực hiện trên Main |
|---|---|
| AuthWorkflowTest | Chỉ user/row mới trong transaction; fake mail; rollback; scope rate limit riêng |
| SchemaConstraintsTest | Fixture rạp/phòng/ghế/phim riêng, savepoint cho lỗi expected; không dùng rạp/suất có sẵn |
| SchemaTest | Đọc metadata; danh sách 41 bảng ứng dụng cho phép bảng ngoài dự án được giữ; kiểm tra runner từ chối DDL sau freeze |
| DemoSeederTest | Đổi thành kiểm tra catalog/quan hệ seed chỉ đọc; không gọi DemoSeeder toàn cục hoặc yêu cầu mật khẩu demo vẫn dùng được |
| ProvinceMigrationTest | Đọc uniqueness/mapping/calendar; bỏ tạo schema và global sync trên dữ liệu thật |
| MainSafetyTest/ReferenceSeederTest | Offline: target mismatch/TLS, pending freeze, namespace, không DDL trong test setup, seed transaction/failure qua PDO mock |

Migration fresh/install equivalence bằng tạo schema, chạy 001 và drop/reset không được thực hiện trên Main. Idempotent global sync không chạy chỉ để làm xanh test. Đây là giới hạn chưa kiểm chứng theo phương pháp cũ, phải ghi rõ; không đổi tên một read-only test thành bằng chứng migration đã thi hành.

## Các tầng và AC

Lint toàn PHP ngoài vendor; unit parser/router/response/logger/session/mail/target guard; integration account/RBAC/ownership/expiry/reuse/admin và constraints; smoke API/website đọc Main; HTTP account workflow; concurrency trên fixture riêng; thực Gmail/Sent/Inbox; triển khai thật là bằng chứng riêng.

AC-02 kiểm tra đăng ký→verify→login→recovery qua DB và email. AC-07 account kiểm tra guest/role/ownership/admin/staff cinema scope. AC-01/08/10 thuộc Phase 03: catalog/public filters, schedule overlap/cleaning, movie/screening publication. AC-03–06/09/11 giữ Phase 04; AC-12 P2 Phase 07–08.

Concurrency cần ít nhất hai connection, dữ liệu tổng hợp riêng, thời gian/cleanup giới hạn; không hạ quyền/khóa admin thật hoặc giữ khóa hàng thật. Khi không có Main/freeze, ghi chưa chạy. Thử tải rộng trên Main cần mức tải và cửa sổ vận hành phù hợp, không tự tạo benchmark ảnh hưởng dịch vụ.

## Lệnh

```powershell
cd src/backend
php vendor/bin/phpunit --testsuite unit --no-coverage
$env:RUN_MAIN_INTEGRATION='1'
php vendor/bin/phpunit --testsuite integration --no-coverage
cd ../..
php src/frontend/tests/accounts.php
Remove-Item Env:RUN_MAIN_INTEGRATION
php src/backend/bin/smoke.php
php src/frontend/tests/smoke.php
php src/frontend/tests/accounts.php --security-only
```

Mỗi báo cáo ghi command, exit code, số test/assertion/skipped/failure và hạn chế. Không bật gửi mail thật trong suite tự động hoặc tự apply migration để làm suite chạy được.

## Hồi quy bố cục website InfinityFree

Document root là src/frontend/htdocs; router của PHP built-in nằm tại src/frontend/tests/router.php và mô phỏng giới hạn .htaccess. accounts.php --security-only dùng API giả lập ở tests/api-fixture.php, không khởi động backend thật, không đọc/ghi Main và không gửi email. Kiểm tra các route tài khoản, MIME/asset, chặn nội bộ/dotfile/traversal, API cURL và trạng thái mất kết nối, session/CSRF, login form/proxy, Bearer không xuất ra browser, logout và customer bị chặn trang admin. Đây là bằng chứng frontend với mock, không phải kiểm chứng xác thực backend/DB thật.

Trên Apache/InfinityFree cần kiểm tra lại .htaccess thực tế, HTTPS/Secure cookie, outbound HTTPS tới Render và session qua nhiều request. PHP built-in không chứng minh cấu hình Apache đã hoạt động. Không ghi thành công hosting khi chưa upload và kiểm tra tên miền thật. Xem reports/REPORT-FRONTEND-HTDOCS.md.
