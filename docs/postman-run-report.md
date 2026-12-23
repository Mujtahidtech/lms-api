# Postman run report

Recorded run of `postman/Mujtahid-LMS-v2.postman_collection.json` on 2026-12-23, in order, against a fresh local database.

**324 requests, 324 passed, 0 failed.** A request passes when it returns the status it is meant to return: 2xx for normal calls, the listed code for error cases.

Every request and its full response body are in `postman/run-results.json`, and each request in the collection has the same response saved as an example. Tokens, passwords and URL signatures are replaced with placeholders.

## Status codes seen

| Status | Count | Meaning in this API |
|---|---|---|
| 200 | 221 | Success |
| 201 | 56 | Created |
| 401 | 6 | No token, a bad token, or wrong login details |
| 402 | 5 | Plan problem: feature not in the plan, plan limit, or not enough wallet balance |
| 403 | 16 | Not allowed: role, owner, pending (view-only) or rejected account, device limit, locked lesson |
| 404 | 4 | Unknown id or route |
| 405 | 1 | Wrong HTTP method |
| 409 | 6 | Conflict: the item is still in use |
| 422 | 8 | Validation or business rule failed |
| 429 | 1 | Too many attempts (rate limit) |

## Error codes seen

| Status | error.code | Count |
|---|---|---|
| 401 | `INVALID_CREDENTIALS` | 3 |
| 401 | `UNAUTHENTICATED` | 3 |
| 402 | `FEATURE_NOT_IN_PLAN` | 2 |
| 402 | `HTTP_402` | 3 |
| 403 | `ACCOUNT_PENDING_APPROVAL` | 2 |
| 403 | `ACCOUNT_REJECTED` | 1 |
| 403 | `ACCOUNT_SUSPENDED` | 1 |
| 403 | `CONTENT_DISABLED` | 1 |
| 403 | `DEVICE_LIMIT_REACHED` | 1 |
| 403 | `FORBIDDEN` | 2 |
| 403 | `HTTP_403` | 5 |
| 403 | `INVALID_ADMIN_SECRET` | 1 |
| 403 | `LESSON_LOCKED` | 2 |
| 404 | `NOT_FOUND` | 4 |
| 405 | `HTTP_405` | 1 |
| 409 | `HTTP_409` | 6 |
| 422 | `HTTP_422` | 2 |
| 422 | `VALIDATION_ERROR` | 6 |
| 429 | `HTTP_429` | 1 |

## Every request


### 00 · Setup & Health

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Health | GET | `/api/v1/health` | 2xx | 200 |  | pass |

### 01 · Supervisor & Plans

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Register supervisor (X-Admin-Secret) | POST | `/api/v1/auth/mujtahid-admin/register` | 2xx | 201 |  | pass |
| 2 | Login supervisor | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 3 | Login supervisor (mobile app: X-Auth-Mode token) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 4 | Me (supervisor) | GET | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 5 | Create plan | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 6 | List plans (public) | GET | `/api/v1/plans` | 2xx | 200 |  | pass |
| 7 | List plans incl. inactive (supervisor) | GET | `/api/v1/plans?include_inactive=1` | 2xx | 200 |  | pass |
| 8 | Show plan | GET | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz` | 2xx | 200 |  | pass |
| 9 | Update plan | PUT | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz` | 2xx | 200 |  | pass |
| 10 | Create a plan to delete | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 11 | Delete plan | DELETE | `/api/v1/plans/01majcknn5nfys64d3cpdtsj4z` | 2xx | 200 |  | pass |
| 12 | 404 · Deleted plan is gone | GET | `/api/v1/plans/01majcknn5nfys64d3cpdtsj4z` | 404 | 404 | `NOT_FOUND` | pass |

### 02 · Registrations & Approvals

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Register center | POST | `/api/v1/auth/center/register` | 2xx | 201 |  | pass |
| 2 | Register independent teacher | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 3 | Register teacher (to be rejected) | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 4 | Pending accounts | GET | `/api/v1/admin/pending-accounts` | 2xx | 200 |  | pass |
| 5 | Approve center (14-day trial) | POST | `/api/v1/admin/accounts/01majckpx2mgd0v9yt32a9zeg9/approve` | 2xx | 200 |  | pass |
| 6 | Approve independent teacher (paid month) | POST | `/api/v1/admin/accounts/01majckqgkshdg1m8phedngg1q/approve` | 2xx | 200 |  | pass |
| 7 | Reject account | POST | `/api/v1/admin/accounts/01majckr47hf9mtbt674378414/reject` | 2xx | 200 |  | pass |

### 03 · Logins, Onboarding & Subscriptions

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Login center | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 2 | Login teacher | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 3 | Onboarding · teacher | PUT | `/api/v1/onboarding/teacher` | 2xx | 200 |  | pass |
| 4 | Onboarding · center | PUT | `/api/v1/onboarding/center` | 2xx | 200 |  | pass |
| 5 | Me (teacher, English) | GET | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 6 | Current subscription | GET | `/api/v1/subscriptions/current` | 2xx | 200 |  | pass |
| 7 | Checkout (cash renewal) | POST | `/api/v1/subscriptions/checkout` | 2xx | 201 |  | pass |
| 8 | Admin · list subscriptions | GET | `/api/v1/admin/subscriptions?status=pending` | 2xx | 200 |  | pass |
| 9 | Admin · activate subscription | POST | `/api/v1/admin/subscriptions/01majckwqn87hv03h3shchbbr0/activate` | 2xx | 200 |  | pass |
| 10 | Admin · grant subscription to center | POST | `/api/v1/admin/subscriptions` | 2xx | 201 |  | pass |
| 11 | Admin · custom features | PUT | `/api/v1/admin/subscriptions/01majckxtv8n62gkfj82rdn3c3/custom-features` | 2xx | 200 |  | pass |

