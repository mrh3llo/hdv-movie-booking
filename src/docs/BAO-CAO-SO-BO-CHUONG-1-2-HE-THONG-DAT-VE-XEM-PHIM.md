# BẢN THẢO BÁO CÁO – CHƯƠNG 1 VÀ CHƯƠNG 2

**Môn học:** Phát triển ứng dụng hướng dịch vụ  
**Đề tài:** Xây dựng hệ thống đặt vé xem phim sử dụng RESTful API  
**Trạng thái:** Bản thảo sơ bộ – định hướng thiết kế, chưa xác nhận kết quả triển khai  
**Ngày:** 11/12/2026

Tài liệu được xây dựng từ đặc tả chức năng phiên bản 1.0 của đề tài và công nghệ đã lựa chọn. Các nội dung về kiến trúc, tích hợp và kiểm thử dưới đây là phương án đề xuất; cần cập nhật theo hệ thống thực tế trước khi nộp báo cáo.

# CHƯƠNG 1. TỔNG QUAN

## 1.1. Đặt vấn đề

Trong quá trình chuyển đổi số, các dịch vụ trực tuyến ngày càng được sử dụng để hỗ trợ hoạt động thương mại và giải trí. Đối với lĩnh vực điện ảnh, website đặt vé giúp khách hàng chủ động tìm hiểu thông tin phim, lựa chọn rạp, suất chiếu và vị trí ghế trước khi đến rạp. Việc tổ chức các nghiệp vụ này trên cùng một hệ thống có thể giảm thao tác thủ công, hỗ trợ quản lý lịch chiếu và cung cấp thông tin giao dịch nhất quán.

Một hệ thống đặt vé không chỉ cần giao diện thuận tiện mà còn phải xử lý nhiều nghiệp vụ liên quan đến dữ liệu và trạng thái giao dịch. Chẳng hạn, khi nhiều khách hàng cùng lựa chọn một ghế, hệ thống phải bảo đảm ghế không được bán trùng. Thông tin giá vé, ưu đãi và kết quả thanh toán cũng cần được kiểm tra tại máy chủ thay vì phụ thuộc vào dữ liệu do trình duyệt gửi lên.

Để giải quyết các yêu cầu trên, đề tài lựa chọn mô hình tách biệt giao diện website với lớp xử lý nghiệp vụ thông qua RESTful API. Cách tổ chức này phù hợp nội dung môn học Phát triển ứng dụng hướng dịch vụ, đồng thời tạo điều kiện để các chức năng được tái sử dụng bởi những ứng dụng khách khác trong tương lai.

## 1.2. Lý do chọn đề tài

Đề tài được lựa chọn nhằm vận dụng kiến thức về phát triển ứng dụng hướng dịch vụ vào một bài toán thực tế có nhiều nhóm nghiệp vụ liên kết với nhau. Hệ thống đặt vé xem phim là môi trường phù hợp để thực hành thiết kế tài nguyên API, giao tiếp HTTP, trao đổi dữ liệu JSON, xác thực người dùng, quản lý cơ sở dữ liệu quan hệ và triển khai dịch vụ trên nền tảng đám mây.

Bên cạnh đó, việc tham khảo các chức năng công khai của website CGV giúp xác định những nhu cầu phổ biến của khách hàng như tra cứu phim, lựa chọn rạp, quản lý tài khoản, đặt vé và tiếp nhận ưu đãi. Đề tài không nhằm sao chép hệ thống nội bộ hoặc giao diện thương mại của CGV mà xây dựng một hệ thống độc lập phục vụ mục đích học tập.

## 1.3. Mục tiêu đề tài

### 1.3.1. Mục tiêu tổng quát

Xây dựng hệ thống đặt vé xem phim trực tuyến sử dụng RESTful API, hỗ trợ khách hàng tra cứu thông tin, lựa chọn suất chiếu, đặt vé và quản lý giao dịch; đồng thời cung cấp công cụ quản trị dữ liệu và nghiệp vụ cho đơn vị vận hành rạp.

### 1.3.2. Mục tiêu cụ thể

