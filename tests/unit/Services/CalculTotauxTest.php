<?php

namespace Tests\Unit\Services;

use App\Services\CalculTotaux;
use CodeIgniter\Test\CIUnitTestCase;

final class CalculTotauxTest extends CIUnitTestCase
{
    public function testCalculeLesTotauxDUneLigne(): void
    {
        $totaux = (new CalculTotaux())->calculer([
            ['quantite' => 2, 'prix_unitaire_ht' => '19.99', 'taux_tva' => '20.00'],
        ]);

        $this->assertSame(39.98, $totaux['total_ht']);
        $this->assertSame(8.0, $totaux['total_tva']);
        $this->assertSame(47.98, $totaux['total_ttc']);
    }
}
