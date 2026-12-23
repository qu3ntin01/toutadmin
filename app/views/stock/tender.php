<?php
$csrf = \App\Core\Csrf::field(); $nb = static fn ($n): string => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ','); $euros = static fn ($n): string => $nb($n) . ' €'; $ouvert = $tender['status'] === 'ouvert'; $tid = (int) $tender['id']; ?>
<div class="card">
  <div class="card-head">
    <div>
      <h3><?= e($tender['title']) ?></h3>
      <p class="card-sub">
        <span class="tag <?= $tender['status'] === 'attribue' ? 'tag-success' : ($ouvert ? 'tag-warning' : '') ?>"><?= e(t('aof.statut.' . $tender['status'])) ?></span>
        <?php if ($tender['due_on']): ?> · <?= e(t('aof.limite')) ?> : <?= e($tender['due_on']) ?><?php endif; ?>
      </p>
      <?php if ($tender['notes'] !== ''): ?><p class="hint"><?= e($tender['notes']) ?></p><?php endif; ?>
    </div>
    <?php if ($tender['purchase_order_id']): ?>
      <a class="btn btn-outline btn-sm" href="/stock/commandes/<?= (int) $tender['purchase_order_id'] ?>"><?= e(t('aof.voirCommande')) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3><?= e(t('aof.comparaison')) ?></h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr>
        <th><?= e(t('aof.lignes')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th>
        <?php foreach ($offerList as $o): ?><th class="num"><?= e($o['partner_name']) ?></th><?php endforeach; ?>
        <th></th>
      </tr></thead>
      <tbody>
        <?php foreach ($lineList as $l): $lid = (int) $l['id']; ?>
          <?php
 $connus = []; foreach ($offerList as $o) { if (isset($o['prix'][$lid])) { $connus[] = $o['prix'][$lid]; } } $mini = count($connus) > 1 ? min($connus) : null; ?>
          <tr>
            <td class="cell-strong"><?= e($l['label']) ?><?php if ($l['item_label']): ?><br /><span class="cell-sub"><?= e($l['item_label']) ?></span><?php endif; ?></td>
            <td class="num"><?= e($nb($l['quantity'])) ?></td>
            <?php foreach ($offerList as $o): ?>
              <td class="num">
                <?php if (!isset($o['prix'][$lid])): ?>—<?php elseif ($o['prix'][$lid] === $mini): ?><span class="tag tag-success"><?= e($euros($o['prix'][$lid])) ?></span><?php else: ?><?= e($euros($o['prix'][$lid])) ?><?php endif; ?>
              </td>
            <?php endforeach; ?>
            <td class="actions">
              <?php if ($ouvert): ?>
                <form method="POST" action="/stock/lignes-appel/<?= $lid ?>/supprimer" data-confirm="<?= e(t('aof.confirmer')) ?>">
                  <?= $csrf ?>
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($lineList === []): ?><tr><td colspan="<?= count($offerList) + 3 ?>" class="cell-sub"><?= e(t('aof.aucuneLigne')) ?></td></tr><?php endif; ?>
        <?php if ($offerList !== []): ?>
          <tr>
            <td class="cell-strong" colspan="2"><?= e(t('aof.total')) ?></td>
            <?php foreach ($offerList as $o): ?>
              <td class="num cell-strong">
                <?= e($euros($o['total'])) ?>
                <?php if (!$o['complete']): ?><br /><span class="tag tag-warning"><?= e(t('aof.incomplete')) ?></span><?php endif; ?>
                <?php if ((int) $tender['awarded_offer_id'] === (int) $o['id']): ?><br /><span class="tag tag-success"><?= e(t('aof.retenue')) ?></span><?php endif; ?>
                <?php if ($ouvert && $o['complete']): ?>
                  <form method="POST" action="/stock/offres/<?= (int) $o['id'] ?>/choisir" class="inline-form" data-confirm="<?= e(t('aof.confirmerChoix')) ?>">
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-sm btn-primary"><?= e(t('aof.choisir')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
            <td></td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($offerList !== []): ?>
  <?= \App\Core\View::partial('portail-liens', ['action' => "/stock/appels-offres/$tid/portail", 'fournisseurs' => $offerList, 'liens' => $liens, 'lienCree' => $lienCree]) ?>
<?php endif; ?>
<?php foreach ($offerList as $o): if (($o['supplier_note'] ?? '') === '') { continue; } ?>
  <p class="hint"><?= e(t('ptl.noteDe', ['nom' => $o['partner_name']])) ?> : <?= e($o['supplier_note']) ?></p>
<?php endforeach; ?>

<?php if ($ouvert): ?>
  <div class="grid-2">
    <div class="card">
      <div class="card-head"><h3><?= e(t('aof.ajouterLigne')) ?></h3></div>
      <form method="POST" action="/stock/appels-offres/<?= $tid ?>/lignes" class="form-grid">
        <?= $csrf ?>
        <label class="span-2"><span><?= e(t('aof.designation')) ?></span><input type="text" name="label" required maxlength="160" /></label>
        <label><span><?= e(t('aof.article')) ?></span>
          <select name="item_id"><option value="">—</option>
            <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" required /></label>
        <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.add')) ?></button></div>
      </form>
    </div>
    <div class="card">
      <div class="card-head"><h3><?= e(t('aof.consulter')) ?></h3></div>
      <form method="POST" action="/stock/appels-offres/<?= $tid ?>/fournisseurs" class="form-grid">
        <?= $csrf ?>
        <label class="span-2"><span><?= e(t('aof.fournisseur')) ?></span>
          <select name="partner_id" required>
            <option value="" disabled selected><?= e(t('common.choose')) ?></option>
            <?php foreach ($partners as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.add')) ?></button></div>
      </form>
    </div>
  </div>

  <?php foreach ($offerList as $o): $oid = (int) $o['id']; ?>
    <div class="card">
      <div class="card-head"><h3><?= e(t('aof.offreDe', ['nom' => $o['partner_name']])) ?></h3></div>
      <form method="POST" action="/stock/offres/<?= $oid ?>" class="form-grid">
        <?= $csrf ?>
        <?php foreach ($lineList as $l): $lid = (int) $l['id']; ?>
          <label><span><?= e(t('aof.prixDe', ['ligne' => $l['label']])) ?></span>
            <input type="text" name="price_<?= $lid ?>" inputmode="decimal" value="<?= isset($o['prix'][$lid]) ? e((string) $o['prix'][$lid]) : '' ?>" />
          </label>
        <?php endforeach; ?>
        <label><span><?= e(t('aof.recueLe')) ?></span><input type="date" name="received_on" value="<?= e($o['received_on'] ?: $today) ?>" /></label>
        <label><span><?= e(t('aof.delai')) ?></span><input type="number" name="delivery_days" min="0" max="3650" value="<?= e((string) ($o['delivery_days'] ?? '')) ?>" /></label>
        <label class="span-2"><span><?= e(t('common.notes')) ?></span><input type="text" name="notes" maxlength="500" value="<?= e($o['notes']) ?>" /></label>
        <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.save')) ?></button></div>
      </form>
      <form method="POST" action="/stock/offres/<?= $oid ?>/supprimer" data-confirm="<?= e(t('aof.confirmer')) ?>">
        <?= $csrf ?>
        <button type="submit" class="btn btn-sm btn-danger"><?= e(t('aof.retirerFournisseur')) ?></button>
      </form>
    </div>
  <?php endforeach; ?>

  <form method="POST" action="/stock/appels-offres/<?= $tid ?>/annuler" data-confirm="<?= e(t('aof.confirmer')) ?>">
    <?= $csrf ?>
    <button type="submit" class="btn btn-sm"><?= e(t('aof.annuler')) ?></button>
  </form>
<?php endif; ?>
<?php if ($tender['status'] !== 'attribue'): ?>
  <form method="POST" action="/stock/appels-offres/<?= $tid ?>/supprimer" data-confirm="<?= e(t('aof.confirmer')) ?>">
    <?= $csrf ?>
    <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
  </form>
<?php endif; ?>
