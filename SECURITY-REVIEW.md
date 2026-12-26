# Security review – Campus Events Portal (Lab 8)

## 1. Scope and assets
| Asset | Why it matters |
|---|---|
| User accounts (email, password hash, role) | Account takeover, privilege escalation |
| Registrations (name, email, event) | Personal data; one student must not see/alter another's |
| Events owned by organizers | Integrity: only the owner may change/delete |
| Session cookie / CSRF token | Holding them = acting as the user |
| MySQL database + credentials | Everything above in one place |
| `.env` (APP_KEY, DB password) | APP_KEY decrypts cookies; DB password gives full data access |

## 2. Entry points and trust boundaries
```
Browser (untrusted)  ──HTTPS──►  Laravel (trusted)  ──TCP──►  MySQL (trusted, least-privilege user)
  Blade pages / forms              routes → middleware → Form Request → policy → service
  Vue explorer (fetch + CSRF)      /api/v1/* (Sanctum session or token)
```
Entry points: `/login`, `/logout`, `POST /registrations`, `/organizer/events/*` (CRUD), `/explorer/events`, `/events/{id}/availability`, `/api/v1/*`.
Everything that crosses from the browser into Laravel is untrusted, including hidden fields, IDs in URLs, JSON bodies and headers (e.g. `X-Correlation-ID`).

## 3. Prioritised threats
Likelihood (L) and Impact (I) on 1–3; Risk = L×I.

| # | Threat (STRIDE) | Where | L | I | Risk | Control | Test |
|---|---|---|---|---|---|---|---|
| T1 | **IDOR**: student reads/cancels another student's registration by changing the ID (Info disclosure / Tampering) | `/api/v1/registrations/{id}` | 3 | 3 | **9 High** | `RegistrationPolicy::view/delete`, `Gate::authorize` in controller | `SecurityTest::test_student_cannot_read_or_cancel_another_students_registration_by_id`, `AccessMatrixTest` |
| T2 | **Organizer edits/deletes another organizer's event** (Tampering, Elevation) | `/organizer/events/{id}`, `/api/v1/events/{id}` | 3 | 3 | **9 High** | `EventPolicy::update/delete` (ownership), `SaveEventRequest::authorize`, `can:manage` middleware | `test_organizer_cannot_edit_another_organizers_event_by_changing_the_id`, `AccessMatrixTest::test_non_owner_organizer_cannot_update_or_delete` |
| T3 | **Stored XSS** via event title/description or badge name (Tampering) | Blade + Vue rendering | 2 | 3 | **6 High** | Blade `{{ }}` only (no `{!! !!}`), Vue text interpolation (no `v-html`), JS uses `textContent`; CSP `script-src 'self'` | `test_user_content_is_escaped_in_blade`, `test_html_responses_send_security_headers_and_csp`, Lab 3 `test_user_input_is_escaped` |
| T4 | **CSRF**: malicious site makes a logged-in user register/delete/logout (Tampering) | all POST/PUT/DELETE web routes | 2 | 3 | **6 High** | `ValidateCsrfToken` (web group), `X-CSRF-TOKEN` header from Vue, `SameSite=Lax` cookie | `test_state_change_without_csrf_token_is_rejected`, `test_logout_requires_csrf_token` |
| T5 | **Credential stuffing / brute force** on login (Spoofing) | `POST /login` | 3 | 2 | **6 High** | 5 attempts / minute per email+IP (`RateLimiter`), generic error message, bcrypt hashing; API limited to 60/min | `test_login_is_throttled_after_five_failures`, `test_api_is_rate_limited`, `AuthTest::test_wrong_password_and_unknown_email_give_the_same_message` |
| T6 | **Privilege escalation via mass assignment** (`role=organizer`, `organizer_id`, `user_id` in body) | registration, user, event create | 2 | 3 | **6 High** | `role` not fillable; `organizer_id` set from `$request->user()`; `user_id`/email taken from the session in `RegistrationService`; Form Requests use `validated()` only | `test_role_cannot_be_mass_assigned`, `test_registering_cannot_be_done_on_behalf_of_another_user`, `test_organizer_cannot_assign_event_to_someone_else` |
| T7 | **Session fixation / hijacking** (Spoofing) | login/logout, cookies | 2 | 3 | **6 High** | `session()->regenerate()` on login, `invalidate()` + `regenerateToken()` on logout, HttpOnly, `SESSION_SECURE_COOKIE=true` in production, HSTS on HTTPS | `test_session_is_regenerated_on_login_and_invalidated_on_logout`, `test_session_cookie_flags` |
| T8 | **Overbooking / race condition** on last seat (Tampering) | `RegistrationService::register` | 2 | 2 | 4 Medium | Transaction + `lockForUpdate()`, post-insert check, DB `UNIQUE(event_id,user_id)` and `UNIQUE(event_id,email)` | Lab 4 `test_transaction_rolls_back_when_second_operation_fails`, `test_duplicate_and_full_registrations_return_409` |
| T9 | **Information leakage** in errors (stack traces, SQL, secrets) (Info disclosure) | exception handler | 2 | 2 | 4 Medium | Single JSON error renderer (no trace even with debug on), `APP_DEBUG=false` in production, correlation ID instead of details | `ErrorFormatTest::test_500_hides_stack_trace_even_in_debug` |
| T10 | **SQL injection** via search/sort (Tampering) | `q`, `sort`, `filter[*]` | 1 | 3 | 3 Medium | Eloquent bindings everywhere; `sort` allowlisted; `filter` keys allowlisted (`array:q,category,available`) | `EventApiTest::test_unsupported_sort_and_filter_are_rejected` |
| T11 | **Secrets in Git** (.env, dumps, logs) | repository | 1 | 3 | 3 Medium | `.gitignore` covers `.env*`, dumps, sqlite, logs; `.env.example` has placeholders only | Manual: `git ls-files | grep -E '\.env$|\.sql|\.log'` returns nothing |
| T12 | **Personal data in logs** | `Log::info` calls | 2 | 1 | 2 Low | Log only IDs (`user_id`, `event_id`, `registration_id`) + correlation ID | `ErrorFormatTest::test_registration_log_has_ids_but_no_personal_data` |
| T13 | **Clickjacking** of organizer delete button | browser | 1 | 2 | 2 Low | `X-Frame-Options: DENY`, CSP `frame-ancestors 'none'` | `test_html_responses_send_security_headers_and_csp` |
| T14 | **Host header poisoning** (password-reset links etc.) | production | 1 | 2 | 2 Low | `APP_TRUSTED_HOSTS` → `trustHosts()` | deployment-checklist.md |

