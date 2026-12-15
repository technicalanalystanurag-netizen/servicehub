<?php

return [
    'brand' => [
        'name' => env('UI_BRAND_NAME', 'Digital Cafe Online'),
        'logo' => env('UI_LOGO', 'images/service_hub_logo.png'),
        'tagline' => 'Your Trusted Online Digital Service & Cyber Cafe Platform.',
        'positioning' => 'All Your Digital Services, Now Online.',
        'description' => 'Government forms, certificates, exam applications, document services and everyday cyber cafe assistance – all from one convenient platform.',
    ],

    'colors' => [
        'primary' => '#EA580C',   // orange
        'secondary' => '#1E3A5F', // navy
        'accent' => '#2D6A4F',    // green
        'background' => '#FAF5EA',
        'surface' => '#FFFFFF',
        'muted' => '#6B7280',
    ],

    'fonts' => [
        'display' => 'Caveat',
        'body' => 'Inter',
        'ui' => 'Plus Jakarta Sans',
    ],

    'radius' => '0.75rem',
    'spacing' => '1rem',

    'business' => [
        'state' => env('BUSINESS_STATE', 'Uttar Pradesh'),
        'country' => 'India',
        'address' => env('BUSINESS_ADDRESS', ''), // set only after verification
        'phone' => env('BUSINESS_PHONE', ''),
        'email' => env('BUSINESS_EMAIL', ''),
        'hours' => env('BUSINESS_HOURS', '8:00 AM – 10:00 PM (All 7 Days Open)'),
        'currency' => 'INR',
    ],

    /*
    |--------------------------------------------------------------------------
    | Fee disclosure
    |--------------------------------------------------------------------------
    |
    | The official government fee is collected by the platform together with
    | the customer's payment and is tracked separately from Digital Cafe
    | Online revenue. The public pages must all use this one wording: a
    | customer who reads that the fee is "not included" will pay it twice.
    |
    */
    'disclosure' => [
        'government_fee_inline' => 'Official government fees are collected with your payment and are not Digital Cafe Online revenue.',
        'government_fee_full' => 'Official government fees are collected with your payment and are not Digital Cafe Online revenue. They are shown separately from our service charge before you proceed.',
        'government_fee_refund' => 'The official government fee collected with your payment is tracked separately from the Digital Cafe Online service charge and is not part of the refundable service charge.',
    ],

    'nav' => [
        'customer' => [
            ['label' => 'Home', 'route' => 'home'],
            ['label' => 'Digital Services', 'route' => 'services.catalog'],
            ['label' => 'Track Order', 'route' => 'orders.track'],
        ],
        'admin' => [
            ['label' => 'Dashboard', 'route' => 'dashboard'],
            ['label' => 'Services', 'route' => 'admin.services.index'],
            ['label' => 'Providers', 'route' => 'admin.providers.index'],
            ['label' => 'Bookings', 'route' => 'admin.bookings.index'],
            ['label' => 'Users', 'route' => 'admin.users.index'],
        ],
        'provider' => [
            ['label' => 'Dashboard', 'route' => 'provider.dashboard'],
            ['label' => 'Bookings', 'route' => 'provider.bookings.index'],
            ['label' => 'Availability', 'route' => 'provider.availability.edit'],
        ],
    ],

    'categories' => [
        'Identity & Document Services',
        'Government Certificates',
        'Government Schemes',
        'Education & Examination',
        'Employment & Jobs',
        'Digital & Cyber Cafe Services',
    ],

    'footer' => [
        'copyright' => '© 2026 Digital Cafe Online • Independent Digital Service & Cyber Cafe Assistance Platform',
        /* Rendered as separate short lines: a single 230-character string
           produced ±129-character lines on wide screens. */
        'disclaimer' => [
            'Digital Cafe Online is an independent cyber cafe assistance platform.',
            'We are not a government department or an official government portal. Application approval is decided by the relevant authority.',
        ],
    ],
];
