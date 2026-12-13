<?php

declare(strict_types=1);

namespace App\Core;

final class Locale
{
    /** @var array<string, array{fr:string,mg:string}> */
    private const LABELS = [
        'home' => ['fr' => 'Accueil', 'mg' => 'Fandraisana'],
        'routes' => ['fr' => 'Trajets', 'mg' => 'Lalana'],
        'departures' => ['fr' => 'Départs', 'mg' => 'Fiaingana'],
        'travelers' => ['fr' => 'Voyageurs', 'mg' => 'Mpandeha'],
        'reservations' => ['fr' => 'Réservations', 'mg' => 'Famandrihana'],
        'dashboard' => ['fr' => 'Tableau de bord', 'mg' => 'Tabilao fitantanana'],
        'vehicles' => ['fr' => 'Véhicules', 'mg' => 'Fiara'],
        'new_route' => ['fr' => 'Nouveau trajet', 'mg' => 'Lalana vaovao'],
        'new_departure' => ['fr' => 'Nouveau départ', 'mg' => 'Fiaingana vaovao'],
        'accounts' => ['fr' => 'Comptes', 'mg' => 'Kaonty'],
        'trash' => ['fr' => 'Corbeille', 'mg' => 'Harona'],
        'audit' => ['fr' => 'Journal d’audit', 'mg' => 'Tantaran’ny hetsika'],
        'profile' => ['fr' => 'Mon profil', 'mg' => 'Ny mombamomba ahy'],
        'logout' => ['fr' => 'Déconnexion', 'mg' => 'Hivoaka'],
        'login' => ['fr' => 'Connexion', 'mg' => 'Hiditra'],
        'language' => ['fr' => 'Langue', 'mg' => 'Fiteny'],
        'save_preferences' => ['fr' => 'Enregistrer les préférences', 'mg' => 'Tehirizo ny safidy'],
        'dashboard_alerts' => ['fr' => 'Alertes du tableau de bord', 'mg' => 'Fampandrenesana amin’ny tabilao'],
        'low_seats' => ['fr' => 'Départs avec peu de places', 'mg' => 'Fiaingana sisa toerana vitsy'],
        'pending_past' => ['fr' => 'Réservations en attente après le départ', 'mg' => 'Famandrihana miandry aorian’ny fiaingana'],
        'dashboard_intro' => ['fr' => 'Activité des départs et réservations selon la date de départ.', 'mg' => 'Fanaraha-maso ny fiaingana sy famandrihana araka ny datin’ny fiaingana.'],
        'departures_today' => ['fr' => 'Départs aujourd’hui', 'mg' => 'Fiaingana anio'],
        'confirmed_revenue' => ['fr' => 'Revenus confirmés', 'mg' => 'Vola voamarina'],
        'pending_reservations' => ['fr' => 'Réservations en attente', 'mg' => 'Famandrihana miandry'],
        'see_departures' => ['fr' => 'Voir les départs programmés', 'mg' => 'Jereo ny fiaingana voalahatra'],
        'compare_confirmed' => ['fr' => 'Comparer avec les réservations confirmées', 'mg' => 'Ampitahao amin’ny famandrihana voamarina'],
        'see_pending' => ['fr' => 'Voir les réservations en attente', 'mg' => 'Jereo ny famandrihana miandry'],
        'confirmed_by_day' => ['fr' => 'Réservations confirmées par jour', 'mg' => 'Famandrihana voamarina isan’andro'],
        'confirmed_by_departure' => ['fr' => 'Nombre de réservations confirmées, regroupées par date de départ.', 'mg' => 'Isan’ny famandrihana voamarina araka ny datin’ny fiaingana.'],
        'no_confirmed_period' => ['fr' => 'Aucune réservation confirmée sur cette période.', 'mg' => 'Tsy misy famandrihana voamarina amin’ity fe-potoana ity.'],
        'departures_compare_manager' => ['fr' => 'Liste de comparaison accessible au gestionnaire.', 'mg' => 'Ny mpitantana ihany no afaka mijery ny lisitra fampitahana.'],
        'from' => ['fr' => 'Du', 'mg' => 'Manomboka'],
        'to' => ['fr' => 'Au', 'mg' => 'Hatramin’ny'],
        'show_period' => ['fr' => 'Afficher la période', 'mg' => 'Asehoy ny fe-potoana'],
        'departure_date' => ['fr' => 'Date de départ', 'mg' => 'Daty fiaingana'],
        'confirmed_reservations' => ['fr' => 'Réservations confirmées', 'mg' => 'Famandrihana voamarina'],
        'profile_title' => ['fr' => 'Mon profil', 'mg' => 'Ny mombamomba ahy'],
        'personal_information' => ['fr' => 'Informations personnelles', 'mg' => 'Mombamomba manokana'],
        'save_profile' => ['fr' => 'Enregistrer le profil', 'mg' => 'Tehirizo ny mombamomba'],
        'change_password' => ['fr' => 'Changer le mot de passe', 'mg' => 'Hanova ny tenimiafina'],
    ];

    public static function language(): string
    {
        return ($_SESSION['language'] ?? 'fr') === 'mg' ? 'mg' : 'fr';
    }

    public static function text(string $key): string
    {
        return self::LABELS[$key][self::language()] ?? $key;
    }
}
