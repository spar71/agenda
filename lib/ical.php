<?php

declare(strict_types=1);

function ical_escape(string $text): string
{
    $text = str_replace('\\', '\\\\', $text);
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = str_replace("\n", '\\n', $text);
    $text = str_replace(';', '\\;', $text);
    $text = str_replace(',', '\\,', $text);
    return $text;
}

function ical_fold(string $line): string
{
    if (strlen($line) <= 75) {
        return $line;
    }
    $out = '';
    $first = true;
    while ($line !== '') {
        $max = $first ? 75 : 74;
        if (strlen($line) <= $max) {
            $out .= ($first ? '' : "\r\n ") . $line;
            break;
        }
        $cut = $max;
        while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
            $cut--;
        }
        if ($cut === 0) {
            $cut = $max;
        }
        $out .= ($first ? '' : "\r\n ") . substr($line, 0, $cut);
        $line = substr($line, $cut);
        $first = false;
    }
    return $out;
}

function ical_prop(string $name, string $value, string $params = ''): string
{
    $prefix = $name . ($params !== '' ? ';' . $params : '') . ':';
    return ical_fold($prefix . $value);
}

function local_stamp_to_utc(string $stamp): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $stamp, app_tz());
    if (!$dt) {
        $dt = now_local();
    }
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
}

function ical_utc_from_local(string $ymd, string $hms): string
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $ymd . ' ' . $hms, app_tz());
    if (!$dt) {
        throw new RuntimeException('Date iCal invalide.');
    }
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
}

function ical_compact_date(string $ymd): string
{
    return str_replace('-', '', $ymd);
}

function ical_compact_time(string $hms): string
{
    return str_replace(':', '', $hms);
}

function ical_rrule(array $event): ?string
{
    $freq = match ($event['recurrence']) {
        'daily' => 'DAILY',
        'weekly' => 'WEEKLY',
        'monthly' => 'MONTHLY',
        'yearly' => 'YEARLY',
        default => null,
    };
    if ($freq === null) {
        return null;
    }
    $rule = 'FREQ=' . $freq;
    $end = $event['recurrence_end'] ?? null;
    if (is_string($end) && $end !== '') {
        if ((int) $event['all_day'] === 1) {
            $rule .= ';UNTIL=' . ical_compact_date($end);
        } else {
            $rule .= ';UNTIL=' . ical_utc_from_local($end, '23:59:59');
        }
    }
    return $rule;
}

function ical_trigger(string $reminder): ?string
{
    return match ($reminder) {
        '15min' => '-PT15M',
        '1h' => '-PT1H',
        '1d' => '-P1D',
        default => null,
    };
}

function vtimezone_lines(): array
{
    return [
        'BEGIN:VTIMEZONE',
        'TZID:Europe/Brussels',
        'X-LIC-LOCATION:Europe/Brussels',
        'BEGIN:DAYLIGHT',
        'TZNAME:CEST',
        'TZOFFSETFROM:+0100',
        'TZOFFSETTO:+0200',
        'DTSTART:19700329T020000',
        'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU',
        'END:DAYLIGHT',
        'BEGIN:STANDARD',
        'TZNAME:CET',
        'TZOFFSETFROM:+0200',
        'TZOFFSETTO:+0100',
        'DTSTART:19701025T030000',
        'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU',
        'END:STANDARD',
        'END:VTIMEZONE',
    ];
}

