<?php

  namespace App\Controllers;

  use App\Models\Association;
  use App\Models\Categorie;
  use App\Models\Section;
  use Psr\Http\Message\ResponseInterface as Response;
  use Psr\Http\Message\ServerRequestInterface as Request;
  use Slim\Views\Twig;

  class SectionController
  {
      public function index(Request $request, Response $response): Response
      {
          $filtres = $request->getQueryParams();
          $utilisateur = $request->getAttribute('utilisateur');

          $sections = Section::with('encadrants')
              ->where('actif', true)
              ->when($filtres['recherche'] ?? null, fn ($q, $nom) => $q->where('nom', 'like', "%$nom%"))
              ->when($filtres['association'] ?? null, fn ($q, $id) => $q->where('association_id', $id))
              ->when($filtres['categorie'] ?? null, fn ($q, $id) => $q->where('categorie_id', $id))
              ->orderBy('nom')
              ->get();

          return Twig::fromRequest($request)->render($response, 'sections/index.twig', [
              'sections' => $sections,
              'associations' => Association::where('actif', true)->orderBy('nom')->get(),
              'categories' => Categorie::orderBy('nom')->get(),
              'filtres' => $filtres,
              'peutGererSections' => $utilisateur !== null && Section::gerablesPar($utilisateur)->exists(),
          ]);
      }
  }
