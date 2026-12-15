<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Utilisateur;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpBadRequestException;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

class ProfilController
{
    private const CHAMPS = ['nom', 'prenom', 'email', 'telephone', 'adresse'];

    public function afficher(Request $request, Response $response): Response
    {
        $utilisateur = $request->getAttribute('utilisateur');

        return Twig::fromRequest($request)->render($response, 'compte/profil.twig', [
            'utilisateur' => $utilisateur,
            'certificat' => $utilisateur->certificats()->orderByDesc('date_depot')->orderByDesc('id')->first(),
        ]);
    }

    // GET /profil/modifier
    public function modifier(Request $request, Response $response): Response
    {
        $utilisateur = $request->getAttribute('utilisateur');

        return $this->formulaire($request, $response, $utilisateur->only(self::CHAMPS));
    }

    // POST /profil/modifier
    public function enregistrer(Request $request, Response $response): Response
    {
        $utilisateur = $request->getAttribute('utilisateur');
        $d = (array) $request->getParsedBody();

        $champs = [];
        foreach (self::CHAMPS as $champ) {
            $champs[$champ] = is_string($d[$champ] ?? null) ? trim($d[$champ]) : '';
        }

        $erreurs = $this->erreurs($champs, $utilisateur);
        if ($erreurs) {
            return $this->formulaire($request, $response, $champs, $erreurs);
        }

        $champs['telephone'] = preg_replace('/[^\d+]/', '', $champs['telephone']) ?: null;
        $champs['adresse'] = $champs['adresse'] ?: null;
        $utilisateur->update($champs);

        return $this->versProfil($request, $response);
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

        return $this->versProfil($request, $response);
    }

    private function formulaire(Request $request, Response $response, array $champs, array $erreurs = []): Response
    {
        return Twig::fromRequest($request)->render($response, 'compte/modifier-profil.twig', [
            'utilisateur' => $request->getAttribute('utilisateur'),
            'champs' => $champs,
            'erreurs' => $erreurs,
        ]);
    }

    /** Les tailles maximales sont celles des colonnes de la table utilisateur */
    private function erreurs(array $champs, Utilisateur $utilisateur): array
    {
        $erreurs = [];

        if ($champs['nom'] === '' || $champs['prenom'] === '') {
            $erreurs[] = 'Nom et prénom obligatoires.';
        }
        if (mb_strlen($champs['nom']) > 80 || mb_strlen($champs['prenom']) > 80) {
            $erreurs[] = 'Nom ou prénom trop long (80 caractères maximum).';
        }
        if (!filter_var($champs['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($champs['email']) > 190) {
            $erreurs[] = 'Email invalide.';
        } elseif (Utilisateur::where('email', $champs['email'])->where('id', '!=', $utilisateur->id)->exists()) {
            $erreurs[] = 'Cet email est déjà utilisé.';
        }
        if ($champs['telephone'] !== '' && !preg_match('/^\+?[0-9 .\-()]{6,20}$/', $champs['telephone'])) {
            $erreurs[] = 'Numéro de téléphone invalide.';
        }
        if (mb_strlen($champs['adresse']) > 255) {
            $erreurs[] = 'Adresse trop longue (255 caractères maximum).';
        }

        return $erreurs;
    }

    private function versProfil(Request $request, Response $response): Response
    {
        $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('profil');

        return $response->withHeader('Location', $url)->withStatus(302);
    }

    /** Les images de public/images/avatars : en ajouter une suffit pour la proposer */
    private function avatars(): array
    {
        return array_map('basename', glob(__DIR__ . '/../../public/images/avatars/*.{svg,png,jpg,jpeg,webp}', GLOB_BRACE));
    }
}
