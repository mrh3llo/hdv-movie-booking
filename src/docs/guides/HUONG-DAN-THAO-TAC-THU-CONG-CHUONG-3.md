# HƯỚNG DẪN THAO TÁC THỦ CÔNG — HIỆN THỰC HÓA ĐỀ TÀI

**Môn học:** Phát triển ứng dụng hướng dịch vụ  
**Đề tài:** Xây dựng hệ thống đặt vé xem phim sử dụng RESTful API  
**Mục đích:** Tài liệu thao tác và thu thập minh chứng để người thực hiện tự viết Chương 3. Đây không phải chương báo cáo viết sẵn.

> Cập nhật kỹ thuật 12/12/2026: quy trình Main và lệnh hiện hành ở DATABASE-MAIN-UPDATE.md; các bước bên dưới chỉ là hướng dẫn/nguồn minh chứng, không yêu cầu lặp lại cấu hình Gmail đã hoàn tất. Fixture dry-run hiện dùng --env=base; ghi catalog cần Main đã freeze và --source=api. Unit/Main tests đã được rà soát theo TEST-PLAN.md, chưa có kết quả tích hợp thành công do DNS. Bản schema cuối vẫn là draft, không chạy UPDATE-MAIN-PENDING.sql hoặc schema.sql lên Main.

## 1. Kiến trúc triển khai và hiện trạng

- Website: PHP, HTML, CSS, JavaScript, Bootstrap 3.4.1, jQuery; hosting InfinityFree.
- API: PHP 8.2, RESTful API, PDO_PGSQL; Render build Dockerfile từ GitHub. Không cần Docker Desktop.
- CSDL duy nhất: PostgreSQL trên Supabase Main. Không tạo Supabase Test hoặc PostgreSQL local.
- Email: Gmail REST API, OAuth 2.0, quyền `gmail.send`.
- Danh mục hành chính: Vietnam Provinces Open API v2, đồng bộ vào bảng `provinces`.
- Repository: https://github.com/mrh3llo/hdv-movie-booking.git

```mermaid
flowchart LR
    B[Trình duyệt] --> W[Website PHP - InfinityFree]
    W <-->|HTTPS / JSON| A[PHP RESTful API - Render]
    G[GitHub] -->|Build Dockerfile| A
    A <-->|PDO / TLS| D[(Supabase Main - PostgreSQL)]
    A --> E[Gmail API]
    P[Provinces API v2] -->|Đồng bộ danh mục| A
```

### 1.1. Trạng thái cần ghi đúng trong báo cáo

| Hạng mục | Trạng thái theo thông tin hiện có |
|---|---|
| Phase 00–01 | Đã nghiệm thu local trước khi chuyển mô hình cloud |
| Supabase Main | Người dùng xác nhận đã chạy schema và seed ban đầu; chưa có kết quả đối chiếu mới |
| Gmail OAuth | Người dùng xác nhận đã lấy refresh token và điền `.env`; chưa xác nhận gửi thư thật |
| Phase 02 | Báo cáo gần nhất: 7 nhiệm vụ BLOCKED, tổng 12/68 DONE |
| GitHub | Đã có URL repository; chưa xác nhận commit/push thành công |
| Render, InfinityFree | Đã chọn nền tảng; chưa có URL triển khai thực tế được xác nhận |
| Schema cuối cùng | Chờ Agent rà soát, phê duyệt và xác minh |

Không sử dụng kết quả dự kiến dưới đây như bằng chứng đã thực hiện. Các bước đã làm chỉ cần bổ sung minh chứng có thật, không bắt buộc lặp lại.

## 2. Chuẩn bị môi trường và cấu hình dự án

### Bước 1. Kiểm tra công cụ

Mở PowerShell tại thư mục gốc dự án:

```powershell
php -v
php -m
composer --version
git --version
```

Kiểm tra PHP có `PDO`, `pdo_pgsql`, `curl`, `openssl` và các extension theo `composer.json`. Nếu thiếu, Agent xác định cấu hình PHP đang dùng bằng `php --ini` và hướng dẫn bật extension tương ứng.

**Minh chứng H03-01:** phiên bản PHP, Composer, Git; không cần chụp danh sách biến môi trường.

### Bước 2. Kiểm tra cấu trúc thư mục

```text
src/
  backend/    PHP RESTful API
  frontend/   Website PHP
  database/   schema.sql và migrations
  docs/       tài liệu kỹ thuật, báo cáo kiểm thử
  bugs/       báo cáo lỗi
  logs/       nhật ký đã loại bí mật
```

