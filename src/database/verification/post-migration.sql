-- Chỉ đọc. Mọi dòng phải pass=true trước freeze.
WITH expected(name) AS (SELECT unnest(ARRAY[
    'users','auth_tokens','email_verification_tokens','password_reset_tokens','provinces','cinemas',
    'seat_types','auditoriums','seats','movies','genres','movie_genres','screenings','seat_holds',
    'screening_seats','seat_hold_items','bookings','booking_items','payments','tickets','email_deliveries',
    'cinema_policies','audit_logs','schema_migrations','rate_limits'
]))
SELECT '25_application_tables' AS check_name, count(*)=25 AS pass FROM expected e
JOIN pg_tables t ON t.schemaname='public' AND t.tablename=e.name
UNION ALL
SELECT 'no_deferred_tables', NOT EXISTS (
    SELECT 1 FROM pg_tables WHERE schemaname='public' AND tablename IN (
        'cinema_technologies','cinema_technology_links','membership_plans','subscriptions',
        'subscription_payments','promotions','promotion_scopes','promotion_redemptions','news',
        'rental_requests','auditorium_reservations','ticket_redemptions','phone_challenges',
        'payment_events','booking_cancellation_requests','refunds'
    )
)
UNION ALL
SELECT 'required_columns', count(*)=7 FROM information_schema.columns
WHERE table_schema='public' AND ((table_name='users' AND column_name='cinema_id')
    OR (table_name='provinces' AND column_name IN ('external_code','division_type','codename','phone_code','source','synced_at')))
UNION ALL
SELECT 'validated_constraints', NOT EXISTS (
    SELECT 1 FROM pg_constraint k JOIN pg_class c ON c.oid=k.conrelid
    JOIN pg_namespace n ON n.oid=c.relnamespace JOIN expected e ON e.name=c.relname
    WHERE n.nspname='public' AND NOT k.convalidated
)
UNION ALL
SELECT 'screening_overlap', EXISTS (
    SELECT 1 FROM pg_constraint WHERE conname='screenings_no_overlap'
)
UNION ALL
SELECT 'staff_cinema_scope', EXISTS (
    SELECT 1 FROM pg_constraint WHERE conname='users_staff_cinema_check'
) AND EXISTS (
    SELECT 1 FROM pg_indexes WHERE schemaname='public' AND indexname='users_cinema_idx'
);
