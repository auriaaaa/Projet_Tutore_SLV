<?php
declare(strict_types=1);

use App\Controllers\SectionController;
use App\Controllers\ConnexionController;

use App\Controllers\AdhesionSectionController;
use App\Controllers\AccueilController;
use App\Controllers\DetailSectionController;
use App\Controllers\InscriptionController;
use App\Controllers\CertificatController;
use App\Controllers\ProfilController;
use App\Controllers\GestionSectionController;
use App\Controllers\SuiviAdhesionsController;
use App\Middlewares\DroitMiddleware;
use Slim\App;

return function (App $app): void {
    $app->get('/', [AccueilController::class, 'index'])->setName('accueil');
    $app->get('/sections/{id}', [DetailSectionController::class, 'show'])->setName('detailSection');
    $app->get('/sections/{id}/adhesion', [AdhesionSectionController::class, 'show'])->setName('adhesionSection')->add(DroitMiddleware::connecte());;
    $app->post('/sections/{id}/adhesion/save', [AdhesionSectionController::class, 'save'])->setName('adhesionSectionSave')->add(DroitMiddleware::connecte());;

    $app->get('/inscription', [InscriptionController::class, 'afficher'])->setName('inscription');
    $app->post('/inscription', [InscriptionController::class, 'creer']);
    $app->get('/connexion', [ConnexionController::class, 'afficher'])->setName('connexion');
    $app->post('/connexion', [ConnexionController::class, 'connecter']);

    $app->get('/sections', [SectionController::class, 'index'])->setName('sections');
    $app->post('/deconnexion', [ConnexionController::class, 'deconnecter'])->setName('deconnexion');

    $app->get('/profil', [ProfilController::class, 'afficher'])->setName('profil')->add(DroitMiddleware::connecte());
    $app->get('/profil/modifier', [ProfilController::class, 'modifier'])->setName('modifierProfil')->add(DroitMiddleware::connecte());
    $app->post('/profil/modifier', [ProfilController::class, 'enregistrer'])->add(DroitMiddleware::connecte());
    $app->get('/profil/avatar', [ProfilController::class, 'choisirAvatar'])->setName('avatar')->add(DroitMiddleware::connecte());
    $app->post('/profil/avatar', [ProfilController::class, 'enregistrerAvatar'])->add(DroitMiddleware::connecte());

    $app->get('/gestion/sections', [GestionSectionController::class, 'index'])
        ->setName('sectionsGerees')->add(DroitMiddleware::connecte());
    $app->get('/gestion/sections/{section_id:[0-9]+}', [GestionSectionController::class, 'tableauDeBord'])
        ->setName('tableauDeBordSection')->add(DroitMiddleware::encadrant());

    $app->get('/suivi', [SuiviAdhesionsController::class, 'index'])->add(DroitMiddleware::connecte());
    $app->get('/profil/certificat', [CertificatController::class, 'afficher'])->setName('certificat')->add(DroitMiddleware::connecte());
    $app->post('/profil/certificat', [CertificatController::class, 'deposer'])->add(DroitMiddleware::connecte());
};

