# HỢP ĐỒNG RESTful API — Phiên bản đầu (CIN-004)

> Base path `/api/v1`. Đặc tả máy đọc: `src/docs/api/openapi.yaml` (OpenAPI 3.0.3). Tài liệu này là quy ước chung, ma trận quyền và ánh xạ FR; khi hai tài liệu lệch nhau, `openapi.yaml` là chi tiết kỹ thuật, tài liệu này là quy ước nghiệp vụ.

## 1. Quy ước chung

| Nội dung | Quy ước |
|---|---|
| Định dạng | JSON UTF-8, `Content-Type: application/json` |
| Base path | `/api/v1` (health check ở `/health`, không gắn version) |
| Xác thực | `Authorization: Bearer <opaque-token>` (D-04) |
| Thời gian | ISO 8601 kèm offset, ví dụ `2026-12-11T19:30:00+07:00`; lưu UTC |
| Tiền | Số nguyên VND, tên trường `*Amount`, `price` |
| Khóa | UUID trong URL; mã nghiệp vụ (`code`) chỉ để tra cứu/hiển thị |
| Ngôn ngữ lỗi | `message` tiếng Việt cho người dùng; `code` tiếng Anh ổn định cho lập trình |
| Phiên bản | Thay đổi phá vỡ hợp đồng phải tạo `/api/v2`; bổ sung trường không phá vỡ được phép |

### 1.1. Khuôn phản hồi

Thành công, một tài nguyên:

```json
{ "data": { "id": "…" } }
```

Thành công, danh sách:

```json
{
  "data": [ { "id": "…" } ],
  "meta": { "page": 1, "pageSize": 20, "total": 57, "totalPages": 3 }
}
```

Lỗi:

```json
{
  "error": {
    "code": "SEAT_UNAVAILABLE",
    "message": "Một hoặc nhiều ghế không còn trống.",
    "details": [ { "seatId": "…", "status": "SOLD" } ]
  }
}
```

`details` chỉ xuất hiện khi hữu ích (lỗi từng trường, ghế xung đột). Không trả stack trace, tên bảng, câu SQL hay thông tin cấu hình.

### 1.2. Mã HTTP và mã lỗi

| HTTP | Mã lỗi | Dùng khi |
|---|---|---|
| 200 | — | Đọc/cập nhật thành công |
| 201 | — | Tạo tài nguyên (đăng ký, giữ ghế, đơn, thanh toán, vé) |
| 204 | — | Đăng xuất, giải phóng lượt giữ không cần nội dung |
| 400 | `VALIDATION_ERROR` | Thiếu/sai kiểu/ngoài miền dữ liệu đầu vào |
| 401 | `UNAUTHENTICATED` | Thiếu token, token hết hạn/thu hồi |
| 403 | `FORBIDDEN` | Đã xác thực nhưng sai vai trò hoặc không sở hữu tài nguyên |
| 404 | `NOT_FOUND` | Không tồn tại hoặc không được phép thấy (che giấu tài nguyên người khác) |
| 409 | `SEAT_UNAVAILABLE` | Ghế đã bị giữ/bán tại thời điểm ghi |
| 409 | `SCREENING_OVERLAP` | Suất chiếu trùng phòng |
| 409 | `EMAIL_EXISTS` | Email đã đăng ký (chỉ ở đăng ký) |
| 422 | `SCREENING_NOT_OPEN` | Suất không mở bán/đã bắt đầu |
| 422 | `HOLD_EXPIRED` | Lượt giữ hết hạn khi tạo đơn/thanh toán |
| 422 | `BOOKING_NOT_PAYABLE` | Đơn không ở trạng thái chờ thanh toán |
| 422 | `EMAIL_NOT_VERIFIED` | Chưa xác minh email mà thao tác yêu cầu |
| 422 | `SEAT_LIMIT_EXCEEDED` | Vượt số ghế tối đa mỗi đơn |
| 422 | `RULE_VIOLATION` | Vi phạm quy tắc nghiệp vụ khác (kèm `details`) |
| 429 | `RATE_LIMITED` | Vượt giới hạn đăng nhập/khôi phục/gửi email |
| 500 | `INTERNAL_ERROR` | Lỗi không mong đợi; chi tiết chỉ ghi log |

