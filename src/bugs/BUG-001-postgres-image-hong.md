# BUG-001 — Image `postgres:16` hỏng khi pull, container không khởi động

- **Ngày phát hiện:** 11/12/2026
- **Môi trường:** Windows 11, Docker Desktop 29.10.1 (Linux engine `amd64`)
- **Mức độ:** Chặn môi trường (không chặn mã nguồn)
- **Trạng thái:** ĐÃ SỬA

## Hiện tượng

`docker compose up -d` tạo container `cinema-postgres` nhưng container restart liên tục:

```text
exec /usr/local/bin/docker-entrypoint.sh: exec format error
```

Health check báo `unhealthy`.

## Điều tra

- `docker image inspect postgres:16` báo đúng `linux/amd64`.
- `docker version` báo client/server `linux/amd64`.
- Chạy `docker run --rm --entrypoint /bin/sh postgres:16 -c "ls -l /usr/local/bin/docker-entrypoint.sh"` cho thấy tệp tồn tại nhưng **0 byte**.

Kết luận: lớp image bị tải hỏng trong lần pull đầu (mạng bị ngắt giữa chừng), không phải lỗi cấu hình dự án.

## Cách sửa

1. `docker compose down` (không `-v`, giữ volume).
2. `docker rmi postgres:16`.
3. Đổi image sang `postgres:16-alpine` để tránh lớp hỏng và giảm dung lượng.
4. `docker compose up -d`, chờ healthy.

Đã xác nhận: container `healthy`, có `cinema_dev` và `cinema_test`, migration + seed chạy thành công.

## Phòng ngừa

- Ghi rõ image trong `docker-compose.yml` (`postgres:16-alpine`).
- Nếu gặp lại `exec format error`: kiểm tra kích thước entrypoint bằng `od -c`; pull lại image trước khi sửa cấu hình.
- Không xóa volume để "sửa lỗi" image.
