<?php

declare(strict_types=1);

const LOGIN_FAIL_LIMIT = 5;

function lock_minutes(int $level): int
{
    $level = max(1, min($level, 11));
    $minutes = 15 * (2 ** ($level - 1));
    return min($minutes, 24 * 60);
}

function lock_row(string $kind, string $subject): array
{
    $row = db_one(
        'SELECT id, kind, subject, fail_count, lock_level, locked_until FROM login_lockouts WHERE kind = ? AND subject = ?',
        [$kind, $subject]
    );
    if (!$row) {
        return [
            'id' => 0,
            'kind' => $kind,
            'subject' => $subject,
            'fail_count' => 0,
            'lock_level' => 0,
            'locked_until' => null,
        ];
    }
    $row['id'] = (int) $row['id'];
    $row['fail_count'] = (int) $row['fail_count'];
    $row['lock_level'] = (int) $row['lock_level'];
    $row['locked_until'] = $row['locked_until'] !== null && $row['locked_until'] !== '' ? (string) $row['locked_until'] : null;
    return $row;
}

function lock_is_active(array $row): bool
{
    if (empty($row['locked_until'])) {
        return false;
    }
    return (string) $row['locked_until'] > now_local()->format('Y-m-d H:i:s');
}

function lock_save(array $row): void
{
    if ((int) $row['id'] > 0) {
        db_exec(
            'UPDATE login_lockouts SET fail_count = ?, lock_level = ?, locked_until = ? WHERE id = ?',
            [$row['fail_count'], $row['lock_level'], $row['locked_until'], $row['id']]
        );
        return;
    }
    db_exec(
        'INSERT INTO login_lockouts (kind, subject, fail_count, lock_level, locked_until) VALUES (?, ?, ?, ?, ?)',
        [$row['kind'], $row['subject'], $row['fail_count'], $row['lock_level'], $row['locked_until']]
    );
}

function lock_register_failure(string $kind, string $subject): void
{
    $row = lock_row($kind, $subject);
    if (lock_is_active($row)) {
        return;
    }
    if (!empty($row['locked_until'])) {
        $row['fail_count'] = 0;
        $row['locked_until'] = null;
    }
    $row['fail_count']++;
    if ($row['fail_count'] >= LOGIN_FAIL_LIMIT) {
        $row['lock_level']++;
        $row['fail_count'] = 0;
        $row['locked_until'] = now_local()->modify('+' . lock_minutes((int) $row['lock_level']) . ' minutes')->format('Y-m-d H:i:s');
    }
    lock_save($row);
}

function lock_reset(string $kind, string $subject): void
{
    db_exec('DELETE FROM login_lockouts WHERE kind = ? AND subject = ?', [$kind, $subject]);
}

function login_is_blocked(string $ip, ?array $user): bool
{
    if (lock_is_active(lock_row('ip', $ip))) {
        return true;
    }
    if ($user && lock_is_active(lock_row('user', (string) $user['id']))) {
        return true;
    }
    return false;
}

function remember_session(bool $remember): void
{
    $params = session_get_cookie_params();
    setcookie(session_name(), session_id(), [
        'expires' => $remember ? time() + SESSION_TTL : 0,
        'path' => ($params['path'] ?? '') !== '' ? $params['path'] : '/',
        'secure' => (bool) ($params['secure'] ?? false),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function attempt_login(int $userId, string $code, bool $remember = true): array
{
    $ip = client_ip();
    $user = $userId > 0 ? user_by_id($userId) : null;
    if (login_is_blocked($ip, $user)) {
        return [
            'ok' => false,
            'status' => 429,
            'error' => 'Trop de tentatives. Réessayez plus tard.',
        ];
    }
    $hash = $user['password_hash'] ?? DUMMY_PASSWORD_HASH;
    $valid = $user && code_problem($code) === null && password_verify($code, $hash);
    if (!$valid) {
        if ($user) {
            lock_register_failure('user', (string) $user['id']);
        }
        lock_register_failure('ip', $ip);
        if (login_is_blocked($ip, $user)) {
            return [
                'ok' => false,
                'status' => 429,
                'error' => 'Trop de tentatives. Réessayez plus tard.',
            ];
        }
        return [
            'ok' => false,
            'status' => 401,
            'error' => 'Code incorrect.',
        ];
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        update_user_code((int) $user['id'], $code);
    }
    lock_reset('user', (string) $user['id']);
    lock_reset('ip', $ip);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    csrf_rotate();
    remember_session($remember);
    return ['ok' => true, 'status' => 200, 'error' => null];
}

function current_user(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    $id = (int) ($_SESSION['uid'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $user = user_by_id($id);
    if (!$user) {
        unset($_SESSION['uid']);
        return null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php?page=login');
    }
    return $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'secure' => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}
