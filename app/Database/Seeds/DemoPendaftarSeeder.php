<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class DemoPendaftarSeeder extends Seeder
{
    public function run(): void
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('DemoPendaftarSeeder tidak boleh dijalankan pada lingkungan production!');
        }

        $tz = new DateTimeZone('Asia/Jakarta');
        $now = new DateTimeImmutable('now', $tz);
        $today = $now->format('Y-m-d');

        // 1. Ambil periode Gelombang I dan II TA 2026/2027
        $periodeG1 = $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 1)
            ->get()
            ->getRowArray();

        $periodeG2 = $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 2)
            ->get()
            ->getRowArray();

        if (! $periodeG1 || ! $periodeG2) {
            throw new RuntimeException('Periode Gelombang I atau Gelombang II TA 2026/2027 tidak ditemukan di database.');
        }

        if ($today > $periodeG2['tgl_tutup'] || $today > $periodeG2['tgl_tenggat_pelunasan']) {
            throw new RuntimeException('Periode Gelombang II TA 2026/2027 telah melewati tgl_tutup atau tgl_tenggat_pelunasan. Jalankan database/align_period_sdd.sql terlebih dahulu.');
        }

        $idG1 = (int) $periodeG1['id_periode'];
        $idG2 = (int) $periodeG2['id_periode'];

        $this->db->transBegin();

        try {
            // 2. Pembersihan idempoten: hapus seluruh data demo lama berpenanda @demo.mahad-uinsa.invalid
            $this->hapusDataDemoLama();

            // 3. Siapkan daftar 30 pendaftar demo (12 Gelombang I + 18 Gelombang II)
            $pendaftarList = $this->getPendaftarList($idG1, $idG2, $periodeG1, $periodeG2, $now, $tz);

            // 4. Masukkan data ke seluruh tabel terkait
            foreach ($pendaftarList as $p) {
                // (a) Akun pengguna demo
                $this->db->table('pengguna')->insert([
                    'email'         => $p['email'],
                    'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                    'peran'         => 'MAHASANTRI',
                    'status_aktif'  => 0,
                    'dibuat_pada'   => $p['waktu_daftar'],
                ]);
                $idPengguna = (int) $this->db->insertID();

                // (b) Data mahasantri
                $this->db->table('mahasantri')->insert([
                    'id_pengguna'     => $idPengguna,
                    'nim'             => $p['nim'],
                    'nama_lengkap'    => $p['nama_lengkap'],
                    'tempat_lahir'    => $p['tempat_lahir'],
                    'tgl_lahir'       => $p['tgl_lahir'],
                    'alamat_domisili' => $p['alamat_domisili'],
                    'no_whatsapp'     => $p['no_whatsapp'],
                    'fakultas'        => $p['fakultas'],
                    'program_studi'   => $p['program_studi'],
                    'jalur_masuk'     => $p['jalur_masuk'],
                    'semester'        => $p['semester'],
                    'pernah_mukim'    => $p['pernah_mukim'],
                ]);
                $idMahasantri = (int) $this->db->insertID();

                // (c) Pendaftaran (is_simulasi = 0)
                $this->db->table('pendaftaran')->insert([
                    'nomor_registrasi'         => $p['nomor_registrasi'],
                    'id_mahasantri'            => $idMahasantri,
                    'id_periode'               => $p['id_periode'],
                    'kategori_pendaftar'       => $p['kategori_pendaftar'],
                    'jenis_asrama'             => $p['jenis_asrama'],
                    'status_beasiswa'          => $p['status_beasiswa'],
                    'setuju_pernyataan'        => 1,
                    'total_tagihan'            => $p['total_tagihan'],
                    'skema_pembayaran'         => $p['skema_pembayaran'],
                    'status_pendaftaran'       => $p['status_pendaftaran'],
                    'is_simulasi'              => 0,
                    'alasan_tidak_mukim'       => $p['alasan_tidak_mukim'],
                    'waktu_daftar'             => $p['waktu_daftar'],
                    'batas_pembayaran_pertama' => $p['batas_pembayaran_pertama'],
                    'waktu_slot_tentatif'      => $p['waktu_slot_tentatif'],
                    'waktu_lunas'              => $p['waktu_lunas'],
                    'waktu_mukim_resmi'        => $p['waktu_mukim_resmi'],
                    'waktu_tidak_mukim'        => $p['waktu_tidak_mukim'],
                ]);
                $idPendaftaran = (int) $this->db->insertID();

                // (d) Data orang tua
                $this->db->table('data_orang_tua')->insert([
                    'id_pendaftaran'                => $idPendaftaran,
                    'nama_ayah'                     => $p['nama_ayah'],
                    'pekerjaan_ayah'                => $p['pekerjaan_ayah'],
                    'nama_ibu'                      => $p['nama_ibu'],
                    'pekerjaan_ibu'                 => $p['pekerjaan_ibu'],
                    'alamat_orang_tua'              => $p['alamat_domisili'],
                    'sama_dengan_alamat_mahasantri' => 1,
                    'no_whatsapp_wali'              => $p['no_whatsapp_wali'],
                ]);

                // (e) Kemampuan mahasantri
                $this->db->table('kemampuan_mahasantri')->insert([
                    'id_pendaftaran'  => $idPendaftaran,
                    'bahasa_arab'     => $p['bahasa_arab'],
                    'bahasa_inggris'  => $p['bahasa_inggris'],
                    'baca_alquran'    => $p['baca_alquran'],
                    'hafalan_alquran' => $p['hafalan_alquran'],
                    'prestasi'        => $p['prestasi'],
                ]);

                // (f) Virtual account (jika disyaratkan ada VA)
                $idVa = null;
                if (! empty($p['va'])) {
                    $this->db->table('virtual_account')->insert([
                        'id_pendaftaran'    => $idPendaftaran,
                        'bank'              => $p['va']['bank'],
                        'nomor_va'          => $p['va']['nomor_va'],
                        'status_va'         => $p['va']['status_va'],
                        'referensi_gateway' => $p['va']['referensi_gateway'],
                        'waktu_terbit'      => $p['va']['waktu_terbit'],
                        'pesan_error'       => null,
                    ]);
                    $idVa = (int) $this->db->insertID();
                }

                // (g) Transaksi pembayaran
                if ($idVa !== null && ! empty($p['pembayaran'])) {
                    foreach ($p['pembayaran'] as $bayar) {
                        $this->db->table('pembayaran')->insert([
                            'id_va'                      => $idVa,
                            'id_callback'                => null,
                            'referensi_transaksi'        => $bayar['referensi_transaksi'],
                            'jenis_pembayaran'           => $bayar['jenis_pembayaran'],
                            'kanal_pembayaran'           => 'MIDTRANS SNAP',
                            'nominal'                    => $bayar['nominal'],
                            'status_pembayaran'          => $bayar['status_pembayaran'],
                            'alasan_penolakan'           => null,
                            'waktu_bayar'                => $bayar['waktu_bayar'],
                            'waktu_verifikasi'           => $bayar['waktu_verifikasi'],
                            'gateway_provider'           => 'MIDTRANS',
                            'gateway_provider_reference' => $bayar['gateway_provider_reference'],
                            'gateway_payment_method'     => $bayar['gateway_payment_method'],
                            'gateway_status'             => $bayar['gateway_status'],
                        ]);
                    }
                }

                // (h) Catatan pembatalan
                if (! empty($p['pembatalan'])) {
                    $batal = $p['pembatalan'];
                    $this->db->table('pembatalan')->insert([
                        'id_pendaftaran'         => $idPendaftaran,
                        'id_pengguna'            => $idPengguna,
                        'pemicu'                 => $batal['pemicu'],
                        'alasan'                 => $batal['alasan'],
                        'waktu_peringatan_1'     => $batal['waktu_peringatan_1'],
                        'waktu_konfirmasi_final' => $batal['waktu_konfirmasi_final'],
                        'waktu_pembatalan'       => $batal['waktu_pembatalan'],
                        'total_dibayar'          => $batal['total_dibayar'],
                        'nominal_hangus'         => $batal['nominal_hangus'],
                    ]);
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Transaksi pembuatan data demo gagal.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function hapusDataDemoLama(): void
    {
        $demoUsers = $this->db->table('pengguna')
            ->select('id_pengguna')
            ->like('email', '@demo.mahad-uinsa.invalid', 'before')
            ->get()
            ->getResultArray();

        if (empty($demoUsers)) {
            return;
        }

        $userIds = array_column($demoUsers, 'id_pengguna');

        $demoMahasantri = $this->db->table('mahasantri')
            ->select('id_mahasantri')
            ->whereIn('id_pengguna', $userIds)
            ->get()
            ->getResultArray();

        $mahasantriIds = ! empty($demoMahasantri) ? array_column($demoMahasantri, 'id_mahasantri') : [];

        $pendaftaranIds = [];
        if (! empty($mahasantriIds)) {
            $demoPendaftaran = $this->db->table('pendaftaran')
                ->select('id_pendaftaran')
                ->whereIn('id_mahasantri', $mahasantriIds)
                ->get()
                ->getResultArray();
            $pendaftaranIds = ! empty($demoPendaftaran) ? array_column($demoPendaftaran, 'id_pendaftaran') : [];
        }

        $vaIds = [];
        if (! empty($pendaftaranIds)) {
            $demoVa = $this->db->table('virtual_account')
                ->select('id_va')
                ->whereIn('id_pendaftaran', $pendaftaranIds)
                ->get()
                ->getResultArray();
            $vaIds = ! empty($demoVa) ? array_column($demoVa, 'id_va') : [];
        }

        // Hapus berurutan dari tabel turunan terdalam
        if (! empty($vaIds)) {
            $this->db->table('pembayaran')->whereIn('id_va', $vaIds)->delete();
        }

        if (! empty($pendaftaranIds)) {
            $this->db->table('virtual_account')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('pembatalan')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('kemampuan_mahasantri')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('data_orang_tua')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('penempatan_kamar')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('checkin')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('berkas_pendaftaran')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('notifikasi_email')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
            $this->db->table('pendaftaran')->whereIn('id_pendaftaran', $pendaftaranIds)->delete();
        }

        $this->db->table('pembatalan')->whereIn('id_pengguna', $userIds)->delete();
        $this->db->table('notifikasi_email')->whereIn('id_pengguna', $userIds)->delete();
        $this->db->table('token_reset_password')->whereIn('id_pengguna', $userIds)->delete();
        $this->db->table('draf_formulir')->whereIn('id_pengguna', $userIds)->delete();

        if (! empty($mahasantriIds)) {
            $this->db->table('mahasantri')->whereIn('id_mahasantri', $mahasantriIds)->delete();
        }

        $this->db->table('pengguna')->whereIn('id_pengguna', $userIds)->delete();
    }

    private function getPendaftarList(
        int $idG1,
        int $idG2,
        array $periodeG1,
        array $periodeG2,
        DateTimeImmutable $now,
        DateTimeZone $tz
    ): array {
        $list = [];

        // Bank untuk variasi
        $bankList = ['BNI', 'BCA', 'BRI', 'MANDIRI'];
        $methods  = ['bank_transfer', 'gopay', 'qris', 'shopeepay'];

        // =========================================================================
        // GELOMBANG I: 12 Pendaftar (waktu_daftar tersebar antara tgl_buka dan tgl_tutup G1)
        // Komposisi: 8 MUKIM_RESMI, 3 DIBATALKAN, 1 TIDAK_MUKIM.
        // TIDAK ADA TERDAFTAR atau SLOT_TENTATIF.
        // =========================================================================
        $g1Config = [
            // 1. MUKIM_RESMI - BARU, PUTRA, NON_BEASISWA, LUNAS_PENUH
            [
                'hari'       => 1, // 2026-08-17
                'jam'        => '08:30:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'LUNAS',
                'pembayaran' => 'LUNAS_PENUH',
                'nama'       => 'Muhammad Fajar Maulana',
                'kota'       => 'Surabaya',
                'alamat'     => 'Jl. Rungkut Asri No. 14, Surabaya',
                'fakultas'   => 'Sains dan Teknologi',
                'prodi'      => 'Sistem Informasi',
                'jalur'      => 'SNBT',
                'baca'       => 'Sangat Baik',
                'hafalan'    => '3 Juz',
            ],
            // 2. MUKIM_RESMI - BARU, PUTRI, BEASISWA, DP + PELUNASAN
            [
                'hari'       => 4, // 2026-08-20
                'jam'        => '09:15:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'BEASISWA',
                'skema'      => 'ANGSUR_2_KALI',
                'pembayaran' => 'CICIL_2X',
                'nama'       => 'Nabila Zahra Khairunnisa',
                'kota'       => 'Sidoarjo',
                'alamat'     => 'Jl. Pahlawan Gg. Melati No. 22, Sidoarjo',
                'fakultas'   => 'Tarbiyah dan Keguruan',
                'prodi'      => 'Pendidikan Agama Islam',
                'jalur'      => 'SPAN PTKIN',
                'baca'       => 'Baik',
                'hafalan'    => '2 Juz',
            ],
            // 3. MUKIM_RESMI - BARU, PUTRA, NON_BEASISWA, DP + PELUNASAN
            [
                'hari'       => 7, // 2026-08-23
                'jam'        => '10:40:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'ANGSUR_2_KALI',
                'pembayaran' => 'CICIL_2X',
                'nama'       => 'Ahmad Dani Firmansyah',
                'kota'       => 'Gresik',
                'alamat'     => 'Jl. Veteran No. 89, Kebomas, Gresik',
                'fakultas'   => 'Syariah dan Hukum',
                'prodi'      => 'Hukum Keluarga Islam',
                'jalur'      => 'UM PTKIN',
                'baca'       => 'Baik',
                'hafalan'    => '1 Juz',
            ],
            // 4. DIBATALKAN - BARU, PUTRA, NON_BEASISWA (Sistem 24 Jam)
            [
                'hari'       => 9, // 2026-08-25
                'jam'        => '11:00:00',
                'status'     => 'DIBATALKAN',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => null,
                'pembayaran' => 'BATAL_24JAM',
                'nama'       => 'Rizky Wahyu Pratama',
                'kota'       => 'Mojokerto',
                'alamat'     => 'Jl. Majapahit No. 45, Mojokerto',
                'fakultas'   => 'Ekonomi dan Bisnis Islam',
                'prodi'      => 'Ekonomi Syariah',
                'jalur'      => 'MANDIRI',
                'baca'       => 'Cukup',
                'hafalan'    => 'Juz 30',
            ],
            // 5. MUKIM_RESMI - BARU, PUTRI, NON_BEASISWA, LUNAS_PENUH
            [
                'hari'       => 12, // 2026-08-28
                'jam'        => '13:20:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'LUNAS',
                'pembayaran' => 'LUNAS_PENUH',
                'nama'       => 'Siti Nur Aisyah',
                'kota'       => 'Lamongan',
                'alamat'     => 'Jl. Sunan Drajat No. 101, Lamongan',
                'fakultas'   => 'Adab dan Humaniora',
                'prodi'      => 'Sastra Arab',
                'jalur'      => 'SNBP',
                'baca'       => 'Sangat Baik',
                'hafalan'    => '5 Juz',
            ],
            // 6. MUKIM_RESMI - LAMA, PUTRA, NON_BEASISWA, LUNAS_PENUH
            [
                'hari'       => 15, // 2026-08-31
                'jam'        => '09:00:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'LAMA',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'LUNAS',
                'pembayaran' => 'LUNAS_PENUH',
                'nama'       => 'Hafizh Ihsanuddin',
                'kota'       => 'Jombang',
                'alamat'     => 'Jl. KH. Wahid Hasyim No. 78, Jombang',
                'fakultas'   => 'Ushuluddin dan Filsafat',
                'prodi'      => 'Ilmu Al-Qur\'an dan Tafsir',
                'jalur'      => 'Reguler (Lama)',
                'baca'       => 'Sangat Baik',
                'hafalan'    => '10 Juz',
            ],
            // 7. DIBATALKAN - BARU, PUTRI, NON_BEASISWA (Sistem H-3 lewat tenggat)
            [
                'hari'       => 18, // 2026-09-03
                'jam'        => '14:30:00',
                'status'     => 'DIBATALKAN',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'ANGSUR_2_KALI',
                'pembayaran' => 'BATAL_H3_DENGAN_DP',
                'nama'       => 'Dewi Ayu Sartika',
                'kota'       => 'Pasuruan',
                'alamat'     => 'Jl. Untung Suropati No. 56, Pasuruan',
                'fakultas'   => 'Psikologi dan Kesehatan',
                'prodi'      => 'Psikologi',
                'jalur'      => 'MANDIRI PRESTASI',
                'baca'       => 'Baik',
                'hafalan'    => '2 Juz',
            ],
            // 8. TIDAK_MUKIM - LAMA, PUTRI, NON_BEASISWA
            [
                'hari'       => 20, // 2026-09-05
                'jam'        => '10:15:00',
                'status'     => 'TIDAK_MUKIM',
                'kategori'   => 'LAMA',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'LUNAS',
                'pembayaran' => 'TIDAK_MUKIM',
                'nama'       => 'Laila Fitriani',
                'kota'       => 'Malang',
                'alamat'     => 'Jl. Ijen No. 34, Malang',
                'fakultas'   => 'Tarbiyah dan Keguruan',
                'prodi'      => 'Pendidikan Bahasa Arab',
                'jalur'      => 'Reguler (Lama)',
                'baca'       => 'Baik',
                'hafalan'    => '4 Juz',
            ],
            // 9. MUKIM_RESMI - LAMA, PUTRI, BEASISWA, DP + PELUNASAN
            [
                'hari'       => 22, // 2026-09-07
                'jam'        => '15:10:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'LAMA',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'BEASISWA',
                'skema'      => 'ANGSUR_2_KALI',
                'pembayaran' => 'CICIL_2X',
                'nama'       => 'Anisa Maharani',
                'kota'       => 'Kediri',
                'alamat'     => 'Jl. Dhoho No. 90, Kediri',
                'fakultas'   => 'Syariah dan Hukum',
                'prodi'      => 'Hukum Ekonomi Syariah',
                'jalur'      => 'Reguler (Lama)',
                'baca'       => 'Sangat Baik',
                'hafalan'    => '6 Juz',
            ],
            // 10. DIBATALKAN - LAMA, PUTRA, NON_BEASISWA (Sistem 24 Jam)
            [
                'hari'       => 24, // 2026-09-09
                'jam'        => '09:40:00',
                'status'     => 'DIBATALKAN',
                'kategori'   => 'LAMA',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => null,
                'pembayaran' => 'BATAL_24JAM',
                'nama'       => 'Bagus Dwi Saputra',
                'kota'       => 'Tuban',
                'alamat'     => 'Jl. Basuki Rahmat No. 12, Tuban',
                'fakultas'   => 'Dakwah dan Komunikasi',
                'prodi'      => 'Komunikasi dan Penyiaran Islam',
                'jalur'      => 'Reguler (Lama)',
                'baca'       => 'Cukup',
                'hafalan'    => '1 Juz',
            ],
            // 11. MUKIM_RESMI - BARU, PUTRA, NON_BEASISWA, DP + PELUNASAN
            [
                'hari'       => 26, // 2026-09-11
                'jam'        => '11:15:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRA',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'ANGSUR_2_KALI',
                'pembayaran' => 'CICIL_2X',
                'nama'       => 'Dimas Aditya Saputra',
                'kota'       => 'Surabaya',
                'alamat'     => 'Jl. Kertajaya Indah No. 15, Surabaya',
                'fakultas'   => 'Sains dan Teknologi',
                'prodi'      => 'Teknik Lingkungan',
                'jalur'      => 'SNBT',
                'baca'       => 'Baik',
                'hafalan'    => '2 Juz',
            ],
            // 12. MUKIM_RESMI - BARU, PUTRI, NON_BEASISWA, LUNAS_PENUH
            [
                'hari'       => 28, // 2026-09-13
                'jam'        => '14:00:00',
                'status'     => 'MUKIM_RESMI',
                'kategori'   => 'BARU',
                'asrama'     => 'PUTRI',
                'beasiswa'   => 'NON_BEASISWA',
                'skema'      => 'LUNAS',
                'pembayaran' => 'LUNAS_PENUH',
                'nama'       => 'Farah Diba Azzahra',
                'kota'       => 'Sidoarjo',
                'alamat'     => 'Jl. Tropodo Asri No. 8, Waru, Sidoarjo',
                'fakultas'   => 'Ekonomi dan Bisnis Islam',
                'prodi'      => 'Perbankan Syariah',
                'jalur'      => 'SPAN PTKIN',
                'baca'       => 'Baik',
                'hafalan'    => '3 Juz',
            ],
        ];

        $g1BukaDt = new DateTimeImmutable($periodeG1['tgl_buka'] . ' 00:00:00', $tz);

        foreach ($g1Config as $idx => $cfg) {
            $num = $idx + 1;
            $waktuDaftarDt = $g1BukaDt->modify('+' . $cfg['hari'] . ' days')->modify($cfg['jam']);
            $waktuDaftar = $waktuDaftarDt->format('Y-m-d H:i:s');
            $batasBayar = $waktuDaftarDt->modify('+24 hours')->format('Y-m-d H:i:s');

            $noreg = sprintf('REG-2026-9%04d', $num);
            $email = sprintf('demo.%s.%02d@demo.mahad-uinsa.invalid', strtolower(explode(' ', $cfg['nama'])[1] ?? 'user'), $num);
            $nim   = $cfg['kategori'] === 'LAMA' ? sprintf('06040124%03d', $num) : null;
            $sem   = $cfg['kategori'] === 'LAMA' ? 3 : 1;
            $mukim = $cfg['kategori'] === 'LAMA' ? 1 : 0;

            $slotTentatif = null;
            $lunas = null;
            $mukimResmi = null;
            $tidakMukim = null;
            $alasanTidakMukim = null;
            $vaData = null;
            $pembayaranData = [];
            $batalData = null;

            $bank = $bankList[$idx % 4];
            $method = $methods[$idx % 4];

            if ($cfg['pembayaran'] === 'LUNAS_PENUH') {
                $bayarDt = $waktuDaftarDt->modify('+1 hour');
                $wBayar = $bayarDt->format('Y-m-d H:i:s');
                $slotTentatif = $wBayar;
                $lunas = $wBayar;
                $mukimResmi = $bayarDt->modify('+30 minutes')->format('Y-m-d H:i:s');

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];

                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDt->format('Ymd') . strtoupper(substr(md5($noreg . '1'), 0, 8)),
                    'jenis_pembayaran'           => 'LUNAS_PENUH',
                    'nominal'                    => 8000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wBayar,
                    'waktu_verifikasi'           => $wBayar,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . '1'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
            } elseif ($cfg['pembayaran'] === 'CICIL_2X') {
                $bayarDpDt = $waktuDaftarDt->modify('+2 hours');
                $wDp = $bayarDpDt->format('Y-m-d H:i:s');
                $bayarLunasDt = $bayarDpDt->modify('+6 days');
                $wLunas = $bayarLunasDt->format('Y-m-d H:i:s');

                $slotTentatif = $wDp;
                $lunas = $wLunas;
                $mukimResmi = $bayarLunasDt->modify('+1 hour')->format('Y-m-d H:i:s');

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];

                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDpDt->format('Ymd') . strtoupper(substr(md5($noreg . 'dp'), 0, 8)),
                    'jenis_pembayaran'           => 'DP_TENTATIF',
                    'nominal'                    => 5000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wDp,
                    'waktu_verifikasi'           => $wDp,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'dp'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];

                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarLunasDt->format('Ymd') . strtoupper(substr(md5($noreg . 'ln'), 0, 8)),
                    'jenis_pembayaran'           => 'PELUNASAN',
                    'nominal'                    => 3000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wLunas,
                    'waktu_verifikasi'           => $wLunas,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'ln'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
            } elseif ($cfg['pembayaran'] === 'BATAL_24JAM') {
                $wBatal = $waktuDaftarDt->modify('+24 hours 5 minutes')->format('Y-m-d H:i:s');
                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'NONAKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $batalData = [
                    'pemicu'                 => 'SISTEM_24JAM',
                    'alasan'                 => 'Pembayaran pertama tidak masuk dalam 24 jam sejak mendaftar',
                    'waktu_peringatan_1'     => $waktuDaftarDt->modify('+12 hours')->format('Y-m-d H:i:s'),
                    'waktu_konfirmasi_final' => $wBatal,
                    'waktu_pembatalan'       => $wBatal,
                    'total_dibayar'          => 0.00,
                    'nominal_hangus'         => 0.00,
                ];
            } elseif ($cfg['pembayaran'] === 'BATAL_H3_DENGAN_DP') {
                $bayarDpDt = $waktuDaftarDt->modify('+3 hours');
                $wDp = $bayarDpDt->format('Y-m-d H:i:s');
                $slotTentatif = $wDp;
                // Dibatalkan saat H-3 lewat
                $tenggatH3Dt = new DateTimeImmutable($periodeG1['tgl_tenggat_pelunasan'] . ' 23:59:59', $tz);
                $wBatal = $tenggatH3Dt->modify('+1 hour')->format('Y-m-d H:i:s');

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'NONAKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];

                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDpDt->format('Ymd') . strtoupper(substr(md5($noreg . 'dp'), 0, 8)),
                    'jenis_pembayaran'           => 'DP_TENTATIF',
                    'nominal'                    => 5000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wDp,
                    'waktu_verifikasi'           => $wDp,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'dp'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];

                $batalData = [
                    'pemicu'                 => 'SISTEM_H3',
                    'alasan'                 => 'Belum melunasi tagihan hingga batas waktu H-3 sebelum gelombang ditutup',
                    'waktu_peringatan_1'     => $tenggatH3Dt->modify('-2 days')->format('Y-m-d H:i:s'),
                    'waktu_konfirmasi_final' => $wBatal,
                    'waktu_pembatalan'       => $wBatal,
                    'total_dibayar'          => 5000000.00,
                    'nominal_hangus'         => 5000000.00,
                ];
            } elseif ($cfg['pembayaran'] === 'TIDAK_MUKIM') {
                $tidakMukimDt = $waktuDaftarDt->modify('+3 days');
                $tidakMukim = $tidakMukimDt->format('Y-m-d H:i:s');
                $alasanTidakMukim = 'Mengundurkan diri karena terpilih program beasiswa pertukaran luar negeri';

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'NONAKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
            }

            $list[] = [
                'nomor_registrasi'         => $noreg,
                'email'                    => $email,
                'id_periode'               => $idG1,
                'kategori_pendaftar'       => $cfg['kategori'],
                'jenis_asrama'             => $cfg['asrama'],
                'status_beasiswa'          => $cfg['beasiswa'],
                'skema_pembayaran'         => $cfg['skema'],
                'status_pendaftaran'       => $cfg['status'],
                'total_tagihan'            => 8000000.00,
                'waktu_daftar'             => $waktuDaftar,
                'batas_pembayaran_pertama' => $batasBayar,
                'waktu_slot_tentatif'      => $slotTentatif,
                'waktu_lunas'              => $lunas,
                'waktu_mukim_resmi'        => $mukimResmi,
                'waktu_tidak_mukim'        => $tidakMukim,
                'alasan_tidak_mukim'       => $alasanTidakMukim,
                'nim'                      => $nim,
                'nama_lengkap'             => $cfg['nama'],
                'tempat_lahir'             => $cfg['kota'],
                'tgl_lahir'                => '2006-05-' . sprintf('%02d', ($num % 25) + 1),
                'alamat_domisili'          => $cfg['alamat'],
                'no_whatsapp'              => '08990001' . sprintf('%03d', $num),
                'no_whatsapp_wali'         => '08990002' . sprintf('%03d', $num),
                'fakultas'                 => $cfg['fakultas'],
                'program_studi'            => $cfg['prodi'],
                'jalur_masuk'              => $cfg['jalur'],
                'semester'                 => $sem,
                'pernah_mukim'             => $mukim,
                'nama_ayah'                => 'Ayah ' . explode(' ', $cfg['nama'])[0],
                'pekerjaan_ayah'           => ($num % 2 === 0) ? 'Wiraswasta' : 'Karyawan Swasta',
                'nama_ibu'                 => 'Ibu ' . explode(' ', $cfg['nama'])[0],
                'pekerjaan_ibu'            => ($num % 2 === 0) ? 'Ibu Rumah Tangga' : 'Guru',
                'bahasa_arab'              => ($num % 2 === 0) ? 'Menengah' : 'Dasar',
                'bahasa_inggris'           => ($num % 2 === 0) ? 'Dasar' : 'Menengah',
                'baca_alquran'             => $cfg['baca'],
                'hafalan_alquran'          => $cfg['hafalan'],
                'prestasi'                 => ($num % 3 === 0) ? 'Juara 2 MTQ Tingkat Pelajar' : null,
                'va'                       => $vaData,
                'pembayaran'               => $pembayaranData,
                'pembatalan'               => $batalData,
            ];
        }

        // =========================================================================
        // GELOMBANG II: 18 Pendaftar (waktu_daftar relatif terhadap sekarang, tidak di masa depan)
        // Komposisi:
        // - 5 TERDAFTAR (dalam 6 jam terakhir, batas_bayar +24 jam di masa depan, 1 transaksi MENUNGGU)
        // - 6 SLOT_TENTATIF (DP 5.000.000 TERVERIFIKASI, skema ANGSUR_2_KALI)
        // - 5 LUNAS (sebagian DP+Pelunasan, sebagian LUNAS_PENUH)
        // - 2 DIBATALKAN (1 transaksi GAGAL, 1 transaksi KEDALUWARSA)
        // =========================================================================
        $g2Config = [
            // 13. TERDAFTAR - BARU, PUTRA, NON_BEASISWA
            [
                'offset_menit' => 320, // 5 jam 20 menit lalu
                'status'       => 'TERDAFTAR',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'TERDAFTAR_POLOS',
                'nama'         => 'Ilham Akbar Pratama',
                'kota'         => 'Surabaya',
                'alamat'       => 'Jl. Barata Jaya No. 19, Surabaya',
                'fakultas'     => 'Sains dan Teknologi',
                'prodi'        => 'Sistem Informasi',
                'jalur'        => 'SNBT',
                'baca'         => 'Baik',
                'hafalan'      => '1 Juz',
            ],
            // 14. TERDAFTAR - BARU, PUTRI, BEASISWA
            [
                'offset_menit' => 260, // 4 jam 20 menit lalu
                'status'       => 'TERDAFTAR',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'TERDAFTAR_POLOS',
                'nama'         => 'Safira Aulia Putri',
                'kota'         => 'Sidoarjo',
                'alamat'       => 'Jl. Jenggolo No. 40, Sidoarjo',
                'fakultas'     => 'Tarbiyah dan Keguruan',
                'prodi'        => 'Manajemen Pendidikan Islam',
                'jalur'        => 'SPAN PTKIN',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '3 Juz',
            ],
            // 15. TERDAFTAR - BARU, PUTRI, NON_BEASISWA (dengan 1 transaksi MENUNGGU)
            [
                'offset_menit' => 190, // 3 jam 10 menit lalu
                'status'       => 'TERDAFTAR',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'TERDAFTAR_MENUNGGU',
                'nama'         => 'Zahra Amelia Ramadhani',
                'kota'         => 'Gresik',
                'alamat'       => 'Jl. RA Kartini No. 88, Gresik',
                'fakultas'     => 'Ekonomi dan Bisnis Islam',
                'prodi'        => 'Akuntansi Syariah',
                'jalur'        => 'UM PTKIN',
                'baca'         => 'Baik',
                'hafalan'      => '2 Juz',
            ],
            // 16. TERDAFTAR - LAMA, PUTRA, NON_BEASISWA
            [
                'offset_menit' => 110, // 1 jam 50 menit lalu
                'status'       => 'TERDAFTAR',
                'kategori'     => 'LAMA',
                'asrama'     => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'TERDAFTAR_POLOS',
                'nama'         => 'Wildan Syakir Robbani',
                'kota'         => 'Mojokerto',
                'alamat'       => 'Jl. Hayam Wuruk No. 23, Mojokerto',
                'fakultas'     => 'Ushuluddin dan Filsafat',
                'prodi'        => 'Aqidah dan Filsafat Islam',
                'jalur'        => 'Reguler (Lama)',
                'baca'         => 'Baik',
                'hafalan'      => '4 Juz',
            ],
            // 17. TERDAFTAR - BARU, PUTRA, NON_BEASISWA
            [
                'offset_menit' => 45, // 45 menit lalu
                'status'       => 'TERDAFTAR',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'TERDAFTAR_POLOS',
                'nama'         => 'Fathir Arkananta Jaya',
                'kota'         => 'Lamongan',
                'alamat'       => 'Jl. Pahlawan No. 67, Lamongan',
                'fakultas'     => 'Syariah dan Hukum',
                'prodi'        => 'Ilmu Hukum',
                'jalur'        => 'MANDIRI',
                'baca'         => 'Cukup',
                'hafalan'      => 'Juz 30',
            ],
            // 18. SLOT_TENTATIF - BARU, PUTRA, NON_BEASISWA
            [
                'offset_menit' => 340,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Galang Bayu Samudra',
                'kota'         => 'Malang',
                'alamat'       => 'Jl. Soekarno Hatta No. 112, Malang',
                'fakultas'     => 'Sains dan Teknologi',
                'prodi'        => 'Ilmu Kelautan',
                'jalur'        => 'SNBT',
                'baca'         => 'Baik',
                'hafalan'      => '1 Juz',
            ],
            // 19. SLOT_TENTATIF - BARU, PUTRI, NON_BEASISWA
            [
                'offset_menit' => 310,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Intan Permata Sari',
                'kota'         => 'Pasuruan',
                'alamat'       => 'Jl. Panglima Sudirman No. 71, Pasuruan',
                'fakultas'     => 'Dakwah dan Komunikasi',
                'prodi'        => 'Bimbingan dan Konseling Islam',
                'jalur'        => 'SNBP',
                'baca'         => 'Baik',
                'hafalan'      => '2 Juz',
            ],
            // 20. SLOT_TENTATIF - BARU, PUTRA, BEASISWA
            [
                'offset_menit' => 280,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Rendra Mahendra Putra',
                'kota'         => 'Kediri',
                'alamat'       => 'Jl. Kilisuci No. 35, Kediri',
                'fakultas'     => 'Tarbiyah dan Keguruan',
                'prodi'        => 'Pendidikan Agama Islam',
                'jalur'        => 'SPAN PTKIN',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '5 Juz',
            ],
            // 21. SLOT_TENTATIF - BARU, PUTRI, NON_BEASISWA
            [
                'offset_menit' => 240,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Dinda Ayu Lestari',
                'kota'         => 'Jombang',
                'alamat'       => 'Jl. Merdeka No. 19, Jombang',
                'fakultas'     => 'Psikologi dan Kesehatan',
                'prodi'        => 'Psikologi',
                'jalur'        => 'UM PTKIN',
                'baca'         => 'Baik',
                'hafalan'      => '2 Juz',
            ],
            // 22. SLOT_TENTATIF - LAMA, PUTRA, NON_BEASISWA
            [
                'offset_menit' => 160,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'LAMA',
                'asrama'     => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Syahrul Ramadhan',
                'kota'         => 'Tuban',
                'alamat'       => 'Jl. Ronggolawe No. 45, Tuban',
                'fakultas'     => 'Adab dan Humaniora',
                'prodi'        => 'Sejarah Peradaban Islam',
                'jalur'        => 'Reguler (Lama)',
                'baca'         => 'Baik',
                'hafalan'      => '3 Juz',
            ],
            // 23. SLOT_TENTATIF - LAMA, PUTRI, BEASISWA
            [
                'offset_menit' => 90,
                'status'       => 'SLOT_TENTATIF',
                'kategori'     => 'LAMA',
                'asrama'     => 'PUTRI',
                'beasiswa'     => 'BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'BAYAR_DP',
                'nama'         => 'Tania Putri Wardani',
                'kota'         => 'Surabaya',
                'alamat'       => 'Jl. Wonokromo No. 102, Surabaya',
                'fakultas'     => 'Syariah dan Hukum',
                'prodi'        => 'Hukum Keluarga Islam',
                'jalur'        => 'Reguler (Lama)',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '6 Juz',
            ],
            // 24. LUNAS - BARU, PUTRA, NON_BEASISWA (1x Lunas Penuh)
            [
                'offset_menit' => 330,
                'status'       => 'LUNAS',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'LUNAS_PENUH',
                'nama'         => 'Alif Fathurrahman',
                'kota'         => 'Sidoarjo',
                'alamat'       => 'Jl. Taman Pinang Indah No. B5, Sidoarjo',
                'fakultas'     => 'Sains dan Teknologi',
                'prodi'        => 'Sistem Informasi',
                'jalur'        => 'SNBT',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '3 Juz',
            ],
            // 25. LUNAS - BARU, PUTRI, NON_BEASISWA (2x Cicilan)
            [
                'offset_menit' => 300,
                'status'       => 'LUNAS',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'LUNAS_CICIL_2X',
                'nama'         => 'Qonita Rahmadani',
                'kota'         => 'Gresik',
                'alamat'       => 'Jl. Dr. Wahidin Sudirohusodo No. 120, Gresik',
                'fakultas'     => 'Tarbiyah dan Keguruan',
                'prodi'        => 'Pendidikan Bahasa Arab',
                'jalur'        => 'SPAN PTKIN',
                'baca'         => 'Baik',
                'hafalan'      => '2 Juz',
            ],
            // 26. LUNAS - BARU, PUTRA, BEASISWA (1x Lunas Penuh)
            [
                'offset_menit' => 250,
                'status'       => 'LUNAS',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRA',
                'beasiswa'     => 'BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'LUNAS_PENUH',
                'nama'         => 'Reza Kurnia Sandi',
                'kota'         => 'Mojokerto',
                'alamat'       => 'Jl. Bhayangkara No. 50, Mojokerto',
                'fakultas'     => 'Ekonomi dan Bisnis Islam',
                'prodi'        => 'Perbankan Syariah',
                'jalur'        => 'SNBP',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '4 Juz',
            ],
            // 27. LUNAS - BARU, PUTRI, NON_BEASISWA (2x Cicilan)
            [
                'offset_menit' => 200,
                'status'       => 'LUNAS',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'ANGSUR_2_KALI',
                'aksi'         => 'LUNAS_CICIL_2X',
                'nama'         => 'Nadya Eka Cahyani',
                'kota'         => 'Malang',
                'alamat'       => 'Jl. MT Haryono No. 89, Malang',
                'fakultas'     => 'Psikologi dan Kesehatan',
                'prodi'        => 'Psikologi',
                'jalur'        => 'MANDIRI',
                'baca'         => 'Baik',
                'hafalan'      => '2 Juz',
            ],
            // 28. LUNAS - LAMA, PUTRA, NON_BEASISWA (1x Lunas Penuh)
            [
                'offset_menit' => 130,
                'status'       => 'LUNAS',
                'kategori'     => 'LAMA',
                'asrama'     => 'PUTRA',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'LUNAS_PENUH',
                'nama'         => 'Zulfikar Maulana',
                'kota'         => 'Pasuruan',
                'alamat'       => 'Jl. Balaikota No. 11, Pasuruan',
                'fakultas'     => 'Syariah dan Hukum',
                'prodi'        => 'Hukum Ekonomi Syariah',
                'jalur'        => 'Reguler (Lama)',
                'baca'         => 'Sangat Baik',
                'hafalan'      => '5 Juz',
            ],
            // 29. DIBATALKAN - BARU, PUTRI, BEASISWA (dengan 1 transaksi GAGAL)
            [
                'offset_menit' => 290,
                'status'       => 'DIBATALKAN',
                'kategori'     => 'BARU',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'BATAL_GAGAL_BAYAR',
                'nama'         => 'Mega Novita Sari',
                'kota'         => 'Jombang',
                'alamat'       => 'Jl. Gus Dur No. 72, Jombang',
                'fakultas'     => 'Dakwah dan Komunikasi',
                'prodi'        => 'Komunikasi dan Penyiaran Islam',
                'jalur'        => 'UM PTKIN',
                'baca'         => 'Cukup',
                'hafalan'      => 'Juz 30',
            ],
            // 30. DIBATALKAN - LAMA, PUTRI, NON_BEASISWA (dengan 1 transaksi KEDALUWARSA)
            [
                'offset_menit' => 220,
                'status'       => 'DIBATALKAN',
                'kategori'     => 'LAMA',
                'asrama'       => 'PUTRI',
                'beasiswa'     => 'NON_BEASISWA',
                'skema'        => 'LUNAS',
                'aksi'         => 'BATAL_KEDALUWARSA',
                'nama'         => 'Kharisma Dewi Lestari',
                'kota'         => 'Lamongan',
                'alamat'       => 'Jl. Veteran No. 31, Lamongan',
                'fakultas'     => 'Adab dan Humaniora',
                'prodi'        => 'Sastra Inggris',
                'jalur'        => 'Reguler (Lama)',
                'baca'         => 'Baik',
                'hafalan'      => '1 Juz',
            ],
        ];

        foreach ($g2Config as $idx => $cfg) {
            $num = $idx + 13; // 13 s.d. 30
            // Waktu daftar dihitung mundur dari $now
            $waktuDaftarDt = $now->modify('-' . $cfg['offset_menit'] . ' minutes');
            $waktuDaftar = $waktuDaftarDt->format('Y-m-d H:i:s');
            // Batas bayar pertama = waktu_daftar + 24 jam (pasti di masa depan karena offset <= 340 menit = 5.6 jam)
            $batasBayar = $waktuDaftarDt->modify('+24 hours')->format('Y-m-d H:i:s');

            $noreg = sprintf('REG-2026-9%04d', $num);
            $email = sprintf('demo.%s.%02d@demo.mahad-uinsa.invalid', strtolower(explode(' ', $cfg['nama'])[1] ?? 'user'), $num);
            $nim   = $cfg['kategori'] === 'LAMA' ? sprintf('06040124%03d', $num) : null;
            $sem   = $cfg['kategori'] === 'LAMA' ? 3 : 1;
            $mukim = $cfg['kategori'] === 'LAMA' ? 1 : 0;

            $slotTentatif = null;
            $lunas = null;
            $mukimResmi = null;
            $tidakMukim = null;
            $alasanTidakMukim = null;
            $vaData = null;
            $pembayaranData = [];
            $batalData = null;

            $bank = $bankList[$idx % 4];
            $method = $methods[$idx % 4];

            if ($cfg['aksi'] === 'TERDAFTAR_POLOS') {
                // Tanpa pembayaran selesai, tanpa VA atau VA aktif tanpa transaksi
                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
            } elseif ($cfg['aksi'] === 'TERDAFTAR_MENUNGGU') {
                // Ada 1 transaksi MENUNGGU
                $bayarDt = $waktuDaftarDt->modify('+15 minutes');
                $wBayar = $bayarDt->format('Y-m-d H:i:s');
                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDt->format('Ymd') . strtoupper(substr(md5($noreg . 'mng'), 0, 8)),
                    'jenis_pembayaran'           => 'LUNAS_PENUH',
                    'nominal'                    => 8000000.00,
                    'status_pembayaran'          => 'MENUNGGU',
                    'waktu_bayar'                => $wBayar,
                    'waktu_verifikasi'           => null,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'mng'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'pending',
                ];
            } elseif ($cfg['aksi'] === 'BAYAR_DP') {
                $bayarDpDt = $waktuDaftarDt->modify('+20 minutes');
                $wDp = $bayarDpDt->format('Y-m-d H:i:s');
                $slotTentatif = $wDp;

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDpDt->format('Ymd') . strtoupper(substr(md5($noreg . 'dp'), 0, 8)),
                    'jenis_pembayaran'           => 'DP_TENTATIF',
                    'nominal'                    => 5000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wDp,
                    'waktu_verifikasi'           => $wDp,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'dp'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
            } elseif ($cfg['aksi'] === 'LUNAS_PENUH') {
                $bayarDt = $waktuDaftarDt->modify('+25 minutes');
                $wBayar = $bayarDt->format('Y-m-d H:i:s');
                $slotTentatif = $wBayar;
                $lunas = $wBayar;

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDt->format('Ymd') . strtoupper(substr(md5($noreg . 'lns'), 0, 8)),
                    'jenis_pembayaran'           => 'LUNAS_PENUH',
                    'nominal'                    => 8000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wBayar,
                    'waktu_verifikasi'           => $wBayar,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'lns'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
            } elseif ($cfg['aksi'] === 'LUNAS_CICIL_2X') {
                $bayarDpDt = $waktuDaftarDt->modify('+15 minutes');
                $wDp = $bayarDpDt->format('Y-m-d H:i:s');
                $bayarLunasDt = $bayarDpDt->modify('+1 hour');
                $wLunas = $bayarLunasDt->format('Y-m-d H:i:s');

                $slotTentatif = $wDp;
                $lunas = $wLunas;

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'AKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDpDt->format('Ymd') . strtoupper(substr(md5($noreg . 'dp'), 0, 8)),
                    'jenis_pembayaran'           => 'DP_TENTATIF',
                    'nominal'                    => 5000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wDp,
                    'waktu_verifikasi'           => $wDp,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'dp'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarLunasDt->format('Ymd') . strtoupper(substr(md5($noreg . 'ln'), 0, 8)),
                    'jenis_pembayaran'           => 'PELUNASAN',
                    'nominal'                    => 3000000.00,
                    'status_pembayaran'          => 'TERVERIFIKASI',
                    'waktu_bayar'                => $wLunas,
                    'waktu_verifikasi'           => $wLunas,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'ln'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'settlement',
                ];
            } elseif ($cfg['aksi'] === 'BATAL_GAGAL_BAYAR') {
                // Transaksi GAGAL
                $bayarDt = $waktuDaftarDt->modify('+10 minutes');
                $wBayar = $bayarDt->format('Y-m-d H:i:s');
                $wBatal = $bayarDt->modify('+20 minutes')->format('Y-m-d H:i:s');

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'NONAKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDt->format('Ymd') . strtoupper(substr(md5($noreg . 'ggl'), 0, 8)),
                    'jenis_pembayaran'           => 'LUNAS_PENUH',
                    'nominal'                    => 8000000.00,
                    'status_pembayaran'          => 'GAGAL',
                    'waktu_bayar'                => $wBayar,
                    'waktu_verifikasi'           => null,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'ggl'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'deny',
                ];
                $batalData = [
                    'pemicu'                 => 'MAHASANTRI',
                    'alasan'                 => 'Pembayaran ditolak bank mitra dan pendaftar mengundurkan diri',
                    'waktu_peringatan_1'     => null,
                    'waktu_konfirmasi_final' => $wBatal,
                    'waktu_pembatalan'       => $wBatal,
                    'total_dibayar'          => 0.00,
                    'nominal_hangus'         => 0.00,
                ];
            } elseif ($cfg['aksi'] === 'BATAL_KEDALUWARSA') {
                // Transaksi KEDALUWARSA
                $bayarDt = $waktuDaftarDt->modify('+15 minutes');
                $wBayar = $bayarDt->format('Y-m-d H:i:s');
                $wBatal = $bayarDt->modify('+2 hours')->format('Y-m-d H:i:s');

                $vaData = [
                    'bank'              => $bank,
                    'nomor_va'          => '98800' . sprintf('%011d', 90000 + $num),
                    'status_va'         => 'NONAKTIF',
                    'referensi_gateway' => 'GW-MIDTRANS-' . strtoupper(substr(md5($noreg), 0, 8)),
                    'waktu_terbit'      => $waktuDaftar,
                ];
                $pembayaranData[] = [
                    'referensi_transaksi'        => 'MHAD' . $bayarDt->format('Ymd') . strtoupper(substr(md5($noreg . 'exp'), 0, 8)),
                    'jenis_pembayaran'           => 'LUNAS_PENUH',
                    'nominal'                    => 8000000.00,
                    'status_pembayaran'          => 'KEDALUWARSA',
                    'waktu_bayar'                => $wBayar,
                    'waktu_verifikasi'           => null,
                    'gateway_provider_reference' => 'MIDTRANS-' . strtoupper(substr(md5($noreg . 'exp'), 0, 10)),
                    'gateway_payment_method'     => $method,
                    'gateway_status'             => 'expire',
                ];
                $batalData = [
                    'pemicu'                 => 'MAHASANTRI',
                    'alasan'                 => 'Batas waktu transaksi kedaluwarsa dan tidak melanjutkan pendaftaran',
                    'waktu_peringatan_1'     => null,
                    'waktu_konfirmasi_final' => $wBatal,
                    'waktu_pembatalan'       => $wBatal,
                    'total_dibayar'          => 0.00,
                    'nominal_hangus'         => 0.00,
                ];
            }

            $list[] = [
                'nomor_registrasi'         => $noreg,
                'email'                    => $email,
                'id_periode'               => $idG2,
                'kategori_pendaftar'       => $cfg['kategori'],
                'jenis_asrama'             => $cfg['asrama'],
                'status_beasiswa'          => $cfg['beasiswa'],
                'skema_pembayaran'         => $cfg['skema'],
                'status_pendaftaran'       => $cfg['status'],
                'total_tagihan'            => 8000000.00,
                'waktu_daftar'             => $waktuDaftar,
                'batas_pembayaran_pertama' => $batasBayar,
                'waktu_slot_tentatif'      => $slotTentatif,
                'waktu_lunas'              => $lunas,
                'waktu_mukim_resmi'        => $mukimResmi,
                'waktu_tidak_mukim'        => $tidakMukim,
                'alasan_tidak_mukim'       => $alasanTidakMukim,
                'nim'                      => $nim,
                'nama_lengkap'             => $cfg['nama'],
                'tempat_lahir'             => $cfg['kota'],
                'tgl_lahir'                => '2006-08-' . sprintf('%02d', ($num % 25) + 1),
                'alamat_domisili'          => $cfg['alamat'],
                'no_whatsapp'              => '08990001' . sprintf('%03d', $num),
                'no_whatsapp_wali'         => '08990002' . sprintf('%03d', $num),
                'fakultas'                 => $cfg['fakultas'],
                'program_studi'            => $cfg['prodi'],
                'jalur_masuk'              => $cfg['jalur'],
                'semester'                 => $sem,
                'pernah_mukim'             => $mukim,
                'nama_ayah'                => 'Ayah ' . explode(' ', $cfg['nama'])[0],
                'pekerjaan_ayah'           => ($num % 2 === 0) ? 'PNS' : 'Petani',
                'nama_ibu'                 => 'Ibu ' . explode(' ', $cfg['nama'])[0],
                'pekerjaan_ibu'            => ($num % 2 === 0) ? 'Pedagang' : 'Ibu Rumah Tangga',
                'bahasa_arab'              => ($num % 2 === 0) ? 'Dasar' : 'Menengah',
                'bahasa_inggris'           => ($num % 2 === 0) ? 'Menengah' : 'Dasar',
                'baca_alquran'             => $cfg['baca'],
                'hafalan_alquran'          => $cfg['hafalan'],
                'prestasi'                 => ($num % 4 === 0) ? 'Juara 1 Lomba Kaligrafi' : null,
                'va'                       => $vaData,
                'pembayaran'               => $pembayaranData,
                'pembatalan'               => $batalData,
            ];
        }

        return $list;
    }
}
