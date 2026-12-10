<?php

declare(strict_types=1);

function occurrence_dates(array $event, string $from, string $to): array
{
    $start = (string) $event['event_date'];
    $freq = (string) ($event['recurrence'] ?? 'none');
    $limit = $event['recurrence_end'] ?? null;
    if ($limit === '') {
        $limit = null;
    }
    if (!parse_date($start) || !parse_date($from) || !parse_date($to)) {
        return [];
    }
    $until = $to;
    if (is_string($limit) && $limit < $until) {
        if (!parse_date($limit)) {
            return [];
        }
        $until = $limit;
    }
    if ($start > $until) {
        return [];
    }
    if ($freq === 'none') {
        return ($start >= $from && $start <= $until) ? [$start] : [];
    }
    if (!in_array($freq, ['daily', 'weekly', 'monthly', 'yearly'], true)) {
        return [];
    }
    if (is_string($limit) && $limit < $from) {
        return [];
    }

    if ($freq === 'daily' || $freq === 'weekly') {
        $step = $freq === 'weekly' ? 7 : 1;
        $startJd = ymd_jd($start);
        $fromJd = ymd_jd($from);
        $untilJd = ymd_jd($until);
        $cursor = $startJd;
        if ($cursor < $fromJd) {
            $delta = $fromJd - $cursor;
            $mod = $delta % $step;
            $cursor = $mod === 0 ? $fromJd : $fromJd + ($step - $mod);
        }
        $dates = [];
        while ($cursor <= $untilJd && count($dates) < 800) {
            $dates[] = jd_to_ymd($cursor);
            $cursor += $step;
        }
        return $dates;
    }

    $origin = parse_date($start);
    $fromDt = parse_date($from);
    $untilDt = parse_date($until);
    if (!$origin || !$fromDt || !$untilDt) {
        return [];
    }
    $dates = [];
    for ($i = 0; $i < 800; $i++) {
        $occ = $freq === 'monthly' ? add_months_keep_day($origin, $i) : add_years_keep_day($origin, $i);
        if ($occ === null) {
            continue;
        }
        if ($occ > $untilDt) {
            break;
        }
        if ($occ >= $fromDt) {
            $dates[] = $occ->format('Y-m-d');
        }
    }
    return $dates;
}

function add_months_keep_day(DateTimeImmutable $origin, int $i): ?DateTimeImmutable
{
    if ($i < 0) {
        return null;
    }
    $year = (int) $origin->format('Y');
    $month = (int) $origin->format('n') + $i;
    $day = (int) $origin->format('j');
    $year += intdiv($month - 1, 12);
    $month = (($month - 1) % 12) + 1;
    if (!checkdate($month, $day, $year)) {
        return null;
    }
    return $origin->setDate($year, $month, $day);
}

function add_years_keep_day(DateTimeImmutable $origin, int $i): ?DateTimeImmutable
{
    if ($i < 0) {
        return null;
    }
    $year = (int) $origin->format('Y') + $i;
    $month = (int) $origin->format('n');
    $day = (int) $origin->format('j');
    if (!checkdate($month, $day, $year)) {
        return null;
    }
    return $origin->setDate($year, $month, $day);
}
