<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Models\Utilisateur;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Views\Twig;

class UtilisateurCourantMiddleware implements MiddlewareInterface
{
    public function __construct(private Twig $twig)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $utilisateur = null;
        $id = $_SESSION['utilisateur_id'] ?? null;

        if ($id !== null) {
            $utilisateur = Utilisateur::where('actif', true)->find($id);

            if ($utilisateur === null) {
                unset($_SESSION['utilisateur_id']);
            }
        }

        $this->twig->getEnvironment()->addGlobal('utilisateurConnecte', $utilisateur);

        return $handler->handle($request->withAttribute('utilisateur', $utilisateur));
    }
}