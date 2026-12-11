# BÁO CÁO PHASE 00 — Khảo sát và chốt thiết kế

| Thông tin | Nội dung |
|---|---|
| Phase | 00 — Khảo sát và chốt thiết kế (P1) |
| Nhiệm vụ | CIN-001 … CIN-005 |
| Ngày thực hiện | 11/12/2026 |
| Người thực hiện | Agent triển khai |
| Trạng thái cổng | **Đạt điều kiện kỹ thuật — chờ người dùng duyệt để chuyển Phase 01** |
| Mã nghiệp vụ | Không viết mã nghiệp vụ trong phase này |

## 1. Mục tiêu phase

1. Xác lập hiện trạng repository, môi trường và tài liệu, không ghi đè công việc có sẵn.
2. Chốt (hoặc đánh dấu rõ) các quyết định kỹ thuật còn mở.
3. Thiết kế use case, luồng đặt vé, ERD và trạng thái.
4. Chuẩn hóa hợp đồng API `/api/v1`, quyền, lỗi, phân trang; thống nhất các điểm mâu thuẫn.
5. Chốt kế hoạch kiểm thử, dữ liệu giả lập, tiêu chí nghiệm thu và cấu trúc repo.

## 2. Biên bản hiện trạng (CIN-001)

### 2.1. Trước khi thực hiện

| Hạng mục | Hiện trạng |
|---|---|
| Thư mục gốc | `D:\.system\documents\School\PT WD Hướng dịch vụ\Báo cáo kết thúc môn` |
| Nội dung | Chỉ có thư mục `docs/` gồm 5 tệp Markdown; không có mã nguồn, cấu hình, migration hay test |
| Git | Có `git` 2.54 nhưng **thư mục không phải Git repository**; không có `.gitignore`, không có lịch sử commit |
| Tài liệu yêu cầu | `SYSTEM-OVERVIEW.md`, `DAC-TA-CHUC-NANG-HE-THONG-DAT-VE-XEM-PHIM.md`, `ROADMAP.md`, `CHECKLIST.md` |
| Tài liệu tham khảo thêm | `BAO-CAO-SO-BO-CHUONG-1-2-HE-THONG-DAT-VE-XEM-PHIM.md` (bản thảo chương 1–2, không phải nguồn yêu cầu chính thức) |
| Mã nguồn | Không có; không thể "đối chiếu mã nguồn với checklist" vì chưa từng được khởi tạo |
| Dữ liệu/CSDL | Không có Supabase project, không có PostgreSQL local đang chạy, không có `psql` |

Kết luận: dự án **chưa được khởi tạo**. Toàn bộ 68 nhiệm vụ đều ở trạng thái TODO là đúng; không có công việc sẵn có bị ghi đè.

### 2.2. Môi trường phát triển

| Thành phần | Kết quả kiểm tra | Ảnh hưởng |
|---|---|---|
| PHP | 8.2.12 (ZTS, XAMPP `E:\app\xampp\php\php.exe`) | Đủ cho PHP thuần, `password_hash`, PDO |
| Extension PHP | `curl`, `json`, `mbstring`, `openssl`, `PDO`, `pdo_pgsql`, `pgsql` có mặt; không thấy `intl` | Không cần `intl` cho P1 |
| Composer | 2.11.2 | Dùng được cho PHPUnit dev |
| Node.js | v26.13.1 | Dùng cho script kiểm thử đồng thời và lint OpenAPI |
| Docker | CLI 29.10.1, **daemon không chạy** (`docker ps` lỗi pipe) | Chưa chạy được PostgreSQL container → blocker O-02 |
| PostgreSQL client | Không có `psql` | Dùng migration runner PHP thay thế (D-17) |
| Supabase | Không có thông tin dự án/credential | Blocker O-01 cho CIN-009 |
| Hệ điều hành | Windows, PowerShell | Script vận hành viết theo PowerShell nhưng logic chính đặt trong PHP/Node để chạy được trên Render/Linux |

### 2.3. Điểm không thống nhất giữa tài liệu

