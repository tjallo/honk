<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Registration and security
    |--------------------------------------------------------------------------
    |
    | Registration is closed unless an operator opens it. Admins always need two-factor
    | authentication; everyone else only when require_two_factor is on.
    |
    */

    // Set by the image build to the release tag, or main-<commit> for other builds.
    'version' => (string) env('APP_VERSION', 'dev'),

    // Where bugs and feature requests go (shown in the footer and settings); empty hides every link.
    'repository_url' => (string) env('HONK_REPOSITORY_URL', 'https://github.com/tjallo/honk'),

    'registration' => (bool) env('REGISTRATION_ENABLED', false),

    'require_two_factor' => (bool) env('REQUIRE_TWO_FACTOR', true),

    /*
    | Email domains nobody may register with, for example disposable mail services.
    */

    'blocked_email_domains' => array_values(array_filter(array_map('trim', explode(',', strtolower((string) env('BLOCKED_EMAIL_DOMAINS', '')))))),

    /*
    | Cloudflare Turnstile protects the registration form when both keys are set.
    */

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret' => env('TURNSTILE_SECRET'),
    ],

    /*
    | Queue names. They default to "default", which every worker runs. A hosted instance sets
    | QUEUE_MAIL=mail and QUEUE_UPLOADS=uploads and starts workers with --queue=mail,default,uploads.
    */
    /*
    | Currencies a user can pick. Amounts are only relabelled, never converted.
    */
    'currencies' => ['EUR', 'USD', 'GBP', 'CHF', 'SEK', 'NOK', 'DKK', 'PLN', 'CZK', 'CAD', 'AUD'],

    'csp_mode' => (string) env('CSP_MODE', 'report-only'),

    'queues' => [
        'mail' => (string) env('QUEUE_MAIL', 'default'),
        'uploads' => (string) env('QUEUE_UPLOADS', 'default'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Per-user limits
    |--------------------------------------------------------------------------
    |
    | Storage is counted per user in bytes; a user's own quota overrides storage_bytes.
    | file_bytes limits one file, by what the file turns out to be.
    |
    */

    'limits' => [
        'vehicles' => (int) env('LIMIT_VEHICLES', 20),
        'documents' => (int) env('LIMIT_DOCUMENTS', 500),
        'storage_bytes' => (int) env('LIMIT_STORAGE_BYTES', 1024 ** 3),
        'requests_per_minute' => (int) env('LIMIT_REQUESTS_PER_MINUTE', 240),
        'uploads_per_hour' => (int) env('LIMIT_UPLOADS_PER_HOUR', 60),
        'file_bytes' => [
            'image' => (int) env('LIMIT_FILE_IMAGE_BYTES', 25 * 1024 ** 2),
            'pdf' => (int) env('LIMIT_FILE_PDF_BYTES', 50 * 1024 ** 2),
            'audio' => (int) env('LIMIT_FILE_AUDIO_BYTES', 50 * 1024 ** 2),
            'video' => (int) env('LIMIT_FILE_VIDEO_BYTES', 250 * 1024 ** 2),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Operator
    |--------------------------------------------------------------------------
    |
    | Who runs this instance. Shown on the legal pages and used as the reply address.
    |
    */

    'operator' => [
        'name' => env('OPERATOR_NAME', 'The operator of this Honk instance'),
        'email' => env('OPERATOR_EMAIL'),
        'address' => env('OPERATOR_ADDRESS'),
    ],

];