Kiểm tra `.env` thật chỉ nằm ở môi trường backend; `.env.example` chỉ chứa tên biến và giá trị minh họa. Không đưa `.env`, tệp OAuth JSON, token, bản sao lưu hay log nhạy cảm lên GitHub hoặc hosting website.

**Minh chứng H03-02:** cây thư mục, không mở nội dung credential.

## 3. Thiết lập PostgreSQL trên Supabase

### Bước 3. Mở dự án Supabase Main

1. Truy cập https://supabase.com/dashboard và mở dự án hiện có.
2. Nếu mô tả quá trình khởi tạo trước đây: thao tác New project, đặt tên, chọn vùng, đặt mật khẩu CSDL và tạo dự án. Không tạo lại dự án đang dùng.
3. Mở Table Editor để kiểm tra các bảng đã tạo.
4. Mở SQL Editor để kiểm tra metadata bằng truy vấn chỉ đọc:

```sql
SELECT current_database(), current_user;
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name;
```

**Minh chứng H03-03:** tổng quan dự án; **H03-04:** danh sách bảng. Che thông tin định danh hoặc dữ liệu cá nhân không cần thiết.

### Bước 4. Cấu hình kết nối PHP với Supabase

1. Chọn Connect trên Dashboard.
2. Chọn Session pooler, phù hợp khi môi trường kết nối dùng IPv4; sao chép đúng host, username, port và database.
3. Điền vào `src/backend/.env` theo các biến thực tế mà Agent đã triển khai. Mẫu (không phải thông tin thật):

```dotenv
DB_HOST=
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=
DB_PASSWORD=
DB_SSLMODE=require
```

4. Chạy từ thư mục gốc:

```powershell
php src/backend/bin/db-check.php --env=base
php src/backend/bin/db-inspect.php --env=base
```

Kết quả cần đạt: kết nối thành công, TLS hoạt động, danh sách bảng và cấu trúc được đối chiếu. Agent cần thiết lập quyền runtime tối thiểu, tách quyền migration khỏi quyền API; kiểm tra xác minh chứng chỉ TLS phù hợp cấu hình driver.

**Minh chứng H03-05:** giao diện chọn phương thức kết nối đã che chuỗi kết nối; **H03-06:** kết quả CLI đã ẩn bí mật.

### Bước 5. Chốt schema và cập nhật CSDL (chưa thực hiện nếu chưa được duyệt)

**Không chạy lại `schema.sql` lên Supabase Main đang có dữ liệu.**

- Migration 001 là schema ban đầu, theo Phase 01 có 24 bảng.
- Migration 002 bổ sung metadata danh mục tỉnh và rate limits.
- Migration 003 bổ sung phạm vi rạp của nhân viên.
- Tên chính xác của các tệp 002/003 và SQL cuối cùng phải lấy từ repository, không suy đoán.

Quy trình:

1. Agent kiểm tra schema thực tế, lịch sử migration và FR-01–40; lập `DATABASE-FINAL-SPECIFICATION.md` và `REPORT-DATABASE-FINALIZATION.md`.
2. Đối chiếu các thay đổi, duyệt schema cuối cùng và gói migration; nếu lịch sử migration thiếu do chạy SQL thủ công, Agent xác minh tương đương trước khi lập baseline.
3. Sao lưu dữ liệu trước khi thay đổi. Kiểm tra mục Backups trên Supabase; nếu gói hiện tại không có bản sao lưu phù hợp, Agent hướng dẫn tạo bản sao lưu logic bằng công cụ PostgreSQL client (không cần máy chủ PostgreSQL local hoặc Docker). Kiểm tra khả năng phục hồi, lưu bản sao ngoài GitHub.
4. Tạm dừng ghi dữ liệu ứng dụng trong thời gian cập nhật nếu đã có người sử dụng.
5. Mở SQL Editor → New query; kiểm tra đúng dự án Main; chỉ chạy SQL migration đã được duyệt theo thứ tự Agent cung cấp. Không chạy DROP/TRUNCATE hoặc script reset. Nếu có lỗi, dừng và chuyển thông báo đã che bí mật cho Agent.
6. Chạy truy vấn kiểm chứng sau migration theo gói bàn giao; đối chiếu bảng, cột, khóa, index, số bản ghi và quan hệ nghiệp vụ.
7. Ghi phiên bản/fingerprint schema đã xác minh; khóa thiết kế CSDL. Mọi thay đổi cấu trúc sau này cần phê duyệt riêng.

