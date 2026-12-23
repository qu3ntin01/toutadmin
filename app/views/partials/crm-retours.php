<?php
 $csrf = \App\Core\Csrf::field(); $st = static fn (string $s): string => \App\Core\I18n::status($s); ?>
<section class="tab-panel" id="retours">
  <div class="grid-2">
    <div class="card">
      <div class="card-head"><div><h3><?= e(t('rma.nouveau')) ?></h3><p class="card-sub"><?= e(t('rma.note')) ?></p></div></div>
      <form method="POST" action="/crm/retours" class="form-grid">
        <?= $csrf ?>
        <label><span><?= e(t('prix.client')) ?></span>
          <select name="partner_id" required>
            <?php foreach ($clients as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span><?= e(t('rma.commande')) ?></span>
          <select name="order_id">
            <option value="">—</option>
            <?php foreach ($commandes as $o): ?><option value="<?= (int) $o['id'] ?>"><?= e($o['reference']) ?> — <?= e((string) ($o['partner_name'] ?? '')) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span><?= e(t('prix.produit')) ?></span>
          <select name="product_id">
            <option value="">—</option>
            <?php foreach ($produitsActifs as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['reference']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span><?= e(t('rma.quantite')) ?></span><input type="text" name="quantity" inputmode="decimal" value="1" /></label>
        <label class="span-2"><span><?= e(t('rma.motif')) ?></span><textarea name="reason" rows="2" required maxlength="1000"></textarea></label>
        <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('rma.ouvrir')) ?></button></div>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><h3><?= e(t('rma.circuit')) ?></h3></div>
      <p class="hint"><?= e(t('rma.circuitNote')) ?></p>
      <form method="GET" action="/crm" class="inline-form">
        <label><span><?= e(t('common.status')) ?></span>
          <select name="statut">
            <option value=""><?= e(t('sup.all')) ?></option>
            <?php foreach ($retourStatuts as $s): ?><option value="<?= e($s) ?>"<?= $retourFiltre === $s ? ' selected' : '' ?>><?= e($st($s)) ?></option><?php endforeach; ?>
          </select>
        </label>
        <button type="submit" class="btn btn-sm btn-outline"><?= e(t('common.filter')) ?></button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3><?= e(t('rma.liste')) ?> <span class="muted">(<?= count($retours) ?>)</span></h3></div>
    <?php if ($retours === []): ?>
      <div class="empty-state"><?= e(t('rma.aucun')) ?></div>
    <?php else: ?>
      <ul class="meeting-list">
        <?php foreach ($retours as $r): ?>
          <li class="meeting-item">
            <div class="meeting-head">
              <span class="meeting-title"><span class="mono"><?= e($r['reference']) ?></span> — <?= e($r['partner_name']) ?></span>
              <span class="tag"><?= e($st($r['status'])) ?></span>
              <?php if ((int) $r['under_warranty'] === 1): ?><span class="tag tag-success"><?= e(t('rma.sousGarantie', ['date' => $r['warranty_until']])) ?></span>
              <?php elseif (!empty($r['warranty_until'])): ?><span class="tag tag-danger"><?= e(t('rma.horsGarantie', ['date' => $r['warranty_until']])) ?></span><?php endif; ?>
            </div>
            <p class="cell-sub">
              <?= e((string) $r['quantity']) ?> × <?= !empty($r['product_name']) ? e($r['product_reference'] . ' — ' . $r['product_name']) : e(t('rma.produitNonPrecise')) ?>
              <?php if (!empty($r['order_reference'])): ?> · <?= e($r['order_reference']) ?><?php endif; ?>
              <?php if (!empty($r['delivered_on'])): ?> · <?= e(t('rma.livreLe', ['date' => $r['delivered_on']])) ?><?php endif; ?>
            </p>
            <p class="article-body"><?= e($r['reason']) ?></p>
            <?php if ($r['resolution'] !== ''): ?><p class="cell-strong"><?= e(t('rma.verdict')) ?> : <?= e($r['resolution']) ?></p><?php endif; ?>
            <?php if ($r['notes'] !== ''): ?><p class="cell-sub notes-suite"><?= e($r['notes']) ?></p><?php endif; ?>

            <?php $suites = $retourTransitions[$r['status']] ?? []; ?>
            <?php if ($suites !== []): ?>
              <form method="POST" action="/crm/retours/<?= (int) $r['id'] ?>/avancer" class="form-grid">
                <?= $csrf ?>
                <label><span><?= e(t('rma.passerA')) ?></span>
                  <select name="vers"><?php foreach ($suites as $s): ?><option value="<?= e($s) ?>"><?= e($st($s)) ?></option><?php endforeach; ?></select>
                </label>
                <?php if (in_array('Résolu', $suites, true)): ?>
                  <label><span><?= e(t('rma.verdict')) ?></span>
                    <select name="resolution"><?php foreach ($retourResolutions as $x): ?><option value="<?= e($x) ?>"><?= e($x) ?></option><?php endforeach; ?></select>
                  </label>
                <?php endif; ?>
                <label class="span-2"><span><?= e(t('rma.noteSuite')) ?></span><input type="text" name="notes" maxlength="1000" /></label>
                <div class="form-actions span-2"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('rma.valider')) ?></button></div>
              </form>
            <?php endif; ?>
            <?php if ($r['status'] === 'Demandé'): ?>
              <form method="POST" action="/crm/retours/<?= (int) $r['id'] ?>/supprimer" class="inline-form" data-confirm="<?= e(t('rma.confirmerSuppr')) ?>">
                <?= $csrf ?>
                <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
              </form>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</section>
