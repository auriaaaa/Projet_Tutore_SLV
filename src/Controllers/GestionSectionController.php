<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\AdhesionSection;
use App\Models\Section;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

class GestionSectionController
{
    private const STATUTS = [
        AdhesionSection::INSCRIT => 'Inscrit',
        AdhesionSection::DESINSCRIT => 'Désinscrit',
        AdhesionSection::EN_ATTENTE => 'En attente',
        AdhesionSection::REFUSE => 'Refusé',
    ];

    public function index(Request $request, Response $response): Response
    {
        return Twig::fromRequest($request)->render($response, 'gestion/sections.twig', [
            'sections' => Section::gerablesPar($request->getAttribute('utilisateur'))->orderBy('nom')->get(),
        ]);
    }

    public function tableauDeBord(Request $request, Response $response): Response
    {
        $section = $request->getAttribute('section');
        $responsable = $request->getAttribute('utilisateur')->aRoleDansSection($section, ['responsable']);

        $adhesions = $section->adhesions();
        if (!$responsable) {
            $adhesions->inscrit();
        }

        $saisons = (clone $adhesions)->orderByDesc('saison')->distinct()->pluck('saison');
        $parametres = $request->getQueryParams();
        $saison = $this->filtre($parametres, 'saison');
        if (!$saisons->containsStrict($saison)) {
            $saison = $saisons->first();
        }

        $groupes = $section->groupes()->orderBy('nom')->get(['id', 'nom']);
        $groupe = $this->filtre($parametres, 'groupe');
        if (!ctype_digit($groupe) || !$groupes->contains('id', (int) $groupe)) {
            $groupe = '';
        }

        $statut = $this->filtre($parametres, 'statut');
        if (!$responsable || !isset(self::STATUTS[$statut])) {
            $statut = '';
        }

        if ($responsable) {
            $adhesions->withSum('paiements', 'montant');
        }

        $lignes = $saison === null ? collect() : $adhesions
            ->saison($saison)
            ->with([
                'utilisateur.dernierCertificat',
                'groupes' => fn ($relation) => $relation->where('groupe.section_id', $section->id)->orderBy('nom'),
            ])
            ->get()
            ->map(function (AdhesionSection $adhesion) use ($section, $responsable): array {
                $personne = $adhesion->utilisateur;
                $certificat = $personne->dernierCertificat;
                $certificatValide = $certificat?->estValide() ?? false;
                $ligne = [
                    'prenom' => $personne->prenom,
                    'nom' => $personne->nom,
                    'groupes' => $adhesion->groupes,
                    'statut' => $adhesion->statut,
                    'certificat' => match (true) {
                        $certificatValide => 'Fourni',
                        !$section->certificat_requis => 'Non requis',
                        $certificat === null => 'Manquant',
                        default => 'Expiré',
                    },
                ];

                if ($responsable && $adhesion->statut === AdhesionSection::INSCRIT) {
                    $ligne['reste'] = max(0.0, (float) $adhesion->reste());
                    $ligne['paiement'] = match (true) {
                        $ligne['reste'] === 0.0 => 'Payé',
                        (float) $adhesion->totalPaye() > 0 => 'Partiellement payé',
                        default => 'À payer',
                    };
                }

                return $ligne;
            })
            ->sortBy(['nom', 'prenom']);

        $recherche = $this->filtre($parametres, 'recherche');
        $termes = str_word_count(Str::lower(Str::ascii($recherche)), 1, '0123456789');
        $resultats = $lignes->filter(static function (array $ligne) use ($termes, $groupe, $statut): bool {
            $nomComplet = Str::lower(Str::ascii($ligne['prenom'] . ' ' . $ligne['nom']));

            return Str::containsAll($nomComplet, $termes)
                && ($groupe === '' || $ligne['groupes']->contains('id', (int) $groupe))
                && ($statut === '' || $ligne['statut'] === $statut);
        });

        $indicateurs = null;
        if ($responsable) {
            $inscrits = $lignes->where('statut', AdhesionSection::INSCRIT);
            $indicateurs = [
                'inscrits' => $inscrits->count(),
                'desinscrits' => $lignes->where('statut', AdhesionSection::DESINSCRIT)->count(),
                'certificatsManquants' => $inscrits->whereIn('certificat', ['Manquant', 'Expiré'])->count(),
                'reste' => $inscrits->sum('reste'),
            ];
        }

        return Twig::fromRequest($request)->render($response, 'gestion/tableau-de-bord.twig', [
            'section' => $section,
            'responsable' => $responsable,
            'saisons' => $saisons,
            'saison' => $saison,
            'groupes' => $groupes,
            'groupe' => $groupe,
            'statuts' => self::STATUTS,
            'statut' => $statut,
            'recherche' => $recherche,
            'lignes' => $resultats,
            'indicateurs' => $indicateurs,
        ]);
    }

    private function filtre(array $parametres, string $nom): string
    {
        $valeur = $parametres[$nom] ?? null;

        return is_string($valeur) ? trim($valeur) : '';
    }
}
