<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Views\Twig;
use App\Models\Section;

class DetailSectionController
{
    public function show(Request $request, Response $response, array $args): Response
    {      
        $section = Section::find($args['id']);

        if ($section === null) {
            throw new HttpNotFoundException($request);
        }

        return Twig::fromRequest($request)->render($response, 'sections/detailSection.twig', [
            'section' => $section,
        ]);

    }
}
