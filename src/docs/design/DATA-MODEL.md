# Mô hình dữ liệu cuối — bản đề nghị 12/12/2026

Main hiện hữu là database duy nhất. Phiên bản đích `005_main_access_boundary` **chưa áp dụng/chưa freeze**; xem DATABASE-FINAL-SPECIFICATION.md và REPORT-DATABASE-FINALIZATION.md. DDL chuẩn ở src/database/schema.sql, không chạy bản tổng hợp trên Main đang có dữ liệu.

UUID PK, integer VND, timestamptz UTC; API camelCase, SQL snake_case. Giữ toàn bộ UUID/FK và lịch sử 001–003. 25 bảng nền + 16 bảng mới = 41 bảng ứng dụng; không xóa bảng khác của Main.

## ERD nền

```mermaid
erDiagram
    PROVINCES ||--o{ CINEMAS : contains
    CINEMAS ||--o{ AUDITORIUMS : contains
    CINEMAS ||--o{ USERS : assigns_staff
    AUDITORIUMS ||--o{ SEATS : contains
    SEAT_TYPES ||--o{ SEATS : classifies
    AUDITORIUMS ||--o{ SCREENINGS : schedules
    MOVIES ||--o{ SCREENINGS : shows
    MOVIES ||--o{ MOVIE_GENRES : tags
    GENRES ||--o{ MOVIE_GENRES : groups
    USERS ||--o{ AUTH_TOKENS : authenticates
    USERS ||--o{ EMAIL_VERIFICATION_TOKENS : verifies
    USERS ||--o{ PASSWORD_RESET_TOKENS : recovers
    USERS ||--o{ SEAT_HOLDS : creates
    SCREENINGS ||--o{ SEAT_HOLDS : holds
    SCREENINGS ||--o{ SCREENING_SEATS : materializes
    SEATS ||--o{ SCREENING_SEATS : reserves
    SEAT_HOLDS ||--o{ SEAT_HOLD_ITEMS : contains
    SEATS ||--o{ SEAT_HOLD_ITEMS : references
    SEAT_HOLDS ||--o| BOOKINGS : converts
    USERS ||--o{ BOOKINGS : owns
    SCREENINGS ||--o{ BOOKINGS : receives
    BOOKINGS ||--o{ BOOKING_ITEMS : contains
    SCREENING_SEATS ||--o{ BOOKING_ITEMS : prices
    BOOKINGS ||--o{ PAYMENTS : pays
    BOOKINGS ||--o{ TICKETS : issues
    BOOKING_ITEMS ||--o| TICKETS : produces
    TICKETS ||--o{ EMAIL_DELIVERIES : notifies
    USERS ||--o{ EMAIL_DELIVERIES : receives
    USERS ||--o{ AUDIT_LOGS : performs
    CINEMAS ||--o{ CINEMA_POLICIES : publishes
```

cinema_policies.cinema_id NULL nghĩa quy định toàn hệ thống. auth_tokens/reset/verification chỉ lưu hash, hạn và used/revoked timestamps. users.role CUSTOMER/STAFF/ADMIN, status ACTIVE/LOCKED; cinema_id chỉ STAFF, NULL không có quyền vận hành rạp. Hạng STANDARD/VIP không lưu chung role.

## ERD phần bổ sung

```mermaid
erDiagram
    CINEMA_TECHNOLOGIES ||--o{ CINEMA_TECHNOLOGY_LINKS : describes
    AUDITORIUMS ||--o{ CINEMA_TECHNOLOGY_LINKS : supports
    MEMBERSHIP_PLANS ||--o{ SUBSCRIPTIONS : snapshots
    USERS ||--o{ SUBSCRIPTIONS : subscribes
    SUBSCRIPTIONS ||--o{ SUBSCRIPTION_PAYMENTS : pays
    PROMOTIONS ||--o{ PROMOTION_SCOPES : limits
    MOVIES ||--o{ PROMOTION_SCOPES : applies
    CINEMAS ||--o{ PROMOTION_SCOPES : applies
    SCREENINGS ||--o{ PROMOTION_SCOPES : applies
    PROMOTIONS ||--o{ PROMOTION_REDEMPTIONS : redeems
    USERS ||--o{ PROMOTION_REDEMPTIONS : uses
    BOOKINGS ||--o{ PROMOTION_REDEMPTIONS : discounts
    USERS ||--o{ NEWS : authors
    USERS ||--o{ RENTAL_REQUESTS : requests
    CINEMAS ||--o{ RENTAL_REQUESTS : receives
    AUDITORIUMS ||--o{ RENTAL_REQUESTS : assigns
    AUDITORIUMS ||--o{ AUDITORIUM_RESERVATIONS : reserves
    SCREENINGS ||--o| AUDITORIUM_RESERVATIONS : occupies
    RENTAL_REQUESTS ||--o| AUDITORIUM_RESERVATIONS : occupies
    TICKETS ||--o| TICKET_REDEMPTIONS : checks_once
    USERS ||--o{ TICKET_REDEMPTIONS : performs
    CINEMAS ||--o{ TICKET_REDEMPTIONS : scopes
    USERS ||--o{ PHONE_CHALLENGES : verifies
    PAYMENTS ||--o{ PAYMENT_EVENTS : reconciles
    BOOKINGS ||--o{ BOOKING_CANCELLATION_REQUESTS : requests
    USERS ||--o{ BOOKING_CANCELLATION_REQUESTS : owns
    PAYMENTS ||--o{ REFUNDS : refunds
    BOOKING_CANCELLATION_REQUESTS ||--o{ REFUNDS : authorizes
```

