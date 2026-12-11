# DECISION LOG — Hệ thống đặt vé xem phim

> CIN-002. Mỗi quyết định có trạng thái rõ ràng: **DECIDED** (đã chốt trong phạm vi đồ án), **PROPOSED** (đề xuất đang dùng, cần người dùng xác nhận trước khi coi là yêu cầu chính thức), **OPEN** (chưa có thông tin để chốt, không được tự coi là đã duyệt).

Ngày lập: 11/12/2026. Người lập: agent triển khai. Mọi thay đổi quyết định phải ghi thêm dòng vào bảng lịch sử ở mục 4, không sửa lặng lẽ.

## 1. Quyết định kỹ thuật

| ID | Nội dung | Quyết định | Trạng thái | Lý do / ảnh hưởng |
|---|---|---|---|---|
| D-01 | Ngôn ngữ và framework back-end | PHP 8.2 thuần, không framework; router, DI tối giản tự viết trong `src/backend` | DECIDED | Yêu cầu môn học là PHP; máy phát triển có PHP 8.2.12. Không thêm framework để tránh phụ thuộc ngoài phạm vi môn học. |
| D-02 | Front-end | PHP render phía máy chủ + HTML/CSS/JS + Bootstrap 3.4.1 + jQuery 3.x (asset cục bộ, không CDN khi chạy demo) | DECIDED | Bootstrap 3.4.1 là bản cuối của nhánh 3, đúng yêu cầu; jQuery cần cho component Bootstrap 3. |
| D-03 | Luồng giao tiếp front-end → API | Website PHP gọi API bằng cURL phía máy chủ. JavaScript trình duyệt chỉ gọi endpoint cùng origin của website; website chuyển tiếp sang API | DECIDED | Tránh CORS, không đưa token API vào JS, phù hợp mô tả "endpoint trung gian cùng origin" trong SYSTEM-OVERVIEW mục 2. API vẫn là nguồn quyết định cuối cùng. |
| D-04 | Cơ chế xác thực | Bearer token mờ (opaque) 32 byte ngẫu nhiên; lưu SHA-256 trong bảng `auth_tokens`; hạn 7 ngày; thu hồi khi đăng xuất hoặc đổi mật khẩu | DECIDED (duyệt 11/12/2026) | Token dễ thu hồi, không phụ thuộc cookie/CORS, đơn giản hơn JWT (không cần quản lý khóa, thu hồi tức thời). Chỉ ảnh hưởng lớp Auth nếu người dùng đổi sang session/JWT. |
| D-05 | Băm mật khẩu | `password_hash()` với `PASSWORD_DEFAULT` (bcrypt), `password_needs_rehash()` khi đăng nhập | DECIDED | NFR-01; API PHP chuẩn, không tự viết thuật toán. |
| D-06 | Kết nối PostgreSQL/Supabase | Chỉ Supabase Main hiện hữu qua PDO_PGSQL/TLS, prepared statement, direct hoặc session pooler 5432 | DECIDED (cập nhật 12/12/2026) | Không Supabase Test/local DB bắt buộc; target pin và live database/session role/TLS trước test. |
| D-07 | Khóa chính | UUID v4 (`gen_random_uuid()`); mã đơn `BK…`, mã vé `TK…` dạng chuỗi ngắn để tra cứu/đối chiếu | DECIDED | Không lộ số lượng bản ghi, tránh đoán id; mã ngắn dùng cho email/QR và tra cứu tại rạp. |
| D-08 | Tiền tệ | `integer` VND cho giá, `bigint` cho tổng hợp báo cáo; không dùng float | DECIDED | BR-05, tránh sai số làm tròn. |
| D-09 | Thời gian | `timestamptz`, lưu UTC; hiển thị và nhập theo `Asia/Ho_Chi_Minh` (UTC+7); API trả ISO 8601 kèm offset | DECIDED | Tránh lệch múi giờ giữa Render và Supabase. |
| D-10 | Chính sách giữ ghế | 10 phút (`SEAT_HOLD_MINUTES`), tối đa 8 ghế/đơn (`MAX_SEATS_PER_BOOKING`), đóng bán tại giờ bắt đầu suất chiếu | DECIDED (duyệt 11/12/2026) | Giá trị 10 phút là đề xuất trong BR-04; 8 ghế và mốc đóng bán là con số khởi điểm cần duyệt. |
| D-11 | Thanh toán | Driver mô phỏng phía máy chủ (`PAYMENT_DRIVER=simulated`); kết quả do server sinh và ghi nhận; không nhận thông tin thẻ. Hỗ trợ ảnh QR ngân hàng minh họa tùy chọn (`DEMO_BANK_QR_IMAGE_URL`); QR/xác nhận của khách không bao giờ là bằng chứng thanh toán; giữ điểm mở rộng cho provider thật | DECIDED (duyệt 11/12/2026) | FR-24 P1 cho phép mô phỏng; tuyệt đối không tin "thành công" do client gửi. |
| D-12 | Email | Interface `Mailer` với driver `log` (ghi `src/logs/mail.log`), `noop` (test) và `gmail` (Gmail API OAuth 2.0, gọi là `gmail_api` trong quyết định gốc); mặc định local và test là `log`/`noop`. Biến môi trường: `MAIL_PROVIDER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REFRESH_TOKEN`. Tích hợp gửi thật ở phase sau | DECIDED (kiến trúc, duyệt 11/12/2026) / OPEN (credential Gmail) | Dùng Gmail API OAuth 2.0 theo yêu cầu; driver `log`/`noop` cho phép kiểm thử luồng email mà không phụ thuộc dịch vụ ngoài. Không ghi credential vào mã nguồn hay log. |
| D-13 | Nguồn sự thật trạng thái ghế | Bảng `screening_seats` là nguồn duy nhất; giữ ghế bằng một câu `UPDATE … WHERE status='AVAILABLE'` và kiểm tra `rowCount`; lượt giữ hết hạn được coi là trống khi đọc và dọn bằng lệnh sweep | DECIDED | Một câu UPDATE có khóa hàng là cách chống bán trùng đơn giản, đúng ngay cả khi hai request đồng thời. |
| D-14 | Phân quyền | Cột `users.role` với CHECK `CUSTOMER|STAFF|ADMIN`; không tách bảng `roles`/`user_roles` ở MVP | DECIDED (duyệt 11/12/2026) | Ba vai trò cố định, không cần bảng động. Khác mô hình khái niệm (Role/UserRole) nhưng đơn giản hơn và vẫn đáp ứng FR-13/FR-36. Ghi nhận để người dùng quyết định. |
| D-15 | Thống nhất tên tài nguyên | Dùng `auditoriums` (không dùng `rooms`); dùng `/news` (không dùng `/articles`); DB `snake_case`, JSON `camelCase` | DECIDED | CIN-004 yêu cầu thống nhất hai điểm mâu thuẫn giữa các tài liệu. |
| D-16 | Quy ước API | Base `/api/v1`; thành công `{"data":…}`; danh sách thêm `meta`; lỗi `{"error":{"code","message","details"}}`; phân trang `page`/`pageSize` (mặc định 20, tối đa 100) | DECIDED | Thống nhất hợp đồng, dễ kiểm thử; chi tiết tại `src/docs/api/API-CONTRACT.md`. |
| D-17 | Migration | Main read-only preflight, một gói review được duyệt trước DDL, postflight rồi freeze | DECIDED (cập nhật 12/12/2026) | Không chạy schema.sql/001 lên Main đã có dữ liệu, không baseline thiếu bằng chứng; runner cũ bị dừng, DDL sau freeze cần phê duyệt mới. |
| D-18 | Kiểm thử | Unit offline; integration/HTTP/concurrency chỉ Main đã xác minh identity/freeze, rollback hoặc fixture và cleanup riêng | DECIDED (cập nhật 12/12/2026) | Không migration/reset/truncate/global seed trong setup, không đổi records thật để đạt test; skipped không là PASS. |
| D-19 | Máy chủ phát triển | API: `php -S 127.0.0.1:8080 -t src/backend/public src/backend/public/router.php`; website: `php -S 127.0.0.1:8081 -t src/frontend/htdocs src/frontend/tests/router.php` | DECIDED (cập nhật 12/12/2026) | Đặt API_BASE_URL=http://127.0.0.1:8080 trong biến tiến trình frontend khi phát triển; router mô phỏng chặn nội bộ, PHP built-in không đọc .htaccess. |
| D-20 | Triển khai | InfinityFree frontend PHP SSR; Render PHP RESTful Docker cloud build; chỉ Supabase Main | DECIDED (cập nhật 12/12/2026) | Nguồn frontend duy nhất src/frontend/htdocs; cấu hình URL Render ở config/app.php rồi copy nguyên nội dung vào htdocs, gồm .htaccess. Không gói deploy riêng/file phụ thuộc ngoài docroot/secret; test ngoài htdocs. Chưa deploy thật. |
| D-21 | Ảnh poster | MVP lưu `poster_url` do quản trị nhập, không upload tệp | DECIDED (duyệt 11/12/2026) | Giảm phạm vi kiểm tra tệp ở P1; nếu cần upload sẽ bổ sung ở Phase 08 cùng validate MIME/kích thước. |
| D-22 | Tra cứu đơn/vé | API dùng UUID; mã `booking_code`/`ticket_code` dùng cho email, QR, tra cứu của quản trị/nhân viên | DECIDED | Tách định danh kỹ thuật khỏi mã nghiệp vụ. |

