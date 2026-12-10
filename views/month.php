<?php
declare(strict_types=1);
/** @var DateTimeImmutable $month */
/** @var DateTimeImmutable $gridStart */
/** @var array $byDate */
$cursor = $gridStart;
$today = today_ymd();
?>
<div class="dows" aria-hidden="true">
  <?php for ($i = 1; $i <= 7; $i++): ?>
    <span><?= e(jour_court($i)) ?></span>
  <?php endfor; ?>
</div>
<div class="grid">
  <?php for ($i = 0; $i < 42; $i++): ?>
    <?php
      $ymd = $cursor->format('Y-m-d');
      $items = $byDate[$ymd] ?? [];
      $classes = ['cell'];
      if ($cursor->format('m') !== $month->format('m')) {
          $classes[] = 'is-out';
      }
      if ((int) $cursor->format('N') >= 6) {
          $classes[] = 'is-weekend';
      }
      if ($ymd === $today) {
          $classes[] = 'is-today';
      }
      $shown = array_slice($items, 0, 2);
      $extra = count($items) - count($shown);
      $waiting = $pendingByDate[$ymd] ?? [];
    ?>
    <a class="<?= e(implode(' ', $classes)) ?>" href="<?= e(page_url('day', ['d' => $ymd])) ?>"<?php if ($ymd === $today): ?> aria-current="date"<?php endif; ?>>
      <span class="num"><?= e($cursor->format('j')) ?></span>
      <?php foreach ($waiting as $request): ?>
        <span class="chip is-pending">En attente</span>
      <?php endforeach; ?>
      <?php foreach ($shown as $event): ?>
        <span class="chip <?= e(color_class((string) $event['creator_color'])) ?>"><?= e(event_headline($event)) ?></span>
      <?php endforeach; ?>
      <?php if ($extra > 0): ?>
        <span class="more">+<?= e((string) $extra) ?></span>
      <?php endif; ?>
    </a>
    <?php $cursor = $cursor->modify('+1 day'); ?>
  <?php endfor; ?>
</div>
