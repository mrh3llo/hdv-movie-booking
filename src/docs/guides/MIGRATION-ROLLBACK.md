# Migration và phục hồi Main

Main là database duy nhất. Không có quy trình reset Test/local, không DROP SCHEMA/TRUNCATE/recreate, không chạy schema.sql hoặc 001 lên database hiện hữu. db-reset.php đã bị vô hiệu; migrate.php cũ không thực thi DDL.

Một quy trình có thứ tự duy nhất: DATABASE-MAIN-UPDATE.md. Đọc Main → đối chiếu schema/history/records → backup → db-finalize.php sinh gói review → người dùng duyệt đúng hash → áp dụng một transaction → kiểm tra postflight/UUID/counts → freeze. Thiếu history không được tự đánh dấu 001. Chỉ ghi history cho phần gói thực sự thi hành.

Nếu lỗi trước COMMIT, rollback cả gói. Nếu sau commit cần sửa cấu trúc, chuẩn bị forward fix và xin phê duyệt mới, không tự xóa bảng/cột hoặc nới constraint. Restore đè Main ảnh hưởng dữ liệu mới, cần quyết định điểm khôi phục và phê duyệt riêng; không thử restore lên Main chỉ để kiểm tra backup.

Sau freeze, runner từ chối migrate và integration bootstrap không gọi migrator. Fingerprint lệch phải điều tra; không tự update freeze.json để hợp thức hóa cấu trúc không được duyệt. Chưa có bằng chứng áp dụng schema cuối trong phiên này.
