<?php
$csrf = \App\Core\Csrf::field(); $nomsEtats = []; foreach ($etatsEnregistres as $v) { $nomsEtats['etat:' . $v['id']] = t('etb.section', ['nom' => $v['nom']]); } $libelleSection = static fn (string $s): string => str_starts_with($s, 'etat:') ? ($nomsEtats[$s] ?? '—') : t('prt.section.' . $s); ?>
<?php if (!$pret): ?><div class="flash flash-error"><?= e(t('prt.smtpAbsent')) ?></div><?php endif; ?>

<div class="card">
  <h2><?= e(t('prt.nouveauRapport')) ?></h2>
  <form method="POST" action="/rapports" class="form-grid">
    <?= $csrf ?>
    <label><span><?= e(t('prt.frequence')) ?></span>
      <select name="frequency">
        <?php foreach (\App\Modules\Rapports::FREQUENCIES as $f): ?><option value="<?= e($f) ?>"><?= e(t('prt.freq.' . $f)) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label><span><?= e(t('prt.jourSemaine')) ?></span><input type="number" name="jour_semaine" value="1" min="1" max="7" /></label>
    <label><span><?= e(t('prt.jourMois')) ?></span><input type="number" name="jour_mois" value="1" min="1" max="28" /></label>
    <?php foreach (\App\Modules\Rapports::SECTIONS as $s): ?>
      <label class="check-row"><input type="checkbox" name="sections[]" value="<?= e($s) ?>" /><span><?= e(t('prt.section.' . $s)) ?></span></label>
    <?php endforeach; ?>
    <?php foreach ($nomsEtats as $cle => $libelle): ?>
      <label class="check-row"><input type="checkbox" name="sections[]" value="<?= e($cle) ?>" /><span><?= e($libelle) ?></span></label>
    <?php endforeach; ?>
    <label><span><?= e(t('prt.destinataires')) ?></span>
      <select name="recipients[]" multiple size="6" required>
        <?php foreach ($personnes as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['last_name'] . ' ' . $p['first_name'] . ' — ' . $p['email']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn btn-primary"><?= e(t('prt.planifier')) ?></button>
  </form>
</div>

<div class="card">
  <h2><?= e(t('prt.rapports')) ?> <span class="muted">(<?= count($rapports) ?>)</span></h2>
  <?php if ($rapports === []): ?>
    <div class="empty-state"><?= e(t('prt.aucunRapport')) ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('prt.frequence')) ?></th><th><?= e(t('prt.synthese')) ?></th><th><?= e(t('prt.destinataires')) ?></th><th><?= e(t('prt.dernierEnvoi')) ?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rapports as $r): ?>
            <tr>
              <td><?= e(t('prt.freq.' . $r['frequency'])) ?> · <?= (int) $r['send_day'] ?></td>
              <td><?= e(implode(', ', array_map($libelleSection, $r['sections']))) ?></td>
              <td><?= e(implode(', ', array_column($r['recipients'], 'email'))) ?></td>
              <td><?= $r['last_run_at'] ? e(substr(str_replace('T', ' ', (string) $r['last_run_at']), 0, 16)) . ' UTC · ' . (int) $r['last_sent'] . ' / ' . ((int) $r['last_sent'] + (int) $r['last_failed']) : '—' ?></td>
              <td>
                <form method="POST" action="/rapports/<?= (int) $r['id'] ?>/supprimer" data-confirm="<?= e(t('prt.confirmerSuppression')) ?>">
                  <?= $csrf ?>
                  <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <h2><?= e(t('prt.serveurEnvoi')) ?></h2>
  <form method="POST" action="/rapports/envoi" class="form-grid">
    <?= $csrf ?>
    <label><span><?= e(t('emp.smtpServer')) ?></span><input type="text" name="host" value="<?= e($smtp['host']) ?>" maxlength="200" /></label>
    <label><span><?= e(t('emp.smtpPort')) ?></span><input type="number" name="port" value="<?= (int) $smtp['port'] ?>" min="1" max="65535" required /></label>
    <label><span><?= e(t('prt.securite')) ?></span>
      <select name="security">
        <?php foreach (['starttls', 'tls', 'aucune'] as $s): ?><option value="<?= e($s) ?>" <?= $smtp['security'] === $s ? 'selected' : '' ?>><?= e($s === 'aucune' ? t('prt.sansChiffrement') : strtoupper($s)) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label><span><?= e(t('prt.identifiant')) ?></span><input type="text" name="user" value="<?= e($smtp['user']) ?>" maxlength="200" autocomplete="off" /></label>
    <label><span><?= e(t('auth.password')) ?></span><input type="password" name="password" autocomplete="new-password" placeholder="<?= $smtp['password'] ? '••••••••' : '' ?>" /></label>
    <label><span><?= e(t('prt.expediteur')) ?></span><input type="email" name="from" value="<?= e($smtp['from']) ?>" maxlength="200" /></label>
    <button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button>
  </form>
</div>
