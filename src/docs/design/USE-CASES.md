# USE CASE VÀ LUỒNG NGHIỆP VỤ — Phase 00

> CIN-003 (phần use case và activity). Nguồn: `DAC-TA-CHUC-NANG-HE-THONG-DAT-VE-XEM-PHIM.md` (FR-01–40), `SYSTEM-OVERVIEW.md`. Quy tắc trạng thái chi tiết ở `DATA-MODEL.md`.

## 1. Tác nhân

| Tác nhân | Loại | Quyền chính |
|---|---|---|
| Khách vãng lai | Người | Xem phim, rạp, suất, quy định, tin tức, ưu đãi; đăng ký, đăng nhập, khôi phục mật khẩu |
| Khách hàng | Người (đã xác thực) | Toàn bộ quyền công khai + giữ ghế, đặt vé, thanh toán, xem vé/lịch sử, sửa hồ sơ, gửi yêu cầu thuê rạp |
| Thành viên VIP | Khách hàng có gói hiệu lực | Quyền khách hàng + ưu đãi theo hạng (P2). **Không** phải vai trò quản trị |
| Nhân viên rạp | Người (STAFF) | Kiểm tra/sử dụng vé tại rạp được phân công (P2) |
| Quản trị viên | Người (ADMIN) | Quản lý dữ liệu, lịch chiếu, đơn/vé, tài khoản, nội dung, thuê rạp, thống kê |
| Dịch vụ email | Hệ thống ngoài | Gửi email xác minh, khôi phục, vé |
| Dịch vụ thanh toán | Hệ thống ngoài | MVP: mô phỏng trong API; P3: cổng thật |

## 2. Sơ đồ use case

```mermaid
flowchart LR
  G[Khách vãng lai]
  C[Khách hàng]
  V[Thành viên VIP]
  S[Nhân viên rạp]
  A[Quản trị viên]

  subgraph Public["Công khai"]
    UC01((Xem phim đang/sắp chiếu))
    UC02((Tìm kiếm, lọc phim))
    UC03((Xem chi tiết phim))
    UC04((Chọn rạp theo tỉnh))
    UC05((Xem lịch chiếu rạp))
    UC06((Xem quy định rạp))
    UC07((Đăng ký / xác minh email))
    UC08((Đăng nhập / khôi phục mật khẩu))
  end

  subgraph Booking["Đặt vé (P1)"]
    UC10((Chọn suất và sơ đồ ghế))
    UC11((Giữ ghế tạm thời))
    UC12((Tạo đơn và xác nhận giá))
    UC13((Thanh toán mô phỏng))
    UC14((Nhận vé điện tử qua email))
    UC15((Xem vé và lịch sử đơn))
  end

  subgraph Account["Tài khoản (P1)"]
    UC20((Xem/sửa hồ sơ))
    UC21((Đổi mật khẩu / đổi email))
  end

  subgraph Admin["Quản trị (P1)"]
    UC30((Quản lý phim, thể loại))
    UC31((Quản lý rạp, phòng, ghế))
    UC32((Quản lý suất chiếu))
    UC33((Quản lý giá vé))
    UC34((Quản lý đơn và vé))
    UC35((Quản lý người dùng, phân quyền))
    UC36((Quản lý quy định))
  end

  G --> UC01 & UC02 & UC03 & UC04 & UC05 & UC06 & UC07 & UC08
  C --> UC10 & UC11 & UC12 & UC13 & UC14 & UC15 & UC20 & UC21
  V -.kế thừa.-> C
  A --> UC30 & UC31 & UC32 & UC33 & UC34 & UC35 & UC36
  S --> UC34
```

## 3. Danh sách use case

