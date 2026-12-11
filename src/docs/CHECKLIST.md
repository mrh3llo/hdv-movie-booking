# CHECKLIST — Hệ thống đặt vé xem phim

> Theo dõi tiến độ thực tế, cập nhật sau mỗi nhiệm vụ. Bằng chứng chi tiết nằm trong báo cáo từng phase.

> Quyết định cuối 12/12/2026: chỉ Supabase Main, không database Test/local PostgreSQL/Docker Desktop bắt buộc. Database gate chưa đạt, schema chưa freeze; Gmail đã cấu hình đủ nhưng kết nối Google lỗi. Xem REPORT-DATABASE-FINALIZATION.md và REPORT-PHASE-02-RECOVERY.md. Các kết quả Phase 00/01/02 cũ bên dưới là lịch sử, không chứng minh môi trường hiện tại.

## 1. Tiến độ

- Tổng nhiệm vụ: 68
- DONE: 12 | IN_PROGRESS: 24 | BLOCKED: 12 | DEFERRED: 20
- TODO: 0 | Tiến độ DONE/tổng: 17,6%
- Phase hiện tại: 02 BLOCKED tại cổng nghiệm thu; Phase 00 và 01 đã được người dùng nghiệm thu ngày 11/12/2026

Sau schema được duyệt/áp dụng/xác minh/freeze và 7 task Phase 02 đạt, tiếp Phase 03 rồi dừng tại cổng MVP. Phase 07–09 được đánh DEFERRED. Hiện giữ DONE 12/BLOCKED 7/DEFERRED 20/TODO 29.

Trạng thái: TODO, IN_PROGRESS, BLOCKED, DONE, DEFERRED (chỉ khi người dùng duyệt hoãn). Checkbox `[x]` chỉ cho DONE; DEFERRED không tính là hoàn thành. Cập nhật tổng và phase sau mỗi thay đổi. Bằng chứng để trống trước khi thực hiện.

## 2. Nhiệm vụ theo phase

### Phase 00 — Khảo sát và chốt thiết kế (P1)

**Tiến độ:** 5/5 DONE. **Cổng:** ĐÃ NGHIỆM THU ngày 11/12/2026; các quyết định PROPOSED đã được duyệt (D-04, D-06, D-10, D-11, D-14, D-18, D-21; xem DECISION-LOG mục 4); chuyển Phase 01.

- [x] **CIN-001 — DONE:** Kiểm tra repository, tài liệu, môi trường và hiện trạng; lập baseline, không ghi đè công việc có sẵn
  - Nghiệm thu: Biên bản hiện trạng và danh sách tài liệu.
  - Bằng chứng / blocker: `src/docs/reports/REPORT-PHASE-00.md` mục 2; repo chỉ có 5 tệp tài liệu, không có Git, không có mã nguồn; PHP 8.2.12 + pdo_pgsql; Docker daemon tắt; không có psql/Supabase.
- [x] **CIN-002 — DONE:** Chốt PHP/framework, phiên bản, hosting website, xác thực, email, kết nối Supabase, chính sách giữ ghế/giá và phạm vi P1–P3
  - Nghiệm thu: Decision log; các quyết định chưa duyệt được đánh dấu.
  - Bằng chứng / blocker: `src/docs/decisions/DECISION-LOG.md` (D-01…D-22; các mục PROPOSED đã được duyệt ngày 11/12/2026; O-01…O-07).
- [x] **CIN-003 — DONE:** Thiết kế Use Case, activity đặt vé, ERD và trạng thái đơn/ghế/thanh toán/vé
  - Nghiệm thu: Sơ đồ Mermaid và quy tắc nghiệp vụ.
  - Bằng chứng / blocker: `src/docs/design/USE-CASES.md` (34 UC, activity có swimlane), `src/docs/design/DATA-MODEL.md` (ERD 24 bảng, state machine, chống tranh chấp).
