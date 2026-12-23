<?php
 $csrf = \App\Core\Csrf::field(); ?>
<?php if ($groupes === []): ?>
  <div class="card"><p class="empty-state"><?= e(t('tiers.doublons.aucun')) ?></p></div>
<?php endif; ?>

<?php foreach ($groupes as $g): ?>
  <div class="card">
    <div class="card-head">
      <h3><?= e(t('tiers.doublons.groupe', ['count' => count($g['tiers'])])) ?></h3>
      <p class="card-sub">
        <?php foreach ($g['raisons'] as $r): ?><span class="tag"><?= e(t('tiers.doublons.raison.' . $r)) ?></span> <?php endforeach; ?>
      </p>
    </div>
    <table class="data-table">
      <thead><tr>
        <th><?= e(t('common.name')) ?></th><th><?= e(t('tiers.champ.registration')) ?></th>
        <th><?= e(t('common.email')) ?></th><th><?= e(t('tiers.doublons.activite')) ?></th><th></th>
      </tr></thead>
      <tbody>
        <?php foreach ($g['tiers'] as $p): ?>
          <tr>
            <td><a href="/partenaires/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a>
              <?php if ((int) $p['id'] === $g['suggere']): ?><span class="tag tag-success"><?= e(t('tiers.doublons.suggere')) ?></span><?php endif; ?>
            </td>
            <td class="mono"><?= e($p['registration'] !== '' ? $p['registration'] : '—') ?></td>
            <td><?= e($p['email'] !== '' ? $p['email'] : '—') ?></td>
            <td><?= e(t('tiers.doublons.compte', ['factures' => $p['nb_factures'], 'tickets' => $p['nb_tickets']])) ?></td>
            <td>
              <?php foreach ($g['tiers'] as $a): if ((int) $a['id'] === (int) $p['id']) { continue; } ?>
                <form method="POST" action="/partenaires/doublons/fusionner" class="inline-form"
                      data-confirm="<?= e(t('tiers.doublons.confirmer', ['garde' => $p['name'], 'absorbe' => $a['name']])) ?>">
                  <?= $csrf ?>
                  <input type="hidden" name="garde" value="<?= (int) $p['id'] ?>" />
                  <input type="hidden" name="absorbe" value="<?= (int) $a['id'] ?>" />
                  <button type="submit" class="btn btn-sm btn-outline"><?= e(t('tiers.doublons.garder', ['nom' => $p['name']])) ?> ← <?= e($a['name']) ?></button>
                </form>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endforeach; ?>
