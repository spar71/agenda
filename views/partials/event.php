<?php
declare(strict_types=1);
/** @var array $event */
/** @var string $date */
/** @var array $allUsers */
$allDay = (int) $event['all_day'] === 1;
$headline = event_headline($event);
$bits = [];
if (($event['place'] ?? '') !== '') {
    $bits[] = (string) $event['place'];
}
$bits[] = (string) $event['creator_name'];
$rec = recurrence_label((string) $event['recurrence']);
if ($rec !== '') {
    $bits[] = $rec;
}
$rem = reminder_label((string) $event['reminder']);
if ($rem !== '') {
    $bits[] = $rem;
}
$allIds = array_map(static fn (array $person): int => (int) $person['id'], $allUsers ?? []);
$forIds = array_map(static fn (array $person): int => (int) $person['id'], $event['people'] ?? []);
if (count($allIds) > 1 && $forIds !== [] && count($forIds) < count($allIds)) {
    $names = array_map(static fn (array $person): string => (string) $person['first_name'], $event['people']);
    $bits[] = 'pour ' . implode(' et ', $names);
}
$href = page_url('event', ['id' => (int) $event['id'], 'd' => $date]);
?>
<a class="event <?= e(color_class((string) $event['creator_color'])) ?>" href="<?= e($href) ?>">
  <?php if ($allDay): ?><span class="when">Journée</span><?php endif; ?>
  <span class="what"><?= e($headline) ?></span>
  <span class="meta"><?= e(implode(' · ', $bits)) ?></span>
</a>
