<?php

namespace App\Controllers;

use App\Libraries\KuotaService;
use App\Models\PeriodePendaftaranModel;

class Home extends BaseController
{
    public function index(): string
    {
        $kuotaService = new KuotaService();
        $periodeModel = new PeriodePendaftaranModel();

        $kuotaService->prosesPembatalanOtomatis();

        $periodeAktif = $kuotaService->getPeriodeAktif();
        $semuaPeriode = $periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        foreach ($semuaPeriode as &$periode) {
            $periode['status_tampilan'] = PeriodePendaftaranModel::getStatusTampilan($periode);
        }
        unset($periode);

        if ($periodeAktif) {
            $periodeAktif['status_tampilan'] = PeriodePendaftaranModel::getStatusTampilan($periodeAktif);
        }

        $ringkasanKuota = $periodeAktif
            ? $kuotaService->getRingkasanKuota((int) $periodeAktif['id_periode'])
            : [];

        $kapasitasGedung = $kuotaService->getKapasitasGedungPerAsrama();

        return view('landing/index', [
            'title'          => 'Beranda - Sistem Informasi Manajemen Pendaftaran & Pembayaran Mahasantri',
            'periodeAktif'   => $periodeAktif,
            'semuaPeriode'   => $semuaPeriode,
            'kuota'          => $ringkasanKuota,
            'kapasitasGedung'=> $kapasitasGedung,
            'waktuUpdate'    => \App\Libraries\Waktu::sekarang()->format('d M Y, H.i') . ' WIB',
        ]);
    }
}