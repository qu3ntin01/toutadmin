<?php
 $brouillon = $brouillon ?? []; $espace = \App\Core\Settings::adresseManager(); $vitrine = \App\Core\Settings::adresseSite(); ?>
<label class="install-field">
  <span><?= e(t('licence.install.key')) ?></span>
  <input name="licence_cle" value="<?= e((string) ($brouillon['licence_cle'] ?? '')) ?>" autocomplete="off" autofocus>
  <span class="field-hint"><?= e(t('licence.install.keyHint')) ?></span>
</label>

<?php
 ?>
<?php if ($espace !== '' || $vitrine !== ''): ?>
  <ul class="licence-liens" data-licence-liens
      data-manager="<?= e($espace) ?>"
      data-edition="php"
      data-labels="<?= e((string) json_encode([ 'opening' => t('licence.install.linkOpening'), 'blocked' => t('licence.install.linkBlocked'), 'received' => t('licence.install.linkReceived'), ], JSON_UNESCAPED_UNICODE)) ?>">
    <?php
 ?>
    <?php if ($espace !== ''): ?>
      <li>
        <a href="<?= e($espace) ?>/installeur" target="_blank" data-licence-fenetre="/installeur">
          <span class="licence-lien-titre"><?= e(t('licence.install.linkMine')) ?></span>
          <span class="licence-lien-quoi"><?= e(t('licence.install.linkMineWhat')) ?></span>
        </a>
      </li>
      <li>
        <a href="<?= e($espace) ?>/installeur/gratuite" target="_blank" data-licence-fenetre="/installeur/gratuite">
          <span class="licence-lien-titre"><?= e(t('licence.install.linkFree')) ?></span>
          <span class="licence-lien-quoi"><?= e(t('licence.install.linkFreeWhat')) ?></span>
        </a>
      </li>
    <?php endif; ?>
    <?php if ($vitrine !== ''): ?>
      <li>
        <a href="<?= e($vitrine) ?>/tarifs.html" target="_blank" rel="noopener noreferrer">
          <span class="licence-lien-titre"><?= e(t('licence.install.linkOffers')) ?></span>
          <span class="licence-lien-quoi"><?= e(t('licence.install.linkOffersWhat')) ?></span>
        </a>
      </li>
    <?php endif; ?>
  </ul>
<?php endif; ?>

<?php  ?>

<label class="install-field">
  <span><?= e(t('licence.publicAddress')) ?></span>
  <input name="licence_adresse" value="<?= e((string) ($brouillon['licence_adresse'] ?? '')) ?>" placeholder="https://portail.entreprise.fr">
  <span class="field-hint"><?= e(t('licence.publicAddressHint')) ?></span>
</label>

<details class="install-details">
  <summary><?= e(t('licence.install.offlineSwitch')) ?></summary>
  <label class="install-field">
    <span><?= e(t('licence.offlineToken')) ?></span>
    <textarea name="licence_jeton" rows="5" placeholder="eyJ2IjoxLCJpZCI6…"><?= e((string) ($brouillon['licence_jeton'] ?? '')) ?></textarea>
    <span class="field-hint"><?= e(t('licence.offlineTokenHint')) ?></span>
  </label>
</details>

<?php
 $faite = !empty($brouillon['licence_verifiee']); ?>
<div class="licence-check<?= $faite ? ' is-ok' : '' ?>" data-licence-check
     data-labels="<?= e((string) json_encode([ 'checking' => t('licence.install.verifying'), 'valid' => t('licence.install.valid'), 'invalid' => t('licence.install.invalid'), 'bound' => t('licence.install.bound'), 'members' => t('licence.install.validMembers'), 'unreachable' => t('licence.install.unreachable'), 'unreachableDetail' => t('licence.install.unreachableDetail'), ], JSON_UNESCAPED_UNICODE)) ?>">
  <p class="licence-check-say" data-licence-say role="status" aria-live="polite"><?php
 if ($faite) { echo e(t('licence.install.valid')) . ' ' . e(t('licence.install.validMembers', ['membres' => (string) ($brouillon['licence_membres'] ?? 0)])); } ?></p>
</div>

<?php  ?>
<button type="submit" name="passer" value="1" class="btn btn-quiet install-skip" data-licence-skip>
  <?= e(t('licence.install.skip')) ?>
</button>
<span class="field-hint"><?= e(t('licence.install.skipHint')) ?></span>
