<?php

namespace App\Models;

use CodeIgniter\Model;

class FactureModel extends Model
{
    protected $table = 'factures';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
    protected $allowedFields = [
        'numero',
        'client_id',
        'statut',
        'date_emission',
        'total_ht',
        'total_tva',
        'total_ttc',
    ];

    protected $validationRules = [
        'id' => [
            'rules' => 'permit_empty|is_natural_no_zero'
        ],
        'numero' => [
            'label' => 'Numéro',
            'rules' => 'permit_empty|max_length[20]|is_unique[factures.numero,id,{id}]'
        ],
        'client_id' => [
            'label' => 'Client',
            'rules' => 'required|is_natural_no_zero|is_not_unique[clients.id]',
        ],
        'statut' => [
            'label' => 'Statut',
            'rules' => 'permit_empty|max_length[20]|in_list[brouillon,emise,payee,annulee]',
        ],
        'date_emission' => [
            'label' => "Date d'émission",
            'rules' => 'permit_empty|valid_date[Y-m-d]',
        ],
        'total_ht' => [
            'label' => 'Total H.T.',
            'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
        ],
        'total_tva' => [
            'label' => 'Total T.V.A.',
            'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
        ],
        'total_ttc' => [
            'label' => 'Total T.T.C.',
            'rules' => 'permit_empty|decimal|greater_than_equal_to[0]',
        ],
    ];

    protected $beforeInsert = ['definirStatut'];

    protected function definirStatut(array $data): array
    {
        if (isset($data['data']) && empty($data['data']['statut'])) {
            $data['data']['statut'] = 'brouillon';
        }

        return $data;
    }
}
