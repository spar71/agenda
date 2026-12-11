<?php

declare(strict_types=1);

function dispatch(): void
{
    $page = (string) ($_GET['page'] ?? '');
    if ($page === '') {
        $page = current_user() ? 'month' : 'login';
    }
    $known = ['month', 'week', 'day', 'upcoming', 'event', 'account', 'code', 'login', 'logout', 'demande', 'demandes', 'externe'];
    if (!in_array($page, $known, true)) {
        $logged = current_user() !== null;
        render('not_found', [
            'title' => 'Introuvable',
            'page' => '',
            'showNav' => $logged,
            'showTop' => $logged,
        ], 404);
        return;
    }
    if ($page === 'login') {
        handle_login();
        return;
    }
    if ($page === 'logout') {
        handle_logout();
        return;
    }
    if ($page === 'demande') {
        handle_demande();
        return;
    }
    require_login();
    match ($page) {
        'month' => show_month(),
        'week' => show_week(),
        'day' => show_day(),
        'upcoming' => show_upcoming(),
        'event' => handle_event(),
        'account' => handle_account(),
        'code' => handle_code(),
        'demandes' => handle_demandes(),
        'externe' => handle_externe(),
        default => render('not_found', ['title' => 'Introuvable', 'showNav' => true], 404),
    };
}

function handle_login(): void
{
    if (current_user()) {
        redirect(page_url('month'));
    }
    $people = list_users();
    $personId = (int) ($_POST['user_id'] ?? $_GET['personne'] ?? 0);
    $person = null;
    foreach ($people as $candidate) {
        if ((int) $candidate['id'] === $personId) {
            $person = $candidate;
            break;
        }
    }
    $error = null;
    $status = 200;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $result = attempt_login($personId, post_string('code'), post_string('remember') === '1');
        if ($result['ok']) {
            redirect(page_url('month', ['d' => today_ymd()]));
        }
        $error = $result['error'];
        $status = (int) $result['status'];
    }
    if ($person) {
        render('login_code', [
            'title' => (string) $person['first_name'],
            'page' => 'login',
            'showNav' => false,
            'showTop' => false,
            'person' => $person,
            'error' => $error,
        ], $status);
        return;
    }
    render('login', [
        'title' => 'Connexion',
        'page' => 'login',
        'showNav' => false,
        'showTop' => false,
        'people' => $people,
        'error' => $error,
    ], $status);
}

function handle_logout(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        logout_user();
        redirect('index.php?page=login');
    }
    redirect(page_url('month'));
}

function show_month(): void
{
    $focus = query_date();
    $month = $focus->modify('first day of this month');
    $gridStart = start_of_week($month);
    $gridEnd = $gridStart->modify('+41 days');
    $from = $gridStart->format('Y-m-d');
    $to = $gridEnd->format('Y-m-d');
    $prevUrl = page_url('month', ['d' => shift_month($focus, -1)->format('Y-m-d')]);
    $nextUrl = page_url('month', ['d' => shift_month($focus, 1)->format('Y-m-d')]);
    render('month', [
        'title' => ucfirst_fr(mois_nom((int) $month->format('n'))) . ' ' . $month->format('Y'),
        'page' => 'month',
        'showNav' => true,
        'heading' => ucfirst_fr(mois_nom((int) $month->format('n'))),
        'headingYear' => $month->format('Y'),
        'month' => $month,
        'gridStart' => $gridStart,
        'byDate' => group_occurrences(events_between($from, $to), $from, $to),
        'pendingByDate' => pending_requests_between($from, $to),
        'prevUrl' => $prevUrl,
        'nextUrl' => $nextUrl,
        'todayUrl' => page_url('month', ['d' => today_ymd()]),
        'prevLabel' => 'Mois précédent',
        'nextLabel' => 'Mois suivant',
        'swipePrev' => $prevUrl,
        'swipeNext' => $nextUrl,
        'fabHref' => page_url('event', ['d' => $focus->format('Y-m-d')]),
        'focusYmd' => $focus->format('Y-m-d'),
    ]);
}

