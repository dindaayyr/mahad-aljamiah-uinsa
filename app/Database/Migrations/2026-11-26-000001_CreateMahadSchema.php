<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateMahadSchema extends Migration
{
    public function up(): void
    {
        $attributes = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // 1. pengguna
        $this->forge->addField([
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email' => ['type' => 'VARCHAR', 'constraint' => 100],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'peran' => ['type' => 'VARCHAR', 'constraint' => 20],
            'status_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'login_terakhir' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_pengguna', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('pengguna', true, $attributes);

        // 2. token_reset_password
        $this->forge->addField([
            'id_token' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'token_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'waktu_kedaluwarsa' => ['type' => 'DATETIME'],
            'waktu_digunakan' => ['type' => 'DATETIME', 'null' => true],
            'dibuat_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_token', true);
        $this->forge->addUniqueKey('token_hash');
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->createTable('token_reset_password', true, $attributes);

        // 3. mahasantri
        $this->forge->addField([
            'id_mahasantri' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nim' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'nama_lengkap' => ['type' => 'VARCHAR', 'constraint' => 100],
            'tempat_lahir' => ['type' => 'VARCHAR', 'constraint' => 50],
            'tgl_lahir' => ['type' => 'DATE'],
            'alamat_domisili' => ['type' => 'VARCHAR', 'constraint' => 255],
            'no_whatsapp' => ['type' => 'VARCHAR', 'constraint' => 20],
            'fakultas' => ['type' => 'VARCHAR', 'constraint' => 100],
            'program_studi' => ['type' => 'VARCHAR', 'constraint' => 100],
            'jalur_masuk' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'semester' => ['type' => 'TINYINT', 'constraint' => 2, 'null' => true],
            'pernah_mukim' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id_mahasantri', true);
        $this->forge->addUniqueKey('id_pengguna');
        $this->forge->addUniqueKey('nim');
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->createTable('mahasantri', true, $attributes);

        // 4. pengurus
        $this->forge->addField([
            'id_pengurus' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_lengkap' => ['type' => 'VARCHAR', 'constraint' => 100],
            'jabatan' => ['type' => 'VARCHAR', 'constraint' => 50],
        ]);
        $this->forge->addKey('id_pengurus', true);
        $this->forge->addUniqueKey('id_pengguna');
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pengurus', true, $attributes);

        // 5. periode_pendaftaran
        $this->forge->addField([
            'id_periode' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama_periode' => ['type' => 'VARCHAR', 'constraint' => 100],
            'tahun_ajaran' => ['type' => 'VARCHAR', 'constraint' => 20],
            'gelombang_ke' => ['type' => 'TINYINT', 'constraint' => 1],
            'tgl_buka' => ['type' => 'DATE'],
            'tgl_tutup' => ['type' => 'DATE'],
            'tgl_buka_pembayaran' => ['type' => 'DATE'],
            'tgl_tutup_pembayaran' => ['type' => 'DATE'],
            'tgl_tenggat_pelunasan' => ['type' => 'DATE'],
            'biaya_total' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '8000000.00'],
            'biaya_dp_minimal' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '5000000.00'],
            'kuota_maks_lama' => ['type' => 'SMALLINT', 'constraint' => 5, 'default' => 40],
            'link_grup_wa' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status_periode' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'DIBUKA'],
        ]);
        $this->forge->addKey('id_periode', true);
        $this->forge->createTable('periode_pendaftaran', true, $attributes);

        // 6. kuota
        $this->forge->addField([
            'id_kuota' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_periode' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kategori_pendaftar' => ['type' => 'VARCHAR', 'constraint' => 20],
            'jenis_asrama' => ['type' => 'VARCHAR', 'constraint' => 10],
            'jumlah_kuota' => ['type' => 'SMALLINT', 'constraint' => 5],
        ]);
        $this->forge->addKey('id_kuota', true);
        $this->forge->addUniqueKey(['id_periode', 'kategori_pendaftar', 'jenis_asrama']);
        $this->forge->addForeignKey('id_periode', 'periode_pendaftaran', 'id_periode', 'CASCADE', 'CASCADE');
        $this->forge->createTable('kuota', true, $attributes);

        // 7. draf_formulir
        $this->forge->addField([
            'id_draf' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_periode' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jalur_pendaftaran' => ['type' => 'VARCHAR', 'constraint' => 20],
            'langkah_terakhir' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'data_draf' => ['type' => 'LONGTEXT', 'null' => true],
            'diperbarui_pada' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_draf', true);
        $this->forge->addUniqueKey(['id_pengguna', 'id_periode']);
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_periode', 'periode_pendaftaran', 'id_periode', 'CASCADE', 'CASCADE');
        $this->forge->createTable('draf_formulir', true, $attributes);

        // 8. pendaftaran
        $this->forge->addField([
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nomor_registrasi' => ['type' => 'VARCHAR', 'constraint' => 30],
            'id_mahasantri' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_periode' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kategori_pendaftar' => ['type' => 'VARCHAR', 'constraint' => 20],
            'jenis_asrama' => ['type' => 'VARCHAR', 'constraint' => 10],
            'status_beasiswa' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Non Beasiswa'],
            'setuju_pernyataan' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'total_tagihan' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '8000000.00'],
            'status_pendaftaran' => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'Terdaftar'],
            'waktu_daftar' => ['type' => 'DATETIME'],
            'batas_pembayaran_pertama' => ['type' => 'DATETIME'],
            'waktu_slot_dijamin' => ['type' => 'DATETIME', 'null' => true],
            'waktu_lunas' => ['type' => 'DATETIME', 'null' => true],
            'waktu_mukim_resmi' => ['type' => 'DATETIME', 'null' => true],
            'alasan_tidak_mukim' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'waktu_tidak_mukim' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_pendaftaran', true);
        $this->forge->addUniqueKey('nomor_registrasi');
        $this->forge->addUniqueKey(['id_mahasantri', 'id_periode']);
        $this->forge->addForeignKey('id_mahasantri', 'mahasantri', 'id_mahasantri', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_periode', 'periode_pendaftaran', 'id_periode', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('pendaftaran', true, $attributes);

        // 9. data_orang_tua
        $this->forge->addField([
            'id_orang_tua' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama_ayah' => ['type' => 'VARCHAR', 'constraint' => 100],
            'pekerjaan_ayah' => ['type' => 'VARCHAR', 'constraint' => 100],
            'nama_ibu' => ['type' => 'VARCHAR', 'constraint' => 100],
            'pekerjaan_ibu' => ['type' => 'VARCHAR', 'constraint' => 100],
            'alamat_orang_tua' => ['type' => 'VARCHAR', 'constraint' => 255],
            'sama_dengan_alamat_mahasantri' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'no_whatsapp_wali' => ['type' => 'VARCHAR', 'constraint' => 20],
        ]);
        $this->forge->addKey('id_orang_tua', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('data_orang_tua', true, $attributes);

        // 10. kemampuan_mahasantri
        $this->forge->addField([
            'id_kemampuan' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'bahasa_arab' => ['type' => 'VARCHAR', 'constraint' => 20],
            'bahasa_inggris' => ['type' => 'VARCHAR', 'constraint' => 20],
            'baca_alquran' => ['type' => 'VARCHAR', 'constraint' => 20],
            'hafalan_alquran' => ['type' => 'VARCHAR', 'constraint' => 50],
            'prestasi' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id_kemampuan', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('kemampuan_mahasantri', true, $attributes);

        // 11. berkas_pendaftaran
        $this->forge->addField([
            'id_berkas' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis_berkas' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_file' => ['type' => 'VARCHAR', 'constraint' => 255],
            'path_file' => ['type' => 'VARCHAR', 'constraint' => 255],
            'format_file' => ['type' => 'VARCHAR', 'constraint' => 10],
            'ukuran_kb' => ['type' => 'INT', 'constraint' => 11],
            'status_validasi' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TERVALIDASI'],
            'waktu_unggah' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id_berkas', true);
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('berkas_pendaftaran', true, $attributes);

        // 12. virtual_account
        $this->forge->addField([
            'id_va' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nomor_va' => ['type' => 'VARCHAR', 'constraint' => 30],
            'status_va' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'AKTIF'],
            'referensi_gateway' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'waktu_terbit' => ['type' => 'DATETIME'],
            'pesan_error' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id_va', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addUniqueKey('nomor_va');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->createTable('virtual_account', true, $attributes);

        // 13. log_callback_gateway
        $this->forge->addField([
            'id_callback' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'nomor_va' => ['type' => 'VARCHAR', 'constraint' => 30],
            'referensi_transaksi' => ['type' => 'VARCHAR', 'constraint' => 100],
            'nominal' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'waktu_transaksi' => ['type' => 'DATETIME'],
            'signature' => ['type' => 'VARCHAR', 'constraint' => 255],
            'signature_valid' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'payload' => ['type' => 'LONGTEXT', 'null' => true],
            'status_proses' => ['type' => 'VARCHAR', 'constraint' => 20],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'waktu_terima' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id_callback', true);
        $this->forge->createTable('log_callback_gateway', true, $attributes);

        // 14. pembayaran
        $this->forge->addField([
            'id_pembayaran' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'id_va' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_callback' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'referensi_transaksi' => ['type' => 'VARCHAR', 'constraint' => 100],
            'jenis_pembayaran' => ['type' => 'VARCHAR', 'constraint' => 30],
            'kanal_pembayaran' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'VA BTN'],
            'nominal' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'status_pembayaran' => ['type' => 'VARCHAR', 'constraint' => 30],
            'alasan_penolakan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'waktu_bayar' => ['type' => 'DATETIME'],
            'waktu_verifikasi' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_pembayaran', true);
        $this->forge->addUniqueKey('referensi_transaksi');
        $this->forge->addForeignKey('id_va', 'virtual_account', 'id_va', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_callback', 'log_callback_gateway', 'id_callback', 'SET NULL', 'CASCADE');
        $this->forge->createTable('pembayaran', true, $attributes);

        // 15. pembatalan
        $this->forge->addField([
            'id_pembatalan' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'pemicu' => ['type' => 'VARCHAR', 'constraint' => 30],
            'alasan' => ['type' => 'VARCHAR', 'constraint' => 255],
            'waktu_peringatan_1' => ['type' => 'DATETIME', 'null' => true],
            'waktu_konfirmasi_final' => ['type' => 'DATETIME', 'null' => true],
            'waktu_pembatalan' => ['type' => 'DATETIME'],
            'total_dibayar' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'nominal_hangus' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
        ]);
        $this->forge->addKey('id_pembatalan', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'SET NULL', 'CASCADE');
        $this->forge->createTable('pembatalan', true, $attributes);

        // 16. checkin
        $this->forge->addField([
            'id_checkin' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pengurus' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'dok_bukti_pendaftaran' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'dok_surat_pernyataan' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'dok_bukti_pembayaran' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'waktu_checkin' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id_checkin', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_pengurus', 'pengurus', 'id_pengurus', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('checkin', true, $attributes);

        // 17. gedung
        $this->forge->addField([
            'id_gedung' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'kode_gedung' => ['type' => 'VARCHAR', 'constraint' => 20],
            'nama_gedung' => ['type' => 'VARCHAR', 'constraint' => 100],
            'jenis_asrama' => ['type' => 'VARCHAR', 'constraint' => 10],
            'jumlah_lantai' => ['type' => 'TINYINT', 'constraint' => 2],
            'kapasitas_total' => ['type' => 'SMALLINT', 'constraint' => 5],
        ]);
        $this->forge->addKey('id_gedung', true);
        $this->forge->addUniqueKey('kode_gedung');
        $this->forge->createTable('gedung', true, $attributes);

        // 18. kamar
        $this->forge->addField([
            'id_kamar' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_gedung' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nomor_kamar' => ['type' => 'VARCHAR', 'constraint' => 20],
            'lantai' => ['type' => 'TINYINT', 'constraint' => 2],
            'kapasitas' => ['type' => 'TINYINT', 'constraint' => 3],
        ]);
        $this->forge->addKey('id_kamar', true);
        $this->forge->addUniqueKey(['id_gedung', 'nomor_kamar']);
        $this->forge->addForeignKey('id_gedung', 'gedung', 'id_gedung', 'CASCADE', 'CASCADE');
        $this->forge->createTable('kamar', true, $attributes);

        // 19. penempatan_kamar
        $this->forge->addField([
            'id_penempatan' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_kamar' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'id_pengurus' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tgl_masuk' => ['type' => 'DATE'],
            'tgl_keluar' => ['type' => 'DATE', 'null' => true],
            'status_penempatan' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'AKTIF'],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
        $this->forge->addKey('id_penempatan', true);
        $this->forge->addUniqueKey('id_pendaftaran');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('id_kamar', 'kamar', 'id_kamar', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('id_pengurus', 'pengurus', 'id_pengurus', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('penempatan_kamar', true, $attributes);

        // 20. notifikasi_email
        $this->forge->addField([
            'id_notifikasi' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'id_pendaftaran' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'jenis_notifikasi' => ['type' => 'VARCHAR', 'constraint' => 50],
            'kanal' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'EMAIL'],
            'email_tujuan' => ['type' => 'VARCHAR', 'constraint' => 100],
            'subjek' => ['type' => 'VARCHAR', 'constraint' => 180],
            'pesan' => ['type' => 'TEXT'],
            'status_kirim' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TERKIRIM'],
            'sudah_dibaca' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'waktu_dibuat' => ['type' => 'DATETIME'],
            'waktu_kirim' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id_notifikasi', true);
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('id_pendaftaran', 'pendaftaran', 'id_pendaftaran', 'SET NULL', 'CASCADE');
        $this->forge->createTable('notifikasi_email', true, $attributes);

        // 21. audit_trail
        $this->forge->addField([
            'id_audit' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'id_pengguna' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'aktor' => ['type' => 'VARCHAR', 'constraint' => 30],
            'aksi' => ['type' => 'VARCHAR', 'constraint' => 60],
            'nama_tabel' => ['type' => 'VARCHAR', 'constraint' => 60],
            'id_rekaman' => ['type' => 'BIGINT', 'constraint' => 20, 'null' => true],
            'detail' => ['type' => 'VARCHAR', 'constraint' => 255],
            'nilai_lama' => ['type' => 'LONGTEXT', 'null' => true],
            'nilai_baru' => ['type' => 'LONGTEXT', 'null' => true],
            'alamat_ip' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'waktu' => ['type' => 'DATETIME', 'default' => new RawSql('CURRENT_TIMESTAMP')],
        ]);
        $this->forge->addKey('id_audit', true);
        $this->forge->addForeignKey('id_pengguna', 'pengguna', 'id_pengguna', 'SET NULL', 'CASCADE');
        $this->forge->createTable('audit_trail', true, $attributes);
    }

    public function down(): void
    {
        $tables = [
            'audit_trail',
            'notifikasi_email',
            'penempatan_kamar',
            'kamar',
            'gedung',
            'checkin',
            'pembatalan',
            'pembayaran',
            'log_callback_gateway',
            'virtual_account',
            'berkas_pendaftaran',
            'kemampuan_mahasantri',
            'data_orang_tua',
            'pendaftaran',
            'draf_formulir',
            'kuota',
            'periode_pendaftaran',
            'pengurus',
            'mahasantri',
            'token_reset_password',
            'pengguna',
        ];

        $this->db->disableForeignKeyChecks();
        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
        $this->db->enableForeignKeyChecks();
    }
}