# Đặc tả CSDL MVP cuối

**Trạng thái:** PENDING_APPROVAL, chưa áp dụng và chưa freeze. Chỉ Supabase Main hiện hữu được phép là database đích.

## 1. Nguyên tắc

- Phiên bản đích: `006_mvp_simplified`.
- Schema nguồn MVP được hợp nhất từ migration `001_initial_schema.sql`, `002_province_catalog_v2.sql` và `003_staff_cinema_scope.sql`.
- Không chạy schema tổng hợp lên Main đã có dữ liệu.
- Migration `004_final_feature_schema.sql` và `005_main_access_boundary.sql` là lịch sử đề xuất cũ, không thuộc MVP và không được sinh vào gói cập nhật.
- Không xóa bảng cũ có dữ liệu hoặc dependency.
- Mọi DDL mới sau freeze đều cần phê duyệt riêng.

## 2. Thực thể MVP

1. users
2. auth_tokens
3. email_verification_tokens
4. password_reset_tokens
5. provinces
6. cinemas
7. seat_types
8. auditoriums
9. seats
10. movies
11. genres
12. movie_genres
13. screenings
14. seat_holds
15. screening_seats
16. seat_hold_items
17. bookings
18. booking_items
19. payments
20. tickets
21. email_deliveries
22. cinema_policies
23. audit_logs
24. rate_limits
25. schema_migrations

`schema_migrations` là bảng kỹ thuật, không phải bảng nghiệp vụ. Tổng cấu trúc MVP gần 24 bảng ứng dụng, lớn hơn mục tiêu 15–19 nhưng cần bảo toàn auth, seat-hold atomic, payment, ticket, email status, staff scope và audit hiện hữu.

## 3. Bổ sung MVP cần đọc trên Main

- `provinces.external_code`, `division_type`, `codename`, `phone_code`, `source`, `synced_at`.
- Unique index `provinces_external_code_uidx`.
- `rate_limits`.
- `users.cinema_id`.
- Constraint `users_staff_cinema_check`.
- Index `users_cinema_idx`.
- Migration guard `006_mvp_simplified`.

Không bổ sung bảng VIP, subscription, promotion, rental, news, cinema technology, redemption, refund, cancellation hoặc payment event.

## 4. Bất biến bắt buộc

- Email user duy nhất theo `lower(email)`.
- Mật khẩu hash bằng `password_hash()`; token mờ chỉ lưu SHA-256.
- Một role đơn: CUSTOMER, STAFF, ADMIN.
- Opaque Bearer token có expiration và revoked_at.
- Screening không được trùng bằng exclusion constraint.
- `screening_seats` là nguồn trạng thái ghế.
- Atomic hold cập nhật toàn bộ ghế trong transaction.
- `hold_id` và `hold_expires_at` nhất quán với trạng thái HELD.
- Booking và ticket giữ snapshot giá.
- Payment idempotency theo booking và idempotency_key.
- Một ticket per booking item và không bán trùng ghế/suất.
- Email delivery ghi trạng thái PENDING/SENT/FAILED nhưng không làm hỏng giao dịch vé.

## 5. Province catalog

Catalog đồng bộ từ Vietnam Provinces Open API v2 với 34 đơn vị hành chính cấp tỉnh. Mapping hiện hữu HCM→79, HN→1, DN→48 chỉ được thực hiện sau preflight xác nhận bản ghi và không dựa trên tên gần đúng.

## 6. Gói và freeze

`db-finalize.php` chỉ đọc Main, so khớp catalog và staff scope, tạo `review/UPDATE-MAIN.sql` kèm fingerprint và SHA-256. Gói chỉ chứa migration thực sự thiếu, không chứa 004/005 cũ. DDL remote chỉ chạy sau phê duyệt hash cụ thể.

Sau áp dụng và postflight:

```powershell
php src/backend/bin/db-finalize.php --env=base --verify-and-freeze --approved-review-sha256=<hash>
```

Fingerprint triển khai được lưu riêng khỏi SHA-256 file nguồn. Không tự ghi FROZEN nếu Main hoặc postflight lệch.

