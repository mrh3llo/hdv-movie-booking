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
| Health Check Path | `/api/v1/health` |
| Instance | `Free` để thử, `Starter` để demo ổn định hơn |

`Dockerfile` nằm ở thư mục gốc và COPY source tương ứng với build context `.`. Không đặt Root Directory `src/backend`; không đặt Dockerfile path là `src/backend/Dockerfile`.

## 2. Chuẩn bị và đẩy mã nguồn

Tại PowerShell:

```powershell
git status --short
git fetch origin
git status -sb
# Stage các file runtime, test và hướng dẫn đã rà soát:
git add Dockerfile src/backend/config/bootstrap.php src/backend/controllers/HealthController.php src/backend/public/index.php src/backend/routes/api.php src/backend/bin/smoke.php src/backend/tests/Unit/EnvTest.php src/backend/tests/Unit/BootstrapFailureTest.php src/backend/tests/Unit/HealthRouteTest.php src/backend/tests/Unit/ProductionConfigTest.php src/docs/guides/RENDER.md
git diff --cached --check
git commit -m "Fix Render API startup and health checks"
git push origin main
git ls-remote origin refs/heads/main
```

Kết quả mong đợi:

- Commit chứa sửa runtime/health-check, test và hướng dẫn deploy; không stage `.env` hoặc thay đổi khác ngoài phạm vi.
- Trước khi commit, xác nhận đang ở nhánh `main` và không có commit remote chưa có ở local; nếu nhánh bị lệch, đồng bộ trước, không force-push.
- Lệnh `git ls-remote` cuối trả về hash commit mới nhất của `refs/heads/main` trên GitHub.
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
6. Health Check Path nhập `/api/v1/health`.
7. Instance Type: Free để kiểm thử hoặc Starter để trình demo.

Tại **Advanced**:

- Docker Build Context Directory: `.`
- Dockerfile Path: `Dockerfile`
- Docker Command: để trống
- Auto-Deploy: bật để commit `main` mới tự build

Nếu service cũ đang dùng Native, chọn **Settings** → chuyển Runtime sang Docker và lưu. Chỉ đổi branch/root/build context nếu service hiện đang sai.

## 4. Biến môi trường bắt buộc

Mở Render service → **Environment** → **Add Environment Variable**:

| Key | Mục đích và định dạng | Bắt buộc trên Render | Có trong `src/backend/.env` local |
|---|---|---|---|
| `DB_HOST` | Host từ Supabase → Connect → Session Pooler, dạng `aws-<index>-<region>.pooler.supabase.com` | Có | Có |
| `DB_PORT` | Cổng Session Pooler `5432`; giá trị khác bị từ chối | Không; mặc định `5432` | Có |
| `DB_DATABASE` | Tên database, thường là `postgres` | Code mặc định `postgres` nếu bỏ trống | Có |
| `DB_USERNAME` | Shared pooler: `postgres.<project-ref>` hoặc `<role>.<project-ref>` | Có | Có |
| `DB_PASSWORD` | Mật khẩu database nhập riêng trong Render | Có | Có |
| `DB_SSLMODE` | `require`, `verify-ca` hoặc `verify-full`; không dùng `disable` | Không nếu host Supabase; mặc định `require`, nên khai báo tường minh | Có |
| `DB_CONNECT_TIMEOUT` | Số nguyên giây từ `1` đến `30`; khuyến nghị `8`–`10` | Không; mặc định `8` | Có |
| `MAIN_TARGET_FINGERPRINT` | SHA-256 64 ký tự hex của host/port/database/username, lấy từ `db-inspect.php` | Có khi production không có file `.env` | Không; local tự tính từ cấu hình `.env` |

Các biến database trên được đọc từ Render Environment; local đọc `src/backend/.env`. Biến tiến trình từ `getenv()` luôn ưu tiên hơn `.env`; `.env.<APP_ENV>` chỉ phủ lên `.env` khi tồn tại. Docker build loại `.env` và `.env.*` khỏi build context. Vì vậy các biến database bắt buộc trên Render là `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD` và `MAIN_TARGET_FINGERPRINT`; nên đặt rõ cả `DB_PORT=5432`, `DB_DATABASE=postgres` và `DB_SSLMODE=require`. `MAIN_TARGET_FINGERPRINT` phải khớp chính xác với `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` trên Render. Fingerprint không chứa password.

