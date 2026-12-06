<?php

namespace Tests\Database;

use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use App\Services\CalculTotaux;
use App\Services\Facturation;
use CodeIgniter\I18n\Time;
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
    private FactureLigneModel $factureLigneModel;
    private ProduitModel $produitModel;
    private Facturation $facturation;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->clientModel = model(ClientModel::class);
        $this->factureModel = model(FactureModel::class);
        $this->factureLigneModel = model(FactureLigneModel::class);
        $this->produitModel = model(ProduitModel::class);
        $this->facturation = new Facturation(
            $this->clientModel,
            $this->factureModel,
            $this->factureLigneModel,
            $this->produitModel,
        );
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();
        Time::setTestNow();
    }

    private static function clientValide(): array
    {
        return [
            'nom' => 'Michel',
            'email' => 'test@test.fr',
        ];
    }

    private static function produitValide(array $surcharge = []): array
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

    private function emettreFactureAvecLigne(int $clientId, int $produitId, int $quantite = 1): int
    {
        $factureId = $this->facturation->creer($clientId);
        $this->facturation->ajouterLigne($factureId, $produitId, $quantite);
        $this->facturation->emettre($factureId);

        return $factureId;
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
            'total_ht' => '0.00',
            'total_tva' => '0.00',
            'total_ttc' => '0.00',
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
            'total_ht' => '0.00',
            'total_tva' => '0.00',
            'total_ttc' => '0.00',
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
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);
        $produitId = $this->produitModel->insert(self::produitValide());
        $ligneId = $this->facturation->ajouterLigne($factureId, $produitId, 5);
        $this->factureModel->update($factureId, ['statut' => 'emise']);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage(
            "La facture $factureId ne peut pas être modifiée car elle n'est pas au statut « brouillon »."
        );

        $this->facturation->retirerLigne($ligneId);
    }

    public function testEmmetreRefuseUneFactureSansLigne(): void
    {
        $clientId = $this->clientModel->insert($this->clientValide());
        $factureId = $this->facturation->creer($clientId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage("Impossible d'émettre une facture sans ligne.");

        $this->facturation->emettre($factureId);
    }

    public function testEmettreRefuseUneFactureQuiNestPasUnBrouillon(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);
        $this->factureModel->update($factureId, ['statut' => 'payee']);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('son statut actuel (payee) n\'est pas « brouillon »');

        $this->facturation->emettre($factureId);
    }

    public function testStockInsuffisantAnnuleTouteLEmissionEtNommeLeProduit(): void
    {
        Time::setTestNow('2026-06-15 12:00:00');
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitAId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'stock' => '5',
        ]));
        $produitBId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0002',
            'nom' => 'Souris',
            'stock' => '1',
        ]));
        $factureId = $this->facturation->creer($clientId);
        $this->facturation->ajouterLigne($factureId, $produitAId, 2);
        $this->facturation->ajouterLigne($factureId, $produitBId, 2);

        try {
            $this->facturation->emettre($factureId);
            $this->fail('Une exception aurait dû être levée pour le stock insuffisant.');
        } catch (FacturationException $exception) {
            $this->assertStringContainsString('Souris', $exception->getMessage());
        }

        $this->seeInDatabase('produits', ['id' => $produitAId, 'stock' => '5']);
        $this->seeInDatabase('produits', ['id' => $produitBId, 'stock' => '1']);
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'numero' => null,
            'date_emission' => null,
            'statut' => 'brouillon',
            'total_ht' => '0.00',
            'total_tva' => '0.00',
            'total_ttc' => '0.00',
        ]);
    }

    public function testEmmetreDecrementeLeStockDeChaqueLigne(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);
        $produitAId = $this->produitModel->insert(self::produitValide());
        $produitBId = $this->produitModel->insert(
            self::produitValide([
            'reference' => 'PRD-0002',
            'nom' => 'Souris',
            ])
        );
        $this->facturation->ajouterLigne($factureId, $produitAId, 10);
        $this->facturation->ajouterLigne($factureId, $produitBId, 10);

        $this->facturation->emettre($factureId);

        $this->seeInDatabase('produits', ['id' => $produitAId, 'stock' => '0']);
        $this->seeInDatabase('produits', ['id' => $produitBId, 'stock' => '0']);
    }

    public function testEmmetreCalculeLesTotauxAvecLeServiceCalculTotaux(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);
        $produitAId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0001',
            'nom' => 'Produit A',
            'prix_ht' => '10.00',
            'taux_tva' => '5.5',
        ]));
        $produitBId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0002',
            'nom' => 'Produit B',
            'prix_ht' => '20.00',
            'taux_tva' => '20',
        ]));
        $this->facturation->ajouterLigne($factureId, $produitAId, 2);
        $this->facturation->ajouterLigne($factureId, $produitBId, 1);
        $totauxAttendus = (new CalculTotaux())->calculer([
            ['quantite' => 2, 'prix_unitaire_ht' => '10.00', 'taux_tva' => '5.5'],
            ['quantite' => 1, 'prix_unitaire_ht' => '20.00', 'taux_tva' => '20'],
        ]);

        $this->facturation->emettre($factureId);

        $facture = $this->factureModel->find($factureId);
        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'total_ht' => number_format($totauxAttendus['total_ht'], 2, '.', ''),
            'total_tva' => number_format($totauxAttendus['total_tva'], 2, '.', ''),
            'total_ttc' => number_format($totauxAttendus['total_ttc'], 2, '.', ''),
        ]);
        $this->assertSame($totauxAttendus, [
            'total_ht' => $facture->total_ht,
            'total_tva' => $facture->total_tva,
            'total_ttc' => $facture->total_ttc,
        ]);
    }

    public function testEmmetreNumeroteLesFacturesParAnnee(): void
    {
        Time::setTestNow('2026-12-31 23:59:00');
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());

        $emettreFacture = function () use ($clientId, $produitId): string {
            $factureId = $this->facturation->creer($clientId);
            $this->facturation->ajouterLigne($factureId, $produitId, 1);
            $this->facturation->emettre($factureId);

            $this->seeInDatabase('factures', [
                'id' => $factureId,
                'date_emission' => Time::now()->format('Y-m-d'),
                'statut' => 'emise',
            ]);

            return $this->factureModel->find($factureId)->numero;
        };

        $this->assertSame('FAC-2026-0001', $emettreFacture());
        $this->assertSame('FAC-2026-0002', $emettreFacture());

        Time::setTestNow('2027-01-01 00:01:00');

        $this->assertSame('FAC-2027-0001', $emettreFacture());
    }

    public function testProchainNumeroFactureUtiliseLeDernierNumeroDeLAnnee(): void
    {
        Time::setTestNow('2026-06-15 12:00:00');
        $clientId = $this->clientModel->insert(self::clientValide());
        $this->factureModel->insert([
            'client_id' => $clientId,
            'numero' => 'FAC-2026-0002',
        ]);
        $this->factureModel->insert([
            'client_id' => $clientId,
            'numero' => 'FAC-2026-0012',
        ]);
        $this->factureModel->insert([
            'client_id' => $clientId,
            'numero' => 'FAC-2025-0099',
        ]);

        $methode = new \ReflectionMethod(Facturation::class, 'prochainNumeroFacture');

        $this->assertSame('FAC-2026-0013', $methode->invoke($this->facturation));
    }

    public function testPayerPasseUneFactureEmiseAuStatutPayee(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());
        $factureId = $this->emettreFactureAvecLigne($clientId, $produitId);

        $this->facturation->payer($factureId);

        $this->seeInDatabase('factures', ['id' => $factureId, 'statut' => 'payee']);
    }

    public function testPayerRefuseUneFactureQuiNestPasEmise(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('n\'est pas « emise »');

        $this->facturation->payer($factureId);
    }

    public function testAnnulerRendLeStockEtPasseLaFactureAuStatutAnnulee(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());
        $factureId = $this->emettreFactureAvecLigne($clientId, $produitId, 3);

        $this->facturation->annuler($factureId);

        $this->seeInDatabase('produits', ['id' => $produitId, 'stock' => '10']);
        $this->seeInDatabase('factures', ['id' => $factureId, 'statut' => 'annulee']);
    }

    public function testAnnulationRestaureLeStockDansUneTransaction(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitAId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
        ]));
        $produitBId = $this->produitModel->insert(self::produitValide([
            'reference' => 'PRD-0002',
            'nom' => 'Souris supprimée',
        ]));
        $factureId = $this->facturation->creer($clientId);
        $this->facturation->ajouterLigne($factureId, $produitAId, 2);
        $this->facturation->ajouterLigne($factureId, $produitBId, 2);
        $this->facturation->emettre($factureId);
        $this->produitModel->delete($produitBId);

        try {
            $this->facturation->annuler($factureId);
            $this->fail('Une exception aurait dû être levée pour le produit supprimé.');
        } catch (FacturationException $exception) {
            $this->assertStringContainsString('Souris supprimée', $exception->getMessage());
        }

        $this->assertSame(8, $this->produitModel->find($produitAId)->stock);
        $this->seeInDatabase('produits', [
            'id' => $produitBId,
            'stock' => '8',
            'deleted_at !=' => null,
        ]);
        $this->seeInDatabase('factures', ['id' => $factureId, 'statut' => 'emise']);
    }

    public function testAnnulerRefuseUneFactureQuiNestPasEmise(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $factureId = $this->facturation->creer($clientId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('n\'est pas « emise »');

        $this->facturation->annuler($factureId);
    }

    public function testUneFacturePayeeNePeutPasEtreAnnulee(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());
        $factureId = $this->emettreFactureAvecLigne($clientId, $produitId);
        $this->facturation->payer($factureId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('son statut actuel (payee)');

        $this->facturation->annuler($factureId);
    }

    public function testSupprimerUnBrouillonSupprimeSesLignesSansConsommerDeNumero(): void
    {
        Time::setTestNow('2026-06-15 12:00:00');
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());
        $factureSupprimeeId = $this->facturation->creer($clientId);
        $ligneId = $this->facturation->ajouterLigne($factureSupprimeeId, $produitId, 1);

        $this->facturation->supprimer($factureSupprimeeId);

        $this->dontSeeInDatabase('factures', ['id' => $factureSupprimeeId]);
        $this->dontSeeInDatabase('facture_lignes', ['id' => $ligneId]);

        $factureId = $this->emettreFactureAvecLigne($clientId, $produitId);

        $this->seeInDatabase('factures', [
            'id' => $factureId,
            'numero' => 'FAC-2026-0001',
        ]);
    }

    public function testSupprimerRefuseUneFactureEmise(): void
    {
        $clientId = $this->clientModel->insert(self::clientValide());
        $produitId = $this->produitModel->insert(self::produitValide());
        $factureId = $this->emettreFactureAvecLigne($clientId, $produitId);

        $this->expectException(FacturationException::class);
        $this->expectExceptionMessage('n\'est pas « brouillon »');

        $this->facturation->supprimer($factureId);
    }
}
