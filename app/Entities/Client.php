<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Client extends Entity
{
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts   = [
        'id' => 'integer',
    ];

    public function getNomComplet(): string
    {
        return trim(($this->prenom ?? '') . ' ' . $this->nom);
    }
}
