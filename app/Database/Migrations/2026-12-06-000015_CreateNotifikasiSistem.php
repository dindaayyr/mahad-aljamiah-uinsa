<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Notifikasi dalam aplikasi selain pengingat pelunasan:
 * pembayaran diterima, lunas, dan pembatalan otomatis.
 * Unik per (pendaftaran, jenis, kunci) agar tidak terkirim ganda.
 */
class CreateNotifikasiSistem extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('notifikasi_sistem')) {
            return;
        }

        $attributes = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        $this->forge->addField([
            'id_notifikasi'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'kunci'          => ['type' => 'VARCHAR', 'constraint' => 64],
            'judul'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'pesan'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'level'          => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'info'],
            'sudah_dibaca'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'waktu_dibuat'   => ['type' => 'DATETIME'],
            'waktu_dibaca'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_notifikasi', true);
        $this->forge->addKey(['id_pengguna', 'sudah_dibaca']);
        $this->forge->addUniqueKey(['id_pendaftaran', 'jenis', 'kunci']);
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifikasi_sistem', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('notifikasi_sistem', true);
    }
}
