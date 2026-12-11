# Website PHP trên InfinityFree

`src/frontend/htdocs/` là **nguồn website duy nhất**. Copy nguyên nội dung thư mục này lên InfinityFree, không chuyển file ra ngoài document root và không tạo gói triển khai. Chưa có bằng chứng đã deploy hosting thật; CIN-046 chưa hoàn thành.

## Triển khai trong ba bước

1. Mở `src/frontend/htdocs/config/app.php`, đổi giá trị mặc định `api_base_url` thành URL HTTPS của API Render, ví dụ `https://<ten-dich-vu>.onrender.com` (không thêm `/api/v1`). Đây là nơi duy nhất cấu hình URL API của website. Không đặt API key, DB password, Bearer hay Google OAuth vào tệp này. Biến tiến trình API_BASE_URL chỉ dùng ghi đè khi phát triển/kiểm thử; InfinityFree không cần cấu hình biến môi trường.
2. Trong File Manager/FTP của InfinityFree, mở đúng `htdocs/` của tên miền rồi chép **toàn bộ nội dung** `src/frontend/htdocs/` vào đó, gồm `.htaccess` ẩn và toàn bộ assets/vendor. `index.php` phải nằm ngay tại `htdocs/index.php`, không tạo thêm tầng `htdocs/htdocs/`. Không upload tests, backend, .env, credential, log, database hoặc thư mục gốc dự án. Không cần Composer CLI, Docker Desktop hoặc cài dependency trên hosting.
3. Mở tên miền bằng HTTPS, kiểm tra trang chủ, asset, trạng thái API và các trang tài khoản; thực hiện kiểm tra bảo mật bên dưới. Backend phải có FRONTEND_BASE_URL trỏ tới tên miền HTTPS này để liên kết xác minh/reset quay đúng website; đây là cấu hình backend riêng, không đưa secret lên frontend.

## Bố cục được copy nguyên trạng

```text
src/frontend/
├── htdocs/
│   ├── .htaccess
│   ├── index.php
│   ├── api.php
│   ├── bootstrap.php
│   ├── config/app.php
│   ├── lib/
│   ├── pages/
│   ├── layouts/
│   └── assets/
│       ├── css/
│       ├── js/
│       ├── img/
│       └── vendor/
└── tests/
```

Không cần thư mục components khi chưa có component tách riêng. Nếu bổ sung sau này, quy tắc .htaccess hiện có đã chặn truy cập HTTP tới components. PHP include nội bộ vẫn hoạt động; quy tắc HTTP không ngăn PHP đọc file.

## Kiểm tra sau upload

| Yêu cầu HTTP | Kết quả mong đợi |
|---|---|
| `/`, `/login`, `/register`, `/forgot-password` | 200, không lỗi PHP; giao diện và asset đầy đủ |
| `/index.php?page=login` | Trang đăng nhập; các liên kết đẹp vẫn cần rewrite |
| `/assets/css/app.css`, `/assets/vendor/jquery.min.js` | 200, đúng CSS/JavaScript |
| `/api.php?path=health` | JSON health của Render; lỗi upstream phải hiện rõ, không tính là kết nối thành công |
| `/khong-ton-tai` | 404 |
| `/bootstrap.php`, `/config/app.php`, `/lib/Session.php` | 403 |
| `/pages/auth/login.php`, `/layouts/main.php`, `/.htaccess`, `/.env` | 403 |
| `/assets/` | Không liệt kê file |
| `/api.php?path=https://example.com` | 404; proxy không nhận URL tùy ý |
| POST đăng ký/đăng nhập không CSRF | 403 |
| `/profile` khi chưa đăng nhập | Chuyển tới đăng nhập |

Sau đó đăng nhập bằng tài khoản thử được phép, kiểm tra hồ sơ, logout và truy cập lại profile. Cookie cinema_session cần Secure khi HTTPS, HttpOnly, SameSite=Lax; session ID đổi sau login/logout. Bearer chỉ lưu trong session máy chủ, không xuất trong HTML/JSON/URL/localStorage. Website chỉ gọi REST qua cURL; không kết nối PostgreSQL.

## Apache, PHP và xử lý lỗi

Website dùng PHP 8.2+, cURL, mbstring, OpenSSL/CA bundle, Apache với rewrite và hỗ trợ .htaccess. `.htaccess` tắt directory listing, chặn dotfile/thư mục nội bộ/PHP không phải entrypoint, rồi chuyển route về index.php. Không chạy router phát triển trên hosting. Nếu xuất hiện 500 sau upload, xem lỗi hosting và kiểm tra directive được hỗ trợ; không xóa quy tắc bảo vệ nội bộ để làm website chạy. Nếu URL đẹp 404 nhưng query page hoạt động, kiểm tra .htaccess ẩn đã được copy vào đúng htdocs.

Nếu API lỗi, đối chiếu URL ở config/app.php, trạng thái Render, TLS/CA và khả năng outbound HTTPS từ hosting. Không tắt xác minh TLS. Nếu PHP không giữ được session, kiểm tra session.save_path của hosting có quyền ghi và nằm ngoài document root; không tạo thư mục chứa token/cookie/session trong htdocs. Không tin header X-Forwarded-Proto tùy ý từ client để bật Secure.

Trang tài khoản có no-store/no-referrer. Liên kết xác minh/reset có token dùng một lần; cần xác minh cách hosting xử lý access log/query string trước khi sử dụng thật. Không bật hiển thị lỗi PHP chứa thông tin nội bộ hoặc lưu log nhạy cảm trong htdocs.

## Kiểm tra tại máy phát triển

```powershell
# Terminal API, nếu cần backend thật:
php -S 127.0.0.1:8080 -t src/backend/public src/backend/public/router.php
# Terminal website:
$env:API_BASE_URL='http://127.0.0.1:8080'
php -S 127.0.0.1:8081 -t src/frontend/htdocs src/frontend/tests/router.php
# Hồi quy frontend với API giả lập, không cần Main:
php src/frontend/tests/accounts.php --security-only
# Smoke dùng backend/Main thật, chỉ đọc:
php src/frontend/tests/smoke.php
```

Các test nằm ngoài htdocs. Built-in server chỉ mô phỏng chặn HTTP bằng tests/router.php; kết quả đó không chứng minh .htaccess hoạt động trên Apache/InfinityFree. API Render, HTTPS/cookie Secure và hosting thật phải được ghi nhận riêng khi kiểm tra được.
