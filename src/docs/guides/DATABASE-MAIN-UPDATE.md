# Quy trình cập nhật duy nhất cho Supabase Main

Ngày 12/12/2026. Main là database duy nhất. Không tạo project Test, chạy Docker Desktop, reset/truncate/drop schema hoặc chạy schema.sql/001 trên database đang có dữ liệu.

## 1. Hiện trạng và điều kiện bắt buộc

Người dùng đã triển khai schema và seed ban đầu. Phiên hiện tại không phân giải được endpoint PostgreSQL; Gmail gặp cURL 7 và GitHub không kết nối. Credential Gmail đã đầy đủ; không cần cấp lại OAuth chỉ vì lỗi mạng này. Vì chưa có kết quả đọc Main, chưa khẳng định 002/003 đã áp dụng, history có hay không, row counts/UUID/role hoặc catalog thực tế.

Đọc Main thành công trước mọi đề nghị thi hành. Chuẩn bị sẵn 002/003 lịch sử và migration guard 006_mvp_simplified. Migration 004/005 cũ chỉ là lịch sử đề xuất P2/P3 và không được đưa vào gói MVP. Bản review offline duy nhất `src/database/review/UPDATE-MAIN-PENDING.sql` bị khóa bằng RAISE EXCEPTION và ROLLBACK; **không dùng để triển khai**, không bỏ guard để chạy.

## 2. Khôi phục quyền truy cập môi trường, không nhập lại secret

Mở PowerShell bình thường ngoài phiên agent bị hạn chế mạng, chuyển tới thư mục gốc dự án rồi chạy:

```powershell
php src/backend/bin/db-check.php --env=base
php src/backend/bin/db-inspect.php --env=base
php src/backend/bin/mail-check.php --env=base --send-self
git ls-remote origin
```

Lý do: phiên agent đang bị lỗi DNS/kết nối; không phải bằng chứng mật khẩu hoặc refresh token sai. Không dùng lệnh in .env hoặc dán secret vào chat. Kết quả mong đợi: Main/TLS đúng, JSON metadata/schema/role/history; Gmail API chấp nhận thư gửi tới sender và người dùng đối chiếu Sent/Inbox; GitHub trả refs hoặc kết quả repo rỗng hợp lệ. Lệnh gửi thử chỉ dùng hộp thư sender đã cấu hình, không nhận recipient tùy ý.

Nếu terminal ngoài phiên cũng lỗi DNS, kiểm tra kết nối Internet/VPN/DNS và endpoint hiện có trong Dashboard Main → Connect; chỉ đối chiếu host/port/mode, không tạo database mới. Dùng session pooler cổng 5432 nếu đường trực tiếp không phù hợp mạng/IPv6; thay endpoint của **cùng Main**, không thay project. Sau đổi endpoint cần xác minh lại identity pin. Lỗi OAuth HTTP 400/401/403 chỉ được chẩn đoán sau khi kết nối được Google; không cấp lại token khi lỗi còn là cURL 7.

Nếu agent được cấp lại mạng, agent có thể chạy các lệnh trên và tiếp tục; các bước này chỉ đọc database và gửi một email thử đã được cho phép. Ảnh hưởng: database gate, toàn CIN-013–019, sau đó CIN-020–027. Không cần gửi credential qua hội thoại.

## 3. Preflight chỉ đọc và tập bản ghi bị ảnh hưởng

`db-inspect.php` mở transaction READ ONLY, xác minh connection target trùng Main trong .env, database/session role/TLS; đọc bảng/cột, PK/FK/CHECK/unique/exclusion/index, RLS/quyền, counts, migration history nếu có, mapping tỉnh–rạp và demo counts. Không tạo history chỉ để xem status. Có thể dùng `verification/PREFLIGHT-MAIN.sql` trong SQL Editor đã chọn đúng Main để bổ sung metadata; TLS của SQL Editor không thay bằng chứng TLS của PDO từ môi trường chạy ứng dụng.