| ID | Use case | Tác nhân | FR | Ưu tiên |
|---|---|---|---|---|
| UC-01 | Xem phim đang chiếu / sắp chiếu | Guest, Customer | FR-01, FR-02 | P1 |
| UC-02 | Tìm kiếm và lọc phim | Guest, Customer | FR-04 | P1 |
| UC-03 | Xem chi tiết phim | Guest, Customer | FR-03 | P1 |
| UC-04 | Chọn tỉnh/thành và rạp | Guest, Customer | FR-05 | P1 |
| UC-05 | Xem lịch chiếu tại rạp | Guest, Customer | FR-06 | P1 |
| UC-06 | Xem quy định tại rạp | Guest, Customer | FR-17 | P1 |
| UC-07 | Đăng ký và xác minh email | Guest | FR-09 | P1 |
| UC-08 | Đăng nhập, đăng xuất | Guest, Customer, Staff, Admin | FR-10 | P1 |
| UC-09 | Khôi phục mật khẩu qua email | Guest | FR-11 | P1 |
| UC-10 | Xem/sửa hồ sơ, đổi email và xác minh lại | Customer | FR-12 | P1 |
| UC-11 | Đổi mật khẩu | Customer | FR-12 | P1 |
| UC-12 | Chọn suất chiếu và xem sơ đồ ghế | Customer (đã đăng nhập để giữ ghế) | FR-21, FR-22 | P1 |
| UC-13 | Giữ ghế tạm thời | Customer | FR-22 | P1 |
| UC-14 | Tạo đơn từ lượt giữ, chốt giá | Customer | FR-23 | P1 |
| UC-15 | Thanh toán mô phỏng | Customer | FR-24 | P1 |
| UC-16 | Nhận vé điện tử và email | Customer | FR-25 | P1 |
| UC-17 | Xem vé và lịch sử đơn | Customer | FR-26 | P1 |
| UC-18 | Quản lý phim và thể loại | Admin | FR-31 | P1 |
| UC-19 | Quản lý tỉnh, rạp, phòng, ghế, loại ghế | Admin | FR-32 | P1 |
| UC-20 | Quản lý suất chiếu, chống trùng lịch | Admin | FR-33 | P1 |
| UC-21 | Quản lý giá vé | Admin | FR-34 | P1 |
| UC-22 | Tra cứu đơn/vé, xử lý sai lệch | Admin, Staff | FR-35 | P1 |
| UC-23 | Quản lý người dùng, khóa/mở, cấp quyền | Admin | FR-36 | P1 |
| UC-24 | Quản lý quy định | Admin | FR-39 (P1) | P1 |
| UC-25 | Xem hạng thành viên, đăng ký/gia hạn VIP | Customer | FR-14, FR-15 | P2 |
| UC-26 | Xem và áp dụng ưu đãi | Customer | FR-19, FR-20 | P2 |
| UC-27 | Xem tin tức | Guest, Customer | FR-18 | P2 |
| UC-28 | Gửi yêu cầu thuê rạp, xem lịch sử | Customer | FR-16, FR-27 | P2 |
| UC-29 | Duyệt/từ chối yêu cầu thuê rạp | Admin | FR-38 | P2 |
| UC-30 | Gửi lại vé | Customer | FR-28 | P2 |
| UC-31 | Kiểm tra và sử dụng vé tại rạp | Staff | FR-30 | P2 |
| UC-32 | Xem thống kê doanh thu, vé, lấp đầy | Admin | FR-40 | P2 |
| UC-33 | Xem rạp đặc biệt và thông tin 3D | Guest, Customer | FR-07, FR-08 | P2 |
| UC-34 | Thanh toán thật / hoàn tiền / SMS | — | FR-24 P3, FR-29, FR-11 P3 | P3 |

## 4. Luồng chi tiết các use case đặt vé

### UC-04/UC-05 — Chọn rạp và lịch chiếu

- **Tiền điều kiện:** không cần đăng nhập.
- **Luồng chính:** chọn tỉnh → API trả rạp đang hoạt động → chọn rạp → chọn ngày → API trả phim và suất `OPEN` còn hiệu lực.
- **Ngoại lệ:** tỉnh không có rạp → danh sách rỗng kèm thông báo; suất đã qua giờ bắt đầu không hiển thị là đặt được.
- **Hậu điều kiện:** khách thấy giờ, phòng, định dạng, giá từ API.

### UC-12/UC-13 — Chọn và giữ ghế

- **Tiền điều kiện:** đã đăng nhập; suất `OPEN`, chưa tới giờ bắt đầu; phòng đang hoạt động.
- **Luồng chính:**
  1. Website gọi `GET /screenings/{id}/seats`; API trả sơ đồ, loại ghế, giá, trạng thái hiệu lực (lượt giữ hết hạn được coi là trống).
  2. Khách chọn tối đa 8 ghế.
  3. Website gọi `POST /seat-holds` kèm `screeningId`, `seatIds`.
  4. API mở transaction, khóa và cập nhật các hàng `screening_seats` từ `AVAILABLE` sang `HELD`; nếu số hàng cập nhật khác số ghế yêu cầu thì rollback toàn bộ.
  5. API tính tiền theo giá đã chốt của suất, trả `holdId`, `expiresAt`, `totalAmount`.
- **Ngoại lệ:** ghế đã bị giữ/bán → `409 SEAT_UNAVAILABLE`, không giữ một phần; khách tải lại sơ đồ.
- **Hậu điều kiện:** ghế thuộc một lượt giữ duy nhất, hết hạn sau 10 phút.

### UC-14 — Tạo đơn

- **Tiền điều kiện:** sở hữu lượt giữ còn hiệu lực, chưa bị dùng cho đơn khác.
- **Luồng chính:** khách xác nhận thông tin liên hệ → `POST /bookings` với `holdId`, `contactName`, `contactEmail` → API kiểm tra chủ sở hữu và hạn giữ → chốt giá từ server → tạo `bookings` + `booking_items` → chuyển lượt giữ sang `CONSUMED` → đơn `PENDING_PAYMENT` có hạn thanh toán.
- **Ngoại lệ:** lượt giữ hết hạn → `422 HOLD_EXPIRED`; gọi lặp cùng `holdId` → trả đơn đã tạo (idempotent), không tạo đơn thứ hai.
- **Hậu điều kiện:** giá trong đơn là ảnh chụp, không phụ thuộc client.

### UC-15 — Thanh toán mô phỏng

