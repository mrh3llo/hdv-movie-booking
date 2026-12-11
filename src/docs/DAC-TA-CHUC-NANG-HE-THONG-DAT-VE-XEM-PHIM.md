# ĐẶC TẢ CHỨC NĂNG HỆ THỐNG ĐẶT VÉ XEM PHIM SỬ DỤNG RESTful API

| Thông tin | Nội dung |
|---|---|
| Môn học | Phát triển ứng dụng hướng dịch vụ |
| Đề tài | Xây dựng hệ thống đặt vé xem phim sử dụng RESTful API |
| Phiên bản tài liệu | 1.0 – Đề xuất |
| Ngày | 11/12/2026 |
| Phạm vi | Website khách hàng, trang quản trị và RESTful API |
| Cơ sở xây dựng | Danh sách chức năng do người dùng tổng hợp khi tham khảo CGV; các nghiệp vụ bổ sung được đề xuất cho đồ án |

## 1. Tổng quan

### 1.1. Mục tiêu

Xây dựng hệ thống hỗ trợ khách hàng tra cứu phim, rạp, suất chiếu, chọn ghế, đặt vé trực tuyến, nhận vé điện tử và quản lý lịch sử giao dịch. Hệ thống cung cấp các RESTful API để tách biệt giao diện với xử lý nghiệp vụ và dữ liệu; đồng thời hỗ trợ quản trị phim, rạp, lịch chiếu, vé, thành viên và nội dung truyền thông.

### 1.2. Phạm vi và mức ưu tiên

- **P1 – Cốt lõi (MVP):** cần triển khai để hoàn thành luồng đặt vé và minh họa kiến trúc hướng dịch vụ.
- **P2 – Mở rộng:** triển khai sau khi MVP hoạt động ổn định.
- **P3 – Nâng cao:** tùy thời gian và khả năng tích hợp dịch vụ bên ngoài.

Đây là đặc tả đề xuất, không phải mô tả chính thức hệ thống CGV. Chưa xác định framework, CSDL, nhà cung cấp thanh toán, email/SMS, mức giá và chính sách thương mại thực tế. Các giá trị nghiệp vụ cần được cấu hình hoặc chốt trước khi triển khai.

### 1.3. Tác nhân

| Tác nhân | Quyền và trách nhiệm |
|---|---|
| Khách vãng lai | Xem phim, rạp, suất chiếu, tin tức, quy định; đăng ký/đăng nhập |
| Khách hàng | Các quyền xem công khai; đặt vé, thanh toán, nhận vé, quản lý tài khoản và lịch sử |
| Thành viên VIP | Quyền của khách hàng và ưu đãi theo gói thành viên còn hiệu lực |
| Nhân viên rạp | Tra cứu và xác nhận sử dụng vé tại rạp được phân công (P2) |
| Quản trị viên | Quản lý dữ liệu, nghiệp vụ, người dùng và báo cáo theo quyền được cấp |
| Dịch vụ bên ngoài | Email; cổng thanh toán hoặc mô phỏng; SMS tùy phạm vi |

**Lưu ý:** Phổ thông/VIP là hạng thành viên, không phải vai trò phân quyền quản trị hay loại ghế. Vai trò (RBAC), hạng thành viên và loại ghế được quản lý độc lập.

## 2. Đặc tả chức năng

Mỗi mã FR là một yêu cầu chức năng có thể truy vết sang API và kiểm thử. Các tiêu chí trong cột cuối mô tả kết quả tối thiểu cần đạt.

### 2.1. Phim

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-01 | Phim đang chiếu | P1 | Hiển thị phim đang phát hành, poster, tên, thể loại, thời lượng, phân loại độ tuổi; cho phép xem chi tiết và tìm suất chiếu còn mở bán. |
| FR-02 | Phim sắp chiếu | P1 | Hiển thị phim chưa đến ngày phát hành, ngày dự kiến; chỉ bật đặt vé trước khi đã có suất được mở bán. |
| FR-03 | Chi tiết phim | P1 | Hiển thị nội dung giới thiệu, diễn viên, đạo diễn, ngôn ngữ, định dạng, phân loại, trailer nếu có; xem rạp và suất chiếu. |
| FR-04 | Tìm kiếm và lọc | P1 | Tìm theo tên; lọc trạng thái, thể loại, định dạng; thông báo khi không có kết quả. |

