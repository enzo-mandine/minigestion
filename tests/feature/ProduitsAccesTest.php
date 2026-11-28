<?php

namespace Test\Feature;


use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class ProduitsAccesTest extends CIUnitTestCase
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
            ]
        ]);
    }

    public function testUnVisiteurEstRedirigeVersLeLogin(): void
    {
        $this->get('produits')->assertRedirectTo('login');
    }

    public function testUnUtilisateurConnecteVoitLaListe(): void
    {
        $result = $this->connecte()->get('produits');

        $result->assertOK();
        $result->assertSee('Nouveau produit');
    }

    public function testUnProduitInexistantDonneUne404(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->connecte()->get('produits/999/show');
    }
}
