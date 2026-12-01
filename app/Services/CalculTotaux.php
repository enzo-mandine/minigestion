<?php

namespace App\Services;

final class CalculTotaux
{
    /**
     * @param array<array{quantite: int, prix_unitaire_ht: int|float|string, taux_tva: int|float|string}> $lignes
     * @return array{total_ht: float, total_tva: float, total_ttc: float}
     */
    public function calculer(array $lignes): array
    {
        $totalHt  = 0.0;
        $totalTva = 0.0;

        foreach ($lignes as $ligne) {
            $ligneHt = round($ligne['quantite'] * $ligne['prix_unitaire_ht'], 2);
            $ligneTva = round($ligneHt * $ligne['taux_tva'] / 100, 2);

            $totalHt  += $ligneHt;
            $totalTva += $ligneTva;
        }

        $totalHt  = round($totalHt, 2);
        $totalTva = round($totalTva, 2);

        return [
            'total_ht'  => $totalHt,
            'total_tva' => $totalTva,
            'total_ttc' => round($totalHt + $totalTva, 2),
        ];
    }
}
