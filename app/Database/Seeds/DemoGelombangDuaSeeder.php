<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

class DemoGelombangDuaSeeder extends Seeder
{
    public function run(): void
    {
        if (! $this->db->fieldExists('is_simulasi', 'pendaftaran')) {
            throw new RuntimeException('Run the placement and wave migration before this demo seeder.');
        }

        $periode = $this->db->table('periode_pendaftaran')
            ->where('tahun_ajaran', '2026/2027')
            ->where('gelombang_ke', 2)
            ->get()
            ->getRowArray();

        if (! $periode) {
            throw new RuntimeException('Gelombang II TA 2026/2027 was not found.');
        }

        $pendaftarAsli = $this->db->table('pendaftaran')
            ->where('id_periode', (int) $periode['id_periode'])
            ->where('is_simulasi', 0)
            ->countAllResults();
        if ($pendaftarAsli > 0) {
            return;
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
        $waktuDaftar = $now->format('Y-m-d H:i:s');
        $batasBayar = $now->modify('+24 hours')->format('Y-m-d H:i:s');
        $simulasi = [
            ['nomor' => 1, 'asrama' => 'PUTRA'],
            ['nomor' => 2, 'asrama' => 'PUTRI'],
            ['nomor' => 3, 'asrama' => 'PUTRA'],
        ];

        $this->db->transBegin();
        try {
            foreach ($simulasi as $data) {
                $nomor = (int) $data['nomor'];
                $nama = sprintf('Demo Mahasantri %02d', $nomor);
                $nim = sprintf('SIM-2026-%03d', $nomor);
                $email = sprintf('demo.gelombang2.%02d@mahad-uinsa.invalid', $nomor);
                $user = $this->db->table('pengguna')->where('email', $email)->get()->getRowArray();

                if (! $user) {
                    $this->db->table('pengguna')->insert([
                        'email'         => $email,
                        'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT),
                        'peran'         => 'MAHASANTRI',
                        'status_aktif'  => 0,
                        'dibuat_pada'   => $waktuDaftar,
                    ]);
                    $idPengguna = (int) $this->db->insertID();
                } else {
                    if ($user['peran'] !== 'MAHASANTRI' || (int) $user['status_aktif'] !== 0) {
                        throw new RuntimeException('A reserved demo email is already used by an active or non-student account.');
                    }
                    $idPengguna = (int) $user['id_pengguna'];
                }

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
                    if ($mahasantri['nama_lengkap'] !== $nama || $mahasantri['nim'] !== $nim) {
                        throw new RuntimeException('A reserved demo account is linked to non-demo student data.');
                    }
                    $idMahasantri = (int) $mahasantri['id_mahasantri'];
                }

                $existing = $this->db->table('pendaftaran')
                    ->where('id_mahasantri', $idMahasantri)
                    ->where('id_periode', (int) $periode['id_periode'])
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    if ((int) ($existing['is_simulasi'] ?? 0) !== 1) {
                        throw new RuntimeException('A non-simulation registration already uses a demo account.');
                    }
                    continue;
                }

                $this->db->table('pendaftaran')->insert([
                    'nomor_registrasi'         => sprintf('SIM-2026-G2-%03d', $nomor),
                    'id_mahasantri'            => $idMahasantri,
                    'id_periode'               => (int) $periode['id_periode'],
                    'kategori_pendaftar'       => 'BARU',
                    'jenis_asrama'             => $data['asrama'],
                    'setuju_pernyataan'        => 1,
                    'total_tagihan'            => (float) $periode['biaya_total'],
                    'status_pendaftaran'       => 'TERDAFTAR',
                    'is_simulasi'              => 1,
                    'waktu_daftar'             => $waktuDaftar,
                    'batas_pembayaran_pertama' => $batasBayar,
                ]);
            }
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new RuntimeException('Failed to insert the demo registrations.');
        }

        $this->db->transCommit();
    }
}
