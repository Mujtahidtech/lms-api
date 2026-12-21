# Work checklist

Status of the Mujtahid LMS v2 backend on 2026-12-21. `[x]` = done and checked, `[ ]` = still open.

## 1. Pending accounts get view-only access

- [x] Sign-up (`POST /auth/center/register`, `POST /auth/teacher/register`) returns a token straight away with `access: "view_only"`.
- [x] A pending account can log in. `/auth/me` and `/auth/login` show `status: "pending"`, `access: "view_only"`.
- [x] Pending accounts can read (GET) everything their role allows. They see their own data, which is empty until approval.
- [x] Every change (POST, PUT, PATCH, DELETE) returns 403 `ACCOUNT_PENDING_APPROVAL` with `errors.access = "view_only"`.
- [x] Exceptions: onboarding (`PUT /onboarding/*`) and logout stay open, so the owner can finish the profile while waiting.
- [x] After the supervisor approves, the same token gets full access (`access: "full"`). No new login is needed.
- [x] Rejected accounts get 403 `ACCOUNT_REJECTED`, and suspended accounts get 403 `ACCOUNT_SUSPENDED`, on both login and existing tokens.
- [x] Covered by `tests/Feature/Auth/PendingViewOnlyAccessTest.php`, the unit tests in `tests/Unit/Identity`, and the Postman error-case folder.

## 2. Unit tests for every module

124 tests pass (87 unit + 37 feature). Run with `php artisan test`.

| Module | Unit test file | What it covers |
|---|---|---|
| Support | `tests/Unit/Support/SupportTest.php` | Response envelope, pagination, per_page limits, locale middleware, bilingual fields, Access ownership rules and assistant permissions, CSV reading |
| Identity | `tests/Unit/Identity/IdentityTest.php` | Login by email/mobile/slug, wrong password, pending/rejected/suspended, device limit and blocked devices, view-only middleware for every HTTP method |
| Tenancy + Academics | `tests/Unit/Tenancy/TenancyAcademicsTest.php` | Center/teacher registration, approve/reject rules, center teachers, student creation (slug, password, siblings), plan student limit, guardians |
| Subscriptions | `tests/Unit/Subscriptions/SubscriptionsTest.php` | Plan prices, custom features, grant/trial, checkout and renewal queueing, features and limits, expiry → past_due → suspended, feature-gate middleware |
| Team + Learning + Commerce | `tests/Unit/Learning/LearningCommerceTeamTest.php` | Groups and group-chat sync, lesson order, every lesson lock code, free previews, catalog, signed media URLs, sibling discount, enrollment extension and expiry, owner check, payments, wallet and overdraft |
| Assessments + Engagement + Chat | `tests/Unit/Assessments/AssessmentsEngagementChatTest.php` | Exam window, auto + essay grading with point caps, attempts, close-time cap, late answers, group exams, hidden answers, notification channels and family alerts, direct and group chat rules, unread counts, mute, Jitsi links |

- [x] Feature tests per phase are still in `tests/Feature/Lms` (Phases 1–8 plus rate limiting).
- [x] Larastan level 5: 0 errors. Pint: clean.

## 3. Postman collection tested, with every response saved

- [x] `postman/Mujtahid-LMS-v2.postman_collection.json`: 254 requests in 17 folders, covering every API route.
- [x] Folder 15 has the error cases: 401, 402, 403, 404, 405, 409, 422, 429.
- [x] Recorded run in order on a fresh database: **254/254 passed**.
- [x] Every request has its real response saved as a Postman example (status code + body).
- [x] `postman/run-results.json`: every request with the body sent, the status, the expected status, the error code and the full response body.
- [x] `docs/postman-run-report.md`: status-code summary, error-code summary, and a table of every request with its result.
- [x] Tokens, passwords and URL signatures are replaced with placeholders in all saved data.
- [x] `postman/Mujtahid-LMS-v2.postman_environment.json`: 77 variables, one token per role.

## 4. Bugs found and fixed during this work

- [x] Login refused pending accounts through the final "not active" check. Now only suspended accounts are refused there.
- [x] Found in the earlier round, still covered by tests: partial course update demanded `price_cents`; chat unread count; group member key; course tree duplicates.

## 5. Still open (needs you)

- [ ] Fill `PUSHER_*` in `.env` and set `BROADCAST_CONNECTION=pusher` for real-time chat.
- [ ] Run `php artisan queue:work` (chat video processing) and `php artisan schedule:work` or a cron job (subscription expiry, enrollment expiry, daily notifications).
- [ ] Confirm the live video provider. Jitsi is the current default.
- [ ] Use Redis (or another non-database cache) in production. With the database cache store, a rate-limit window that has just expired can miss one hit.
- [ ] In the Postman Runner, set a delay of about 4000 ms: login and sign-up allow 15 calls a minute per IP.
- [ ] Nothing is committed yet.
