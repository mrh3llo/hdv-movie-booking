
**Ngày kiểm tra:** 12/12/2026

## 1. Tóm tắt triển khai

Mã MVP P1 đã có tài khoản, danh mục, suất, giữ ghế, đặt vé, thanh toán mô phỏng, vé, lịch sử và quản trị. Supabase Main đã kết nối, schema đã freeze và dữ liệu demo đã seed. Chưa triển khai/đạt E2E hosting công khai.

## 2. Rà CSDL

Gói MVP gồm 25 bảng; 004/005 P2/P3 không tham gia. Đã reconcile lịch sử 001/002/003/006 và freeze.

Kết nối DB:

- Session pooler DNS/TCP 5432 hoạt động.
- PostgreSQL 17.12, TLS require, fingerprint identity/frozen.
- Migration mới nhất: `006_mvp_simplified`.
- Main seed: 34 tỉnh, 3 rạp, 576 ghế, 126 suất, 12.096 ghế-suất, 4 user demo và 4 policy.

Hành động ngoài agent: chạy `db-check` và `db-inspect` trong PowerShell bình thường. Nếu terminal ngoài cũng không kết nối cổng 5432, dùng Session Pooler của chính Supabase Main project; không tạo project/database mới.

## 3. Rà nhiệm vụ CIN-013–042

| Task | Tình trạng | Chứng cứ hiện có | Hạn chế còn lại |
|---|---|---|---|
| CIN-013 | BLOCKED | AuthService, AuthController, verification token và mailer | Chưa xác minh token, Gmail và Main |
| CIN-014 | BLOCKED | Login/logout, opaque bearer, revoke | Chưa E2E token/Main |
| CIN-015 | BLOCKED | Password reset request/reset, rate limit | Chưa gửi Gmail thật/Main |
| CIN-016 | BLOCKED | Profile/password/email endpoints và trang | Chưa xác minh ownership/Main |
| CIN-017 | BLOCKED | RBAC middleware, staff cinema scope | Chưa test 401/403/E2E |
| CIN-018 | BLOCKED | AdminUserController, trang admin users | Chưa test Main/rbac |
| CIN-019 | BLOCKED | Trang auth/profile/admin | Chưa E2E |
| CIN-020 | IN_PROGRESS | AdminCatalogService + API `/admin/movies`, `/admin/genres` | Chưa Main/integration |
| CIN-021 | IN_PROGRESS | Province, cinema/auditorium/seat/seat-type APIs | Catalog live 34 tỉnh chưa Main |
| CIN-022 | IN_PROGRESS | Admin screening API, exclusion `screenings_no_overlap` | Chưa integration overlap |
| CIN-023 | IN_PROGRESS | Base price, screening seat price snapshot, seat multiplier | Chưa test giá Main |
| CIN-024 | IN_PROGRESS | `/api/v1/movies`, detail, genre/search/status | Chưa dữ liệu Main |
| CIN-025 | IN_PROGRESS | `/api/v1/cinemas`, detail, screenings theo query | Chưa dữ liệu Main |
| CIN-026 | IN_PROGRESS | Cinema policy public/admin APIs | Chưa CRUD integration |
| CIN-027 | IN_PROGRESS | Trang phim/rạp/suất và admin catalog | Chưa E2E Main |
| CIN-028 | IN_PROGRESS | Seat layout endpoint và chọn ghế | Chưa concurrency Main |
| CIN-029 | IN_PROGRESS | Transaction hold, FOR UPDATE, 10 phút, cleanup expired | Chưa concurrency test |
| CIN-030 | IN_PROGRESS | Booking tạo từ hold, owner check, server price snapshot | Chưa Main test |
| CIN-031 | IN_PROGRESS | Payment idempotency; server điều khiển SUCCESS/PENDING/FAILED | Chưa payment integration |
| CIN-032 | IN_PROGRESS | Expire hold/booking cleanup, failed payment giải phóng ghế | Chưa late-payment test |
| CIN-033 | IN_PROGRESS | Ticket per item, unique code, inserted ticket check | Chưa duplicate concurrency test |
| CIN-034 | IN_PROGRESS | Email post-commit, status PENDING/SENT/FAILED | Chưa inbox proof |
| CIN-035 | IN_PROGRESS | `/admin/bookings`, `/admin/tickets` | Chưa RBAC Main test |
| CIN-036 | IN_PROGRESS | Seat page, 409 UI flash, countdown checkout | Chưa E2E |
| CIN-037 | IN_PROGRESS | Checkout mô phỏng | Chưa trạng thái pending/late E2E |
| CIN-038 | IN_PROGRESS | History/tickets pages | Chưa Main/E2E |
| CIN-039 | IN_PROGRESS | Admin catalog/bookings/users pages | Chưa CRUD form đầy đủ và Main |
| CIN-040 | IN_PROGRESS | Bootstrap 3, loading/empty/error cơ bản | Chưa kiểm desktop/mobile thực |
| CIN-041 | IN_PROGRESS | Unit/security smoke có bằng chứng | Thiếu integration/concurrency/E2E |
| CIN-042 | IN_PROGRESS | README/API/source/frontend đã cập nhật | Chưa MVP local acceptance |
| CIN-043 | IN_PROGRESS | Dockerfile/cloud config/health/router tồn tại | Chưa build/deploy |
| CIN-044 | BLOCKED | Schema candidate/documentation | Chờ Main inspection/migration approval/freeze |
| CIN-045 | BLOCKED | API Render configuration | Chờ platform access và Main |
| CIN-046 | BLOCKED | Frontend htdocs/InfinityFree structure | Chờ Render URL/upload |
| CIN-047 | BLOCKED | E2E scripts/structure | Chờ hosted Main/API |
| CIN-048 | IN_PROGRESS | Deployment guides và rollback docs | Chờ actual platform evidence |

