<?php
declare(strict_types=1);
/** @var array $values */
/** @var array $errors */
$values = array_merge(install_defaults(), $values ?? []);
?>
<section class="sheet">
  <div class="mark"><?= icon('logo') ?></div>
  <h1 class="sheet-title">Installation</h1>
  <p class="lede">Un seul passage. Cette page crée la base et les deux comptes, puis se verrouille.</p>
  <?php if (!empty($errors)): ?>
    <div class="errors" role="alert">
      <?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" action="installation.php" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
    <fieldset>
      <legend>Base de données</legend>
      <label class="check">
        <input type="radio" name="driver" value="mysql"<?= checked($values['driver'] === 'mysql') ?>>
        <span>MySQL ou MariaDB (OVH)</span>
      </label>
      <label class="check">
        <input type="radio" name="driver" value="sqlite"<?= checked($values['driver'] === 'sqlite') ?>>
        <span>SQLite, essai sur cet ordinateur</span>
      </label>
      <p class="hint">Sur OVH, choisissez MySQL. SQLite crée le fichier storage/agenda.sqlite et ne convient pas à l’hébergement.</p>
      <div id="mysql-fields">
        <label class="field">
          <span class="label">Hôte</span>
          <input type="text" name="db_host" maxlength="255" value="<?= e((string) $values['db_host']) ?>" placeholder="xxxxx.mysql.db" autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Port</span>
          <input type="text" name="db_port" inputmode="numeric" value="<?= e((string) $values['db_port']) ?>" autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Nom de la base</span>
          <input type="text" name="db_name" maxlength="64" value="<?= e((string) $values['db_name']) ?>" autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Utilisateur</span>
          <input type="text" name="db_user" maxlength="64" value="<?= e((string) $values['db_user']) ?>" autocomplete="off">
        </label>
        <label class="field">
          <span class="label">Mot de passe de la base</span>
          <input type="password" name="db_pass" autocomplete="new-password">
        </label>
      </div>
    </fieldset>
    <?php
      $slots = [
          ['prefix' => 'p1_', 'legend' => 'Hamit'],
          ['prefix' => 'p2_', 'legend' => 'Jamila'],
      ];
      foreach ($slots as $slot):
          $prefix = $slot['prefix'];
    ?>
    <fieldset>
      <legend><?= e($slot['legend']) ?></legend>
      <label class="field">
        <span class="label">Prénom</span>
        <input type="text" name="<?= e($prefix) ?>first_name" required maxlength="80" value="<?= e((string) ($values[$prefix . 'first_name'] ?? '')) ?>" autocomplete="off">
      </label>
      <label class="field">
        <span class="label">Code</span>
        <input type="password" name="<?= e($prefix) ?>code" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
      </label>
      <label class="field">
        <span class="label">Confirmation du code</span>
        <input type="password" name="<?= e($prefix) ?>code_confirm" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
      </label>
      <p class="hint">4 à 8 chiffres. Choisissez-le ici : il n’est pas écrit dans l’application.</p>
      <div class="field">
        <span class="label">Couleur</span>
        <?php $name = $prefix . 'color'; $selected = (string) ($values[$prefix . 'color'] ?? '#2f5d8c'); include __DIR__ . '/partials/swatches.php'; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
    <button class="btn" type="submit">Installer</button>
  </form>
</section>
