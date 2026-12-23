<?php
 $champsDuBloc = isset($champs) && is_array($champs) ? $champs : []; ?>
<?php if ($champsDuBloc !== []): ?>
  <form method="POST" action="<?= e($action) ?>" class="form-grid">
    <?= \App\Core\Csrf::field() ?>
    <div class="span-2">
      <h4 class="section-label"><?= e(t('champs.title')) ?></h4>
      <?= \App\Core\View::partial('champs-perso', ['champs' => $champsDuBloc]) ?>
    </div>
    <div class="span-2"><button type="submit" class="btn btn-outline btn-block"><?= e(t('common.save')) ?></button></div>
  </form>
<?php endif; ?>
