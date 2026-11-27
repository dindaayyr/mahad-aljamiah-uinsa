<?php

namespace App\Models;

use CodeIgniter\Model;

class TokenResetPasswordModel extends Model
{
    protected $table            = 'token_reset_password';
    protected $primaryKey       = 'id_token';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $allowedFields    = [
        'id_pengguna',
        'token_hash',
        'waktu_kedaluwarsa',
        'waktu_digunakan',
        'dibuat_pada',
    ];
    protected $useTimestamps = false;
}