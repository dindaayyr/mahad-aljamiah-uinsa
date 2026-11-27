<?php

namespace App\Models;

use CodeIgniter\Model;

class MahasantriModel extends Model
{
    protected $table            = 'mahasantri';
    protected $primaryKey       = 'id_mahasantri';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'nim',
        'nama_lengkap',
        'tempat_lahir',
        'tgl_lahir',
        'alamat_domisili',
        'no_whatsapp',
        'fakultas',
        'program_studi',
        'jalur_masuk',
        'semester',
        'pernah_mukim',
    ];
    protected $useTimestamps = false;
}