# Triển khai backend PHP lên Render

Hướng dẫn này dùng Docker cloud build, GitHub và Supabase Main hiện hữu. Không cần Docker Desktop hoặc PostgreSQL local.

## 1. Cấu hình chính xác

| Mục | Giá trị |
|---|---|
| Service Type | `Web Service` |
| Service Name | `hdv-movie-booking-api` (hoặc tên trống riêng; Render còn tên miền) |
| Repository | `https://github.com/mrh3llo/hdv-movie-booking.git` |
| Branch | `main` |
| Region | Singapore hoặc vùng gần người dùng Việt Nam nhất |
| Runtime | `Docker` |
| Root Directory | để trống |
| Dockerfile Path | `Dockerfile` |
| Docker Build Context | `.` |
| Docker Command | để trống; Dockerfile đã dùng entrypoint |
| Health Check Path | `/health` |
| Instance | `Free` để thử, `Starter` để demo ổn định hơn |

`Dockerfile` nằm ở thư mục gốc và COPY source tương ứng với build context `.`. Không đặt Root Directory `src/backend`; không đặt Dockerfile path là `src/backend/Dockerfile`.

## 2. Chuẩn bị và đẩy mã nguồn

Tại PowerShell:

```powershell
git status --short
git pull --ff-only origin main
git push origin main
git ls-remote origin
```

Kết quả mong đợi:

- Worktree không còn thay đổi nhạy cảm.
- Nhánh `main` đã có trên GitHub.
- Không có `.env`, `.env.render`, OAuth JSON, token, dump hay log trong danh sách commit.

Quét trước khi push:

```powershell
git check-ignore src/backend/.env src/backend/.env.render
git check-ignore src/backend/client_secret_placeholder.json
git ls-files | Select-String '\.(env|pem|key|dump|backup)$|client_secret|refresh_token'
```

Không upload `.env.render`, dù dự án hiện có chỉ là tệp cục bộ được ignore.

## 3. Tạo hoặc sửa Web Service

1. Đăng nhập Render → **Dashboard** → **New** → **Web Service**.
2. Kết nối GitHub repository `mrh3llo/hdv-movie-booking`.
3. Chọn nhánh `main`.
4. Nhập đúng bảng cấu hình ở mục 1.
5. Chọn runtime Docker; không chọn Native PHP.
6. Health Check Path nhập `/health`.
7. Instance Type: Free để kiểm thử hoặc Starter để trình demo.

Tại **Advanced**:

- Docker Build Context Directory: `.`
- Dockerfile Path: `Dockerfile`
- Docker Command: để trống
- Auto-Deploy: bật để commit `main` mới tự build

Nếu service cũ đang dùng Native, chọn **Settings** → chuyển Runtime sang Docker và lưu. Chỉ đổi branch/root/build context nếu service hiện đang sai.

## 4. Biến môi trường bắt buộc

Mở Render service → **Environment** → **Add Environment Variable**:

| Key | Giá trị |
|---|---|
| `APP_NAME` | `Cinema Booking API` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_TIMEZONE` | `Asia/Ho_Chi_Minh` |
| `LOG_LEVEL` | `info` |
| `DB_HOST` | Host session pooler Supabase của cùng project Main |
| `DB_PORT` | `5432` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | Username pooler Supabase |
| `DB_PASSWORD` | Database password mới/đang dùng, nhập riêng trong Render |
| `DB_SSLMODE` | `require` |
| `DB_CONNECT_TIMEOUT` | `10` |
| `MAIN_TARGET_FINGERPRINT` | Giá trị `targetSha256` trả về bởi `db-inspect.php` |
| `MAIL_PROVIDER` | `gmail` |
| `MAIL_FROM_ADDRESS` | Sender Gmail đã xác minh |
| `MAIL_FROM_NAME` | `Movie Booking` |
| `GOOGLE_CLIENT_ID` | OAuth 2.0 Client ID |
| `GOOGLE_CLIENT_SECRET` | OAuth 2.0 Client Secret |
| `GOOGLE_REFRESH_TOKEN` | Refresh token OAuth |
| `FRONTEND_BASE_URL` | HTTPS của InfinityFree, nhập sau khi biết tên miền |
| `SEAT_HOLD_MINUTES` | `10` |
| `MAX_SEATS_PER_BOOKING` | `8` |
| `PAYMENT_DRIVER` | `simulated` |

Không nhập secret trong giao diện public, README, Dockerfile hoặc tài liệu.

Lấy fingerprint cục bộ mà không in secret:

```powershell
php src/backend/bin/db-inspect.php --env=base
```

Copy chỉ trường `targetSha256` vào `MAIN_TARGET_FINGERPRINT`. Đây là fingerprint cấu hình host/port/database/username, không phải password.

## 5. Build và deploy

1. Nhấn **Create Web Service** hoặc **Save Changes**.
2. Mở **Logs** → **Build**.
3. Tìm dòng PHP 8.2, Composer install và Apache startup.
4. Sau build, mở **Runtime** và chờ service trạng thái `Live`.

Nếu build lỗi Composer:

- Kiểm tra `src/backend/composer.json` và `composer.lock` tồn tại.
- Build context phải là `.` để Dockerfile thấy `src/backend/composer.lock`.
- `PHPUnit` thuộc dev dependency; Docker dùng `--no-dev`, nên không bắt buộc copy `vendor`.

Nếu log chỉ thấy `PORT must be numeric`:

- Không tự đặt Docker Command.
- Giữ entrypoint `start-cinema-api`.
- Bật lại biến `PORT` do Render cấp; không ghi số cứng `PORT=10000` nếu Render truyền giá trị khác.

Nếu Apache báo port/VirtualHost:

- Redeploy sau khi xóa build cache.
- Kiểm tra `Dockerfile` copy `src/backend/docker/start.sh` và `apache.conf`.

## 6. Xóa cache khi cần

Mở **Manual Deploy** → **Clear build cache & deploy** nếu:

- Dockerfile đã sửa nhưng Render vẫn dùng version cũ.
- Build không thấy Composer/PHP extension mới.
- Extension hoặc base image không khớp log cũ.

Cache không làm mất biến môi trường. Sau deploy, kiểm tra lại toàn bộ Environment.

## 7. Kiểm tra API công khai

Render cung cấp URL dạng `https://<tên-service>.onrender.com`. Kiểm tra:

