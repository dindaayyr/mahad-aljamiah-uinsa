<?php

namespace App\Libraries;

use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;

class PembayaranService
{
    protected BaseConnection $db;
    protected PembayaranModel $pembayaranModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaService $kuotaService;
    protected AuditService $audit;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->pembayaranModel = new PembayaranModel();
        $this->pendaftaranModel = new PendaftaranModel();
        $this->periodeModel = new PeriodePendaftaranModel();
        $this->kuotaService = new KuotaService();
        $this->audit = new AuditService();
    }

    public function jalankanPembatalanOtomatis(?int $idPeriode = null): int
    {
        return $this->kuotaService->prosesPembatalanOtomatis($idPeriode);
    }

    public function isAngsuranTersedia(array $periode): bool
    {
        $tanggalBatas = (string) ($periode['tgl_tenggat_pelunasan'] ?? '');
        if ($tanggalBatas === '' && ! empty($periode['tgl_tutup'])) {
            $tanggalBatas = date('Y-m-d', strtotime((string) $periode['tgl_tutup'] . ' -3 days'));
        }

        if ($tanggalBatas === '') {
            return false;
        }

        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        return $today < $tanggalBatas;
    }

    public function getRingkasanTagihan(int $idPendaftaran): ?array
    {
        $pendaftaran = $this->db->table('pendaftaran p')
            ->select('p.*, pr.biaya_dp_minimal, pr.tgl_tutup, pr.tgl_tenggat_pelunasan')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->where('p.id_pendaftaran', $idPendaftaran)
            ->get()
            ->getRowArray();

        if (! $pendaftaran) {
            return null;
        }

        $totalTagihan = (float) $pendaftaran['total_tagihan'];
        $totalTerbayar = $this->pembayaranModel->getTotalTerverifikasiByPendaftaran($idPendaftaran);
        $sisaTagihan = max(0.0, $totalTagihan - $totalTerbayar);
        $nominalTagihan = 0.0;
        $jenisTagihan = null;
        $status = (string) $pendaftaran['status_pendaftaran'];
        $skema = (string) ($pendaftaran['skema_pembayaran'] ?? '');

        if ($status === 'TERDAFTAR' && $skema === 'LUNAS') {
            $nominalTagihan = $sisaTagihan;
            $jenisTagihan = 'LUNAS_PENUH';
        } elseif ($status === 'TERDAFTAR' && $skema === 'ANGSUR_2_KALI') {
            $nominalTagihan = max(0.0, (float) $pendaftaran['biaya_dp_minimal'] - $totalTerbayar);
            $jenisTagihan = 'DP_TENTATIF';
        } elseif ($status === 'SLOT_TENTATIF') {
            $nominalTagihan = $sisaTagihan;
            $jenisTagihan = 'PELUNASAN';
        }

        return [
            'id_pendaftaran' => $idPendaftaran,
            'status_pendaftaran' => $status,
            'skema_pembayaran' => $skema !== '' ? $skema : null,
            'total_tagihan' => $totalTagihan,
            'total_terbayar' => $totalTerbayar,
            'sisa_tagihan' => $sisaTagihan,
            'nominal_tagihan' => $nominalTagihan,
            'jenis_tagihan' => $jenisTagihan,
            'tgl_tenggat_pelunasan' => $pendaftaran['tgl_tenggat_pelunasan'],
            'tgl_tutup' => $pendaftaran['tgl_tutup'],
        ];
    }

    public function pilihSkemaPembayaran(int $idPendaftaran, string $skema, ?int $idPengguna = null): array
    {
        $skema = strtoupper(trim($skema));
        if (! in_array($skema, ['LUNAS', 'ANGSUR_2_KALI'], true)) {
            return ['ok' => false, 'message' => 'Skema pembayaran tidak dikenal.'];
        }

        $this->db->transBegin();
        $row = $this->db->query(
            'SELECT p.*, pr.tgl_tutup, pr.tgl_tenggat_pelunasan '
            . 'FROM pendaftaran p '
            . 'JOIN periode_pendaftaran pr ON pr.id_periode = p.id_periode '
            . 'WHERE p.id_pendaftaran = ? FOR UPDATE',
            [$idPendaftaran]
        )->getRowArray();

        if (! $row || $row['status_pendaftaran'] !== 'TERDAFTAR') {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Skema hanya dapat dipilih sebelum pembayaran pertama.'];
        }
        if ($this->pembayaranModel->getTotalTerverifikasiByPendaftaran($idPendaftaran) > 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Skema tidak dapat diubah setelah pembayaran terverifikasi.'];
        }
        if ($skema === 'ANGSUR_2_KALI' && ! $this->isAngsuranTersedia($row)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Angsuran tidak tersedia dalam tiga hari terakhir; pilih Bayar Lunas.'];
        }

        $skemaLama = $row['skema_pembayaran'] ?? null;
        $this->pendaftaranModel->update($idPendaftaran, ['skema_pembayaran' => $skema]);
        $this->audit->log(
            'MAHASANTRI',
            'Memilih skema pembayaran',
            'pendaftaran',
            $idPendaftaran,
            "Skema pembayaran {$row['nomor_registrasi']} diubah menjadi {$skema}.",
            ['skema_pembayaran' => $skemaLama],
            ['skema_pembayaran' => $skema],
            $idPengguna
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Gagal menyimpan skema pembayaran.'];
        }

        return ['ok' => true, 'message' => 'Skema pembayaran berhasil disimpan.'];
    }
}
