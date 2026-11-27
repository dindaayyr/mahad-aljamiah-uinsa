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
        $role = strtoupper((string) ($session->get('peran') ?? ''));

        if (! $session->get('isLoggedIn') || $role === '') {
            $session->setFlashdata('error', 'Silakan masuk terlebih dahulu.');
            return redirect()->to('/login');
        }

        $allowedRoles = array_map(static fn ($r) => strtoupper(trim((string) $r)), (array) ($arguments ?? []));

        if (! empty($allowedRoles) && ! in_array($role, $allowedRoles, true)) {
            return redirect()->to('/akses-ditolak');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}