function show_week(): void
{
    $focus = query_date();
    $start = start_of_week($focus);
    $end = $start->modify('+6 days');
    $from = $start->format('Y-m-d');
    $to = $end->format('Y-m-d');
    $prevUrl = page_url('week', ['d' => $start->modify('-7 days')->format('Y-m-d')]);
    $nextUrl = page_url('week', ['d' => $start->modify('+7 days')->format('Y-m-d')]);
    render('week', [
        'title' => format_week_title($start),
        'page' => 'week',
        'showNav' => true,
        'heading' => format_week_title($start),
        'headingClass' => 'is-range',
        'weekStart' => $start,
        'byDate' => group_occurrences(events_between($from, $to), $from, $to),
        'pendingByDate' => pending_requests_between($from, $to),
        'prevUrl' => $prevUrl,
        'nextUrl' => $nextUrl,
        'todayUrl' => page_url('week', ['d' => today_ymd()]),
        'prevLabel' => 'Semaine précédente',
        'nextLabel' => 'Semaine suivante',
        'swipePrev' => $prevUrl,
        'swipeNext' => $nextUrl,
        'fabHref' => page_url('event', ['d' => $focus->format('Y-m-d')]),
        'focusYmd' => $focus->format('Y-m-d'),
        'users' => list_users(),
    ]);
}

function show_day(): void
{
    $focus = query_date();
    $ymd = $focus->format('Y-m-d');
    $prevUrl = page_url('day', ['d' => add_days_ymd($ymd, -1)]);
    $nextUrl = page_url('day', ['d' => add_days_ymd($ymd, 1)]);
    $grouped = group_occurrences(events_between($ymd, $ymd), $ymd, $ymd);
    render('day', [
        'title' => ucfirst_fr(format_jour_complet($focus)),
        'page' => 'day',
        'showNav' => true,
        'kicker' => ucfirst_fr(jour_nom((int) $focus->format('N'))),
        'heading' => $focus->format('j'),
        'subheading' => mois_nom((int) $focus->format('n')) . ' ' . $focus->format('Y'),
        'ymd' => $ymd,
        'events' => $grouped[$ymd] ?? [],
        'pending' => pending_requests_between($ymd, $ymd)[$ymd] ?? [],
        'prevUrl' => $prevUrl,
        'nextUrl' => $nextUrl,
        'todayUrl' => page_url('day', ['d' => today_ymd()]),
        'prevLabel' => 'Jour précédent',
        'nextLabel' => 'Jour suivant',
        'swipePrev' => $prevUrl,
        'swipeNext' => $nextUrl,
        'fabHref' => page_url('event', ['d' => $ymd]),
        'focusYmd' => $ymd,
        'users' => list_users(),
    ]);
}

function show_upcoming(): void
{
    $from = today_ymd();
    $to = add_days_ymd($from, 120);
    $grouped = group_occurrences(events_between($from, $to), $from, $to);
    $items = [];
    $count = 0;
    foreach ($grouped as $date => $events) {
        if ($count >= 40) {
            break;
        }
        $slice = array_slice($events, 0, 40 - $count);
        if ($slice === []) {
            continue;
        }
        $items[$date] = $slice;
        $count += count($slice);
    }
    $pendingUpcoming = pending_requests_between($from, $to);
    foreach ($pendingUpcoming as $date => $list) {
        if (!isset($items[$date])) {
            $items[$date] = [];
        }
    }
    ksort($items);
    render('upcoming', [
        'title' => 'À venir',
        'page' => 'upcoming',
        'showNav' => true,
        'heading' => 'À venir',
        'subheading' => 'Les prochains rendez-vous',
        'items' => $items,
        'pendingByDate' => pending_requests_between($from, $to),
        'fabHref' => page_url('event', ['d' => $from]),
        'focusYmd' => $from,
        'users' => list_users(),
    ]);
}

