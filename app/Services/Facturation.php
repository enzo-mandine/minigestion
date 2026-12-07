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
use CodeIgniter\I18n\Time;

final class Facturation
{
    private FacturationLignes $gestionLignes;
    private FacturationTransaction $transaction;

    public function __construct(
        private ClientModel $clientModel,
        private FactureModel $factureModel,
        private FactureLigneModel $factureLigneModel,
        private ProduitModel $produitModel,
    ) {
        $this->transaction = new FacturationTransaction();
        $this->gestionLignes = new FacturationLignes(
            $this->factureModel,
            $this->factureLigneModel,
            $this->produitModel,
            $this->transaction,
        );
    }

    private function dansUneTransaction(
        callable $operation,
        string $messageDemarrage,
        string $messageValidation,
    ): mixed {
        return $this->transaction->dansUneTransaction($operation, $messageDemarrage, $messageValidation);
    }

    private function prochainNumeroFacture(?string $annee = null): string
    {
        $annee ??= Time::now()->format('Y');
        $prefixe = "FAC-$annee-";
        $numeros = $this->factureModel
            ->like('numero', $prefixe, 'after')
            ->findColumn('numero') ?? [];
        $dernierNumero = 0;

        foreach ($numeros as $numero) {
            if (preg_match('/^FAC-' . $annee . '-(\d+)$/', $numero, $correspondance) === 1) {
                $dernierNumero = max($dernierNumero, (int) $correspondance[1]);
            }
        }

        return sprintf('FAC-%s-%04d', $annee, $dernierNumero + 1);
    }

    private function nomProduitPourLigne(FactureLigne $ligne): string
    {
        $produit = $this->produitModel->withDeleted()->find($ligne->produit_id);

        return $produit instanceof Produit ? $produit->nom : (string) $ligne->produit_id;
    }

    public function creer(int $clientId): int
    {
        if ($this->clientModel->find($clientId) === null) {
            throw new FacturationException("Le client $clientId n'existe pas ou a été supprimé.");
        }

        $factureId = $this->factureModel->insert(['client_id' => $clientId]);

        if ($factureId === false) {
            $errors = implode(' ', $this->factureModel->errors());
            throw new FacturationException(
                'Impossible de créer la facture brouillon.'
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }

        return (int) $factureId;
    }

    public function ajouterLigne(int $factureId, int $produitId, int $quantite): int
    {
        return $this->gestionLignes->ajouterLigne($factureId, $produitId, $quantite);
    }

    public function retirerLigne(int $ligneId, ?int $factureId = null): int
    {
        return $this->gestionLignes->retirerLigne($ligneId, $factureId);
    }

    /**
     * @param list<FactureLigne> $lignes
     * @return array{total_ht: float, total_tva: float, total_ttc: float}
     */
    public function calculerTotauxLignes(array $lignes): array
    {
        return $this->gestionLignes->calculerTotauxLignes($lignes);
    }

    public function emettre(int $factureId): void
    {
        $facture = $this->factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }

        $lignes = $this->factureLigneModel->where('facture_id', $factureId)->findAll();
        if ($facture->statut !== 'brouillon') {
            throw new FacturationException("Impossible d'émettre la facture : son statut actuel ({$facture->statut}) n'est pas « brouillon ».");
        }
        if (! $lignes) {
            throw new FacturationException("Impossible d'émettre une facture sans ligne.");
        }

        $this->dansUneTransaction(
            function () use ($factureId, $facture, $lignes): void {
                $dateEmission = Time::now();
                $totaux = $this->calculerTotauxLignes($lignes);
                $donneesFacture = array_merge($totaux, [
                    'numero' => $this->prochainNumeroFacture($dateEmission->format('Y')),
                    'date_emission' => $dateEmission->format('Y-m-d'),
                    'statut' => 'emise',
                ]);
                if (! $this->factureModel->update($factureId, $donneesFacture)) {
                    $errors = implode(' ', $this->factureModel->errors());
                    throw new FacturationException(
                        "Impossible d'enregistrer les totaux et le numéro de la facture $factureId."
                            . ($errors === '' ? '' : ' ' . $errors)
                    );
                }

                foreach ($lignes as $ligne) {
                    if (! $this->produitModel->retirerDuStock($ligne->produit_id, $ligne->quantite)) {
                        $nomProduit = $this->nomProduitPourLigne($ligne);
                        throw new FacturationException(
                            "Stock insuffisant pour le produit « $nomProduit »."
                        );
                    }
                }
            },
            "Impossible de démarrer la transaction de la facture $factureId.",
            "Impossible d'émettre la facture {$facture->id}.",
        );
    }

    public function payer(int $factureId): void
    {
        $facture = $this->factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }
        if ($facture->statut !== 'emise') {
            throw new FacturationException(
                "Impossible de payer la facture $factureId : son statut actuel ({$facture->statut}) n'est pas « emise »."
            );
        }

        if (! $this->factureModel->update($factureId, ['statut' => 'payee'])) {
            $errors = implode(' ', $this->factureModel->errors());
            throw new FacturationException(
                "Impossible d'enregistrer le paiement de la facture $factureId."
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }
    }

    public function annuler(int $factureId): void
    {
        $facture = $this->factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }
        if ($facture->statut !== 'emise') {
            throw new FacturationException(
                "Impossible d'annuler la facture $factureId : son statut actuel ({$facture->statut}) n'est pas « emise »."
            );
        }

        $lignes = $this->factureLigneModel->where('facture_id', $factureId)->findAll();
        $this->dansUneTransaction(
            function () use ($lignes, $factureId): void {
                foreach ($lignes as $ligne) {
                    if (! $this->produitModel->ajouterAuStock($ligne->produit_id, $ligne->quantite)) {
                        $nomProduit = $this->nomProduitPourLigne($ligne);
                        throw new FacturationException(
                            "Impossible de restaurer le stock du produit « $nomProduit »."
                        );
                    }
                }

                if (! $this->factureModel->update($factureId, ['statut' => 'annulee'])) {
                    $errors = implode(' ', $this->factureModel->errors());
                    throw new FacturationException(
                        "Impossible d'annuler la facture $factureId."
                            . ($errors === '' ? '' : ' ' . $errors)
                    );
                }
            },
            "Impossible de démarrer la transaction de la facture $factureId.",
            "Impossible d'enregistrer l'annulation de la facture $factureId.",
        );
    }

    public function supprimer(int $factureId): void
    {
        $facture = $this->factureModel->find($factureId);
        if (! ($facture instanceof Facture)) {
            throw new FacturationException("La facture $factureId n'existe pas.");
        }
        if ($facture->statut !== 'brouillon') {
            throw new FacturationException(
                "Impossible de supprimer la facture $factureId : son statut actuel ({$facture->statut}) n'est pas « brouillon »."
            );
        }

        if (! $this->factureModel->delete($factureId)) {
            $errors = implode(' ', $this->factureModel->errors());
            throw new FacturationException(
                "Impossible de supprimer la facture $factureId."
                    . ($errors === '' ? '' : ' ' . $errors)
            );
        }
    }
}
