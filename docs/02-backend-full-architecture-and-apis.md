# التصور الكامل للباك اند — الجداول، التدفق، والـ Endpoints (Mujtahid LMS v2)

هذا الملف يوثّق التصميم الكامل للباك اند: قواعد البيانات (المركزية + الخاصة بكل سنتر/مدرس)، تدفق العمل (System Flow)، وكل الـ Endpoints (CRUD كاملة + الميزات التنافسية) مع الحقول المطلوبة (`required`) والاختيارية (`optional`).

---

## أولاً: تصميم قواعد البيانات (Database Schema)

### A. قاعدة البيانات المركزية (`central`)

#### 1. `users`

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | المعرف الموحد |
| `name` | `string` | الاسم الكامل |
| `slug` | `string` (nullable, unique) | معرف الدخول للطالب وولي الأمر |
| `email` | `string` (nullable, unique) | البريد الإلكتروني |
| `mobile` | `string(20)` (nullable, unique) | رقم الموبايل |
| `role` | `string(30)` (index) | `supervisor \| center \| teacher \| assistant \| student \| guardian` |
| `status` | `string(30)` (index) | `pending \| active \| rejected \| suspended` |
| `governorate` | `string(100)` (nullable) | المحافظة |
| `locale` | `string(5)` (default `ar`) | اللغة المفضلة (`ar \| en`) |
| `password` | `string` | كلمة المرور المشفرة |
| `timestamps` | `timestamps` | |

#### 2. `user_devices` *(تقييد الأجهزة ومنع مشاركة الحساب)*

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | معرف الجهاز |
| `user_id` | `ulid` (FK -> `users.id`) | المستخدم |
| `device_id` | `string` | بصمة/معرف الجهاز |
| `device_name` | `string` (nullable) | اسم الجهاز/المتصفح |
| `last_used_at` | `timestamp` (nullable) | آخر نشاط |
| `is_blocked` | `boolean` (default `false`) | حظر الجهاز |
| *(index)* | `unique(user_id, device_id)` | منع تكرار نفس الجهاز لنفس المستخدم |

#### 3. `tenants`

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | معرف الـ Tenant |
| `owner_user_id` | `ulid` (FK -> `users.id`) | صاحب السنتر أو المدرس المستقل |
| `type` | `string(20)` | `center \| independent_teacher` |
| `name_ar` / `name_en` | `string` (nullable) | اسم السنتر/المنصة (يُستكمل في Onboarding) |
| `address_ar` / `address_en` | `string` (nullable) | العنوان |
| `subject_ar` / `subject_en` | `string` (nullable) | المادة (للمدرس المستقل) |
| `grade_levels` | `json` (nullable) | الصفوف الدراسية |
| `approx_teachers_count` | `int` (nullable) | عدد المدرسين التقريبي |
| `approx_students_count` | `int` (nullable) | عدد الطلاب التقريبي |
| `student_device_limit` | `unsignedTinyInt` (default `1`) | أقصى عدد أجهزة للطالب |
| `db_name` | `string` (unique) | اسم قاعدة البيانات المنفصلة |
| `onboarding_completed_at` | `timestamp` (nullable) | تاريخ إكمال الـ Onboarding |
| `approved_by` / `approved_at` / `rejection_reason` | | بيانات مراجعة السوبر فايزر |

#### 4. `plans` & `subscriptions` (التصميم المرن بجدولين فقط)

**`plans`**

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | معرف الباقة |
| `name_ar` / `name_en` | `string` | اسم الباقة بالعربي والإنجليزي |
| `description_ar` / `description_en` | `text` (nullable) | وصف الباقة |
| `prices` | `json` | مصفوفة المدد والأسعار المرنة (`key`, `label_ar`, `label_en`, `months`, `days`, `price_cents`) |
| `features` | `json` | ميزات وحدود الباقة (`has_chapters`, `has_exams`, `has_assistants`, `has_live`, `has_assignments`, `max_students`, `-1` لبلا حدود) |
| `is_active` | `boolean` (default `true`) | هل الباقة متاحة للشراء |
| `sort_order` | `int` (default `0`) | ترتيب العرض |

