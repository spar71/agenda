<?php
declare(strict_types=1);
/** @var array $settings */
/** @var array $people */
/** @var array $slots */
/** @var array $values */
/** @var ?string $error */
/** @var bool $done */
$grouped = [];
$defaultPeople = array_map('intval', $values['people'] ?? []);
foreach ($slots as $row) {
    $slot = is_array($row) ? (string) $row['slot'] : (string) $row;
    $free = is_array($row) ? array_map('intval', $row['free'] ?? []) : $defaultPeople;
    $visible = $defaultPeople === [] || array_diff($defaultPeople, $free) === [];
    $grouped[substr($slot, 0, 10)][] = ['slot' => $slot, 'free' => $free, 'visible' => $visible];
}
?>
<section class="sheet public">
  <div class="mark"><?= icon('logo') ?></div>
  <h1 class="sheet-title"><?= e(APP_PUBLIC_TITLE) ?></h1>
  <p class="lede">Choisissez un créneau disponible. Les horaires déjà pris ne sont pas proposés.</p>
  <?php if ($done): ?>
    <p class="flash ok" role="status">Votre demande a été transmise. Si vous avez indiqué un e-mail, la réponse y sera envoyée.</p>
  <?php elseif ((int) $settings['enabled'] !== 1 || $people === []): ?>
    <p class="empty">Les prises de rendez-vous sont momentanément suspendues.</p>
  <?php else: ?>
    <?php if (!empty($error)): ?>
      <p class="flash err" role="alert"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="<?= e(public_booking_path()) ?>" autocomplete="on">
      <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
      <input type="hidden" name="form_started" value="<?= e((string) $started) ?>">
      <label class="hp">Société<input type="text" name="societe" tabindex="-1" autocomplete="off" value=""></label>
      <label class="field">
        <span class="label">Nom</span>
        <input type="text" name="name" required maxlength="80" value="<?= e((string) ($values['name'] ?? '')) ?>" autocomplete="name">
      </label>
      <label class="field">
        <span class="label">Téléphone</span>
        <input type="tel" name="phone" required maxlength="40" value="<?= e((string) ($values['phone'] ?? '')) ?>" autocomplete="tel">
      </label>
      <label class="field">
        <span class="label">E-mail <span class="optional">pour la réponse</span></span>
        <input type="email" name="email" maxlength="190" value="<?= e((string) ($values['email'] ?? '')) ?>" autocomplete="email" inputmode="email">
      </label>
      <fieldset class="people">
        <legend>Avec qui</legend>
        <?php foreach ($people as $person): ?>
          <label class="person-check">
            <input type="checkbox" name="people[]" value="<?= e((string) $person['id']) ?>"<?= checked(in_array((int) $person['id'], array_map('intval', $values['people'] ?? []), true)) ?>>
            <span class="dot <?= e(color_class((string) $person['color'])) ?>"></span>
            <span><?= e((string) $person['first_name']) ?></span>
          </label>
        <?php endforeach; ?>
        <?php if (count($people) > 1): ?>
          <p class="hint">Sélectionnez les interlocuteurs concernés.</p>
        <?php endif; ?>
      </fieldset>
      <label class="field">
        <span class="label">Motif</span>
        <input type="text" name="motif" required maxlength="200" value="<?= e((string) ($values['motif'] ?? '')) ?>">
      </label>
      <h2 class="slot-title">Créneaux libres</h2>
      <p class="hint">Au plus tôt dans <?= e((string) (int) $settings['notice_days']) ?> jours, entre <?= e((string) $settings['day_start']) ?> et <?= e((string) $settings['day_end']) ?>.</p>
      <?php if ($grouped === []): ?>
        <p class="empty">Aucun créneau libre dans cette période.</p>
      <?php else: ?>
        <?php $first = true; foreach ($grouped as $ymd => $daySlots): ?>
          <?php $day = parse_date($ymd); ?>
          <details class="slot-day"<?= $first ? ' open' : '' ?>>
            <summary><?= e($day ? ucfirst_fr(format_jour_complet($day)) : $ymd) ?></summary>
            <div class="slot-grid">
              <?php foreach ($daySlots as $row): ?>
                <label class="slot" data-free="<?= e(implode(',', $row['free'])) ?>"<?= empty($row['visible']) ? ' hidden' : '' ?>>
                  <input type="radio" name="slot" value="<?= e($row['slot']) ?>"<?= checked(($values['slot'] ?? '') === $row['slot']) ?>>
                  <span><?= e(substr($row['slot'], 11, 5)) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </details>
          <?php $first = false; ?>
        <?php endforeach; ?>
      <?php endif; ?>
      <label class="check">
        <input type="checkbox" name="no_slot" value="1" id="no-slot">
        <span>Aucun créneau ne convient</span>
      </label>
      <label class="field" id="alternative-field">
        <span class="label">Autre proposition <span class="optional">facultatif</span></span>
        <textarea name="alternative" maxlength="1000" rows="3"><?= e((string) ($values['alternative'] ?? '')) ?></textarea>
      </label>
      <button class="btn" type="submit">Envoyer la demande</button>
    </form>
  <?php endif; ?>
</section>
