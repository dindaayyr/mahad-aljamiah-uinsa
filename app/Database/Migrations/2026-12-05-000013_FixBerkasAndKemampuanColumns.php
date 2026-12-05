<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menyamakan kolom database dengan nilai yang benar-benar dikirim kode:
 *  - berkas_pendaftaran.jenis_berkas: enum('PASFOTO_3X4','BUKTI_UKT') -> VARCHAR(30)
 *    (kode menulis BUKTI_UKT_UINSA, yang ditolak oleh enum lama).
 *  - kemampuan_mahasantri.baca_alquran: enum('SANGAT_BAIK',...) -> VARCHAR(20)
 *    (formulir mengirim 'Sangat Baik' / 'Sangat Kurang', yang ditolak oleh enum lama).
 * Data lama (SANGAT_BAIK, BAIK, ...) diubah ke label yang sama dengan pilihan formulir.
 * Aman dijalankan pada database yang sudah memakai VARCHAR (hasil migration awal).
 */
class FixBerkasAndKemampuanColumns extends Migration
{
    public function up(): void
    {
        $this->db->query("ALTER TABLE `berkas_pendaftaran` MODIFY `jenis_berkas` VARCHAR(30) NOT NULL");
        $this->db->query("ALTER TABLE `kemampuan_mahasantri` MODIFY `baca_alquran` VARCHAR(20) NOT NULL DEFAULT 'Baik'");

        $peta = [
            'SANGAT_BAIK'   => 'Sangat Baik',
            'BAIK'          => 'Baik',
            'CUKUP'         => 'Cukup',
            'KURANG'        => 'Kurang',
            'SANGAT_KURANG' => 'Sangat Kurang',
        ];
        foreach ($peta as $lama => $baru) {
            // BINARY: hanya baris yang benar-benar masih huruf besar dengan garis bawah yang diubah.
            $this->db->query(
                "UPDATE `kemampuan_mahasantri` SET `baca_alquran` = ? WHERE BINARY `baca_alquran` = ?",
                [$baru, $lama]
            );
        }
    }

    public function down(): void
    {
        // Sengaja kosong: mengembalikan ke enum lama akan membuat pendaftaran baru gagal tersimpan.
    }
}