### 04 · Directories & Center Teachers

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Users | GET | `/api/v1/users` | 2xx | 200 |  | pass |
| 2 | Users · students | GET | `/api/v1/users?role=student` | 2xx | 200 |  | pass |
| 3 | Independent teachers | GET | `/api/v1/teachers/independent` | 2xx | 200 |  | pass |
| 4 | Center teachers (all) | GET | `/api/v1/teachers/centers` | 2xx | 200 |  | pass |
| 5 | Center · add teacher | POST | `/api/v1/centers/01majckpxmsbyfbjfbh9nd6bbe/teachers` | 2xx | 201 |  | pass |
| 6 | Center · list teachers | GET | `/api/v1/centers/01majckpxmsbyfbjfbh9nd6bbe/teachers` | 2xx | 200 |  | pass |
| 7 | Center · update teacher | PUT | `/api/v1/centers/01majckpxmsbyfbjfbh9nd6bbe/teachers/01majcm0ad128bb...` | 2xx | 200 |  | pass |
| 8 | Login center teacher | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |

### 05 · Team: Assistants & Groups

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assistant | POST | `/api/v1/assistants` | 2xx | 201 |  | pass |
| 2 | Login assistant | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 3 | List assistants | GET | `/api/v1/assistants` | 2xx | 200 |  | pass |
| 4 | Show assistant | GET | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet` | 2xx | 200 |  | pass |
| 5 | Update assistant | PUT | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet` | 2xx | 200 |  | pass |
| 6 | Create group (as assistant) | POST | `/api/v1/groups` | 2xx | 201 |  | pass |
| 7 | List groups | GET | `/api/v1/groups` | 2xx | 200 |  | pass |
| 8 | Show group | GET | `/api/v1/groups/01majcm47906rc1ddza1w7pb75` | 2xx | 200 |  | pass |
| 9 | Update group | PUT | `/api/v1/groups/01majcm47906rc1ddza1w7pb75` | 2xx | 200 |  | pass |
| 10 | Assistant activity log | GET | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet/logs` | 2xx | 200 |  | pass |

### 06 · Students, Guardians & Devices

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create student 1 (into group) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 2 | Create student 2 (sibling) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 3 | Create guardian | POST | `/api/v1/guardians` | 2xx | 201 |  | pass |
| 4 | Add students to group | POST | `/api/v1/groups/01majcm47906rc1ddza1w7pb75/members` | 2xx | 200 |  | pass |
| 5 | List students | GET | `/api/v1/students?per_page=20` | 2xx | 200 |  | pass |
| 6 | Show student | GET | `/api/v1/students/01majcm692v06vvfh4y7fv70w9` | 2xx | 200 |  | pass |
| 7 | Update student (as assistant) | PUT | `/api/v1/students/01majcm692v06vvfh4y7fv70w9` | 2xx | 200 |  | pass |
| 8 | Reset student password | POST | `/api/v1/students/01majcm692v06vvfh4y7fv70w9/reset-password` | 2xx | 200 |  | pass |
| 9 | Center students | GET | `/api/v1/centers/01majckpxmsbyfbjfbh9nd6bbe/students` | 2xx | 200 |  | pass |
| 10 | Teacher students | GET | `/api/v1/teachers/01majckqh4vb2rq45znd3w8hd7/students` | 2xx | 200 |  | pass |
| 11 | Import preview (CSV/XLSX) | POST | `/api/v1/students/import/preview` | 200, 422 | 200 |  | pass |
| 12 | Import confirm | POST | `/api/v1/students/import/confirm` | 201, 422 | 201 |  | pass |
| 13 | Export students (xlsx) | GET | `/api/v1/students/export?format=xlsx` | 2xx | 200 |  | pass |
| 14 | Login student 1 (device) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 15 | Login student 2 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 16 | Login guardian | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 17 | Update my profile (student) | PUT | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 18 | Update my profile (guardian, English) | PUT | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 19 | My devices (student) | GET | `/api/v1/auth/devices` | 2xx | 200 |  | pass |
| 20 | Student's devices (teacher) | GET | `/api/v1/auth/devices?user_id=01majcm68q1297kec9yqc41tms` | 2xx | 200 |  | pass |

### 07 · Courses & Content

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 2 | List courses (owner) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 3 | Show course | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf` | 2xx | 200 |  | pass |
| 4 | Update course | PUT | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf` | 2xx | 200 |  | pass |
| 5 | Create unit | POST | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/units` | 2xx | 201 |  | pass |
| 6 | List units | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/units` | 2xx | 200 |  | pass |
| 7 | Update unit | PUT | `/api/v1/units/01majcmhekvy40q4ndtkrw6128` | 2xx | 200 |  | pass |
| 8 | Create chapter (has_chapters) | POST | `/api/v1/units/01majcmhekvy40q4ndtkrw6128/chapters` | 2xx | 201 |  | pass |
| 9 | List chapters | GET | `/api/v1/units/01majcmhekvy40q4ndtkrw6128/chapters` | 2xx | 200 |  | pass |
| 10 | Update chapter | PUT | `/api/v1/chapters/01majcmjgwma6n1pvnk83rsqrh` | 2xx | 200 |  | pass |
| 11 | Create lesson 1 (video) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 12 | Create lesson 2 (pdf) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 13 | Update lesson | PUT | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf` | 2xx | 200 |  | pass |
| 14 | Upload lesson asset (video file) | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/assets` | 2xx | 201 |  | pass |
| 15 | Lesson note (teacher) | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/notes` | 2xx | 201 |  | pass |
| 16 | Update note | PUT | `/api/v1/notes/01majcmnfbs52hcg7eaq4kdd3y` | 2xx | 200 |  | pass |
| 17 | Publish course | POST | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/publish` | 2xx | 200 |  | pass |
| 18 | Course tree (teacher) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/tree` | 2xx | 200 |  | pass |
| 19 | List lessons of course (teacher) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/lessons` | 2xx | 200 |  | pass |
| 20 | List lessons of unit | GET | `/api/v1/units/01majcmhekvy40q4ndtkrw6128/lessons` | 2xx | 200 |  | pass |
| 21 | List lessons of chapter | GET | `/api/v1/chapters/01majcmjgwma6n1pvnk83rsqrh/lessons` | 2xx | 200 |  | pass |
| 22 | List lesson files (teacher) | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/assets` | 2xx | 200 |  | pass |

