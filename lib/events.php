<?php

declare(strict_types=1);

const EVENT_COLUMNS = 'e.id, e.user_id, e.title, e.event_date, e.all_day, e.start_time, e.end_time,
    e.place, e.note, e.recurrence, e.recurrence_end, e.reminder, e.revision,
    e.created_at, e.updated_at, u.first_name AS creator_name, u.color AS creator_color';

function hydrate_event(array $row): array
{
    $row['id'] = (int) $row['id'];
    $row['user_id'] = (int) $row['user_id'];
    $row['all_day'] = (int) $row['all_day'];
    $row['revision'] = (int) $row['revision'];
    $row['start_time'] = normalize_stored_time($row['start_time'] ?? null);
    $row['end_time'] = normalize_stored_time($row['end_time'] ?? null);
    $row['recurrence_end'] = ($row['recurrence_end'] ?? '') !== '' ? (string) $row['recurrence_end'] : null;
    $row['place'] = (string) ($row['place'] ?? '');
    $row['note'] = (string) ($row['note'] ?? '');
    $row['people'] = [];
    return $row;
}

function normalize_stored_time(mixed $value): ?string
{
    if ($value === null || $value === '') {
        return null;
    }
    $text = substr((string) $value, 0, 8);
    if (strlen($text) === 5) {
        $text .= ':00';
    }
    return normalize_time($text);
}

function attach_people(array $events): array
{
    if ($events === []) {
        return [];
    }
    $ids = array_map(static fn (array $event): int => (int) $event['id'], $events);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all(
        'SELECT ep.event_id, u.id AS user_id, u.first_name, u.color
         FROM event_people ep
         JOIN users u ON u.id = ep.user_id
         WHERE ep.event_id IN (' . $marks . ')
         ORDER BY u.first_name, u.id',
        $ids
    );
    $byEvent = [];
    foreach ($rows as $row) {
        $byEvent[(int) $row['event_id']][] = [
            'id' => (int) $row['user_id'],
            'first_name' => (string) $row['first_name'],
            'color' => (string) $row['color'],
        ];
    }
    foreach ($events as &$event) {
        $event['people'] = $byEvent[$event['id']] ?? [];
    }
    unset($event);
    return $events;
}

