# Postman run report

Recorded run of `postman/Mujtahid-LMS-v2.postman_collection.json` on 2026-12-21, in order, against a fresh local database.

**323 requests, 323 passed, 0 failed.** A request passes when it returns the status it is meant to return: 2xx for normal calls, the listed code for error cases.

Every request and its full response body are in `postman/run-results.json`, and each request in the collection has the same response saved as an example. Tokens, passwords and URL signatures are replaced with placeholders.

## Status codes seen

| Status | Count | Meaning in this API |
|---|---|---|
| 200 | 220 | Success |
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
| 8 | Show plan | GET | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5` | 2xx | 200 |  | pass |
| 9 | Update plan | PUT | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5` | 2xx | 200 |  | pass |
| 10 | Create a plan to delete | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 11 | Delete plan | DELETE | `/api/v1/plans/01macpbaycn5fpqhvpn2242wkx` | 2xx | 200 |  | pass |
| 12 | 404 · Deleted plan is gone | GET | `/api/v1/plans/01macpbaycn5fpqhvpn2242wkx` | 404 | 404 | `NOT_FOUND` | pass |

### 02 · Registrations & Approvals

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Register center | POST | `/api/v1/auth/center/register` | 2xx | 201 |  | pass |
| 2 | Register independent teacher | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 3 | Register teacher (to be rejected) | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 4 | Pending accounts | GET | `/api/v1/admin/pending-accounts` | 2xx | 200 |  | pass |
| 5 | Approve center (14-day trial) | POST | `/api/v1/admin/accounts/01macpbct5bhxvqt2vxf0k95c6/approve` | 2xx | 200 |  | pass |
| 6 | Approve independent teacher (paid month) | POST | `/api/v1/admin/accounts/01macpbdq12tsrxz9zjx689j55/approve` | 2xx | 200 |  | pass |
| 7 | Reject account | POST | `/api/v1/admin/accounts/01macpbegh3x3gexfcx1s23g6h/reject` | 2xx | 200 |  | pass |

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
| 9 | Admin · activate subscription | POST | `/api/v1/admin/subscriptions/01macpbmb050ay3ydsr6tbqh6y/activate` | 2xx | 200 |  | pass |
| 10 | Admin · grant subscription to center | POST | `/api/v1/admin/subscriptions` | 2xx | 201 |  | pass |
| 11 | Admin · custom features | PUT | `/api/v1/admin/subscriptions/01macpbnqtdb9b3tp7p9c691hh/custom-features` | 2xx | 200 |  | pass |

### 04 · Directories & Center Teachers

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Users | GET | `/api/v1/users` | 2xx | 200 |  | pass |
| 2 | Users · students | GET | `/api/v1/users?role=student` | 2xx | 200 |  | pass |
| 3 | Independent teachers | GET | `/api/v1/teachers/independent` | 2xx | 200 |  | pass |
| 4 | Center teachers (all) | GET | `/api/v1/teachers/centers` | 2xx | 200 |  | pass |
| 5 | Center · add teacher | POST | `/api/v1/centers/01macpbctwqdt80eb0k9kthaw9/teachers` | 2xx | 201 |  | pass |
| 6 | Center · list teachers | GET | `/api/v1/centers/01macpbctwqdt80eb0k9kthaw9/teachers` | 2xx | 200 |  | pass |
| 7 | Center · update teacher | PUT | `/api/v1/centers/01macpbctwqdt80eb0k9kthaw9/teachers/01macpbs1kz0y0k...` | 2xx | 200 |  | pass |
| 8 | Login center teacher | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |

