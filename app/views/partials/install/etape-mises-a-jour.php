<?php
 $brouillon = $brouillon ?? []; ?>
<?php  ?>

<div class="licence-check" data-maj-check
     data-labels="<?= e((string) json_encode([ 'checking' => t('install.maj.checking'), 'uptodate' => t('install.maj.uptodate'), 'behind' => t('install.maj.behind'), 'unreachable' => t('install.maj.unreachable'), 'unreachableDetail' => t('install.maj.unreachableDetail'), 'posing' => t('install.maj.posing'), 'posed' => t('install.maj.posed'), 'failed' => t('install.maj.failed'), 'needKey' => t('install.maj.needKey'), ], JSON_UNESCAPED_UNICODE)) ?>">
  <p class="licence-check-say" data-maj-say role="status" aria-live="polite"></p>
</div>

<?php  ?>
<label class="install-field" data-maj-cle hidden>
  <span><?= e(t('licence.install.key')) ?></span>
  <input name="licence_cle" value="<?= e((string) ($brouillon['licence_cle'] ?? '')) ?>" autocomplete="off">
  <span class="field-hint"><?= e(t('install.maj.needKeyHint')) ?></span>
</label>
