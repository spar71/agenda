<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
boot(false);
send_security_headers();

function ical_not_found(): never
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo "Calendrier introuvable.\n";
    exit;
}

if (!is_installed()) {
    ical_not_found();
}

$token = (string) ($_GET['token'] ?? '');
$user = user_by_token($token);
if (!$user) {
    ical_not_found();
}

$body = build_ics(events_all(), calendar_uid());
header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="agenda.ics"');
header('Cache-Control: private, max-age=60');
echo $body;
