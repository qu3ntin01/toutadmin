<?php
 $csrf = \App\Core\Csrf::field(); $statutLot = ['perime' => 'tag-danger', 'bientot' => 'tag-warn', 'ok' => 'tag-success', 'sans-date' => '']; $articlesActifs = array_values(array_filter($items, static fn (array $i): bool => (int) $i['active'] === 1)); $entrepotsActifs = array_values(array_filter($entrepotsListe, static fn (array $w): bool => (int) $w['active'] === 1)); $nb = static fn ($n): string => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); ?>
<section class="tab-panel" id="entrepots">
  <?php if ($ecartsListe !== []): ?>
    <div class="flash flash-error">
      <strong><?= e(t('ent.ecartsTitre')) ?></strong>
      <?= e(t('ent.ecartsNote')) ?>
      <ul>
        <?php foreach ($ecartsListe as $x): ?><li><?= e($x['label']) ?> — <?= e(t('ent.ecartLigne', ['total' => $nb($x['total']), 'range' => $nb($x['range'])])) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($echeancesListe !== []): ?>
    <div class="card">
      <div class="card-head"><h3><?= e(t('ent.peremptions')) ?> <span class="muted">(<?= count($echeancesListe) ?>)</span></h3></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('stk.item')) ?></th><th><?= e(t('ent.lot')) ?></th><th><?= e(t('ent.expiration')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($echeancesListe as $l): ?>
              <tr>
                <td><?= e($l['item_label']) ?></td>
                <td class="mono"><a href="/stock?lot=<?= e(rawurlencode($l['code'])) ?>#entrepots"><?= e($l['code']) ?></a></td>
                <td><?= e($l['expiry_date']) ?></td>
                <td class="num"><?= e($nb($l['quantity'])) ?> <?= e((string) $l['unit']) ?></td>
                <td><span class="tag <?= e($statutLot[$l['statut']] ?? '') ?>"><?= e(t('ent.statut.' . $l['statut'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <div class="grid-2">
    <div class="card">
      <div class="card-head"><div><h3><?= e(t('ent.nouvelEntrepot')) ?></h3><p class="card-sub"><?= e(t('ent.note')) ?></p></div></div>
      <form method="POST" action="/stock/entrepots" class="form-grid">
        <?= $csrf ?>
        <label><span><?= e(t('common.code')) ?></span><input type="text" name="code" required maxlength="20" pattern="[A-Za-z0-9._\-]{1,20}" placeholder="PAR" /></label>
        <label><span><?= e(t('common.name')) ?></span><input type="text" name="name" required maxlength="120" placeholder="Entrepôt de Paris" /></label>
        <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('ent.creer')) ?></button></div>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><h3><?= e(t('ent.tracer')) ?></h3></div>
      <form method="GET" action="/stock" class="inline-form">
        <label><span><?= e(t('ent.codeLotOuSerie')) ?></span> <input type="text" name="lot" value="<?= e($tracabiliteCode) ?>" maxlength="40" /></label>
        <button type="submit" class="btn btn-sm btn-outline"><?= e(t('ent.voirHistoire')) ?></button>
      </form>
    </div>
  </div>

  <?php if ($tracabiliteCode !== ''): ?>
    <div class="card">
      <div class="card-head"><h3><?= e(t('ent.histoireDe', ['code' => $tracabiliteCode])) ?></h3></div>
      <?php if ($tracabilite === []): ?>
        <div class="empty-state"><?= e(t('ent.aucuneHistoire')) ?></div>
      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('stk.item')) ?></th><th><?= e(t('ent.mouvement')) ?></th><th><?= e(t('ent.lieu')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th><th><?= e(t('common.reason')) ?></th></tr></thead>
            <tbody>
              <?php foreach ($tracabilite as $l): ?>
                <tr>
                  <td><?= e($l['moved_on']) ?></td>
                  <td><?= e($l['item_label']) ?></td>
                  <td><?= e(t('ent.kind.' . $l['kind'])) ?></td>
                  <td class="mono"><?= e($l['warehouse_code']) ?><?= $l['location_code'] ? e(' / ' . $l['location_code']) : '' ?></td>
                  <td class="num"><?= (float) $l['quantity'] > 0 ? '+' : '' ?><?= e($nb($l['quantity'])) ?></td>
                  <td><?= e((string) $l['reason']) ?><?php if (!empty($l['first_name'])): ?> <span class="cell-sub">· <?= e($l['first_name'] . ' ' . $l['last_name']) ?></span><?php endif; ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if ($entrepotsListe === []): ?>
    <div class="card"><div class="empty-state"><?= e(t('ent.aucun')) ?></div></div>
  <?php endif; ?>

  <?php foreach ($entrepotsListe as $w): ?>
    <div class="card<?= (int) $w['active'] === 1 ? '' : ' muted' ?>">
      <div class="card-head">
        <div>
          <h3><span class="mono"><?= e($w['code']) ?></span> — <?= e($w['name']) ?> <?php if ((int) $w['active'] !== 1): ?><span class="tag"><?= e(t('ent.inactif')) ?></span><?php endif; ?></h3>
          <p class="card-sub"><?= e(t('ent.resume', ['emplacements' => (int) $w['nb_emplacements'], 'articles' => (int) $w['nb_articles']])) ?></p>
        </div>
        <div class="row-actions">
          <form method="POST" action="/stock/entrepots/<?= (int) $w['id'] ?>/basculer" class="inline-form">
            <?= $csrf ?>
            <button type="submit" class="btn btn-sm btn-outline"><?= e((int) $w['active'] === 1 ? t('ent.desactiver') : t('ent.activer')) ?></button>
          </form>
          <form method="POST" action="/stock/entrepots/<?= (int) $w['id'] ?>/supprimer" class="inline-form" data-confirm="<?= e(t('ent.confirmerSuppr', ['nom' => $w['name']])) ?>">
            <?= $csrf ?>
            <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
          </form>
        </div>
      </div>

      <?php if ($w['emplacements'] !== []): ?>
        <ul class="saved-views-list">
          <?php foreach ($w['emplacements'] as $l): ?>
            <li class="saved-view">
              <span class="mono"><?= e($l['code']) ?></span><?php if ($l['label'] !== ''): ?> <span class="saved-view-meta"><?= e($l['label']) ?></span><?php endif; ?>
              <form method="POST" action="/stock/emplacements/<?= (int) $l['id'] ?>/supprimer" class="saved-view-del">
                <?= $csrf ?>
                <button type="submit" class="btn-link btn-danger-link" aria-label="<?= e(t('common.delete')) ?>">×</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <form method="POST" action="/stock/entrepots/<?= (int) $w['id'] ?>/emplacements" class="inline-form">
        <?= $csrf ?>
        <input type="text" name="code" required maxlength="30" placeholder="<?= e(t('ent.codeEmplacement')) ?>" aria-label="<?= e(t('ent.codeEmplacement')) ?>" />
        <input type="text" name="label" maxlength="120" placeholder="<?= e(t('ent.libelleEmplacement')) ?>" aria-label="<?= e(t('ent.libelleEmplacement')) ?>" />
        <button type="submit" class="btn btn-sm btn-outline"><?= e(t('ent.ajouterEmplacement')) ?></button>
      </form>
    </div>
  <?php endforeach; ?>

  <div class="card">
    <div class="card-head"><h3><?= e(t('ent.stockParLieu')) ?> <span class="muted">(<?= count($positionsListe) ?>)</span></h3></div>
    <?php if ($positionsListe === []): ?>
      <div class="empty-state"><?= e(t('ent.aucunePosition')) ?></div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('stk.item')) ?></th><th><?= e(t('ent.entrepot')) ?></th><th><?= e(t('ent.emplacement')) ?></th><th><?= e(t('ent.lot')) ?></th><th><?= e(t('ent.expiration')) ?></th><th class="num"><?= e(t('common.quantity')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($positionsListe as $p): ?>
              <tr>
                <td><?= e($p['item_label']) ?></td>
                <td class="mono"><?= e($p['warehouse_code']) ?></td>
                <td class="mono"><?= e($p['location_code'] ?: '—') ?></td>
                <td class="mono"><?php if ($p['lot_code']): ?><a href="/stock?lot=<?= e(rawurlencode($p['lot_code'])) ?>#entrepots"><?= e($p['lot_code']) ?></a><?php else: ?>—<?php endif; ?></td>
                <td><?= e($p['expiry_date'] ?: '—') ?></td>
                <td class="num"><strong><?= e($nb($p['quantity'])) ?></strong> <?= e((string) $p['unit']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($articlesActifs !== [] && $entrepotsListe !== []): ?>
    <div class="grid-2">
      <div class="card">
        <div class="card-head"><div><h3><?= e(t('ent.reception')) ?></h3><p class="card-sub"><?= e(t('ent.receptionNote')) ?></p></div></div>
        <form method="POST" action="/stock/entrepots/reception" class="form-grid">
          <?= $csrf ?>
          <label><span><?= e(t('stk.item')) ?></span>
            <select name="item_id" required>
              <?php foreach ($articlesActifs as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?> (<?= e(t('ent.suivi.' . ($i['tracking'] ?? 'none'))) ?>)</option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.entrepot')) ?></span>
            <select name="warehouse_id" required>
              <?php foreach ($entrepotsActifs as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?> — <?= e($w['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.emplacementId')) ?></span>
            <select name="location_id">
              <option value="">—</option>
              <?php foreach ($entrepotsListe as $w): foreach ($w['emplacements'] as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($w['code']) ?> / <?= e($l['code']) ?></option><?php endforeach; endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" /></label>
          <label><span><?= e(t('ent.codeLot')) ?></span><input type="text" name="lot_code" maxlength="40" /></label>
          <label><span><?= e(t('ent.expiration')) ?></span><input type="date" name="expiry_date" /></label>
          <label class="span-2"><span><?= e(t('ent.series')) ?></span><input type="text" name="serials" placeholder="SN-001, SN-002" /></label>
          <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('ent.recevoir')) ?></button></div>
        </form>
      </div>

      <div class="card">
        <div class="card-head"><div><h3><?= e(t('ent.sortie')) ?></h3><p class="card-sub"><?= e(t('ent.sortieNote')) ?></p></div></div>
        <form method="POST" action="/stock/entrepots/sortie" class="form-grid">
          <?= $csrf ?>
          <label><span><?= e(t('stk.item')) ?></span>
            <select name="item_id" required>
              <?php foreach ($articlesActifs as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?> — <?= e($nb($i['stock'])) ?> <?= e((string) $i['unit']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" required /></label>
          <label><span><?= e(t('ent.entrepotFacultatif')) ?></span>
            <select name="warehouse_id">
              <option value=""><?= e(t('ent.partout')) ?></option>
              <?php foreach ($entrepotsListe as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('common.reason')) ?></span><input type="text" name="reason" maxlength="200" /></label>
          <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('ent.sortir')) ?></button></div>
        </form>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <div class="card-head"><h3><?= e(t('ent.transfert')) ?></h3></div>
        <form method="POST" action="/stock/entrepots/transfert" class="form-grid">
          <?= $csrf ?>
          <label class="span-2"><span><?= e(t('stk.item')) ?></span>
            <select name="item_id" required>
              <?php foreach ($articlesActifs as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.de')) ?></span>
            <select name="from_warehouse_id" required>
              <?php foreach ($entrepotsListe as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.versLe')) ?></span>
            <select name="to_warehouse_id" required>
              <?php foreach ($entrepotsActifs as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.lot')) ?></span>
            <select name="lot_id">
              <option value="">—</option>
              <?php foreach ($lotsListe as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['item_label']) ?> — <?= e($l['code']) ?> (<?= e($nb($l['quantity'])) ?>)</option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('common.quantity')) ?></span><input type="text" name="quantity" inputmode="decimal" required /></label>
          <div class="form-actions span-2"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('ent.transferer')) ?></button></div>
        </form>
      </div>

      <div class="card">
        <div class="card-head"><div><h3><?= e(t('ent.ajustement')) ?></h3><p class="card-sub"><?= e(t('ent.ajustementNote')) ?></p></div></div>
        <form method="POST" action="/stock/entrepots/ajustement" class="form-grid">
          <?= $csrf ?>
          <label class="span-2"><span><?= e(t('stk.item')) ?></span>
            <select name="item_id" required>
              <?php foreach ($articlesActifs as $i): ?><option value="<?= (int) $i['id'] ?>"><?= e($i['label']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.entrepot')) ?></span>
            <select name="warehouse_id" required>
              <?php foreach ($entrepotsListe as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.lot')) ?></span>
            <select name="lot_id">
              <option value="">—</option>
              <?php foreach ($lotsListe as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['item_label']) ?> — <?= e($l['code']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('ent.compte')) ?></span><input type="text" name="counted" inputmode="decimal" required /></label>
          <label><span><?= e(t('common.reason')) ?></span><input type="text" name="reason" maxlength="200" /></label>
          <div class="form-actions span-2"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('ent.ajuster')) ?></button></div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3><?= e(t('ent.suiviTitre')) ?></h3></div>
      <p class="hint"><?= e(t('ent.suiviNote')) ?></p>
      <div class="table-wrap">
        <table>
          <thead><tr><th><?= e(t('stk.item')) ?></th><th class="num"><?= e(t('ent.total')) ?></th><th class="num"><?= e(t('ent.range')) ?></th><th class="num"><?= e(t('ent.nonAffecte')) ?></th><th><?= e(t('ent.suivi')) ?></th><th class="actions"></th></tr></thead>
          <tbody>
            <?php foreach ($articlesActifs as $i): $r = $repartitions[(int) $i['id']] ?? null; ?>
              <tr>
                <td><?= e($i['label']) ?></td>
                <td class="num"><?= e($nb($r['total'] ?? $i['stock'])) ?></td>
                <td class="num"><?= e($nb($r['range'] ?? 0)) ?></td>
                <td class="num">
                  <?= e($nb($r['nonAffecte'] ?? $i['stock'])) ?>
                  <?php if ($r !== null && $r['nonAffecte'] > 0 && $entrepotsActifs !== []): ?>
                    <form method="POST" action="/stock/entrepots/affectation" class="inline-form">
                      <?= $csrf ?>
                      <input type="hidden" name="item_id" value="<?= (int) $i['id'] ?>" />
                      <input type="hidden" name="quantity" value="<?= e($nb($r['nonAffecte'])) ?>" />
                      <select name="warehouse_id" required aria-label="<?= e(t('ent.entrepot')) ?>">
                        <?php foreach ($entrepotsActifs as $w): ?><option value="<?= (int) $w['id'] ?>"><?= e($w['code']) ?></option><?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-sm btn-outline"><?= e(t('ent.ranger')) ?></button>
                    </form>
                  <?php endif; ?>
                </td>
                <td>
                  <form method="POST" action="/stock/entrepots/suivi" class="inline-form">
                    <?= $csrf ?>
                    <input type="hidden" name="item_id" value="<?= (int) $i['id'] ?>" />
                    <select name="tracking" aria-label="<?= e(t('ent.suivi')) ?>">
                      <?php foreach ($suiviListe as $s): ?><option value="<?= e($s) ?>"<?= ($i['tracking'] ?? 'none') === $s ? ' selected' : '' ?>><?= e(t('ent.suivi.' . $s)) ?></option><?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline"><?= e(t('common.save')) ?></button>
                  </form>
                </td>
                <td class="actions"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</section>
