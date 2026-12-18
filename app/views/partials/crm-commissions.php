<?php
 $csrf = \App\Core\Csrf::field(); $money = static fn ($n): string => number_format((float) $n, 2, ',', "\u{202F}") . ' €'; ?>
<section class="tab-panel" id="commissions">
  <div class="grid-2">
    <div class="card">
      <div class="card-head"><div><h3><?= e(t('comm.taux')) ?></h3><p class="card-sub"><?= e(t('comm.note')) ?></p></div></div>
      <form method="POST" action="/crm/commissions/regles" class="form-grid">
        <?= $csrf ?>
        <label><span><?= e(t('comm.commercial')) ?></span>
          <select name="user_id" required>
            <?php foreach ($vendeurs as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label><span><?= e(t('comm.tauxPct')) ?></span><input type="text" name="rate_pct" inputmode="decimal" required placeholder="5" /></label>
        <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('comm.definir')) ?></button></div>
      </form>
      <?php if ($commissionRegles !== []): ?>
        <ul class="org-list">
          <?php foreach ($commissionRegles as $r): ?>
            <li class="org-item">
              <span><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span>
              <span class="cell-strong"><?= e((string) $r['rate_pct']) ?> %</span>
              <form method="POST" action="/crm/commissions/regles/<?= (int) $r['user_id'] ?>/retirer" class="inline-form" data-confirm="<?= e(t('comm.confirmerRetrait')) ?>">
                <?= $csrf ?>
                <button type="submit" class="btn-link btn-danger-link" aria-label="<?= e(t('common.delete')) ?>">×</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h3><?= e(t('comm.mois')) ?></h3></div>
      <form method="GET" action="/crm" class="inline-form">
        <label><span><?= e(t('comm.periode')) ?></span> <input type="month" name="periode" value="<?= e($commissionPeriode) ?>" /></label>
        <button type="submit" class="btn btn-sm btn-outline"><?= e(t('comm.voir')) ?></button>
      </form>
      <form method="POST" action="/crm/commissions/calculer" class="inline-form">
        <?= $csrf ?>
        <input type="hidden" name="periode" value="<?= e($commissionPeriode) ?>" />
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('comm.calculer')) ?></button>
      </form>
      <p class="hint"><?= e(t('comm.noteCalcul')) ?></p>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3><?= e(t('comm.releve', ['periode' => $commissionPeriode])) ?></h3></div>
    <?php if ($commissionReleve['lignes'] === []): ?>
      <div class="empty-state"><?= e(t('comm.aucune')) ?></div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('comm.commercial')) ?></th><th class="num"><?= e(t('comm.base')) ?></th><th class="num"><?= e(t('comm.aVerser')) ?></th><th class="num"><?= e(t('comm.versee')) ?></th><th class="actions"></th></tr></thead>
          <tbody>
            <?php foreach ($commissionReleve['totaux'] as $x): ?>
              <tr>
                <td class="cell-strong"><?= e($x['nom']) ?></td>
                <td class="num"><?= e($money($x['base'])) ?></td>
                <td class="num"><?= e($money($x['adeverser'])) ?></td>
                <td class="num"><?= e($money($x['versee'])) ?></td>
                <td class="actions">
                  <?php if ($x['adeverser'] > 0): ?>
                    <form method="POST" action="/crm/commissions/verser" class="inline-form" data-confirm="<?= e(t('comm.confirmerVersement', ['nom' => $x['nom'], 'montant' => $money($x['adeverser'])])) ?>">
                      <?= $csrf ?>
                      <input type="hidden" name="periode" value="<?= e($commissionPeriode) ?>" />
                      <input type="hidden" name="user_id" value="<?= (int) $x['user_id'] ?>" />
                      <button type="submit" class="btn btn-sm btn-outline"><?= e(t('comm.marquerVersee')) ?></button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('comm.facture')) ?></th><th><?= e(t('comm.commercial')) ?></th><th class="num"><?= e(t('comm.base')) ?></th><th class="num"><?= e(t('comm.tauxPct')) ?></th><th class="num"><?= e(t('comm.montant')) ?></th><th><?= e(t('common.status')) ?></th><th class="actions"></th></tr></thead>
          <tbody>
            <?php foreach ($commissionReleve['lignes'] as $l): ?>
              <tr<?= $l['status'] === 'Annulée' ? ' class="muted"' : '' ?>>
                <td class="mono"><?= e($l['facture']) ?></td>
                <td><?= e($l['first_name'] . ' ' . $l['last_name']) ?></td>
                <td class="num"><?= e($money($l['base_ht'])) ?></td>
                <td class="num"><?= e((string) $l['rate_pct']) ?> %</td>
                <td class="num"><strong><?= e($money($l['amount'])) ?></strong></td>
                <td><?= e(\App\Core\I18n::status($l['status'])) ?><?= $l['paid_on'] ? ' · ' . e($l['paid_on']) : '' ?></td>
                <td class="actions">
                  <?php if ($l['status'] === 'À verser'): ?>
                    <form method="POST" action="/crm/commissions/<?= (int) $l['id'] ?>/annuler" class="inline-form" data-confirm="<?= e(t('comm.confirmerAnnulation')) ?>">
                      <?= $csrf ?>
                      <button type="submit" class="btn-link btn-danger-link"><?= e(t('common.cancel')) ?></button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
