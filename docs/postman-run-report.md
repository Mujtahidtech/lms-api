# Postman run report

Recorded run of `postman/Mujtahid-LMS-v2.postman_collection.json` on 2026-12-21, in order, against a fresh local database.

**254 requests, 254 passed, 0 failed.** A request passes when it returns the status it is meant to return: 2xx for normal calls, the listed code for error cases.

Every request and its full response body are in `postman/run-results.json`, and each request in the collection has the same response saved as an example. Tokens, passwords and URL signatures are replaced with placeholders.

## Status codes seen

| Status | Count | Meaning in this API |
|---|---|---|
| 200 | 173 | Success |
| 201 | 52 | Created |
| 401 | 3 | No token, a bad token, or wrong login details |
| 402 | 5 | Plan problem: feature not in the plan, plan limit, or not enough wallet balance |
| 403 | 9 | Not allowed: role, owner, pending (view-only) or rejected account, device limit, locked lesson |
| 404 | 2 | Unknown id or route |
| 405 | 1 | Wrong HTTP method |
| 409 | 1 | Conflict: the item is still in use |
| 422 | 7 | Validation or business rule failed |
| 429 | 1 | Too many attempts (rate limit) |

## Error codes seen

| Status | error.code | Count |
|---|---|---|
| 401 | `INVALID_CREDENTIALS` | 1 |
| 401 | `UNAUTHENTICATED` | 2 |
| 402 | `FEATURE_NOT_IN_PLAN` | 2 |
| 402 | `HTTP_402` | 3 |
| 403 | `ACCOUNT_PENDING_APPROVAL` | 1 |
| 403 | `ACCOUNT_REJECTED` | 1 |
| 403 | `DEVICE_LIMIT_REACHED` | 1 |
| 403 | `FORBIDDEN` | 1 |
| 403 | `HTTP_403` | 3 |
| 403 | `INVALID_ADMIN_SECRET` | 1 |
| 403 | `LESSON_LOCKED` | 1 |
| 404 | `NOT_FOUND` | 2 |
| 405 | `HTTP_405` | 1 |
| 409 | `HTTP_409` | 1 |
| 422 | `HTTP_422` | 2 |
| 422 | `VALIDATION_ERROR` | 5 |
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
| 3 | Me (supervisor) | GET | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 4 | Create plan | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 5 | List plans (public) | GET | `/api/v1/plans` | 2xx | 200 |  | pass |
| 6 | List plans incl. inactive (supervisor) | GET | `/api/v1/plans?include_inactive=1` | 2xx | 200 |  | pass |
| 7 | Show plan | GET | `/api/v1/plans/01mabnze1cn8mstd0rpmkhq9p6` | 2xx | 200 |  | pass |
| 8 | Update plan | PUT | `/api/v1/plans/01mabnze1cn8mstd0rpmkhq9p6` | 2xx | 200 |  | pass |

### 02 · Registrations & Approvals

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Register center | POST | `/api/v1/auth/center/register` | 2xx | 201 |  | pass |
| 2 | Register independent teacher | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 3 | Register teacher (to be rejected) | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 4 | Pending accounts | GET | `/api/v1/admin/pending-accounts` | 2xx | 200 |  | pass |
| 5 | Approve center (14-day trial) | POST | `/api/v1/admin/accounts/01mabnzg18e72wa593src6z209/approve` | 2xx | 200 |  | pass |
| 6 | Approve independent teacher (paid month) | POST | `/api/v1/admin/accounts/01mabnzgnrgrpwzm09g42bh9xn/approve` | 2xx | 200 |  | pass |
| 7 | Reject account | POST | `/api/v1/admin/accounts/01mabnzh9t1abn6bybwwr17ncc/reject` | 2xx | 200 |  | pass |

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
| 9 | Admin · activate subscription | POST | `/api/v1/admin/subscriptions/01mabnzp8phga15wv6qh8bw7r2/activate` | 2xx | 200 |  | pass |
| 10 | Admin · grant subscription to center | POST | `/api/v1/admin/subscriptions` | 2xx | 201 |  | pass |
| 11 | Admin · custom features | PUT | `/api/v1/admin/subscriptions/01mabnzqfghet1kfedtxbkk19s/custom-features` | 2xx | 200 |  | pass |