| Điểm | Tài liệu A | Tài liệu B | Cách xử lý |
|---|---|---|---|
| Tin tức | SYSTEM-OVERVIEW dùng `/articles` | Đặc tả dùng `/news` (FR-18) | Chốt `/news` (D-15), ghi ở API contract |
| Phòng chiếu | SYSTEM-OVERVIEW dùng `rooms` | Đặc tả và mô hình dùng `Auditorium` | Chốt bảng `auditoriums` (D-15) |
| Vai trò | Mô hình khái niệm có `Role`, `UserRole` | Đặc tả chỉ cần 3 vai trò cố định | Dùng cột `users.role` (D-14, PROPOSED) — đơn giản hơn, đáp ứng FR-13/36 |
| Xác thực | SYSTEM-OVERVIEW ghi "chưa chốt" | Đặc tả cho phép Bearer token hoặc phiên tương đương | Đề xuất Bearer token mờ (D-04, PROPOSED) |
| Framework | SYSTEM-OVERVIEW ghi "chưa chốt" | User prompt chốt PHP; roadmap nói "framework/PHP version chưa chốt" | Chốt PHP 8.2 thuần (D-01) theo yêu cầu user |
| Hosting website | "chưa chốt" | Chỉ chốt API trên Render | Giữ OPEN O-04; không chặn P1 local |
| Thanh toán | Đề xuất mô phỏng | Đặc tả P1 mô phỏng, P3 thật | Chốt driver mô phỏng (D-11, PROPOSED) |
| Email | Chưa có provider | P1 cần gửi xác minh và vé | Kiến trúc driver log/SMTP; provider OPEN O-03 |
| `docs/` | Cấu trúc yêu cầu đặt dưới `src/docs/` | Hiện tại ở gốc repo | Đã chuyển toàn bộ 5 tệp vào `src/docs/`, không đổi nội dung |

## 3. Kết quả từng nhiệm vụ

### CIN-001 — Khảo sát hiện trạng

- **Trạng thái:** DONE.
- **Kết quả:** Biên bản mục 2; xác nhận repo trống mã nguồn, không có Git; thống kê môi trường; phát hiện 9 điểm cần thống nhất (8 nội dung + vị trí thư mục `docs/`).
- **Bằng chứng:** `Get-ChildItem`, `php -v`, `php -m`, `docker ps`, `psql --version` (âm), danh sách tệp trước khi chuyển.

### CIN-002 — Chốt quyết định kỹ thuật

- **Trạng thái:** DONE.
- **Kết quả:** 22 quyết định D-01…D-22, trong đó 13 DECIDED, 7 PROPOSED, 2 quyết định có phần OPEN (D-12 nhà cung cấp email, D-20 hosting website); 7 mục mở/blocker O-01…O-07.
- **Tệp:** `src/docs/decisions/DECISION-LOG.md`.
- **Lưu ý:** các mục PROPOSED cần người dùng xác nhận trước Phase 01; không mục nào bị coi là yêu cầu chính thức khi chưa duyệt.

### CIN-003 — Use case, activity, ERD, trạng thái

- **Trạng thái:** DONE.
- **Kết quả:**
  - 34 use case (UC-01…UC-34), ánh xạ FR-01…FR-40, phân P1/P2/P3; sơ đồ use case.
  - Luồng chi tiết cho đặt vé, giữ ghế, tạo đơn, thanh toán, vé/email, hồ sơ, quản trị đơn.
  - Activity diagram có swimlane Khách/Website/API/CSDL/Email.
  - ERD P1 24 bảng (21 thực thể trong ERD, 3 bảng token/hạ tầng), cột và ràng buộc chính, exclusion constraint chống trùng lịch, unique chống bán trùng ghế.
  - State machine cho suất, ghế, đơn, thanh toán, vé; bất biến dữ liệu.
  - Thiết kế chống tranh chấp và dọn lượt giữ hết hạn.
- **Tệp:** `src/docs/design/USE-CASES.md`, `src/docs/design/DATA-MODEL.md`.

### CIN-004 — Hợp đồng API

- **Trạng thái:** DONE.
- **Kết quả:**
  - Quy ước base path, JSON, thời gian, tiền, khuôn phản hồi, mã lỗi, phân trang, bảo mật.
  - Ma trận quyền 4 vai trò.
  - 50 path P1 (public, auth, account, booking, admin) và payload quan trọng.
  - Bảng ánh xạ đủ FR-01…FR-40 sang endpoint và phase.
  - 8 điểm hợp đồng chưa chốt (G-01…G-08) được ghi rõ thay vì tự quyết.
  - OpenAPI 3.0.3 với 50 path, schema dùng chung, `Idempotency-Key`.
