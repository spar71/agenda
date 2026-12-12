<?php
declare(strict_types=1);
$pageTitle = (string) ($title ?? APP_BRAND);
$documentTitle = ($pageTitle === APP_BRAND || str_contains($pageTitle, APP_BRAND)) ? $pageTitle : ($pageTitle . ' · ' . APP_BRAND);
$navUser = $user ?? null;
$focus = $focusYmd ?? today_ymd();
?>
<!doctype html>
<html lang="fr-BE">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#f3efe7">
  <meta name="color-scheme" content="light">
  <meta name="robots" content="noindex, nofollow">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="<?= e(APP_BRAND) ?>">
  <title><?= e($documentTitle) ?></title>
  <link rel="manifest" href="manifest.webmanifest">
  <link rel="icon" href="assets/icons/icon-192.png" type="image/png">
  <link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
  <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="<?= !empty($showNav) ? 'has-nav' : 'no-nav' ?>">
  <a class="skip" href="#main">Aller au contenu</a>
  <div class="app">
    <?php if (!empty($showTop) && $navUser): ?>
      <header class="top">
        <div class="topbar">
          <a class="brand" href="<?= e(page_url('month', ['d' => $focus])) ?>"><?= e(APP_BRAND) ?></a>
          <a class="demandes-link" href="<?= e(page_url('demandes')) ?>">Demandes<?php $pendingCount = pending_request_count(); if ($pendingCount > 0): ?> <span class="badge"><?= e((string) $pendingCount) ?></span><?php endif; ?></a>
          <a class="avatar <?= e(color_class((string) $navUser['color'])) ?>" href="<?= e(page_url('account')) ?>" aria-label="Compte de <?= e((string) $navUser['first_name']) ?>">
            <?= e(initial((string) $navUser['first_name'])) ?>
          </a>
        </div>
        <?php if (!empty($kicker)): ?><p class="kicker"><?= e((string) $kicker) ?></p><?php endif; ?>
        <?php if (!empty($heading)): ?>
          <h1 class="title <?= e((string) ($headingClass ?? '')) ?>"><?= e((string) $heading) ?><?php if (!empty($headingYear)): ?> <span class="year"><?= e((string) $headingYear) ?></span><?php endif; ?></h1>
        <?php endif; ?>
        <?php if (!empty($subheading)): ?><p class="sub"><?= e((string) $subheading) ?></p><?php endif; ?>
        <?php if (!empty($prevUrl) && !empty($nextUrl)): ?>
          <div class="period">
            <a class="iconbtn" href="<?= e((string) $prevUrl) ?>" aria-label="<?= e((string) $prevLabel) ?>"><span aria-hidden="true">‹</span></a>
            <a class="todaybtn" href="<?= e((string) $todayUrl) ?>">Aujourd’hui</a>
            <a class="iconbtn" href="<?= e((string) $nextUrl) ?>" aria-label="<?= e((string) $nextLabel) ?>"><span aria-hidden="true">›</span></a>
          </div>
        <?php endif; ?>
      </header>
    <?php endif; ?>
    <main id="main" class="<?= !empty($showNav) ? 'with-nav' : 'bare' ?>"<?php if (!empty($swipePrev)): ?> data-prev="<?= e((string) $swipePrev) ?>"<?php endif; ?><?php if (!empty($swipeNext)): ?> data-next="<?= e((string) $swipeNext) ?>"<?php endif; ?>>
      <?php if (!empty($flash) && is_array($flash)): ?>
        <p class="flash <?= (($flash['type'] ?? '') === 'err') ? 'err' : 'ok' ?>" role="status"><?= e((string) ($flash['text'] ?? '')) ?></p>
      <?php endif; ?>
      <?= $content ?>
    </main>
    <?php if (!empty($showNav) && $navUser): ?>
      <nav class="tabbar" aria-label="Vues">
        <?php
          $tabs = [
              'month' => ['Mois', 'month'],
              'week' => ['Semaine', 'week'],
              'day' => ['Jour', 'day'],
              'upcoming' => ['À venir', 'list'],
          ];
          foreach ($tabs as $key => [$label, $iconName]):
        ?>
          <a href="<?= e(page_url($key, ['d' => $focus])) ?>" class="<?= ($page ?? '') === $key ? 'is-active' : '' ?>"<?= ($page ?? '') === $key ? ' aria-current="page"' : '' ?>>
            <?= icon($iconName) ?>
            <span><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <?php if (!empty($fabHref) && $navUser): ?>
      <a class="fab" href="<?= e((string) $fabHref) ?>" aria-label="Ajouter un événement"><?= icon('plus') ?></a>
    <?php endif; ?>
  </div>
  <script src="assets/js/qrcode.js" defer></script>
  <script src="assets/js/app.js" defer></script>
</body>
</html>
