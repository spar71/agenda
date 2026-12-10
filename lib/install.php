<?php

declare(strict_types=1);

function write_config(array $config): void
{
    $php = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
    $path = config_file();
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $php, LOCK_EX) === false) {
        throw new RuntimeException('Impossible d’écrire la configuration.');
    }
    chmod($tmp, 0600);
    if (!rename($tmp, $path)) {
        throw new RuntimeException('Impossible d’enregistrer la configuration.');
    }
}

function write_lock(): void
{
    $content = 'installed_at=' . now_local()->format(DateTimeInterface::ATOM) . "\n";
    if (file_put_contents(lock_file(), $content, LOCK_EX) === false) {
        throw new RuntimeException('Impossible d’écrire le verrou d’installation.');
    }
    chmod(lock_file(), 0600);
}

function install_defaults(): array
{
    return [
        'driver' => 'mysql',
        'db_host' => '',
        'db_name' => '',
        'db_user' => '',
        'db_port' => '3306',
        'p1_first_name' => 'Hamit',
        'p1_color' => '#2f5d8c',
        'p2_first_name' => 'Jamila',
        'p2_color' => '#c4554a',
    ];
}

function install_person_errors(array $post, string $prefix, string $label): array
{
    $errors = [];
    $name = clean_line((string) ($post[$prefix . 'first_name'] ?? ''));
    $color = strtolower(trim((string) ($post[$prefix . 'color'] ?? '')));
    $code = (string) ($post[$prefix . 'code'] ?? '');
    $confirm = (string) ($post[$prefix . 'code_confirm'] ?? '');
    if ($name === '' || mb_strlen($name) > 80) {
        $errors[] = $label . ' : indiquez un prénom.';
    }
    if (!color_valid($color)) {
        $errors[] = $label . ' : choisissez une couleur.';
    }
    $problem = code_problem($code);
    if ($problem !== null) {
        $errors[] = $label . ' : ' . $problem;
    }
    if (!hash_equals($code, $confirm)) {
        $errors[] = $label . ' : les deux codes ne correspondent pas.';
    }
    return $errors;
}

