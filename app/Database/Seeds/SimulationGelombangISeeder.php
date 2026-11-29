<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class SimulationGelombangISeeder extends Seeder
{
    public function run(): void
    {
        // Find Gelombang I period for academic year 2026/2027
        $periode = $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 1)
            ->get()
            ->getRowArray();

        if (! $periode) {
            throw new RuntimeException('Gelombang I TA 2026/2027 not found.');
        }
        $idPeriode = (int) $periode['id_periode'];

        // Define target counts per category/asrama
        $targets = [
            ['kategori' => 'BARU', 'asrama' => 'PUTRA', 'target' => 35],
            ['kategori' => 'BARU', 'asrama' => 'PUTRI', 'target' => 42],
            ['kategori' => 'LAMA', 'asrama' => 'PUTRA', 'target' => 8],
            ['kategori' => 'LAMA', 'asrama' => 'PUTRI', 'target' => 6],
        ];

        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
        $batasBayar = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))
            ->modify('+24 hours')
            ->format('Y-m-d H:i:s');

        foreach ($targets as $t) {
            // Existing simulation rows for this category/asrama
            $existing = $this->db->table('pendaftaran')
                ->where('id_periode', $idPeriode)
                ->where('kategori_pendaftar', $t['kategori'])
                ->where('jenis_asrama', $t['asrama'])
                ->where('is_simulasi', 1)
                ->countAllResults();

            $need = $t['target'] - $existing;
            if ($need <= 0) {
                continue; // already satisfied
            }

            for ($i = 1; $i <= $need; $i++) {
                // Build unique identifiers for dummy data
                $seq = $existing + $i; // 1‑based sequence per category
                $email = sprintf('sim-g1-%s-%s-%03d@mahad-uinsa.invalid', $t['kategori'], $t['asrama'], $seq);
                $nim   = sprintf('SIM-2026-%s-%s-%03d', $t['kategori'], $t['asrama'], $seq);
                $nama  = sprintf('Sim Mahasantri %s %s %03d', $t['kategori'], $t['asrama'], $seq);

                // Create or reuse reserved demo user
                $user = $this->db->table('pengguna')
                    ->where('email', $email)
                    ->get()
                    ->getRowArray();

                if (! $user) {
                    $this->db->table('pengguna')->insert([
                        'email'         => $email,
                        'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                        'peran'         => 'MAHASANTRI',
                        'status_aktif'  => 0,
                        'dibuat_pada'   => $now,
                    ]);
                    $idPengguna = (int) $this->db->insertID();
                } else {
                    // Ensure reserved row is still a dummy
                    $idPengguna = (int) $user['id_pengguna'];
                }

                // Create or reuse mahasantri record
                $mahasantri = $this->db->table('mahasantri')
                    ->where('id_pengguna', $idPengguna)
                    ->get()
                    ->getRowArray();

                if (! $mahasantri) {
                    $this->db->table('mahasantri')->insert([
                        'id_pengguna'     => $idPengguna,
                        'nim'             => $nim,
                        'nama_lengkap'    => $nama,
                        'tempat_lahir'    => 'Simulasi',
                        'tgl_lahir'       => '2000-01-01',
                        'alamat_domisili' => 'DATA SIMULASI - BUKAN DATA MAHASISWA',
                        'no_whatsapp'     => '0000000000',
                        'fakultas'        => 'Simulasi',
                        'program_studi'   => 'Data Demo',
                        'jalur_masuk'     => 'REGULER',
                        'semester'        => 1,
                        'pernah_mukim'    => 0,
                    ]);
                    $idMahasantri = (int) $this->db->insertID();
                } else {
                    $idMahasantri = (int) $mahasantri['id_mahasantri'];
                }

                // Insert pendaftaran record (simulation)
                $this->db->table('pendaftaran')->insert([
                    'nomor_registrasi'   => sprintf('SIM-2026-G1-%s-%s-%03d', $t['kategori'], $t['asrama'], $seq),
                    'id_mahasantri'      => $idMahasantri,
                    'id_periode'         => $idPeriode,
                    'kategori_pendaftar' => $t['kategori'],
                    'jenis_asrama'       => $t['asrama'],
                    'setuju_pernyataan'  => 1,
                    'total_tagihan'      => (float) $periode['biaya_total'],
                    'status_pendaftaran' => 'TERDAFTAR',
                    'is_simulasi'        => 1,
                    'waktu_daftar'       => $now,
                    'batas_pembayaran_pertama' => $batasBayar,
                ]);
            }
        }
    }
}
?>
