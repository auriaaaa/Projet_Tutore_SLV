<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;
use App\Models\Section;

class AdhesionSectionController
{
    public function show(Request $request, Response $response, array $args): Response
    {      
        $section = Section::find($args['id']);

        return Twig::fromRequest($request)->render($response, 'sections/adhesionSection.twig', [
            'section' => $section,
        ]);

    }
}
