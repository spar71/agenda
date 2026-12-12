<?php
declare(strict_types=1);
/** @var array $accountUser */
/** @var array $people */
/** @var array $errors */
/** @var ?string $errorForm */
/** @var string $suggestedColor */
/** @var array $old */
$me = $accountUser;
$webcal = ical_webcal_url($me);
$https = ical_https_url($me);
$profileName = ($errorForm === 'profile' && ($old['first_name'] ?? '') !== '') ? (string) $old['first_name'] : (string) $me['first_name'];
$profileColor = ($errorForm === 'profile' && color_valid((string) ($old['color'] ?? ''))) ? (string) $old['color'] : (string) $me['color'];
$personName = $errorForm === 'person' ? (string) ($old['first_name'] ?? '') : '';
$personColor = ($errorForm === 'person' && color_valid((string) ($old['color'] ?? ''))) ? (string) $old['color'] : $suggestedColor;
?>
<section class="card" id="abonnement">
  <h2>Abonnement iPhone</h2>
  <p class="help">Le lien est privé. Il contient tout l’agenda, les répétitions et les rappels, à l’heure de Bruxelles.</p>
  <ol class="steps">
    <li>Ouvrez <strong>Réglages</strong></li>
    <li>Touchez <strong>Calendrier</strong></li>
    <li>Touchez <strong>Comptes</strong></li>
    <li>Touchez <strong>Ajouter un calendrier avec abonnement</strong></li>
    <li>Collez le lien, puis validez</li>
  </ol>
  <label class="sr" for="webcal-url">Lien d’abonnement</label>
  <textarea id="webcal-url" class="urlbox" readonly rows="3"><?= e($webcal) ?></textarea>
  <button class="btn" type="button" id="copy-webcal" data-url="<?= e($webcal) ?>">Copier le lien</button>
  <p class="hint">Adresse web du même calendrier, si le lien webcal ne convient pas : <span class="break"><?= e($https) ?></span></p>
  <p class="form-footer"><a class="textlink" href="<?= e(page_url('account', ['confirmer' => 'lien'])) ?>">Régénérer le lien</a></p>
</section>

<section class="card">
  <h2>Sur l’écran d’accueil</h2>
  <p class="help">Dans Safari, touchez Partager, puis Sur l’écran d’accueil. L’agenda s’ouvre comme une application.</p>
</section>

<section class="card">
  <h2>Personnes</h2>
  <ul class="people-list">
    <?php foreach ($people as $person): ?>
      <li class="person">
        <span class="dot <?= e(color_class((string) $person['color'])) ?>"></span>
        <span>
          <strong><?= e((string) $person['first_name']) ?></strong>
        </span>
      </li>
      <?php if ((int) $person['id'] !== (int) $me['id']): ?>
        <li>
          <details<?= $errorForm === 'reset-' . (int) $person['id'] ? ' open' : '' ?>>
            <summary>Nouveau code pour <?= e((string) $person['first_name']) ?></summary>
            <?php if ($errorForm === 'reset-' . (int) $person['id'] && $errors): ?>
              <div class="errors" role="alert"><?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?></div>
            <?php endif; ?>
            <form method="post" action="<?= e(page_url('account')) ?>">
              <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
              <input type="hidden" name="action" value="reset_code">
              <input type="hidden" name="user_id" value="<?= e((string) $person['id']) ?>">
              <label class="field">
                <span class="label">Code</span>
                <input type="password" name="code" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
              </label>
              <label class="field">
                <span class="label">Confirmation</span>
                <input type="password" name="code_confirm" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
              </label>
              <button class="btn secondary" type="submit">Enregistrer</button>
            </form>
          </details>
        </li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ul>
  <?php if (count($people) < MAX_USERS): ?>
    <details<?= $errorForm === 'person' ? ' open' : '' ?>>
      <summary>Ajouter une personne</summary>
      <?php if ($errorForm === 'person' && $errors): ?>
        <div class="errors" role="alert"><?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post" action="<?= e(page_url('account')) ?>">
        <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
        <input type="hidden" name="action" value="person">
        <label class="field">
          <span class="label">Prénom</span>
          <input type="text" name="first_name" required maxlength="80" value="<?= e($personName) ?>" autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Code</span>
          <input type="password" name="code" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Confirmation</span>
          <input type="password" name="code_confirm" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
        </label>
        <p class="hint">4 à 8 chiffres. Communiquez-lui ce code.</p>
        <div class="field">
          <span class="label">Couleur</span>
          <?php $name = 'color'; $selected = $personColor; include __DIR__ . '/partials/swatches.php'; ?>
        </div>
        <button class="btn" type="submit">Ajouter une personne</button>
      </form>
    </details>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Votre profil</h2>
  <?php if ($errorForm === 'profile' && $errors): ?>
    <div class="errors" role="alert"><?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?></div>
  <?php endif; ?>
  <form method="post" action="<?= e(page_url('account')) ?>">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
    <input type="hidden" name="action" value="profile">
    <label class="field">
      <span class="label">Prénom</span>
      <input type="text" name="first_name" required maxlength="80" value="<?= e($profileName) ?>">
    </label>
    <label class="field">
      <span class="label">E-mail <span class="optional">pour les demandes</span></span>
      <input type="email" name="email" maxlength="190" value="<?= e($errorForm === 'profile' ? (string) ($old['email'] ?? '') : (string) ($me['email'] ?? '')) ?>" inputmode="email" autocomplete="email">
    </label>
    <div class="field">
      <span class="label">Couleur</span>
      <?php $name = 'color'; $selected = $profileColor; include __DIR__ . '/partials/swatches.php'; ?>
    </div>
    <button class="btn secondary" type="submit">Enregistrer</button>
  </form>
</section>

<p class="form-footer"><a class="btn secondary" href="<?= e(page_url('externe')) ?>">Rendez-vous externes</a></p>
<p class="form-footer"><a class="btn secondary" href="<?= e(page_url('code')) ?>">Changer mon code</a></p>

<form method="post" action="index.php?page=logout">
  <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
  <button class="btn secondary" type="submit">Déconnexion</button>
</form>
<p class="foot"><?= e(APP_BRAND) ?> · <?= e(AGENDA_VERSION) ?> · heure de Bruxelles</p>