## 2. Phạm vi ưu tiên

| Mức | Nội dung | Trạng thái |
|---|---|---|
| P1 | Phim, rạp, phòng/ghế, suất, giá, tài khoản, phân quyền, giữ ghế, đơn, thanh toán mô phỏng, vé/email, lịch sử, quy định, quản trị cơ bản | Theo ROADMAP Phase 01–06 |
| P2 | Rạp đặc biệt/3D, VIP, ưu đãi, tin tức, thuê rạp, gửi lại vé, kiểm vé, thống kê | Phase 07–08, chưa bắt đầu |
| P3 | Thanh toán thật, SMS, hủy/hoàn tiền | Phase 09, chỉ khi được duyệt |

P2 không bị loại khỏi đề tài. Không triển khai P2/P3 trước Phase 07.

## 3. Quyết định còn mở và blocker

| ID | Nội dung | Ảnh hưởng | Trạng thái / cần gì để gỡ |
|---|---|---|---|
| O-01 | Supabase hiện hữu | Kiểm tra schema/seed/migration trước rollout | Người dùng đã triển khai schema và seed. Kiểm tra read-only mới bị chặn kết nối; không suy đoán database trống hoặc chạy lại 001. Xem PROVINCE-SYNC.md. |
| O-02 | Yêu cầu DB local/Test cũ | Không còn là phụ thuộc | ĐÃ HỦY theo quyết định 12/12/2026; không yêu cầu Docker Desktop hoặc project Test. Main hiện bị chặn DNS, ghi riêng ở O-01. |
| O-03 | Gmail API OAuth | CIN-013, CIN-015, CIN-019 và deploy | Người dùng đã cấu hình đủ sender/client ID/secret/refresh token, preflight cấu trúc đạt. Gửi tới sender dừng cURL 7; chưa có token exchange/API/inbox proof, không yêu cầu cấp lại credential do lỗi mạng. |
| O-04 | Hosting website PHP | CIN-046 | ĐÃ GIẢI QUYẾT: InfinityFree được người dùng duyệt trong Phase 02. Chuẩn bị SSR, cURL, Apache/rewrite, session, HTTPS và API_BASE_URL; chưa deploy. |
| O-05 | Giá vé, thời hạn giữ ghế, số ghế tối đa, mốc đóng bán | D-10, dữ liệu seed | **ĐÃ DUYỆT:** 10 phút, tối đa 8 ghế/đơn, đóng bán tại giờ bắt đầu; giá seed 75.000đ (2D) / 95.000đ (3D). |
| O-06 | Tên thương hiệu, logo, dữ liệu phim/rạp thật | Giao diện, seed | **ĐÃ DUYỆT phạm vi:** dùng dữ liệu hư cấu, ghi rõ là giả lập; thay bằng dữ liệu thật khi người dùng cung cấp. |
| O-07 | Thanh toán thật, SMS, hủy/hoàn tiền | Phase 09 | **OPEN.** Chỉ triển khai P3 khi được duyệt. |
| O-08 | Runtime role tối thiểu | Bảo mật Supabase | Đã có ma trận quyền Phase 02 tại SUPABASE-SETUP.md, tách runtime và migration. Chưa xác minh lại role hiện tại hoặc đổi quyền remote; cần phê duyệt riêng. |
| O-09 | Render–Supabase | CIN-044/CIN-045 | Chuẩn bị session pooler cổng 5432 và TLS qua DB_* cấu hình được. Chưa deploy nên chưa có bằng chứng kết nối từ Render. |

