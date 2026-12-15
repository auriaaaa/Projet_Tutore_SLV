<?php

declare(strict_types=1);

use App\Models\Affectation;
use App\Models\Association;
use App\Models\Categorie;
use App\Models\Section;
use App\Models\Utilisateur;
use Illuminate\Database\Capsule\Manager;
use Slim\Psr7\Factory\ServerRequestFactory;

// Chaque test tourne dans une transaction annulée à la fin : slv_test reste vide.
beforeEach(function () {
    $this->app = require __DIR__ . '/../../config/app.php';
    Manager::connection()->beginTransaction();

    $this->slv = Association::create(['nom' => 'SLV', 'tarif_adhesion' => 50]);
    $this->autre = Association::create(['nom' => 'Association B', 'tarif_adhesion' => 40]);
    $this->danse = Categorie::create(['nom' => 'Danse']);
    $this->combat = Categorie::create(['nom' => 'Sport de combat']);

    $this->judo = Section::create([
        'association_id' => $this->slv->id, 'categorie_id' => $this->combat->id,
        'nom' => 'Judo', 'montant_annuel' => 100,
    ]);
    Section::create([
        'association_id' => $this->slv->id, 'categorie_id' => $this->danse->id,
        'nom' => 'Danse de salon', 'montant_annuel' => 70.5,
    ]);
    Section::create([
        'association_id' => $this->autre->id, 'categorie_id' => $this->combat->id,
        'nom' => 'Boxe', 'montant_annuel' => 45,
    ]);

    $this->page = function (array $filtres = []): string {
        $requete = (new ServerRequestFactory())
            ->createServerRequest('GET', '/sections?' . http_build_query($filtres));
        $reponse = $this->app->handle($requete);
        expect($reponse->getStatusCode())->toBe(200);

        return (string) $reponse->getBody();
    };

    // Noms des sections affichées, dans l'ordre de la page
    $this->sections = function (array $filtres = []): array {
        preg_match_all('#<h2>(.*?)</h2>#', ($this->page)($filtres), $noms);

        return $noms[1];
    };
});

afterEach(function () {
    Manager::connection()->rollBack();
});

it('affiche les sections par ordre alphabétique', function () {
    expect(($this->sections)())->toBe(['Boxe', 'Danse de salon', 'Judo']);
});

it("n'affiche pas une section désactivée", function () {
    $this->judo->actif = false;
    $this->judo->date_desactivation = '2026-07-01';
    $this->judo->save();

    expect(($this->sections)())->toBe(['Boxe', 'Danse de salon']);
});

it('affiche le montant avec deux chiffres après la virgule', function () {
    expect(($this->page)())->toContain('70,50 €')->toContain('100,00 €');
});

it("affiche l'encadrant seulement s'il est encore actif", function (bool $actif) {
    $camille = Utilisateur::create([
        'nom' => 'Laurent', 'prenom' => 'Camille', 'email' => 'camille@test.fr',
        'mot_de_passe' => 'x', 'date_naissance' => '1992-01-20',
    ]);
    Affectation::create([
        'utilisateur_id' => $camille->id, 'section_id' => $this->judo->id,
        'role' => 'encadrant', 'actif' => $actif,
    ]);

    expect(str_contains(($this->page)(), 'Encadrant : Camille Laurent'))->toBe($actif);
})->with(['actif' => true, 'retiré' => false]);

it("n'affiche pas « Encadrant » quand la section n'en a pas", function () {
    expect(($this->page)())->not->toContain('Encadrant');
});

it('filtre par nom, même incomplet', function () {
    expect(($this->sections)(['recherche' => 'dan']))->toBe(['Danse de salon']);
});

it('filtre par catégorie', function () {
    expect(($this->sections)(['categorie' => $this->combat->id]))->toBe(['Boxe', 'Judo']);
});

it('filtre par association', function () {
    expect(($this->sections)(['association' => $this->autre->id]))->toBe(['Boxe']);
});

it('combine les filtres', function () {
    expect(($this->sections)(['association' => $this->slv->id, 'categorie' => $this->combat->id]))
        ->toBe(['Judo']);
});

it('affiche tout quand les filtres sont vides', function () {
    expect(($this->sections)(['recherche' => '', 'association' => '', 'categorie' => '']))->toHaveCount(3);
});

it('affiche un message quand aucune section ne correspond', function () {
    expect(($this->page)(['recherche' => 'zzz']))
        ->toContain('Aucune section ne correspond à votre recherche.');
});

it('garde les choix dans le formulaire', function () {
    expect(($this->page)(['recherche' => 'jud', 'categorie' => $this->combat->id]))
        ->toContain('value="jud"')
        ->toContain('<option value="' . $this->combat->id . '" selected>');
});

it("affiche la photo de la section, ou un texte s'il n'y en a pas", function () {
    expect(($this->page)(['recherche' => 'judo']))->toContain('Pas de photo')->not->toContain('<img');

    $this->judo->update(['photo' => 'judo.jpg']);

    expect(($this->page)(['recherche' => 'judo']))
        ->toContain('src="/images/sections/judo.jpg"')
        ->not->toContain('Pas de photo');
});