### 2.2. Rạp phim

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-05 | Tất cả rạp | P1 | Chọn tỉnh/thành phố → chọn rạp đang hoạt động → xem địa chỉ, thông tin rạp và danh sách phim/suất chiếu theo ngày. |
| FR-06 | Lịch chiếu tại rạp | P1 | Chọn ngày, phim và suất chiếu; hiển thị giờ, phòng, định dạng và trạng thái mở bán; chuyển sang chọn ghế. Phim sắp chiếu chưa mở bán chỉ hiển thị thông tin nếu đã được công bố tại rạp. |
| FR-07 | Rạp đặc biệt | P2 | Giới thiệu công nghệ phòng chiếu (ví dụ IMAX, 4DX hoặc loại do quản trị cấu hình); lọc rạp có phòng tương ứng; chọn địa điểm để mở trang chi tiết rạp. Không mặc định mọi rạp đều hỗ trợ. |
| FR-08 | Trải nghiệm 3D | P2 | Giới thiệu định dạng 3D, hướng dẫn sử dụng kính và hiển thị các rạp/suất hỗ trợ 3D nếu có. |

### 2.3. Tài khoản và thành viên

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-09 | Đăng ký | P1 | Nhập họ tên, email, mật khẩu, số điện thoại nếu cần; kiểm tra trùng email, hợp lệ dữ liệu; tạo tài khoản Phổ thông. Xác minh email trước khi đặt vé. |
| FR-10 | Đăng nhập/đăng xuất | P1 | Xác thực thông tin, cấp phiên/token; đăng xuất làm mất hiệu lực phiên theo cơ chế được chọn. |
| FR-11 | Khôi phục mật khẩu | P1 email; P3 SMS | Gửi mã hoặc liên kết có thời hạn, dùng một lần; cho đặt lại mật khẩu sau xác minh; không tiết lộ email có tồn tại hay không. SMS là phương án bổ sung nếu tích hợp được. |
| FR-12 | Hồ sơ cá nhân | P1 | Xem, sửa họ tên, điện thoại; thay đổi email phải xác minh lại; đổi mật khẩu có xác thực. |
| FR-13 | Phân quyền | P1 | Kiểm tra quyền tại API; khách hàng chỉ truy cập dữ liệu của mình; quản trị/nhân viên chỉ thực hiện quyền được cấp. |
| FR-14 | Hạng thành viên | P2 | Hiển thị Phổ thông/VIP, quyền lợi, giá và thời hạn nếu áp dụng; xác định ưu đãi theo hạng hiệu lực. |
| FR-15 | Đăng ký/gia hạn VIP | P2 | Chọn gói, xác nhận và thanh toán hoặc mô phỏng; chỉ kích hoạt sau xác nhận thành công; hết hạn trở về Phổ thông nếu không gia hạn. |

### 2.4. Dịch vụ khác

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-16 | Thuê rạp | P2 | Xem dịch vụ, gửi yêu cầu gồm rạp, ngày giờ dự kiến, mục đích, số người và liên hệ; quản trị xem xét, phản hồi, xác nhận hoặc từ chối. Gửi yêu cầu không đồng nghĩa giữ phòng thành công. |
| FR-17 | Quy định tại rạp | P1 | Công bố quy định vào rạp, phân loại độ tuổi, đổi/hủy vé, giờ vào phòng và nội quy; quản trị cập nhật. |

### 2.5. Tin tức và ưu đãi

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-18 | Tin tức | P2 | Xem danh sách, chi tiết bài viết đã xuất bản, ảnh và ngày đăng. |
| FR-19 | Ưu đãi | P2 | Xem ưu đãi còn hiệu lực, điều kiện theo phim/rạp/suất/hạng thành viên; ưu đãi hết hạn không được áp dụng. |
| FR-20 | Áp dụng mã ưu đãi | P2 | Kiểm tra điều kiện, thời hạn, lượt sử dụng và khả năng kết hợp tại máy chủ; hiển thị số tiền giảm và tổng tiền mới. |

