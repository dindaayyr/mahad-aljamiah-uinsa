<?php

namespace App\Models;

use CodeIgniter\Model;

class DataOrangTuaModel extends Model
{
    protected $table            = 'data_orang_tua';
    protected $primaryKey       = 'id_ortu';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'nama_ayah',
        'pekerjaan_ayah',
        'nama_ibu',
        'pekerjaan_ibu',
        'alamat_orang_tua',
        'sama_dengan_alamat_mahasantri',
        'no_whatsapp_wali',
    ];
    protected $useTimestamps = false;
}