- Phân tích yêu cầu và mô hình hóa các nghiệp vụ đặt vé, quản lý rạp và tài khoản.
- Thiết kế RESTful API bằng PHP, sử dụng HTTP và JSON để giao tiếp với website.
- Thiết kế cơ sở dữ liệu PostgreSQL, triển khai trên Supabase, bảo đảm các ràng buộc toàn vẹn dữ liệu.
- Xây dựng website bằng PHP, HTML, CSS, JavaScript và Bootstrap 3.
- Triển khai API trên Render, cấu hình kết nối an toàn đến cơ sở dữ liệu.
- Xây dựng quy trình giữ ghế, xác nhận đơn, thanh toán mô phỏng, phát hành vé điện tử và gửi thông báo email theo phạm vi đã thống nhất.
- Kiểm thử chức năng, phân quyền, tính nhất quán dữ liệu và khả năng tích hợp giữa các thành phần.

## 1.4. Đối tượng và phạm vi nghiên cứu

### 1.4.1. Đối tượng nghiên cứu

Đối tượng nghiên cứu gồm kiến trúc hướng dịch vụ, RESTful API, giao thức HTTP, mô hình dữ liệu quan hệ, kỹ thuật xây dựng website PHP và quy trình đặt vé xem phim trực tuyến.

### 1.4.2. Phạm vi nghiên cứu

Hệ thống hướng đến website dành cho khách hàng và giao diện quản trị. Dữ liệu nghiệp vụ được lưu trong PostgreSQL trên Supabase và được truy cập thông qua API PHP triển khai trên Render. Website không truy cập trực tiếp cơ sở dữ liệu nghiệp vụ.

Phạm vi chức năng được chia thành ba mức: cốt lõi (P1), mở rộng (P2) và nâng cao (P3). Thanh toán thật, SMS và hoàn tiền là các nội dung nâng cao, không mặc định đã được tích hợp. Hệ thống không bao gồm thiết bị bán vé vật lý, hệ thống chiếu phim hoặc tích hợp nội bộ với CGV.

## 1.5. Khảo sát và phân tích yêu cầu

### 1.5.1. Khảo sát hệ thống tham khảo

Theo danh sách chức năng đã khảo sát từ website CGV, khách hàng có thể tiếp cận thông tin phim, rạp chiếu, tài khoản thành viên, dịch vụ thuê rạp, tin tức và ưu đãi. Từ các nhóm nhu cầu này, đề tài bổ sung nghiệp vụ quản lý suất chiếu, ghế, đơn đặt vé, thanh toán và quản trị. Đây là kết quả tổng hợp yêu cầu của đề tài, không phải kết luận kiểm toán chức năng hiện hành của CGV.

### 1.5.2. Các nhóm chức năng của hệ thống

| Nhóm | Nội dung chính |
|---|---|
| Phim | Phim đang chiếu, sắp chiếu, chi tiết phim, tìm kiếm và lọc. |
| Rạp phim | Chọn tỉnh/thành, rạp, lịch chiếu; giới thiệu phòng chiếu đặc biệt và 3D. |
| Tài khoản | Đăng ký, đăng nhập, hồ sơ, khôi phục mật khẩu, phân quyền, thành viên Phổ thông/VIP. |
| Dịch vụ khác | Tiếp nhận yêu cầu thuê rạp, công bố quy định tại rạp. |
| Tin tức và ưu đãi | Bài viết, chương trình khuyến mãi, mã giảm giá. |
| Vé xem phim | Chọn suất, giữ ghế, xác nhận đơn, thanh toán, phát hành vé, lịch sử vé và dịch vụ. |
| Quản trị | Quản lý phim, rạp, phòng, ghế, suất chiếu, giá, giao dịch, tài khoản, ưu đãi, nội dung và báo cáo. |

### 1.5.3. Tác nhân sử dụng

| Tác nhân | Trách nhiệm |
|---|---|
| Khách vãng lai | Tra cứu thông tin công khai, đăng ký và đăng nhập. |
| Khách hàng | Đặt vé, quản lý hồ sơ, xem lịch sử giao dịch. |
| Thành viên VIP | Quyền lợi bổ sung theo gói còn hiệu lực; không phải quyền quản trị. |
| Nhân viên rạp | Kiểm tra và xác nhận sử dụng vé theo phạm vi được phân công (mở rộng). |
| Quản trị viên | Quản lý dữ liệu và hoạt động nghiệp vụ theo quyền được cấp. |
| Dịch vụ ngoài | Gửi email, tiếp nhận kết quả thanh toán hoặc SMS nếu được tích hợp. |

