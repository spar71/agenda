<?php
declare(strict_types=1);
/** @var string $ymd */
/** @var array $events */
/** @var array $users */
?>
<?php $waiting = $pending ?? []; ?>
<?php foreach ($waiting as $request): ?>
  <?php include __DIR__ . '/partials/pending.php'; ?>
<?php endforeach; ?>
<?php if ($events === [] && $waiting === []): ?>
  <p class="empty">Rien ce jour-là.</p>
  <a class="btn" href="<?= e(page_url('event', ['d' => $ymd])) ?>">Ajouter un événement</a>
<?php else: ?>
  <?php foreach ($events as $event): ?>
    <?php $date = $ymd; $allUsers = $users; include __DIR__ . '/partials/event.php'; ?>
  <?php endforeach; ?>
<?php endif; ?>