### 1.3. Phân trang, lọc, sắp xếp

- `page` (mặc định 1), `pageSize` (mặc định 20, tối đa 100).
- `sort`: tên trường camelCase, dấu `-` phía trước để giảm dần, ví dụ `sort=-createdAt`. Chỉ chấp nhận danh sách trường cho phép của từng endpoint; giá trị khác trả `400`.
- Lọc theo tham số riêng của tài nguyên; tham số lạ bị bỏ qua, giá trị sai kiểu trả `400`.

### 1.4. Quy ước bảo mật

- Bearer token lưu hash SHA-256 phía server; token thô chỉ trả một lần khi đăng nhập/đăng ký.
- Mọi endpoint `/me`, `/bookings`, `/seat-holds`, `/tickets`, `/payments` kiểm tra quyền sở hữu ở server; không dựa vào id được che giấu.
- `/admin/**` yêu cầu `ADMIN`; nhân viên `STAFF` chỉ dùng endpoint được khai báo riêng ở P2 (kiểm vé).
- Không nhận giá, tổng tiền, trạng thái thanh toán hay vai trò từ client. Trường dư bị bỏ qua; trường cấm gửi lên trả `400`.
- Giới hạn tần suất: đăng nhập, yêu cầu khôi phục, xác minh email, gửi lại vé (P2) — 429 khi vượt.
- CORS: website gọi API qua server PHP cùng origin (D-03) nên MVP không mở CORS. Nếu sau này trình duyệt gọi trực tiếp, phải khai báo origin cụ thể, không dùng `*` kèm token.
- CSRF: API dùng bearer token nên không bị CSRF; phiên website dùng cookie `HttpOnly`, `SameSite=Lax` và token CSRF cho form POST.

## 2. Ma trận quyền

| Nhóm endpoint | Guest | Customer | Staff | Admin |
|---|---|---|---|---|
| `GET /movies`, `/cinemas`, `/screenings`, `/cinema-policies` | ✔ | ✔ | ✔ | ✔ |
| `POST /auth/*`, `GET /health` | ✔ | ✔ | ✔ | ✔ |
| `GET/PATCH /me`, `POST /me/password-changes` | — | ✔ | ✔ | ✔ |
| `POST /seat-holds`, `POST /bookings`, `POST /bookings/{id}/payments` | — | ✔ | — | — |
| `GET /bookings`, `/tickets`, `/payments/{id}`, `/seat-holds/{id}` | — | ✔ (của mình) | — | — |
| `GET /admin/bookings`, `/admin/tickets` | — | — | ✔ (P2) | ✔ |
| `/admin/**` còn lại | — | — | — | ✔ |
| `POST /ticket-redemptions` (P2) | — | — | ✔ | ✔ |

## 3. Danh mục endpoint P1

