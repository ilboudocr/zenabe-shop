<?php
/**
 * ZENABE SHOP - Amorçage de l'application
 * Chargé par toutes les pages publiques et administratives.
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// ---------------------------------------------------------------
// 1. Configuration
// ---------------------------------------------------------------
$configFile = BASE_PATH . '/config/config.php';
if (!is_file($configFile)) {
    if (is_file(BASE_PATH . '/install/index.php')) {
        header('Location: /install/index.php');
        exit;
    }
    http_response_code(500);
    exit('Configuration absente. Lancez le programme d\'installation.');
}
$GLOBALS['config'] = require $configFile;

// ---------------------------------------------------------------
// 2. Environnement PHP
// ---------------------------------------------------------------
date_default_timezone_set($GLOBALS['config']['app']['timezone'] ?? 'Africa/Ouagadougou');
mb_internal_encoding('UTF-8');

if (($GLOBALS['config']['app']['env'] ?? 'production') === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
}

// ---------------------------------------------------------------
// 3. Session sécurisée
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name($GLOBALS['config']['security']['session_name'] ?? 'zenabe_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) ($GLOBALS['config']['security']['session_lifetime'] ?? 7200));
    session_start();

    // Expiration par inactivité
    $lifetime = (int) ($GLOBALS['config']['security']['session_lifetime'] ?? 7200);
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $lifetime) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_activity'] = time();
}

// ---------------------------------------------------------------
// 4. HTTPS obligatoire en production
// ---------------------------------------------------------------
$cfg = $GLOBALS['config'];
if (($cfg['app']['env'] ?? 'production') === 'production'
    && !empty($cfg['security']['force_https'])
    && PHP_SAPI !== 'cli') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    if (!$isHttps) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
        exit;
    }
}

// ---------------------------------------------------------------
// 5. En-têtes de sécurité HTTP
// ---------------------------------------------------------------
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; "
        . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
        . "font-src 'self' https://fonts.gstatic.com data:; "
        . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
        . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

// ---------------------------------------------------------------
// 6. Autoloader PSR-4 simplifié (App\ => app/)
// ---------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $map = ['Controllers' => 'controllers', 'Models' => 'models', 'Services' => 'services'];
    $parts = explode('\\', $relative);
    $folder = $map[$parts[0]] ?? strtolower($parts[0]);
    $file = BASE_PATH . '/app/' . $folder . '/' . implode('/', array_slice($parts, 1)) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// ---------------------------------------------------------------
// 7. Fonctions utilitaires
// ---------------------------------------------------------------
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/view.php';

// ---------------------------------------------------------------
// 8. Journalisation des erreurs fatales
// ---------------------------------------------------------------
set_exception_handler(static function (Throwable $e): void {
    \App\Services\Logger::exception($e);
    http_response_code(500);
    if (($GLOBALS['config']['app']['debug'] ?? false)) {
        echo '<pre style="padding:20px;font:14px monospace;background:#fff3f3;color:#511F32">'
            . htmlspecialchars((string) $e) . '</pre>';
    } else {
        require BASE_PATH . '/app/views/errors/500.php';
    }
    exit;
});
