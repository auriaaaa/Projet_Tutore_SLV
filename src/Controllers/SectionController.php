<?php

namespace App\Controllers;

use App\Models\Section;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

class SectionController
{
    public function index(Request $request, Response $response): Response
    {
        $sections = Section::with('encadrants')
            ->where('actif', true)
            ->orderBy('nom')
            ->get();

        return Twig::fromRequest($request)->render($response, 'sections/index.twig', [
            'sections' => $sections,
        ]);
    }
}