### 2.6. Vé xem phim

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-21 | Khởi tạo đặt vé | P1 | Cho phép bắt đầu từ phim hoặc rạp; chọn rạp, ngày, suất chiếu mở bán; yêu cầu đăng nhập trước khi giữ ghế. |
| FR-22 | Chọn và giữ ghế | P1 | Hiển thị sơ đồ ghế theo phòng, loại ghế, giá, trạng thái; giữ ghế có thời hạn; không cho hai khách giữ thành công cùng ghế tại cùng suất. |
| FR-23 | Xác nhận đơn | P1 | Hiển thị phim, rạp, suất, ghế, giá, ưu đãi nếu có; điền sẵn họ tên/email từ tài khoản, cho xác nhận thông tin liên hệ; tổng tiền do API tính. |
| FR-24 | Thanh toán | P1 mô phỏng; P3 thực tế | Chọn phương thức được hỗ trợ; xử lý thành công/thất bại/hết hạn; chỉ phát hành vé khi kết quả được máy chủ xác nhận. Không thu thập thông tin thẻ thật trong chế độ mô phỏng. |
| FR-25 | Phát hành vé điện tử | P1 | Mỗi ghế tạo một vé có mã duy nhất; vé chứa thông tin phim, rạp, phòng, suất, ghế; gửi email đã xác minh và hiển thị trong tài khoản. QR là đề xuất định dạng mã vé. |
| FR-26 | Vé đã đặt và lịch sử | P1 | Xem vé sắp sử dụng, đã sử dụng, hết hiệu lực; xem đơn thành công/thất bại/hủy và chi tiết thanh toán; không xem được đơn của người khác. |
| FR-27 | Lịch sử thuê rạp | P2 | Xem yêu cầu, trạng thái xử lý, chi tiết dịch vụ và phản hồi của quản trị. |
| FR-28 | Gửi lại vé | P2 | Cho phép yêu cầu gửi lại vé hợp lệ về email đã xác minh; giới hạn tần suất, không phát hành vé trùng. |
| FR-29 | Hủy/hoàn tiền | P3 | Chỉ hỗ trợ nếu chính sách cho phép; kiểm tra điều kiện, xử lý hoàn tiền và cập nhật vé/ghế nhất quán. MVP không hỗ trợ hủy đơn đã thanh toán. |
| FR-30 | Kiểm tra vé tại rạp | P2 | Nhân viên có quyền xác minh mã vé, đúng rạp/suất, còn hiệu lực; ghi nhận sử dụng một lần, từ chối mã đã dùng. |

### 2.7. Quản trị hệ thống (bổ sung cần thiết)

| Mã | Chức năng | Ưu tiên | Yêu cầu và tiêu chí chấp nhận |
|---|---|---|---|
| FR-31 | Quản lý phim | P1 | Thêm, sửa, công bố, ngừng hiển thị phim; quản lý thể loại, ngày phát hành và nội dung chi tiết. |
| FR-32 | Quản lý rạp/phòng/ghế | P1 | Quản lý tỉnh thành, rạp, phòng, loại phòng, sơ đồ ghế, loại ghế và trạng thái hoạt động. Không thay đổi cấu trúc ghế ảnh hưởng suất đã bán. |
| FR-33 | Quản lý suất chiếu | P1 | Tạo, sửa, mở/đóng bán suất; kiểm tra thời lượng và thời gian dọn phòng để tránh trùng lịch trong cùng phòng. Không tự ý thay đổi suất đã có vé. |
| FR-34 | Quản lý giá vé | P1 | Cấu hình giá theo suất/loại ghế và định dạng nếu cần; giữ nguyên giá chốt của đơn đã tạo. |
| FR-35 | Quản lý đơn/vé | P1 | Tra cứu theo mã, thời gian, trạng thái, rạp; xem giao dịch; xử lý sai lệch có ghi nhật ký. Không sửa tùy ý kết quả thanh toán. |
| FR-36 | Quản lý người dùng | P1 | Xem tài khoản, khóa/mở tài khoản, cấp quyền nhân viên/quản trị theo thẩm quyền. Không hiển thị mật khẩu. |
| FR-37 | Quản lý thành viên và ưu đãi | P2 | Cấu hình gói, quyền lợi, thời hạn, mã giảm giá, giới hạn sử dụng. |
| FR-38 | Quản lý yêu cầu thuê rạp | P2 | Tiếp nhận, phản hồi, xác nhận hoặc từ chối; kiểm tra xung đột lịch phòng với các suất chiếu và yêu cầu đã xác nhận. |
| FR-39 | Quản lý nội dung | P1 quy định; P2 tin tức | Tạo, sửa, công bố, ẩn quy định, bài viết và giới thiệu công nghệ phòng chiếu. |
| FR-40 | Thống kê | P2 | Thống kê số đơn, số vé, doanh thu từ giao dịch thành công, tỷ lệ lấp đầy theo rạp/phim/thời gian; loại trừ hoặc điều chỉnh giao dịch hoàn tiền. |