### 05 · Team: Assistants & Groups

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assistant | POST | `/api/v1/assistants` | 2xx | 201 |  | pass |
| 2 | Login assistant | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 3 | List assistants | GET | `/api/v1/assistants` | 2xx | 200 |  | pass |
| 4 | Show assistant | GET | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h` | 2xx | 200 |  | pass |
| 5 | Update assistant | PUT | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h` | 2xx | 200 |  | pass |
| 6 | Create group (as assistant) | POST | `/api/v1/groups` | 2xx | 201 |  | pass |
| 7 | List groups | GET | `/api/v1/groups` | 2xx | 200 |  | pass |
| 8 | Show group | GET | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt` | 2xx | 200 |  | pass |
| 9 | Update group | PUT | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt` | 2xx | 200 |  | pass |
| 10 | Assistant activity log | GET | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h/logs` | 2xx | 200 |  | pass |

### 06 · Students, Guardians & Devices

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create student 1 (into group) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 2 | Create student 2 (sibling) | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 3 | Create guardian | POST | `/api/v1/guardians` | 2xx | 201 |  | pass |
| 4 | Add students to group | POST | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt/members` | 2xx | 200 |  | pass |
| 5 | List students | GET | `/api/v1/students?per_page=20` | 2xx | 200 |  | pass |
| 6 | Show student | GET | `/api/v1/students/01macpc0kfpshzpnz129qhcb9m` | 2xx | 200 |  | pass |
| 7 | Update student (as assistant) | PUT | `/api/v1/students/01macpc0kfpshzpnz129qhcb9m` | 2xx | 200 |  | pass |
| 8 | Reset student password | POST | `/api/v1/students/01macpc0kfpshzpnz129qhcb9m/reset-password` | 2xx | 200 |  | pass |
| 9 | Center students | GET | `/api/v1/centers/01macpbctwqdt80eb0k9kthaw9/students` | 2xx | 200 |  | pass |
| 10 | Teacher students | GET | `/api/v1/teachers/01macpbdqqtjnrem66800212tx/students` | 2xx | 200 |  | pass |
| 11 | Import preview (CSV/XLSX) | POST | `/api/v1/students/import/preview` | 200, 422 | 200 |  | pass |
| 12 | Import confirm | POST | `/api/v1/students/import/confirm` | 201, 422 | 201 |  | pass |
| 13 | Export students (xlsx) | GET | `/api/v1/students/export?format=xlsx` | 2xx | 200 |  | pass |
| 14 | Login student 1 (device) | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 15 | Login student 2 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 16 | Login guardian | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 17 | Update my profile (student) | PUT | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 18 | Update my profile (guardian, English) | PUT | `/api/v1/auth/me` | 2xx | 200 |  | pass |
| 19 | My devices (student) | GET | `/api/v1/auth/devices` | 2xx | 200 |  | pass |
| 20 | Student's devices (teacher) | GET | `/api/v1/auth/devices?user_id=01macpc0k0wn7g9vs5ja65yeh5` | 2xx | 200 |  | pass |

