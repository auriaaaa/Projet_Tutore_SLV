<?php

declare(strict_types=1);

use App\Controllers\AccueilController;
use Slim\App;

return function (App $app): void {
    $app->get('/', [AccueilController::class, 'index'])->setName('accueil');
};
