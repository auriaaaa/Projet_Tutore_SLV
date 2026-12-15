<?php

declare(strict_types=1);

use App\Middlewares\DroitMiddleware as Droit;
use App\Models\Utilisateur;
use Illuminate\Database\Capsule\Manager;
use Slim\Psr7\Factory\ServerRequestFactory;

beforeEach(function () {
    // Comme dans public/index.php, mais sans cookie
    session_start(['use_cookies' => 0, 'cache_limiter' => '']);
    $_SESSION = [];

    $this->app = require __DIR__ . '/../../config/app.php';
    $this->app->get('/test/profil', fn($request, $response) => $response)->add(Droit::connecte());
    Manager::connection()->beginTransaction();

    $this->marie = Utilisateur::create([
        'nom' => 'Dupont',
        'prenom' => 'Marie',
        'email' => 'marie@test.fr',
        'mot_de_passe' => password_hash('bon-mot-de-passe', PASSWORD_BCRYPT, ['cost' => 4]),
        'date_naissance' => '1996-07-22',
    ]);

    $this->ouvrir = fn(string $url) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('GET', $url)
    );
    $this->envoyer = fn(string $url, array $champs = []) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('POST', $url)->withParsedBody($champs)
    );
    $this->connecter = fn(string $email = 'marie@test.fr', string $mdp = 'bon-mot-de-passe') =>
        ($this->envoyer)('/connexion', ['email' => $email, 'mot_de_passe' => $mdp]);
});

afterEach(function () {
    Manager::connection()->rollBack();
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
});

it('affiche le formulaire de connexion', function () {
    $reponse = ($this->ouvrir)('/connexion');

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())->toContain('name="email"')->toContain('name="mot_de_passe"');
});

it('connecte la personne et la renvoie à l\'accueil', function () {
    $reponse = ($this->connecter)();

    expect($reponse->getStatusCode())->toBe(302)
        ->and($reponse->getHeaderLine('Location'))->toBe('/')
        ->and($_SESSION['utilisateur_id'])->toBe($this->marie->id);
});

it('change le numéro de session à la connexion', function () {
    $avant = session_id();
    ($this->connecter)();

    expect(session_id())->not->toBe($avant);
});

it('refuse avec le même message dans tous les cas', function (string $email, string $mdp, bool $actif) {
    $this->marie->forceFill(['actif' => $actif])->save();

    $reponse = ($this->connecter)($email, $mdp);

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())->toContain('Email ou mot de passe incorrect.')
        ->and($_SESSION)->toBe([]);
})->with([
            'mauvais mot de passe' => ['marie@test.fr', 'mauvais', true],
            'email inconnu' => ['inconnu@test.fr', 'bon-mot-de-passe', true],
            'compte désactivé' => ['marie@test.fr', 'bon-mot-de-passe', false],
            'champs vides' => ['', '', true],
        ]);

it("garde l'email saisi mais jamais le mot de passe", function () {
    $page = (string) ($this->connecter)('marie@test.fr', 'mauvais-secret')->getBody();

    expect($page)->toContain('value="marie@test.fr"')->not->toContain('mauvais-secret');
});

it('adapte le menu selon la connexion', function () {
    expect((string) ($this->ouvrir)('/sections')->getBody())
        ->toContain('Se connecter')->not->toContain('Se déconnecter');

    ($this->connecter)();

    expect((string) ($this->ouvrir)('/sections')->getBody())
        ->toContain('Se déconnecter')->not->toContain('Se connecter');
});

it("renvoie à l'accueil une personne déjà connectée", function (string $url) {
    ($this->connecter)();

    expect(($this->ouvrir)($url)->getHeaderLine('Location'))->toBe('/');
})->with(['/connexion', '/inscription']);

it('ouvre les pages protégées après la connexion, et plus après la déconnexion', function () {
    expect(($this->ouvrir)('/test/profil')->getStatusCode())->toBe(302);

    ($this->connecter)();
    expect(($this->ouvrir)('/test/profil')->getStatusCode())->toBe(200);

    $reponse = ($this->envoyer)('/deconnexion');
    expect($reponse->getHeaderLine('Location'))->toBe('/')
        ->and($_SESSION)->toBe([])
        ->and(($this->ouvrir)('/test/profil')->getStatusCode())->toBe(302);
});

it('déconnecte une personne dont le compte est désactivé entre-temps', function () {
    ($this->connecter)();
    $this->marie->forceFill(['actif' => false])->save();

    expect(($this->ouvrir)('/test/profil')->getStatusCode())->toBe(302)
        ->and($_SESSION)->toBe([]);
});
