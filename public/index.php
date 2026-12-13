<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

\App\Core\Auth::boot();

Flight::set('flight.handle_errors', true);
Flight::set('flight.debug', false);
Flight::set('flight.log_errors', true);
Flight::map('error', static function (Throwable $exception): void {
    Flight::response()
        ->cache(0)
        ->clearBody()
        ->status(500)
        ->write('<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Erreur - Taxi-Brousse</title><link rel="stylesheet" href="/assets/css/style.css?v=3"></head><body><main class="container"><h1>Une erreur est survenue</h1><p>Votre demande n’a pas abouti. Réessayez dans quelques instants.</p><a href="/">Retour à l’accueil</a></main></body></html>')
        ->send();
});

// Chargement des services et des routes
require __DIR__ . '/../app/config/services.php';
require __DIR__ . '/../app/config/routes.php';

// Démarrage de l'application Flight
Flight::start();