### 08 · Codes, Wallet, Enrollments & Payments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Generate wallet codes | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 2 | Generate course code | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 3 | List codes | GET | `/api/v1/access-codes?batch_code=B261223TCA29` | 2xx | 200 |  | pass |
| 4 | Export code batch | GET | `/api/v1/access-codes/export?batch_code=B261223TCA29` | 2xx | 200 |  | pass |
| 5 | Redeem wallet code (student 1) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 6 | Redeem wallet code (student 2) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 7 | Course catalog (student) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 8 | Quote (student 1) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/quote` | 2xx | 200 |  | pass |
| 9 | Purchase with wallet (student 1) | POST | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/purchase` | 2xx | 201 |  | pass |
| 10 | Quote with sibling discount (student 2) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/quote` | 2xx | 200 |  | pass |
| 11 | Purchase with wallet (student 2) | POST | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/purchase` | 2xx | 201 |  | pass |
| 12 | My wallet | GET | `/api/v1/wallet` | 2xx | 200 |  | pass |
| 13 | Enroll a group manually | POST | `/api/v1/enrollments` | 2xx | 201 |  | pass |
| 14 | List enrollments | GET | `/api/v1/enrollments?course_id=01majcmg0j0nx7qraznrjsf8cf` | 2xx | 200 |  | pass |
| 15 | Record cash payment | POST | `/api/v1/payments/cash` | 2xx | 201 |  | pass |
| 16 | List payments | GET | `/api/v1/payments` | 2xx | 200 |  | pass |
| 17 | Show payment | GET | `/api/v1/payments/01majcmxm0pkrwgbdm32pkf8xg` | 2xx | 200 |  | pass |
| 18 | Adjust student wallet | POST | `/api/v1/wallet/adjust` | 2xx | 201 |  | pass |
| 19 | Student wallet (teacher view) | GET | `/api/v1/students/01majcm692v06vvfh4y7fv70w9/wallet` | 2xx | 200 |  | pass |

### 09 · Student Learning

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | My courses | GET | `/api/v1/my/courses` | 2xx | 200 |  | pass |
| 2 | Course tree (student) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/tree` | 2xx | 200 |  | pass |
| 3 | List lessons (student: locks and progress) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/lessons` | 2xx | 200 |  | pass |
| 4 | Open lesson 1 | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf` | 2xx | 200 |  | pass |
| 5 | List lesson files (student) | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/assets` | 2xx | 200 |  | pass |
| 6 | List files of locked lesson 2 (student) | GET | `/api/v1/lessons/01majcmkz3vzwr72mq153kjezn/assets` | 403 | 403 | `LESSON_LOCKED` | pass |
| 7 | Open lesson 2 (locked until lesson 1 done) | GET | `/api/v1/lessons/01majcmkz3vzwr72mq153kjezn` | 403 | 403 | `LESSON_LOCKED` | pass |
| 8 | Save progress | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/progress` | 2xx | 200 |  | pass |
| 9 | Signed video URL | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/assets/01majcmn2vjx6c7ky...` | 200, 404 | 200 |  | pass |
| 10 | Play video (link from the previous response) | GET | `/api/v1/media/assets/01majcmn2vjx6c7ky3g0j1m86s?expires=1798068266&...` | 200, 403, 404 | 200 |  | pass |
| 11 | Lesson notes (student) | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/notes` | 2xx | 200 |  | pass |
| 12 | Ask a question (comment) | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/comments` | 2xx | 201 |  | pass |
| 13 | Reply (teacher) | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/comments` | 2xx | 201 |  | pass |
| 14 | Pin comment (moderation) | PATCH | `/api/v1/comments/01majcn38pvbjkwwxc8201aps4` | 2xx | 200 |  | pass |
| 15 | Lesson comments | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/comments` | 2xx | 200 |  | pass |

