# Labor-Finder System

A Laravel 13 + PostgreSQL (Supabase) web app that connects customers with skilled local workers
(plumbers, electricians, carpenters, painters, cleaners, appliance repair, …).

> **How this repo is delivered:** it is an *overlay* – the files that go on top of a fresh Laravel 13 install
> (see Installation). Database design details, ERD, EXPLAIN results, roles/RLS and backup/restore are in **[docs/DATABASE.md](docs/DATABASE.md)**.

## 1. Project overview, problem, objectives

**Problem.** People find tradespeople through friends, social media and word of mouth: hard to compare, no reliable ratings, no record of the job.
**Objectives.** (1) Search workers by name, skill, location, availability and rating. (2) Let customers send and track job requests.
(3) Let workers manage profile, skills, availability and incoming requests. (4) Collect verified reviews (only after a completed job, one per job).
(5) Give admins control of users, skills, requests and reviews. (6) Demonstrate sound database administration: normalized schema, constraints,
indexes, roles/privileges, RLS, backup and recovery.

**Scope.** Three roles, full job lifecycle, reviews, admin back-office. **Limitations:** no payments, chat, e-mail/SMS notifications, e-mail verification
or password reset, file/photo uploads, or geographic distance search (location is a municipality text match).

## 2. Technologies

Laravel 13 (PHP ≥ 8.3) · PostgreSQL via Supabase · Eloquent ORM · Blade + Bootstrap 5 (CDN) · Laravel session authentication · Git/GitHub.

## 3. Features by role

| Role | Capabilities |
|---|---|
| **Admin** | Dashboard (users, workers, customers, requests, completed jobs); manage users (edit, activate/deactivate, delete); manage worker profiles; CRUD skills; view/override job requests; moderate reviews |
| **Customer** | Register/login; browse & filter workers (name, skill, location, availability, min rating); view worker photo, profile, rating breakdown and reviews; submit job requests; see history; cancel *pending* requests; review completed jobs |
| **Everyone** | "My account": profile photo (identification/safety), change name and password |
| **Worker** | Register/login; edit profile, skills, location, availability; see incoming requests; accept/reject; move accepted jobs to *in progress* → *completed*; see reviews |

Status workflow: `pending → accepted | rejected`, `accepted → in_progress → completed`, customer may `pending → cancelled`. Invalid transitions are refused (row-locked in a transaction).

## REST API (Laravel Sanctum)

The system also offers a JSON API protected by Sanctum Bearer tokens: log in at `POST /api/login`, then send `Authorization: Bearer <token>`.
Tokens expire after 7 days, carry only the abilities of the user's role, and the database applies the same Row-Level Security as on the website.
Endpoint list, token rules and PowerShell examples: **[docs/API.md](docs/API.md)**. Needs `composer require laravel/sanctum` and the migration
`2026_12_14_000001_create_personal_access_tokens_table` (run with `--database=pgsql_admin`).

## Languages: English and Tagalog

A button at the top of every page (**English | Tagalog**) switches the whole system. The choice is kept in the session and a cookie, so it
survives logout/login. How it works (standard Laravel localization):

* texts in views and controllers are written as `__('English text')`; the Tagalog versions are in `lang/tl.json`;
* Laravel's own messages (validation, pagination) are in `lang/tl/validation.php` and `lang/tl/pagination.php`;
* fixed database values such as the status `in_progress` are shown through `App\Support\Labels`, so the database keeps English codes;
* dates use the chosen language (`translatedFormat`), and the default skills (Plumber, Electrician, …) are translated; skills an administrator adds are shown as typed;
* `SetLocale` middleware + `GET /lang/{en|tl}` do the switching.

**Adding a text:** write `__('My new text')` in the view, then add `"My new text": "Tagalog version"` to `lang/tl.json`.
The test `test_every_text_used_in_the_views_has_a_tagalog_translation` fails if a text was forgotten.

## 4. Laravel MVC architecture

`Route (routes/web.php) → Middleware (auth, active, role:…) → Controller → Eloquent Model → PostgreSQL → Controller → Blade view`

```
app/Http/Controllers/{Auth,Admin,Customer,Worker}/…   one controller per feature, no logic in routes
app/Http/Middleware/EnsureUserHasRole  (role:admin | role:customer,admin)
                    EnsureAccountActive (logs out deactivated users)
                    SetDatabaseContext  (tells PostgreSQL the current user for RLS)
app/Models/{User,WorkerProfile,Skill,JobRequest,Review}   relationships + $fillable
app/Support/{DbContext,WorkerProfileService}
database/migrations   schema, CHECK constraints, indexes, security objects
database/sql          roles, function/trigger, RLS, EXPLAIN + privilege demos
resources/views       Blade (layout, partials, dashboards, CRUD pages)
scripts/              backup.sh, restore.sh, verify_restore.sh, restore_test.sh
tests/Feature         role protection, workflow, validation, DB-level rules
```
Validation is server-side on every write (`$request->validate`), mass assignment is limited with `$fillable`, and multi-step writes use `DB::transaction`
(registration = user + profile; profile save = profile + skills; status change / cancel / review).

