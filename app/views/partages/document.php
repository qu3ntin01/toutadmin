<?php
$csrf = \App\Core\Csrf::field(); $base = '/partages/documents/' . (int) $document['id']; ?>
<?php if ($lien !== null): ?>
  <div class="card">
    <h2><?= e(t('prt.lienCree')) ?></h2>
    <p class="muted"><?= e(t('prt.lienUneFois')) ?></p>
    <input type="text" readonly value="<?= e($lien) ?>" />
  </div>
<?php endif; ?>

<div class="card">
  <h2><?= e(t('prt.fichier')) ?></h2>
  <p class="cell-sub"><?= e($document['original_name'] ?: t('prt.aucunFichier')) ?></p>
  <form method="POST" action="<?= $base ?>/fichier" enctype="multipart/form-data" class="inline-form">
    <?= $csrf ?>
    <input type="file" name="fichier" accept=".pdf,.docx,.png,.jpg,.jpeg" required />
    <button type="submit" class="btn btn-sm"><?= e(t('prt.joindre')) ?></button>
  </form>
</div>

<?php if (!empty($document['file_name'])): ?>
  <div class="card">
    <h2><?= e(t('prt.nouveauLien')) ?></h2>
    <form method="POST" action="<?= $base ?>/liens" class="form-grid">
      <?= $csrf ?>
      <label><span><?= e(t('prt.dureeJours')) ?></span><input type="number" name="jours" value="7" min="1" max="<?= \App\Modules\Partages::DUREE_MAX_JOURS ?>" required /></label>
      <label><span><?= e(t('prt.mdpFacultatif')) ?></span><input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" /></label>
      <button type="submit" class="btn btn-primary"><?= e(t('prt.creerLien')) ?></button>
    </form>
  </div>
<?php endif; ?>

<div class="card">
  <h2><?= e(t('prt.liens')) ?> <span class="muted">(<?= count($shares) ?>)</span></h2>
  <?php if ($shares === []): ?>
    <div class="empty-state"><?= e(t('prt.aucunLien')) ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('prt.expire')) ?></th><th><?= e(t('prt.etat')) ?></th><th><?= e(t('prt.journal')) ?></th><th></th></tr></thead>
        <tbody>
          <?php foreach ($shares as $share): ?>
            <tr>
              <td><?= e(substr((string) $share['created_at'], 0, 16)) ?> UTC</td>
              <td><?= e(substr(str_replace('T', ' ', (string) $share['expires_at']), 0, 16)) ?> UTC</td>
              <td><?= e(t('prt.statut.' . $share['statut'])) ?><?= $share['password_hash'] !== '' ? ' · ' . e(t('auth.password')) : '' ?></td>
              <td>
                <?= count($share['downloads']) ?>
                <?php foreach ($share['downloads'] as $d): ?>
                  <div class="cell-sub"><?= e(substr(str_replace('T', ' ', (string) $d['downloaded_at']), 0, 16)) ?> UTC · <?= e($d['ip']) ?> · <?= e($d['user_agent']) ?></div>
                <?php endforeach; ?>
              </td>
              <td>
                <?php if ($share['statut'] === 'actif'): ?>
                  <form method="POST" action="<?= $base ?>/liens/<?= (int) $share['id'] ?>/revoquer">
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-sm btn-danger"><?= e(t('prt.revoquer')) ?></button>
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
