# Build Phases — Compressed Plan (Single DB, no multi-tenancy)

Source: `02-backend-full-architecture-and-apis.md`. Goal: finish the backend fast in **7 phases**. Each phase ends with migrations, models, policies, routes, Form Requests, Resources, and feature tests. Nothing waits for a later phase.

**Confirmed choices**
- Video: local storage with Laravel signed URLs first. Bunny/VdoCipher come later behind a `VideoProvider` interface.
- Subscription payment: cash/manual only, activated by the supervisor. No online gateway yet.
- Excel: CSV and XLSX through `openspout/openspout`.
- Chat real-time: Pusher, through Laravel Broadcasting.
- Chat: teacher ↔ student 1:1 and one group chat per group. Assistants with `chat.reply` can join. No student ↔ student chat.
- Video: video attachments in messages **and** live video sessions.
- Live video provider: **still open**. It's built behind a `LiveProvider` interface; the plan assumes Jitsi until you choose.

---

## Core decision: one database, ownership by ID

Every database-per-tenant idea in doc 02 is replaced with plain columns in one database:

| Doc 02 concept | Replaced by |
|---|---|
| `tenants` table + `db_name` | Existing `centers` and `teachers` tables (already built). A teacher with `center_id = null` is an independent teacher. |
| `tenant_{id}` databases | Same tables in the main DB, each with **`center_id` (nullable) + `teacher_id`** |
| `tenant_user_directory` | Dropped. Use `students.center_id/teacher_id`, `assistants.center_id/teacher_id` |
| `X-Tenant-Id` header | Dropped. Scope comes from the logged-in user |
| `guardian_student_links.tenant_id` | Dropped. Keep the existing `guardian_student` pivot |
| Subscription per tenant | `subscriptions.subscriber_type/subscriber_id` (morph: `Center` or `Teacher`) |
| `student_device_limit` on tenant | Column on `centers` and `teachers` |

**Scoping rule (one trait, `BelongsToOwner`)**
- Center user → sees rows where `center_id = their center`.
- Teacher → rows where `teacher_id = them`.
- Assistant → rows of the center or teacher that created them, limited by permissions.
- Student → only their own rows and the courses they are enrolled in.
- Supervisor → no scope.

Existing code is kept as is: auth, center and teacher registration, approvals, directory, `POST /students`, and `POST /guardians`.

---

## Phase 1 — Foundation, Onboarding & Devices

**Tables**
- Alter `users`: add `slug`, `governorate`, `locale` (if missing).
- Alter `centers` and `teachers`: `name_ar/en`, `address_ar/en`, `subject_ar/en`, `student_device_limit`, `onboarding_completed_at`.
- New: `user_devices`.

**Code**
- `BelongsToOwner` trait and global scope.
- `SetLocale` middleware for `Accept-Language`.
- Device check inside `LoginAction`. Students are blocked when they exceed the limit.

**Endpoints**
- `PUT /onboarding/center`
- `PUT /onboarding/teacher`
- `GET /auth/devices`
- `DELETE /auth/devices/{device}`

---

## Phase 2 — Plans, Subscriptions & Feature Gating

**Tables**
- `plans`: `prices` json and `features` json.
- `subscriptions`: morph subscriber, `price_key`, `custom_features`, `status`, dates, `payment_method`.

**Code**
- `SubscriptionService::features($owner)` merges plan features with `custom_features`.
- Middleware `feature:has_chapters`, `feature:has_assistants`, and so on.
- `LimitGuard` for `max_students` (`-1` means unlimited).
- Approve endpoint upgrade: optional `plan_id`, `price_key`, `trial_days` create the subscription.
- Daily scheduled command moves subscriptions through `trialing → active → past_due` (grace period) `→ suspended`.

**Endpoints**
- `GET/POST /plans`
- `PUT/DELETE /plans/{plan}`
- `GET /subscriptions/current`
- `POST /subscriptions/checkout`: cash/manual first; online gateway is a stub.
- `PUT /admin/subscriptions/{id}/custom-features`

---

## Phase 3 — Team, Groups, Students & Guardians

**Tables**
- `assistants`: `center_id`, `teacher_id`, `user_id`, `permissions` json, `is_active`.
- `groups` and `group_members`.
- Alter `students`: `slug`, `sibling_group_code`, `wallet_balance_cents`.

**Code**
- Assistant logs use **spatie/activitylog**, which is already installed. No custom `assistant_logs` table.
- `assistant.can:attendance.take` style permission middleware.
- Auto-generate student `slug` and `password`.

**Endpoints**
- Remaining center teacher CRUD: `PUT/DELETE`.
- `/assistants`: CRUD and `/logs`.
- `/groups`: CRUD and `/members`.
- `/students/{id}`: `GET/PUT/DELETE`.
- `/students/import/preview|confirm`.
- `/students/export`.

