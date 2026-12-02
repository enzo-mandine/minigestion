<?php

namespace App\Services;

use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureModel;

final class Facturation
{
    public function creer(int $clientId): int
    {
        $clientModel = model(ClientModel::class);
        if ($clientModel->find($clientId) === null) {
            throw new FacturationException("Le client $clientId n'existe pas ou a été supprimé.");
        }

        $factureModel = model(FactureModel::class);
        $factureId = $factureModel->insert(['client_id' => $clientId]);

        if ($factureId === false) {
            $errors = implode(' ', $factureModel->errors());
            throw new FacturationException(
                'Impossible de créer la facture brouillon.'
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }

        return (int) $factureId;
    }
    public function ajouterLigne() {}
    public function retirerLigne() {}
    public function emettre() {}
    public function payer() {}
    public function annuler() {}
}
