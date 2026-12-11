# Labor-Finder – Database Documentation

PostgreSQL (Supabase). Schema is created by Laravel migrations in `database/migrations/`; triggers, roles and
RLS live in `database/sql/*.sql` and are executed by migration `…_000008_create_security_objects.php`.

## 1. ERD

```mermaid
erDiagram
    users ||--o| worker_profiles : "has one (CASCADE)"
    users ||--o| user_photos : "has one (CASCADE)"
    users ||--o{ job_requests : "requests as customer (RESTRICT)"
    users ||--o{ reviews : "writes (RESTRICT)"
    worker_profiles ||--o{ job_requests : "receives (RESTRICT)"
    worker_profiles ||--o{ reviews : "is rated by (RESTRICT)"
    worker_profiles ||--o{ worker_skills : "offers (CASCADE)"
    skills ||--o{ worker_skills : "is offered in (CASCADE)"
    skills |o--o{ job_requests : "categorises (SET NULL)"
    job_requests ||--o| reviews : "reviewed once (CASCADE)"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar role "CHECK admin/customer/worker"
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
    worker_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar phone
        varchar address
        varchar location "municipality"
        text description
        smallint experience "CHECK 0..70"
        varchar availability "CHECK available/busy/unavailable"
    }
    user_photos {
        bigint user_id PK,FK
        varchar mime
        text data "base64 400x400 JPEG, CHECK size"
        int size_bytes
    }
    skills {
        bigint id PK
        varchar skill_name UK
        text description
    }
    worker_skills {
        bigint id PK
        bigint worker_id FK
        bigint skill_id FK "UNIQUE(worker_id, skill_id)"
    }
    job_requests {
        bigint id PK
        bigint customer_id FK
        bigint worker_id FK
        bigint skill_id FK "nullable"
        text description
        varchar location
        date preferred_date
        varchar status "CHECK 6 statuses"
    }
    reviews {
        bigint id PK
        bigint job_request_id FK,UK
        bigint customer_id FK
        bigint worker_id FK
        smallint rating "CHECK 1..5"
        text comment
    }
```

## 2. Relationships & ON DELETE decisions

| Relationship | Type | ON DELETE | Reason |
|---|---|---|---|
| users → worker_profiles | one-to-one (`user_id` UNIQUE) | CASCADE | A profile has no meaning without its account |
| worker_profiles ↔ skills (via worker_skills) | many-to-many | CASCADE on both FKs | Pivot rows are meaningless without either side; `UNIQUE(worker_id, skill_id)` prevents duplicates |
| users → job_requests (customer) | one-to-many | **RESTRICT** | Job history must never silently disappear; admins *deactivate* accounts instead |
| worker_profiles → job_requests | one-to-many | **RESTRICT** | Same reason |
| skills → job_requests | one-to-many (optional) | **SET NULL** | Removing a category must not delete past requests |
| job_requests → reviews | one-to-one (`job_request_id` UNIQUE) | CASCADE | Deleting a request removes its review; UNIQUE = no duplicate reviews |
| users / worker_profiles → reviews | one-to-many | RESTRICT | Protects rating history |

The app turns a RESTRICT violation (SQLSTATE `23503`) into a friendly message ("deactivate instead").

## 3. Constraints

* **PK** on every table; **FK** on every relationship (above).
* **UNIQUE:** `users.email`, `skills.skill_name`, `worker_profiles.user_id`, `worker_skills(worker_id, skill_id)`, `reviews.job_request_id`.
* **CHECK:** `users.role`, `worker_profiles.availability`, `worker_profiles.experience BETWEEN 0 AND 70`,
  `job_requests.status` (pending, accepted, rejected, in_progress, completed, cancelled), `reviews.rating BETWEEN 1 AND 5`.
* **NOT NULL** on required business fields (e.g. `worker_profiles.location`, `job_requests.description`).

## 4. Normalization