---

## Phase 4 — Courses & Content (with protected video)

**Tables**
- `courses`, `units`, `chapters`, `lessons`
- `lesson_assets`, `lesson_notes`, `lesson_comments`, `lesson_progress`

**Code**
- Course tree endpoint.
- `sequential_lock`: the next lesson stays locked until the previous one is completed.
- `available_at` gate.
- Free preview.
- Signed URL: Laravel `temporaryUrl` for local files. A Bunny/VdoCipher driver goes behind an interface, and a watermark payload (student name and code) is returned.

**Endpoints**
- Everything in doc 02 §4, plus these missing ones:
  - `GET /courses/{course}/tree`: units → chapters → lessons
  - `GET /my/courses`: student enrollments

---

## Phase 5 — Billing: Access Codes, Wallet, Enrollments, Payments

**Tables**
- `access_codes`, `enrollments`, `wallet_transactions`, `payments`
- `invoices` is merged into `payments`: each payment is its own invoice and gets a `number` column.

**Code**
- All money changes run inside DB transactions with `lockForUpdate`.
- Redeem a code → either an enrollment or a wallet credit.
- Sibling discount: percentage stored on the course.

**Endpoints**
- Everything in doc 02 §5, plus this missing one:
  - `POST /courses/{course}/purchase`: pay from the wallet

---

## Phase 6 — Assessments: Exams & Assignments

**Tables**
- `question_banks`, `questions`, `question_options`
- **`exam_questions` pivot** (missing in doc 02): `exam_id`, `question_id`, `points`, `sort`
- `exams`, `exam_attempts`, `attempt_answers`
- `assignments`, `assignment_submissions`

**Code**
- Auto-grading for MCQ and true/false.
- Essay answers wait for manual grading. Image answers are uploaded.
- Enforce `max_attempts`, `opens_at/closes_at`, and duration (server-side `expires_at` on the attempt).
- `show_result_immediately`.

**Endpoints**
- Everything in doc 02 §6, plus this missing one:
  - `GET /my/exams`: student's available exams and attempts

---

## Phase 7 — Attendance, Guardian Dashboard, Notifications & Release

**Tables**
- `attendance_records`
- `notifications`: Laravel's built-in table
- `notification_preferences`

**Code**
- Events → notifications for: absence, low score, exam result, enrollment expiring, subscription expiring.
- First channel: `database` (in-app). SMS, WhatsApp, and push go behind a channel interface.
- Guardian dashboard aggregates all linked children.

**Endpoints**
- Everything in doc 02 §7.

**Release**
- Seeders: demo plans, supervisor, demo center, teacher, students.
- Full Postman collection.
- Rate limits.
- `pint`.
- Full test run.

---

## Phase 8 — Chat & Live Video

Runs after Phase 3 (needs groups and assistants). Can be built in parallel with Phases 4–7.

**Tables**
- `conversations`: `id`, `type` (`direct | group`), `center_id` (nullable), `teacher_id`, `group_id` (nullable, unique), `title`, `last_message_at`.
- `conversation_participants`: `conversation_id`, `user_id`, `role` (`teacher | assistant | student`), `last_read_at`, `is_muted`, unique(`conversation_id`, `user_id`).
- `messages`: `id`, `conversation_id`, `user_id`, `type` (`text | image | video | voice | file | live_invite`), `body` (nullable), `reply_to_id` (nullable), `edited_at`, `deleted_at` (soft delete).
- `message_attachments`: `message_id`, `type`, `file_path`, `mime`, `size_bytes`, `duration_seconds`, `thumbnail_path`.
- `live_sessions`: `id`, `teacher_id`, `center_id`, `conversation_id` (nullable), `group_id` (nullable), `course_id` (nullable), `title`, `provider`, `room_id`, `status` (`scheduled | live | ended`), `scheduled_at`, `started_at`, `ended_at`, `recording_url` (nullable).
- `live_session_attendees`: `live_session_id`, `user_id`, `joined_at`, `left_at`.

**Rules**
- Direct chats are only between a teacher and their own student, and are created on first message (`firstOrCreate`).
- A group chat is auto-created with each group. Adding or removing group members syncs the participants.
- Assistants with the `chat.reply` permission see and reply in their owner's conversations.
- Student ↔ student direct chat is blocked.
- Teachers can mute a student or delete any message in a group chat.
- Live sessions need plan feature `has_live`. Joining a live session records attendance (it can feed `attendance_records`).
- Video uploads have a size limit from config, use a queued job to make a thumbnail and read the duration, and are served through signed URLs.

