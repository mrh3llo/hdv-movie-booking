# BÁO CÁO PHASE 02 — TÀI KHOẢN, PHÂN QUYỀN VÀ HẠ TẦNG

Ngày 11/12/2026. Phạm vi CIN-013–CIN-019 và các bổ sung hạ tầng/tỉnh v2 được người dùng duyệt. **Kết luận: BLOCKED tại cổng nghiệm thu, 0/7 DONE; không chuyển Phase 03.** Có mã triển khai và kiểm thử độc lập, chưa đủ bằng chứng PostgreSQL/E2E nghiệp vụ và Gmail thật.

## 1. Nghiệm thu Phase 01 và baseline hồi quy

Người dùng đã nghiệm thu Phase 01 dựa trên báo cáo local: lint 0 lỗi; unit 18 test/42 assertion; integration 14 test/45 assertion; smoke API 6/6, website 11/11. Ghi nhận chính thức tại REPORT-PHASE-01.md và checklist; không sửa các kết quả lịch sử thành kết quả hiện tại.

Đầu phiên đã chạy lại unit: **18 test/42 assertion PASS**. Integration cũ: **14 skipped, 0 assertion** vì cinema_test không kết nối. Docker báo không truy cập được daemon/config; local PostgreSQL và Supabase đều không kết nối. Đã gửi yêu cầu mở Docker Desktop ở chế độ ẩn và thử cả named pipe mặc định lẫn dockerDesktopLinuxEngine với thư mục config CLI tạm riêng; engine vẫn chưa sẵn sàng khi kiểm tra, không có migration/seed thành công. Vì vậy không thể xác nhận lại baseline integration/smoke phụ thuộc DB trong môi trường hiện tại.

Đã đọc tài liệu thiết kế, chức năng, roadmap/checklist/decision log, báo cáo Phase 01, model, API/OpenAPI, test plan và hướng dẫn; kiểm tra controllers/services/middleware, frontend PHP/session/proxy, migration/fixture/seeder/config/test. Khi bắt đầu, thư mục đã có mã tài khoản, mailer, sync tỉnh và migration 002 nhưng chưa có bằng chứng nghiệm thu hoặc tài liệu Phase 02. Tái sử dụng và sửa mã hiện hữu, không mặc định rằng có tệp là hoàn thành.

## 2. Phạm vi thay đổi và rủi ro tương thích

| Phần | Nội dung đã chuẩn bị/sửa | Caller, dữ liệu và kiểm chứng liên quan |
|---|---|---|
| AuthService và controllers | Đăng ký CUSTOMER/STANDARD, hash, verification/resend, Bearer/logout, reset, profile/password/email | Route API, form SSR, proxy, FakeMailer/Gmail, AuthWorkflowTest; không thêm bảng token trùng model |
| Bảo mật SQL | Alias cột Bearer, token đọc FOR UPDATE trong transaction, khóa users cho kiểm tra/cập nhật admin, prepared statements | Giữ user UUID và quan hệ; chưa chạy DB assertion hoặc thử cạnh tranh thực |
| RBAC và admin | ADMIN list/search/filter/pagination/detail/update/audit, chống tự khóa/hạ quyền, thu hồi phiên; STAFF scope theo rạp | users.cinema_id NULL mặc định; nhân viên cũ chưa phân công không có quyền vận hành rạp |
| Website | Các trang account/profile/admin, validation/loading/error, navigation theo role, redirect đúng namespace | Session strict/cookie HttpOnly/SameSite, đổi ID khi login; no-store/no-referrer, CSRF; proxy route/method allowlist và bỏ Bearer khỏi phản hồi browser |
| Email | Interface, Gmail OAuth gmail.send, fake/log/file, preflight không gửi | Từ chối service account làm sender; không lưu nguyên lỗi provider có thể chứa bí mật; không xác nhận Gmail thật |
| Tỉnh/thành | 002 thêm catalog metadata/rate_limits, sync CLI, validate 34 đơn vị, transaction/upsert giữ UUID, seeder dùng snapshot | HCM→79, HN→1, DN→48; 003 thêm scope STAFF; schema.sql hợp nhất; tests idempotent/failure/preservation/fresh-equivalence |
| Môi trường và Git | .gitignore/.dockerignore, mẫu .env, Docker password qua env, seed/sync guard local | Tạo .env Docker local từ cấu hình local sẵn có, bị ignore; không đổi credential Google hoặc dữ liệu remote |
| Tài liệu | Quyết định kiến trúc, hợp đồng, model, test plan, checklist, hướng dẫn Git/InfinityFree/Render/Supabase/Gmail/tỉnh | Không thêm task, không viết chương báo cáo học thuật, không triển khai Phase 03 |

