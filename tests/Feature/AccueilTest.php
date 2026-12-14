<?php

declare(strict_types=1);

use Slim\Psr7\Factory\ServerRequestFactory;

it("affiche la page d'accueil", function () {
    $app = require __DIR__ . '/../../config/app.php';

    $reponse = $app->handle((new ServerRequestFactory())->createServerRequest('GET', '/'));

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())->toContain('Sports et Loisirs Vincéens');
});
