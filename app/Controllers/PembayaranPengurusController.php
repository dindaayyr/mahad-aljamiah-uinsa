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

        $tab        = (string) ($this->request->getGet('tab') ?: 'semua');
        $q          = trim((string) $this->request->getGet('q'));
        $statusTrx  = strtoupper(trim((string) $this->request->getGet('status_trx')));
        $jenisBayar = strtoupper(trim((string) $this->request->getGet('jenis_bayar')));
        $asrama     = strtoupper(trim((string) $this->request->getGet('jenis_asrama')));

        // Filter periode tunggal: kosong = semua periode
        $periodeParam = $this->request->getGet('periode');
        $idPeriode    = ($periodeParam !== null && $periodeParam !== '')
            ? (int) $periodeParam
            : null;   // null => semua gelombang

        // Daftar periode untuk dropdown
        $periodes = $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();

        // Label cakupan ditampilkan di kartu
        $labelCakupan = 'Semua gelombang';
        foreach ($periodes as $p) {
            if ($idPeriode !== null && (int) $p['id_periode'] === $idPeriode) {
                $labelCakupan = esc((string) $p['nama_periode']);
                break;
            }
        }

        // --- Semua metrik memakai $idPeriode yang sama (null => semua) ---
        $danaMasuk   = $this->pembayaranService->hitungDanaMasuk($idPeriode);
        $sisaTagihan = $this->pembayaranService->hitungSisaTagihan($idPeriode);

        $jumlahLunas      = $this->hitungPendaftarAsli(['LUNAS', 'MUKIM_RESMI'], $idPeriode);
        $jumlahTentatif   = $this->hitungPendaftarAsli('SLOT_TENTATIF', $idPeriode);
        $jumlahTerdaftar  = $this->hitungPendaftarAsli('TERDAFTAR', $idPeriode);
        $jumlahBelumLunas = $jumlahTentatif + $jumlahTerdaftar;

        // Kuota info hanya relevan jika satu periode dipilih
        $kuotaInfo    = ($idPeriode !== null && $idPeriode > 0)
            ? $this->kuotaService->getRingkasanKuotaPeriode($idPeriode)
            : [];
        $sisaBaruPutra = ($idPeriode !== null && $idPeriode > 0)
            ? $this->kuotaService->getSisaKuotaKategori($idPeriode, 'BARU', 'PUTRA')
            : 0;
        $sisaBaruPutri = ($idPeriode !== null && $idPeriode > 0)
            ? $this->kuotaService->getSisaKuotaKategori($idPeriode, 'BARU', 'PUTRI')
            : 0;

        // Builder tabel transaksi – filter is_simulasi = 0 wajib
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
            ->join('periode_pendaftaran', 'periode_pendaftaran.id_periode = pendaftaran.id_periode', 'inner')
            ->where('pendaftaran.is_simulasi', 0);

        // Filter periode pada tabel transaksi
        if ($idPeriode !== null) {
            $builder->where('pendaftaran.id_periode', $idPeriode);
        }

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
            'periodes'         => $periodes,
            'idPeriode'        => $idPeriode,
            'labelCakupan'     => $labelCakupan,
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

    private function hitungPendaftarAsli(array|string $status, ?int $idPeriode): int
    {
        $builder = $this->pendaftaranModel->where('is_simulasi', 0);
        if (is_array($status)) {
            $builder->whereIn('status_pendaftaran', $status);
        } else {
            $builder->where('status_pendaftaran', $status);
        }
        if ($idPeriode !== null && $idPeriode > 0) {
            $builder->where('id_periode', $idPeriode);
        }
        return (int) $builder->countAllResults();
    }
}
