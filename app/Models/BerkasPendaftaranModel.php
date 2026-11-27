<?php

namespace App\Models;

use CodeIgniter\Model;

class BerkasPendaftaranModel extends Model
{
    protected $table            = 'berkas_pendaftaran';
    protected $primaryKey       = 'id_berkas';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'jenis_berkas',
        'nama_file',
        'path_file',
        'format_file',
        'ukuran_kb',
        'status_validasi',
        'waktu_unggah',
    ];
    protected $useTimestamps = false;
}