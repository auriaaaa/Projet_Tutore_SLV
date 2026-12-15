<?php

declare(strict_types=1);

use App\Models\CertificatMedical;
use App\Models\Utilisateur;
use Illuminate\Database\Capsule\Manager;
use Slim\Psr7\Factory\ServerRequestFactory;

beforeEach(function () {
    $this->app = require __DIR__ . '/../../config/app.php';
    Manager::connection()->beginTransaction();

    $personne = fn (string $prenom, string $nom) => Utilisateur::create([
        'nom' => $nom, 'prenom' => $prenom, 'email' => strtolower($prenom) . '@test.fr',
        'mot_de_passe' => 'x', 'date_naissance' => '1996-07-22',
    ]);
    $this->marie = $personne('Marie', 'Dupont');
    $this->paul = $personne('Paul', 'Durand');

    $_SESSION = ['utilisateur_id' => $this->marie->id];

    $this->page = fn (string $url = '/profil') => (string) $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('GET', $url)
    )->getBody();

    $this->choisir = fn (mixed $avatar) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('POST', '/profil/avatar')->withParsedBody(['avatar' => $avatar])
    );

    // Envoie un formulaire valide, sauf pour les champs précisés
    $this->modifier = fn (array $champs = []) => $this->app->handle(
        (new ServerRequestFactory())->createServerRequest('POST', '/profil/modifier')->withParsedBody($champs + [
            'nom' => 'Martin', 'prenom' => 'Marie', 'email' => 'nouveau@test.fr',
            'telephone' => '06 12 34 56 78', 'adresse' => '12 rue des Sports, 54000 Nancy',
        ])
    );
});

afterEach(function () {
    Manager::connection()->rollBack();
    $_SESSION = [];
});

it("renvoie à la connexion quand on n'est pas connecté", function () {
    $_SESSION = [];

    $reponse = $this->app->handle((new ServerRequestFactory())->createServerRequest('GET', '/profil'));

    expect($reponse->getStatusCode())->toBe(302)
        ->and($reponse->getHeaderLine('Location'))->toBe('/connexion');
});

it('affiche le nom, l\'avatar par défaut et les deux choix dans le menu', function () {
    expect(($this->page)('/sections'))
        ->toContain('Marie Dupont')
        ->toContain('/images/avatar-defaut.svg')
        ->toContain('Voir mon profil')
        ->toContain('Se déconnecter');
});

it('affiche les informations de la personne connectée', function () {
    expect(($this->page)())
        ->toContain('marie@test.fr')
        ->toContain('22/07/1996')
        ->toContain('Non renseigné')
        ->toContain('Aucun certificat déposé');
});

it("n'affiche jamais les données de quelqu'un d'autre", function () {
    expect(($this->page)('/profil?id=' . $this->paul->id))
        ->toContain('marie@test.fr')
        ->not->toContain('paul@test.fr');
});

it('indique si le certificat est valide ou expiré', function (?string $validite, string $attendu) {
    CertificatMedical::create([
        'utilisateur_id' => $this->marie->id, 'fichier' => 'c.pdf',
        'date_depot' => '2020-09-12', 'date_validite' => $validite,
    ]);

    expect(($this->page)())->toContain($attendu);
})->with([
    'sans date de fin' => [null, 'Fourni le 12/09/2020'],
    'expiré' => ['2021-09-12', 'Expiré depuis le 12/09/2021'],
]);

it('propose toutes les images du dossier et marque celle déjà choisie', function () {
    $this->marie->update(['photo' => 'panda.svg']);
    $page = ($this->page)('/profil/avatar');

    foreach (glob(__DIR__ . '/../../public/images/avatars/*.*') as $image) {
        expect($page)->toContain('value="' . basename($image) . '"');
    }
    expect($page)->toContain('value="panda.svg" class="actuel"')
        ->and(substr_count($page, 'class="actuel"'))->toBe(1);
});

it("enregistre l'avatar choisi et l'affiche partout", function () {
    $reponse = ($this->choisir)('renard.svg');

    expect($reponse->getStatusCode())->toBe(302)
        ->and($reponse->getHeaderLine('Location'))->toBe('/profil')
        ->and($this->marie->refresh()->photo)->toBe('renard.svg')
        ->and($this->paul->refresh()->photo)->toBeNull()
        ->and(($this->page)('/sections'))->toContain('/images/avatars/renard.svg');
});

