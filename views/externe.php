<?php
declare(strict_types=1);
/** @var array $settings */
/** @var array $users */
/** @var array $selected */
/** @var array $errors */
/** @var string $publicUrl */
$open = booking_open_days($settings);
$dayNames = [1 => 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
?>
<a class="back" href="<?= e(page_url('account')) ?>">‹ Compte</a>
<?php if ($errors !== []): ?>
  <div class="errors" role="alert"><?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?></div>
<?php endif; ?>
<section class="card">
  <h2>Lien à partager</h2>
  <p class="help">La page publique n’affiche que les créneaux libres. Le détail de l’agenda reste privé.</p>
  <textarea id="public-url" class="urlbox" readonly rows="2"><?= e($publicUrl) ?></textarea>
  <button class="btn" type="button" id="copy-public" data-url="<?= e($publicUrl) ?>">Copier le lien</button>
  <div id="qr" class="qr" data-url="<?= e($publicUrl) ?>"></div>
</section>
<form method="post" action="<?= e(page_url('externe')) ?>">
  <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
  <section class="card">
    <h2>Rendez-vous externes</h2>
    <label class="check">
      <input type="checkbox" name="enabled" value="1"<?= checked((int) $settings['enabled'] === 1) ?>>
      <span>Page publique ouverte</span>
    </label>
    <fieldset class="people">
      <legend>Jours</legend>
      <?php foreach ($dayNames as $n => $label): ?>
        <label class="person-check">
          <input type="checkbox" name="open_days[]" value="<?= e((string) $n) ?>"<?= checked(in_array($n, $open, true)) ?>>
          <span><?= e($label) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div class="time-row">
      <label class="field">
        <span class="label">De</span>
        <input type="time" name="day_start" required value="<?= e((string) $settings['day_start']) ?>">
      </label>
      <label class="field">
        <span class="label">À</span>
        <input type="time" name="day_end" required value="<?= e((string) $settings['day_end']) ?>">
      </label>
    </div>
    <label class="field">
      <span class="label">Durée d’un créneau</span>
      <select name="slot_minutes">
        <?php foreach ([15, 30, 45, 60] as $minutes): ?>
          <option value="<?= e((string) $minutes) ?>"<?= selected_attr((int) $settings['slot_minutes'] === $minutes) ?>><?= e((string) $minutes) ?> minutes</option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="field">
      <span class="label">Préavis minimum (jours)</span>
      <input type="number" name="notice_days" min="0" max="90" required value="<?= e((string) (int) $settings['notice_days']) ?>">
    </label>
    <p class="hint">Un créneau plus tôt que ce délai est refusé, même si quelqu’un modifie la page.</p>
    <label class="field">
      <span class="label">Fenêtre (jours à l’avance)</span>
      <input type="number" name="horizon_days" min="1" max="180" required value="<?= e((string) (int) $settings['horizon_days']) ?>">
    </label>
    <label class="field">
      <span class="label">Heures bloquées par un rendez-vous interne</span>
      <input type="number" name="block_hours" min="1" max="8" required value="<?= e((string) max(1, (int) round(((int) ($settings['block_minutes'] ?? 120)) / 60))) ?>">
    </label>
    <p class="hint">Un rendez-vous à 11 h empêche une demande jusqu’à 13 h. Une demande acceptée ne bloque que la durée du créneau. Une journée entière bloque toute la journée.</p>
    <label class="field">
      <span class="label">E-mail d’expédition</span>
      <input type="email" name="mail_from" required maxlength="190" value="<?= e((string) $settings['mail_from']) ?>">
    </label>
    <p class="hint">L’expéditeur affiché est JDKH &amp; Co. Les adresses agenda@go-shop.be et agenda@jdkh-co.be suivent le domaine du site. Une autre adresse est utilisée telle quelle. Sur ce site : <?= e(mail_from_address()) ?>.</p>
    <fieldset class="people">
      <legend>Personnes proposées</legend>
      <?php foreach ($users as $person): ?>
        <label class="person-check">
          <input type="checkbox" name="people[]" value="<?= e((string) $person['id']) ?>"<?= checked(in_array((int) $person['id'], array_map('intval', $selected), true)) ?>>
          <span class="dot <?= e(color_class((string) $person['color'])) ?>"></span>
          <span><?= e((string) $person['first_name']) ?></span>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <button class="btn" type="submit">Enregistrer</button>
  </section>
</form>
