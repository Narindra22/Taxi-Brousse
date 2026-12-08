<?php

namespace App\Controllers;

use App\Models\Voyageur;
use Flight;

class HomeController
{
    public static function index(): void
    {
        $voyageurModel = new Voyageur(Flight::db());
        $voyageurs = $voyageurModel->all();

        Flight::render('home', [
            'voyageurs' => $voyageurs,
            'errors' => [],
            'old' => [],
        ], 'body_content');
        Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
    }

    public static function store(): void
    {
        $nom = trim((string) Flight::request()->data->nom);
        $prenom = trim((string) Flight::request()->data->prenom);
        $telephone = trim((string) Flight::request()->data->telephone);
        $email = trim((string) Flight::request()->data->email);
        $errors = [];

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }
        if ($prenom === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        }
        if ($telephone === '' || !preg_match('/^[0-9+(). -]{6,25}$/', $telephone)) {
            $errors['telephone'] = 'Saisissez un numéro de téléphone valide.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }

        $old = compact('nom', 'prenom', 'telephone', 'email');
        if ($errors !== []) {
            Flight::render('home', [
                'voyageurs' => (new Voyageur(Flight::db()))->all(),
                'errors' => $errors,
                'old' => $old,
            ], 'body_content');
            Flight::render('layout', ['title' => 'Voyageurs - Taxi-Brousse Manager']);
            return;
        }

        (new Voyageur(Flight::db()))->create($nom, $prenom, $telephone, $email !== '' ? $email : null);
        Flight::redirect('/?created=1');
    }
}
