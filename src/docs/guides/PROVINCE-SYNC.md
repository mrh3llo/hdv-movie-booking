# Đồng bộ tỉnh/thành v2 trên Main

Nguồn được duyệt: https://provinces.open-api.vn/ ; catalog https://provinces.open-api.vn/api/v2/p/ ; tài liệu https://provinces.open-api.vn/api/v2/redoc . Website chỉ gọi GET /api/v1/provinces nội bộ, không gọi upstream khi chọn tỉnh.

Giữ provinces và UUID/FK của cinema. 002 thêm external_code unique và metadata nguồn/thời gian. Mapping legacy tường minh HCM→79, HN→1, DN→48, không suy từ tên gần giống. Phải đối chiếu đúng record/UUID và rạp thật ở Main trước duyệt; không xóa tỉnh được tham chiếu.

Không cần Docker/Desktop hoặc database khác. Cấu trúc cuối nằm trong gói duyệt DATABASE-MAIN-UPDATE.md; chưa có phê duyệt thì không chạy DDL hoặc bỏ guard để sync vào schema chưa kiểm chứng.

Offline validation snapshot, không kết nối DB:

```powershell
php src/backend/bin/sync-provinces.php --env=base --source=fixture --dry-run
```

Snapshot hiện có đủ 34 đơn vị về cấu trúc và đúng ba mapping; upstreamVerifiedInPhase02=false. Phiên hiện tại chưa gọi được nguồn thật/điều khoản phân phối. Không khẳng định snapshot authoritative đã xác minh, không dùng nó ghi Main. Khi có mạng, kiểm tra HTTP/JSON, 34 mã/tên/division metadata, duplicate và điều khoản nguồn, lưu bằng chứng đã lọc thông tin nhạy cảm.

Sau schema Main được duyệt/áp dụng/verify/freeze:

```powershell
php src/backend/bin/sync-provinces.php --env=base --source=api
# Hoặc final seed tham chiếu gồm catalog và 4 mã công nghệ:
php src/backend/bin/seed.php --env=base --apply
```

CLI xác minh identity/fingerprint freeze, fetch toàn catalog trước ghi, timeout/TLS/HTTP/JSON validation, transaction và upsert external_code, giữ UUID/code cũ. Không xóa quan hệ; lỗi rollback giữ catalog trước. Không tạo user/mật khẩu demo hoặc tái seed phim/rạp/suất hiện hữu. Test Main không tự chạy global sync để thỏa assertion; read-only integrity và unit/fake PDO không được tính là bằng chứng đã migrate/sync thật.

CIN-021/CIN-025 vẫn thuộc Phase 03; nền tảng catalog/DDL không được tính DONE thay CRUD hoặc lọc rạp/giao diện.
