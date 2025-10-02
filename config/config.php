<?php
/**
 * Email Verification Service - Configuration
 */

return [
    // Database configuration
    'database' => [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: 3306,
        'database' => getenv('DB_NAME') ?: 'email_verifier',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    ],

    // Application settings
    'app' => [
        'name' => 'EmailVerifier',
        'url' => getenv('APP_URL') ?: 'http://localhost',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => getenv('APP_DEBUG') === 'true',
        'timezone' => 'Europe/Rome',
    ],

    // Security settings
    'security' => [
        'password_min_length' => 8,
        'api_key_length' => 64,
        'session_lifetime' => 7200, // 2 hours
        'token_expiry' => 86400, // 24 hours
        'max_login_attempts' => 5,
        'lockout_duration' => 900, // 15 minutes
    ],

    // Email validation settings
    'validation' => [
        'smtp_timeout' => 10,
        'dns_timeout' => 5,
        'max_concurrent_validations' => 100,
        'cache_results' => true,
        'cache_ttl' => 86400, // 24 hours
    ],

    // Credit system
    'credits' => [
        'free_tier_monthly' => 100,
        'min_purchase' => 2000,
        'packages' => [
            'starter' => ['credits' => 2000, 'price' => 16],
            'basic' => ['credits' => 5000, 'price' => 35],
            'professional' => ['credits' => 10000, 'price' => 65],
            'business' => ['credits' => 25000, 'price' => 150],
            'enterprise' => ['credits' => 100000, 'price' => 500],
        ],
    ],

    // Batch processing
    'batch' => [
        'max_file_size' => 52428800, // 50MB
        'allowed_extensions' => ['csv', 'txt', 'xlsx'],
        'auto_delete_days' => 30,
        'chunk_size' => 1000,
    ],

    // API settings
    'api' => [
        'rate_limit' => 100, // requests per minute
        'version' => 'v1',
        'response_format' => 'json',
    ],

    // File paths
    'paths' => [
        'uploads' => __DIR__ . '/../storage/uploads/',
        'results' => __DIR__ . '/../storage/results/',
        'logs' => __DIR__ . '/../storage/logs/',
        'cache' => __DIR__ . '/../storage/cache/',
    ],

    // Email settings
    'email' => [
        'from_address' => getenv('MAIL_FROM') ?: 'noreply@emailverifier.com',
        'from_name' => 'EmailVerifier',
        'smtp_host' => getenv('SMTP_HOST') ?: 'localhost',
        'smtp_port' => getenv('SMTP_PORT') ?: 587,
        'smtp_username' => getenv('SMTP_USER') ?: '',
        'smtp_password' => getenv('SMTP_PASS') ?: '',
        'smtp_encryption' => 'tls',
    ],
];