**`subscriptions`**

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | معرف الاشتراك |
| `tenant_id` | `ulid` (FK -> `tenants.id`) | السنتر أو المدرس المستقل |
| `plan_id` | `ulid` (FK -> `plans.id`) | الباقة المشترك بها |
| `price_key` | `string` (nullable) | مفتاح المدة المختارة من `plans.prices` (مثل `"1m"`, `"15m"`) |
| `custom_features` | `json` (nullable) | تخصيص ميزات/حدود لهذا الاشتراك فقط (Custom Deals / Add-ons) |
| `status` | `string(20)` | `trialing \| active \| past_due \| suspended \| cancelled` |
| `starts_at` | `timestamp` | تاريخ بداية الاشتراك |
| `ends_at` | `timestamp` (nullable) | تاريخ انتهاء الاشتراك |
| `trial_ends_at` | `timestamp` (nullable) | نهاية الفترة التجريبية |
| `grace_ends_at` | `timestamp` (nullable) | نهاية فترة السماح قبل الإيقاف |
| `amount_paid_cents` | `unsignedInt` (default `0`) | المبلغ المدفوع فعلياً |
| `payment_method` | `string(20)` | `online \| cash \| manual` |
| `gateway` / `gateway_ref` | `string` (nullable) | بوابة الدفع والمرجع |
| `notes` | `text` (nullable) | ملاحظات الإدارة |

#### 5. `tenant_user_directory` (توجيه سريع للـ Tenant DB)

| العمود | النوع | الوصف |
|---|---|---|
| `id` | `ulid` (PK) | المعرف |
| `tenant_id` | `ulid` (FK -> `tenants.id`) | السنتر أو المدرس المستقل |
| `user_id` | `ulid` (FK -> `users.id`) | المستخدم |
| `role` | `string(30)` | `teacher \| assistant \| student` |
| *(index)* | `unique(tenant_id, user_id)` | منع التكرار |

#### 6. `guardians` & `guardian_student_links`

| الجدول | الأعمدة |
|---|---|
| **`guardians`** | `id`, `user_id` (FK -> `users.id`), `created_by`, `timestamps` |
| **`guardian_student_links`** | `guardian_id` (FK), `tenant_id` (FK), `student_user_id` (FK -> `users.id`), `primary(guardian_id, tenant_id, student_user_id)` |

#### 7. `notifications` & `notification_preferences` *(إشعارات المنصة وولي الأمر)*

| الجدول | الأعمدة |
|---|---|
| **`notifications`** | `id` (uuid), `notifiable_type/id`, `type` (`absence \| low_score \| exam_result \| enrollment_expiring \| subscription_expiring`), `data` (json `ar/en`), `channels_sent` (json: `in_app \| push \| sms \| whatsapp`), `read_at`, `created_at` |
| **`notification_preferences`** | `id`, `user_id`, `channel` (`in_app \| push \| sms \| whatsapp \| email`), `type`, `enabled` (bool), `low_score_threshold` (int nullable) |

---

### B. قاعدة البيانات المنفصلة لكل سنتر / مدرس مستقل (`tenant_{id}`)

1. **`teachers`** *(مدرسي السنتر)*: `id`, `user_id`, `subject_ar`, `subject_en`, `grade_levels` (json), `timestamps`.
2. **`assistants`** *(المساعدين)*: `id`, `user_id`, `permissions` (json: `attendance.take`, `payments.collect`, `exams.grade`, `courses.manage`, `students.manage`, `comments.moderate`), `is_active`.
3. **`assistant_logs`** *(سجل عمليات المساعدين)*: `id`, `assistant_id`, `action`, `target_type`, `target_id`, `details` (json), `created_at`.
4. **`groups`** & **`group_members`** *(المجموعات والمواعيد)*:
   - `groups`: `id`, `teacher_id` (nullable), `name_ar`, `name_en`, `grade_level`, `schedule_ar`, `schedule_en`, `max_students`.
   - `group_members`: `id`, `group_id`, `student_id`, `unique(group_id, student_id)`.