function events_between(string $from, string $to): array
{
    $rows = db_all(
        'SELECT ' . EVENT_COLUMNS . '
         FROM events e
         JOIN users u ON u.id = e.user_id
         WHERE e.event_date <= ?
           AND (
             (e.recurrence = \'none\' AND e.event_date >= ?)
             OR (e.recurrence <> \'none\' AND (e.recurrence_end IS NULL OR e.recurrence_end >= ?))
           )
         ORDER BY e.event_date, e.id',
        [$to, $from, $from]
    );
    $events = array_map('hydrate_event', $rows);
    return attach_people($events);
}

function events_all(): array
{
    $rows = db_all(
        'SELECT ' . EVENT_COLUMNS . '
         FROM events e
         JOIN users u ON u.id = e.user_id
         ORDER BY e.event_date, e.id'
    );
    return attach_people(array_map('hydrate_event', $rows));
}

function event_by_id(int $id): ?array
{
    $row = db_one(
        'SELECT ' . EVENT_COLUMNS . ' FROM events e JOIN users u ON u.id = e.user_id WHERE e.id = ?',
        [$id]
    );
    if (!$row) {
        return null;
    }
    $events = attach_people([hydrate_event($row)]);
    return $events[0];
}

function event_sort(array $a, array $b): int
{
    $ad = (int) $a['all_day'] === 1 ? 0 : 1;
    $bd = (int) $b['all_day'] === 1 ? 0 : 1;
    if ($ad !== $bd) {
        return $ad <=> $bd;
    }
    $at = (string) ($a['start_time'] ?? '');
    $bt = (string) ($b['start_time'] ?? '');
    if ($at !== $bt) {
        return $at <=> $bt;
    }
    $title = strcasecmp((string) $a['title'], (string) $b['title']);
    if ($title !== 0) {
        return $title;
    }
    return ((int) $a['id']) <=> ((int) $b['id']);
}

function group_occurrences(array $events, string $from, string $to): array
{
    $map = [];
    foreach ($events as $event) {
        foreach (occurrence_dates($event, $from, $to) as $date) {
            $map[$date][] = $event;
        }
    }
    foreach ($map as &$list) {
        usort($list, 'event_sort');
    }
    unset($list);
    ksort($map);
    return $map;
}

function validate_event(array $input, array $userIds): array
{
    $errors = [];
    $title = clean_line((string) ($input['title'] ?? ''));
    if ($title === '') {
        $errors[] = 'Indiquez un titre.';
    } elseif (mb_strlen($title) > 200) {
        $errors[] = 'Le titre est trop long.';
    }
    $date = (string) ($input['event_date'] ?? '');
    if (!parse_date($date)) {
        $errors[] = 'La date n’est pas valable.';
    }
    $allDay = !empty($input['all_day']);
    $start = null;
    if (!$allDay) {
        $startRaw = trim((string) ($input['start_time'] ?? ''));
        if ($startRaw === '') {
            $errors[] = 'Indiquez l’heure, ou cochez « toute la journée ».';
        } else {
            $start = normalize_time($startRaw);
            if ($start === null) {
                $errors[] = 'L’heure n’est pas valable.';
            }
        }
    }
    $place = clean_line((string) ($input['place'] ?? ''));
    if (mb_strlen($place) > 200) {
        $errors[] = 'Le lieu est trop long.';
    }
    $note = trim(clean_text((string) ($input['note'] ?? '')));
    if (mb_strlen($note) > 5000) {
        $errors[] = 'La note est trop longue.';
    }
    $recurrence = (string) ($input['recurrence'] ?? 'none');
    if (!in_array($recurrence, ['none', 'daily', 'weekly', 'monthly', 'yearly'], true)) {
        $errors[] = 'La répétition n’est pas valable.';
        $recurrence = 'none';
    }
    $recurrenceEnd = trim((string) ($input['recurrence_end'] ?? ''));
    if ($recurrence === 'none') {
        $recurrenceEnd = '';
    }
    if ($recurrenceEnd !== '') {
        if (!parse_date($recurrenceEnd)) {
            $errors[] = 'La fin de la répétition n’est pas valable.';
        } elseif (parse_date($date) && $recurrenceEnd < $date) {
            $errors[] = 'La fin de la répétition doit être le jour même ou plus tard.';
        }
    }
    $reminder = (string) ($input['reminder'] ?? 'none');
    if (!in_array($reminder, ['none', '15min', '1h', '1d'], true)) {
        $errors[] = 'Le rappel n’est pas valable.';
    }
    $people = array_values(array_unique(array_map('intval', $input['people'] ?? [])));
    $allowed = array_map('intval', $userIds);
    foreach ($people as $personId) {
        if (!in_array($personId, $allowed, true)) {
            $errors[] = 'Une personne choisie n’existe pas.';
            break;
        }
    }
    if ($people === []) {
        $errors[] = 'Choisissez au moins une personne.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'title' => $title,
            'event_date' => $date,
            'all_day' => $allDay ? 1 : 0,
            'start_time' => $allDay ? null : $start,
            'end_time' => null,
            'place' => $place,
            'note' => $note,
            'recurrence' => $recurrence,
            'recurrence_end' => $recurrenceEnd !== '' ? $recurrenceEnd : null,
            'reminder' => $reminder,
            'people' => $people,
        ],
    ];
}

function save_event(array $data, ?int $id, int $creatorId): int
{
    $pdo = db();
    $now = now_local()->format('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $values = [
            $data['title'],
            $data['event_date'],
            $data['all_day'],
            $data['start_time'],
            $data['end_time'],
            $data['place'],
            $data['note'],
            $data['recurrence'],
            $data['recurrence_end'],
            $data['reminder'],
        ];
        if ($id === null) {
            $st = $pdo->prepare(
                'INSERT INTO events (user_id, title, event_date, all_day, start_time, end_time, place, note, recurrence, recurrence_end, reminder, revision, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)'
            );
            $st->execute(array_merge([$creatorId], $values, [$now, $now]));
            $id = (int) $pdo->lastInsertId();
        } else {
            $st = $pdo->prepare(
                'UPDATE events SET title = ?, event_date = ?, all_day = ?, start_time = ?, end_time = ?, place = ?, note = ?, recurrence = ?, recurrence_end = ?, reminder = ?, revision = revision + 1, updated_at = ? WHERE id = ?'
            );
            $st->execute(array_merge($values, [$now, $id]));
            $pdo->prepare('DELETE FROM event_people WHERE event_id = ?')->execute([$id]);
        }
        $ins = $pdo->prepare('INSERT INTO event_people (event_id, user_id) VALUES (?, ?)');
        foreach ($data['people'] as $userId) {
            $ins->execute([$id, $userId]);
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

function user_may_change_event(array $event, int $actorId): bool
{
    foreach ($event['people'] ?? [] as $person) {
        if ((int) $person['id'] === $actorId) {
            return true;
        }
    }
    return false;
}

function event_adds_someone_else(array $people, int $actorId, array $already = []): bool
{
    foreach ($people as $personId) {
        $personId = (int) $personId;
        if ($personId !== $actorId && !in_array($personId, $already, true)) {
            return true;
        }
    }
    return false;
}

function store_family_event(array $data, ?int $existingId, int $actorId): array
{
    $people = array_values(array_unique(array_map('intval', $data['people'] ?? [])));
    if ($existingId === null) {
        if (event_adds_someone_else($people, $actorId)) {
            return ['ok' => true, 'kind' => 'request', 'id' => create_internal_request($data, $actorId)];
        }
        return ['ok' => true, 'kind' => 'event', 'id' => save_event($data, null, $actorId)];
    }
    $existing = event_by_id($existingId);
    if (!$existing || !user_may_change_event($existing, $actorId)) {
        return ['ok' => false, 'error' => 'Vous ne pouvez pas modifier ce rendez-vous.'];
    }
    $already = array_map(static fn (array $person): int => (int) $person['id'], $existing['people']);
    if (event_adds_someone_else($people, $actorId, $already)) {
        return [
            'ok' => true,
            'kind' => 'request',
            'id' => create_internal_request($data, $actorId),
            'kept' => $existingId,
        ];
    }
    return ['ok' => true, 'kind' => 'event', 'id' => save_event($data, $existingId, $actorId)];
}

function delete_event(int $id): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM event_people WHERE event_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