Mật khẩu mới giới hạn 8–72 byte UTF-8 để bcrypt không cắt đuôi; form/hợp đồng cập nhật tương ứng. MembershipTier STANDARD là biểu diễn hạng Phổ thông trong Phase 02, chưa có subscription/VIP. Toàn bộ mã gọi helper redirect đã đổi đúng namespace. Chi tiết lỗi và hồi quy ở src/bugs/BUG-005-auth-va-session-phase02.md.

Không sửa 001_initial_schema.sql. Migration 002/003 và sync chưa được áp dụng thành công ở local do DB không kết nối; chưa ghi remote. Không xóa tỉnh/rạp/phòng/ghế/suất/đơn/vé. Các test bảo toàn dữ liệu có mã nhưng chưa được chứng minh bằng assertion PostgreSQL.

## 3. Kết quả kiểm thử thực tế cuối phiên

| Kiểm tra | Kết quả thực tế | Bằng chứng |
|---|---|---|
| PHP lint, mã ứng dụng/test ngoài vendor | 81 tệp, 0 lỗi | src/logs/phase02-lint.txt |
| PHPUnit unit | **43 test, 84 assertion, PASS**, exit 0 | phase02-unit.txt và phase02-unit.xml |
| PHPUnit integration | **34 test skipped, 0 assertion**, exit 1 với failOnSkipped=true | phase02-integration.txt và phase02-integration.xml |
| API smoke | **4/6 PASS**, 2 FAIL phụ thuộc health/DB, exit 1 | phase02-api-smoke.txt |
| Website smoke | **8/11 PASS**, 3 FAIL phụ thuộc trạng thái API/DB, exit 1 | phase02-frontend-smoke.txt |
| HTTP bảo vệ account/session/proxy | **17/17 PASS**, exit 0 | phase02-http-security.txt |
| E2E nghiệp vụ account đầy đủ | BLOCKED trước workflow vì cinema_test không kết nối, exit 1 | phase02-e2e.txt |
| Snapshot province dry-run | 34 bản ghi hợp lệ về cấu trúc, không ghi DB | phase02-province-dry-run.txt |
| schema.sql so chuỗi migration | Nội dung khớp 001 + 002 + 003 | Kiểm tra tệp; chưa chứng minh schema PostgreSQL tương đương |
| OpenAPI | YAML/unique keys/internal refs PASS; Redocly 0 error, 83 warning | phase02-openapi.txt, phase02-openapi-lint.txt |

Tất cả tệp bằng chứng ở src/logs, bị loại Git/Docker; không coi test skipped là PASS. 83 warning OpenAPI chủ yếu là quy tắc mô tả/operationId của hợp đồng nhiều phase; chưa xử lý các endpoint ngoài Phase 02.

Các lệnh đã chạy (từ thư mục gốc, trừ nhóm PHPUnit chạy tại src/backend):

```powershell
# Baseline trước sửa
php vendor/bin/phpunit --testsuite unit --no-coverage
php vendor/bin/phpunit --testsuite integration --no-coverage

# Kết quả cuối, chạy tại src/backend
php vendor/bin/phpunit --testsuite unit --no-coverage --log-junit ../../logs/phase02-unit.xml
php vendor/bin/phpunit --testsuite integration --no-coverage --log-junit ../../logs/phase02-integration.xml

# Từ gốc
php src/backend/bin/smoke.php
php src/frontend/tests/smoke.php
php src/frontend/tests/accounts.php --security-only
php src/frontend/tests/accounts.php
php src/backend/bin/sync-provinces.php --env=local --source=fixture --dry-run
php src/backend/bin/migrate.php --env=local
php src/backend/bin/migrate.php --env=test
php src/backend/bin/db-check.php --env=local
php src/backend/bin/db-check.php --env=base
php src/backend/bin/db-inspect.php --env=base
php src/backend/bin/mail-check.php --env=base
git status --short
git remote -v
git log -3 --oneline
git ls-remote origin
git diff --cached --name-only
```