Tên biến chuẩn của dự án là `DB_USERNAME`, `DB_DATABASE`, `DB_SSLMODE` và các biến `DB_*` riêng lẻ. Code không dùng `DB_USER`, `DB_NAME`, `DB_SSL_MODE` hoặc `DATABASE_URL`.

Các biến ứng dụng còn lại:

| Key | Giá trị |
|---|---|
| `APP_NAME` | `Cinema Booking API` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_TIMEZONE` | `Asia/Ho_Chi_Minh` |
| `LOG_LEVEL` | `info` |
| `MAIL_PROVIDER` | `gmail` |
| `MAIL_FROM_ADDRESS` | Sender Gmail đã xác minh |
| `MAIL_FROM_NAME` | `Movie Booking` |
| `GOOGLE_CLIENT_ID` | OAuth 2.0 Client ID |
| `GOOGLE_CLIENT_SECRET` | OAuth 2.0 Client Secret |
| `GOOGLE_REFRESH_TOKEN` | Refresh token OAuth |
| `FRONTEND_BASE_URL` | HTTPS của InfinityFree |
| `SEAT_HOLD_MINUTES` | `10` |
| `MAX_SEATS_PER_BOOKING` | `8` |
| `PAYMENT_DRIVER` | `simulated` |

Không nhập secret trong giao diện public, README, Dockerfile hoặc tài liệu.

Backend lấy các biến Render bằng `getenv()`; tệp backend `.env` chỉ dùng cho local và không được đóng gói vào image. `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE`, `MAIN_TARGET_FINGERPRINT` phải cùng trỏ tới Supabase Main đã duyệt. Không đưa frontend `.env` (chỉ chứa `API_BASE_URL`) vào cấu hình backend.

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

Image cũ tạo Composer autoloader authoritative trước khi chép mã PHP backend vào image. Classmap vì thế có thể thiếu `App\Config\Env`. Dockerfile hiện giữ PSR-4 fallback, làm mới optimized autoloader sau khi chép source và bật PHP error logging an toàn tới stderr. Lỗi database khiến health endpoint trả HTTP `503` với JSON tổng quát; Render logs ghi category, SQLSTATE hợp lệ nếu có, tên biến thiếu hoặc lý do cấu hình, không ghi exception message, DSN, host, username hay giá trị secret.

Ví dụ log đã khử nhạy cảm khi thiếu fingerprint:

```text
cinema-api: unhandled_exception {"requestId":"<id>","category":"DB_CONFIG_MISSING","missingVariables":["MAIN_TARGET_FINGERPRINT"]}
```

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
- Nếu build log chưa có bước tạo optimized autoload sau `COPY src/backend/`, commit chưa được deploy.

## 6. Xóa cache khi cần

Mở **Manual Deploy** → **Clear build cache & deploy** nếu:

- Dockerfile đã sửa nhưng Render vẫn dùng version cũ.
- Build không thấy Composer/PHP extension mới.
- Extension hoặc base image không khớp log cũ.

Cache không làm mất biến môi trường. Sau deploy, kiểm tra lại toàn bộ Environment.

## 7. Kiểm tra API công khai

Render cung cấp URL dạng `https://<tên-service>.onrender.com`. Kiểm tra:

```text
GET https://<tên-service>.onrender.com/api/v1/health
GET https://<tên-service>.onrender.com/health
GET https://<tên-service>.onrender.com/api/v1
GET https://<tên-service>.onrender.com/api/v1/movies?status=NOW_SHOWING&pageSize=6
GET https://<tên-service>.onrender.com/api/v1/provinces
GET https://<tên-service>.onrender.com/api/v1/cinemas
GET https://<tên-service>.onrender.com/api/v1/screenings
```

Kết quả mong đợi:

- Mọi endpoint trả `Content-Type: application/json; charset=utf-8`, không phải HTML/PHP fatal.
- `/api/v1/health` và `/health`: HTTP `200`, `data.status=ok`, `data.database.status=ok`; endpoint kiểm tra database thật qua Session Pooler.
- `/api/v1`: HTTP `200` với envelope `data`.
- Movies, provinces, cinemas và screenings: HTTP `200` hoặc lỗi nghiệp vụ JSON đúng envelope.
- Đăng ký thử không hợp lệ phải trả lỗi JSON validation. Không gửi đăng ký hợp lệ cho đến khi đã chọn email kiểm thử có quyền sử dụng.