### 10 · Question Banks & Exams

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create question bank | POST | `/api/v1/question-banks` | 2xx | 201 |  | pass |
| 2 | List banks | GET | `/api/v1/question-banks` | 2xx | 200 |  | pass |
| 3 | Show bank | GET | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3` | 2xx | 200 |  | pass |
| 4 | Update bank | PUT | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3` | 2xx | 200 |  | pass |
| 5 | Add MCQ | POST | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/questions` | 2xx | 201 |  | pass |
| 6 | Add true/false | POST | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/questions` | 2xx | 201 |  | pass |
| 7 | Add essay | POST | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/questions` | 2xx | 201 |  | pass |
| 8 | List questions | GET | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/questions` | 2xx | 200 |  | pass |
| 9 | Show question | GET | `/api/v1/questions/01majcn6k7188kd9cahxaj6860` | 2xx | 200 |  | pass |
| 10 | Update question | PUT | `/api/v1/questions/01majcn6k7188kd9cahxaj6860` | 2xx | 200 |  | pass |
| 11 | Update question with image (multipart) | POST | `/api/v1/questions/01majcn6z9p2wbs4ax1jsadmbz` | 200, 422 | 200 |  | pass |
| 12 | View question image | GET | `/api/v1/media/questions/01majcn6z9p2wbs4ax1jsadmbz?expires=17980682...` | 2xx | 200 |  | pass |
| 13 | Create exam | POST | `/api/v1/exams` | 2xx | 201 |  | pass |
| 14 | Attach questions | POST | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/questions` | 2xx | 200 |  | pass |
| 15 | List exams | GET | `/api/v1/exams` | 2xx | 200 |  | pass |
| 16 | Show exam | GET | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz` | 2xx | 200 |  | pass |
| 17 | Update exam | PUT | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz` | 2xx | 200 |  | pass |
| 18 | My exams (student) | GET | `/api/v1/my/exams` | 2xx | 200 |  | pass |
| 19 | Start attempt | POST | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/attempts` | 2xx | 201 |  | pass |
| 20 | Show attempt (student) | GET | `/api/v1/attempts/01majcnbcq1haxrtszbvwaqdkd` | 2xx | 200 |  | pass |
| 21 | Submit attempt | POST | `/api/v1/attempts/01majcnbcq1haxrtszbvwaqdkd/submit` | 2xx | 200 |  | pass |
| 22 | Review attempt (teacher) | GET | `/api/v1/attempts/01majcnbcq1haxrtszbvwaqdkd` | 2xx | 200 |  | pass |
| 23 | Grade essay | POST | `/api/v1/attempts/01majcnbcq1haxrtszbvwaqdkd/grade` | 2xx | 200 |  | pass |
| 24 | Exam results | GET | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/results` | 2xx | 200 |  | pass |
| 25 | Export results | GET | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/results/export` | 2xx | 200 |  | pass |

### 11 · Assignments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assignment | POST | `/api/v1/assignments` | 2xx | 201 |  | pass |
| 2 | List assignments (student) | GET | `/api/v1/assignments` | 2xx | 200 |  | pass |
| 3 | Show assignment | GET | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng` | 2xx | 200 |  | pass |
| 4 | Download assignment sheet (signed) | GET | `/api/v1/media/assignments/01majcne8egy17j6q9hye4ctng?expires=179806...` | 200, 403, 404 | 200 |  | pass |
| 5 | Update assignment | PUT | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng` | 2xx | 200 |  | pass |
| 6 | Submit assignment (student) | POST | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng/submit` | 2xx | 201 |  | pass |
| 7 | Submissions | GET | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng/submissions` | 2xx | 200 |  | pass |
| 8 | Download submission (signed) | GET | `/api/v1/media/submissions/01majcng2kbwcrjq2m17z8ph9b?expires=179806...` | 200, 403, 404 | 200 |  | pass |
| 9 | Grade submission | POST | `/api/v1/assignments/submissions/01majcng2kbwcrjq2m17z8ph9b/grade` | 2xx | 200 |  | pass |