Every **High** risk (T1–T7) is linked to a control and an automated test above.

## 4. Input / output / request audit (Task 2)
| Check | Result |
|---|---|
| Every write uses a Form Request and `validated()` | ✅ `StoreRegistrationRequest`, `SaveEventRequest`, `ListEventsRequest`, login `validate()` |
| Type, length, range rules | ✅ e.g. title ≤150, capacity 1–5000 and ≥ current registrations, `starts_at after:now`, enums via `Rule::in` |
| Ownership checked server-side | ✅ policies + `Gate::authorize`; `authorize()` in Form Requests |
| Blade escaped output | ✅ `grep -rn '{!!' resources/` → nothing |
| No `v-html` / `innerHTML` with user text | ✅ `grep -rn 'v-html\|innerHTML' resources/js` → only a comment |
| CSRF on state changes | ✅ web group middleware; missing-token request → 419 (tested) |

## 5. Dependency audit (Task 4)
| Command | Date | Result | Action |
|---|---|---|---|
| `composer audit` | 2026-12-27 | No security vulnerability advisories found | none |
| `npm audit` | 2026-12-27 | found 0 vulnerabilities | none |

Re-run both before each release; any High finding must be upgraded or written up here with a justification.

## 6. Residual risks / before real users
- Add email verification and password reset (with throttling) before opening sign-up.
- Add a privacy notice and data-retention job (delete registrations N months after the event).
- Consider MFA for organizer accounts.
- Run behind HTTPS only; set up centralized log storage with access control.