5. **`students`**: `id`, `user_id`, `teacher_id` (nullable), `parent_mobile`, `sibling_group_code` (nullable), `wallet_balance_cents` (int default `0`), `created_by`.
6. **`wallet_transactions`**: `id`, `student_id`, `type` (`credit \| debit`), `amount_cents`, `source` (`access_code \| manual \| course_purchase`), `reference_id`, `created_by`, `created_at`.
7. **`courses`**: `id`, `teacher_id`, `title_ar`, `title_en`, `description_ar`, `description_en`, `pricing_type` (`free \| monthly \| full_course`), `price_cents`, `allow_sibling_discount` (bool), `sequential_lock` (bool), `status` (`draft \| published \| archived`).
8. **`units`**: `id`, `course_id`, `title_ar`, `title_en`, `sort`.
9. **`chapters`** *(مربوطة بميزة `has_chapters` في الباقة)*: `id`, `unit_id`, `title_ar`, `title_en`, `sort`.
10. **`lessons`**: `id`, `course_id`, `unit_id`, `chapter_id` (nullable), `title_ar`, `title_en`, `type` (`video \| pdf \| word \| link \| note`), `content_ar`, `content_en`, `available_at` (nullable), `is_free_preview`, `sort`.
11. **`lesson_assets`**: `id`, `lesson_id`, `type` (`video \| pdf \| file \| image`), `file_path`, `external_url`, `video_provider` (`local \| bunny \| vdocipher`), `video_id`, `duration_seconds`.
12. **`lesson_notes`**: `id`, `lesson_id`, `author_user_id`, `title_ar`, `title_en`, `body_ar`, `body_en`.
13. **`lesson_comments`** *(الأسئلة والتعليقات تحت الدرس)*: `id`, `lesson_id`, `user_id`, `parent_id` (nullable), `body`, `is_pinned` (bool), `is_hidden` (bool).
14. **`enrollments`**: `id`, `course_id`, `student_id`, `source` (`manual \| access_code \| payment \| wallet`), `status` (`active \| expired \| cancelled`), `expires_at`.
15. **`access_codes`** *(أكواد التفعيل والشحن)*: `id`, `batch_code`, `code` (unique), `target_type` (`course \| wallet`), `course_id` (nullable), `amount_cents` (nullable), `duration_days` (nullable), `max_uses` (default `1`), `used_count` (default `0`), `expires_at`, `status` (`active \| disabled`), `created_by`.
16. **`lesson_progress`**: `id`, `lesson_id`, `student_id`, `watched_percentage`, `completed_at`.
17. **`question_banks`**, **`questions`** (`type`: `mcq \| true_false \| essay`, `body_ar`, `body_en`, `allow_image_answer`), **`question_options`**.
18. **`exams`**: `id`, `course_id` (nullable), `unit_id` (nullable), `chapter_id` (nullable), `lesson_id` (nullable), `group_id` (nullable), `is_surprise` (bool), `title_ar`, `title_en`, `duration_minutes`, `max_attempts`, `show_result_immediately` (bool), `opens_at`, `closes_at`, `status`.
19. **`exam_attempts`**, **`attempt_answers`** (تشمل `essay_text` و `answer_image_path`).
20. **`assignments`** & **`assignment_submissions`** *(الواجبات المنزلية)*:
    - `assignments`: `id`, `course_id`, `lesson_id` (nullable), `group_id` (nullable), `title_ar`, `title_en`, `description_ar`, `description_en`, `attachment_path`, `max_score`, `due_at`.
    - `assignment_submissions`: `id`, `assignment_id`, `student_id`, `file_path`, `notes`, `score`, `feedback`, `graded_by`, `submitted_at`.
