<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($localeDir) ?>" data-palette="<?= e($palette) ?>">
<head>
<?= \App\Core\View::partial('head', ['title' => $title, 'nonce' => $nonce]) ?>
</head>
<body class="auth-body">
  <main class="auth-main">
    <div class="auth-card">
      <p class="auth-sub"><?= e($form['company_name']) ?></p>
      <h1><?= e($form['name']) ?></h1>

      <?php if ($sent): ?>
        <div class="flash flash-success"><?= e(t('lead.thanks')) ?></div>
      <?php else: ?>
        <?php if ($error !== null): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <form method="POST" action="/formulaire/<?= e($form['token']) ?>" class="auth-form">
          <?= \App\Core\Csrf::field() ?>
          <label><span><?= e(t('lead.firstName')) ?></span><input type="text" name="first_name" maxlength="100" autocomplete="given-name" value="<?= e($values['first_name'] ?? '') ?>" /></label>
          <label><span><?= e(t('lead.lastName')) ?></span><input type="text" name="last_name" maxlength="100" autocomplete="family-name" required value="<?= e($values['last_name'] ?? '') ?>" /></label>
          <label><span><?= e(t('lead.company')) ?></span><input type="text" name="company_name" maxlength="160" autocomplete="organization" value="<?= e($values['company_name'] ?? '') ?>" /></label>
          <label><span><?= e(t('lead.email')) ?></span><input type="email" name="email" maxlength="254" autocomplete="email" required value="<?= e($values['email'] ?? '') ?>" /></label>
          <label><span><?= e(t('lead.phone')) ?></span><input type="tel" name="phone" maxlength="40" autocomplete="tel" value="<?= e($values['phone'] ?? '') ?>" /></label>
          <label><span><?= e(t('lead.message')) ?></span><textarea name="message" maxlength="3000" rows="4"><?= e($values['message'] ?? '') ?></textarea></label>
          <label class="sr-only" aria-hidden="true"><span>Website</span><input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
          <label class="checkbox-row"><input type="checkbox" name="consent" value="1" required /> <span><?= e($consent) ?></span></label>
          <label class="checkbox-row"><input type="checkbox" name="mailing" value="1" /> <span><?= e(t('camp.optin', ['company' => $form['company_name']])) ?></span></label>
          <button type="submit" class="btn btn-primary btn-block"><?= e(t('lead.send')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <script src="<?= e(asset('/js/theme.js')) ?>" nonce="<?= e($nonce) ?>"></script>
</body>
</html>