`schema.sql` chỉ là bản tổng hợp phục vụ cài mới vào CSDL trống. Không có chỉ dẫn chạy migration cụ thể cho Main cho đến khi Agent hoàn tất rà soát.

**Minh chứng H03-07:** ERD cuối cùng; **H03-08:** kết quả migration đã duyệt; **H03-09:** bảng kiểm chứng sau cập nhật.

### Bước 6. Đồng bộ tỉnh thành sau sáp nhập

Nguồn: https://provinces.open-api.vn/api/v2/p/ . Agent đối chiếu dữ liệu thực tế với danh mục dự kiến 34 đơn vị cấp tỉnh; kiểm tra mã, tên, nguồn và thời điểm truy xuất.

- Giữ bảng `provinces`, UUID và khóa ngoại của rạp.
- Ánh xạ dữ liệu seed cũ sang mã hành chính hiện hành, không xóa rạp hoặc bản ghi được tham chiếu.
- Dùng đồng bộ idempotent qua backend; không gọi API bên ngoài mỗi lần người dùng mở danh sách.
- Lệnh đã có trong báo cáo Phase 02 chỉ dùng fixture và dry-run, không ghi CSDL:

```powershell
php src/backend/bin/sync-provinces.php --env=local --source=fixture --dry-run
```

Lệnh này thuộc cấu hình cũ; yêu cầu Agent xác nhận lệnh mới phù hợp Main trước khi thực hiện. Không tự bỏ guard chống ghi remote.

**Minh chứng H03-10:** dữ liệu danh mục đã đồng bộ và thống kê mã duy nhất; **H03-11:** trang chọn tỉnh/rạp sau khi Phase 03 hoàn thành.

## 4. Thiết lập Gmail API trên Google Cloud Console

Các bước dưới đây mô tả lại thao tác đã thực hiện; người dùng đã lấy refresh token và điền `.env`, không cần cấp lại nếu token vẫn hợp lệ.

### Bước 7. Tạo dự án và bật Gmail API

1. Mở https://console.cloud.google.com/ và chọn dự án của movie booking mailer (hoặc tạo dự án nếu chưa tồn tại).
2. Vào APIs & Services → Library.
3. Tìm Gmail API → Enable.
4. Mở Google Auth Platform, hoàn thiện Branding và thông tin liên hệ theo yêu cầu giao diện.

**Minh chứng H03-12:** Gmail API ở trạng thái Enabled.

### Bước 8. Thiết lập OAuth và người kiểm thử

1. Google Auth Platform → Audience; chọn External/Testing nếu phù hợp với ứng dụng đồ án.
2. Test users → Add users → thêm chính tài khoản Gmail được dùng làm hộp thư gửi → Save.
3. Clients → Create client (hoặc mở client hiện tại) → Web application.
4. Authorized redirect URIs → thêm `https://developers.google.com/oauthplayground` → Save.
5. Lấy Client ID và Client Secret, lưu riêng tư. Không công bố ảnh có giá trị này.

Lỗi từng gặp: `403: access_denied` do ứng dụng đang Testing và tài khoản cấp quyền chưa được phép. Kiểm tra lại dự án, Test users và tài khoản được chọn. Người nhận email đặt vé không cần nằm trong Test users vì họ không cấp quyền OAuth cho mailer.

**Minh chứng H03-13:** Audience/Testing và Test users đã che địa chỉ cá nhân; **H03-14:** loại OAuth client và redirect URI, che credential.

### Bước 9. Lấy Refresh Token bằng OAuth Playground

1. Mở https://developers.google.com/oauthplayground/.
2. Nhấn bánh răng, chọn Use your own OAuth credentials, OAuth flow Server-side và Access type Offline; nhập Client ID/Secret của ứng dụng.
3. Step 1 → Input your own scopes: `https://www.googleapis.com/auth/gmail.send` → Authorize APIs.
4. Đăng nhập đúng Gmail đã thêm vào Test users; đọc và chấp thuận quyền gửi thư.
5. Step 2 → Exchange authorization code for tokens.
6. Lưu Refresh Token vào `.env` riêng tư; không lưu token vào báo cáo. Access Token được backend tự lấy khi cần.

Playground chỉ là công cụ lấy quyền ban đầu; không tham gia vào luồng đặt vé của khách. Với External/Testing và scope Gmail, refresh token thường hết hạn sau 7 ngày. Cấp lại khi cần; không chuyển sang Production chỉ để né yêu cầu xác minh.