function handle_event(): void
{
    $user = require_login();
    $users = list_users();
    $id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
    $existing = $id > 0 ? event_by_id($id) : null;
    if ($id > 0 && !$existing) {
        render('not_found', [
            'title' => 'Introuvable',
            'page' => 'event',
            'showNav' => true,
            'message' => 'Événement introuvable.',
        ], 404);
        return;
    }
    if ($existing && !user_may_change_event($existing, (int) $user['id'])) {
        render('not_found', [
            'title' => 'Non autorisé',
            'page' => 'event',
            'showNav' => true,
            'message' => 'Vous ne pouvez pas modifier le rendez-vous de quelqu’un d’autre.',
        ], 403);
        return;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $action = post_string('action');
        if ($action === 'delete') {
            if (!$existing) {
                redirect(page_url('month'));
            }
            delete_event($existing['id']);
            flash_set('Événement supprimé.');
            redirect(page_url('day', ['d' => $existing['event_date']]));
        }
        if ($action === 'save') {
            $raw = event_form_input();
            $result = validate_event($raw, array_column($users, 'id'));
            if ($result['errors'] === []) {
                $stored = store_family_event($result['data'], $existing['id'] ?? null, (int) $user['id']);
                if (empty($stored['ok'])) {
                    $result['errors'][] = (string) ($stored['error'] ?? 'Enregistrement impossible.');
                } else {
                    if ($stored['kind'] === 'request') {
                        $text = 'Demande envoyée.';
                        if (!empty($stored['kept'])) {
                            $text = 'Demande envoyée. L’événement déjà enregistré n’a pas été modifié.';
                        }
                        flash_set($text);
                        redirect(page_url('demandes'));
                    }
                    $saved = event_by_id((int) $stored['id']);
                    flash_set('Événement enregistré.');
                    redirect(page_url('day', ['d' => $saved['event_date'] ?? $result['data']['event_date']]));
                }
            }
            render_event_form($existing, $raw, $result['errors'], $users, 422);
            return;
        }
    }

    if ($existing && isset($_GET['supprimer'])) {
        $back = page_url('event', ['id' => $existing['id'], 'd' => $existing['event_date']]);
        render('event_delete', [
            'title' => 'Supprimer',
            'page' => 'event',
            'showNav' => false,
            'showTop' => false,
            'event' => $existing,
            'backUrl' => $back,
        ]);
        return;
    }

    $seedDate = $existing['event_date'] ?? query_date()->format('Y-m-d');
    $values = $existing ? event_to_form($existing) : event_blank_form($seedDate, $users);
    render_event_form($existing, $values, [], $users, 200);
}

function event_blank_form(string $date, array $users): array
{
    return [
        'title' => '',
        'event_date' => $date,
        'all_day' => false,
        'start_time' => '',
        'place' => '',
        'note' => '',
        'recurrence' => 'none',
        'recurrence_end' => '',
        'reminder' => 'none',
        'people' => array_map(static fn (array $u): int => (int) $u['id'], $users),
    ];
}

function event_to_form(array $event): array
{
    return [
        'title' => (string) $event['title'],
        'event_date' => (string) $event['event_date'],
        'all_day' => (int) $event['all_day'] === 1,
        'start_time' => format_heure($event['start_time'] ?? null),
        'place' => (string) $event['place'],
        'note' => (string) $event['note'],
        'recurrence' => (string) $event['recurrence'],
        'recurrence_end' => (string) ($event['recurrence_end'] ?? ''),
        'reminder' => (string) $event['reminder'],
        'people' => array_map(static fn (array $p): int => (int) $p['id'], $event['people']),
    ];
}

