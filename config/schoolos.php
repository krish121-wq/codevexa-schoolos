<?php

return [
    'name' => env('APP_NAME', 'Codevexa SchoolOS'),
    'base_domain' => env('SCHOOLOS_BASE_DOMAIN', 'schoolos.local'),
    'central_domains' => array_filter(array_map(
        'trim',
        explode(',', (string) env('SCHOOLOS_CENTRAL_DOMAINS', 'localhost,127.0.0.1,admin.schoolos.local,schoolos.local'))
    )),

    'demo_mode' => (bool) env('APP_DEMO_MODE', true),
    'demo_school_slug' => env('SCHOOLOS_DEMO_SLUG', 'green-valley'),

    'security' => [
        'blind_index_key' => env('SCHOOLOS_BLIND_INDEX_KEY', ''),
        'enforce_https_headers' => (bool) env('SCHOOLOS_ENFORCE_HSTS', false),
        'upload_max_kb' => (int) env('SCHOOLOS_UPLOAD_MAX_KB', 5120),
        'allowed_upload_mimes' => [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/csv',
        ],
        'backup_encryption_key' => env('SCHOOLOS_BACKUP_KEY', ''),
    ],

    'defaults' => [
        'primary_color' => '#0B7C8F',
        'ink_color' => '#0A1237',
        'accent_color' => '#F5A524',
        'success_color' => '#16A34A',
        'danger_color' => '#DC2626',
        'timezone' => 'Asia/Kolkata',
        'locale' => 'en',
        'attendance_cutoff_time' => '10:00',
        'attendance_edit_window_minutes' => 120,
        'data_retention_days' => 1095,
    ],

    'modules' => [
        'website' => 'Public School Website & CMS',
        'admissions' => 'Online Admissions & Enquiry CRM',
        'students' => 'Student Information & Academics',
        'attendance' => 'Attendance & Absence Alerts',
        'fees' => 'Fee Management & Razorpay',
        'exams' => 'Exams, Results & Report Cards',
        'notices' => 'Notices & Broadcasts',
        'whatsapp' => 'WhatsApp Automation Engine',
        'portals' => 'Parent, Student & Teacher Portals',
        'reports' => 'Reports & Analytics',
        'transport' => 'Transport Management',
        'library' => 'Library Management',
        'inventory' => 'Inventory & Stationery',
        'staff_payroll' => 'Staff Directory & Payroll',
    ],

    'whatsapp' => [
        'default_driver' => env('WHATSAPP_DRIVER', 'log'),
        'graph_version' => env('WHATSAPP_GRAPH_VERSION', 'v21.0'),
        'rate_limit_per_minute' => (int) env('WHATSAPP_RATE_LIMIT_PER_MINUTE', 60),
        'default_phone_number_id' => env('WHATSAPP_DEFAULT_PHONE_NUMBER_ID', ''),
        'default_access_token' => env('WHATSAPP_DEFAULT_ACCESS_TOKEN', ''),
        'app_secret' => env('WHATSAPP_APP_SECRET', ''),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN', ''),
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID', ''),
        'key_secret' => env('RAZORPAY_KEY_SECRET', ''),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET', ''),
    ],
];