- [x] **CIN-004 — DONE:** Chuẩn hóa hợp đồng API /api/v1, quyền, lỗi, phân trang; thống nhất /news và tên phòng rooms/auditoriums
  - Nghiệm thu: OpenAPI bản đầu và bảng ánh xạ FR.
  - Bằng chứng / blocker: `src/docs/api/API-CONTRACT.md` (ma trận quyền, FR-01…FR-40), `src/docs/api/openapi.yaml` (50 path). Redocly lint 0 error; parse YAML OK.
- [x] **CIN-005 — DONE:** Xác định kế hoạch kiểm thử, dữ liệu giả lập, tiêu chí nghiệm thu và cấu trúc repo
  - Nghiệm thu: Test plan và cấu trúc được duyệt.
  - Bằng chứng / blocker: `src/docs/design/TEST-PLAN.md` (ma trận AC-01…12, 34 ca P1, thiết kế test đồng thời, seed); cấu trúc `src/**` đã tạo. Blocker tiềm ẩn O-02 cho CIN-008.

**Điều kiện qua phase:** Tài liệu thiết kế và quyết định kỹ thuật được duyệt; chưa viết mã nghiệp vụ. → ĐÃ ĐẠT và được nghiệm thu ngày 11/12/2026.

### Phase 01 — Nền tảng dự án và CSDL (P1)

**Tiến độ:** 7/7 DONE. **Cổng:** ĐÃ ĐƯỢC NGƯỜI DÙNG NGHIỆM THU ngày 11/12/2026; Phase 02 được phép thực hiện.

- [x] **CIN-006 — DONE:** Khởi tạo cấu trúc frontend/backend, cấu hình môi trường tách secrets bằng `.env`/`.env.example`, bảo vệ Git/Docker theo quyết định bổ sung Phase 02
  - Nghiệm thu: Khởi động local theo README; không có bí mật trong repo.
  - Bằng chứng / blocker: `README.md`, `src/docs/guides/LOCAL-SETUP.md`; `src/backend/config/Env.php`; `.env.example` chỉ có tên biến; smoke website xác nhận HTML/asset không lộ DB host, mật khẩu hay JWT. Credential thật chỉ nằm trong `.env` (theo yêu cầu) và một tệp `client_secret_*.json` do người dùng cung cấp — đã ghi cảnh báo không deploy/chia sẻ; xem `REPORT-PHASE-01.md` mục 8.
- [x] **CIN-007 — DONE:** Thiết lập PHP API router, JSON, lỗi, middleware, health endpoint và logging
  - Nghiệm thu: Smoke test HTTP và lỗi chuẩn.
  - Bằng chứng / blocker: `php bin/smoke.php` → 6/6 PASS (`/health`, `/api/v1`, 404, 405 + Allow, chuẩn hóa `/`, không lộ stack trace); `src/backend/tests/Unit/RouterTest.php`, `ResponseTest.php`, `RequestTest.php`, `LoggerRedactionTest.php`.
- [x] **CIN-008 — DONE:** Viết migration PostgreSQL, khóa ngoại, unique, check, index; chuẩn hóa thời gian và tiền VND
  - Nghiệm thu: Migration trên DB thử nghiệm; kiểm tra ràng buộc.
  - Bằng chứng / blocker: `001_initial_schema.sql` (24 bảng) áp dụng trên `cinema_dev` + `cinema_test`; `src/backend/tests/Integration/SchemaTest.php` và `SchemaConstraintsTest.php` → 14 test PASS, gồm unique `lower(email)`, exclusion `screenings_no_overlap`, CHECK `HELD`, unique `(screening_id, seat_id)`.
- [x] **CIN-009 — DONE:** Kết nối Supabase qua PDO_PGSQL nếu được duyệt, TLS và pooler phù hợp; kiểm tra quyền tối thiểu
  - Nghiệm thu: Kết nối test; không lộ chuỗi kết nối.
  - Bằng chứng / blocker: `php bin/db-check.php --env=base` → kết nối OK, `SSL thực tế: có`, PostgreSQL 17.12, host được che. Đã kiểm tra quyền: role `postgres` rộng hơn tối thiểu → theo dõi O-08; host trực tiếp là IPv6 → cần session pooler khi deploy (O-09). **Chưa** migrate/seed Supabase.
