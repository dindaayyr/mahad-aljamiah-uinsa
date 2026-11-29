<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration 10: Kuota Gabungan Gelombang I & II + Penyempurnaan Gedung
 *
 * Perubahan:
 * 1. Menambah kolom keterangan pada tabel gedung (opsional, deskripsi gedung).
 * 2. Memastikan status gedung tersedia (soft-disable).
 * 3. Menambah indeks pada pendaftaran untuk optimasi query kuota gabungan.
 * 4. Memastikan Gelombang II memiliki kuota yang sama dengan Gelombang I
 *    (kapasitas gabungan: Baru Putra 150, Baru Putri 150, Lama Putra 20, Lama Putri 20).
 */
class KuotaGabunganAndGedungFix extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom keterangan pada tabel gedung jika belum ada
        if ($this->db->tableExists('gedung') && ! $this->db->fieldExists('keterangan', 'gedung')) {
            $this->forge->addColumn('gedung', [
                'keterangan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'kode_gedung',
                ],
            ]);
        }

        // 2. Tambah kolom status_gedung jika belum ada
        if ($this->db->tableExists('gedung') && ! $this->db->fieldExists('status_gedung', 'gedung')) {
            $this->forge->addColumn('gedung', [
                'status_gedung' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'AKTIF',
                    'after'      => 'kapasitas_total',
                ],
            ]);
        }

        // 3. Tambah indeks pada pendaftaran untuk query kuota gabungan (mencakup semua kolom filter)
        if ($this->db->tableExists('pendaftaran')) {
            $indexes = $this->db->getIndexData('pendaftaran');
            $existingNames = [];
            foreach ($indexes as $idx) {
                $existingNames[] = $idx->name;
            }

            if (! in_array('idx_pend_kuota_gabungan', $existingNames, true)) {
                $this->db->query(
                    'CREATE INDEX idx_pend_kuota_gabungan ON '
                    . $this->db->escapeIdentifiers($this->db->prefixTable('pendaftaran'))
                    . ' (kategori_pendaftar, jenis_asrama, status_pendaftaran, is_simulasi, id_periode)'
                );
            }
        }

        // 4. Pastikan kuota Gelombang II sesuai kapasitas gabungan yang ditetapkan
        // Kapasitas: Baru Putra 150, Baru Putri 150, Lama Putra 20, Lama Putri 20
        if ($this->db->tableExists('kuota') && $this->db->tableExists('periode_pendaftaran')) {
            $periodeG2 = $this->db->table('periode_pendaftaran')
                ->where('tahun_ajaran', '2026/2027')
                ->where('gelombang_ke', 2)
                ->get()
                ->getRowArray();

            if ($periodeG2) {
                $idG2 = (int) $periodeG2['id_periode'];
                $mapping = [
                    ['BARU', 'PUTRA', 150],
                    ['BARU', 'PUTRI', 150],
                    ['LAMA', 'PUTRA', 20],
                    ['LAMA', 'PUTRI', 20],
                ];

                foreach ($mapping as [$kat, $asr, $jml]) {
                    $existing = $this->db->table('kuota')
                        ->where('id_periode', $idG2)
                        ->where('kategori_pendaftar', $kat)
                        ->where('jenis_asrama', $asr)
                        ->get()
                        ->getRowArray();

                    if ($existing) {
                        $this->db->table('kuota')
                            ->where('id_kuota', $existing['id_kuota'])
                            ->update(['jumlah_kuota' => $jml]);
                    } else {
                        $this->db->table('kuota')->insert([
                            'id_periode'         => $idG2,
                            'kategori_pendaftar' => $kat,
                            'jenis_asrama'       => $asr,
                            'jumlah_kuota'       => $jml,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        // Hapus kolom yang ditambahkan (hanya jika ada)
        if ($this->db->tableExists('gedung')) {
            if ($this->db->fieldExists('keterangan', 'gedung')) {
                $this->forge->dropColumn('gedung', 'keterangan');
            }
            if ($this->db->fieldExists('status_gedung', 'gedung')) {
                $this->forge->dropColumn('gedung', 'status_gedung');
            }
        }

        if ($this->db->tableExists('pendaftaran')) {
            $indexes = $this->db->getIndexData('pendaftaran');
            foreach ($indexes as $idx) {
                if ($idx->name === 'idx_pend_kuota_gabungan') {
                    $this->db->query(
                        'DROP INDEX idx_pend_kuota_gabungan ON '
                        . $this->db->escapeIdentifiers($this->db->prefixTable('pendaftaran'))
                    );
                    break;
                }
            }
        }
    }
}
