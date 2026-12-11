# Supabase Main — kết nối và quyền

Quyết định cuối 12/12/2026: chỉ Main hiện hữu, không tạo Supabase Test hoặc yêu cầu local PostgreSQL/Docker Desktop. Main đã có dữ liệu; không chạy lại schema.sql/001 hoặc tự baseline history.

Backend dùng PDO_PGSQL qua TLS, giữ cấu hình .env hiện tại. Frontend InfinityFree chỉ gọi RESTful API, không có DB credential. Render đặt DB_* qua environment variables và MAIN_TARGET_FINGERPRINT do preflight Main trả; .env/Google JSON không vào image. Loader hỗ trợ biến tiến trình kể cả khi không có tệp mẫu trên Render, và bỏ override Docker/local/Test cũ.

Ưu tiên session pooler cổng 5432 nếu mạng không phù hợp direct/IPv6. Lấy host/username/database đúng từ Dashboard của cùng Main, không đoán project khác. sslmode=require bắt buộc tối thiểu; verify-full cần CA/hostname phù hợp và kiểm chứng riêng. Positive identity đối chiếu approved target hash, database/session role và TLS; test ghi cần freeze match thêm.

Preflight chỉ đọc: `php src/backend/bin/db-inspect.php --env=base`. Không dùng runner migration cũ để xem trạng thái. Hiện phiên agent lỗi DNS nên role/privileges/schema/seed chưa được xác nhận lại. Gmail đã có đủ biến nhưng mạng chưa cho token exchange; không ghi “thiếu refresh token” theo báo cáo cũ.

Gói đề nghị 005 có bật RLS/thu hồi quyền bảng ứng dụng của anon/authenticated/PUBLIC, vì ứng dụng không dùng Supabase Data API từ browser. Phải duyệt ảnh hưởng quyền và kiểm tra owner/runtime trước áp dụng. Chưa đổi quyền remote. O-08 least privilege vẫn cần xác minh: không tự tạo role, cấp ALL/superuser hoặc đổi quyền để làm test pass. DML ứng dụng tối thiểu và migration DDL phải tách theo khả năng môi trường, chỉ thay quyền khi được duyệt.

Quy trình backup/preflight/gói SQL/postflight/freeze/phục hồi ở DATABASE-MAIN-UPDATE.md. Bản ghi bị ảnh hưởng và fingerprint phải được lấy từ Main thật trước xin duyệt thi hành. Sau freeze, DDL cần phê duyệt mới, dữ liệu nghiệp vụ vẫn được phép thay đổi.
