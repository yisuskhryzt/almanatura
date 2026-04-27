<?php
/**
 * Configuración Global para cPanel - AlmaNatura
 * Compatibles con Apache + PHP
 */

declare(strict_types=1);

// Rutas base
define('BASE_PATH', dirname(dirname(__FILE__)) . DIRECTORY_SEPARATOR);
define('PUBLIC_PATH', BASE_PATH . 'public_html' . DIRECTORY_SEPARATOR);
define('PRIVATE_PATH', BASE_PATH . 'private' . DIRECTORY_SEPARATOR);

// Cargar variables de entorno desde .env
$envFile = PRIVATE_PATH . '.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (!isset($_ENV[$key])) {
                $_ENV[$key] = $value;
            }
        }
    }
}

// ENTORNO Y DEBUG
define('ENVIRONMENT', $_ENV['APP_ENV'] ?? 'production');
define('DEBUG_MODE', (strtolower($_ENV['DEBUG_MODE'] ?? 'false') === 'true'));

// BASE DE DATOS
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'almanatura_user');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'almanatura_db');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');
define('DB_COLLATION', $_ENV['DB_COLLATION'] ?? 'utf8mb4_unicode_ci');

// GOOGLE SHEETS
define('GOOGLE_SHEETS_API_KEY', $_ENV['GOOGLE_SHEETS_API_KEY'] ?? '');
define('GOOGLE_SHEETS_SPREADSHEET_ID', $_ENV['GOOGLE_SHEETS_SPREADSHEET_ID'] ?? '');
define('GOOGLE_SHEETS_RANGE', 'Inscripciones!A1');
define('SHEETS_SYNC_INTERVAL', 900);

// SELECTOR DE REPOSITORY
define('DATA_REPOSITORY', $_ENV['DATA_REPOSITORY'] ?? 'mysql');

// SESIONES
define('SESSION_TIMEOUT', 3600);
define('SESSION_COOKIE_SECURE', ENVIRONMENT === 'production');

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Timezone
date_default_timezone_set('America/Argentina/Buenos_Aires');
