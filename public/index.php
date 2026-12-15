<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

session_set_cookie_params([
    'httponly' => true,
    //'secure' => true,
    'samesite' => 'Strict',
]);

session_start();

(require __DIR__ . '/../config/app.php')->run();
