<?php

use App\Controllers\HomeController;
use App\Controllers\AuthController;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('POST /voyageurs', [HomeController::class, 'store']);
Flight::route('GET /connexion', [AuthController::class, 'loginForm']);
Flight::route('POST /connexion', [AuthController::class, 'login']);
Flight::route('POST /deconnexion', [AuthController::class, 'logout']);
Flight::route('GET /admin/utilisateurs', [AuthController::class, 'users']);
Flight::route('POST /admin/utilisateurs', [AuthController::class, 'createUser']);
Flight::route('POST /admin/utilisateurs/@id/role', [AuthController::class, 'updateUserRole']);
Flight::route('POST /admin/utilisateurs/@id/etat', [AuthController::class, 'toggleUserActive']);
