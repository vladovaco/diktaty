<?php

// Vstupný bod aplikácie: všetky adresy okrem statických súborov idú sem.

use App\Controllers\AccountController;
use App\Controllers\Admin\JobsController;
use App\Controllers\Admin\ManageController;
use App\Controllers\Admin\PipelineController;
use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\CatalogController;
use App\Controllers\GenerateController;
use App\Controllers\PageController;
use App\Controllers\PlayerController;
use App\Controllers\ReportController;
use App\Core\App;
use App\Core\Http;
use App\Core\Router;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
App::boot($root);
Http::securityHeaders();

$router = new Router();

// Verejné stránky
$router->get('/', [PageController::class, 'home'], 'public');
$router->get('/cennik', [PageController::class, 'pricing'], 'public');
$router->get('/obchodne-podmienky', [PageController::class, 'terms'], 'public');
$router->get('/ochrana-osobnych-udajov', [PageController::class, 'privacy'], 'public');

// Prihlásenie kódom z e-mailu
$router->get('/prihlasenie', [AuthController::class, 'form'], 'guest');
$router->post('/prihlasenie', [AuthController::class, 'sendCode'], 'guest');
$router->get('/prihlasenie/kod', [AuthController::class, 'codeForm'], 'guest');
$router->post('/prihlasenie/kod', [AuthController::class, 'verify'], 'guest');
$router->get('/prihlasenie/zariadenia', [AuthController::class, 'deviceLimit'], 'guest');
$router->post('/prihlasenie/zariadenia', [AuthController::class, 'replaceDevice'], 'guest');
$router->post('/odhlasenie', [AuthController::class, 'logout']);

// Katalóg a diktovanie
$router->get('/katalog', [CatalogController::class, 'index']);
$router->get('/diktat/{id}', [CatalogController::class, 'show']);
$router->get('/historia', [CatalogController::class, 'history']);
$router->post('/diktat/{id}/pisat', [PlayerController::class, 'begin']);
$router->get('/diktat/{id}/pisat', [PlayerController::class, 'play']);
$router->post('/api/diktat/{id}/zaciatok', [PlayerController::class, 'restart']);
$router->post('/api/pokus/{id}', [PlayerController::class, 'finish']);
$router->get('/audio/{id}/{voice}/{key}', [PlayerController::class, 'audio']);

// Diktát na mieru
$router->get('/na-mieru', [GenerateController::class, 'form']);
$router->post('/api/na-mieru', [GenerateController::class, 'create']);
$router->get('/api/na-mieru/{id}', [GenerateController::class, 'status']);

// Našiel som chybu
$router->post('/api/hlasenie', [ReportController::class, 'store']);

// Účet
$router->get('/ucet', [AccountController::class, 'index']);
$router->post('/ucet/deti', [AccountController::class, 'addChild']);
$router->post('/ucet/deti/{id}/zmazat', [AccountController::class, 'deleteChild']);
$router->post('/ucet/zariadenia/{id}/odhlasit', [AccountController::class, 'revokeDevice']);
$router->post('/ucet/zariadenia/{id}/premenovat', [AccountController::class, 'renameDevice']);
$router->post('/ucet/hlas', [AccountController::class, 'setVoice']);
$router->get('/ucet/export', [AccountController::class, 'export']);
$router->post('/ucet/zmazat', [AccountController::class, 'deleteAccount']);

// Platby
$router->post('/platba/predplatne', [BillingController::class, 'subscribe']);
$router->post('/platba/kredity', [BillingController::class, 'buyPack']);
$router->post('/platba/portal', [BillingController::class, 'portal']);
$router->get('/platba/hotovo', [BillingController::class, 'done']);
$router->post('/stripe/webhook', [BillingController::class, 'webhook'], 'public', csrf: false);

// Administrácia: výroba katalógu
$router->get('/admin', [ManageController::class, 'dashboard'], 'admin');
$router->get('/admin/texty', [PipelineController::class, 'texts'], 'admin');
$router->post('/admin/texty', [PipelineController::class, 'startTexts'], 'admin');
$router->get('/admin/kontrola', [PipelineController::class, 'review'], 'admin');
$router->get('/admin/hlas', [PipelineController::class, 'audio'], 'admin');
$router->post('/admin/hlas', [PipelineController::class, 'startAudio'], 'admin');
$router->get('/admin/katalog', [PipelineController::class, 'catalog'], 'admin');
$router->get('/admin/diktat/{id}', [PipelineController::class, 'edit'], 'admin');
$router->post('/admin/diktat/{id}', [PipelineController::class, 'save'], 'admin');
$router->post('/admin/hromadne', [PipelineController::class, 'bulk'], 'admin');
$router->post('/admin/ulohy/spustit', [JobsController::class, 'run'], 'admin');
$router->get('/admin/ulohy/stav', [JobsController::class, 'status'], 'admin');

// Administrácia: správa
$router->get('/admin/hlasy', [ManageController::class, 'voices'], 'admin');
$router->post('/admin/hlasy', [ManageController::class, 'addVoice'], 'admin');
$router->post('/admin/hlasy/{id}', [ManageController::class, 'updateVoice'], 'admin');
$router->get('/admin/hlasy/{id}/ukazka', [ManageController::class, 'voiceSample'], 'admin');
$router->get('/admin/hlasenia', [ManageController::class, 'reports'], 'admin');
$router->post('/admin/hlasenia/{id}', [ManageController::class, 'updateReport'], 'admin');
$router->get('/admin/pouzivatelia', [ManageController::class, 'users'], 'admin');
$router->post('/admin/pouzivatelia/{id}/kredity', [ManageController::class, 'grantCredits'], 'admin');
$router->get('/admin/naklady', [ManageController::class, 'costs'], 'admin');

try {
    $router->dispatch();
} catch (Throwable $error) {
    error_log($error);
    if (config('app.debug')) {
        throw $error;
    }
    Http::fail(500, 'Niečo sa pokazilo. Skús to o chvíľu znova.');
}