- [x] **CIN-010 — DONE:** Tạo seed giả lập có thể chạy lại; tài khoản thử nghiệm và danh mục nền
  - Nghiệm thu: Seed idempotent, không dùng dữ liệu cá nhân thật.
  - Bằng chứng / blocker: `php bin/seed.php --env=local` và `--env=test` → 3 tỉnh, 3 rạp, 6 phòng, 576 ghế, 3 loại ghế, 6 thể loại, 6 phim, 126 suất, 12.096 ghế-suất, 4 tài khoản, 4 quy định; chạy lại không đổi số lượng. `DemoSeederTest.php` xác nhận idempotent và mật khẩu demo.
- [x] **CIN-011 — DONE:** Khởi tạo website PHP, Bootstrap 3, HTML/CSS/JS; API client phía server và xử lý lỗi
  - Nghiệm thu: Website đọc health API, không kết nối DB trực tiếp.
  - Bằng chứng / blocker: `php src/frontend/tests/smoke.php` → 11/11 PASS; trang chủ hiển thị trạng thái API/DB thật; proxy `api.php` chỉ cho phép `health`/`api/v1`; không có mã kết nối PostgreSQL trong `src/frontend`.
- [x] **CIN-012 — DONE:** Thiết lập test runner, quy trình migration/rollback và hướng dẫn local
  - Nghiệm thu: Smoke test và kiểm tra cấu hình đạt.
  - Bằng chứng / blocker: `phpunit.xml`; unit 18 test/42 assertion + integration 14 test/45 assertion đều PASS; `src/docs/guides/LOCAL-SETUP.md`, `SUPABASE-SETUP.md`, `GMAIL-OAUTH.md`, `MIGRATION-ROLLBACK.md`; `src/docs/reports/REPORT-PHASE-01.md`.

**Điều kiện qua phase:** API health chạy local, migration và seed chạy trên CSDL thử nghiệm, website gọi API thành công. → ĐẠT trên môi trường local ngày 11/12/2026.

### Phase 02 — Tài khoản và phân quyền (P1)

**Tiến độ:** 0/7 DONE. **Cổng:** BLOCKED; mã và test đã bổ sung, PostgreSQL/E2E đầy đủ và email thật chưa kiểm chứng.

 Đăng ký và xác minh email; băm mật khẩu, chống trùng email (FR-09)
  - Nghiệm thu: Test token hết hạn/dùng lại, tài khoản Phổ thông.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-014 — BLOCKED:** Đăng nhập/đăng xuất và quản lý phiên/token (FR-10)
  - Nghiệm thu: Test hết hạn, thu hồi, giới hạn đăng nhập.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-015 — BLOCKED:** Khôi phục mật khẩu qua email (FR-11 phần email)
  - Nghiệm thu: Test phản hồi không tiết lộ tài khoản, token một lần.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-016 — BLOCKED:** Hồ sơ, đổi mật khẩu/email và xác minh lại (FR-12)
  - Nghiệm thu: Test quyền sở hữu, dữ liệu hợp lệ.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-017 — BLOCKED:** RBAC khách/nhân viên/quản trị và giới hạn phạm vi (FR-13)
  - Nghiệm thu: Test 401/403 và truy cập chéo.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-018 — BLOCKED:** Quản trị người dùng, khóa/mở và cấp quyền (FR-36)
  - Nghiệm thu: Test quyền cấp quyền và nhật ký.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.
- [ ] **CIN-019 — BLOCKED:** Dựng giao diện tài khoản và quản trị người dùng, tích hợp email thử nghiệm
  - Nghiệm thu: E2E đăng ký–xác minh–đăng nhập–khôi phục.
  - Bằng chứng / blocker: `reports/REPORT-PHASE-02-RECOVERY.md`; mã và kiểm thử an toàn Main đã rà soát. Schema chưa được duyệt/áp dụng/freeze, Main lỗi DNS; Gmail cấu hình đủ nhưng cURL 7. Chưa có integration/E2E/Gmail thật đạt, không đánh DONE.

