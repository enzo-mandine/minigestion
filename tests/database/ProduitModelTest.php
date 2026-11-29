<?php

namespace Tests\Database;

use App\Models\ProduitModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use CodeIgniter\I18n\Time;
use InvalidArgumentException;
use Override;

final class ProduitModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private ProduitModel $model;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->model = model(ProduitModel::class);
    }
    
    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
        Time::setTestNow();
    }

    private function produitValide(array $surcharge = []): array
    {
        return array_merge([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '49.90',
            'taux_tva' => '20',
            'stock' => '10',
            'actif' => '1',
        ], $surcharge);
    }

    public function testRetirerDuStockIdInexistantRenvoieFalse(): void
    {
        $this->assertFalse($this->model->retirerDuStock(999, 1));
    }

    public function testInsereUnProduitValide(): void
    {
        $id = $this->model->insert($this->produitValide());

        $this->assertIsInt($id);
        $this->seeInDatabase('produits', ['reference' => 'PRD-0001', 'nom' => 'Clavier']);
    }

    public function testRefuseUneReferenceEnDouble(): void
    {
        $this->model->insert($this->produitValide());

        $resultat = $this->model->insert($this->produitValide(['nom' => 'Autre']));

        $this->assertFalse($resultat);
        $this->assertArrayHasKey('reference', $this->model->errors());
    }

    public function testLaSupressionEstDouce(): void
    {
        $id = $this->model->insert($this->produitValide());

        $this->model->delete($id);

        $this->assertNull($this->model->find($id));
        $this->assertNotNull($this->model->withDeleted()->find($id));
    }

    public function testRetirerStockDiminueLeStock(): void
    {
        $id = $this->model->insert($this->produitValide(['stock' => '10']));

        $resultat = $this->model->retirerDuStock($id, 3);

        $this->assertTrue($resultat);
        $this->assertSame(7, $this->model->find($id)->stock);
    }

    public function testRetirerDuStockRefuseUnStockInsuffisant(): void
    {
        $id = $this->model->insert($this->produitValide(['stock' => '1']));

        $resultat = $this->model->retirerDuStock($id, 2);

        $this->assertFalse($resultat);
        $this->assertSame(1, $this->model->find($id)->stock);
    }

    #[DataProvider('quantitesInvalides')]
    public function testRetirerDuStockAvecUneQuantiteInvalideLeveUneException(int $quantite): void
    {
        $id = $this->model->insert($this->produitValide());

        $this->expectException(InvalidArgumentException::class);
        $this->model->retirerDuStock($id, $quantite);
    }

    public static function quantitesInvalides(): array
    {
        return ['zéro' => [0], 'négatif' => [-5]];
    }

    public function testRetirerDuStockPeutViderLeStock(): void
    {
        $id = $this->model->insert($this->produitValide(['stock' => '1']));
        $resultat = $this->model->retirerDuStock($id, 1);

        $this->assertTrue($resultat);
        $this->assertSame(0, $this->model->find($id)->stock);
    }

    public function testRetirerDuStockRefuseUnProduitSupprime(): void
    {
        $id = $this->model->insert($this->produitValide(['stock' => '10']));
        $this->model->delete($id);

        $this->assertFalse($this->model->retirerDuStock($id, 3));
    }

    public function testRetirerDuStockEnregistreLHeureExacte(): void
    {
        $id = $this->model->insert($this->produitValide(['stock' => '10']));
        Time::setTestNow('2026-11-29 15:30:00');

        $this->model->retirerDuStock($id, 3);

        $this->seeInDatabase('produits', ['id' => $id, 'updated_at' => '2026-11-29 15:30:00']);
    }
}