## 3. Luồng nghiệp vụ

### 3.1. Đặt vé trực tuyến

```mermaid
flowchart TD
    A[Chọn phim hoặc rạp] --> B[Chọn rạp, ngày và suất chiếu]
    B --> C[Đăng nhập nếu chưa đăng nhập]
    C --> D[Chọn ghế và yêu cầu giữ ghế]
    D --> E{Giữ ghế thành công?}
    E -- Không --> D
    E -- Có --> F[Xác nhận thông tin và tổng tiền]
    F --> G[Khởi tạo đơn và thanh toán]
    G --> H{Máy chủ xác nhận thành công?}
    H -- Đang xử lý --> I[Chờ xác nhận hoặc đối soát]
    I --> H
    H -- Thất bại hoặc hết hạn --> J[Giải phóng ghế khi đủ điều kiện]
    J --> D
    H -- Có --> K[Chốt đơn và phát hành vé]
    K --> L[Hiển thị vé và gửi email]
```

- Khi giữ ghế thất bại, tải lại trạng thái ghế và cho chọn lại.
- Khi thanh toán đang xử lý, không tạo giao dịch mới tùy tiện; kiểm tra trạng thái hoặc đối soát.
- Nếu thanh toán thành công nhưng email lỗi, đơn và vé vẫn hợp lệ; hệ thống ghi nhận lỗi gửi và cho gửi lại.
- Nếu nhận xác nhận thanh toán muộn sau khi ghế đã được giải phóng, không phát hành vé tự động gây trùng ghế; chuyển sang đối soát, xử lý hoàn tiền hoặc hỗ trợ theo chính sách.

### 3.2. Thuê rạp

Khách đăng nhập → chọn rạp, nhập nhu cầu → gửi yêu cầu → quản trị kiểm tra lịch và phản hồi → khách xem kết quả → xác nhận lịch thuê theo quy trình đã thống nhất. MVP mở rộng chỉ xử lý yêu cầu và xác nhận lịch; báo giá, hợp đồng và thanh toán thuê rạp có thể làm sau.

### 3.3. Đăng ký VIP

Khách chọn gói → xem điều khoản và quyền lợi → xác nhận → thanh toán/mô phỏng → máy chủ xác nhận → kích hoạt gói → áp dụng quyền lợi cho các giao dịch đủ điều kiện sau đó.

## 4. Quy tắc nghiệp vụ và trạng thái

| Mã | Quy tắc |
|---|---|
| BR-01 | Chỉ suất mở bán, chưa qua thời điểm đóng bán, thuộc rạp/phòng hoạt động mới được đặt. |
| BR-02 | Phim sắp chiếu chỉ được đặt trước nếu có suất mở bán hợp lệ. Trạng thái hiển thị phim không thay thế trạng thái suất. |
| BR-03 | Một ghế trong một suất chỉ có tối đa một lượt giữ hiệu lực hoặc một vé bán hợp lệ; thực thi bằng giao dịch CSDL, khóa hoặc ràng buộc phù hợp. |
| BR-04 | Thời hạn giữ ghế đề xuất 10 phút, cấu hình được; máy chủ quyết định thời điểm hết hạn, không dựa vào đồng hồ giao diện. |
| BR-05 | Giá và ưu đãi do máy chủ xác định; lưu ảnh chụp giá tại đơn; tiền VND lưu theo đơn vị đồng nguyên. |
| BR-06 | Mỗi đơn thuộc một khách hàng và một suất, có thể chứa nhiều ghế; mỗi ghế phát hành một vé. |
| BR-07 | Xác nhận thanh toán lặp không tạo thêm đơn/vé hoặc trừ lượt ưu đãi lần hai; sử dụng mã giao dịch/idempotency và giao dịch CSDL. |
| BR-08 | Phát hành vé và chốt ghế phải nhất quán; gửi email thực hiện sau khi đơn đã được lưu thành công. |
| BR-09 | Hạng thành viên được xác định theo thời gian hiệu lực; quyền quản trị không phát sinh từ VIP. |
| BR-10 | Phân loại phim và điều kiện vào rạp được công bố; nhân viên thực hiện kiểm tra theo quy định áp dụng. |
| BR-11 | Không xóa vật lý dữ liệu đã được tham chiếu bởi vé/đơn; sử dụng trạng thái ngừng hoạt động hoặc lưu trữ. |
| BR-12 | Không chồng lịch chiếu/thuê đã xác nhận trong cùng phòng; tính cả thời gian chuẩn bị cấu hình. |

