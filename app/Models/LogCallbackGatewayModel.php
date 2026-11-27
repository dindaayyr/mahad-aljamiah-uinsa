<?php

namespace App\Models;

use CodeIgniter\Model;

class LogCallbackGatewayModel extends Model
{
    protected $table            = 'log_callback_gateway';
    protected $primaryKey       = 'id_callback';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'nomor_va',
        'referensi_transaksi',
        'nominal',
        'waktu_transaksi',
        'signature',
        'signature_valid',
        'payload',
        'status_proses',
        'keterangan',
        'waktu_terima',
        'provider_event_id',
    ];
    protected $useTimestamps = false;
}