**Minh chứng H03-15:** scope gmail.send và bước cấp quyền; **H03-16:** bước trao đổi token, che toàn bộ mã và token.

### Bước 10. Kiểm tra gửi email

```dotenv
MAIL_PROVIDER=gmail
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=Movie Booking
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REFRESH_TOKEN=
```

`MAIL_FROM_ADDRESS` là hộp thư Gmail đã cấp quyền, không phải địa chỉ service account. Chạy:

```powershell
php src/backend/bin/mail-check.php --env=base
```

Lệnh kiểm tra cấu hình không tự chứng minh thư đã đến. Agent thực hiện thử gửi có kiểm soát đến hộp thư được cho phép, kiểm tra phản hồi Gmail API và người dùng kiểm tra Inbox/Spam. Kiểm chứng link xác minh và đặt lại mật khẩu dùng URL frontend đúng môi trường. Không chụp đường dẫn chứa token.

**Minh chứng H03-17:** kết quả kiểm tra cấu hình đã ẩn bí mật; **H03-18:** email thực nhận đã che địa chỉ/token.

## 5. Đưa mã nguồn lên GitHub

### Bước 11. Kiểm tra repository và bảo mật

Repository đã xác định: https://github.com/mrh3llo/hdv-movie-booking.git . Không tạo kho trùng.

```powershell
git status
git remote -v
git ls-remote origin
```

Agent kiểm tra `.gitignore`, `.dockerignore`, lịch sử remote, các tệp dự kiến stage; loại `.env` thật, OAuth JSON, token, backup, log nhạy cảm và credential. Giữ `.env.example`, `composer.lock`, mã nguồn và Dockerfile. Không dùng force-push. Nếu remote đã có lịch sử, Agent đồng bộ an toàn trước khi commit.

### Bước 12. Commit và push sau khi được duyệt

Agent chọn chính xác các tệp an toàn để stage, kiểm tra lại:

```powershell
git diff --cached --name-only
git status
```

Sau khi quét bí mật và người dùng cho phép xuất bản, Agent thực hiện commit/push theo nhánh thực tế. Nếu yêu cầu đăng nhập, sử dụng quy trình đăng nhập GitHub chính thức, không dán token vào chat. Ưu tiên repository riêng tư nếu phù hợp. Nếu đã lỡ đưa bí mật lên GitHub, cần thu hồi/đổi bí mật và xử lý lịch sử, không chỉ xóa tệp ở commit mới.

**Minh chứng H03-19:** repository và cây mã nguồn an toàn; **H03-20:** commit thực tế.

## 6. Triển khai RESTful API trên Render

### Bước 13. Chuẩn bị và tạo Web Service

1. Agent chuẩn bị Dockerfile, PHP 8.2, PDO_PGSQL, Composer dependencies, document root `public` của backend, bind `0.0.0.0` và port Render cung cấp; kiểm tra cấu hình build context bao gồm mọi tệp cần thiết.
2. Truy cập https://dashboard.render.com/ → New → Web Service.
3. Kết nối GitHub, cấp quyền cho repository đã chọn.
4. Chọn repository, nhánh đã duyệt, runtime Docker, tên dịch vụ và gói phù hợp.
5. Điền Root Directory, Dockerfile Path và Docker Context theo hướng dẫn Agent dựa trên cấu trúc thực tế; không mặc định `src/backend` nếu image cần tệp từ `src/database` hoặc thư mục khác.
6. Cấu hình health check `/health`.

Không cần Docker Desktop: Render xây dựng image trên hạ tầng của mình.

**Minh chứng H03-21:** Web Service và nguồn GitHub; **H03-22:** cấu hình build không chứa bí mật.

### Bước 14. Cấu hình Environment và deploy

Trong Environment của Render, điền các biến thực tế của backend từ mẫu cấu hình đã kiểm tra: DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD, DB_SSLMODE; biến Gmail; APP_ENV và cấu hình frontend URL theo mã nguồn. Tắt debug công khai. Không đưa bí mật vào Dockerfile, image hoặc GitHub.

Chỉ deploy sau khi schema tương thích, quyền runtime tối thiểu và tài khoản admin demo đã được đổi mật khẩu hoặc khóa. Kiểm tra quyền truy cập Data API/RLS và các grant PostgreSQL để không lộ bảng nghiệp vụ. Không dùng tài khoản postgres quyền rộng cho runtime công khai nếu chưa xử lý rủi ro.

