# Git và GitHub — cập nhật Phase 02

Kho đã duyệt: `https://github.com/mrh3llo/hdv-movie-booking.git`. Thư mục hiện có `.git`, nhánh `main` chưa có commit và `origin` đúng địa chỉ. Không tạo kho mới.

Quyết định không dùng Git ở Phase 01 đã bị thay thế theo phê duyệt Phase 02. Bổ sung bằng chứng vào CIN-006, không tạo task khác.

`.gitignore` và `.dockerignore` loại `.env` thật, Google credential, OAuth token, service account, log/email capture, dump/backup, vendor, runtime và dữ liệu Docker. Mẫu `.env.example` và `composer.lock` được giữ. Không xóa credential JSON gốc.

Trước commit, chạy kiểm tra tại thư mục gốc:

```powershell
git status --short
git remote -v
git ls-remote origin
git ls-files --cached
git check-ignore src/backend/.env src/backend/.env.local src/backend/.env.test
git check-ignore src/backend/client_secret_placeholder.json src/backend/refresh_token.json
git diff --cached --name-only
```

Quét mọi tệp ứng viên, mẫu môi trường, seed và tài liệu với giá trị bí mật hiện hành và dấu hiệu private key, mật khẩu URI, OAuth token. Chỉ in đường dẫn/vị trí phát hiện; không in giá trị. Không coi `.gitignore` là đủ nếu bí mật đã được track. Nếu phát hiện lịch sử có bí mật, dừng xuất bản và thu hồi credential; không tự viết lại lịch sử remote.

Trong phiên Phase 02, truy cập GitHub thất bại nên **chưa kiểm tra được lịch sử remote**. Vùng `.git` cũng chỉ được cấp quyền đọc. Không stage/commit/push; phải kiểm tra lại lịch sử trước bước đồng bộ. Nếu remote có commit, fetch và đối chiếu cây/lịch sử trước; không force-push hoặc ghi đè. Chỉ chuẩn bị commit đầu sau khi quét sạch tập tệp stage và xác định cách nối lịch sử phù hợp. Push cần quyền truy cập và phê duyệt xuất bản riêng.

`graphify-out/` là sản phẩm công cụ cục bộ, không thuộc mã nguồn ứng dụng.
