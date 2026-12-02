<?php

namespace Tests\Database;

use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Override;
use Faker\Factory;


final class FactureModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private FactureModel $model;
    private ClientModel $clientModel;
    private FactureLigneModel $factureLignes;
    private ProduitModel $produitModel;
    private \Faker\Generator $faker;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->model = model(FactureModel::class);
        $this->clientModel = model(ClientModel::class);
        $this->factureLignes = model(FactureLigneModel::class);
        $this->produitModel = model(ProduitModel::class);
        $this->faker = Factory::create('fr_FR');
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    private function factureValide(array $surcharge = []): array
    {
        $id = $this->clientModel->insert([
            'nom' => $this->faker->name(),
            'email' => $this->faker->unique()->email(),
        ]);
        return array_merge(['client_id' => $id], $surcharge);
    }

    public function testInsereUneFactureValide(): void
    {
        $facture = $this->factureValide();
        $id = $this->model->insert($facture);

        $this->assertIsInt($id);
        $this->seeInDatabase(
            'factures',
            ['client_id' => $facture['client_id']]
        );
    }

    public function testInsereUneFactureClientInexistant(): void
    {
        $id = $this->model->insert($this->factureValide(['client_id' => 999]));
        $this->assertFalse($id);
        $this->assertArrayHasKey('client_id', $this->model->errors());
    }

    public function testUneFactureCreeeSansStatutEstEnBrouillon(): void
    {
        $facture = $this->factureValide();
        $this->model->insert($facture);
        $this->seeInDatabase('factures', [
            'client_id' => $facture['client_id'],
            'statut' => 'brouillon',
        ]);
    }

    public function testRefuseLesNumerosDeFactureDupliques(): void
    {
        $factureNumerotee = $this->factureValide(['numero' => 'FAC-2026-001']);
        $id = $this->model->insert($factureNumerotee);

        $this->assertIsInt($id);
        $this->assertFalse($this->model->insert($factureNumerotee));
        $this->assertArrayHasKey('numero', $this->model->errors());
    }

    public function testAcceptePlusieursBrouillonsSansNumero(): void
    {
        $brouillons = [
            $this->factureValide(['numero' => null]),
            $this->factureValide(['numero' => null]),
        ];
        $brouillonIds = [
            $this->model->insert($brouillons[0]),
            $this->model->insert($brouillons[1]),
        ];

        foreach ($brouillonIds as $brouillonId) {
            $this->assertIsInt($brouillonId);
            $this->seeInDatabase('factures', [
                'id' => $brouillonId,
                'numero' => null,
                'statut' => 'brouillon',
            ]);
        }
    }

    public function testSupprimerUneFactureSuprimeSesLignesEnCascade(): void
    {
        $id = $this->model->insert($this->factureValide());
        $this->assertIsInt($id);

        $produitId = $this->produitModel->insert([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '10.00',
            'taux_tva' => '20',
            'stock' => '5',
            'actif' => '1',
        ]);
        $this->assertIsInt($produitId);

        $ligneId = $this->factureLignes->insert([
            'facture_id' => $id,
            'produit_id' => $produitId,
            'designation' => 'Clavier mécanique',
            'quantite' => 1,
            'prix_unitaire_ht' => '10.00',
            'taux_tva' => '20',
            'total_ht' => '10.00',
        ]);
        $this->assertIsInt($ligneId);
        $this->seeInDatabase('facture_lignes', ['id' => $ligneId]);

        $this->model->delete($id);

        $this->dontSeeInDatabase('factures', ['id' => $id]);
        $this->dontSeeInDatabase('facture_lignes', ['id' => $ligneId]);
    }

    public function testFindRenvoieUneEntityFacture(): void
    {
        $id = $this->model->insert($this->factureValide());

        $facture = $this->model->find($id);

        $this->assertInstanceOf(\App\Entities\Facture::class, $facture);
        $this->assertSame('brouillon', $facture->statut);
    }
}
