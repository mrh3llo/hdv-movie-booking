# Hướng dẫn RESTful API cho người mới bắt đầu

## 1. API làm gì?

RESTful API là lớp nhận yêu cầu HTTP, kiểm tra dữ liệu/quyền, truy vấn PostgreSQL và trả JSON. Trong đồ án, API PHP xử lý tài khoản, phim, rạp, suất, ghế, đơn, thanh toán mô phỏng và vé. Frontend PHP không truy cập PostgreSQL trực tiếp.

REST dùng phương thức:

- `GET`: đọc dữ liệu.
- `POST`: tạo dữ liệu hoặc thực hiện một hành động.
- `PATCH`: cập nhật một phần tài nguyên.
- `DELETE`: ngừng/xóa tài nguyên trong các API quản trị có hỗ trợ.

Base URL thực tế trong backend là `/api/v1`; kiểm tra dịch vụ dùng `/health`. Các endpoint dưới đây là những route thực tế trong `src/backend/routes/api.php`.

## 2. Kiến trúc

```mermaid
flowchart LR
    U[Trình duyệt] --> F[PHP Frontend<br/>InfinityFree]
    F -->|HTTP/JSON qua cURL| A[PHP RESTful API<br/>Render]
    A -->|PDO_PGSQL/TLS| D[(Supabase PostgreSQL)]
    A --> G[Gmail API OAuth]
```

- Frontend: PHP Server-Side Rendering, lưu bearer token trong session PHP; gọi API bằng `ApiClient` và proxy cùng origin `api.php`.
- Backend: entrypoint `public/index.php`, router tự viết, controllers, services, middleware và PDO.
- Database: Supabase Main PostgreSQL; bảng MVP khoảng 25 bảng.
- Gmail: gửi xác minh, khôi phục và xác nhận vé qua OAuth 2.0.

## 3. Cấu trúc backend thực tế

```text
src/backend/
├── public/index.php       # Entry point HTTP
├── routes/api.php         # Khai báo endpoint
├── middleware/            # Access log và xác thực Bearer
├── controllers/           # Nhận Request, gọi service, trả Response
├── services/              # Quy tắc nghiệp vụ và truy vấn PDO
├── support/               # Router, Request, Response, Database, Logger
├── config/bootstrap.php   # Nạp cấu hình và autoload
└── phpunit.xml            # Cấu hình unit/integration
```

Không có thư mục repository PHP trong mã nguồn hiện tại. Các service truy vấn CSDL trực tiếp qua PDO.

- `Router`: đối sánh phương thức và đường dẫn, ví dụ `/api/v1/movies/{id}`.
- `Middleware`: `AuthMiddleware` kiểm tra Bearer, vai trò và phạm vi rạp.
- `Controller`: không chứa SQL phức tạp; chuyển dữ liệu sang service.
- `Service`: thực thi xác minh, truy vấn và transaction.
- `Database`: tạo PDO_PGSQL, bắt buộc Supabase đã duyệt và TLS.
- `Request/Response`: đọc JSON, query/header và tạo JSON envelope.

## 4. Một request chạy như thế nào

```mermaid
sequenceDiagram
    participant Browser as Trình duyệt
    participant FE as Frontend PHP
    participant Router as Router
    participant MW as Middleware
    participant Logic as Controller/Service
    participant DB as PostgreSQL
    Browser->>FE: Gửi trang hoặc form
    FE->>Router: HTTP request qua cURL
    Router->>MW: Xác thực khi endpoint yêu cầu
    MW->>Logic: Kiểm tra đầu vào/quyền
    Logic->>DB: Prepared statement/transaction
    DB-->>Logic: Dữ liệu
    Logic-->>FE: JSON {data/meta hoặc error}
    FE-->>Browser: Hiển thị HTML
```

Thành công dùng:

```json
{ "data": {}, "meta": { "page": 1, "pageSize": 20, "total": 6, "totalPages": 1 } }
```

Lỗi dùng:

```json
{ "error": { "code": "VALIDATION_ERROR", "message": "Dữ liệu đầu vào không hợp lệ." } }
```

## 5. Tạo endpoint phim

Route trong `routes/api.php`:

```php
$router->get(
    '/api/v1/movies',
    static fn (Request $request): Response =>
        (new CatalogController($catalogService()))->movies($request)
);
```

Route chuyển request sang `CatalogController`, sau đó gọi `CatalogService::movies()`.

`CatalogService` đọc `status`, `search`, `genreId`, `page` và `pageSize`; chỉ lấy phim có `is_published=true`, dùng prepared statement để tránh SQL injection.

```php
$where = ['m.is_published = true'];
$statement = $this->pdo->prepare(
    'SELECT m.id, m.title, m.status
     FROM movies m
     WHERE ' . implode(' AND ', $where) .
    ' ORDER BY m.title LIMIT :limit OFFSET :offset'
);
```

Controller trả JSON:

```php
$result = $this->catalog->movies($request->query());
return Response::data($result['items'], 200, $result['meta']);
```

Frontend PHP gọi bằng `ApiClient`:

```php
$api = $config['api']['client'];
$response = $api->get('api/v1/movies', [
    'status' => 'NOW_SHOWING',
    'pageSize' => 6,
]);
```

`ApiClient` dùng PHP cURL, đặt `Accept: application/json`, gửi Bearer token khi có và tách `data`, `meta`, `error`.

## 6. Xác thực và bảo mật

