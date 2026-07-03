
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ============================================================
// UBISSE BOLOS - Bootstrap da Aplicação
// ============================================================

define('ROOT_PATH', dirname(dirname(__DIR__)));
define('APP_PATH',  ROOT_PATH . '/app');

// Autoload simples
spl_autoload_register(function ($class) {
    $dirs = [
        APP_PATH . '/models/',
        APP_PATH . '/controllers/',
        APP_PATH . '/controllers/admin/',
        APP_PATH . '/controllers/api/',
        APP_PATH . '/middleware/',
        APP_PATH . '/helpers/',
        APP_PATH . '/services/',
    ];
    foreach ($dirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) { require_once $file; return; }
    }
});

// Carregar configurações e models
require_once ROOT_PATH . '/config/config.php';
require_once APP_PATH . '/models/Database.php';
require_once APP_PATH . '/models/Models.php';
require_once APP_PATH . '/helpers/helpers.php';

// Timezone
date_default_timezone_set(APP_TIMEZONE);

// Sessão segura
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => APP_ENV === 'production',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Headers de segurança
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header(
    "Content-Security-Policy: default-src 'self'; " .
    "script-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
    "font-src 'self' https://fonts.gstatic.com; " .
    "img-src 'self' data: https:; " .
    "frame-ancestors 'self'"
);
if (APP_ENV === 'production') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
}

// CORS para API — restrito à própria origem da aplicação (nunca usar '*' quando há cookies/sessão envolvidos)
if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
    header('Access-Control-Allow-Origin: ' . APP_URL);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type,Authorization,X-Requested-With');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
}

// Error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (APP_DEBUG) {
        throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
    }
    error_log("[{$errno}] {$errstr} em {$errfile}:{$errline}");
    return true;
});
