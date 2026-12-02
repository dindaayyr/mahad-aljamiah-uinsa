<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Fakultas extends BaseConfig
{
    /**
     * Daftar fakultas yang tampil di dropdown pendaftaran.
     * Nilai yang disimpan ke database = teks ini persis.
     */
    public array $daftar = [
        'Adab dan Humaniora',
        'Dakwah dan Komunikasi',
        'Ekonomi dan Bisnis Islam',
        'Psikologi dan Kesehatan',
        'Sains dan Teknologi',
        'Syariah dan Hukum',
        'Tarbiyah dan Ilmu Keguruan',
        'Ushuluddin dan Filsafat',
        'Ilmu Sosial dan Ilmu Politik',
        'Kedokteran',
    ];
}