function event_form_input(): array
{
    return [
        'title' => post_string('title'),
        'event_date' => post_string('event_date'),
        'all_day' => post_string('all_day') === '1',
        'start_time' => post_string('start_time'),
        'place' => post_string('place'),
        'note' => post_string('note'),
        'recurrence' => post_string('recurrence') !== '' ? post_string('recurrence') : 'none',
        'recurrence_end' => post_string('recurrence_end'),
        'reminder' => post_string('reminder') !== '' ? post_string('reminder') : 'none',
        'people' => post_id_list('people'),
    ];
}

function render_event_form(?array $existing, array $values, array $errors, array $users, int $status): void
{
    $date = (string) ($values['event_date'] ?? today_ymd());
    $back = page_url('day', ['d' => parse_date($date) ? $date : today_ymd()]);
    render('event_form', [
        'title' => $existing ? 'Modifier' : 'Ajouter',
        'page' => 'event',
        'showNav' => false,
        'showTop' => false,
        'existing' => $existing,
        'values' => $values,
        'errors' => $errors,
        'users' => $users,
        'backUrl' => $back,
        'focusYmd' => parse_date($date) ? $date : today_ymd(),
    ], $status);
}

function handle_code(): void
{
    $user = require_login();
    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $fresh = user_by_id((int) $user['id']);
        $current = post_string('current_code');
        $code = post_string('code');
        $confirm = post_string('code_confirm');
        if (!$fresh || code_problem($current) !== null || !password_verify($current, (string) $fresh['password_hash'])) {
            $errors[] = 'Le code actuel est incorrect.';
        }
        $problem = code_problem($code);
        if ($problem !== null) {
            $errors[] = $problem;
        }
        if (!hash_equals($code, $confirm)) {
            $errors[] = 'Les deux codes ne correspondent pas.';
        }
        if ($errors === []) {
            update_user_code((int) $user['id'], $code);
            flash_set('Code modifié.');
            redirect(page_url('account'));
        }
    }
    render('code', [
        'title' => 'Changer mon code',
        'page' => 'code',
        'showNav' => false,
        'showTop' => false,
        'errors' => $errors,
    ], $errors === [] ? 200 : 422);
}

