<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\PembayaranService;
use App\Libraries\FinpayPaymentService;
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
        $this->pembayaranService->jalankanPembatalanOtomatis();

        $idPengguna = (int) session()->get('id_pengguna');
        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();

        $pendaftaran = null;
        $riwayatBayar = [];
        $totalTerbayar = 0.0;
        $sisaTagihan = 8000000.0;
        $berkasList = [];
        $pembatalan = null;
        $tagihan = null;
        $angsuranTersedia = false;
        $finpayTx = null;

        if ($mhs) {
            $rawDaftar = $this->pendaftaranModel
                ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
                ->orderBy('id_pendaftaran', 'DESC')
                ->first();

            if ($rawDaftar) {
                (new MidtransPaymentService())->expirePendingPayments((int) $rawDaftar['id_pendaftaran']);
                $pendaftaran = $this->pendaftaranModel->getDetailLengkap((int) $rawDaftar['id_pendaftaran']);
                $totalTerbayar = $this->pembayaranModel->getTotalTerverifikasiByPendaftaran((int) $rawDaftar['id_pendaftaran']);
                $sisaTagihan = max(0.0, (float) $rawDaftar['total_tagihan'] - $totalTerbayar);
                $tagihan = $this->pembayaranService->getRingkasanTagihan((int) $rawDaftar['id_pendaftaran']);
                $angsuranTersedia = $tagihan
                    ? $this->pembayaranService->isAngsuranTersedia($tagihan)
                    : false;

                if (! empty($pendaftaran['id_va'])) {
                    $riwayatBayar = $this->pembayaranModel
                        ->where('id_va', (int) $pendaftaran['id_va'])
                        ->orderBy('waktu_bayar', 'DESC')
                        ->findAll();
                    if ($riwayatBayar) {
                        foreach ($riwayatBayar as $payment) {
                            if (in_array($payment['gateway_provider'] ?? '', ['MIDTRANS', 'FINPAY'], true)) {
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
            }
        }

        $persenProgres = 0;
        if ($pendaftaran && (float) $pendaftaran['total_tagihan'] > 0) {
            $persenProgres = min(100, round(($totalTerbayar / (float) $pendaftaran['total_tagihan']) * 100, 1));
        }

        return view('mahasantri/status_pembayaran', [
            'title'         => 'Status & Riwayat Pembayaran - Portal Mahasantri',
            'pendaftaran'   => $pendaftaran,
            'riwayatBayar'  => $riwayatBayar,
            'totalTerbayar' => $totalTerbayar,
            'sisaTagihan'   => $sisaTagihan,
            'persenProgres' => $persenProgres,
            'berkasList'    => $berkasList,
            'pembatalan'    => $pembatalan,
            'tagihan'       => $tagihan,
            'angsuranTersedia' => $angsuranTersedia,
            'finpayTx' => $finpayTx,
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

    public function mulaiPembayaran()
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

        $result = (new FinpayPaymentService())->createPayment((int) $registration['id_pendaftaran'], $idPengguna);
        if (! empty($result['ok']) && ! empty($result['redirect_url'])) {
            return redirect()->to((string) $result['redirect_url']);
        }

        return redirect()->to('/mahasantri/status-pembayaran')->with('error', $result['message']);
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

    public function unduhDokumen(string $jenis)
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        if (! $mhs) {
            return redirect()->to('/mahasantri/status')->with('error', 'Data mahasantri tidak ditemukan.');
        }

        $rawDaftar = $this->pendaftaranModel
            ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
            ->orderBy('id_pendaftaran', 'DESC')
            ->first();

        if (! $rawDaftar) {
            return redirect()->to('/mahasantri/status')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $detail = $this->pendaftaranModel->getDetailLengkap((int) $rawDaftar['id_pendaftaran']);
        $jenisUpper = strtoupper(trim($jenis));

        if ($jenisUpper === 'BUKTI') {
            $konten = "BUKTI PENDAFTARAN MAHASANTRI\n"
                . "Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya\n"
                . "========================================\n"
                . "No. Registrasi : " . ($detail['nomor_registrasi'] ?? '-') . "\n"
                . "Nama Lengkap   : " . ($detail['nama_lengkap'] ?? '-') . "\n"
                . "Jalur / Asrama : " . ($detail['kategori_pendaftar'] ?? '-') . " / " . ($detail['jenis_asrama'] ?? '-') . "\n"
                . "Status         : " . ($detail['status_pendaftaran'] ?? '-') . "\n"
                . "Nomor VA BTN   : " . ($detail['nomor_va'] ?? '-') . "\n"
                . "Tanggal Cetak  : " . date('d M Y H:i') . " WIB\n";
            return $this->response->download('Bukti_Pendaftaran_' . ($detail['nomor_registrasi'] ?? 'Mahasantri') . '.txt', $konten);
        }

        if ($jenisUpper === 'PERNYATAAN') {
            $konten = "SURAT PERNYATAAN KESEDIAAN TERTIB KEPASANTRENAN\n"
                . "Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya\n"
                . "================================================\n"
                . "Saya yang bertanda tangan di bawah ini:\n"
                . "Nama           : " . ($detail['nama_lengkap'] ?? '-') . "\n"
                . "No. Registrasi : " . ($detail['nomor_registrasi'] ?? '-') . "\n"
                . "Fakultas/Prodi : " . ($detail['fakultas'] ?? '-') . " / " . ($detail['program_studi'] ?? '-') . "\n\n"
                . "Menyatakan bersedia mematuhi seluruh tata tertib Ma'had Al-Jami'ah UINSA\n"
                . "serta memahami bahwa seluruh biaya pendaftaran yang telah masuk bersifat non-refundable.\n\n"
                . "Surabaya, " . date('d M Y') . "\n"
                . "Materai Rp 10.000 & Tanda Tangan Mahasantri / Orang Tua\n";
            return $this->response->download('Surat_Pernyataan_' . ($detail['nomor_registrasi'] ?? 'Mahasantri') . '.txt', $konten);
        }

        return redirect()->to('/mahasantri/status')->with('error', 'Jenis dokumen tidak dikenali.');
    }

    public function batalkan()
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();

        if (! $mhs) {
            return redirect()->to('/mahasantri/status')->with('error', 'Data mahasantri tidak ditemukan.');
        }

        $rawDaftar = $this->pendaftaranModel
            ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
            ->orderBy('id_pendaftaran', 'DESC')
            ->first();

        if (! $rawDaftar) {
            return redirect()->to('/mahasantri/status')->with('error', 'Pendaftaran tidak ditemukan.');
        }

        $statusSaatIni = (string) $rawDaftar['status_pendaftaran'];
        if (in_array($statusSaatIni, ['DIBATALKAN', 'TIDAK_MUKIM', 'MUKIM_RESMI'], true)) {
            return redirect()->to('/mahasantri/status')->with('error', 'Pendaftaran dengan status ' . $statusSaatIni . ' tidak dapat dibatalkan.');
        }

        $kataKunci = trim((string) $this->request->getPost('kata_kunci'));
        $setujuFinal = (string) $this->request->getPost('setuju_final');
        $alasan = trim((string) $this->request->getPost('alasan')) ?: 'Pembatalan mandiri oleh calon mahasantri';

        if (strtoupper($kataKunci) !== 'BATALKAN' || $setujuFinal !== '1') {
            return redirect()->to('/mahasantri/status')
                ->with('error', 'Konfirmasi gagal: Anda wajib mengetik kata BATALKAN dan menyetujui pernyataan final/non-refundable.');
        }

        $totalDibayar = $this->pembayaranModel->getTotalTerverifikasiByPendaftaran((int) $rawDaftar['id_pendaftaran']);

        $db = \Config\Database::connect();
        $db->transStart();

        $this->pendaftaranModel->update((int) $rawDaftar['id_pendaftaran'], [
            'status_pendaftaran' => 'DIBATALKAN',
        ]);

        $vaRow = $this->vaModel->where('id_pendaftaran', (int) $rawDaftar['id_pendaftaran'])->first();
        if ($vaRow) {
            $this->vaModel->update((int) $vaRow['id_va'], [
                'status_va' => 'NONAKTIF',
            ]);
        }

        $this->pembatalanModel->insert([
            'id_pendaftaran'         => (int) $rawDaftar['id_pendaftaran'],
            'id_pengguna'            => $idPengguna,
            'pemicu'                 => 'MAHASANTRI',
            'alasan'                 => $alasan,
            'waktu_peringatan_1'     => (string) ($this->request->getPost('waktu_peringatan_1') ?: date('Y-m-d H:i:s')),
            'waktu_konfirmasi_final' => date('Y-m-d H:i:s'),
            'waktu_pembatalan'       => date('Y-m-d H:i:s'),
            'total_dibayar'          => $totalDibayar,
            'nominal_hangus'         => $totalDibayar,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/mahasantri/status')->with('error', 'Gagal memproses pembatalan pendaftaran.');
        }

        $this->auditService->catat(
            'MAHASANTRI',
            'Pembatalan oleh pendaftar',
            'Pendaftar ' . $rawDaftar['nomor_registrasi'],
            'pendaftaran',
            (int) $rawDaftar['id_pendaftaran'],
            'Pembatalan mandiri disetujui (non-refundable Rp ' . number_format($totalDibayar, 0, ',', '.') . ') - Alasan: ' . $alasan,
            $statusSaatIni,
            'DIBATALKAN',
            $idPengguna
        );

        return redirect()->to('/mahasantri/status')
            ->with('success', 'Pendaftaran ' . $rawDaftar['nomor_registrasi'] . ' telah dibatalkan. Nomor VA dinonaktifkan dan slot dilepas.');
    }
}