<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use DateTimeImmutable;
use DateTimeZone;

class MahadInitialSeeder extends Seeder
{
    public function run(): void
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');

        // 1. Akun Pengurus Default
        $existingAdmin = $this->db->table('pengguna')
            ->where('email', 'pengurus@mahad.uinsa.ac.id')
            ->get()
            ->getRowArray();

        if (! $existingAdmin) {
            $this->db->table('pengguna')->insert([
                'email'         => 'pengurus@mahad.uinsa.ac.id',
                'password_hash' => password_hash('PengurusMahad2026!', PASSWORD_DEFAULT),
                'peran'         => 'PENGURUS',
                'status_aktif'  => 1,
                'dibuat_pada'   => $now,
            ]);
            $idPengurusUser = (int) $this->db->insertID();

            $this->db->table('pengurus')->insert([
                'id_pengguna'  => $idPengurusUser,
                'nama_lengkap' => 'Ust. Ahmad Fauzi',
                'jabatan'      => 'Koordinator Pengurus Ma\'had',
            ]);
        }

        // 2. Periode Pendaftaran (Gelombang I & Gelombang II)
        $periods = [
            [
                'nama_periode'         => 'Gelombang I',
                'tahun_ajaran'         => '2026/2027',
                'gelombang_ke'         => 1,
                'tgl_buka'             => '2026-08-16',
                'tgl_tutup'            => '2026-09-10',
                'tgl_buka_pembayaran'  => '2026-08-16',
                'tgl_tutup_pembayaran' => '2026-09-10',
                'tgl_tenggat_pelunasan'=> '2026-09-08',
                'biaya_total'          => 8000000.00,
                'biaya_dp_minimal'     => 5000000.00,
                'kuota_maks_lama'      => 40,
                'link_grup_wa'         => 'https://chat.whatsapp.com/example-mahad-uinsa-2026',
                'status_periode'       => 'DITUTUP',
            ],
            [
                'nama_periode'         => 'Gelombang II',
                'tahun_ajaran'         => '2026/2027',
                'gelombang_ke'         => 2,
                'tgl_buka'             => '2026-11-26',
                'tgl_tutup'            => '2026-12-31',
                'tgl_buka_pembayaran'  => '2026-11-26',
                'tgl_tutup_pembayaran' => '2026-12-31',
                'tgl_tenggat_pelunasan'=> '2026-12-28',
                'biaya_total'          => 8000000.00,
                'biaya_dp_minimal'     => 5000000.00,
                'kuota_maks_lama'      => 40,
                'link_grup_wa'         => 'https://chat.whatsapp.com/example-mahad-uinsa-2026',
                'status_periode'       => $this->statusPeriodeUntukTanggal('2026-11-26', '2026-12-31'),
            ],
        ];

        foreach ($periods as $p) {
            $row = $this->db->table('periode_pendaftaran')
                ->where('tahun_ajaran', $p['tahun_ajaran'])
                ->where('gelombang_ke', $p['gelombang_ke'])
                ->get()
                ->getRowArray();

            if (! $row) {
                $this->db->table('periode_pendaftaran')->insert($p);
                $idPeriode = (int) $this->db->insertID();
            } else {
                $idPeriode = (int) $row['id_periode'];
                $this->db->table('periode_pendaftaran')
                    ->where('id_periode', $idPeriode)
                    ->update($p);
            }

            $kuotaList = [
                ['kategori_pendaftar' => 'BARU', 'jenis_asrama' => 'PUTRA', 'jumlah_kuota' => 150],
                ['kategori_pendaftar' => 'BARU', 'jenis_asrama' => 'PUTRI', 'jumlah_kuota' => 150],
                ['kategori_pendaftar' => 'LAMA', 'jenis_asrama' => 'PUTRA', 'jumlah_kuota' => 20],
                ['kategori_pendaftar' => 'LAMA', 'jenis_asrama' => 'PUTRI', 'jumlah_kuota' => 20],
            ];

            foreach ($kuotaList as $k) {
                $existsKuota = $this->db->table('kuota')
                    ->where('id_periode', $idPeriode)
                    ->where('kategori_pendaftar', $k['kategori_pendaftar'])
                    ->where('jenis_asrama', $k['jenis_asrama'])
                    ->countAllResults();

                if ($existsKuota === 0) {
                    $this->db->table('kuota')->insert([
                        'id_periode'         => $idPeriode,
                        'kategori_pendaftar' => $k['kategori_pendaftar'],
                        'jenis_asrama'       => $k['jenis_asrama'],
                        'jumlah_kuota'       => $k['jumlah_kuota'],
                    ]);
                }
            }
        }

        // 3. Gedung Asrama (Total 340: Putra 170, Putri 170)
        $gedungs = [
            ['kode_gedung' => 'GD-A', 'nama_gedung' => 'Gedung A', 'jenis_asrama' => 'PUTRA', 'jumlah_lantai' => 3, 'kapasitas_total' => 90],
            ['kode_gedung' => 'GD-B', 'nama_gedung' => 'Gedung B', 'jenis_asrama' => 'PUTRA', 'jumlah_lantai' => 4, 'kapasitas_total' => 80],
            ['kode_gedung' => 'GD-C', 'nama_gedung' => 'Gedung C', 'jenis_asrama' => 'PUTRI', 'jumlah_lantai' => 3, 'kapasitas_total' => 90],
            ['kode_gedung' => 'GD-D', 'nama_gedung' => 'Gedung D', 'jenis_asrama' => 'PUTRI', 'jumlah_lantai' => 4, 'kapasitas_total' => 80],
        ];

        $gedungIds = [];
        foreach ($gedungs as $g) {
            $row = $this->db->table('gedung')->where('kode_gedung', $g['kode_gedung'])->get()->getRowArray();
            if (! $row) {
                $this->db->table('gedung')->insert($g);
                $gedungIds[$g['kode_gedung']] = (int) $this->db->insertID();
            } else {
                $gedungIds[$g['kode_gedung']] = (int) $row['id_gedung'];
            }
        }

        // 4. Kamar Awal per Gedung
        $kamars = [
            ['kode_gedung' => 'GD-A', 'nomor_kamar' => 'A-101', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-A', 'nomor_kamar' => 'A-102', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-A', 'nomor_kamar' => 'A-103', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-B', 'nomor_kamar' => 'B-101', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-C', 'nomor_kamar' => 'C-101', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-C', 'nomor_kamar' => 'C-102', 'lantai' => 1, 'kapasitas' => 8],
            ['kode_gedung' => 'GD-D', 'nomor_kamar' => 'D-101', 'lantai' => 1, 'kapasitas' => 8],
        ];

        foreach ($kamars as $km) {
            $idGedung = $gedungIds[$km['kode_gedung']] ?? null;
            if (! $idGedung) {
                continue;
            }
            $existsKamar = $this->db->table('kamar')
                ->where('id_gedung', $idGedung)
                ->where('nomor_kamar', $km['nomor_kamar'])
                ->countAllResults();

            if ($existsKamar === 0) {
                $this->db->table('kamar')->insert([
                    'id_gedung'   => $idGedung,
                    'nomor_kamar' => $km['nomor_kamar'],
                    'lantai'      => $km['lantai'],
                    'kapasitas'   => $km['kapasitas'],
                ]);
            }
        }
    }

    private function statusPeriodeUntukTanggal(string $mulai, string $selesai): string
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        if ($today < $mulai) {
            return 'BELUM_DIBUKA';
        }
        if ($today > $selesai) {
            return 'DITUTUP';
        }
        return 'DIBUKA';
    }

}