**Điều kiện qua phase:** Đăng ký, xác minh, đăng nhập, hồ sơ, khôi phục email và kiểm tra quyền đạt AC-02, AC-07 phần tài khoản.

### Phase 03 — Danh mục phim, rạp và quản trị lịch chiếu (P1)

**Tiến độ:** 0/8 DONE. **Cổng:** có API/quản trị và trang nền; seed/integration Main đạt, còn thiếu E2E CRUD hoành tráng.

- [ ] **CIN-020 — IN_PROGRESS:** CRUD phim/thể loại, trạng thái công bố (FR-31)
  - Nghiệm thu: Test dữ liệu và quyền quản trị.
  - Bằng chứng / blocker: —
- [ ] **CIN-021 — IN_PROGRESS:** CRUD tỉnh/rạp/phòng/ghế/loại ghế (FR-32)
  - Nghiệm thu: Test quan hệ, không phá lịch sử; dùng catalog v2 đã đồng bộ, bảo toàn UUID/external_code và metadata authoritative.
  - Bằng chứng / blocker: —
- [ ] **CIN-022 — IN_PROGRESS:** CRUD suất chiếu và chống trùng lịch kể cả dọn phòng (FR-33)
  - Nghiệm thu: Test xung đột đồng thời, không sửa suất đã bán.
  - Bằng chứng / blocker: —
- [ ] **CIN-023 — IN_PROGRESS:** Cấu hình giá và giá theo loại ghế/suất (FR-34)
  - Nghiệm thu: Test giá hợp lệ, lưu lịch sử.
  - Bằng chứng / blocker: —
- [ ] **CIN-024 — IN_PROGRESS:** API phim đang/sắp chiếu, chi tiết, tìm kiếm/lọc (FR-01–04)
  - Nghiệm thu: Test lọc và trạng thái mở bán.
  - Bằng chứng / blocker: —
- [ ] **CIN-025 — IN_PROGRESS:** API rạp theo tỉnh, phim/suất theo ngày (FR-05–06)
  - Nghiệm thu: Test chỉ hiển thị dữ liệu công bố; lọc bằng catalog nội bộ v2, website không phụ thuộc request trực tiếp tới nguồn ngoài.
  - Bằng chứng / blocker: —
- [ ] **CIN-026 — IN_PROGRESS:** Quy định rạp và quản trị quy định (FR-17, FR-39 phần P1)
  - Nghiệm thu: Test xuất bản/ẩn.
  - Bằng chứng / blocker: —
- [ ] **CIN-027 — IN_PROGRESS:** Giao diện khách và quản trị cho toàn bộ danh mục trên
  - Nghiệm thu: E2E tạo phim/rạp/suất rồi khách tra cứu.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Có dữ liệu thật từ API, lịch chiếu hợp lệ và hai đường vào đặt vé; đạt AC-01, AC-08, AC-10.

### Phase 04 — Nghiệp vụ đặt vé, thanh toán và phát hành vé (P1)

**Tiến độ:** 0/8 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-028 — IN_PROGRESS:** Khởi tạo đặt vé từ phim/rạp và sơ đồ ghế theo suất (FR-21–22)
  - Nghiệm thu: Test suất đóng bán và trạng thái ghế.
  - Bằng chứng / blocker: —
- [ ] **CIN-029 — IN_PROGRESS:** Giữ/giải phóng ghế nguyên tử, hết hạn, khóa hoặc ràng buộc chống tranh chấp (FR-22)
  - Nghiệm thu: Hai tài khoản đồng thời: đúng một thắng; không giữ một phần.
  - Bằng chứng / blocker: —
- [ ] **CIN-030 — IN_PROGRESS:** Tạo đơn từ lượt giữ, kiểm tra chủ sở hữu, chốt giá và liên hệ (FR-23)
  - Nghiệm thu: Test sửa giá client, giữ hết hạn, gọi lặp.
  - Bằng chứng / blocker: —
