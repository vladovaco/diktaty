<?php
/** Administrácia. @var string $content @var string $title */
$counts = \App\Controllers\Admin\ManageController::navCounts();
$nav = [
    'Výroba katalógu' => [
        ['/admin/texty', '1 · Nové texty', null],
        ['/admin/kontrola', '2 · Kontrola textov', $counts['draft']],
        ['/admin/hlas', '3 · Hlas a zverejnenie', $counts['approved']],
        ['/admin/katalog', 'Zverejnený katalóg', $counts['published']],
    ],
    'Správa' => [
        ['/admin/hlasenia', 'Hlásenia chýb', $counts['reports']],
        ['/admin/hlasy', 'Hlasy', null],
        ['/admin/pouzivatelia', 'Používatelia', null],
        ['/admin/naklady', 'Náklady', null],
    ],
];
$path = \App\Core\Http::path();
?>
<!doctype html>
<html lang="sk">
<head>
<?= \App\Core\View::render('layouts/_head', ['title' => $title]) ?>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script type="module" src="<?= asset('js/admin.js') ?>"></script>
</head>
<body class="admin">
<?= \App\Core\View::render('layouts/_sprite') ?>
<aside class="admin-side">
  <a class="wordmark" href="/admin"><?= e(config('app.name')) ?> <small>administrácia</small></a>
  <nav aria-label="Administrácia">
    <?php foreach ($nav as $group => $links): ?>
      <p class="admin-side-group"><?= $group ?></p>
      <?php foreach ($links as [$href, $label, $count]): ?>
        <a href="<?= $href ?>"<?= $path === $href ? ' aria-current="page"' : '' ?>>
          <span><?= $label ?></span>
          <?php if ($count): ?><span class="count"><?= (int) $count ?></span><?php endif ?>
        </a>
      <?php endforeach ?>
    <?php endforeach ?>
  </nav>
  <a class="admin-side-back" href="/katalog"><?= icon('back') ?><span>Späť do aplikácie</span></a>
</aside>
<main class="admin-main">
  <?= \App\Core\View::render('layouts/_flash', ['flash' => $flash ?? null]) ?>
  <?= $content ?>
</main>
</body>
</html>
