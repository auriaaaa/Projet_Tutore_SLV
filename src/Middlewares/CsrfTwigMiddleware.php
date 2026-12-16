<?php

declare(strict_types=1);

namespace App\Middlewares;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Csrf\Guard;
use Slim\Views\Twig;

class CsrfTwigMiddleware implements MiddlewareInterface
{
    public function __construct(private Twig $twig, private Guard $guard)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $this->twig->getEnvironment()->addGlobal('csrf', [
            'cle_nom' => $this->guard->getTokenNameKey(),
            'nom' => $this->guard->getTokenName(),
            'cle_valeur' => $this->guard->getTokenValueKey(),
            'valeur' => $this->guard->getTokenValue(),
        ]);

        return $handler->handle($request);
    }
}