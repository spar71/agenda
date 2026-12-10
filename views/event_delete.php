<?php declare(strict_types=1); /** @var array $event */ /** @var string $backUrl */ ?>
<a class="back" href="<?= e($backUrl) ?>">‹ Retour</a>
<h1 class="sheet-title">Supprimer</h1>
<p class="lede">Supprimer « <?= e((string) $event['title']) ?> » ? La répétition entière sera supprimée.</p>
<form method="post" action="<?= e(page_url('event', ['id' => (int) $event['id']])) ?>">
  <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
  <input type="hidden" name="action" value="delete">
  <input type="hidden" name="id" value="<?= e((string) $event['id']) ?>">
  <button class="btn danger" type="submit">Supprimer</button>
</form>
<p class="form-footer"><a class="btn secondary" href="<?= e($backUrl) ?>">Annuler</a></p>
