<?php
declare(strict_types=1);
/** @var array $requests */
/** @var ?string $error */
$viewerId = (int) ($user['id'] ?? 0);
?>
<?php if (!empty($error)): ?>
  <p class="flash err" role="alert"><?= e($error) ?></p>
<?php endif; ?>
<?php if ($requests === []): ?>
  <p class="empty">Aucune demande.</p>
<?php endif; ?>
<?php foreach ($requests as $request): ?>
  <?php
    $internal = request_is_internal($request);
    $open = in_array($request['status'], ['pending', 'proposed'], true);
    $canRespond = request_can_respond($request, $viewerId);
    $canCancel = request_can_cancel($request, $viewerId);
    $when = appointment_when($request);
    if ($open && $internal && $canRespond) {
        $statusLabel = 'À vous de répondre';
    } elseif ($open && $internal) {
        $statusLabel = 'En attente de ' . request_awaiting_name($request);
    } elseif ($request['status'] === 'accepted') {
        $statusLabel = 'Acceptée';
    } elseif ($request['status'] === 'refused') {
        $statusLabel = 'Refusée';
    } elseif ($request['status'] === 'cancelled') {
        $statusLabel = 'Annulée';
    } elseif ($request['status'] === 'proposed') {
        $statusLabel = 'Créneau proposé';
    } else {
        $statusLabel = 'En attente';
    }
  ?>
  <article class="card request is-<?= e((string) $request['status']) ?>">
    <p class="request-tags">
      <span class="request-tag"><?= e($internal ? 'Demande de ' . (string) $request['requester_name'] : 'Externe') ?></span>
      <span class="request-tag"><?= e(request_audience_label($request)) ?></span>
    </p>
    <p class="request-status"><?= e($statusLabel) ?></p>
    <h2><?= e($internal ? (string) $request['motif'] : (string) $request['requester_name']) ?></h2>
    <?php if (!$internal): ?>
      <p><?= e((string) $request['motif']) ?></p>
    <?php endif; ?>
    <p class="meta"><?= e($when) ?></p>
    <?php if (!$internal): ?>
      <p class="meta"><?= e((string) $request['phone']) ?><?php if (!empty($request['email'])): ?> · <?= e((string) $request['email']) ?><?php endif; ?></p>
    <?php endif; ?>
    <?php if (($request['place'] ?? '') !== '' && $internal): ?>
      <p class="meta"><?= e((string) $request['place']) ?></p>
    <?php endif; ?>
    <?php if (($request['note'] ?? '') !== '' && $internal): ?>
      <p><?= e((string) $request['note']) ?></p>
    <?php endif; ?>
    <?php if (!$internal && ($request['alternative_text'] ?? '') !== ''): ?>
      <p><?= e((string) $request['alternative_text']) ?></p>
    <?php endif; ?>
    <?php if (($request['response_note'] ?? '') !== ''): ?>
      <p class="hint"><?= e((string) $request['response_note']) ?></p>
    <?php endif; ?>
    <?php if ($canRespond): ?>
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
      <?php if ($internal || $request['status'] === 'pending'): ?>
        <details>
          <summary>Proposer un autre créneau</summary>
          <form method="post" action="<?= e(page_url('demandes')) ?>">
            <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
            <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
            <input type="hidden" name="action" value="propose">
            <label class="field"><span class="label">Jour</span><input type="date" name="event_date" required></label>
            <label class="field"><span class="label">Heure</span><input type="time" name="start_time" required></label>
            <label class="field"><span class="label">Message</span><textarea name="message" rows="2"></textarea></label>
            <button class="btn secondary" type="submit">Envoyer la proposition</button>
          </form>
        </details>
      <?php endif; ?>
    <?php elseif ($canCancel): ?>
      <form method="post" action="<?= e(page_url('demandes')) ?>">
        <input type="hidden" name="csrf" value="<?= e((string) $csrf) ?>">
        <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
        <input type="hidden" name="action" value="cancel">
        <button class="btn secondary" type="submit">Annuler la demande</button>
      </form>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
