<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class Facture extends Entity
{
    protected $dates = ['date_emission', 'created_at', 'updated_at'];
    protected $casts = [
        'id'        => 'integer',
        'client_id' => 'integer',
        'total_ht'  => 'float',
        'total_tva' => 'float',
        'total_ttc' => 'float',
    ];
}