| Method | Endpoint | Quyền | Mục đích |
|---|---|---|---|
| GET | `/health` | C | Kiểm tra dịch vụ và kết nối CSDL |
| GET | `/movies` | C | Danh sách phim, lọc `status`, `q`, `genre`, `format`, phân trang |
| GET | `/movies/{id}` | C | Chi tiết phim, thể loại |
| GET | `/genres` | C | Danh sách thể loại |
| GET | `/provinces` | C | Tỉnh/thành đang hoạt động |
| GET | `/cinemas` | C | Rạp theo `provinceId`, phân trang |
| GET | `/cinemas/{id}` | C | Chi tiết rạp |
| GET | `/cinemas/{id}/movies` | C | Phim có suất tại rạp theo `date` |
| GET | `/screenings` | C | Suất theo `movieId`, `cinemaId`, `date` |
| GET | `/screenings/{id}` | C | Chi tiết suất |
| GET | `/screenings/{id}/seats` | C | Sơ đồ ghế, giá, trạng thái hiệu lực |
| GET | `/cinema-policies` | C | Quy định đã công bố |
| GET | `/cinema-policies/{slug}` | C | Chi tiết quy định |
| POST | `/auth/register` | C | Đăng ký tài khoản Phổ thông + gửi xác minh |
| POST | `/auth/email-verifications` | C | Xác minh email bằng token |
| POST | `/auth/email-verification-requests` | C | Gửi lại xác minh, phản hồi chung 202 và rate limit |
| POST | `/auth/login` | C | Đăng nhập, trả bearer token |
| POST | `/auth/logout` | KH | Thu hồi token hiện tại |
| POST | `/auth/password-reset-requests` | C | Gửi yêu cầu khôi phục (luôn trả 202) |
| POST | `/auth/password-resets` | C | Đặt lại mật khẩu bằng token một lần |
| GET | `/me` | KH | Hồ sơ hiện tại |
| PATCH | `/me` | KH | Sửa họ tên, điện thoại, email (email mới cần xác minh) |
| POST | `/me/password-changes` | KH | Đổi mật khẩu, thu hồi token khác |
| POST | `/seat-holds` | KH | Giữ ghế nguyên tử |
| GET | `/seat-holds/{id}` | KH | Trạng thái và hạn giữ |
| DELETE | `/seat-holds/{id}` | KH | Giải phóng ghế |
| POST | `/bookings` | KH | Tạo đơn từ lượt giữ |
| GET | `/bookings` | KH | Lịch sử đơn của mình |
| GET | `/bookings/{id}` | KH | Chi tiết đơn, ghế, thanh toán, vé |
| POST | `/bookings/{id}/payments` | KH | Thanh toán mô phỏng (idempotency) |
| GET | `/payments/{id}` | KH | Trạng thái thanh toán của mình |
| GET | `/tickets` | KH | Vé của mình |
| GET | `/tickets/{id}` | KH | Chi tiết vé |
| GET/POST | `/admin/movies` | QT | Danh sách/tạo phim |
| GET/PATCH/DELETE | `/admin/movies/{id}` | QT | Chi tiết/sửa/ngừng công bố |
| GET/POST | `/admin/genres` | QT | Thể loại |
| GET/POST | `/admin/provinces` | QT | Tỉnh/thành |
| GET/POST | `/admin/cinemas` | QT | Rạp |
| GET/PATCH | `/admin/cinemas/{id}` | QT | Sửa/ngừng hoạt động rạp |
| GET/POST | `/admin/auditoriums` | QT | Phòng chiếu |
| GET/PATCH | `/admin/auditoriums/{id}` | QT | Sửa phòng |
| GET/POST | `/admin/auditoriums/{id}/seats` | QT | Xem/sinh sơ đồ ghế |
| PATCH | `/admin/auditoriums/{id}/seats/{seatId}` | QT | Đổi loại/trạng thái ghế (chặn nếu đã bán) |
| GET/POST | `/admin/screenings` | QT | Danh sách/tạo suất |
| GET/PATCH | `/admin/screenings/{id}` | QT | Sửa giờ/phòng/giá/trạng thái |
| GET/PATCH | `/admin/seat-types` | QT | Hệ số giá theo loại ghế |
| GET | `/admin/bookings`, `/admin/bookings/{id}` | QT | Tra cứu đơn |
| GET | `/admin/tickets`, `/admin/tickets/{id}` | QT | Tra cứu vé |
| GET | `/admin/users`, `/admin/users/{id}` | QT | Danh sách/chi tiết tài khoản |
| PATCH | `/admin/users/{id}` | QT | Khóa/mở, đổi vai trò |
| GET/POST | `/admin/policies` | QT | Quy định |
| GET/PATCH/DELETE | `/admin/policies/{id}` | QT | Sửa/ẩn quy định |

### 3.1. Payload quan trọng

**POST /auth/register**

```json
{ "fullName": "Nguyễn Văn A", "email": "a@example.com", "password": "…", "phone": "0901234567" }
```

Trả `201` kèm hồ sơ rút gọn và thông báo đã gửi xác minh. Không trả `password_hash`. Email trùng trả `409 EMAIL_EXISTS`.

**POST /auth/login** → `200`

```json
{ "data": { "token": "<opaque>", "expiresAt": "2026-12-18T19:30:00+07:00", "user": { "id": "…", "role": "CUSTOMER" } } }
```

