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
use Throwable;

final class Facturation
{
    public function __construct(
        private ClientModel $clientModel,
        private FactureModel $factureModel,
        private FactureLigneModel $factureLigneModel,
        private ProduitModel $produitModel,
    ) {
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

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture $factureId.");
        }

        try {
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

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'enregistrer les totaux de la facture $factureId.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        return (int) $ligneId;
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

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture {$facture->id}.");
        }

        try {
            $suppression = $this->factureLigneModel->delete($ligneId);
            if ($suppression === false) {
                $errors = implode(' ', $this->factureLigneModel->errors());
                throw new FacturationException(
                    "Impossible de supprimer la ligne de facture $ligneId."
                        . ($errors === '' ? '' : ' ' . $errors)
                );
            }

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'enregistrer les totaux de la facture {$facture->id}.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }

        return (int) $suppression;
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

        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture $factureId.");
        }

        try {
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

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'émettre la facture {$facture->id}.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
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
        $db = db_connect();
        if (! $db->transBegin()) {
            throw new FacturationException("Impossible de démarrer la transaction de la facture $factureId.");
        }

        try {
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

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new FacturationException("Impossible d'enregistrer l'annulation de la facture $factureId.");
            }
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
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