### 07 · Courses & Content

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 2 | List courses (owner) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 3 | Show course | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1` | 2xx | 200 |  | pass |
| 4 | Update course | PUT | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1` | 2xx | 200 |  | pass |
| 5 | Create unit | POST | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/units` | 2xx | 201 |  | pass |
| 6 | List units | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/units` | 2xx | 200 |  | pass |
| 7 | Update unit | PUT | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff` | 2xx | 200 |  | pass |
| 8 | Create chapter (has_chapters) | POST | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff/chapters` | 2xx | 201 |  | pass |
| 9 | List chapters | GET | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff/chapters` | 2xx | 200 |  | pass |
| 10 | Update chapter | PUT | `/api/v1/chapters/01macpch854wj0t3krbzwp3x2z` | 2xx | 200 |  | pass |
| 11 | Create lesson 1 (video) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 12 | Create lesson 2 (pdf) | POST | `/api/v1/lessons` | 2xx | 201 |  | pass |
| 13 | Update lesson | PUT | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68` | 2xx | 200 |  | pass |
| 14 | Upload lesson asset (video file) | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/assets` | 2xx | 201 |  | pass |
| 15 | Lesson note (teacher) | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/notes` | 2xx | 201 |  | pass |
| 16 | Update note | PUT | `/api/v1/notes/01macpctp08pa5zvppy3a3sanq` | 2xx | 200 |  | pass |
| 17 | Publish course | POST | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/publish` | 2xx | 200 |  | pass |
| 18 | Course tree (teacher) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/tree` | 2xx | 200 |  | pass |
| 19 | List lessons of course (teacher) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/lessons` | 2xx | 200 |  | pass |
| 20 | List lessons of unit | GET | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff/lessons` | 2xx | 200 |  | pass |
| 21 | List lessons of chapter | GET | `/api/v1/chapters/01macpch854wj0t3krbzwp3x2z/lessons` | 2xx | 200 |  | pass |
| 22 | List lesson files (teacher) | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/assets` | 2xx | 200 |  | pass |

### 08 · Codes, Wallet, Enrollments & Payments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Generate wallet codes | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 2 | Generate course code | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 3 | List codes | GET | `/api/v1/access-codes?batch_code=B261221HDZGD` | 2xx | 200 |  | pass |
| 4 | Export code batch | GET | `/api/v1/access-codes/export?batch_code=B261221HDZGD` | 2xx | 200 |  | pass |
| 5 | Redeem wallet code (student 1) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 6 | Redeem wallet code (student 2) | POST | `/api/v1/access-codes/redeem` | 2xx | 200 |  | pass |
| 7 | Course catalog (student) | GET | `/api/v1/courses` | 2xx | 200 |  | pass |
| 8 | Quote (student 1) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/quote` | 2xx | 200 |  | pass |
| 9 | Purchase with wallet (student 1) | POST | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/purchase` | 2xx | 201 |  | pass |
| 10 | Quote with sibling discount (student 2) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/quote` | 2xx | 200 |  | pass |
| 11 | Purchase with wallet (student 2) | POST | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/purchase` | 2xx | 201 |  | pass |
| 12 | My wallet | GET | `/api/v1/wallet` | 2xx | 200 |  | pass |
| 13 | Enroll a group manually | POST | `/api/v1/enrollments` | 2xx | 201 |  | pass |
| 14 | List enrollments | GET | `/api/v1/enrollments?course_id=01macpcdm5byxxah7mft7z5bb1` | 2xx | 200 |  | pass |
| 15 | Record cash payment | POST | `/api/v1/payments/cash` | 2xx | 201 |  | pass |
| 16 | List payments | GET | `/api/v1/payments` | 2xx | 200 |  | pass |
| 17 | Show payment | GET | `/api/v1/payments/01macpd59df3mqb5rxmv0ysnc4` | 2xx | 200 |  | pass |
| 18 | Adjust student wallet | POST | `/api/v1/wallet/adjust` | 2xx | 201 |  | pass |
| 19 | Student wallet (teacher view) | GET | `/api/v1/students/01macpc0kfpshzpnz129qhcb9m/wallet` | 2xx | 200 |  | pass |

### 09 · Student Learning

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | My courses | GET | `/api/v1/my/courses` | 2xx | 200 |  | pass |
| 2 | Course tree (student) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/tree` | 2xx | 200 |  | pass |
| 3 | List lessons (student: locks and progress) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/lessons` | 2xx | 200 |  | pass |
| 4 | Open lesson 1 | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68` | 2xx | 200 |  | pass |
| 5 | List lesson files (student) | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/assets` | 2xx | 200 |  | pass |
| 6 | List files of locked lesson 2 (student) | GET | `/api/v1/lessons/01macpcrt78dzeddgqk1mnj7te/assets` | 403 | 403 | `LESSON_LOCKED` | pass |
| 7 | Open lesson 2 (locked until lesson 1 done) | GET | `/api/v1/lessons/01macpcrt78dzeddgqk1mnj7te` | 403 | 403 | `LESSON_LOCKED` | pass |
| 8 | Save progress | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/progress` | 2xx | 200 |  | pass |
| 9 | Signed video URL | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/assets/01macpct550n0qkjm...` | 200, 404 | 200 |  | pass |
| 10 | Play video (link from the previous response) | GET | `/api/v1/media/assets/01macpct550n0qkjmkt8c1csfd?expires=1797877173&...` | 200, 403, 404 | 200 |  | pass |
| 11 | Lesson notes (student) | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/notes` | 2xx | 200 |  | pass |
| 12 | Ask a question (comment) | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/comments` | 2xx | 201 |  | pass |
| 13 | Reply (teacher) | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/comments` | 2xx | 201 |  | pass |
| 14 | Pin comment (moderation) | PATCH | `/api/v1/comments/01macpdd3mnc3515s8rps0djgt` | 2xx | 200 |  | pass |
| 15 | Lesson comments | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/comments` | 2xx | 200 |  | pass |

### 10 · Question Banks & Exams

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create question bank | POST | `/api/v1/question-banks` | 2xx | 201 |  | pass |
| 2 | List banks | GET | `/api/v1/question-banks` | 2xx | 200 |  | pass |
| 3 | Show bank | GET | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2` | 2xx | 200 |  | pass |
| 4 | Update bank | PUT | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2` | 2xx | 200 |  | pass |
| 5 | Add MCQ | POST | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/questions` | 2xx | 201 |  | pass |
| 6 | Add true/false | POST | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/questions` | 2xx | 201 |  | pass |
| 7 | Add essay | POST | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/questions` | 2xx | 201 |  | pass |
| 8 | List questions | GET | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/questions` | 2xx | 200 |  | pass |
| 9 | Show question | GET | `/api/v1/questions/01macpdhq3xtjss3vbz1pt9vh7` | 2xx | 200 |  | pass |
| 10 | Update question | PUT | `/api/v1/questions/01macpdhq3xtjss3vbz1pt9vh7` | 2xx | 200 |  | pass |
| 11 | Update question with image (multipart) | POST | `/api/v1/questions/01macpdj7wgjx6bk9eqth56spz` | 200, 422 | 200 |  | pass |
| 12 | Create exam | POST | `/api/v1/exams` | 2xx | 201 |  | pass |
| 13 | Attach questions | POST | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/questions` | 2xx | 200 |  | pass |
| 14 | List exams | GET | `/api/v1/exams` | 2xx | 200 |  | pass |
| 15 | Show exam | GET | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste` | 2xx | 200 |  | pass |
| 16 | Update exam | PUT | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste` | 2xx | 200 |  | pass |
| 17 | My exams (student) | GET | `/api/v1/my/exams` | 2xx | 200 |  | pass |
| 18 | Start attempt | POST | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/attempts` | 2xx | 201 |  | pass |
| 19 | Show attempt (student) | GET | `/api/v1/attempts/01macpdqvvdnr3z0n7zpr9cxmt` | 2xx | 200 |  | pass |
| 20 | Submit attempt | POST | `/api/v1/attempts/01macpdqvvdnr3z0n7zpr9cxmt/submit` | 2xx | 200 |  | pass |
| 21 | Review attempt (teacher) | GET | `/api/v1/attempts/01macpdqvvdnr3z0n7zpr9cxmt` | 2xx | 200 |  | pass |
| 22 | Grade essay | POST | `/api/v1/attempts/01macpdqvvdnr3z0n7zpr9cxmt/grade` | 2xx | 200 |  | pass |
| 23 | Exam results | GET | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/results` | 2xx | 200 |  | pass |
| 24 | Export results | GET | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/results/export` | 2xx | 200 |  | pass |

### 11 · Assignments

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create assignment | POST | `/api/v1/assignments` | 2xx | 201 |  | pass |
| 2 | List assignments (student) | GET | `/api/v1/assignments` | 2xx | 200 |  | pass |
| 3 | Show assignment | GET | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4` | 2xx | 200 |  | pass |
| 4 | Download assignment sheet (signed) | GET | `/api/v1/media/assignments/01macpdvr8sttd03zd50ypj5v4?expires=179787...` | 200, 403, 404 | 200 |  | pass |
| 5 | Update assignment | PUT | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4` | 2xx | 200 |  | pass |
| 6 | Submit assignment (student) | POST | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4/submit` | 2xx | 201 |  | pass |
| 7 | Submissions | GET | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4/submissions` | 2xx | 200 |  | pass |
| 8 | Download submission (signed) | GET | `/api/v1/media/submissions/01macpdy6p53mynejjw4w3ns65?expires=179787...` | 200, 403, 404 | 200 |  | pass |
| 9 | Grade submission | POST | `/api/v1/assignments/submissions/01macpdy6p53mynejjw4w3ns65/grade` | 2xx | 200 |  | pass |

### 12 · Attendance, Guardians & Notifications

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Take attendance (assistant) | POST | `/api/v1/attendance` | 2xx | 201 |  | pass |
| 2 | Attendance list | GET | `/api/v1/attendance?group_id=01macpbxzkatr6mpjr6vem5pjt` | 2xx | 200 |  | pass |
| 3 | Export attendance | GET | `/api/v1/attendance/export?group_id=01macpbxzkatr6mpjr6vem5pjt` | 2xx | 200 |  | pass |
| 4 | Guardian dashboard | GET | `/api/v1/guardian/dashboard` | 2xx | 200 |  | pass |
| 5 | Child progress | GET | `/api/v1/guardian/children/01macpc0kfpshzpnz129qhcb9m/progress` | 2xx | 200 |  | pass |
| 6 | Child exams | GET | `/api/v1/guardian/children/01macpc0kfpshzpnz129qhcb9m/exams` | 2xx | 200 |  | pass |
| 7 | Child attendance | GET | `/api/v1/guardian/children/01macpc0kfpshzpnz129qhcb9m/attendance` | 2xx | 200 |  | pass |
| 8 | Child payments | GET | `/api/v1/guardian/children/01macpc0kfpshzpnz129qhcb9m/payments` | 2xx | 200 |  | pass |
| 9 | Guardian notifications | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 10 | My notifications (student) | GET | `/api/v1/notifications` | 2xx | 200 |  | pass |
| 11 | Unread only | GET | `/api/v1/notifications?unread=1` | 2xx | 200 |  | pass |
| 12 | Mark one read | POST | `/api/v1/notifications/1e84f10b-8f68-42d6-a426-f17c80a6b62e/read` | 2xx | 200 |  | pass |
| 13 | Mark all read | POST | `/api/v1/notifications/read-all` | 2xx | 200 |  | pass |
| 14 | Notification preferences | GET | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 15 | Update preferences | PUT | `/api/v1/notifications/preferences` | 2xx | 200 |  | pass |
| 16 | Register push token | POST | `/api/v1/notifications/push-tokens` | 2xx | 201 |  | pass |

### 13 · Chat

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Start direct chat (student → teacher) | POST | `/api/v1/chat/conversations/direct` | 2xx | 201 |  | pass |
| 2 | Send text message | POST | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q/messages` | 2xx | 201 |  | pass |
| 3 | Send video reply (teacher) | POST | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q/messages` | 201, 422 | 201 |  | pass |
| 4 | Download chat attachment (signed) | GET | `/api/v1/media/chat/01macpe95qs7p1yzfsby3k2kt2?expires=1797877204&si...` | 200, 403, 404 | 200 |  | pass |
| 5 | Edit own message | PATCH | `/api/v1/chat/messages/01macpe8059ww7wweesv81rdff` | 2xx | 200 |  | pass |
| 6 | Messages | GET | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q/messages` | 2xx | 200 |  | pass |
| 7 | Unread count | GET | `/api/v1/chat/unread-count` | 2xx | 200 |  | pass |
| 8 | Mark conversation read | POST | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q/read` | 2xx | 200 |  | pass |
| 9 | My conversations | GET | `/api/v1/chat/conversations` | 2xx | 200 |  | pass |
| 10 | Show conversation | GET | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q` | 2xx | 200 |  | pass |
| 11 | Group conversation | GET | `/api/v1/chat/groups/01macpbxzkatr6mpjr6vem5pjt/conversation` | 2xx | 200 |  | pass |
| 12 | Post in group (student) | POST | `/api/v1/chat/conversations/01macpc0r1b0qfa148gyv4we9g/messages` | 2xx | 201 |  | pass |
| 13 | Assistant reply in group | POST | `/api/v1/chat/conversations/01macpc0r1b0qfa148gyv4we9g/messages` | 2xx | 201 |  | pass |
| 14 | Mute student in group | POST | `/api/v1/chat/conversations/01macpc0r1b0qfa148gyv4we9g/participants/...` | 2xx | 200 |  | pass |
| 15 | Unmute student | POST | `/api/v1/chat/conversations/01macpc0r1b0qfa148gyv4we9g/participants/...` | 2xx | 200 |  | pass |
| 16 | Delete message (moderator) | DELETE | `/api/v1/chat/messages/01macpeezcbtbeacna9be9yewf` | 2xx | 200 |  | pass |
| 17 | Broadcasting auth (Pusher) | POST | `/api/broadcasting/auth` | 200, 403 | 200 |  | pass |

