<?php
declare(strict_types=1);
/** @var array $values */
/** @var array $errors */
/** @var array $users */
/** @var ?array $existing */
/** @var string $backUrl */
$values = $values ?? [];
$people = array_map('intval', $values['people'] ?? []);
$actorId = (int) ($user['id'] ?? 0);
$existingPeople = $existing ? array_map(static fn (array $person): int => (int) $person['id'], $existing['people'] ?? []) : [];
$nameById = [];
foreach ($users as $person) {
    $nameById[(string) $person['id']] = (string) $person['first_name'];
}
$otherNames = [];
foreach ($users as $person) {
    $personId = (int) $person['id'];
    if (!in_array($personId, $people, true) || $personId === $actorId) {
        continue;
    }
    if ($existing && in_array($personId, $existingPeople, true)) {
        continue;
    }
    $otherNames[] = (string) $person['first_name'];
}
$notice = $otherNames === [] ? '' : 'Sera envoyé en demande à ' . implode(' et ', $otherNames);
?>
<a class="back" href="<?= e((string) $backUrl) ?>">‹ Retour</a>
<h1 class="sheet-title"><?= $existing ? 'Modifier l’événement' : 'Nouvel événement' ?></h1>
<?php if (!empty($errors)): ?>
  <div class="errors" role="alert">
    <?php foreach ($errors as $message): ?>
      <p><?= e((string) $message) ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<form id="event-form" method="post" action="<?= e(page_url('event', $existing ? ['id' => (int) $existing['id']] : [])) ?>" data-user-id="<?= e((string) $actorId) ?>" data-names="<?= e((string) json_encode($nameById, JSON_UNESCAPED_UNICODE)) ?>" data-existing-people="<?= e(implode(',', $existingPeople)) ?>">
  <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
  <input type="hidden" name="action" value="save">
  <?php if ($existing): ?>
    <input type="hidden" name="id" value="<?= e((string) $existing['id']) ?>">
  <?php endif; ?>
  <label class="field">
    <span class="label">Titre</span>
    <input type="text" name="title" required maxlength="200" value="<?= e((string) ($values['title'] ?? '')) ?>" autocomplete="off">
  </label>
  <label class="field">
    <span class="label">Date</span>
    <input type="date" name="event_date" required value="<?= e((string) ($values['event_date'] ?? '')) ?>">
  </label>
  <label class="check">
    <input type="checkbox" name="all_day" value="1"<?= checked(!empty($values['all_day'])) ?>>
    <span>Toute la journée</span>
  </label>
  <div id="times">
    <label class="field">
      <span class="label">Heure</span>
      <input type="time" name="start_time" value="<?= e((string) ($values['start_time'] ?? '')) ?>">
    </label>
  </div>
  <label class="field">
    <span class="label">Répétition</span>
    <select name="recurrence">
      <?php
        $recurrences = [
            'none' => 'Aucune',
            'daily' => 'Chaque jour',
            'weekly' => 'Chaque semaine',
            'monthly' => 'Chaque mois',
            'yearly' => 'Chaque année',
        ];
        $currentRec = (string) ($values['recurrence'] ?? 'none');
        foreach ($recurrences as $value => $label):
      ?>
        <option value="<?= e($value) ?>"<?= selected_attr($currentRec === $value) ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div id="until">
    <label class="field">
      <span class="label">Jusqu’au <span class="optional">facultatif</span></span>
      <input type="date" name="recurrence_end" value="<?= e((string) ($values['recurrence_end'] ?? '')) ?>">
    </label>
  </div>
  <label class="field">
    <span class="label">Rappel</span>
    <select name="reminder">
      <?php
        $reminders = [
            'none' => 'Aucun',
            '15min' => '15 minutes avant',
            '1h' => '1 heure avant',
            '1d' => '1 jour avant',
        ];
        $currentRem = (string) ($values['reminder'] ?? 'none');
        foreach ($reminders as $value => $label):
      ?>
        <option value="<?= e($value) ?>"<?= selected_attr($currentRem === $value) ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <p class="hint">Pour une journée entière, le rappel part de minuit.</p>
  <fieldset class="people">
    <legend>Pour qui</legend>
    <?php foreach ($users as $person): ?>
      <label class="person-check">
        <input type="checkbox" name="people[]" value="<?= e((string) $person['id']) ?>"<?= checked(in_array((int) $person['id'], $people, true)) ?>>
        <span class="dot <?= e(color_class((string) $person['color'])) ?>"></span>
        <span><?= e((string) $person['first_name']) ?></span>
      </label>
    <?php endforeach; ?>
  </fieldset>
  <p id="request-notice" class="hint"<?= $notice === '' ? ' hidden' : '' ?>><?= e($notice) ?></p>
  <label class="field">
    <span class="label">Lieu</span>
    <input type="text" name="place" maxlength="200" value="<?= e((string) ($values['place'] ?? '')) ?>">
  </label>
  <label class="field">
    <span class="label">Note</span>
    <textarea name="note" maxlength="5000" rows="3"><?= e((string) ($values['note'] ?? '')) ?></textarea>
  </label>
  <button class="btn" id="event-submit" type="submit"><?= e($notice === '' ? 'Enregistrer' : 'Envoyer la demande') ?></button>
</form>
<?php if ($existing): ?>
  <p class="form-footer"><a class="textlink" href="<?= e(page_url('event', ['id' => (int) $existing['id'], 'supprimer' => '1'])) ?>">Supprimer cet événement</a></p>
<?php endif; ?>
