-- GÓI REVIEW, CHỈ CHẠY SAU PHÊ DUYỆT. Không chạy schema.sql hoặc 001.
-- SOURCE-SHA256: 35b1460fd3f192ef2b2f8bd6ae07341f86e921f10e0374920cb3c90e02994f32
BEGIN;
SET LOCAL search_path=public,pg_catalog;
SET LOCAL lock_timeout='5s';
SET LOCAL statement_timeout='120s';
DO $guard$
BEGIN
  IF (SELECT count(*) FROM pg_tables WHERE schemaname='public' AND tablename IN (
    'users','auth_tokens','email_verification_tokens','password_reset_tokens','provinces','cinemas',
    'seat_types','auditoriums','seats','movies','genres','movie_genres','screenings','seat_holds',
    'screening_seats','seat_hold_items','bookings','booking_items','payments','tickets','email_deliveries',
    'cinema_policies','audit_logs','schema_migrations','rate_limits')) <> 25 THEN
    RAISE EXCEPTION 'MVP schema mismatch';
  END IF;
END
$guard$;
CREATE TABLE IF NOT EXISTS public.schema_migrations(version text PRIMARY KEY,applied_at timestamptz NOT NULL DEFAULT now());

-- Reconciling verified existing structure: no CREATE/ALTER/DROP statements.
INSERT INTO public.schema_migrations(version) VALUES ('001_initial_schema') ON CONFLICT(version) DO NOTHING;
INSERT INTO public.schema_migrations(version) VALUES ('002_province_catalog_v2') ON CONFLICT(version) DO NOTHING;
INSERT INTO public.schema_migrations(version) VALUES ('003_staff_cinema_scope') ON CONFLICT(version) DO NOTHING;
INSERT INTO public.schema_migrations(version) VALUES ('006_mvp_simplified') ON CONFLICT(version) DO NOTHING;

-- 006_mvp_simplified
-- MVP finalization guard.
-- This migration contains no P2/P3 schema objects.
DO $mvp$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.tables
        WHERE table_schema = 'public' AND table_name = 'users'
    ) THEN
        RAISE EXCEPTION 'Missing MVP users table';
    END IF;
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.tables
        WHERE table_schema = 'public' AND table_name = 'screenings'
    ) THEN
        RAISE EXCEPTION 'Missing MVP screenings table';
    END IF;
END;
$mvp$;

INSERT INTO public.schema_migrations(version) VALUES ('006_mvp_simplified') ON CONFLICT(version) DO NOTHING;
COMMIT;