Quyết định không dùng Git đã bị thay thế bởi phê duyệt Phase 02. Kho Git đã có nhưng chưa commit; origin đúng kho được duyệt. Mạng GitHub lỗi và .git chỉ đọc trong phiên này: chưa inspect được remote history, chưa stage/commit/push. Không tự ghi đè lịch sử.

## 4. Lịch sử thay đổi

| Ngày | ID | Nội dung | Người quyết định |
|---|---|---|---|
| 11/12/2026 | D-01…D-22 | Khởi tạo decision log cho Phase 00 | Agent (chờ người dùng duyệt các mục PROPOSED) |
| 11/12/2026 | D-04, D-06, D-10, D-14, D-18, D-21 | Người dùng duyệt; chuyển PROPOSED → DECIDED | Người dùng |
| 11/12/2026 | D-11 | Duyệt thanh toán mô phỏng; bổ sung ảnh QR ngân hàng minh họa tùy chọn, QR không phải bằng chứng thanh toán | Người dùng |
| 11/12/2026 | D-12 | Chốt Gmail API OAuth 2.0 làm provider thật; log/noop cho local/test | Người dùng |
| 11/12/2026 | D-20 | Duyệt API trên Render + Supabase; hosting website vẫn OPEN | Người dùng |
| 11/12/2026 | Phạm vi | Bỏ yêu cầu Git/.gitignore; dùng `.env`/`.env.example` để tách secrets; không init/commit/push/upload | Người dùng |
| 11/12/2026 | O-05, O-06 | Duyệt giá trị chính sách và dữ liệu giả lập | Người dùng |
| 11/12/2026 | O-01 | Kết nối Supabase read-only thành công qua PDO_PGSQL (TLS, PostgreSQL 17.12); chưa migrate/seed trên Supabase | Agent |
| 11/12/2026 | O-02 | Docker PostgreSQL local healthy; `cinema_dev` + `cinema_test` sẵn sàng; migration và seed đã chạy | Agent |
| 11/12/2026 | D-19 | Bổ sung router script cho API và website; sửa phục vụ `/assets/*` và 404 | Agent |

