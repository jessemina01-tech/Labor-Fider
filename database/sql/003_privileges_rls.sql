-- =====================================================================
-- 003_privileges_rls.sql  |  Table privileges + Row-Level Security
--
-- Laravel authenticates users itself (users table), NOT Supabase Auth, so:
--  * Migrations/seeders run as the owner (postgres) and bypass RLS.
--  * The running app connects as `labor_app` (NOBYPASSRLS); every request
--    sets app.user_id / app.user_role, which the policies below check.
--  * `anon` / `authenticated` (Supabase Data API roles) get NO access.
-- =====================================================================
GRANT USAGE ON SCHEMA public TO labor_app, labor_readonly;

-- ---- Lock down the Supabase Data API (PostgREST) -------------------
DO $$
DECLARE r text;
BEGIN
  FOREACH r IN ARRAY ARRAY['anon','authenticated'] LOOP
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
      EXECUTE format('REVOKE ALL ON public.users, public.worker_profiles, public.skills, public.worker_skills, public.job_requests, public.reviews FROM %I', r);
      EXECUTE format('REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM %I', r);
    END IF;
  END LOOP;
END $$;

-- ---- Table privileges ------------------------------------------------
REVOKE ALL ON public.users, public.worker_profiles, public.skills, public.worker_skills,
              public.job_requests, public.reviews FROM labor_app, labor_readonly;

-- labor_app: DML only (no TRUNCATE / REFERENCES / DDL)
GRANT SELECT, INSERT, UPDATE, DELETE ON public.users, public.worker_profiles, public.skills,
      public.worker_skills, public.job_requests, public.reviews TO labor_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO labor_app;

-- labor_readonly: SELECT only, NO email / password columns on users
GRANT SELECT (id, name, role, is_active, created_at) ON public.users TO labor_readonly;
GRANT SELECT ON public.worker_profiles, public.skills, public.worker_skills,
                public.job_requests, public.reviews TO labor_readonly;

-- ---- Enable RLS --------------------------------------------------------
ALTER TABLE public.users           ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.worker_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.skills          ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.worker_skills   ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.job_requests    ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.reviews         ENABLE ROW LEVEL SECURITY;

-- Drop old versions so this file is re-runnable
DO $$
DECLARE p record;
BEGIN
  FOR p IN SELECT policyname, tablename FROM pg_policies
           WHERE schemaname = 'public'
             AND tablename IN ('users','worker_profiles','skills','worker_skills','job_requests','reviews')
  LOOP
    EXECUTE format('DROP POLICY %I ON public.%I', p.policyname, p.tablename);
  END LOOP;
END $$;

-- ---- users -------------------------------------------------------------
-- SELECT must be open: login looks the user up before identity is known.
CREATE POLICY users_select ON public.users FOR SELECT TO labor_app, labor_readonly USING (true);
-- Self-registration may only create customer/worker accounts; admin can create any.
CREATE POLICY users_insert ON public.users FOR INSERT TO labor_app
  WITH CHECK (role IN ('customer','worker') OR app.is_admin());
CREATE POLICY users_update ON public.users FOR UPDATE TO labor_app
  USING (id = app.uid() OR app.is_admin())
  WITH CHECK (app.is_admin() OR (id = app.uid() AND role IN ('customer','worker')));
CREATE POLICY users_delete ON public.users FOR DELETE TO labor_app USING (app.is_admin());

-- ---- worker_profiles (public directory, owner-writable) -------------------
CREATE POLICY wp_select ON public.worker_profiles FOR SELECT TO labor_app, labor_readonly USING (true);
CREATE POLICY wp_insert ON public.worker_profiles FOR INSERT TO labor_app
  WITH CHECK (user_id = app.uid() OR app.is_admin());
CREATE POLICY wp_update ON public.worker_profiles FOR UPDATE TO labor_app
  USING (user_id = app.uid() OR app.is_admin())
  WITH CHECK (user_id = app.uid() OR app.is_admin());