**Real-time (Pusher)**
- Private channel per conversation: `conversation.{id}`. Authorization checks that the user is a participant.
- Private channel per user: `user.{id}` for new-conversation and unread-count updates.
- Events: `MessageSent`, `MessageUpdated`, `MessageDeleted`, `ConversationRead`, `UserTyping` (client whisper), `LiveSessionStarted`.
- Offline participants get a `database` notification (and push later).

**Endpoints** (`/api/v1/chat`, `/api/v1/live`)

| Endpoint | Method | Auth | Required | Optional |
|---|---|---|---|---|
| `/chat/conversations` | `GET` | Bearer | — | `type`, `search`, `per_page` |
| `/chat/conversations/direct` | `POST` | Teacher/Student/Assistant | `user_id` | — |
| `/chat/conversations/{conversation}` | `GET` | Participant | — | — |
| `/chat/conversations/{conversation}/messages` | `GET` | Participant | — | `before_id`, `per_page` |
| `/chat/conversations/{conversation}/messages` | `POST` | Participant | `type` | `body`, `attachments[]`, `reply_to_id` |
| `/chat/messages/{message}` | `PATCH / DELETE` | Author / Teacher | *(PATCH)* `body` | — |
| `/chat/conversations/{conversation}/read` | `POST` | Participant | — | — |
| `/chat/conversations/{conversation}/participants/{user}/mute` | `POST` | Teacher | — | `until` |
| `/chat/unread-count` | `GET` | Bearer | — | — |
| `/broadcasting/auth` | `POST` | Bearer | `channel_name`, `socket_id` | — |
| `/live/sessions` | `GET / POST` | Auth / Teacher *(Plan: `has_live`)* | *(POST)* `title` | `group_id`, `conversation_id`, `student_id`, `course_id`, `scheduled_at` |
| `/live/sessions/{session}` | `GET / PUT / DELETE` | Participant / Teacher | — | `title`, `scheduled_at` |
| `/live/sessions/{session}/start` | `POST` | Teacher | — | — |
| `/live/sessions/{session}/end` | `POST` | Teacher | — | `recording_url` |
| `/live/sessions/{session}/join` | `POST` | Participant | — | — (returns a signed join URL or token) |
| `/live/sessions/{session}/attendees` | `GET` | Teacher | — | — |

---

## Gaps found in doc 02 (resolved in this plan)

1. No `exam_questions` pivot → added in Phase 6.
2. `payments` and `invoices` columns are undefined → merged into one `payments` table: `student_id`, `course_id`, `amount_cents`, `discount_cents`, `method`, `number`, `received_by`.
3. `enrollments.source = wallet` has no endpoint → `POST /courses/{course}/purchase`.
4. There is no student "my courses" or "my exams" endpoint, and no lesson list or course tree → added.
5. The sibling discount amount is undefined → `sibling_discount_percent` on `courses`.
6. `exam_attempts` columns are undefined → `exam_id`, `student_id`, `started_at`, `expires_at`, `submitted_at`, `score`, `status` (`in_progress | submitted | graded`).
7. `students.name` stays unique among students, as doc 02 and the existing tests require. `slug` is the login.
8. The existing `centers/teachers` use single-language `name/address/subject` → migrated to `_ar/_en` in Phase 1.

---

## Build status (2026-12-21)

All 8 phases are implemented. Checks: 146 Pest tests, Larastan level 5 clean, Pint clean, and a recorded Postman run (313 requests including every error status, every API route covered). See `docs/04-work-checklist.md` and `docs/postman-run-report.md`.

New sign-ups (name + email + password) get a token with view-only access until a supervisor approves them: reads work, changes return 403 `ACCOUNT_PENDING_APPROVAL`. Errors come in Arabic by default and in English with `Accept-Language: en`. Everything can be deleted or switched off; accounts are soft-deleted and payments are voided.

Decisions made during the build:

- `students.name` stays unique among students (doc 02 + existing tests). The login is the slug.
- Broadcasting auth is `POST /api/broadcasting/auth` (Sanctum token). Private channels: `conversation.{id}`, `user.{id}`.
- Lesson order (used by `sequential_lock` and next/previous): unit sort → lessons with no chapter → chapters by sort → lesson sort.
- Center teachers use their center's subscription. An account that never had a subscription is not limit-checked but has no gated features.
- Chat is not plan-gated; live sessions need `has_live`.
- Live video provider: Jitsi (`config/lms.php`, behind the `LiveProvider` interface). Still to confirm.
- Seeders: `PlansSeeder` (Basic, Pro; any environment) and `DemoSeeder` (local only; prints the demo logins).

To enable real-time chat: fill `PUSHER_*` in `.env` and set `BROADCAST_CONNECTION=pusher`. Run `php artisan queue:work` for chat video processing, and `php artisan schedule:work` (or a cron) for subscription sync, enrollment expiry and the daily notifications.