### 1.5.4. Quy trình nghiệp vụ đặt vé

Khách hàng bắt đầu từ phim hoặc rạp, chọn ngày và suất chiếu, đăng nhập, chọn ghế còn trống và giữ ghế tạm thời. Sau khi kiểm tra thông tin đơn và giá vé, khách hàng thực hiện thanh toán. API xác nhận kết quả hợp lệ trước khi phát hành vé và gửi email. Nếu thanh toán thất bại hoặc hết thời hạn giữ ghế, hệ thống xử lý trạng thái và giải phóng ghế theo quy tắc nghiệp vụ; giao dịch chưa rõ kết quả cần được đối soát trước khi kết luận.

```mermaid
flowchart TD
 A[Chọn phim hoặc rạp] --> B[Chọn suất chiếu]
 B --> C[Đăng nhập]
 C --> D[Chọn và giữ ghế]
 D --> E[Xác nhận đơn và giá]
 E --> F[Thanh toán]
 F --> G{Kết quả đã xác nhận?}
 G -->|Thành công| H[Phát hành vé điện tử]
 H --> I[Lưu vé và gửi email]
 G -->|Thất bại xác định| J[Xử lý đơn và giải phóng ghế]
 G -->|Chưa xác định| K[Chờ đối soát]
 K --> G
```

*Hình 1.1. Luồng đặt vé tổng quát đề xuất.*

## 1.6. Phương pháp thực hiện

Quá trình thực hiện gồm khảo sát yêu cầu; phân tích tác nhân và nghiệp vụ; thiết kế kiến trúc, cơ sở dữ liệu và API; xây dựng website và API; triển khai trên môi trường đám mây; kiểm thử và hoàn thiện tài liệu. Kiểm thử cần bao gồm tình huống hợp lệ, dữ liệu sai, truy cập trái quyền, hai khách cùng chọn ghế, gửi yêu cầu lặp và lỗi kết nối dịch vụ.

## 1.7. Kết quả dự kiến

Sản phẩm dự kiến gồm website khách hàng, giao diện quản trị, API PHP, cơ sở dữ liệu PostgreSQL trên Supabase, dịch vụ API trên Render, tài liệu endpoint và báo cáo kiểm thử. Các kết quả thực tế, ảnh giao diện, địa chỉ triển khai và số liệu kiểm thử sẽ được bổ sung sau khi hoàn thành phát triển.

## 1.8. Bố cục báo cáo dự kiến

- Chương 1: Tổng quan.
- Chương 2: Cơ sở lý thuyết.
- Chương 3: Phân tích và thiết kế hệ thống.
- Chương 4: Xây dựng, triển khai và kiểm thử hệ thống.
- Kết luận và hướng phát triển.

Bố cục từ Chương 3 trở đi là đề xuất, cần điều chỉnh theo quy định của giảng viên.

# CHƯƠNG 2. CƠ SỞ LÝ THUYẾT

## 2.1. Kiến trúc hướng dịch vụ (SOA)

Kiến trúc hướng dịch vụ (Service-Oriented Architecture – SOA) là cách tổ chức phần mềm trong đó các năng lực nghiệp vụ được cung cấp thông qua những giao diện dịch vụ xác định. Thành phần sử dụng dịch vụ không cần biết toàn bộ chi tiết triển khai bên trong. Các đặc điểm thường hướng tới gồm tính liên kết lỏng, khả năng tái sử dụng, giao diện rõ ràng và khả năng kết hợp dịch vụ.

Trong đề tài, các nhóm nghiệp vụ tài khoản, phim, rạp và suất chiếu, đặt vé, thanh toán, thông báo và quản trị được tổ chức thành các module có trách nhiệm riêng. Website giao tiếp với chúng thông qua API. Có thể triển khai các module trong cùng một ứng dụng PHP (modular monolith), không cần tách thành nhiều tiến trình hoặc microservice ngay từ đầu. Việc có API không tự động chứng minh hệ thống đạt mọi nguyên tắc SOA; thiết kế hợp đồng dịch vụ và ranh giới trách nhiệm vẫn cần được làm rõ.

## 2.2. Web API và RESTful API

### 2.2.1. Khái niệm API

