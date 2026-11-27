<?php

namespace App\Models;

use CodeIgniter\Model;

class VirtualAccountModel extends Model
{
    protected $table            = 'virtual_account';
    protected $primaryKey       = 'id_va';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'nomor_va',
        'status_va',
        'referensi_gateway',
        'waktu_terbit',
        'pesan_error',
    ];
    protected $useTimestamps = false;
}