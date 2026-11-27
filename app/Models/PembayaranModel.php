<?php

namespace App\Models;

use CodeIgniter\Model;

class PembayaranModel extends Model
{
    protected $table            = 'pembayaran';
    protected $primaryKey       = 'id_pembayaran';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_va',
        'id_callback',
        'referensi_transaksi',
        'jenis_pembayaran',
        'kanal_pembayaran',
        'nominal',
        'status_pembayaran',
        'alasan_penolakan',
        'waktu_bayar',
        'waktu_verifikasi',
        'expired_at',
        'payment_instruction_url',
        'gateway_response',
        'gateway_provider',
        'gateway_provider_reference',
        'gateway_payment_code',
        'gateway_redirect_url',
        'gateway_payment_method',
        'gateway_status',
    ];
    protected $useTimestamps = false;

    public function getRiwayatByPendaftaran(int $idPendaftaran): array
    {
        return $this->select('pembayaran.*')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
            ->where('virtual_account.id_pendaftaran', $idPendaftaran)
            ->orderBy('pembayaran.waktu_bayar', 'DESC')
            ->findAll();
    }

    public function getTotalTerverifikasiByPendaftaran(int $idPendaftaran): float
    {
        $row = $this->select('COALESCE(SUM(pembayaran.nominal), 0) AS total')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
            ->where('virtual_account.id_pendaftaran', $idPendaftaran)
            ->where('pembayaran.status_pembayaran', 'TERVERIFIKASI')
            ->first();
        return (float) ($row['total'] ?? 0);
    }
}