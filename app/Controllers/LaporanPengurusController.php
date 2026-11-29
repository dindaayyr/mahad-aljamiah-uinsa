<?php

namespace App\Controllers;

use App\Libraries\KuotaService;
use App\Libraries\LaporanExportService;
use App\Models\PembayaranModel;
use App\Models\PeriodePendaftaranModel;

class LaporanPengurusController extends BaseController
{
    protected PeriodePendaftaranModel $periodeModel;
    protected PembayaranModel $pembayaranModel;
    protected LaporanExportService $exportService;

    public function __construct()
    {
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->pembayaranModel  = new PembayaranModel();
        $this->exportService    = new LaporanExportService();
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

            $baseAktif = $db->table('pendaftaran')
                ->where('kategori_pendaftar', $cat['kategori'])
                ->where('jenis_asrama', $cat['asrama'])
                ->where('is_simulasi', 0)
                ->whereIn('status_pendaftaran', KuotaService::STATUS_PENDAFTARAN_MENGISI_KUOTA);

            $kuotaKatBuilder = $db->table('kuota')
                ->selectSum('jumlah_kuota', 'total')
                ->where('kategori_pendaftar', $cat['kategori'])
                ->where('jenis_asrama', $cat['asrama']);

            if ($periodeId > 0) {
                $baseLunas->where('id_periode', $periodeId);
                $baseTentatif->where('id_periode', $periodeId);
                $baseAktif->where('id_periode', $periodeId);
                $kuotaKatBuilder->where('id_periode', $periodeId);
            }

            $jmlLunas = (int) $baseLunas->countAllResults();
            $jmlTentatif = (int) $baseTentatif->countAllResults();
            $jmlTerisi = (int) $baseAktif->countAllResults();
            $kuotaKatRow = $kuotaKatBuilder->get()->getRowArray();
            $kuotaKat = (int) ($kuotaKatRow['total'] ?? 0);
            $sisaKat = max(0, $kuotaKat - $jmlTerisi);
            $persentaseKat = $kuotaKat > 0
                ? (int) round(min(100, ($jmlTerisi / $kuotaKat) * 100))
                : 0;

            $danaKatBuilder = $this->pembayaranModel
                ->select('COALESCE(SUM(pembayaran.nominal), 0) AS total')
                ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va', 'inner')
                ->join('pendaftaran', 'pendaftaran.id_pendaftaran = virtual_account.id_pendaftaran', 'inner')
                ->where('pendaftaran.kategori_pendaftar', $cat['kategori'])
                ->where('pendaftaran.jenis_asrama', $cat['asrama'])
                ->where('pendaftaran.is_simulasi', 0)
                ->whereIn('pendaftaran.status_pendaftaran', ['SLOT_TENTATIF', 'LUNAS', 'MUKIM_RESMI'])
                ->where('pembayaran.status_pembayaran', 'TERVERIFIKASI');

            if ($periodeId > 0) {
                $danaKatBuilder->where('pendaftaran.id_periode', $periodeId);
            }

            $danaKatRow = $danaKatBuilder->get()->getRowArray();
            $danaKat = (float) ($danaKatRow['total'] ?? 0);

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
            $danaLunas += ($jmlLunas * 8000000.0);
            $danaTentatif += ($jmlTentatif * 5000000.0);
        }

        $sisaTagihan = $totalTentatif * 3000000.0;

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
                'dana_lunas'       => $danaLunas,
                'dana_tentatif'    => $danaTentatif,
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

        $judulPeriode = 'Seluruh Tahun Akademik';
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
            'waktuData'    => date('d M Y, H:i') . ' WIB',
            'rows'         => $dataLaporan['rows'],
            'ringkasan'    => $dataLaporan['ringkasan'],
        ]);
    }

    public function export(string $format)
    {
        $periodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $periodes = $this->periodeModel->findAll();
        $judulPeriode = 'Seluruh Tahun Akademik';
        foreach ($periodes as $p) {
            if ((int) $p['id_periode'] === $periodeId) {
                $judulPeriode = (string) $p['nama_periode'];
                break;
            }
        }

        $dataLaporan = $this->susunDataLaporan($periodeId);
        $fmt = strtolower(trim($format));

        if ($fmt === 'excel' || $fmt === 'csv') {
            $csv = $this->exportService->buatCsvLaporan($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->download('Laporan_Penerimaan_Mahad_UINSA_' . date('Ymd_His') . '.csv', $csv);
        }

        $htmlPdf = $this->exportService->buatHtmlCetakPdf($judulPeriode, $dataLaporan['rows'], $dataLaporan['ringkasan']);
        return $this->response->setBody($htmlPdf);
    }
}