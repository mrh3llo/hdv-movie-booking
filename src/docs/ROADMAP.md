# Roadmap — MVP đơn giản hóa và Main freeze ngày 12/12/2026

68 nhiệm vụ không đổi; trạng thái thật xem CHECKLIST.md. Phase 00–01 đã được người dùng nghiệm thu. Main là database duy nhất; không Supabase Test/local PostgreSQL/Docker Desktop bắt buộc.

Điều chỉnh bố cục frontend ngày 12/12/2026: nguồn website duy nhất src/frontend/htdocs, test ngoài document root, cấu hình API Render tại config/app.php; upload nguyên nội dung htdocs. Đây là chuẩn bị InfinityFree trong phạm vi đã duyệt, không thêm task hoặc nghiệm thu CIN-046 trước deploy thật. Bằng chứng tại reports/REPORT-FRONTEND-HTDOCS.md.

## Các giai đoạn

| Phase | ID | Nội dung | Cổng nghiệm thu |
|---|---|---|---|
| 00 | CIN-001–005 | Khảo sát, thiết kế, hợp đồng, kế hoạch test | Đã nghiệm thu |
| 01 | CIN-006–012 | Nền tảng PHP/API/DB/seed/test | Đã nghiệm thu theo báo cáo cũ; quyết định môi trường mới thay hướng dẫn local DB |
| 02 | CIN-013–019 | Account, verification/login/reset/profile, RBAC/admin, frontend/email | AC-02 và AC-07 phần account, Gmail thật và safe Main tests; chưa đạt |
| 03 | CIN-020–027 | Movie/genre, province/cinema/auditorium/seat, screening/pricing, public APIs/policies và giao diện | AC-01/08/10, dùng schema frozen; chưa bắt đầu |
| 04 | CIN-028–035 | Giữ ghế, booking/payment mô phỏng, vé/email và quản trị giao dịch | AC-03–06/09/11; ngoài phạm vi triển khai hiện tại |
| 05 | CIN-036–042 | Website booking/ticket/history, quản trị, responsive và hồi quy MVP | E2E P1, bảo mật/đồng thời/hiệu năng |
| 06 | CIN-043–048 | Render cloud Docker build, Main migration được duyệt, Gmail/InfinityFree, nghiệm thu triển khai | Website–Render–Main, rollback/backup; không cần Docker Desktop |
| 07 | CIN-049–053 | VIP/subscriptions, ưu đãi và giao diện | DEFERRED |
| 08 | CIN-054–062 | Công nghệ/3D, news, rental, resend/redemption, reporting và giao diện | DEFERRED |
| 09 | CIN-063–068 | P3: gateway/webhook, SMS, cancellation/refund; bàn giao | DEFERRED |

## Cổng database ưu tiên trước nghiệp vụ

Đây là bổ sung phạm vi được người dùng duyệt, không tạo task mới hoặc cộng thêm tiến độ. Đọc toàn FR-01–40/Phase 00–09, Main read-only trước, chuẩn bị gói cập nhật nhỏ nhất và final seed, review ảnh hưởng/backup/hash. User duyệt đúng gói trước DDL; sau áp dụng/xác minh mới freeze version/fingerprint. Chi tiết DATABASE-FINAL-SPECIFICATION.md và DATABASE-MAIN-UPDATE.md.

Không chạy lại 001 hoặc schema.sql lên Main hiện hữu. Không tự baseline history. Không test bằng tạo/drop schema, truncate hoặc seed toàn cục. Các thay đổi cấu trúc về sau phải có phê duyệt mới, kể cả phase trước đây dự kiến “bổ sung migration”. Dữ liệu nghiệp vụ vẫn được phép thay đổi.

## Thứ tự tiếp tục đã được phép

1. Preflight Main/TLS/identity/PostgreSQL và Gmail OAuth/token exchange/gửi thư tới sender, GitHub.
2. Hoàn tất review database, xin duyệt gói cụ thể, áp dụng/xác minh/freeze sau phê duyệt. Tiếp tục việc độc lập trong lúc chờ.
3. Recovery CIN-013→019 bằng safe Main tests; ghi báo cáo và cập nhật checklist theo bằng chứng, không đếm skipped.
4. **Tự tiếp Phase 03** khi cả schema gate và Phase 02 đạt; không cần hỏi lại việc chuyển phase. CIN-021/025 dùng catalog nội bộ v2, bảo toàn UUID/cinema relationships, không gọi upstream mỗi lựa chọn.
5. Dừng sau cổng Phase 03. Không triển khai Phase 04, không push/deploy hoặc thay quyền/schema ngoài gói đã duyệt.

## Definition of Done

Mã/tài liệu đúng phạm vi, lint sạch, kiểm thử cần thiết thực sự chạy đạt, không lộ secret và không gây hại Main. Bằng chứng ở báo cáo phase; log dưới src/logs. Mạng/approval/schema chưa đáp ứng thì đánh BLOCKED hoặc TODO thích hợp, không coi bản đề nghị/fixture/mock là hệ thống đã nghiệm thu.

Hiện DONE 12/68. Nếu Phase 02 được chấp nhận đủ 7 task: 19/68. Nếu tiếp Phase 03 và chấp nhận đủ 8 task: 27/68. Chưa tăng các số này từ việc chuẩn bị schema cho phase tương lai.
