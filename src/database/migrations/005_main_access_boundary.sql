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
