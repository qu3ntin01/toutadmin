<?php $csrf = \App\Core\Csrf::field(); ?>
<div class="card">
  <div class="card-head"><h2><?= e(t('lead.list')) ?> <span class="muted">(<?= count($leads) ?>)</span></h2></div>
  <?php if ($leads === []): ?>
    <div class="empty-state"><?= e(t('lead.empty')) ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('lead.contact')) ?></th><th class="num"><?= e(t('lead.score')) ?></th><th><?= e(t('lead.status')) ?></th><th><?= e(t('lead.owner')) ?></th><th class="actions"></th></tr></thead>
        <tbody>
          <?php foreach ($leads as $l): ?>
            <tr>
              <td>
                <span class="cell-strong"><?= e(trim($l['first_name'] . ' ' . $l['last_name'])) ?></span>
                <div class="cell-sub"><?= e(implode(' · ', array_filter([$l['company_name'], $l['email'], $l['phone']]))) ?></div>
                <?php if ($l['message'] !== ''): ?><div class="cell-sub"><?= e($l['message']) ?></div><?php endif; ?>
                <div class="cell-sub"><?= e($l['form_name'] ?? '') ?> · <?= e(t('lead.consentOn', ['date' => substr((string) $l['consent_at'], 0, 10)])) ?></div>
              </td>
              <td class="num cell-strong"><?= (int) $l['score'] ?></td>
              <td><span class="tag"><?= e(st($l['status'])) ?></span></td>
              <td>
                <form method="POST" action="/crm/leads/<?= (int) $l['id'] ?>/attribuer" class="inline-form">
                  <?= $csrf ?>
                  <select name="owner_id" aria-label="<?= e(t('lead.owner')) ?>">
                    <option value="">—</option>
                    <?php foreach ($sellers as $u): ?>
                      <option value="<?= (int) $u['id'] ?>"<?= (int) $u['id'] === (int) $l['owner_id'] ? ' selected' : '' ?>><?= e($u['first_name'] . ' ' . $u['last_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" class="btn btn-sm"><?= e(t('lead.assign')) ?></button>
                </form>
              </td>
              <td class="actions">
                <?php if ($l['status'] !== 'converted'): ?>
                  <?php foreach (['qualified' => 'lead.qualify', 'rejected' => 'lead.reject'] as $s => $label): ?>
                    <?php if ($s === $l['status']) { continue; } ?>
                    <form method="POST" action="/crm/leads/<?= (int) $l['id'] ?>/qualifier" class="inline-form">
                      <?= $csrf ?>
                      <input type="hidden" name="status" value="<?= e($s) ?>" />
                      <button type="submit" class="btn btn-sm"><?= e(t($label)) ?></button>
                    </form>
                  <?php endforeach; ?>
                  <?php if ($l['status'] !== 'rejected'): ?>
                    <form method="POST" action="/crm/leads/<?= (int) $l['id'] ?>/convertir" class="inline-form">
                      <?= $csrf ?>
                      <button type="submit" class="btn btn-primary btn-sm"><?= e(t('lead.convert')) ?></button>
                    </form>
                  <?php endif; ?>
                <?php endif; ?>
                <form method="POST" action="/crm/leads/<?= (int) $l['id'] ?>/supprimer" class="inline-form" data-confirm="<?= e(t('lead.confirmDelete')) ?>">
                  <?= $csrf ?>
                  <button type="submit" class="btn btn-danger btn-sm"><?= e(t('common.delete')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><div><h2><?= e(t('lead.forms')) ?></h2><p class="card-sub"><?= e(t('lead.formsNote')) ?></p></div></div>
  <?php if ($forms !== []): ?>
    <div class="table-wrap">
      <table>
        <tbody>
          <?php foreach ($forms as $f): ?>
            <tr>
              <td><span class="cell-strong"><?= e($f['name']) ?></span><div class="cell-sub mono"><?= e($base . $f['token']) ?></div></td>
              <td><span class="tag"><?= e(t((int) $f['active'] === 1 ? 'lead.on' : 'lead.off')) ?></span></td>
              <td class="actions">
                <form method="POST" action="/crm/leads/formulaires/<?= (int) $f['id'] ?>/basculer" class="inline-form">
                  <?= $csrf ?>
                  <button type="submit" class="btn btn-sm"><?= e(t((int) $f['active'] === 1 ? 'lead.disable' : 'lead.enable')) ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <form method="POST" action="/crm/leads/formulaires" class="stack">
    <?= $csrf ?>
    <label><span><?= e(t('lead.formName')) ?></span><input type="text" name="name" maxlength="120" required /></label>
    <label><span><?= e(t('lead.consentText')) ?></span><textarea name="consent_text" maxlength="1000" rows="3"></textarea></label>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('lead.formCreate')) ?></button>
  </form>
</div>
