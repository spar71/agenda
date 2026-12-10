<?php
declare(strict_types=1);
/** @var array $person */
?>
<section class="login">
  <a class="back" href="<?= e(page_url('login')) ?>">‹ Retour</a>
  <h1 class="sheet-title"><?= e((string) $person['first_name']) ?></h1>
  <p class="lede">Entrez votre code.</p>
  <?php if (!empty($error)): ?>
    <p class="flash err" role="alert"><?= e((string) $error) ?></p>
  <?php endif; ?>
  <form id="code-form" method="post" action="<?= e(page_url('login', ['personne' => (int) $person['id']])) ?>" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
    <input type="hidden" name="user_id" value="<?= e((string) $person['id']) ?>">
    <label class="sr" for="code-value">Code</label>
    <input id="code-value" class="code-entry" name="code" inputmode="numeric" autocomplete="off" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required>
    <label class="check remember">
      <input type="checkbox" name="remember" value="1" checked>
      <span>Rester connecté sur cet iPhone</span>
    </label>
    <div class="keypad" id="keypad">
      <?php foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit): ?>
        <button type="button" data-digit="<?= e($digit) ?>"><?= e($digit) ?></button>
      <?php endforeach; ?>
      <button type="button" data-key="clear" aria-label="Effacer">⌫</button>
      <button type="button" data-digit="0">0</button>
      <button class="key-go" type="submit">Entrer</button>
    </div>
  </form>
</section>
