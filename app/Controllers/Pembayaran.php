<?php

namespace App\Controllers;

class Pembayaran extends BaseController
{
    public function index()
    {
        if (strtoupper((string) session()->get('peran')) === 'PENGURUS') {
            return redirect()->to('/pengurus/pembayaran');
        }

        return redirect()->to('/mahasantri/status-pembayaran');
    }
}
