<?php declare(strict_types=1); ?>
<section class="sheet">
  <h1 class="sheet-title">Régénérer le lien</h1>
  <p class="lede">L’ancien abonnement iPhone cessera de fonctionner. Il faudra coller le nouveau lien dans Réglages.</p>
  <form method="post" action="<?= e(page_url('account')) ?>">
    <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
    <input type="hidden" name="action" value="regenerate">
    <button class="btn danger" type="submit">Régénérer le lien</button>
  </form>
  <p class="form-footer"><a class="btn secondary" href="<?= e(page_url('account')) ?>">Annuler</a></p>
</section>