Đối chiếu toàn bộ kết quả với 001, 002, 003 và đặc tả cuối. Lịch sử 001 thiếu không đồng nghĩa schema trống; không chạy lại 001 và không tự thêm version 001. Nếu chưa chứng minh tương đương, giữ ghi chú “001 triển khai thủ công, chưa baseline”. Gói chỉ ghi history cho migration thực sự chạy.

Trước duyệt, ghi rõ:

| Đối tượng | Tác động dự kiến, phải xác nhận trên dữ liệu thật |
|---|---|
| provinces legacy | Chỉ các hàng code HCM/HN/DN chưa có external_code được map 79/1/48; giữ UUID. Catalog đầy đủ đồng bộ sau freeze |
| users | cinema_id nếu thiếu và phone_verified_at NULL; không đổi user id/role/status/password hoặc tự gán staff |
| tickets | Thay unique vô điều kiện bằng unique vé ISSUED/USED; giữ tất cả vé/lịch sử |
| screenings | Không sửa hàng cũ; thêm hàng lịch chung tương ứng cho mọi suất không CANCELLED |
| Bảng mới | 16 bảng nghiệp vụ, hai function/trigger, index/check/FK; chưa triển khai dịch vụ tương lai |
| Quyền Main | Bật RLS/thu hồi bảng khỏi PUBLIC/anon/authenticated và EXECUTE hai function mới; phải xác nhận runtime role không bị chặn |
| Bảng ngoài ứng dụng | Không xóa hoặc thay dữ liệu/quyền; fingerprint ghi nhận để phát hiện drift |

Ghi counts và UUID/FK cần bảo toàn trước/sau. Nếu constraint ticket có tên khác, province code đụng nhau, một migration đã áp dụng một phần, runtime chưa rõ hoặc FK/check chưa valid: dừng và điều chỉnh kế hoạch để review, không tự sửa dữ liệu cho đạt test.

## 4. Backup trước áp dụng

Dùng backup Dashboard nếu gói hỗ trợ, hoặc pg_dump từ máy quản trị qua kết nối Main/TLS đã kiểm chứng. Không đặt mật khẩu/URI credential vào argv hoặc transcript; dùng môi trường riêng hay password file có quyền hạn chế.

```text
pg_dump --format=custom --no-owner --no-privileges --file=<thu-muc-backup-rieng>/main-before-finalization.dump
```

Kiểm tra backup đọc được và lập kế hoạch phục hồi; không restore lên Main để thử. Có thể kiểm tra metadata/archive bằng pg_restore --list, nhưng thao tác đó chưa chứng minh restore hoàn chỉnh. Không yêu cầu project Test hoặc local PostgreSQL mới để hoàn thành bước này; nếu chưa kiểm chứng khôi phục thật, ghi rõ giới hạn và có người chịu trách nhiệm phục hồi. Backup không vào Git/Docker.

## 5. Sinh và duyệt một gói có thứ tự

Sau read-only inspection thành công:

```powershell
php src/backend/bin/db-finalize.php --env=base
```

Lệnh không thực hiện DDL. Nó lưu metadata ở src/logs/main-schema-inspection.json và tạo `src/database/review/UPDATE-MAIN.sql`, in fingerprint trước thay đổi và SHA-256 của gói. Thứ tự:

1. 002_province_catalog_v2.sql nếu toàn bộ phần 002 chưa có; nếu một phần thì dừng.
2. 003_staff_cinema_scope.sql nếu chưa có cinema_id; metadata phải được review cả constraint/index.
3. 004_final_feature_schema.sql nếu chưa có phần cuối; partial/đụng bảng thì dừng.
4. 005_main_access_boundary.sql sau khi đã có đủ bảng và owner/runtime được duyệt.

Gói chứa BEGIN, timeouts, guard fingerprint, SQL còn thiếu và history thực thi; COMMIT một lần. Không chạy lại 001 hoặc chạy nối thủ công tất cả file không kiểm tra. Không đánh dấu 002/003 đã chạy nếu chỉ suy từ tên file; đối chiếu cấu trúc hiện hữu trước khi quyết định bỏ qua.

