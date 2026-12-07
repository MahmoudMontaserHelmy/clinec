<?php

return [
    'ws' => [
        'host' => env('WS_HOST', '127.0.0.1'),
        'port' => (int) env('WS_PORT', 8080),
        'internal_port' => (int) env('WS_INTERNAL_PORT', 8081),
        'internal_secret' => env('WS_INTERNAL_SECRET', 'clinic-ws-secret-key-2026'),
        'public_url' => env('WS_PUBLIC_URL', 'ws://127.0.0.1:8080'),
    ],
    'files' => [
        'disk' => env('MEDICAL_FILES_DISK', 'private_medical'),
        'max_size_mb' => (int) env('MEDICAL_MAX_FILE_MB', 10),
        'signed_url_ttl_minutes' => 10,
        'allowed_mimes' => [
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/pdf',
            'application/dicom',
        ],
    ],
    'notifications' => [
        'default_nurse_escalation_seconds' => 120,
        'default_max_escalation_attempts' => 3,
    ],
];