**POST /seat-holds**

```json
{ "screeningId": "…", "seatIds": ["…", "…"] }
```

Trả `201`:

```json
{
  "data": {
    "id": "…", "status": "ACTIVE",
    "expiresAt": "2026-12-11T20:10:00+07:00",
    "screeningId": "…",
    "seats": [ { "seatId": "…", "label": "A05", "price": 75000 } ],
    "totalAmount": 150000, "currency": "VND"
  }
}
```

Ghế không còn trống → `409 SEAT_UNAVAILABLE` và **không** giữ ghế nào.

**POST /bookings**

```json
{ "holdId": "…", "contactName": "Nguyễn Văn A", "contactEmail": "a@example.com" }
```

Trả `201` đơn `PENDING_PAYMENT` với `subtotalAmount`, `discountAmount`, `totalAmount`, `expiresAt` (hạn thanh toán). Gọi lặp cùng `holdId` trả `200` đơn đã tạo.

**POST /bookings/{id}/payments** — bắt buộc header `Idempotency-Key`

```json
{ "method": "SIMULATED", "simulateOutcome": "SUCCESS" }
```

`simulateOutcome` chỉ tồn tại ở driver mô phỏng (`PAYMENT_DRIVER=simulated`); ở provider thật trường này bị bỏ. Server vẫn là bên quyết định trạng thái cuối cùng. Trả `201`:

```json
{ "data": { "id": "…", "status": "SUCCESS", "amount": 150000, "currency": "VND", "bookingStatus": "CONFIRMED", "tickets": [ { "id": "…", "code": "TK…" } ] } }
```

Lặp cùng `Idempotency-Key` trả `200` cùng kết quả, không tạo vé mới.

**GET /screenings/{id}/seats** (rút gọn)

```json
{
  "data": {
    "screeningId": "…", "movieTitle": "…", "cinemaName": "…", "auditoriumName": "Phòng 1",
    "startsAt": "2026-12-11T19:30:00+07:00", "format": "2D",
    "seatTypes": [ { "code": "STANDARD", "name": "Ghế thường" } ],
    "seats": [ { "id": "…", "label": "A05", "rowLabel": "A", "number": 5, "seatType": "STANDARD", "price": 75000, "status": "AVAILABLE" } ]
  }
}
```

`status` trả trạng thái **hiệu lực** tại thời điểm gọi: lượt giữ quá hạn được trả `AVAILABLE`.

## 4. Ánh xạ yêu cầu chức năng

