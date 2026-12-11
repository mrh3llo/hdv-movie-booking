-- Chỉ đọc metadata; không gồm dữ liệu nghiệp vụ, sequence value hoặc thời gian chạy.
WITH catalog AS (
SELECT jsonb_build_object(
    'columns', COALESCE((SELECT jsonb_agg(jsonb_build_array(c.relname,a.attname,
        format_type(a.atttypid,a.atttypmod),a.attnotnull,a.attidentity,a.attgenerated,
        pg_get_expr(d.adbin,d.adrelid)) ORDER BY c.relname,a.attnum)
        FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
        JOIN pg_attribute a ON a.attrelid=c.oid AND a.attnum>0 AND NOT a.attisdropped
        LEFT JOIN pg_attrdef d ON d.adrelid=c.oid AND d.adnum=a.attnum
        WHERE n.nspname='public' AND c.relkind IN ('r','p')), '[]'::jsonb),
    'constraints', COALESCE((SELECT jsonb_agg(jsonb_build_array(c.relname,k.conname,k.contype,
        pg_get_constraintdef(k.oid),k.convalidated,k.condeferrable,k.condeferred) ORDER BY c.relname,k.conname)
        FROM pg_constraint k JOIN pg_class c ON c.oid=k.conrelid JOIN pg_namespace n ON n.oid=c.relnamespace
        WHERE n.nspname='public'), '[]'::jsonb),
    'indexes', COALESCE((SELECT jsonb_agg(jsonb_build_array(t.relname,c.relname,pg_get_indexdef(i.indexrelid),i.indisvalid)
        ORDER BY t.relname,c.relname) FROM pg_index i JOIN pg_class c ON c.oid=i.indexrelid
        JOIN pg_class t ON t.oid=i.indrelid JOIN pg_namespace n ON n.oid=t.relnamespace
        WHERE n.nspname='public'), '[]'::jsonb),
    'relations', COALESCE((SELECT jsonb_agg(jsonb_build_array(c.relname,c.relkind,c.relrowsecurity,
        c.relforcerowsecurity,pg_get_userbyid(c.relowner),c.relacl::text,
        CASE WHEN c.relkind IN ('v','m') THEN pg_get_viewdef(c.oid) ELSE NULL END)
        ORDER BY c.relname) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
        WHERE n.nspname='public' AND c.relkind IN ('r','p','v','m','S')), '[]'::jsonb),
    'policies', COALESCE((SELECT jsonb_agg(to_jsonb(p) ORDER BY p.tablename,p.policyname)
        FROM pg_policies p WHERE p.schemaname='public'), '[]'::jsonb),
    'triggers', COALESCE((SELECT jsonb_agg(jsonb_build_array(c.relname,t.tgname,t.tgenabled,pg_get_triggerdef(t.oid))
        ORDER BY c.relname,t.tgname) FROM pg_trigger t JOIN pg_class c ON c.oid=t.tgrelid
        JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname='public' AND NOT t.tgisinternal), '[]'::jsonb),
    'functions', COALESCE((SELECT jsonb_agg(jsonb_build_array(p.proname,pg_get_function_identity_arguments(p.oid),
        pg_get_functiondef(p.oid),p.proacl::text) ORDER BY p.proname,pg_get_function_identity_arguments(p.oid))
        FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace
        WHERE n.nspname='public' AND p.prokind IN ('f','p')), '[]'::jsonb),
    'extensions', COALESCE((SELECT jsonb_agg(jsonb_build_array(e.extname,e.extversion,n.nspname) ORDER BY e.extname)
        FROM pg_extension e JOIN pg_namespace n ON n.oid=e.extnamespace), '[]'::jsonb)
) AS document
)
SELECT encode(sha256(convert_to(document::text,'UTF8')),'hex') AS fingerprint FROM catalog;