API (Application Programming Interface) là giao diện cho phép các thành phần phần mềm tương tác theo một tập quy tắc xác định. Web API cung cấp giao diện qua mạng, thường sử dụng HTTP. Hợp đồng API mô tả địa chỉ tài nguyên, phương thức, dữ liệu đầu vào, dữ liệu trả về, quyền truy cập và trường hợp lỗi.

### 2.2.2. Kiến trúc REST

REST (Representational State Transfer) là phong cách kiến trúc được Roy T. Fielding trình bày trong luận án năm 2000 [1]. Các ràng buộc gồm client–server, stateless, cache, uniform interface, layered system và code-on-demand (tùy chọn). Stateless có nghĩa mỗi yêu cầu phải mang đủ thông tin để máy chủ xử lý, không có nghĩa máy chủ không được lưu dữ liệu nghiệp vụ. Giao diện thống nhất bao gồm định danh tài nguyên, thao tác qua biểu diễn, thông điệp tự mô tả và điều hướng bằng liên kết/hypermedia.

Trong phạm vi đồ án, API được định hướng theo tài nguyên, sử dụng URI, phương thức HTTP và JSON. Mức độ đáp ứng đầy đủ các ràng buộc REST, đặc biệt hypermedia, cần được đánh giá theo hiện thực cuối cùng; không nên khẳng định tuân thủ tuyệt đối khi chưa kiểm chứng.

### 2.2.3. Giao thức HTTP và phương thức

HTTP quy định ngữ nghĩa trao đổi yêu cầu và phản hồi giữa client và server [2]. HTTPS bảo vệ dữ liệu khi truyền qua kết nối TLS.

| Phương thức | Ý nghĩa | Ví dụ |
|---|---|---|
| GET | Truy xuất biểu diễn tài nguyên | `/api/v1/movies` |
| POST | Yêu cầu xử lý dữ liệu, thường dùng tạo tài nguyên | `/api/v1/bookings` |
| PUT | Thay thế biểu diễn tài nguyên tại URI | `/api/v1/admin/movies/12` |
| PATCH | Cập nhật một phần tài nguyên | `/api/v1/me` |
| DELETE | Yêu cầu xóa tài nguyên hoặc liên kết của tài nguyên | `/api/v1/seat-holds/42` |

GET là phương thức an toàn theo ngữ nghĩa HTTP; PUT và DELETE có tính idempotent theo hiệu ứng dự kiến. POST không mặc nhiên có tính idempotent, vì vậy thao tác đặt vé và thanh toán cần cơ chế chống xử lý lặp.

### 2.2.4. Mã trạng thái HTTP

| Mã | Ý nghĩa áp dụng |
|---|---|
| 200 | Xử lý thành công. |
| 201 | Tạo tài nguyên thành công. |
| 204 | Thành công, không có nội dung phản hồi. |
| 400 | Yêu cầu sai định dạng hoặc không hợp lệ. |
| 401 | Thiếu hoặc sai thông tin xác thực. |
| 403 | Không đủ quyền truy cập. |
| 404 | Không tìm thấy tài nguyên. |
| 409 | Xung đột trạng thái, ví dụ ghế đã được giữ. |
| 422 | Nội dung đúng cú pháp nhưng không đáp ứng yêu cầu xử lý. |
| 429 | Vượt giới hạn tần suất. |
| 500/503 | Lỗi máy chủ hoặc dịch vụ tạm thời không khả dụng. |

### 2.2.5. Định dạng JSON

JSON là định dạng trao đổi dữ liệu dạng văn bản, hỗ trợ object, array, string, number, boolean và null [3]. API sử dụng `Content-Type: application/json` cho dữ liệu JSON. Ví dụ phản hồi danh sách phim (dữ liệu minh họa):

```json
{
  "data": [{"id": 12, "title": "Phim minh họa", "status": "NOW_SHOWING"}]
}
```

Ví dụ phản hồi lỗi HTTP 409:

```json
{
  "error": {"code": "SEAT_UNAVAILABLE", "message": "Ghế đã được giữ hoặc đặt."}
}
```

## 2.3. Công nghệ Back-end

### 2.3.1. Ngôn ngữ PHP