- **Tệp:** `src/docs/api/API-CONTRACT.md`, `src/docs/api/openapi.yaml`.
- **Kiểm chứng:** parse YAML OK; Redocly lint 0 error (chi tiết mục 8).

### CIN-005 — Kế hoạch kiểm thử, dữ liệu, cấu trúc repo

- **Trạng thái:** DONE.
- **Kết quả:**
  - 9 tầng/loại kiểm thử, công cụ và điều kiện chạy.
  - Ma trận AC-01…AC-12 → phase và cấp kiểm thử.
  - 34 ca kiểm thử trọng yếu P1 (TC-AUTH/CAT/SEAT/BOOK/PAY/TICKET/MAIL/ADM).
  - Thiết kế kiểm thử đồng thời 2 tài khoản/1 ghế và thanh toán lặp.
  - Kế hoạch seed: 3 tỉnh, 3 rạp, 6 phòng, 6 phim, 7 ngày suất, 4 tài khoản.
  - Cấu trúc repo được duyệt, đã tạo thư mục thực tế kèm `.gitkeep`.
- **Tệp:** `src/docs/design/TEST-PLAN.md`; cấu trúc `src/**`.

## 4. Tệp đã tạo và thay đổi

| Tệp/Thư mục | Loại | Ghi chú |
|---|---|---|
| `src/docs/SYSTEM-OVERVIEW.md`, `DAC-TA-CHUC-NANG…`, `ROADMAP.md`, `CHECKLIST.md`, `BAO-CAO-SO-BO…` | Di chuyển | Từ `docs/` sang `src/docs/`; nội dung không đổi |
| `src/docs/decisions/DECISION-LOG.md` | Tạo | CIN-002 |
| `src/docs/design/USE-CASES.md` | Tạo | CIN-003 |
| `src/docs/design/DATA-MODEL.md` | Tạo | CIN-003 |
| `src/docs/design/TEST-PLAN.md` | Tạo | CIN-005 |
| `src/docs/api/API-CONTRACT.md` | Tạo | CIN-004 |
| `src/docs/api/openapi.yaml` | Tạo | CIN-004 |
| `src/docs/reports/REPORT-PHASE-00.md` | Tạo | Báo cáo này |
| `src/backend/{config,public,routes,controllers,services,repositories,middleware,tests}` | Tạo thư mục | Khung Phase 01 |
| `src/frontend/{public,pages,components,layouts,assets,tests}` | Tạo thư mục | Khung Phase 01 |
| `src/database/{migrations,seeds}` | Tạo thư mục | Khung Phase 01 |
| `src/bugs/`, `src/logs/` | Tạo thư mục | Lưu lỗi và log local |
| `src/docs/{guides,reports,decisions,design,api}` | Tạo thư mục | Tài liệu dự án |

Không xóa nội dung tài liệu nào. Không có mã nghiệp vụ, migration hay cấu hình bí mật được tạo.

## 5. Quyết định kỹ thuật

Xem đầy đủ `src/docs/decisions/DECISION-LOG.md`. Các quyết định ảnh hưởng trực tiếp Phase 01:

| ID | Quyết định | Trạng thái |
|---|---|---|
| D-01 | PHP 8.2 thuần, không framework | DECIDED |
| D-06 | PDO_PGSQL + `sslmode=require`, cổng 5432 | PROPOSED |
| D-07 | UUID + mã đơn/vé ngắn | DECIDED |
| D-13 | `screening_seats` là nguồn duy nhất, UPDATE có điều kiện | DECIDED |
| D-14 | `users.role` thay cho bảng Role/UserRole | PROPOSED |
| D-17 | Migration runner PHP, forward-only | DECIDED |
| D-19 | PHP built-in server cho local | DECIDED |

## 6. Thay đổi CSDL

Không có. Chưa tạo database, chưa chạy migration. Thiết kế logic ở `DATA-MODEL.md`; migration thực tế thuộc CIN-008.

## 7. Thay đổi API

Chưa có API chạy. Đã có hợp đồng phiên bản 0.1.0 (50 path) làm cơ sở cho Phase 02–04; endpoint chưa được triển khai nên không có kết quả gọi thật.

