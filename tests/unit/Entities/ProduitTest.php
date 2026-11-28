<?php

namespace Tests\Unit\Entities;

use App\Entities\Produit;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ProduitTest extends CIUnitTestCase
{
    public function testLePrixTtcEstArrondiAuCentime(): void
    {
        $produit = new Produit(['prix_ht' => '19.99', 'taux_tva' => '20.00']);

        // 19.99 × 1.2 = 23.988 → 23.99
        $this->assertSame(23.99, $produit->prix_ttc);
    }

    public function testLePrixTtcAvecTvaAZero(): void
    {
        $produit = new Produit(['prix_ht' => '10.00', 'taux_tva' => '0']);

        $this->assertSame(10.0, $produit->prix_ttc);
    }

    #[DataProvider('stocks')]
    public function testEtatDuStock(int $stock, string $attendu): void
    {
        $produit = new Produit(['stock' => $stock]);

        $this->assertSame($attendu, $produit->etatStock());
    }

    public static function stocks(): array
    {
        return [
            '0 → rupture' => [0, 'rupture'],
            '1 → faible'  => [1, 'faible'],
            '4 → faible'  => [4, 'faible'],
            '5 → ok'      => [5, 'ok'],
        ];
    }
}