21. **`payments`**, **`invoices`**, **`attendance_records`** (`student_id`, `group_id`, `course_id`, `lesson_id`, `status`: `present \| absent`, `recorded_by`, `recorded_at`).

---

## ثانياً: تدفق النظام الكامل (System Flow)

1. **التسجيل والدخول وتقييد الأجهزة**:
   - السوبر فايزر يتولّد عبر `Mujtahid Admin Register` (`X-Admin-Secret`).
   - السنتر أو المدرس المستقل يسجل بالبيانات الأساسية فقط (`name`, `mobile`, `password` + اختياري `email`, `governorate`) ويدخل بحالة `pending` (أو وضع القراءة فقط).
   - عند دخول الطالب، يتم التحقق من `user_devices` ومقارنته بـ `student_device_limit` الخاص بالـ Tenant.
2. **الـ Onboarding واختيار الباقة**:
   - يستكمل بياناته (`name_ar/en`, `address` / `subject_ar/en`, `grade_levels`).
   - يختار الباقة والمدة المرنة (`plan_id` + `price_key`). عند الدفع أو التفعيل، يتم إنشاء الـ Database المنفصلة وتنفيذ الـ Migrations عليها أوتوماتيكياً.
3. **إدارة الفريق والطلاب والأكواد**:
   - السنتر يضيف مدرسين، ومجموعات (`groups`)، ومساعدين بصلاحيات محددة (مع تسجيل كل أفعالهم في `assistant_logs`).
   - إضافة الطلاب فردياً أو عبر **Excel/CSV Import** وتوليد `slug` + `password`، مع إمكانية طباعة **Access Codes** للكورسات أو المحفظة.
4. **التعليم والحماية والاختبارات**:
   - بناء الكورس (`Course -> Units -> [Chapters] -> Lessons + Notes + Comments`).
   - الفيديو يتسلم عبر **Signed URL + Watermark** باسم/كود الطالب.
   - المدرس/المساعد يتابع الواجبات، الاختبارات (درس/فصل/وحدة/كورس/مفاجئ)، والغياب على مستوى المجموعة.
5. **المتابعة والإشعارات التلقائية**:
   - إرسال إشعارات تلقائية لولي الأمر (غياب، درجة ضعيفة، نتيجة امتحان، قرب انتهاء الاشتراك) + داشبورد موحدة تجمّع كل أبنائه.

---

## ثالثاً: خريطة كل الـ Endpoints والحقول (Required vs Optional)

> **ملاحظة عامة:** كل الطلبات تدعم `Accept-Language: ar | en`، والطلبات المحمية تتطلب `Authorization: Bearer {token}`، والطلبات داخل Tenant تقبل `X-Tenant-Id` (تُستنتج تلقائياً لو المستخدم تابع لـ Tenant واحد).

