<?php

namespace App\Controllers;

use App\Libraries\NotifikasiService;

class NotifikasiController extends BaseController
{
    protected NotifikasiService $notifikasi;

    public function __construct()
    {
        helper('notifikasi');
        $this->notifikasi = new NotifikasiService();
    }

    public function index()
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $this->notifikasi->sinkronkanPengingat($idPengguna);

        $daftar = $this->notifikasi->daftar($idPengguna);
        $daftarSistem = $this->notifikasi->daftarSistem($idPengguna);

        return view('mahasantri/notifikasi', [
            'title'          => 'Notifikasi - Portal Mahasantri',
            'daftar'         => $daftar,
            'daftarSistem'   => $daftarSistem,
            'belumDibaca'    => count(array_filter($daftar, static fn (array $n): bool => ! $n['sudah_dibaca'] && $n['aktif']))
                + count(array_filter($daftarSistem, static fn (array $n): bool => (int) $n['sudah_dibaca'] === 0)),
            'konteks'        => $this->notifikasi->konteksPelunasan($idPengguna),
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca, lalu arahkan ke halaman pembayaran.
     */
    public function buka(int $idNotifikasi)
    {
        $idPengguna = (int) session()->get('id_pengguna');

        if (! $this->notifikasi->tandaiDibaca($idPengguna, $idNotifikasi)) {
            return redirect()->to('mahasantri/notifikasi')->with('error', 'Notifikasi tidak ditemukan.');
        }

        return redirect()->to('mahasantri/status-pembayaran');
    }

    /** Tandai satu notifikasi sistem sebagai dibaca (POST). */
    public function bacaSistem(int $idNotifikasi)
    {
        $idPengguna = (int) session()->get('id_pengguna');
        if (! $this->notifikasi->tandaiSistemDibaca($idPengguna, $idNotifikasi)) {
            return redirect()->to('mahasantri/notifikasi')->with('error', 'Notifikasi tidak ditemukan.');
        }

        return redirect()->to('mahasantri/notifikasi');
    }

    public function bacaSemua()
    {
        $this->notifikasi->tandaiSemuaDibaca((int) session()->get('id_pengguna'));

        return redirect()->to('mahasantri/notifikasi')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
