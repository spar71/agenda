<?php

declare(strict_types=1);

function render(string $template, array $data = [], int $status = 200): void
{
    if (!preg_match('/^[a-z_]+$/', $template)) {
        throw new InvalidArgumentException('Vue inconnue.');
    }
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, private');
    send_security_headers();

    if (!isset($data['csrf'])) {
        $data['csrf'] = csrf_token();
    }
    if (!array_key_exists('user', $data)) {
        $data['user'] = is_installed() ? current_user() : null;
    }
    if (!array_key_exists('flash', $data)) {
        $data['flash'] = flash_take();
    }
    $data['showNav'] = $data['showNav'] ?? false;
    $data['showTop'] = $data['showTop'] ?? (bool) $data['showNav'];
    $data['page'] = $data['page'] ?? '';
    $data['title'] = $data['title'] ?? APP_BRAND;
    $data['swipePrev'] = $data['swipePrev'] ?? null;
    $data['swipeNext'] = $data['swipeNext'] ?? null;
    $data['fabHref'] = $data['fabHref'] ?? null;
    $data['focusYmd'] = $data['focusYmd'] ?? today_ymd();
    $data['heading'] = $data['heading'] ?? null;
    $data['headingYear'] = $data['headingYear'] ?? null;
    $data['kicker'] = $data['kicker'] ?? null;
    $data['subheading'] = $data['subheading'] ?? null;
    $data['prevUrl'] = $data['prevUrl'] ?? null;
    $data['nextUrl'] = $data['nextUrl'] ?? null;
    $data['todayUrl'] = $data['todayUrl'] ?? null;
    $data['prevLabel'] = $data['prevLabel'] ?? 'Précédent';
    $data['nextLabel'] = $data['nextLabel'] ?? 'Suivant';
    $data['headingClass'] = $data['headingClass'] ?? '';

    extract($data, EXTR_SKIP);
    ob_start();
    include app_root() . '/views/' . $template . '.php';
    $content = ob_get_clean();
    include app_root() . '/views/layout.php';
}