PHP là ngôn ngữ lập trình phía máy chủ, có thể xử lý yêu cầu HTTP, xác thực, kiểm tra dữ liệu, giao tiếp cơ sở dữ liệu và tạo phản hồi JSON. Trong đề tài, PHP đảm nhiệm hai vai trò độc lập: xây dựng API nghiệp vụ ở back-end và dựng trang HTML ở lớp website.

API dự kiến được chia thành router, controller, service và repository. Router xác định endpoint; controller tiếp nhận yêu cầu; service xử lý quy tắc nghiệp vụ; repository thao tác dữ liệu. Cấu trúc này là đề xuất tổ chức mã nguồn, không bắt buộc sử dụng framework PHP cụ thể.

### 2.3.2. PDO và kết nối PostgreSQL

PDO cung cấp giao diện truy cập cơ sở dữ liệu thống nhất trong PHP; trình điều khiển PDO_PGSQL hỗ trợ PostgreSQL [4]. API sử dụng câu lệnh chuẩn bị trước với tham số ràng buộc để giảm nguy cơ SQL injection, đồng thời sử dụng giao dịch khi cập nhật nhiều dữ liệu liên quan. Chuỗi kết nối và mật khẩu cơ sở dữ liệu chỉ được lưu trong cấu hình phía máy chủ.

### 2.3.3. Xác thực và phân quyền

Xác thực xác định danh tính, còn phân quyền xác định các thao tác người dùng được phép thực hiện. Đề tài dự kiến sử dụng token truy cập do API xác minh trên từng yêu cầu; lựa chọn JWT hay token opaque chưa được chốt. Website PHP có thể lưu token trong phiên phía máy chủ và chuyển tiếp yêu cầu tới API. Mật khẩu được băm bằng `password_hash()` và kiểm tra bằng `password_verify()` [5]. Phân quyền theo vai trò phải được kiểm tra tại API, không chỉ ẩn nút trên giao diện. Hạng thành viên và loại ghế là các khái niệm nghiệp vụ độc lập với vai trò quản trị.

## 2.4. Cơ sở dữ liệu PostgreSQL và Supabase

### 2.4.1. PostgreSQL

PostgreSQL là hệ quản trị cơ sở dữ liệu quan hệ đối tượng mã nguồn mở, hỗ trợ SQL, khóa chính, khóa ngoại, ràng buộc duy nhất, giao dịch và cơ chế kiểm soát đồng thời [6]. Mô hình quan hệ phù hợp với các thực thể liên kết như phim, rạp, phòng chiếu, suất chiếu, ghế, khách hàng, đơn đặt vé và thanh toán.

### 2.4.2. Giao dịch và tính toàn vẹn dữ liệu

ACID gồm tính nguyên tử, nhất quán, cô lập và bền vững. Đối với đặt vé, giao dịch giúp cập nhật trạng thái ghế và đơn hàng nhất quán. Một phương án là tạo bản ghi ghế theo từng suất với khóa duy nhất `(screening_id, seat_id)`, khóa dòng trong giao dịch ngắn khi giữ ghế và kiểm tra lại trạng thái trước khi xác nhận. Không duy trì giao dịch cơ sở dữ liệu mở trong suốt thời gian khách chọn ghế hoặc thanh toán; thời hạn giữ ghế được lưu thành dữ liệu nghiệp vụ. Khi giao dịch bên ngoài chưa xác định kết quả, cần đối soát thay vì mặc định thất bại. Cách triển khai chính thức cần được kiểm thử đồng thời.

### 2.4.3. Supabase

Supabase cung cấp PostgreSQL được quản lý cùng nhiều dịch vụ hỗ trợ phát triển ứng dụng. Trong đề tài, vai trò đã xác định của Supabase là lưu trữ cơ sở dữ liệu; chưa lựa chọn Supabase Auth, Storage hay Data API làm thành phần bắt buộc. API PHP kết nối PostgreSQL bằng PDO_PGSQL thông qua kết nối trực tiếp hoặc session pooler phù hợp điều kiện mạng và số kết nối [7]. Cần sử dụng TLS, quyền cơ sở dữ liệu tối thiểu và bảo vệ thông tin kết nối. Nếu không sử dụng Data API công khai, cần giới hạn hoặc vô hiệu hóa quyền truy cập không cần thiết; không dựa vào RLS như sự thay thế cho phân quyền API.

### 2.4.4. Mô hình dữ liệu khái niệm

