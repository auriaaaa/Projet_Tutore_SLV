<?php

use Slim\Psr7\Factory\ServerRequestFactory;

it('refuse un POST sans token', function () {
    $requete = (new ServerRequestFactory())
        ->createServerRequest('POST', '/connexion')
        ->withParsedBody(['email' => 'a@b.fr', 'mot_de_passe' => 'x']);

    expect($this->app->handle($requete)->getStatusCode())->toBe(403);
});

it('accepte un POST avec le bon token', function () {
    $reponse = ($this->envoyer)('/connexion', ['email' => 'a@b.fr', 'mot_de_passe' => 'x']);

    // Mauvais identifiants : la page se réaffiche (200), mais sans refus csrf (403)
    expect($reponse->getStatusCode())->not->toBe(403);
});