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