### 04 · Directories & Center Teachers

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Users | GET | `/api/v1/users` | 2xx | 200 |  | pass |
| 2 | Users · students | GET | `/api/v1/users?role=student` | 2xx | 200 |  | pass |
| 3 | Independent teachers | GET | `/api/v1/teachers/independent` | 2xx | 200 |  | pass |
| 4 | Center teachers (all) | GET | `/api/v1/teachers/centers` | 2xx | 200 |  | pass |
| 5 | Center · add teacher | POST | `/api/v1/centers/01mabnzg1t2y6jc79s9r011xjj/teachers` | 2xx | 201 |  | pass |
| 6 | Center · list teachers | GET | `/api/v1/centers/01mabnzg1t2y6jc79s9r011xjj/teachers` | 2xx | 200 |  | pass |
| 7 | Center · update teacher | PUT | `/api/v1/centers/01mabnzg1t2y6jc79s9r011xjj/teachers/01mabnzt4dn3ghs...` | 2xx | 200 |  | pass |
| 8 | Login center teacher | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |

### 05 · Team: Assistants & Groups

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assistant | POST | `/api/v1/assistants` | 2xx | 201 |  | pass |
| 2 | Login assistant | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 3 | List assistants | GET | `/api/v1/assistants` | 2xx | 200 |  | pass |
| 4 | Show assistant | GET | `/api/v1/assistants/01mabnzw6srv8ceep107e99ma9` | 2xx | 200 |  | pass |
| 5 | Update assistant | PUT | `/api/v1/assistants/01mabnzw6srv8ceep107e99ma9` | 2xx | 200 |  | pass |
| 6 | Create group (as assistant) | POST | `/api/v1/groups` | 2xx | 201 |  | pass |
| 7 | List groups | GET | `/api/v1/groups` | 2xx | 200 |  | pass |
| 8 | Show group | GET | `/api/v1/groups/01mabnzycgyqb3jn6nkg6rqa5p` | 2xx | 200 |  | pass |
| 9 | Update group | PUT | `/api/v1/groups/01mabnzycgyqb3jn6nkg6rqa5p` | 2xx | 200 |  | pass |
| 10 | Assistant activity log | GET | `/api/v1/assistants/01mabnzw6srv8ceep107e99ma9/logs` | 2xx | 200 |  | pass |

### 06 · Students, Guardians & Devices

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create student 1 (into group) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 2 | Create student 2 (sibling) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 3 | Create guardian | POST | `/api/v1/guardians` | 2xx | 201 |  | pass |
| 4 | Add students to group | POST | `/api/v1/groups/01mabnzycgyqb3jn6nkg6rqa5p/members` | 2xx | 200 |  | pass |
| 5 | List students | GET | `/api/v1/students?per_page=20` | 2xx | 200 |  | pass |
| 6 | Show student | GET | `/api/v1/students/01mabp00k28mypsvdzqcar8g6c` | 2xx | 200 |  | pass |
| 7 | Update student (as assistant) | PUT | `/api/v1/students/01mabp00k28mypsvdzqcar8g6c` | 2xx | 200 |  | pass |
| 8 | Reset student password | POST | `/api/v1/students/01mabp00k28mypsvdzqcar8g6c/reset-password` | 2xx | 200 |  | pass |
| 9 | Center students | GET | `/api/v1/centers/01mabnzg1t2y6jc79s9r011xjj/students` | 2xx | 200 |  | pass |
| 10 | Teacher students | GET | `/api/v1/teachers/01mabnzgp8cmncj89rvpd7xxs6/students` | 2xx | 200 |  | pass |
| 11 | Import preview (CSV/XLSX) | POST | `/api/v1/students/import/preview` | 200, 422 | 200 |  | pass |
| 12 | Import confirm | POST | `/api/v1/students/import/confirm` | 201, 422 | 201 |  | pass |
| 13 | Export students (xlsx) | GET | `/api/v1/students/export?format=xlsx` | 2xx | 200 |  | pass |
| 14 | Login student 1 (device) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 15 | Login student 2 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 16 | Login guardian | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 17 | My devices (student) | GET | `/api/v1/auth/devices` | 2xx | 200 |  | pass |
| 18 | Student's devices (teacher) | GET | `/api/v1/auth/devices?user_id=01mabp00jqqxrmsk5t4bgxzvgm` | 2xx | 200 |  | pass |

