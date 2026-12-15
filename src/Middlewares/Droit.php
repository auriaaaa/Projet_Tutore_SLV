<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Models\Section;
use App\Models\Utilisateur;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Exception\HttpNotFoundException;
use Slim\Psr7\Response as ReponseVide;
use Slim\Routing\RouteContext;
use Slim\Views\Twig;


class Droit implements MiddlewareInterface
{
    private function __construct(private string $niveau)
    {
    }

    /** Toute personne connectée */
    public static function connecte(): self
    {
        return new self('connecte');
    }

    /** Encadrant ou responsable de la section */
    public static function encadrant(): self
    {
        return new self('encadrant');
    }

    /** Responsable de la section */
    public static function responsable(): self
    {
        return new self('responsable');
    }

    /** Administrateur seulement */
    public static function admin(): self
    {
        return new self('admin');
    }

    public function process(Request $request, Handler $handler): Response
    {
        $utilisateur = Utilisateur::where('actif', true)->find($_SESSION['utilisateur_id'] ?? null);

        if ($utilisateur === null) {
            $url = RouteContext::fromRequest($request)->getRouteParser()->urlFor('connexion');

            return (new ReponseVide(302))->withHeader('Location', $url);
        }

        $request = $request->withAttribute('utilisateur', $utilisateur);

        if ($this->niveau === 'encadrant' || $this->niveau === 'responsable') {
            $section = $this->section($request);
            $request = $request->withAttribute('section', $section);
            $roles = $this->niveau === 'encadrant' ? ['encadrant', 'responsable'] : ['responsable'];
            $autorise = $utilisateur->aRoleDansSection($section, $roles);
        } else {
            $autorise = $this->niveau === 'connecte' || $utilisateur->est_admin;
        }

        if (!$autorise) {
            return Twig::fromRequest($request)->render(new ReponseVide(403), 'erreurs/403.twig');
        }

        return $handler->handle($request);
    }

    private function section(Request $request): Section
    {
        $id = RouteContext::fromRequest($request)->getRoute()?->getArgument('section_id');

        if ($id === null) {
            throw new \LogicException("Droit::{$this->niveau}() : il manque {section_id} dans l'URL de la route.");
        }

        return Section::find($id) ?? throw new HttpNotFoundException($request);
    }
}
