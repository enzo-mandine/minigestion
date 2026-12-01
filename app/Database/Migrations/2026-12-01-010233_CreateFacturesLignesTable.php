<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFacturesLignesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'facture_id' => [
                'type'     => 'INT',
                'unsigned' => true
            ],
            'produit_id' => [
                'type'     => 'INT',
                'unsigned' => true
            ],
            'designation' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'quantite' => [
                'type' => 'INT',
                'unsigned' => true,
            ],
            'prix_unitaire_ht' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
            ],
            'taux_tva' => [
                'type'       => 'DECIMAL',
                'constraint' => '4,2',
            ],
            'total_ht' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('facture_id', 'factures', 'id', '', 'CASCADE');
        $this->forge->addForeignKey('produit_id', 'produits', 'id', '', 'RESTRICT');
        $this->forge->createTable('facture_lignes');
    }

    public function down()
    {
        $this->forge->dropTable('facture_lignes');
    }
}
