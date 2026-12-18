<?php
 $dejaChoisies = $brouillon['sections'] ?? null; ?>
<p class="field-hint"><?= e(t('install.sections.lede')) ?></p>
<ul class="pick-list">
  <?php foreach (\App\Core\Sections::GROUPES as $groupe): ?>
    <?php
 $cle = (string) $groupe['cle']; $obligatoire = in_array($cle, \App\Core\SectionsReglages::OBLIGATOIRES, true); $retenue = $dejaChoisies === null ? true : in_array($cle, $dejaChoisies, true); $services = \App\Core\Sections::servicesDe($cle); ?>
    <li class="pick <?= $obligatoire ? 'is-locked' : '' ?>">
      <label class="pick-head" for="sec-<?= e($cle) ?>">
        <input type="checkbox" id="sec-<?= e($cle) ?>" name="sections[]" value="<?= e($cle) ?>"
               <?= $retenue || $obligatoire ? 'checked' : '' ?> <?= $obligatoire ? 'disabled' : '' ?> />
        <span class="pick-name"><?= e(t($groupe['titre'])) ?></span>
        <?php if ($obligatoire): ?>
          <span class="pick-tag"><?= e(t('install.sections.required')) ?></span>
        <?php endif; ?>
      </label>
      <p class="pick-what"><?= e(implode(' · ', array_map(static fn (array $s): string => t($s['titre']), $services))) ?></p>
    </li>
  <?php endforeach; ?>
</ul>
<p class="field-hint"><?= e(t('install.sections.later')) ?></p>
