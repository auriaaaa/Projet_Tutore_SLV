<?php

use Slim\Psr7\Factory\ServerRequestFactory;

it('refuse un POST sans token', function () {
    $requete = (new ServerRequestFactory())
        ->createServerRequest('POST', '/connexion')
        ->withParsedBody(['email' => 'a@b.fr', 'mot_de_passe' => 'x']);

    expect($this->app->handle($requete)->getStatusCode())->toBe(403);
});

it('accepte un POST avec le bon token', function () {
    $reponse = ($this->envoyer)('/connexion', ['email' => 'a@b.fr', 'mot_de_passe' => 'x']);

    // Mauvais identifiants : la page se réaffiche (200), mais sans refus csrf (403)
    expect($reponse->getStatusCode())->not->toBe(403);
});

// Cherche dans tous les templates : un nouveau formulaire sans token fera échouer ce test
it('met le token dans tous les formulaires POST', function () {
    $dossier = __DIR__ . '/../../templates';
    $sansToken = [];
    $total = 0;

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS)) as $fichier) {
        preg_match_all('/<form\b[^>]*method=["\']post["\'].*?<\/form>/is', file_get_contents((string) $fichier), $formulaires);

        foreach ($formulaires[0] as $formulaire) {
            $total++;
            if (!str_contains($formulaire, 'csrf/_csrf.twig')) {
                $sansToken[] = $fichier->getFilename();
            }
        }
    }

    expect($total)->toBeGreaterThan(0)
        ->and($sansToken)->toBe([]);
});
