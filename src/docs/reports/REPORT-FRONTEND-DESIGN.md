# Báo cáo hoàn thiện giao diện MVP

**Ngày kiểm tra:** 12/12/2026

## Đã triển khai

- Áp dụng Cinema Booking Design System 1.0.0 bằng CSS custom.
- Tách token, base, component, layout, customer, admin và responsive thành các stylesheet trong `src/frontend/htdocs/assets/css/`.
- Cập nhật layout chung cho khách hàng tối màu và quản trị sáng màu có sidebar tối.
- Thiết kế lại trang chủ, danh sách/chi tiết phim, rạp/chi tiết rạp, suất chiếu, ghế, thanh toán, vé và lịch sử.
- Thêm bước đặt vé 4 trạng thái: Suất chiếu → Ghế → Thanh toán → Vé.
- Thêm sơ đồ ghế theo row/seat, legend, loại ghế API, tối đa 8 ghế, tóm tắt giá và countdown.
- Thêm trang/route chi tiết rạp để hiển thị auditoriums và public policies do API trả.
- Cập nhật điều hướng role-aware cho CUSTOMER, STAFF và ADMIN.
- Giữ session, CSRF, Bearer, API proxy và nguồn dữ liệu backend; không sửa schema/API/payments.

## Kiểm chứng đã thực hiện

- PHP syntax check toàn bộ backend và frontend.
- Unit backend: 56 tests, 153 assertions.
- Frontend security: 56 checks.
- Frontend smoke: 11 checks.
- Main integration: 32 tests, 156 assertions.
- Asset loading và route smoke: cần chạy lại sau chỉnh giao diện.

## Chưa xác minh

- Hình ảnh trực quan ở 360, 390, 768, 1024 và 1440px cần Browser/Playwright trong môi trường có thể mở trang.
- InfinityFree chưa có bằng chứng upload/HTTPS thực tế.
- Booking E2E hosting chưa có bằng chứng công khai.
- Gmail ticket delivery hosting cần đối chiếu Sent/Inbox thực tế.
