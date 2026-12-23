<?php
 $fil = isset($commentaires) && is_array($commentaires) ? $commentaires : []; $gens = isset($mentionnables) && is_array($mentionnables) ? $mentionnables : []; $moi = \App\Core\Session::get('user'); $retourLocal = isset($retour) ? (string) $retour : '/'; $csrf = \App\Core\Csrf::field(); $liste = []; foreach ($gens as $p) { $liste[] = ['id' => (int) $p['id'], 'nom' => trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))]; } $dataMentions = rawurlencode(json_encode($liste, JSON_UNESCAPED_UNICODE)); ?>
<section class="card comments" data-comments>
  <div class="card-head">
    <h3><?= e(t('commentaires.titre')) ?><?php if ($fil !== []): ?> <span class="pill"><?= count($fil) ?></span><?php endif; ?></h3>
  </div>
  <div class="card-body">
    <?php if ($fil === []): ?>
      <p class="empty-state"><?= e(t('commentaires.aucun')) ?></p>
    <?php else: ?>
      <ul class="comment-list">
        <?php foreach ($fil as $c): ?>
          <?php $nom = $c['authorName'] ?? '?'; ?>
          <li class="comment" id="comment-<?= (int) $c['id'] ?>">
            <span class="comment-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($nom, 0, 1))) ?></span>
            <div class="comment-body">
              <div class="comment-meta">
                <span class="comment-author"><?= e($nom) ?></span>
                <span class="comment-date"><?= e(\App\Core\Dates::moment((string) $c['created_at'])) ?></span>
                <?php if (!empty($c['edited_at'])): ?><span class="comment-edited">· <?= e(t('commentaires.modifie')) ?></span><?php endif; ?>
              </div>
              <div class="comment-text"><?= e($c['body']) ?></div>
              <?php if ($moi && ((int) $c['author_id'] === (int) $moi['id'] || ($moi['role'] ?? '') === 'admin')): ?>
                <div class="comment-actions">
                  <form method="POST" action="/commentaires/<?= (int) $c['id'] ?>/supprimer" data-confirm="<?= e(t('commentaires.confirmSuppr')) ?>">
                    <?= $csrf ?>
                    <input type="hidden" name="retour" value="<?= e($retourLocal) ?>" />
                    <button type="submit" class="btn-link btn-danger-link"><?= e(t('commentaires.supprimer')) ?></button>
                  </form>
                </div>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <form method="POST" action="/commentaires" class="comment-form" data-comment-form>
      <?= $csrf ?>
      <input type="hidden" name="objet" value="<?= e((string) $entity) ?>" />
      <input type="hidden" name="record_id" value="<?= (int) $entityId ?>" />
      <input type="hidden" name="retour" value="<?= e($retourLocal) ?>" />
      <input type="hidden" name="mentions" value="" data-comment-mentions />
      <textarea name="body" rows="2" maxlength="4000" class="comment-input"
                placeholder="<?= e(t('commentaires.placeholder')) ?>"
                data-mentionnables="<?= e($dataMentions) ?>"></textarea>
      <div class="comment-form-actions">
        <button type="submit" class="btn btn-primary btn-sm"><?= e(t('commentaires.envoyer')) ?></button>
      </div>
    </form>
  </div>
</section>