- [ ] **CIN-031 — IN_PROGRESS:** Thanh toán mô phỏng phía server và idempotency (FR-24 P1)
  - Nghiệm thu: Test thành công/thất bại/chờ/lặp, không dùng thẻ thật.
  - Bằng chứng / blocker: —
- [ ] **CIN-032 — IN_PROGRESS:** Xử lý hết hạn, đối soát và kết quả đến muộn
  - Nghiệm thu: Test không giải phóng khi chưa rõ thanh toán; không bán trùng.
  - Bằng chứng / blocker: —
- [ ] **CIN-033 — IN_PROGRESS:** Phát hành mã vé duy nhất mỗi ghế và lưu lịch sử (FR-25–26)
  - Nghiệm thu: Test đúng số vé, rollback khi lỗi, truy cập chéo.
  - Bằng chứng / blocker: —
- [ ] **CIN-034 — IN_PROGRESS:** Gửi email vé sau commit, ghi trạng thái và retry nội bộ (FR-25)
  - Nghiệm thu: Test email lỗi không mất vé hoặc tạo vé trùng.
  - Bằng chứng / blocker: —
- [ ] **CIN-035 — IN_PROGRESS:** API quản trị tra cứu đơn/vé và nhật ký sai lệch (FR-35)
  - Nghiệm thu: Test không sửa tùy ý kết quả thanh toán.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Đạt AC-03–06, AC-09, AC-11 bằng kiểm thử API/DB; không bán trùng ghế.

### Phase 05 — Tích hợp website và nghiệm thu MVP local (P1)

**Tiến độ:** 0/7 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-036 — IN_PROGRESS:** Trang chọn suất, ghế, đồng hồ giữ và xử lý 409 (FR-21–22)
  - Nghiệm thu: Test hết hạn, ghế bị giữ và refresh.
  - Bằng chứng / blocker: —
- [ ] **CIN-037 — IN_PROGRESS:** Trang xác nhận đơn, thanh toán mô phỏng và trạng thái chờ (FR-23–24)
  - Nghiệm thu: E2E không tạo đơn trùng khi bấm lại.
  - Bằng chứng / blocker: —
- [ ] **CIN-038 — IN_PROGRESS:** Trang vé điện tử, lịch sử và chi tiết đơn (FR-25–26)
  - Nghiệm thu: E2E email và vé trong tài khoản.
  - Bằng chứng / blocker: —
- [ ] **CIN-039 — IN_PROGRESS:** Trang quản trị đơn/vé (FR-35), hoàn thiện điều hướng và phân quyền giao diện
  - Nghiệm thu: Kiểm thử vai trò và trạng thái lỗi.
  - Bằng chứng / blocker: —
- [ ] **CIN-040 — IN_PROGRESS:** Rà soát responsive Bootstrap 3, khả năng dùng bàn phím, nhãn ghế, loading/empty/error
  - Nghiệm thu: Kiểm thử desktop/mobile.
  - Bằng chứng / blocker: —
- [ ] **CIN-041 — IN_PROGRESS:** Chạy hồi quy toàn bộ P1, bảo mật, đồng thời và hiệu năng theo tải đã chốt
  - Nghiệm thu: Báo cáo AC-01–11 và NFR; không bỏ qua lỗi.
  - Bằng chứng / blocker: —
- [ ] **CIN-042 — IN_PROGRESS:** Đóng mốc MVP local và cập nhật OpenAPI, README, hướng dẫn demo
  - Nghiệm thu: Biên bản nghiệm thu P1 local.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Khách và quản trị hoàn thành E2E P1 trên website; tất cả AC P1 đạt hoặc ghi blocker rõ.

### Phase 06 — Triển khai và nghiệm thu MVP (P1)

**Tiến độ:** 0/6 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-043 — IN_PROGRESS:** Chuẩn bị Docker nếu được duyệt, runtime PHP/extensions, port và health check Render
  - Nghiệm thu: Build và smoke test container.
  - Bằng chứng / blocker: —
