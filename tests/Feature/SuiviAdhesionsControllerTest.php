<?php

use App\Controllers\SuiviAdhesionsController;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Database\Capsule\Manager as Capsule;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Views\Twig;
use Twig\Loader\ArrayLoader;

function appeler(Utilisateur $u): array
{
    $twig = new Twig(new ArrayLoader([
        'adhesions/index.twig' =>
            '{{ {"recap": recap, "lignes": lignes, "nb": paiements|length}|json_encode|raw }}',
    ]));

    $request = (new ServerRequestFactory())->createServerRequest('GET', '/suivi')
        ->withAttribute('view', $twig)
        ->withAttribute('utilisateur', $u);

    $response = (new SuiviAdhesionsController())
        ->index($request, (new ResponseFactory())->createResponse());

    return json_decode((string) $response->getBody(), true);
}

beforeEach(function () {
    Carbon::setTestNow('2026-12-18');

    Capsule::table('association')->insert(['id' => 1, 'nom' => 'Association SLV']);
    Capsule::table('section')->insert([
        ['id' => 1, 'nom' => 'Judo'],
        ['id' => 2, 'nom' => 'Tennis de table'],
        ['id' => 3, 'nom' => 'Danse'],
    ]);

    $this->user = Utilisateur::create(['nom' => 'Dupont', 'prenom' => 'Léa']);
    $this->u = $this->user->id;
});

it('affiche les adhésions de la saison avec les totaux', function () {
    Capsule::table('adhesion_association')->insert(
        ['id' => 1, 'utilisateur_id' => $this->u, 'association_id' => 1, 'saison' => '2026-2027', 'montant' => 50]
    );
    Capsule::table('adhesion_section')->insert([
        ['id' => 1, 'utilisateur_id' => $this->u, 'section_id' => 1, 'saison' => '2026-2027', 'statut' => 'inscrit', 'montant' => 100],
        ['id' => 2, 'utilisateur_id' => $this->u, 'section_id' => 2, 'saison' => '2026-2027', 'statut' => 'en_attente', 'montant' => 100],
    ]);
    Capsule::table('ligne_paiement')->insert([
        ['adhesion_association_id' => 1, 'montant' => 50, 'date_paiement' => '2026-09-20'],
        ['adhesion_section_id' => 1, 'montant' => 20, 'date_paiement' => '2026-09-12'],
    ]);

    $data = appeler($this->user);

    expect($data['lignes'])->toHaveCount(3)
        ->and(array_column($data['lignes'], 'nom'))->toBe(['Association SLV', 'Judo', 'Tennis de table'])
        ->and($data['recap']['total'])->toEqual(250)
        ->and($data['recap']['dejaPaye'])->toEqual(70)
        ->and($data['recap']['aPayer'])->toEqual(180)
        ->and($data['nb'])->toBe(2);
});

it('ignore les autres saisons et les adhésions désinscrites ou refusées', function () {
    Capsule::table('adhesion_section')->insert([
        ['utilisateur_id' => $this->u, 'section_id' => 1, 'saison' => '2025-2026', 'statut' => 'inscrit',    'montant' => 100],
        ['utilisateur_id' => $this->u, 'section_id' => 2, 'saison' => '2026-2027', 'statut' => 'desinscrit', 'montant' => 100],
        ['utilisateur_id' => $this->u, 'section_id' => 3, 'saison' => '2026-2027', 'statut' => 'refuse',     'montant' => 100],
    ]);

    $data = appeler($this->user);

    expect($data['lignes'])->toBe([])
        ->and($data['recap']['total'])->toEqual(0);
});

it('ne montre pas les adhésions des autres utilisateurs', function () {
    $autre = Utilisateur::create(['nom' => 'Martin', 'prenom' => 'Paul']);
    Capsule::table('adhesion_section')->insert(
        ['utilisateur_id' => $autre->id, 'section_id' => 1, 'saison' => '2026-2027', 'statut' => 'inscrit', 'montant' => 100]
    );

    expect(appeler($this->user)['lignes'])->toBe([]);
});

it('fonctionne sans adhésion à l\'association', function () {
    Capsule::table('adhesion_section')->insert(
        ['utilisateur_id' => $this->u, 'section_id' => 1, 'saison' => '2026-2027', 'statut' => 'inscrit', 'montant' => 100]
    );

    $data = appeler($this->user);

    expect($data['lignes'])->toHaveCount(1)
        ->and($data['recap']['aPayer'])->toEqual(100);
});