* **1NF** – all columns are atomic; worker skills are *not* stored as a comma-list but in the `worker_skills` pivot.
* **2NF** – every non-key attribute depends on the whole key. The only composite natural key (`worker_id, skill_id`) carries no extra attributes.
* **3NF** – no transitive dependencies: worker name/email live only in `users`; skill names only in `skills`;
  the **average rating is not stored** – it is derived (`AVG(reviews.rating)` / `worker_avg_rating()`), so it can never go stale.
* **Deliberate redundancy:** the spec requires `reviews.customer_id` and `reviews.worker_id`, which are derivable from `job_requests`.
  To prevent the update anomaly this could cause, trigger `trg_reviews_integrity` rejects any review whose customer/worker
  does not match the job request. The redundancy also lets "reviews of worker X" be answered with one indexed lookup.

## 5. Function & trigger

| Object | Purpose |
|---|---|
| `trg_reviews_integrity` (BEFORE INSERT/UPDATE on `reviews`, `SECURITY DEFINER`) | Review allowed only if the job is **completed** and customer/worker match the job. Enforced in the DB, so it holds even for code that bypasses Laravel. |
| `public.worker_avg_rating(bigint)` | Returns a worker's average rating; used by the "minimum rating" search filter (`WorkerProfile::scopeMinRating`). |
| `app.uid()`, `app.role()`, `app.is_admin()` | Read the per-request session settings that RLS policies use. |

## 6. Indexes & EXPLAIN ANALYZE

PostgreSQL does **not** index foreign keys automatically, so they are added explicitly (migration `…_000007_add_performance_indexes.php`):

| Index | Serves |
|---|---|
| `idx_job_requests_worker_status (worker_id, status)` | Worker inbox: *my requests in status X* (composite: equality on both columns) |
| `idx_job_requests_status` | Admin filter by status, status counts |
| `idx_job_requests_customer`, `idx_job_requests_skill` | Customer history; FK joins |
| `idx_worker_profiles_location`, `…_availability` | Directory filters |
| `idx_users_name_trgm`, `idx_worker_profiles_location_trgm` (GIN, `pg_trgm`) | `ILIKE '%term%'` name / municipality search – a B-tree cannot help with a leading wildcard |
| `idx_worker_skills_skill` | Reverse lookup *workers with skill X* (`UNIQUE(worker_id, skill_id)` already covers the other direction) |
| `idx_reviews_worker`, `idx_reviews_customer` | Average rating per worker; reviews by customer |

### How to reproduce

```bash
psql "$ADMIN_URL" -f database/sql/explain_demo.sql
```
The script loads 20,000 workers + 100,000 job requests **inside a transaction that is rolled back**, drops the indexes under test,
runs `EXPLAIN (ANALYZE, BUFFERS)`, recreates the indexes and runs the same queries again.

### Results (measured on PostgreSQL 16, local, synthetic data – re-run on your Supabase project and paste your numbers here)

| Query | Before | After | Buffers (before → after) |
|---|---|---|---|
| Q1 `SELECT * FROM job_requests WHERE worker_id = :id AND status='pending' ORDER BY created_at DESC` | **Seq Scan**, 100,001 rows filtered out, **7.6 ms** | **Index Scan** on `idx_job_requests_worker_status`, **0.07 ms** | 1429 → 8 |
| Q2 `SELECT id,name FROM users WHERE name ILIKE '%worker 1234%'` | **Seq Scan**, 19,994 rows filtered out, **9.3 ms** | **Bitmap Index Scan** on `idx_users_name_trgm`, **0.4 ms** | 307 → 55 |
| Q3 `SELECT count(*) FROM job_requests WHERE status='completed'` (≈17 % of rows) | Seq Scan, ≈10–12 ms | Bitmap Index Scan, ≈4 ms | – |

