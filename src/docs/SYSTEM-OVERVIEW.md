# Tổng quan hệ thống — quyết định cuối ngày 12/12/2026

Đồ án Phát triển ứng dụng hướng dịch vụ, xây dựng hệ thống đặt vé xem phim qua RESTful API. Chức năng và FR-01–40 giữ nguyên tại DAC-TA-CHUC-NANG-HE-THONG-DAT-VE-XEM-PHIM.md; không viết chương báo cáo học thuật từ tài liệu này.

## Kiến trúc đã duyệt

| Thành phần | Công nghệ/môi trường |
|---|---|
| Frontend | PHP SSR, Bootstrap 3.4.1, HTML/CSS/JavaScript/jQuery; InfinityFree |
| Backend | PHP 8.2 RESTful API, PDO_PGSQL; Render Docker cloud build |
| CSDL duy nhất | Supabase Main PostgreSQL hiện hữu, TLS |
| Email | Gmail API, Google Cloud Console, OAuth 2.0/gmail.send |
| Hành chính | Vietnam Provinces Open API v2, catalog đồng bộ vào Main |
| Mã nguồn | Git/GitHub, mrh3llo/hdv-movie-booking |

Không yêu cầu Supabase Test, PostgreSQL local hoặc Docker Desktop. Các tệp profile local/Test cũ không còn quyết định kết nối; backend .env là nguồn Main tại máy phát triển. Render dùng environment variables và pin target fingerprint. Dockerfile không dùng làm điều kiện chạy test local.

```mermaid
flowchart LR
    Browser[Trình duyệt] --> Web[PHP SSR trên InfinityFree]
    Web -->|cURL HTTPS REST| API[PHP API trên Render]
    API -->|PDO và TLS| Main[(Supabase Main)]
    API --> Gmail[Gmail API OAuth]
    Catalog[Provinces API v2] -->|Sync quản trị| API
```

Website không truy cập PostgreSQL và không nhận OAuth/DB secrets. Bearer lưu trong PHP session; proxy cùng origin có route/method allowlist, CSRF và bỏ Bearer khỏi JSON cho trình duyệt. Backend quyết định role/ownership/giá/ghế/trạng thái; navigation chỉ hỗ trợ giao diện.

Nguồn website duy nhất là `src/frontend/htdocs/`: index.php/api.php/bootstrap.php, config, lib, pages, layouts và assets đều nằm trong đó. Copy nguyên nội dung vào htdocs InfinityFree, không sắp xếp lại và không cần file bên ngoài document root. Cấu hình URL Render duy nhất tại config/app.php; chỉ chứa thông tin công khai. .htaccess tắt listing, chặn dotfile, bootstrap, PHP nội bộ và các thư mục config/lib/pages/layouts/components. Session do PHP/hosting quản lý ngoài document root, không tạo session/log trong htdocs. Test và router phát triển nằm ở src/frontend/tests; không upload. Xem guides/INFINITYFREE.md cho quy trình ba bước và kiểm chứng thực tế còn thiếu.

## Phân hệ và dữ liệu

Khách vãng lai tra cứu; CUSTOMER đặt vé và xem hồ sơ/lịch sử của mình; STAFF đúng cinema scope kiểm vé theo phase; ADMIN quản lý. STANDARD/VIP độc lập role và loại ghế. Users/token/account model hiện hữu được tái sử dụng, không chuyển sang Supabase Auth.

Giữ bảng/UUID/FK nghiệp vụ P1 nền. Schema MVP được hợp nhất từ migration 001–003; không tạo thêm bảng membership, promotion, rental, news, technology, redemption hoặc P3. Mục tiêu bảng ứng dụng MVP là khoảng 23–24 bảng do các bảng bảo mật/lịch sử vẫn cần cho tài khoản, giữ ghế, thanh toán và email. Hai migration 004/005 cũ chỉ là lịch sử đề xuất, không tham gia gói MVP.

Đặc tả, phạm vi thay đổi, fingerprint và thủ tục: design/DATABASE-FINAL-SPECIFICATION.md, guides/DATABASE-MAIN-UPDATE.md. Không chạy schema.sql hoặc baseline 001 thủ công lên Main đã có dữ liệu. Sau duyệt/áp dụng/xác minh mới freeze; mọi DDL sau đó cần phê duyệt mới, dữ liệu nghiệp vụ bình thường vẫn được phép thay đổi.

## Kiểm chứng và tiến độ

Phase 01 đã được người dùng chấp nhận theo bằng chứng cũ. Hiện database gate và Phase 02 recovery chưa đạt: mạng/DNS ngăn đọc Main, Gmail còn lỗi kết nối trước token exchange dù cấu hình đã đầy đủ. Không yêu cầu cấu hình lại OAuth hoặc thêm database để xử lý lỗi mạng.

Unit không kết nối database. Test ghi Main cần target/identity/TLS và freeze đúng; rollback transaction hoặc cleanup fixture riêng theo lần chạy, fake/capture email, timeouts ngắn. Không DDL/reset/truncate/seed toàn cục trong test. Không báo skipped là PASS.

Giữ 68 task, DONE 12. Sau schema gate và acceptance toàn Phase 02, tự tiếp CIN-020–027, dừng sau acceptance Phase 03. Không bắt đầu Phase 04, không tự deploy/push hoặc áp dụng DDL chưa được duyệt.
