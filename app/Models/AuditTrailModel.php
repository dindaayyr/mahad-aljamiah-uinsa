<?php

namespace App\Models;

use CodeIgniter\Model;

class AuditTrailModel extends Model
{
    protected $table            = 'audit_trail';
    protected $primaryKey       = 'id_audit';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'aktor',
        'aksi',
        'nama_tabel',
        'objek',
        'id_rekaman',
        'detail',
        'nilai_lama',
        'nilai_baru',
        'alamat_ip',
        'waktu',
    ];
    protected $useTimestamps = false;

    public function update($id = null, $row = null): bool
    {
        return false;
    }

    public function delete($id = null, bool $purge = false)
    {
        return false;
    }
}