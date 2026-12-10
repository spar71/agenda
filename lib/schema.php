<?php

declare(strict_types=1);

function schema_statements(string $driver): array
{
    if ($driver === 'sqlite') {
        return [
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL,
                email TEXT NULL,
                password_hash TEXT NOT NULL,
                color TEXT NOT NULL,
                ical_token TEXT NOT NULL UNIQUE,
                created_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                event_date TEXT NOT NULL,
                all_day INTEGER NOT NULL DEFAULT 0,
                start_time TEXT NULL,
                end_time TEXT NULL,
                place TEXT NOT NULL DEFAULT \'\',
                note TEXT NOT NULL DEFAULT \'\',
                recurrence TEXT NOT NULL DEFAULT \'none\',
                recurrence_end TEXT NULL,
                reminder TEXT NOT NULL DEFAULT \'none\',
                revision INTEGER NOT NULL DEFAULT 1,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )',
            'CREATE INDEX IF NOT EXISTS events_date_idx ON events (event_date)',
            'CREATE INDEX IF NOT EXISTS events_user_idx ON events (user_id)',
            'CREATE TABLE IF NOT EXISTS event_people (
                event_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                PRIMARY KEY (event_id, user_id),
                FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            )',
            'CREATE TABLE IF NOT EXISTS login_lockouts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                kind TEXT NOT NULL,
                subject TEXT NOT NULL,
                fail_count INTEGER NOT NULL DEFAULT 0,
                lock_level INTEGER NOT NULL DEFAULT 0,
                locked_until TEXT NULL,
                UNIQUE (kind, subject)
            )',
        ];
    }

    if ($driver !== 'mysql') {
        throw new InvalidArgumentException('Pilote inconnu.');
    }

    return [
        'CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            first_name VARCHAR(80) NOT NULL,
            email VARCHAR(190) NULL,
            password_hash VARCHAR(255) NOT NULL,
            color CHAR(7) NOT NULL,
            ical_token CHAR(64) NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY users_token (ical_token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            title VARCHAR(200) NOT NULL,
            event_date DATE NOT NULL,
            all_day TINYINT(1) NOT NULL DEFAULT 0,
            start_time TIME NULL,
            end_time TIME NULL,
            place VARCHAR(200) NOT NULL DEFAULT \'\',
            note TEXT NOT NULL,
            recurrence VARCHAR(16) NOT NULL DEFAULT \'none\',
            recurrence_end DATE NULL,
            reminder VARCHAR(16) NOT NULL DEFAULT \'none\',
            revision INT UNSIGNED NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY events_date_idx (event_date),
            KEY events_user_idx (user_id),
            CONSTRAINT events_user_fk FOREIGN KEY (user_id) REFERENCES users(id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS event_people (
            event_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (event_id, user_id),
            CONSTRAINT ep_event_fk FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
            CONSTRAINT ep_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS login_lockouts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            kind VARCHAR(8) NOT NULL,
            subject VARCHAR(45) NOT NULL,
            fail_count INT UNSIGNED NOT NULL DEFAULT 0,
            lock_level INT UNSIGNED NOT NULL DEFAULT 0,
            locked_until DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY login_lockouts_subject (kind, subject)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    ];
}

function schema_install(PDO $pdo): void
{
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    foreach (schema_statements($driver) as $sql) {
        $pdo->exec($sql);
    }
}