### 12 · Attendance, Guardians & Notifications

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Take attendance (assistant) | POST | `/api/v1/attendance` | 2xx | 201 |  | pass |
| 2 | Attendance list | GET | `/api/v1/attendance?group_id=01majcm47906rc1ddza1w7pb75` | 2xx | 200 |  | pass |
| 3 | Export attendance | GET | `/api/v1/attendance/export?group_id=01majcm47906rc1ddza1w7pb75` | 2xx | 200 |  | pass |
| 4 | Guardian dashboard | GET | `/api/v1/guardian/dashboard` | 2xx | 200 |  | pass |
| 5 | Child progress | GET | `/api/v1/guardian/children/01majcm692v06vvfh4y7fv70w9/progress` | 2xx | 200 |  | pass |
| 6 | Child exams | GET | `/api/v1/guardian/children/01majcm692v06vvfh4y7fv70w9/exams` | 2xx | 200 |  | pass |
| 7 | Child attendance | GET | `/api/v1/guardian/children/01majcm692v06vvfh4y7fv70w9/attendance` | 2xx | 200 |  | pass |
| 8 | Child payments | GET | `/api/v1/guardian/children/01majcm692v06vvfh4y7fv70w9/payments` | 2xx | 200 |  | pass |
| 9 | Guardian notifications | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 10 | My notifications (student) | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 11 | Unread only | GET | `/api/v1/notifications?unread=1` | 2xx | 200 |  | pass |
| 12 | Mark one read | POST | `/api/v1/notifications/f98413eb-394d-423a-8745-fa1749d0598f/read` | 2xx | 200 |  | pass |
| 13 | Mark all read | POST | `/api/v1/notifications/read-all` | 2xx | 200 |  | pass |
| 14 | Notification preferences | GET | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 15 | Update preferences | PUT | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 16 | Register push token | POST | `/api/v1/notifications/push-tokens` | 2xx | 201 |  | pass |

### 13 · Chat

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Start direct chat (student → teacher) | POST | `/api/v1/chat/conversations/direct` | 2xx | 201 |  | pass |
| 2 | Send text message | POST | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab/messages` | 2xx | 201 |  | pass |
| 3 | Send video reply (teacher) | POST | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab/messages` | 201, 422 | 201 |  | pass |
| 4 | Download chat attachment (signed) | GET | `/api/v1/media/chat/01majcnraf4fch8ypfvmz99dpw?expires=1798068289&si...` | 200, 403, 404 | 200 |  | pass |
| 5 | Edit own message | PATCH | `/api/v1/chat/messages/01majcnqtnndcyayd246n4gcm3` | 2xx | 200 |  | pass |
| 6 | Messages | GET | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab/messages` | 2xx | 200 |  | pass |
| 7 | Unread count | GET | `/api/v1/chat/unread-count` | 2xx | 200 |  | pass |
| 8 | Mark conversation read | POST | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab/read` | 2xx | 200 |  | pass |
| 9 | My conversations | GET | `/api/v1/chat/conversations` | 2xx | 200 |  | pass |
| 10 | Show conversation | GET | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab` | 2xx | 200 |  | pass |
| 11 | Group conversation | GET | `/api/v1/chat/groups/01majcm47906rc1ddza1w7pb75/conversation` | 2xx | 200 |  | pass |
| 12 | Post in group (student) | POST | `/api/v1/chat/conversations/01majcm69xvhyea1vasb92kczh/messages` | 2xx | 201 |  | pass |
| 13 | Assistant reply in group | POST | `/api/v1/chat/conversations/01majcm69xvhyea1vasb92kczh/messages` | 2xx | 201 |  | pass |
| 14 | Mute student in group | POST | `/api/v1/chat/conversations/01majcm69xvhyea1vasb92kczh/participants/...` | 2xx | 200 |  | pass |
| 15 | Unmute student | POST | `/api/v1/chat/conversations/01majcm69xvhyea1vasb92kczh/participants/...` | 2xx | 200 |  | pass |
| 16 | Delete message (moderator) | DELETE | `/api/v1/chat/messages/01majcnx0y16bxtne1t97fj9f5` | 2xx | 200 |  | pass |
| 17 | Broadcasting auth (Pusher) | POST | `/api/broadcasting/auth` | 200, 403 | 200 |  | pass |

### 14 · Live Sessions

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create live session | POST | `/api/v1/live/sessions` | 2xx | 201 |  | pass |
| 2 | List sessions | GET | `/api/v1/live/sessions` | 2xx | 200 |  | pass |
| 3 | Show session | GET | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp` | 2xx | 200 |  | pass |
| 4 | Update session | PUT | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp` | 2xx | 200 |  | pass |
| 5 | Start session | POST | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp/start` | 2xx | 200 |  | pass |
| 6 | Join (student) | POST | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp/join` | 2xx | 200 |  | pass |
| 7 | Attendees | GET | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp/attendees` | 2xx | 200 |  | pass |
| 8 | Leave (student) | POST | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp/leave` | 2xx | 200 |  | pass |
| 9 | End session | POST | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp/end` | 2xx | 200 |  | pass |

