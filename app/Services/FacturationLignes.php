<?php

namespace App\Services;

use App\Entities\Facture;
use App\Entities\FactureLigne;
use App\Entities\Produit;
use App\Exceptions\FacturationException;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;

final class FacturationLignes
{
    public function __construct(
        private FactureModel $factureModel,
        private FactureLigneModel $factureLigneModel,
        private ProduitModel $produitModel,
        private FacturationTransaction $transaction,
    ) {
    }

    public function ajouterLigne(int $factureId, int $produitId, int $quantite): int
    {
        if ($quantite <= 0) {
            throw new FacturationException("La quantité ($quantite) est infèrieure ou égale à 0.");
        }

        $produit = $this->produitModel->find($produitId);
        if (! ($produit instanceof Produit)) {
            throw new FacturationException("Le produit $produitId n'existe pas ou a été supprimé.");
        }
        if (! $produit->actif) {
            throw new FacturationException("Le produit $produitId est inactif.");
        }

        $facture = $this->factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }

        if ($facture->statut !== 'brouillon') {
            throw new FacturationException("La facture $factureId ne peut pas être modifiée car elle n'est pas au statut « brouillon ».");
        }

        $produitExistant = $this->factureLigneModel
            ->where('facture_id', $factureId)
            ->where('produit_id', $produit->id)
            ->first();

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

        return $this->transaction->dansUneTransaction(
            function () use ($produitExistant, $ligne): int {
                if ($produitExistant !== null) {
                    $miseAJour = $this->factureLigneModel->update($produitExistant->id, [
                        'quantite' => $ligne['quantite'],
                        'total_ht' => $ligne['total_ht'],
                    ]);
                    $ligneId = $miseAJour ? $produitExistant->id : false;
                } else {
                    $ligneId = $this->factureLigneModel->insert($ligne);
                }

                if ($ligneId === false) {
                    $errors = implode(' ', $this->factureLigneModel->errors());
                    throw new FacturationException(
                        "Impossible d'enregistrer la ligne de facture."
                            . ($errors === '' ? '' : ' ' . $errors)
                    );
                }

                return (int) $ligneId;
            },
            "Impossible de démarrer la transaction de la facture $factureId.",
            "Impossible d'enregistrer les totaux de la facture $factureId.",
        );
    }

    public function retirerLigne(int $ligneId, ?int $factureId = null): int
    {
        $ligne = $this->factureLigneModel->find($ligneId);
        if (! ($ligne instanceof FactureLigne)) {
            throw new FacturationException("La ligne de facture $ligneId n'existe pas ou a été supprimée.");
        }

        if ($factureId !== null && $ligne->facture_id !== $factureId) {
            throw new FacturationException("La ligne de facture $ligneId n'appartient pas à la facture $factureId.");
        }

        $facture = $this->factureModel->find($ligne->facture_id);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture {$ligne->facture_id} n'existe pas.");
        }

        if ($facture->statut !== 'brouillon') {
            throw new FacturationException("La facture {$facture->id} ne peut pas être modifiée car elle n'est pas au statut « brouillon ».");
        }

        return $this->transaction->dansUneTransaction(
            function () use ($ligneId): int {
                $suppression = $this->factureLigneModel->delete($ligneId);
                if ($suppression === false) {
                    $errors = implode(' ', $this->factureLigneModel->errors());
                    throw new FacturationException(
                        "Impossible de supprimer la ligne de facture $ligneId."
                            . ($errors === '' ? '' : ' ' . $errors)
                    );
                }

                return (int) $suppression;
            },
            "Impossible de démarrer la transaction de la facture {$facture->id}.",
            "Impossible d'enregistrer les totaux de la facture {$facture->id}.",
        );
    }

    /**
     * @param list<FactureLigne> $lignes
     * @return array{total_ht: float, total_tva: float, total_ttc: float}
     */
    public function calculerTotauxLignes(array $lignes): array
    {
        return (new CalculTotaux())->calculer(array_map(
            static fn (FactureLigne $ligne): array => [
                'quantite' => $ligne->quantite,
                'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                'taux_tva' => $ligne->taux_tva,
            ],
            $lignes,
        ));
    }
}