- [ ] **CIN-044 — DONE:** Chuẩn bị Supabase môi trường đích, backup, migration được duyệt, secrets và TLS
  - Nghiệm thu: Kiểm tra migration và kết nối thực tế.
  - Bằng chứng / blocker: `db-check` PostgreSQL 17.12 qua pooler/TLS; gói 52bb... đã duyệt và áp dụng; freeze.json FROZEN; 34 tỉnh và 12.096 ghế-suất đã seed.
- [ ] **CIN-045 — BLOCKED:** Deploy API Render, cấu hình email, kiểm tra log và health
  - Nghiệm thu: URL API thực tế và smoke test; không lộ bí mật.
  - Bằng chứng / blocker: —
- [ ] **CIN-046 — BLOCKED:** Deploy website PHP lên hosting được xác nhận, cấu hình API base URL/HTTPS
  - Nghiệm thu: Website gọi API thực; không truy cập DB trực tiếp.
  - Bằng chứng / blocker: —
- [ ] **CIN-047 — BLOCKED:** Kiểm thử E2E trên môi trường đích, gồm email đến hộp thư thử nghiệm và tranh chấp ghế
  - Nghiệm thu: Bằng chứng AC P1; ghi rõ mock/sandbox/thực.
  - Bằng chứng / blocker: —
- [ ] **CIN-048 — IN_PROGRESS:** Hoàn thiện hướng dẫn vận hành, backup/restore thử nghiệm, rollback và tag MVP nếu được phép
  - Nghiệm thu: Biên bản nghiệm thu và danh sách hạn chế.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Website–Render–Supabase chạy E2E trên môi trường được cấp; có hướng dẫn rollback.

### Phase 07 — Mở rộng thành viên và ưu đãi (P2)

**Tiến độ:** 0/5 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-049 — DEFERRED:** Quản trị gói, quyền lợi, thời hạn và giá (FR-37 phần VIP)
  - Nghiệm thu: Test quyền và dữ liệu.
  - Bằng chứng / blocker: —
- [ ] **CIN-050 — DEFERRED:** Xem hạng, đăng ký/gia hạn, hết hạn VIP (FR-14–15)
  - Nghiệm thu: Test chỉ kích hoạt sau xác nhận thanh toán.
  - Bằng chứng / blocker: —
- [ ] **CIN-051 — DEFERRED:** Quản trị và công bố ưu đãi (FR-19, FR-37 phần ưu đãi)
  - Nghiệm thu: Test thời hạn và điều kiện.
  - Bằng chứng / blocker: —
- [ ] **CIN-052 — DEFERRED:** Áp mã giảm giá trong đơn và kiểm soát lượt dùng đồng thời (FR-20)
  - Nghiệm thu: Test giá server, chống vượt lượt và lặp.
  - Bằng chứng / blocker: —
- [ ] **CIN-053 — DEFERRED:** Tích hợp giao diện khách/quản trị, cập nhật API và hồi quy
  - Nghiệm thu: E2E VIP/ưu đãi và AC-12 tương ứng.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** VIP và ưu đãi chạy E2E, bảo toàn giá chốt và hồi quy P1.

### Phase 08 — Mở rộng nội dung, dịch vụ và vận hành rạp (P2)

**Tiến độ:** 0/9 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-054 — DEFERRED:** Rạp đặc biệt và 3D, liên kết trang rạp và suất hỗ trợ (FR-07–08)
  - Nghiệm thu: Test lọc công nghệ đúng.
  - Bằng chứng / blocker: —
- [ ] **CIN-055 — DEFERRED:** Tin tức và quản trị nội dung (FR-18, FR-39 phần P2)
  - Nghiệm thu: Test chỉ hiện bài công bố.
  - Bằng chứng / blocker: —
- [ ] **CIN-056 — DEFERRED:** Yêu cầu thuê rạp và lịch sử dịch vụ (FR-16, FR-27)
  - Nghiệm thu: Test chủ sở hữu và trạng thái.
  - Bằng chứng / blocker: —
- [ ] **CIN-057 — DEFERRED:** Quản trị duyệt/từ chối thuê rạp và chống xung đột với suất chiếu (FR-38)
  - Nghiệm thu: Test duyệt đồng thời, không trùng phòng.
  - Bằng chứng / blocker: —
