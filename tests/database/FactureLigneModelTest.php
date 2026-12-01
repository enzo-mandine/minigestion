<?php

namespace Tests\Database;

use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use App\Services\CalculTotaux;
use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Override;

final class FactureLigneModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected  $namespace = 'App';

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
        $this->calculTotaux = model(CalculTotaux::class);
        $this->model = model(FactureLigneModel::class);
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
        Time::setTestNow();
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
        $ligne = array_merge($ligne, $this->calculTotaux->calculer([$ligne]));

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
}
