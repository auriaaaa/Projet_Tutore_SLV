<?php

declare(strict_types=1);

// Construit l'application Slim. Utilisé par public/index.php et par les tests.

use Slim\Factory\AppFactory;
use Slim\Views\Twig;
use Slim\Views\TwigMiddleware;

date_default_timezone_set('Europe/Paris');

require __DIR__ . '/database.php';

$app = AppFactory::create();

$app->add(TwigMiddleware::create($app, Twig::create(__DIR__ . '/../templates')));
$app->addRoutingMiddleware();
$app->addErrorMiddleware((bool) getenv('APP_DEBUG'), true, true);

(require __DIR__ . '/routes.php')($app);

return $app;