| Đối tượng | Trạng thái đề xuất |
|---|---|
| Phim (hiển thị) | COMING_SOON, NOW_SHOWING, ENDED; kết hợp trạng thái công bố |
| Suất chiếu | DRAFT, OPEN, CLOSED, CANCELLED, COMPLETED |
| Ghế theo suất | AVAILABLE, HELD, SOLD, BLOCKED |
| Đơn đặt vé | PENDING_PAYMENT → CONFIRMED / FAILED / EXPIRED / CANCELLED; REFUNDED nếu hỗ trợ |
| Thanh toán | PENDING → SUCCESS / FAILED / EXPIRED; REVIEW_REQUIRED khi cần đối soát; REFUNDED nếu hỗ trợ |
| Vé | ISSUED → USED / EXPIRED / VOID |
| Yêu cầu thuê | PENDING → REVIEWING → CONFIRMED / REJECTED / CANCELLED → COMPLETED (nếu đã xác nhận) |
| Thành viên VIP | PENDING → ACTIVE → EXPIRED / CANCELLED |

Trạng thái chỉ được chuyển theo nghiệp vụ hợp lệ. Vé hết hạn sau thời điểm sử dụng theo chính sách; không nhầm trạng thái vé với trạng thái đơn.

## 5. Định hướng kiến trúc hướng dịch vụ

```mermaid
flowchart LR
    C[Website khách hàng] --> A[RESTful API]
    M[Trang quản trị] --> A
    A --> U[Tài khoản và phân quyền]
    A --> F[Phim và rạp / suất chiếu]
    A --> B[Đặt vé và thanh toán]
    A --> S[Thành viên / nội dung / thuê rạp]
    U --> D[(CSDL)]
    F --> D
    B --> D
    S --> D
    B --> P[Dịch vụ thanh toán hoặc mô phỏng]
    B --> E[Dịch vụ gửi email]
```

Đề xuất triển khai modular monolith: phân chia module nghiệp vụ có giao diện dịch vụ rõ ràng, cung cấp REST API thống nhất, dùng chung CSDL quan hệ để bảo đảm giao dịch giữ ghế/đặt vé. Không bắt buộc xây dựng microservices riêng biệt cho đồ án. Có thể tách dịch vụ sau khi xác định nhu cầu.

## 6. Danh mục RESTful API đề xuất

Base path: `/api/v1`. Các đường dẫn bên dưới là đặc tả sơ bộ, chưa phải hợp đồng OpenAPI hoàn chỉnh. C = công khai, KH = khách đã xác thực, NV = nhân viên đúng phạm vi, QT = quản trị đúng quyền, HT = hệ thống/nhà cung cấp đã xác minh.

