<?php

namespace Tests\Database;

use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use App\Services\CalculTotaux;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;

final class FactureLigneModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private FactureModel $factureModel;
    private ProduitModel $produitModel;
    private ClientModel $clientModel;
    private CalculTotaux $calculTotaux;
    private FactureLigneModel $model;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->factureModel = model(FactureModel::class);
        $this->produitModel = model(ProduitModel::class);
        $this->clientModel = model(ClientModel::class);
        $this->calculTotaux = new CalculTotaux();
        $this->model = model(FactureLigneModel::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    private function factureLigneValide(array $surcharge = []): array
    {
        $produit = $this->produitModel->insert([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '49.90',
            'taux_tva' => '20',
            'stock' => '10',
            'actif' => '1',
        ]);
        $client = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr'
        ]);
        $facture = $this->factureModel->insert(['client_id' => $client]);
        $ligne = [
            'facture_id' => $facture,
            'produit_id' => $produit,
            'designation' => 'Clavier mécanique',
            'quantite' => '10',
            'prix_unitaire_ht' => '6.55',
            'taux_tva' => '20',
        ];
        $totaux = $this->calculTotaux->calculer([$ligne]);
        $ligne['total_ht'] = $totaux['total_ht'];

        return array_merge($ligne, $surcharge);
    }

    public function testInsereUneFactureLigneValide(): void
    {
        $ligne = $this->factureLigneValide();
        $id = $this->model->insert($ligne);

        $this->assertIsInt($id);
        $this->seeInDatabase('facture_lignes', [
            'id' => $id,
            'designation' => $ligne['designation'],
            'total_ht' => '65.50',
        ]);
    }

    public static function tauxAuFormatBaseDeDonnees(): array
    {
        return [
            '20.00' => ['20.00'],
            '5.50'  => ['5.50'],
            '0.00'  => ['0.00'],
        ];
    }

    #[DataProvider('tauxAuFormatBaseDeDonnees')]
    public function testAccepteUnTauxDeTvaAuFormatDeLaBase(string $taux): void
    {
        $id = $this->model->insert($this->factureLigneValide(['taux_tva' => $taux]));

        $this->assertIsInt($id, 'Erreurs : ' . implode(', ', $this->model->errors()));
        $this->seeInDatabase('facture_lignes', ['id' => $id, 'taux_tva' => $taux]);
    }

    public static function lignesInvalides(): array
    {
        return [
            'quantité nulle'      => [['quantite' => '0'], 'quantite'],
            'prix négatif'        => [['prix_unitaire_ht' => '-1'], 'prix_unitaire_ht'],
            'facture inexistante' => [['facture_id' => 999], 'facture_id'],
            'produit inexistant'  => [['produit_id' => 999], 'produit_id'],
        ];
    }

    #[DataProvider('lignesInvalides')]
    public function testRefuseUneLigneInvalide(array $surcharge, string $champEnErreur): void
    {
        $this->assertFalse($this->model->insert($this->factureLigneValide($surcharge)));
        $this->assertArrayHasKey($champEnErreur, $this->model->errors());
    }
}
