<?php

declare(strict_types=1);

// Construit l'application Slim. Utilisé par public/index.php et par les tests.

use Slim\Factory\AppFactory;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;
use Slim\Csrf\Guard;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Psr\Http\Message\ServerRequestInterface as Request;

use App\Middlewares\UtilisateurCourantMiddleware;
use App\Middlewares\CsrfTwigMiddleware;

date_default_timezone_set('Europe/Paris');

require __DIR__ . '/database.php';

$app = AppFactory::create();

$twig = Twig::create(__DIR__ . '/../templates');
$twig->getEnvironment()->addGlobal('utilisateurConnecte', null);
$twig->getEnvironment()->addGlobal('csrf', null);

$guard = new Guard($app->getResponseFactory());
$guard->setPersistentTokenMode(true);
// Par défaut, le package renvoie une erreur 400 en texte brut, on affiche une vraie page
$guard->setFailureHandler(function (Request $request, Handler $handler) use ($app) {
    return Twig::fromRequest($request)->render(
        $app->getResponseFactory()->createResponse(403),
        'erreurs/erreur-csrf.twig'
    );
});

$app->add(new CsrfTwigMiddleware($twig, $guard));
$app->add($guard);
$app->add(TwigMiddleware::create($app, $twig));
$app->add(new UtilisateurCourantMiddleware($twig));
$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();
// Premier « true » : affiche le détail des erreurs (le site ne tourne qu'en local)
$app->addErrorMiddleware(true, true, true);

(require __DIR__ . '/routes.php')($app);

return $app;