### 1. Auth, Devices & Onboarding (`/api/v1/auth`, `/api/v1/onboarding`)

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/auth/mujtahid-admin/register` | `POST` | `X-Admin-Secret` | `name`, `email`, `password` | — |
| `/auth/center/register` | `POST` | Public | `name`, `mobile`, `password` | `email`, `governorate`, `center_name`, `approx_teachers_count`, `address` |
| `/auth/teacher/register` | `POST` | Public | `name`, `mobile`, `password` | `email`, `governorate`, `subject`, `grade_levels[]`, `approx_students_count` |
| `/auth/login` | `POST` | Public | `login` (email/mobile/slug), `password` | `device_id`, `device_name` |
| `/auth/logout` | `POST` | Bearer | — | — |
| `/auth/me` | `GET` | Bearer | — | — |
| `/auth/devices` | `GET` | Bearer | — | — |
| `/auth/devices/{device}` | `DELETE` | Staff/Supervisor | — | — |
| `/onboarding/center` | `PUT` | Center | `name_ar` | `name_en`, `address_ar`, `address_en`, `governorate`, `approx_teachers_count` |
| `/onboarding/teacher` | `PUT` | Teacher | `subject_ar` | `subject_en`, `grade_levels[]`, `governorate`, `approx_students_count` |

### 2. Supervisor Admin, Users & Plans (`/api/v1/admin`, `/api/v1/plans`, `/api/v1/subscriptions`)

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/admin/pending-accounts` | `GET` | Supervisor | — | `role`, `per_page` |
| `/admin/accounts/{user}/approve` | `POST` | Supervisor | — | `plan_id`, `price_key`, `trial_days` |
| `/admin/accounts/{user}/reject` | `POST` | Supervisor | — | `reason` |
| `/users` | `GET` | Supervisor | — | `role`, `status`, `search`, `per_page` |
| `/teachers/independent` | `GET` | Supervisor | — | `status`, `subject`, `governorate`, `search` |
| `/teachers/centers` | `GET` | Supervisor | — | `center_id`, `status`, `subject`, `governorate`, `search` |
| `/plans` | `GET` | Public/Auth | — | — |
| `/plans` | `POST` | Supervisor | `name_ar`, `name_en`, `prices[]` (`key`, `label_ar`, `label_en`, `months`, `price_cents`), `features` | `description_ar`, `description_en`, `prices.*.days`, `is_active`, `sort_order` |
| `/plans/{plan}` | `PUT` | Supervisor | — | `name_ar`, `name_en`, `description_ar`, `description_en`, `prices[]`, `features`, `is_active` |
| `/plans/{plan}` | `DELETE` | Supervisor | — | — |
| `/subscriptions/current` | `GET` | Center/Teacher | — | — |
| `/subscriptions/checkout` | `POST` | Center/Teacher | `plan_id`, `price_key` | — |
| `/admin/subscriptions/{subscription}/custom-features` | `PUT` | Supervisor | `custom_features` | `notes` |

