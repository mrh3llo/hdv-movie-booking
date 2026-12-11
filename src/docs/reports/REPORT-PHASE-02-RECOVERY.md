# Báo cáo recovery Phase 02 — 12/12/2026

**Cổng: BLOCKED.** CIN-013–019 chưa được nghiệm thu; không tăng tiến độ từ bản đề nghị database hoặc skipped tests. Quyết định Main-only thay yêu cầu Docker/Test cũ; người dùng đã hoàn tất credential Gmail, không còn blocker “thiếu refresh token” về cấu hình.

## Việc đã làm

Rà soát/tái sử dụng auth, mail, profile, admin, RBAC/staff scope, session/CSRF và proxy allowlist. Không viết lại hệ thống. Bổ sung gửi thử Gmail tới sender duy nhất và phân loại lỗi kết nối không in secret. Sửa Env đọc system variables ngay cả khi Render không có .env, bỏ DB overlay local/Test cũ; pin Main và live database/session role/TLS trước thao tác.

Chuyển workflow kiểm thử Main: unit không kết nối DB, integration bootstrap không migrate; fixture/transaction rollback, timeout, test namespace rate limit riêng; E2E có mật khẩu ngẫu nhiên và cleanup giới hạn theo UUID/marker/server time của lần chạy. Bỏ test gọi seeder/sync toàn cục hoặc tạo/drop schema; không yêu cầu mật khẩu demo vẫn dùng được và không đổi dữ liệu thật để đạt test.

Database finalization là cổng ưu tiên, xem REPORT-DATABASE-FINALIZATION.md. Candidate 004/005/source schema/seed/gói review/draft freeze đã có; Main chưa đọc được nên chưa áp dụng/freeze.

## Bằng chứng đã chạy

| Lệnh/nhóm | Kết quả |
|---|---|
| php vendor/bin/phpunit --testsuite unit --no-coverage | 56 tests, 153 assertions, PASS |
| PHP lint ngoài vendor | 86 tệp, 0 lỗi |
| php src/frontend/tests/accounts.php --security-only | 17 kiểm tra HTTP PASS |
| RUN_MAIN_INTEGRATION=1 + integration | 32 skipped, 0 assertion, exit 1 — Main DNS, không là PASS |
| RUN_MAIN_INTEGRATION=1 + accounts.php | Dừng trước workflow vì Main DNS, exit 1 |
| php src/backend/bin/smoke.php | 4/6 PASS, 2 FAIL phụ thuộc health/DB, exit 1 |
| php src/frontend/tests/smoke.php | 8/11 PASS, 3 FAIL phụ thuộc health/DB, exit 1 |
| db-check/db-inspect/db-finalize --env=base | DNS; chưa có inspection identity/schema/TLS thật |
| mail-check --env=base | Đủ cấu hình, provider/sender hợp lệ về cấu trúc |
| mail-check --env=base --send-self | cURL 7, chưa có OAuth HTTP/token exchange/API send hoặc Inbox proof |
| Catalog fixture --dry-run | 34 bản ghi hợp lệ offline; chưa xác minh nguồn live |
| git ls-remote origin | Lỗi kết nối; chưa xem được remote history |

JUnit/log đã lọc ở src/logs/main-unit.xml, main-integration.xml, main-lint.txt, main-gmail-preflight.txt và các log preflight/HTTP. Mọi số liệu trên là kết quả lệnh thực; mock provider/HTTP bảo vệ không thay E2E account có DB hoặc Gmail thật.

Bằng chứng HTTP/smoke: main-http-security-passed.txt, main-api-smoke.txt và main-frontend-smoke.txt. Lần đầu main-http-security.txt ghi lỗi paging file; không dùng file lỗi đó làm bằng chứng PASS sau chạy lại.

## Acceptance từng task

| ID | Phần có mã/kiểm thử | Phần chưa có bằng chứng bắt buộc |
|---|---|---|
| CIN-013 | Register, validation, CUSTOMER/STANDARD, hash/uniqueness, verify/resend expiry/reuse | Main integration, real mail và workflow |
| CIN-014 | Opaque Bearer/hash/TTL/logout/revoke, middleware, rate limit, server session | Main login/logout/expiry/revocation E2E |
| CIN-015 | Generic recovery, token expiry/single use, password reset/revoke | Main và email thật |
| CIN-016 | Ownership/allowlist/profile/password/email re-verification | Main workflow và quyền sở hữu thực |
| CIN-017 | Role độc lập VIP, staff cinema scope, unit checks | API/DB/đồng thời trên Main |
| CIN-018 | Admin list/detail/filter/page/status/role/audit, bảo vệ admin, revoke | Main integration và thử cạnh tranh fixture an toàn |
| CIN-019 | PHP/Bootstrap account/admin, CSRF/session/proxy, Gmail abstraction | E2E đầy đủ và Gmail Inbox |

AC-02 và account portion AC-07 chưa đủ bằng chứng; giữ BLOCKED. Test concurrency chưa chạy vì Main/freeze chưa sẵn sàng; không mô tả khóa SQL hoặc unit helper như đã kiểm chứng race thật. Migration fresh-equivalence/global-sync idempotency cũ không được chạy bằng thao tác schema/global catalog trên Main; giới hạn được ghi trong TEST-PLAN.md.

## Tiếp tục

Không yêu cầu project/database mới hoặc cấu hình lại Gmail đã làm. Bước thủ công nếu mạng phiên không mở được: chạy preflight trong terminal ngoài phiên theo DATABASE-MAIN-UPDATE.md, kiểm tra đúng Main/TLS và Google Sent/Inbox, không dán secret. Sau đó review gói cụ thể + backup, user duyệt DDL, apply/verify/freeze; agent chạy lại safe suites và sửa lỗi thực nếu có.

Khi tất cả 7 task được chấp nhận, tổng mới lên 19/68 và tự tiếp CIN-020–027. Hiện vẫn DONE 12/BLOCKED 7/TODO 49. Không phase nhảy cóc, không push/deploy, không Phase 04.