## 5. Bổ sung phạm vi được duyệt trong Phase 02 (11/12/2026)

- Git/GitHub: dùng kho https://github.com/mrh3llo/hdv-movie-booking.git ; thay quyết định không Git ở Phase 01. Cập nhật bằng chứng CIN-006, không thêm task.
- O-04 chốt InfinityFree. Công nghệ frontend giữ PHP, Bootstrap 3.4.1, HTML/CSS/JS/jQuery; không phụ thuộc Docker/Composer CLI/worker tại hosting.
- Danh mục hành chính dùng Vietnam Provinces Open API v2, sync về PostgreSQL, giữ UUID và quan hệ. Nền tảng sync thuộc phạm vi bổ sung Phase 02; CRUD/lọc rạp đầy đủ vẫn Phase 03.
- D-05 triển khai giới hạn mật khẩu mới 8–72 byte UTF-8 để bcrypt không cắt đuôi, băm bằng PASSWORD_DEFAULT; không tự thay thuật toán. Hợp đồng và form cập nhật đồng bộ.
- Nhân viên được phân công tối đa một rạp qua users.cinema_id; NULL không có quyền vận hành rạp. Đây là nền tảng scope; nghiệp vụ kiểm vé vẫn Phase 08.
- Hạng STANDARD độc lập role và được biểu diễn trong UserSummary; chưa tạo gói VIP/subscription (Phase 07).
- Phase 01 được người dùng nghiệm thu chính thức theo báo cáo và bằng chứng local cũ; không biến hạn chế môi trường hiện tại thành kết quả PASS.

