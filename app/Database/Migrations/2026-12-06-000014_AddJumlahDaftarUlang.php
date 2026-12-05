<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyimpan berapa kali pendaftaran dihidupkan kembali lewat "Daftar Ulang"
 * (hanya untuk pembatalan otomatis 24 jam). Aman dijalankan berulang.
 */
class AddJumlahDaftarUlang extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('jumlah_daftar_ulang', 'pendaftaran')) {
            $this->db->query('ALTER TABLE `pendaftaran` ADD `jumlah_daftar_ulang` TINYINT UNSIGNED NOT NULL DEFAULT 0');
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('jumlah_daftar_ulang', 'pendaftaran')) {
            $this->db->query('ALTER TABLE `pendaftaran` DROP COLUMN `jumlah_daftar_ulang`');
        }
    }
}
