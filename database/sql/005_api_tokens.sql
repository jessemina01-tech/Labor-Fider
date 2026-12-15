-- =====================================================================
-- 005_api_tokens.sql | privileges + Row-Level Security for Laravel Sanctum tokens
--
-- A bearer token is looked up BEFORE we know who the caller is, so SELECT must be
-- open to the app role. What is protected is everything else:
--   * a token can only be created for the signed-in user themself
--   * only the token's owner can revoke it (admin may revoke any)
--   * the app can update ONLY last_used_at / updated_at (column privilege), so a bug or
--     SQL injection cannot raise a token's abilities or change its hash
-- Only SHA-256 hashes of tokens are stored, never the token itself.
-- =====================================================================
ALTER TABLE public.personal_access_tokens ENABLE ROW LEVEL SECURITY;

DO $$
DECLARE r text;
BEGIN
  FOREACH r IN ARRAY ARRAY['anon','authenticated'] LOOP
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
      EXECUTE format('REVOKE ALL ON public.personal_access_tokens FROM %I', r);
    END IF;
  END LOOP;
END $$;

REVOKE ALL ON public.personal_access_tokens FROM labor_app, labor_readonly;
GRANT SELECT, INSERT, DELETE ON public.personal_access_tokens TO labor_app;
GRANT UPDATE (last_used_at, updated_at) ON public.personal_access_tokens TO labor_app;
GRANT USAGE, SELECT ON SEQUENCE public.personal_access_tokens_id_seq TO labor_app;

DO $$
DECLARE p record;
BEGIN
  FOR p IN SELECT policyname FROM pg_policies WHERE schemaname = 'public' AND tablename = 'personal_access_tokens'
  LOOP
    EXECUTE format('DROP POLICY %I ON public.personal_access_tokens', p.policyname);
  END LOOP;
END $$;

CREATE POLICY pat_select ON public.personal_access_tokens FOR SELECT TO labor_app USING (true);
CREATE POLICY pat_insert ON public.personal_access_tokens FOR INSERT TO labor_app
  WITH CHECK (tokenable_id = app.uid() AND tokenable_type = 'App\Models\User');
CREATE POLICY pat_update ON public.personal_access_tokens FOR UPDATE TO labor_app
  USING (tokenable_id = app.uid()) WITH CHECK (tokenable_id = app.uid());
CREATE POLICY pat_delete ON public.personal_access_tokens FOR DELETE TO labor_app
  USING (tokenable_id = app.uid() OR app.is_admin());
