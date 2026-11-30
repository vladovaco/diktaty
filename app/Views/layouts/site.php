<?php /** Verejné stránky: úvod, cenník, prihlásenie, právne texty. @var string $content */ ?>
<!doctype html>
<html lang="sk">
<head>
<?= \App\Core\View::render('layouts/_head', ['title' => $title]) ?>
</head>
<body class="site">
<?= \App\Core\View::render('layouts/_sprite') ?>
<header class="appbar">
  <a class="wordmark" href="/"><?= e(config('app.name')) ?></a>
  <nav class="appbar-nav" aria-label="Hlavná ponuka">
    <a href="/cennik">Cenník</a>
    <?php if (\App\Core\App::$user): ?>
      <a class="appbar-cta" href="/katalog">Otvoriť aplikáciu</a>
    <?php else: ?>
      <a class="appbar-cta" href="/prihlasenie">Prihlásiť sa</a>
    <?php endif ?>
  </nav>
</header>
<main class="site-main">
  <?= \App\Core\View::render('layouts/_flash', ['flash' => $flash ?? null]) ?>
  <?= $content ?>
</main>
<?= \App\Core\View::render('layouts/_footer') ?>
</body>
</html>
