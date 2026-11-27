<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RestorePendaftaranColumns extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('mahasantri') && ! $this->db->fieldExists('pernah_mukim', 'mahasantri')) {
            $this->forge->addColumn('mahasantri', [
                'pernah_mukim' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'semester',
                ],
            ]);
        }

        if ($this->db->tableExists('virtual_account') && ! $this->db->fieldExists('referensi_gateway', 'virtual_account')) {
            $this->forge->addColumn('virtual_account', [
                'referensi_gateway' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'status_va',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('virtual_account') && $this->db->fieldExists('referensi_gateway', 'virtual_account')) {
            $this->forge->dropColumn('virtual_account', 'referensi_gateway');
        }

        if ($this->db->tableExists('mahasantri') && $this->db->fieldExists('pernah_mukim', 'mahasantri')) {
            $this->forge->dropColumn('mahasantri', 'pernah_mukim');
        }
    }
}
