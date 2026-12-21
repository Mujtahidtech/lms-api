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

## 6. Round 2: Arabic/English errors, delete or stop anything, simpler sign-up

### Sign-up, login and names
- [x] Center and private-teacher sign-up need only `name`, `email`, `password`. Mobile, address, subject and the rest are optional.
- [x] Users of every role have one `name`. The center profile has one `name` and `address`, the teacher profile one `subject` (no `_ar`/`_en`). Course and lesson content keeps `_ar`/`_en`.
- [x] Supervisor, center, teacher and assistant log in with `email` + `password`. Students and guardians still use `login` (code or mobile).
- [x] Center teachers and assistants are created with an email (mobile optional).

### Error language
- [x] `lang/ar/validation.php`: Arabic text for every validation rule, plus Arabic field names (e.g. "حقل البريد الإلكتروني مطلوب.").
- [x] `lang/ar.json`: Arabic for every error message in the code (109 messages).
- [x] One place translates every error (`ApiResponse::error` and `App\Support\ApiExceptionRenderer`): Arabic by default, English with `Accept-Language: en`. `error.code` never changes.
- [x] Messages that contain values use placeholders, e.g. "باقتك لا تشمل هذه الميزة (has_live)."
- [x] 404 for unknown routes, 405 and 429 are translated too. 429 also returns `retry_after`.
- [x] Guard test: the build fails if an English error message in the code has no Arabic translation.

### Delete or stop anything
- [x] Accounts (supervisor): `POST admin/accounts/{id}/suspend`, `/activate`, `DELETE admin/accounts/{id}` (soft delete: locked out at once, tokens revoked), `POST admin/accounts/{id}/restore`, `GET users?trashed=only|with`.
- [x] On/off switch: `POST /{type}/{id}/disable` and `/enable` for plans, groups, units, chapters, lessons, question-banks, assignments and assistants. Switched-off content is hidden from students and kept for the owner.
- [x] New deletes: attendance record (and edit), guardian (list, unlink from a student, delete), conversation, exam attempt (student can retake), assignment submission (student can resubmit), unused access code (a redeemed one returns 409, disable it instead), push token.
- [x] Access codes: `enable` added next to `disable`. Enrollments: `activate` added next to `cancel`.
- [x] Payments: `POST payments/{id}/void` keeps the row (status `voided`), cancels the enrollment it paid for and refunds a wallet payment.
- [x] Delete plan is now in Postman folder 01 (create a plan, delete it, then 404).

### Checks
- [x] 146 Pest tests pass (22 new). Larastan level 5 clean. Pint clean.
- [x] Postman: 313 requests in 19 folders, recorded run on a fresh database **313/313 passed**. Every request has its saved example. Default examples are in Arabic; folder 15 adds English versions of the main errors.
- [x] New migration `2026_12_21_000009_soft_delete_accounts_and_toggles.php`. The phase-1 migration no longer adds `name_en`, `address_en` and `subject_en`. On an existing local database `php artisan migrate` is enough (the old columns stay unused); `php artisan migrate:fresh --seed` gives a clean schema but wipes the data.
- [ ] Nothing from this round is committed yet.
