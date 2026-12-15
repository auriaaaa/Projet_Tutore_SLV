<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Routing\RouteContext;

use App\Models\Utilisateur;


class ConnexionController
{
    public function afficher(Request $request, Response $response): Response
    {
        if ($request->getAttribute('utilisateur') !== null) {
            return $this->versAccueil($request, $response);
        }

        return Twig::fromRequest($request)->render($response, 'compte/inscription-connexion.twig', [
            'mode' => 'connexion',
        ]);
    }

    public function connecter(Request $request, Response $response): Response
    {
        if ($request->getAttribute('utilisateur') !== null) {
            return $this->versAccueil($request, $response);
        }

        $d = (array) $request->getParsedBody();

        $email = trim((string) ($d['email'] ?? ''));
        $mdp = (string) ($d['mot_de_passe'] ?? '');

        $utilisateur = Utilisateur::where('email', $email)->first();

        if ($utilisateur === null || !$utilisateur->actif || !password_verify($mdp, $utilisateur->mot_de_passe)) {
            return Twig::fromRequest($request)->render($response, 'compte/inscription-connexion.twig', [
                'mode' => 'connexion',
                'erreurs' => ['Email ou mot de passe incorrect.'],
                'anciennes' => ['email' => $email],
            ]);
        }

        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = $utilisateur->id;

        return $this->versAccueil($request, $response);
    }

    public function deconnecter(Request $request, Response $response): Response
    {
        $_SESSION = [];
        session_destroy();

        return $this->versAccueil($request, $response);
    }

    private function versAccueil(Request $request, Response $response): Response
    {
        $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('accueil');
        return $response->withHeader('Location', $url)->withStatus(302);
    }
}