# Lab 4 – CRUD Operations (Eloquent + MySQL 8.4)

Extends Lab 3. Events and registrations now live in MySQL; organizers get full CRUD.

## Versions
PHP 8.4 · Composer 2 · Laravel 12 · MySQL 8.4 LTS (InnoDB) · Bootstrap 5.3.3 (CDN)

## Setup
```bash
composer install
cp .env.example .env            # then set DB_PASSWORD in .env only
php artisan key:generate
mysql -u root -p < docs/mysql-setup.sql   # creates DB + least-privilege user
php artisan migrate:status
php artisan migrate:fresh --seed
php artisan serve
php artisan test                # uses in-memory SQLite, creates its own data
```

## Where each task lives
| Task | File |
|---|---|
| 1 MySQL connection | `.env.example` (placeholders), `docs/mysql-setup.sql` |
| 2 Schema | `database/migrations/2027_01_01_000001_create_events_table.php`, `..._000002_create_registrations_table.php` |
| 3 Models + seed | `app/Models/Event.php`, `Registration.php`, `database/factories/*`, `database/seeders/DatabaseSeeder.php` (13 events: published/draft/cancelled, one exactly full) |
| 4 CRUD | `app/Http/Controllers/Organizer/EventController.php`, `app/Http/Requests/SaveEventRequest.php`, `resources/views/organizer/events/*` (pagination keeps filters, flash messages, delete confirmation modal) |
| 5 Integrity | `app/Http/Controllers/RegistrationController.php` (transaction + `lockForUpdate`), `StoreRegistrationRequest.php` |
| 6 Tests | `tests/Feature/EventCrudTest.php`, `tests/Feature/EventPageTest.php` |

## Design decisions
- `registrations.event_id` → `events.id` **ON DELETE CASCADE**: deleting an event deletes its registrations, so no orphans.
- `UNIQUE(event_id, email)`: one registration per email per event, enforced by the DB even if validation is bypassed.
- Capacity is checked inside a transaction with a row lock on the event; a second check after the insert rolls back on failure.
- Event capacity can't be edited below the number already registered.

## Verified on MySQL 8.4
`php artisan migrate:fresh --seed` runs cleanly. `SHOW CREATE TABLE registrations` shows InnoDB, the unique key and the cascading FK. No event has more registrations than capacity.

## Manual tests
| Test | Expected | Actual |
|---|---|---|
| Create event with valid data | Redirect to detail, "Event created." | Pass |
| Create with empty title / capacity 0 | Form shown again with errors, values kept | Pass |
| Edit event | "Event updated." | Pass |
| Delete → modal → confirm | "Event deleted.", registrations gone | Pass |
| Register twice same email | "already registered" error | Pass |
| Register for full event | "This event is full." | Pass |