rate_limits và schema_migrations là bảng hạ tầng, không tham gia quan hệ nghiệp vụ trên sơ đồ.

## Bảng và bất biến cần giữ

| Nhóm | Bảng/cột quan trọng | Ràng buộc |
|---|---|---|
| Account | users, token tables, rate_limits, audit_logs | lower(email) unique; secure hash; dùng token một lần; rate namespace test riêng; audit không password/token |
| Catalog | provinces external_code/division_type/codename/phone_code/source/synced_at; cinemas/auditoriums/seats/seat_types | external_code unique; giữ code/UUID legacy; row/number seat unique; metadata nguồn v2 |
| Movie | movies/genres/movie_genres | slug/natural keys unique, tuổi/format/status có CHECK |
| Schedule | screenings, auditorium_reservations | screening overlap cũ + lịch chung exclusion theo phòng và khoảng gồm dọn phòng; hai trigger INVOKER |
| Booking | screening_seats/seat_holds/seat_hold_items/bookings/booking_items | trạng thái theo suất, hold expiry, giá snapshot, total=subtotal-discount, FK và ownership |
| Payment/ticket | payments/tickets/email_deliveries | idempotency, một vé cho mỗi booking_item; partial unique ghế/suất ISSUED/USED để giữ VOID history và tái bán hợp lệ |
| VIP | membership_plans/subscriptions/subscription_payments | snapshot giá/thời hạn/quyền lợi, không chồng kỳ ACTIVE; chỉ kích hoạt sau payment thành công |
| Promotion | promotions/scopes/redemptions | mã lower unique, amount/% hợp lệ, thời hạn/quota/hạng, một scope target mỗi dòng, unique promotion/booking |
| Rental | rental_requests | người yêu cầu/rạp/phòng/giờ/liên hệ/response/reviewer; CONFIRMED/COMPLETED cần phòng đúng rạp và lịch chung không xung đột |
| Nội dung/công nghệ | news/cinema_technologies/cinema_technology_links | công bố có timestamp, công nghệ gắn phòng suy ra rạp; không tự giả định hỗ trợ vật lý |
| Kiểm vé | ticket_redemptions | ticket_id unique, actor/cinema/time; API kiểm tra staff scope và hiệu lực vé |
| P3 có điều kiện | users.phone_verified_at, phone_challenges, payment_events, booking_cancellation_requests, refunds | hash/expiry/attempts/used, event idempotency, refund amount/idempotency; chưa bật SMS/gateway/refund API |

Các FK mặc định RESTRICT để giữ lịch sử; cascade chỉ ở phụ thuộc thuần túy như movie_genres, hold items, token và calendar reference. API không cung cấp xóa vật lý dữ liệu đã tham chiếu.

Các bất biến liên bảng/payment success/quota/refund sum/owner phải kiểm tra trong transaction dịch vụ. DDL không thay kiểm thử nghiệp vụ. Chi tiết cột/kiểu/default/index/check chính xác ở schema.sql và migration 004/005; các file này hiện là đề nghị cần duyệt, chưa phải trạng thái Main đã xác minh.

Không có migration tự động trong test. Sau read-only preflight, user duyệt gói cụ thể, apply và verify mới freeze. Mọi phase tương lai dùng cấu trúc frozen; thay cấu trúc cần phê duyệt mới, không mặc định thêm migration khi đến Phase 07/08/09.
