<?php

namespace Tests\Database;

use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use App\Services\Facturation;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;

final class FacturationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private ClientModel $clientModel;
    private FactureModel $factureModel;
    private ProduitModel $produitModel;
    private Facturation $facturation;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->clientModel = model(ClientModel::class);
        $this->factureModel = model(FactureModel::class);
        $this->produitModel = model(ProduitModel::class);
        $this->facturation = new Facturation();
    }

    public function testCreerUneFactureBrouillonEtRetourneSonId(): void
    {
        $clientId = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ]);

        $factureId = $this->facturation->creer($clientId);

        $this->assertIsInt($factureId);
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'client_id' => $clientId,
            'statut' => 'brouillon',
        ]);
    }

    public function testRefuseUnClientInexistant(): void
    {
        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage("Le client 999 n'existe pas ou a été supprimé.");

        $this->facturation->creer(999);
    }

    public function testRefuseUnClientSupprime(): void
    {
        $clientId = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ]);
        $this->clientModel->delete($clientId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage("Le client $clientId n'existe pas ou a été supprimé.");

        $this->facturation->creer($clientId);
    }

    public function testAjouterLigneCopieNomPrixEtTauxDuProduit(): void
    {
        $clientId = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ]);

        $factureId = $this->facturation->creer($clientId);

        $produitData = [
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '49.90',
            'taux_tva' => '20',
            'stock' => '10',
            'actif' => '1',
        ];
        $produitId = $this->produitModel->insert($produitData);
        $ligneId = $this->facturation->ajouterLigne($factureId, $produitId, 5);

        $this->assertIsInt($ligneId);
        $this->seeInDatabase('facture_lignes', [
            'id' => $ligneId,
            'designation' => $produitData['nom'],
            'prix_unitaire_ht' => $produitData['prix_ht'],
            'taux_tva' => '20.00',
        ]);
    }

    public static function produitsNonFacturables(): array
    {
        return [
            'inexistant' => ['inexistant'],
            'inactif' => ['inactif'],
            'supprime' => ['supprime'],
        ];
    }

    #[DataProvider('produitsNonFacturables')]
    public function testAjouterLigneRefuseUnProduitInexistantInactifOuSupprime(string $etat): void
    {
        $clientId = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ]);
        $factureId = $this->facturation->creer($clientId);
        $produitId = 999;

        if ($etat !== 'inexistant') {
            $produitId = $this->produitModel->insert([
                'reference' => 'PRD-0001',
                'nom' => 'Clavier',
                'prix_ht' => '49.90',
                'taux_tva' => '20',
                'stock' => '10',
                'actif' => $etat === 'inactif' ? '0' : '1',
            ]);

            if ($etat === 'supprime') {
                $this->produitModel->delete($produitId);
            }
        }

        $message = $etat === 'inactif'
            ? "Le produit $produitId est inactif."
            : "Le produit $produitId n'existe pas ou a été supprimé.";
        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage($message);

        $this->facturation->ajouterLigne($factureId, $produitId, 1);
    }
}
