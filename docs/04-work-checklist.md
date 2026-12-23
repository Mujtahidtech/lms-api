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


## 7. Round 3: httpOnly cookie auth, optional sign-up fields

- [x] Sign-up and login for every role set the token in the httpOnly cookie `mujtahid_token`; browsers from `FRONTEND_URLS` get no token in the body. Details in `docs/05-auth-cookie.md`.
- [x] The cookie signs every request; logout clears it; a revoked token's cookie is cleared on 401.
- [x] CSRF: cookie requests that change data must come from an allowed Origin (403 `CSRF_ORIGIN_MISMATCH`). CORS allows credentials only for those origins (`config/cors.php`).
- [x] Mobile apps and Postman keep using the Bearer token from the body.
- [x] Supervisor sign-up saves `mobile`, `governorate`, `locale` when sent; center and teacher sign-up accept `locale` (default `ar`).
- [x] 153 tests pass. Postman: 314 requests, 314/314 passed; the new "Login supervisor (web browser: httpOnly cookie)" example shows the redacted Set-Cookie header.

## 8. Round 4: Cloudflare R2 storage

- [x] New `r2` disk (S3-compatible, private bucket) and `league/flysystem-aws-s3-v3`. `LMS_UPLOAD_DISK` defaults to `r2`.
- [x] Every upload, download and delete goes through `App\Support\FileStorage`.
- [x] Media links keep the API access check and signature, then redirect (302) to a presigned R2 link. Bytes never pass through Laravel.
- [x] Chat video thumbnails work on R2 (temporary local copy for ffmpeg, thumbnail uploaded back).
- [x] Uploaded lesson videos report `provider: "r2"`.
- [x] 156 tests pass (3 new R2 tests with a faked R2 disk). Setup in `docs/06-r2-storage.md`.
- [ ] Fill the `R2_*` keys in `.env` (not done: needs your Cloudflare account).
- [ ] Postman examples for media links were recorded on the local disk (200 stream). On R2 the same links answer 302.

## 9. Round 5: cookie-only by default

- [x] Sign-up and login never return the token in the body, for any client. Native mobile apps opt in with `X-Auth-Mode: token`.
- [x] Login and sign-up ignore an old cookie (fixes 403 `CSRF_ORIGIN_MISMATCH` on login in Postman).
- [x] CSRF check refuses only a wrong Origin/Referer; clients without either (Postman, curl, mobile) pass.
- [x] Postman reads each role's token from the `mujtahid_token` cookie. Recorded run 314/314 passed. 158 tests pass.

## 10. Round 6: Arabic + English for every role's data (name stays one field)

- [x] All roles: `governorate_ar` / `governorate_en`. Center: `address_ar/_en`, `grade_levels_ar/_en`. Teacher: `subject_ar/_en`, `grade_levels_ar/_en`.
- [x] Content labels that were still single-language: course and group `grade_level_ar/_en`, question bank `subject_ar/_en`, live session `title_ar/_en` (at least one required).
- [x] Responses return `field_ar`, `field_en` and `field` resolved by `Accept-Language` (falls back to the other language). Helper: `App\Support\Bilingual`.
- [x] `name` stays one field for every role (users and centers).
- [x] New `PUT /auth/me`: every role (student, guardian and assistant included) edits its own name, mobile, governorate (ar/en) and language.
- [x] Teacher directory filters `subject` and `governorate` search both languages.
- [x] Migration `2026_12_21_000010_bilingual_profiles_and_labels.php` renames the old column to `_ar` (data kept) and adds `_en`; safe to re-run on databases with older columns.
- [x] Free text written in the moment stays one field: chat messages, comments, essay answers, submission notes, feedback, grader notes, attendance notes, payment and void notes, rejection reasons.
- [x] 161 tests pass. Postman 316/316 passed (at the time).

## 11. Round 7: direct R2 links and lesson lists

- [x] Playback and download links are the presigned Cloudflare R2 links themselves (lesson files, chat attachments, assignment files, submissions), not `http://<api-host>/api/v1/media/...`. The API still checks access before it gives a link, and links expire.
- [x] With `LMS_UPLOAD_DISK=local` the links stay API signed routes; the old signed routes keep working (they redirect to R2).
- [x] Upload response (`POST /lessons/{id}/assets`) returns `playback` with the link right away.
- [x] New: `GET /courses/{id}/lessons` (`?unit_id=`, `?chapter_id=`, `?type=`), `GET /units/{id}/lessons`, `GET /chapters/{id}/lessons`. Students get only switched-on lessons with `is_locked`, `lock_reason`, `is_completed`, `watched_percentage`.
- [x] New: `GET /lessons/{id}/assets`: the lesson's files, each with a playback link; refused (403) for a locked lesson.
- [x] Checked against the real R2 bucket: the link is on `r2.cloudflarestorage.com`, range request 206, full file 200.
- [x] 163 tests pass. Postman 323/323 passed.

## 12. Postman files check

- [x] Collection, environment and run results are valid JSON (Postman v2.1); 323 requests, each with a saved response; every request matches an API route (the two that do not are the intended 404 and 405 tests).
- [x] Every variable the collection uses is in the environment; all 325 scripts parse.
- [x] File fields now point at sample files in `postman/files/` (CSV import, MP4, PNG, two PDFs), so no file needs picking by hand. Postman needs its Working directory set to the `postman` folder once.
- [x] Requests that expect 401 with no token turn off Postman's cookie jar, so the sign-in cookie cannot turn them into 200.
- [x] No tokens, admin secret, URL signatures or local paths in the saved files. Postman 323/323 passed with the real sample files.


## 13. Live server check and fixes

- [x] Full collection run on https://lms-api.mujtahid.tech: 323/323 passed, video upload to R2 included. Findings in `docs/07-live-check-report.md`.
- [x] A signed-out request always gets 401 JSON, also without `Accept: application/json` (it was a 500).
- [x] Question images come back as `image_url` (exam paper included) and students' photo answers as `answer_image_url`.
- [x] 171 tests pass. Postman 324/324 passed.