- [ ] **CIN-058 — DEFERRED:** Gửi lại vé có giới hạn (FR-28)
  - Nghiệm thu: Test không tạo vé mới, giới hạn tần suất.
  - Bằng chứng / blocker: —
- [ ] **CIN-059 — DEFERRED:** Kiểm tra vé tại rạp một lần, quyền nhân viên theo rạp (FR-30)
  - Nghiệm thu: Test quét lặp và sai rạp.
  - Bằng chứng / blocker: —
- [ ] **CIN-060 — DEFERRED:** Thống kê doanh thu, số vé, tỷ lệ lấp đầy (FR-40)
  - Nghiệm thu: Đối chiếu dữ liệu seed và giao dịch thành công.
  - Bằng chứng / blocker: —
- [ ] **CIN-061 — DEFERRED:** Tích hợp website các chức năng P2, cập nhật OpenAPI, migration và kiểm thử hồi quy
  - Nghiệm thu: AC-12 toàn bộ P2, P1 vẫn đạt.
  - Bằng chứng / blocker: —
- [ ] **CIN-062 — DEFERRED:** Triển khai P2 theo quy trình backup/migration/deploy và nghiệm thu môi trường đích
  - Nghiệm thu: Biên bản release P2 hoặc blocker có bằng chứng.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Toàn bộ FR P2 còn lại được kiểm thử và có giao diện sử dụng.

### Phase 09 — Nâng cao có điều kiện và bàn giao cuối (P3 tùy duyệt)

**Tiến độ:** 0/6 DONE. **Cổng:** chưa nghiệm thu.

- [ ] **CIN-063 — DEFERRED:** Nếu duyệt: tích hợp thanh toán sandbox/thực, xác minh webhook, đối soát và kết quả đến muộn (FR-24 P3)
  - Nghiệm thu: Test chữ ký, replay, idempotency; giao dịch thật chỉ khi được phép.
  - Bằng chứng / blocker: —
- [ ] **CIN-064 — DEFERRED:** Nếu duyệt: khôi phục qua SMS (FR-11 P3)
  - Nghiệm thu: Test mã một lần, giới hạn và không lộ tài khoản.
  - Bằng chứng / blocker: —
- [ ] **CIN-065 — DEFERRED:** Nếu duyệt: hủy/hoàn tiền theo chính sách (FR-29)
  - Nghiệm thu: Test hoàn tiền lặp, vé/ghế nhất quán.
  - Bằng chứng / blocker: —
- [ ] **CIN-066 — DEFERRED:** Tích hợp UI, migration và hồi quy các P3 được duyệt
  - Nghiệm thu: Bằng chứng test hoặc DEFERRED được duyệt.
  - Bằng chứng / blocker: —
- [ ] **CIN-067 — DEFERRED:** Chạy nghiệm thu cuối theo phạm vi, kiểm tra bảo mật, tài liệu và triển khai bản cuối nếu cần
  - Nghiệm thu: Bảng FR/AC/NFR, kết quả thật và hạn chế.
  - Bằng chứng / blocker: —
- [ ] **CIN-068 — DEFERRED:** Bàn giao README, OpenAPI, ERD, sơ đồ luồng, hướng dẫn demo/deploy, danh sách phiên bản
  - Nghiệm thu: Tài liệu kỹ thuật cho người dùng tự viết báo cáo; không viết hộ chương báo cáo.
  - Bằng chứng / blocker: —

**Điều kiện qua phase:** Chỉ triển khai P3 được duyệt; bàn giao ghi chính xác phạm vi đã đạt.

## 3. Ma trận nghiệm thu liên phase