CREATE POLICY wp_delete ON public.worker_profiles FOR DELETE TO labor_app USING (app.is_admin());

-- ---- skills (admin-managed catalogue) -------------------------------------
CREATE POLICY skills_select ON public.skills FOR SELECT TO labor_app, labor_readonly USING (true);
CREATE POLICY skills_write  ON public.skills FOR ALL TO labor_app
  USING (app.is_admin()) WITH CHECK (app.is_admin());

-- ---- worker_skills (owner worker or admin) ----------------------------------
CREATE POLICY ws_select ON public.worker_skills FOR SELECT TO labor_app, labor_readonly USING (true);
CREATE POLICY ws_write ON public.worker_skills FOR ALL TO labor_app
  USING (app.is_admin() OR EXISTS (SELECT 1 FROM public.worker_profiles wp
                                   WHERE wp.id = worker_skills.worker_id AND wp.user_id = app.uid()))
  WITH CHECK (app.is_admin() OR EXISTS (SELECT 1 FROM public.worker_profiles wp
                                   WHERE wp.id = worker_skills.worker_id AND wp.user_id = app.uid()));

-- ---- job_requests (owning customer, assigned worker, admin) -----------------
CREATE POLICY jr_select ON public.job_requests FOR SELECT TO labor_app
  USING (app.is_admin() OR customer_id = app.uid()
         OR EXISTS (SELECT 1 FROM public.worker_profiles wp
                    WHERE wp.id = job_requests.worker_id AND wp.user_id = app.uid()));
CREATE POLICY jr_report ON public.job_requests FOR SELECT TO labor_readonly USING (true);
CREATE POLICY jr_insert ON public.job_requests FOR INSERT TO labor_app
  WITH CHECK (app.is_admin() OR (customer_id = app.uid() AND app.role() = 'customer'));
CREATE POLICY jr_update ON public.job_requests FOR UPDATE TO labor_app
  USING (app.is_admin() OR customer_id = app.uid()
         OR EXISTS (SELECT 1 FROM public.worker_profiles wp
                    WHERE wp.id = job_requests.worker_id AND wp.user_id = app.uid()))
  WITH CHECK (app.is_admin() OR customer_id = app.uid()
         OR EXISTS (SELECT 1 FROM public.worker_profiles wp
                    WHERE wp.id = job_requests.worker_id AND wp.user_id = app.uid()));
CREATE POLICY jr_delete ON public.job_requests FOR DELETE TO labor_app USING (app.is_admin());

-- ---- reviews (public to read, customer inserts own, admin moderates) ---------
CREATE POLICY rv_select ON public.reviews FOR SELECT TO labor_app, labor_readonly USING (true);
CREATE POLICY rv_insert ON public.reviews FOR INSERT TO labor_app
  WITH CHECK (customer_id = app.uid() AND app.role() = 'customer');
CREATE POLICY rv_delete ON public.reviews FOR DELETE TO labor_app USING (app.is_admin());
-- No UPDATE policy on reviews: reviews are immutable once written.

-- ---- Laravel framework tables (created by Laravel's default migrations) ---------
-- Not used by the app role; enable RLS + remove Data API access so Supabase's
-- "RLS disabled" security advisor stays clean. Runs only for tables that exist.
DO $$
DECLARE t text; r text;
BEGIN
  FOREACH t IN ARRAY ARRAY['migrations','password_reset_tokens','sessions','cache','cache_locks','jobs','job_batches','failed_jobs'] LOOP
    IF to_regclass(format('public.%I', t)) IS NOT NULL THEN
      EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', t);
      FOREACH r IN ARRAY ARRAY['anon','authenticated'] LOOP
        IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
          EXECUTE format('REVOKE ALL ON public.%I FROM %I', t, r);
        END IF;
      END LOOP;
    END IF;
  END LOOP;
END $$;
