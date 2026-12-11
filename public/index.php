<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

\App\Core\Auth::boot();

Flight::set('flight.handle_errors', false);

// Chargement des services et des routes
require __DIR__ . '/../app/config/services.php';
require __DIR__ . '/../app/config/routes.php';

// Démarrage de l'application Flight
Flight::start();