### 14 · Live Sessions

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Create live session | POST | `/api/v1/live/sessions` | 2xx | 201 |  | pass |
| 2 | List sessions | GET | `/api/v1/live/sessions` | 2xx | 200 |  | pass |
| 3 | Show session | GET | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x` | 2xx | 200 |  | pass |
| 4 | Update session | PUT | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x` | 2xx | 200 |  | pass |
| 5 | Start session | POST | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x/start` | 2xx | 200 |  | pass |
| 6 | Join (student) | POST | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x/join` | 2xx | 200 |  | pass |
| 7 | Attendees | GET | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x/attendees` | 2xx | 200 |  | pass |
| 8 | Leave (student) | POST | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x/leave` | 2xx | 200 |  | pass |
| 9 | End session | POST | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x/end` | 2xx | 200 |  | pass |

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
| 19 | 403 · Another teacher edits this course | PUT | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1` | 403 | 403 | `HTTP_403` | pass |
| 20 | 403 · Guardian reads a child that is not theirs | GET | `/api/v1/guardian/children/01macpc1fbfzbbxwcav9ak5nxe/attendance` | 403 | 403 | `HTTP_403` | pass |
| 21 | 404 · Unknown course id | GET | `/api/v1/courses/01ZZZZZZZZZZZZZZZZZZZZZZZZ` | 404 | 404 | `NOT_FOUND` | pass |
| 22 | 404 · Unknown route | GET | `/api/v1/does-not-exist` | 404 | 404 | `NOT_FOUND` | pass |
| 23 | 405 · Wrong HTTP method | DELETE | `/api/v1/health` | 405 | 405 | `HTTP_405` | pass |
| 24 | 422 · Create course without title | POST | `/api/v1/courses` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 25 | 422 · Redeem a used code | POST | `/api/v1/access-codes/redeem` | 422 | 422 | `HTTP_422` | pass |
| 26 | 422 · Exam: no attempts left | POST | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/attempts` | 422 | 422 | `HTTP_422` | pass |
| 27 | 422 · Chat: student to student | POST | `/api/v1/chat/conversations/direct` | 422 | 422 | `VALIDATION_ERROR` | pass |
| 28 | Setup · expensive course | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 29 | Publish the expensive course | POST | `/api/v1/courses/01macpf4h4v6p0nsp7h9232vgp/publish` | 2xx | 200 |  | pass |
| 30 | 402 · Purchase without enough wallet balance | POST | `/api/v1/courses/01macpf4h4v6p0nsp7h9232vgp/purchase` | 402 | 402 | `HTTP_402` | pass |
| 31 | Setup · plan without live sessions | POST | `/api/v1/plans` | 2xx | 201 |  | pass |
| 32 | Setup · approve the pending teacher on the basic plan | POST | `/api/v1/admin/accounts/01macpev1w16e9t287z2qjwf9k/approve` | 2xx | 200 |  | pass |
| 33 | 402 · Feature not in plan (live) | POST | `/api/v1/live/sessions` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 34 | Setup · first course fits the plan | POST | `/api/v1/courses` | 2xx | 201 |  | pass |
| 35 | Setup · unit in that course | POST | `/api/v1/courses/01macpf7h1n23p47wfy6xfsdbd/units` | 2xx | 201 |  | pass |
| 36 | 402 · Feature not in plan (chapters) | POST | `/api/v1/units/01macpf82gyycw53gzwg6f0dzk/chapters` | 402 | 402 | `FEATURE_NOT_IN_PLAN` | pass |
| 37 | 402 · Plan limit reached (max_courses = 1) | POST | `/api/v1/courses` | 402 | 402 | `HTTP_402` | pass |
| 38 | Setup · student for the basic teacher | POST | `/api/v1/students` | 2xx | 201 |  | pass |
| 39 | 402 · Plan limit reached (max_students = 1) | POST | `/api/v1/students` | 402 | 402 | `HTTP_402` | pass |
| 40 | Setup · second device for student 1 | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 41 | 403 · Device limit reached | POST | `/api/v1/auth/login` | 403 | 403 | `DEVICE_LIMIT_REACHED` | pass |
| 42 | 409 · Delete a course that has enrollments | DELETE | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1` | 409 | 409 | `HTTP_409` | pass |
| 43 | 429 · Too many code attempts | POST | `/api/v1/access-codes/redeem` | 429 | 429 | `HTTP_429` | pass |

