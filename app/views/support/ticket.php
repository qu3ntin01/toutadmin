<?php
$csrf = \App\Core\Csrf::field(); $fullName = static fn (array $p, string $prefix = ''): string => trim(($p[$prefix . 'first_name'] ?? '') . ' ' . ($p[$prefix . 'last_name'] ?? '')); ?>
<div class="card">
  <div class="org-head">
    <div>
      <span class="org-name"><?= e($ticket['subject']) ?></span>
      <span class="cell-sub">
        <?= e($ticket['category']) ?> · <?= e($ticket['origin']) ?> · <?= e($fullName($ticket, 'requester_')) ?>
        <?php if (!empty($ticket['partner_name'])): ?> · <?= e($ticket['partner_name']) ?><?php endif; ?>
      </span>
    </div>
    <div>
      <span class="status <?= in_array($ticket['status'], ['Résolu', 'Clos'], true) ? 'status-on' : 'status-warning' ?>">
        <?= e(st($ticket['status'])) ?>
      </span>
      <?php if ($overdue): ?><span class="tag tag-off"><?= e(t('sup.overdue')) ?></span><?php endif; ?>
    </div>
  </div>
  <p><?= nl2br(e((string) $ticket['body'])) ?></p>
  <p class="cell-sub">
    <?= e(t('tkt.responseDeadline')) ?> : <?= e(\App\Core\Dates::moment((string) $ticket['due_at'])) ?>
    <?php if (!empty($ticket['first_reply_at'])): ?>
      · <?= e(t('tkt.firstReply')) ?> : <?= e(\App\Core\Dates::moment((string) $ticket['first_reply_at'])) ?>
    <?php endif; ?>
  </p>
</div>

<?php if ($fusionVers !== null): ?>
  <div class="card">
    <p><?= e(t('tkfus.closed', ['ref' => $fusionVers['reference']])) ?>
      <?php if ($fusionVers['lisible']): ?><a href="/support/tickets/<?= (int) $fusionVers['id'] ?>"><?= e($fusionVers['reference']) ?></a><?php endif; ?>
    </p>
  </div>
<?php endif; ?>

<?php if ($peutNoter): ?>
  <div class="card">
    <h2><?= e(t('tksat.title')) ?></h2>
    <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/satisfaction" class="form-grid">
      <?= $csrf ?>
      <label class="span-2"><span><?= e(t('tksat.score')) ?></span>
        <select name="score" required>
          <option value="">—</option>
          <?php foreach ([5, 4, 3, 2, 1] as $n): ?><option value="<?= $n ?>"><?= $n ?> / 5</option><?php endforeach; ?>
        </select>
      </label>
      <label class="span-2"><span><?= e(t('tksat.comment')) ?></span><textarea name="comment" rows="3" maxlength="1000"></textarea></label>
      <button type="submit" class="btn btn-primary"><?= e(t('messages.send')) ?></button>
    </form>
  </div>
