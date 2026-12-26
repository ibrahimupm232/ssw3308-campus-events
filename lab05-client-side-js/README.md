# Lab 5 – Client-side Scripting (ES modules + Vite)

Extends Lab 4. Bootstrap now comes from npm via Vite; JavaScript is split into modules and only *enhances* the server-rendered pages.

## Versions
PHP 8.4 · Laravel 12 · MySQL 8.4 · Node 22 · npm 9+ · Vite 7 · Bootstrap 5.3 (npm)

## Setup
```bash
composer install
npm install
cp .env.example .env && php artisan key:generate   # set DB_* in .env
php artisan migrate:fresh --seed
npm run build          # or: npm run dev  (during development)
php artisan serve
php artisan test
```

## Where each task lives
| Task | File |
|---|---|
| 1 Modules | `resources/js/app.js`, `modules/api.js`, `modules/event-filter.js`, `modules/registration-form.js` — `addEventListener` + `data-*` only, no inline handlers, no globals |
| 2 Progressive filter | `event-filter.js` + `resources/views/events/index.blade.php` (`data-event-card`, `aria-live` status). Server fallback: `EventController@index` (`q`, `category`, `available`) |
| 3 Form enhancement | `registration-form.js` (counter, hints, attendance details), error-summary focus in `app.js`. Native `required`/`maxlength` and the Form Request are kept |
| 4 Availability | `GET /events/{event}/availability` → `EventController@availability`; `api.js` checks `response.ok`, handles bad JSON; `AbortController` cancels stale requests |
| 5 Failure modes | `manual-test.md`, `tests/Feature/AvailabilityTest.php` |

## Safety
User text is written with `textContent`, never `innerHTML`.
