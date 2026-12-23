<?php
 $csrf = \App\Core\Csrf::field(); $jour = static fn (?string $iso): string => $iso ? $iso : '—'; ?>
<section class="tab-panel" id="appels">
  <div class="card">
    <div class="card-head"><h3><?= e(t('aof.liste')) ?> <span class="muted">(<?= count($appelsListe) ?>)</span></h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('common.reference')) ?></th><th><?= e(t('aof.objet')) ?></th><th><?= e(t('aof.limite')) ?></th><th><?= e(t('aof.lignes')) ?></th><th><?= e(t('aof.fournisseurs')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($appelsListe as $a): ?>
            <tr>
              <td class="cell-strong mono"><a href="/stock/appels-offres/<?= (int) $a['id'] ?>"><?= e($a['reference']) ?></a></td>
              <td><?= e($a['title']) ?></td>
              <td class="cell-sub nowrap"><?= e($jour($a['due_on'])) ?></td>
              <td class="cell-sub"><?= (int) $a['nb_lignes'] ?></td>
              <td class="cell-sub"><?= (int) $a['nb_fournisseurs'] ?></td>
              <td><span class="tag <?= $a['status'] === 'attribue' ? 'tag-success' : ($a['status'] === 'ouvert' ? 'tag-warning' : '') ?>"><?= e(t('aof.statut.' . $a['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($appelsListe === []): ?><tr><td colspan="6" class="cell-sub"><?= e(t('aof.aucun')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3><?= e(t('aof.nouveau')) ?></h3><p class="card-sub"><?= e(t('aof.note')) ?></p></div></div>
    <form method="POST" action="/stock/appels-offres" class="form-grid">
      <?= $csrf ?>
      <label class="span-2"><span><?= e(t('aof.objet')) ?></span><input type="text" name="title" required maxlength="160" /></label>
      <label><span><?= e(t('aof.limite')) ?></span><input type="date" name="due_on" /></label>
      <label class="span-2"><span><?= e(t('common.notes')) ?></span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
      <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('common.create')) ?></button></div>
    </form>
  </div>
</section>

<section class="tab-panel" id="inventaires">
  <div class="card">
    <div class="card-head"><h3><?= e(t('invt.liste')) ?> <span class="muted">(<?= count($inventairesListe) ?>)</span></h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('common.reference')) ?></th><th><?= e(t('invt.libelle')) ?></th><th><?= e(t('invt.entrepot')) ?></th><th><?= e(t('invt.avancement')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($inventairesListe as $c): ?>
            <tr>
              <td class="cell-strong mono"><a href="/stock/inventaires/<?= (int) $c['id'] ?>"><?= e($c['reference']) ?></a></td>
              <td><?= e($c['label']) ?></td>
              <td class="cell-sub"><?= e($c['warehouse_code'] ?: '—') ?></td>
              <td class="cell-sub"><?= (int) $c['nb_comptees'] ?> / <?= (int) $c['nb_lignes'] ?></td>
              <td><span class="tag <?= $c['status'] === 'valide' ? 'tag-success' : ($c['status'] === 'encours' ? 'tag-warning' : '') ?>"><?= e(t('invt.statut.' . $c['status'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if ($inventairesListe === []): ?><tr><td colspan="5" class="cell-sub"><?= e(t('invt.aucun')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><div><h3><?= e(t('invt.nouveau')) ?></h3><p class="card-sub"><?= e(t('invt.note')) ?></p></div></div>
    <form method="POST" action="/stock/inventaires" class="form-grid">
      <?= $csrf ?>
      <label><span><?= e(t('invt.libelle')) ?></span><input type="text" name="label" required maxlength="120" /></label>
      <label><span><?= e(t('invt.entrepot')) ?></span>
        <select name="warehouse_id"><option value="">—</option>
          <?php foreach ($entrepotsListe as $w): if ((int) $w['active'] !== 1) { continue; } ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?> — <?= e($w['name']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="span-2"><span><?= e(t('invt.articles')) ?></span>
        <select name="item_ids[]" multiple size="8">
          <?php foreach ($items as $i): if ((int) $i['active'] !== 1) { continue; } ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <div class="span-2"><button type="submit" class="btn btn-primary btn-block"><?= e(t('invt.ouvrir')) ?></button></div>
    </form>
  </div>
</section>
