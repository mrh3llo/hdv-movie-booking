# Chuẩn bị backend Render — chưa triển khai

Kiến trúc đã duyệt: PHP RESTful API chạy Docker trên Render; chỉ Supabase Main hiện hữu. Dockerfile/Apache config đã chuẩn bị cho cloud-side build, chưa build/deploy thật. Repository đã push nhánh `main` commit `13d8737`. Deploy thuộc CIN-043–045 Phase 06.

Runtime cần PHP 8.2 và pdo_pgsql, curl, mbstring, openssl, json. Document root duy nhất là `src/backend/public`; hỗ trợ rewrite và chuyển tiếp Authorization tới PHP. HTTP service lắng nghe cổng Render cấp, health check `/health`. Không chạy `php -S` làm production server. Cài dependency reproducible từ `composer.lock`, không copy vendor local hay `.env` vào image; `.dockerignore` đã chuẩn bị.

## Giá trị tạo Web Service

| Mục | Giá trị |
|---|---|
| Repository | `mrh3llo/hdv-movie-booking` |
| Branch | `main` |
| Root Directory | để trống |
| Runtime | Docker |
| Dockerfile Path | `Dockerfile` |
| Docker Build Context | `.` |
| Health Check Path | `/health` |
| Public API URL | Render sẽ cấp, ví dụ `https://hdv-movie-booking.onrender.com` |

Render không chạy migrations hoặc seed lúc boot. Main đã freeze và seed ngoài boot.

Biến môi trường phải đặt riêng trong Render, không điền giá trị thật vào tài liệu:

| Nhóm | Biến |
|---|---|
| Ứng dụng | `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE`, `LOG_LEVEL` |
| PostgreSQL | `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`, `DB_CONNECT_TIMEOUT`, `MAIN_TARGET_FINGERPRINT` lấy từ preflight Main |
| Email | `MAIL_PROVIDER=gmail`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REFRESH_TOKEN` |
| Website | `FRONTEND_BASE_URL=https://<website-infinityfree>` |
| Xác thực | `AUTH_TOKEN_TTL_MINUTES`, `EMAIL_VERIFICATION_TTL_MINUTES`, `PASSWORD_RESET_TTL_MINUTES`, các biến rate limit trong `.env.example` |

Dùng Supabase **session pooler cổng 5432** khi kết nối trực tiếp không phù hợp mạng/IPv6. Lấy chính xác host, database và username từ dashboard; không suy ra từ ví dụ. Dùng runtime role hạn quyền, tài khoản migration tách riêng. Không đặt service account JSON hoặc tệp client_secret vào image/Render.

Không seed demo hoặc migrate lúc boot. Database đã có dữ liệu; DDL chỉ qua gói được duyệt DATABASE-MAIN-UPDATE.md và freeze trước continuation. Sau freeze không tự đổi cấu trúc. Khóa/thay mật khẩu demo trước public là thao tác cần kiểm kê/duyệt, không thực hiện trong test. Dockerfile dùng Apache port từ PORT và log không query string/Authorization/body; chưa có bằng chứng image build hoặc Render connectivity.

Sau khi deploy mới kiểm chứng TLS và pooler từ **chính service Render**, kiểm tra Gmail tới hộp thư thử, website–API, log không lộ token và cold start/timeout. Hiện O-09 mới có kế hoạch cấu hình, chưa có bằng chứng kết nối từ Render.
