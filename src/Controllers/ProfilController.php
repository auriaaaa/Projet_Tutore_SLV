<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

class ProfilController
{
    public function afficher(Request $request, Response $response): Response
    {
        $utilisateur = $request->getAttribute('utilisateur');

        return Twig::fromRequest($request)->render($response, 'compte/profil.twig', [
            'utilisateur' => $utilisateur,
            'certificat' => $utilisateur->certificats()->orderByDesc('date_depot')->orderByDesc('id')->first(),
        ]);
    }

    // GET /profil/avatar
    public function choisirAvatar(Request $request, Response $response): Response
    {
        return Twig::fromRequest($request)->render($response, 'compte/avatar.twig', [
            'utilisateur' => $request->getAttribute('utilisateur'),
            'avatars' => $this->avatars(),
        ]);
    }

    // POST /profil/avatar
    public function enregistrerAvatar(Request $request, Response $response): Response
    {
        $choix = ((array) $request->getParsedBody())['avatar'] ?? null;

        // On n'accepte que les images proposées, jamais un autre nom de fichier
        if (!in_array($choix, $this->avatars(), true)) {
            throw new HttpBadRequestException($request, "Cet avatar n'existe pas.");
        }

        $request->getAttribute('utilisateur')->update(['photo' => $choix]);

        $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('profil');

        return $response->withHeader('Location', $url)->withStatus(302);
    }

    /** Les images de public/images/avatars : en ajouter une suffit pour la proposer */
    private function avatars(): array
    {
        return array_map('basename', glob(__DIR__ . '/../../public/images/avatars/*.{svg,png,jpg,jpeg,webp}', GLOB_BRACE));
    }
}
