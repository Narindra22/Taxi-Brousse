<?php

namespace App\Models;

class User
{
    public function getSampleUsers(): array
    {
        return [
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ];
    }
}
