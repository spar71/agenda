<?php declare(strict_types=1); /** @var array $errors */ ?>
<section class="sheet">
  <a class="back" href="<?= e(page_url('account')) ?>">‹ Compte</a>
  <h1 class="sheet-title">Changer mon code</h1>
  <p class="lede">4 à 8 chiffres. Vous restez connecté ensuite.</p>
  <?php if ($errors !== []): ?>
    <div class="errors" role="alert"><?php foreach ($errors as $message): ?><p><?= e((string) $message) ?></p><?php endforeach; ?></div>
  <?php endif; ?>
  <form method="post" action="<?= e(page_url('code')) ?>" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
    <label class="field">
      <span class="label">Code actuel</span>
      <input type="password" name="current_code" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
    </label>
    <label class="field">
      <span class="label">Nouveau code</span>
      <input type="password" name="code" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
    </label>
    <label class="field">
      <span class="label">Confirmation</span>
      <input type="password" name="code_confirm" inputmode="numeric" pattern="[0-9]{4,8}" minlength="4" maxlength="8" required autocomplete="off">
    </label>
    <button class="btn" type="submit">Enregistrer</button>
  </form>
</section>
