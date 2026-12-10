<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
boot(true);

if (is_installed()) {
    render('install_locked', [
        'title' => 'Installation terminée',
        'page' => 'install',
        'showNav' => false,
        'showTop' => false,
        'user' => null,
    ], 403);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $result = perform_install($_POST);
    if (!empty($result['locked'])) {
        render('install_locked', [
            'title' => 'Installation terminée',
            'page' => 'install',
            'showNav' => false,
            'showTop' => false,
            'user' => null,
        ], 403);
        exit;
    }
    if (!empty($result['ok'])) {
        render('install_done', [
            'title' => 'C’est prêt',
            'page' => 'install',
            'showNav' => false,
            'showTop' => false,
            'user' => null,
            'names' => $result['names'],
        ]);
        exit;
    }
    render('install_form', [
        'title' => 'Installation',
        'page' => 'install',
        'showNav' => false,
        'showTop' => false,
        'user' => null,
        'errors' => $result['errors'] ?? [],
        'values' => $result['values'] ?? install_defaults(),
    ], 422);
    exit;
}

render('install_form', [
    'title' => 'Installation',
    'page' => 'install',
    'showNav' => false,
    'showTop' => false,
    'user' => null,
    'errors' => [],
    'values' => install_defaults(),
]);
