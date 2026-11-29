<?php

namespace App\Models;

use CodeIgniter\Model;

class GedungModel extends Model
{
    protected $table            = 'gedung';
    protected $primaryKey       = 'id_gedung';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'kode_gedung',
        'keterangan',
        'nama_gedung',
        'jenis_asrama',
        'jumlah_lantai',
        'kapasitas_total',
        'status_gedung',
    ];
    protected $useTimestamps = false;
}