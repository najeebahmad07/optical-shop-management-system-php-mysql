<?php
/**
 * VisionDesk Configuration Example
 * Copy this file to config.php and update with your environment credentials.
 */

return [
    'app_name' => 'VisionDesk',
    'business_name' => 'VISION Plus Optics',
    'app_url' => 'http://localhost/visionoptics',
    'timezone' => 'Asia/Kolkata',
    'env' => 'production', // 'development' or 'production'

    'db' => [
        'host' => getenv('VD_DB_HOST') ?: '127.0.0.1',
        'port' => getenv('VD_DB_PORT') ?: '3306',
        'name' => getenv('VD_DB_NAME') ?: 'visiondesk_db',
        'user' => getenv('VD_DB_USER') ?: 'root',
        'pass' => getenv('VD_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],

    'security' => [
        'session_name' => 'VISIONDESK_SESS',
        'session_timeout' => 3600, // seconds (1 hour)
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
    ],

    'mail' => [
        'enabled' => false,
        'host' => '',
        'port' => 587,
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => 'VISION Plus Optics',
    ],
];
