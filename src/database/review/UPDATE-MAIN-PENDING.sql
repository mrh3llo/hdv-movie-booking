-- BẢN ĐỀ NGHỊ ĐỂ ĐỌC/REVIEW, CHƯA CÓ PREFLIGHT MAIN.
-- KHÔNG DÙNG LÀM GÓI TRIỂN KHAI. Guard luôn dừng và kết thúc ROLLBACK.
-- Sau khi đọc Main thành công, db-finalize.php mới chọn đúng migration còn thiếu
-- và sinh UPDATE-MAIN.sql có guard fingerprint cụ thể để xin duyệt.
BEGIN;
DO $guard$ BEGIN
    RAISE EXCEPTION 'Chưa có preflight Main và phê duyệt; không được áp dụng bản đề nghị này';
END; $guard$;
-- 002_province_catalog_v2.sql
-- Bổ sung danh mục tỉnh/thành đồng bộ từ provinces.open-api.vn (API v2)
-- và bảng đếm giới hạn tần suất cho xác thực.
-- Không sửa 001_initial_schema.sql; migration này chạy tiếp trên schema đã có.

-- ---------------------------------------------------------------------------
-- 1. Danh mục tỉnh/thành
-- ---------------------------------------------------------------------------

ALTER TABLE provinces ADD COLUMN IF NOT EXISTS external_code text;
ALTER TABLE provinces ADD COLUMN IF NOT EXISTS division_type text;
ALTER TABLE provinces ADD COLUMN IF NOT EXISTS codename text;
ALTER TABLE provinces ADD COLUMN IF NOT EXISTS phone_code smallint;
ALTER TABLE provinces ADD COLUMN IF NOT EXISTS source text;
ALTER TABLE provinces ADD COLUMN IF NOT EXISTS synced_at timestamptz;

-- external_code là tham chiếu ổn định từ nguồn ngoài; NULL cho bản ghi cũ chưa map.
CREATE UNIQUE INDEX IF NOT EXISTS provinces_external_code_uidx ON provinces (external_code);

-- Ánh xạ tường minh 3 bản ghi demo cũ sang mã hành chính hiện hành.
-- Mã nội bộ (code) được giữ nguyên để không phá tham chiếu hiện có.
UPDATE provinces
SET external_code = '79',
    name = 'Thành phố Hồ Chí Minh',
    division_type = 'thành phố trung ương',
    codename = 'ho_chi_minh',
    phone_code = 28,
    source = 'legacy-map:provinces-v2',
    synced_at = now()
WHERE code = 'HCM' AND external_code IS NULL;

UPDATE provinces
SET external_code = '1',
    name = 'Thành phố Hà Nội',
    division_type = 'thành phố trung ương',
    codename = 'ha_noi',
    phone_code = 24,
    source = 'legacy-map:provinces-v2',
    synced_at = now()
WHERE code = 'HN' AND external_code IS NULL;

UPDATE provinces
SET external_code = '48',
    name = 'Thành phố Đà Nẵng',
    division_type = 'thành phố trung ương',
    codename = 'da_nang',
    phone_code = 236,
    source = 'legacy-map:provinces-v2',
    synced_at = now()
WHERE code = 'DN' AND external_code IS NULL;

