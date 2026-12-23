<?php
 $ici = \App\Modules\Societes::courante(); $ouvertes = $ici === null ? [] : \App\Modules\Societes::accessibles(\App\Core\Session::get('user')); ?>
<?php if ($ici !== null && count($ouvertes) > 1): ?>
  <form method="POST" action="/societes/choisir" class="societe-selecteur">
    <?= \App\Core\Csrf::field() ?>
    <label>
      <span class="sr-only"><?= e(t('societes.switch')) ?></span>
      <?php  ?>
      <select name="societe_id" aria-label="<?= e(t('societes.switch')) ?>">
        <?php foreach ($ouvertes as $societe): ?>
          <option value="<?= (int) $societe['id'] ?>"<?= (int) $societe['id'] === (int) $ici['id'] ? ' selected' : '' ?>>
            <?= e($societe['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn btn-sm"><?= e(t('societes.switch')) ?></button>
  </form>
<?php endif; ?>
