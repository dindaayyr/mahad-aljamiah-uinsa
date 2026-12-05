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
    /** Berapa kali pendaftaran yang batal otomatis 24 jam boleh dihidupkan lagi (total percobaan = 1 + ini). */
    private const MAKS_DAFTAR_ULANG = 1;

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

        $this->sinkronkanStatus((int) $rawDaftar['id_pendaftaran'], false);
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

        $bisaDaftarUlang = $pembatalan
            && (string) $pembatalan['pemicu'] === 'SISTEM_24JAM'
            && (string) $rawDaftar['status_pendaftaran'] === 'DIBATALKAN'
            && (int) ($rawDaftar['jumlah_daftar_ulang'] ?? 0) < self::MAKS_DAFTAR_ULANG;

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
            'bisaDaftarUlang'  => $bisaDaftarUlang,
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
        if (! empty($result['ok'])) {
            return redirect()->to('/mahasantri/instruksi-va')
                ->with(empty($result['existing']) ? 'success' : 'info', $result['message']);
        }

        return redirect()->to('/mahasantri/status-pembayaran')->with('error', $result['message'] ?? 'Gagal membuat Virtual Account.');
    }

    /** Halaman Instruksi Pembayaran: nomor VA, bank, nominal, hitung mundur. */
    public function instruksiVa()
    {
        $registration = $this->pendaftaranTerbaru();
        if (! $registration) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Pendaftaran tidak ditemukan pada akun ini.');
        }

        $idPendaftaran = (int) $registration['id_pendaftaran'];
        $this->sinkronkanStatus($idPendaftaran, false);
        (new MidtransPaymentService())->expirePendingPayments($idPendaftaran);

        $trx = \Config\Database::connect()->query(
            'SELECT pb.*, va.bank, va.nomor_va FROM pembayaran pb '
            . 'JOIN virtual_account va ON va.id_va = pb.id_va '
            . 'WHERE va.id_pendaftaran = ? AND pb.gateway_provider = ? AND pb.status_pembayaran = ? '
            . 'AND pb.gateway_payment_method = ? ORDER BY pb.id_pembayaran DESC LIMIT 1',
            [$idPendaftaran, 'MIDTRANS', 'MENUNGGU', 'bank_transfer']
        )->getRowArray();

        if (! $trx || empty($trx['gateway_payment_code'])) {
            return redirect()->to('/mahasantri/status-pembayaran')
                ->with('info', 'Tidak ada tagihan Virtual Account yang aktif. Jika Anda sudah membayar, status sudah diperbarui di halaman ini.');
        }

        return view('mahasantri/instruksi_va', [
            'title'       => 'Instruksi Pembayaran - Portal Mahasantri',
            'trx'         => $trx,
            'pendaftaran' => $this->pendaftaranModel->getDetailLengkap($idPendaftaran),
            'sisaDetik'   => max(0, strtotime((string) $trx['expired_at']) - time()),
        ]);
    }

    /** Tombol "Perbarui status pembayaran": tanya langsung ke Midtrans. */
    public function perbaruiStatus()
    {
        $registration = $this->pendaftaranTerbaru();
        if (! $registration) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Pendaftaran tidak ditemukan pada akun ini.');
        }

        $hasil = $this->sinkronkanStatus((int) $registration['id_pendaftaran'], true);
        $tujuan = (string) $this->request->getPost('kembali') === 'instruksi' ? '/mahasantri/instruksi-va' : '/mahasantri/status-pembayaran';

        if ($hasil['dicek'] === 0 && $hasil['error'] !== null) {
            return redirect()->to($tujuan)->with('error', 'Belum bisa menghubungi Midtrans: ' . $hasil['error']);
        }
        if ($hasil['dicek'] === 0) {
            return redirect()->to($tujuan)->with('info', 'Tidak ada transaksi yang sedang menunggu pembayaran.');
        }
        if (! empty($hasil['pesan'])) {
            return redirect()->to($tujuan)->with('error', 'Midtrans melaporkan status "' . ($hasil['status_midtrans'] ?? '-') . '", tetapi web menolaknya: ' . $hasil['pesan']);
        }
        if (! empty($hasil['status_midtrans'])) {
            return redirect()->to($tujuan)->with('info', 'Status transaksi di Midtrans: ' . $hasil['status_midtrans'] . '.');
        }

        return redirect()->to($tujuan)->with('info', 'Status pembayaran sudah diperiksa ke Midtrans. Jika baru membayar dan status belum berubah, tunggu beberapa detik lalu coba lagi.');
    }

    /** Halaman hasil pembatalan (SDD 7.2). */
    public function hasilPembatalan()
    {
        $reg = $this->pendaftaranTerbaru();
        if (! $reg || (string) $reg['status_pendaftaran'] !== 'DIBATALKAN') {
            return redirect()->to('/mahasantri/status-pembayaran');
        }

        $idPendaftaran = (int) $reg['id_pendaftaran'];
        $pembatalan = $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->first();
        $mhs = $this->mahasantriModel->where('id_pengguna', (int) session()->get('id_pengguna'))->first();

        $bisaDaftarUlang = $pembatalan
            && (string) $pembatalan['pemicu'] === 'SISTEM_24JAM'
            && (int) ($reg['jumlah_daftar_ulang'] ?? 0) < self::MAKS_DAFTAR_ULANG;

        return view('mahasantri/hasil_pembatalan', [
            'title'           => 'Hasil Pembatalan Pendaftaran',
            'pendaftaran'     => $reg,
            'pembatalan'      => $pembatalan,
            'namaLengkap'     => (string) ($mhs['nama_lengkap'] ?? ''),
            'bisaDaftarUlang' => $bisaDaftarUlang,
        ]);
    }

    /**
     * Daftar ulang: hanya untuk pendaftaran yang batal otomatis 24 jam (belum ada pembayaran).
     * Baris pendaftaran lama dihidupkan kembali (bukan baris baru), batas 24 jam dimulai lagi.
     */
    public function daftarUlang()
    {
        $reg = $this->pendaftaranTerbaru();
        if (! $reg || (string) $reg['status_pendaftaran'] !== 'DIBATALKAN') {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Tidak ada pendaftaran batal yang dapat didaftarkan ulang.');
        }

        $idPendaftaran = (int) $reg['id_pendaftaran'];
        $pembatalan = $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->first();
        if (! $pembatalan || (string) $pembatalan['pemicu'] !== 'SISTEM_24JAM') {
            return redirect()->to('/mahasantri/status-pembayaran')
                ->with('error', 'Daftar ulang hanya tersedia untuk pendaftaran yang dibatalkan otomatis karena tidak membayar dalam 24 jam.');
        }
        if ((int) ($reg['jumlah_daftar_ulang'] ?? 0) >= self::MAKS_DAFTAR_ULANG) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Batas daftar ulang sudah terpakai.');
        }

        $kuota = new KuotaService();
        $periodeAktif = $kuota->getPeriodeAktif();
        if (! $periodeAktif || (int) $periodeAktif['id_periode'] !== (int) $reg['id_periode']) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Periode pendaftaran ini sudah tidak dibuka, daftar ulang tidak dapat dilakukan.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        if (! $kuota->kunciSlotTersedia((int) $reg['id_periode'], (string) $reg['kategori_pendaftar'], (string) $reg['jenis_asrama'])) {
            $db->transRollback();
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Kuota untuk kategori Anda sedang penuh. Silakan coba lagi nanti.');
        }

        $db->table('pendaftaran')
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('status_pendaftaran', 'DIBATALKAN')
            ->set('status_pendaftaran', 'TERDAFTAR')
            ->set('batas_pembayaran_pertama', date('Y-m-d H:i:s', \App\Libraries\Waktu::timestamp() + 86400))
            ->set('jumlah_daftar_ulang', 'jumlah_daftar_ulang + 1', false)
            ->update();

        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Status pendaftaran sudah berubah; muat ulang halaman.');
        }

        $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->delete();
        $db->table('virtual_account')->where('id_pendaftaran', $idPendaftaran)->update(['status_va' => 'AKTIF']);

        (new AuditService())->log(
            'MAHASANTRI',
            'Daftar ulang setelah batal 24 jam',
            'pendaftaran',
            $idPendaftaran,
            "Pendaftaran {$reg['nomor_registrasi']} dihidupkan kembali; batas pembayaran pertama 24 jam dimulai lagi.",
            ['status_pendaftaran' => 'DIBATALKAN'],
            ['status_pendaftaran' => 'TERDAFTAR'],
            (int) session()->get('id_pengguna')
        );
        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/mahasantri/status-pembayaran')->with('error', 'Daftar ulang gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->to('/mahasantri/status-pembayaran')
            ->with('info', 'Pendaftaran Anda aktif kembali. Selesaikan pembayaran pertama dalam 24 jam.');
    }

    private function pendaftaranTerbaru(): ?array
    {
        $mahasantri = $this->mahasantriModel->where('id_pengguna', (int) session()->get('id_pengguna'))->first();

        return $mahasantri
            ? ($this->pendaftaranModel
                ->where('id_mahasantri', (int) $mahasantri['id_mahasantri'])
                ->orderBy('id_pendaftaran', 'DESC')
                ->first() ?: null)
            : null;
    }

    /** Cek ke Midtrans; otomatis dibatasi satu kali per 10 detik kecuali dipaksa (tombol). */
    private function sinkronkanStatus(int $idPendaftaran, bool $paksa): array
    {
        $kosong = ['dicek' => 0, 'diperbarui' => 0, 'error' => null];
        $kunci = 'sync_midtrans_' . $idPendaftaran;
        if (! $paksa && time() - (int) session()->get($kunci) < 10) {
            return $kosong;
        }
        session()->set($kunci, time());

        try {
            return (new MidtransPaymentService())->syncStatus($idPendaftaran);
        } catch (\Throwable $e) {
            log_message('error', 'Sinkron status Midtrans gagal: ' . $e->getMessage());
            $kosong['error'] = $e->getMessage();

            return $kosong;
        }
    }
}
