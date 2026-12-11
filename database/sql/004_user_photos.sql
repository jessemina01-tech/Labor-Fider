-- =====================================================================
-- 004_user_photos.sql | privileges + Row-Level Security for profile pictures
--
-- Who may READ a user's photo (safety / identification, but no public gallery):
--   * the owner and administrators
--   * ANY signed-in user may see a WORKER's photo (customers must recognise who is coming)
--   * a worker may see the photo of a CUSTOMER who sent them a job request
-- Other customers can never see a customer's photo. Only the owner (or admin) can change it.
-- =====================================================================
ALTER TABLE public.user_photos ENABLE ROW LEVEL SECURITY;

DO $$
DECLARE r text;
BEGIN
  FOREACH r IN ARRAY ARRAY['anon','authenticated'] LOOP
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
      EXECUTE format('REVOKE ALL ON public.user_photos FROM %I', r);
    END IF;
  END LOOP;
END $$;

REVOKE ALL ON public.user_photos FROM labor_app, labor_readonly;
GRANT SELECT, INSERT, UPDATE, DELETE ON public.user_photos TO labor_app;   -- labor_readonly: no access (personal data)

DO $$
DECLARE p record;
BEGIN
  FOR p IN SELECT policyname FROM pg_policies WHERE schemaname = 'public' AND tablename = 'user_photos'
  LOOP
    EXECUTE format('DROP POLICY %I ON public.user_photos', p.policyname);
  END LOOP;
END $$;

CREATE POLICY photos_select ON public.user_photos FOR SELECT TO labor_app USING (
  app.is_admin()
  OR user_id = app.uid()
  OR (app.uid() IS NOT NULL AND EXISTS (SELECT 1 FROM public.worker_profiles wp WHERE wp.user_id = user_photos.user_id))
  OR EXISTS (SELECT 1 FROM public.job_requests jr
             JOIN public.worker_profiles wp ON wp.id = jr.worker_id
             WHERE jr.customer_id = user_photos.user_id AND wp.user_id = app.uid())
);
CREATE POLICY photos_insert ON public.user_photos FOR INSERT TO labor_app
  WITH CHECK (user_id = app.uid() OR app.is_admin());
CREATE POLICY photos_update ON public.user_photos FOR UPDATE TO labor_app
  USING (user_id = app.uid() OR app.is_admin())
  WITH CHECK (user_id = app.uid() OR app.is_admin());
CREATE POLICY photos_delete ON public.user_photos FOR DELETE TO labor_app
  USING (user_id = app.uid() OR app.is_admin());
