<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            $session->setFlashdata('error', 'Silakan masuk terlebih dahulu menggunakan email dan kata sandi.');
            return redirect()->to('/login');
        }

        // Sesi berakhir otomatis setelah 30 menit (1800 detik) tidak aktif
        $idleLimit = 1800;
        $lastActivity = (int) ($session->get('last_activity') ?? time());
        if ((time() - $lastActivity) > $idleLimit) {
            $session->remove(['is_logged_in', 'id_pengguna', 'email', 'peran', 'nama_tampil', 'last_activity']);
            $session->setFlashdata('error', 'Sesi Anda telah berakhir otomatis karena tidak aktif selama 30 menit. Silakan masuk kembali.');
            return redirect()->to('/login');
        }

        $session->set('last_activity', time());
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}