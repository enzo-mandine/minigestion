<?php

namespace Tests\Database;

use App\Exceptions\FacturationException;
use App\Models\ClientModel;
use App\Models\FactureModel;
use App\Services\Facturation;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Override;

final class FacturationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $refresh = true;
    protected $namespace = 'App';

    private ClientModel $clientModel;
    private FactureModel $factureModel;
    private Facturation $facturation;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        $this->clientModel = model(ClientModel::class);
        $this->factureModel = model(FactureModel::class);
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

        $this->facturation->creer($clientId);
    }
}