function handle_account(): void
{
    $user = require_login();
    $errorForm = null;
    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $action = post_string('action');
        if ($action === 'profile') {
            $name = clean_line(post_string('first_name'));
            $color = strtolower(post_string('color'));
            $email = normalize_email(post_string('email'));
            if ($name === '' || mb_strlen($name) > 80) {
                $errors[] = 'Indiquez un prénom (80 caractères au plus).';
            }
            if (!color_valid($color)) {
                $errors[] = 'Choisissez une couleur.';
            }
            if ($email !== '' && !valid_email($email)) {
                $errors[] = 'L’e-mail n’est pas valable.';
            }
            if ($errors === []) {
                update_user_profile((int) $user['id'], $name, $color, $email === '' ? null : $email);
                flash_set('Profil enregistré.');
                redirect(page_url('account'));
            }
            $errorForm = 'profile';
        } elseif ($action === 'person') {
            if (user_count() >= MAX_USERS) {
                $errors[] = 'Le nombre de personnes est limité à ' . MAX_USERS . '.';
            }
            $name = clean_line(post_string('first_name'));
            $code = post_string('code');
            $confirm = post_string('code_confirm');
            $color = strtolower(post_string('color'));
            if ($name === '' || mb_strlen($name) > 80) {
                $errors[] = 'Indiquez un prénom (80 caractères au plus).';
            }
            $problem = code_problem($code);
            if ($problem !== null) {
                $errors[] = $problem;
            }
            if (!hash_equals($code, $confirm)) {
                $errors[] = 'Les deux codes ne correspondent pas.';
            }
            if (!color_valid($color)) {
                $errors[] = 'Choisissez une couleur.';
            }
            if ($errors === []) {
                try {
                    create_user($name, $code, $color);
                    flash_set('Personne ajoutée. Communiquez-lui son code.');
                    redirect(page_url('account'));
                } catch (RuntimeException $e) {
                    $errors[] = $e->getMessage();
                }
            }
            $errorForm = 'person';
        } elseif ($action === 'reset_code') {
            $otherId = (int) post_string('user_id');
            $other = user_by_id($otherId);
            $code = post_string('code');
            $confirm = post_string('code_confirm');
            if ($otherId === (int) $user['id']) {
                $errors[] = 'Pour votre propre code, ouvrez Changer mon code.';
            } elseif (!$other) {
                $errors[] = 'Personne introuvable.';
            }
            $problem = code_problem($code);
            if ($problem !== null) {
                $errors[] = $problem;
            }
            if (!hash_equals($code, $confirm)) {
                $errors[] = 'Les deux codes ne correspondent pas.';
            }
            if ($errors === []) {
                update_user_code($otherId, $code);
                flash_set('Code mis à jour. Communiquez-le à ' . $other['first_name'] . '.');
                redirect(page_url('account'));
            }
            $errorForm = 'reset-' . $otherId;
        } elseif ($action === 'regenerate') {
            regenerate_user_token((int) $user['id']);
            flash_set('Lien régénéré. L’ancien abonnement ne fonctionne plus.');
            redirect(page_url('account'));
        } else {
            $errors[] = 'Action inconnue.';
        }
    }

    if (($_GET['confirmer'] ?? '') === 'lien' && $errors === []) {
        render('account_token', [
            'title' => 'Régénérer le lien',
            'page' => 'account',
            'showNav' => false,
            'showTop' => false,
        ]);
        return;
    }

    $freshUser = user_by_id((int) $user['id']) ?? $user;
    render('account', [
        'title' => 'Compte',
        'page' => 'account',
        'showNav' => true,
        'heading' => 'Compte',
        'subheading' => 'Personnes et abonnement iPhone',
        'accountUser' => $freshUser,
        'people' => list_users(),
        'errors' => $errors,
        'errorForm' => $errorForm,
        'suggestedColor' => next_color(array_column(list_users(), 'color')),
        'focusYmd' => today_ymd(),
        'old' => [
            'first_name' => post_string('first_name'),
            'email' => post_string('email'),
            'color' => strtolower(post_string('color')),
            'user_id' => post_string('user_id'),
        ],
    ], $errors === [] ? 200 : 422);
}

function handle_demande(): void
{
    $settings = booking_settings();
    $people = bookable_users();
    $error = null;
    $done = false;
    $values = [
        'name' => '',
        'phone' => '',
        'email' => '',
        'motif' => '',
        'alternative' => '',
        'slot' => '',
        'people' => array_map(static fn (array $user): int => (int) $user['id'], $people),
    ];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $values['name'] = post_string('name');
        $values['phone'] = post_string('phone');
        $values['email'] = post_string('email');
        $values['motif'] = post_string('motif');
        $values['alternative'] = post_string('alternative');
        $values['slot'] = post_string('slot');
        $values['people'] = !empty($_POST['everyone']) ? array_column($people, 'id') : post_id_list('people');
        $result = submit_booking_request([
            'societe' => post_string('societe'),
            'form_started' => post_string('form_started'),
            'name' => $values['name'],
            'phone' => $values['phone'],
            'email' => $values['email'],
            'motif' => $values['motif'],
            'alternative' => $values['alternative'],
            'slot' => $values['slot'],
            'no_slot' => post_string('no_slot') === '1',
            'people' => $values['people'],
            'everyone' => post_string('everyone') === '1',
        ], client_ip());
        if (!empty($result['ok'])) {
            $done = true;
        } else {
            $error = (string) ($result['error'] ?? 'La demande n’a pas abouti.');
        }
    }
    render('demande', [
        'title' => 'Demander un rendez-vous',
        'page' => 'demande',
        'showNav' => false,
        'showTop' => false,
        'settings' => $settings,
        'people' => $people,
        'slots' => (int) $settings['enabled'] === 1 ? slot_availability() : [],
        'values' => $values,
        'error' => $error,
        'done' => $done,
        'started' => time(),
    ], $error ? 422 : 200);
}

