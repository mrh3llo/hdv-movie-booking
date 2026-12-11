# Gmail OAuth — trạng thái cập nhật ngày 12/12/2026

Người dùng đã hoàn tất OAuth và điền credential trong backend .env. Preflight hiện xác nhận client ID, client secret, refresh token và sender đều đã đặt; sender qua kiểm tra cấu trúc provider. Không yêu cầu nhập lại hoặc gửi secret qua chat.

## Kiểm tra thực tế

```powershell
php src/backend/bin/mail-check.php --env=base
php src/backend/bin/mail-check.php --env=base --send-self
```

Lệnh đầu không gọi Google. Lệnh sau yêu cầu provider Gmail thật, chỉ gửi tới chính sender cấu hình, không nhận recipient tùy ý và không in địa chỉ/token. Nội dung thử không chứa verification/reset/Bearer hoặc dữ liệu khách hàng.

Lần gửi trong phiên này dừng ở **cURL 7 (không kết nối được Google)**, trước khi có bằng chứng refresh-token exchange. Chưa có HTTP xác thực OAuth/API, chưa xác nhận thư được gửi hoặc tới Inbox. Đây không phải bằng chứng credential sai.

Khi mở được mạng cho phiên hoặc chạy terminal bình thường ngoài môi trường hạn chế, chạy lại lệnh --send-self. Kỳ vọng Google chấp nhận OAuth và gửi thư; sau đó đối chiếu thư kiểm tra Cinema preflight trong Sent/Inbox của chính hộp thư gửi, ghi thời điểm/kết quả, không chụp token hoặc địa chỉ thật vào báo cáo công khai. API accepted không đồng nghĩa Inbox đã được xác nhận.

Nếu còn cURL/DNS/timeout, xử lý mạng/proxy/allowlist tới oauth2.googleapis.com và gmail.googleapis.com; không tự cấp lại token. Chỉ khi kết nối thành công mà Google trả HTTP 400/401/403 mới phân tích trạng thái consent/scope/token. Không đưa nguyên phản hồi provider có thể chứa secret vào log.

## Nguyên tắc giữ nguyên

Gmail API OAuth 2.0 với scope tối thiểu gmail.send; sender là hộp thư được cấp quyền hoặc send-as hợp lệ, không dùng service account như mailbox thường và không thêm domain-wide delegation. Credential JSON hiện hữu không upload GitHub/Render/InfinityFree; không xóa file gốc.

Mailer hỗ trợ Gmail thật, metadata log và fake/capture cô lập cho test. Production từ chối provider không gửi thật. Unit dùng transport giả để kiểm tra token exchange/MIME/lỗi HTTP/JSON; không thay bằng chứng Gmail thật. Integration Main dùng FakeMailer, HTTP E2E dùng file capture riêng rồi dọn; không gửi ra synthetic address.

FRONTEND_BASE_URL cấu hình link email theo localhost driver hoặc HTTPS InfinityFree. Bearer không vào HTML/URL/localStorage; verification/reset token chỉ dùng cho flow cần thiết, không ordinary log, trang có no-store/no-referrer. Backend không ghi nguyên lỗi mail provider vào email_deliveries.

Tài liệu Google để đối chiếu khi có mạng: https://developers.google.com/gmail/api/guides/sending và https://developers.google.com/identity/protocols/oauth2/web-server . Nội dung trực tuyến chưa truy cập được trong phiên này; không coi hướng dẫn UI cũ là kiểm chứng cấu hình mới.
