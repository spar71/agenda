<?php

declare(strict_types=1);

function pdo_options(): array
{
    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
}

function app_config(): array
{
    static $loaded = false;
    static $cfg = [];
    if ($loaded) {
        return $cfg;
    }
    $loaded = true;
    $path = config_file();
    if (!is_file($path)) {
        return $cfg;
    }
    $data = require $path;
    $cfg = is_array($data) ? $data : [];
    return $cfg;
}

function app_config_reset(): void
{
    // The static cache lives in app_config(); a new process reads the file again.
    // Tests that rewrite config.php run in a fresh PHP process.
}

function db_is_ready(): bool
{
    return !empty($GLOBALS['agenda_db_ready']);
}

function db(?PDO $replace = null): PDO
{
    static $pdo = null;
    if ($replace instanceof PDO) {
        $pdo = $replace;
        if ((string) $replace->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $replace->exec('PRAGMA foreign_keys = ON');
        }
        migrate_database($pdo);
        $GLOBALS['agenda_db_ready'] = true;
        return $pdo;
    }
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $cfg = app_config();
    $db = $cfg['db'] ?? null;
    if (!is_array($db) || empty($db['driver'])) {
        throw new RuntimeException('Configuration de la base absente.');
    }
    if ($db['driver'] === 'sqlite') {
        $path = (string) ($db['path'] ?? '');
        if ($path === '' || str_contains($path, '..')) {
            throw new RuntimeException('Chemin de base refusé.');
        }
        if (!str_starts_with($path, '/')) {
            $path = app_root() . '/' . $path;
        }
        $pdo = new PDO('sqlite:' . $path, null, null, pdo_options());
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        migrate_database($pdo);
        $GLOBALS['agenda_db_ready'] = true;
        return $pdo;
    }
    if ($db['driver'] !== 'mysql') {
        throw new RuntimeException('Pilote de base inconnu.');
    }
    $host = (string) ($db['host'] ?? '');
    $name = (string) ($db['name'] ?? '');
    $user = (string) ($db['user'] ?? '');
    $port = (int) ($db['port'] ?? 3306);
    if (!preg_match('/^[A-Za-z0-9._:-]+$/', $host) || !preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
        throw new RuntimeException('Paramètres MySQL refusés.');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
    $pdo = new PDO($dsn, $user, (string) ($db['pass'] ?? ''), pdo_options());
    $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    migrate_database($pdo);
    $GLOBALS['agenda_db_ready'] = true;
    return $pdo;
}

function db_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    $row = $st->fetch();
    return $row === false ? null : $row;
}

function db_exec(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute(array_values($params));
    return $st;
}
