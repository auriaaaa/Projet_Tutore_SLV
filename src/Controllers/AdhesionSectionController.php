<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use Slim\Routing\RouteContext;

use App\Models\Section;
use App\Models\AdhesionAssociation;
use App\Models\AdhesionSection;
use App\Models\ReponseChamp;
use App\Models\Saison;


class AdhesionSectionController
{
    public function show(Request $request, Response $response, array $args): Response
    {      
        if ($request->getAttribute('utilisateur') === null) {
            return $this->versAccueil($request, $response);
        }
        $section = Section::find($args['id']);

        return Twig::fromRequest($request)->render($response, 'sections/adhesionSection.twig', [
            'section' => $section,
        ]);
    }

    public function save(Request $request, Response $response, array $args): Response {
        $utilisateur = $request->getAttribute('utilisateur');
        if ($utilisateur === null) {
            return $this->versAccueil($request, $response);
        }

        $section = Section::find($args['id']);
        if ($section === null) {
            return $response->withStatus(404);
        }

        $donnees = $request->getParsedBody();
        $saison = Saison::courante();
        

            AdhesionAssociation::firstOrCreate(
            [
                'utilisateur_id' => $utilisateur->id,
                'association_id' => $section->association_id,
                'saison'         => $saison,
            ],
            ['montant' => $section->association->tarif_adhesion]
        );

        $adhesion = AdhesionSection::create([
        'utilisateur_id' => $utilisateur->id,
        'section_id'     => $section->id,
        'saison'         => $saison,
        'montant'        => $section->montant_annuel,
        ]);

        $adhesion->groupes()->attach($donnees['groupes'] ?? []);

        foreach ($section->champs as $champ) {
        ReponseChamp::create([
            'adhesion_section_id' => $adhesion->id,
            'champ_id'            => $champ->id,
            'valeur'              => $donnees['champ_' . $champ->id] ?? null,
        ]);
        }

        return $this->versAccueil($request, $response, 'accueil');
    }
    
     private function versAccueil(Request $request, Response $response): Response
    {
        $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('accueil');
        return $response->withHeader('Location', $url)->withStatus(302);
    }
}
