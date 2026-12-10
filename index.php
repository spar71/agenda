<?php

declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
boot(true);

if (!is_installed()) {
    redirect('installation.php');
}

dispatch();
