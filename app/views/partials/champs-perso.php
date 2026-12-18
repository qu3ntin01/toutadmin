<?php
 $champsARendre = isset($champs) && is_array($champs) ? $champs : []; ?>
<?php if ($champsARendre !== []): ?>
  <div class="champs-perso">
    <?php foreach ($champsARendre as $c): ?>
      <?php $nom = 'perso_' . (int) $c['id']; ?>
      <?php if ($c['type'] === 'booleen'): ?>
        <label class="check">
          <input type="checkbox" name="<?= e($nom) ?>" value="1"<?= $c['valeur'] === '1' ? ' checked' : '' ?>>
          <span>
            <?= e($c['libelle']) ?>
            <?php if ($c['aide'] !== ''): ?><span class="cell-sub"><?= e($c['aide']) ?></span><?php endif; ?>
          </span>
        </label>
      <?php else: ?>
        <label>
          <span><?= e($c['libelle']) ?><?= !empty($c['obligatoire']) ? ' *' : '' ?></span>
          <?php if ($c['type'] === 'texte_long'): ?>
            <textarea name="<?= e($nom) ?>" rows="4"<?= !empty($c['obligatoire']) ? ' required' : '' ?>><?= e($c['valeur']) ?></textarea>
          <?php elseif ($c['type'] === 'liste'): ?>
            <select name="<?= e($nom) ?>"<?= !empty($c['obligatoire']) ? ' required' : '' ?>>
              <option value=""><?= e(t('champs.pick')) ?></option>
              <?php foreach ($c['choixListe'] as $choix): ?>
                <option value="<?= e($choix) ?>"<?= $c['valeur'] === $choix ? ' selected' : '' ?>><?= e($choix) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <?php  ?>
            <input
              type="<?= $c['type'] === 'date' ? 'date' : ($c['type'] === 'lien' ? 'url' : 'text') ?>"
              name="<?= e($nom) ?>"
              value="<?= e($c['valeur']) ?>"
              <?= $c['type'] === 'montant' || $c['type'] === 'nombre' ? ' inputmode="decimal"' : '' ?>
              <?= !empty($c['obligatoire']) ? ' required' : '' ?>>
          <?php endif; ?>
          <?php if ($c['aide'] !== ''): ?><span class="hint"><?= e($c['aide']) ?></span><?php endif; ?>
        </label>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