function vevent_lines(array $event, string $calendarUid): array
{
    $lines = ['BEGIN:VEVENT'];
    $lines[] = ical_prop('UID', $event['id'] . '-' . $calendarUid . '@agenda-familial');
    $stamp = local_stamp_to_utc((string) $event['updated_at']);
    $lines[] = 'DTSTAMP:' . $stamp;
    $lines[] = 'LAST-MODIFIED:' . $stamp;
    $lines[] = 'CREATED:' . local_stamp_to_utc((string) $event['created_at']);
    $lines[] = 'SEQUENCE:' . (int) $event['revision'];
    if ((int) $event['all_day'] === 1) {
        $lines[] = 'DTSTART;VALUE=DATE:' . ical_compact_date((string) $event['event_date']);
        $lines[] = 'DTEND;VALUE=DATE:' . ical_compact_date(add_days_ymd((string) $event['event_date'], 1));
        $lines[] = 'TRANSP:TRANSPARENT';
    } else {
        $start = (string) ($event['start_time'] ?? '00:00:00');
        $startDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $event['event_date'] . ' ' . $start, app_tz());
        $minutes = external_booked_minutes((int) ($event['id'] ?? 0)) ?? booking_block_minutes();
        $endDt = $startDt ? $startDt->modify('+' . $minutes . ' minutes') : null;
        $endDate = $endDt ? $endDt->format('Y-m-d') : (string) $event['event_date'];
        $endTime = $endDt ? $endDt->format('H:i:s') : '01:00:00';
        $lines[] = 'DTSTART;TZID=Europe/Brussels:' . ical_compact_date((string) $event['event_date']) . 'T' . ical_compact_time($start);
        $lines[] = 'DTEND;TZID=Europe/Brussels:' . ical_compact_date($endDate) . 'T' . ical_compact_time($endTime);
        $lines[] = 'TRANSP:OPAQUE';
    }
    $lines[] = ical_prop('SUMMARY', ical_escape((string) $event['title']));
    if (($event['place'] ?? '') !== '') {
        $lines[] = ical_prop('LOCATION', ical_escape((string) $event['place']));
    }
    $bits = [];
    if (($event['note'] ?? '') !== '') {
        $bits[] = (string) $event['note'];
    }
    $names = array_map(static fn (array $p): string => (string) $p['first_name'], $event['people'] ?? []);
    if ($names !== []) {
        $bits[] = "Pour\u{202F}: " . implode(', ', $names);
    }
    $bits[] = 'Créé par ' . (string) $event['creator_name'];
    $lines[] = ical_prop('DESCRIPTION', ical_escape(implode("\n", $bits)));
    $rule = ical_rrule($event);
    if ($rule !== null) {
        $lines[] = 'RRULE:' . $rule;
    }
    $color = strtolower((string) ($event['creator_color'] ?? ''));
    if (color_valid($color)) {
        $lines[] = 'COLOR:' . $color;
    }
    $lines[] = 'STATUS:CONFIRMED';
    $trigger = ical_trigger((string) ($event['reminder'] ?? 'none'));
    if ($trigger !== null) {
        $lines[] = 'BEGIN:VALARM';
        $lines[] = 'ACTION:DISPLAY';
        $lines[] = ical_prop('DESCRIPTION', ical_escape('Rappel : ' . (string) $event['title']));
        $lines[] = 'TRIGGER:' . $trigger;
        $lines[] = 'END:VALARM';
    }
    $lines[] = 'END:VEVENT';
    return $lines;
}

function build_ics(array $events, string $calendarUid, string $name = 'Agenda familial'): string
{
    $lines = [
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Agenda Familial//Agenda//FR',
        'CALSCALE:GREGORIAN',
        ical_prop('NAME', ical_escape($name)),
        ical_prop('X-WR-CALNAME', ical_escape($name)),
        'X-WR-TIMEZONE:Europe/Brussels',
        'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
        'X-PUBLISHED-TTL:PT1H',
    ];
    foreach (vtimezone_lines() as $line) {
        $lines[] = $line;
    }
    foreach ($events as $event) {
        foreach (vevent_lines($event, $calendarUid) as $line) {
            $lines[] = $line;
        }
    }
    $lines[] = 'END:VCALENDAR';
    return implode("\r\n", $lines) . "\r\n";
}

function calendar_uid(): string
{
    $uid = (string) (app_config()['calendar_uid'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $uid)) {
        return 'agenda-familial';
    }
    return $uid;
}

function app_host(): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $host = preg_replace('/[^A-Za-z0-9.:_-]/', '', $host) ?? 'localhost';
    return $host !== '' ? $host : 'localhost';
}

function ical_https_url(array $user): string
{
    $scheme = request_is_https() ? 'https' : 'http';
    return $scheme . '://' . app_host() . '/ical.php?token=' . $user['ical_token'];
}

function ical_webcal_url(array $user): string
{
    return 'webcal://' . app_host() . '/ical.php?token=' . $user['ical_token'];
}
