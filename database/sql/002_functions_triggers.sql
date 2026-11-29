-- =====================================================================
-- 002_functions_triggers.sql
--  * app.uid() / app.role() / app.is_admin() : session context helpers (used by RLS)
--  * public.worker_avg_rating(worker_id)     : DB function used by the rating filter
--  * trg_reviews_integrity                   : trigger guarding review integrity
-- =====================================================================
CREATE SCHEMA IF NOT EXISTS app;

-- Laravel sets these per request (see App\Support\DbContext) via set_config().
CREATE OR REPLACE FUNCTION app.uid() RETURNS bigint
LANGUAGE sql STABLE AS $$ SELECT NULLIF(current_setting('app.user_id', true), '')::bigint $$;

CREATE OR REPLACE FUNCTION app.role() RETURNS text
LANGUAGE sql STABLE AS $$ SELECT NULLIF(current_setting('app.user_role', true), '') $$;

CREATE OR REPLACE FUNCTION app.is_admin() RETURNS boolean
LANGUAGE sql STABLE AS $$ SELECT COALESCE(app.role() = 'admin', false) $$;

-- Average rating of a worker (NULL when never reviewed).
CREATE OR REPLACE FUNCTION public.worker_avg_rating(p_worker_id bigint) RETURNS numeric
LANGUAGE sql STABLE AS $$
  SELECT ROUND(AVG(rating)::numeric, 2) FROM public.reviews WHERE worker_id = p_worker_id
$$;

-- Review integrity: only for COMPLETED jobs, and customer/worker must match the job.
-- SECURITY DEFINER so the check works regardless of the caller's RLS visibility.
CREATE OR REPLACE FUNCTION public.reviews_integrity() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
DECLARE
  v_job public.job_requests%ROWTYPE;
BEGIN
  SELECT * INTO v_job FROM public.job_requests WHERE id = NEW.job_request_id;
  IF NOT FOUND THEN
    RAISE EXCEPTION 'Job request % does not exist', NEW.job_request_id USING ERRCODE = 'P0001';
  END IF;
  IF v_job.status <> 'completed' THEN
    RAISE EXCEPTION 'Reviews are only allowed for completed jobs (status is %)', v_job.status USING ERRCODE = 'P0001';
  END IF;
  IF v_job.customer_id <> NEW.customer_id OR v_job.worker_id <> NEW.worker_id THEN
    RAISE EXCEPTION 'Review customer/worker does not match the job request' USING ERRCODE = 'P0001';
  END IF;
  RETURN NEW;
END
$$;

DROP TRIGGER IF EXISTS trg_reviews_integrity ON public.reviews;
CREATE TRIGGER trg_reviews_integrity
  BEFORE INSERT OR UPDATE OF job_request_id, customer_id, worker_id ON public.reviews
  FOR EACH ROW EXECUTE FUNCTION public.reviews_integrity();

REVOKE ALL ON FUNCTION public.worker_avg_rating(bigint) FROM PUBLIC;
REVOKE ALL ON FUNCTION public.reviews_integrity() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.worker_avg_rating(bigint) TO labor_app, labor_readonly;
GRANT USAGE ON SCHEMA app TO labor_app, labor_readonly;
GRANT EXECUTE ON FUNCTION app.uid(), app.role(), app.is_admin() TO labor_app, labor_readonly;
