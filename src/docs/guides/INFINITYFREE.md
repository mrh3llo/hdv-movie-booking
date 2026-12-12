# Website PHP trên InfinityFree

`src/frontend/htdocs/` là **nguồn website duy nhất**. Website hiện được deploy tại `https://kquoc-project.free.je/movie-booking/`, tương ứng thư mục vật lý `htdocs/movie-booking/`. Bản sửa cấu hình API trong hướng dẫn này chưa được upload hoặc xác minh trên hosting.

## Triển khai

1. Tạo `src/frontend/htdocs/.env` với đúng một dòng:

   ```dotenv
   API_BASE_URL=https://hdv-movie-booking.onrender.com
   ```

   URL chỉ là origin dịch vụ Render; không thêm `/api` hoặc `/api/v1`. Không thêm secret hay biến cấu hình khác. Có thể sao chép `.env.example` thành `.env` rồi lưu trong document root.
2. Trong File Manager/FTP InfinityFree, mở hoặc tạo `htdocs/movie-booking/`. Chép **toàn bộ nội dung bên trong** `src/frontend/htdocs/` vào đó, gồm `.env`, `.env.example`, `.htaccess` và assets. Bật hiển thị file ẩn. Kết quả phải có `htdocs/movie-booking/index.php` và `htdocs/movie-booking/assets/vendor/bootstrap.min.css`, không có tầng `htdocs/movie-booking/htdocs/`. Không tải `tests/`, backend, log, database hay `htdocs.zip` lên hosting.
3. Mở `https://kquoc-project.free.je/movie-booking/` bằng HTTPS. Kiểm tra trang chủ, CSS, JavaScript, route đăng nhập và API health theo bảng dưới. Backend cần có `FRONTEND_BASE_URL=https://kquoc-project.free.je/movie-booking` để link xác minh/reset quay lại đúng website; đây là cấu hình backend, không phải frontend.

`API_BASE_URL` được đọc từ `.env` tại document root; nếu có biến môi trường runtime thì biến đó được ưu tiên. `app_url()`, `asset_url()` và `redirect()` dùng base path tự nhận diện từ `SCRIPT_NAME`; `api_proxy_url()` tạo URL cùng origin. Không cần khai báo `APP_BASE_PATH`/`APP_BASE_URL`, không sửa từng template và không nối base path frontend vào URL Render. `APP_BASE_URL` không cần cho liên kết nội bộ.

### Domain root và thư mục con

Router nhận diện thư mục triển khai từ `SCRIPT_NAME`, nên cùng bộ mã chạy được tại domain root hoặc `/movie-booking/` mà không cần thêm biến trong `.env`. Nếu URL không khớp, kiểm tra rewrite ở `.htaccess` cấp cha của `htdocs/`.

## Bố cục được copy nguyên trạng

```text
src/frontend/
├── htdocs/
│   ├── .htaccess
│   ├── .env           # Tạo cục bộ; không commit
│   ├── .env.example
│   ├── index.php
│   ├── api.php
│   ├── bootstrap.php
│   ├── config/app.php
│   ├── lib/
│   ├── pages/
│   ├── layouts/
│   └── assets/
│       ├── css/       # Design tokens và giao diện
│       ├── js/
│       ├── img/
│       └── vendor/    # Bootstrap và jQuery cục bộ
└── tests/
```

Không cần thư mục components khi chưa có component tách riêng. Nếu bổ sung sau này, quy tắc .htaccess hiện có đã chặn truy cập HTTP tới components. PHP include nội bộ vẫn hoạt động; quy tắc HTTP không ngăn PHP đọc file.

## Kiểm tra sau upload

