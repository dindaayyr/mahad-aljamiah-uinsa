<?php

namespace App\Controllers;

use App\Libraries\KuotaService;
use App\Libraries\PembayaranService;
use App\Models\LogCallbackGatewayModel;
use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;

class PembayaranPengurusController extends BaseController
{
    protected PembayaranModel $pembayaranModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaService $kuotaService;
    protected PembayaranService $pembayaranService;

    public function __construct()
    {
        $this->pembayaranModel   = new PembayaranModel();
        $this->pendaftaranModel  = new PendaftaranModel();
        $this->periodeModel      = new PeriodePendaftaranModel();
        $this->kuotaService      = new KuotaService();
        $this->pembayaranService = new PembayaranService();
    }

    public function index()
    {
        $this->pembayaranService->jalankanPembatalanOtomatis();

        $tab         = (string) ($this->request->getGet('tab') ?: 'semua');
        $q           = trim((string) $this->request->getGet('q'));
        $statusTrx   = strtoupper(trim((string) $this->request->getGet('status_trx')));
        $jenisBayar  = strtoupper(trim((string) $this->request->getGet('jenis_bayar')));
        $asrama      = strtoupper(trim((string) $this->request->getGet('jenis_asrama')));
        $periodeAktif = $this->periodeModel->getPeriodeAktif();
        if (! $periodeAktif) {
            $periodeAktif = $this->periodeModel->orderBy('gelombang_ke', 'DESC')->first();
        }
        $idPeriode   = $periodeAktif ? (int) $periodeAktif['id_periode'] : 0;

        $danaMasukRow = $this->pembayaranModel
            ->select('COALESCE(SUM(nominal), 0) AS total')
            ->where('status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();
        $danaMasuk = (float) ($danaMasukRow['total'] ?? 0);

        $jumlahLunas = (int) $this->pendaftaranModel
            ->whereIn('status_pendaftaran', ['LUNAS', 'MUKIM_RESMI'])
            ->countAllResults();

        $jumlahTentatif = (int) $this->pendaftaranModel
            ->where('status_pendaftaran', 'SLOT_TENTATIF')
            ->countAllResults();

        $jumlahTerdaftar = (int) $this->pendaftaranModel
            ->where('status_pendaftaran', 'TERDAFTAR')
            ->countAllResults();

        $jumlahBelumLunas = $jumlahTentatif + $jumlahTerdaftar;
        $sisaTagihan = $jumlahTentatif * 3000000.0;

        $kuotaInfo = $idPeriode > 0 ? $this->kuotaService->getRingkasanKuotaPeriode($idPeriode) : [];
        $sisaBaruPutra = $idPeriode > 0 ? $this->kuotaService->getSisaKuotaKategori($idPeriode, 'BARU', 'PUTRA') : 0;
        $sisaBaruPutri = $idPeriode > 0 ? $this->kuotaService->getSisaKuotaKategori($idPeriode, 'BARU', 'PUTRI') : 0;

        $builder = $this->pembayaranModel
            ->select('
                pembayaran.*,
                pendaftaran.nomor_registrasi,
                pendaftaran.kategori_pendaftar,
                pendaftaran.jenis_asrama,
                pendaftaran.status_pendaftaran,
                mahasantri.nama_lengkap,
                periode_pendaftaran.nama_periode
            ')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = virtual_account.id_pendaftaran', 'inner')
            ->join('mahasantri', 'mahasantri.id_mahasantri = pendaftaran.id_mahasantri', 'inner')
            ->join('periode_pendaftaran', 'periode_pendaftaran.id_periode = pendaftaran.id_periode', 'inner');

        if ($tab === 'belum-lunas') {
            $builder->whereIn('pendaftaran.status_pendaftaran', ['TERDAFTAR', 'SLOT_TENTATIF']);
        } elseif ($tab === 'riwayat-lunas') {
            $builder->whereIn('pendaftaran.status_pendaftaran', ['LUNAS', 'MUKIM_RESMI']);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('pembayaran.referensi_transaksi', $q)
                ->orLike('mahasantri.nama_lengkap', $q)
                ->orLike('pendaftaran.nomor_registrasi', $q)
                ->orLike('pembayaran.gateway_payment_code', $q)
                ->orLike('pembayaran.gateway_provider_reference', $q)
                ->groupEnd();
        }

        if ($statusTrx !== '' && $statusTrx !== 'SEMUA') {
            $builder->where('pembayaran.status_pembayaran', $statusTrx);
        }

        if ($jenisBayar !== '' && $jenisBayar !== 'SEMUA') {
            $builder->where('pembayaran.jenis_pembayaran', $jenisBayar);
        }

        if (in_array($asrama, ['PUTRA', 'PUTRI'], true)) {
            $builder->where('pendaftaran.jenis_asrama', $asrama);
        }

        $transaksiList = $builder->orderBy('pembayaran.waktu_bayar', 'DESC')->findAll();

        return view('pengurus/pembayaran', [
            'title'            => 'Monitoring Pembayaran - Ma\'had Al-Jami\'ah UINSA',
            'tab'              => $tab,
            'danaMasuk'        => $danaMasuk,
            'jumlahLunas'      => $jumlahLunas,
            'jumlahBelumLunas' => $jumlahBelumLunas,
            'jumlahTentatif'   => $jumlahTentatif,
            'jumlahTerdaftar'  => $jumlahTerdaftar,
            'sisaTagihan'      => $sisaTagihan,
            'sisaBaruPutra'    => $sisaBaruPutra,
            'sisaBaruPutri'    => $sisaBaruPutri,
            'kuotaInfo'        => $kuotaInfo,
            'transaksiList'    => $transaksiList,
            'callbackLogs'     => (new LogCallbackGatewayModel())->orderBy('waktu_terima', 'DESC')->findAll(100),
            'filters'          => [
                'q'            => $q,
                'status_trx'   => $statusTrx,
                'jenis_bayar'  => $jenisBayar,
                'jenis_asrama' => $asrama,
            ],
        ]);
    }

    public function rekonsiliasi(int $idPembayaran)
    {
        $result = (new \App\Libraries\FinpayPaymentService())->reconcilePayment(
            $idPembayaran,
            (int) session()->get('id_pengguna')
        );

        return redirect()->to('/pengurus/pembayaran')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}