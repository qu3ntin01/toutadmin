<?php
$csrf = \App\Core\Csrf::field(); $brut = static fn ($n): string => $n === null ? '' : rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); $mid = (int) $modele['id']; ?>
<div class="card">
  <div class="card-head"><h3><?= e(t('vrt.attributs')) ?></h3></div>
  <form method="POST" action="/stock/modeles/<?= $mid ?>/attributs" class="stack">
    <?= $csrf ?>
    <div class="form-grid">
      <?php for ($n = 0; $n < \App\Modules\Variantes::MAX_ATTRIBUTS; $n++): $a = $modele['attributes'][$n] ?? null; ?>
        <label><span><?= e(t('vrt.attribut', ['n' => $n + 1])) ?></span><input type="text" name="attr_name_<?= $n ?>" maxlength="40" value="<?= e($a['name'] ?? '') ?>" /></label>
        <label><span><?= e(t('vrt.valeurs')) ?></span><input type="text" name="attr_values_<?= $n ?>" maxlength="600" value="<?= e($a ? implode(', ', $a['values']) : '') ?>" /></label>
      <?php endfor; ?>
    </div>
    <button type="submit" class="btn"><?= e(t('common.save')) ?></button>
  </form>
  <form method="POST" action="/stock/modeles/<?= $mid ?>/generer" class="stack">
    <?= $csrf ?>
    <button type="submit" class="btn btn-primary"><?= e(t('vrt.generer')) ?></button>
  </form>
</div>

<div class="card">
  <div class="card-head"><h3><?= e(t('vrt.variantes')) ?></h3></div>
  <?php if ($variantList === []): ?>
    <div class="empty-state"><?= e(t('vrt.aucune')) ?></div>
  <?php endif; ?>
  <?php foreach ($variantList as $i): ?>
    <form method="POST" action="/stock/articles/<?= (int) $i['id'] ?>/fiche" class="var-item">
      <?= $csrf ?>
      <p><strong><?= e($i['variant']) ?></strong> <span class="cell-sub"><?= e($brut($i['stock'])) ?> <?= e($i['unit']) ?></span></p>
      <div class="form-grid">
        <label><span><?= e(t('common.reference')) ?></span><input type="text" name="reference" maxlength="60" value="<?= e($i['reference']) ?>" /></label>
        <label><span><?= e(t('vrt.codeBarres')) ?></span><input type="text" name="barcode" maxlength="80" value="<?= e($i['barcode']) ?>" /></label>
        <label><span><?= e(t('stk.unitPrice')) ?></span><input type="text" name="unit_price" inputmode="decimal" value="<?= e($brut($i['unit_price'])) ?>" /></label>
      </div>
      <button type="submit" class="btn btn-sm"><?= e(t('common.save')) ?></button>
    </form>
  <?php endforeach; ?>
</div>

<form method="POST" action="/stock/modeles/<?= $mid ?>/supprimer" data-confirm="<?= e(t('vrt.confirmerSupprimer')) ?>">
  <?= $csrf ?>
  <button type="submit" class="btn btn-danger btn-sm"><?= e(t('vrt.supprimer')) ?></button>
</form>