### 07 · Courses & Content

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 2 | List courses (owner) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 3 | Show course | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed` | 2xx | 200 |  | pass |
| 4 | Update course | PUT | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed` | 2xx | 200 |  | pass |
| 5 | Create unit | POST | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/units` | 2xx | 201 |  | pass |
| 6 | List units | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/units` | 2xx | 200 |  | pass |
| 7 | Update unit | PUT | `/api/v1/units/01mabp0azbpnvh1ynxz808ygg2` | 2xx | 200 |  | pass |
| 8 | Create chapter (has_chapters) | POST | `/api/v1/units/01mabp0azbpnvh1ynxz808ygg2/chapters` | 2xx | 201 |  | pass |
| 9 | List chapters | GET | `/api/v1/units/01mabp0azbpnvh1ynxz808ygg2/chapters` | 2xx | 200 |  | pass |
| 10 | Update chapter | PUT | `/api/v1/chapters/01mabp0c4ba53jgz2hjny588yb` | 2xx | 200 |  | pass |
| 11 | Create lesson 1 (video) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 12 | Create lesson 2 (pdf) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 13 | Update lesson | PUT | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf` | 2xx | 200 |  | pass |
| 14 | Upload lesson asset (video file) | POST | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/assets` | 2xx | 201 |  | pass |
| 15 | Lesson note (teacher) | POST | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/notes` | 2xx | 201 |  | pass |
| 16 | Update note | PUT | `/api/v1/notes/01mabp0f1pg10nh1fqxgfj78qp` | 2xx | 200 |  | pass |
| 17 | Publish course | POST | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/publish` | 2xx | 200 |  | pass |
| 18 | Course tree (teacher) | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/tree` | 2xx | 200 |  | pass |

### 08 · Codes, Wallet, Enrollments & Payments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Generate wallet codes | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 2 | Generate course code | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 3 | List codes | GET | `/api/v1/access-codes?batch_code=B261221LN0L9` | 2xx | 200 |  | pass |
| 4 | Export code batch | GET | `/api/v1/access-codes/export?batch_code=B261221LN0L9` | 2xx | 200 |  | pass |
| 5 | Redeem wallet code (student 1) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 6 | Redeem wallet code (student 2) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 7 | Course catalog (student) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 8 | Quote (student 1) | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/quote` | 2xx | 200 |  | pass |
| 9 | Purchase with wallet (student 1) | POST | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/purchase` | 2xx | 201 |  | pass |
| 10 | Quote with sibling discount (student 2) | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/quote` | 2xx | 200 |  | pass |
| 11 | Purchase with wallet (student 2) | POST | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/purchase` | 2xx | 201 |  | pass |
| 12 | My wallet | GET | `/api/v1/wallet` | 2xx | 200 |  | pass |
| 13 | Enroll a group manually | POST | `/api/v1/enrollments` | 2xx | 201 |  | pass |
| 14 | List enrollments | GET | `/api/v1/enrollments?course_id=01mabp09e9jkskhnbzqyk3f0ed` | 2xx | 200 |  | pass |
| 15 | Record cash payment | POST | `/api/v1/payments/cash` | 2xx | 201 |  | pass |
| 16 | List payments | GET | `/api/v1/payments` | 2xx | 200 |  | pass |
| 17 | Show payment | GET | `/api/v1/payments/01mabp0p6q78er30cznxjsmc8w` | 2xx | 200 |  | pass |
| 18 | Adjust student wallet | POST | `/api/v1/wallet/adjust` | 2xx | 201 |  | pass |
| 19 | Student wallet (teacher view) | GET | `/api/v1/students/01mabp00k28mypsvdzqcar8g6c/wallet` | 2xx | 200 |  | pass |

### 09 · Student Learning

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | My courses | GET | `/api/v1/my/courses` | 2xx | 200 |  | pass |
| 2 | Course tree (student) | GET | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/tree` | 2xx | 200 |  | pass |
| 3 | Open lesson 1 | GET | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf` | 2xx | 200 |  | pass |
| 4 | Open lesson 2 (locked until lesson 1 done) | GET | `/api/v1/lessons/01mabp0dpwjh4m8gg1rb00h94c` | 403 | 403 | `LESSON_LOCKED` | pass |
| 5 | Save progress | POST | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/progress` | 2xx | 200 |  | pass |
| 6 | Signed video URL | GET | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/assets/01mabp0ejd7qbqhmx...` | 200, 404 | 200 |  | pass |
| 7 | Stream asset (signed) | GET | `/api/v1/media/assets/01mabp0ejd7qbqhmxcb98xey91?expires=1797843207&...` | 200, 403, 404 | 200 |  | pass |
| 8 | Lesson notes (student) | GET | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/notes` | 2xx | 200 |  | pass |
| 9 | Ask a question (comment) | POST | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/comments` | 2xx | 201 |  | pass |
| 10 | Reply (teacher) | POST | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/comments` | 2xx | 201 |  | pass |
| 11 | Pin comment (moderation) | PATCH | `/api/v1/comments/01mabp0v7s70caqgtzweatzd95` | 2xx | 200 |  | pass |
| 12 | Lesson comments | GET | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/comments` | 2xx | 200 |  | pass |

### 10 · Question Banks & Exams

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create question bank | POST | `/api/v1/question-banks` | 2xx | 201 |  | pass |
| 2 | List banks | GET | `/api/v1/question-banks` | 2xx | 200 |  | pass |
| 3 | Show bank | GET | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62` | 2xx | 200 |  | pass |
| 4 | Update bank | PUT | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62` | 2xx | 200 |  | pass |
| 5 | Add MCQ | POST | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62/questions` | 2xx | 201 |  | pass |
| 6 | Add true/false | POST | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62/questions` | 2xx | 201 |  | pass |
| 7 | Add essay | POST | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62/questions` | 2xx | 201 |  | pass |
| 8 | List questions | GET | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62/questions` | 2xx | 200 |  | pass |
| 9 | Show question | GET | `/api/v1/questions/01mabp0yrr14h1cs5zwx749nb0` | 2xx | 200 |  | pass |
| 10 | Update question | PUT | `/api/v1/questions/01mabp0yrr14h1cs5zwx749nb0` | 2xx | 200 |  | pass |
| 11 | Update question with image (multipart) | POST | `/api/v1/questions/01mabp0z4qgzs4cyae9htmphzc` | 200, 422 | 200 |  | pass |
| 12 | Create exam | POST | `/api/v1/exams` | 2xx | 201 |  | pass |
| 13 | Attach questions | POST | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/questions` | 2xx | 200 |  | pass |
| 14 | List exams | GET | `/api/v1/exams` | 2xx | 200 |  | pass |
| 15 | Show exam | GET | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8` | 2xx | 200 |  | pass |
| 16 | Update exam | PUT | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8` | 2xx | 200 |  | pass |
| 17 | My exams (student) | GET | `/api/v1/my/exams` | 2xx | 200 |  | pass |
| 18 | Start attempt | POST | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/attempts` | 2xx | 201 |  | pass |
| 19 | Show attempt (student) | GET | `/api/v1/attempts/01mabp13fwc4fea3jeycxwnaw2` | 2xx | 200 |  | pass |
| 20 | Submit attempt | POST | `/api/v1/attempts/01mabp13fwc4fea3jeycxwnaw2/submit` | 2xx | 200 |  | pass |
| 21 | Review attempt (teacher) | GET | `/api/v1/attempts/01mabp13fwc4fea3jeycxwnaw2` | 2xx | 200 |  | pass |
| 22 | Grade essay | POST | `/api/v1/attempts/01mabp13fwc4fea3jeycxwnaw2/grade` | 2xx | 200 |  | pass |
| 23 | Exam results | GET | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/results` | 2xx | 200 |  | pass |
| 24 | Export results | GET | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/results/export` | 2xx | 200 |  | pass |

### 11 · Assignments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assignment | POST | `/api/v1/assignments` | 2xx | 201 |  | pass |
| 2 | List assignments (student) | GET | `/api/v1/assignments` | 2xx | 200 |  | pass |
| 3 | Show assignment | GET | `/api/v1/assignments/01mabp16fte916rv44z93m85w5` | 2xx | 200 |  | pass |
| 4 | Download assignment sheet (signed) | GET | `/api/v1/media/assignments/01mabp16fte916rv44z93m85w5?expires=179783...` | 200, 403, 404 | 200 |  | pass |
| 5 | Update assignment | PUT | `/api/v1/assignments/01mabp16fte916rv44z93m85w5` | 2xx | 200 |  | pass |
| 6 | Submit assignment (student) | POST | `/api/v1/assignments/01mabp16fte916rv44z93m85w5/submit` | 2xx | 201 |  | pass |
| 7 | Submissions | GET | `/api/v1/assignments/01mabp16fte916rv44z93m85w5/submissions` | 2xx | 200 |  | pass |
| 8 | Download submission (signed) | GET | `/api/v1/media/submissions/01mabp18ht8er6wcezsk9jh2ev?expires=179783...` | 200, 403, 404 | 200 |  | pass |
| 9 | Grade submission | POST | `/api/v1/assignments/submissions/01mabp18ht8er6wcezsk9jh2ev/grade` | 2xx | 200 |  | pass |

### 12 · Attendance, Guardians & Notifications

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Take attendance (assistant) | POST | `/api/v1/attendance` | 2xx | 201 |  | pass |
| 2 | Attendance list | GET | `/api/v1/attendance?group_id=01mabnzycgyqb3jn6nkg6rqa5p` | 2xx | 200 |  | pass |
| 3 | Export attendance | GET | `/api/v1/attendance/export?group_id=01mabnzycgyqb3jn6nkg6rqa5p` | 2xx | 200 |  | pass |
| 4 | Guardian dashboard | GET | `/api/v1/guardian/dashboard` | 2xx | 200 |  | pass |
| 5 | Child progress | GET | `/api/v1/guardian/children/01mabp00k28mypsvdzqcar8g6c/progress` | 2xx | 200 |  | pass |
| 6 | Child exams | GET | `/api/v1/guardian/children/01mabp00k28mypsvdzqcar8g6c/exams` | 2xx | 200 |  | pass |
| 7 | Child attendance | GET | `/api/v1/guardian/children/01mabp00k28mypsvdzqcar8g6c/attendance` | 2xx | 200 |  | pass |
| 8 | Child payments | GET | `/api/v1/guardian/children/01mabp00k28mypsvdzqcar8g6c/payments` | 2xx | 200 |  | pass |
| 9 | Guardian notifications | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 10 | My notifications (student) | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 11 | Unread only | GET | `/api/v1/notifications?unread=1` | 2xx | 200 |  | pass |
| 12 | Mark one read | POST | `/api/v1/notifications/5473ad4a-c06c-4960-a60d-76d2b15d0bc1/read` | 2xx | 200 |  | pass |
| 13 | Mark all read | POST | `/api/v1/notifications/read-all` | 2xx | 200 |  | pass |
| 14 | Notification preferences | GET | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 15 | Update preferences | PUT | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 16 | Register push token | POST | `/api/v1/notifications/push-tokens` | 2xx | 201 |  | pass |

### 13 · Chat

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Start direct chat (student → teacher) | POST | `/api/v1/chat/conversations/direct` | 2xx | 201 |  | pass |
| 2 | Send text message | POST | `/api/v1/chat/conversations/01mabp1gezqvyqa7qhsqjpx24b/messages` | 2xx | 201 |  | pass |
| 3 | Send video reply (teacher) | POST | `/api/v1/chat/conversations/01mabp1gezqvyqa7qhsqjpx24b/messages` | 201, 422 | 201 |  | pass |
| 4 | Download chat attachment (signed) | GET | `/api/v1/media/chat/01mabp1hex8g7h7wmrd7x3hshh?expires=1797843231&si...` | 200, 403, 404 | 200 |  | pass |
| 5 | Edit own message | PATCH | `/api/v1/chat/messages/01mabp1gw9t1e1fw70jtskbhg3` | 2xx | 200 |  | pass |
| 6 | Messages | GET | `/api/v1/chat/conversations/01mabp1gezqvyqa7qhsqjpx24b/messages` | 2xx | 200 |  | pass |
| 7 | Unread count | GET | `/api/v1/chat/unread-count` | 2xx | 200 |  | pass |
| 8 | Mark conversation read | POST | `/api/v1/chat/conversations/01mabp1gezqvyqa7qhsqjpx24b/read` | 2xx | 200 |  | pass |
| 9 | My conversations | GET | `/api/v1/chat/conversations` | 2xx | 200 |  | pass |
| 10 | Show conversation | GET | `/api/v1/chat/conversations/01mabp1gezqvyqa7qhsqjpx24b` | 2xx | 200 |  | pass |
| 11 | Group conversation | GET | `/api/v1/chat/groups/01mabnzycgyqb3jn6nkg6rqa5p/conversation` | 2xx | 200 |  | pass |
| 12 | Post in group (student) | POST | `/api/v1/chat/conversations/01mabp00ktvv8af2z09wfr4thy/messages` | 2xx | 201 |  | pass |
| 13 | Assistant reply in group | POST | `/api/v1/chat/conversations/01mabp00ktvv8af2z09wfr4thy/messages` | 2xx | 201 |  | pass |
| 14 | Mute student in group | POST | `/api/v1/chat/conversations/01mabp00ktvv8af2z09wfr4thy/participants/...` | 2xx | 200 |  | pass |
| 15 | Unmute student | POST | `/api/v1/chat/conversations/01mabp00ktvv8af2z09wfr4thy/participants/...` | 2xx | 200 |  | pass |
| 16 | Delete message (moderator) | DELETE | `/api/v1/chat/messages/01mabp1ntq751ghwc67yvr7z4v` | 2xx | 200 |  | pass |
| 17 | Broadcasting auth (Pusher) | POST | `/api/broadcasting/auth` | 200, 403 | 200 |  | pass |

### 14 · Live Sessions

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create live session | POST | `/api/v1/live/sessions` | 2xx | 201 |  | pass |
| 2 | List sessions | GET | `/api/v1/live/sessions` | 2xx | 200 |  | pass |
| 3 | Show session | GET | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv` | 2xx | 200 |  | pass |
| 4 | Update session | PUT | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv` | 2xx | 200 |  | pass |
| 5 | Start session | POST | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv/start` | 2xx | 200 |  | pass |
| 6 | Join (student) | POST | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv/join` | 2xx | 200 |  | pass |
| 7 | Attendees | GET | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv/attendees` | 2xx | 200 |  | pass |
| 8 | Leave (student) | POST | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv/leave` | 2xx | 200 |  | pass |
| 9 | End session | POST | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv/end` | 2xx | 200 |  | pass |

