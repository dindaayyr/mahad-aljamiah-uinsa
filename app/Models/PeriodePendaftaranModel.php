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

    public static function getStatusTampilan(array $periode, ?DateTimeImmutable $hariIni = null): string
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $today = ($hariIni ?? new DateTimeImmutable('now', $timezone))
            ->setTimezone($timezone)
            ->format('Y-m-d');
        $mulai = (string) ($periode['tgl_buka'] ?? '');
        $selesai = (string) ($periode['tgl_tutup'] ?? '');
        $statusAdministrasi = strtoupper((string) ($periode['status_periode'] ?? ''));

        if ($statusAdministrasi === 'DITUTUP' || $mulai === '' || $selesai === '' || $mulai > $selesai || $today > $selesai) {
            return 'DITUTUP';
        }

        if ($today < $mulai || $statusAdministrasi !== 'DIBUKA') {
            return 'SEGERA_DIBUKA';
        }

        return 'DIBUKA';
    }
}