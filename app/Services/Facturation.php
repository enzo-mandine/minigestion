<?php

namespace App\Services;

use App\Entities\Facture;
use App\Entities\Produit;
use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;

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

    public function ajouterLigne(int $factureId, int $produitId, int $quantite): int
    {
        $produitModel = model(ProduitModel::class);
        $produit = $produitModel->find($produitId);
        if (! ($produit instanceof Produit)) {
            throw new FacturationException("Le produit $produitId n'existe pas ou a été supprimé.");
        }
        if (! $produit->actif) {
            throw new FacturationException("Le produit $produitId est inactif.");
        }

        $factureModel = model(FactureModel::class);
        $facture = $factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }

        $ligne = [
            'facture_id' => $factureId,
            'produit_id' => $produit->id,
            'designation' => $produit->nom,
            'quantite' => $quantite,
            'prix_unitaire_ht' => $produit->prix_ht,
            'taux_tva' => $produit->taux_tva,
        ];
        $totaux = (new CalculTotaux())->calculer([$ligne]);
        $ligne['total_ht'] = $totaux['total_ht'];

        $factureLigneModel = model(FactureLigneModel::class);
        $ligneId = $factureLigneModel->insert($ligne);

        if ($ligneId === false) {
            $errors = implode(' ', $factureLigneModel->errors());
            throw new FacturationException(
                "Impossible d'ajouter la ligne de facture."
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }

        return (int) $ligneId;
    }
}