### 16 · On/off switches & admin accounts

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Disable lesson | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/disable` | 2xx | 200 |  | pass |
| 2 | 403 · Student opens a switched-off lesson | GET | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68` | 403 | 403 | `CONTENT_DISABLED` | pass |
| 3 | Course tree (student: lesson hidden) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/tree` | 2xx | 200 |  | pass |
| 4 | Course tree (teacher: still listed with is_active=false) | GET | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/tree` | 2xx | 200 |  | pass |
| 5 | Enable lesson | POST | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/enable` | 2xx | 200 |  | pass |
| 6 | Disable unit | POST | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff/disable` | 2xx | 200 |  | pass |
| 7 | Enable unit | POST | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff/enable` | 2xx | 200 |  | pass |
| 8 | Disable chapter | POST | `/api/v1/chapters/01macpch854wj0t3krbzwp3x2z/disable` | 2xx | 200 |  | pass |
| 9 | Enable chapter | POST | `/api/v1/chapters/01macpch854wj0t3krbzwp3x2z/enable` | 2xx | 200 |  | pass |
| 10 | Disable group | POST | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt/disable` | 2xx | 200 |  | pass |
| 11 | 403 · Student posts in a switched-off group chat | POST | `/api/v1/chat/conversations/01macpc0r1b0qfa148gyv4we9g/messages` | 403 | 403 | `HTTP_403` | pass |
| 12 | Enable group | POST | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt/enable` | 2xx | 200 |  | pass |
| 13 | Disable assignment | POST | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4/disable` | 2xx | 200 |  | pass |
| 14 | Enable assignment | POST | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4/enable` | 2xx | 200 |  | pass |
| 15 | Disable question bank | POST | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/disable` | 2xx | 200 |  | pass |
| 16 | Enable question bank | POST | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2/enable` | 2xx | 200 |  | pass |
| 17 | Disable assistant | POST | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h/disable` | 2xx | 200 |  | pass |
| 18 | Enable assistant | POST | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h/enable` | 2xx | 200 |  | pass |
| 19 | Disable plan (supervisor) | POST | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5/disable` | 2xx | 200 |  | pass |
| 20 | Enable plan (supervisor) | POST | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5/enable` | 2xx | 200 |  | pass |
| 21 | 403 · Teacher switches off a plan | POST | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5/disable` | 403 | 403 | `HTTP_403` | pass |
| 22 | Setup · teacher account to manage | POST | `/api/v1/auth/teacher/register` | 2xx | 201 |  | pass |
| 23 | Admin · suspend account | POST | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j/suspend` | 2xx | 200 |  | pass |
| 24 | 401 · Old token after suspend | GET | `/api/v1/auth/me` | 401 | 401 | `UNAUTHENTICATED` | pass |
| 25 | 403 · Login while suspended | POST | `/api/v1/auth/login` | 403 | 403 | `ACCOUNT_SUSPENDED` | pass |
| 26 | Admin · activate account | POST | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j/activate` | 2xx | 200 |  | pass |
| 27 | Login after activate | POST | `/api/v1/auth/login` | 2xx | 200 |  | pass |
| 28 | Admin · delete account (soft) | DELETE | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j` | 2xx | 200 |  | pass |
| 29 | 401 · Login of a deleted account | POST | `/api/v1/auth/login` | 401 | 401 | `INVALID_CREDENTIALS` | pass |
| 30 | Admin · deleted accounts | GET | `/api/v1/users?trashed=only` | 2xx | 200 |  | pass |
| 31 | Admin · restore account | POST | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j/restore` | 2xx | 200 |  | pass |
| 32 | 409 · Restore an account that is not deleted | POST | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j/restore` | 409 | 409 | `HTTP_409` | pass |
| 33 | 409 · Supervisor deletes their own account | DELETE | `/api/v1/admin/accounts/01macpb5ysedh3sv9dyh4pjqme` | 409 | 409 | `HTTP_409` | pass |
| 34 | 403 · Center suspends an account | POST | `/api/v1/admin/accounts/01macpfy0t5y0ydey9fhwxmx1j/suspend` | 403 | 403 | `FORBIDDEN` | pass |

### 17 · More deletes

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Edit attendance record | PUT | `/api/v1/attendance/01macpe0brba359vrb8ej99mkk` | 2xx | 200 |  | pass |
| 2 | Delete attendance record | DELETE | `/api/v1/attendance/01macpe0brba359vrb8ej99mkk` | 2xx | 200 |  | pass |
| 3 | List guardians | GET | `/api/v1/guardians` | 2xx | 200 |  | pass |
| 4 | Unlink guardian from a student | DELETE | `/api/v1/guardians/01macpc2b77ay9kwe7fd5sn5n2/students/01macpc0kfpsh...` | 2xx | 200 |  | pass |
| 5 | Delete guardian account | DELETE | `/api/v1/guardians/01macpc2b77ay9kwe7fd5sn5n2` | 2xx | 200 |  | pass |
| 6 | Delete exam attempt (student can retake) | DELETE | `/api/v1/attempts/01macpdqvvdnr3z0n7zpr9cxmt` | 2xx | 200 |  | pass |
| 7 | Delete assignment submission (student can resubmit) | DELETE | `/api/v1/assignments/submissions/01macpdy6p53mynejjw4w3ns65` | 2xx | 200 |  | pass |
| 8 | Delete conversation | DELETE | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q` | 2xx | 200 |  | pass |
| 9 | 404 · Deleted conversation | GET | `/api/v1/chat/conversations/01macpe7hs9q7azp06fx58hv0q` | 404 | 404 | `NOT_FOUND` | pass |
| 10 | Setup · two codes | POST | `/api/v1/access-codes/generate` | 2xx | 201 |  | pass |
| 11 | Disable code | POST | `/api/v1/access-codes/01macpgzcpesbwth1nrr83y17s/disable` | 2xx | 200 |  | pass |
| 12 | Enable code | POST | `/api/v1/access-codes/01macpgzcpesbwth1nrr83y17s/enable` | 2xx | 200 |  | pass |
| 13 | Delete unused code | DELETE | `/api/v1/access-codes/01macpgzcshwcwws3rmt92vby5` | 2xx | 200 |  | pass |
| 14 | 409 · Delete a redeemed code | DELETE | `/api/v1/access-codes/01macpcycmd5vd4jnny6jhe3kd` | 409 | 409 | `HTTP_409` | pass |
| 15 | Cancel enrollment | POST | `/api/v1/enrollments/01macpd4e149jemwtkspp5mjxe/cancel` | 2xx | 200 |  | pass |
| 16 | Activate enrollment again | POST | `/api/v1/enrollments/01macpd4e149jemwtkspp5mjxe/activate` | 2xx | 200 |  | pass |
| 17 | Void payment | POST | `/api/v1/payments/01macpd2n49ysd60r3kddxwyzs/void` | 2xx | 200 |  | pass |
| 18 | 409 · Void the same payment again | POST | `/api/v1/payments/01macpd2n49ysd60r3kddxwyzs/void` | 409 | 409 | `HTTP_409` | pass |
| 19 | Register push token | POST | `/api/v1/notifications/push-tokens` | 2xx | 201 |  | pass |
| 20 | Remove push token | DELETE | `/api/v1/notifications/push-tokens` | 2xx | 200 |  | pass |

