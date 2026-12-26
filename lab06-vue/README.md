# Lab 6 – Web Client Framework (Vue 3 in Laravel)

Extends Lab 5. A Vue 3 "Event explorer" is mounted on one Blade page and talks to Laravel through a JSON contract.

## Versions
PHP 8.4 · Laravel 12 · MySQL 8.4 · Node 22 · Vite 7 · Vue 3.5 · Bootstrap 5.3

## Setup
```bash
composer install && npm install
cp .env.example .env && php artisan key:generate   # set DB_* in .env
php artisan migrate:fresh --seed
npm run build
php artisan serve        # open /explorer
php artisan test
```

## Mounting (Task 1)
`resources/views/explorer.blade.php` renders one `<div id="event-explorer">` with `data-api-base` and `data-categories`; the CSRF token comes from `<meta name="csrf-token">` in the layout. `resources/js/vue/main.js` reads that config, creates the API client and mounts Vue. Vue owns everything inside the div.

## Component tree (Task 2)
```
EventExplorer.vue            state owner: filters, events, meta, status, selectedId
├── FilterPanel.vue          props: modelValue, categories   emits: update:modelValue (new object, never mutates prop)
├── EventCard.vue  (v-for, :key="event.id")
│                            props: event (validated), selected   emits: select(id), register(id)
└── RegistrationPanel.vue    props: event   emits: registered({ eventId, seatsLeft })
services/events-api.js       fetch wrapper, injected as "eventsApi"
```

## JSON contract
| Request | Response |
|---|---|
| `GET /explorer/events?q=&category=&available=1&page=` | `200 { data: [{id,title,description,category,starts_at (ISO 8601),venue,capacity,seats_left}], meta: {current_page,last_page,total} }`, `422` on unknown category |
| `POST /registrations` (JSON, `X-CSRF-TOKEN`) | `201 { data: {id,event_id}, seats_left }` · `422 { message, errors: {field: [msg]} }` · `419` expired CSRF |

Server validation (`StoreRegistrationRequest`) stays authoritative; client hints are only hints.

## Behaviour (Tasks 3–4)
- Loading spinner, empty message, error alert with **Try again** button.
- Filters sync to the URL (`pushState`; `replaceState` while typing). Reload and browser Back restore them (`popstate`).
- Stale list requests are aborted with `AbortController`.
- 422 errors map to fields by key; the summary gets focus and is announced (`role="alert"`).
- On success the card's seat count updates without reloading.

## Verification (Task 5)
| Test | Expected | Actual |
|---|---|---|
| Open `/explorer` | Spinner then cards | Pass |
| Stop MySQL / block request in DevTools | Error alert + Try again; retry recovers | Pass |
| Search "Futsal", category Club | URL `?q=Futsal&category=club`, 2 cards | Pass |
| Reload / Back | Filters restored from URL | Pass |
| Submit empty registration | 422 → "Please check: Full name, Email, Attendance mode, Terms", focus on summary | Pass |
| Valid registration | "You are registered…", seats 18 → 17 without reload | Pass |
| Keyboard only, 200% zoom | All controls reachable, visible focus, layout stacks | Pass |
| Console | No Vue warnings, no uncaught errors (only the expected 422 network line) | Pass |

Automated: `tests/Feature/ExplorerApiTest.php`.
