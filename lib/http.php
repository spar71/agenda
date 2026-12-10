<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    if (preg_match('#^(?:https?:)?//#i', $url) || str_contains($url, "\n") || str_contains($url, "\r")) {
        $url = 'index.php';
    }
    header('Location: ' . $url);
    exit;
}

function page_url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(array_merge(['page' => $page], $params));
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session inactive.');
    }
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_rotate(): void
{
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function csrf_verify(): void
{
    $sent = (string) ($_POST['csrf'] ?? '');
    $known = (string) ($_SESSION['csrf'] ?? '');
    if ($known === '' || !hash_equals($known, $sent)) {
        http_response_code(419);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!doctype html><html lang="fr-BE"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sécurité</title><p>Jeton de sécurité invalide. Revenez en arrière et rechargez la page.</p></html>';
        exit;
    }
}

function flash_set(string $text, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function flash_take(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function post_id_list(string $key): array
{
    $value = $_POST[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }
    $ids = [];
    foreach ($value as $item) {
        if (is_string($item) || is_int($item)) {
            $n = (int) $item;
            if ($n > 0) {
                $ids[] = $n;
            }
        }
    }
    return array_values(array_unique($ids));
}

function checked(bool $on): string
{
    return $on ? ' checked' : '';
}

function selected_attr(bool $on): string
{
    return $on ? ' selected' : '';
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    if (strlen($ip) > 45) {
        return substr($ip, 0, 45);
    }
    return $ip;
}

function clean_text(string $value): string
{
    $value = str_replace("\0", '', $value);
    return str_replace(["\r\n", "\r"], "\n", $value);
}

function clean_line(string $value): string
{
    $value = clean_text($value);
    $value = str_replace("\n", ' ', $value);
    $value = trim((string) preg_replace('/\s+/u', ' ', $value));
    return $value;
}

function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function valid_email(string $email): bool
{
    if ($email === '' || strlen($email) > 190 || str_contains($email, "\n")) {
        return false;
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function code_problem(string $code): ?string
{
    if (!preg_match('/^\d{4,8}$/', $code)) {
        return 'Le code doit contenir de 4 à 8 chiffres.';
    }
    return null;
}

function normalize_time(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    if (!preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $value, $m)) {
        return null;
    }
    $h = (int) $m[1];
    $i = (int) $m[2];
    $s = isset($m[3]) ? (int) $m[3] : 0;
    if ($h > 23 || $i > 59 || $s > 59) {
        return null;
    }
    return sprintf('%02d:%02d:%02d', $h, $i, $s);
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; manifest-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
}
