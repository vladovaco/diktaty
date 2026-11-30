<?php
/** Stránky prihláseného používateľa. @var string $content @var string $title */
$tabs = [
    ['/katalog', 'book', 'Katalóg', ['/katalog', '/diktat']],
    ['/na-mieru', 'pencil', 'Na mieru', ['/na-mieru']],
    ['/historia', 'clock', 'História', ['/historia']],
    ['/ucet', 'user', 'Účet', ['/ucet']],
];
$path = \App\Core\Http::path();
?>
<!doctype html>
<html lang="sk">
<head>
<?= \App\Core\View::render('layouts/_head', ['title' => $title]) ?>
<?php foreach ($scripts ?? [] as $script): ?>
<script type="module" src="<?= asset('js/' . $script) ?>"></script>
<?php endforeach ?>
</head>
<body class="shell">
<?= \App\Core\View::render('layouts/_sprite') ?>
<header class="appbar">
  <a class="wordmark" href="/katalog"><?= e(config('app.name')) ?></a>
  <?php if (\App\Core\App::isAdmin()): ?>
    <a class="appbar-cta" href="/admin">Administrácia</a>
  <?php endif ?>
</header>
<nav class="tabbar" aria-label="Hlavná ponuka">
  <?php foreach ($tabs as [$href, $icon, $label, $prefixes]): ?>
    <?php $current = (bool) array_filter($prefixes, fn ($prefix) => str_starts_with($path, $prefix)); ?>
    <a href="<?= $href ?>"<?= $current ? ' aria-current="page"' : '' ?>><?= icon($icon) ?><span><?= $label ?></span></a>
  <?php endforeach ?>
</nav>
<main id="app" class="shell-main">
  <?= \App\Core\View::render('layouts/_flash', ['flash' => $flash ?? null]) ?>
  <?= $content ?>
</main>
</body>
</html>
