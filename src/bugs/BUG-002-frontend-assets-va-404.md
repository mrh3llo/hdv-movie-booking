# BUG-002 — Website trả HTML cho `/assets/*` và trả 200 cho đường dẫn không tồn tại

- **Ngày phát hiện:** 11/12/2026
- **Môi trường:** PHP 8.2.12 built-in server
- **Mức độ:** Cao (giao diện mất CSS/JS; 404 sai)
- **Trạng thái:** ĐÃ SỬA

## Hiện tượng

1. `GET /assets/css/app.css` trả `200` với `Content-Type: text/html` và nội dung là trang chủ. Bootstrap, jQuery và ảnh dự phòng cũng vậy.
2. `GET /khong-ton-tai` trả `200` và hiển thị trang chủ thay vì 404.

## Nguyên nhân

1. Tệp tĩnh nằm ở `src/frontend/assets/`, ngoài docroot `src/frontend/public/`. Router chỉ `return false` cho tệp nằm trong docroot, nên `/assets/*` rơi xuống front controller và render trang chủ.
2. `public/index.php` chỉ đọc `$_GET['page']`. Router chuyển mọi đường dẫn cho `index.php`, nhưng không có `page` nên mặc định là `home` → luôn 200.

## Cách sửa

1. `src/frontend/public/router.php`:
   - Phục vụ `/assets/*` từ `src/frontend/assets`.
   - Kiểm tra containment bằng `realpath()` để chặn `../`.
   - Gửi `Content-Type` theo phần mở rộng, `X-Content-Type-Options: nosniff`, `Cache-Control`.
   - Tệp không tồn tại trả 404.
2. `src/frontend/public/index.php`:
   - Suy ra route từ `REQUEST_URI` khi không có `?page=`.
   - Đường dẫn lạ trả `404` kèm trang lỗi thân thiện.

## Xác minh

| Kiểm tra | Kết quả |
|---|---|
| `GET /assets/css/app.css` | 200, `text/css`, 6.666 byte |
| `GET /assets/vendor/jquery.min.js` | 200, `application/javascript`, 87.533 byte |
| `GET /assets/img/poster-fallback.svg` | 200, `image/svg+xml` |
| `GET /assets/../../backend/.env` | 404 |
| `GET /khong-ton-tai` | 404 |
| `GET /` | 200 |

Các kiểm tra trên nằm trong `src/frontend/tests/smoke.php` và đều PASS.

## Phòng ngừa

- Luôn chạy `php -S ... router.php` (xem `src/docs/guides/LOCAL-SETUP.md`).
- Smoke test website là bắt buộc sau mỗi thay đổi router/asset.