- Bearer: đăng nhập trả chuỗi opaque token; phía backend chỉ lưu SHA-256 trong `auth_tokens`.
- Vai trò: `CUSTOMER`, `STAFF`, `ADMIN`; endpoint `/admin/**` kiểm tra role.
- `AuthMiddleware::requireUser()` kiểm tra header `Authorization: Bearer <token>`.
- Token hết hạn hoặc bị thu hồi trả `401 UNAUTHENTICATED`.
- Sai vai trò hoặc tài nguyên không thuộc người dùng trả `403 FORBIDDEN`.
- Nhập dữ liệu được kiểm tra kiểu, bắt buộc, độ dài và miền giá trị trước truy vấn.
- Frontend lưu Bearer trong session PHP, không trả token về JavaScript; form có CSRF.

Trạng thái thường dùng: `200`, `201`, `204`, `400`, `401`, `403`, `404`, `409`, `422`, `429`, `500`.

## 7. Tổng hợp endpoint thực tế

| Nhóm | HTTP và endpoint | Mục đích | Xác thực |
|---|---|---|---|
| Tài khoản | `POST /auth/register`, `/auth/login`, `/auth/logout` | Đăng ký, đăng nhập, đăng xuất | Login/logout theo Bearer |
| Xác minh/khôi phục | `POST /auth/email-verifications`, `/email-verification-requests`, `/password-reset-requests`, `/password-resets` | Xác minh email, đặt lại mật khẩu | Không, trừ logout |
| Hồ sơ | `GET/PATCH /me`; `POST /me/password-changes` | Xem/sửa hồ sơ, đổi mật khẩu | Bearer |
| Phim/thể loại | `GET /movies`, `/movies/{id}`, `/genres` | Danh sách, chi tiết, thể loại | Không |
| Tỉnh/rạp | `GET /provinces`, `/cinemas`, `/cinemas/{id}` | Danh mục hành chính và rạp | Không |
| Suất/ghế | `GET /screenings`, `/screenings/{id}/seats` | Suất theo phim/rạp/ngày, sơ đồ ghế | Không |
| Giữ ghế/đơn | `POST /seat-holds`, `POST /bookings` | Giữ ghế, tạo đơn | Bearer |
| Thanh toán | `POST /bookings/{id}/payment` | Thanh toán mô phỏng có idempotency | Bearer |
| Vé/lịch sử | `GET /me/bookings`, `/me/tickets` | Xem đơn và vé của tài khoản | Bearer |
| Quản trị người dùng | `GET/PATCH /admin/users`, `/admin/users/{userId}` | Liệt kê và cập nhật tài khoản | Admin |
| Quản trị catalog | CRUD `/admin/genres`, `/admin/movies`, `/admin/cinemas`, `/admin/auditoriums`, `/admin/seat-types`, `/admin/seats`, `/admin/screenings`, `/admin/policies` | Quản lý dữ liệu MVP | Admin/Staff theo route |
| Quản trị giao dịch | `GET /admin/bookings`, `/admin/tickets` | Tra cứu đơn và vé | Admin/Staff |

`GET /health` nằm ngoài `/api/v1`; `GET /api/v1` trả thông tin API.

## 8. Thử API bằng cURL

Public:

```bash
curl "http://127.0.0.1:8080/api/v1/movies?status=NOW_SHOWING&page=1&pageSize=6"
```

Phản hồi mẫu:

```json
{
  "data": [
    { "id": "...", "title": "Anh Hùng Đêm", "status": "NOW_SHOWING" }
  ],
  "meta": { "page": 1, "pageSize": 6, "total": 3, "totalPages": 1 }
}
```

Đăng nhập:

```bash
curl -X POST "http://127.0.0.1:8080/api/v1/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"email":"customer@example.com","password":"<mat-khau-demo>"}'
```

Gọi API cần bearer:

```bash
curl "http://127.0.0.1:8080/api/v1/me/tickets" \
  -H "Authorization: Bearer <opaque-token>"
```

Không đưa mật khẩu, refresh token hay bearer thật vào tài liệu/log.

## 9. Luồng đặt vé hoàn chỉnh

```mermaid
sequenceDiagram
    participant K as Khách
    participant API as Backend
    participant DB as PostgreSQL
    K->>API: Chọn screening và ghế
    API->>DB: Khóa/kiểm tra ghế trong transaction
    API->>DB: Tạo seat_holds, hết hạn 10 phút
    K->>API: Tạo booking từ hold
    API->>DB: Chốt giá server, tạo booking_items
    K->>API: Thanh toán mô phỏng có idempotencyKey
    API->>DB: Ghi payment, booking, screening_seats SOLD
    API->>DB: Tạo một ticket cho mỗi booking item
    API->>K: Trả trạng thái đơn và vé
    API->>Gmail: Gửi xác nhận sau commit
```

- Ghế đồng thời: transaction khóa ghế, một request thắng; ghế còn lại không giữ một phần.
- Hết hạn: dọn hold/booking hết hạn trước tiếp tục ghi.
- Thanh toán lặp: khóa `booking_id + idempotencyKey` tránh tạo payment trùng.
- Vé: ticket tạo theo từng `booking_item`; kiểm tra insert và bảo vệ booking item/trạng thái ghế để tránh phát hành trùng.
- Email: gửi sau commit CSDL; lỗi email không đảo ngược booking/ticket.

Phần booking trong mã nguồn đã triển khai, nhưng thanh toán thật, refund, SMS và cancellation P2/P3 không thuộc MVP. Xác minh công khai hosting còn phụ thuộc triển khai Render/InfinityFree.