Chọn Deploy, theo dõi Events/Logs. Ghi URL thực tế do Render cấp. Không chạy migration tự động mỗi lần khởi động nếu chưa được duyệt.

### Bước 15. Kiểm tra RESTful API trực tuyến

```powershell
$api = 'https://YOUR-SERVICE.onrender.com'
Invoke-RestMethod "$api/health"
Invoke-RestMethod "$api/api/v1"
```

Thay URL minh họa bằng URL thật. Mong đợi HTTP 200 và JSON hợp lệ, health xác nhận kết nối DB nhưng không lộ bí mật. Kiểm tra thêm 404/405 và 401/403 theo hợp đồng API. Không dùng URL minh họa trong báo cáo như URL đã triển khai.

**Minh chứng H03-23:** build/deploy thành công; **H03-24:** JSON health và API thực tế.

## 7. Triển khai website PHP trên InfinityFree

### Bước 16. Tạo hosting và chuẩn bị bản upload

1. Truy cập https://dash.infinityfree.com/; tạo hoặc mở hosting account.
2. Chọn domain/subdomain phù hợp, kiểm tra HTTPS đã hoạt động (cấu hình chứng chỉ nếu cần theo Dashboard).
3. Yêu cầu Agent tạo gói frontend upload-ready và manifest đường dẫn: entry point, assets, layouts, pages, lib, proxy và cấu hình định tuyến Apache tương thích.
4. Đặt API base URL theo đúng tên biến trong mã nguồn, trỏ đến URL Render thực tế. Không đặt DB password hoặc Gmail credential trên InfinityFree.

Không upload nguyên `src/` hoặc chỉ copy `public/` khi các tệp PHP còn phụ thuộc thư mục bên ngoài. Agent phải chuẩn bị gói hoàn chỉnh, bảo vệ tệp cấu hình và thư viện không được truy cập trực tiếp; kiểm tra `htdocs` là document root của domain thực tế.

### Bước 17. Upload và kiểm tra website

1. Mở File Manager của hosting hoặc FTP client được hosting hỗ trợ.
2. Mở `htdocs` tương ứng với domain. Sao lưu phiên bản cũ nếu có.
3. Upload đúng gói đã chuẩn bị; bảo đảm `index.php` ở document root và các tệp phụ thuộc đúng vị trí. Giữ cấu hình `.htaccess` do Agent chuẩn bị nếu được hosting hỗ trợ.
4. Mở website qua HTTPS; kiểm tra CSS/JS, session, định tuyến, proxy và yêu cầu GET/POST tới Render qua PHP cURL.
5. Nếu gặp 500/502, lỗi SSL hoặc API không kết nối, cung cấp Agent mã HTTP và log đã che bí mật. Không tắt xác minh TLS để chữa lỗi.

**Minh chứng H03-25:** hosting/domain; **H03-26:** cấu trúc gói trong File Manager; **H03-27:** trang chủ chạy thực tế; **H03-28:** giao diện tài khoản hoặc danh mục đã tích hợp API.

## 8. Kiểm thử và thu thập bằng chứng

### Bước 18. Kiểm thử an toàn với duy nhất Supabase Main

Không chạy ngay bộ integration cũ vốn có thể reset dữ liệu test. Agent rà soát setup/teardown, xác nhận danh tính DB, dùng dữ liệu giả có ID riêng, rollback khi phù hợp, dọn đúng bản ghi thử; không chạy truncate/drop/reset/seed phá hủy. Những kiểm thử không thể cô lập an toàn phải ghi chưa kiểm chứng, không báo PASS. Tránh chạy thử cạnh tranh làm ảnh hưởng người dùng thật; ưu tiên thời gian chưa mở website công khai.

Sau khi Agent sửa guard và xác nhận từng runner an toàn, có thể dùng các lệnh phù hợp từ báo cáo Phase 02:

```powershell
# Tại src/backend
php vendor/bin/phpunit --testsuite unit --no-coverage
# Chỉ chạy integration theo lệnh mới Agent đã xác nhận an toàn cho Main.
```

Các runner lịch sử `bin/smoke.php`, `src/frontend/tests/smoke.php`, `src/frontend/tests/accounts.php` từng dùng môi trường test riêng; cần Agent kiểm tra và cập nhật trước khi chạy với Main. Không tự đổi biến môi trường để ép chạy.

### Bước 19. Kiểm thử nghiệp vụ theo tiến độ

