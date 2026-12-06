<?php

namespace App\Libraries;

use App\Models\NotifikasiPengingatModel;
use CodeIgniter\Database\BaseConnection;

/**
 * Notifikasi dalam aplikasi untuk Mahasantri (tanpa email).
 *
 * Pengingat pelunasan dibuat otomatis ketika Mahasantri membuka portal, jadi
 * tidak membutuhkan cron/scheduler. Pengingat hanya berlaku bagi pendaftar
 * berstatus SLOT_TENTATIF (sudah DP, belum lunas) pada tahap H-7, H-3, H-1,
 * dan H-0 (hari tenggat). Satu pengingat per tahap per pendaftaran.
 */
class NotifikasiService
{
    public const JENIS_PELUNASAN = 'PENGINGAT_PELUNASAN';

    /** Tahap pengingat, dalam hari sebelum tenggat pelunasan. */
    public const TAHAP = [7, 3, 1, 0];

    protected BaseConnection $db;
    protected NotifikasiPengingatModel $model;

    public function __construct()
    {
        helper('notifikasi');
        $this->db    = \Config\Database::connect();
        $this->model = new NotifikasiPengingatModel();
    }

    /**
     * Tahap pengingat yang berlaku untuk sisa hari tertentu, atau null bila
     * belum memasuki H-7 maupun sudah melewati tenggat.
     *   4..7 hari => 7 | 2..3 hari => 3 | 1 hari => 1 | 0 hari => 0
     */
    public static function tahapUntuk(int $sisaHari): ?int
    {
        if ($sisaHari < 0 || $sisaHari > 7) {
            return null;
        }
        $tahap = null;
        foreach (self::TAHAP as $kandidat) {
            if ($sisaHari <= $kandidat) {
                $tahap = $kandidat;
            }
        }

        return $tahap;
    }

    /**
     * Selisih hari kalender antara hari ini dan tanggal tenggat (zona Asia/Jakarta).
     */
    public static function sisaHari(string $tglTenggat, ?\DateTimeImmutable $hariIni = null): int
    {
        $zona    = new \DateTimeZone('Asia/Jakarta');
        $hariIni = ($hariIni ?? \App\Libraries\Waktu::sekarang())->setTime(0, 0);
        $tenggat = (new \DateTimeImmutable($tglTenggat, $zona))->setTime(0, 0);

        return (int) $hariIni->diff($tenggat)->format('%r%a');
    }

