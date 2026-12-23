<?php
$csrf = \App\Core\Csrf::field(); $brut = static fn ($n): string => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); $nb = static fn ($n): string => str_replace('.', ',', $brut($n)); $ouvert = $count['status'] === 'encours'; $cid = (int) $count['id']; ?>
<div class="card">
  <div class="card-head">
    <div>
      <h3><?= e($count['label']) ?></h3>
      <p class="card-sub">
        <span class="tag <?= $count['status'] === 'valide' ? 'tag-success' : ($ouvert ? 'tag-warning' : '') ?>"><?= e(t('invt.statut.' . $count['status'])) ?></span>
        <?php if ($warehouse !== null): ?> · <?= e($warehouse['code']) ?> — <?= e($warehouse['name']) ?><?php endif; ?>
      </p>
    </div>
  </div>
  <p class="hint"><?= e(t('invt.aide')) ?></p>
  <?php if ($ouvert): ?><p><a class="btn" href="/stock/scan?mode=inventaire&amp;count=<?= $cid ?>"><?= e(t('scn.ouvrir')) ?></a></p><?php endif; ?>
  <form method="POST" action="/stock/inventaires/<?= $cid ?>/saisie">
    <?= $csrf ?>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th><?= e(t('stk.item')) ?></th><th><?= e(t('invt.entrepot')) ?></th><th><?= e(t('ent.lot')) ?></th>
          <th class="num"><?= e(t('invt.theorique')) ?></th><th class="num"><?= e(t('invt.compte')) ?></th><th class="num"><?= e(t('invt.ecart')) ?></th>
        </tr></thead>
        <tbody>
          <?php foreach ($lineList as $l): ?>
            <?php $ecart = $l['counted'] === null ? null : round((float) $l['counted'] - (float) $l['expected'], 3); ?>
            <tr>
              <td class="cell-strong"><?= e($l['item_label']) ?></td>
              <td class="cell-sub"><?= e($l['warehouse_code'] ? $l['warehouse_code'] . ($l['location_code'] ? ' / ' . $l['location_code'] : '') : t('invt.nonAffecte')) ?></td>
              <td class="cell-sub mono"><?= e($l['lot_code'] ?: '—') ?></td>
              <td class="num"><?= e($nb($l['expected'])) ?> <?= e($l['unit']) ?></td>
              <td class="num">
                <?php if ($ouvert): ?>
                  <input type="text" name="counted_<?= (int) $l['id'] ?>" inputmode="decimal" value="<?= $l['counted'] === null ? '' : e($brut($l['counted'])) ?>" aria-label="<?= e(t('invt.compte')) ?>" />
                <?php else: ?><?= $l['counted'] === null ? '—' : e($nb($l['counted'])) ?><?php endif; ?>
              </td>
              <td class="num"><?php if ($ecart === null): ?>—<?php else: ?><span class="tag <?= $ecart == 0 ? 'tag-success' : 'tag-danger' ?>"><?= e(($ecart > 0 ? '+' : '') . $nb($ecart)) ?></span><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($ouvert): ?><button type="submit" class="btn btn-primary"><?= e(t('invt.enregistrer')) ?></button><?php endif; ?>
  </form>
</div>

<?php if ($ouvert): ?>
  <form method="POST" action="/stock/inventaires/<?= $cid ?>/valider" data-confirm="<?= e(t('invt.confirmerValider')) ?>">
    <?= $csrf ?>
    <button type="submit" class="btn btn-primary"><?= e(t('invt.valider')) ?></button>
  </form>
  <form method="POST" action="/stock/inventaires/<?= $cid ?>/annuler" data-confirm="<?= e(t('invt.confirmerAnnuler')) ?>">
    <?= $csrf ?>
    <button type="submit" class="btn btn-sm"><?= e(t('invt.annuler')) ?></button>
  </form>
<?php endif; ?>
