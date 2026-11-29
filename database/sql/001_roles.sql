-- =====================================================================
-- 001_roles.sql  |  PostgreSQL / Supabase database roles
-- Two roles with DIFFERENT privileges. Passwords are NOT stored here; set
-- them afterwards:  ALTER ROLE labor_app PASSWORD '<secret>';
-- =====================================================================
DO $$
BEGIN
  -- Runtime role used by the Laravel application (DML only, no DDL)
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'labor_app') THEN
    CREATE ROLE labor_app LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
  END IF;
  -- Reporting role: read-only, no access to emails / password hashes
  IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'labor_readonly') THEN
    CREATE ROLE labor_readonly LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOBYPASSRLS;
  END IF;
END
$$;
