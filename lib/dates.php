<?php

declare(strict_types=1);

const APP_TZ = 'Europe/Brussels';

function app_tz(): DateTimeZone
{
    return new DateTimeZone(APP_TZ);
}

function today_ymd(): string
{
    return (new DateTimeImmutable('today', app_tz()))->format('Y-m-d');
}

function now_local(): DateTimeImmutable
{
    return new DateTimeImmutable('now', app_tz());
}

function parse_date(string $ymd): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, app_tz());
    if (!$dt || $dt->format('Y-m-d') !== $ymd) {
        return null;
    }
    return $dt;
}

function ymd_to_jd(int $y, int $m, int $d): int
{
    $a = intdiv(14 - $m, 12);
    $yy = $y + 4800 - $a;
    $mm = $m + 12 * $a - 3;
    return $d + intdiv(153 * $mm + 2, 5) + 365 * $yy + intdiv($yy, 4) - intdiv($yy, 100) + intdiv($yy, 400) - 32045;
}

function jd_to_ymd(int $jd): string
{
    $a = $jd + 32044;
    $b = intdiv(4 * $a + 3, 146097);
    $c = $a - intdiv(146097 * $b, 4);
    $d = intdiv(4 * $c + 3, 1461);
    $e = $c - intdiv(1461 * $d, 4);
    $m = intdiv(5 * $e + 2, 153);
    $day = $e - intdiv(153 * $m + 2, 5) + 1;
    $month = $m + 3 - 12 * intdiv($m, 10);
    $year = 100 * $b + $d - 4800 + intdiv($m, 10);
    return sprintf('%04d-%02d-%02d', $year, $month, $day);
}

function ymd_jd(string $ymd): int
{
    $dt = parse_date($ymd);
    if (!$dt) {
        throw new InvalidArgumentException('Date invalide.');
    }
    return ymd_to_jd((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
}

function add_days_ymd(string $ymd, int $days): string
{
    return jd_to_ymd(ymd_jd($ymd) + $days);
}

function mois_nom(int $m): string
{
    return [
        1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ][$m] ?? '';
}

function mois_court(int $m): string
{
    return [
        1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
        'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.',
    ][$m] ?? '';
}

function jour_nom(int $n): string
{
    return [1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'][$n] ?? '';
}

function jour_court(int $n): string
{
    return [1 => 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim'][$n] ?? '';
}

function ucfirst_fr(string $s): string
{
    if ($s === '') {
        return '';
    }
    return mb_strtoupper(mb_substr($s, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($s, 1, null, 'UTF-8');
}

function format_jour_long(DateTimeImmutable $d): string
{
    return jour_nom((int) $d->format('N')) . ' ' . $d->format('j') . ' ' . mois_nom((int) $d->format('n'));
}

function format_jour_complet(DateTimeImmutable $d): string
{
    return format_jour_long($d) . ' ' . $d->format('Y');
}

function start_of_week(DateTimeImmutable $d): DateTimeImmutable
{
    $n = (int) $d->format('N');
    return $d->modify('-' . ($n - 1) . ' days');
}

function shift_month(DateTimeImmutable $d, int $delta): DateTimeImmutable
{
    $day = (int) $d->format('j');
    $first = $d->modify('first day of this month');
    $first = $delta >= 0
        ? $first->modify('+' . $delta . ' month')
        : $first->modify('-' . abs($delta) . ' month');
    $dim = (int) $first->format('t');
    return $first->setDate((int) $first->format('Y'), (int) $first->format('n'), min($day, $dim));
}

function format_week_title(DateTimeImmutable $start): string
{
    $end = $start->modify('+6 days');
    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('j') . ' – ' . $end->format('j') . ' ' . mois_nom((int) $end->format('n')) . ' ' . $end->format('Y');
    }
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('j') . ' ' . mois_court((int) $start->format('n'))
            . ' – ' . $end->format('j') . ' ' . mois_court((int) $end->format('n')) . ' ' . $end->format('Y');
    }
    return $start->format('j') . ' ' . mois_court((int) $start->format('n')) . ' ' . $start->format('Y')
        . ' – ' . $end->format('j') . ' ' . mois_court((int) $end->format('n')) . ' ' . $end->format('Y');
}

function format_heure(?string $time): string
{
    if ($time === null || $time === '') {
        return '';
    }
    return substr($time, 0, 5);
}

function format_plage(array $event): string
{
    if ((int) $event['all_day'] === 1) {
        return 'Journée';
    }
    return format_heure($event['start_time'] ?? null);
}

function event_headline(array $event): string
{
    $title = (string) $event['title'];
    $start = format_plage($event);
    if ($start === '' || $start === 'Journée') {
        return $title;
    }
    return $start . ' ' . $title;
}

function recurrence_label(string $recurrence): string
{
    return match ($recurrence) {
        'daily' => 'chaque jour',
        'weekly' => 'chaque semaine',
        'monthly' => 'chaque mois',
        'yearly' => 'chaque année',
        default => '',
    };
}

function reminder_label(string $reminder): string
{
    return match ($reminder) {
        '15min' => 'rappel 15 min',
        '1h' => 'rappel 1 h',
        '1d' => 'rappel 1 jour',
        default => '',
    };
}

function query_date(): DateTimeImmutable
{
    $raw = (string) ($_GET['d'] ?? '');
    $dt = parse_date($raw);
    if ($dt) {
        return $dt;
    }
    return new DateTimeImmutable('today', app_tz());
}
