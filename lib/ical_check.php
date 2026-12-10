<?php

declare(strict_types=1);

function ical_problems(string $ics): array
{
    $errors = [];
    if ($ics === '' || !str_ends_with($ics, "\r\n")) {
        $errors[] = 'Le calendrier doit se terminer par CRLF.';
    }
    $stripped = str_replace("\r\n", '', $ics);
    if (str_contains($stripped, "\n") || str_contains($stripped, "\r")) {
        $errors[] = 'Saut de ligne autre que CRLF.';
    }

    $physical = explode("\r\n", $ics);
    if ($physical !== [] && end($physical) === '') {
        array_pop($physical);
    }
    foreach ($physical as $i => $line) {
        if ($line === '') {
            $errors[] = 'Ligne vide interdite (ligne ' . ($i + 1) . ').';
        } elseif (strlen($line) > 75) {
            $errors[] = 'Ligne ' . ($i + 1) . ' dépasse 75 octets (' . strlen($line) . ').';
        }
    }

    $logical = [];
    foreach ($physical as $line) {
        if ($line !== '' && ($line[0] === ' ' || $line[0] === "\t")) {
            if ($logical === []) {
                $errors[] = 'Pli sans ligne précédente.';
                continue;
            }
            $logical[count($logical) - 1] .= substr($line, 1);
        } else {
            $logical[] = $line;
        }
    }

    if ($logical === [] || $logical[0] !== 'BEGIN:VCALENDAR' || $logical[count($logical) - 1] !== 'END:VCALENDAR') {
        $errors[] = 'Le document doit commencer par BEGIN:VCALENDAR et finir par END:VCALENDAR.';
        return $errors;
    }

    $stack = [];
    $calendarProps = [];
    $hasTimezone = false;
    $timezoneOk = false;
    $inEvent = false;
    $eventProps = [];
    $alarmProps = [];
    $inAlarm = false;
    $eventCount = 0;
    $dtstartDateOnly = false;
    $sawDtstart = false;

    foreach ($logical as $line) {
        if (!str_contains($line, ':')) {
            $errors[] = 'Ligne sans deux-points : ' . $line;
            continue;
        }
        [$left, $value] = explode(':', $line, 2);
        $parts = explode(';', $left);
        $name = strtoupper($parts[0]);
        $params = array_slice($parts, 1);

        if ($name === 'BEGIN') {
            $stack[] = $value;
            if ($value === 'VEVENT') {
                $inEvent = true;
                $eventProps = [];
                $eventCount++;
                $dtstartDateOnly = false;
                $sawDtstart = false;
            } elseif ($value === 'VALARM') {
                $inAlarm = true;
                $alarmProps = [];
                if (!$inEvent) {
                    $errors[] = 'VALARM en dehors d’un VEVENT.';
                }
            } elseif ($value === 'VTIMEZONE') {
                $hasTimezone = true;
            }
            continue;
        }
        if ($name === 'END') {
            $open = array_pop($stack);
            if ($open !== $value) {
                $errors[] = 'END:' . $value . ' ne ferme pas ' . (string) $open . '.';
            }
            if ($value === 'VALARM') {
                foreach (['ACTION', 'TRIGGER', 'DESCRIPTION'] as $required) {
                    if (!in_array($required, $alarmProps, true)) {
                        $errors[] = 'VALARM sans ' . $required . '.';
                    }
                }
                $inAlarm = false;
            } elseif ($value === 'VEVENT') {
                foreach (['UID', 'DTSTAMP', 'DTSTART', 'SUMMARY'] as $required) {
                    if (!in_array($required, $eventProps, true)) {
                        $errors[] = 'VEVENT sans ' . $required . '.';
                    }
                }
                $inEvent = false;
            }
            continue;
        }

        if ($stack === ['VCALENDAR']) {
            $calendarProps[$name] = $value;
            if ($name === 'METHOD') {
                $errors[] = 'METHOD est interdit dans un abonnement.';
            }
        } elseif ($inAlarm) {
            $alarmProps[] = $name;
            if ($name === 'ACTION' && $value !== 'DISPLAY') {
                $errors[] = 'ACTION de VALARM inattendue : ' . $value;
            }
            if ($name === 'TRIGGER' && !in_array($value, ['-PT15M', '-PT1H', '-P1D'], true)) {
                $errors[] = 'TRIGGER inattendu : ' . $value;
            }
            if ($name === 'DESCRIPTION') {
                $errors = array_merge($errors, ical_text_problems($value, 'DESCRIPTION'));
            }
        } elseif ($inEvent) {
            $eventProps[] = $name;
            if (in_array($name, ['SUMMARY', 'DESCRIPTION', 'LOCATION'], true)) {
                $errors = array_merge($errors, ical_text_problems($value, $name));
            }
            if ($name === 'DTSTAMP' || $name === 'LAST-MODIFIED' || $name === 'CREATED') {
                if (!preg_match('/^\d{8}T\d{6}Z$/', $value)) {
                    $errors[] = $name . ' doit être en UTC : ' . $value;
                }
            }
            if ($name === 'DTSTART' || $name === 'DTEND') {
                $errors = array_merge($errors, ical_datetime_problems($name, $params, $value));
                if ($name === 'DTSTART') {
                    $sawDtstart = true;
                    $dtstartDateOnly = false;
                    foreach ($params as $param) {
                        if (strcasecmp($param, 'VALUE=DATE') === 0) {
                            $dtstartDateOnly = true;
                        }
                    }
                }
            }
            if ($name === 'RRULE') {
                $errors = array_merge($errors, ical_rrule_problems($value, $sawDtstart, $dtstartDateOnly));
            }
        } elseif (in_array('VTIMEZONE', $stack, true) && $name === 'TZID' && $value === 'Europe/Brussels') {
            $timezoneOk = true;
        }
    }

    if ($stack !== []) {
        $errors[] = 'Composant non fermé : ' . implode(', ', $stack);
    }
    if (($calendarProps['VERSION'] ?? '') !== '2.0') {
        $errors[] = 'VERSION:2.0 est requis.';
    }
    if (empty($calendarProps['PRODID'])) {
        $errors[] = 'PRODID est requis.';
    }
    if (isset($calendarProps['CALSCALE']) && $calendarProps['CALSCALE'] !== 'GREGORIAN') {
        $errors[] = 'CALSCALE doit être GREGORIAN.';
    }
    if (!$hasTimezone || !$timezoneOk) {
        $errors[] = 'VTIMEZONE Europe/Brussels est requis.';
    }
    if ($eventCount < 0) {
        $errors[] = 'Compteur d’événements incohérent.';
    }
    return $errors;
}

