<?php

use App\Controllers\HomeController;

Flight::route('GET /', [HomeController::class, 'index']);
Flight::route('POST /voyageurs', [HomeController::class, 'store']);
