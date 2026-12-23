<?php
 use App\Modules\Modeles; $csrf = \App\Core\Csrf::field(); ?>
<?php foreach ($modeles as $m): ?>
  <?php $avecSalarie = Modeles::demande((string) $m['body'], 'salarie'); ?>
  <section class="card">
    <div class="card-head">
      <h3><?= e($m['name']) ?></h3>
      <span class="tag"><?= e(t('mdl.kind.' . $m['kind'])) ?></span>
    </div>
    <?php if ($avecSalarie && !$rh): ?>
      <p class="card-sub"><?= e(t('mdl.err.hr')) ?></p>
    <?php else: ?>
      <form method="POST" action="/modeles-documents/<?= (int) $m['id'] ?>/generer" class="form-grid">
        <?= $csrf ?>
        <?php if ($avecSalarie): ?>
          <label><span><?= e(t('mdl.employee')) ?></span>
            <select name="user_id" required>
              <option value="">—</option>
              <?php foreach ($salaries as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['last_name'] . ' ' . $u['first_name']) ?></option><?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <?php if (Modeles::demande((string) $m['body'], 'tiers')): ?>
          <label><span><?= e(t('mdl.party')) ?></span>
            <select name="partner_id" required>
              <option value="">—</option>
              <?php foreach ($tiers as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <label><span><?= e(t('mdl.date')) ?></span><input type="date" name="date" value="<?= e($today) ?>" /></label>
        <div class="span-2"><button type="submit" class="btn btn-primary"><?= e(t('mdl.generate')) ?></button></div>
      </form>
    <?php endif; ?>
    <details>
      <summary><?= e(t('common.edit')) ?></summary>
      <form method="POST" action="/modeles-documents/<?= (int) $m['id'] ?>/modifier" class="form-grid">
        <?= $csrf ?>
        <label><span><?= e(t('mdl.name')) ?></span><input name="name" value="<?= e($m['name']) ?>" required maxlength="160" /></label>
        <label><span><?= e(t('mdl.kind')) ?></span>
          <select name="kind"><?php foreach (Modeles::KINDS as $k): ?><option value="<?= e($k) ?>"<?= $k === $m['kind'] ? ' selected' : '' ?>><?= e(t('mdl.kind.' . $k)) ?></option><?php endforeach; ?></select>
        </label>
        <label class="span-2"><span><?= e(t('mdl.body')) ?></span><textarea name="body" rows="12" required maxlength="20000"><?= e($m['body']) ?></textarea></label>
        <div class="span-2"><button type="submit" class="btn"><?= e(t('common.save')) ?></button></div>
      </form>
      <form method="POST" action="/modeles-documents/<?= (int) $m['id'] ?>/supprimer" data-confirm="<?= e(t('mdl.confirmDelete')) ?>">
        <?= $csrf ?>
        <button type="submit" class="btn btn-sm btn-quiet"><?= e(t('common.delete')) ?></button>
      </form>
    </details>
  </section>
<?php endforeach; ?>
<?php if ($modeles === []): ?><p class="card-sub"><?= e(t('mdl.empty')) ?></p><?php endif; ?>

<section class="card">
  <div class="card-head"><h3><?= e(t('mdl.new')) ?></h3></div>
  <p class="card-sub"><?= e(t('mdl.variables')) ?> <?php foreach (Modeles::VARIABLES as $v): ?><code>{{<?= e($v) ?>}}</code> <?php endforeach; ?></p>
  <form method="POST" action="/modeles-documents" class="form-grid">
    <?= $csrf ?>
    <label><span><?= e(t('mdl.name')) ?></span><input name="name" required maxlength="160" /></label>
    <label><span><?= e(t('mdl.kind')) ?></span>
      <select name="kind"><?php foreach (Modeles::KINDS as $k): ?><option value="<?= e($k) ?>"><?= e(t('mdl.kind.' . $k)) ?></option><?php endforeach; ?></select>
    </label>
    <label class="span-2"><span><?= e(t('mdl.body')) ?></span><textarea name="body" rows="12" required maxlength="20000"></textarea></label>
    <div class="span-2"><button type="submit" class="btn btn-primary"><?= e(t('common.save')) ?></button></div>
  </form>
</section>
