<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final class Corbeille
{
    private const ENTITIES = [
        'voyageur' => ['table' => 'voyageurs', 'inactive' => 'actif = 0'],
        'compte' => ['table' => 'utilisateurs', 'inactive' => 'actif = 0'],
        'trajet' => ['table' => 'trajets', 'inactive' => 'actif = 0'],
        'vehicule' => ['table' => 'vehicules', 'inactive' => "statut = 'INACTIF'"],
    ];

    public function __construct(private PDO $db)
    {
    }

    /** @return list<array{type:string,id:int,label:string,detail:string}> */
    public function inactiveItems(): array
    {
        $items = [];
        foreach ($this->db->query('SELECT id, nom, prenom, telephone, email FROM voyageurs WHERE actif = 0') as $row) {
            $items[] = ['type' => 'voyageur', 'id' => (int) $row['id'], 'label' => trim($row['prenom'] . ' ' . $row['nom']), 'detail' => trim($row['telephone'] . ' · ' . ($row['email'] ?? ''))];
        }
        foreach ($this->db->query('SELECT id, nom, prenom, email FROM utilisateurs WHERE actif = 0') as $row) {
            $items[] = ['type' => 'compte', 'id' => (int) $row['id'], 'label' => trim($row['prenom'] . ' ' . $row['nom']), 'detail' => $row['email']];
        }
        foreach ($this->db->query('SELECT id, ville_depart, ville_arrivee FROM trajets WHERE actif = 0') as $row) {
            $items[] = ['type' => 'trajet', 'id' => (int) $row['id'], 'label' => $row['ville_depart'] . ' → ' . $row['ville_arrivee'], 'detail' => 'Trajet désactivé'];
        }
        foreach ($this->db->query('SELECT id, immatriculation, marque, modele, capacite FROM vehicules WHERE statut = \'INACTIF\'') as $row) {
            $description = trim(($row['marque'] ?? '') . ' ' . ($row['modele'] ?? ''));
            $items[] = ['type' => 'vehicule', 'id' => (int) $row['id'], 'label' => $row['immatriculation'], 'detail' => trim($description . ' · ' . $row['capacite'] . ' places')];
        }

        usort($items, static fn (array $left, array $right): int => [$left['type'], $left['label']] <=> [$right['type'], $right['label']]);

        return $items;
    }

    public function isInactive(string $type, int $id): bool
    {
        if (!isset(self::ENTITIES[$type])) {
            return false;
        }
        $entity = self::ENTITIES[$type];
        $statement = $this->db->prepare("SELECT 1 FROM {$entity['table']} WHERE id = :id AND {$entity['inactive']} LIMIT 1");
        $statement->execute(['id' => $id]);

        return $statement->fetchColumn() !== false;
    }

    public function restore(string $type, int $id): bool
    {
        if (!$this->isInactive($type, $id)) {
            return false;
        }
        $entity = self::ENTITIES[$type];
        $assignment = $type === 'vehicule'
            ? "statut = COALESCE(statut_avant_inactivation, 'DISPONIBLE'), statut_avant_inactivation = NULL"
            : 'actif = 1';
        $statement = $this->db->prepare("UPDATE {$entity['table']} SET {$assignment} WHERE id = :id AND {$entity['inactive']}");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function deletePermanently(string $type, int $id): bool
    {
        if (!$this->isInactive($type, $id)) {
            return false;
        }
        $entity = self::ENTITIES[$type];
        $statement = $this->db->prepare("DELETE FROM {$entity['table']} WHERE id = :id AND {$entity['inactive']}");
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public static function label(string $type): string
    {
        return match ($type) {
            'voyageur' => 'Voyageur',
            'compte' => 'Compte',
            'trajet' => 'Trajet',
            'vehicule' => 'Véhicule',
            default => 'Élément',
        };
    }
}
