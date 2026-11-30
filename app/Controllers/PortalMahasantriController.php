<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Libraries\PembayaranService;
use App\Libraries\MidtransPaymentService;
use App\Models\BerkasPendaftaranModel;
use App\Models\MahasantriModel;
use App\Models\PembatalanModel;
use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\VirtualAccountModel;

class PortalMahasantriController extends BaseController
{
    protected MahasantriModel $mahasantriModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PembayaranModel $pembayaranModel;
    protected BerkasPendaftaranModel $berkasModel;
    protected PembatalanModel $pembatalanModel;
    protected VirtualAccountModel $vaModel;
    protected PembayaranService $pembayaranService;
    protected AuditService $auditService;

    public function __construct()
    {
        $this->mahasantriModel   = new MahasantriModel();
        $this->pendaftaranModel  = new PendaftaranModel();
        $this->pembayaranModel   = new PembayaranModel();
        $this->berkasModel       = new BerkasPendaftaranModel();
        $this->pembatalanModel   = new PembatalanModel();
        $this->vaModel           = new VirtualAccountModel();
        $this->pembayaranService = new PembayaranService();
        $this->auditService      = new AuditService();
    }

    public function index()
    {
        (new KuotaService())->prosesPembatalanOtomatis();
        $this->pembayaranService->jalankanPembatalanOtomatis();

        $idPengguna = (int) session()->get('id_pengguna');
        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        if (! $mhs) {
            return redirect()->to('pendaftaran/pilih-jalur')
                ->with('info', 'Belum ada data pendaftaran yang tercatat pada akun ini. Silakan pilih jalur pendaftaran.');
        }

        $rawDaftar = $this->pendaftaranModel
            ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
            ->orderBy('id_pendaftaran', 'DESC')
            ->first();

        if (! $rawDaftar) {
            return redirect()->to('pendaftaran/pilih-jalur')
                ->with('info', 'Belum ada data pendaftaran yang tercatat pada akun ini. Silakan pilih jalur pendaftaran.');
        }

        (new MidtransPaymentService())->expirePendingPayments((int) $rawDaftar['id_pendaftaran']);
        $pendaftaran = $this->pendaftaranModel->getDetailLengkap((int) $rawDaftar['id_pendaftaran']);
        $totalTerbayar = $this->pembayaranModel->getTotalTerverifikasiByPendaftaran((int) $rawDaftar['id_pendaftaran']);
        $sisaTagihan = max(0.0, (float) $rawDaftar['total_tagihan'] - $totalTerbayar);
        $tagihan = $this->pembayaranService->getRingkasanTagihan((int) $rawDaftar['id_pendaftaran']);
        $angsuranTersedia = $tagihan
            ? $this->pembayaranService->isAngsuranTersedia($tagihan)
            : false;

        $riwayatBayar = [];
        $finpayTx = null;
        if (! empty($pendaftaran['id_va'])) {
            $riwayatBayar = $this->pembayaranModel
                ->where('id_va', (int) $pendaftaran['id_va'])
                ->orderBy('waktu_bayar', 'DESC')
                ->findAll();
            if ($riwayatBayar) {
                foreach ($riwayatBayar as $payment) {
                    if (($payment['gateway_provider'] ?? '') === 'MIDTRANS') {
                        $finpayTx = $payment;
                        break;
                    }
                }
            }
        }

        $berkasList = $this->berkasModel
            ->where('id_pendaftaran', (int) $rawDaftar['id_pendaftaran'])
            ->findAll();

        $pembatalan = $this->pembatalanModel
            ->where('id_pendaftaran', (int) $rawDaftar['id_pendaftaran'])
            ->first();

        $persenProgres = 0;
        if ($pendaftaran && (float) $pendaftaran['total_tagihan'] > 0) {
            $persenProgres = min(100, round(($totalTerbayar / (float) $pendaftaran['total_tagihan']) * 100, 1));
        }

        return view('mahasantri/status_pembayaran', [
            'title'            => 'Status & Riwayat Pembayaran - Portal Mahasantri',
            'pendaftaran'      => $pendaftaran,
            'riwayatBayar'     => $riwayatBayar,
            'totalTerbayar'    => $totalTerbayar,
            'sisaTagihan'      => $sisaTagihan,
            'persenProgres'    => $persenProgres,
            'berkasList'       => $berkasList,
            'pembatalan'       => $pembatalan,
            'tagihan'          => $tagihan,
            'angsuranTersedia' => $angsuranTersedia,
            'finpayTx'         => $finpayTx,
        ]);
    }

    public function pilihSkema()
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        $pendaftaran = $mhs
            ? $this->pendaftaranModel
                ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
                ->orderBy('id_pendaftaran', 'DESC')
                ->first()
            : null;

        if (! $pendaftaran) {
            return redirect()->to('/mahasantri/status-pembayaran')
                ->with('error', 'Pendaftaran tidak ditemukan pada akun ini.');
        }

        $result = $this->pembayaranService->pilihSkemaPembayaran(
            (int) $pendaftaran['id_pendaftaran'],
            (string) $this->request->getPost('skema_pembayaran'),
            $idPengguna
        );

        return redirect()->to('/mahasantri/status-pembayaran')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
    public function mulaiPembayaranMidtrans()
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $mahasantri = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        $registration = $mahasantri
            ? $this->pendaftaranModel
                ->where('id_mahasantri', (int) $mahasantri['id_mahasantri'])
                ->orderBy('id_pendaftaran', 'DESC')
                ->first()
            : null;

        if (! $registration) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Pendaftaran tidak ditemukan pada akun ini.');
        }

        $result = (new MidtransPaymentService())->createPayment((int) $registration['id_pendaftaran'], $idPengguna);
        if (! empty($result['ok']) && ! empty($result['redirect_url'])) {
            return redirect()->to((string) $result['redirect_url']);
        }

        return redirect()->to('/mahasantri/status-pembayaran')->with('error', $result['message'] ?? 'Gagal membuat transaksi Midtrans.');
    }
}
