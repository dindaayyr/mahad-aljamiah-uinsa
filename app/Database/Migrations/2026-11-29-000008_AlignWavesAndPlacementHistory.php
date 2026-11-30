<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AlignWavesAndPlacementHistory extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('pendaftaran') && ! $this->db->fieldExists('is_simulasi', 'pendaftaran')) {
            $this->forge->addColumn('pendaftaran', [
                'is_simulasi' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'status_pendaftaran',
                ],
            ]);
        }

        if ($this->db->tableExists('penempatan_kamar')) {
            if (! $this->db->fieldExists('status_penempatan', 'penempatan_kamar')) {
                $this->forge->addColumn('penempatan_kamar', [
                    'status_penempatan' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 20,
                        'default'    => 'AKTIF',
                        'after'      => 'tgl_keluar',
                    ],
                ]);
            }

            $indexes = $this->db->getIndexData('penempatan_kamar');
            $hasLookupIndex = false;
            foreach ($indexes as $index) {
                if ($index->type === 'INDEX' && $index->fields === ['id_pendaftaran']) {
                    $hasLookupIndex = true;
                }
            }
            if (! $hasLookupIndex) {
                $this->db->query(
                    'CREATE INDEX ' . $this->db->escapeIdentifiers('idx_penempatan_pendaftaran')
                    . ' ON ' . $this->db->escapeIdentifiers($this->db->prefixTable('penempatan_kamar'))
                    . ' (' . $this->db->escapeIdentifiers('id_pendaftaran') . ')'
                );
            }

            $indexes = $this->db->getIndexData('penempatan_kamar');
            foreach ($indexes as $index) {
                if ($index->type === 'UNIQUE' && $index->fields === ['id_pendaftaran']) {
                    $this->forge->dropKey('penempatan_kamar', $index->name);
                }
            }
        }

        if (! $this->db->tableExists('periode_pendaftaran')) {
            return;
        }

        $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 1)
            ->update([
                'nama_periode'          => 'Gelombang I',
                'tgl_buka'              => '2026-08-16',
                'tgl_tutup'             => '2026-09-15',
                'tgl_buka_pembayaran'   => '2026-08-16',
                'tgl_tutup_pembayaran'  => '2026-09-15',
                'tgl_tenggat_pelunasan' => '2026-09-12',
                'status_periode'        => 'DITUTUP',
            ]);

        $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 2)
            ->update([
                'nama_periode'          => 'Gelombang II',
                'tgl_buka'              => '2026-11-30',
                'tgl_tutup'             => '2026-12-08',
                'tgl_buka_pembayaran'   => '2026-11-30',
                'tgl_tutup_pembayaran'  => '2026-12-08',
                'tgl_tenggat_pelunasan' => '2026-12-05',
                'status_periode'        => 'DIBUKA',
            ]);
    }

    public function down(): void
    {
        throw new RuntimeException('This migration changes admission history and cannot be safely rolled back.');
    }
}