it("refuse un avatar qui n'est pas proposé", function (mixed $avatar) {
    expect(($this->choisir)($avatar)->getStatusCode())->toBe(400)
        ->and($this->marie->refresh()->photo)->toBeNull();
})->with([
    'inconnu' => ['dragon.svg'],
    'autre dossier' => ['../slv_logo.webp'],
    'vide' => [''],
    'liste' => [['renard.svg']],
]);

it("demande d'être connecté pour choisir un avatar", function () {
    $_SESSION = [];

    expect(($this->choisir)('renard.svg')->getHeaderLine('Location'))->toBe('/connexion');
});

it('remplit le formulaire avec les informations actuelles', function () {
    expect(($this->page)('/profil/modifier'))
        ->toContain('value="Dupont"')
        ->toContain('value="Marie"')
        ->toContain('value="marie@test.fr"');
});

it('enregistre les modifications et revient au profil', function () {
    $reponse = ($this->modifier)();

    expect($reponse->getStatusCode())->toBe(302)
        ->and($reponse->getHeaderLine('Location'))->toBe('/profil')
        ->and($this->marie->refresh()->only(['nom', 'prenom', 'email', 'telephone', 'adresse']))->toBe([
            'nom' => 'Martin', 'prenom' => 'Marie', 'email' => 'nouveau@test.fr',
            'telephone' => '0612345678', 'adresse' => '12 rue des Sports, 54000 Nancy',
        ])
        ->and($this->paul->refresh()->nom)->toBe('Durand');
});

it('permet de garder son email et de vider le téléphone et l\'adresse', function () {
    $this->marie->update(['telephone' => '0600000000', 'adresse' => 'Ancienne adresse']);

    $reponse = ($this->modifier)(['email' => 'marie@test.fr', 'telephone' => '', 'adresse' => ' ']);

    expect($reponse->getStatusCode())->toBe(302)
        ->and($this->marie->refresh()->telephone)->toBeNull()
        ->and($this->marie->adresse)->toBeNull();
});

it('refuse une valeur incorrecte sans rien enregistrer', function (array $champs, string $message) {
    $reponse = ($this->modifier)($champs);

    expect($reponse->getStatusCode())->toBe(200)
        ->and((string) $reponse->getBody())->toContain($message)
        ->and($this->marie->refresh()->nom)->toBe('Dupont')
        ->and($this->marie->email)->toBe('marie@test.fr');
})->with([
    'nom vide' => [['nom' => ' '], 'Nom et prénom obligatoires.'],
    'prénom vide' => [['prenom' => ''], 'Nom et prénom obligatoires.'],
    'nom trop long' => [['nom' => str_repeat('a', 81)], 'Nom ou prénom trop long'],
    'email invalide' => [['email' => 'marie'], 'Email invalide.'],
    "email de quelqu'un d'autre" => [['email' => 'PAUL@test.fr'], 'Cet email est déjà utilisé.'],
    'téléphone invalide' => [['telephone' => 'abc'], 'Numéro de téléphone invalide.'],
    'adresse trop longue' => [['adresse' => str_repeat('a', 256)], 'Adresse trop longue'],
    'liste au lieu du texte' => [['nom' => ['x']], 'Nom et prénom obligatoires.'],
]);

it("garde l'indicatif du pays dans le téléphone", function () {
    ($this->modifier)(['telephone' => '+32470123456']);

    expect($this->marie->refresh()->telephone)->toBe('+32470123456')
        ->and(($this->page)('/profil/modifier'))->toContain('value="+32470123456"');
});

it('garde la saisie quand il y a une erreur', function () {
    expect((string) ($this->modifier)(['email' => 'marie'])->getBody())
        ->toContain('value="Martin"')
        ->toContain('value="12 rue des Sports, 54000 Nancy"');
});

it('ne laisse pas changer les droits, le mot de passe ou un autre compte', function () {
    ($this->modifier)(['id' => $this->paul->id, 'est_admin' => 1, 'mot_de_passe' => 'pirate', 'date_naissance' => '1950-01-01']);

    expect($this->marie->refresh()->est_admin)->toBeFalse()
        ->and($this->marie->mot_de_passe)->toBe('x')
        ->and($this->marie->date_naissance->format('Y-m-d'))->toBe('1996-07-22')
        ->and($this->paul->refresh()->nom)->toBe('Durand');
});

it("demande d'être connecté pour modifier un profil", function () {
    $_SESSION = [];

    expect(($this->modifier)()->getHeaderLine('Location'))->toBe('/connexion')
        ->and($this->marie->refresh()->nom)->toBe('Dupont');
});
