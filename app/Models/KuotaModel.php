<?php

namespace App\Models;

use CodeIgniter\Model;

class KuotaModel extends Model
{
    protected $table            = 'kuota';
    protected $primaryKey       = 'id_kuota';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_periode',
        'kategori_pendaftar',
        'jenis_asrama',
        'jumlah_kuota',
    ];
    protected $useTimestamps = false;
}