- **Tiền điều kiện:** đơn `PENDING_PAYMENT` của chính khách, chưa quá hạn.
- **Luồng chính:** `POST /bookings/{id}/payments` kèm `Idempotency-Key` → API tạo `payments` PENDING → driver mô phỏng trả kết quả → API xử lý trong transaction.
- **Nhánh thành công:** payment `SUCCESS`; đơn `CONFIRMED`; `screening_seats` `HELD → SOLD`; phát hành đúng một vé mỗi ghế; commit; sau commit xếp hàng gửi email.
- **Nhánh thất bại xác định:** payment `FAILED`; đơn `FAILED`; giải phóng ghế; không tạo vé.
- **Nhánh chưa xác định:** payment `REVIEW_REQUIRED`; **không** giải phóng ghế, **không** phát hành vé; ghi audit log để đối soát.
- **Gọi lặp:** cùng `Idempotency-Key` trả nguyên kết quả cũ, không thu tiền/không tạo vé lần hai.
- **Hậu điều kiện:** trạng thái đơn, thanh toán, ghế, vé nhất quán trong cùng transaction.

### UC-16 — Nhận vé và email

- **Tiền điều kiện:** đơn `CONFIRMED`.
- **Luồng chính:** API tạo vé trong transaction; sau commit ghi `email_deliveries` và gửi tới email đã xác minh.
- **Ngoại lệ:** gửi lỗi → `email_deliveries.status=FAILED`, vé vẫn hợp lệ và hiển thị trong tài khoản; retry có giới hạn.
- **Hậu điều kiện:** không có vé trùng khi retry hoặc callback lặp.

### UC-10/UC-11 — Hồ sơ và mật khẩu

- Chỉ thao tác trên tài khoản của chính mình (`/me`).
- Đổi email → email mới ở trạng thái chưa xác minh, gửi token xác minh; đặt vé yêu cầu email đã xác minh.
- Đổi mật khẩu → xác thực mật khẩu hiện tại, thu hồi toàn bộ token khác.

### UC-22 — Tra cứu đơn/vé (quản trị)

- Lọc theo mã, khoảng thời gian, trạng thái, rạp; xem chi tiết thanh toán và nhật ký.
- Không có endpoint sửa kết quả thanh toán. Sai lệch xử lý bằng bản ghi đối soát + audit log.

## 5. Activity — Luồng đặt vé

```mermaid
flowchart TD
  subgraph Customer["Khách hàng"]
    A1[Chọn phim hoặc rạp]
    A2[Chọn ngày và suất]
    A3[Đăng nhập nếu chưa]
    A4[Chọn ghế]
    A5[Xác nhận liên hệ và tổng tiền]
    A6[Chọn thanh toán]
    A7[Xem vé/lịch sử]
  end

  subgraph Website["Website PHP"]
    W1[Gọi API lấy suất]
    W2[Hiển thị sơ đồ ghế, đồng hồ giữ]
    W3[Gọi API giữ ghế]
    W4[Hiển thị lỗi 409, tải lại ghế]
    W5[Gọi API tạo đơn]
    W6[Gọi API thanh toán]
    W7[Hiển thị trạng thái chờ]
  end

  subgraph API["RESTful API"]
    S1{Suất mở bán?}
    S2{Giữ đủ ghế?}
    S3{Giữ còn hạn?}
    S4{Kết quả thanh toán?}
    S5[Chốt đơn, bán ghế, phát hành vé]
    S6[Đánh dấu REVIEW_REQUIRED]
    S7[Giải phóng ghế]
  end

  subgraph Data["PostgreSQL"]
    D1[(screening_seats)]
    D2[(bookings, payments)]
    D3[(tickets)]
  end

  subgraph Mail["Email"]
    M1[Gửi vé sau commit]
  end

  A1 --> W1 --> S1
  S1 -- Không --> A2
  S1 -- Có --> A2 --> A3 --> W2 --> A4 --> W3 --> S2
  S2 -- Không --> W4 --> A4
  S2 -- Có --> D1 --> A5 --> W5 --> S3
  S3 -- Hết hạn --> S7 --> W4
  S3 -- Hợp lệ --> D2 --> A6 --> W6 --> S4
  S4 -- Thành công --> S5 --> D1
  S5 --> D3 --> M1 --> A7
  S4 -- Thất bại xác định --> S7 --> A4
  S4 -- Chưa xác định --> S6 --> W7
  W7 --> W6
```

## 6. Quy tắc nghiệp vụ áp dụng

Tham chiếu BR-01…BR-12 trong đặc tả. Bổ sung cách hiểu khi triển khai:

- BR-01: "chưa qua thời điểm đóng bán" được hiểu là `starts_at > now()`; không có cấu hình đóng bán sớm ở P1.
- BR-03: thực thi bằng khóa hàng trên `screening_seats` + ràng buộc duy nhất `(screening_id, seat_id)`.
- BR-04: hạn giữ do server tính; client chỉ hiển thị đồng hồ đếm ngược, không quyết định hết hạn.
- BR-07: idempotency ở hai lớp — `bookings.hold_id` duy nhất và `payments(booking_id, idempotency_key)` duy nhất.
- BR-11: xóa mềm bằng `is_active`/trạng thái, không `DELETE` dữ liệu đã tham chiếu.