-- ---------------------------------------------------------------------------
-- 2. Giới hạn tần suất (đăng nhập, khôi phục, gửi lại xác minh)
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS rate_limits (
    bucket text PRIMARY KEY,
    window_start timestamptz NOT NULL,
    count integer NOT NULL DEFAULT 0 CHECK (count >= 0),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX IF NOT EXISTS rate_limits_window_idx ON rate_limits (window_start);

-- Một nhân viên được phân công một rạp; NULL không có quyền vận hành rạp.
-- Không suy đoán rạp của tài khoản STAFF hiện hữu.
ALTER TABLE users ADD COLUMN cinema_id uuid REFERENCES cinemas(id) ON DELETE RESTRICT;
ALTER TABLE users ADD CONSTRAINT users_staff_cinema_check CHECK (cinema_id IS NULL OR role = 'STAFF');
CREATE INDEX users_cinema_idx ON users(cinema_id) WHERE cinema_id IS NOT NULL;

-- ĐỀ NGHỊ 12/12/2026: chưa áp dụng Main, chỉ chạy trong gói đã duyệt.
-- Giữ nguyên 001–003 và dữ liệu hiện hữu; chuẩn bị cấu trúc cho FR-01…FR-40.
ALTER TABLE users ADD COLUMN phone_verified_at timestamptz;

-- Giữ vé VOID để lưu lịch sử, chỉ chặn hai vé còn hiệu lực cho cùng ghế/suất.
-- Cần kiểm tra đúng tên/ràng buộc hiện hữu ở preflight trước khi duyệt.
ALTER TABLE tickets DROP CONSTRAINT tickets_screening_id_seat_id_key;
CREATE UNIQUE INDEX tickets_active_screening_seat_uidx ON tickets(screening_id,seat_id) WHERE status IN ('ISSUED','USED');

CREATE TABLE cinema_technologies (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL,
    description text,
    is_active boolean NOT NULL DEFAULT true
);
CREATE TABLE cinema_technology_links (
    auditorium_id uuid NOT NULL REFERENCES auditoriums(id) ON DELETE RESTRICT,
    technology_id uuid NOT NULL REFERENCES cinema_technologies(id) ON DELETE RESTRICT,
    PRIMARY KEY (auditorium_id, technology_id)
);
CREATE INDEX cinema_technology_links_technology_idx ON cinema_technology_links(technology_id);

CREATE TABLE membership_plans (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL,
    price integer NOT NULL CHECK (price >= 0),
    duration_days integer NOT NULL CHECK (duration_days > 0),
    discount_percent smallint NOT NULL DEFAULT 0 CHECK (discount_percent BETWEEN 0 AND 100),
    benefits text,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE subscriptions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    plan_id uuid NOT NULL REFERENCES membership_plans(id) ON DELETE RESTRICT,
    plan_name text NOT NULL,
    amount integer NOT NULL CHECK (amount >= 0),
    duration_days integer NOT NULL CHECK (duration_days > 0),
    discount_percent smallint NOT NULL CHECK (discount_percent BETWEEN 0 AND 100),
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','ACTIVE','EXPIRED','CANCELLED')),
    starts_at timestamptz,
    ends_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK ((starts_at IS NULL) = (ends_at IS NULL)),
    CHECK (ends_at IS NULL OR ends_at > starts_at),
    CHECK (status <> 'ACTIVE' OR starts_at IS NOT NULL),
    CONSTRAINT subscriptions_no_active_overlap EXCLUDE USING gist
        (user_id WITH =, tstzrange(starts_at,ends_at) WITH &&) WHERE (status='ACTIVE')
);
CREATE INDEX subscriptions_user_status_idx ON subscriptions(user_id,status,ends_at);
CREATE TABLE subscription_payments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    subscription_id uuid NOT NULL REFERENCES subscriptions(id) ON DELETE RESTRICT,
    provider text NOT NULL,
    provider_ref text,
    idempotency_key text NOT NULL,
    amount integer NOT NULL CHECK (amount >= 0),
    currency text NOT NULL DEFAULT 'VND' CHECK (currency='VND'),
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','SUCCESS','FAILED','EXPIRED','REFUNDED')),
    created_at timestamptz NOT NULL DEFAULT now(),
    completed_at timestamptz,
    UNIQUE(subscription_id,idempotency_key)
);
CREATE UNIQUE INDEX subscription_payments_provider_ref_uidx ON subscription_payments(provider,provider_ref) WHERE provider_ref IS NOT NULL;

