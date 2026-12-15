<?php

declare(strict_types=1);

use App\Middlewares\Droit;
use App\Models\AdhesionSection;
use App\Models\Affectation;
use App\Models\Association;
use App\Models\Section;
use App\Models\Utilisateur;
use Illuminate\Database\Capsule\Manager;
use Slim\Psr7\Factory\ServerRequestFactory;

beforeEach(function () {
    $this->app = require __DIR__ . '/../../config/app.php';
    Manager::connection()->beginTransaction();
    $_SESSION = [];

    $slv = Association::create(['nom' => 'SLV', 'tarif_adhesion' => 50]);
    $this->tennis = Section::create(['association_id' => $slv->id, 'nom' => 'Tennis de table', 'montant_annuel' => 100]);
    $this->judo = Section::create(['association_id' => $slv->id, 'nom' => 'Judo', 'montant_annuel' => 100]);

    $personne = fn (string $nom) => Utilisateur::create([
        'nom' => $nom, 'prenom' => 'Test', 'email' => "$nom@test.fr",
        'mot_de_passe' => 'x', 'date_naissance' => '1990-01-01',
    ]);
    $role = fn (Utilisateur $u, Section $s, string $role, bool $actif = true) => Affectation::create([
        'utilisateur_id' => $u->id, 'section_id' => $s->id, 'role' => $role, 'actif' => $actif,
    ]);

    // Les rôles portent tous sur le tennis de table, sauf « responsable du judo »
    $this->personnes = [
        'inscrit' => $personne('inscrit'),
        'adhérent' => $personne('adherent'),
        'encadrant' => $personne('encadrant'),
        'responsable' => $personne('responsable'),
        'ancien responsable' => $personne('ancien'),
        'responsable du judo' => $personne('judo'),
        'compte désactivé' => $personne('desactive'),
        'admin' => $personne('admin'),
    ];
    AdhesionSection::inscrireDirectement(
        $this->personnes['adhérent'], $this->tennis, '2026-2027', $this->personnes['responsable']
    );
    $role($this->personnes['encadrant'], $this->tennis, 'encadrant');
    $role($this->personnes['responsable'], $this->tennis, 'responsable');
    $role($this->personnes['ancien responsable'], $this->tennis, 'responsable', false);
    $role($this->personnes['responsable du judo'], $this->judo, 'responsable');
    $role($this->personnes['responsable du judo'], $this->tennis, 'encadrant', false);
    $role($this->personnes['compte désactivé'], $this->tennis, 'responsable');
    $this->personnes['compte désactivé']->forceFill(['actif' => false])->save();
    $this->personnes['admin']->forceFill(['est_admin' => true])->save();

    // Routes factices, en attendant les vraies pages de gestion
    $ok = function ($request, $response) {
        $response->getBody()->write($request->getAttribute('utilisateur')->nom . '/' . $request->getAttribute('section')?->nom);

        return $response;
    };
    $this->app->get('/test/profil', $ok)->add(Droit::connecte());
    $this->app->get('/test/{section_id}/groupes', $ok)->add(Droit::encadrant());
    $this->app->post('/test/{section_id}/paiements', $ok)->add(Droit::responsable());
    $this->app->get('/test/comptes', $ok)->add(Droit::admin());

    $this->demander = function (?string $qui, string $methode, string $url) {
        $_SESSION = $qui === null ? [] : ['utilisateur_id' => $this->personnes[$qui]->id];

        return $this->app->handle((new ServerRequestFactory())->createServerRequest($methode, $url));
    };
});

afterEach(function () {
    Manager::connection()->rollBack();
    $_SESSION = [];
});

// 302 : renvoyé vers la connexion, 403 : accès refusé, 200 : autorisé
it('donne accès aux bonnes personnes', function (?string $qui, int $profil, int $groupes, int $paiements, int $comptes) {
    $tennis = $this->tennis->id;

    expect(($this->demander)($qui, 'GET', '/test/profil')->getStatusCode())->toBe($profil, 'profil')
        ->and(($this->demander)($qui, 'GET', "/test/$tennis/groupes")->getStatusCode())->toBe($groupes, 'groupes')
        ->and(($this->demander)($qui, 'POST', "/test/$tennis/paiements")->getStatusCode())->toBe($paiements, 'paiements')
        ->and(($this->demander)($qui, 'GET', '/test/comptes')->getStatusCode())->toBe($comptes, 'comptes');
})->with([
    //                        qui                    profil groupes paiements comptes
    'non connecté' =>        [null,                  302,   302,    302,      302],
    'compte désactivé' =>    ['compte désactivé',    302,   302,    302,      302],
    'inscrit' =>             ['inscrit',             200,   403,    403,      403],
    'adhérent' =>            ['adhérent',            200,   403,    403,      403],
    'encadrant' =>           ['encadrant',           200,   200,    403,      403],
    'responsable' =>         ['responsable',         200,   200,    200,      403],
    'ancien responsable' =>  ['ancien responsable',  200,   403,    403,      403],
    'responsable du judo' => ['responsable du judo', 200,   403,    403,      403],
    'admin' =>               ['admin',               200,   200,    200,      200],
]);

it("renvoie vers la page de connexion quand on n'est pas connecté", function () {
    expect(($this->demander)(null, 'GET', '/test/profil')->getHeaderLine('Location'))->toBe('/connexion');
});

it("explique le refus à la personne", function () {
    $page = (string) ($this->demander)('encadrant', 'POST', "/test/{$this->tennis->id}/paiements")->getBody();

    expect($page)->toContain("Vous n'avez pas les droits");
});

it('donne la personne et la section au contrôleur', function () {
    $page = (string) ($this->demander)('responsable', 'GET', "/test/{$this->tennis->id}/groupes")->getBody();

    expect($page)->toBe('responsable/Tennis de table');
});

it("répond 404 si la section n'existe pas", function () {
    expect(($this->demander)('admin', 'GET', '/test/999999/groupes')->getStatusCode())->toBe(404);
});