Lịch sử bổ sung: ngày 11/12/2026, người dùng duyệt kiến trúc/Git/tỉnh v2 và triển khai CIN-013–019; agent cập nhật quyết định, không triển khai remote hoặc Phase 03.

## 6. Quyết định cuối ngày 12/12/2026

- D-23 — DECIDED: chỉ existing Supabase Main; bỏ yêu cầu Supabase Test, PostgreSQL local, Docker Desktop. Dockerfile chỉ cloud build Render. Giữ credential gốc, không yêu cầu người dùng cấu hình lại Gmail đã hoàn thành.
- D-24 — DECIDED: ưu tiên final database gate cho toàn FR/Phase 00–09, read-only trước đề nghị, user duyệt gói SQL có hash trước DDL; verify rồi freeze. Dữ liệu nghiệp vụ bình thường được phép, DDL về sau cần phê duyệt mới.
- D-25 — DECIDED: sau database freeze và acceptance Phase 02, tự tiếp CIN-020–027 rồi dừng sau cổng Phase 03; không triển khai Phase 04. Thay quy tắc dừng/chờ chuyển phase cũ trong phạm vi này.
- D-26 — PROPOSED: migration 004/005 cho cấu trúc thiếu, partial unique vé hiệu lực, lịch phòng chung và RLS/Data API boundary. Chưa được duyệt thi hành, chưa đọc Main nên chưa có fingerprint triển khai. Đặc tả/gói review: DATABASE-FINAL-SPECIFICATION.md và DATABASE-MAIN-UPDATE.md.
- D-27 — DECIDED: đơn giản hóa MVP. Loại khỏi schema triển khai 16 bảng P2/P3, không tạo VIP, promotion, rental, news, technology, redemption, cancellation/refund hoặc payment event. `006_mvp_simplified` thay kế hoạch 41 bảng; migration 004/005 cũ chỉ còn lịch sử chưa áp dụng.
- D-28 — DECIDED: Supabase Main đã kết nối qua session pooler, 25 bảng MVP đã freeze và dữ liệu demo seed; 34 tỉnh/thành và 126 suất chiếu hiện sẵn sàng. Không chạy lại schema tổng hợp.

Lịch sử: 12/12/2026, người dùng ban hành final database decision; agent cập nhật workflow Main và chuẩn bị đề nghị. Không thêm task vào checklist 68 mục hoặc nhận hoàn thành các phase tương lai từ DDL dự phòng. Báo cáo Phase 00/01/02 cũ giữ làm bằng chứng lịch sử, không là cấu hình/môi trường bắt buộc hiện tại.
