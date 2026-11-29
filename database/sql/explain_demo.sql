-- =====================================================================
-- explain_demo.sql | EXPLAIN ANALYZE "before vs after" index demonstration
-- Run as the OWNER (postgres):   psql "$ADMIN_URL" -f database/sql/explain_demo.sql
-- Everything happens inside one transaction that is ROLLED BACK at the end,
-- so no demo data is left behind. Copy the plans into docs/DATABASE.md.
-- =====================================================================
\set ON_ERROR_STOP 1
\pset pager off
BEGIN;

-- 1) Synthetic volume: 20,000 workers + 100,000 job requests -------------------
INSERT INTO users (name, email, password, role, created_at, updated_at)
SELECT 'Demo Worker ' || g, 'demo_worker_' || g || '@example.test', 'x', 'worker', now(), now()
FROM generate_series(1, 20000) g;

INSERT INTO worker_profiles (user_id, location, availability, created_at, updated_at)
SELECT u.id,
       (ARRAY['Los Baños','Calamba','Bay','Santa Rosa','San Pablo','Biñan','Cabuyao','Victoria'])[1 + (u.id % 8)]
         || CASE WHEN u.id % 3 = 0 THEN ', Laguna' ELSE '' END,
       (ARRAY['available','busy','unavailable'])[1 + (u.id % 3)], now(), now()
FROM users u WHERE u.email LIKE 'demo_worker_%@example.test';

WITH c AS (SELECT array_agg(id) a FROM users WHERE role IN ('customer','admin')),
     w AS (SELECT array_agg(id) a FROM worker_profiles)
INSERT INTO job_requests (customer_id, worker_id, description, location, preferred_date, status, created_at, updated_at)
SELECT c.a[1 + (g % cardinality(c.a))],
       w.a[1 + ((g * 7) % cardinality(w.a))],
       'Demo job ' || g, 'Laguna', current_date + (g % 30),
       (ARRAY['pending','accepted','rejected','in_progress','completed','cancelled'])[1 + (g % 6)],
       now() - (g || ' minutes')::interval, now()
FROM generate_series(1, 100000) g, c, w;

-- pick the worker with the most pending requests
SELECT worker_id AS wid FROM job_requests WHERE status = 'pending' GROUP BY worker_id ORDER BY count(*) DESC, worker_id LIMIT 1 \gset

-- 2) BEFORE: remove the indexes under test ---------------------------------
DROP INDEX IF EXISTS idx_job_requests_worker_status;
DROP INDEX IF EXISTS idx_job_requests_status;
DROP INDEX IF EXISTS idx_users_name_trgm;
ANALYZE job_requests; ANALYZE users;

\echo '===== Q1 BEFORE: worker inbox (worker_id + status) ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT * FROM job_requests WHERE worker_id = :wid AND status = 'pending' ORDER BY created_at DESC;

\echo '===== Q2 BEFORE: worker name search (ILIKE) ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT id, name FROM users WHERE name ILIKE '%worker 1234%';

\echo '===== Q3 BEFORE: admin filter by status + count ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT count(*) FROM job_requests WHERE status = 'completed';

-- 3) AFTER: recreate the application indexes -------------------------------
CREATE INDEX idx_job_requests_worker_status ON job_requests (worker_id, status);
CREATE INDEX idx_job_requests_status ON job_requests (status);
CREATE INDEX idx_users_name_trgm ON users USING gin (name extensions.gin_trgm_ops);
ANALYZE job_requests; ANALYZE users;

\echo '===== Q1 AFTER ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT * FROM job_requests WHERE worker_id = :wid AND status = 'pending' ORDER BY created_at DESC;

\echo '===== Q2 AFTER ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT id, name FROM users WHERE name ILIKE '%worker 1234%';

\echo '===== Q3 AFTER (low-selectivity filter: gain is modest, ~1/6 of rows match) ====='
EXPLAIN (ANALYZE, BUFFERS)
SELECT count(*) FROM job_requests WHERE status = 'completed';

ROLLBACK;
