<?php
$csrf = \App\Core\Csrf::field(); $money = static fn (float $value): string => number_format($value, 2, ',', ' ') . ' €'; $qte = static fn (mixed $value): string => (string) (float) $value; $etats = ['Brouillon' => ['draft', ''], 'Lancé' => ['launched', 'tag-warn'], 'Terminé' => ['done', 'tag-success'], 'Annulé' => ['cancelled', 'tag-danger']]; ?>
<section class="tab-panel is-active" id="ordres">
  <div class="card">
    <h2><?= e(t('prod.newOrder')) ?></h2>
    <form method="POST" action="/production/ordres" class="form-grid">
      <?= $csrf ?>
      <label class="span-2"><span><?= e(t('prod.bom')) ?></span>
        <select name="bom_id" required>
          <?php foreach ($nomenclatures as $b): ?><option value="<?= (int) $b['id'] ?>"><?= e($b['name'] . ' — ' . $b['produit']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" required /></label>
      <label><span><?= e(t('prod.plannedOn')) ?></span><input type="date" name="planned_on" /></label>
      <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.save')) ?></button></div>
    </form>
  </div>

  <?php if ($ordres === []): ?><p class="muted"><?= e(t('prod.noOrder')) ?></p><?php endif; ?>
  <?php foreach ($ordres as $o): ?>
    <div class="card">
      <h2>OF <?= (int) $o['id'] ?> — <?= e($o['label']) ?> × <?= e($qte($o['quantity'])) ?>
        <span class="tag <?= e($etats[$o['status']][1]) ?>"><?= e(t('prod.st.' . $etats[$o['status']][0])) ?></span></h2>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('prod.component')) ?></th><th class="num"><?= e(t('prod.need')) ?></th><?php if ($o['ouvert']): ?><th class="num"><?= e(t('prod.available')) ?></th><th class="num"><?= e(t('prod.missing')) ?></th><?php endif; ?></tr></thead>
          <tbody>
            <?php foreach ($o['lignes'] as $l): ?>
              <tr>
                <td><?= e($l['label']) ?></td>
                <td class="num"><?= e($qte($l['quantity']) . ' ' . $l['unit']) ?></td>
                <?php if ($o['ouvert']): ?>
                  <td class="num"><?= e($qte($l['dispo'])) ?></td>
                  <td class="num"><?php if ($l['manque'] > 0): ?><span class="tag tag-danger"><?= e($qte($l['manque'])) ?></span><?php else: ?>—<?php endif; ?></td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($o['status'] !== 'Annulé'): ?>
        <p class="hint"><?= e(t($o['status'] === 'Terminé' ? 'prod.cost' : 'prod.costEstimate', ['total' => $money($o['total']), 'unit' => $money($o['unitaire'])])) ?><?php if ($o['sansPrix']): ?> <?= e(t('prod.noPrice')) ?><?php endif; ?></p>
      <?php endif; ?>
      <?php if ($o['ouvert']): ?>
        <?php if ($o['status'] === 'Brouillon'): ?>
          <form method="POST" action="/production/ordres/<?= (int) $o['id'] ?>/lancer" class="inline-form">
            <?= $csrf ?>
            <button type="submit" class="btn btn-primary"><?= e(t('prod.launch')) ?></button>
          </form>
        <?php else: ?>
          <form method="POST" action="/production/ordres/<?= (int) $o['id'] ?>/terminer" class="inline-form" data-confirm="<?= e(t('prod.confirmDone')) ?>">
            <?= $csrf ?>
            <button type="submit" class="btn btn-primary"><?= e(t('prod.finish')) ?></button>
          </form>
        <?php endif; ?>
        <form method="POST" action="/production/ordres/<?= (int) $o['id'] ?>/annuler" class="inline-form">
          <?= $csrf ?>
          <button type="submit" class="btn"><?= e(t('common.cancel')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>

<section class="tab-panel" id="nomenclatures">
  <div class="card">
    <h2><?= e(t('prod.newBom')) ?></h2>
    <form method="POST" action="/production/nomenclatures" class="form-grid">
      <?= $csrf ?>
      <label><span><?= e(t('prod.finished')) ?></span>
        <select name="item_id" required>
          <?php foreach ($articles as $a): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['label']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('common.title')) ?></span><input type="text" name="name" maxlength="120" /></label>
      <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.save')) ?></button></div>
    </form>
    <p class="hint"><?= e(t('prod.perUnit')) ?></p>
  </div>

  <?php if ($nomenclatures === []): ?><p class="muted"><?= e(t('prod.noBom')) ?></p><?php endif; ?>
  <?php foreach ($nomenclatures as $b): ?>
    <div class="card">
      <h2><?= e($b['name'] . ' — ' . $b['produit']) ?></h2>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('prod.component')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th><th></th></tr></thead>
          <tbody>
            <?php foreach ($b['lignes'] as $l): ?>
              <tr>
                <td><?= e($l['label']) ?></td>
                <td class="num"><?= e($qte($l['quantity']) . ' ' . $l['unit']) ?></td>
                <td>
                  <form method="POST" action="/production/composants/<?= (int) $l['id'] ?>/supprimer" class="inline-form">
                    <?= $csrf ?>
                    <button type="submit" class="btn"><?= e(t('common.delete')) ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="hint"><?= e(t('prod.unitCost', ['unit' => $money($b['cout'])])) ?><?php if ($b['sansPrix']): ?> <?= e(t('prod.noPrice')) ?><?php endif; ?></p>
      <form method="POST" action="/production/nomenclatures/<?= (int) $b['id'] ?>/composants" class="inline-form">
        <?= $csrf ?>
        <select name="item_id" required aria-label="<?= e(t('prod.component')) ?>">
          <?php foreach ($articles as $a): ?>
            <?php if ((int) $a['id'] !== (int) $b['item_id']): ?><option value="<?= (int) $a['id'] ?>"><?= e($a['label']) ?></option><?php endif; ?>
          <?php endforeach; ?>
        </select>
        <input type="text" name="quantity" inputmode="decimal" required aria-label="<?= e(t('common.quantity')) ?>" placeholder="<?= e(t('common.quantity')) ?>" />
        <button type="submit" class="btn"><?= e(t('prod.addComponent')) ?></button>
      </form>
      <form method="POST" action="/production/nomenclatures/<?= (int) $b['id'] ?>/supprimer" class="inline-form" data-confirm="<?= e(t('prod.confirmDelete')) ?>">
        <?= $csrf ?>
        <button type="submit" class="btn"><?= e(t('common.delete')) ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</section>
