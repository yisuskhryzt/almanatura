<?php
/**
 * Configuración Global del Sistema
 * 
 * Define constantes y configuraciones para toda la aplicación
 * Soporta múltiples entornos (desarrollo, producción, testing)
 */

declare(strict_types=1);

// Cargar variables de entorno desde .env
$envFile = __DIR__ . '/../.env';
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

// Detección del entorno
define('ENVIRONMENT', $_ENV['APP_ENV'] ?? 'production');
define('DEBUG_MODE', (strtolower($_ENV['DEBUG_MODE'] ?? 'false') === 'true'));

// === CONFIGURACIÓN DE BASE DE DATOS ===
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'agenda_cultural');
define('DB_CHARSET', 'utf8mb4');
define('DB_COLLATION', 'utf8mb4_unicode_ci');

// === CONFIGURACIÓN DE GOOGLE SHEETS ===
define('GOOGLE_SHEETS_API_KEY', $_ENV['GOOGLE_SHEETS_API_KEY'] ?? '');
define('GOOGLE_SHEETS_SPREADSHEET_ID', $_ENV['GOOGLE_SHEETS_SPREADSHEET_ID'] ?? '');
define('GOOGLE_SHEETS_RANGE', 'Inscripciones!A1');
define('SHEETS_SYNC_INTERVAL', 900); // 15 minutos en segundos

// === SELECTOR DE REPOSITORY (MySQL o Sheets) ===
define('DATA_REPOSITORY', $_ENV['DATA_REPOSITORY'] ?? 'mysql'); // 'mysql' | 'sheets'

// === CONFIGURACIÓN DE SESIONES ===
define('SESSION_TIMEOUT', 3600); // 1 hora
define('SESSION_COOKIE_SECURE', ENVIRONMENT === 'production');
define('SESSION_COOKIE_HTTPONLY', true);
define('SESSION_COOKIE_SAMESITE', 'Strict');

// === CONFIGURACIÓN DE SEGURIDAD ===
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hora
define('RATE_LIMIT_WINDOW', 900); // 15 minutos
define('RATE_LIMIT_MAX_ATTEMPTS', 5); // máximo intentos de login

// === CONFIGURACIÓN DE ENCRYPCCIÓN ===
define('PASSWORD_ALGO', PASSWORD_BCRYPT);
define('PASSWORD_COST', 12);

// === CONFIGURACIÓN DE API ===
define('API_BASE_URL', $_ENV['API_BASE_URL'] ?? 'http://localhost:8080/api');
define('API_RESPONSE_FORMAT', 'json');
define('API_MAX_TIMEOUT', 30); // segundos

// === CONFIGURACIÓN WCAG 2.1 AA ===
define('WCAG_FONT_SIZE_BASE', 18); // px
define('WCAG_TOUCH_TARGET_MIN', 48); // px
define('WCAG_COLOR_CONTRAST_RATIO', 4.5); // normal text

// === CONFIGURACIÓN RGPD ===
define('RGPD_CONSENT_REQUIRED', true);
define('RGPD_DATA_RETENTION_DAYS', 365); // 1 año
define('RGPD_DEL_EMAIL', $_ENV['RGPD_DEL_EMAIL'] ?? 'delegado@almadura.es');
define('GDPR_PRIVACY_POLICY_URL', '/politica-privacidad');
define('GDPR_TERMS_URL', '/aviso-legal');

// === URLs Y RUTAS ===
define('PUBLIC_DIR', __DIR__ . '/../public');
define('PRIVATE_DIR', __DIR__);
define('VIEWS_DIR', PRIVATE_DIR . '/views');

// === LOGGING ===
define('LOG_DIR', PRIVATE_DIR . '/logs');
define('LOG_LEVEL', DEBUG_MODE ? 'DEBUG' : 'ERROR');

// === Headers de Seguridad (CSP, HSTS, etc.) ===
header('Strict-Transport-Security: max-age=31536000; includeSubDomains', false);
header('X-Content-Type-Options: nosniff', false);
header('X-Frame-Options: SAMEORIGIN', false);
header('X-XSS-Protection: 1; mode=block', false);
header('Referrer-Policy: strict-origin-when-cross-origin', false);

// Content Security Policy
$csp = "default-src 'self'; ";
$csp .= "script-src 'self'; ";
$csp .= "style-src 'self' 'unsafe-inline'; ";
$csp .= "img-src 'self' data:; ";
$csp .= "font-src 'self'; ";
$csp .= "connect-src 'self'; ";
$csp .= "frame-ancestors 'none'; ";
header("Content-Security-Policy: {$csp}", false);

// === INICIALIZACIÓN DE ENTORNO ===
if (!file_exists(LOG_DIR)) {
    @mkdir(LOG_DIR, 0755, true);
}

if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
}

// Setup de zona horaria
date_default_timezone_set('Europe/Madrid');
