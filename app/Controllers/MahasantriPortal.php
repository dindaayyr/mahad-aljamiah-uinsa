<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Libraries\NotifikasiService;
use App\Libraries\PembayaranService;
use App\Models\BerkasPendaftaranModel;
use App\Models\DataOrangTuaModel;
use App\Models\KemampuanMahasantriModel;
use App\Models\MahasantriModel;
use App\Models\PembatalanModel;
use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;
use App\Models\VirtualAccountModel;

class MahasantriPortal extends BaseController
{
    protected KuotaService $kuotaService;
    protected PembayaranService $pembayaranService;
    protected AuditService $audit;
    protected MahasantriModel $mahasantriModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PeriodePendaftaranModel $periodeModel;
    protected VirtualAccountModel $vaModel;
    protected PembayaranModel $pembayaranModel;
    protected PembatalanModel $pembatalanModel;
    protected DataOrangTuaModel $ortuModel;
    protected KemampuanMahasantriModel $kemampuanModel;
    protected BerkasPendaftaranModel $berkasModel;

    public function __construct()
    {
        $this->kuotaService     = new KuotaService();
        $this->pembayaranService = new PembayaranService();
        $this->audit            = new AuditService();
        $this->mahasantriModel  = new MahasantriModel();
        $this->pendaftaranModel = new PendaftaranModel();
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->vaModel          = new VirtualAccountModel();
        $this->pembayaranModel  = new PembayaranModel();
        $this->pembatalanModel  = new PembatalanModel();
        $this->ortuModel        = new DataOrangTuaModel();
        $this->kemampuanModel = new KemampuanMahasantriModel();
        $this->berkasModel      = new BerkasPendaftaranModel();
    }

    private function getDataPendaftaranAktif(): ?array
    {
        $idPengguna = (int) session()->get('id_pengguna');
        if ($idPengguna <= 0) {
            return null;
        }

        $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        if (! $mhs) {
            return null;
        }

        $pendaftaran = $this->pendaftaranModel
            ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
            ->orderBy('id_pendaftaran', 'DESC')
            ->first();

        if (! $pendaftaran) {
            return null;
        }

        $periode = $this->periodeModel->find((int) $pendaftaran['id_periode']) ?? [];
        $va = $this->vaModel->where('id_pendaftaran', (int) $pendaftaran['id_pendaftaran'])->first();

        $riwayatPembayaran = [];
        $totalTerverifikasi = 0.0;

        if ($va) {
            $riwayatPembayaran = $this->pembayaranModel
                ->where('id_va', (int) $va['id_va'])
                ->orderBy('waktu_bayar', 'DESC')
                ->findAll();

            foreach ($riwayatPembayaran as $pb) {
                if (strtoupper((string) ($pb['status_pembayaran'] ?? '')) === 'TERVERIFIKASI') {
                    $totalTerverifikasi += (float) ($pb['nominal'] ?? 0);
                }
            }
            $va['nomor_va'] = '';
        }

        $totalTagihan = (float) ($pendaftaran['total_tagihan'] ?? 8000000);
        $sisaTagihan = max(0.0, $totalTagihan - $totalTerverifikasi);
        $pembatalan = $this->pembatalanModel->where('id_pendaftaran', (int) $pendaftaran['id_pendaftaran'])->first();

        return [
            'mahasantri'          => $mhs,
            'pendaftaran'         => $pendaftaran,
            'periode'             => $periode,
            'va'                  => $va,
            'riwayat_pembayaran'  => $riwayatPembayaran,
            'total_terverifikasi' => $totalTerverifikasi,
            'sisa_tagihan'        => $sisaTagihan,
            'pembatalan'          => $pembatalan,
        ];
    }

    public function status()
    {
        return redirect()->to('/mahasantri/status-pembayaran');
    }

    public function instruksiVa()
    {
        return redirect()->to('/mahasantri/status-pembayaran');
    }