    /**
     * Pendaftaran terbaru milik pengguna beserta data tenggat dan sisa tagihan.
     */
    public function pendaftaranAktif(int $idPengguna): ?array
    {
        $row = $this->db->table('pendaftaran p')
            ->select(
                'p.id_pendaftaran, p.nomor_registrasi, p.status_pendaftaran, p.total_tagihan, p.is_simulasi, '
                . 'pr.tgl_tenggat_pelunasan, pr.nama_periode, '
                . '(SELECT COALESCE(SUM(pb.nominal), 0) FROM pembayaran pb '
                . 'JOIN virtual_account v ON v.id_va = pb.id_va '
                . "WHERE v.id_pendaftaran = p.id_pendaftaran AND pb.status_pembayaran = 'TERVERIFIKASI') AS total_terbayar",
                false
            )
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->where('m.id_pengguna', $idPengguna)
            ->orderBy('p.id_pendaftaran', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Buat pengingat untuk tahap yang sedang berlaku (idempoten).
     */
    public function sinkronkanPengingat(int $idPengguna): void
    {
        $pendaftaran = $this->pendaftaranAktif($idPengguna);
        if (! $pendaftaran
            || $pendaftaran['status_pendaftaran'] !== 'SLOT_TENTATIF'
            || (int) $pendaftaran['is_simulasi'] === 1
            || empty($pendaftaran['tgl_tenggat_pelunasan'])
        ) {
            return;
        }

        $tenggat = (string) $pendaftaran['tgl_tenggat_pelunasan'];
        $tahap   = self::tahapUntuk(self::sisaHari($tenggat));
        if ($tahap === null) {
            return;
        }

        $this->db->table('notifikasi_pengingat')->ignore(true)->insert([
            'id_pengguna'    => $idPengguna,
            'id_pendaftaran' => (int) $pendaftaran['id_pendaftaran'],
            'jenis'          => self::JENIS_PELUNASAN,
            'tahap'          => $tahap,
            'tgl_tenggat'    => $tenggat,
            'tgl_pengingat'  => (new \DateTimeImmutable($tenggat))->modify('-' . $tahap . ' days')->format('Y-m-d'),
            'sudah_dibaca'   => 0,
            'waktu_dibuat'   => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Jumlah pengingat belum dibaca yang masih relevan (pendaftaran masih SLOT_TENTATIF).
     */
    public function hitungBelumDibaca(int $idPengguna): int
    {
        $jumlah = $this->hitungPengingatBelumDibaca($idPengguna);
        try {
            $jumlah += (int) $this->db->table('notifikasi_sistem')
                ->where('id_pengguna', $idPengguna)
                ->where('sudah_dibaca', 0)
                ->countAllResults();
        } catch (\Throwable $e) {
            // Tabel notifikasi_sistem belum ada (migration belum dijalankan): abaikan.
        }

        return $jumlah;
    }

    /**
     * Mencatat notifikasi sistem (pembayaran diterima, lunas, dibatalkan otomatis).
     * Idempoten per (pendaftaran, jenis, kunci) dan tidak pernah melempar error ke pemanggil.
     */
    public function catat(int $idPendaftaran, string $jenis, string $kunci, string $judul, string $pesan, string $level = 'info'): void
    {
        try {
            $row = $this->db->table('pendaftaran p')
                ->select('m.id_pengguna')
                ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
                ->where('p.id_pendaftaran', $idPendaftaran)
                ->get()
                ->getRowArray();
            if (! $row) {
                return;
            }

            $this->db->table('notifikasi_sistem')->ignore(true)->insert([
                'id_pengguna'    => (int) $row['id_pengguna'],
                'id_pendaftaran' => $idPendaftaran,
                'jenis'          => $jenis,
                'kunci'          => substr($kunci, 0, 64),
                'judul'          => $judul,
                'pesan'          => substr($pesan, 0, 255),
                'level'          => $level,
                'sudah_dibaca'   => 0,
                'waktu_dibuat'   => \App\Libraries\Waktu::stempel(),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat notifikasi {jenis}: {reason}', ['jenis' => $jenis, 'reason' => $e->getMessage()]);
        }
    }

    /** @return list<array<string,mixed>> */
    public function daftarSistem(int $idPengguna): array
    {
        try {
            return $this->db->table('notifikasi_sistem')
                ->where('id_pengguna', $idPengguna)
                ->orderBy('id_notifikasi', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function tandaiSistemDibaca(int $idPengguna, int $idNotifikasi): bool
    {
        $this->db->table('notifikasi_sistem')
            ->where('id_notifikasi', $idNotifikasi)
            ->where('id_pengguna', $idPengguna)
            ->where('sudah_dibaca', 0)
            ->update(['sudah_dibaca' => 1, 'waktu_dibaca' => \App\Libraries\Waktu::stempel()]);

        return $this->db->table('notifikasi_sistem')
            ->where('id_notifikasi', $idNotifikasi)
            ->where('id_pengguna', $idPengguna)
            ->countAllResults() > 0;
    }

    private function hitungPengingatBelumDibaca(int $idPengguna): int
    {
        return (int) $this->db->table('notifikasi_pengingat n')
            ->join('pendaftaran p', 'p.id_pendaftaran = n.id_pendaftaran')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->where('n.tgl_tenggat = pr.tgl_tenggat_pelunasan', null, false)
            ->where('n.id_pengguna', $idPengguna)
            ->where('n.sudah_dibaca', 0)
            ->where('p.status_pendaftaran', 'SLOT_TENTATIF')
            ->countAllResults();
    }

    /**
     * Daftar notifikasi terbaru lebih dulu, lengkap dengan teks siap tampil.
     *
     * @return list<array<string,mixed>>
     */
    public function daftar(int $idPengguna): array
    {
        $rows = $this->db->table('notifikasi_pengingat n')
            ->select(
                'n.*, p.nomor_registrasi, p.status_pendaftaran, p.total_tagihan, '
                . '(SELECT COALESCE(SUM(pb.nominal), 0) FROM pembayaran pb '
                . 'JOIN virtual_account v ON v.id_va = pb.id_va '
                . "WHERE v.id_pendaftaran = p.id_pendaftaran AND pb.status_pembayaran = 'TERVERIFIKASI') AS total_terbayar",
                false
            )
            ->join('pendaftaran p', 'p.id_pendaftaran = n.id_pendaftaran')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            // Pengingat dari tenggat lama (setelah Pengurus mengubah jadwal) tidak ditampilkan.
            ->where('n.tgl_tenggat = pr.tgl_tenggat_pelunasan', null, false)
            ->where('n.id_pengguna', $idPengguna)
            ->orderBy('n.tgl_pengingat', 'DESC')
            ->orderBy('n.id_notifikasi', 'DESC')
            ->get()
            ->getResultArray();

        return array_map([$this, 'susunTampilan'], $rows);
    }

    public function tandaiDibaca(int $idPengguna, int $idNotifikasi): bool
    {
        $this->db->table('notifikasi_pengingat')
            ->where('id_notifikasi', $idNotifikasi)
            ->where('id_pengguna', $idPengguna)
            ->where('sudah_dibaca', 0)
            ->update(['sudah_dibaca' => 1, 'waktu_dibaca' => date('Y-m-d H:i:s')]);

        return $this->db->table('notifikasi_pengingat')
            ->where('id_notifikasi', $idNotifikasi)
            ->where('id_pengguna', $idPengguna)
            ->countAllResults() > 0;
    }

    public function tandaiSemuaDibaca(int $idPengguna): int
    {
        $this->db->table('notifikasi_pengingat')
            ->where('id_pengguna', $idPengguna)
            ->where('sudah_dibaca', 0)
            ->update(['sudah_dibaca' => 1, 'waktu_dibaca' => date('Y-m-d H:i:s')]);
        $jumlah = $this->db->affectedRows();

        try {
            $this->db->table('notifikasi_sistem')
                ->where('id_pengguna', $idPengguna)
                ->where('sudah_dibaca', 0)
                ->update(['sudah_dibaca' => 1, 'waktu_dibaca' => date('Y-m-d H:i:s')]);
            $jumlah += $this->db->affectedRows();
        } catch (\Throwable $e) {
            // abaikan bila tabel belum ada
        }

        return $jumlah;
    }

    /**
     * Ringkasan untuk kartu info di halaman notifikasi: tenggat, sisa hari,
     * sisa tagihan, dan tanggal pengingat berikutnya (bila ada).
     */
    public function konteksPelunasan(int $idPengguna): ?array
    {
        $p = $this->pendaftaranAktif($idPengguna);
        if (! $p || $p['status_pendaftaran'] !== 'SLOT_TENTATIF' || empty($p['tgl_tenggat_pelunasan'])) {
            return null;
        }

        $tenggat  = (string) $p['tgl_tenggat_pelunasan'];
        $sisaHari = self::sisaHari($tenggat);
        $berikut  = null;
        if ($sisaHari > 7) {
            $berikut = (new \DateTimeImmutable($tenggat))->modify('-7 days')->format('Y-m-d');
        }

        return [
            'nomor_registrasi' => (string) $p['nomor_registrasi'],
            'tgl_tenggat'      => $tenggat,
            'sisa_hari'        => $sisaHari,
            'sisa_tagihan'     => max(0.0, (float) $p['total_tagihan'] - (float) $p['total_terbayar']),
            'pengingat_berikutnya' => $berikut,
        ];
    }

    /**
     * Teks, tingkat urgensi, dan status keberlakuan satu notifikasi.
     */
    private function susunTampilan(array $row): array
    {
        $tahap     = (int) $row['tahap'];
        $tenggat   = (string) $row['tgl_tenggat'];
        $sisaTagih = max(0.0, (float) $row['total_tagihan'] - (float) $row['total_terbayar']);
        $aktif     = $row['status_pendaftaran'] === 'SLOT_TENTATIF';
        $sisaHari  = self::sisaHari($tenggat);

        $label = $tahap === 0 ? 'H-0' : 'H-' . $tahap;
        $judul = match ($tahap) {
            0       => 'Hari Ini Batas Pelunasan',
            1       => 'Pengingat Pelunasan H-1',
            default => 'Pengingat Pelunasan ' . $label,
        };
        $level = match ($tahap) {
            7       => 'info',
            3       => 'warning',
            default => 'danger',
        };

        $tanggal = format_tanggal_indonesia($tenggat);
        $pesan   = match ($tahap) {
            7       => "Batas pelunasan Ma'had jatuh pada {$tanggal}, tujuh hari lagi.",
            3       => "Batas pelunasan Ma'had jatuh pada {$tanggal}, tiga hari lagi.",
            1       => "Besok ({$tanggal}) adalah batas pelunasan Ma'had.",
            default => "Hari ini ({$tanggal}) adalah batas pelunasan Ma'had.",
        };
        $pesan .= ' Selesaikan pelunasan agar slot Anda tidak dilepas dan pendaftaran tidak dibatalkan otomatis.';

        if (! $aktif) {
            $keterangan = $row['status_pendaftaran'] === 'DIBATALKAN'
                ? 'Pendaftaran telah dibatalkan.'
                : 'Pembayaran Anda sudah selesai; pengingat ini tidak berlaku lagi.';
        } else {
            $keterangan = null;
        }

        return [
            'id_notifikasi'    => (int) $row['id_notifikasi'],
            'waktu_dibuat'     => (string) $row['waktu_dibuat'],
            'tahap'            => $tahap,
            'label'            => $label,
            'judul'            => $judul,
            'pesan'            => $pesan,
            'level'            => $aktif ? $level : 'neutral',
            'aktif'            => $aktif,
            'keterangan'       => $keterangan,
            'sudah_dibaca'     => (bool) $row['sudah_dibaca'],
            'nomor_registrasi' => (string) $row['nomor_registrasi'],
            'tgl_tenggat'      => $tenggat,
            'tgl_pengingat'    => (string) $row['tgl_pengingat'],
            'sisa_hari'        => $sisaHari,
            'sisa_tagihan'     => $sisaTagih,
        ];
    }
}
