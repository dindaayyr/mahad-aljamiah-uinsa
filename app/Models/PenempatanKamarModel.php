<?php

namespace App\Models;

use CodeIgniter\Model;

class PenempatanKamarModel extends Model
{
    protected $table            = 'penempatan_kamar';
    protected $primaryKey       = 'id_penempatan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'id_kamar',
        'id_pengurus',
        'tgl_masuk',
        'tgl_keluar',
        'status_penempatan',
        'keterangan',
    ];
    protected $useTimestamps = false;
}