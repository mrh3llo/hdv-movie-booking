# BUG-005 — Các lỗi xác thực/session phát hiện khi rà soát Phase 02

- Triệu chứng: truy vấn Bearer dùng id không có alias trong JOIN, có thể gây SQL ambiguous column; các trang gọi redirect ở global namespace dù helper thuộc Frontend; token xác minh/reset được đọc trước transaction; kiểm tra quản trị cuối cùng nằm ngoài khóa giao dịch.
- Tái hiện dự kiến: login rồi GET /me trên PostgreSQL; POST account form/GET profile khi chưa đăng nhập; gửi đồng thời cùng token hoặc thay role admin. CSDL hiện không kết nối nên chưa tái hiện phần SQL/concurrency trong phiên này.
- Nguyên nhân: tích hợp mã tài khoản có sẵn chưa có kiểm thử nghiệp vụ chứng minh.
- Sửa: alias cột u.*, gọi Frontend redirect đúng namespace ở mọi caller, đọc token FOR UPDATE bên trong transaction, kiểm tra/cập nhật quản trị dưới khóa users trong cùng transaction; bổ sung role/status/rạp và thu hồi token; chặn trường profile ngoài allowlist.
- Hồi quy: unit HTTP bảo vệ đã chạy; AuthWorkflowTest/ProvinceMigrationTest bổ sung nhưng bị skipped do cinema_test không kết nối. Chưa coi phần DB và đồng thời là đã xác minh.

Lỗi môi trường bổ sung: session.save_path XAMPP ngoài workspace bị từ chối ghi. HTTP test đã chuyển sang thư mục session runtime riêng trong thư mục tạm có quyền ghi, ứng dụng fail closed nếu không tạo được session và không xuất PHP warning ra browser. Smoke runner đóng stdin và dừng đúng tiến trình PHP bằng proc_terminate thay taskkill bị treo trong môi trường hạn chế.
