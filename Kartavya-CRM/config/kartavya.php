<?php

return [
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),
    'default_timezone' => env('DEFAULT_BUREAU_TIMEZONE', 'Asia/Kolkata'),
    'default_currency' => env('DEFAULT_CURRENCY', 'INR'),

    'otp' => [
        'length' => (int) env('OTP_LENGTH', 6),
        'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'expose_in_response' => (bool) env('OTP_EXPOSE_IN_RESPONSE', false),
    ],

    'uploads' => [
        'disk' => env('SECURE_FILES_DISK', 'local'),
        'signed_url_ttl_minutes' => (int) env('SIGNED_URL_TTL_MINUTES', 15),
        'max_sizes_kb' => [
            'profile_photo' => 5120,
            'family_photo' => 5120,
            'bureau_logo' => 2048,
            'biodata' => 10240,
            'identity_document' => 10240,
            'education_certificate' => 10240,
            'document' => 10240,
        ],
        'allowed_mimes' => [
            'image' => ['image/jpeg', 'image/png', 'image/webp'],
            'document' => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'],
        ],
        'allowed_extensions' => [
            'image' => ['jpg', 'jpeg', 'png', 'webp'],
            'document' => ['pdf', 'jpg', 'jpeg', 'png', 'webp'],
        ],
    ],

    'communication' => [
        'sandbox' => (bool) env('COMMUNICATION_SANDBOX', true),
        'whatsapp_driver' => env('WHATSAPP_DRIVER', 'mock'),
        'sms_driver' => env('SMS_DRIVER', 'mock'),
        'email_driver' => env('EMAIL_DRIVER', 'laravel'),
        'queue' => env('COMMUNICATION_QUEUE', 'default'),
        'max_retries' => (int) env('COMMUNICATION_MAX_RETRIES', 3),
    ],

    'payments' => [
        'default_gateway' => env('PAYMENT_GATEWAY', 'sandbox'),
        'sandbox_mode' => (bool) env('PAYMENT_SANDBOX_MODE', true),
        'default_tax_rate' => (float) env('DEFAULT_TAX_RATE', 18.0),
    ],

    'subscription' => [
        'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),
    ],

    'matching' => [
        'default_weights' => [
            'age' => 12.0,
            'height' => 6.0,
            'religion' => 12.0,
            'caste' => 10.0,
            'sub_caste' => 4.0,
            'education' => 10.0,
            'occupation' => 8.0,
            'income' => 10.0,
            'location' => 8.0,
            'marital_status' => 6.0,
            'manglik' => 5.0,
            'rashi' => 4.0,
            'partner_preferences' => 5.0,
        ],
        'minimum_score' => 30.0,
        'education_hierarchy' => [
            'high_school' => 1,
            'diploma' => 2,
            'bachelor' => 3,
            'graduate' => 3,
            'master' => 4,
            'post_graduate' => 4,
            'doctorate' => 5,
            'phd' => 5,
            'professional' => 4,
        ],
        'rashi_friendly_groups' => [
            'mesh' => ['mesh', 'singh', 'dhanu', 'mithun', 'kumbh'],
            'vrishabh' => ['vrishabh', 'kanya', 'makar', 'kark', 'meen'],
            'mithun' => ['mithun', 'tula', 'kumbh', 'mesh', 'singh'],
            'kark' => ['kark', 'vrishchik', 'meen', 'vrishabh', 'kanya'],
            'singh' => ['singh', 'dhanu', 'mesh', 'mithun', 'tula'],
            'kanya' => ['kanya', 'makar', 'vrishabh', 'kark', 'vrishchik'],
            'tula' => ['tula', 'kumbh', 'mithun', 'singh', 'dhanu'],
            'vrishchik' => ['vrishchik', 'meen', 'kark', 'kanya', 'makar'],
            'dhanu' => ['dhanu', 'mesh', 'singh', 'tula', 'kumbh'],
            'makar' => ['makar', 'vrishabh', 'kanya', 'vrishchik', 'meen'],
            'kumbh' => ['kumbh', 'mithun', 'tula', 'dhanu', 'mesh'],
            'meen' => ['meen', 'kark', 'vrishchik', 'makar', 'vrishabh'],
        ],
    ],
];
