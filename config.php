<?php
/**
 * Pickup CoreSuite - Configuration File
 * Centralizza tutte le configurazioni del sistema
 */

// ============================================
// ENVIRONMENT
// ============================================
define('ENVIRONMENT', 'development'); // development, staging, production

// ============================================
// DATABASE CONFIGURATION
// ============================================
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'pickup_reports');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// EMAIL CONFIGURATION
// ============================================
define('ADMIN_EMAIL', 'admin@pickup.coresuite.it');
define('FROM_EMAIL', 'noreply@pickup.coresuite.it');
define('FROM_NAME', 'Pickup CoreSuite');

// SMTP Configuration (opzionale)
define('USE_SMTP', false);
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_SECURE', 'tls'); // tls o ssl

// ============================================
// SITE CONFIGURATION
// ============================================
define('SITE_NAME', 'Pickup CoreSuite');
define('SITE_URL', 'https://pickup.coresuite.it');
define('SITE_DESCRIPTION', 'Sistema di segnalazione pacchi fuori dai punti di ritiro');

// ============================================
// SECURITY
// ============================================
define('ENABLE_RATE_LIMIT', true);
define('MAX_REQUESTS_PER_HOUR', 10);
define('ENABLE_CAPTCHA', false); // Implementare reCAPTCHA se true
define('RECAPTCHA_SITE_KEY', '');
define('RECAPTCHA_SECRET_KEY', '');

// Session configuration
define('SESSION_LIFETIME', 3600); // 1 ora
define('SESSION_NAME', 'pickup_session');

// ============================================
// FILE UPLOAD (per future implementazioni)
// ============================================
define('UPLOAD_ENABLED', false);
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);

// ============================================
// LOGGING
// ============================================
define('ENABLE_LOGGING', true);
define('LOG_DIR', __DIR__ . '/logs/');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('LOG_FILE_ACTIVITY', LOG_DIR . 'activity.log');
define('LOG_FILE_ERROR', LOG_DIR . 'error.log');

// ============================================
// PAGINATION
// ============================================
define('ITEMS_PER_PAGE', 20);

// ============================================
// TIMEZONE
// ============================================
date_default_timezone_set('Europe/Rome');

// ============================================
// ERROR REPORTING
// ============================================
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_FILE_ERROR);
}

// ============================================
// CORS CONFIGURATION
// ============================================
define('CORS_ENABLED', true);
define('CORS_ORIGIN', '*'); // In produzione specificare domini precisi
define('CORS_METHODS', 'GET, POST, OPTIONS');
define('CORS_HEADERS', 'Content-Type, Authorization');

// ============================================
// API CONFIGURATION
// ============================================
define('API_VERSION', 'v1');
define('API_PREFIX', '/api/' . API_VERSION);

// ============================================
// CACHE
// ============================================
define('CACHE_ENABLED', false);
define('CACHE_LIFETIME', 3600); // 1 ora

// ============================================
// CARRIERS API ENDPOINTS (per future integrazioni)
// ============================================
$CARRIERS_API = [
    'brt' => [
        'endpoint' => 'https://api.brt.it/tracking',
        'api_key' => '',
        'enabled' => false
    ],
    'gls' => [
        'endpoint' => 'https://api.gls-italy.com/tracking',
        'api_key' => '',
        'enabled' => false
    ],
    'inpost' => [
        'endpoint' => 'https://api.inpost.it/tracking',
        'api_key' => '',
        'enabled' => false
    ],
    'fermopoint' => [
        'endpoint' => 'https://api.fermopoint.it/tracking',
        'api_key' => '',
        'enabled' => false
    ],
    'puntoposte' => [
        'endpoint' => 'https://api.poste.it/tracking',
        'api_key' => '',
        'enabled' => false
    ]
];

// ============================================
// NOTIFICATION SETTINGS
// ============================================
define('NOTIFY_ADMIN_NEW_REPORT', true);
define('NOTIFY_USER_CONFIRMATION', true);
define('NOTIFY_USER_STATUS_CHANGE', true);

// ============================================
// LANGUAGE
// ============================================
define('DEFAULT_LANGUAGE', 'it');
define('AVAILABLE_LANGUAGES', ['it', 'en']);

// ============================================
// MAINTENANCE MODE
// ============================================
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'Il sito è temporaneamente in manutenzione. Torneremo presto online.');

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Get configuration value
 */
function config($key, $default = null) {
    return defined($key) ? constant($key) : $default;
}

/**
 * Check if in development mode
 */
function isDevelopment() {
    return ENVIRONMENT === 'development';
}

/**
 * Check if in production mode
 */
function isProduction() {
    return ENVIRONMENT === 'production';
}

/**
 * Get database DSN
 */
function getDatabaseDSN() {
    return sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );
}

/**
 * Get full URL
 */
function url($path = '') {
    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

/**
 * Asset URL
 */
function asset($path) {
    return url($path);
}

// ============================================
// AUTO-CREATE DIRECTORIES
// ============================================
if (ENABLE_LOGGING && !is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

if (UPLOAD_ENABLED && !is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ============================================
// LOAD ENVIRONMENT VARIABLES (opzionale)
// ============================================
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if (!defined($name)) {
                define($name, $value);
            }
        }
    }
}
