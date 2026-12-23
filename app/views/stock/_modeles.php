<div class="card">
  <div class="card-head"><h3><?= e(t('vrt.modeles')) ?></h3></div>
  <p class="hint"><?= e(t('vrt.aide')) ?></p>
  <?php if ($modelesListe !== []): ?>
    <ul class="var-list">
      <?php foreach ($modelesListe as $m): ?>
        <li><a href="/stock/modeles/<?= (int) $m['id'] ?>"><?= e($m['label']) ?></a> <span class="cell-sub"><?= e(t('vrt.nbVariantes', ['count' => (int) $m['nb_variantes']])) ?></span></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <form method="POST" action="/stock/modeles" class="stack">
    <?= $csrf ?>
    <div class="form-grid">
      <label><span><?= e(t('common.designation')) ?></span><input type="text" name="label" maxlength="120" required /></label>
      <label><span><?= e(t('common.reference')) ?></span><input type="text" name="reference" maxlength="40" /></label>
      <label><span><?= e(t('common.unit')) ?></span><input type="text" name="unit" maxlength="20" value="unité" /></label>
      <label><span><?= e(t('common.category')) ?></span><input type="text" name="category" maxlength="80" /></label>
      <label><span><?= e(t('stk.unitPrice')) ?></span><input type="text" name="unit_price" inputmode="decimal" /></label>
      <label><span><?= e(t('stk.alertThreshold')) ?></span><input type="text" name="stock_min" inputmode="decimal" value="0" /></label>
      <?php foreach ([0, 1, 2] as $n): ?>
        <label><span><?= e(t('vrt.attribut', ['n' => $n + 1])) ?></span><input type="text" name="attr_name_<?= $n ?>" maxlength="40" <?= $n === 0 ? 'required' : '' ?> /></label>
        <label><span><?= e(t('vrt.valeurs')) ?></span><input type="text" name="attr_values_<?= $n ?>" maxlength="600" placeholder="S, M, L" <?= $n === 0 ? 'required' : '' ?> /></label>
      <?php endforeach; ?>
    </div>
    <button type="submit" class="btn btn-primary"><?= e(t('vrt.creer')) ?></button>
  </form>
</div>
