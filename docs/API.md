# Labor-Finder REST API (Laravel Sanctum)

All URLs start with `/api`. Every answer is JSON (also errors: 401, 403, 404, 409, 422).
Send `Accept-Language: tl` to receive messages in Tagalog (default: English).

## How authentication works

1. `POST /api/login` with email and password returns a **Bearer token**.
2. Every other request sends the header `Authorization: Bearer <token>`.
3. `POST /api/logout` revokes the token that was used.

* Tokens are created by **Laravel Sanctum**. Only the **SHA-256 hash** of a token is stored (table `personal_access_tokens`); the token itself is shown once.
* A token **expires after 7 days** and is deleted when the user logs out, is deactivated, or is deleted by an administrator.
* A token only gets the **abilities of its owner's role** (least privilege):

| Role | Abilities |
|---|---|
| customer | `skills:read`, `workers:read`, `requests:read`, `requests:create` |
| worker | `skills:read`, `requests:read`, `requests:respond` |
| admin | `skills:read`, `workers:read`, `requests:read` (read-only) |

* The API uses the **same database security as the website**: middleware checks role and ability, and PostgreSQL **Row-Level Security**
  (policies on `job_requests`, `worker_profiles`, …) applies again, because `SetApiContext` tells the database whose token it is.
  Even a mistake in a controller cannot show a customer another customer's request.
* The token table itself is protected by RLS and column privileges (`database/sql/005_api_tokens.sql`): a token can only be created for the signed-in user,
  only the owner (or an admin) can delete it, and the application role may update only `last_used_at`, so abilities and hashes cannot be changed.

## Endpoints (Table 3)

| Method | Endpoint | Purpose | Token needed? | Ability / role |
|---|---|---|---|---|
| POST | `/api/login` | Log in, receive a Bearer token | **No** (10 attempts per minute) | – |
| GET | `/api/me` | Who am I (user, worker profile, token abilities) | Yes | any |
| POST | `/api/logout` | Revoke the current token | Yes | any |
| GET | `/api/skills` | List skills / service categories | Yes | `skills:read` |
| GET | `/api/workers` | Search workers (`q`, `skill`, `location`, `availability`, `min_rating`, `per_page`) | Yes | `workers:read`, customer or admin |
| GET | `/api/workers/{id}` | One worker: rating, rating breakdown, latest reviews | Yes | `workers:read`, customer or admin |
| GET | `/api/requests` | My job requests (customer: own, worker: assigned, admin: all), filter `status` | Yes | `requests:read` |
| GET | `/api/requests/{id}` | One job request, including the worker's answer | Yes | `requests:read`, must be involved |
| POST | `/api/requests` | Send a job request | Yes | `requests:create`, customer |
| PATCH | `/api/requests/{id}` | Worker accepts / rejects (reason required) / starts / completes | Yes | `requests:respond`, worker |
| PATCH | `/api/requests/{id}/cancel` | Customer cancels a pending request | Yes | `requests:create`, customer |

Status codes: `200` ok, `201` created, `401` missing/invalid/expired token, `403` not allowed (role, ability, not your request),
`404` not found (or hidden by Row-Level Security), `409` that status change is not allowed now, `422` validation error, `429` too many attempts.

## Try it (PowerShell)

```powershell
$base = "http://127.0.0.1:8000/api"
$login = Invoke-RestMethod -Method Post -Uri "$base/login" -ContentType "application/json" `
  -Body (@{ email = "customer@laborfinder.test"; password = "password"; device_name = "demo" } | ConvertTo-Json)
$h = @{ Authorization = "Bearer $($login.token)"; Accept = "application/json" }

Invoke-RestMethod -Uri "$base/me" -Headers $h
Invoke-RestMethod -Uri "$base/workers?location=Los%20Ba%C3%B1os&min_rating=4" -Headers $h
Invoke-RestMethod -Uri "$base/requests" -Headers $h
Invoke-RestMethod -Method Post -Uri "$base/logout" -Headers $h
```

Send a job request (customer):

```powershell
$body = @{ worker_id = 1; skill_id = 1; description = "Leaking pipe under the sink"; location = "Los Baños"; preferred_date = "2026-12-30" } | ConvertTo-Json
Invoke-RestMethod -Method Post -Uri "$base/requests" -Headers $h -ContentType "application/json; charset=utf-8" -Body $body
```

Reject a request (worker, reason required):

```powershell
Invoke-RestMethod -Method Patch -Uri "$base/requests/10" -Headers $h -ContentType "application/json" `
  -Body (@{ status = "rejected"; worker_note = "Fully booked that week" } | ConvertTo-Json)
```

With curl: `curl -H "Authorization: Bearer <token>" -H "Accept: application/json" http://127.0.0.1:8000/api/workers`

## Files

`routes/api.php` · `app/Http/Controllers/Api/*` · `app/Http/Resources/*` ·
`app/Http/Middleware/{ForceJsonResponse,SetApiContext,EnsureTokenCan}.php` · `database/sql/005_api_tokens.sql` · `tests/Feature/ApiTest.php`
