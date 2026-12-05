<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kolom log_callback_gateway.provider_event_id masih VARCHAR(36) (sisa era Doku),
 * padahal kode Midtrans menyimpan hash SHA-256 sepanjang 64 karakter. Hash
 * terpotong, pencarian callback duplikat tidak pernah cocok, dan callback yang
 * dikirim ulang oleh Midtrans berakhir HTTP 500 (Duplicate entry).
 * Aman dijalankan berulang.
 */
class WidenCallbackEventId extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('log_callback_gateway') && $this->db->fieldExists('provider_event_id', 'log_callback_gateway')) {
            // Baris lama yang terpotong tidak lagi bisa dicocokkan; kosongkan agar tidak menghalangi indeks unik.
            $this->db->query('UPDATE `log_callback_gateway` SET `provider_event_id` = NULL WHERE CHAR_LENGTH(`provider_event_id`) < 64');
            $this->db->query('ALTER TABLE `log_callback_gateway` MODIFY `provider_event_id` VARCHAR(100) NULL');
        }
    }

    public function down(): void
    {
        // Sengaja tidak mengecilkan kolom kembali: itu akan memunculkan bug yang sama.
    }
}
