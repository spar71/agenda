<?php
declare(strict_types=1);
/** @var array $items */
/** @var array $users */
?>
<?php if ($items === []): ?>
  <p class="empty">Rien à venir. Ajoutez un événement avec le bouton +.</p>
<?php else: ?>
  <?php foreach ($items as $ymd => $events): ?>
    <?php $day = parse_date((string) $ymd); ?>
    <section class="daygroup">
      <h2><a href="<?= e(page_url('day', ['d' => (string) $ymd])) ?>"><?= e($day ? ucfirst_fr(format_jour_complet($day)) : (string) $ymd) ?></a></h2>
      <?php foreach (($pendingByDate[$ymd] ?? []) as $request): ?>
        <?php include __DIR__ . '/partials/pending.php'; ?>
      <?php endforeach; ?>
      <?php foreach ($events as $event): ?>
        <?php $date = (string) $ymd; $allUsers = $users; include __DIR__ . '/partials/event.php'; ?>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
<?php endif; ?>
