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

    public function testCalculeLesTotauxDeDeuxLignesAvecLeMemeTauxDeTva(): void
    {
        $totaux = (new CalculTotaux())->calculer([
            ['quantite' => 2, 'prix_unitaire_ht' => '10.00', 'taux_tva' => '20'],
            ['quantite' => 3, 'prix_unitaire_ht' => '10.00', 'taux_tva' => '20'],
        ]);

        $this->assertSame(50.0, $totaux['total_ht']);
        $this->assertSame(10.0, $totaux['total_tva']);
        $this->assertSame(60.0, $totaux['total_ttc']);
    }

    public function testArronditLaTvaPourChaqueLigneAvantDeFaireLaSomme(): void
    {
        $totaux = (new CalculTotaux())->calculer([
            ['quantite' => 1, 'prix_unitaire_ht' => '0.05', 'taux_tva' => '10'],
            ['quantite' => 1, 'prix_unitaire_ht' => '0.05', 'taux_tva' => '10'],
        ]);

        $this->assertSame(0.1, $totaux['total_ht']);
        $this->assertSame(0.02, $totaux['total_tva']);
        $this->assertSame(0.12, $totaux['total_ttc']);
    }

    public function testCalculeUneFactureAvecPlusieursTauxDeTva(): void
    {
        $totaux = (new CalculTotaux())->calculer([
            ['quantite' => 2, 'prix_unitaire_ht' => '10.00', 'taux_tva' => '5.5'],
            ['quantite' => 1, 'prix_unitaire_ht' => '20.00', 'taux_tva' => '20'],
        ]);

        $this->assertSame(40.0, $totaux['total_ht']);
        $this->assertSame(5.1, $totaux['total_tva']);
        $this->assertSame(45.1, $totaux['total_ttc']);
    }

    public function testUneFactureSansLigneAUnTotalNul(): void
    {
        $totaux = (new CalculTotaux())->calculer([]);

        $this->assertSame(0.0, $totaux['total_ht']);
        $this->assertSame(0.0, $totaux['total_tva']);
        $this->assertSame(0.0, $totaux['total_ttc']);
    }
}
