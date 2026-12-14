<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'cashfree' => [
        'client_id' => env('CASHFREE_CLIENT_ID'),
        'client_secret' => env('CASHFREE_CLIENT_SECRET'),
        'environment' => env('CASHFREE_ENVIRONMENT', 'sandbox'), // 'sandbox' or 'production'
    ],

    'admin_notifications' => [
        'email' => env('ADMIN_NOTIFICATION_EMAIL', 'kushwahaanurag838036@gmail.com'),
        'email_enabled' => env('ADMIN_EMAIL_NOTIFICATIONS_ENABLED', true),
        'whatsapp_enabled' => env('ADMIN_WHATSAPP_NOTIFICATIONS_ENABLED', true),
    ],

    'commission' => [
        // Operator commission percentage (0-100). Default 80% to operator, 20% to company.
        // Admin-controlled: set via COMMISSION_OPERATOR_PERCENT env var.
        'operator_percent' => (float) env('COMMISSION_OPERATOR_PERCENT', 80.0),
    ],

    'booking_notification' => [
        'admin_email' => env('BOOKING_NOTIFICATION_EMAIL', 'kushwahaanurag838036@gmail.com'),
    ],

    'whatsapp' => [
        'api_version' => env('WHATSAPP_CLOUD_API_VERSION', 'v22.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID', ''),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID', ''),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN', ''),
        'admin_number' => env('WHATSAPP_ADMIN_NUMBER', '+917991682074'),
        'notification_template' => env('WHATSAPP_NOTIFICATION_TEMPLATE', ''),
    ],

    'mailtrap' => [
        'host' => env('MAILTRAP_HOST', 'sandbox.smtp.mailtrap.io'),
        'port' => env('MAILTRAP_PORT', 2525),
        'username' => env('MAILTRAP_USERNAME'),
        'password' => env('MAILTRAP_PASSWORD'),
        'from_address' => env('MAILTRAP_FROM_ADDRESS'),
        'from_name' => env('MAILTRAP_FROM_NAME', env('APP_NAME', 'Digital Cafe Online')),
    ],

];
