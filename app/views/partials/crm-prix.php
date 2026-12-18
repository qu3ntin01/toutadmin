<?php
 $csrf = \App\Core\Csrf::field(); $money = static fn ($n): string => number_format((float) $n, 2, ',', "\u{202F}") . ' €'; ?>
<section class="tab-panel" id="prix">
  <div class="grid-2">
    <div class="card">
      <div class="card-head"><div><h3><?= e(t('prix.nouvelle')) ?></h3><p class="card-sub"><?= e(t('prix.note')) ?></p></div></div>
      <form method="POST" action="/crm/prix/listes" class="form-grid">
        <?= $csrf ?>
        <label class="span-2"><span><?= e(t('common.name')) ?></span><input type="text" name="name" required maxlength="120" placeholder="<?= e(t('prix.nomExemple')) ?>" /></label>
        <label class="span-2"><span><?= e(t('prix.remise')) ?></span><input type="text" name="discount_pct" inputmode="decimal" value="0" /></label>
        <div class="form-actions span-2"><button type="submit" class="btn btn-primary btn-sm"><?= e(t('prix.creer')) ?></button></div>
      </form>
    </div>

    <div class="card">
      <div class="card-head"><h3><?= e(t('prix.rattacher')) ?></h3></div>
      <?php if ($listesPrix === [] || $clientsPrix === []): ?>
        <div class="empty-state"><?= e(t('prix.rienARattacher')) ?></div>
      <?php else: ?>
        <form method="POST" action="/crm/prix/clients" class="form-grid">
          <?= $csrf ?>
          <label><span><?= e(t('prix.client')) ?></span>
            <select name="partner_id" required>
              <?php foreach ($clientsPrix as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('prix.liste')) ?></span>
            <select name="list_id">
              <option value=""><?= e(t('prix.catalogue')) ?></option>
              <?php foreach ($listesPrix as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <div class="form-actions span-2"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('prix.appliquer')) ?></button></div>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($listesPrix === []): ?>
    <div class="card"><div class="empty-state"><?= e(t('prix.aucune')) ?></div></div>
  <?php endif; ?>

  <?php foreach ($listesPrix as $l): ?>
    <div class="card<?= (int) $l['active'] === 1 ? '' : ' muted' ?>">
      <div class="card-head">
        <div>
          <h3><?= e($l['name']) ?> <?php if ((int) $l['active'] !== 1): ?><span class="tag"><?= e(t('prix.inactive')) ?></span><?php endif; ?></h3>
          <p class="card-sub"><?= e(t('prix.resume', ['remise' => $l['discount_pct'], 'prix' => $l['nb_prix'], 'clients' => $l['nb_clients']])) ?></p>
        </div>
        <div class="row-actions">
          <form method="POST" action="/crm/prix/listes/<?= (int) $l['id'] ?>/basculer" class="inline-form">
            <?= $csrf ?>
            <button type="submit" class="btn btn-sm btn-outline"><?= e((int) $l['active'] === 1 ? t('prix.desactiver') : t('prix.activer')) ?></button>
          </form>
          <form method="POST" action="/crm/prix/listes/<?= (int) $l['id'] ?>/supprimer" class="inline-form" data-confirm="<?= e(t('prix.confirmerSuppr', ['nom' => $l['name']])) ?>">
            <?= $csrf ?>
            <button type="submit" class="btn btn-sm btn-danger"><?= e(t('common.delete')) ?></button>
          </form>
        </div>
      </div>

      <form method="POST" action="/crm/prix/listes/<?= (int) $l['id'] ?>/remise" class="inline-form">
        <?= $csrf ?>
        <label><span><?= e(t('prix.remise')) ?></span> <input type="text" name="discount_pct" inputmode="decimal" value="<?= e((string) $l['discount_pct']) ?>" size="5" /></label>
        <button type="submit" class="btn btn-sm btn-outline"><?= e(t('common.save')) ?></button>
      </form>

      <?php if ($l['prix'] !== []): ?>
        <div class="table-wrap">
          <table>
            <thead><tr><th><?= e(t('common.reference')) ?></th><th><?= e(t('common.name')) ?></th><th class="num"><?= e(t('prix.aPartirDe')) ?></th><th class="num"><?= e(t('prix.prixListe')) ?></th><th class="num"><?= e(t('prix.catalogueHt')) ?></th><th class="actions"></th></tr></thead>
            <tbody>
              <?php foreach ($l['prix'] as $i): ?>
                <tr>
                  <td class="mono"><?= e($i['reference']) ?></td>
                  <td><?= e($i['product_name']) ?></td>
                  <td class="num"><?= e((string) $i['min_qty']) ?></td>
                  <td class="num"><strong><?= e($money($i['unit_price_ht'])) ?></strong></td>
                  <td class="num muted"><?= e($money($i['catalogue_ht'])) ?></td>
                  <td class="actions">
                    <form method="POST" action="/crm/prix/prix/<?= (int) $i['id'] ?>/retirer" class="inline-form">
                      <?= $csrf ?>
                      <button type="submit" class="btn-link btn-danger-link" aria-label="<?= e(t('common.delete')) ?>">×</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <?php if ($produitsActifs !== []): ?>
        <form method="POST" action="/crm/prix/listes/<?= (int) $l['id'] ?>/prix" class="form-grid">
          <?= $csrf ?>
          <label><span><?= e(t('prix.produit')) ?></span>
            <select name="product_id" required>
              <?php foreach ($produitsActifs as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['reference']) ?> — <?= e($p['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label><span><?= e(t('prix.aPartirDe')) ?></span><input type="text" name="min_qty" inputmode="decimal" value="1" /></label>
          <label><span><?= e(t('prix.prixListe')) ?></span><input type="text" name="unit_price_ht" inputmode="decimal" required /></label>
          <div class="form-actions"><button type="submit" class="btn btn-outline btn-sm"><?= e(t('prix.poser')) ?></button></div>
        </form>
      <?php endif; ?>

      <?php if ($l['clientsListe'] !== []): ?>
        <p class="hint"><?= e(t('prix.clientsListe')) ?> : <?= e(implode(', ', array_column($l['clientsListe'], 'name'))) ?></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</section>
