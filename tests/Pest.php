<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

function bootDb(): void
{
    $capsule = new Capsule();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
    $capsule->setAsGlobal();
    $capsule->bootEloquent();

    $s = Capsule::schema();

    $s->create('utilisateur', function (Blueprint $t) {
        $t->increments('id');
        $t->string('nom')->nullable();
        $t->string('prenom')->nullable();
        $t->string('email')->nullable();
        $t->boolean('est_admin')->default(false);
        $t->boolean('actif')->default(true);
        $t->unsignedInteger('responsable_legal_id')->nullable();
    });
    $s->create('association', function (Blueprint $t) {
        $t->increments('id');
        $t->string('nom');
        $t->decimal('tarif_adhesion', 8, 2)->nullable();
        $t->boolean('actif')->default(true);
    });
    $s->create('section', function (Blueprint $t) {
        $t->increments('id');
        $t->unsignedInteger('association_id')->nullable();
        $t->unsignedInteger('categorie_id')->nullable();
        $t->string('nom');
        $t->decimal('montant_annuel', 8, 2)->nullable();
        $t->boolean('actif')->default(true);
    });
    $s->create('adhesion_association', function (Blueprint $t) {
        $t->increments('id');
        $t->unsignedInteger('utilisateur_id');
        $t->unsignedInteger('association_id');
        $t->string('saison');
        $t->decimal('montant', 8, 2);
        $t->dateTime('date_creation')->nullable();
    });
    $s->create('adhesion_section', function (Blueprint $t) {
        $t->increments('id');
        $t->unsignedInteger('utilisateur_id');
        $t->unsignedInteger('section_id');
        $t->string('saison');
        $t->string('statut');
        $t->decimal('montant', 8, 2);
        $t->dateTime('date_inscription')->nullable();
        $t->unsignedInteger('inscrit_par_id')->nullable();
        $t->dateTime('date_traitement')->nullable();
        $t->unsignedInteger('traite_par_id')->nullable();
        $t->dateTime('date_desinscription')->nullable();
        $t->unsignedInteger('desinscrit_par_id')->nullable();
    });
    $s->create('ligne_paiement', function (Blueprint $t) {
        $t->increments('id');
        $t->unsignedInteger('adhesion_section_id')->nullable();
        $t->unsignedInteger('adhesion_association_id')->nullable();
        $t->decimal('montant', 8, 2);
        $t->string('moyen')->nullable();
        $t->date('date_paiement')->nullable();
        $t->unsignedInteger('enregistre_par_id')->nullable();
    });
}

uses()->beforeEach(fn () => bootDb())->in('Unit', 'Feature');

afterEach(fn () => \Carbon\Carbon::setTestNow());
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
