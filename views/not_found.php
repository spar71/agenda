<?php declare(strict_types=1); ?>
<section class="sheet narrow">
  <h1>Page introuvable</h1>
  <p class="lede"><?= e((string) ($message ?? 'Cette page n’existe pas.')) ?></p>
  <a class="btn" href="<?= e(page_url('month')) ?>">Retour à l’agenda</a>
</section>
