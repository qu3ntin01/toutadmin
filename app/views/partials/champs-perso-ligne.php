<?php
 $champsDeLaLigne = isset($champs) && is_array($champs) ? $champs : []; ?>
<?php if ($champsDeLaLigne !== []): ?>
  <tr class="row-detail">
    <td colspan="<?= (int) $colonnes ?>">
      <details class="disclosure">
        <summary><?= e(t('champs.title')) ?></summary>
        <form method="POST" action="<?= e($action) ?>" class="form-grid">
          <?= \App\Core\Csrf::field() ?>
          <div class="span-2"><?= \App\Core\View::partial('champs-perso', ['champs' => $champsDeLaLigne]) ?></div>
          <div class="span-2"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('common.save')) ?></button></div>
        </form>
      </details>
    </td>
  </tr>
<?php endif; ?>
