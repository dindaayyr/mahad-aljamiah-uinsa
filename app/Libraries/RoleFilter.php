<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            return redirect()->to('/login');
        }

        $peranUser = strtoupper((string) $session->get('peran'));
        $allowedRoles = array_map(static fn ($r) => strtoupper(trim((string) $r)), (array) ($arguments ?? []));

        if (! empty($allowedRoles) && ! in_array($peranUser, $allowedRoles, true)) {
            $session->setFlashdata('error', 'Akses Ditolak: Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
            $target = $peranUser === 'PENGURUS' ? '/pengurus/dashboard' : '/mahasantri/status';
            return redirect()->to($target);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}