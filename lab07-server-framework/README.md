# Lab 7 – Web Server Framework (services, API resources, auth, policies)

Extends Lab 6. Domain rules move into a service, a versioned JSON API is added, and users log in with roles.

## Versions
PHP 8.4 · Laravel 12 · Sanctum 4 · MySQL 8.4 · Node 22 · Vite 7 · Vue 3.5 · Bootstrap 5.3

## Setup
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # set DB_* in .env
php artisan migrate:fresh --seed
npm run build
php artisan serve
php artisan test
```
Seeded **fictional, local-only** accounts (password `password`): `organizer.a@example.test`, `organizer.b@example.test`, `student.a@example.test`, `student.b@example.test`.

## Where each task lives
| Task | File |
|---|---|
| 1 Domain service | `app/Services/RegistrationService.php` (open event, duplicate, capacity, transaction + row lock, logging). Injected via constructor in `RegistrationController` and `Api/V1/RegistrationController` |
| 2 Versioned API | `routes/api.php`, `app/Http/Controllers/Api/V1/*`, `app/Http/Resources/EventResource.php`, `RegistrationResource.php`, `app/Http/Requests/ListEventsRequest.php` (allowlisted `filter[q|category|available]`, `sort`, `page`, `per_page`) |
| 3 Authentication | `app/Http/Controllers/Auth/SessionController.php` (session regenerate on login, invalidate + new CSRF token on logout, generic error), `resources/views/auth/login.blade.php`. Sanctum `statefulApi()` lets the Vue app call the API with the session cookie |
| 4 Authorization | `app/Policies/EventPolicy.php`, `RegistrationPolicy.php`; `Gate::authorize` in every protected action, `can:manage` middleware on `/organizer`, `authorize()` in Form Requests |
| 5 Errors + logging | `bootstrap/app.php` (single JSON error renderer), `app/Http/Middleware/AssignCorrelationId.php`, `app/Exceptions/RegistrationConflictException.php` (409) |
| 6 Access matrix tests | `tests/Feature/Api/AccessMatrixTest.php`, `ErrorFormatTest.php`, `EventApiTest.php`, `tests/Feature/AuthTest.php` |

## API v1
| Method | Path | Who |
|---|---|---|
| GET | `/api/v1/events?filter[q]=&filter[category]=&filter[available]=1&sort=-starts_at&page=&per_page=` | anyone |
| GET | `/api/v1/events/{event}` | anyone (drafts: owner only, others 404) |
| POST | `/api/v1/events` | organizer |
| PUT/PATCH/DELETE | `/api/v1/events/{event}` | owning organizer |
| POST | `/api/v1/events/{event}/registrations` | student (self) |
| GET | `/api/v1/me/registrations` | student |
| GET | `/api/v1/registrations/{id}` | owning student or event owner |
| DELETE | `/api/v1/registrations/{id}` | owning student |

Sort allowlist: `starts_at, title, capacity` (prefix `-` for descending). Anything else → 422. Dates are ISO 8601.

### Error shape (all JSON failures)
```json
{ "status": 409, "code": "conflict", "message": "This event is full.", "correlation_id": "3a05…", "errors": { } }
```
`errors` only on 422. Codes: `unauthenticated` 401, `forbidden` 403, `not_found` 404, `conflict` 409, `validation_failed` 422, `server_error` 500. Stack traces are never returned. Every response has an `X-Correlation-ID` header, also attached to every log line.

### Logging
`registration.created|cancelled`, `event.created|updated|deleted`, `auth.login|logout` with `user_id` / resource IDs only — no passwords, tokens, session IDs, emails or request bodies.

## Access matrix
| Action | Guest | Student A | Student B | Organizer (owner) | Organizer (non-owner) |
|---|---|---|---|---|---|
| List / view published events | ✅ | ✅ | ✅ | ✅ | ✅ |
| View draft event | 404 | 404 | 404 | ✅ | 404 |
| Create event | 401 | 403 | 403 | ✅ | ✅ (becomes owner) |
| Update / delete event | 401 | 403 | 403 | ✅ | 403 |
| Register for event | 401 | ✅ (self) | ✅ (self) | 403 | 403 |
| List own registrations | 401 | own only | own only | 403 | 403 |
| View A's registration | 401 | ✅ | 403 | ✅ | 403 |
| Cancel A's registration | 401 | ✅ | 403 | 403 | 403 |
| `/organizer/*` web area | → login | 403 | 403 | own events | own events; others' 403 |

All rows are covered by `AccessMatrixTest` (51 tests total pass).
