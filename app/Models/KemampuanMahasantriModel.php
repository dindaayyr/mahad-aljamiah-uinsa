<?php

namespace App\Models;

use CodeIgniter\Model;

class KemampuanMahasantriModel extends Model
{
    protected $table            = 'kemampuan_mahasantri';
    protected $primaryKey       = 'id_kemampuan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'bahasa_arab',
        'bahasa_inggris',
        'baca_alquran',
        'hafalan_alquran',
        'prestasi',
    ];
    protected $useTimestamps = false;
}