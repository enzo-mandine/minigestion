<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class FactureLigne extends Entity
{
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $casts   = [
        'id' => 'integer',
        'facture_id' => 'integer',
        'produit_id' => 'integer',
        'quantite' => 'integer',
        'prix_unitaire_ht' => 'float',
        'taux_tva' => 'float',
        'total_ht' => 'float',
    ];
}