    public function unduhDokumen(string $jenis = 'ringkasan')
    {
        $jenisClean = strtolower(trim($jenis));
        if (in_array($jenisClean, ['bukti', 'ringkasan', 'berkas'], true)) {
            $viewName = 'mahasantri/dokumen';
        } elseif ($jenisClean === 'pernyataan') {
            $viewName = 'mahasantri/dokumen_pernyataan';
        } else {
            return redirect()->to('mahasantri/status')->with('error', 'Jenis dokumen tidak dikenali.');
        }

        $data = $this->getDataPendaftaranAktif();
        if (! $data) {
            return redirect()->to('mahasantri/status')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $idPendaftaran = (int) $data['pendaftaran']['id_pendaftaran'];
        $ortu = $this->ortuModel->where('id_pendaftaran', $idPendaftaran)->first() ?? [];
        $kemampuan = $this->kemampuanModel->where('id_pendaftaran', $idPendaftaran)->first() ?? [];
        $berkasList = $this->berkasModel->where('id_pendaftaran', $idPendaftaran)->findAll();

        $this->audit->log(
            'MAHASANTRI',
            'Unduh dokumen pendaftaran',
            'pendaftaran',
            $idPendaftaran,
            "Mahasantri mengunduh dokumen pendaftaran ({$jenis}) untuk nomor registrasi {$data['pendaftaran']['nomor_registrasi']}.",
            null,
            ['jenis_dokumen' => $jenis],
            (int) session()->get('id_pengguna')
        );

        $docTitle = $jenisClean === 'pernyataan'
            ? 'Surat Pernyataan - ' . $data['pendaftaran']['nomor_registrasi']
            : 'Dokumen Pendaftaran - ' . $data['pendaftaran']['nomor_registrasi'];

        return view($viewName, array_merge($data, [
            'title'      => $docTitle,
            'jenis'      => $jenisClean,
            'ortu'       => $ortu,
            'kemampuan'  => $kemampuan,
            'berkasList' => $berkasList,
        ]));
    }

    public function batalkan()
    {
        $data = $this->getDataPendaftaranAktif();
        if (! $data) {
            return redirect()->to('mahasantri/status')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $pendaftaran = $data['pendaftaran'];
        $idPendaftaran = (int) $pendaftaran['id_pendaftaran'];
        $statusSaatIni = (string) ($pendaftaran['status_pendaftaran'] ?? '');

        if (in_array($statusSaatIni, ['DIBATALKAN', 'MUKIM_RESMI'], true)) {
            return redirect()->to('mahasantri/status')
                ->with('error', "Pendaftaran dengan status '{$statusSaatIni}' tidak dapat dibatalkan.");
        }

        $konfirmasiCentang = (int) ($this->request->getPost('konfirmasi_langkah_1') ?? 0);
        $kataKunci = strtoupper(trim((string) ($this->request->getPost('kata_kunci_batalkan') ?? '')));
        $alasanInput = trim((string) ($this->request->getPost('alasan_pembatalan') ?? ''));

        if ($konfirmasiCentang !== 1 || $kataKunci !== 'BATALKAN') {
            return redirect()->to('mahasantri/status')
                ->with('error', 'Konfirmasi gagal: pastikan Anda mencentang pernyataan risiko dan mengetikkan kata BATALKAN dengan tepat.');
        }

        $alasanFinal = $alasanInput !== ''
            ? $alasanInput
            : 'Dibatalkan secara mandiri oleh calon mahasantri melalui portal';

        $now = \App\Libraries\Waktu::stempel();
        $idPengguna = (int) session()->get('id_pengguna');

        // Waktu peringatan pertama = saat halaman dengan peringatan risiko dimuat (dikirim form); dibatasi <= sekarang.
        $peringatanInput = trim((string) $this->request->getPost('waktu_peringatan_1'));
        $dtPeringatan = \DateTime::createFromFormat('Y-m-d H:i:s', $peringatanInput);
        $waktuPeringatan = ($dtPeringatan && $dtPeringatan->format('Y-m-d H:i:s') === $peringatanInput && $peringatanInput <= $now)
            ? $peringatanInput
            : $now;

        $db = \Config\Database::connect();
        $db->transStart();

        $idMahasantri = (int) $data['mahasantri']['id_mahasantri'];
        $db->query(
            'UPDATE ' . $db->prefixTable('pendaftaran')
                . ' SET status_pendaftaran = status_pendaftaran WHERE id_pendaftaran = ? AND id_mahasantri = ?',
            [$idPendaftaran, $idMahasantri]
        );
        $pendaftaranTerkini = $db->table('pendaftaran')
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('id_mahasantri', $idMahasantri)
            ->get()
            ->getRowArray();

        if (! $pendaftaranTerkini) {
            $db->transRollback();
            return redirect()->to('mahasantri/status')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $statusSaatIni = (string) $pendaftaranTerkini['status_pendaftaran'];
        if (in_array($statusSaatIni, ['DIBATALKAN', 'MUKIM_RESMI'], true)) {
            $db->transRollback();
            return redirect()->to('mahasantri/status')
                ->with('error', $statusSaatIni === 'DIBATALKAN'
                    ? 'Pendaftaran ini sudah dibatalkan.'
                    : 'Pendaftaran dengan status MUKIM_RESMI tidak dapat dibatalkan.');
        }

        $db->table('pendaftaran')
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('status_pendaftaran', $statusSaatIni)
            ->update(['status_pendaftaran' => 'DIBATALKAN']);

        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->to('mahasantri/status')
                ->with('error', 'Status pendaftaran berubah. Muat ulang halaman sebelum mencoba lagi.');
        }

        $totalBayarRow = $db->table('pembayaran pb')
            ->selectSum('pb.nominal', 'total')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->where('va.id_pendaftaran', $idPendaftaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();
        $totalDibayar = (float) ($totalBayarRow['total'] ?? 0);

        $db->table('virtual_account')
            ->where('id_pendaftaran', $idPendaftaran)
            ->update(['status_va' => 'NONAKTIF']);

        $existingCancel = $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->first();
        $cancelPayload = [
            'id_pendaftaran'         => $idPendaftaran,
            'id_pengguna'            => $idPengguna > 0 ? $idPengguna : null,
            'pemicu'                 => 'MAHASANTRI',
            'alasan'                 => $alasanFinal,
            'waktu_peringatan_1'     => $waktuPeringatan,
            'waktu_konfirmasi_final' => $now,
            'waktu_pembatalan'       => $now,
            'total_dibayar'          => $totalDibayar,
            'nominal_hangus'         => $totalDibayar,
        ];

        if ($existingCancel) {
            $this->pembatalanModel->update((int) $existingCancel['id_pembatalan'], $cancelPayload);
        } else {
            $this->pembatalanModel->insert($cancelPayload);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('mahasantri/status')
                ->with('error', 'Gagal memproses pembatalan pendaftaran. Silakan coba lagi.');
        }

        $this->audit->log(
            'MAHASANTRI',
            'Pembatalan mandiri pendaftaran',
            'pendaftaran',
            $idPendaftaran,
            "Pendaftaran {$pendaftaran['nomor_registrasi']} dibatalkan mandiri. Status menjadi Dibatalkan, VA dinonaktifkan, dana masuk Rp " . number_format($totalDibayar, 0, ',', '.') . " dicatat non-refundable.",
            ['status_pendaftaran' => $statusSaatIni],
            ['status_pendaftaran' => 'DIBATALKAN', 'total_dibayar' => $totalDibayar, 'nominal_hangus' => $totalDibayar],
            $idPengguna > 0 ? $idPengguna : null
        );

        // Catat di halaman Notifikasi agar ada riwayat pembatalan (idempoten, tidak pernah melempar error).
        $pesanBatal = $totalDibayar > 0
            ? 'Anda membatalkan pendaftaran ini. Virtual Account dinonaktifkan dan dana Rp ' . number_format($totalDibayar, 0, ',', '.') . ' yang sudah masuk bersifat non-refundable.'
            : 'Anda membatalkan pendaftaran ini. Virtual Account dinonaktifkan; belum ada dana yang masuk.';
        (new NotifikasiService())->catat(
            $idPendaftaran,
            'DIBATALKAN_MANDIRI',
            'MANDIRI-' . preg_replace('/\D/', '', $now),
            'Pendaftaran Dibatalkan',
            $pesanBatal,
            'warning'
        );

        return redirect()->to('mahasantri/hasil-pembatalan')
            ->with('success', 'Pendaftaran telah dibatalkan. Virtual Account dinonaktifkan dan dana yang sudah masuk bersifat non-refundable.');
    }
}