Nếu `/health` trả `503`:

1. Kiểm tra `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` và `DB_CONNECT_TIMEOUT`.
2. Dùng host session pooler Supabase, không dùng host local/Test.
3. Kiểm tra username pooler theo dạng `postgres.<project-ref>`.
4. Tạo lại `MAIN_TARGET_FINGERPRINT` từ cùng host/port/database/username rồi cập nhật Render.
5. Kiểm tra kết nối xuất ra internet và secret database đã rotate.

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

Sau khi Render health/API đã đạt, tạo `src/frontend/htdocs/.env` với đúng một dòng:

```dotenv
API_BASE_URL=https://hdv-movie-booking.onrender.com
```

Không thêm `/api/v1`, APP_BASE_PATH, APP_BASE_URL hoặc secret. Upload toàn bộ nội dung `src/frontend/htdocs/` vào `htdocs/movie-booking/` của InfinityFree, gồm `.env`, `.env.example` và `.htaccess` ẩn. Không upload backend, database, migration, tests hay file cấu hình Render.

Test từ trình duyệt:

- `/health` backend hoặc `/api.php?path=health`.
- Đăng ký/đăng nhập.
- Xem phim/suất/ghế.
- Giữ ghế, thanh toán mô phỏng, lịch sử và vé.

Nếu frontend báo lỗi API, kiểm tra `API_BASE_URL`, HTTPS, Render logs và `FRONTEND_BASE_URL`.

## 10. Lỗi thường gặp

| Triệu chứng | Nguyên nhân | Cách xử lý |
|---|---|---|
| `Could not find composer.json` | Root/Build Context sai | Root trống, context `.`, Dockerfile ở gốc |
| `missing ext-pdo_pgsql` | Dockerfile chưa cài extension | Build lại Dockerfile hiện tại; không dùng Native |
| `DB password authentication failed` | Secret hoặc pooler sai | Rotate password, nhập lại Render Environment |
| `TLS/SSL required` | Thiếu `DB_SSLMODE=require` | Thêm biến và redeploy |
| `MAIN_TARGET_FINGERPRINT mismatch` | Host/port/user/database sai | Chạy db-inspect local, copy lại targetSha256 |
| `Health 503` | API chạy nhưng DB chưa kết nối | Xem Runtime log và kiểm tra DB vars |
| `DB_CONFIG_MISSING` | Thiếu biến cấu hình database bắt buộc | Chỉ thêm đúng tên biến trong `missingVariables`; không thêm backend `.env` vào image |
| `DB_CONFIG_INVALID` | Host, TLS, cổng hoặc fingerprint không hợp lệ | Dùng `reason` trong log; đối chiếu fingerprint với bốn biến target |
| `DB_DRIVER_MISSING` | Image thiếu `pdo_pgsql` | Dùng Dockerfile gốc và kiểm tra bước `docker-php-ext-install pdo_pgsql` |
| `DB_DNS_FAILURE` / `DB_CONNECTION_TIMEOUT` | DNS hoặc kết nối mạng tới PostgreSQL | Đối chiếu host Session Pooler trong Supabase Connect; không đoán host theo region |
| `DB_AUTH_FAILED` | PostgreSQL từ chối username/password | Kiểm tra username pooler và database password trong Render Environment; không gửi secret qua log |
| `DB_TLS_FAILURE` | TLS handshake hoặc chứng chỉ lỗi | Giữ `DB_SSLMODE=require` hoặc cấu hình CA đúng khi dùng `verify-full`; không tắt TLS |
| `DB_CONNECTION_FAILED` / `DB_QUERY_FAILED` | Lỗi kết nối hoặc truy vấn PostgreSQL | Dùng category, `sqlState`, `requestId`, file và dòng; không dùng exception message |
| JSON `INTERNAL_ERROR` trong Render logs | Lỗi khởi tạo không thuộc database | Dùng `requestId`, exception class, file và dòng; không thêm `.env` vào image |
| API HTTP 200 nhưng Content-Type HTML, `Class App\Config\Env not found` | Image đang phục vụ chưa có PSR-4 source/autoloader mới | Xác nhận commit Dockerfile mới đã deploy và build log có bước optimized autoload sau `COPY src/backend/` |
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