function perform_install(array $post): array
{
    if (is_installed()) {
        return ['ok' => false, 'locked' => true, 'errors' => ['Installation déjà effectuée.']];
    }

    $driver = (string) ($post['driver'] ?? 'mysql');
    if (!in_array($driver, ['mysql', 'sqlite'], true)) {
        $driver = 'mysql';
    }
    $host = trim((string) ($post['db_host'] ?? ''));
    $name = trim((string) ($post['db_name'] ?? ''));
    $dbUser = trim((string) ($post['db_user'] ?? ''));
    $pass = (string) ($post['db_pass'] ?? '');
    $port = (int) ($post['db_port'] ?? 3306);
    $errors = [];
    if ($driver === 'mysql') {
        if (!preg_match('/^[A-Za-z0-9._:-]+$/', $host)) {
            $errors[] = 'L’hôte MySQL n’est pas valable.';
        }
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $name)) {
            $errors[] = 'Le nom de la base n’est pas valable.';
        }
        if (!preg_match('/^[A-Za-z0-9_@.-]+$/', $dbUser)) {
            $errors[] = 'L’utilisateur MySQL n’est pas valable.';
        }
        if ($port < 1 || $port > 65535) {
            $errors[] = 'Le port n’est pas valable.';
        }
        if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
            $errors[] = 'Le pilote PDO MySQL n’est pas installé sur ce serveur.';
        }
    } elseif (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $errors[] = 'Le pilote PDO SQLite n’est pas installé sur ce serveur.';
    }
    $errors = array_merge($errors, install_person_errors($post, 'p1_', 'Première personne'), install_person_errors($post, 'p2_', 'Deuxième personne'));
    $people = [];
    foreach (['p1_', 'p2_'] as $prefix) {
        $color = strtolower(trim((string) ($post[$prefix . 'color'] ?? '')));
        $people[] = [
            'first_name' => clean_line((string) ($post[$prefix . 'first_name'] ?? '')),
            'color' => color_valid($color) ? $color : '#2f5d8c',
            'code' => (string) ($post[$prefix . 'code'] ?? ''),
        ];
    }

    $values = [
        'driver' => $driver,
        'db_host' => $host,
        'db_name' => $name,
        'db_user' => $dbUser,
        'db_port' => ($port >= 1 && $port <= 65535) ? (string) $port : '3306',
        'p1_first_name' => $people[0]['first_name'],
        'p1_color' => $people[0]['color'],
        'p2_first_name' => $people[1]['first_name'],
        'p2_color' => $people[1]['color'],
    ];
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors, 'values' => $values];
    }

    foreach (['config', 'storage'] as $dir) {
        $path = app_root() . '/' . $dir;
        if (!is_dir($path) && !mkdir($path, 0750, true) && !is_dir($path)) {
            return ['ok' => false, 'errors' => ['Impossible de créer le dossier ' . $dir . '/.'], 'values' => $values];
        }
        if (!is_writable($path)) {
            return ['ok' => false, 'errors' => ['Le dossier ' . $dir . '/ n’est pas accessible en écriture.'], 'values' => $values];
        }
    }

    try {
        if ($driver === 'sqlite') {
            $sqlite = app_root() . '/storage/agenda.sqlite';
            $pdo = new PDO('sqlite:' . $sqlite, null, null, pdo_options());
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            $dbConfig = ['driver' => 'sqlite', 'path' => 'storage/agenda.sqlite'];
        } else {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
            $pdo = new PDO($dsn, $dbUser, $pass, pdo_options());
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            $dbConfig = [
                'driver' => 'mysql',
                'host' => $host,
                'port' => $port,
                'name' => $name,
                'user' => $dbUser,
                'pass' => $pass,
            ];
        }
        schema_install($pdo);
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0) {
            return ['ok' => false, 'errors' => ['La base contient déjà des comptes. Videz les tables pour recommencer.'], 'values' => $values];
        }
        $now = now_local()->format('Y-m-d H:i:s');
        $st = $pdo->prepare('INSERT INTO users (first_name, password_hash, color, ical_token, created_at) VALUES (?, ?, ?, ?, ?)');
        $pdo->beginTransaction();
        try {
            foreach ($people as $person) {
                $st->execute([
                    $person['first_name'],
                    password_hash($person['code'], PASSWORD_DEFAULT),
                    $person['color'],
                    new_ical_token(),
                    $now,
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        try {
            write_config([
                'db' => $dbConfig,
                'calendar_uid' => bin2hex(random_bytes(16)),
            ]);
            write_lock();
        } catch (Throwable $e) {
            $pdo->exec('DELETE FROM users');
            if (is_file(config_file())) {
                unlink(config_file());
            }
            if (is_file(lock_file())) {
                unlink(lock_file());
            }
            throw $e;
        }
        if ($driver === 'sqlite' && is_file(app_root() . '/storage/agenda.sqlite')) {
            chmod(app_root() . '/storage/agenda.sqlite', 0600);
        }
        return ['ok' => true, 'names' => [$people[0]['first_name'], $people[1]['first_name']]];
    } catch (PDOException $e) {
        $message = $e->getMessage();
        if ($pass !== '') {
            $message = str_replace($pass, '••••', $message);
        }
        return ['ok' => false, 'errors' => ['Connexion impossible. ' . $message], 'values' => $values];
    } catch (Throwable $e) {
        return ['ok' => false, 'errors' => [$e->getMessage()], 'values' => $values];
    }
}

function reset_install_for_tests(): void
{
    if (getenv('AGENDA_ALLOW_RESET') !== '1') {
        throw new RuntimeException('Réinitialisation interdite.');
    }
    $root = app_root();
    foreach ([
        $root . '/config/config.php',
        $root . '/config/config.php.tmp',
        $root . '/storage/installed.lock',
        $root . '/storage/agenda.sqlite',
        $root . '/storage/agenda.sqlite-wal',
        $root . '/storage/agenda.sqlite-shm',
    ] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
}