| FR | Endpoint chính | Phase | Trạng thái hợp đồng |
|---|---|---|---|
| FR-01, FR-02 | `GET /movies?status=` | P1 | Đã đặc tả |
| FR-03 | `GET /movies/{id}` | P1 | Đã đặc tả |
| FR-04 | `GET /movies?q=&genre=&format=` | P1 | Đã đặc tả |
| FR-05 | `GET /provinces`, `GET /cinemas` | P1 | Đã đặc tả |
| FR-06 | `GET /cinemas/{id}/movies`, `GET /screenings` | P1 | Đã đặc tả |
| FR-07, FR-08 | `GET /cinema-technologies`, `GET /cinemas?technology=` | P2 | Chưa đặc tả chi tiết |
| FR-09 | `POST /auth/register`, `POST /auth/email-verifications` | P1 | Đã đặc tả |
| FR-10 | `POST /auth/login`, `POST /auth/logout` | P1 | Đã đặc tả |
| FR-11 | `POST /auth/password-reset-requests`, `/auth/password-resets` | P1 (email) | Đã đặc tả; SMS P3 |
| FR-12 | `GET/PATCH /me`, `POST /me/password-changes` | P1 | Đã đặc tả; xác minh email mới dùng lại `/auth/email-verifications` |
| FR-13 | Toàn bộ middleware quyền | P1 | Đã đặc tả ở mục 2 |
| FR-14, FR-15 | `GET /membership-plans`, `GET /me/membership`, `POST /me/subscriptions` | P2 | Chưa đặc tả |
| FR-16 | `POST /rental-requests` | P2 | Chưa đặc tả |
| FR-17 | `GET /cinema-policies`, `/admin/policies` | P1 | Đã đặc tả |
| FR-18 | `GET /news` | P2 | Chưa đặc tả |
| FR-19, FR-20 | `GET /promotions`, `POST /bookings/{id}/promotion-validations` | P2 | Chưa đặc tả |
| FR-21 | `GET /screenings`, `GET /screenings/{id}/seats` | P1 | Đã đặc tả |
| FR-22 | `POST /seat-holds`, `GET/DELETE /seat-holds/{id}` | P1 | Đã đặc tả |
| FR-23 | `POST /bookings` | P1 | Đã đặc tả |
| FR-24 | `POST /bookings/{id}/payments`, `GET /payments/{id}` | P1 mô phỏng | Đã đặc tả; P3 webhook chưa |
| FR-25 | Vé tạo trong giao dịch thanh toán; `GET /tickets` | P1 | Đã đặc tả |
| FR-26 | `GET /bookings`, `GET /tickets` | P1 | Đã đặc tả |
| FR-27 | `GET /rental-requests` | P2 | Chưa đặc tả |
| FR-28 | `POST /tickets/{id}/email-deliveries` | P2 | Chưa đặc tả |
| FR-29 | `POST /bookings/{id}/cancellation-requests` | P3 | Chưa đặc tả |
| FR-30 | `POST /ticket-redemptions` | P2 | Chưa đặc tả |
| FR-31 | `/admin/movies`, `/admin/genres` | P1 | Đã đặc tả |
| FR-32 | `/admin/provinces`, `/admin/cinemas`, `/admin/auditoriums`, `/admin/auditoriums/{id}/seats` | P1 | Đã đặc tả |
| FR-33 | `/admin/screenings` | P1 | Đã đặc tả |
| FR-34 | `screenings.basePrice`, `/admin/seat-types` | P1 | Đã đặc tả (hệ số theo loại ghế) |
| FR-35 | `/admin/bookings`, `/admin/tickets` | P1 | Đã đặc tả; đối soát ghi audit log |
| FR-36 | `/admin/users`, `PATCH /admin/users/{id}` | P1 | Đã đặc tả |
| FR-37 | `/admin/membership-plans`, `/admin/promotions` | P2 | Chưa đặc tả |
| FR-38 | `GET/PATCH /admin/rental-requests/{id}` | P2 | Chưa đặc tả |
| FR-39 | `/admin/policies` (P1), `/admin/news` (P2) | P1/P2 | Phần P1 đã đặc tả |
| FR-40 | `GET /admin/reports` | P2 | Chưa đặc tả |

## 5. Điểm chưa chốt của hợp đồng

| ID | Nội dung | Xử lý dự kiến |
|---|---|---|
| G-01 | Xác minh email khi đổi địa chỉ | Dùng lại `POST /auth/email-verifications` với token gắn email mới; chốt payload ở Phase 02 |
| G-02 | Mua/gia hạn VIP | Thiết kế ở Phase 07; cần quyết định thanh toán mô phỏng riêng hay dùng lại payment |
| G-03 | Webhook thanh toán thật | Chỉ Phase 09 nếu được duyệt; cần chữ ký, replay protection |
| G-04 | Đối soát thanh toán `REVIEW_REQUIRED` | Endpoint quản trị ghi nhận kết quả đối soát + audit log; không sửa trực tiếp payment |
| G-05 | Kiểm vé tại rạp | Phase 08; cần phân công nhân viên theo rạp |
| G-06 | Gửi lại vé | Phase 08; giới hạn tần suất theo user/ticket |
| G-07 | Upload poster | P1 chỉ nhận URL (D-21); upload là P2 nếu cần |
| G-08 | Đa ngôn ngữ | Không có trong P1; thông báo tiếng Việt |

## 6. Kiểm thử hợp đồng

- Mỗi endpoint P1 phải có ít nhất: một ca thành công, một ca thiếu quyền, một ca dữ liệu sai.
- Kiểm tra mã HTTP và khuôn lỗi, không chỉ nội dung.
- Kiểm tra không lộ `password_hash`, token cũ, chuỗi kết nối, stack trace.
- Kiểm tra phân trang biên (`pageSize=0`, `101`), sắp xếp không hợp lệ.
- Danh sách ca kiểm thử chi tiết ở `src/docs/design/TEST-PLAN.md`.

