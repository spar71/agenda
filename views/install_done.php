<?php declare(strict_types=1); /** @var array $names */ ?>
<section class="sheet">
  <div class="mark"><?= icon('logo') ?></div>
  <h1 class="sheet-title">C’est prêt</h1>
  <p class="lede">Les comptes de <?= e((string) ($names[0] ?? '')) ?> et <?= e((string) ($names[1] ?? '')) ?> sont créés.</p>
  <ol class="steps">
    <li>Supprimez le fichier <strong>installation.php</strong> du serveur, par FTP.</li>
    <li>Connectez-vous avec le code choisi. L’iPhone reste connecté environ 90 jours.</li>
    <li>Ajoutez la page à l’écran d’accueil et abonnez le calendrier.</li>
  </ol>
  <a class="btn" href="index.php?page=login">Aller à la connexion</a>
</section>
