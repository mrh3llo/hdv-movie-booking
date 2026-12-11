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
