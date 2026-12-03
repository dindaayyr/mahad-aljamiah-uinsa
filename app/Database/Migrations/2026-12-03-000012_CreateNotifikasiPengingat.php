<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notifikasi dalam aplikasi (bukan email) untuk pengingat pelunasan H-7, H-3, H-1, H-0.
 * Satu baris per pendaftaran per tahap; kolom unik mencegah pengingat ganda.
 */
class CreateNotifikasiPengingat extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('notifikasi_pengingat')) {
            return;
        }

        $attributes = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        $this->forge->addField([
            'id_notifikasi'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'PENGINGAT_PELUNASAN'],
            // Jumlah hari sebelum tenggat pelunasan: 7, 3, 1, atau 0 (hari H).
            'tahap'          => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true],
            'tgl_tenggat'    => ['type' => 'DATE'],
            'tgl_pengingat'  => ['type' => 'DATE'],
            'sudah_dibaca'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'waktu_dibuat'   => ['type' => 'DATETIME'],
            'waktu_dibaca'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_notifikasi', true);
        $this->forge->addKey(['id_pengguna', 'sudah_dibaca'], false, false, 'idx_pengingat_pengguna_dibaca');
        $this->forge->addUniqueKey(['id_pendaftaran', 'jenis', 'tahap'], 'uq_pengingat_pendaftaran_tahap');
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifikasi_pengingat', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('notifikasi_pengingat', true);
    }
}
