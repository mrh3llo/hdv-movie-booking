-- 001_initial_schema.sql
-- Schema P1 cho Hệ thống đặt vé xem phim.
-- Quy ước: UUID PK, tiền integer VND, thời gian timestamptz UTC.
-- Bảng screening_seats là nguồn sự thật duy nhất về trạng thái ghế.

CREATE EXTENSION IF NOT EXISTS pgcrypto;
CREATE EXTENSION IF NOT EXISTS btree_gist;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version text PRIMARY KEY,
    applied_at timestamptz NOT NULL DEFAULT now()
);

-- ---------------------------------------------------------------------------
-- 1. Tài khoản
-- ---------------------------------------------------------------------------

CREATE TABLE users (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    email text NOT NULL,
    password_hash text NOT NULL,
    full_name text NOT NULL CHECK (char_length(full_name) BETWEEN 1 AND 120),
    phone text CHECK (phone IS NULL OR phone ~ '^[0-9]{9,15}$'),
    role text NOT NULL DEFAULT 'CUSTOMER' CHECK (role IN ('CUSTOMER', 'STAFF', 'ADMIN')),
    status text NOT NULL DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE', 'LOCKED')),
    email_verified_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX users_email_lower_uidx ON users (lower(email));

CREATE TABLE auth_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash text NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    revoked_at timestamptz,
    last_used_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX auth_tokens_user_idx ON auth_tokens (user_id);
CREATE INDEX auth_tokens_expires_idx ON auth_tokens (expires_at);

CREATE TABLE email_verification_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    email text NOT NULL,
    token_hash text NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    used_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX email_verification_tokens_user_idx ON email_verification_tokens (user_id);
CREATE INDEX email_verification_tokens_expires_idx ON email_verification_tokens (expires_at);

CREATE TABLE password_reset_tokens (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash text NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    used_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX password_reset_tokens_user_idx ON password_reset_tokens (user_id);
CREATE INDEX password_reset_tokens_expires_idx ON password_reset_tokens (expires_at);

-- ---------------------------------------------------------------------------
-- 2. Danh mục rạp
-- ---------------------------------------------------------------------------

CREATE TABLE provinces (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL,
    is_active boolean NOT NULL DEFAULT true
);

CREATE TABLE cinemas (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    province_id uuid NOT NULL REFERENCES provinces (id) ON DELETE RESTRICT,
    name text NOT NULL,
    slug text NOT NULL UNIQUE,
    address text NOT NULL,
    phone text,
    description text,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX cinemas_province_active_idx ON cinemas (province_id, is_active);

CREATE TABLE seat_types (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    name text NOT NULL,
    price_multiplier numeric(4, 2) NOT NULL DEFAULT 1.00 CHECK (price_multiplier > 0)
);

CREATE TABLE auditoriums (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    cinema_id uuid NOT NULL REFERENCES cinemas (id) ON DELETE RESTRICT,
    name text NOT NULL,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (cinema_id, name)
);

CREATE TABLE seats (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    auditorium_id uuid NOT NULL REFERENCES auditoriums (id) ON DELETE RESTRICT,
    row_label varchar(2) NOT NULL CHECK (row_label ~ '^[A-Z]{1,2}$'),
    seat_number smallint NOT NULL CHECK (seat_number > 0),
    seat_type_id uuid NOT NULL REFERENCES seat_types (id) ON DELETE RESTRICT,
    is_active boolean NOT NULL DEFAULT true,
    UNIQUE (auditorium_id, row_label, seat_number)
);

CREATE INDEX seats_auditorium_idx ON seats (auditorium_id);

-- ---------------------------------------------------------------------------
-- 3. Phim
-- ---------------------------------------------------------------------------

CREATE TABLE movies (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    title text NOT NULL,
    slug text NOT NULL UNIQUE,
    synopsis text,
    duration_minutes integer NOT NULL CHECK (duration_minutes > 0),
    release_date date,
    age_rating text CHECK (age_rating IN ('P', 'K', 'T13', 'T16', 'T18', 'C')),
    language text,
    format text CHECK (format IN ('2D', '3D', 'IMAX', '4DX')),
    director text,
    cast_list text,
    poster_url text,
    trailer_url text,
    status text NOT NULL DEFAULT 'COMING_SOON' CHECK (status IN ('COMING_SOON', 'NOW_SHOWING', 'ENDED')),
    is_published boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX movies_status_published_idx ON movies (status, is_published);
CREATE INDEX movies_title_trgm_idx ON movies USING gin (title gin_trgm_ops);

CREATE TABLE genres (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name text NOT NULL UNIQUE,
    slug text NOT NULL UNIQUE
);

CREATE TABLE movie_genres (
    movie_id uuid NOT NULL REFERENCES movies (id) ON DELETE CASCADE,
    genre_id uuid NOT NULL REFERENCES genres (id) ON DELETE CASCADE,
    PRIMARY KEY (movie_id, genre_id)
);

-- ---------------------------------------------------------------------------
-- 4. Suất chiếu, giữ ghế và trạng thái ghế
-- ---------------------------------------------------------------------------

CREATE TABLE screenings (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    movie_id uuid NOT NULL REFERENCES movies (id) ON DELETE RESTRICT,
    auditorium_id uuid NOT NULL REFERENCES auditoriums (id) ON DELETE RESTRICT,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    blocked_until timestamptz NOT NULL,
    cleaning_minutes integer NOT NULL DEFAULT 15 CHECK (cleaning_minutes BETWEEN 0 AND 60),
    base_price integer NOT NULL CHECK (base_price > 0),
    format text NOT NULL CHECK (format IN ('2D', '3D', 'IMAX', '4DX')),
    status text NOT NULL DEFAULT 'DRAFT' CHECK (status IN ('DRAFT', 'OPEN', 'CLOSED', 'CANCELLED', 'COMPLETED')),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (ends_at > starts_at),
    CHECK (blocked_until >= ends_at)
);

ALTER TABLE screenings
    ADD CONSTRAINT screenings_no_overlap
    EXCLUDE USING gist (
        auditorium_id WITH =,
        tstzrange(starts_at, blocked_until) WITH &&
    ) WHERE (status <> 'CANCELLED');

CREATE INDEX screenings_movie_start_idx ON screenings (movie_id, starts_at);
CREATE INDEX screenings_auditorium_start_idx ON screenings (auditorium_id, starts_at);
CREATE INDEX screenings_status_start_idx ON screenings (status, starts_at);

CREATE TABLE seat_holds (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    screening_id uuid NOT NULL REFERENCES screenings (id) ON DELETE RESTRICT,
    status text NOT NULL DEFAULT 'ACTIVE' CHECK (status IN ('ACTIVE', 'CONSUMED', 'RELEASED', 'EXPIRED')),
    total_amount integer NOT NULL DEFAULT 0 CHECK (total_amount >= 0),
    expires_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX seat_holds_user_created_idx ON seat_holds (user_id, created_at DESC);
CREATE INDEX seat_holds_status_expires_idx ON seat_holds (status, expires_at);

CREATE TABLE screening_seats (
    screening_id uuid NOT NULL REFERENCES screenings (id) ON DELETE RESTRICT,
    seat_id uuid NOT NULL REFERENCES seats (id) ON DELETE RESTRICT,
    price integer NOT NULL CHECK (price > 0),
    status text NOT NULL DEFAULT 'AVAILABLE' CHECK (status IN ('AVAILABLE', 'HELD', 'SOLD', 'BLOCKED')),
    hold_id uuid REFERENCES seat_holds (id) ON DELETE RESTRICT,
    hold_expires_at timestamptz,
    updated_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (screening_id, seat_id),
    CHECK ((status = 'HELD') = (hold_id IS NOT NULL AND hold_expires_at IS NOT NULL))
);

CREATE INDEX screening_seats_status_idx ON screening_seats (screening_id, status);
CREATE INDEX screening_seats_hold_idx ON screening_seats (hold_id);
CREATE INDEX screening_seats_sweep_idx ON screening_seats (status, hold_expires_at);

CREATE TABLE seat_hold_items (
    hold_id uuid NOT NULL REFERENCES seat_holds (id) ON DELETE CASCADE,
    seat_id uuid NOT NULL REFERENCES seats (id) ON DELETE RESTRICT,
    price integer NOT NULL CHECK (price > 0),
    PRIMARY KEY (hold_id, seat_id)
);

-- ---------------------------------------------------------------------------
-- 5. Đơn, thanh toán, vé
-- ---------------------------------------------------------------------------

CREATE TABLE bookings (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    code text NOT NULL UNIQUE,
    user_id uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
    screening_id uuid NOT NULL REFERENCES screenings (id) ON DELETE RESTRICT,
    hold_id uuid NOT NULL UNIQUE REFERENCES seat_holds (id) ON DELETE RESTRICT,
    status text NOT NULL DEFAULT 'PENDING_PAYMENT' CHECK (status IN ('PENDING_PAYMENT', 'CONFIRMED', 'FAILED', 'EXPIRED', 'CANCELLED')),
    subtotal_amount integer NOT NULL CHECK (subtotal_amount >= 0),
    discount_amount integer NOT NULL DEFAULT 0 CHECK (discount_amount >= 0),
    total_amount integer NOT NULL CHECK (total_amount >= 0),
    contact_name text NOT NULL,
    contact_email text NOT NULL,
    expires_at timestamptz NOT NULL,
    confirmed_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    CHECK (total_amount = subtotal_amount - discount_amount)
);

CREATE INDEX bookings_user_created_idx ON bookings (user_id, created_at DESC);
CREATE INDEX bookings_status_expires_idx ON bookings (status, expires_at);
CREATE INDEX bookings_screening_idx ON bookings (screening_id);

CREATE TABLE booking_items (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id uuid NOT NULL REFERENCES bookings (id) ON DELETE RESTRICT,
    screening_id uuid NOT NULL,
    seat_id uuid NOT NULL,
    price integer NOT NULL CHECK (price > 0),
    UNIQUE (booking_id, seat_id),
    FOREIGN KEY (screening_id, seat_id)
        REFERENCES screening_seats (screening_id, seat_id) ON DELETE RESTRICT
);

CREATE INDEX booking_items_booking_idx ON booking_items (booking_id);

CREATE TABLE payments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id uuid NOT NULL REFERENCES bookings (id) ON DELETE RESTRICT,
    provider text NOT NULL,
    provider_ref text,
    idempotency_key text NOT NULL,
    amount integer NOT NULL CHECK (amount > 0),
    currency text NOT NULL DEFAULT 'VND',
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING', 'SUCCESS', 'FAILED', 'EXPIRED', 'REVIEW_REQUIRED', 'REFUNDED')),
    failure_code text,
    requested_at timestamptz NOT NULL DEFAULT now(),
    completed_at timestamptz,
    UNIQUE (booking_id, idempotency_key)
);

CREATE UNIQUE INDEX payments_provider_ref_uidx ON payments (provider_ref) WHERE provider_ref IS NOT NULL;
CREATE INDEX payments_status_idx ON payments (status);
CREATE INDEX payments_completed_idx ON payments (completed_at);

CREATE TABLE tickets (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    booking_id uuid NOT NULL REFERENCES bookings (id) ON DELETE RESTRICT,
    booking_item_id uuid NOT NULL UNIQUE REFERENCES booking_items (id) ON DELETE RESTRICT,
    screening_id uuid NOT NULL,
    seat_id uuid NOT NULL,
    code text NOT NULL UNIQUE,
    qr_payload text,
    status text NOT NULL DEFAULT 'ISSUED' CHECK (status IN ('ISSUED', 'USED', 'EXPIRED', 'VOID')),
    issued_at timestamptz NOT NULL DEFAULT now(),
    used_at timestamptz,
    expires_at timestamptz,
    UNIQUE (screening_id, seat_id),
    FOREIGN KEY (screening_id, seat_id)
        REFERENCES screening_seats (screening_id, seat_id) ON DELETE RESTRICT
);

CREATE INDEX tickets_booking_idx ON tickets (booking_id);

CREATE TABLE email_deliveries (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id uuid REFERENCES users (id) ON DELETE SET NULL,
    booking_id uuid REFERENCES bookings (id) ON DELETE SET NULL,
    ticket_id uuid REFERENCES tickets (id) ON DELETE SET NULL,
    template text NOT NULL,
    recipient_email text NOT NULL,
    status text NOT NULL DEFAULT 'PENDING' CHECK (status IN ('PENDING', 'SENT', 'FAILED')),
    attempts integer NOT NULL DEFAULT 0 CHECK (attempts >= 0),
    last_error text,
    sent_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX email_deliveries_status_created_idx ON email_deliveries (status, created_at);

-- ---------------------------------------------------------------------------
-- 6. Nội dung và vận hành
-- ---------------------------------------------------------------------------

CREATE TABLE cinema_policies (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    cinema_id uuid REFERENCES cinemas (id) ON DELETE RESTRICT,
    slug text NOT NULL UNIQUE,
    title text NOT NULL,
    category text NOT NULL CHECK (category IN ('GENERAL', 'AGE_RATING', 'TICKET_CHANGE', 'ROOM_RULES')),
    content text NOT NULL,
    is_published boolean NOT NULL DEFAULT false,
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX cinema_policies_published_idx ON cinema_policies (is_published, category);

CREATE TABLE audit_logs (
    id bigserial PRIMARY KEY,
    actor_user_id uuid REFERENCES users (id) ON DELETE SET NULL,
    action text NOT NULL,
    entity_type text NOT NULL,
    entity_id text,
    metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX audit_logs_actor_created_idx ON audit_logs (actor_user_id, created_at DESC);
CREATE INDEX audit_logs_entity_idx ON audit_logs (entity_type, entity_id);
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