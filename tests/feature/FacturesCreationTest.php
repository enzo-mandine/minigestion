<?php

namespace Test\Feature;

use App\Models\ClientModel;
use App\Models\FactureModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class FacturesCreationTest extends CIUnitTestCase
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

    public function testFormulaireDeCreationProposeLesClients(): void
    {
        $this->creerClient();

        $result = $this->connecte()->get('factures/new');

        $result->assertOK();
        $result->assertSee('Choisir un client');
        $result->assertSee('Alice MARTIN');
    }

    public function testCreationRedirigeVersLeBrouillon(): void
    {
        $clientId = $this->creerClient();
        $formulaire = $this->connecte()->get('factures/new');
        preg_match('/name="([^"]+)" value="([^"]+)"/', $formulaire->getBody(), $csrf);

        $result = $this->connecte()->post('factures', [
            'client_id' => $clientId,
            $csrf[1] => $csrf[2],
        ]);

        $facture = model(FactureModel::class)->first();
        $this->assertSame('brouillon', $facture->statut);
        $this->assertNull($facture->numero);
        $result->assertRedirectTo("factures/{$facture->id}");

        $brouillon = $this->connecte()->get("factures/{$facture->id}");

        $brouillon->assertOK();
        $brouillon->assertSee('Brouillon');
        $brouillon->assertSee('Alice MARTIN');
    }
}
