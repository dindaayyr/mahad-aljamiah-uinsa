<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCheckinPasfotoVerification extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('dok_pasfoto', 'checkin')) {
            $this->forge->addColumn('checkin', [
                'dok_pasfoto' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'dok_bukti_pembayaran',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('dok_pasfoto', 'checkin')) {
            $this->forge->dropColumn('checkin', 'dok_pasfoto');
        }
    }
}
