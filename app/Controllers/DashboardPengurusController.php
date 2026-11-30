<?php

namespace App\Controllers;

use App\Libraries\KuotaService;
use App\Libraries\PembayaranService;
use App\Models\AuditTrailModel;
use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;

class DashboardPengurusController extends BaseController
{
    protected PeriodePendaftaranModel $periodeModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PembayaranModel $pembayaranModel;
    protected AuditTrailModel $auditModel;
    protected KuotaService $kuotaService;
    protected PembayaranService $pembayaranService;

    public function __construct()
    {
        $this->periodeModel      = new PeriodePendaftaranModel();
        $this->pendaftaranModel  = new PendaftaranModel();
        $this->pembayaranModel   = new PembayaranModel();
        $this->auditModel        = new AuditTrailModel();
        $this->kuotaService      = new KuotaService();
        $this->pembayaranService = new PembayaranService();
    }

    public function index()
    {
        $this->pembayaranService->jalankanPembatalanOtomatis();

        $periodes = $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $selectedPeriodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $periodeAktif = $selectedPeriodeId > 0
            ? $this->periodeModel->find($selectedPeriodeId)
            : $this->periodeModel->getPeriodeAktif();

        if (! $periodeAktif && ! empty($periodes)) {
            $periodeAktif = end($periodes);
        }

        $idPeriode = $periodeAktif ? (int) $periodeAktif['id_periode'] : 0;

        $totalPendaftar = (int) $this->pendaftaranModel
            ->where('id_periode', $idPeriode)
            ->countAllResults();

        $danaMasukRow = $this->pembayaranModel
            ->select('COALESCE(SUM(pembayaran.nominal), 0) AS total')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = virtual_account.id_pendaftaran', 'inner')
            ->where('pendaftaran.id_periode', $idPeriode)
            ->where('pembayaran.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();

        $danaMasuk = (float) ($danaMasukRow['total'] ?? 0);

        $jumlahTentatif = (int) $this->pendaftaranModel
            ->where('id_periode', $idPeriode)
            ->where('status_pendaftaran', 'SLOT_TENTATIF')
            ->countAllResults();

        $pembayaranService = new \App\Libraries\PembayaranService();
        $sisaTagihan = $pembayaranService->hitungSisaTagihan($idPeriode);

        $kuotaInfo = $this->kuotaService->getRingkasanKuotaPeriode($idPeriode);

        $statuses = ['TERDAFTAR', 'SLOT_TENTATIF', 'LUNAS', 'MUKIM_RESMI', 'TIDAK_MUKIM', 'DIBATALKAN'];
        $distribusiStatus = [];
        foreach ($statuses as $st) {
            $distribusiStatus[$st] = (int) $this->pendaftaranModel
                ->where('id_periode', $idPeriode)
                ->where('status_pendaftaran', $st)
                ->countAllResults();
        }

        $jumlahTerdaftarBelumBayar = $distribusiStatus['TERDAFTAR'] ?? 0;

        // Tren dana masuk per minggu dari transaksi terverifikasi aktual
        $rowsBayar = $this->pembayaranModel
            ->select('pembayaran.nominal, pembayaran.waktu_bayar')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = virtual_account.id_pendaftaran', 'inner')
            ->where('pendaftaran.id_periode', $idPeriode)
            ->where('pembayaran.status_pembayaran', 'TERVERIFIKASI')
            ->orderBy('pembayaran.waktu_bayar', 'ASC')
            ->findAll();

        $trenMingguan = [];
        foreach ($rowsBayar as $b) {
            $mingguKey = date('o-\W\W', strtotime((string) $b['waktu_bayar']));
            $labelMinggu = date('d M', strtotime('monday this week', strtotime((string) $b['waktu_bayar'])))
                . '–'
                . date('d M', strtotime('sunday this week', strtotime((string) $b['waktu_bayar'])));
            if (! isset($trenMingguan[$mingguKey])) {
                $trenMingguan[$mingguKey] = [
                    'label' => $labelMinggu,
                    'total' => 0.0,
                ];
            }
            $trenMingguan[$mingguKey]['total'] += (float) $b['nominal'];
        }

        $aktivitasTerbaru = $this->auditModel
            ->orderBy('waktu', 'DESC')
            ->limit(6)
            ->findAll();

        return view('pengurus/dashboard', [
            'title'                      => 'Dashboard Pengurus - Ma\'had Al-Jami\'ah UINSA',
            'periodes'                   => $periodes,
            'periodeAktif'               => $periodeAktif,
            'waktuData'                  => date('d M Y, H:i') . ' WIB',
            'totalPendaftar'             => $totalPendaftar,
            'danaMasuk'                  => $danaMasuk,
            'sisaTagihan'                => $sisaTagihan,
            'jumlahTentatif'             => $jumlahTentatif,
            'jumlahTerdaftarBelumBayar'  => $jumlahTerdaftarBelumBayar,
            'kuotaInfo'                  => $kuotaInfo,
            'distribusiStatus'           => $distribusiStatus,
            'trenMingguan'               => array_values($trenMingguan),
            'aktivitasTerbaru'           => $aktivitasTerbaru,
        ]);
    }
}