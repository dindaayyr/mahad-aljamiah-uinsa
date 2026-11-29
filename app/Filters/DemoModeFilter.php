<?php

namespace App\Filters;

use App\Models\PeriodePendaftaranModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Menjaga satu periode pendaftaran tetap terbuka saat mode demo aktif
 * (lihat PeriodePendaftaranModel::selaraskanModeDemo()). Tidak berpengaruh bila mode demo nonaktif.
 */
class DemoModeFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            (new PeriodePendaftaranModel())->selaraskanModeDemo();
        } catch (\Throwable $e) {
            // Jangan sampai mode demo menghentikan halaman.
            log_message('error', 'Mode demo gagal menyelaraskan periode: ' . $e->getMessage());
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
