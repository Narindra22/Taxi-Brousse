<?php

// Configuration des vues
Flight::set('flight.views.path', __DIR__ . '/../views');

// Connexion à la base SQLite du projet
$databasePath = getenv('TAXIBROUSSE_DB_PATH') ?: __DIR__ . '/../../database/taxibrousse_manager.db';
Flight::register('db', PDO::class, [
    'sqlite:' . $databasePath,
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
]);

// SQLite désactive les clés étrangères par défaut pour chaque nouvelle connexion.
Flight::db()->exec('PRAGMA foreign_keys = ON');
