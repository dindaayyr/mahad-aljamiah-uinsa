<?php

namespace App\Models;

use CodeIgniter\Model;

class NotifikasiEmailModel extends Model
{
    protected $table            = 'notifikasi_email';
    protected $primaryKey       = 'id_notifikasi';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'id_pendaftaran',
        'jenis_notifikasi',
        'kanal',
        'email_tujuan',
        'subjek',
        'isi_pesan',
        'status_kirim',
        'sudah_dibaca',
        'waktu_dibuat',
        'waktu_kirim',
    ];
    protected $useTimestamps = false;
}