CREATE TABLE promotions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL,
    name text NOT NULL,
    description text,
    discount_type text NOT NULL CHECK (discount_type IN ('FIXED','PERCENT')),
    discount_value integer NOT NULL CHECK (discount_value > 0),
    max_discount_amount integer CHECK (max_discount_amount > 0),
    min_booking_amount integer NOT NULL DEFAULT 0 CHECK (min_booking_amount >= 0),
    required_tier text NOT NULL DEFAULT 'STANDARD' CHECK (required_tier IN ('STANDARD','VIP')),
    max_uses integer CHECK (max_uses > 0),
    per_user_limit integer CHECK (per_user_limit > 0),
    is_combinable boolean NOT NULL DEFAULT false,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (ends_at > starts_at),
    CHECK (discount_type <> 'PERCENT' OR discount_value <= 100)
);
CREATE UNIQUE INDEX promotions_code_lower_uidx ON promotions(lower(code));
CREATE INDEX promotions_active_period_idx ON promotions(is_active,starts_at,ends_at);
CREATE TABLE promotion_scopes (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    promotion_id uuid NOT NULL REFERENCES promotions(id) ON DELETE RESTRICT,
    movie_id uuid REFERENCES movies(id) ON DELETE RESTRICT,
    cinema_id uuid REFERENCES cinemas(id) ON DELETE RESTRICT,
    screening_id uuid REFERENCES screenings(id) ON DELETE RESTRICT,
    CHECK (num_nonnulls(movie_id,cinema_id,screening_id)=1)
);
CREATE UNIQUE INDEX promotion_scopes_movie_uidx ON promotion_scopes(promotion_id,movie_id) WHERE movie_id IS NOT NULL;
CREATE UNIQUE INDEX promotion_scopes_cinema_uidx ON promotion_scopes(promotion_id,cinema_id) WHERE cinema_id IS NOT NULL;
CREATE UNIQUE INDEX promotion_scopes_screening_uidx ON promotion_scopes(promotion_id,screening_id) WHERE screening_id IS NOT NULL;
CREATE TABLE promotion_redemptions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    promotion_id uuid NOT NULL REFERENCES promotions(id) ON DELETE RESTRICT,
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    booking_id uuid NOT NULL REFERENCES bookings(id) ON DELETE RESTRICT,
    promotion_code text NOT NULL,
    discount_amount integer NOT NULL CHECK (discount_amount >= 0),
    status text NOT NULL DEFAULT 'RESERVED' CHECK (status IN ('RESERVED','APPLIED','RELEASED')),
    created_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE(promotion_id,booking_id)
);
CREATE INDEX promotion_redemptions_quota_idx ON promotion_redemptions(promotion_id,user_id,status);
CREATE INDEX promotion_redemptions_booking_idx ON promotion_redemptions(booking_id);

CREATE TABLE news (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    slug text NOT NULL UNIQUE,
    title text NOT NULL,
    excerpt text,
    content text NOT NULL,
    image_url text,
    author_user_id uuid REFERENCES users(id) ON DELETE RESTRICT,
    is_published boolean NOT NULL DEFAULT false,
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (NOT is_published OR published_at IS NOT NULL)
);
CREATE INDEX news_published_idx ON news(is_published,published_at DESC);

CREATE TABLE rental_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    cinema_id uuid NOT NULL REFERENCES cinemas(id) ON DELETE RESTRICT,
    auditorium_id uuid REFERENCES auditoriums(id) ON DELETE RESTRICT,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    blocked_until timestamptz NOT NULL,
    purpose text NOT NULL,
    attendee_count integer NOT NULL CHECK (attendee_count > 0),
    contact_name text NOT NULL,
    contact_email text NOT NULL,
    contact_phone text,
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','REVIEWING','CONFIRMED','REJECTED','CANCELLED','COMPLETED')),
    response text,
    reviewed_by uuid REFERENCES users(id) ON DELETE RESTRICT,
    reviewed_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (ends_at > starts_at AND blocked_until >= ends_at),
    CHECK (status NOT IN ('CONFIRMED','COMPLETED') OR auditorium_id IS NOT NULL)
);
CREATE INDEX rental_requests_user_idx ON rental_requests(user_id,created_at DESC);
CREATE INDEX rental_requests_cinema_status_idx ON rental_requests(cinema_id,status,starts_at);

