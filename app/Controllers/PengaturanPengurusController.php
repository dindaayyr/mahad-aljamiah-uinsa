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
        foreach ($periodes as &$periode) {
            $periode['status_tampilan'] = PeriodePendaftaranModel::getStatusTampilan($periode);
        }
        unset($periode);
        $selectedId = (int) ($this->request->getGet('periode_id') ?: 0);
        $periodeAktif = $selectedId > 0
            ? $this->periodeModel->find($selectedId)
            : $this->periodeModel->getPeriodeAktif();

        if (! $periodeAktif && ! empty($periodes)) {
            $periodeAktif = end($periodes);
        }
        if ($periodeAktif) {
            $periodeAktif['status_tampilan'] = PeriodePendaftaranModel::getStatusTampilan($periodeAktif);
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

        $maksLama = (int) ($periode['kuota_maks_lama'] ?? 0);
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
                ->with('error', 'Kuota tidak boleh lebih kecil dari jumlah kuota gabungan yang sudah terisi (Gelombang I + II).');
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
        $nowStr = \App\Libraries\Waktu::stempel();
        \Config\Database::connect()->table('pendaftaran')
            ->where('id_periode', $idPeriode)
            ->where('status_pendaftaran', 'LUNAS')
            ->update([
                'status_pendaftaran' => 'MUKIM_RESMI',
                'waktu_mukim_resmi'  => $nowStr,
            ]);
    }

    /**
     * Menyimpan perubahan tanggal periode pendaftaran.
     * Perubahan tanggal TIDAK mereset kuota gabungan.
     */
    public function simpanTanggal()
    {
        $idPeriode = (int) $this->request->getPost('id_periode');
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return redirect()->to('/pengurus/pengaturan')->with('error', 'Periode tidak ditemukan.');
        }

        $tglBuka = trim((string) $this->request->getPost('tgl_buka'));
        $tglTutup = trim((string) $this->request->getPost('tgl_tutup'));
        $tglBukaPembayaran = trim((string) $this->request->getPost('tgl_buka_pembayaran'));
        $tglTutupPembayaran = trim((string) $this->request->getPost('tgl_tutup_pembayaran'));
        $tglTenggatPelunasan = trim((string) $this->request->getPost('tgl_tenggat_pelunasan'));
        $linkGrupWa = trim((string) ($this->request->getPost('link_grup_wa') ?? ''));

        if ($linkGrupWa !== '' && (! filter_var($linkGrupWa, FILTER_VALIDATE_URL) || ! str_starts_with(strtolower($linkGrupWa), 'https://'))) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Tautan grup WhatsApp harus berupa alamat https:// yang valid.');
        }

        // Validasi tanggal
        if ($tglBuka === '' || $tglTutup === '' || $tglBukaPembayaran === '' || $tglTutupPembayaran === '' || $tglTenggatPelunasan === '') {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Semua field tanggal wajib diisi.');
        }

        if ($tglBuka > $tglTutup) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Tanggal buka tidak boleh setelah tanggal tutup.');
        }

        if ($tglTenggatPelunasan > $tglTutup) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Batas pelunasan tidak boleh setelah tanggal tutup periode.');
        }

        if ($tglTenggatPelunasan < $tglBuka) {
            return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                ->with('error', 'Batas pelunasan tidak boleh sebelum tanggal buka periode.');
        }

        // Pastikan Gelombang II tidak lebih awal dari Gelombang I
        if ((int) $periode['gelombang_ke'] > 1) {
            $periodeSebelumnya = $this->periodeModel
                ->where('tahun_ajaran', $periode['tahun_ajaran'])
                ->where('gelombang_ke', (int) $periode['gelombang_ke'] - 1)
                ->first();

            if ($periodeSebelumnya && $tglBuka <= (string) $periodeSebelumnya['tgl_tutup']) {
                return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
                    ->with('error', 'Tanggal buka Gelombang ' . $periode['gelombang_ke'] . ' tidak boleh sebelum atau sama dengan tanggal tutup Gelombang ' . ($periode['gelombang_ke'] - 1) . ' (' . $periodeSebelumnya['tgl_tutup'] . ').');
            }
        }

        $nilaiLama = [
            'tgl_buka' => $periode['tgl_buka'],
            'tgl_tutup' => $periode['tgl_tutup'],
            'tgl_tenggat_pelunasan' => $periode['tgl_tenggat_pelunasan'],
        ];

        $this->periodeModel->update($idPeriode, [
            'tgl_buka'               => $tglBuka,
            'tgl_tutup'              => $tglTutup,
            'tgl_buka_pembayaran'    => $tglBukaPembayaran,
            'tgl_tutup_pembayaran'   => $tglTutupPembayaran,
            'tgl_tenggat_pelunasan'  => $tglTenggatPelunasan,
            'link_grup_wa'           => $linkGrupWa !== '' ? $linkGrupWa : $periode['link_grup_wa'],
        ]);

        $this->auditService->catat(
            'PENGURUS',
            'Ubah tanggal periode',
            $periode['nama_periode'],
            'periode_pendaftaran',
            $idPeriode,
            'Perubahan tanggal ' . $periode['nama_periode'],
            $nilaiLama,
            ['tgl_buka' => $tglBuka, 'tgl_tutup' => $tglTutup, 'tgl_tenggat_pelunasan' => $tglTenggatPelunasan]
        );

        return redirect()->to('/pengurus/pengaturan?periode_id=' . $idPeriode)
            ->with('success', 'Tanggal periode ' . $periode['nama_periode'] . ' berhasil diperbarui. Kuota gabungan tidak terpengaruh.');
    }

    /**
     * Menambah periode/gelombang baru untuk tahun ajaran yang sama.
     */
    public function tambahPeriode()
    {
        $tahunAjaran = trim((string) $this->request->getPost('tahun_ajaran'));
        $namaPeriode = trim((string) $this->request->getPost('nama_periode'));
        $tglBuka = trim((string) $this->request->getPost('tgl_buka'));
        $tglTutup = trim((string) $this->request->getPost('tgl_tutup'));
        $tglTenggatPelunasan = trim((string) $this->request->getPost('tgl_tenggat_pelunasan'));

        if ($tahunAjaran === '' || $namaPeriode === '' || $tglBuka === '' || $tglTutup === '' || $tglTenggatPelunasan === '') {
            return redirect()->back()->withInput()->with('error', 'Data periode tidak lengkap.');
        }

        foreach ([$tglBuka, $tglTutup, $tglTenggatPelunasan] as $tglCek) {
            $dtCek = \DateTime::createFromFormat('Y-m-d', $tglCek);
            if (! $dtCek || $dtCek->format('Y-m-d') !== $tglCek) {
                return redirect()->back()->withInput()->with('error', 'Format tanggal tidak valid.');
            }
        }
        if ($tglBuka > $tglTutup) {
            return redirect()->back()->withInput()->with('error', 'Tanggal buka tidak boleh setelah tanggal tutup.');
        }
        if ($tglTenggatPelunasan < $tglBuka || $tglTenggatPelunasan > $tglTutup) {
            return redirect()->back()->withInput()->with('error', 'Batas pelunasan harus berada di antara tanggal buka dan tanggal tutup periode.');
        }

        // Tentukan gelombang ke berapa
        $periodeAda = $this->periodeModel
            ->where('tahun_ajaran', $tahunAjaran)
            ->orderBy('gelombang_ke', 'DESC')
            ->first();

        $gelombangKe = $periodeAda ? ((int) $periodeAda['gelombang_ke'] + 1) : 1;

        // Validasi: periode baru tidak boleh lebih awal dari periode terakhir
        if ($periodeAda && $tglBuka <= (string) $periodeAda['tgl_tutup']) {
            return redirect()->back()->withInput()
                ->with('error', 'Tanggal buka periode baru harus setelah tanggal tutup periode sebelumnya (' . $periodeAda['tgl_tutup'] . ').');
        }

        $periodeTerakhir = $periodeAda ?: $this->periodeModel->orderBy('id_periode', 'DESC')->first();

        $rawBiayaTotal = $this->request->getPost('biaya_total');
        $rawBiayaDp    = $this->request->getPost('biaya_dp_minimal');
        $rawMaksLama   = $this->request->getPost('kuota_maks_lama');

        $biayaTotal = ($rawBiayaTotal !== null && $rawBiayaTotal !== '')
            ? (float) $rawBiayaTotal
            : ($periodeTerakhir ? (float) $periodeTerakhir['biaya_total'] : null);

        $biayaDp = ($rawBiayaDp !== null && $rawBiayaDp !== '')
            ? (float) $rawBiayaDp
            : ($periodeTerakhir ? (float) $periodeTerakhir['biaya_dp_minimal'] : null);

        $kuotaMaksLama = ($rawMaksLama !== null && $rawMaksLama !== '')
            ? (int) $rawMaksLama
            : ($periodeTerakhir ? (int) $periodeTerakhir['kuota_maks_lama'] : null);

        // Jika belum ada periode acuan di DB dan user tidak mengisi, tolak insert
        if ($biayaTotal === null || $biayaDp === null || $kuotaMaksLama === null) {
            return redirect()->back()->withInput()->with('error', 'Belum ada periode acuan di sistem. Biaya total, DP minimal, dan kuota maksimal mahasantri lama harus diisi.');
        }

        // Validasi batasan nilai: >= 0, dp <= total, maks lama <= 40 (SDD 9.2)
        if ($biayaTotal < 0 || $biayaDp < 0 || $kuotaMaksLama < 0) {
            return redirect()->back()->withInput()->with('error', 'Nilai biaya total, DP minimal, dan kuota maksimal tidak boleh negatif.');
        }

        if ($biayaDp > $biayaTotal) {
            return redirect()->back()->withInput()->with('error', 'Biaya DP minimal tidak boleh melebihi biaya total.');
        }

        if ($kuotaMaksLama > 40) {
            return redirect()->back()->withInput()->with('error', 'Batas maksimal kuota Mahasantri Lama tidak boleh melebihi 40 orang (SDD 9.2).');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $idPeriodeBaru = $this->periodeModel->insert([
            'nama_periode'          => $namaPeriode,
            'tahun_ajaran'          => $tahunAjaran,
            'gelombang_ke'          => $gelombangKe,
            'tgl_buka'              => $tglBuka,
            'tgl_tutup'             => $tglTutup,
            'tgl_buka_pembayaran'   => $tglBuka,
            'tgl_tutup_pembayaran'  => $tglTutup,
            'tgl_tenggat_pelunasan' => $tglTenggatPelunasan,
            'status_periode'        => 'BELUM_DIBUKA',
            'biaya_total'           => $biayaTotal,
            'biaya_dp_minimal'      => $biayaDp,
            'kuota_maks_lama'       => $kuotaMaksLama,
        ]);

        if ($idPeriodeBaru) {
            // Salin kuota dari periode sebelumnya
            if ($periodeAda) {
                $kuotaLama = $this->kuotaModel->where('id_periode', (int) $periodeAda['id_periode'])->findAll();
                foreach ($kuotaLama as $kl) {
                    $this->kuotaModel->insert([
                        'id_periode'         => (int) $idPeriodeBaru,
                        'kategori_pendaftar' => $kl['kategori_pendaftar'],
                        'jenis_asrama'       => $kl['jenis_asrama'],
                        'jumlah_kuota'       => $kl['jumlah_kuota'],
                    ]);
                }
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/pengurus/pengaturan')->with('error', 'Gagal menambah periode baru.');
        }

        $this->auditService->catat(
            'PENGURUS',
            'Tambah periode',
            $namaPeriode,
            'periode_pendaftaran',
            (int) $idPeriodeBaru,
            'Menambahkan Gelombang ' . $gelombangKe . ' untuk tahun ajaran ' . $tahunAjaran
        );

        return redirect()->to('/pengurus/pengaturan?periode_id=' . (int) $idPeriodeBaru)
            ->with('success', 'Periode ' . $namaPeriode . ' berhasil ditambahkan sebagai Gelombang ' . $gelombangKe . '.');
    }
}