| Nghiệp vụ | Kết quả cần kiểm chứng | Minh chứng |
|---|---|---|
| Đăng ký/xác minh | Tạo tài khoản thử, email đến, xác minh một lần | H03-29 |
| Đăng nhập/đăng xuất | Phiên hợp lệ, token thu hồi | H03-30 |
| Khôi phục mật khẩu | Email thật, token hết hạn/dùng một lần | H03-31 |
| Phân quyền | Khách không truy cập admin, staff đúng phạm vi | H03-32 |
| Danh mục phim/rạp | Dữ liệu API, chọn tỉnh/rạp/suất | H03-33 |
| Lịch chiếu và giá | Không trùng phòng, giá do API quyết định | H03-34 |
| Đặt vé/thanh toán | Chỉ thực hiện khi Phase 04 hoàn thành; mô phỏng, không chuyển tiền thật | H03-35 |
| Vé điện tử/email | Chỉ ghi nhận khi vé được phát hành và thư đến thật | H03-36 |

Các mốc Phase 02: CIN-013–019; Phase 03: CIN-020–027. Không ghi hoàn thành khi còn blocker bắt buộc. Mục tiêu sau hai phase là 27/68, không phải tiến độ thực tế đã đạt.

## 9. Gợi ý sử dụng tài liệu khi viết Chương 3

| Mục dự kiến (có thể đổi theo mẫu báo cáo của trường) | Nguồn minh chứng |
|---|---|
| 3.1. Môi trường và kiến trúc triển khai | H03-01–02, sơ đồ kiến trúc |
| 3.2. Hiện thực hóa cơ sở dữ liệu | H03-03–11, ERD và schema cuối |
| 3.3. Tích hợp dịch vụ gửi email | H03-12–18 |
| 3.4. Quản lý mã nguồn và triển khai API | H03-19–24 |
| 3.5. Triển khai website | H03-25–28 |
| 3.6. Kiểm thử và kết quả thực hiện | H03-29–36, báo cáo nghiệm thu |

Mã H03 chỉ là mã quản lý ảnh đề xuất. Đánh số hình theo thứ tự thực tế trong Word (Hình 3.1, Hình 3.2...). Không tạo hình giả hoặc ghi kết quả dự kiến như kết quả thực nghiệm. Nên lưu ảnh đã che bí mật cùng ngày chụp, thao tác, kết quả và chú thích. Nếu không còn ảnh của bước đã thực hiện, sử dụng ảnh trạng thái hiện tại và chú thích chính xác.

## 10. Nguồn đối chiếu

### Tài liệu nội bộ

- `REPORT-PHASE-01.md`, mục 2–5, 8–10: baseline local, schema 24 bảng, kết nối và giới hạn kiểm chứng.
- `REPORT-PHASE-02.md`, mục 2–6: migration 002/003, Gmail, tỉnh thành, Git, các blocker và kết quả test chưa hoàn chỉnh.
- `ROADMAP.md`, Phase 02–06; `CHECKLIST.md`, CIN-013–027; `SYSTEM-OVERVIEW.md`.
- Các quyết định mới của người dùng: bỏ Docker Desktop/Supabase Test, giữ Main, sử dụng InfinityFree/Render, đã cấu hình Gmail OAuth.

### Tài liệu kỹ thuật trực tuyến

- Supabase, Connecting to Postgres: https://supabase.com/docs/guides/database/connecting-to-postgres
- Supabase, Database overview: https://supabase.com/docs/guides/database/overview
- Supabase, Database backups: https://supabase.com/docs/guides/platform/backups
- Google, OAuth 2.0: https://developers.google.com/identity/protocols/oauth2
- Google, Gmail server-side authorization: https://developers.google.com/workspace/gmail/api/auth/web-server
- Google, OAuth Playground: https://developers.google.com/oauthplayground/
- Render, Web Services: https://render.com/docs/web-services
- Render, Docker: https://render.com/docs/docker
- Render, Environment Variables and Secrets: https://render.com/docs/configure-environment-variables
- Render, Monorepo Support: https://render.com/docs/monorepo-support
- InfinityFree, hướng dẫn cộng đồng về upload: https://forum.infinityfree.com/t/file-uploads-on-file-manager/111205
- Provinces Open API: https://provinces.open-api.vn/

Các nhãn giao diện có thể thay đổi. Tài liệu này không xác nhận đã truy cập tài khoản hoặc đã triển khai trực tiếp. URL Render/InfinityFree, schema cuối, lệnh migration và gói upload cần Agent xác định từ dự án thực tế.
