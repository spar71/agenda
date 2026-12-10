<?php
declare(strict_types=1);
/** @var array $request */
?>
<a class="event is-pending" href="<?= e(page_url('demandes')) ?>">
  <span class="what">En attente · <?= e((string) $request['requester_name']) ?></span>
  <span class="meta"><?= e((string) $request['motif']) ?></span>
</a>