| Nhóm | Thực thể dự kiến |
|---|---|
| Phim | movies, genres, movie_genres |
| Rạp | provinces, cinemas, auditoriums, seats, screenings |
| Người dùng | users, roles, memberships |
| Đặt vé | screening_seats, seat_holds, bookings, booking_items, tickets |
| Thanh toán | payments |
| Nội dung | promotions, news, rental_requests |

Đây là danh sách khái niệm, chưa phải lược đồ SQL cuối cùng. Một rạp có nhiều phòng; một phòng có nhiều ghế và suất chiếu; mỗi suất chiếu gắn với một phim; mỗi đơn có nhiều mục đặt vé; vé được phát hành theo ghế đã xác nhận.

## 2.5. Công nghệ Front-end

### 2.5.1. PHP dựng website

Website PHP thực hiện dựng trang phía máy chủ (server-side rendering), tái sử dụng bố cục như header, navbar, footer và các thành phần giao diện. Website lấy dữ liệu nghiệp vụ từ RESTful API bằng HTTP (ví dụ PHP cURL) thay vì truy vấn trực tiếp PostgreSQL. Một phương án thống nhất là trình duyệt gửi yêu cầu cùng nguồn tới website PHP; website chuyển tiếp yêu cầu cần thiết tới API Render. Cách này giúp tránh đưa thông tin xác thực dài hạn vào JavaScript và giảm nhu cầu cấu hình CORS.

### 2.5.2. HTML

HTML (HyperText Markup Language) xác định cấu trúc nội dung trang web: tiêu đề, danh sách, biểu mẫu, hình ảnh, liên kết và bảng. Hệ thống sử dụng HTML để xây dựng trang phim, lịch chiếu, sơ đồ ghế, biểu mẫu đăng nhập và giao diện quản trị. Cần dùng phần tử có ngữ nghĩa và nhãn biểu mẫu rõ ràng để hỗ trợ khả năng tiếp cận [8].

### 2.5.3. CSS

CSS (Cascading Style Sheets) quy định cách hiển thị nội dung HTML như màu sắc, kích thước, khoảng cách, bố cục và khả năng thích ứng theo màn hình. Đề tài sử dụng CSS để tùy chỉnh Bootstrap 3, thống nhất giao diện và thể hiện trạng thái ghế trống, ghế đang giữ, ghế đã đặt. Trạng thái không nên chỉ phân biệt bằng màu.

### 2.5.4. JavaScript

JavaScript hỗ trợ tương tác động trên trình duyệt, xử lý sự kiện, cập nhật DOM và gửi yêu cầu HTTP bất đồng bộ. Trong đề tài, JavaScript hỗ trợ lọc rạp, đổi ngày chiếu, chọn ghế, hiển thị thời gian giữ ghế và cập nhật tổng tiền dự kiến. Máy chủ vẫn là nguồn xác nhận cuối cùng về giá và trạng thái ghế. Các thao tác kiểm tra dữ liệu ở client không thay thế kiểm tra ở API.

### 2.5.5. Bootstrap 3 và jQuery

Bootstrap 3 là framework giao diện hỗ trợ bố cục responsive với hệ lưới 12 cột và các thành phần như navbar, form, button, modal. Các plugin JavaScript của Bootstrap 3 cần jQuery [9]. Đề tài giữ Bootstrap 3 theo công nghệ đã lựa chọn, đề xuất dùng bản 3.4.1 và kiểm tra tương thích thư viện phụ thuộc. Bootstrap 3 đã kết thúc vòng đời hỗ trợ thông thường [10], vì vậy không được trình bày như phiên bản hiện đại nhất; cần đánh giá rủi ro phụ thuộc và cân nhắc nâng cấp nếu phạm vi cho phép.

## 2.6. Nền tảng triển khai Render và Docker

Render cung cấp môi trường triển khai dịch vụ web. PHP không nằm trong nhóm runtime được Render hỗ trợ trực tiếp theo tài liệu nền tảng; có thể chạy PHP thông qua Docker [11]. Docker đóng gói ứng dụng, PHP runtime, máy chủ web và các extension cần thiết như PDO_PGSQL vào image. Đây là phương án triển khai API đề xuất, chưa có bằng chứng đã build hoặc deploy thành công.

