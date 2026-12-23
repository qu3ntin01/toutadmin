<div class="card">
  <h2><?= e(t('etb.source')) ?></h2>
  <p>
    <?php foreach ($sources as $s): ?>
      <a class="btn btn-sm <?= ($params['s'] ?? '') === $s ? 'btn-primary' : 'btn-outline' ?>" href="/etats?s=<?= e($s) ?>"><?= e(t('etb.src.' . $s)) ?></a>
    <?php endforeach; ?>
  </p>
  <?= \App\Core\View::partial('vues', ['ecran' => 'etats', 'vuesListe' => $vuesListe, 'enCours' => $enCours, 'retour' => '/etats']) ?>
</div>

<?php if (isset($params['s'])): ?>
  <?php
 $options = static function (string $choisi) use ($colonnes): string { $html = '<option value="">—</option>'; foreach (array_keys($colonnes) as $c) { $html .= '<option value="' . e($c) . '"' . ($choisi === $c ? ' selected' : '') . '>' . e(t('etb.col.' . $c)) . '</option>'; } return $html; }; ?>
  <div class="card">
    <form method="GET" action="/etats" class="stack etats-form">
      <input type="hidden" name="s" value="<?= e($params['s']) ?>" />
      <fieldset>
        <legend><?= e(t('etb.colonnes')) ?></legend>
        <?php foreach (array_keys($colonnes) as $c): ?>
          <label class="check-row"><input type="checkbox" name="c_<?= e($c) ?>" value="1" <?= isset($params["c_$c"]) ? 'checked' : '' ?> /><span><?= e(t('etb.col.' . $c)) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <fieldset>
        <legend><?= e(t('etb.filtres')) ?></legend>
        <?php for ($i = 1; $i <= \App\Modules\Etats::FILTRES_MAX; $i++): ?>
          <div class="etats-filtre">
            <select name="f<?= $i ?>c" aria-label="<?= e(t('etb.champ') . " $i") ?>"><?= $options($params["f{$i}c"] ?? '') ?></select>
            <select name="f<?= $i ?>o" aria-label="<?= e(t('etb.operateur') . " $i") ?>">
              <?php foreach (['eq', 'ne', 'contient', 'commence', 'gt', 'ge', 'lt', 'le', 'vide', 'nonvide'] as $o): ?>
                <option value="<?= $o ?>" <?= ($params["f{$i}o"] ?? '') === $o ? 'selected' : '' ?>><?= e(isset(\App\Modules\Etats::SIGNES[$o]) ? str_replace(['<>', '>=', '<='], ['≠', '≥', '≤'], \App\Modules\Etats::SIGNES[$o]) : t('etb.op.' . $o)) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="f<?= $i ?>v" value="<?= e($params["f{$i}v"] ?? '') ?>" maxlength="100" aria-label="<?= e(t('etb.valeur') . " $i") ?>" />
          </div>
        <?php endfor; ?>
        <p class="muted"><?= e(t('etb.aide')) ?></p>
      </fieldset>
      <label><span><?= e(t('etb.regrouper')) ?></span><select name="g"><?= $options($params['g'] ?? '') ?></select></label>
      <label><span><?= e(t('etb.mesure')) ?></span>
        <select name="m">
          <option value="">—</option>
          <?php foreach (\App\Modules\Etats::MESURES as $m): ?><option value="<?= $m ?>" <?= ($params['m'] ?? '') === $m ? 'selected' : '' ?>><?= e(t('etb.mesure.' . $m)) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('etb.champ')) ?></span>
        <select name="a">
          <option value="">—</option>
          <?php foreach ($colonnes as $c => $d): if ($d['type'] !== 'nombre') { continue; } ?><option value="<?= e($c) ?>" <?= ($params['a'] ?? '') === $c ? 'selected' : '' ?>><?= e(t('etb.col.' . $c)) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label><span><?= e(t('etb.tri')) ?></span><select name="tri"><?= $options($params['tri'] ?? '') ?></select></label>
      <label class="check-row"><input type="checkbox" name="sens" value="desc" <?= ($params['sens'] ?? '') === 'desc' ? 'checked' : '' ?> /><span><?= e(t('etb.decroissant')) ?></span></label>
      <button type="submit" class="btn btn-primary"><?= e(t('etb.afficher')) ?></button>
    </form>
  </div>

  <div class="card">
    <?php if (!$resultat['ok']): ?>
      <div class="flash flash-error"><?= e(t($resultat['message'])) ?></div>
    <?php else: ?>
      <?php if ($resultat['ignore']): ?><div class="flash flash-error"><?= e(t('etb.ignore')) ?></div><?php endif; ?>
      <?php if ($resultat['tronque']): ?><p class="muted"><?= e(t('etb.tronque', ['n' => count($resultat['lignes'])])) ?></p><?php endif; ?>
      <?php if (!$resultat['ignore']): ?><p><a class="btn btn-sm btn-outline" href="/etats/export.csv?<?= e($enCours) ?>"><?= e(t('etb.exporter')) ?></a></p><?php endif; ?>
      <?php if ($resultat['lignes'] === []): ?>
        <div class="empty-state"><?= e(t('etb.aucune')) ?></div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><?php foreach ($resultat['colonnes'] as $c): ?><th><?= e(\App\Modules\Etats::entete($c, static fn (string $k): string => t($k))) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
              <?php foreach ($resultat['lignes'] as $l): ?>
                <tr><?php foreach ($l as $v): ?><td><?= e($v === null || $v === '' ? '—' : (string) $v) ?></td><?php endforeach; ?></tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
<?php endif; ?>
