# Lab 8 – Web Security (review and hardening)

Final version of the Campus Events Portal: everything from Labs 1–7, reviewed and hardened.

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
composer audit && npm audit
```
Seeded fictional local accounts (password `password`): `organizer.a@example.test`, `organizer.b@example.test`, `student.a@example.test`, `student.b@example.test`.

## Deliverables
| Task | File |
|---|---|
| 1 Threat model | `SECURITY-REVIEW.md` §1–3 (14 threats, prioritised, each High → control + test) |
| 2 Input/output/CSRF audit | `SECURITY-REVIEW.md` §4, `tests/Feature/SecurityTest.php` (missing CSRF token → 419, XSS escaping, CSP) |
| 3 Auth hardening | Login throttling in `app/Http/Controllers/Auth/SessionController.php`, API rate limit in `AppServiceProvider`, session flags in `.env.example`, ID-tampering tests in `SecurityTest.php` + Lab 7 `AccessMatrixTest` re-run |
| 4 Config + dependencies | `.gitignore` (env files, dumps, sqlite, logs), `.env.example` placeholders, audit results in `SECURITY-REVIEW.md` §5 |
| 5 Production controls | `deployment-checklist.md` |
| Extra | `app/Http/Middleware/SecurityHeaders.php` (CSP, nosniff, frame DENY, referrer, HSTS on HTTPS), `trustHosts` via `APP_TRUSTED_HOSTS` |

## Results
- `php artisan test`: **66 passed**
- `composer audit`: no advisories · `npm audit`: 0 vulnerabilities
- Production config documents `APP_DEBUG=false`; unauthorized direct requests are denied even when the UI is bypassed (see access matrix in Lab 7 README).