API được triển khai dưới dạng Render Web Service, lắng nghe trên giao diện mạng và cổng theo yêu cầu nền tảng, nhận cấu hình từ biến môi trường, giao tiếp với Supabase qua kết nối được bảo vệ. Có thể cung cấp endpoint kiểm tra sức khỏe như `/health` không trả thông tin bí mật. Hosting cho website PHP chưa được xác định; website cần môi trường có khả năng thực thi PHP, không phải chỉ hosting tệp tĩnh.

## 2.7. Kiến trúc tổng thể của hệ thống

```mermaid
flowchart LR
 U[Trình duyệt khách hàng và quản trị] -->|HTTPS| W[Website PHP - HTML CSS JS Bootstrap 3]
 W -->|HTTPS - HTTP API và JSON| A[PHP RESTful API - Render Docker]
 A -->|PDO_PGSQL qua TLS| D[(PostgreSQL - Supabase)]
 A --> E[Dịch vụ email]
 A --> P[Thanh toán mô phỏng hoặc cổng thanh toán]
```

*Hình 2.1. Kiến trúc triển khai đề xuất.*

| Thành phần | Công nghệ | Trách nhiệm |
|---|---|---|
| Trình duyệt | HTML, CSS, JS, Bootstrap 3, jQuery | Hiển thị và tương tác. |
| Website | PHP | Dựng trang và gọi API. |
| Back-end | PHP RESTful API | Xác thực, phân quyền, nghiệp vụ, phản hồi JSON. |
| CSDL | PostgreSQL trên Supabase | Lưu trữ và bảo đảm toàn vẹn dữ liệu. |
| Hosting API | Render, Docker đề xuất | Chạy dịch vụ API. |
| Dịch vụ tích hợp | Email, thanh toán | Gửi vé và xử lý kết quả giao dịch theo phạm vi. |

## 2.8. Thiết kế API ở mức tổng quan

| Phương thức | Endpoint dự kiến | Công dụng |
|---|---|---|
| GET | `/api/v1/movies` | Danh sách phim, lọc trạng thái. |
| GET | `/api/v1/cinemas` | Danh sách rạp, lọc tỉnh/thành. |
| GET | `/api/v1/screenings` | Danh sách suất chiếu. |
| GET | `/api/v1/screenings/{id}/seats` | Trạng thái ghế. |
| POST | `/api/v1/auth/register` | Đăng ký. |
| POST | `/api/v1/auth/login` | Đăng nhập. |
| POST | `/api/v1/seat-holds` | Giữ ghế. |
| POST | `/api/v1/bookings` | Tạo đơn. |
| POST | `/api/v1/bookings/{id}/payments` | Khởi tạo thanh toán. |
| GET | `/api/v1/tickets` | Xem vé của tài khoản. |

Danh mục trên minh họa thiết kế, không thay thế đặc tả API chi tiết. Khi lập trình cần thống nhất schema, tham số, mã lỗi, xác thực và kiểm thử từng endpoint; có thể mô tả hợp đồng bằng OpenAPI.

## 2.9. Bảo mật, kiểm thử và yêu cầu phi chức năng

Hệ thống cần bảo vệ thông tin cá nhân bằng HTTPS, băm mật khẩu, kiểm tra quyền trên từng tài nguyên, xác thực đầu vào, truy vấn có tham số, mã hóa đầu ra HTML phù hợp ngữ cảnh, bảo vệ CSRF đối với yêu cầu dựa trên cookie và giới hạn tần suất thao tác nhạy cảm. Token, mật khẩu, khóa API không được ghi vào log hoặc mã nguồn công khai. Thông tin thanh toán thật không được thu thập trong chế độ mô phỏng. Thông báo email không phải điều kiện duy nhất chứng minh vé đã phát hành; lỗi gửi thư cần cho phép thử lại mà không tạo thêm vé.

Kiểm thử dự kiến gồm kiểm thử đơn vị cho quy tắc nghiệp vụ, kiểm thử tích hợp API–PostgreSQL, kiểm thử giao diện và kiểm thử đầu cuối. Các tình huống trọng tâm là giữ ghế đồng thời, hết hạn giữ ghế, thanh toán lặp, truy cập vé của người khác, lỗi email và gián đoạn kết nối. Chỉ tiêu hiệu năng, số ca kiểm thử và kết quả đo phải được bổ sung sau triển khai; không tự đặt số liệu như kết quả thực nghiệm.

