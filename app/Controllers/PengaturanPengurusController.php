<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Models\GedungModel;
use App\Models\KuotaModel;
use App\Models\PeriodePendaftaranModel;

class PengaturanPengurusController extends BaseController
{
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaModel $kuotaModel;
    protected GedungModel $gedungModel;
    protected KuotaService $kuotaService;
    protected AuditService $auditService;

    public function __construct()
    {
        $this->periodeModel = new PeriodePendaftaranModel();
        $this->kuotaModel   = new KuotaModel();
        $this->gedungModel  = new GedungModel();
        $this->kuotaService = new KuotaService();
        $this->auditService = new AuditService();
    }

    public function index()
    {
        $periodes = $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $selectedId = (int) ($this->request->getGet('periode_id') ?: 0);
        $periodeAktif = $selectedId > 0
            ? $this->periodeModel->find($selectedId)
            : $this->periodeModel->getPeriodeAktif();

        if (! $periodeAktif && ! empty($periodes)) {
            $periodeAktif = end($periodes);
        }

        $idPeriode = $periodeAktif ? (int) $periodeAktif['id_periode'] : 0;
        $kuotaInfo = $idPeriode > 0 ? $this->kuotaService->getRingkasanKuotaPeriode($idPeriode) : [];

        $gedungs = $this->gedungModel->findAll();
        $kapPutra = 0;
        $kapPutri = 0;
        foreach ($gedungs as $g) {
            if ($g['jenis_asrama'] === 'PUTRA') {
                $kapPutra += (int) $g['kapasitas_total'];
            } else {
                $kapPutri += (int) $g['kapasitas_total'];
            }
        }

        return view('pengurus/pengaturan_periode_kuota', [
            'title'        => 'Pengaturan Periode & Kuota - Ma\'had Al-Jami\'ah UINSA',
            'periodes'     => $periodes,
            'periodeAktif' => $periodeAktif,
            'kuotaInfo'    => $kuotaInfo,
            'kapPutra'     => $kapPutra,
            'kapPutri'     => $kapPutri,
        ]);
    }

    public function simpan()
    {
        $idPeriode = (int) $this->request->getPost('id_periode');
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return redirect()->to('/pengurus/pengaturan')->with('error', 'Periode pendaftaran tidak ditemukan.');
        }

        $baruPutra = (int) $this->request->getPost('kuota_baru_putra');
        $baruPutri = (int) $this->request->getPost('kuota_baru_putri');
        $lamaPutra = (int) $this->request->getPost('kuota_lama_putra');
        $lamaPutri = (int) $this->request->getPost('kuota_lama_putri');
        $statusPeriode = strtoupper(trim((string) ($this->request->getPost('status_periode') ?: $periode['status_periode'])));

