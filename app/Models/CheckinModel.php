<?php

namespace App\Models;

use CodeIgniter\Model;

class CheckinModel extends Model
{
    protected $table            = 'checkin';
    protected $primaryKey       = 'id_checkin';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pendaftaran',
        'id_pengurus',
        'dok_bukti_pendaftaran',
        'dok_surat_pernyataan',
        'dok_bukti_pembayaran',
        'dok_pasfoto',
        'waktu_checkin',
    ];
    protected $useTimestamps = false;
}