-- Một lịch dùng chung để chống tranh chấp suất chiếu/thuê phòng ở hai bảng.
CREATE TABLE auditorium_reservations (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    auditorium_id uuid NOT NULL REFERENCES auditoriums(id) ON DELETE RESTRICT,
    screening_id uuid UNIQUE REFERENCES screenings(id) ON DELETE CASCADE,
    rental_request_id uuid UNIQUE REFERENCES rental_requests(id) ON DELETE CASCADE,
    starts_at timestamptz NOT NULL,
    blocked_until timestamptz NOT NULL,
    CHECK (num_nonnulls(screening_id,rental_request_id)=1),
    CHECK (blocked_until > starts_at),
    CONSTRAINT auditorium_reservations_no_overlap EXCLUDE USING gist
        (auditorium_id WITH =, tstzrange(starts_at,blocked_until) WITH &&)
);
CREATE FUNCTION cinema_sync_screening_reservation() RETURNS trigger
LANGUAGE plpgsql SECURITY INVOKER SET search_path=pg_catalog,public AS $$
BEGIN
    IF NEW.status='CANCELLED' THEN
        DELETE FROM public.auditorium_reservations WHERE screening_id=NEW.id;
    ELSE
        INSERT INTO public.auditorium_reservations(auditorium_id,screening_id,starts_at,blocked_until)
        VALUES (NEW.auditorium_id,NEW.id,NEW.starts_at,NEW.blocked_until)
        ON CONFLICT(screening_id) DO UPDATE SET auditorium_id=EXCLUDED.auditorium_id,
            starts_at=EXCLUDED.starts_at,blocked_until=EXCLUDED.blocked_until;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER screenings_reservation_sync AFTER INSERT OR UPDATE OF auditorium_id,starts_at,blocked_until,status
ON screenings FOR EACH ROW EXECUTE FUNCTION cinema_sync_screening_reservation();
CREATE FUNCTION cinema_sync_rental_reservation() RETURNS trigger
LANGUAGE plpgsql SECURITY INVOKER SET search_path=pg_catalog,public AS $$
BEGIN
    IF NEW.auditorium_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM public.auditoriums WHERE id=NEW.auditorium_id AND cinema_id=NEW.cinema_id
    ) THEN
        RAISE EXCEPTION 'Phòng không thuộc rạp của yêu cầu thuê' USING ERRCODE='23514';
    END IF;
    IF NEW.status IN ('CONFIRMED','COMPLETED') THEN
        INSERT INTO public.auditorium_reservations(auditorium_id,rental_request_id,starts_at,blocked_until)
        VALUES (NEW.auditorium_id,NEW.id,NEW.starts_at,NEW.blocked_until)
        ON CONFLICT(rental_request_id) DO UPDATE SET auditorium_id=EXCLUDED.auditorium_id,
            starts_at=EXCLUDED.starts_at,blocked_until=EXCLUDED.blocked_until;
    ELSE
        DELETE FROM public.auditorium_reservations WHERE rental_request_id=NEW.id;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER rental_reservation_sync AFTER INSERT OR UPDATE OF auditorium_id,cinema_id,starts_at,blocked_until,status
ON rental_requests FOR EACH ROW EXECUTE FUNCTION cinema_sync_rental_reservation();
INSERT INTO auditorium_reservations(auditorium_id,screening_id,starts_at,blocked_until)
SELECT auditorium_id,id,starts_at,blocked_until FROM screenings WHERE status<>'CANCELLED';

CREATE TABLE ticket_redemptions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    ticket_id uuid NOT NULL UNIQUE REFERENCES tickets(id) ON DELETE RESTRICT,
    staff_user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    cinema_id uuid NOT NULL REFERENCES cinemas(id) ON DELETE RESTRICT,
    redeemed_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ticket_redemptions_cinema_date_idx ON ticket_redemptions(cinema_id,redeemed_at);
