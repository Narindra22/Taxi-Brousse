<?php

// Configuration des vues
Flight::set('flight.views.path', __DIR__ . '/../views');

// Connexion à la base SQLite du projet
Flight::register('db', PDO::class, [
    'sqlite:' . __DIR__ . '/../../database/taxibrousse_manager.db',
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
]);
