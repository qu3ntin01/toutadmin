<?php $csrf = \App\Core\Csrf::field(); ?>
<?php if (!$smtpPret): ?><div class="flash flash-error"><?= e(t('camp.errSmtp')) ?></div><?php endif; ?>
<div class="card">
  <div class="card-head"><div><h2><?= e(t('camp.list')) ?></h2><p class="card-sub"><?= e(t('camp.batchNote')) ?></p></div></div>
  <?php if ($campagnes === []): ?>
    <div class="empty-state"><?= e(t('camp.empty')) ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th><?= e(t('camp.name')) ?></th><th><?= e(t('camp.status')) ?></th><th class="num"><?= e(t('camp.recipients')) ?></th><th class="num"><?= e(t('camp.sent')) ?></th><th class="num"><?= e(t('camp.failed')) ?></th><th class="num"><?= e(t('camp.unsubscribed')) ?></th><th class="actions"></th></tr></thead>
        <tbody>
          <?php foreach ($campagnes as $c): ?>
            <tr>
              <td><span class="cell-strong"><?= e($c['name']) ?></span><div class="cell-sub"><?= e($c['subject']) ?></div></td>
              <td><span class="tag"><?= e(t('camp.st.' . $c['status'])) ?></span></td>
              <td class="num"><?= (int) $c['audienceCount'] ?></td>
              <td class="num"><?= (int) $c['sent'] ?></td>
              <td class="num"><?= (int) $c['failed'] ?></td>
              <td class="num"><?= (int) $c['unsubscribed'] ?></td>
              <td class="actions">
                <?php if ($c['status'] === 'draft'): ?>
                  <form method="POST" action="/crm/campagnes/<?= (int) $c['id'] ?>/lancer" class="inline-form" data-confirm="<?= e(t('camp.confirmLaunch')) ?>">
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('camp.launch')) ?></button>
                  </form>
                <?php endif; ?>
                <?php if ($c['status'] === 'draft' || $c['status'] === 'sending'): ?>
                  <form method="POST" action="/crm/campagnes/<?= (int) $c['id'] ?>/annuler" class="inline-form">
                    <?= $csrf ?>
                    <button type="submit" class="btn btn-sm"><?= e(t('camp.cancel')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-head"><div><h2><?= e(t('camp.new')) ?></h2><p class="card-sub"><?= e(t('camp.variables')) ?> <span class="mono">{prenom} {nom} {entreprise} {expediteur}</span></p></div></div>
  <form method="POST" action="/crm/campagnes" class="stack">
    <?= $csrf ?>
    <label><span><?= e(t('camp.name')) ?></span><input type="text" name="name" maxlength="120" required /></label>
    <label><span><?= e(t('camp.subject')) ?></span><input type="text" name="subject" maxlength="200" required /></label>
    <label><span><?= e(t('camp.body')) ?></span><textarea name="body" maxlength="10000" rows="8" required></textarea></label>
    <label><span><?= e(t('camp.audience')) ?></span><select name="audience">
      <?php foreach (\App\Modules\Campagnes::AUDIENCES as $a): ?><option value="<?= e($a) ?>"><?= e(t('camp.aud.' . $a)) ?></option><?php endforeach; ?>
    </select></label>
    <label><span><?= e(t('camp.leadStatus')) ?></span><select name="lead_status">
      <?php foreach (\App\Modules\Campagnes::LEAD_FILTERS as $s): ?><option value="<?= e($s) ?>"><?= e($s === '' ? t('camp.all') : st($s)) ?></option><?php endforeach; ?>
    </select></label>
    <label><span><?= e(t('camp.partnerKind')) ?></span><select name="partner_kind">
      <?php foreach (\App\Modules\Campagnes::PARTNER_KINDS as $k): ?><option value="<?= e($k) ?>"><?= e($k === '' ? t('camp.all') : st($k)) ?></option><?php endforeach; ?>
    </select></label>
    <button type="submit" class="btn btn-primary btn-sm"><?= e(t('camp.create')) ?></button>
  </form>
</div>

<div class="card">
  <div class="card-head"><div><h2><?= e(t('camp.consents')) ?></h2><p class="card-sub"><?= e(t('camp.consentsNote')) ?></p></div></div>
  <?php if ($personnes === []): ?>
    <div class="empty-state"><?= e(t('camp.noPeople')) ?></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <tbody>
          <?php foreach ($personnes as $p): $retire = isset($supprimees[mb_strtolower(trim($p['email']))]); $accord = !empty($p['mailing_consent_at']); ?>
            <tr>
              <td><span class="cell-strong"><?= e(trim($p['first_name'] . ' ' . $p['last_name'])) ?></span><div class="cell-sub"><?= e(implode(' · ', array_filter([$p['entreprise'], $p['email']]))) ?></div></td>
              <td><span class="tag"><?= e(t($p['source'] === 'contact' ? 'camp.aud.contacts' : 'camp.aud.prospects')) ?></span></td>
              <td>
                <?php if ($retire): ?><span class="tag"><?= e(t('camp.suppressed')) ?></span>
                <?php elseif ($accord): ?><?= e(t('camp.consentOn', ['date' => substr((string) $p['mailing_consent_at'], 0, 10)])) ?>
                <?php else: ?><span class="muted"><?= e(t('camp.noConsent')) ?></span><?php endif; ?>
              </td>
              <td class="actions">
                <?php if (!$retire): ?>
                  <form method="POST" action="/crm/campagnes/consentement" class="inline-form">
                    <?= $csrf ?>
                    <input type="hidden" name="source" value="<?= e($p['source']) ?>" />
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>" />
                    <input type="hidden" name="consent" value="<?= $accord ? '0' : '1' ?>" />
                    <button type="submit" class="btn btn-sm"><?= e(t($accord ? 'camp.withdraw' : 'camp.record')) ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