## 5. Installation

Requirements: PHP ≥ 8.3 with the **`pdo_pgsql`**, **`gd`** (profile photos) and `exif` extensions enabled and `upload_max_filesize = 10M` / `post_max_size = 12M` in `php.ini`, Composer, a Supabase project, `psql`/`pg_dump` (for the scripts; on Windows use Git Bash or WSL).

```bash
# 1. fresh Laravel 13 app
composer create-project laravel/laravel:^13.0 labor-finder
cd labor-finder

# 2. copy THIS overlay on top (overwrite when asked): app/ bootstrap/ config/ database/ docs/ resources/ routes/ scripts/ tests/ phpunit.xml .env.example …
#    then remove two default files you do not need:
rm -f tests/Feature/ExampleTest.php tests/Unit/ExampleTest.php

# 3. environment
cp .env.example .env
php artisan key:generate
```
**4. Supabase.** Create a project → *Project Settings → Database*. Put the host and the `postgres` password into `.env`
(`DB_HOST`, `DB_ADMIN_PASSWORD`). Use the **direct connection** (or the *session* pooler, port 5432) – not the transaction pooler (6543).

**5. Migrate and seed – with the owner connection:**
```bash
php artisan migrate --database=pgsql_admin
php artisan db:seed --database=pgsql_admin
```
This creates tables, indexes, the trigger/function, the roles `labor_app` / `labor_readonly` and all RLS policies.

**6. Give the runtime role a password and use it.** In the Supabase SQL editor:
```sql
ALTER ROLE labor_app WITH PASSWORD 'choose-a-strong-password';
```
Put it in `.env` as `DB_PASSWORD`. (On the Supabase session pooler the username is `labor_app.<project-ref>`.)

**7. Verify the connection and run:**
```bash
php artisan db:show                      # connects as labor_app
php artisan route:list                   # should list /admin, /customer, /worker routes
php artisan serve                        # http://localhost:8000
```
Demo logins (password `password`): `admin@laborfinder.test`, `customer@laborfinder.test`, `worker@laborfinder.test`.
Change or delete these before any real deployment.

## 6. Database administration demos

```bash
psql "$ADMIN_URL" -f database/sql/explain_demo.sql       # EXPLAIN ANALYZE before/after (rolled back)
psql "$ADMIN_URL" -f database/sql/privileges_demo.sql    # labor_app vs labor_readonly permissions (rolled back)

export BACKUP_DB_URL='postgresql://postgres:<pw>@db.<ref>.supabase.co:5432/postgres'
createdb labor_finder_restore_test                          # a LOCAL scratch database
export RESTORE_DB_URL='postgresql://postgres:<pw>@localhost:5432/labor_finder_restore_test'
./scripts/restore_test.sh                                   # backup -> restore -> verify
```
(`ADMIN_URL` = the same connection string as `BACKUP_DB_URL`.) Paste your own EXPLAIN / restore output into `docs/DATABASE.md`
before submitting – the numbers there are from a local PostgreSQL 16 run.

## 7. Testing

```bash
createdb labor_finder_test
cp .env.testing.example .env.testing       # edit credentials; MUST be a separate database
php artisan key:generate --env=testing
php artisan test
```
`tests/Feature/LaborFinderTest.php` covers: guest redirect, role enforcement (403s), registration (worker profile created, `admin` role refused),
deactivated login, request validation/cancel rules, skill ownership, worker status workflow + ownership, review rules (completed-only, 1–5, no duplicates,
not someone else's job), DB-level trigger and CHECK, directory filters (skill/location/rating/name), admin skill CRUD, RESTRICT on users with history, deactivation.

### Verification status (be upfront in your defence)

| Item | Status |
|---|---|
| SQL: roles, function, trigger, RLS policies, privileges, CHECK/UNIQUE/FK behaviour | **Executed and verified** on PostgreSQL 16 (allowed/denied cases, re-runnable) |
| EXPLAIN before/after, privilege demo, backup → restore → verify drill, restore safety guards | **Executed and verified** on PostgreSQL 16 |
| All PHP files | `php -l` syntax-checked on PHP 8.3 |
| Laravel app itself (migrations through Schema Builder, controllers, Blade views, feature tests) | **Not executed by the author** – the build environment could not install Laravel packages. Run steps 5–7 above; fix anything the first run reveals and record the `php artisan test` result in your report |
| Supabase specifics (role creation by `postgres`, pooler username) | Written to Supabase's documented behaviour, not run against a live project |

## 8. Security notes

Passwords hashed (bcrypt via `hashed` cast); CSRF on all forms; login/register throttled; session regenerated on login; deactivated accounts blocked at login **and** mid-session;
admins cannot demote/deactivate/delete themselves; self-registration can never create an admin; all queries use Eloquent / bound parameters; Blade output is escaped;
secrets only in `.env`. Database-level protection: roles, RLS, CHECK/FK constraints and the review trigger (details in docs/DATABASE.md).
