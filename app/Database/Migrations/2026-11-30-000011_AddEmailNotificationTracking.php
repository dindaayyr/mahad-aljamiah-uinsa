<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmailNotificationTracking extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('notifikasi_email')) {
            return;
        }

        $columns = [];
        if (! $this->db->fieldExists('nomor_registrasi', 'notifikasi_email')) {
            $columns['nomor_registrasi'] = [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
                'after'      => 'id_pendaftaran',
            ];
        }
        if (! $this->db->fieldExists('kunci_idempotensi', 'notifikasi_email')) {
            $columns['kunci_idempotensi'] = [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'nomor_registrasi',
            ];
        }
        if (! $this->db->fieldExists('pesan_error', 'notifikasi_email')) {
            $columns['pesan_error'] = [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'status_kirim',
            ];
        }
        if ($columns !== []) {
            $this->forge->addColumn('notifikasi_email', $columns);
        }

        $indexNames = array_map(
            static fn ($index): string => $index->name,
            $this->db->getIndexData('notifikasi_email')
        );
        if (! in_array('uq_notifikasi_email_idempotensi', $indexNames, true)) {
            $this->db->query(
                'CREATE UNIQUE INDEX uq_notifikasi_email_idempotensi ON '
                . $this->db->escapeIdentifiers($this->db->prefixTable('notifikasi_email'))
                . ' (kunci_idempotensi)'
            );
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('notifikasi_email')) {
            return;
        }

        foreach ($this->db->getIndexData('notifikasi_email') as $index) {
            if ($index->name === 'uq_notifikasi_email_idempotensi') {
                $this->db->query(
                    'DROP INDEX uq_notifikasi_email_idempotensi ON '
                    . $this->db->escapeIdentifiers($this->db->prefixTable('notifikasi_email'))
                );
                break;
            }
        }

        $columns = [];
        foreach (['nomor_registrasi', 'kunci_idempotensi', 'pesan_error'] as $column) {
            if ($this->db->fieldExists($column, 'notifikasi_email')) {
                $columns[] = $column;
            }
        }
        if ($columns !== []) {
            $this->forge->dropColumn('notifikasi_email', $columns);
        }
    }
}
