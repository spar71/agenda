<?php
declare(strict_types=1);
/** @var DateTimeImmutable $weekStart */
/** @var array $byDate */
/** @var array $users */
$cursor = $weekStart;
$today = today_ymd();
$hasAny = false;
foreach ($byDate as $list) {
    if ($list !== []) {
        $hasAny = true;
        break;
    }
}
foreach ($pendingByDate ?? [] as $list) {
    if ($list !== []) {
        $hasAny = true;
        break;
    }
}
?>
<div class="weekstrip">
  <?php for ($i = 0; $i < 7; $i++): ?>
    <?php $ymd = $cursor->format('Y-m-d'); ?>
    <a class="weekday<?= $ymd === $today ? ' is-today' : '' ?>" href="<?= e(page_url('day', ['d' => $ymd])) ?>"<?php if ($ymd === $today): ?> aria-current="date"<?php endif; ?>>
      <span class="wk"><?= e(jour_court((int) $cursor->format('N'))) ?></span>
      <span class="dn"><?= e($cursor->format('j')) ?></span>
    </a>
    <?php $cursor = $cursor->modify('+1 day'); ?>
  <?php endfor; ?>
</div>
<?php if (!$hasAny): ?>
  <p class="empty">Rien cette semaine.</p>
<?php else: ?>
  <?php
    $cursor = $weekStart;
    for ($i = 0; $i < 7; $i++):
        $ymd = $cursor->format('Y-m-d');
        $events = $byDate[$ymd] ?? [];
        $waiting = $pendingByDate[$ymd] ?? [];
        if ($events === [] && $waiting === []) {
            $cursor = $cursor->modify('+1 day');
            continue;
        }
        ?>
        <section class="daygroup">
          <h2><a href="<?= e(page_url('day', ['d' => $ymd])) ?>"><?= e(ucfirst_fr(format_jour_long($cursor))) ?></a></h2>
          <?php foreach ($waiting as $request): ?>
            <?php include __DIR__ . '/partials/pending.php'; ?>
          <?php endforeach; ?>
          <?php foreach ($events as $event): ?>
            <?php $date = $ymd; $allUsers = $users; include __DIR__ . '/partials/event.php'; ?>
          <?php endforeach; ?>
        </section>
        <?php
        $cursor = $cursor->modify('+1 day');
    endfor;
  ?>
<?php endif; ?>
