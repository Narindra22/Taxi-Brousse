<?php

use App\Controllers\HomeController;
use App\Controllers\AuthController;
use App\Controllers\VoyageurController;
use App\Controllers\TrajetController;
use App\Controllers\DepartController;
use App\Controllers\VehiculeController;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('GET /voyageurs', [VoyageurController::class, 'index']);
Flight::route('POST /voyageurs', [VoyageurController::class, 'store']);
Flight::route('GET /voyageurs/@id/modifier', [VoyageurController::class, 'editForm']);
Flight::route('POST /voyageurs/@id/modifier', [VoyageurController::class, 'update']);
Flight::route('POST /voyageurs/@id/supprimer', [VoyageurController::class, 'delete']);
Flight::route('GET /voyageurs/@id', [VoyageurController::class, 'show']);
Flight::route('GET /trajets', [TrajetController::class, 'index']);
Flight::route('GET /trajets/nouveau', [TrajetController::class, 'createForm']);
Flight::route('POST /trajets/nouveau', [TrajetController::class, 'store']);
Flight::route('GET /trajets/@id/modifier', [TrajetController::class, 'editForm']);
Flight::route('POST /trajets/@id/modifier', [TrajetController::class, 'update']);
Flight::route('GET /trajets/@id', [TrajetController::class, 'show']);
Flight::route('GET /departs/nouveau', [DepartController::class, 'createForm']);
Flight::route('POST /departs/nouveau', [DepartController::class, 'store']);
Flight::route('GET /departs/@id/modifier', [DepartController::class, 'editForm']);
Flight::route('POST /departs/@id/modifier', [DepartController::class, 'update']);
Flight::route('GET /vehicules', [VehiculeController::class, 'index']);
Flight::route('GET /vehicules/nouveau', [VehiculeController::class, 'createForm']);
Flight::route('POST /vehicules/nouveau', [VehiculeController::class, 'store']);
Flight::route('GET /vehicules/@id/modifier', [VehiculeController::class, 'editForm']);
Flight::route('POST /vehicules/@id/modifier', [VehiculeController::class, 'update']);
Flight::route('GET /connexion', [AuthController::class, 'loginForm']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);
Flight::route('GET /admin/utilisateurs', [AuthController::class, 'users']);
Flight::route('POST /admin/utilisateurs', [AuthController::class, 'createUser']);
Flight::route('POST /admin/utilisateurs/@id/role', [AuthController::class, 'updateUserRole']);
Flight::route('POST /admin/utilisateurs/@id/etat', [AuthController::class, 'toggleUserActive']);