### 15 · Error & edge cases (every status code)

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | 401 · No token | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 2 | 401 · Invalid token | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 3 | 401 · Wrong password | POST | `/api/v1/auth/login` | 401 | 401 | `INVALID_CREDENTIALS` | pass |
| 4 | 401 · Wrong password (English) | POST | `/api/v1/auth/login` | 401 | 401 | `INVALID_CREDENTIALS` | pass |
| 5 | 422 · Login without fields | POST | `/api/v1/auth/login` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 6 | 403 · Supervisor register with a wrong admin secret | POST | `/api/v1/auth/mujtahid-admin/register` | 403 | 403 | `INVALID_ADMIN_SECRET` | pass |
| 7 | 422 · Register center with missing fields | POST | `/api/v1/auth/center/register` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 8 | 422 · Register center with missing fields (English) | POST | `/api/v1/auth/center/register` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 9 | 422 · Register teacher with an email already used | POST | `/api/v1/auth/teacher/register` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 10 | 201 · Sign up gives a view-only token | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 11 | 200 · Pending account: me shows access view_only | GET | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 12 | 200 · Pending account can read | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 13 | 403 · Pending account cannot write | POST | `/api/v1/courses` | 403 | 403 | `ACCOUNT_PENDING_APPROVAL` | pass |
| 14 | 403 · Pending account cannot write (English) | POST | `/api/v1/courses` | 403 | 403 | `ACCOUNT_PENDING_APPROVAL` | pass |
| 15 | 200 · Pending account login (view-only) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 16 | 403 · Rejected account login | POST | `/api/v1/auth/login` | 403 | 403 | `ACCOUNT_REJECTED` | pass |
| 17 | 403 · Teacher opens supervisor endpoint | GET | `/api/v1/admin/pending-accounts` | 403 | 403 | `FORBIDDEN` | pass |
| 18 | 403 · Student creates a course | POST | `/api/v1/courses` | 403 | 403 | `HTTP_403` | pass |
| 19 | 403 · Another teacher edits this course | PUT | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf` | 403 | 403 | `HTTP_403` | pass |
| 20 | 403 · Guardian reads a child that is not theirs | GET | `/api/v1/guardian/children/01majcm6yhvwy6e5h3r04ec736/attendance` | 403 | 403 | `HTTP_403` | pass |
| 21 | 404 · Unknown course id | GET | `/api/v1/courses/01ZZZZZZZZZZZZZZZZZZZZZZZZ` | 404 | 404 | `NOT_FOUND` | pass |
| 22 | 404 · Unknown route | GET | `/api/v1/does-not-exist` | 404 | 404 | `NOT_FOUND` | pass |
| 23 | 405 · Wrong HTTP method | DELETE | `/api/v1/health` | 405 | 405 | `HTTP_405` | pass |
| 24 | 422 · Create course without title | POST | `/api/v1/courses` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 25 | 422 · Redeem a used code | POST | `/api/v1/access-codes/redeem` | 422 | 422 | `HTTP_422` | pass |
| 26 | 422 · Exam: no attempts left | POST | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/attempts` | 422 | 422 | `HTTP_422` | pass |
| 27 | 422 · Chat: student to student | POST | `/api/v1/chat/conversations/direct` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 28 | Setup · expensive course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 29 | Publish the expensive course | POST | `/api/v1/courses/01majcpedhmha31b4vh3n51z0k/publish` | 2xx | 200 |  | pass |
| 30 | 402 · Purchase without enough wallet balance | POST | `/api/v1/courses/01majcpedhmha31b4vh3n51z0k/purchase` | 402 | 402 | `HTTP_402` | pass |
| 31 | Setup · plan without live sessions | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 32 | Setup · approve the pending teacher on the basic plan | POST | `/api/v1/admin/accounts/01majcp7nygsdxveby931yg7sb/approve` | 2xx | 200 |  | pass |
| 33 | 402 · Feature not in plan (live) | POST | `/api/v1/live/sessions` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 34 | Setup · first course fits the plan | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 35 | Setup · unit in that course | POST | `/api/v1/courses/01majcpgkrcyt86x640p2s7x5z/units` | 2xx | 201 |  | pass |
| 36 | 402 · Feature not in plan (chapters) | POST | `/api/v1/units/01majcpgzqs6k2gyecwtct0bjt/chapters` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 37 | 402 · Plan limit reached (max_courses = 1) | POST | `/api/v1/courses` | 402 | 402 | `HTTP_402` | pass |
| 38 | Setup · student for the basic teacher | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 39 | 402 · Plan limit reached (max_students = 1) | POST | `/api/v1/students` | 402 | 402 | `HTTP_402` | pass |
| 40 | Setup · second device for student 1 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 41 | 403 · Device limit reached | POST | `/api/v1/auth/login` | 403 | 403 | `DEVICE_LIMIT_REACHED` | pass |
| 42 | 409 · Delete a course that has enrollments | DELETE | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf` | 409 | 409 | `HTTP_409` | pass |
| 43 | 429 · Too many code attempts | POST | `/api/v1/access-codes/redeem` | 429 | 429 | `HTTP_429` | pass |

### 16 · On/off switches & admin accounts

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Disable lesson | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/disable` | 2xx | 200 |  | pass |
| 2 | 403 · Student opens a switched-off lesson | GET | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf` | 403 | 403 | `CONTENT_DISABLED` | pass |
| 3 | Course tree (student: lesson hidden) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/tree` | 2xx | 200 |  | pass |
| 4 | Course tree (teacher: still listed with is_active=false) | GET | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/tree` | 2xx | 200 |  | pass |
| 5 | Enable lesson | POST | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/enable` | 2xx | 200 |  | pass |
| 6 | Disable unit | POST | `/api/v1/units/01majcmhekvy40q4ndtkrw6128/disable` | 2xx | 200 |  | pass |
| 7 | Enable unit | POST | `/api/v1/units/01majcmhekvy40q4ndtkrw6128/enable` | 2xx | 200 |  | pass |
| 8 | Disable chapter | POST | `/api/v1/chapters/01majcmjgwma6n1pvnk83rsqrh/disable` | 2xx | 200 |  | pass |
| 9 | Enable chapter | POST | `/api/v1/chapters/01majcmjgwma6n1pvnk83rsqrh/enable` | 2xx | 200 |  | pass |
| 10 | Disable group | POST | `/api/v1/groups/01majcm47906rc1ddza1w7pb75/disable` | 2xx | 200 |  | pass |
| 11 | 403 · Student posts in a switched-off group chat | POST | `/api/v1/chat/conversations/01majcm69xvhyea1vasb92kczh/messages` | 403 | 403 | `HTTP_403` | pass |
| 12 | Enable group | POST | `/api/v1/groups/01majcm47906rc1ddza1w7pb75/enable` | 2xx | 200 |  | pass |
| 13 | Disable assignment | POST | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng/disable` | 2xx | 200 |  | pass |
| 14 | Enable assignment | POST | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng/enable` | 2xx | 200 |  | pass |
| 15 | Disable question bank | POST | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/disable` | 2xx | 200 |  | pass |
| 16 | Enable question bank | POST | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3/enable` | 2xx | 200 |  | pass |
| 17 | Disable assistant | POST | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet/disable` | 2xx | 200 |  | pass |
| 18 | Enable assistant | POST | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet/enable` | 2xx | 200 |  | pass |
| 19 | Disable plan (supervisor) | POST | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz/disable` | 2xx | 200 |  | pass |
| 20 | Enable plan (supervisor) | POST | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz/enable` | 2xx | 200 |  | pass |
| 21 | 403 · Teacher switches off a plan | POST | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz/disable` | 403 | 403 | `HTTP_403` | pass |
| 22 | Setup · teacher account to manage | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 23 | Admin · suspend account | POST | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs/suspend` | 2xx | 200 |  | pass |
| 24 | 401 · Old token after suspend | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 25 | 403 · Login while suspended | POST | `/api/v1/auth/login` | 403 | 403 | `ACCOUNT_SUSPENDED` | pass |
| 26 | Admin · activate account | POST | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs/activate` | 2xx | 200 |  | pass |
| 27 | Login after activate | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 28 | Admin · delete account (soft) | DELETE | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs` | 2xx | 200 |  | pass |
| 29 | 401 · Login of a deleted account | POST | `/api/v1/auth/login` | 401 | 401 | `INVALID_CREDENTIALS` | pass |
| 30 | Admin · deleted accounts | GET | `/api/v1/users?trashed=only` | 2xx | 200 |  | pass |
| 31 | Admin · restore account | POST | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs/restore` | 2xx | 200 |  | pass |
| 32 | 409 · Restore an account that is not deleted | POST | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs/restore` | 409 | 409 | `HTTP_409` | pass |
| 33 | 409 · Supervisor deletes their own account | DELETE | `/api/v1/admin/accounts/01majckhzpv3npe8ajehpwfhxc` | 409 | 409 | `HTTP_409` | pass |
| 34 | 403 · Center suspends an account | POST | `/api/v1/admin/accounts/01majcq130p0ayh299fnnz68gs/suspend` | 403 | 403 | `FORBIDDEN` | pass |

