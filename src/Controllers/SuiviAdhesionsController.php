<?php

namespace App\Controllers;

use App\Models\LignePaiement;
use App\Models\Saison;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

class SuiviAdhesionsController
{
    public function index(Request $request, Response $response): Response
    {
        $utilisateur = $request->getAttribute('utilisateur');
        $saison = Saison::courante();

        $adhesionAsso = $utilisateur->adhesionsAssociation()
            ->saison($saison)
            ->with('association')
            ->withSum('paiements', 'montant')
            ->first();

        $adhesionsSections = $utilisateur->adhesionsSections()
            ->saison($saison)
            ->enCours()
            ->with('section')
            ->withSum('paiements', 'montant')
            ->get();

        $lignes = [];

        if ($adhesionAsso) {
            $lignes[] = [
                'nom'    => $adhesionAsso->association->nom,
                'statut' => 'inscrit',
                'total'  => (float) $adhesionAsso->montant,
                'paye'   => (float) $adhesionAsso->totalPaye(),
                'reste'  => (float) $adhesionAsso->reste(),
            ];
        }

        foreach ($adhesionsSections as $adh) {
            $lignes[] = [
                'nom'    => $adh->section->nom,
                'statut' => $adh->statut,
                'total'  => (float) $adh->montant,
                'paye'   => (float) $adh->totalPaye(),
                'reste'  => (float) $adh->reste(),
            ];
        }

        $recap = [
            'total'    => array_sum(array_column($lignes, 'total')),
            'dejaPaye' => array_sum(array_column($lignes, 'paye')),
            'aPayer'   => array_sum(array_column($lignes, 'reste')),
        ];

        $paiements = LignePaiement::query()
            ->where(function ($q) use ($adhesionsSections, $adhesionAsso) {
                $q->whereIn('adhesion_section_id', $adhesionsSections->pluck('id'));
                if ($adhesionAsso) {
                    $q->orWhere('adhesion_association_id', $adhesionAsso->id);
                }
            })
            ->with('enregistrePar')
            ->orderBy('date_paiement')
            ->get();

        return Twig::fromRequest($request)->render($response, 'adhesions/index.twig', [
            'recap'     => $recap,
            'lignes'    => $lignes,
            'paiements' => $paiements,
        ]);
    }
}