| Method | Endpoint | Quyền | Mục đích / FR |
|---|---|---|---|
| GET | `/movies?status=&q=&genre=` | C | Danh sách, tìm kiếm phim (01,02,04) |
| GET | `/movies/{id}` | C | Chi tiết phim (03) |
| GET | `/provinces` | C | Danh sách tỉnh/thành (05) |
| GET | `/cinemas?provinceId=&technology=` | C | Lọc rạp (05,07,08) |
| GET | `/cinemas/{id}` | C | Chi tiết rạp (05) |
| GET | `/cinemas/{id}/movies?date=` | C | Phim tại rạp (05,06) |
| GET | `/screenings?movieId=&cinemaId=&date=` | C | Danh sách suất (06,21) |
| GET | `/screenings/{id}/seats` | C | Sơ đồ ghế, trạng thái và giá (22) |
| GET | `/cinema-technologies` | C | Giới thiệu công nghệ (07,08) |
| POST | `/auth/register` | C | Đăng ký (09) |
| POST | `/auth/email-verifications` | C | Xác minh email bằng mã/token (09) |
| POST | `/auth/login` | C | Đăng nhập (10) |
| POST | `/auth/logout` | KH | Đăng xuất (10) |
| POST | `/auth/password-reset-requests` | C | Yêu cầu khôi phục (11) |
| POST | `/auth/password-resets` | C | Đặt lại mật khẩu (11) |
| GET, PATCH | `/me` | KH | Hồ sơ (12) |
| POST | `/me/password-changes` | KH | Đổi mật khẩu (12) |
| GET | `/membership-plans` | C | Gói thành viên (14) |
| GET | `/me/membership` | KH | Hạng hiện tại (14) |
| POST | `/me/subscriptions` | KH | Đăng ký/gia hạn (15) |
| GET | `/news`, `/news/{id}` | C | Tin tức (18) |
| GET | `/promotions` | C | Ưu đãi (19) |
| POST | `/bookings/{id}/promotion-validations` | KH | Kiểm tra/áp dụng ưu đãi vào đơn (20) |
| POST | `/seat-holds` | KH | Giữ ghế (22) |
| GET, DELETE | `/seat-holds/{id}` | KH | Kiểm tra hoặc giải phóng lượt giữ (22) |
| POST | `/bookings` | KH | Tạo đơn từ lượt giữ hợp lệ (23) |
| GET | `/bookings`, `/bookings/{id}` | KH | Lịch sử và chi tiết đơn (26) |
| POST | `/bookings/{id}/payments` | KH | Khởi tạo thanh toán (24) |
| GET | `/payments/{id}` | KH | Kiểm tra thanh toán của mình (24) |
| POST | `/payments/webhooks/{provider}` | HT | Nhận xác nhận đã kiểm chứng (24,25) |
| GET | `/tickets`, `/tickets/{id}` | KH | Vé điện tử (25,26) |
| POST | `/tickets/{id}/email-deliveries` | KH | Gửi lại vé (28) |
| POST | `/bookings/{id}/cancellation-requests` | KH | Yêu cầu hủy nếu hỗ trợ (29) |
| POST | `/ticket-redemptions` | NV | Kiểm tra và sử dụng vé (30) |
| GET, POST | `/rental-requests` | KH | Xem lịch sử/gửi yêu cầu thuê (16,27) |
| GET | `/rental-requests/{id}` | KH | Chi tiết yêu cầu (27) |
| GET | `/cinema-policies` | C | Quy định (17) |
| GET, POST | `/admin/movies`, `/admin/cinemas`, `/admin/auditoriums`, `/admin/screenings`, `/admin/price-rules` | QT | Danh sách/tạo mới (31–34) |
| GET, PATCH, DELETE | `/admin/{resource}/{id}` | QT | Chi tiết/cập nhật/ngừng hoạt động theo tài nguyên cho phép (31–34,37,39) |
| GET | `/admin/bookings`, `/admin/tickets`, `/admin/users` | QT | Tra cứu (35,36) |
| PATCH | `/admin/users/{id}` | QT | Cập nhật trạng thái/quyền (36) |
| GET, POST | `/admin/membership-plans`, `/admin/promotions`, `/admin/news`, `/admin/cinema-policies`, `/admin/cinema-technologies` | QT | Quản lý cấu hình/nội dung (37,39) |
| GET, PATCH | `/admin/rental-requests/{id}` | QT | Xem và xử lý yêu cầu (38); GET danh sách tại `/admin/rental-requests` |
| GET | `/admin/reports?from=&to=&cinemaId=` | QT | Thống kê (40) |

Các endpoint quản trị viết gộp để tránh lặp; khi triển khai cần khai báo riêng từng resource, không mở route CRUD tùy ý. Luồng thanh toán VIP, xác minh đổi email, quản lý sơ đồ ghế chi tiết và hoàn tiền cần bổ sung contract khi triển khai các phần tương ứng.

### 6.1. Ví dụ giữ ghế

`POST /api/v1/seat-holds`

```json
{
  "screeningId": "SC001",
  "seatIds": ["A05", "A06"]
}
```

Phản hồi minh họa `201 Created`:

