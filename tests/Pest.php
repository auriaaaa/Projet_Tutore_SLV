<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

// Avant chaque test : session, app, transaction (annulée à la fin : la base de test reste vide)
pest()->beforeEach(function () {
    demarrerSession();
    $this->app = require __DIR__ . '/../config/app.php';
    Manager::connection()->beginTransaction();

    $this->ouvrir = fn(string $url) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('GET', $url)
    );
    $this->envoyer = fn(string $url, array $champs = []) => $this->app->handle(
        requetePost($this->app, $url, $champs)
    );
})->afterEach(function () {
    Manager::connection()->rollBack();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
})->in('Feature');

// Démarre une session sans cookie, comme public/index.php
function demarrerSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start(['use_cookies' => 0, 'cache_limiter' => '']);
    }
    $_SESSION = [];
}

// Champs du token csrf, lus dans une page qui contient un formulaire :
// /sections quand on est connecté (formulaire de déconnexion du menu), /connexion sinon
function champsCsrf(App $app): array
{
    foreach (['/sections', '/connexion'] as $url) {
        $html = (string) $app->handle((new ServerRequestFactory())->createServerRequest('GET', $url))->getBody();
        preg_match_all('/<input type="hidden" name="(csrf[^"]*)" value="([^"]*)">/', $html, $trouves);

        if ($trouves[1] !== []) {
            return array_combine($trouves[1], $trouves[2]);
        }
    }

    throw new RuntimeException('Aucun token csrf trouvé dans /sections ni /connexion');
}

// Requête POST avec le token csrf
function requetePost(App $app, string $url, array $champs = []): ServerRequestInterface
{
    return (new ServerRequestFactory())
        ->createServerRequest('POST', $url)
        ->withParsedBody($champs + champsCsrf($app));
}