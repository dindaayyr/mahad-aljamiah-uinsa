<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class NormalizeAuditTrailColumns extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('audit_trail')) {
            return;
        }

        if (! $this->db->fieldExists('id_rekaman', 'audit_trail')) {
            $this->forge->addColumn('audit_trail', [
                'id_rekaman' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'null'       => true,
                ],
            ]);
        }

        if (! $this->db->fieldExists('alamat_ip', 'audit_trail')) {
            $this->forge->addColumn('audit_trail', [
                'alamat_ip' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 45,
                    'null'       => true,
                ],
            ]);
        }

        if ($this->db->fieldExists('id_record', 'audit_trail')) {
            $this->db->table('audit_trail')
                ->set('id_rekaman', 'id_record', false)
                ->where('id_rekaman', null)
                ->where('id_record >', 0)
                ->update();
        }

        if ($this->db->fieldExists('objek', 'audit_trail')) {
            $this->forge->modifyColumn('audit_trail', [
                'objek' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (
            ! $this->db->tableExists('audit_trail')
            || ! $this->db->fieldExists('id_record', 'audit_trail')
            || ! $this->db->fieldExists('objek', 'audit_trail')
        ) {
            return;
        }

        if ($this->db->fieldExists('id_rekaman', 'audit_trail')) {
            $this->db->table('audit_trail')
                ->set('id_record', 'id_rekaman', false)
                ->where('id_rekaman >', 0)
                ->update();
        }

        if ($this->db->fieldExists('nama_tabel', 'audit_trail')) {
            $this->db->table('audit_trail')
                ->set('objek', 'nama_tabel', false)
                ->where('objek', null)
                ->update();
        }

        $this->forge->modifyColumn('audit_trail', [
            'objek' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
        ]);

        if ($this->db->fieldExists('alamat_ip', 'audit_trail')) {
            $this->forge->dropColumn('audit_trail', 'alamat_ip');
        }
        if ($this->db->fieldExists('id_rekaman', 'audit_trail')) {
            $this->forge->dropColumn('audit_trail', 'id_rekaman');
        }
    }
}
