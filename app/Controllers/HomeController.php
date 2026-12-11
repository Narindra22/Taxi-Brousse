<?php

declare(strict_types=1);

namespace App\Controllers;

class HomeController
{
    public static function index(): void
    {
        VoyageurController::index();
    }
}
