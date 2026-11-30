<?php

// Spracúva frontu úloh (texty a hlas pre katalóg) bez otvorenej administrácie.
// Voliteľné: nastav v cron-e hostingu raz za minútu:  php /cesta/k/projektu/bin/worker.php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
App\Core\App::boot($root);

$deadline = time() + 50;
while (time() < $deadline && App\Services\Jobs::runNext(20.0)) {
    // ďalšia úloha
}