<?php elseif (!empty($ticket['satisfaction_score'])): ?>
  <div class="card">
    <h2><?= e(t('tksat.title')) ?></h2>
    <p><span class="tag"><?= (int) $ticket['satisfaction_score'] ?> / 5</span></p>
    <?php if ((string) $ticket['satisfaction_comment'] !== ''): ?><p><?= nl2br(e((string) $ticket['satisfaction_comment'])) ?></p><?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <h2><?= e(t('tkt.tabExchange')) ?></h2>
  <?php if ($messageList === []): ?>
    <div class="empty-state"><?= e(t('tkt.noReply')) ?></div>
  <?php endif; ?>
  <?php foreach ($messageList as $message): ?>
    <article class="sub-card<?= (int) $message['internal'] === 1 ? ' is-internal' : '' ?>">
      <p class="cell-sub">
        <?= e($fullName($message)) ?> · <?= e(\App\Core\Dates::moment((string) $message['created_at'])) ?>
        <?php if ((int) $message['internal'] === 1): ?><span class="tag"><?= e(t('tkt.internalNote')) ?></span><?php endif; ?>
      </p>
      <p><?= nl2br(e((string) $message['body'])) ?></p>
    </article>
  <?php endforeach; ?>

  <?php if ($resumeOffert || $brouillonOffert): ?>
    <div class="row-actions">
      <?php if ($resumeOffert): ?>
        <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/resumer" class="inline-form">
          <?= $csrf ?>
          <button type="submit" class="btn btn-outline btn-sm"><?= e(t('ia.summarise')) ?></button>
        </form>
      <?php endif; ?>
      <?php if ($brouillonOffert): ?>
        <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/brouillon" class="inline-form">
          <?= $csrf ?>
          <button type="submit" class="btn btn-outline btn-sm"><?= e(t('ia.draft')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($resumeIa !== null): ?>
    <div class="card assist-card">
      <div class="card-head">
        <h4><?= e(t('ia.summaryTitle')) ?></h4>
        <span class="tag"><?= e(t('ia.proposal')) ?></span>
      </div>
      <ul class="assist-points">
        <?php foreach ($resumeIa['points'] as $point): ?><li><?= e($point) ?></li><?php endforeach; ?>
      </ul>
      <?php if (($resumeIa['attente'] ?? null) !== null): ?>
        <p class="cell-sub"><strong><?= e(t('ia.waitingOn')) ?></strong> <?= e($resumeIa['attente']) ?></p>
      <?php endif; ?>
      <?php if ($resumeIa['manquant'] !== []): ?>
        <p class="cell-sub"><strong><?= e(t('ia.missing')) ?></strong> <?= e(implode(' · ', $resumeIa['manquant'])) ?></p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($fusionVers === null): ?>
  <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/repondre" class="form-grid">
    <?= $csrf ?>
    <?php if ($reponsesTypes !== []): ?>
      <label class="span-2"><span><?= e(t('rep.choose')) ?></span>
        <select data-reponse>
          <option value="">—</option>
          <?php foreach ($reponsesTypes as $r): ?><option value="<?= (int) $r['id'] ?>" data-texte="<?= e($r['texte']) ?>"><?= e($r['title']) ?></option><?php endforeach; ?>
        </select>
      </label>
    <?php endif; ?>
    <label class="span-2"><span><?= e(t('messages.body')) ?></span>
      <textarea name="body" rows="<?= $brouillonIa !== '' ? 10 : 4 ?>" maxlength="5000" required><?= e($brouillonIa) ?></textarea>
    </label>
    <?php if ($isAgent): ?>
      <label><span><?= e(t('tkt.internalNote')) ?></span><input type="checkbox" name="internal" value="1" /></label>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary"><?= e(t('messages.send')) ?></button>
  </form>
  <?php endif; ?>
</div>

<?php if ($isAgent): ?>
  <div class="card">
    <h2><?= e(t('sup.handledBy')) ?></h2>
    <div class="grid grid-3">
      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/statut" class="inline-form">
        <?= $csrf ?>
        <select name="status">
          <?php foreach ($statuses as $status): ?>
            <option value="<?= e($status) ?>"<?= $ticket['status'] === $status ? ' selected' : '' ?>><?= e(st($status)) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
      </form>

      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/priorite" class="inline-form">
        <?= $csrf ?>
        <select name="priority">
          <?php foreach ($priorities as $priority): ?>
            <option value="<?= e($priority) ?>"<?= $ticket['priority'] === $priority ? ' selected' : '' ?>><?= e($priority) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
      </form>

      <?php  ?>
      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/groupe" class="inline-form">
        <?= $csrf ?>
        <select name="group_id">
          <option value=""><?= e(t('sup.grp.noQueue')) ?></option>
          <?php foreach ($groups as $groupe): ?>
            <option value="<?= (int) $groupe['id'] ?>"<?= (int) ($ticket['group_id'] ?? 0) === (int) $groupe['id'] ? ' selected' : '' ?>>
              <?= e((string) $groupe['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm"><?= e(t('sup.grp.transfer')) ?></button>
      </form>

      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/affecter" class="inline-form">
        <?= $csrf ?>
        <select name="assignee_id">
          <option value=""><?= e(t('sup.noAssignee')) ?></option>
          <?php foreach ($people as $person): ?>
            <option value="<?= (int) $person['id'] ?>"<?= (int) ($ticket['assignee_id'] ?? 0) === (int) $person['id'] ? ' selected' : '' ?>>
              <?= e($fullName($person)) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
      </form>
    </div>

    <?php if ($peutFusionner): ?>
      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/fusionner" class="form-grid"
            data-confirm="<?= e(t('tkfus.confirm')) ?>">
        <?= $csrf ?>
        <label class="span-2"><span><?= e(t('tkfus.target')) ?></span><input type="text" name="target" maxlength="20" placeholder="T-00001" required /></label>
        <button type="submit" class="btn btn-sm"><?= e(t('tkfus.button')) ?></button>
        <p class="hint span-2"><?= e(t('tkfus.hint')) ?></p>
      </form>
    <?php endif; ?>

    <?= \App\Core\View::partial('champs-perso-bloc', [ 'champs' => $champsPerso, 'action' => '/support/tickets/' . (int) $ticket['id'] . '/champs', ]) ?>
    <div class="card">
      <div class="card-head"><div><h3><?= e(t('rep.title')) ?></h3><p class="card-sub"><?= e(t('rep.hint')) ?></p></div></div>
      <?php foreach ($reponsesTypes as $r): ?>
        <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/reponses-types/<?= (int) $r['id'] ?>/supprimer" class="inline-form">
          <?= $csrf ?>
          <span><?= e($r['title']) ?></span>
          <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
        </form>
      <?php endforeach; ?>
      <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/reponses-types" class="form-grid">
        <?= $csrf ?>
        <label class="span-2"><span><?= e(t('rep.name')) ?></span><input type="text" name="title" maxlength="80" required /></label>
        <label class="span-2"><span><?= e(t('rep.body')) ?></span><textarea name="texte" rows="3" maxlength="4000" required></textarea></label>
        <button type="submit" class="btn btn-sm"><?= e(t('rep.add')) ?></button>
      </form>
    </div>
    <?= \App\Core\View::partial('commentaires', [ 'entity' => 'ticket', 'entityId' => (int) $ticket['id'], 'commentaires' => $commentaires, 'mentionnables' => $mentionnables, 'retour' => '/support/tickets/' . (int) $ticket['id'], ]) ?>

    <form method="POST" action="/support/tickets/<?= (int) $ticket['id'] ?>/supprimer"
          data-confirm="<?= e(t('tkt.confirmDelete')) ?>">
      <?= $csrf ?>
      <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
    </form>
  </div>
<?php endif; ?>
