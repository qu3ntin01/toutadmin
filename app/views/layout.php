<?php
 use App\Core\Sections; $monGroupe = Sections::groupeDuChemin($path ?? null); $mesDroits = $droits ?? ['role' => null]; $railGroupe = null; if ($monGroupe !== null) { $railGroupe = []; foreach (Sections::GROUPES as $groupe) { $visibles = Sections::servicesDe($groupe['cle'], $mesDroits); if ($visibles === []) { continue; } $entrees = [[ 'href' => '/section/' . $groupe['cle'], 'label' => t('nav.overview'), 'icon' => 'grid', 'active' => ($path ?? '') === '/section/' . $groupe['cle'], ]]; foreach ($visibles as $service) { $chemin = explode('#', $service['href'])[0]; $entrees[] = [ 'href' => $service['href'], 'label' => t($service['titre']), 'icon' => $service['icone'], 'active' => ($path ?? '') === $chemin, ]; } $railGroupe[] = ['cle' => $groupe['cle'], 'titre' => t($groupe['titre']), 'entrees' => $entrees]; } if ($railGroupe === []) { $railGroupe = null; $monGroupe = null; } } $ongletsDeLEcran = $railGroupe !== null ? ($navItems ?? []) : []; $piedDuRail = $footLinks ?? []; if ($railGroupe !== null) { $piedDuRail = array_values(array_filter( $piedDuRail, static fn (array $lien): bool => Sections::groupeDuChemin($lien['href'] ?? '') === null )); } $attributsDuRail = ' data-groupes="' . e(implode(' ', Sections::clesDesGroupes())) . '"'; if ($monGroupe !== null) { $attributsDuRail .= ' data-groupe-actif="' . e($monGroupe) . '"'; } ?>
<!doctype html>
<html lang="<?= e($locale) ?>" dir="<?= e($localeDir) ?>" data-palette="<?= e($palette) ?>"<?= $attributsDuRail ?>>
<head>
<?= \App\Core\View::partial('head', ['title' => $title ?? t('app.name'), 'nonce' => $nonce]) ?>
</head>
<body class="app-body">
<div class="app-shell">
<?= \App\Core\View::partial('sidebar', array_merge(get_defined_vars(), ['groupes' => $railGroupe, 'footLinks' => $piedDuRail])) ?>
  <?php  ?>
  <div class="app-main"<?= isset($mainId) ? ' id="' . e($mainId) . '"' : '' ?><?php foreach (($mainData ?? []) as $nom => $valeur): ?> data-<?= e($nom) ?>="<?= e((string) $valeur) ?>"<?php endforeach; ?>>
    <div class="app-top">
    <header class="app-header">
      <div>
        <h1><?= e($headerTitle ?? ($title ?? '')) ?></h1>
        <?php if (!empty($headerSubtitle)): ?><p class="muted"><?= e($headerSubtitle) ?></p><?php endif; ?>
      </div>
      <div class="app-header-right">
        <?php if (!empty($sessionUser)): ?>
          <span class="user-chip"><?= e($sessionUser['firstName'] . ' ' . $sessionUser['lastName']) ?></span>
        <?php endif; ?>
      </div>
    </header>

    <?php if ($ongletsDeLEcran !== []): ?>
      <nav class="page-tabs" aria-label="<?= e(t('nav.sections')) ?>">
        <?php $rang = 0; ?>
        <?php foreach ($ongletsDeLEcran as $item): ?>
          <?php
 $allume = array_key_exists('active', $item) ? (bool) $item['active'] : (isset($item['href']) ? ($path ?? '') === $item['href'] : $rang === 0); ?>
          <?php if (isset($item['href'])): ?>
            <a href="<?= e($item['href']) ?>" class="tab-btn<?= $allume ? ' is-active' : '' ?>"
               <?= $allume ? 'aria-current="page"' : '' ?>>
              <?= \App\Core\View::partial('icon', ['name' => \App\Core\NavIcons::pour($item), 'iconSize' => 16]) ?>
              <span><?= e($item['label']) ?></span>
              <?php if (!empty($item['badge'])): ?><span class="nav-badge"><?= e((string) $item['badge']) ?></span><?php endif; ?>
            </a>
          <?php else: ?>
            <button type="button" class="tab-btn<?= $allume ? ' is-active' : '' ?>" data-tab="<?= e($item['tab']) ?>">
              <?= \App\Core\View::partial('icon', ['name' => \App\Core\NavIcons::pour($item), 'iconSize' => 16]) ?>
              <span><?= e($item['label']) ?></span>
              <?php if (!empty($item['badge'])): ?><span class="nav-badge"><?= e((string) $item['badge']) ?></span><?php endif; ?>
            </button>
            <?php $rang++; ?>
          <?php endif; ?>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    </div>

    <main class="page">
<?php  ?>
<?php  ?>
<?= \App\Core\View::partial('societe-selecteur') ?>
<?= \App\Core\View::partial('licence-bandeau', ['utilisateur' => $sessionUser ?? null]) ?>
<?php  ?>
<?= \App\Core\View::partial('emprunt-bandeau') ?>
<?= \App\Core\View::partial('flash', ['flash' => $flash ?? null]) ?>
<?= $content ?>
    </main>
  </div>
</div>
<script src="<?= e(asset('/js/theme.js')) ?>" nonce="<?= e($nonce) ?>"></script>
<?php foreach (($scripts ?? []) as $script): ?>
<script src="<?= e($script) ?>" nonce="<?= e($nonce) ?>"></script>
<?php endforeach; ?>
</body>
</html>
