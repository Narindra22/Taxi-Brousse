<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class Voyageur
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prenom, telephone, email, cree_le
             FROM voyageurs
             ORDER BY id DESC'
        );

        return $statement->fetchAll();
    }

    public function create(string $nom, string $prenom, string $telephone, ?string $email): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO voyageurs (nom, prenom, telephone, email)
             VALUES (:nom, :prenom, :telephone, :email)'
        );
        $statement->execute([
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone,
            'email' => $email,
        ]);
    }
}
