<?php

use App\Libraries\NotifikasiService;

if (! function_exists('format_tanggal_indonesia')) {
    /**
     * Contoh: 2026-12-05 => "5 Desember 2026".
     */
    function format_tanggal_indonesia(?string $tanggal): string
    {
        if ($tanggal === null || $tanggal === '' || strtotime($tanggal) === false) {
            return '-';
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $ts = strtotime($tanggal);

        return (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

if (! function_exists('jumlah_notifikasi_belum_dibaca')) {
    /**
     * Jumlah notifikasi belum dibaca untuk ikon lonceng. Hanya untuk Mahasantri
     * yang sedang login; nilai 0 bagi peran lain. Gagal diam-diam agar halaman
     * tidak error bila migration belum dijalankan.
     */
    function jumlah_notifikasi_belum_dibaca(): int
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $session = session();
        if (! $session->get('isLoggedIn') || strtoupper((string) $session->get('peran')) !== 'MAHASANTRI') {
            return $cache = 0;
        }

        try {
            $service    = new NotifikasiService();
            $idPengguna = (int) $session->get('id_pengguna');
            $service->sinkronkanPengingat($idPengguna);

            return $cache = $service->hitungBelumDibaca($idPengguna);
        } catch (\Throwable $exception) {
            log_message('error', 'Gagal memuat jumlah notifikasi: {reason}', ['reason' => $exception->getMessage()]);

            return $cache = 0;
        }
    }
}
