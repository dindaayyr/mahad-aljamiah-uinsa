<?php

namespace App\Controllers;

use App\Libraries\KuotaService;
use App\Libraries\LaporanExportService;
use App\Libraries\PembayaranService;
use App\Models\PembayaranModel;
use App\Models\PeriodePendaftaranModel;

class LaporanPengurusController extends BaseController
{
    protected PeriodePendaftaranModel $periodeModel;
    protected PembayaranModel $pembayaranModel;
    protected LaporanExportService $exportService;
    protected PembayaranService $pembayaranService;

    public function __construct()
    {
        $this->periodeModel      = new PeriodePendaftaranModel();
        $this->pembayaranModel   = new PembayaranModel();
        $this->exportService     = new LaporanExportService();
        $this->pembayaranService = new PembayaranService();
    }

    protected function susunDataLaporan(int $periodeId): array
    {
        $db = \Config\Database::connect();
        $categories = [
            ['kategori' => 'BARU', 'asrama' => 'PUTRA', 'label' => 'Mahasantri Baru Putra'],
            ['kategori' => 'BARU', 'asrama' => 'PUTRI', 'label' => 'Mahasantri Baru Putri'],
            ['kategori' => 'LAMA', 'asrama' => 'PUTRA', 'label' => 'Mahasantri Lama Putra'],
            ['kategori' => 'LAMA', 'asrama' => 'PUTRI', 'label' => 'Mahasantri Lama Putri'],
        ];

        if ($periodeId > 0) {
            $periodeAcuan = $this->periodeModel->find($periodeId);
        } else {
            $periodeAcuan = $this->periodeModel
                ->orderBy('tahun_ajaran', 'DESC')
                ->orderBy('gelombang_ke', 'DESC')
                ->first();
        }

        $tahunAjaran    = $periodeAcuan ? (string) $periodeAcuan['tahun_ajaran'] : '';
        $idPeriodeAcuan = $periodeAcuan ? (int) $periodeAcuan['id_periode'] : 0;
        $kuotaService   = new KuotaService();

        $rows = [];
        $totalLunas = 0;
        $totalTentatif = 0;
        $totalTerisi = 0;
        $totalKuota = 0;
        $totalSisaKuota = 0;
        $totalDanaMasuk = 0.0;
        $danaLunas = 0.0;
        $danaTentatif = 0.0;

        foreach ($categories as $cat) {
            $baseLunas = $db->table('pendaftaran')
                ->where('kategori_pendaftar', $cat['kategori'])
                ->where('jenis_asrama', $cat['asrama'])
                ->where('is_simulasi', 0)
                ->whereIn('status_pendaftaran', ['LUNAS', 'MUKIM_RESMI']);

            $baseTentatif = $db->table('pendaftaran')
                ->where('kategori_pendaftar', $cat['kategori'])
                ->where('jenis_asrama', $cat['asrama'])
                ->where('is_simulasi', 0)
                ->where('status_pendaftaran', 'SLOT_TENTATIF');

            if ($periodeId > 0) {
                $baseLunas->where('id_periode', $periodeId);
                $baseTentatif->where('id_periode', $periodeId);
            }

            $jmlLunas = (int) $baseLunas->countAllResults();
            $jmlTentatif = (int) $baseTentatif->countAllResults();

            $kuotaRow = $db->table('kuota')
                ->where('id_periode', $idPeriodeAcuan)
                ->where('kategori_pendaftar', $cat['kategori'])
                ->where('jenis_asrama', $cat['asrama'])
                ->get()
                ->getRowArray();
            $kuotaKat = (int) ($kuotaRow['jumlah_kuota'] ?? 0);

            $jmlTerisi = $kuotaService->hitungTerpakaiGabungan($tahunAjaran, $cat['kategori'], $cat['asrama']);
            $sisaKat = max(0, $kuotaKat - $jmlTerisi);
            $persentaseKat = $kuotaKat > 0
                ? (int) round(min(100, ($jmlTerisi / $kuotaKat) * 100))
                : 0;

            // Dana masuk per kategori via PembayaranService (sama sumbernya dengan hitungDanaMasuk total).
            // Status dihitung: SLOT_TENTATIF, LUNAS, MUKIM_RESMI (terverifikasi).
            $danaKat = $this->pembayaranService->hitungDanaMasukPerKategori(
                $periodeId > 0 ? $periodeId : null,
                $cat['kategori'],
                $cat['asrama']
            );

            $rows[] = [
                'kategori_label'  => $cat['label'],
                'jumlah_lunas'    => $jmlLunas,
                'jumlah_tentatif' => $jmlTentatif,
                'jumlah_terisi'   => $jmlTerisi,
                'jumlah_kuota'    => $kuotaKat,
                'sisa_kuota'      => $sisaKat,
                'persentase'      => $persentaseKat,
                'dana_masuk'      => $danaKat,
            ];

            $totalLunas += $jmlLunas;
            $totalTentatif += $jmlTentatif;
            $totalTerisi += $jmlTerisi;
            $totalKuota += $kuotaKat;
            $totalSisaKuota += $sisaKat;
            $totalDanaMasuk += $danaKat;
        }

        // Sisa tagihan nyata via service (bukan estimasi tarif tetap)
        $idPeriodeArg = $periodeId > 0 ? $periodeId : null;
        $sisaTagihan  = $this->pembayaranService->hitungSisaTagihan($idPeriodeArg);
        // Alokasi dana per status (dari DB, bukan tarif tetap)
        $alokasi      = $this->pembayaranService->hitungAlokasiDana($idPeriodeArg);

        return [
            'rows' => $rows,
            'ringkasan' => [
                'total_lunas'      => $totalLunas,
                'total_tentatif'   => $totalTentatif,
                'total_terisi'     => $totalTerisi,
                'total_kuota'      => $totalKuota,
                'total_sisa_kuota' => $totalSisaKuota,
                'persentase_kuota' => $totalKuota > 0
                    ? (int) round(min(100, ($totalTerisi / $totalKuota) * 100))
                    : 0,
                'total_dana_masuk' => $totalDanaMasuk,
                // dana_lunas & dana_tentatif & dana_lainnya: dana terverifikasi dari pendaftar per status (dari DB)
                'dana_lunas'       => $alokasi['dana_lunas'],
                'dana_tentatif'    => $alokasi['dana_tentatif'],
                'dana_lainnya'     => $alokasi['dana_lainnya'],
                'sisa_tagihan'     => $sisaTagihan,
            ],
        ];
    }