| Tiêu chí | Phase kiểm tra chính | Trạng thái |
|---|---|---|
| AC-01 | 03, 05, 06 | Chưa chạy |
| AC-02 | 02, 05, 06 | Chưa chạy |
| AC-03 | 04–06 | Chưa chạy |
| AC-04 | 04–06 | Chưa chạy |
| AC-05 | 04–06 | Chưa chạy |
| AC-06 | 04–06 | Chưa chạy |
| AC-07 | 02, 04–06 | Chưa chạy |
| AC-08 | 03, 05–06 | Chưa chạy |
| AC-09 | 04–06 | Chưa chạy |
| AC-10 | 03–06 | Chưa chạy |
| AC-11 | 04–06 | Chưa chạy |
| AC-12 | 07–08 | Chưa chạy |

NFR-01 bảo mật; NFR-02 nhất quán; NFR-03 riêng tư; NFR-04 khả dụng; NFR-05 hiệu năng; NFR-06 bảo trì; NFR-07 khôi phục: kiểm tra xuyên suốt, tổng hợp tại Phase 05–06 và hồi quy Phase 08–09. Không coi việc đánh dấu task là thay thế kết quả test.

## 4. Nhật ký quyết định, blocker và bàn giao

| Ngày | ID | Nội dung | Quyết định / bằng chứng |
|---|---|---|---|
| 11/12/2026 | CIN-001–005 | Hoàn thành Phase 00 | `src/docs/reports/REPORT-PHASE-00.md`; 7 quyết định PROPOSED chờ duyệt; blocker O-01 (Supabase), O-02 (PostgreSQL local) cần gỡ trước CIN-008/CIN-009 |
| 11/12/2026 | CIN-006–012 | Hoàn thành Phase 01 trên môi trường local | `src/docs/reports/REPORT-PHASE-01.md`; 32 test PHPUnit + 6 smoke API + 11 smoke website đều PASS; O-01 (kết nối Supabase read-only) và O-02 (PostgreSQL local) đã gỡ; O-08 (quyền tối thiểu), O-09 (pooler IPv6) còn mở; chưa migrate Supabase, chưa gửi email thật |
| 11/12/2026 | D-15 | Thống nhất `/news` và `auditoriums` | `src/docs/api/API-CONTRACT.md`, `src/docs/design/DATA-MODEL.md` |

Mỗi phase lập báo cáo theo ROADMAP.md. Khi bàn giao, ghi phạm vi P1/P2/P3 đã chạy, phần hoãn, test chưa chạy và lý do. Không ghi thông tin bí mật.

Bổ sung bằng chứng CIN-006 (11/12/2026): `.gitignore`, `.dockerignore`, các `.env.example`; repo đã init trước phiên, origin đúng kho được duyệt, chưa có commit. Quét ứng viên source/config/docs/seed cho giá trị secret và pattern, không in giá trị. Lịch sử GitHub chưa truy cập được; .git chỉ đọc trong phiên; chưa stage/commit/push. Không tạo task mới cho thay đổi hạ tầng. Tổng vẫn 68 task.

Bổ sung phạm vi tỉnh v2: migration 002/003, sync CLI, fixture offline và kế hoạch rollout có mã/tài liệu; chưa áp dụng lên cinema_dev/cinema_test hoặc remote vì kết nối local/remote thất bại. CIN-021 và CIN-025 giữ TODO. AC-02 và phần tài khoản AC-07 chưa đủ bằng chứng nghiệm thu; xem REPORT-PHASE-02.md.

Cập nhật 12/12/2026 thay phạm vi môi trường ở đoạn lịch sử trên: bỏ local/Test; final spec, candidate 004/005, schema.sql, seed tham chiếu và gói review offline đã chuẩn bị cho Main. Chưa có preflight thật/approval/freeze nên không nhận completion mới cho CIN-006/008/009 hoặc Phase 02/03. Không tạo task database trùng ID, không cộng tiến độ từ 16 bảng dự phòng.

Bổ sung bố cục frontend 12/12/2026: website tự chứa tại src/frontend/htdocs, cấu hình API duy nhất config/app.php, test/router ngoài htdocs, không còn quy trình upload file ra ngoài document root. .htaccess bảo vệ nội bộ; hồi quy và giới hạn ghi tại REPORT-FRONTEND-HTDOCS.md. Chưa deploy InfinityFree, không đổi trạng thái CIN-046 hoặc cộng nhiệm vụ mới.
