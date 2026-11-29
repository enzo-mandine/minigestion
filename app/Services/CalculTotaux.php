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
        return [
            'total_ht' => null,
            'total_tva' => null,
            'total_ttc' => null,
        ];
    }
}
