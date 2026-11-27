<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public const IDLE_TIMEOUT_SECONDS = 1800; // 30 menit sesuai SDD 1.3 & 1.4.3

    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (! $session->get('isLoggedIn') || ! $session->get('id_pengguna')) {
            $session->setFlashdata('error', 'Silakan masuk terlebih dahulu menggunakan email dan kata sandi Anda.');
            return redirect()->to('/login');
        }

        $lastActivity = (int) ($session->get('last_activity') ?? 0);
        $now = time();

        if ($lastActivity > 0 && ($now - $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
            $session->remove(['isLoggedIn', 'id_pengguna', 'email', 'peran', 'nama_lengkap', 'last_activity']);
            $session->setFlashdata('warning', 'Sesi Anda telah berakhir otomatis setelah 30 menit tidak aktif. Silakan masuk kembali (draf formulir Anda tetap aman tersimpan).');
            return redirect()->to('/login');
        }

        $session->set('last_activity', $now);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}