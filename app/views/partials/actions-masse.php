<?php
 $masseId = 'masse-' . $masseObjet; ?>
<form id="<?= e($masseId) ?>" method="post" action="/actions-masse" class="masse">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="objet" value="<?= e($masseObjet) ?>" />
  <div class="masse-head">
    <strong><?= e(t('masse.title')) ?></strong>
    <span class="cell-sub" data-masse-count data-masse-label="<?= e(t('masse.selection')) ?>"><?= e(t('masse.hint')) ?></span>
  </div>
  <div class="masse-actions">
    <?php foreach ($masseActions as $acte): ?>
      <div class="masse-act">
        <?php if ($acte['champ'] !== null): ?>
          <select name="valeur_<?= e($acte['champ']) ?>" aria-label="<?= e(t('masse.action.' . $acte['cle'])) ?>">
            <?php foreach ($acte['options'] as $option): ?>
              <option value="<?= e((string) $option['valeur']) ?>"><?= e((string) $option['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <button type="submit" name="action" value="<?= e($acte['cle']) ?>" class="btn btn-sm btn-outline">
          <?= e(t('masse.action.' . $acte['cle'])) ?>
        </button>
      </div>
    <?php endforeach; ?>
  </div>
</form>
