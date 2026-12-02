<?php

namespace App\Services;

use App\Entities\Facture;
use App\Entities\FactureLigne;
use App\Entities\Produit;
use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use Throwable;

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
        if ($quantite <= 0) {
            throw new FacturationException("La quantité ($quantite) est infèrieure ou égale à 0.");
        }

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

        if ($facture->statut !== 'brouillon') {
            throw new FacturationException("La facture $factureId ne peut pas être modifiée car elle n'est pas au statut « brouillon ».");
        }

        $factureLigneModel = model(FactureLigneModel::class);
        $produitExistant = $factureLigneModel->where('facture_id', $factureId)->where('produit_id', $produit->id)->first();

        $ligne = [
            'facture_id' => $factureId,
            'produit_id' => $produit->id,
            'designation' => $produitExistant !== null ? $produitExistant->designation : $produit->nom,
            'quantite' => $produitExistant !== null ? $produitExistant->quantite + $quantite : $quantite,
            'prix_unitaire_ht' => $produitExistant !== null ? $produitExistant->prix_unitaire_ht : $produit->prix_ht,
            'taux_tva' => $produitExistant !== null ? $produitExistant->taux_tva : $produit->taux_tva,
        ];
        $totaux = (new CalculTotaux())->calculer([$ligne]);
        $ligne['total_ht'] = $totaux['total_ht'];

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture $factureId.");
        }

        try {
            $factureLigneModel = model(FactureLigneModel::class);

            if ($produitExistant !== null) {
                $miseAJour = $factureLigneModel->update($produitExistant->id, [
                    'quantite' => $ligne['quantite'],
                    'total_ht' => $ligne['total_ht'],
                ]);
                $ligneId = $miseAJour ? $produitExistant->id : false;
            } else {
                $ligneId = $factureLigneModel->insert($ligne);
            }

            if ($ligneId === false) {
                $errors = implode(' ', $factureLigneModel->errors());
                throw new FacturationException(
                    "Impossible d'enregistrer la ligne de facture."
                        . ($errors === '' ? '' : ' ' . $errors)
                );
            }

            $this->recalculerTotauxFacture($factureId);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'enregistrer les totaux de la facture $factureId.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        return (int) $ligneId;
    }

    public function retirerLigne(int $ligneId): int
    {
        $factureLigneModel = model(FactureLigneModel::class);
        $ligne = $factureLigneModel->find($ligneId);
        if (! ($ligne instanceof FactureLigne)) {
            throw new FacturationException("La ligne de facture $ligneId n'existe pas ou a été supprimée.");
        }

        $factureModel = model(FactureModel::class);
        $facture = $factureModel->find($ligne->facture_id);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture {$ligne->facture_id} n'existe pas.");
        }

        if ($facture->statut !== 'brouillon') {
            throw new FacturationException("La facture {$facture->id} ne peut pas être modifiée car elle n'est pas au statut « brouillon ».");
        }

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture {$facture->id}.");
        }

        try {
            $suppression = $factureLigneModel->delete($ligneId);
            if ($suppression === false) {
                $errors = implode(' ', $factureLigneModel->errors());
                throw new FacturationException(
                    "Impossible de supprimer la ligne de facture $ligneId."
                        . ($errors === '' ? '' : ' ' . $errors)
                );
            }

            $this->recalculerTotauxFacture($facture->id);
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'enregistrer les totaux de la facture {$facture->id}.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        return (int) $suppression;
    }

    private function recalculerTotauxFacture(int $factureId): void
    {
        $lignes = model(FactureLigneModel::class)
            ->where('facture_id', $factureId)
            ->findAll();
        $donneesLignes = array_map(
            static fn (FactureLigne $ligne): array => [
                'quantite' => $ligne->quantite,
                'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                'taux_tva' => $ligne->taux_tva,
            ],
            $lignes
        );
        $totaux = (new CalculTotaux())->calculer($donneesLignes);

        $factureModel = model(FactureModel::class);
        if (! $factureModel->update($factureId, $totaux)) {
            $errors = implode(' ', $factureModel->errors());
            throw new FacturationException(
                "Impossible de recalculer les totaux de la facture $factureId."
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }
    }
}
