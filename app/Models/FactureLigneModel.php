<?php

namespace App\Models;

use CodeIgniter\Model;

class FactureLigneModel extends Model
{
    protected $table  = 'facture_lignes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $allowedFields = [
        'facture_id',
        'produit_id',
        'designation',
        'quantite',
        'prix_unitaire_ht',
        'taux_tva',
        'total_ht',
    ];

    protected $validationRules = [
        'id' => [
            'rules' => 'permit_empty|is_natural_no_zero',
        ],
        'facture_id' => [
            'label' => 'Facture',
            'rules' => 'required|is_natural_no_zero|is_not_unique[factures.id]',
        ],
        'produit_id' => [
            'label' => 'Produit',
            'rules' => 'required|is_natural_no_zero|is_not_unique[produits.id]',
        ],
        'designation' => [
            'label' => 'Désignation',
            'rules' => 'required|max_length[150]',
        ],
        'quantite' => [
            'label' => 'Quantité',
            'rules' => 'required|is_natural_no_zero|greater_than_equal_to[1]',
        ],
        'prix_unitaire_ht' => [
            'label' => 'Prix unitaire H.T.',
            'rules' => 'required|decimal|greater_than_equal_to[0]',
        ],
        'taux_tva' => [
            'label' => 'Taux T.V.A.',
            'rules' => 'required|in_list[0,5.5,10,20]',
        ],
        'total_ht' => [
            'label' => 'Total H.T.',
            'rules' => 'required|decimal|greater_than_equal_to[0]',
        ],
    ];
}
