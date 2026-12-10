<?php

declare(strict_types=1);

const DUMMY_PASSWORD_HASH = '$2y$10$R0OeMQacNb8qJssHhOvRa.E4LLH0gvpea09iGFMbQpoy6qw7KoSva';

function new_ical_token(): string
{
    return bin2hex(random_bytes(32));
}

function user_count(): int
{
    return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function list_users(): array
{
    $rows = db_all('SELECT id, first_name, email, color, ical_token, created_at FROM users ORDER BY id');
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
    }
    unset($row);
    return $rows;
}

function user_by_id(int $id): ?array
{
    $row = db_one('SELECT id, first_name, email, password_hash, color, ical_token, created_at FROM users WHERE id = ?', [$id]);
    if (!$row) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    return $row;
}

function user_by_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $row = db_one('SELECT id, first_name, color, ical_token, created_at FROM users WHERE ical_token = ?', [$token]);
    if (!$row) {
        return null;
    }
    $row['id'] = (int) $row['id'];
    return $row;
}

function create_user(string $firstName, string $code, string $color): int
{
    if (user_count() >= MAX_USERS) {
        throw new RuntimeException('Le nombre de personnes est limité à ' . MAX_USERS . '.');
    }
    if (code_problem($code) !== null) {
        throw new InvalidArgumentException('Code refusé.');
    }
    $now = now_local()->format('Y-m-d H:i:s');
    db_exec(
        'INSERT INTO users (first_name, password_hash, color, ical_token, created_at) VALUES (?, ?, ?, ?, ?)',
        [$firstName, password_hash($code, PASSWORD_DEFAULT), strtolower($color), new_ical_token(), $now]
    );
    return (int) db()->lastInsertId();
}

function update_user_profile(int $id, string $firstName, string $color, ?string $email = null): void
{
    db_exec(
        'UPDATE users SET first_name = ?, color = ?, email = ? WHERE id = ?',
        [$firstName, strtolower($color), $email !== null && $email !== '' ? $email : null, $id]
    );
}

function update_user_code(int $id, string $code): void
{
    if (code_problem($code) !== null) {
        throw new InvalidArgumentException('Code refusé.');
    }
    db_exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($code, PASSWORD_DEFAULT), $id]);
}

function regenerate_user_token(int $id): string
{
    $token = new_ical_token();
    db_exec('UPDATE users SET ical_token = ? WHERE id = ?', [$token, $id]);
    return $token;
}

function public_user(array $user): array
{
    unset($user['password_hash']);
    return $user;
}
