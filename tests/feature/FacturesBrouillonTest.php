<?php

namespace Test\Feature;

use App\Models\ClientModel;
use App\Models\FactureLigneModel;
use App\Models\FactureModel;
use App\Models\ProduitModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class FacturesBrouillonTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private function connecte(): self
    {
        return $this->withSession([
            'user' => [
                'id' => 1,
                'nom' => 'Test',
                'email' => 'test@test.fr',
            ],
        ]);
    }

    private function creerClient(): int
    {
        return model(ClientModel::class)->insert([
            'nom' => 'Martin',
            'prenom' => 'Alice',
            'email' => 'alice@test.fr',
        ]);
    }

    private function creerBrouillon(): int
    {
        return model(FactureModel::class)->insert([
            'client_id' => $this->creerClient(),
        ]);
    }

    private function csrf(string $path): array
    {
        $response = $this->connecte()->get($path);
        $this->assertSame(
            1,
            preg_match('/name="([^"]+)" value="([^"]+)"/', $response->getBody(), $matches),
        );

        return [$matches[1] => $matches[2]];
    }

    public function testBrouillonPermetAjouterEtRetirerUneLigneEtAfficheLesTotaux(): void
    {
        $factureId = $this->creerBrouillon();
        $produitId = model(ProduitModel::class)->insert([
            'reference' => 'PRD-0001',
            'nom' => 'Clavier',
            'prix_ht' => '49.90',
            'taux_tva' => '20',
            'stock' => '10',
            'actif' => '1',
        ]);

        $page = $this->connecte()->get("factures/$factureId");
        $page->assertOK();
        $page->assertSee('Émettre');
        $page->assertSee('Supprimer');
        $page->assertSee('Ajouter une ligne');

        $ajout = $this->connecte()->post(
            "factures/$factureId/lignes",
            array_merge($this->csrf("factures/$factureId"), [
                'produit_id' => $produitId,
                'quantite' => 2,
            ]),
        );
        $ajout->assertRedirectTo("factures/$factureId");

        $ligne = model(FactureLigneModel::class)->where('facture_id', $factureId)->first();
        $page = $this->connecte()->get("factures/$factureId");
        $page->assertSee('Clavier');
        $page->assertSee('99,80');
        $page->assertSee('19,96');
        $page->assertSee('119,76');
        $page->assertSee("factures/$factureId/lignes/{$ligne->id}/delete");

        $retrait = $this->connecte()->post(
            "factures/$factureId/lignes/{$ligne->id}/delete",
            $this->csrf("factures/$factureId"),
        );
        $retrait->assertRedirectTo("factures/$factureId");

        $this->assertSame(0, model(FactureLigneModel::class)->where('facture_id', $factureId)->countAllResults());
        $this->connecte()->get("factures/$factureId")->assertSee('Aucune ligne ajoutée.');
    }

    public function testSuppressionDuBrouillonRedirigeVersLaListe(): void
    {
        $factureId = $this->creerBrouillon();

        $result = $this->connecte()->post(
            "factures/$factureId/delete",
            $this->csrf("factures/$factureId"),
        );

        $result->assertRedirectTo('factures');
        $this->dontSeeInDatabase('factures', ['id' => $factureId]);
    }
}
