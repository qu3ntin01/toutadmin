<?php  ?>
<div class="card">
  <div class="card-head"><h3><?= e(t('ptl.acces')) ?></h3></div>
  <?php if ($lienCree !== null): ?>
    <p class="muted"><?= e(t('prt.lienUneFois')) ?></p>
    <input type="text" readonly value="<?= e($lienCree) ?>" />
  <?php endif; ?>
  <form method="POST" action="<?= e($action) ?>" class="stack">
    <?= \App\Core\Csrf::field() ?>
    <?php if ($fournisseurs !== null): ?>
      <label><span><?= e(t('aof.fournisseur')) ?></span>
        <select name="partner_id" required><?php foreach ($fournisseurs as $f): ?><option value="<?= (int) $f['partner_id'] ?>"><?= e($f['partner_name']) ?></option><?php endforeach; ?></select>
      </label>
    <?php endif; ?>
    <label><span><?= e(t('prt.dureeJours')) ?></span><input type="number" name="jours" value="30" min="1" max="90" required /></label>
    <label><span><?= e(t('prt.mdpFacultatif')) ?></span><input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" /></label>
    <button type="submit" class="btn btn-primary"><?= e(t('prt.creerLien')) ?></button>
  </form>
  <?php if ($liens !== []): ?>
    <div class="table-wrap"><table>
      <thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('prt.expire')) ?></th><th><?= e(t('prt.etat')) ?></th><th class="actions"></th></tr></thead>
      <tbody>
        <?php foreach ($liens as $l): ?>
          <tr>
            <td><?= e(\App\Core\Dates::short(substr((string) $l['created_at'], 0, 10))) ?><?php if (!empty($l['nom'])): ?><div class="cell-sub"><?= e($l['nom']) ?></div><?php endif; ?></td>
            <td><?= e(\App\Core\Dates::short(substr((string) $l['expires_at'], 0, 10))) ?></td>
            <td><?= e(t('prt.statut.' . $l['statut'])) ?></td>
            <td class="actions">
              <?php if ($l['statut'] === 'actif'): ?>
                <form method="POST" action="<?= e($action) ?>/<?= (int) $l['id'] ?>/revoquer">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-danger btn-sm"><?= e(t('prt.revoquer')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
