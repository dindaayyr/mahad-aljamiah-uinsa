<?php

namespace App\Models;

use CodeIgniter\Model;

class NotifikasiPengingatModel extends Model
{
    protected $table            = 'notifikasi_pengingat';
    protected $primaryKey       = 'id_notifikasi';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'id_pendaftaran',
        'jenis',
        'tahap',
        'tgl_tenggat',
        'tgl_pengingat',
        'sudah_dibaca',
        'waktu_dibuat',
        'waktu_dibaca',
    ];
    protected $useTimestamps = false;
}