Lint PHP chạy php -l cho mọi tệp backend/frontend trừ vendor, tổng hợp số tệp/lỗi. OpenAPI dùng YAML/Redocly đã có trong cache npm local, không cài thêm dependency; parse 51 path và giải quyết 337 tham chiếu nội bộ sau cập nhật. Không tải công cụ mới. Bộ HTTP dùng server PHP thật; phần security-only không xác nhận đăng ký/đăng nhập có DB.

Trong quá trình kiểm tra có hai lỗi runner đã sửa: dừng server bằng taskkill bị treo và session.save_path mặc định XAMPP không ghi được. Smoke buộc APP_ENV=test để mọi truy vấn kiểm thử chỉ nhắm cinema_test. Các runner đóng stdin, dừng process PHP và dùng thư mục session runtime tạm riêng có đường dẫn ASCII; log/capture email vẫn ở src/logs. Thêm kiểm tra CSRF hợp lệ qua nhiều request để chứng minh session thực sự được lưu. Các lần lỗi trước không được tính là PASS.

## 4. Cổng nghiệm thu từng nhiệm vụ

| Task | Có mã và test cho nội dung | Trạng thái nghiệm thu |
|---|---|---|
| CIN-013 | Register/validation/default role/membership, email uniqueness, hash, verification expiry/reuse/resend | BLOCKED: chưa chạy DB assertions và email thật |
| CIN-014 | Opaque Bearer random/hash/TTL/revocation/logout, middleware, login limit, session server | BLOCKED: DB assertions và login E2E chưa chạy |
| CIN-015 | Generic recovery, reset hash/TTL/single-use, revoke phiên, hạn request | BLOCKED: DB/E2E và Gmail thật chưa xác minh |
| CIN-016 | GET/PATCH me, ownership/allowlist, password/email change và re-verification | BLOCKED: integration/E2E chưa chạy |
| CIN-017 | Guest/customer/staff/admin, role tách membership, staff cinema scope | BLOCKED: middleware unit PASS nhưng API/DB chưa xác minh đầy đủ |
| CIN-018 | Admin list/detail/filter/page/status/role/scope/audit, bảo vệ admin và revoke | BLOCKED: chưa chạy PostgreSQL hoặc thử cạnh tranh nhiều kết nối |
| CIN-019 | PHP/Bootstrap account/admin, CSRF/session/proxy và email abstraction | BLOCKED: HTTP bảo vệ 17/17, workflow đầy đủ và Gmail inbox chưa kiểm chứng |

AC-02: chưa đủ bằng chứng registration→verification→login→recovery qua DB và email. AC-07 phần tài khoản: có test/middleware và HTTP bảo vệ, chưa đủ bằng chứng API/DB xuyên luồng. Không đánh đạt hai AC chỉ dựa trên unit hoặc mã nguồn.

Checklist giữ đúng **68 task: DONE 12, BLOCKED 7, TODO 49**. Tổng đã nghiệm thu **12/68 ≈ 17,6%**. Chỉ sau khi bảy task thật sự đạt mới lên 19/68 ≈ 27,9%. CIN-021/CIN-025 và toàn Phase 03 giữ TODO.

## 5. Hạ tầng, dữ liệu và Git

Kiến trúc đã cập nhật theo duyệt: PHP/Bootstrap 3.4.1/HTML/CSS/JS/jQuery trên InfinityFree; PHP REST API Docker trên Render; PostgreSQL production Supabase, local Docker Desktop; Gmail API Google Cloud/OAuth 2.0; Git/GitHub; Vietnam Provinces Open API v2. O-04 đã giải quyết bằng InfinityFree. Chỉ chuẩn bị cấu hình/hướng dẫn; chưa deploy hoặc kiểm chứng hosting thật.

