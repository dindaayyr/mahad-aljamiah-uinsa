<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTimeImmutable;
use DateTimeZone;

class PeriodePendaftaranModel extends Model
{
    protected $table            = 'periode_pendaftaran';
    protected $primaryKey       = 'id_periode';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'nama_periode',
        'tahun_ajaran',
        'gelombang_ke',
        'tgl_buka',
        'tgl_tutup',
        'tgl_buka_pembayaran',
        'tgl_tutup_pembayaran',
        'tgl_tenggat_pelunasan',
        'biaya_total',
        'biaya_dp_minimal',
        'kuota_maks_lama',
        'link_grup_wa',
        'status_periode',
    ];
    protected $useTimestamps = false;

    public function getPeriodeAktif(): ?array
    {
        $today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $row = $this->where('status_periode', 'DIBUKA')
            ->where('tgl_buka <=', $today)
            ->where('tgl_tutup >=', $today)
            ->orderBy('tgl_buka', 'DESC')
            ->orderBy('id_periode', 'DESC')
            ->first();
        return $row ?: null;
    }

    /**
     * Mode demo: pendaftaran bisa dilakukan kapan saja.
     * Aktif jika MAHAD_DEMO_MODE=true di .env; bila tidak diatur, aktif di semua
     * lingkungan selain "production" (CI_ENVIRONMENT).
     */
    public static function modeDemoAktif(): bool
    {
        $nilai = env('MAHAD_DEMO_MODE');
        if ($nilai === null || $nilai === '') {
            return ENVIRONMENT !== 'production';
        }

        return filter_var($nilai, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Pada mode demo, jadwal periode digeser otomatis ("bergulir") mengikuti hari ini
     * sehingga selalu ada satu periode terbuka:
     *   tutup = hari ini + MAHAD_DEMO_SISA_HARI (bawaan 30), tenggat pelunasan = tutup - 3 hari.
     * Periode yang dipakai adalah gelombang terkecil pada tahun ajaran terbaru; periode lain
     * yang masih berstatus DIBUKA ditutup. Semua aturan lain (kuota, 24 jam, H-3, status)
     * tetap berjalan seperti biasa. Tidak melakukan apa pun bila mode demo nonaktif.
     */
    public function selaraskanModeDemo(): void
    {
        if (! self::modeDemoAktif()) {
            return;
        }

        $periode = $this->orderBy('tahun_ajaran', 'DESC')
            ->orderBy('gelombang_ke', 'ASC')
            ->first();
        if (! $periode) {
            return;
        }

        $sisaHari = max(0, (int) env('MAHAD_DEMO_SISA_HARI', 30));
        $hariIni  = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));
        $today    = $hariIni->format('Y-m-d');
        $tutup    = $hariIni->modify('+' . $sisaHari . ' days');
        $tenggat  = $tutup->modify('-3 days')->format('Y-m-d');
        $tutup    = $tutup->format('Y-m-d');

        $buka = (string) ($periode['tgl_buka'] ?? '');
        if ($buka === '' || $buka > $today) {
            $buka = $today;
        }

        $baru = [
            'tgl_buka'              => $buka,
            'tgl_tutup'             => $tutup,
            'tgl_buka_pembayaran'   => $buka,
            'tgl_tutup_pembayaran'  => $tutup,
            'tgl_tenggat_pelunasan' => $tenggat,
            'status_periode'        => 'DIBUKA',
        ];

        $berubah = false;
        foreach ($baru as $kolom => $nilai) {
            if ((string) ($periode[$kolom] ?? '') !== $nilai) {
                $berubah = true;
                break;
            }
        }

        $idPeriode = (int) $periode['id_periode'];
        if ($berubah) {
            $this->update($idPeriode, $baru);
        }

        // Pastikan hanya satu periode yang terbuka.
        $this->db->table($this->table)
            ->where('id_periode !=', $idPeriode)
            ->where('status_periode', 'DIBUKA')
            ->update(['status_periode' => 'DITUTUP']);
    }
}
