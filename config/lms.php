<?php

declare(strict_types=1);

return [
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
        'disk' => env('LMS_UPLOAD_DISK', 'local'),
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
