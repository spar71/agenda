<?php
declare(strict_types=1);
/** @var array $people */
?>
<section class="login">
  <div class="mark"><?= icon('logo') ?></div>
  <h1><?= e(APP_BRAND) ?></h1>
  <p class="lede">Qui est là ?</p>
  <?php if (!empty($error)): ?>
    <p class="flash err" role="alert"><?= e((string) $error) ?></p>
  <?php endif; ?>
  <div class="people-pick">
    <?php foreach ($people as $person): ?>
      <a class="person-btn <?= e(color_class((string) $person['color'])) ?>" href="<?= e(page_url('login', ['personne' => (int) $person['id']])) ?>">
        <span class="blob" aria-hidden="true"><?= e(initial((string) $person['first_name'])) ?></span>
        <span><?= e((string) $person['first_name']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</section>
