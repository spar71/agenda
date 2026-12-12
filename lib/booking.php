<?php

declare(strict_types=1);

const BOOKING_NOTICE_DAYS = 7;
const BOOKING_RATE_LIMIT = 5;

function migrate_database(PDO $pdo): void
{
    static $done = [];
    $key = spl_object_id($pdo);
    if (isset($done[$key])) {
        return;
    }
    $done[$key] = true;

    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    if (!migrate_table_exists($pdo, 'users')) {
        return;
    }
    if (!migrate_column_exists($pdo, 'users', 'email')) {
        $type = $driver === 'sqlite' ? 'TEXT NULL' : 'VARCHAR(190) NULL';
        $pdo->exec('ALTER TABLE users ADD COLUMN email ' . $type);
    }

    if ($driver === 'sqlite') {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_settings (
                id INTEGER PRIMARY KEY,
                enabled INTEGER NOT NULL DEFAULT 1,
                open_days TEXT NOT NULL DEFAULT \'1,2,3,4,5,6\',
                day_start TEXT NOT NULL DEFAULT \'11:00\',
                day_end TEXT NOT NULL DEFAULT \'18:00\',
                slot_minutes INTEGER NOT NULL DEFAULT 30,
                horizon_days INTEGER NOT NULL DEFAULT 30,
                notice_days INTEGER NOT NULL DEFAULT 7,
                block_minutes INTEGER NOT NULL DEFAULT 120,
                mail_from TEXT NOT NULL DEFAULT \'agenda@jdkh-co.be\',
                bookable_all INTEGER NOT NULL DEFAULT 1
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_people (
                user_id INTEGER NOT NULL PRIMARY KEY
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS appointment_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_name TEXT NOT NULL,
                phone TEXT NOT NULL,
                email TEXT NULL,
                motif TEXT NOT NULL,
                slot_at TEXT NULL,
                alternative_text TEXT NOT NULL DEFAULT \'\',
                booked_minutes INTEGER NOT NULL DEFAULT 30,
                status TEXT NOT NULL DEFAULT \'pending\',
                response_note TEXT NOT NULL DEFAULT \'\',
                proposed_at TEXT NULL,
                event_id INTEGER NULL,
                ip TEXT NOT NULL,
                created_at TEXT NOT NULL,
                kind TEXT NOT NULL DEFAULT \'external\',
                requester_user_id INTEGER NULL,
                awaiting_user_id INTEGER NULL,
                all_day INTEGER NOT NULL DEFAULT 0,
                place TEXT NOT NULL DEFAULT \'\',
                note TEXT NULL,
                recurrence TEXT NOT NULL DEFAULT \'none\',
                recurrence_end TEXT NULL,
                reminder TEXT NOT NULL DEFAULT \'none\'
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS request_people (
                request_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                PRIMARY KEY (request_id, user_id)
            )'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_hits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS booking_hits_ip_idx ON booking_hits (ip, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS appointment_requests_status_idx ON appointment_requests (status, slot_at)');
    } else {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_settings (
                id TINYINT UNSIGNED NOT NULL,
                enabled TINYINT(1) NOT NULL DEFAULT 1,
                open_days VARCHAR(32) NOT NULL DEFAULT \'1,2,3,4,5,6\',
                day_start VARCHAR(5) NOT NULL DEFAULT \'11:00\',
                day_end VARCHAR(5) NOT NULL DEFAULT \'18:00\',
                slot_minutes INT UNSIGNED NOT NULL DEFAULT 30,
                horizon_days INT UNSIGNED NOT NULL DEFAULT 30,
                notice_days INT UNSIGNED NOT NULL DEFAULT 7,
                block_minutes INT UNSIGNED NOT NULL DEFAULT 120,
                mail_from VARCHAR(190) NOT NULL DEFAULT \'agenda@jdkh-co.be\',
                bookable_all TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_people (
                user_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS appointment_requests (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                requester_name VARCHAR(80) NOT NULL,
                phone VARCHAR(40) NOT NULL,
                email VARCHAR(190) NULL,
                motif VARCHAR(200) NOT NULL,
                slot_at DATETIME NULL,
                alternative_text TEXT NOT NULL,
                booked_minutes INT UNSIGNED NOT NULL DEFAULT 30,
                status VARCHAR(16) NOT NULL DEFAULT \'pending\',
                response_note TEXT NOT NULL,
                proposed_at DATETIME NULL,
                event_id INT UNSIGNED NULL,
                ip VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL,
                kind VARCHAR(16) NOT NULL DEFAULT \'external\',
                requester_user_id INT UNSIGNED NULL,
                awaiting_user_id INT UNSIGNED NULL,
                all_day TINYINT(1) NOT NULL DEFAULT 0,
                place VARCHAR(200) NOT NULL DEFAULT \'\',
                note TEXT NULL,
                recurrence VARCHAR(16) NOT NULL DEFAULT \'none\',
                recurrence_end DATE NULL,
                reminder VARCHAR(16) NOT NULL DEFAULT \'none\',
                PRIMARY KEY (id),
                KEY appointment_requests_status_idx (status, slot_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS request_people (
                request_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (request_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS booking_hits (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                ip VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY booking_hits_ip_idx (ip, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM booking_settings')->fetchColumn();
    if ($count === 0) {
        $st = $pdo->prepare(
            'INSERT INTO booking_settings (id, enabled, open_days, day_start, day_end, slot_minutes, horizon_days, notice_days, mail_from, bookable_all)
             VALUES (1, 1, ?, ?, ?, 30, 30, ?, ?, 1)'
        );
        $st->execute(['1,2,3,4,5,6', '11:00', '18:00', BOOKING_NOTICE_DAYS, APP_MAIL_FALLBACK]);
    }
    if (!migrate_column_exists($pdo, 'booking_settings', 'block_minutes')) {
        $type = $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 120' : 'INT UNSIGNED NOT NULL DEFAULT 120';
        $pdo->exec('ALTER TABLE booking_settings ADD COLUMN block_minutes ' . $type);
    }
    if (!migrate_column_exists($pdo, 'appointment_requests', 'booked_minutes')) {
        $type = $driver === 'sqlite' ? 'INTEGER NOT NULL DEFAULT 30' : 'INT UNSIGNED NOT NULL DEFAULT 30';
        $pdo->exec('ALTER TABLE appointment_requests ADD COLUMN booked_minutes ' . $type);
    }
    $requestColumns = $driver === 'sqlite'
        ? [
            'kind' => "TEXT NOT NULL DEFAULT 'external'",
            'requester_user_id' => 'INTEGER NULL',
            'awaiting_user_id' => 'INTEGER NULL',
            'all_day' => 'INTEGER NOT NULL DEFAULT 0',
            'place' => "TEXT NOT NULL DEFAULT ''",
            'note' => 'TEXT NULL',
            'recurrence' => "TEXT NOT NULL DEFAULT 'none'",
            'recurrence_end' => 'TEXT NULL',
            'reminder' => "TEXT NOT NULL DEFAULT 'none'",
        ]
        : [
            'kind' => "VARCHAR(16) NOT NULL DEFAULT 'external'",
            'requester_user_id' => 'INT UNSIGNED NULL',
            'awaiting_user_id' => 'INT UNSIGNED NULL',
            'all_day' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'place' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'note' => 'TEXT NULL',
            'recurrence' => "VARCHAR(16) NOT NULL DEFAULT 'none'",
            'recurrence_end' => 'DATE NULL',
            'reminder' => "VARCHAR(16) NOT NULL DEFAULT 'none'",
        ];
    foreach ($requestColumns as $column => $type) {
        if (!migrate_column_exists($pdo, 'appointment_requests', $column)) {
            $pdo->exec('ALTER TABLE appointment_requests ADD COLUMN ' . $column . ' ' . $type);
        }
    }
    $pdo->exec(
        "UPDATE booking_settings
         SET day_start = '11:00'
         WHERE id = 1
           AND day_start IN ('09:00', '09:00:00')
           AND day_end IN ('18:00', '18:00:00')
           AND open_days = '1,2,3,4,5,6'
           AND slot_minutes = 30
           AND notice_days = 7"
    );
}

function migrate_table_exists(PDO $pdo, string $table): bool
{
    if (!preg_match('/^[a-z_]+$/', $table)) {
        return false;
    }
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $st = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
        $st->execute([$table]);
        return $st->fetchColumn() !== false;
    }
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    $st->execute([$table]);
    return (int) $st->fetchColumn() > 0;
}

function migrate_column_exists(PDO $pdo, string $table, string $column): bool
{
    if (!preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
        return false;
    }
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $st = $pdo->query('PRAGMA table_info(' . $table . ')');
        foreach ($st->fetchAll() as $row) {
            if (($row['name'] ?? '') === $column) {
                return true;
            }
        }
        return false;
    }
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function booking_settings(): array
{
    $row = db_one('SELECT * FROM booking_settings WHERE id = 1');
    if (!$row) {
        return [
            'enabled' => 1,
            'open_days' => '1,2,3,4,5,6',
            'day_start' => '11:00',
            'day_end' => '18:00',
            'slot_minutes' => 30,
            'horizon_days' => 30,
            'notice_days' => BOOKING_NOTICE_DAYS,
            'block_minutes' => 120,
            'mail_from' => APP_MAIL_FALLBACK,
            'bookable_all' => 1,
        ];
    }
    $row['enabled'] = (int) $row['enabled'];
    $row['slot_minutes'] = (int) $row['slot_minutes'];
    $row['horizon_days'] = (int) $row['horizon_days'];
    $row['notice_days'] = (int) $row['notice_days'];
    $row['block_minutes'] = max(30, (int) ($row['block_minutes'] ?? 120));
    $row['bookable_all'] = (int) $row['bookable_all'];
    $row['day_start'] = substr((string) $row['day_start'], 0, 5);
    $row['day_end'] = substr((string) $row['day_end'], 0, 5);
    return $row;
}

function booking_open_days(array $settings): array
{
    $days = [];
    foreach (explode(',', (string) $settings['open_days']) as $day) {
        $n = (int) $day;
        if ($n >= 1 && $n <= 7) {
            $days[] = $n;
        }
    }
    return array_values(array_unique($days));
}

function bookable_users(): array
{
    $settings = booking_settings();
    $users = list_users();
    if ((int) $settings['bookable_all'] === 1) {
        return $users;
    }
    $ids = array_map('intval', array_column(db_all('SELECT user_id FROM booking_people'), 'user_id'));
    return array_values(array_filter($users, static fn (array $user): bool => in_array((int) $user['id'], $ids, true)));
}

function save_booking_settings(array $input, array $userIds): array
{
    $errors = [];
    $enabled = !empty($input['enabled']) ? 1 : 0;
    $days = [];
    foreach ($input['open_days'] ?? [] as $day) {
        $n = (int) $day;
        if ($n >= 1 && $n <= 7) {
            $days[] = $n;
        }
    }
    $days = array_values(array_unique($days));
    sort($days);
    if ($days === []) {
        $errors[] = 'Choisissez au moins un jour.';
    }
    $start = normalize_time((string) ($input['day_start'] ?? ''));
    $end = normalize_time((string) ($input['day_end'] ?? ''));
    if ($start === null || $end === null || substr($end, 0, 5) <= substr((string) $start, 0, 5)) {
        $errors[] = 'Les heures d’ouverture ne sont pas valables.';
    }
    $slot = (int) ($input['slot_minutes'] ?? 30);
    if (!in_array($slot, [15, 30, 45, 60], true)) {
        $errors[] = 'La durée du créneau n’est pas valable.';
    }
    $notice = (int) ($input['notice_days'] ?? BOOKING_NOTICE_DAYS);
    if ($notice < 0 || $notice > 90) {
        $errors[] = 'Le préavis doit être entre 0 et 90 jours.';
    }
    $horizon = (int) ($input['horizon_days'] ?? 30);
    if ($horizon < 1 || $horizon > 180) {
        $errors[] = 'La fenêtre doit être entre 1 et 180 jours.';
    }
    $blockHours = (int) ($input['block_hours'] ?? 2);
    if ($blockHours < 1 || $blockHours > 8) {
        $errors[] = 'Le blocage doit être entre 1 et 8 heures.';
    }
    if ($horizon < $notice) {
        $errors[] = 'La fenêtre doit couvrir au moins le préavis.';
    }
    $from = strtolower(trim((string) ($input['mail_from'] ?? '')));
    if ($from === '' || !valid_email($from)) {
        $errors[] = 'L’adresse d’expédition n’est pas valable.';
    }
    $people = array_values(array_unique(array_map('intval', $input['people'] ?? [])));
    foreach ($people as $id) {
        if (!in_array($id, $userIds, true)) {
            $errors[] = 'Une personne choisie n’existe pas.';
            break;
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec(
        'UPDATE booking_settings SET enabled = ?, open_days = ?, day_start = ?, day_end = ?, slot_minutes = ?, horizon_days = ?, notice_days = ?, block_minutes = ?, mail_from = ?, bookable_all = 0 WHERE id = 1',
        [$enabled, implode(',', $days), substr((string) $start, 0, 5), substr((string) $end, 0, 5), $slot, $horizon, $notice, $blockHours * 60, $from]
    );
    db_exec('DELETE FROM booking_people');
    $st = db()->prepare('INSERT INTO booking_people (user_id) VALUES (?)');
    foreach ($people as $id) {
        $st->execute([$id]);
    }
    return ['ok' => true, 'errors' => []];
}

function slot_respects_notice(DateTimeImmutable $slot, DateTimeImmutable $now, int $noticeDays): bool
{
    return $slot >= $now->modify('+' . max(0, $noticeDays) . ' days');
}

function booking_block_minutes(): int
{
    if (!db_is_ready()) {
        return 120;
    }
    try {
        $minutes = (int) (booking_settings()['block_minutes'] ?? 120);
        return $minutes >= 30 ? $minutes : 120;
    } catch (Throwable) {
        return 120;
    }
}

function external_booked_minutes(int $eventId): ?int
{
    if ($eventId <= 0 || !db_is_ready()) {
        return null;
    }
    try {
        $row = db_one(
            "SELECT booked_minutes FROM appointment_requests WHERE event_id = ? AND status = ? AND kind = 'external'",
            [$eventId, 'accepted']
        );
    } catch (Throwable) {
        return null;
    }
    if (!$row) {
        return null;
    }
    $minutes = (int) ($row['booked_minutes'] ?? 0);
    return $minutes > 0 ? $minutes : null;
}

function free_slots(?DateTimeImmutable $now = null, ?array $userIds = null): array
{
    $free = [];
    foreach (slot_availability($now) as $row) {
        if ($userIds === null || $userIds === []) {
            if ($row['free'] !== []) {
                $free[] = $row['slot'];
            }
            continue;
        }
        $ok = true;
        foreach ($userIds as $id) {
            if (!in_array((int) $id, $row['free'], true)) {
                $ok = false;
                break;
            }
        }
        if ($ok) {
            $free[] = $row['slot'];
        }
    }
    return $free;
}

function slot_availability(?DateTimeImmutable $now = null): array
{
    $settings = booking_settings();
    $now = $now ?? now_local();
    $people = bookable_users();
    $userIds = array_map(static fn (array $user): int => (int) $user['id'], $people);
    if ($userIds === []) {
        return [];
    }
    $noticeDays = (int) $settings['notice_days'];
    $earliest = $now->modify('+' . $noticeDays . ' days');
    $latest = $now->modify('+' . (int) $settings['horizon_days'] . ' days');
    if ($latest < $earliest) {
        return [];
    }
    $open = booking_open_days($settings);
    $step = (int) $settings['slot_minutes'];
    $dayStart = substr((string) $settings['day_start'], 0, 5);
    $dayEnd = substr((string) $settings['day_end'], 0, 5);
    $from = $earliest->format('Y-m-d');
    $to = $latest->format('Y-m-d');
    $busy = booking_busy_index($from, $to, (int) $settings['block_minutes']);
    $slots = [];
    $day = parse_date($from);
    $last = parse_date($to);
    if (!$day || !$last) {
        return [];
    }
    while ($day <= $last) {
        $ymd = $day->format('Y-m-d');
        $weekday = (int) $day->format('N');
        if (in_array($weekday, $open, true)) {
            $cursor = DateTimeImmutable::createFromFormat('Y-m-d H:i', $ymd . ' ' . $dayStart, app_tz());
            $stop = DateTimeImmutable::createFromFormat('Y-m-d H:i', $ymd . ' ' . $dayEnd, app_tz());
            if ($cursor && $stop) {
                while ($cursor->modify('+' . $step . ' minutes') <= $stop) {
                    $slotEnd = $cursor->modify('+' . $step . ' minutes');
                    if (slot_respects_notice($cursor, $now, $noticeDays) && $cursor <= $latest) {
                        $free = [];
                        foreach ($userIds as $userId) {
                            if (!person_is_busy($userId, $ymd, $cursor, $slotEnd, $busy)) {
                                $free[] = $userId;
                            }
                        }
                        if ($free !== []) {
                            $slots[] = ['slot' => $cursor->format('Y-m-d\TH:i'), 'free' => $free];
                        }
                    }
                    $cursor = $slotEnd;
                }
            }
        }
        $day = $day->modify('+1 day');
    }
    return $slots;
}

function booking_busy_index(string $from, string $to, int $blockMinutes): array
{
    $index = [];
    $touch = static function (int $userId) use (&$index): array {
        if (!isset($index[$userId])) {
            $index[$userId] = ['days' => [], 'ranges' => []];
        }
        return $index[$userId];
    };
    $external = [];
    foreach (db_all("SELECT event_id, booked_minutes FROM appointment_requests WHERE status = 'accepted' AND event_id IS NOT NULL AND kind = 'external'") as $row) {
        $minutes = (int) ($row['booked_minutes'] ?? 0);
        $external[(int) $row['event_id']] = $minutes > 0 ? $minutes : 30;
    }
    foreach (events_between($from, $to) as $event) {
        $people = array_map(static fn (array $person): int => (int) $person['id'], $event['people'] ?? []);
        if ($people === []) {
            continue;
        }
        $minutes = $external[(int) $event['id']] ?? $blockMinutes;
        foreach (occurrence_dates($event, $from, $to) as $date) {
            foreach ($people as $userId) {
                $touch($userId);
                if ((int) $event['all_day'] === 1) {
                    $index[$userId]['days'][$date] = true;
                    continue;
                }
                $start = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date . ' ' . ($event['start_time'] ?? '00:00:00'), app_tz());
                if (!$start) {
                    continue;
                }
                $index[$userId]['ranges'][] = [$start, $start->modify('+' . $minutes . ' minutes')];
            }
        }
    }
    $rows = db_all(
        "SELECT r.slot_at, r.proposed_at, r.status, r.booked_minutes, rp.user_id
         FROM appointment_requests r
         JOIN request_people rp ON rp.request_id = r.id
         WHERE r.status IN ('pending', 'proposed') AND r.kind = 'external'"
    );
    foreach ($rows as $row) {
        $stamp = $row['status'] === 'proposed' && !empty($row['proposed_at']) ? $row['proposed_at'] : $row['slot_at'];
        if ($stamp === null || $stamp === '') {
            continue;
        }
        $start = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr((string) $stamp, 0, 19), app_tz());
        if (!$start) {
            continue;
        }
        $minutes = (int) ($row['booked_minutes'] ?? 0);
        if ($minutes <= 0) {
            $minutes = 30;
        }
        $userId = (int) $row['user_id'];
        $touch($userId);
        $index[$userId]['ranges'][] = [$start, $start->modify('+' . $minutes . ' minutes')];
    }
    return $index;
}

function person_is_busy(int $userId, string $ymd, DateTimeImmutable $start, DateTimeImmutable $end, array $index): bool
{
    if (!isset($index[$userId])) {
        return false;
    }
    if (!empty($index[$userId]['days'][$ymd])) {
        return true;
    }
    return range_hits($start, $end, $index[$userId]['ranges']);
}

function range_hits(DateTimeImmutable $start, DateTimeImmutable $end, array $ranges): bool
{
    foreach ($ranges as [$busyStart, $busyEnd]) {
        if ($start < $busyEnd && $busyStart < $end) {
            return true;
        }
    }
    return false;
}

function booking_rate_limited(string $ip): bool
{
    $since = now_local()->modify('-1 hour')->format('Y-m-d H:i:s');
    $st = db()->prepare('SELECT COUNT(*) FROM booking_hits WHERE ip = ? AND created_at >= ?');
    $st->execute([$ip, $since]);
    return (int) $st->fetchColumn() >= BOOKING_RATE_LIMIT;
}

function booking_hit(string $ip): void
{
    db_exec('INSERT INTO booking_hits (ip, created_at) VALUES (?, ?)', [$ip, now_local()->format('Y-m-d H:i:s')]);
    db_exec('DELETE FROM booking_hits WHERE created_at < ?', [now_local()->modify('-2 days')->format('Y-m-d H:i:s')]);
}

function submit_booking_request(array $input, string $ip, ?DateTimeImmutable $now = null): array
{
    $settings = booking_settings();
    if ((int) $settings['enabled'] !== 1) {
        return ['ok' => false, 'error' => 'Les demandes de rendez-vous sont fermées.'];
    }
    if (booking_rate_limited($ip)) {
        return ['ok' => false, 'error' => 'Trop de demandes. Réessayez plus tard.'];
    }
    booking_hit($ip);
    if (trim((string) ($input['societe'] ?? '')) !== '') {
        return ['ok' => true, 'ignored' => true];
    }
    $started = (int) ($input['form_started'] ?? 0);
    $age = time() - $started;
    if ($started <= 0 || $age < 3 || $age > 7200) {
        return ['ok' => false, 'error' => 'Le formulaire a expiré. Rechargez la page.'];
    }

    $name = clean_line((string) ($input['name'] ?? ''));
    $phone = clean_line((string) ($input['phone'] ?? ''));
    $email = normalize_email((string) ($input['email'] ?? ''));
    $motif = clean_line((string) ($input['motif'] ?? ''));
    $alternative = trim(clean_text((string) ($input['alternative'] ?? '')));
    $errors = [];
    if ($name === '' || mb_strlen($name) > 80) {
        $errors[] = 'Indiquez votre nom.';
    }
    if ($phone === '' || mb_strlen($phone) > 40) {
        $errors[] = 'Indiquez un téléphone.';
    }
    if ($email !== '' && !valid_email($email)) {
        $errors[] = 'L’e-mail n’est pas valable.';
    }
    if ($motif === '' || mb_strlen($motif) > 200) {
        $errors[] = 'Indiquez le motif.';
    }
    if (mb_strlen($alternative) > 1000) {
        $errors[] = 'La proposition est trop longue.';
    }
    $bookable = bookable_users();
    $allowed = array_map(static fn (array $user): int => (int) $user['id'], $bookable);
    $wanted = array_values(array_unique(array_map('intval', $input['people'] ?? [])));
    if (!empty($input['everyone'])) {
        $wanted = $allowed;
    }
    foreach ($wanted as $id) {
        if (!in_array($id, $allowed, true)) {
            $errors[] = 'La personne choisie ne reçoit pas de demandes.';
            break;
        }
    }
    if ($wanted === []) {
        $errors[] = 'Choisissez avec qui.';
    }
    $now = $now ?? now_local();
    $slotRaw = trim((string) ($input['slot'] ?? ''));
    $noSlot = !empty($input['no_slot']);
    $slotAt = null;
    if ($noSlot || $slotRaw === '') {
        if ($alternative === '') {
            $errors[] = 'Choisissez un créneau, ou écrivez une autre proposition.';
        }
    } else {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $slotRaw)) {
            $errors[] = 'Ce créneau n’est pas valable.';
        } else {
            $slot = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $slotRaw, app_tz());
            if (!$slot || $slot->format('Y-m-d\TH:i') !== $slotRaw) {
                $errors[] = 'Ce créneau n’est pas valable.';
            } elseif (!slot_respects_notice($slot, $now, (int) $settings['notice_days'])) {
                $errors[] = 'Ce créneau est trop proche. Le délai minimum est de ' . (int) $settings['notice_days'] . ' jours.';
            } elseif (!in_array($slotRaw, free_slots($now, $wanted), true)) {
                $errors[] = 'Ce créneau n’est plus disponible.';
            } else {
                $slotAt = $slot->format('Y-m-d H:i:s');
            }
        }
    }
    if ($errors !== []) {
        return ['ok' => false, 'error' => $errors[0], 'errors' => $errors];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($slotAt !== null && !in_array($slot->format('Y-m-d\TH:i'), free_slots($now, $wanted), true)) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Ce créneau n’est plus disponible.'];
        }
        $st = $pdo->prepare(
            'INSERT INTO appointment_requests (requester_name, phone, email, motif, slot_at, alternative_text, booked_minutes, status, response_note, proposed_at, event_id, ip, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, \'pending\', \'\', NULL, NULL, ?, ?)'
        );
        $st->execute([
            $name,
            $phone,
            $email !== '' ? $email : null,
            $motif,
            $slotAt,
            $alternative,
            (int) $settings['slot_minutes'],
            $ip,
            $now->format('Y-m-d H:i:s'),
        ]);
        $id = (int) $pdo->lastInsertId();
        $link = $pdo->prepare('INSERT INTO request_people (request_id, user_id) VALUES (?, ?)');
        foreach ($wanted as $userId) {
            $link->execute([$id, $userId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    $request = appointment_request($id);
    if ($request) {
        notify_request_received($request);
    }
    return ['ok' => true, 'id' => $id];
}

function appointment_request(int $id): ?array
{
    $row = db_one('SELECT * FROM appointment_requests WHERE id = ?', [$id]);
    if (!$row) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    $row['event_id'] = $row['event_id'] !== null ? (int) $row['event_id'] : null;
    $row['kind'] = ($row['kind'] ?? 'external') === 'internal' ? 'internal' : 'external';
    $row['requester_user_id'] = $row['requester_user_id'] !== null && $row['requester_user_id'] !== '' ? (int) $row['requester_user_id'] : null;
    $row['awaiting_user_id'] = $row['awaiting_user_id'] !== null && $row['awaiting_user_id'] !== '' ? (int) $row['awaiting_user_id'] : null;
    $row['all_day'] = (int) ($row['all_day'] ?? 0);
    $people = db_all(
        'SELECT u.id, u.first_name, u.email, u.color FROM request_people rp JOIN users u ON u.id = rp.user_id WHERE rp.request_id = ? ORDER BY u.id',
        [$id]
    );
    foreach ($people as &$person) {
        $person['id'] = (int) $person['id'];
    }
    unset($person);
    $row['people'] = $people;
    return $row;
}

function list_appointment_requests(): array
{
    $rows = db_all("SELECT id FROM appointment_requests ORDER BY CASE WHEN status IN ('pending', 'proposed') THEN 0 ELSE 1 END, created_at DESC, id DESC");
    $list = [];
    foreach ($rows as $row) {
        $request = appointment_request((int) $row['id']);
        if ($request) {
            $list[] = $request;
        }
    }
    return $list;
}

function pending_request_count(?int $userId = null): int
{
    if ($userId === null) {
        $user = current_user();
        $userId = $user ? (int) $user['id'] : 0;
    }
    if ($userId <= 0) {
        return (int) db()->query("SELECT COUNT(*) FROM appointment_requests WHERE kind = 'external' AND status IN ('pending', 'proposed')")->fetchColumn();
    }
    $st = db()->prepare(
        "SELECT COUNT(*) FROM appointment_requests r
         WHERE r.status IN ('pending', 'proposed')
           AND (
             r.kind = 'external'
             OR (
               r.kind = 'internal'
               AND (
                 r.awaiting_user_id = ?
                 OR (
                   r.awaiting_user_id IS NULL
                   AND r.requester_user_id <> ?
                   AND EXISTS (
                     SELECT 1 FROM request_people rp
                     WHERE rp.request_id = r.id AND rp.user_id = ?
                   )
                 )
               )
             )
           )"
    );
    $st->execute([$userId, $userId, $userId]);
    return (int) $st->fetchColumn();
}

function pending_requests_between(string $from, string $to): array
{
    $rows = db_all(
        "SELECT id FROM appointment_requests
         WHERE kind = 'external'
           AND status IN ('pending', 'proposed')
           AND (
             (status = 'pending' AND slot_at IS NOT NULL AND slot_at >= ? AND slot_at < ?)
             OR (status = 'proposed' AND proposed_at IS NOT NULL AND proposed_at >= ? AND proposed_at < ?)
           )
         ORDER BY slot_at, id",
        [$from . ' 00:00:00', add_days_ymd($to, 1) . ' 00:00:00', $from . ' 00:00:00', add_days_ymd($to, 1) . ' 00:00:00']
    );
    $map = [];
    foreach ($rows as $row) {
        $request = appointment_request((int) $row['id']);
        if (!$request) {
            continue;
        }
        $stamp = $request['status'] === 'proposed' && !empty($request['proposed_at']) ? $request['proposed_at'] : $request['slot_at'];
        $date = substr((string) $stamp, 0, 10);
        $map[$date][] = $request;
    }
    return $map;
}

function request_is_internal(array $request): bool
{
    return ($request['kind'] ?? 'external') === 'internal';
}

function request_can_respond(array $request, int $userId): bool
{
    if ($userId <= 0 || !in_array($request['status'], ['pending', 'proposed'], true)) {
        return false;
    }
    if (!request_is_internal($request)) {
        return true;
    }
    $awaiting = (int) ($request['awaiting_user_id'] ?? 0);
    if ($awaiting > 0) {
        return $awaiting === $userId;
    }
    if ($userId === (int) ($request['requester_user_id'] ?? 0)) {
        return false;
    }
    foreach ($request['people'] as $person) {
        if ((int) $person['id'] === $userId) {
            return true;
        }
    }
    return false;
}

function request_can_cancel(array $request, int $userId): bool
{
    if ($userId <= 0 || !request_is_internal($request) || !in_array($request['status'], ['pending', 'proposed'], true)) {
        return false;
    }
    if (request_can_respond($request, $userId)) {
        return false;
    }
    if ((int) ($request['requester_user_id'] ?? 0) === $userId) {
        return true;
    }
    foreach ($request['people'] as $person) {
        if ((int) $person['id'] === $userId) {
            return true;
        }
    }
    return false;
}

function request_awaiting_name(array $request): string
{
    $awaiting = (int) ($request['awaiting_user_id'] ?? 0);
    if ($awaiting > 0) {
        foreach ($request['people'] as $person) {
            if ((int) $person['id'] === $awaiting) {
                return (string) $person['first_name'];
            }
        }
        $user = user_by_id($awaiting);
        return $user ? (string) $user['first_name'] : 'l’autre personne';
    }
    $requester = (int) ($request['requester_user_id'] ?? 0);
    $names = [];
    foreach ($request['people'] as $person) {
        if ((int) $person['id'] !== $requester) {
            $names[] = (string) $person['first_name'];
        }
    }
    return $names === [] ? 'l’autre personne' : implode(' et ', $names);
}

function request_audience_label(array $request): string
{
    $names = array_map(static fn (array $person): string => (string) $person['first_name'], $request['people']);
    if (count($names) === 2) {
        return 'Les deux';
    }
    if (count($names) === 1) {
        return 'Pour ' . $names[0];
    }
    return 'Pour ' . implode(', ', $names);
}

function internal_next_awaiting(array $request, int $actorId): ?int
{
    $requester = (int) ($request['requester_user_id'] ?? 0);
    if ($actorId !== $requester && $requester > 0) {
        return $requester;
    }
    $others = [];
    foreach ($request['people'] as $person) {
        $id = (int) $person['id'];
        if ($id !== $requester) {
            $others[] = $id;
        }
    }
    return count($others) === 1 ? $others[0] : null;
}

function create_internal_request(array $data, int $actorId): int
{
    $actor = user_by_id($actorId);
    if (!$actor) {
        throw new RuntimeException('Personne introuvable.');
    }
    $people = array_values(array_unique(array_map('intval', $data['people'] ?? [])));
    $others = array_values(array_filter($people, static fn (int $id): bool => $id !== $actorId));
    $awaiting = count($others) === 1 ? $others[0] : null;
    $allDay = (int) ($data['all_day'] ?? 0) === 1;
    $slotAt = $data['event_date'] . ' ' . ($allDay || empty($data['start_time']) ? '00:00:00' : (string) $data['start_time']);
    $now = now_local()->format('Y-m-d H:i:s');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO appointment_requests (
                requester_name, phone, email, motif, slot_at, alternative_text, booked_minutes, status, response_note,
                proposed_at, event_id, ip, created_at, kind, requester_user_id, awaiting_user_id, all_day, place, note,
                recurrence, recurrence_end, reminder
             ) VALUES (?, \'\', NULL, ?, ?, \'\', ?, \'pending\', \'\', NULL, NULL, \'interne\', ?, \'internal\', ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $actor['first_name'],
            $data['title'],
            $slotAt,
            booking_block_minutes(),
            $now,
            $actorId,
            $awaiting,
            $allDay ? 1 : 0,
            (string) ($data['place'] ?? ''),
            (string) ($data['note'] ?? ''),
            (string) ($data['recurrence'] ?? 'none'),
            $data['recurrence_end'] ?? null,
            (string) ($data['reminder'] ?? 'none'),
        ]);
        $id = (int) $pdo->lastInsertId();
        $link = $pdo->prepare('INSERT INTO request_people (request_id, user_id) VALUES (?, ?)');
        foreach ($people as $userId) {
            $link->execute([$id, $userId]);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function accept_appointment(int $id, int $accepterId, ?string $overrideSlot = null): array
{
    $request = appointment_request($id);
    if (!$request || !in_array($request['status'], ['pending', 'proposed'], true)) {
        return ['ok' => false, 'error' => 'Cette demande n’est plus en attente.'];
    }
    if (!request_can_respond($request, $accepterId)) {
        return ['ok' => false, 'error' => 'Cette demande ne vous est pas adressée.'];
    }
    $stamp = $overrideSlot ?: ($request['status'] === 'proposed' && !empty($request['proposed_at']) ? $request['proposed_at'] : $request['slot_at']);
    $slot = $stamp ? DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr((string) $stamp, 0, 19), app_tz()) : null;
    if (!$slot) {
        return ['ok' => false, 'error' => 'Indiquez le jour et l’heure pour accepter cette proposition.'];
    }
    $people = array_map(static fn (array $person): int => (int) $person['id'], $request['people']);
    if (request_is_internal($request)) {
        $allDay = (int) ($request['all_day'] ?? 0) === 1;
        $recurrence = (string) ($request['recurrence'] ?? 'none');
        if (!in_array($recurrence, ['none', 'daily', 'weekly', 'monthly', 'yearly'], true)) {
            $recurrence = 'none';
        }
        $reminder = (string) ($request['reminder'] ?? 'none');
        if (!in_array($reminder, ['none', '15min', '1h', '1d'], true)) {
            $reminder = 'none';
        }
        $eventId = save_event([
            'title' => (string) $request['motif'],
            'event_date' => $slot->format('Y-m-d'),
            'all_day' => $allDay ? 1 : 0,
            'start_time' => $allDay ? null : $slot->format('H:i:s'),
            'end_time' => null,
            'place' => (string) ($request['place'] ?? ''),
            'note' => (string) ($request['note'] ?? ''),
            'recurrence' => $recurrence,
            'recurrence_end' => $request['recurrence_end'] !== null && $request['recurrence_end'] !== '' ? (string) $request['recurrence_end'] : null,
            'reminder' => $reminder,
            'people' => $people,
        ], null, (int) ($request['requester_user_id'] ?? $accepterId));
    } else {
    $title = 'RDV : ' . $request['requester_name'] . ' – ' . $request['motif'];
    if (mb_strlen($title) > 200) {
        $title = mb_substr($title, 0, 200);
    }
    $note = "Téléphone : " . $request['phone'];
    if (!empty($request['email'])) {
        $note .= "\nE-mail : " . $request['email'];
    }
    if (($request['alternative_text'] ?? '') !== '') {
        $note .= "\nAutre proposition : " . $request['alternative_text'];
    }
    $eventId = save_event([
        'title' => $title,
        'event_date' => $slot->format('Y-m-d'),
        'all_day' => 0,
        'start_time' => $slot->format('H:i:s'),
        'end_time' => null,
        'place' => '',
        'note' => $note,
        'recurrence' => 'none',
        'recurrence_end' => null,
        'reminder' => '1h',
        'people' => $people,
    ], null, $accepterId);
    }
    db_exec(
        'UPDATE appointment_requests SET status = ?, event_id = ?, slot_at = COALESCE(slot_at, ?) WHERE id = ?',
        ['accepted', $eventId, $slot->format('Y-m-d H:i:s'), $id]
    );
    $request = appointment_request($id);
    $sent = $request ? mail_requester($request, 'accepté', '') : false;
    return ['ok' => true, 'event_id' => $eventId, 'mailed' => $sent];
}

function refuse_appointment(int $id, string $message, int $actorId): array
{
    $request = appointment_request($id);
    if (!$request || !in_array($request['status'], ['pending', 'proposed'], true)) {
        return ['ok' => false, 'error' => 'Cette demande n’est plus en attente.'];
    }
    if (!request_can_respond($request, $actorId)) {
        return ['ok' => false, 'error' => 'Cette demande ne vous est pas adressée.'];
    }
    $message = trim(clean_text($message));
    db_exec('UPDATE appointment_requests SET status = ?, response_note = ? WHERE id = ?', ['refused', $message, $id]);
    $request = appointment_request($id);
    $sent = $request ? mail_requester($request, 'refusé', $message) : false;
    return ['ok' => true, 'mailed' => $sent];
}

function propose_appointment(int $id, ?string $slotRaw, string $message, int $actorId): array
{
    $request = appointment_request($id);
    if (!$request || !in_array($request['status'], ['pending', 'proposed'], true)) {
        return ['ok' => false, 'error' => 'Cette demande n’est plus en attente.'];
    }
    if (!request_can_respond($request, $actorId)) {
        return ['ok' => false, 'error' => 'Cette demande ne vous est pas adressée.'];
    }
    if (!request_is_internal($request) && $request['status'] !== 'pending') {
        return ['ok' => false, 'error' => 'Cette demande n’est plus en attente.'];
    }
    $message = trim(clean_text($message));
    $proposed = null;
    if ($slotRaw !== null && trim($slotRaw) !== '') {
        $slot = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', trim($slotRaw), app_tz());
        if (!$slot || $slot->format('Y-m-d\TH:i') !== trim($slotRaw)) {
            return ['ok' => false, 'error' => 'Le créneau proposé n’est pas valable.'];
        }
        $proposed = $slot->format('Y-m-d H:i:s');
    }
    if (request_is_internal($request) && $proposed === null) {
        return ['ok' => false, 'error' => 'Indiquez un autre jour et une autre heure.'];
    }
    if ($proposed === null && $message === '') {
        return ['ok' => false, 'error' => 'Indiquez un autre créneau ou un message.'];
    }
    if (request_is_internal($request)) {
        db_exec(
            'UPDATE appointment_requests SET status = ?, slot_at = ?, proposed_at = ?, all_day = 0, response_note = ?, awaiting_user_id = ? WHERE id = ?',
            ['pending', $proposed, $proposed, $message, internal_next_awaiting($request, $actorId), $id]
        );
    } else {
    db_exec(
        'UPDATE appointment_requests SET status = ?, proposed_at = ?, response_note = ? WHERE id = ?',
        ['proposed', $proposed, $message, $id]
    );
    }
    $request = appointment_request($id);
    $sent = $request ? mail_requester($request, 'proposé', $message) : false;
    return ['ok' => true, 'mailed' => $sent];
}

function cancel_internal_request(int $id, int $actorId): array
{
    $request = appointment_request($id);
    if (!$request || !request_can_cancel($request, $actorId)) {
        return ['ok' => false, 'error' => 'Vous ne pouvez pas annuler cette demande.'];
    }
    db_exec("UPDATE appointment_requests SET status = 'cancelled' WHERE id = ?", [$id]);
    return ['ok' => true];
}

function notify_request_received(array $request): void
{
    $when = appointment_when($request);
    $body = "Nouvelle demande de rendez-vous\n\n"
        . $request['requester_name'] . "\n"
        . 'Téléphone : ' . $request['phone'] . "\n";
    if (!empty($request['email'])) {
        $body .= 'E-mail : ' . $request['email'] . "\n";
    }
    $body .= 'Motif : ' . $request['motif'] . "\n" . $when . "\n";
    if (($request['alternative_text'] ?? '') !== '') {
        $body .= "\nAutre proposition :\n" . $request['alternative_text'] . "\n";
    }
    $seen = [];
    foreach ($request['people'] as $person) {
        $email = strtolower(trim((string) ($person['email'] ?? '')));
        if ($email === '' || isset($seen[$email]) || !valid_email($email)) {
            continue;
        }
        $seen[$email] = true;
        send_app_mail($email, 'Nouvelle demande de rendez-vous', $body, (string) ($request['email'] ?? ''));
    }
}

function mail_requester(array $request, string $kind, string $message): bool
{
    $email = strtolower(trim((string) ($request['email'] ?? '')));
    if ($email === '' || !valid_email($email)) {
        return false;
    }
    $when = appointment_when($request);
    if ($kind === 'accepté') {
        $subject = 'Rendez-vous confirmé';
        $body = "Bonjour " . $request['requester_name'] . ",\n\nVotre demande de rendez-vous est acceptée.\n" . $when . "\nMotif : " . $request['motif'] . "\n";
    } elseif ($kind === 'proposé') {
        $subject = 'Autre créneau proposé';
        $body = "Bonjour " . $request['requester_name'] . ",\n\nNous vous proposons un autre moment.\n" . $when . "\n";
        if ($message !== '') {
            $body .= "\n" . $message . "\n";
        }
    } else {
        $subject = 'Demande de rendez-vous';
        $body = "Bonjour " . $request['requester_name'] . ",\n\nVotre demande n’a pas pu être retenue.\n";
        if ($message !== '') {
            $body .= "\n" . $message . "\n";
        }
    }
    $body .= "\n" . APP_BRAND . "\n";
    return send_app_mail($email, $subject, $body, '');
}

function appointment_when(array $request): string
{
    $stamp = $request['status'] === 'proposed' && !empty($request['proposed_at'])
        ? $request['proposed_at']
        : ($request['slot_at'] ?? null);
    if ($stamp === null || $stamp === '') {
        return 'Créneau : autre proposition';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', substr((string) $stamp, 0, 19), app_tz());
    if (!$dt) {
        return 'Créneau : ' . (string) $stamp;
    }
    if (request_is_internal($request) && (int) ($request['all_day'] ?? 0) === 1) {
        return 'Quand : ' . format_jour_complet($dt) . ' · Journée';
    }
    return 'Quand : ' . format_jour_complet($dt) . ' à ' . $dt->format('H:i');
}

function send_app_mail(string $to, string $subject, string $body, string $replyTo): bool
{
    $to = mail_header_safe($to);
    $subject = mail_header_safe($subject);
    $replyTo = mail_header_safe($replyTo);
    if (!valid_email($to)) {
        return false;
    }
    $from = mail_from_address();
    $sink = getenv('AGENDA_MAIL_FILE');
    if (is_string($sink) && $sink !== '') {
        file_put_contents($sink, json_encode([
            'to' => $to,
            'from' => $from,
            'subject' => $subject,
            'body' => $body,
            'reply_to' => $replyTo,
        ], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
        return true;
    }
    if (!function_exists('mail')) {
        return false;
    }
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'From: "' . str_replace(['"', '\\'], '', APP_BRAND) . '" <' . $from . '>',
    ];
    if ($replyTo !== '' && valid_email($replyTo)) {
        $headers[] = 'Reply-To: ' . $replyTo;
    }
    $encoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headerText = implode("\r\n", $headers);
    try {
        if (preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $from)) {
            return (bool) @mail($to, $encoded, $body, $headerText, '-f' . $from);
        }
        return (bool) @mail($to, $encoded, $body, $headerText);
    } catch (Throwable) {
        return false;
    }
}

function mail_header_safe(string $value): string
{
    return trim(str_replace(["\r", "\n", "\0"], '', $value));
}

function public_booking_path(): string
{
    return '/rdv';
}

function public_booking_url(): string
{
    $scheme = request_is_https() ? 'https' : 'http';
    return $scheme . '://' . app_host() . public_booking_path();
}

function app_mail_defaults(): array
{
    return ['agenda@go-shop.be', 'agenda@jdkh-co.be'];
}

function mail_domain_from_host(?string $host = null): string
{
    $host = strtolower($host ?? app_host());
    $host = preg_replace('/:\d+$/', '', $host) ?? '';
    if (str_starts_with($host, 'agenda.')) {
        $host = substr($host, strlen('agenda.'));
    }
    if ($host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) || !str_contains($host, '.')) {
        return '';
    }
    return $host;
}

function mail_from_address(): string
{
    $settings = booking_settings();
    $configured = strtolower(trim((string) ($settings['mail_from'] ?? '')));
    $domain = mail_domain_from_host();
    $hostAddress = $domain !== '' ? 'agenda@' . $domain : '';
    if (!valid_email($configured) || in_array($configured, app_mail_defaults(), true)) {
        if ($hostAddress !== '' && valid_email($hostAddress)) {
            return $hostAddress;
        }
        return APP_MAIL_FALLBACK;
    }
    return $configured;
}
