<?php

namespace App\Controllers;

use App\Models\User;
use Flight;

class HomeController
{
    public static function index(): void
    {
        $userModel = new User();
        $sampleUsers = $userModel->getSampleUsers();

        Flight::render('home', ['users' => $sampleUsers], 'body_content');
        Flight::render('layout', ['title' => 'Accueil - Mon Projet Flight']);
    }
}
