<?php

// Configuration des vues
Flight::set('flight.views.path', __DIR__ . '/../views');

// Exemple d'enregistrement d'une connexion PDO (décommenter et adapter au besoin)
/*
Flight::register('db', PDO::class, [
    'mysql:host=127.0.0.1;dbname=flight_db;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
]);
*/
