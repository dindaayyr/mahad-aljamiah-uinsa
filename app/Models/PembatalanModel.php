<?php

namespace App\Models;

use CodeIgniter\Model;

class PembatalanModel extends Model
{
    protected $table            = 'pembatalan';
    protected $primaryKey       = 'id_pembatalan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'id_pengguna',
        'pemicu',
        'alasan',
        'waktu_peringatan_1',
        'waktu_konfirmasi_final',
        'waktu_pembatalan',
        'total_dibayar',
        'nominal_hangus',
    ];
    protected $useTimestamps = false;
}