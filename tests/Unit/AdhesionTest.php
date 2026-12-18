<?php

use App\Models\AdhesionAssociation;
use App\Models\AdhesionSection;
use App\Models\LignePaiement;
use Illuminate\Database\Capsule\Manager as Capsule;

dataset('adhesions', [
    'association' => [AdhesionAssociation::class, 'adhesion_association_id'],
    'section'     => [AdhesionSection::class, 'adhesion_section_id'],
]);

function creerAdhesion(string $classe, float $montant): object
{
    $data = [
        'utilisateur_id' => 1,
        'saison'         => '2026-2027',
        'montant'        => $montant,
    ];

    $data += $classe === AdhesionAssociation::class
        ? ['association_id' => 1]
        : ['section_id' => 1, 'statut' => 'inscrit'];

    return $classe::create($data);
}

it('totalPaye utilise la somme déjà chargée', function (string $classe) {
    $adh = new $classe(['montant' => 100]);
    $adh->paiements_sum_montant = 20;

    expect($adh->totalPaye())->toBe('20.00');
    expect($adh->reste())->toBe('80.00');
})->with(['association' => [AdhesionAssociation::class], 'section' => [AdhesionSection::class]]);

it('totalPaye calcule la somme des paiements en base', function (string $classe, string $colonne) {
    $adh = creerAdhesion($classe, 100);

    LignePaiement::create([$colonne => $adh->id, 'montant' => 20]);
    LignePaiement::create([$colonne => $adh->id, 'montant' => 30.5]);

    expect($adh->totalPaye())->toBe('50.50');
})->with('adhesions');

it('totalPaye vaut 0.00 sans paiement', function (string $classe) {
    expect(creerAdhesion($classe, 100)->totalPaye())->toBe('0.00');
})->with(['association' => [AdhesionAssociation::class], 'section' => [AdhesionSection::class]]);

it('reste = montant - total payé', function (string $classe, string $colonne) {
    $adh = creerAdhesion($classe, 100);
    LignePaiement::create([$colonne => $adh->id, 'montant' => 20]);

    expect($adh->reste())->toBe('80.00');
})->with('adhesions');

it('reste vaut 0.00 quand tout est payé', function (string $classe, string $colonne) {
    $adh = creerAdhesion($classe, 50);
    LignePaiement::create([$colonne => $adh->id, 'montant' => 50]);

    expect($adh->reste())->toBe('0.00');
})->with('adhesions');

it('le scope saison filtre sur la saison', function (string $classe) {
    $a = creerAdhesion($classe, 10);
    $b = $classe::create(
        array_merge($a->getAttributes(), ['id' => null, 'saison' => '2025-2026'])
    );

    $ids = $classe::saison('2026-2027')->pluck('id')->all();

    expect($ids)->toBe([$a->id])
        ->and($ids)->not->toContain($b->id);
})->with(['association' => [AdhesionAssociation::class], 'section' => [AdhesionSection::class]]);