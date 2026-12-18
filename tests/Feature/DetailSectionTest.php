<?php

declare(strict_types=1);

use App\Models\Association;
use App\Models\Section;
use Illuminate\Database\Capsule\Manager;
use Slim\Psr7\Factory\ServerRequestFactory;

// Chaque test tourne dans une transaction annulée à la fin : slv_test reste vide.
beforeEach(function () {
    $this->app = require __DIR__ . '/../../config/app.php';
    Manager::connection()->beginTransaction();

    $slv = Association::create(['nom' => 'SLV', 'tarif_adhesion' => 50]);
    $this->judo = Section::create([
        'association_id' => $slv->id,
        'nom' => 'Judo',
        'description' => 'Cours de judo pour tous les âges.',
        'montant_annuel' => 100,
    ]);

    $this->ouvrir = fn(string $url) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('GET', $url)
    );
});

afterEach(function () {
    Manager::connection()->rollBack();
});

it('affiche le nom et la description de la section', function () {
    $reponse = ($this->ouvrir)('/sections/' . $this->judo->id);

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())
        ->toContain('<h1>Judo</h1>')
        ->toContain('Cours de judo pour tous les âges.');
});

it("s'affiche sans description", function () {
    $this->judo->update(['description' => null]);

    $reponse = ($this->ouvrir)('/sections/' . $this->judo->id);

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())->toContain('<h1>Judo</h1>');
});

it('échappe le HTML du nom et de la description', function () {
    $this->judo->update([
        'nom' => '<script>alert(1)</script>',
        'description' => '<b>gras</b>',
    ]);

    $html = (string) ($this->ouvrir)('/sections/' . $this->judo->id)->getBody();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->toContain('&lt;script&gt;')
        ->not->toContain('<b>gras</b>');
});

it("renvoie une 404 pour une section qui n'existe pas", function (string $id) {
    $reponse = ($this->ouvrir)('/sections/' . $id);

    expect($reponse->getStatusCode())->toBe(404);
})->with([
    'id inconnu' => ['999999'],
    'id non numérique' => ['abc'],
]);