## 4. Kiểm thử

- Unit: 56 tests, 153 assertions, PASS.
- Backend/front-end PHP lint: không phát hiện parse/fatal lỗi.
- Frontend security: 50 checks, PASS.
- Frontend smoke: một phần PASS; các kiểm tra phụ thuộc DB/health FAIL do Main/DNS.
- Integration Main: 32 tests, 156 assertions, PASS.
- Gmail: cấu hình tồn tại; chưa có inbox proof mới trong phiên này.
- Province v2: API upstream trả 34 tỉnh; việc sync live vào Main chưa thực hiện.

Các scenario còn thiếu integration: đồng thời giữ ghế, hết hạn giữ ghế, ownership booking, payment failure/pending, idempotency, duplicate ticket, email failure, customer E2E, admin restriction và Main fingerprint.

## 5. Tiến độ

- Progress dự án gốc: 68 task; DONE 12/68 (17,6%).
- Đề xuất trạng thái hiện tại: DONE 12, IN_PROGRESS 24, BLOCKED 12, DEFERRED 20.
- MVP revised: Phase 00–05 và deployment là mục tiêu; các task P2/P3 được DEFERRED.

Không có task nào ở nhóm bắt buộc được đánh DONE chỉ từ controller/page/file.

## 6. Hạn chế và hành động người dùng

Người dùng cần:

1. Rotate DB password và Gmail refresh token đã từng xuất hiện trong transcript/terminal; cập nhật secret mới trên Render/hosting, không commit.
2. Tạo Render Web Service theo repository/branch/Dockerfile trong guide; nhập DB/Gmail/FRONTEND environment variables.
3. Sau API Render hoạt động, cấu hình URL thực tại `src/frontend/htdocs/config/app.php` hoặc API_BASE_URL.
4. Upload nguyên `src/frontend/htdocs/` lên InfinityFree.
5. Chạy toàn bộ workflow công khai và đối chiếu Gmail Sent/Inbox.

Không ghi hosted verification thành PASS cho tới khi có URL công khai, health/API/Main/Gmail/E2E thực tế.