CREATE TABLE phone_challenges (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    phone text NOT NULL CHECK (phone ~ '^[0-9]{9,15}$'),
    purpose text NOT NULL CHECK (purpose IN ('VERIFY_PHONE','PASSWORD_RESET')),
    challenge_hash text NOT NULL,
    attempts integer NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    expires_at timestamptz NOT NULL,
    used_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX phone_challenges_user_purpose_idx ON phone_challenges(user_id,purpose,expires_at);
CREATE TABLE payment_events (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    provider text NOT NULL,
    event_id text NOT NULL,
    event_type text NOT NULL,
    payment_id uuid REFERENCES payments(id) ON DELETE RESTRICT,
    provider_ref text,
    payload_hash text NOT NULL CHECK (payload_hash ~ '^[a-f0-9]{64}$'),
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','PROCESSED','REJECTED','FAILED')),
    error_code text,
    received_at timestamptz NOT NULL DEFAULT now(),
    processed_at timestamptz,
    UNIQUE(provider,event_id)
);
CREATE INDEX payment_events_payment_idx ON payment_events(payment_id);
CREATE TABLE booking_cancellation_requests (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id uuid NOT NULL REFERENCES bookings(id) ON DELETE RESTRICT,
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    reason text NOT NULL,
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING','APPROVED','REJECTED','CANCELLED')),
    reviewed_by uuid REFERENCES users(id) ON DELETE RESTRICT,
    response text,
    created_at timestamptz NOT NULL DEFAULT now(),
    reviewed_at timestamptz
);
CREATE UNIQUE INDEX booking_cancellation_requests_pending_uidx ON booking_cancellation_requests(booking_id) WHERE status='PENDING';
CREATE INDEX booking_cancellation_requests_user_idx ON booking_cancellation_requests(user_id,created_at);
CREATE TABLE refunds (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    payment_id uuid NOT NULL REFERENCES payments(id) ON DELETE RESTRICT,
    cancellation_request_id uuid REFERENCES booking_cancellation_requests(id) ON DELETE RESTRICT,
    amount integer NOT NULL CHECK (amount > 0),
    idempotency_key text NOT NULL,
    provider_ref text,
    status text NOT NULL DEFAULT 'REQUESTED' CHECK (status IN ('REQUESTED','PENDING','REFUNDED','REJECTED','FAILED')),
    reason text NOT NULL,
    requested_by uuid NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    created_at timestamptz NOT NULL DEFAULT now(),
    completed_at timestamptz,
    UNIQUE(payment_id,idempotency_key)
);
CREATE UNIQUE INDEX refunds_provider_ref_uidx ON refunds(provider_ref) WHERE provider_ref IS NOT NULL;

-- ĐỀ NGHỊ: duyệt rõ tác động RLS/quyền Data API trước khi áp dụng.
-- App dùng PDO + opaque token riêng; không mở bảng cho Supabase anon/authenticated.
DO $$
DECLARE table_name text;
BEGIN
    FOREACH table_name IN ARRAY ARRAY[
        'users','auth_tokens','email_verification_tokens','password_reset_tokens','provinces','cinemas',
        'seat_types','auditoriums','seats','movies','genres','movie_genres','screenings','seat_holds',
        'screening_seats','seat_hold_items','bookings','booking_items','payments','tickets','email_deliveries',
        'cinema_policies','audit_logs','schema_migrations','rate_limits','cinema_technologies','cinema_technology_links',
        'membership_plans','subscriptions','subscription_payments','promotions','promotion_scopes','promotion_redemptions',
        'news','rental_requests','auditorium_reservations','ticket_redemptions','phone_challenges','payment_events',
        'booking_cancellation_requests','refunds'
    ] LOOP
        IF NOT EXISTS (SELECT 1 FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
            JOIN pg_roles r ON r.rolname=current_user
            WHERE n.nspname='public' AND c.relname=table_name
            AND (c.relowner=r.oid OR r.rolbypassrls OR r.rolsuper)) THEN
            RAISE EXCEPTION 'Cần xác minh owner/runtime role trước khi bật RLS: %', table_name;
        END IF;
        EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY',table_name);
        EXECUTE format('REVOKE ALL ON TABLE public.%I FROM PUBLIC, anon, authenticated',table_name);
    END LOOP;
END;
$$;
REVOKE ALL ON FUNCTION cinema_sync_screening_reservation() FROM PUBLIC, anon, authenticated;
REVOKE ALL ON FUNCTION cinema_sync_rental_reservation() FROM PUBLIC, anon, authenticated;

ROLLBACK;
