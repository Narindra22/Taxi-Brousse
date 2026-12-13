<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\ListFilters;
use App\Models\TableauDeBord;
use App\Models\UserPreference;
use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use DateTimeZone;
use Flight;

final class DashboardController
{
    private const ROLES = ['GESTIONNAIRE', 'ADMINISTRATEUR'];
    private const MAX_PERIOD_DAYS = 366;
    private const TIMEZONE = 'Indian/Antananarivo';

    public static function index(): void
    {
        if (!Auth::requireRoles(self::ROLES)) {
            return;
        }

        $timezone = new DateTimeZone(self::TIMEZONE);
        $today = new DateTimeImmutable('today', $timezone);
        $defaultStart = $today->sub(new DateInterval('P29D'));
        $query = Flight::request()->query;
        $errors = [];

        $rawStart = $query->date_debut ?? null;
        $rawEnd = $query->date_fin ?? null;
        $validStart = ListFilters::date($rawStart);
        $validEnd = ListFilters::date($rawEnd);
        if ($rawStart !== null && $rawStart !== '' && $validStart === '') {
            $errors[] = 'Saisissez une date de début valide.';
        }
        if ($rawEnd !== null && $rawEnd !== '' && $validEnd === '') {
            $errors[] = 'Saisissez une date de fin valide.';
        }

        $start = $validStart !== '' ? new DateTimeImmutable($validStart, $timezone) : $defaultStart;
        $end = $validEnd !== '' ? new DateTimeImmutable($validEnd, $timezone) : $today;
        if ($start > $end) {
            $errors[] = 'La date de début doit être antérieure ou égale à la date de fin.';
            $start = $defaultStart;
            $end = $today;
        }
        $dayCount = (int) $start->diff($end)->days + 1;
        if ($dayCount > self::MAX_PERIOD_DAYS) {
            $errors[] = 'La période ne peut pas dépasser 366 jours.';
            $start = $defaultStart;
            $end = $today;
            $dayCount = 30;
        }

        $dateStart = $start->format('Y-m-d');
        $dateEnd = $end->format('Y-m-d');
        $model = new TableauDeBord(Flight::db());
        $preferences = (new UserPreference(Flight::db()))->forUser((int) Auth::user()['id']);
        $summary = $model->summary($dateStart, $dateEnd);
        $confirmedByDay = $model->confirmedReservationsByDay($dateStart, $dateEnd);
        $series = [];
        $period = new DatePeriod($start, new DateInterval('P1D'), $end->add(new DateInterval('P1D')));
        foreach ($period as $day) {
            $date = $day->format('Y-m-d');
            $series[] = ['date' => $date, 'total' => $confirmedByDay[$date] ?? 0];
        }

        $maxValue = max(1, ...array_column($series, 'total'));
        $plot = ['left' => 52, 'right' => 16, 'top' => 18, 'bottom' => 42, 'width' => 900, 'height' => 260];
        $plotWidth = $plot['width'] - $plot['left'] - $plot['right'];
        $plotHeight = $plot['height'] - $plot['top'] - $plot['bottom'];
        $step = $plotWidth / max(1, count($series));
        $barWidth = max(1, min(18, $step * 0.72));
        $bars = [];
        foreach ($series as $index => $point) {
            $barHeight = $point['total'] === 0 ? 0 : max(2, ($point['total'] / $maxValue) * $plotHeight);
            $bars[] = [
                'x' => $plot['left'] + ($index * $step) + (($step - $barWidth) / 2),
                'y' => $plot['top'] + $plotHeight - $barHeight,
                'width' => $barWidth,
                'height' => $barHeight,
                'date' => $point['date'],
                'total' => $point['total'],
            ];
        }
        $labelIndices = array_values(array_unique([0, (int) floor((count($series) - 1) / 2), count($series) - 1]));
        $labels = [];
        foreach ($labelIndices as $index) {
            $labels[] = [
                'x' => $plot['left'] + ($index * $step) + ($step / 2),
                'date' => $series[$index]['date'],
            ];
        }

        Flight::render('dashboard', [
            'dateDebut' => $dateStart,
            'dateFin' => $dateEnd,
            'errors' => $errors,
            'departuresToday' => $model->departuresForDay($today->format('Y-m-d')),
            'summary' => $summary,
            'series' => $series,
            'bars' => $bars,
            'labels' => $labels,
            'maxValue' => $maxValue,
            'plot' => $plot,
            'today' => $today->format('Y-m-d'),
            'canViewReservations' => in_array(Auth::user()['role'] ?? '', ['GESTIONNAIRE', 'ADMINISTRATEUR'], true),
            'alertsEnabled' => (int) $preferences['notifications_enabled'] === 1,
            'lowSeatDepartures' => (int) $preferences['notifications_enabled'] === 1
                ? $model->lowAvailabilityDepartures((new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s'))
                : [],
            'pendingPastDepartures' => (int) $preferences['notifications_enabled'] === 1
                ? $model->pendingReservationsForPastDepartures((new DateTimeImmutable('now', $timezone))->format('Y-m-d H:i:s'))
                : [],
        ], 'body_content');
        Flight::render('layout', ['title' => \App\Core\Locale::text('dashboard') . ' - Taxi-Brousse Manager']);
    }
}