```json
{
  "id": "HOLD001",
  "status": "HELD",
  "expiresAt": "2026-12-11T15:20:00+07:00",
  "seatIds": ["A05", "A06"],
  "totalAmount": 160000,
  "currency": "VND"
}
```

Nếu một ghế không còn khả dụng, trả `409 Conflict`, không giữ một phần danh sách. Giá và thời gian trên chỉ là dữ liệu minh họa.

### 6.2. Quy ước API

- JSON, HTTPS khi triển khai, xác thực token Bearer hoặc cơ chế phiên bảo mật tương đương; kiểm tra quyền trên từng tài nguyên.
- GET đọc dữ liệu, POST tạo tài nguyên/thao tác nghiệp vụ, PATCH cập nhật một phần, DELETE xóa hoặc ngừng hiệu lực nếu nghiệp vụ cho phép.
- Mã HTTP: 200/201/204 thành công; 400 dữ liệu không hợp lệ; 401 chưa xác thực; 403 không có quyền; 404 không tồn tại; 409 xung đột; 422 vi phạm điều kiện nghiệp vụ; 429 quá giới hạn; 500 lỗi nội bộ.
- Danh sách hỗ trợ phân trang, lọc, sắp xếp; lỗi có `code`, `message`, `details` khi phù hợp; không lộ stack trace.
- Thời gian trao đổi theo ISO 8601 có múi giờ; lưu thống nhất, hiển thị giờ Việt Nam.
- Tài liệu hóa bằng OpenAPI/Swagger; kiểm thử API bằng công cụ phù hợp như Postman.

## 7. Mô hình dữ liệu khái niệm

| Nhóm | Thực thể chính |
|---|---|
| Tài khoản | User, Role, UserRole, MembershipPlan, Subscription |
| Phim | Movie, Genre, MovieGenre |
| Rạp | Province, Cinema, Auditorium, CinemaTechnology, Seat, SeatType |
| Lịch chiếu | Screening, ScreeningSeat, PriceRule |
| Đặt vé | SeatHold, SeatHoldItem, Booking, BookingItem, Payment, Ticket, TicketRedemption |
| Ưu đãi | Promotion, PromotionRedemption |
| Dịch vụ | RentalRequest |
| Nội dung | News, CinemaPolicy |
| Vận hành | EmailDelivery, AuditLog |

Quan hệ chính: Province 1–N Cinema; Cinema 1–N Auditorium; Auditorium 1–N Seat và Screening; Movie 1–N Screening; Screening 1–N ScreeningSeat; User 1–N Booking; Booking N–1 Screening, 1–N BookingItem, 1–N Payment; BookingItem 1–0..1 Ticket. ScreeningSeat có khóa duy nhất `(screening_id, seat_id)`; vé và mã giao dịch có định danh duy nhất. Đây là mô hình khái niệm, chưa phải lược đồ CSDL vật lý.

## 8. Yêu cầu phi chức năng

| Mã | Yêu cầu |
|---|---|
| NFR-01 | Bảo mật: băm mật khẩu bằng thuật toán phù hợp, giới hạn đăng nhập/khôi phục, kiểm tra đầu vào, phân quyền máy chủ, bảo vệ bí mật cấu hình. |
| NFR-02 | Nhất quán: chống bán trùng ghế, xử lý giao dịch đồng thời, xác nhận thanh toán idempotent. |
| NFR-03 | Riêng tư: chỉ thu thập dữ liệu cần thiết, không ghi mật khẩu/token hoặc dữ liệu thanh toán nhạy cảm vào log; hạn chế truy cập thông tin cá nhân. |
| NFR-04 | Khả dụng: giao diện responsive, thông báo lỗi rõ ràng, biểu thị ghế bằng nhãn/trạng thái ngoài màu sắc. |
| NFR-05 | Hiệu năng: phân trang và chỉ mục phù hợp; mục tiêu đề xuất p95 dưới 2 giây cho API đọc trên môi trường kiểm thử với tải được xác định; đo riêng tích hợp ngoài. |
| NFR-06 | Khả năng bảo trì: phân lớp giao diện, dịch vụ, truy cập dữ liệu; cấu hình môi trường; tài liệu API và kiểm thử tự động. |
| NFR-07 | Khôi phục và quan sát: ghi nhật ký giao dịch, lỗi email/thanh toán, sao lưu CSDL và có hướng dẫn phục hồi. |

