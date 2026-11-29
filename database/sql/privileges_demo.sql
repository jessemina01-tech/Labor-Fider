-- =====================================================================
-- privileges_demo.sql | Demonstrates the DIFFERENT permissions of the DB roles
-- Run as the OWNER (postgres) in psql or the Supabase SQL editor. Results appear
-- as NOTICE messages ("Messages" tab in Supabase). Everything is ROLLED BACK.
-- (No psql meta-commands are used, so it also works in the Supabase SQL editor.)
--   psql "$ADMIN_URL" -f database/sql/privileges_demo.sql
-- =====================================================================
BEGIN;

-- the owner needs membership to be able to SET ROLE to the demo roles
GRANT labor_app TO CURRENT_USER;
GRANT labor_readonly TO CURRENT_USER;

CREATE FUNCTION pg_temp.try(p_role text, p_uid text, p_urole text, p_label text, p_sql text)
RETURNS void LANGUAGE plpgsql AS $$
DECLARE n bigint;
BEGIN
  EXECUTE format('SET LOCAL ROLE %I', p_role);
  PERFORM set_config('app.user_id', p_uid, true);
  PERFORM set_config('app.user_role', p_urole, true);
  BEGIN
    EXECUTE p_sql;
    GET DIAGNOSTICS n = ROW_COUNT;
    RAISE NOTICE '% | % | ALLOWED (% rows)', rpad(p_role, 14), rpad(p_label, 52), n;
  EXCEPTION WHEN others THEN
    RAISE NOTICE '% | % | DENIED: %', rpad(p_role, 14), rpad(p_label, 52), SQLERRM;
  END;
  RESET ROLE;
END $$;

DO $demo$
DECLARE
  c text := COALESCE((SELECT min(id)::text FROM users WHERE role = 'customer'), '0');
BEGIN
  RAISE NOTICE '==== labor_app acting as a CUSTOMER (row-level security applies) ====';
  PERFORM pg_temp.try('labor_app', c, 'customer', 'SELECT own job_requests only',       'SELECT 1 FROM job_requests');
  PERFORM pg_temp.try('labor_app', c, 'customer', 'UPDATE a job of another customer',   $q$UPDATE job_requests SET status='cancelled' WHERE customer_id <> app.uid()$q$);
  PERFORM pg_temp.try('labor_app', c, 'customer', 'INSERT a skill (admin-only)',         $q$INSERT INTO skills(skill_name) VALUES ('Demo')$q$);
  PERFORM pg_temp.try('labor_app', c, 'customer', 'Promote self to admin',               $q$UPDATE users SET role='admin' WHERE id = app.uid()$q$);
  PERFORM pg_temp.try('labor_app', c, 'customer', 'DELETE reviews (admin-only)',         'DELETE FROM reviews');
  PERFORM pg_temp.try('labor_app', c, 'customer', 'TRUNCATE reviews (no privilege)',     'TRUNCATE reviews');
  PERFORM pg_temp.try('labor_app', c, 'customer', 'DROP TABLE skills (DDL not granted)', 'DROP TABLE skills');

  RAISE NOTICE '==== labor_app acting as ADMIN ====';
  PERFORM pg_temp.try('labor_app', '0', 'admin', 'SELECT every job request',            'SELECT 1 FROM job_requests');
  PERFORM pg_temp.try('labor_app', '0', 'admin', 'INSERT a skill',                      $q$INSERT INTO skills(skill_name) VALUES ('Demo')$q$);
  PERFORM pg_temp.try('labor_app', '0', 'admin', 'DROP TABLE skills (still no DDL)',    'DROP TABLE skills');

  RAISE NOTICE '==== labor_app with NO session context (anonymous visitor) ====';
  PERFORM pg_temp.try('labor_app', '', '', 'SELECT job_requests (policy hides all)',    'SELECT 1 FROM job_requests');

  RAISE NOTICE '==== labor_readonly (reporting role: SELECT only, no PII columns) ====';
  PERFORM pg_temp.try('labor_readonly', '', '', 'SELECT id, name, role FROM users',            'SELECT id, name, role FROM users');
  PERFORM pg_temp.try('labor_readonly', '', '', 'SELECT email FROM users (column denied)',     'SELECT email FROM users');
  PERFORM pg_temp.try('labor_readonly', '', '', 'SELECT password FROM users (column denied)',  'SELECT password FROM users');
  PERFORM pg_temp.try('labor_readonly', '', '', 'SELECT all job_requests (reporting)',         'SELECT 1 FROM job_requests');
  PERFORM pg_temp.try('labor_readonly', '', '', 'INSERT a skill',                              $q$INSERT INTO skills(skill_name) VALUES ('Demo')$q$);
  PERFORM pg_temp.try('labor_readonly', '', '', 'DELETE job_requests',                         'DELETE FROM job_requests');
END
$demo$;

ROLLBACK;
