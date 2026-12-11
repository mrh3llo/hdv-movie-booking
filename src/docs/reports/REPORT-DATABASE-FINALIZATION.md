# Báo cáo finalization CSDL MVP

**Ngày:** 12/12/2026

**Kết luận:** Đã đơn giản hóa đặc tả và nguồn schema MVP; chưa đọc được Supabase Main, chưa duyệt DDL, chưa áp dụng và chưa freeze.

## Hiện trạng

Lệnh `db-check.php --env=base` phân loại kết nối thất bại là lỗi DNS. Do đó identity Main, PostgreSQL version, bảng/cột/ràng buộc/index/history, row counts và quyền runtime chưa được xác minh trong phiên này.

Gmail đã truyền được lệnh gửi thử tới sender; GitHub ls-remote và DNS Main đều chưa truy cập được từ agent.

## Thay đổi đã thực hiện

- Schema tổng hợp mới dựa trên migration 001–003 và loại bỏ toàn bộ cấu trúc P2/P3.
- Migration 004/005 cũ được giữ làm lịch sử nhưng không được sinh vào gói MVP.
- Tạo migration guard `006_mvp_simplified.sql`.
- Cập nhật `SchemaState::VERSION` thành `006_mvp_simplified`.
- Cập nhật `freeze.json` về trạng thái PENDING_APPROVAL và source SHA-256 mới.
- Cập nhật `db-finalize.php` để không tự đề nghị bảng P2/P3.

## Migration impact

Gói có thể chỉ chứa các thay đổi thực tế còn thiếu:

- Province external metadata và index.
- Bảng rate_limits.
- users.cinema_id, staff cinema constraint/index.
- Guard MVP version 006.

Không xóa bảng; không thay role, password, UUID, dữ liệu phim/rạp/suất hoặc người dùng; không chạy seed toàn cục; không thay unique ticket theo P2/P3.

## Backup và recovery

Trước DDL bắt buộc tạo backup Main bằng Dashboard hoặc pg_dump qua TLS:

```text
pg_dump --format=custom --no-owner --no-privileges --file=<backup>/main-before-mvp.dump
```

Nếu gói rollback trước COMMIT, không sửa migration history thủ công. Sau COMMIT, chỉ được forward-fix sau phê duyệt mới. Không restore Main tràn ghi đè nếu chưa xác nhận điểm phục hồi.

## Xác minh và freeze

Khi Main truy cập được:

1. Chạy db-check và db-inspect.
2. Chạy db-finalize để sinh gói review; không apply.
3. Backup Main.
4. Trình bày gói, fingerprint, SHA-256 và impact cho người dùng duyệt.
5. Chỉ chạy gói review đã duyệt.
6. Chạy post-migration verification.
7. Chạy freeze với đúng hash gói được duyệt.

Cho đến lúc đó không báo database đã hoàn tất, không chạy integration ghi Main và không tiếp nhận E2E account/booking trên dữ liệu Main.
