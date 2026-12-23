<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($localeDir) ?>" data-palette="<?= e($palette) ?>">
<head>
<?= \App\Core\View::partial('head', ['title' => t('prt.publicTitre') . ' — ' . t('app.name'), 'nonce' => $nonce]) ?>
</head>
<body class="auth-body">
  <header class="auth-top">
    <div class="auth-brand">
      <span class="brand-mark"><?= e($brandInitials) ?></span>
      <span class="brand-text"><span class="brand-name"><?= e($companyName) ?></span></span>
    </div>
    <?= \App\Core\View::partial('theme-toggle') ?>
  </header>

  <main class="auth-main">
    <div class="auth-card">
      <h1><?= e(t('prt.publicTitre')) ?></h1>
      <?php if ($titre !== ''): ?><p class="auth-sub"><?= e($titre) ?></p><?php endif; ?>
      <?php if ($erreur !== ''): ?><div class="flash flash-error"><?= e($erreur) ?></div><?php endif; ?>
      <?php if ($action !== ''): ?>
        <form method="POST" action="<?= e($action) ?>" class="auth-form">
          <?= \App\Core\Csrf::field() ?>
          <?php if ($protege): ?>
            <label>
              <span><?= e(t('auth.password')) ?></span>
              <input type="password" name="password" required autocomplete="off" />
            </label>
          <?php endif; ?>
          <button type="submit" class="btn btn-primary btn-block"><?= e(t('prt.telecharger')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <script src="<?= e(asset('/js/theme.js')) ?>" nonce="<?= e($nonce) ?>"></script>
</body>
</html>