## 9. Tiêu chí nghiệm thu tối thiểu

| Mã | Kịch bản | Kết quả mong đợi |
|---|---|---|
| AC-01 | Tra cứu phim đang/sắp chiếu và lọc rạp theo tỉnh | Hiển thị dữ liệu đúng trạng thái, địa điểm và suất |
| AC-02 | Đăng ký, xác minh, đăng nhập và khôi phục mật khẩu | Thực hiện được luồng hợp lệ; mã hết hạn/dùng lại bị từ chối |
| AC-03 | Đặt nhiều ghế và thanh toán mô phỏng thành công | Một đơn xác nhận, số vé đúng số ghế, giá đúng, email được gửi hoặc ghi lỗi có thể xử lý |
| AC-04 | Hai tài khoản giữ đồng thời cùng ghế | Chỉ một lượt giữ thành công |
| AC-05 | Giữ ghế hết hạn hoặc thanh toán thất bại đã xác định | Ghế được giải phóng đúng quy tắc, không tạo vé |
| AC-06 | Xác nhận thanh toán gửi lặp | Không phát hành vé trùng |
| AC-07 | Khách truy cập đơn của tài khoản khác hoặc API quản trị | Bị từ chối, không lộ dữ liệu |
| AC-08 | Quản trị tạo suất trùng phòng hoặc thay đổi suất đã có vé | Từ chối thao tác không hợp lệ |
| AC-09 | Email gửi thất bại sau khi thanh toán | Vé vẫn có trong tài khoản, ghi nhận lỗi gửi |
| AC-10 | Phim sắp chiếu chưa mở bán | Không thể đặt vé |
| AC-11 | Xác nhận thanh toán đến muộn sau khi ghế đã bán cho người khác | Không phát hành vé trùng; ghi nhận cần đối soát |
| AC-12 | Kiểm thử mở rộng nếu triển khai P2 | VIP, ưu đãi, thuê rạp, sử dụng vé và thống kê tuân thủ quyền, trạng thái và quy tắc tương ứng |

## 10. Lộ trình triển khai đề xuất

| Giai đoạn | Nội dung | Kết quả |
|---|---|---|
| 1 | Chốt đặc tả, use case, ERD, API contract | Tài liệu và mô hình thống nhất |
| 2 | Tài khoản, phân quyền, CRUD phim/rạp/phòng/ghế/suất/giá | API nền tảng, dữ liệu mẫu và quản trị cơ bản |
| 3 | Giữ ghế, đơn, thanh toán mô phỏng, vé, email | Luồng đặt vé hoàn chỉnh |
| 4 | Website khách hàng, lịch sử, quy định, tích hợp quản trị | MVP có thể trình diễn |
| 5 | Kiểm thử đồng thời, phân quyền, lỗi giao dịch, tài liệu API và triển khai | Bản nghiệm thu MVP |
| 6 | VIP, ưu đãi, tin tức, thuê rạp, rạp đặc biệt, kiểm vé, thống kê | Phần mở rộng theo thời gian |

## 11. Các quyết định cần xác nhận trước khi lập trình

- Nền tảng giao diện, ngôn ngữ/framework backend, CSDL và môi trường triển khai.
- Đăng ký/xác minh email và nhà cung cấp email; có cần SMS hay không.
- Thanh toán mô phỏng hay tích hợp sandbox/thực tế; chính sách đối soát, hủy và hoàn tiền.
- Thời hạn giữ ghế, số ghế tối đa mỗi đơn, thời điểm đóng bán, quy tắc giá và ưu đãi.
- Chính sách VIP: giá gói, thời hạn, quyền lợi và phương thức gia hạn.
- Thuê rạp chỉ tiếp nhận yêu cầu hay bao gồm báo giá, thanh toán, hợp đồng.
- Phạm vi quản trị và nhân viên, dữ liệu phim/rạp mẫu, mục tiêu tải kiểm thử.

**Khuyến nghị phạm vi:** hoàn thành P1 trước, ưu tiên chứng minh RESTful API, phân quyền, xử lý đồng thời và tính nhất quán của giao dịch đặt vé. Các tính năng P2/P3 không phải điều kiện bắt buộc để MVP hoạt động.
