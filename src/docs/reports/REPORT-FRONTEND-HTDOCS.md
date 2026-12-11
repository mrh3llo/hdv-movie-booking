# Báo cáo đơn giản hóa frontend và chuẩn bị InfinityFree

Ngày 12/12/2026. Đã hoàn thành đổi bố cục mã nguồn và kiểm tra frontend tại máy phát triển. Chưa upload hoặc xác minh hosting InfinityFree/Render thật; không thay schema database, kiến trúc backend hoặc công nghệ đã duyệt.

## Thay đổi

- Di chuyển entrypoint từ public, bootstrap/lib/pages/layouts/assets vào nguồn duy nhất src/frontend/htdocs. Không giữ bản sao, không tạo src/deploy, gói deploy hoặc script đóng gói. Bỏ thư mục components trống; không tạo thêm tầng không dùng.
- Entrypoint tìm bootstrap/pages/layouts trong cùng htdocs; các include nội bộ vẫn nằm trong htdocs. URL asset, action form, redirect và route giữ nguyên ở gốc tên miền, tương thích việc copy nguyên nội dung lên htdocs InfinityFree.
- config/app.php là cấu hình công khai duy nhất của website, chứa URL API Render và thông tin ứng dụng. Bỏ frontend Env loader/.env.example, không đọc .env ngoài document root. Biến tiến trình API_BASE_URL dùng để ghi đè trong test/phát triển, không cần cấu hình thêm trên InfinityFree. Chưa có URL dịch vụ Render thật, giá trị mặc định là placeholder cần thay trước upload.
- .htaccess tắt listing, chặn dotfile/bootstrap/PHP nội bộ và config/lib/pages/layouts/components; chỉ index.php và api.php là entrypoint HTTP. Không đổi logic Bearer/session/CSRF/allowlist proxy. Không có DB/OAuth credential hoặc mã backend, log, migration/seed/test trong htdocs.
- Router phát triển chuyển ra tests/router.php. Test account/smoke và unit tham chiếu frontend đã sửa sang document root mới. API giả lập chỉ nằm trong tests; không kết nối Main/gửi email. Thư viện Bootstrap/jQuery hiện hữu nằm tại assets/vendor, có ngoại lệ .gitignore để không mất asset khi checkout; không cài dependency mới.
- README, SYSTEM-OVERVIEW, INFINITYFREE, LOCAL-SETUP, TEST-PLAN, DECISION-LOG, ROADMAP và ghi chú CHECKLIST được cập nhật. Báo cáo phase cũ giữ nguyên như bằng chứng lịch sử; các đường dẫn cũ trong đó không phải hướng dẫn chạy hiện tại. Không cộng tiến độ/task hoặc nghiệm thu CIN-046.

## Kết quả thực tế

| Lệnh/kiểm tra | Kết quả |
|---|---|
| php src/frontend/tests/accounts.php --security-only | 50 kiểm tra PASS, exit 0; API giả lập qua HTTP/cURL |
| Từ src/backend: php vendor/bin/phpunit --testsuite unit --no-coverage --log-junit ../../logs/frontend-htdocs-unit.xml | 56 tests, 135 assertions PASS, exit 0 |
| php -n -l từng tệp PHP ngoài vendor/log runtime | 87 tệp, 0 lỗi, exit 0 |
| php src/frontend/tests/smoke.php | 8/11 PASS, 3 FAIL, exit 1; health/DB backend thật không đạt do kết nối Main chưa có |
| Quét ứng viên Git theo giá trị bí mật đang cấu hình và mẫu private key | Không phát hiện; không in giá trị bí mật |
| Hash schema nguồn/migration so với manifest | Khớp; vẫn PENDING_APPROVAL, không sửa schema |
| Checklist | 68 mã nhiệm vụ duy nhất, không đổi nghiệm thu |

50 kiểm tra bao gồm route account/query page, asset CSS/JS/SVG/Bootstrap/jQuery và MIME, chặn nội bộ/dotfile/traversal, route lạ, không listing, proxy allowlist/method/CSRF, cURL tới mock, lỗi đăng nhập, login form/proxy đổi session ID, profile dùng Bearer từ session, không xuất token, customer bị chặn trang admin, logout, lỗi API 502 và giao diện khi upstream mất kết nối. Cookie HttpOnly/SameSite và CSRF qua nhiều request được kiểm tra qua HTTP; HTTPS/Secure chưa được kiểm chứng thực tế.

Lần đầu mở rộng test bị FAIL ở proxy logout vì test gửi [] thay vì JSON object {}; đã sửa bộ test gửi object đúng hợp đồng và chạy lại toàn bộ thành công. Không sửa proxy để nới validation.

Bằng chứng dưới src/logs: frontend-htdocs-security.txt, frontend-htdocs-unit.xml, frontend-htdocs-smoke.txt, frontend-htdocs-audit.json. Logs không vào Git/Docker và không nằm trong htdocs. Kiểm tra bí mật có phạm vi theo giá trị đã biết/mẫu, không bảo đảm mọi dạng bí mật ngoài mẫu đều được phát hiện.

## Giới hạn và bàn giao

PHP built-in không thực thi .htaccess; test dùng router mô phỏng, chưa chứng minh cấu hình Apache đã hoạt động. Không có Apache sẵn trong môi trường kiểm tra hiện tại. Chưa kiểm chứng outbound HTTPS InfinityFree→Render, CA bundle, session.save_path/HTTPS Secure cookie, rewrite/403 thực tế và access log hosting. Không chạy lại E2E account ghi Main khi database gate chưa đạt; mock frontend không thay nghiệm thu backend/database/Gmail hoặc Phase 02.

Quy trình người dùng còn đúng ba bước tại guides/INFINITYFREE.md: cấu hình URL Render, copy toàn bộ nội dung htdocs gồm file ẩn, mở HTTPS và xác minh website. Nếu kiểm tra chặn nội bộ không đạt, dừng sử dụng tài khoản thật và sửa .htaccess/cấu hình hosting trước. Không xóa quy tắc bảo vệ để bỏ qua lỗi. Không thực hiện deploy, push hoặc ghi dữ liệu Main trong thay đổi này.
