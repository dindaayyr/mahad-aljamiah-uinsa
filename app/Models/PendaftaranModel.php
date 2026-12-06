<?php

namespace App\Models;

use CodeIgniter\Model;

class PendaftaranModel extends Model
{
    protected $table            = 'pendaftaran';
    protected $primaryKey       = 'id_pendaftaran';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'nomor_registrasi',
        'id_mahasantri',
        'id_periode',
        'kategori_pendaftar',
        'jenis_asrama',
        'status_beasiswa',
        'setuju_pernyataan',
        'total_tagihan',
        'skema_pembayaran',
        'status_pendaftaran',
        'is_simulasi',
        'waktu_daftar',
        'batas_pembayaran_pertama',
        'waktu_slot_tentatif',
        'waktu_lunas',
        'waktu_mukim_resmi',
        'alasan_tidak_mukim',
        'waktu_tidak_mukim',
    ];
    protected $useTimestamps = false;

    public function getDetailLengkap(int $idPendaftaran): ?array
    {
        $row = $this->db->table('pendaftaran p')
            ->select('p.*, m.nama_lengkap, m.nim, m.tempat_lahir, m.tgl_lahir, m.alamat_domisili, m.no_whatsapp, m.fakultas, m.program_studi, m.jalur_masuk, m.semester, m.pernah_mukim, pg.email, pr.nama_periode, pr.biaya_total, pr.biaya_dp_minimal, pr.tgl_tutup, pr.tgl_tenggat_pelunasan, pr.link_grup_wa, va.id_va, va.status_va, va.nomor_va')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri', 'left')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna', 'left')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode', 'left')
            ->join('virtual_account va', 'va.id_pendaftaran = p.id_pendaftaran', 'left')
            ->where('p.id_pendaftaran', $idPendaftaran)
            ->get()->getRowArray();

        if ($row && ! isset($row['nomor_va'])) {
            $row['nomor_va'] = null;
        }

        return $row ?: null;
    }
}