function ical_text_problems(string $value, string $prop): array
{
    $errors = [];
    $len = strlen($value);
    for ($i = 0; $i < $len; $i++) {
        $char = $value[$i];
        if ($char === "\n" || $char === "\r") {
            $errors[] = $prop . ' contient un retour à la ligne brut.';
            break;
        }
        if ($char === '\\') {
            $next = $value[$i + 1] ?? '';
            if (!in_array($next, ['\\', ';', ',', 'n', 'N'], true)) {
                $errors[] = $prop . ' contient un échappement invalide.';
                break;
            }
            $i++;
            continue;
        }
        if ($char === ',' || $char === ';') {
            $errors[] = $prop . ' contient une virgule ou un point-virgule non échappé.';
            break;
        }
    }
    return $errors;
}

function ical_datetime_problems(string $name, array $params, string $value): array
{
    $errors = [];
    $tzid = null;
    $dateOnly = false;
    foreach ($params as $param) {
        if (str_starts_with($param, 'TZID=')) {
            $tzid = substr($param, 5);
        }
        if (strcasecmp($param, 'VALUE=DATE') === 0) {
            $dateOnly = true;
        }
    }
    if ($dateOnly) {
        if (!preg_match('/^\d{8}$/', $value)) {
            $errors[] = $name . ' date invalide : ' . $value;
        }
        if ($tzid !== null) {
            $errors[] = $name . ' en date ne doit pas avoir de TZID.';
        }
        return $errors;
    }
    if ($tzid !== null) {
        if ($tzid !== 'Europe/Brussels') {
            $errors[] = $name . ' TZID inattendu : ' . $tzid;
        }
        if (!preg_match('/^\d{8}T\d{6}$/', $value)) {
            $errors[] = $name . ' heure locale invalide : ' . $value;
        }
        return $errors;
    }
    if (!preg_match('/^\d{8}T\d{6}Z$/', $value)) {
        $errors[] = $name . ' doit être local avec TZID ou UTC : ' . $value;
    }
    return $errors;
}

function ical_rrule_problems(string $value, bool $sawDtstart = false, bool $dateOnly = false): array
{
    $errors = [];
    $parts = [];
    foreach (explode(';', $value) as $piece) {
        if (!str_contains($piece, '=')) {
            $errors[] = 'RRULE mal formée : ' . $value;
            return $errors;
        }
        [$k, $v] = explode('=', $piece, 2);
        $parts[$k] = $v;
    }
    if (!in_array($parts['FREQ'] ?? '', ['DAILY', 'WEEKLY', 'MONTHLY', 'YEARLY'], true)) {
        $errors[] = 'FREQ de RRULE invalide.';
    }
    if (isset($parts['UNTIL'])) {
        $until = $parts['UNTIL'];
        if ($sawDtstart && $dateOnly && !preg_match('/^\d{8}$/', $until)) {
            $errors[] = 'UNTIL doit être une date si DTSTART est une date : ' . $until;
        } elseif ($sawDtstart && !$dateOnly && !preg_match('/^\d{8}T\d{6}Z$/', $until)) {
            $errors[] = 'UNTIL doit être en UTC si DTSTART est une heure : ' . $until;
        } elseif (!preg_match('/^\d{8}(?:T\d{6}Z)?$/', $until)) {
            $errors[] = 'UNTIL invalide : ' . $until;
        }
    }
    return $errors;
}
