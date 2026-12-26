# Lab 3 – Server Programming (Laravel 12)

Campus Events Portal: request → route → controller → Blade response, with Form Request validation.

## Versions
PHP 8.4 · Composer 2 · Laravel 12 · Bootstrap 5.3.3 (CDN)

## Setup
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan serve        # http://127.0.0.1:8000
php artisan test
php artisan route:list --except-vendor
```
`.env` is git-ignored. No database is needed yet (events are a fictional array in `app/Support/EventCatalog.php`).

## Where each task lives
| Task | File |
|---|---|
| 1 Project + config | `.env.example`, this README |
| 2 Named routes | `routes/web.php` — `events.index` (GET /), `events.show` (GET /events/{event}, numeric), `registrations.store` (POST /registrations) |
| 2 Controllers | `app/Http/Controllers/EventController.php`, `RegistrationController.php` |
| 3 Blade | `resources/views/layouts/app.blade.php`, `events/index`, `events/show`, `errors/404.blade.php` |
| 4 Validation | `app/Http/Requests/StoreRegistrationRequest.php`, `registrations/_form.blade.php` (old input + per-field errors), `registrations/confirmation.blade.php` |
| 5 Tests | `tests/Feature/EventPageTest.php` |

## Manual tests
| Test | Expected | Actual |
|---|---|---|
| GET / | 200, three events listed | Pass |
| GET /events/2 | 200, Robotics Club Open Day | Pass |
| GET /events/999 | Friendly 404 page | Pass |
| Submit form empty | Redirect back, errors per field, name kept | Pass |
| Submit valid form | Confirmation page | Pass |
| Name `<script>` | Shown as text (escaped) | Pass |