### 3. Center, Teachers, Assistants, Groups, Students & Guardians

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/centers/{center}/teachers` | `GET / POST` | Center/Supervisor | *(POST)* `name`, `mobile`, `password`, `subject_ar` | `email`, `governorate`, `subject_en`, `grade_levels[]` |
| `/centers/{center}/teachers/{teacher}` | `PUT / DELETE` | Center/Supervisor | — | `name`, `subject_ar`, `subject_en`, `grade_levels[]` |
| `/centers/{center}/students` | `GET` | Center/Supervisor | — | `teacher_id`, `group_id`, `per_page` |
| `/teachers/{teacher}/students` | `GET` | Teacher/Center/Sup | — | `group_id`, `per_page` |
| `/assistants` | `GET / POST` | Center/Teacher *(Plan)* | *(POST)* `name`, `mobile`, `password`, `permissions[]` | `email` |
| `/assistants/{assistant}` | `PUT / DELETE` | Center/Teacher | — | `permissions[]`, `is_active` |
| `/assistants/{assistant}/logs` | `GET` | Center/Teacher | — | `from`, `to`, `per_page` |
| `/groups` | `GET / POST` | Staff | *(POST)* `name_ar` | `name_en`, `teacher_id`, `grade_level`, `schedule_ar`, `schedule_en`, `max_students` |
| `/groups/{group}` | `GET / PUT / DELETE` | Staff | — | `name_ar`, `name_en`, `schedule_ar`, `schedule_en`, `max_students` |
| `/groups/{group}/members` | `POST / DELETE` | Staff | `student_ids[]` | — |
| `/students` | `POST` | Center/Teacher/Sup | `name` (unique), `parent_mobile` | `mobile`, `email`, `teacher_id` *(req for Center)*, `group_id`, `sibling_group_code` |
| `/students/{student}` | `GET / PUT / DELETE` | Staff | — | `name`, `mobile`, `parent_mobile`, `teacher_id`, `sibling_group_code` |
| `/students/import/preview` | `POST` | Staff | `file` (CSV/Excel) | — |
| `/students/import/confirm` | `POST` | Staff | `file` (CSV/Excel) | `teacher_id`, `group_id`, `course_id` |
| `/students/export` | `GET` | Staff | — | `teacher_id`, `group_id`, `format` (`csv\|xlsx`) |
| `/guardians` | `POST` | Center/Teacher/Sup | `student_id`, `name` | — |

### 4. Courses, Units, Chapters, Lessons, Comments & Protected Video (`/api/v1/academics`)

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/courses` | `GET / POST` | Auth / Staff | *(POST)* `title_ar`, `pricing_type` | `title_en`, `description_ar`, `description_en`, `price_cents`, `allow_sibling_discount`, `sequential_lock`, `teacher_id` |
| `/courses/{course}` | `GET / PUT / DELETE` | Auth / Staff | — | `title_ar`, `title_en`, `description_ar`, `description_en`, `pricing_type`, `price_cents`, `sequential_lock` |
| `/courses/{course}/publish` | `POST` | Staff | — | — |
| `/courses/{course}/archive` | `POST` | Staff | — | — |
| `/courses/{course}/units` | `GET / POST` | Auth / Staff | *(POST)* `title_ar` | `title_en`, `sort` |
| `/units/{unit}` | `PUT / DELETE` | Staff | — | `title_ar`, `title_en`, `sort` |
| `/units/{unit}/chapters` | `GET / POST` | Auth / Staff *(Plan: `has_chapters`)* | *(POST)* `title_ar` | `title_en`, `sort` |
| `/chapters/{chapter}` | `PUT / DELETE` | Staff | — | `title_ar`, `title_en`, `sort` |
| `/lessons` | `POST` | Staff | `unit_id`, `title_ar`, `type` | `chapter_id`, `title_en`, `content_ar`, `content_en`, `available_at`, `is_free_preview`, `sort` |
| `/lessons/{lesson}` | `GET / PUT / DELETE` | Enrolled / Staff | — | `title_ar`, `title_en`, `content_ar`, `content_en`, `available_at`, `is_free_preview`, `sort` |
| `/lessons/{lesson}/assets` | `POST / DELETE` | Staff | `type` | `file`, `external_url`, `video_provider`, `video_id`, `duration_seconds` |
| `/lessons/{lesson}/assets/{asset}/signed-url` | `GET` | Enrolled / Staff | — | — |
| `/lessons/{lesson}/notes` | `GET / POST` | Enrolled / Staff | *(POST)* `title_ar`, `body_ar` | `title_en`, `body_en` |
| `/lessons/{lesson}/comments` | `GET / POST` | Enrolled / Staff | *(POST)* `body` | `parent_id` |
| `/comments/{comment}` | `PATCH / DELETE` | Author / Moderator | — | `is_pinned`, `is_hidden` |
| `/lessons/{lesson}/progress` | `POST` | Student | `watched_percentage` | `completed` |

