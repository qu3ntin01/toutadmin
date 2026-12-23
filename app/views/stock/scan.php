<?php
$csrf = \App\Core\Csrf::field(); $brut = static fn ($n): string => $n === null ? '' : rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); ?>
<div class="scan-page">
  <p class="scan-modes">
    <a class="btn <?= $mode === 'mouvement' ? 'btn-primary' : '' ?>" href="/stock/scan?mode=mouvement"><?= e(t('common.movements')) ?></a>
    <a class="btn <?= $mode === 'inventaire' ? 'btn-primary' : '' ?>" href="/stock/scan?mode=inventaire"><?= e(t('invt.onglet')) ?></a>
  </p>

  <?php if ($mode === 'inventaire' && $count === null): ?>
    <div class="card"><div class="empty-state"><?= e(t('scn.aucunInventaire')) ?></div></div>
  <?php else: ?>
    <div class="card">
      <form method="GET" action="/stock/scan" class="stack" id="scan-form">
        <input type="hidden" name="mode" value="<?= e($mode) ?>" />
        <?php if ($count !== null): ?>
          <label><span><?= e(t('invt.onglet')) ?></span>
            <select name="count">
              <?php foreach ($ouverts as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $c['id'] === (int) $count['id'] ? 'selected' : '' ?>><?= e($c['reference']) ?> — <?= e($c['label']) ?></option><?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <label><span><?= e(t('scn.code')) ?></span>
          <input type="text" name="code" id="scan-code" maxlength="80" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" required <?= $item !== null ? '' : 'autofocus' ?> />
        </label>
        <button type="submit" class="btn btn-primary btn-block"><?= e(t('scn.chercher')) ?></button>
        <button type="button" class="btn btn-block" id="scan-camera" hidden><?= e(t('scn.camera')) ?></button>
        <video id="scan-video" class="scan-video" playsinline muted hidden></video>
        <p class="hint" id="scan-refus" hidden><?= e(t('scn.cameraRefusee')) ?></p>
        <p class="hint"><?= e(t('scn.aide')) ?></p>
      </form>
    </div>

    <?php if ($inconnu): ?><div class="flash flash-error"><?= e(t('scn.inconnu', ['code' => $saisi])) ?></div><?php endif; ?>

    <?php if ($choix !== []): ?>
      <div class="card">
        <?php foreach ($choix as $c): ?>
          <p><a class="btn btn-block" href="/stock/scan?mode=<?= e($mode) ?><?= $count !== null ? '&amp;count=' . (int) $count['id'] : '' ?>&amp;item=<?= (int) $c['id'] ?>"><?= e($c['label']) ?></a></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($item !== null): ?>
      <div class="card">
        <div class="card-head"><h3><?= e($item['label']) ?></h3></div>
        <p class="cell-sub"><?= e(implode(' · ', array_filter([(string) $item['reference'], (string) $item['barcode']], static fn (string $v): bool => $v !== ''))) ?></p>
        <p><?= e(t('stk.stock')) ?> : <strong><?= e($brut($item['stock'])) ?> <?= e($item['unit']) ?></strong></p>

        <?php if ($mode === 'mouvement'): ?>
          <form method="POST" action="/stock/scan/mouvement" class="stack">
            <?= $csrf ?>
            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>" />
            <label><span><?= e(t('common.type')) ?></span>
              <select name="kind" required><?php foreach ($movementKinds as $k): ?><option value="<?= e($k) ?>"><?= e($k) ?></option><?php endforeach; ?></select>
            </label>
            <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" value="1" required autofocus /></label>
            <label><span><?= e(t('common.reason')) ?></span><input type="text" name="reason" maxlength="200" /></label>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('common.save')) ?></button>
          </form>
        <?php elseif ($lineList === []): ?>
          <p class="flash flash-error"><?= e(t('scn.horsInventaire')) ?></p>
        <?php else: ?>
          <form method="POST" action="/stock/scan/comptage" class="stack">
            <?= $csrf ?>
            <input type="hidden" name="count_id" value="<?= (int) $count['id'] ?>" />
            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>" />
            <?php foreach ($lineList as $n => $l): ?>
              <label>
                <span><?= e($l['warehouse_code'] ? implode(' / ', array_filter([$l['warehouse_code'], $l['location_code'], $l['lot_code']])) : t('invt.nonAffecte')) ?> — <?= e(t('invt.compte')) ?></span>
                <input type="text" name="counted_<?= (int) $l['id'] ?>" inputmode="decimal" value="<?= e($brut($l['counted'])) ?>" <?= $n === 0 ? 'autofocus' : '' ?> />
              </label>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('invt.enregistrer')) ?></button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