## Cập nhật hợp đồng Phase 02

- Tất cả payload ghi phải là JSON object, đúng kiểu; profile chỉ fullName/phone/email, đăng ký chỉ fullName/email/password/phone. Không nhận id, role, status, membershipTier, cinemaId hoặc hash từ public/profile.
- Mật khẩu mới 8–72 **byte UTF-8**, ít nhất một chữ Latin và một chữ số, không có NUL; giới hạn byte ngăn bcrypt cắt đuôi. Login từ chối dữ liệu vượt giới hạn. Cập nhật OpenAPI/form tương ứng.
- Login trả 401 INVALID_CREDENTIALS chung cho email/mật khẩu sai; chỉ sau khi đúng mật khẩu mới trả 403 EMAIL_NOT_VERIFIED hoặc ACCOUNT_LOCKED. Token 32 byte, SHA-256, TTL cấu hình (mặc định 10080 phút). Logout 204. Middleware dùng dữ liệu role/status hiện hành, thiếu/hết hạn/thu hồi trả 401.
- Resend `POST /auth/email-verification-requests` trả 202 chung; mặc định 3/email/60 phút, giới hạn IP riêng. Recovery trả 202 chung, mặc định 5/email/60 phút. Login mặc định 10/email/15 phút, IP gấp ba. Vượt ngưỡng trả 429 RATE_LIMITED và Retry-After. API thấy IP egress của frontend khi gọi qua cURL; phải kiểm tra ngưỡng phù hợp nhiều khách cùng InfinityFree trong Phase 06.
- Verification/reset hết hạn hoặc đã dùng trả 422 TOKEN_INVALID; reset thành công 204, thu hồi toàn bộ Bearer và vô hiệu verification cũ. Đổi mật khẩu giữ phiên hiện tại, thu hồi phiên khác và token recovery/verification đang chờ.
- PATCH /me trả UserSummary với meta.emailVerificationSent. Email mới chưa thay email hiện tại cho tới khi xác minh; xác minh đổi email thu hồi Bearer và token reset cũ. MembershipTier mặc định STANDARD, độc lập role; cinemaId nullable trong summary.
- ADMIN có GET list/detail và PATCH /admin/users/{userId}: status, role, cinemaId, reason. CinemaId chỉ STAFF, UUID rạp đang hoạt động hoặc NULL; đổi phạm vi cũng thu hồi phiên. Paginate page>=1, pageSize 1–100; sort chỉ -createdAt, filter role/status/q. Không trả hash. Tự khóa/tự hạ quyền bị từ chối 422; kiểm tra quản trị cuối cùng và update trong transaction có khóa bảo vệ đồng thời. Audit lưu thay đổi, không token/mật khẩu.
- STAFF chỉ được vận hành cinema_id được phân công, NULL không có quyền. Helper requireCinema là nền tảng cho endpoint rạp/kiểm vé tương lai; chưa thêm nghiệp vụ Phase 03/08. VIP không tạo quyền quản trị.
- GET /api/v1/provinces công khai trả data list {id,code,externalCode,name,divisionType,isActive}; đọc DB nội bộ, không gọi upstream mỗi request. Code có thể là HCM/HN/DN legacy hoặc số dạng chuỗi, lọc quan hệ bằng UUID; externalCode là mã v2. CRUD và lọc rạp đầy đủ vẫn Phase 03.
- Website SSR và proxy chỉ dùng route/method allowlist. Proxy login lưu Bearer vào session và bỏ token khỏi JSON trước khi trả browser; các thay đổi cần CSRF. Không lưu token trong HTML/localStorage/URL. No-store cho trang tài khoản, no-referrer cho link email. Backend không nhận cookie website làm cơ chế xác thực.

G-01 đã chốt bằng luồng xác minh email mới ở trên. Bằng chứng kiểm thử và giới hạn hiện tại xem REPORT-PHASE-02.md; hợp đồng không đồng nghĩa endpoint đã nghiệm thu.