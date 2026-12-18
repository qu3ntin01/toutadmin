<?php
 $etat = \App\Modules\Licence::etat(); $admin = ($utilisateur['role'] ?? '') === 'admin'; ?>
<?php if ($etat['phase'] !== \App\Modules\Licence::VALIDE): ?>
  <?php if ($etat['phase'] === \App\Modules\Licence::SURSIS): ?>
    <?php  ?>
    <div class="flash flash-warning licence-banner" role="alert">
      <span>
        <strong><?= e(t('licence.sursisTitle')) ?></strong>
        <?= e(t('licence.sursisBody', ['heures' => (string) ($etat['heures_de_sursis'] ?? 0)])) ?>
      </span>
      <?php if ($admin): ?><a href="/licence" class="btn btn-sm"><?= e(t('licence.open')) ?></a><?php endif; ?>
    </div>
  <?php elseif ($etat['phase'] === \App\Modules\Licence::GRACE): ?>
    <div class="flash flash-warning licence-banner" role="status">
      <span>
        <strong><?= e(t('licence.graceTitle')) ?></strong>
        <?= e(t('licence.graceBody', ['jours' => (string) ($etat['jours_de_grace'] ?? 0)])) ?>
      </span>
      <?php if ($admin): ?><a href="/licence" class="btn btn-sm"><?= e(t('licence.open')) ?></a><?php endif; ?>
    </div>
  <?php else: ?>
    <?php  ?>
    <div class="flash flash-error licence-banner" role="alert">
      <span>
        <strong><?= e(t('licence.readOnlyTitle')) ?></strong>
        <?= e(t('licence.readOnlyBody')) ?>
      </span>
      <?php if ($admin): ?><a href="/licence" class="btn btn-sm"><?= e(t('licence.open')) ?></a><?php endif; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