```text
GET https://<tên-service>.onrender.com/health
GET https://<tên-service>.onrender.com/api/v1
GET https://<tên-service>.onrender.com/api/v1/movies?status=NOW_SHOWING&pageSize=6
```

Kết quả mong đợi:

- `/health`: HTTP `200`, `status=ok`, `database.status=ok`.
- `/api/v1`: HTTP `200`.
- `/api/v1/movies`: HTTP `200` và danh sách phim công bố.

Nếu `/health` trả `503`:

1. Kiểm tra `DB_HOST/PORT/DATABASE/USERNAME/PASSWORD/SSLMODE`.
2. Dùng host session pooler Supabase, không dùng host local/Test.
3. Kiểm tra `MAIN_TARGET_FINGERPRINT` khớp host/port/database/username.
4. Kiểm tra kết nối xuất ra internet và secret database đã rotate.

Không xác nhận thành công dựa trên HTTP `200` của trang dashboard; chỉ sử dụng body JSON có `database.status=ok`.

## 8. Kiểm tra Gmail

Từ máy local:

```powershell
php src/backend/bin/mail-check.php --env=base --send-self
```

Trên production, có thể gọi luồng đăng ký hoặc khôi phục với tài khoản thử. Không gửi thư tới địa chỉ khách hàng không được phép.

Kết quả:

- Gmail API nhận request và gửi tới sender được xác minh.
- Sau đó đối chiếu Gmail Sent/Inbox.
- `400/401/403/invalid_grant` là lỗi OAuth thực tế; thay vì chỉ đổi refresh token, rotate credential theo Google Cloud Console rồi nhập secret mới vào Render.

Chỉ đăng ký thực email của tài khoản test. Không đặt secret Gmail vào frontend hoặc log.

## 9. Cấu hình InfinityFree

Sau khi Render health/API đã đạt, sao chép URL HTTPS Render vào:

`src/frontend/htdocs/config/app.php`

Trường:

```php
'api_base_url' => 'https://<tên-service>.onrender.com',
```

Sau đó upload **nguyên nội dung** `src/frontend/htdocs/` vào `htdocs/` InfinityFree, gồm `.htaccess` ẩn. Không upload backend, database, migration, test hoặc `.env`.

Test từ trình duyệt:

- `/health` backend hoặc `/api.php?path=health`.
- Đăng ký/đăng nhập.
- Xem phim/suất/ghế.
- Giữ ghế, thanh toán mô phỏng, lịch sử và vé.

Nếu frontend nhận lỗi API, kiểm tra `api_base_url`, HTTPS, Render logs và `FRONTEND_BASE_URL`.

## 10. Lỗi thường gặp

| Triệu chứng | Nguyên nhân | Cách xử lý |
|---|---|---|
| `Could not find composer.json` | Root/Build Context sai | Root trống, context `.`, Dockerfile ở gốc |
| `missing ext-pdo_pgsql` | Dockerfile chưa cài extension | Build lại Dockerfile hiện tại; không dùng Native |
| `DB password authentication failed` | Secret hoặc pooler sai | Rotate password, nhập lại Render Environment |
| `TLS/SSL required` | Thiếu `DB_SSLMODE=require` | Thêm biến và redeploy |
| `MAIN_TARGET_FINGERPRINT mismatch` | Host/port/user/database sai | Chạy db-inspect local, copy lại targetSha256 |
| `Health 503` | API chạy nhưng DB chưa kết nối | Xem Runtime log và kiểm tra DB vars |
| `Gmail invalid_grant` | Refresh token hết hạn/thu hồi | Tạo credential/OAuth mới và cập nhật Render |
| `502/timeout` | Instance ngủ/cold start | Chờ warm-up hoặc dùng Starter |

## 11. Ảnh chụp màn hình đề xuất

- Trang New Web Service với repository/branch.
- Cấu hình Docker và Dockerfile/Build Context.
- Mục Environment variables đã che giá trị secret.
- Render Build logs hoàn tất Composer/Apache.
- Render Runtime logs service Live.
- Kết quả `/health` có database `ok`.
- Kết quả `/api/v1/movies` trên trình duyệt/Postman.
- Gmail Sent/Inbox nếu gửi thư thử thành công.
- Website InfinityFree mở API Render thành công.
