<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($localeDir) ?>" data-palette="<?= e($palette) ?>">
<head>
<?= \App\Core\View::partial('head', ['title' => $title, 'nonce' => $nonce]) ?>
</head>
<body class="auth-body">
  <main class="auth-main">
    <div class="auth-card">
      <p class="auth-sub"><?= e($envoi['company_name']) ?></p>
      <h1><?= e(t('camp.unsubTitle')) ?></h1>
      <?php if ($fait): ?>
        <div class="flash flash-success"><?= e(t('camp.unsubDone', ['email' => $envoi['email']])) ?></div>
      <?php else: ?>
        <p><?= e(t('camp.unsubAsk', ['email' => $envoi['email']])) ?></p>
        <form method="POST" action="/desinscription/<?= e($envoi['token']) ?>" class="auth-form">
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" class="btn btn-primary btn-block"><?= e(t('camp.unsubButton')) ?></button>
        </form>
      <?php endif; ?>
    </div>
  </main>
  <script src="<?= e(asset('/js/theme.js')) ?>" nonce="<?= e($nonce) ?>"></script>
</body>
</html>
