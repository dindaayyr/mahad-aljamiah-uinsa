<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RestoreVirtualAccountErrorColumn extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('virtual_account') && ! $this->db->fieldExists('pesan_error', 'virtual_account')) {
            $this->forge->addColumn('virtual_account', [
                'pesan_error' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'waktu_terbit',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('virtual_account') && $this->db->fieldExists('pesan_error', 'virtual_account')) {
            $this->forge->dropColumn('virtual_account', 'pesan_error');
        }
    }
}
