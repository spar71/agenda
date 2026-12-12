<?php

declare(strict_types=1);

const AGENDA_VERSION = '1.1.0';
const SESSION_TTL = 7776000;
const MAX_USERS = 6;
const APP_BRAND = 'JDKH & Co';
const APP_CALENDAR_NAME = 'JDKH & Co · Agenda';
const APP_PUBLIC_TITLE = 'JDKH & Co · Prendre rendez-vous';
const APP_MAIL_FALLBACK = 'agenda@jdkh-co.be';

function app_root(): string
{
    return dirname(__DIR__);
}

function config_file(): string
{
    return app_root() . '/config/config.php';
}

function lock_file(): string
{
    return app_root() . '/storage/installed.lock';
}

function is_installed(): bool
{
    return is_file(lock_file()) && is_file(config_file());
}

function request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    if ($forwarded === 'https') {
        return true;
    }
    return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function boot(bool $session): void
{
    if (PHP_VERSION_ID < 80200) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "PHP 8.2 ou plus récent est requis.\n";
        exit;
    }
    if (!extension_loaded('pdo') || !extension_loaded('mbstring')) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Les extensions PHP pdo et mbstring sont requises.\n";
        exit;
    }

    date_default_timezone_set(APP_TZ);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
    $log = app_root() . '/storage/php-error.log';
    if (is_dir(app_root() . '/storage') && is_writable(app_root() . '/storage')) {
        ini_set('error_log', $log);
    }

    set_exception_handler(static function (Throwable $e): void {
        error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
        }
        if (getenv('AGENDA_DEBUG') === '1') {
            echo $e::class . ': ' . $e->getMessage() . "\n";
            exit(1);
        }
        echo "Une erreur est survenue.\n";
        exit(1);
    });

    if (!$session || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sessionDir = app_root() . '/storage/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0700, true);
    }
    if (is_dir($sessionDir) && is_writable($sessionDir)) {
        session_save_path($sessionDir);
    }

    $secure = request_is_https();
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', (string) SESSION_TTL);
    session_name('AGENDASESSID');
    session_set_cookie_params([
        'lifetime' => SESSION_TTL,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require __DIR__ . '/dates.php';
require __DIR__ . '/colors.php';
require __DIR__ . '/http.php';
require __DIR__ . '/db.php';
require __DIR__ . '/schema.php';
require __DIR__ . '/users.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/recurrence.php';
require __DIR__ . '/events.php';
require __DIR__ . '/booking.php';
require __DIR__ . '/ical.php';
require __DIR__ . '/ical_check.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/render.php';
require __DIR__ . '/install.php';
require __DIR__ . '/pages.php';