    public function index()
    {
        $periodes = $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $periodeParam = $this->request->getGet('periode_id');
        $periodeId = $periodeParam === null ? 0 : (int) $periodeParam;
        if ($periodeParam === null && ! empty($periodes)) {
            $aktif = $this->periodeModel->getPeriodeAktif();
            $periodeId = $aktif ? (int) $aktif['id_periode'] : 0;
        }

        $judulPeriode = 'Semua Gelombang';
        foreach ($periodes as $p) {
            if ((int) $p['id_periode'] === $periodeId) {
                $judulPeriode = (string) $p['nama_periode'];
                break;
            }
        }

        $dataLaporan = $this->susunDataLaporan($periodeId);

        return view('pengurus/laporan_penerimaan', [
            'title'        => 'Laporan Penerimaan - Ma\'had Al-Jami\'ah UINSA',
            'periodes'     => $periodes,
            'periodeId'    => $periodeId,
            'judulPeriode' => $judulPeriode,
            'waktuData'    => \App\Libraries\Waktu::sekarang()->format('d M Y, H:i') . ' WIB',
            'rows'         => $dataLaporan['rows'],
            'ringkasan'    => $dataLaporan['ringkasan'],
        ]);
    }

    public function export(string $format)
    {
        $periodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $periodes = $this->periodeModel->findAll();
        $judulPeriode = 'Semua Gelombang';
        foreach ($periodes as $p) {
            if ((int) $p['id_periode'] === $periodeId) {
                $judulPeriode = (string) $p['nama_periode'];
                break;
            }
        }

        $dataLaporan = $this->susunDataLaporan($periodeId);
        $fmt = strtolower(trim($format));

        $kembali = 'pengurus/laporan?periode_id=' . $periodeId;

        if ($fmt === 'excel' || $fmt === 'xlsx') {
            if (! \App\Libraries\LaporanExportService::xlsxTersedia()) {
                return redirect()->to($kembali)->with('error', 'Pustaka Excel belum terpasang. Jalankan di folder project: composer require phpoffice/phpspreadsheet');
            }
            $xlsx = $this->exportService->buatXlsxLaporan($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->download('Laporan_Penerimaan_Mahad_UINSA_' . date('Ymd_His') . '.xlsx', $xlsx);
        }

        if ($fmt === 'pdf') {
            if (! \App\Libraries\LaporanExportService::pdfTersedia()) {
                return redirect()->to($kembali)->with('error', 'Pustaka PDF belum terpasang. Jalankan di folder project: composer require dompdf/dompdf');
            }
            $pdf = $this->exportService->buatPdfLaporan($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->download('Laporan_Penerimaan_Mahad_UINSA_' . date('Ymd_His') . '.pdf', $pdf);
        }

        if ($fmt === 'csv') {
            $csv = $this->exportService->buatCsvLaporan($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->download('Laporan_Penerimaan_Mahad_UINSA_' . date('Ymd_His') . '.csv', $csv);
        }

        $htmlPdf = $this->exportService->buatHtmlCetakPdf($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
        return $this->response->setBody($htmlPdf);
    }
}