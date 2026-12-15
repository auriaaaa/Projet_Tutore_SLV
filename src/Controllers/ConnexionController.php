<?php 

namespace App\Controllers;
  use Psr\Http\Message\ResponseInterface as Response;
  use Psr\Http\Message\ServerRequestInterface as Request;
  use Slim\Views\Twig;



class ConnexionController {
     public function afficher(Request $request, Response $response): Response
      {
          return Twig::fromRequest($request)->render($response, 'compte/inscription-connexion.twig', [
              'mode' => 'connexion',
          ]);
      }


}
