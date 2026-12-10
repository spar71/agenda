<?php
declare(strict_types=1);
/** @var array $requests */
/** @var ?string $error */
?>
<?php if (!empty($error)): ?>
  <p class="flash err" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<?php if ($requests === []): ?>
  <p class="empty">Aucune demande.</p>
<?php endif; ?>
<?php foreach ($requests as $request): ?>
  <?php
    $names = array_map(static fn (array $person): string => (string) $person['first_name'], $request['people']);
    $when = appointment_when($request);
    $open = in_array($request['status'], ['pending', 'proposed'], true);
  ?>
  <article class="card request is-<?= e((string) $request['status']) ?>">
    <p class="request-status"><?= e($request['status'] === 'pending' ? 'En attente' : ($request['status'] === 'accepted' ? 'Acceptée' : ($request['status'] === 'refused' ? 'Refusée' : 'Créneau proposé'))) ?></p>
    <h2><?= e((string) $request['requester_name']) ?></h2>
    <p><?= e((string) $request['motif']) ?></p>
    <p class="meta"><?= e($when) ?> · <?= e(implode(', ', $names)) ?></p>
    <p class="meta"><?= e((string) $request['phone']) ?><?php if (!empty($request['email'])): ?> · <?= e((string) $request['email']) ?><?php endif; ?></p>
    <?php if (($request['alternative_text'] ?? '') !== ''): ?>
      <p><?= e((string) $request['alternative_text']) ?></p>
    <?php endif; ?>
    <?php if (($request['response_note'] ?? '') !== ''): ?>
      <p class="hint"><?= e((string) $request['response_note']) ?></p>
    <?php endif; ?>
    <?php if ($open): ?>
      <form method="post" action="<?= e(page_url('demandes')) ?>">
        <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
        <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
        <input type="hidden" name="action" value="accept">
        <?php if (empty($request['slot_at']) && empty($request['proposed_at'])): ?>
          <label class="field"><span class="label">Jour</span><input type="date" name="event_date" required></label>
          <label class="field"><span class="label">Heure</span><input type="time" name="start_time" required></label>
        <?php endif; ?>
        <button class="btn" type="submit">Accepter</button>
      </form>
      <details>
        <summary>Refuser</summary>
        <form method="post" action="<?= e(page_url('demandes')) ?>">
          <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
          <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
          <input type="hidden" name="action" value="refuse">
          <label class="field"><span class="label">Message <span class="optional">facultatif</span></span><textarea name="message" rows="2"></textarea></label>
          <button class="btn secondary" type="submit">Refuser</button>
        </form>
      </details>
      <?php if ($request['status'] === 'pending'): ?>
        <details>
          <summary>Proposer un autre créneau</summary>
          <form method="post" action="<?= e(page_url('demandes')) ?>">
            <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
            <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
            <input type="hidden" name="action" value="propose">
            <label class="field"><span class="label">Jour</span><input type="date" name="event_date"></label>
            <label class="field"><span class="label">Heure</span><input type="time" name="start_time"></label>
            <label class="field"><span class="label">Message</span><textarea name="message" rows="2"></textarea></label>
            <button class="btn secondary" type="submit">Envoyer la proposition</button>
          </form>
        </details>
      <?php endif; ?>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