*Why it helps:* without an index PostgreSQL must read every heap page and test every row (cost grows with table size).
A B-tree lets it jump to the matching entries (O(log n)); a trigram GIN index does the same for substring search.
*Q3 is included on purpose:* when a predicate matches a large share of the table the gain is modest – the planner will
(correctly) still scan if the filter is not selective enough. Plans vary a little run to run; the order of magnitude does not.

## 7. Roles, privileges and Row-Level Security

| Role | Used for | Privileges |
|---|---|---|
| `postgres` (owner) | migrations, seeding, backup | Everything; bypasses RLS. **Never used by the running web app.** |
| `labor_app` | Laravel at runtime | `SELECT/INSERT/UPDATE/DELETE` on the 6 app tables + sequences. No DDL, no TRUNCATE. `NOBYPASSRLS` → every row is checked by policies |
| `labor_readonly` | reporting / BI | `SELECT` only; on `users` only `id, name, role, is_active, created_at` (**no email / password hash**) |
| `anon`, `authenticated` (Supabase Data API) | – | All privileges revoked + RLS enabled with no policy → the auto-generated REST API cannot read any table |

**Demonstration:** `psql "$ADMIN_URL" -f database/sql/privileges_demo.sql` prints ALLOWED/DENIED for each role (rolled back afterwards).
Excerpt of the real output:

```
labor_app      | SELECT own job_requests only            | ALLOWED (2 rows)
labor_app      | UPDATE a job of another customer        | ALLOWED (0 rows)     <- RLS hides the rows
labor_app      | INSERT a skill (admin-only)             | DENIED: new row violates row-level security policy
labor_app      | Promote self to admin                   | DENIED: new row violates row-level security policy
labor_app      | TRUNCATE reviews (no privilege)         | DENIED: permission denied for table reviews
labor_app      | DROP TABLE skills (DDL not granted)     | DENIED: must be owner of table skills
labor_readonly | SELECT email FROM users (column denied) | DENIED: permission denied for table users
labor_readonly | INSERT a skill                          | DENIED: permission denied for table skills
```

### How RLS is aligned with Laravel authentication

Laravel authenticates against its own `users` table, **not** Supabase Auth, so `auth.uid()` is unavailable. Instead:

1. `App\Http\Middleware\SetDatabaseContext` (appended to the `web` group) runs `set_config('app.user_id', …)` and
   `set_config('app.user_role', …)` on the connection for every request (`App\Support\DbContext`).
2. Policies call `app.uid()` / `app.role()` / `app.is_admin()`.

| Table | SELECT | INSERT | UPDATE | DELETE |
|---|---|---|---|---|
| users | all rows (login must look the user up) | role ∈ customer/worker, or admin | self (no promotion to admin) or admin | admin |
| worker_profiles | all (public directory) | own profile / admin | own profile / admin | admin |
| skills | all | admin | admin | admin |
| worker_skills | all | owner worker / admin | owner worker / admin | owner worker / admin |
| job_requests | owning customer, assigned worker, admin | customer for self / admin | the three parties above | admin |
| reviews | all (public ratings) | customer for self | *no policy – immutable* | admin |

**Defence in depth:** Laravel middleware + controller checks are the first line; RLS is the second. Route-model binding for a
job request that is not yours returns **404** because the database hides the row.

**Honest limitations (good defence questions):**
* `users` SELECT must be open to `labor_app` so login can work; a SQL-injection in the app could therefore read password hashes
  (they are bcrypt hashes). A `SECURITY DEFINER` login function would tighten this at the cost of bypassing Laravel's auth provider.
* The session setting is trusted; code that can run arbitrary SQL could call `set_config` itself. RLS here protects against
  *application bugs* (e.g. a missing `where`), not against full SQL-injection compromise.
* The transaction pooler (port 6543) must not be used: session-level settings are not reliable there. Use the direct connection or the session pooler.

## 8. Backup and restore