        if ($baruPutra < 0 || $baruPutri < 0 || $lamaPutra < 0 || $lamaPutri < 0) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Nilai kuota tidak boleh bernilai negatif.');
        }

        $maksLama = (int) ($periode['kuota_maks_lama'] ?? 40);
        if (($lamaPutra + $lamaPutri) > $maksLama) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Total kuota Mahasantri Lama (Putra + Putri) maksimal ' . $maksLama . ' orang.');
        }

        $terisiBaruPutra = $this->kuotaService->getTerpakaiKategori($idPeriode, 'BARU', 'PUTRA');
        $terisiBaruPutri = $this->kuotaService->getTerpakaiKategori($idPeriode, 'BARU', 'PUTRI');
        $terisiLamaPutra = $this->kuotaService->getTerpakaiKategori($idPeriode, 'LAMA', 'PUTRA');
        $terisiLamaPutri = $this->kuotaService->getTerpakaiKategori($idPeriode, 'LAMA', 'PUTRI');

        if ($baruPutra < $terisiBaruPutra || $baruPutri < $terisiBaruPutri || $lamaPutra < $terisiLamaPutra || $lamaPutri < $terisiLamaPutri) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Kuota tidak boleh lebih kecil dari jumlah kuota yang sudah terisi.');
        }

        $gedungs = $this->gedungModel->findAll();
        $kapPutra = 0;
        $kapPutri = 0;
        foreach ($gedungs as $g) {
            if ($g['jenis_asrama'] === 'PUTRA') {
                $kapPutra += (int) $g['kapasitas_total'];
            } else {
                $kapPutri += (int) $g['kapasitas_total'];
            }
        }

        if (($baruPutra + $lamaPutra) > $kapPutra) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Total kuota Putra (' . ($baruPutra + $lamaPutra) . ') melebihi kapasitas gedung Putra (' . $kapPutra . ').');
        }

        if (($baruPutri + $lamaPutri) > $kapPutri) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Total kuota Putri (' . ($baruPutri + $lamaPutri) . ') melebihi kapasitas gedung Putri (' . $kapPutri . ').');
        }

        $nilaiLama = [
            'BARU_PUTRA' => $this->kuotaService->getKuotaKategori($idPeriode, 'BARU', 'PUTRA'),
            'BARU_PUTRI' => $this->kuotaService->getKuotaKategori($idPeriode, 'BARU', 'PUTRI'),
            'LAMA_PUTRA' => $this->kuotaService->getKuotaKategori($idPeriode, 'LAMA', 'PUTRA'),
            'LAMA_PUTRI' => $this->kuotaService->getKuotaKategori($idPeriode, 'LAMA', 'PUTRI'),
            'status'     => $periode['status_periode'],
        ];

        $nilaiBaru = [
            'BARU_PUTRA' => $baruPutra,
            'BARU_PUTRI' => $baruPutri,
            'LAMA_PUTRA' => $lamaPutra,
            'LAMA_PUTRI' => $lamaPutri,
            'status'     => in_array($statusPeriode, ['BELUM_DIBUKA', 'DIBUKA', 'DITUTUP'], true) ? $statusPeriode : $periode['status_periode'],
        ];

        $db = \Config\Database::connect();
        $db->transStart();

        $mapping = [
            ['BARU', 'PUTRA', $baruPutra],
            ['BARU', 'PUTRI', $baruPutri],
            ['LAMA', 'PUTRA', $lamaPutra],
            ['LAMA', 'PUTRI', $lamaPutri],
        ];

        foreach ($mapping as [$kat, $asr, $jml]) {
            $row = $this->kuotaModel
                ->where('id_periode', $idPeriode)
                ->where('kategori_pendaftar', $kat)
                ->where('jenis_asrama', $asr)
                ->first();
            if ($row) {
                $this->kuotaModel->update((int) $row['id_kuota'], ['jumlah_kuota' => $jml]);
            } else {
                $this->kuotaModel->insert([
                    'id_periode'         => $idPeriode,
                    'kategori_pendaftar' => $kat,
                    'jenis_asrama'       => $asr,
                    'jumlah_kuota'       => $jml,
                ]);
            }
        }

        if ($nilaiBaru['status'] !== $periode['status_periode']) {
            $updatePeriode = ['status_periode' => $nilaiBaru['status']];
            if ($nilaiBaru['status'] === 'DITUTUP') {
                // Menetapkan pendaftar LUNAS menjadi MUKIM_RESMI saat periode ditutup
                $this->pendaftaranModelSetMukimResmi($idPeriode);
            }
            $this->periodeModel->update($idPeriode, $updatePeriode);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Gagal menyimpan perubahan pengaturan periode & kuota.');
        }

        $this->auditService->catat(
            'PENGURUS',
            'Ubah pengaturan kuota',
            $periode['nama_periode'],
            'kuota',
            $idPeriode,
            'Pembaruan kuota & status periode ' . $periode['nama_periode'],
            $nilaiLama,
            $nilaiBaru
        );

        return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
            ->with('success', 'Pengaturan periode & kuota berhasil disimpan dan dicatat ke Audit Trail.');
    }

    protected function pendaftaranModelSetMukimResmi(int $idPeriode): void
    {
        $nowStr = date('Y-m-d H:i:s');
        \Config\Database::connect()->table('pendaftaran')
            ->where('id_periode', $idPeriode)
            ->where('status_pendaftaran', 'LUNAS')
            ->update([
                'status_pendaftaran' => 'MUKIM_RESMI',
                'waktu_mukim_resmi'  => $nowStr,
            ]);
    }
}