<?php

namespace App\Controllers;

use App\Models\CertificatMedical;
use Carbon\Carbon;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;

class CertificatController
{
    private const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    public function afficher(Request $request, Response $response): Response
    {
        return $this->formulaire($request, $response);
    }

    public function deposer(Request $request, Response $response): Response
    {
        $fichier = $request->getUploadedFiles()['certificat'];

        if ($fichier?->getError() !== UPLOAD_ERR_OK) {
            return $this->formulaire($request, $response, 'Choisissez un fichier de 5 Mo maximum.');
        }

        $type = (new \finfo(FILEINFO_MIME_TYPE))->buffer((string) $fichier->getStream());
        if (!isset(self::TYPES[$type])) {
            return $this->formulaire($request, $response, 'Format refusé : PDF, JPG ou PNG seulement.');
        }

        $dossier = __DIR__ . '/../../storage/certificats';
        if (!is_dir($dossier)) {
            mkdir($dossier, 0770, true);
        }

        $nom = bin2hex(random_bytes(16)) . '.' . self::TYPES[$type];
        $fichier->moveTo($dossier . '/' . $nom);

        CertificatMedical::create([
            'utilisateur_id' => $request->getAttribute('utilisateur')->id,
            'fichier' => 'certificats/' . $nom,
            'date_depot' => Carbon::today(),
            'date_validite' => Carbon::today()->addYear()->subDay(),
        ]);

        $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('profil');

        return $response->withHeader('Location', $url)->withStatus(302);
    }

    private function formulaire(Request $request, Response $response, ?string $erreur = null): Response
    {
        return Twig::fromRequest($request)->render($response, 'compte/certificat.twig', ['erreur' => $erreur]);
    }
}