### 5. Access Codes, Enrollments & Wallet (`/api/v1/billing`)

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/access-codes/generate` | `POST` | Staff | `target_type` (`course\|wallet`), `count` | `course_id`, `amount_cents`, `duration_days`, `max_uses`, `expires_at` |
| `/access-codes` | `GET` | Staff | — | `batch_code`, `status`, `course_id` |
| `/access-codes/{code}/disable` | `POST` | Staff | — | — |
| `/access-codes/redeem` | `POST` | Student | `code` | — |
| `/enrollments` | `POST` | Staff | `course_id`, `student_id` *(or `group_id`)* | `expires_at`, `apply_sibling_discount` |
| `/enrollments/{enrollment}/cancel` | `POST` | Staff | — | — |
| `/wallet` | `GET` | Student | — | — |
| `/payments/cash` | `POST` | Staff | `course_id`, `student_id`, `amount_cents` | `apply_sibling_discount` |

### 6. Exams, Assignments & Grading (`/api/v1/assessments`)

| Endpoint                                      | Method                                   | Auth              | الحقول Required                               | الحقول Optional                                                                                                                                              |
| --------------------------------------------- | ---------------------------------------- | ----------------- | --------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `/question-banks`                             | `GET / POST / PUT / DELETE`              | Teacher/Assistant | *(POST)* `title_ar`                           | `title_en`, `subject`                                                                                                                                        |
| `/question-banks/{bank}/questions`            | `GET / POST`                             | Teacher/Assistant | *(POST)* `type`, `body_ar`, `points`          | `body_en`, `options[]`, `correct_index`, `correct_boolean`, `allow_image_answer`                                                                             |
| `/exams`                                      | `GET / POST`                             | Auth / Teacher    | *(POST)* `title_ar`, `duration_minutes`       | `title_en`, `course_id`, `unit_id`, `chapter_id`, `lesson_id`, `group_id`, `is_surprise`, `show_result_immediately`, `max_attempts`, `opens_at`, `closes_at` |
| `/exams/{exam}`                               | `GET / PUT / DELETE`                     | Auth / Teacher    | —                                             | `title_ar`, `title_en`, `duration_minutes`, `status`, `show_result_immediately`                                                                              |
| `/exams/{exam}/questions`                     | `POST / DELETE`                          | Teacher/Assistant | `questions[]` (`question_id`, `points`)       | —                                                                                                                                                            |
| `/exams/{exam}/attempts`                      | `POST`                                   | Student           | —                                             | —                                                                                                                                                            |
| `/attempts/{attempt}/submit`                  | `POST`                                   | Student           | `answers[]`                                   | `answers.*.essay_image`                                                                                                                                      |
| `/attempts/{attempt}/grade`                   | `POST`                                   | Teacher/Assistant | `grades[]` (`answer_id`, `points_awarded`)    | `note`                                                                                                                                                       |
| `/exams/{exam}/results`                       | `GET`                                    | Staff             | —                                             | `group_id`                                                                                                                                                   |
| `/exams/{exam}/results/export`                | `GET`                                    | Staff             | —                                             | `format` (`csv\|xlsx`)                                                                                                                                       |
| `/assignments`                                | `GET / POST` *(Plan: `has_assignments`)* | Auth / Staff      | *(POST)* `course_id`, `title_ar`, `max_score` | `lesson_id`, `group_id`, `title_en`, `description_ar`, `description_en`, `file`, `due_at`                                                                    |
| `/assignments/{assignment}/submit`            | `POST`                                   | Student           | `file`                                        | `notes`                                                                                                                                                      |
| `/assignments/submissions/{submission}/grade` | `POST`                                   | Staff             | `score`                                       | `feedback`                                                                                                                                                   |

### 7. Attendance, Guardian Dashboard & Notifications

| Endpoint | Method | Auth | الحقول Required | الحقول Optional |
|---|---|---|---|---|
| `/attendance` | `GET / POST` | Staff | *(POST)* `course_id`, `records[]` (`student_id`, `status`) | `group_id`, `lesson_id`, `date` |
| `/attendance/export` | `GET` | Staff | — | `course_id`, `group_id`, `from`, `to` |
| `/guardian/dashboard` | `GET` | Guardian | — | `student_id` |
| `/guardian/children/{student}/progress` | `GET` | Guardian | — | — |
| `/guardian/children/{student}/exams` | `GET` | Guardian | — | — |
| `/guardian/children/{student}/attendance` | `GET` | Guardian | — | `from`, `to` |
| `/guardian/children/{student}/payments` | `GET` | Guardian | — | — |
| `/notifications` | `GET` | Bearer | — | `per_page` |
| `/notifications/{id}/read` | `POST` | Bearer | — | — |
| `/notifications/read-all` | `POST` | Bearer | — | — |
| `/notifications/preferences` | `GET / PUT` | Bearer | *(PUT)* `preferences[]` (`channel`, `type`, `enabled`) | `low_score_threshold` |
