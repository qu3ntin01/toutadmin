<?php
 $vuesDeLEcran = isset($vuesListe) && is_array($vuesListe) ? $vuesListe : []; $moi = \App\Core\Session::get('user'); $csrf = \App\Core\Csrf::field(); $retourLocal = isset($retour) ? (string) $retour : '/'; ?>
<div class="saved-views" data-saved-views>
  <?php if ($vuesDeLEcran !== []): ?>
    <ul class="saved-views-list">
      <?php foreach ($vuesDeLEcran as $v): ?>
        <li class="saved-view">
          <a href="/vues/<?= (int) $v['id'] ?>/ouvrir" class="saved-view-link"><?= e($v['nom']) ?></a>
          <?php if ($v['partagee'] && !$v['miennes']): ?><span class="saved-view-meta"><?= e($v['auteur']) ?></span><?php endif; ?>
          <?php if ($v['partagee'] && $v['miennes']): ?><span class="saved-view-meta"><?= e(t('vues.partagee')) ?></span><?php endif; ?>
          <?php if ($v['miennes'] || ($moi && ($moi['role'] ?? '') === 'admin')): ?>
            <form method="POST" action="/vues/<?= (int) $v['id'] ?>/supprimer" class="saved-view-del" data-confirm="<?= e(t('vues.confirmSuppr')) ?>">
              <?= $csrf ?>
              <input type="hidden" name="retour" value="<?= e($retourLocal) ?>" />
              <button type="submit" class="btn-link btn-danger-link" aria-label="<?= e(t('vues.supprimer')) ?>">×</button>
            </form>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
  <?php if (!empty($enCours)): ?>
    <form method="POST" action="/vues" class="saved-views-form">
      <?= $csrf ?>
      <input type="hidden" name="ecran" value="<?= e((string) $ecran) ?>" />
      <input type="hidden" name="filtres" value="<?= e((string) $enCours) ?>" />
      <input type="hidden" name="retour" value="<?= e($retourLocal) ?>" />
      <input type="text" name="nom" maxlength="80" required placeholder="<?= e(t('vues.nomPlaceholder')) ?>" aria-label="<?= e(t('vues.nomPlaceholder')) ?>" />
      <label class="check-row"><input type="checkbox" name="partagee" value="1" /> <span><?= e(t('vues.partager')) ?></span></label>
      <button type="submit" class="btn btn-sm btn-outline"><?= e(t('vues.enregistrer')) ?></button>
    </form>
  <?php endif; ?>
</div>