## 2.10. Kết luận chương

Các công nghệ đã lựa chọn tạo thành kiến trúc gồm website PHP, RESTful API PHP và cơ sở dữ liệu PostgreSQL trên Supabase. Render đảm nhiệm môi trường chạy API. HTML, CSS, JavaScript và Bootstrap 3 hỗ trợ xây dựng giao diện. Sự tách biệt giữa giao diện và nghiệp vụ, kết hợp với các quy tắc HTTP và giao dịch cơ sở dữ liệu, là nền tảng để phân tích, thiết kế và xây dựng hệ thống trong các chương tiếp theo.

# TÀI LIỆU THAM KHẢO GỢI Ý

Các mục dưới đây dùng làm nguồn lý thuyết và kỹ thuật. Ngày truy cập bản thảo: 11/12/2026. Các nguồn [3], [6], [8] là đường dẫn tài liệu chính thức đề xuất để đối chiếu thêm; các nguồn còn lại đã được tra cứu trong phiên soạn thảo. Cần chuẩn hóa cách trích dẫn theo mẫu của trường.

1. Fielding, R. T. (2000). *Architectural Styles and the Design of Network-based Software Architectures*. University of California, Irvine, Chương 5. https://ics.uci.edu/~fielding/pubs/dissertation/rest_arch_style.htm
2. Fielding, R., Nottingham, M., & Reschke, J. (2022). *HTTP Semantics*, RFC 9110. https://www.rfc-editor.org/rfc/rfc9110.html
3. Bray, T. (2017). *The JavaScript Object Notation (JSON) Data Interchange Format*, RFC 8259. https://www.rfc-editor.org/rfc/rfc8259.html
4. PHP Documentation. *PHP Data Objects; PostgreSQL PDO Driver*. https://www.php.net/manual/en/book.pdo.php ; https://www.php.net/manual/en/ref.pdo-pgsql.php
5. PHP Documentation. *password_hash*. https://www.php.net/manual/en/function.password-hash.php
6. PostgreSQL Documentation. *Transactions; Constraints; Concurrency Control*. https://www.postgresql.org/docs/current/tutorial-transactions.html ; https://www.postgresql.org/docs/current/ddl-constraints.html ; https://www.postgresql.org/docs/current/mvcc.html
7. Supabase Documentation. *Connect to your database*. https://supabase.com/docs/guides/database/connecting-to-postgres
8. MDN Web Docs. *Web technology reference*. https://developer.mozilla.org/en-US/docs/Web
9. Bootstrap Documentation. *Getting started – v3.4*. https://getbootstrap.com/docs/3.4/getting-started/
10. Bootstrap Documentation. *About – v3.4*. https://getbootstrap.com/docs/3.4/about/
11. Render Documentation. *Supported Languages; Docker on Render; Web Services*. https://render.com/docs/language-support ; https://render.com/docs/docker ; https://render.com/docs/web-services

# GHI CHÚ HOÀN THIỆN BÁO CÁO (KHÔNG THUỘC NỘI DUNG CHƯƠNG)

- Tài liệu nền: `DAC-TA-CHUC-NANG-HE-THONG-DAT-VE-XEM-PHIM.md`, phiên bản 1.0.
- Đã xác định: PHP API, PHP website, PostgreSQL/Supabase, Render cho API, Bootstrap 3, HTML, CSS, JavaScript.
- Chưa xác định: phiên bản PHP/PostgreSQL, framework PHP, hosting website, nhà cung cấp email, hình thức token, cơ chế thanh toán thật và tên thương hiệu hệ thống.
- Đề xuất cần duyệt: Docker trên Render, PDO_PGSQL, modular monolith, website PHP chuyển tiếp yêu cầu API, Bootstrap 3.4.1, thanh toán mô phỏng cho MVP.
- Bổ sung hình ảnh khảo sát do nhóm tự thu thập, nguồn lý thuyết SOA phù hợp giáo trình, phiên bản phần mềm thực tế, ERD và biểu đồ thiết kế ở chương sau.
- Không trình bày chức năng dự kiến như kết quả đã hoàn thành; cập nhật nội dung sau kiểm thử và nghiệm thu.
