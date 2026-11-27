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
        'nama_gedung',
        'jenis_asrama',
        'jumlah_lantai',
        'kapasitas_total',
    ];
    protected $useTimestamps = false;
}