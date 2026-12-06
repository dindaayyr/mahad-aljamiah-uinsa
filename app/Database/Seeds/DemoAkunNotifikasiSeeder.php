<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Menyiapkan beberapa akun demo yang bisa langsung dipakai login untuk menunjukkan notifikasi:
 *  - 2 akun Gelombang I (Mukim Resmi): riwayat pengingat pelunasan + Pembayaran Diterima + Lunas
 *  - 1 akun Gelombang II (Lunas): Pembayaran Diterima + Lunas
 *  - 2 akun Gelombang II (Slot Tentatif): Pembayaran Diterima (DP); pengingat pelunasan muncul otomatis saat login
 *
 * Aman dijalankan berulang (notifikasi tidak ganda). Menyetel ulang kata sandi akun yang dipilih.
 * Jalankan: php spark db:seed DemoAkunNotifikasiSeeder
 */
class DemoAkunNotifikasiSeeder extends Seeder
{
    private const PASSWORD = 'Demo2026!';

    public function run(): void
    {
        if (! $this->db->tableExists('notifikasi_sistem') || ! $this->db->tableExists('notifikasi_pengingat')) {
            CLI::error('Tabel notifikasi belum ada. Jalankan dulu: php spark migrate');

            return;
        }

        $pilihan = array_merge(
            $this->ambil(1, 'MUKIM_RESMI', 2),
            $this->ambil(2, 'LUNAS', 1),
            $this->ambil(2, 'SLOT_TENTATIF', 2)
        );

        if ($pilihan === []) {
            CLI::error('Tidak ada pendaftar demo yang cocok di database.');

            return;
        }

        $hash  = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
        $tabel = [];

        foreach ($pilihan as $p) {
            $this->db->table('pengguna')
                ->where('id_pengguna', (int) $p['id_pengguna'])
                ->update(['password_hash' => $hash, 'status_aktif' => 1]);

            $jumlah = $this->buatNotifikasiPembayaran($p);
            if ((int) $p['gelombang_ke'] === 1) {
                $jumlah += $this->buatRiwayatPengingat($p);
            }

            $tabel[] = [
                'Gelombang ' . $p['gelombang_ke'],
                (string) $p['status_pendaftaran'],
                (string) $p['nama_lengkap'],
                (string) $p['email'],
                self::PASSWORD,
                $jumlah . ' baru',
            ];
        }

        CLI::write('Akun demo siap dipakai login:', 'green');
        CLI::table($tabel, ['Gelombang', 'Status', 'Nama', 'Email', 'Kata sandi', 'Notifikasi']);
    }

    /** @return list<array<string,mixed>> */
    private function ambil(int $gelombangKe, string $status, int $jumlah): array
    {
        return $this->db->table('pendaftaran p')
            ->select('p.id_pendaftaran, p.nomor_registrasi, p.skema_pembayaran, p.status_pendaftaran, p.waktu_lunas, pr.gelombang_ke, pr.tgl_tenggat_pelunasan, m.nama_lengkap, pg.id_pengguna, pg.email')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->where('pr.gelombang_ke', $gelombangKe)
            ->where('p.status_pendaftaran', $status)
            ->where('p.is_simulasi', 0)
            ->orderBy("(p.skema_pembayaran = 'ANGSUR_2_KALI')", 'DESC', false)
            ->orderBy('p.id_pendaftaran', 'ASC')
            ->limit($jumlah)
            ->get()
            ->getResultArray();
    }

    private function buatNotifikasiPembayaran(array $p): int
    {
        $idPendaftaran = (int) $p['id_pendaftaran'];
        $baru = 0;

        $bayar = $this->db->table('pembayaran pb')
            ->select('pb.id_pembayaran, pb.nominal, pb.waktu_bayar, pb.waktu_verifikasi')
            ->join('virtual_account v', 'v.id_va = pb.id_va')
            ->where('v.id_pendaftaran', $idPendaftaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->orderBy('pb.waktu_bayar', 'ASC')
            ->get()
            ->getResultArray();

        $waktuTerakhir = date('Y-m-d H:i:s');
        foreach ($bayar as $b) {
            $waktu = (string) ($b['waktu_verifikasi'] ?: $b['waktu_bayar'] ?: $waktuTerakhir);
            $waktuTerakhir = $waktu;
            $baru += $this->sisip('notifikasi_sistem', [
                'id_pengguna'    => (int) $p['id_pengguna'],
                'id_pendaftaran' => $idPendaftaran,
                'jenis'          => 'PEMBAYARAN_DITERIMA',
                'kunci'          => (string) $b['id_pembayaran'],
                'judul'          => 'Pembayaran Diterima',
                'pesan'          => 'Pembayaran Rp ' . number_format((float) $b['nominal'], 0, ',', '.') . ' melalui Virtual Account BCA telah kami terima dan terverifikasi.',
                'level'          => 'info',
                'sudah_dibaca'   => 0,
                'waktu_dibuat'   => $waktu,
            ]);
        }

        if (in_array((string) $p['status_pendaftaran'], ['LUNAS', 'MUKIM_RESMI'], true)) {
            $baru += $this->sisip('notifikasi_sistem', [
                'id_pengguna'    => (int) $p['id_pengguna'],
                'id_pendaftaran' => $idPendaftaran,
                'jenis'          => 'LUNAS',
                'kunci'          => 'lunas',
                'judul'          => 'Pembayaran Lunas',
                'pesan'          => 'Selamat, tagihan Anda sudah lunas. Tautan grup WhatsApp dan dokumen resmi tersedia di halaman Status & Pembayaran.',
                'level'          => 'info',
                'sudah_dibaca'   => 0,
                'waktu_dibuat'   => (string) ($p['waktu_lunas'] ?: $waktuTerakhir),
            ]);
        }

        return $baru;
    }

    /** Riwayat pengingat pelunasan H-7 (sudah dibaca) dan H-3 (belum dibaca) untuk akun yang kemudian melunasi. */
    private function buatRiwayatPengingat(array $p): int
    {
        $baru = 0;
        $tenggat = (string) $p['tgl_tenggat_pelunasan'];
        foreach ([7 => 1, 3 => 0] as $tahap => $sudahDibaca) {
            $tglPengingat = date('Y-m-d', strtotime($tenggat . " -{$tahap} days"));
            $baru += $this->sisip('notifikasi_pengingat', [
                'id_pengguna'    => (int) $p['id_pengguna'],
                'id_pendaftaran' => (int) $p['id_pendaftaran'],
                'jenis'          => 'PENGINGAT_PELUNASAN',
                'tahap'          => $tahap,
                'tgl_tenggat'    => $tenggat,
                'tgl_pengingat'  => $tglPengingat,
                'sudah_dibaca'   => $sudahDibaca,
                'waktu_dibuat'   => $tglPengingat . ' 08:00:00',
                'waktu_dibaca'   => $sudahDibaca ? $tglPengingat . ' 09:30:00' : null,
            ]);
        }

        return $baru;
    }

    private function sisip(string $tabel, array $data): int
    {
        $this->db->table($tabel)->ignore(true)->insert($data);

        return $this->db->affectedRows() > 0 ? 1 : 0;
    }
}
