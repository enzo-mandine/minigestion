<?php

namespace Test\Feature;

use App\Models\ClientModel;
use App\Models\FactureModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class FacturesListeTest extends CIUnitTestCase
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

    private function creerFacture(string $numero, string $statut, string $email, array $champs = []): int
    {
        $clientId = model(ClientModel::class)->insert([
            'nom' => 'Martin',
            'prenom' => 'Alice',
            'email' => $email,
        ]);

        return model(FactureModel::class)->insert(array_merge([
            'numero' => $numero,
            'client_id' => $clientId,
            'statut' => $statut,
        ], $champs));
    }

    public function testLaListeAfficheLesInformationsEssentiellesDeLaFacture(): void
    {
        $this->creerFacture('FAC-2026-0001', 'emise', 'alice@test.fr', [
            'date_emission' => '2026-12-06',
            'total_ttc' => '120.00',
        ]);

        $result = $this->connecte()->get('factures');

        $result->assertOK();
        $result->assertSee('FAC-2026-0001');
        $result->assertSee('Alice MARTIN');
        $result->assertSee('06/12/2026');
        $result->assertSee('120,00');
        $result->assertSee('Émise');
    }

    public function testLaRechercheEtLeFiltreParStatutSeCombinent(): void
    {
        $this->creerFacture('FAC-2026-0001', 'emise', 'alice@test.fr');
        $this->creerFacture('FAC-2026-0002', 'payee', 'bob@test.fr');

        $result = $this->connecte()->get('factures?q=0002&statut=payee');

        $result->assertOK();
        $result->assertSee('FAC-2026-0002');
        $result->assertDontSee('FAC-2026-0001');
    }
}
