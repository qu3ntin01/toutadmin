<?php
$csrf = \App\Core\Csrf::field(); $nb = static fn ($n): string => rtrim(rtrim(number_format((float) $n, 2, ',', ' '), '0'), ','); $jour = static fn ($iso): string => empty($iso) ? '—' : \App\Core\Dates::short(substr((string) $iso, 0, 10)); $titre = $acces === null ? t('ptl.titre') : t($acces['kind'] === 'projet' ? 'ptl.titreProjet' : 'ptl.titreFournisseur'); ?>
<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($localeDir) ?>" data-palette="<?= e($palette) ?>">
<head>
<?= \App\Core\View::partial('head', ['title' => $titre . ' — ' . t('app.name'), 'nonce' => $nonce]) ?>
</head>
<body>
  <header class="auth-top">
    <div class="auth-brand">
      <span class="brand-text"><span class="brand-name"><?= e($societe ?? $companyName) ?></span></span>
    </div>
    <?= \App\Core\View::partial('theme-toggle') ?>
  </header>

  <main class="page stack">
    <h1><?= e($titre) ?></h1>
    <?php if ($acces !== null && $acces['nom'] !== ''): ?><p class="auth-sub"><?= e($acces['nom']) ?></p><?php endif; ?>
    <?= \App\Core\View::partial('flash', ['flash' => $flash]) ?>
    <?php if ($erreur !== ''): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endif; ?>

    <?php if ($acces !== null && $acces['verrouille']): ?>
      <div class="card">
        <form method="POST" action="<?= e($base) ?>/acces" class="auth-form">
          <?= $csrf ?>
          <label><span><?= e(t('auth.password')) ?></span><input type="password" name="password" required autocomplete="off" /></label>
          <button type="submit" class="btn btn-primary btn-block"><?= e(t('ptl.acceder')) ?></button>
        </form>
      </div>
    <?php endif; ?>

    <?php if ($projet !== null): ?>
      <div class="card">
        <div class="card-head"><h3><?= e($projet['name']) ?></h3><span class="tag"><?= e(st($projet['status'])) ?></span></div>
        <p class="cell-sub"><?= e(t('common.start')) ?> : <?= e($jour($projet['start'])) ?> · <?= e(t('erp.dueDate')) ?> : <?= e($jour($projet['due'])) ?></p>
        <?php if ($projet['avancement'] !== null): ?>
          <p><?= e(t('ptl.avancement')) ?> : <strong><?= (int) $projet['avancement'] ?> %</strong></p>
          <progress max="100" value="<?= (int) $projet['avancement'] ?>"></progress>
        <?php endif; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3><?= e(t('ptl.jalons')) ?></h3></div>
        <?php if ($projet['jalons'] === []): ?><div class="empty-state"><?= e(t('ptl.vide')) ?></div><?php else: ?>
          <div class="table-wrap"><table>
            <thead><tr><th><?= e(t('common.title')) ?></th><th><?= e(t('erp.dueDate')) ?></th><th><?= e(t('ptl.atteint')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($projet['jalons'] as $m): ?><tr><td><?= e($m['title']) ?></td><td><?= e($jour($m['due_date'])) ?></td><td><?= e($jour($m['reached_on'])) ?></td></tr><?php endforeach; ?>
            </tbody>
          </table></div>
        <?php endif; ?>
      </div>
      <div class="card">
        <div class="card-head"><h3><?= e(t('ptl.livrables')) ?></h3></div>
        <?php if ($projet['livrables'] === []): ?><div class="empty-state"><?= e(t('ptl.vide')) ?></div><?php else: ?>
          <div class="table-wrap"><table>
            <thead><tr><th><?= e(t('common.title')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('erp.dueDate')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($projet['livrables'] as $l): ?><tr><td><?= e($l['title']) ?></td><td><?= e(st($l['status'])) ?></td><td><?= e($jour($l['due_date'])) ?></td></tr><?php endforeach; ?>
            </tbody>
          </table></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($acces !== null && $acces['kind'] === 'fournisseur' && !$acces['verrouille']): ?>
      <h2><?= e(t('ptl.consultations')) ?></h2>
      <?php if ($consultations === []): ?><div class="card"><div class="empty-state"><?= e(t('ptl.vide')) ?></div></div><?php endif; ?>
      <?php foreach ($consultations as $c): ?>
        <div class="card">
          <div class="card-head">
            <h3><?= e($c['reference'] . ' — ' . $c['title']) ?></h3>
            <?php if ($c['retenue']): ?><span class="tag tag-success"><?= e(t('ptl.retenue')) ?></span><?php elseif (!$c['ouvert']): ?><span class="tag"><?= e(t('ptl.close')) ?></span><?php endif; ?>
          </div>
          <?php if ($c['dueOn']): ?><p class="cell-sub"><?= e(t('ptl.limite')) ?> : <?= e($jour($c['dueOn'])) ?></p><?php endif; ?>
          <?php if ($c['ouvert']): ?>
            <form method="POST" action="<?= e($base) ?>/offres/<?= (int) $c['offerId'] ?>" class="form-grid">
              <?= $csrf ?>
              <?php foreach ($c['lignes'] as $l): ?>
                <label class="span-2"><span><?= e($l['label']) ?> × <?= e($nb($l['quantity'])) ?> — <?= e(t('ptl.prixUnitaire')) ?></span>
                  <input type="text" name="price_<?= (int) $l['id'] ?>" inputmode="decimal" value="<?= $l['prix'] === null ? '' : e((string) $l['prix']) ?>" />
                </label>
              <?php endforeach; ?>
              <label><span><?= e(t('ptl.delai')) ?></span><input type="number" name="delivery_days" min="0" max="3650" value="<?= $c['delai'] === null ? '' : (int) $c['delai'] ?>" /></label>
              <label><span><?= e(t('ptl.commentaire')) ?></span><input type="text" name="note" maxlength="500" value="<?= e($c['note']) ?>" /></label>
              <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('ptl.envoyer')) ?></button></div>
            </form>
          <?php else: ?>
            <div class="table-wrap"><table>
              <thead><tr><th><?= e(t('common.title')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th><th class="num"><?= e(t('ptl.prixUnitaire')) ?></th></tr></thead>
              <tbody>
                <?php foreach ($c['lignes'] as $l): ?><tr><td><?= e($l['label']) ?></td><td class="num"><?= e($nb($l['quantity'])) ?></td><td class="num"><?= $l['prix'] === null ? '—' : e($nb($l['prix'])) . ' €' ?></td></tr><?php endforeach; ?>
              </tbody>
            </table></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>

      <h2><?= e(t('ptl.commandes')) ?></h2>
      <?php if ($commandes === []): ?><div class="card"><div class="empty-state"><?= e(t('ptl.vide')) ?></div></div><?php endif; ?>
      <?php foreach ($commandes as $o): ?>
        <div class="card">
          <div class="card-head"><h3><?= e($o['reference']) ?></h3><span class="tag"><?= e(st($o['status'])) ?></span></div>
          <p class="cell-sub"><?= e(t('common.date')) ?> : <?= e($jour($o['ordered_on'])) ?> · <?= e(t('ptl.livraison')) ?> : <?= e($jour($o['expected_on'])) ?></p>
          <div class="table-wrap"><table>
            <thead><tr><th><?= e(t('common.title')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th><th class="num"><?= e(t('ptl.prixUnitaire')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($o['lignes'] as $l): ?><tr><td><?= e($l['label']) ?></td><td class="num"><?= e($nb($l['quantity'])) ?></td><td class="num"><?= e($nb($l['unit_price'])) ?> €</td></tr><?php endforeach; ?>
              <tr><td class="cell-strong" colspan="2"><?= e(t('ptl.totalHt')) ?></td><td class="num cell-strong"><?= e($nb($o['total'])) ?> €</td></tr>
            </tbody>
          </table></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </main>

  <script src="<?= e(asset('/js/theme.js')) ?>" nonce="<?= e($nonce) ?>"></script>
</body>
</html>