function handle_demandes(): void
{
    require_login();
    $error = null;
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $id = (int) post_string('id');
        $action = post_string('action');
        $user = current_user();
        $result = ['ok' => false, 'error' => 'Action inconnue.'];
        if ($action === 'accept') {
            $override = null;
            $date = post_string('event_date');
            $time = post_string('start_time');
            if ($date !== '' || $time !== '') {
                $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i', $date . ' ' . substr($time, 0, 5), app_tz());
                $override = $parsed ? $parsed->format('Y-m-d H:i:s') : '';
            }
            $result = accept_appointment($id, (int) $user['id'], $override);
        } elseif ($action === 'refuse') {
            $result = refuse_appointment($id, post_string('message'), (int) $user['id']);
        } elseif ($action === 'propose') {
            $date = post_string('event_date');
            $time = post_string('start_time');
            $raw = ($date !== '' && $time !== '') ? $date . 'T' . substr($time, 0, 5) : '';
            $result = propose_appointment($id, $raw !== '' ? $raw : null, post_string('message'), (int) $user['id']);
        } elseif ($action === 'cancel') {
            $result = cancel_internal_request($id, (int) $user['id']);
        }
        if (!empty($result['ok'])) {
            $text = match ($action) {
                'accept' => 'Demande acceptée. Le rendez-vous est dans l’agenda.',
                'refuse' => 'Demande refusée.',
                'cancel' => 'Demande annulée.',
                default => 'Proposition enregistrée.',
            };
            if (array_key_exists('mailed', $result) && $result['mailed'] === false && appointment_request($id)['email']) {
                $text .= ' L’e-mail n’a pas pu partir.';
            }
            flash_set($text);
            redirect(page_url('demandes'));
        }
        $error = (string) ($result['error'] ?? 'Action impossible.');
    }
    render('demandes', [
        'title' => 'Demandes',
        'page' => 'demandes',
        'showNav' => true,
        'heading' => 'Demandes',
        'subheading' => 'Rendez-vous demandés',
        'requests' => list_appointment_requests(),
        'error' => $error,
        'focusYmd' => today_ymd(),
    ], $error ? 422 : 200);
}

function handle_externe(): void
{
    require_login();
    $users = list_users();
    $errors = [];
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        csrf_verify();
        $result = save_booking_settings([
            'enabled' => post_string('enabled') === '1',
            'open_days' => post_id_list('open_days'),
            'day_start' => post_string('day_start'),
            'day_end' => post_string('day_end'),
            'slot_minutes' => post_string('slot_minutes'),
            'notice_days' => post_string('notice_days'),
            'horizon_days' => post_string('horizon_days'),
            'block_hours' => post_string('block_hours'),
            'mail_from' => post_string('mail_from'),
            'people' => post_id_list('people'),
        ], array_map(static fn (array $user): int => (int) $user['id'], $users));
        if ($result['ok']) {
            flash_set('Réglages des rendez-vous enregistrés.');
            redirect(page_url('externe'));
        }
        $errors = $result['errors'];
    }
    $settings = booking_settings();
    $selected = (int) $settings['bookable_all'] === 1
        ? array_map(static fn (array $user): int => (int) $user['id'], $users)
        : array_map('intval', array_column(db_all('SELECT user_id FROM booking_people'), 'user_id'));
    render('externe', [
        'title' => 'Rendez-vous externes',
        'page' => 'externe',
        'showNav' => true,
        'heading' => 'Rendez-vous',
        'subheading' => 'Page publique',
        'settings' => $settings,
        'users' => $users,
        'selected' => $selected,
        'errors' => $errors,
        'publicUrl' => public_booking_url(),
        'focusYmd' => today_ymd(),
    ], $errors === [] ? 200 : 422);
}
