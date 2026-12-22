<?php

declare(strict_types=1);

return [
    // Web sign-in: the API token is kept in an httpOnly cookie that JavaScript cannot read.
    'auth_cookie' => [
        'name' => env('AUTH_COOKIE_NAME', 'mujtahid_token'),
        'minutes' => (int) env('AUTH_COOKIE_MINUTES', 60 * 24 * 30),
        'domain' => env('AUTH_COOKIE_DOMAIN'),
        'secure' => (bool) env('AUTH_COOKIE_SECURE', env('APP_ENV') === 'production'),
        // lax: frontend and API on the same site (e.g. app.example.com + api.example.com).
        // none: frontend on another site (needs secure=true).
        'same_site' => env('AUTH_COOKIE_SAME_SITE', 'lax'),
    ],

    // Browser origins allowed to call the API with cookies (comma separated).
    'frontend_urls' => array_values(array_filter(array_map('trim', explode(',', (string) env(
        'FRONTEND_URLS',
        'http://localhost:3000,http://localhost:5173,http://127.0.0.1:3000,http://127.0.0.1:5173',
    ))))),

    'subscription' => [
        'grace_days' => (int) env('LMS_SUBSCRIPTION_GRACE_DAYS', 7),
        'expiring_notice_days' => (int) env('LMS_SUBSCRIPTION_NOTICE_DAYS', 3),
    ],

    'features' => [
        'has_chapters', 'has_exams', 'has_assistants', 'has_live', 'has_assignments', 'has_chat',
    ],

    'limits' => [
        'max_students', 'max_teachers', 'max_courses',
    ],

    'uploads' => [
        // r2 (Cloudflare R2, default) or local (offline development only).
        'disk' => env('LMS_UPLOAD_DISK', 'r2'),
        // How long a presigned R2 link stays valid after the API has checked access.
        'temporary_url_minutes' => (int) env('LMS_TEMPORARY_URL_MINUTES', 120),
        'max_file_kb' => (int) env('LMS_MAX_FILE_KB', 20480),
        'max_video_kb' => (int) env('LMS_MAX_VIDEO_KB', 512000),
    ],

    'video' => [
        'signed_url_minutes' => (int) env('LMS_SIGNED_URL_MINUTES', 120),
    ],

    'live' => [
        'provider' => env('LMS_LIVE_PROVIDER', 'jitsi'),
        'jitsi_base_url' => env('LMS_JITSI_BASE_URL', 'https://meet.jit.si'),
    ],

    'notifications' => [
        'default_low_score_threshold' => (int) env('LMS_LOW_SCORE_THRESHOLD', 50),
    ],
];
