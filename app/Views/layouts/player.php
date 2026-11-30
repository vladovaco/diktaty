<?php /** Diktovanie na celú obrazovku, bez ponuky. @var string $content @var string $title */ ?>
<!doctype html>
<html lang="sk">
<head>
<?= \App\Core\View::render('layouts/_head', ['title' => $title]) ?>
<script type="module" src="<?= asset('js/player.js') ?>"></script>
</head>
<body>
<?= \App\Core\View::render('layouts/_sprite') ?>
<main id="app">
<?= $content ?>
</main>
</body>
</html>
