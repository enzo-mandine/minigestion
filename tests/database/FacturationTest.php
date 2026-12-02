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
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'total_ht' => '249.50',
            'total_tva' => '49.90',
            'total_ttc' => '299.40',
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

    public static function produitsQuantiteInsufisante(): array
    {
        return [
            '0' => [0],
            '-1' => [-1],
        ];
    }

    #[DataProvider('produitsQuantiteInsufisante')]
    public function testAjouterUnProduitAvecQuantiteInsufisante(int $quantite): void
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
        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage("La quantité ($quantite) est infèrieure ou égale à 0.");

        $this->facturation->ajouterLigne($factureId, $produitId, $quantite);
    }

    public function testAjouterLigneAugmenteLaQuantiteeSiProduitExistant(): void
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
        $this->assertTrue($this->produitModel->update($produitId, [
            'prix_ht' => '59.90',
            'taux_tva' => '10',
        ]));

        $ligneMajId = $this->facturation->ajouterLigne($factureId, $produitId, 5);
        $this->assertSame($ligneId, $ligneMajId);
        $this->seeInDatabase('facture_lignes', [
            'id' => $ligneId,
            'quantite' => 10,
            'prix_unitaire_ht' => '49.90',
            'taux_tva' => '20.00',
            'total_ht' => '499.00',
        ]);
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'total_ht' => '499.00',
            'total_tva' => '99.80',
            'total_ttc' => '598.80',
        ]);
    }

    public function testRetirerLigne(): void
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

        $this->facturation->retirerLigne($ligneId);
        $this->dontSeeInDatabase('facture_lignes', [
            'id' => $ligneId,
        ]);
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'total_ht' => '0.00',
            'total_tva' => '0.00',
            'total_ttc' => '0.00',
        ]);
    }

    public function testRetirerLigneRefuseSiLaFactureNestPasUnBrouillon(): void
    {
        $clientId = $this->clientModel->insert([
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ]);
        $factureId = $this->facturation->creer($clientId);
        $produitId = $this->produitModel->insert([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '49.90',
            'taux_tva' => '20',
            'stock' => '10',
            'actif' => '1',
        ]);
        $ligneId = $this->facturation->ajouterLigne($factureId, $produitId, 5);
        $this->factureModel->update($factureId, ['statut' => 'emise']);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage(
            "La facture $factureId ne peut pas être modifiée car elle n'est pas au statut « brouillon »."
        );

        $this->facturation->retirerLigne($ligneId);
    }
}
