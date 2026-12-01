<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Facture extends Entity
{
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts   = [];
}
