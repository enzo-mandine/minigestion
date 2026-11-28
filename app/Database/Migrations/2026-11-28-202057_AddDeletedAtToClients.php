<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeletedAtToClients extends Migration
{
    public function up()
    {
        $this->forge->addColumn('clients', [
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('clients', 'deleted_at');
    }
}