| Script | What it does |
|---|---|
| `scripts/backup.sh` | `pg_dump --format=custom --schema=public --schema=app`, then `pg_restore --list` integrity check and a SHA-256 file |
| `scripts/restore.sh` | Verifies checksum, refuses unless `CONFIRM_RESTORE=yes` **and** the target DB name contains `restore`/`test`, recreates roles + `pg_trgm`, runs `pg_restore --clean --if-exists --single-transaction` |
| `scripts/verify_restore.sh` | Compares row counts of all six tables and counts of indexes, constraints, triggers, policies, functions between source and restored DB |
| `scripts/restore_test.sh` | Runs all three in order (the recovery drill) |

Restore drill actually executed (local PostgreSQL 16, source `lf` → scratch `lf_restore_test`):

```
Backup OK: /tmp/backups/labor_finder_20261128_105551.dump (40K)
labor_finder_20261128_105551.dump: OK
Restore OK into database 'lf_restore_test'
Table                 source   restored
users                       5          5   OK
worker_profiles             2          2   OK
skills                      2          2   OK
worker_skills               0          0   OK
job_requests                3          3   OK
reviews                     0          0   OK
Schema objects (source vs restored):
indexes=16 constraints=25 triggers=1 policies=20 functions=5   -> identical
VERIFY PASSED: restored database matches the source.
```
Also verified: a second restore over an existing copy succeeds, restoring into a database not named restore/test is refused, and RLS still
filters correctly in the restored database. **Repeat the drill against your Supabase project for your submission** (steps in the README).

Notes: Supabase also provides automatic daily backups / PITR on paid plans – `pg_dump` gives you a portable, version-independent copy you control.
Use a `pg_dump` client with a major version ≥ the Supabase server's.

## 9. Laravel ↔ PostgreSQL connection

* `config/database.php` defines two connections to the same database: `pgsql` (role `labor_app`, runtime) and `pgsql_admin` (owner, migrate/seed only).
* All credentials come from `.env`; `.env` is git-ignored; only `.env.example` (no secrets) is committed.
* `sslmode=require` (Supabase requires TLS).
* Check the connection:
  ```bash
  php artisan db:show --database=pgsql_admin
  php artisan migrate:status --database=pgsql_admin
  php artisan tinker --execute="dump(DB::select('select current_user, current_database()'))"
  ```

## 10. Profile pictures (identification and safety)

Every user (customer, worker, admin) can upload a profile photo so customers and workers can recognise each other.

* **Storage:** table `user_photos` (one-to-one with `users`, `user_id` is the primary key, `ON DELETE CASCADE`). The image is stored as
  base64 text of a 400 × 400 JPEG (≈ 30–60 KB) with `CHECK (char_length(data) <= 400000)`. It lives in its own table so ordinary `users`
  queries never load image data; `users.photo_updated_at` is the tiny "has a photo / which version" marker used for cache busting.
  Because it is inside the database it is included in `pg_dump` backups and works on every device that uses the same Supabase project.
  *(Trade-off: for a very large site, object storage such as Supabase Storage would be the better choice.)*
* **Processing (`App\Support\AvatarProcessor`):** every upload is validated (JPG/PNG/WebP, ≥ 200 × 200 px, ≤ 8 MB) and then **re-encoded** to a
  new JPEG. This blocks files that only pretend to be images and removes EXIF metadata such as GPS location.
* **Who can see a photo – enforced by Row-Level Security** (`database/sql/004_user_photos.sql`), not only by the app:

| Viewer | Can read photo of |
|---|---|
| any signed-in user | every **worker** (customers must know who is coming) |
| a worker | a **customer** only if that customer sent the worker a job request |
| a customer | their own photo, and workers' photos – **never other customers'** |
| admin | everyone |
| visitor not signed in | nobody |

Only the owner (or an admin) can insert, replace or delete a photo. `labor_readonly` has no access to the table. Verified with `SET ROLE labor_app`
for every combination above. Public reviews show a shortened name ("Jesse M.") and initials only, never the reviewer's photo.
