<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Utilisateur;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Routing\RouteContext;

class InscriptionController
{
    // TODO : ajouter le responsable d'un mineur pour les mineurs
    // GET /inscription : affiche le formulaire
    public function afficher(Request $request, Response $response): Response
    {
        return Twig::fromRequest($request)->render($response, './compte/inscription-connexion.twig', ['mode' => 'inscription']);
    }

    // POST /inscription : valide, hashe, enregistre
    public function creer(Request $request, Response $response): Response
    {
        $d = (array) $request->getParsedBody();

        $nom = trim((string) ($d['nom'] ?? ''));
        $prenom = trim((string) ($d['prenom'] ?? ''));
        $email = trim((string) ($d['email'] ?? ''));
        $mdp = (string) ($d['mot_de_passe'] ?? '');
        $texteNaissance = trim((string) ($d['date_naissance'] ?? ''));
        $naissance = \DateTime::createFromFormat('!d/m/Y', $texteNaissance);


        $erreurs = [];

        if ($nom === '' || $prenom === '') {
            $erreurs[] = 'Nom et prénom obligatoires.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'Email invalide.';
        } elseif (Utilisateur::where('email', $email)->exists()) {
            $erreurs[] = 'Cet email est déjà utilisé.';
        }

        if (!$naissance || $naissance->format('d/m/Y') !== $texteNaissance || $naissance > new \DateTime('today')) {
            $erreurs[] = 'Date de naissance invalide.';
        }
        if (strlen($mdp) < 8) {
            $erreurs[] = 'Mot de passe : 8 caractères minimum.';
        }
        if ($mdp !== ($d['mot_de_passe_confirmation'] ?? '')) {
            $erreurs[] = 'Les mots de passe ne correspondent pas.';
        }

        if ($erreurs) {
            unset($d['mot_de_passe'], $d['mot_de_passe_confirmation']);

            return Twig::fromRequest($request)->render($response, 'inscription-connexion.twig', [
                'mode' => 'inscription',
                'erreurs' => $erreurs,
                'anciennes' => $d,
            ]);
        }

        Utilisateur::create([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT),
            'date_naissance' => $naissance->format('Y-m-d'),
        ]);

        //$url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('connexion');
        //return $response->withHeader('Location', $url)->withStatus(302);
    }
}