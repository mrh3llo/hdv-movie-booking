-- Một nhân viên được phân công một rạp; NULL không có quyền vận hành rạp.
-- Không suy đoán rạp của tài khoản STAFF hiện hữu.
ALTER TABLE users ADD COLUMN cinema_id uuid REFERENCES cinemas(id) ON DELETE RESTRICT;
ALTER TABLE users ADD CONSTRAINT users_staff_cinema_check CHECK (cinema_id IS NULL OR role = 'STAFF');
CREATE INDEX users_cinema_idx ON users(cinema_id) WHERE cinema_id IS NOT NULL;