Git có sẵn nhánh main chưa có commit và origin đúng kho được duyệt. ls-remote thất bại kết nối GitHub nên không biết remote có lịch sử hay chưa. `.git` trong phiên chỉ được cấp quyền đọc. **Chưa stage/commit/push, chưa tạo được commit đầu an toàn**; không force-push hoặc tạo kho khác. Quét source/docs/config/seed và tập ứng viên Git bằng giá trị secret có sẵn cùng mẫu private key/OAuth/URI credential; không in giá trị. Hai vị trí lặp password local ở Compose/test cũ đã được sửa. Quét cuối phiên: 159 ứng viên Git và 14 tệp log, không phát hiện giá trị secret đã biết hoặc token thô theo mẫu kiểm tra; 0 tệp stage. Chi tiết phase02-repository-audit.txt. Đây không phải bảo đảm tuyệt đối cho mọi dạng bí mật ngoài mẫu. .env.example và composer.lock không bị ignore. Google credential JSON gốc giữ nguyên và bị loại khỏi Git/Docker, không upload.

Supabase: người dùng thông báo đã triển khai schema/seed; không giả định trống. db-check/db-inspect hiện thất bại kết nối nên **chưa xác minh lại TLS/tables/history/constraints/indexes/seed/demo/role**. Không tạo baseline migration thủ công. Không ghi SQL hoặc thay role remote. O-08 có ma trận quyền dự kiến; O-09 có session pooler 5432 qua biến môi trường nhưng chưa kiểm chứng từ Render.

Province: snapshot có sẵn kiểm tra offline đủ 34 và mapping ba tỉnh, chưa truy cập được API/documentation/điều khoản để xác nhận nguồn và độ mới. Metadata ghi rõ chưa xác minh upstream trong Phase 02. Test không phụ thuộc Internet. Có kế hoạch read-only preflight, backup, mapping UUID, SQL 002/003, verification và recovery tại PROVINCE-SYNC.md; chờ xem xét/phê duyệt trước mọi ghi Supabase. CLI sync/seed đã chặn remote trong Phase 02.

Gmail: mail-check xác nhận client ID/secret đã đặt, refresh token **THIẾU**, sender bị từ chối vì service account. Credential JSON hiện có là OAuth Web application, hướng dẫn đã chỉnh theo loại client này. Không gửi thư thật. Unit transport giả kiểm chứng OAuth exchange/MIME và lỗi provider; chưa chứng minh API gửi thật hoặc inbox. Người cấu hình cần hoàn tất OAuth với hộp thư Gmail được cấp quyền theo GMAIL-OAUTH.md, không dán secret vào cuộc trò chuyện.

## 6. Việc còn cần trước khi xem xét nghiệm thu

1. Khôi phục Docker Desktop/PostgreSQL local để cinema_dev/cinema_test kết nối; áp dụng 002/003, sync idempotent và chạy đủ 34 integration cùng E2E account. Kiểm tra thực việc giữ quan hệ nghiệp vụ, fresh schema và migration repeatability; xử lý lỗi nếu phát sinh, không giảm assertion.
2. Chạy thử cạnh tranh nhiều kết nối cho consume token/đổi quyền admin và kiểm tra Secure cookie trong HTTPS thực. HTTP local hiện chỉ chứng minh HttpOnly/SameSite và session/CSRF qua nhiều request.
3. Xác minh catalog v2 với nguồn thật và điều khoản phân phối snapshot. Không coi fixture có sẵn là dữ liệu authoritative đã kiểm chứng trong phiên này.
4. Thực hiện Supabase preflight chỉ đọc khi có kết nối; đối chiếu 001/history/seed/role. Trình kế hoạch và bản ghi ảnh hưởng trước remote migration; chưa có phê duyệt ghi.
5. Cấu hình sender OAuth Gmail hợp lệ/refresh token và kiểm tra thư thật tới hộp thư. Xác nhận mọi demo admin đã được thay mật khẩu/khóa trước khi public.
6. Khi GitHub truy cập được và `.git` có quyền ghi, kiểm tra lịch sử, quét lại tập stage rồi chuẩn bị commit phù hợp. Push cần quyền và phê duyệt xuất bản riêng.

Dừng tại cổng Phase 02. Không triển khai Render/InfinityFree, không migrate/reset/truncate Supabase, không thay quyền remote, không xóa credential gốc, không publish GitHub và không bắt đầu Phase 03.