### 18 · Cleanup (destructive)

| # | Request | Method | URL | Expected | Got | error.code | Result |
|---|---|---|---|---|---|---|---|
| 1 | Detach exam question | DELETE | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste/questions` | 2xx | 200 |  | pass |
| 2 | Delete assignment | DELETE | `/api/v1/assignments/01macpdvr8sttd03zd50ypj5v4` | 2xx | 200 |  | pass |
| 3 | Delete live session | DELETE | `/api/v1/live/sessions/01macpehmtehrvc1v530bey90x` | 200, 409, 422 | 200 |  | pass |
| 4 | Delete comment | DELETE | `/api/v1/comments/01macpdd3mnc3515s8rps0djgt` | 2xx | 200 |  | pass |
| 5 | Delete note | DELETE | `/api/v1/notes/01macpctp08pa5zvppy3a3sanq` | 2xx | 200 |  | pass |
| 6 | Delete asset | DELETE | `/api/v1/lessons/01macpcpaytc9tgz1vnb9jfs68/assets/01macpct550n0qkjm...` | 200, 404 | 200 |  | pass |
| 7 | Delete lesson 2 | DELETE | `/api/v1/lessons/01macpcrt78dzeddgqk1mnj7te` | 2xx | 200 |  | pass |
| 8 | Delete notification | DELETE | `/api/v1/notifications/1e84f10b-8f68-42d6-a426-f17c80a6b62e` | 2xx | 200 |  | pass |
| 9 | Disable course code | POST | `/api/v1/access-codes/01macpcyvqwhfwjex6w40sq0td/disable` | 2xx | 200 |  | pass |
| 10 | Remove group member | DELETE | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt/members` | 2xx | 200 |  | pass |
| 11 | Block student device | PATCH | `/api/v1/auth/devices/01macpc9th3cr3efvrvbarxg06` | 2xx | 200 |  | pass |
| 12 | Remove student device | DELETE | `/api/v1/auth/devices/01macpc9th3cr3efvrvbarxg06` | 2xx | 200 |  | pass |
| 13 | Delete student 2 | DELETE | `/api/v1/students/01macpc1fbfzbbxwcav9ak5nxe` | 2xx | 200 |  | pass |
| 14 | Delete assistant | DELETE | `/api/v1/assistants/01macpbvd0qvqsv2gm5zf2nv1h` | 2xx | 200 |  | pass |
| 15 | Remove center teacher | DELETE | `/api/v1/centers/01macpbctwqdt80eb0k9kthaw9/teachers/01macpbs1kz0y0k...` | 2xx | 200 |  | pass |
| 16 | Delete exam | DELETE | `/api/v1/exams/01macpdn1bzh03s6f5wnhmtste` | 200, 409 | 200 |  | pass |
| 17 | Delete question | DELETE | `/api/v1/questions/01macpdhq3xtjss3vbz1pt9vh7` | 200, 409 | 200 |  | pass |
| 18 | Delete question bank | DELETE | `/api/v1/question-banks/01macpdf6d8570wzxgfk5r56c2` | 200, 409 | 200 |  | pass |
| 19 | Delete chapter | DELETE | `/api/v1/chapters/01macpch854wj0t3krbzwp3x2z` | 2xx | 200 |  | pass |
| 20 | Delete unit | DELETE | `/api/v1/units/01macpcfs9ge97g39q7xz8sdff` | 200, 409 | 200 |  | pass |
| 21 | Delete group | DELETE | `/api/v1/groups/01macpbxzkatr6mpjr6vem5pjt` | 2xx | 200 |  | pass |
| 22 | Archive course | POST | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1/archive` | 2xx | 200 |  | pass |
| 23 | Delete course (409 when it has enrollments) | DELETE | `/api/v1/courses/01macpcdm5byxxah7mft7z5bb1` | 200, 409 | 409 | `HTTP_409` | pass |
| 24 | Admin · cancel subscription | POST | `/api/v1/admin/subscriptions/01macpbnqtdb9b3tp7p9c691hh/cancel` | 2xx | 200 |  | pass |
| 25 | Delete main plan | DELETE | `/api/v1/plans/01macpb8t6024kpjfjabb00jt5` | 200, 409 | 200 |  | pass |
| 26 | Logout (teacher) | POST | `/api/v1/auth/logout` | 2xx | 200 |  | pass |