### 15 · Error & edge cases (every status code)

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | 401 · No token | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 2 | 401 · Invalid token | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 3 | 401 · Wrong password | POST | `/api/v1/auth/login` | 401 | 401 | `INVALID_CREDENTIALS` | pass |
| 4 | 422 · Login without fields | POST | `/api/v1/auth/login` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 5 | 403 · Supervisor register with a wrong admin secret | POST | `/api/v1/auth/mujtahid-admin/register` | 403 | 403 | `INVALID_ADMIN_SECRET` | pass |
| 6 | 422 · Register center with missing fields | POST | `/api/v1/auth/center/register` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 7 | 422 · Register teacher with a mobile already used | POST | `/api/v1/auth/teacher/register` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 8 | 201 · Sign up gives a view-only token | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 9 | 200 · Pending account: me shows access view_only | GET | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 10 | 200 · Pending account can read | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 11 | 403 · Pending account cannot write | POST | `/api/v1/courses` | 403 | 403 | `ACCOUNT_PENDING_APPROVAL` | pass |
| 12 | 200 · Pending account login (view-only) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 13 | 403 · Rejected account login | POST | `/api/v1/auth/login` | 403 | 403 | `ACCOUNT_REJECTED` | pass |
| 14 | 403 · Teacher opens supervisor endpoint | GET | `/api/v1/admin/pending-accounts` | 403 | 403 | `FORBIDDEN` | pass |
| 15 | 403 · Student creates a course | POST | `/api/v1/courses` | 403 | 403 | `HTTP_403` | pass |
| 16 | 403 · Another teacher edits this course | PUT | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed` | 403 | 403 | `HTTP_403` | pass |
| 17 | 403 · Guardian reads a child that is not theirs | GET | `/api/v1/guardian/children/01mabp017zxw2cvs66g4r9b8hs/attendance` | 403 | 403 | `HTTP_403` | pass |
| 18 | 404 · Unknown course id | GET | `/api/v1/courses/01ZZZZZZZZZZZZZZZZZZZZZZZZ` | 404 | 404 | `NOT_FOUND` | pass |
| 19 | 404 · Unknown route | GET | `/api/v1/does-not-exist` | 404 | 404 | `NOT_FOUND` | pass |
| 20 | 405 · Wrong HTTP method | DELETE | `/api/v1/health` | 405 | 405 | `HTTP_405` | pass |
| 21 | 422 · Create course without title | POST | `/api/v1/courses` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 22 | 422 · Redeem a used code | POST | `/api/v1/access-codes/redeem` | 422 | 422 | `HTTP_422` | pass |
| 23 | 422 · Exam: no attempts left | POST | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/attempts` | 422 | 422 | `HTTP_422` | pass |
| 24 | 422 · Chat: student to student | POST | `/api/v1/chat/conversations/direct` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 25 | Setup · expensive course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 26 | Publish the expensive course | POST | `/api/v1/courses/01mabp25h7372ftapc7nf296wz/publish` | 2xx | 200 |  | pass |
| 27 | 402 · Purchase without enough wallet balance | POST | `/api/v1/courses/01mabp25h7372ftapc7nf296wz/purchase` | 402 | 402 | `HTTP_402` | pass |
| 28 | Setup · plan without live sessions | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 29 | Setup · approve the pending teacher on the basic plan | POST | `/api/v1/admin/accounts/01mabp1yjb1q0kec6kdzcg4s1k/approve` | 2xx | 200 |  | pass |
| 30 | 402 · Feature not in plan (live) | POST | `/api/v1/live/sessions` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 31 | Setup · first course fits the plan | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 32 | Setup · unit in that course | POST | `/api/v1/courses/01mabp285199wsma7azew2fhew/units` | 2xx | 201 |  | pass |
| 33 | 402 · Feature not in plan (chapters) | POST | `/api/v1/units/01mabp297q61nteb52c72rmzvc/chapters` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 34 | 402 · Plan limit reached (max_courses = 1) | POST | `/api/v1/courses` | 402 | 402 | `HTTP_402` | pass |
| 35 | Setup · student for the basic teacher | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 36 | 402 · Plan limit reached (max_students = 1) | POST | `/api/v1/students` | 402 | 402 | `HTTP_402` | pass |
| 37 | Setup · second device for student 1 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 38 | 403 · Device limit reached | POST | `/api/v1/auth/login` | 403 | 403 | `DEVICE_LIMIT_REACHED` | pass |
| 39 | 409 · Delete a course that has enrollments | DELETE | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed` | 409 | 409 | `HTTP_409` | pass |
| 40 | 429 · Too many code attempts | POST | `/api/v1/access-codes/redeem` | 429 | 429 | `HTTP_429` | pass |

### 16 · Cleanup (destructive)

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Detach exam question | DELETE | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8/questions` | 2xx | 200 |  | pass |
| 2 | Delete assignment | DELETE | `/api/v1/assignments/01mabp16fte916rv44z93m85w5` | 2xx | 200 |  | pass |
| 3 | Delete live session | DELETE | `/api/v1/live/sessions/01mabp1qxfqwq3cwmy11e6xfjv` | 200, 409, 422 | 200 |  | pass |
| 4 | Delete comment | DELETE | `/api/v1/comments/01mabp0v7s70caqgtzweatzd95` | 2xx | 200 |  | pass |
| 5 | Delete note | DELETE | `/api/v1/notes/01mabp0f1pg10nh1fqxgfj78qp` | 2xx | 200 |  | pass |
| 6 | Delete asset | DELETE | `/api/v1/lessons/01mabp0d9hwpb27nyev1jw1vkf/assets/01mabp0ejd7qbqhmx...` | 200, 404 | 200 |  | pass |
| 7 | Delete lesson 2 | DELETE | `/api/v1/lessons/01mabp0dpwjh4m8gg1rb00h94c` | 2xx | 200 |  | pass |
| 8 | Delete notification | DELETE | `/api/v1/notifications/5473ad4a-c06c-4960-a60d-76d2b15d0bc1` | 2xx | 200 |  | pass |
| 9 | Disable course code | POST | `/api/v1/access-codes/01mabp0gzjjgzvq9dppzbctqkz/disable` | 2xx | 200 |  | pass |
| 10 | Cancel enrollment | POST | `/api/v1/enrollments/01mabp0kwkrwe6454qe6xa6qz1/cancel` | 2xx | 200 |  | pass |
| 11 | Remove group member | DELETE | `/api/v1/groups/01mabnzycgyqb3jn6nkg6rqa5p/members` | 2xx | 200 |  | pass |
| 12 | Block student device | PATCH | `/api/v1/auth/devices/01mabp06zph0jv2m5fhy6k84e3` | 2xx | 200 |  | pass |
| 13 | Remove student device | DELETE | `/api/v1/auth/devices/01mabp06zph0jv2m5fhy6k84e3` | 2xx | 200 |  | pass |
| 14 | Delete student 2 | DELETE | `/api/v1/students/01mabp017zxw2cvs66g4r9b8hs` | 2xx | 200 |  | pass |
| 15 | Delete assistant | DELETE | `/api/v1/assistants/01mabnzw6srv8ceep107e99ma9` | 2xx | 200 |  | pass |
| 16 | Remove center teacher | DELETE | `/api/v1/centers/01mabnzg1t2y6jc79s9r011xjj/teachers/01mabnzt4dn3ghs...` | 2xx | 200 |  | pass |
| 17 | Delete exam | DELETE | `/api/v1/exams/01mabp1144jybwmrjet6efhfn8` | 200, 409 | 200 |  | pass |
| 18 | Delete question | DELETE | `/api/v1/questions/01mabp0yrr14h1cs5zwx749nb0` | 200, 409 | 200 |  | pass |
| 19 | Delete question bank | DELETE | `/api/v1/question-banks/01mabp0wv0f2v30wh49cczaw62` | 200, 409 | 200 |  | pass |
| 20 | Delete chapter | DELETE | `/api/v1/chapters/01mabp0c4ba53jgz2hjny588yb` | 2xx | 200 |  | pass |
| 21 | Delete unit | DELETE | `/api/v1/units/01mabp0azbpnvh1ynxz808ygg2` | 200, 409 | 200 |  | pass |
| 22 | Delete group | DELETE | `/api/v1/groups/01mabnzycgyqb3jn6nkg6rqa5p` | 2xx | 200 |  | pass |
| 23 | Archive course | POST | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed/archive` | 2xx | 200 |  | pass |
| 24 | Delete course (409 when it has enrollments) | DELETE | `/api/v1/courses/01mabp09e9jkskhnbzqyk3f0ed` | 200, 409 | 200 |  | pass |
| 25 | Admin · cancel subscription | POST | `/api/v1/admin/subscriptions/01mabnzqfghet1kfedtxbkk19s/cancel` | 2xx | 200 |  | pass |
| 26 | Delete plan | DELETE | `/api/v1/plans/01mabnze1cn8mstd0rpmkhq9p6` | 200, 409 | 200 |  | pass |
| 27 | Logout (teacher) | POST | `/api/v1/auth/logout` | 2xx | 200 |  | pass |
