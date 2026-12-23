<?php
 $enCours = \App\Modules\Emprunt::encours(); ?>
<?php if ($enCours !== null): ?>
  <div class="flash flash-warning emprunt-banner" role="alert">
    <span>
      <strong><?= e(t('emprunt.bannerTitle')) ?></strong>
      <?= e(t('emprunt.bannerBody', [ 'par' => $enCours['parLabel'], 'minutes' => $enCours['minutesRestantes'], ])) ?>
    </span>
    <form method="POST" action="/emprunt/retour" class="inline-form">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-sm"><?= e(t('emprunt.back')) ?></button>
    </form>
  </div>
<?php endif; ?>
