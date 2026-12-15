<?php

declare(strict_types=1);

return [
    'updated' => 'Last updated: 15 December 2026',

    'privacy' => [
        'title' => 'Privacy policy',
        'sections' => [
            [
                'heading' => 'Who is responsible',
                'body' => [
                    ':operator runs this Honk service and is responsible for your data. Questions, requests and complaints: :email.',
                    ':address',
                    'Bugs, questions and ideas that do not involve personal data: open an issue at :repository/issues. Do not post personal data in a public issue; use the email address above for that.',
                ],
            ],
            [
                'heading' => 'What we store',
                'body' => [
                    'Account: your name, email address, password (stored as a hash), language, and your two-factor secret if you enable it.',
                    'Your vehicle data: vehicle names, licence plates, makes and models, mileage, fuel entries, maintenance, costs, documents, notes and reminders.',
                    'Files you upload: photos, PDFs, audio and video. Location and camera details are removed from photos when they are uploaded.',
                    'Technical data: sessions, IP addresses in server logs, and when you were last active.',
                ],
            ],
            [
                'heading' => 'Why',
                'body' => [
                    'Only to provide Honk to you: to show your data, send the reminders you asked for and keep the service secure. We do not sell data, show ads or use third-party trackers or analytics.',
                ],
            ],
            [
                'heading' => 'Who else handles your data',
                'body' => [
                    'The service is hosted by a hosting provider and sends email through an email provider. They only process data on our behalf.',
                ],
            ],
            [
                'heading' => 'Bot check',
                'body' => [
                    'The sign-up, login and password reset forms can use Cloudflare Turnstile to keep bots out. When it is on, Cloudflare receives your IP address and some browser details to run the check.',
                ],
            ],
            [
                'heading' => 'How long we keep it',
                'body' => [
                    'Your data stays until you delete your account. Accounts that never verified their email address are removed after 7 days. Administrator action logs are kept for 2 years. Backups are rotated and disappear within 30 days.',
                ],
            ],
            [
                'heading' => 'Your rights',
                'body' => [
                    'You can export your data and delete your account yourself in the settings. You can also ask us to access or correct your data. If you are unhappy about how your data is handled, you can complain to your national data protection authority (in the Netherlands: the Autoriteit Persoonsgegevens).',
                ],
            ],
            [
                'heading' => 'If something goes wrong',
                'body' => [
                    'If your data is exposed, lost or changed without permission, we stop it, find out what happened and report it to the data protection authority when the law requires. If there is a high risk for you, we tell you directly and say what you can do.',
                ],
            ],
            [
                'heading' => 'Cookies',
                'body' => [
                    'Honk only uses cookies that are needed to work: your login session, a security token, and your appearance and menu preferences. That is why there is no cookie banner.',
                ],
            ],
        ],
    ],

    'terms' => [
        'title' => 'Terms of use',
        'sections' => [
            [
                'heading' => 'Using Honk',
                'body' => [
                    'You must be at least 16 years old. You are responsible for your account and for keeping your password and two-factor codes safe.',
                ],
            ],
            [
                'heading' => 'Acceptable use',
                'body' => [
                    'Do not upload illegal content, do not abuse the service, do not create accounts automatically in bulk, and do not use Honk as a general file host. Storage is meant for files that belong to your vehicles.',
                ],
            ],
            [
                'heading' => 'Your content',
                'body' => [
                    'Your data and files stay yours. You give :operator only the right to store and process them to provide the service.',
                ],
            ],
            [
                'heading' => 'Suspension',
                'body' => [
                    'We can suspend or remove accounts that break these rules or abuse storage or the service. We will tell you why when we can.',
                ],
            ],
            [
                'heading' => 'The service',
                'body' => [
                    'Honk is provided as it is. It may change or be unavailable at times, and we cannot promise it is free of errors. Keep your own copy of anything important: you can export your data at any time.',
                ],
            ],
            [
                'heading' => 'Stopping',
                'body' => [
                    'You can stop at any time by deleting your account in the settings. That removes all of your data and files.',
                ],
            ],
            [
                'heading' => 'Contact',
                'body' => [
                    'Questions about these terms: :email.',
                    'Bugs, questions and ideas: open an issue at :repository/issues.',
                ],
            ],
        ],
    ],
];
