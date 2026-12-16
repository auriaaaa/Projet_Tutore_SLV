<?php

declare(strict_types=1);

use App\Models\AdhesionSection;
use App\Models\Affectation;
use App\Models\Association;
use App\Models\Section;
use App\Models\Utilisateur;

beforeEach(function () {
    $association = Association::create(['nom' => 'SLV', 'tarif_adhesion' => 50]);
    $this->danse = Section::create([
        'association_id' => $association->id,
        'nom' => 'Danse',
        'montant_annuel' => 70,
        'certificat_requis' => true,
    ]);
    $this->judo = Section::create([
        'association_id' => $association->id,
        'nom' => 'Judo',
        'montant_annuel' => 90,
    ]);
    $this->url = "/gestion/sections/{$this->danse->id}";

    $compte = fn (string $prenom, string $nom, string $email) => Utilisateur::create([
        'prenom' => $prenom,
        'nom' => $nom,
        'email' => $email,
        'mot_de_passe' => 'x',
        'date_naissance' => '1990-01-01',
    ]);

    $this->responsable = $compte('Thomas', 'Girard', 'thomas@test.fr');
    $this->encadrante = $compte('Camille', 'Laurent', 'camille@test.fr');
    $this->adherent = $compte('Hugo', 'Morel', 'hugo@test.fr');
    $lea = $compte('Léa', 'Roche', 'lea@test.fr');
    $sam = $compte('Sam', 'Leroy', 'sam@test.fr');
    $autreAdherent = $compte('Anna', 'Petit', 'anna@test.fr');

    foreach ([[$this->responsable, 'responsable'], [$this->encadrante, 'encadrant']] as [$personne, $role]) {
        Affectation::create([
            'utilisateur_id' => $personne->id, 'section_id' => $this->danse->id, 'role' => $role,
        ]);
    }

    $inscrire = fn (Section $section, Utilisateur $personne, string $saison) =>
        AdhesionSection::inscrireDirectement($personne, $section, $saison, $this->responsable);
    $hugo = $inscrire($this->danse, $this->adherent, '2026-2027');
    $inscrire($this->danse, $lea, '2026-2027')->desinscrire($this->responsable);
    $inscrire($this->danse, $lea, '2025-2026');
    $inscrire($this->judo, $autreAdherent, '2026-2027');
    $this->danse->adhesions()->create([
        'utilisateur_id' => $sam->id,
        'saison' => '2026-2027',
        'statut' => AdhesionSection::EN_ATTENTE,
        'montant' => $this->danse->montant_annuel,
    ]);
    $this->groupe = $this->danse->groupes()->create(['nom' => 'Tango']);
    $hugo->groupes()->attach($this->groupe);
    $hugo->paiements()->create(['montant' => 20, 'moyen' => 'cheque', 'date_paiement' => '2026-09-10']);
});

it('réutilise les droits de section sur les routes de gestion', function () {
    $reponse = ($this->ouvrir)($this->url);
    expect($reponse->getStatusCode())->toBe(302)
        ->and($reponse->getHeaderLine('Location'))->toBe('/connexion');

    $_SESSION['utilisateur_id'] = $this->adherent->id;
    expect(($this->ouvrir)($this->url)->getStatusCode())->toBe(403);

    $_SESSION['utilisateur_id'] = $this->encadrante->id;
    expect(($this->ouvrir)("/gestion/sections/{$this->judo->id}")->getStatusCode())->toBe(403)
        ->and(($this->ouvrir)('/gestion/sections/999999999')->getStatusCode())->toBe(404);

    $liste = (string) ($this->ouvrir)('/gestion/sections')->getBody();
    expect($liste)->toContain('Danse')->not->toContain('Judo');
});

it('présente les indicateurs de la saison et filtre les lignes indépendamment des totaux', function () {
    $_SESSION['utilisateur_id'] = $this->responsable->id;
    $reponse = ($this->ouvrir)($this->url);
    expect($reponse->getStatusCode())->toBe(200);
    expect((string) $reponse->getBody())
        ->toContain('<dt>Adhérents</dt><dd>1</dd>', '<dt>Désinscrits</dt><dd>1</dd>')
        ->toContain('<dt>Certificats manquants ou expirés</dt><dd>1</dd>', '50,00 €', 'Partiellement payé')
        ->toContain('Hugo Morel', 'Léa Roche', 'Sam Leroy')
        ->not->toContain('Anna Petit');

    $filtres = http_build_query(['recherche' => 'MOREL Hugo', 'groupe' => $this->groupe->id, 'statut' => 'inscrit']);
    $resultat = (string) ($this->ouvrir)($this->url . '?' . $filtres)->getBody();
    expect($resultat)->toContain('Hugo Morel', '50,00 €')->not->toContain('Léa Roche', 'Sam Leroy');

    $historique = (string) ($this->ouvrir)($this->url . '?saison=2025-2026&recherche=Lea')->getBody();
    expect($historique)->toContain('Léa Roche', '70,00 €', '<td>À payer</td>')->not->toContain('Hugo Morel');
});

it('réserve les données de paiement et les actions du responsable au bon rôle', function () {
    $_SESSION['utilisateur_id'] = $this->encadrante->id;
    $reponse = ($this->ouvrir)($this->url . '?statut=desinscrit');
    expect($reponse->getStatusCode())->toBe(200);
    expect((string) $reponse->getBody())
        ->toContain('Vue encadrant', 'Hugo Morel', 'Tango', 'Manquant')
        ->not->toContain('Léa Roche', 'Sam Leroy', '<th scope="col">Paiement</th>', '50,00 €', 'Enregistrer un paiement');

    $this->encadrante->forceFill(['est_admin' => true])->save();
    expect((string) ($this->ouvrir)($this->url)->getBody())->toContain('Reste à payer', 'Partiellement payé');
});