| Yêu cầu HTTP | Kết quả mong đợi |
|---|---|
| `/movie-booking/`, `/movie-booking/index.php`, `/movie-booking/movies`, `/movie-booking/login` | 200, đúng trang và có CSS |
| `/movie-booking/assets/vendor/bootstrap.min.css` và `/movie-booking/assets/css/{tokens,base,components,layout,customer,admin,responsive}.css` | 200, `Content-Type: text/css` |
| `/movie-booking/assets/vendor/jquery.min.js`, `/movie-booking/assets/vendor/bootstrap.min.js`, `/movie-booking/assets/js/app.js` | 200, JavaScript tải thành công |
| `/movie-booking/index.php?page=login` | Vẫn hiển thị trang đăng nhập |
| `/movie-booking/api.php?path=health` | JSON health từ Render; lỗi upstream phải hiển thị rõ, không tính là kết nối thành công |
| `/movie-booking/khong-ton-tai` | 404 |
| `/movie-booking/bootstrap.php`, `/movie-booking/config/app.php`, `/movie-booking/lib/Session.php` | 403 |
| `/movie-booking/pages/auth/login.php`, `/movie-booking/layouts/main.php`, `/.htaccess`, `/movie-booking/.env`, `/movie-booking/.env.example` | 403 |
| `/movie-booking/assets/` | Không liệt kê file |
| `/movie-booking/api.php?path=https://example.com` | 404; proxy không nhận URL tùy ý |
| POST đăng ký/đăng nhập không CSRF | 403 |
| `/movie-booking/profile` khi chưa đăng nhập | Chuyển tới `/movie-booking/login` |

Sau đó đăng nhập bằng tài khoản thử được phép, kiểm tra hồ sơ, logout và truy cập lại profile. Cookie cinema_session cần Secure khi HTTPS, HttpOnly, SameSite=Lax; session ID đổi sau login/logout. Bearer chỉ lưu trong session máy chủ, không xuất trong HTML/JSON/URL/localStorage. Website chỉ gọi REST qua cURL; không kết nối PostgreSQL.

## Apache, PHP và xử lý lỗi

Website dùng PHP 8.2+, cURL, mbstring, OpenSSL/CA bundle, Apache với rewrite và hỗ trợ `.htaccess`. File `.htaccess` trong `src/frontend/htdocs/` áp dụng cả khi thư mục đó được triển khai dưới `/movie-booking/`; nó tắt directory listing, chặn dotfile/thư mục nội bộ/PHP không phải entrypoint, rồi chuyển route về `index.php`. Nếu có `.htaccess` ở thư mục cha `htdocs/`, kiểm tra các rewrite/redirect của file cha không bắt hoặc đổi URL `/movie-booking/` trước khi rule trong thư mục ứng dụng chạy. Không xóa quy tắc bảo vệ để xử lý lỗi 500. Nếu URL đẹp 404 nhưng query page hoạt động, kiểm tra `.htaccess` ẩn đã được chép vào `htdocs/movie-booking/`.

Nếu API lỗi, đối chiếu URL trong `.env`, trạng thái Render, TLS/CA và khả năng outbound HTTPS từ hosting. Không tắt xác minh TLS. Nếu PHP không giữ được session, kiểm tra session.save_path của hosting có quyền ghi và nằm ngoài document root; không tạo thư mục chứa token/cookie/session trong htdocs. Không tin header X-Forwarded-Proto tùy ý từ client để bật Secure.

Trang tài khoản có no-store/no-referrer. Liên kết xác minh/reset có token dùng một lần; cần xác minh cách hosting xử lý access log/query string trước khi sử dụng thật. Không bật hiển thị lỗi PHP chứa thông tin nội bộ hoặc lưu log nhạy cảm trong htdocs.

## Kiểm tra tại máy phát triển

```powershell
# Terminal API, nếu cần backend thật:
php -S 127.0.0.1:8080 -t src/backend/public src/backend/public/router.php
# Terminal website:
$env:APP_ENV='local'
$env:API_BASE_URL='http://127.0.0.1:8080'
php -S 127.0.0.1:8081 -t src/frontend/htdocs src/frontend/tests/router.php
# Parser/API client:
php src/frontend/tests/config.php
php src/frontend/tests/api-client.php
# Hồi quy frontend với API giả lập, không cần Main:
php src/frontend/tests/accounts.php --security-only
# Smoke dùng API và frontend cục bộ, kiểm tra cả domain root và /movie-booking:
php src/frontend/tests/smoke.php
```

Các test nằm ngoài htdocs. Built-in server mô phỏng hai kiểu URL và static assets; kết quả đó không chứng minh `.htaccess` hoạt động trên Apache/InfinityFree. API Render, HTTPS/cookie Secure và hosting thật phải được ghi nhận riêng sau khi upload.