## 8. Kiểm thử và kết quả

| Lệnh | Kết quả | Ghi chú |
|---|---|---|
| `python -c "yaml.safe_load(...)"` trên `openapi.yaml` | Thành công; OpenAPI 3.0.3; 50 path | Xác nhận cú pháp YAML |
| `npx @redocly/cli@1 lint src/docs/api/openapi.yaml` | **0 error**, 82 warning | Chủ yếu là thiếu `operationId`; ngoài ra tag chưa có mô tả, 4 operation chưa khai 4xx, thiếu license và server placeholder. Không chặn hợp đồng. |
| Kiểm tra cấu trúc thư mục | 24 thư mục đúng kế hoạch | Có `.gitkeep` |
| `php -l` | Không áp dụng | Chưa có tệp PHP |

Lỗi phát hiện và đã sửa trong quá trình kiểm tra:

- **BUG-P00-01:** 3 giá trị ví dụ trong flow mapping của YAML chứa dấu phẩy không đặt trong ngoặc kép, khiến Redocly hiểu thành thuộc tính lạ (`struct` error). Đã bọc ngoặc kép; lint còn 0 error.
- **BUG-P00-02:** OpenAPI khai báo nhầm `POST /movies` cho quản trị, trùng chức năng với `/admin/movies` và mở ghi công khai trên path công khai. Đã xóa operation sai.
- **BUG-P00-03:** Quan hệ ERD `CINEMA_POLICY` và `TICKET` sai bản số (bắt buộc ≥1 trong khi thực tế có thể 0). Đã sửa thành `||--o{`.

Các warning Redocly không chặn và được giữ có chủ ý: `operationId` sẽ hữu ích khi sinh client, nhưng chưa có client tự sinh trong phạm vi đồ án; bổ sung khi endpoint được chốt ở Phase 03–04 nếu cần.

## 9. Cân nhắc bảo mật

- Chưa có bí mật nào trong repo; chưa tạo `.env`. `.env.example` thuộc CIN-006.
- Hợp đồng API đã quy định: bearer token lưu hash, không trả `password_hash`, kiểm tra sở hữu ở server, che giấu tài nguyên người khác bằng `404`, không tin giá/trạng thái thanh toán từ client, giới hạn tần suất, không log token/mật khẩu.
- Rủi ro cần theo dõi: (1) token trong bộ nhớ website PHP session cần cấu hình cookie an toàn ở Phase 02; (2) lệnh sweep hết hạn có thể tạo race với thanh toán nếu không khóa hàng — đã ghi yêu cầu khóa lại trước khi chuyển `SOLD`; (3) không có Git nên không có khả năng truy vết thay đổi cho tới khi CIN-006 khởi tạo repo.

## 10. Tiến độ checklist

| Chỉ số | Trước | Sau |
|---|---|---|
| DONE | 0 | **5** |
| TODO | 68 | 63 |
| IN_PROGRESS | 0 | 0 |
| BLOCKED | 0 | 0 |
| DEFERRED | 0 | 0 |
| Tiến độ | 0% | **7,4%** |

## 11. Kết luận nghiệm thu

- CIN-001…CIN-005 đã có sản phẩm cụ thể, kiểm chứng được, đúng phạm vi "chưa viết mã nghiệp vụ".
- Điều kiện cổng Phase 00 (tài liệu thiết kế và quyết định kỹ thuật) **đã đạt về mặt kỹ thuật**.
- Cổng **chưa được mở chính thức**: cần người dùng duyệt các quyết định PROPOSED và xác nhận chuyển Phase 01. Không có mã nghiệp vụ nào được viết trước khi duyệt.

## 12. Khuyến nghị bước tiếp theo

1. Người dùng duyệt hoặc sửa: D-04 (token), D-06 (kết nối Supabase), D-10 (10 phút/8 ghế), D-11 (thanh toán mô phỏng), D-14 (một cột role), D-18 (PHPUnit), D-21 (poster URL).
2. Cung cấp O-01 (Supabase) và gỡ O-02 (bật Docker Desktop hoặc cấp Supabase dev) trước CIN-008/CIN-009.
3. Sau khi duyệt: bắt đầu Phase 01, CIN-006 → CIN-012, dừng ở cổng Phase 01.
