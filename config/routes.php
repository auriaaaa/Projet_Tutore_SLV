<?php

declare(strict_types=1);

use App\Controllers\AccueilController;
use App\Controllers\DetailSectionController;
use Slim\App;

return function (App $app): void {
    $app->get('/', [AccueilController::class, 'index'])->setName('accueil');
    $app->get('/sections/{id}', [DetailSectionController::class, 'show'])->setName('detailSection');

};