### 17 · More deletes

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Edit attendance record | PUT | `/api/v1/attendance/01majcnhjqjscfa8p5wfeftam3` | 2xx | 200 |  | pass |
| 2 | Delete attendance record | DELETE | `/api/v1/attendance/01majcnhjqjscfa8p5wfeftam3` | 2xx | 200 |  | pass |
| 3 | List guardians | GET | `/api/v1/guardians` | 2xx | 200 |  | pass |
| 4 | Unlink guardian from a student | DELETE | `/api/v1/guardians/01majcm7j8mwyfkmqfjxgt9dfj/students/01majcm692v06...` | 2xx | 200 |  | pass |
| 5 | Delete guardian account | DELETE | `/api/v1/guardians/01majcm7j8mwyfkmqfjxgt9dfj` | 2xx | 200 |  | pass |
| 6 | Delete exam attempt (student can retake) | DELETE | `/api/v1/attempts/01majcnbcq1haxrtszbvwaqdkd` | 2xx | 200 |  | pass |
| 7 | Delete assignment submission (student can resubmit) | DELETE | `/api/v1/assignments/submissions/01majcng2kbwcrjq2m17z8ph9b` | 2xx | 200 |  | pass |
| 8 | Delete conversation | DELETE | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab` | 2xx | 200 |  | pass |
| 9 | 404 · Deleted conversation | GET | `/api/v1/chat/conversations/01majcnqekbq4pngcr6rrdttab` | 404 | 404 | `NOT_FOUND` | pass |
| 10 | Setup · two codes | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 11 | Disable code | POST | `/api/v1/access-codes/01majcr5fgq4btq4skm5xm70gs/disable` | 2xx | 200 |  | pass |
| 12 | Enable code | POST | `/api/v1/access-codes/01majcr5fgq4btq4skm5xm70gs/enable` | 2xx | 200 |  | pass |
| 13 | Delete unused code | DELETE | `/api/v1/access-codes/01majcr5fj7jrx8dy057dh32h6` | 2xx | 200 |  | pass |
| 14 | 409 · Delete a redeemed code | DELETE | `/api/v1/access-codes/01majcmr9k2adw8kk8x0jwfjme` | 409 | 409 | `HTTP_409` | pass |
| 15 | Cancel enrollment | POST | `/api/v1/enrollments/01majcmww98dhzeztpfdhn3ppt/cancel` | 2xx | 200 |  | pass |
| 16 | Activate enrollment again | POST | `/api/v1/enrollments/01majcmww98dhzeztpfdhn3ppt/activate` | 2xx | 200 |  | pass |
| 17 | Void payment | POST | `/api/v1/payments/01majcmvd7mncfjkqeheec9zdv/void` | 2xx | 200 |  | pass |
| 18 | 409 · Void the same payment again | POST | `/api/v1/payments/01majcmvd7mncfjkqeheec9zdv/void` | 409 | 409 | `HTTP_409` | pass |
| 19 | Register push token | POST | `/api/v1/notifications/push-tokens` | 2xx | 201 |  | pass |
| 20 | Remove push token | DELETE | `/api/v1/notifications/push-tokens` | 2xx | 200 |  | pass |

### 18 · Cleanup (destructive)

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Detach exam question | DELETE | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz/questions` | 2xx | 200 |  | pass |
| 2 | Delete assignment | DELETE | `/api/v1/assignments/01majcne8egy17j6q9hye4ctng` | 2xx | 200 |  | pass |
| 3 | Delete live session | DELETE | `/api/v1/live/sessions/01majcnywbyxpzbnzfhsmg4hqp` | 200, 409, 422 | 200 |  | pass |
| 4 | Delete comment | DELETE | `/api/v1/comments/01majcn38pvbjkwwxc8201aps4` | 2xx | 200 |  | pass |
| 5 | Delete note | DELETE | `/api/v1/notes/01majcmnfbs52hcg7eaq4kdd3y` | 2xx | 200 |  | pass |
| 6 | Delete asset | DELETE | `/api/v1/lessons/01majcmkk8wfeybbq16ddqnnhf/assets/01majcmn2vjx6c7ky...` | 200, 404 | 200 |  | pass |
| 7 | Delete lesson 2 | DELETE | `/api/v1/lessons/01majcmkz3vzwr72mq153kjezn` | 2xx | 200 |  | pass |
| 8 | Delete notification | DELETE | `/api/v1/notifications/f98413eb-394d-423a-8745-fa1749d0598f` | 2xx | 200 |  | pass |
| 9 | Disable course code | POST | `/api/v1/access-codes/01majcmrppfepnta51p3bfm5bw/disable` | 2xx | 200 |  | pass |
| 10 | Remove group member | DELETE | `/api/v1/groups/01majcm47906rc1ddza1w7pb75/members` | 2xx | 200 |  | pass |
| 11 | Block student device | PATCH | `/api/v1/auth/devices/01majcmczfe2rdv0xss17vfv0x` | 2xx | 200 |  | pass |
| 12 | Remove student device | DELETE | `/api/v1/auth/devices/01majcmczfe2rdv0xss17vfv0x` | 2xx | 200 |  | pass |
| 13 | Delete student 2 | DELETE | `/api/v1/students/01majcm6yhvwy6e5h3r04ec736` | 2xx | 200 |  | pass |
| 14 | Delete assistant | DELETE | `/api/v1/assistants/01majcm2756d7c19mpqgrjqfet` | 2xx | 200 |  | pass |
| 15 | Remove center teacher | DELETE | `/api/v1/centers/01majckpxmsbyfbjfbh9nd6bbe/teachers/01majcm0ad128bb...` | 2xx | 200 |  | pass |
| 16 | Delete exam | DELETE | `/api/v1/exams/01majcn947fy6xrkyxrbs0apkz` | 200, 409 | 200 |  | pass |
| 17 | Delete question | DELETE | `/api/v1/questions/01majcn6k7188kd9cahxaj6860` | 200, 409 | 200 |  | pass |
| 18 | Delete question bank | DELETE | `/api/v1/question-banks/01majcn4s7mmmw7y8y7qmsynm3` | 200, 409 | 200 |  | pass |
| 19 | Delete chapter | DELETE | `/api/v1/chapters/01majcmjgwma6n1pvnk83rsqrh` | 2xx | 200 |  | pass |
| 20 | Delete unit | DELETE | `/api/v1/units/01majcmhekvy40q4ndtkrw6128` | 200, 409 | 200 |  | pass |
| 21 | Delete group | DELETE | `/api/v1/groups/01majcm47906rc1ddza1w7pb75` | 2xx | 200 |  | pass |
| 22 | Archive course | POST | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf/archive` | 2xx | 200 |  | pass |
| 23 | Delete course (409 when it has enrollments) | DELETE | `/api/v1/courses/01majcmg0j0nx7qraznrjsf8cf` | 200, 409 | 409 | `HTTP_409` | pass |
| 24 | Admin · cancel subscription | POST | `/api/v1/admin/subscriptions/01majckxtv8n62gkfj82rdn3c3/cancel` | 2xx | 200 |  | pass |
| 25 | Delete main plan | DELETE | `/api/v1/plans/01majckkyd67dhd5j3kpeq2nvz` | 200, 409 | 200 |  | pass |
| 26 | Logout (teacher) | POST | `/api/v1/auth/logout` | 2xx | 200 |  | pass |