Trình người dùng **gói có hash cụ thể + kết quả preflight + ảnh hưởng + backup** để phê duyệt. Chỉ sau phê duyệt mới chạy đúng UPDATE-MAIN.sql trong Main SQL Editor/connection quản trị đã xác nhận. Trong phiên hiện tại chưa có preflight thật, nên chưa đủ điều kiện xin duyệt thi hành hoặc áp dụng.

## 6. Postflight và freeze

Chạy verification/post-migration.sql chỉ đọc: đủ 41 bảng ứng dụng, cột mới, index/constraint, RLS/quyền, trigger INVOKER và lịch chung khớp dữ liệu. So counts/UUID của tất cả bản ghi cũ với preflight; kiểm tra FK, seed và demo accounts. Review lại metadata nếu có bất kỳ khác biệt ngoài kế hoạch.

Sau khi đúng gói đã duyệt được áp dụng và postflight đạt:

```powershell
php src/backend/bin/db-finalize.php --env=base --verify-and-freeze --approved-review-sha256=<SHA256-goi-da-duyet>
```

Lệnh chỉ đọc Main, kiểm tra history/version/source hash/index/constraint/postflight và ghi freeze.json cục bộ. Freeze ghi version, source SHA-256, identity SHA-256, deployed metadata SHA-256 và hash gói duyệt. Không giả lập fingerprint triển khai bằng hash nguồn.

Sau freeze, seed tham chiếu là thao tác dữ liệu bình thường đã được cho phép:

```powershell
php src/backend/bin/seed.php --env=base
php src/backend/bin/seed.php --env=base --apply
```

Preview không ghi. --apply lấy trực tiếp catalog v2, kiểm tra 34 bản ghi rồi transaction/upsert; nếu upstream lỗi thì giữ catalog cũ. Không dùng snapshot chưa xác minh, không tạo admin demo hoặc sửa tài khoản hiện hữu.

## 7. Kiểm thử Main và tiếp tục dự án

Unit không kết nối DB. Trước integration/HTTP E2E ghi, xác minh Main + freeze; mọi fixture có UUID/mã ngẫu nhiên, dữ liệu trong transaction rollback khi cùng connection. Rate limit có namespace TEST_RUN_ID riêng để không tăng bucket của người dùng. Test nhiều HTTP connection chỉ dọn user/delivery/audit/bucket của chính lần chạy; lỗi cleanup phải báo FAIL, không dọn rộng.

```powershell
cd src/backend
php vendor/bin/phpunit --testsuite unit --no-coverage
$env:RUN_MAIN_INTEGRATION='1'
php vendor/bin/phpunit --testsuite integration --no-coverage
cd ../..
php src/frontend/tests/accounts.php
Remove-Item Env:RUN_MAIN_INTEGRATION
```

Không chạy seed toàn cục, DDL/fresh-schema equivalence hoặc reset trong test. Kiểm chứng migration/fresh schema trên Main bằng tạo/drop schema bị loại khỏi workflow; giới hạn này phải ghi trong báo cáo. Skipped/fail không được tính PASS. Concurrency phải dùng bản ghi tổng hợp riêng và lock/statement timeout ngắn; không thay phiên/trạng thái tài khoản thật để thử.

Khi schema đã freeze và toàn CIN-013–019 đạt bằng chứng bắt buộc, tự tiếp CIN-020–027, không đợi thêm chỉ thị chuyển phase. Không triển khai Phase 04. Dừng tại cổng Phase 03.

## 8. Phục hồi

Nếu guard/DDL/check thất bại trước COMMIT: rollback toàn gói, không sửa history bằng tay. Sau COMMIT: dừng ghi khi cần, đọc lại lỗi/metadata, ưu tiên forward fix **có phê duyệt mới**; không xóa cột/bảng để “rollback nhanh”. Khôi phục backup lên Main là thao tác ảnh hưởng dữ liệu mới, cần xác nhận điểm khôi phục và phê duyệt riêng; không tự reset hoặc restore đè.

Nếu chỉ sync catalog lỗi, transaction rollback dữ liệu, schema giữ nguyên; sửa nguồn/mạng rồi chạy lại thao tác dữ liệu hợp lệ. Nếu freeze fingerprint lệch, dừng tests/business continuation để điều tra; không tự nới check hoặc tự migrate.
