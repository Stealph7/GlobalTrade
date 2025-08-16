<?php

return [
    /*
    |--------------------------------------------------------------------------
    | GLOBALTRade Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration spécifique à la plateforme GLOBALTRade
    |
    */

    // Informations de base de la plateforme
    'platform' => [
        'name' => 'GLOBALTRade',
        'description' => 'Plateforme e-commerce B2B/B2C internationale',
        'version' => '1.0.0',
        'support_email' => env('SUPPORT_EMAIL', 'support@globaltrade.com'),
        'admin_email' => env('ADMIN_EMAIL', 'admin@globaltrade.com'),
    ],

    // Configuration des commissions
    'commission' => [
        'default_rate' => env('DEFAULT_COMMISSION_RATE', 15.0), // 15%
        'currency' => env('COMMISSION_CURRENCY', 'EUR'),
        'payment_terms_days' => env('COMMISSION_PAYMENT_TERMS', 30),
        'auto_apply' => env('AUTO_APPLY_COMMISSION', true),
        'invoice_required' => env('COMMISSION_INVOICE_REQUIRED', true),
        'min_amount' => env('MIN_COMMISSION_AMOUNT', 1.0),
    ],

    // Configuration de la modération
    'moderation' => [
        'enabled' => env('MODERATION_ENABLED', true),
        'auto_approval_threshold' => env('AUTO_APPROVAL_THRESHOLD', 70),
        'require_manual_review' => env('REQUIRE_MANUAL_REVIEW', false),
        'check_interval_hours' => env('MODERATION_CHECK_INTERVAL', 24),
        'max_images_per_product' => env('MAX_IMAGES_PER_PRODUCT', 10),
        'min_description_length' => env('MIN_DESCRIPTION_LENGTH', 50),
        'max_links_in_description' => env('MAX_LINKS_IN_DESCRIPTION', 2),
    ],

    // Configuration des langues et traductions
    'languages' => [
        'default' => env('DEFAULT_LANGUAGE', 'en'),
        'supported' => [
            'en' => 'English',
            'fr' => 'Français',
            'es' => 'Español',
            'de' => 'Deutsch',
            'it' => 'Italiano',
            'pt' => 'Português',
            'nl' => 'Nederlands',
            'pl' => 'Polski',
            'ru' => 'Русский',
            'ja' => '日本語',
            'zh' => '中文',
        ],
        'auto_translate' => env('AUTO_TRANSLATE', true),
        'translation_service' => env('TRANSLATION_SERVICE', 'deepl'), // deepl, google
        'cache_ttl_hours' => env('TRANSLATION_CACHE_TTL', 24),
    ],

    // Configuration des paiements
    'payments' => [
        'default_currency' => env('DEFAULT_CURRENCY', 'EUR'),
        'supported_currencies' => ['EUR', 'USD', 'GBP', 'CAD', 'AUD', 'CHF'],
        'stripe_enabled' => env('STRIPE_ENABLED', true),
        'paypal_enabled' => env('PAYPAL_ENABLED', true),
        'payment_methods' => ['card', 'bank_transfer', 'paypal'],
        'auto_capture' => env('AUTO_CAPTURE_PAYMENTS', false),
        'capture_delay_hours' => env('PAYMENT_CAPTURE_DELAY', 24),
    ],

    // Configuration de la livraison
    'shipping' => [
        'default_carrier' => env('DEFAULT_SHIPPING_CARRIER', 'local'),
        'shipstation_enabled' => env('SHIPSTATION_ENABLED', true),
        'free_shipping_threshold' => env('FREE_SHIPPING_THRESHOLD', 100.0),
        'max_shipping_cost' => env('MAX_SHIPPING_COST', 50.0),
        'tracking_required' => env('TRACKING_REQUIRED', true),
        'estimated_delivery_days' => [
            'standard' => env('STANDARD_DELIVERY_DAYS', 5),
            'express' => env('EXPRESS_DELIVERY_DAYS', 2),
            'economy' => env('ECONOMY_DELIVERY_DAYS', 10),
        ],
    ],

    // Configuration des négociations
    'negotiations' => [
        'enabled' => env('NEGOTIATIONS_ENABLED', true),
        'max_counter_offers' => env('MAX_COUNTER_OFFERS', 3),
        'offer_expiry_hours' => env('OFFER_EXPIRY_HOURS', 72),
        'min_discount_percentage' => env('MIN_DISCOUNT_PERCENTAGE', 5.0),
        'max_discount_percentage' => env('MAX_DISCOUNT_PERCENTAGE', 50.0),
        'auto_accept_threshold' => env('AUTO_ACCEPT_DISCOUNT', 20.0),
    ],

    // Configuration des notifications
    'notifications' => [
        'email_enabled' => env('EMAIL_NOTIFICATIONS_ENABLED', true),
        'sms_enabled' => env('SMS_NOTIFICATIONS_ENABLED', false),
        'push_enabled' => env('PUSH_NOTIFICATIONS_ENABLED', false),
        'default_language' => env('NOTIFICATION_LANGUAGE', 'fr'),
        'digest_frequency' => env('DIGEST_FREQUENCY', 'daily'), // daily, weekly, monthly
    ],

    // Configuration de la sécurité
    'security' => [
        'two_factor_required' => env('TWO_FACTOR_REQUIRED', false),
        'password_min_length' => env('PASSWORD_MIN_LENGTH', 8),
        'password_require_special' => env('PASSWORD_REQUIRE_SPECIAL', true),
        'session_timeout_minutes' => env('SESSION_TIMEOUT', 120),
        'max_login_attempts' => env('MAX_LOGIN_ATTEMPTS', 5),
        'lockout_duration_minutes' => env('LOCKOUT_DURATION', 30),
        'api_rate_limit' => env('API_RATE_LIMIT', 100), // requests per minute
    ],

    // Configuration des fichiers et médias
    'files' => [
        'max_upload_size_mb' => env('MAX_UPLOAD_SIZE', 10),
        'allowed_image_types' => ['jpg', 'jpeg', 'png', 'webp'],
        'allowed_document_types' => ['pdf', 'doc', 'docx'],
        'image_quality' => env('IMAGE_QUALITY', 85),
        'thumbnail_sizes' => [
            'small' => [150, 150],
            'medium' => [300, 300],
            'large' => [600, 600],
        ],
        'storage_driver' => env('FILE_STORAGE_DRIVER', 'local'), // local, s3, gcs
    ],

    // Configuration des rapports et analytics
    'reports' => [
        'auto_generate' => env('AUTO_GENERATE_REPORTS', true),
        'retention_days' => env('REPORT_RETENTION_DAYS', 365),
        'export_formats' => ['pdf', 'csv', 'xlsx'],
        'scheduled_reports' => [
            'daily_sales' => '00:00',
            'weekly_commission' => 'monday 09:00',
            'monthly_analytics' => '1st 09:00',
        ],
    ],

    // Configuration des limites et quotas
    'limits' => [
        'max_products_per_store' => env('MAX_PRODUCTS_PER_STORE', 1000),
        'max_stores_per_user' => env('MAX_STORES_PER_USER', 1),
        'max_orders_per_day' => env('MAX_ORDERS_PER_DAY', 100),
        'max_messages_per_conversation' => env('MAX_MESSAGES_PER_CONVERSATION', 100),
        'max_negotiations_per_product' => env('MAX_NEGOTIATIONS_PER_PRODUCT', 5),
        'max_reviews_per_product' => env('MAX_REVIEWS_PER_PRODUCT', 1),
    ],

    // Configuration des fonctionnalités premium
    'premium_features' => [
        'advanced_analytics' => env('PREMIUM_ANALYTICS', false),
        'bulk_operations' => env('PREMIUM_BULK_OPERATIONS', false),
        'priority_support' => env('PREMIUM_SUPPORT', false),
        'custom_branding' => env('PREMIUM_BRANDING', false),
        'api_access' => env('PREMIUM_API_ACCESS', false),
    ],

    // Configuration des webhooks
    'webhooks' => [
        'enabled' => env('WEBHOOKS_ENABLED', true),
        'max_retries' => env('WEBHOOK_MAX_RETRIES', 3),
        'retry_delay_minutes' => env('WEBHOOK_RETRY_DELAY', 5),
        'timeout_seconds' => env('WEBHOOK_TIMEOUT', 30),
        'signature_required' => env('WEBHOOK_SIGNATURE_REQUIRED', true),
    ],

    // Configuration des tests
    'testing' => [
        'fake_data_enabled' => env('FAKE_DATA_ENABLED', false),
        'test_mode' => env('TEST_MODE', false),
        'mock_external_apis' => env('MOCK_EXTERNAL_APIS', false),
        'test_email_domain' => env('TEST_EMAIL_DOMAIN', 'test.com'),
    ],

    // Configuration du cache
    'cache' => [
        'enabled' => env('CACHE_ENABLED', true),
        'default_ttl_minutes' => env('CACHE_DEFAULT_TTL', 60),
        'product_cache_hours' => env('PRODUCT_CACHE_HOURS', 24),
        'translation_cache_hours' => env('TRANSLATION_CACHE_HOURS', 168), // 1 week
        'shipping_cache_hours' => env('SHIPPING_CACHE_HOURS', 24),
    ],

    // Configuration des jobs et queues
    'jobs' => [
        'default_queue' => env('DEFAULT_QUEUE', 'default'),
        'failed_job_retries' => env('FAILED_JOB_RETRIES', 3),
        'job_timeout_seconds' => env('JOB_TIMEOUT', 300),
        'batch_size' => env('JOB_BATCH_SIZE', 100),
    ],

    // Configuration des logs
    'logging' => [
        'level' => env('LOG_LEVEL', 'info'),
        'channels' => ['daily', 'slack'],
        'retention_days' => env('LOG_RETENTION_DAYS', 30),
        'log_sensitive_data' => env('LOG_SENSITIVE_DATA', false),
    ],
];
