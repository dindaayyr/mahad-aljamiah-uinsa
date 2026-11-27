<?php

namespace App\Models;

use CodeIgniter\Model;

class DrafFormulirModel extends Model
{
    protected $table            = 'draf_formulir';
    protected $primaryKey       = 'id_draf';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'id_periode',
        'jalur_pendaftaran',
        'langkah_terakhir',
        'data_draf',
        'diperbarui_pada',
    ];
    protected $useTimestamps = false;
}