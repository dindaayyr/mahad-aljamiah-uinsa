<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Models\CheckinModel;
use App\Models\GedungModel;
use App\Models\KamarModel;
use App\Models\PenempatanKamarModel;
use App\Models\PendaftaranModel;
use App\Models\PengurusModel;
use App\Models\PeriodePendaftaranModel;

class AsramaPengurusController extends BaseController
{
    protected GedungModel $gedungModel;
    protected KamarModel $kamarModel;
    protected CheckinModel $checkinModel;
    protected PenempatanKamarModel $penempatanModel;
    protected PendaftaranModel $pendaftaranModel;
    protected PengurusModel $pengurusModel;
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaService $kuotaService;
    protected AuditService $auditService;

    public function __construct()
    {
        $this->gedungModel      = new GedungModel();
        $this->kamarModel       = new KamarModel();
        $this->checkinModel     = new CheckinModel();
        $this->penempatanModel = new PenempatanKamarModel();
        $this->pendaftaranModel = new PendaftaranModel();
        $this->pengurusModel    = new PengurusModel();
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->kuotaService     = new KuotaService();
        $this->auditService     = new AuditService();
    }

    protected function getIdPengurusAktif(): int
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $pengurus = $this->pengurusModel->where('id_pengguna', $idPengguna)->first();
        if ($pengurus) {
            return (int) $pengurus['id_pengurus'];
        }
        $first = $this->pengurusModel->first();
        return $first ? (int) $first['id_pengurus'] : 1;
    }

    protected function getTerisiPerGedung(): array
    {
        $rows = $this->penempatanModel
            ->select('kamar.id_gedung, COUNT(penempatan_kamar.id_penempatan) AS terisi')
            ->join('kamar', 'kamar.id_kamar = penempatan_kamar.id_kamar', 'inner')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = penempatan_kamar.id_pendaftaran', 'inner')
            ->where('penempatan_kamar.tgl_keluar', null)
            ->where('pendaftaran.status_pendaftaran', 'MUKIM_RESMI')
            ->groupBy('kamar.id_gedung')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id_gedung']] = (int) $r['terisi'];
        }
        return $map;
    }

    protected function getTerisiPerKamar(): array
    {
        $rows = $this->penempatanModel
            ->select('penempatan_kamar.id_kamar, COUNT(penempatan_kamar.id_penempatan) AS terisi')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = penempatan_kamar.id_pendaftaran', 'inner')
            ->where('penempatan_kamar.tgl_keluar', null)
            ->where('pendaftaran.status_pendaftaran', 'MUKIM_RESMI')
            ->groupBy('penempatan_kamar.id_kamar')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id_kamar']] = (int) $r['terisi'];
        }
        return $map;
    }

    protected function getTotalKapasitasKamarGedung(int $idGedung, ?int $kecualiIdKamar = null): int
    {
        $builder = $this->kamarModel->select('COALESCE(SUM(kapasitas), 0) AS total_kap')
            ->where('id_gedung', $idGedung);

        if ($kecualiIdKamar !== null) {
            $builder->where('id_kamar !=', $kecualiIdKamar);
        }

        $row = $builder->get()->getRowArray();
        return (int) ($row['total_kap'] ?? 0);
    }

    public function gedung()
    {
        $gedungs = $this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();
        $terisiGedung = $this->getTerisiPerGedung();

        $totalKapasitasPutra = 0;
        $totalTerisiPutra = 0;
        $jumlahGedungPutra = 0;
        $totalKapasitasPutri = 0;
        $totalTerisiPutri = 0;
        $jumlahGedungPutri = 0;

        foreach ($gedungs as &$g) {
            $idG = (int) $g['id_gedung'];
            $terisi = $terisiGedung[$idG] ?? 0;
            $g['terisi'] = $terisi;
            $g['sisa'] = max(0, (int) $g['kapasitas_total'] - $terisi);

            if ($g['jenis_asrama'] === 'PUTRA') {
                $totalKapasitasPutra += (int) $g['kapasitas_total'];
                $totalTerisiPutra += $terisi;
                $jumlahGedungPutra++;
            } else {
                $totalKapasitasPutri += (int) $g['kapasitas_total'];
                $totalTerisiPutri += $terisi;
                $jumlahGedungPutri++;
            }
        }
        unset($g);

        return view('pengurus/gedung', [
            'title'               => 'Manajemen Gedung Asrama - Ma\'had Al-Jami\'ah UINSA',
            'gedungs'             => $gedungs,
            'totalKapasitasPutra' => $totalKapasitasPutra,
            'totalTerisiPutra'    => $totalTerisiPutra,
            'jumlahGedungPutra'   => $jumlahGedungPutra,
            'totalKapasitasPutri' => $totalKapasitasPutri,
            'totalTerisiPutri'    => $totalTerisiPutri,
            'jumlahGedungPutri'   => $jumlahGedungPutri,
        ]);
    }

    public function simpanGedung()
    {
        $idGedung = (int) ($this->request->getPost('id_gedung') ?: 0);
        $kodeGedung = strtoupper(trim((string) $this->request->getPost('kode_gedung')));
        $namaGedung = trim((string) $this->request->getPost('nama_gedung'));
        $jenisAsrama = strtoupper(trim((string) $this->request->getPost('jenis_asrama')));
        $jumlahLantai = (int) $this->request->getPost('jumlah_lantai');
        $kapasitasTotal = (int) $this->request->getPost('kapasitas_total');

        if ($kodeGedung === '' || $namaGedung === '' || ! in_array($jenisAsrama, ['PUTRA', 'PUTRI'], true) || $jumlahLantai <= 0 || $kapasitasTotal <= 0) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Data gedung tidak lengkap atau tidak valid.');
        }

        // Validasi duplikasi kode gedung atau nama gedung
        $builderKode = $this->gedungModel->where('kode_gedung', $kodeGedung);
        if ($idGedung > 0) {
            $builderKode->where('id_gedung !=', $idGedung);
        }
        if ($builderKode->first()) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Kode gedung "' . $kodeGedung . '" sudah digunakan. Gunakan kode gedung lain.');
        }

        $builderNama = $this->gedungModel->where('nama_gedung', $namaGedung);
        if ($idGedung > 0) {
            $builderNama->where('id_gedung !=', $idGedung);
        }
        if ($builderNama->first()) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Nama gedung "' . $namaGedung . '" sudah ada. Gunakan nama gedung lain.');
        }

        $terisiGedung = $this->getTerisiPerGedung();
        $terisiSaatIni = $idGedung > 0 ? ($terisiGedung[$idGedung] ?? 0) : 0;
        if ($kapasitasTotal < $terisiSaatIni) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Kapasitas total gedung tidak boleh lebih kecil dari jumlah penghuni aktif (' . $terisiSaatIni . ').');
        }

        $data = [
            'kode_gedung'     => $kodeGedung,
            'nama_gedung'     => $namaGedung,
            'jenis_asrama'    => $jenisAsrama,
            'jumlah_lantai'   => $jumlahLantai,
            'kapasitas_total' => $kapasitasTotal,
        ];

        if ($idGedung > 0) {
            $lama = $this->gedungModel->find($idGedung);
            if (! $lama) {
                return redirect()->to('/pengurus/gedung')->with('error', 'Gedung tidak ditemukan.');
            }
            $this->gedungModel->update($idGedung, $data);
            $this->auditService->catat(
                'PENGURUS',
                'Ubah gedung',
                'Gedung ' . $namaGedung,
                'gedung',
                $idGedung,
                'Perubahan data gedung ' . $namaGedung . ' (' . $jenisAsrama . ')',
                $lama,
                $data
            );
            return redirect()->to('/pengurus/gedung')->with('success', 'Data gedung ' . $namaGedung . ' berhasil diperbarui.');
        }

        $this->gedungModel->insert($data);
        $newId = (int) $this->gedungModel->getInsertID();
        $this->auditService->catat(
            'PENGURUS',
            'Tambah gedung',
            'Gedung ' . $namaGedung,
            'gedung',
            $newId,
            'Kapasitas ' . $kapasitasTotal . ' (' . $jumlahLantai . ' lantai, ' . $jenisAsrama . ')',
            null,
            $data
        );

        return redirect()->to('/pengurus/gedung')->with('success', 'Gedung ' . $namaGedung . ' berhasil ditambahkan.');
    }

    public function hapusGedung()
    {
        $idGedung = (int) $this->request->getPost('id_gedung');
        $kataKunci = trim((string) $this->request->getPost('kata_kunci'));

        if (strtoupper($kataKunci) !== 'HAPUS') {
            return redirect()->to('/pengurus/gedung')->with('error', 'Konfirmasi gagal: Anda wajib mengetik kata HAPUS.');
        }

        $gedung = $this->gedungModel->find($idGedung);
        if (! $gedung) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Gedung tidak ditemukan.');
        }

        $terisiGedung = $this->getTerisiPerGedung();
        if (($terisiGedung[$idGedung] ?? 0) > 0) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Gedung masih memiliki penghuni dan tidak dapat dihapus.');
        }

        $jumlahKamar = (int) $this->kamarModel->where('id_gedung', $idGedung)->countAllResults();
        if ($jumlahKamar > 0) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Hapus atau pindahkan seluruh kamar di gedung ini terlebih dahulu sebelum menghapus gedung.');
        }

        $this->gedungModel->delete($idGedung);
        $this->auditService->catat(
            'PENGURUS',
            'Hapus gedung',
            'Gedung ' . $gedung['nama_gedung'],
            'gedung',
            $idGedung,
            'Menghapus gedung ' . $gedung['nama_gedung'] . ' (' . $gedung['kode_gedung'] . ')',
            $gedung,
            null
        );

        return redirect()->to('/pengurus/gedung')->with('success', 'Gedung ' . $gedung['nama_gedung'] . ' berhasil dihapus.');
    }

    public function kamar()
    {
        $gedungs = $this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();
        $selectedGedungId = (int) ($this->request->getGet('gedung_id') ?: 0);
        if ($selectedGedungId <= 0 && ! empty($gedungs)) {
            $selectedGedungId = (int) $gedungs[0]['id_gedung'];
        }

        $filterLantai = (string) ($this->request->getGet('lantai') ?: 'SEMUA');
        $filterStatus = strtoupper((string) ($this->request->getGet('status') ?: 'SEMUA'));
        $viewMode     = (string) ($this->request->getGet('mode') ?: 'kartu');

        $terisiKamar = $this->getTerisiPerKamar();
        $terisiGedung = $this->getTerisiPerGedung();

        $gedungAktif = null;
        foreach ($gedungs as $g) {
            if ((int) $g['id_gedung'] === $selectedGedungId) {
                $gedungAktif = $g;
                $gedungAktif['terisi'] = $terisiGedung[$selectedGedungId] ?? 0;
                break;
            }
        }

        $kamars = [];
        if ($selectedGedungId > 0) {
            $builder = $this->kamarModel
                ->select('kamar.*, gedung.nama_gedung, gedung.kode_gedung, gedung.jenis_asrama')
                ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'inner')
                ->where('kamar.id_gedung', $selectedGedungId);

            if ($filterLantai !== 'SEMUA' && is_numeric($filterLantai)) {
                $builder->where('kamar.lantai', (int) $filterLantai);
            }

            $rawKamars = $builder->orderBy('kamar.lantai', 'ASC')->orderBy('kamar.nomor_kamar', 'ASC')->findAll();

            foreach ($rawKamars as $k) {
                $idK = (int) $k['id_kamar'];
                $kap = (int) $k['kapasitas'];
                $terisi = $terisiKamar[$idK] ?? 0;
                $sisa = max(0, $kap - $terisi);

                if ($terisi <= 0) {
                    $statusKamar = 'KOSONG';
                } elseif ($terisi >= $kap) {
                    $statusKamar = 'PENUH';
                } else {
                    $statusKamar = 'TERISI_SEBAGIAN';
                }

                if ($filterStatus !== 'SEMUA' && $filterStatus !== $statusKamar) {
                    continue;
                }

                $k['terisi'] = $terisi;
                $k['sisa'] = $sisa;
                $k['status_kamar'] = $statusKamar;
                $kamars[] = $k;
            }
        }

        return view('pengurus/kamar', [
            'title'            => 'Manajemen Kamar Asrama - Ma\'had Al-Jami\'ah UINSA',
            'gedungs'          => $gedungs,
            'gedungAktif'      => $gedungAktif,
            'selectedGedungId' => $selectedGedungId,
            'kamars'           => $kamars,
            'filterLantai'     => $filterLantai,
            'filterStatus'     => $filterStatus,
            'viewMode'         => $viewMode,
        ]);
    }

    public function simpanKamar()
    {
        $idKamar = (int) ($this->request->getPost('id_kamar') ?: 0);
        $idGedung = (int) $this->request->getPost('id_gedung');
        $nomorKamar = strtoupper(trim((string) $this->request->getPost('nomor_kamar')));
        $lantai = (int) $this->request->getPost('lantai');
        $kapasitas = (int) $this->request->getPost('kapasitas');

        $gedung = $this->gedungModel->find($idGedung);
        if (! $gedung) {
            return redirect()->to('/pengurus/kamar')->with('error', 'Gedung induk tidak ditemukan.');
        }

        if ($nomorKamar === '' || $lantai <= 0 || $lantai > (int) $gedung['jumlah_lantai'] || $kapasitas <= 0) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Periksa nomor kamar, lantai (maks. ' . $gedung['jumlah_lantai'] . '), dan kapasitas kamar.');
        }

        // Validasi duplikasi nomor kamar dalam gedung yang sama
        $builderKamar = $this->kamarModel->where('id_gedung', $idGedung)
            ->where('nomor_kamar', $nomorKamar);
        if ($idKamar > 0) {
            $builderKamar->where('id_kamar !=', $idKamar);
        }
        if ($builderKamar->first()) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Nomor kamar "' . $nomorKamar . '" sudah ada di ' . $gedung['nama_gedung'] . '. Gunakan nomor kamar yang lain.');
        }

        $totalKapKamarLain = $this->getTotalKapasitasKamarGedung($idGedung, $idKamar > 0 ? $idKamar : null);
        if (($totalKapKamarLain + $kapasitas) > (int) $gedung['kapasitas_total']) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Total kapasitas kamar melebihi kapasitas gedung ' . $gedung['nama_gedung'] . ' (' . $gedung['kapasitas_total'] . ').');
        }

        $terisiKamar = $this->getTerisiPerKamar();
        $terisiSaatIni = $idKamar > 0 ? ($terisiKamar[$idKamar] ?? 0) : 0;
        if ($kapasitas < $terisiSaatIni) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Kapasitas kamar tidak boleh lebih kecil dari penghuni aktif (' . $terisiSaatIni . ').');
        }

        $data = [
            'id_gedung'   => $idGedung,
            'nomor_kamar' => $nomorKamar,
            'lantai'      => $lantai,
            'kapasitas'   => $kapasitas,
        ];

        if ($idKamar > 0) {
            $lama = $this->kamarModel->find($idKamar);
            if (! $lama) {
                return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('error', 'Kamar tidak ditemukan.');
            }
            $this->kamarModel->update($idKamar, $data);
            $this->auditService->catat(
                'PENGURUS',
                'Ubah kamar',
                'Kamar ' . $nomorKamar,
                'kamar',
                $idKamar,
                'Ubah kamar ' . $nomorKamar . ' di ' . $gedung['nama_gedung'] . ' (' . $gedung['jenis_asrama'] . ')',
                $lama,
                $data
            );
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('success', 'Data kamar ' . $nomorKamar . ' berhasil diperbarui.');
        }

        $this->kamarModel->insert($data);
        $newId = (int) $this->kamarModel->getInsertID();
        $this->auditService->catat(
            'PENGURUS',
            'Tambah kamar',
            'Kamar ' . $nomorKamar,
            'kamar',
            $newId,
            'Kapasitas ' . $kapasitas . ' orang, Lantai ' . $lantai . ' (' . $gedung['nama_gedung'] . ' / ' . $gedung['jenis_asrama'] . ')',
            null,
            $data
        );

        return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('success', 'Kamar ' . $nomorKamar . ' berhasil ditambahkan.');
    }

    public function hapusKamar()
    {
        $idKamar = (int) $this->request->getPost('id_kamar');
        $kataKunci = trim((string) $this->request->getPost('kata_kunci'));

        if (strtoupper($kataKunci) !== 'HAPUS') {
            return redirect()->to('/pengurus/kamar')->with('error', 'Konfirmasi gagal: Anda wajib mengetik kata HAPUS.');
        }

        $kamar = $this->kamarModel->find($idKamar);
        if (! $kamar) {
            return redirect()->to('/pengurus/kamar')->with('error', 'Kamar tidak ditemukan.');
        }

        $terisiKamar = $this->getTerisiPerKamar();
        if (($terisiKamar[$idKamar] ?? 0) > 0) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $kamar['id_gedung'])
                ->with('error', 'Kamar masih memiliki penghuni dan tidak dapat dihapus.');
        }

        $this->kamarModel->delete($idKamar);
        $this->auditService->catat(
            'PENGURUS',
            'Hapus kamar',
            'Kamar ' . $kamar['nomor_kamar'],
            'kamar',
            $idKamar,
            'Menghapus kamar ' . $kamar['nomor_kamar'],
            $kamar,
            null
        );

        return redirect()->to('/pengurus/kamar?gedung_id=' . $kamar['id_gedung'])->with('success', 'Kamar ' . $kamar['nomor_kamar'] . ' berhasil dihapus.');
    }

    public function checkin()
    {
        $q = trim((string) $this->request->getGet('q'));
        $asrama = strtoupper((string) ($this->request->getGet('jenis_asrama') ?: 'SEMUA'));
        $selectedId = (int) ($this->request->getGet('pendaftaran_id') ?: 0);

        $builder = $this->pendaftaranModel
            ->select('
                pendaftaran.*,
                mahasantri.nama_lengkap,
                mahasantri.nim,
                mahasantri.fakultas,
                mahasantri.program_studi
            ')
            ->join('mahasantri', 'mahasantri.id_mahasantri = pendaftaran.id_mahasantri', 'inner')
            ->join('penempatan_kamar', 'penempatan_kamar.id_pendaftaran = pendaftaran.id_pendaftaran AND penempatan_kamar.tgl_keluar IS NULL', 'left')
            ->whereIn('pendaftaran.status_pendaftaran', ['MUKIM_RESMI', 'LUNAS'])
            ->where('penempatan_kamar.id_penempatan', null);

        if ($q !== '') {
            $builder->groupStart()
                ->like('mahasantri.nama_lengkap', $q)
                ->orLike('pendaftaran.nomor_registrasi', $q)
                ->groupEnd();
        }

        if (in_array($asrama, ['PUTRA', 'PUTRI'], true)) {
            $builder->where('pendaftaran.jenis_asrama', $asrama);
        }

        $menungguList = $builder->orderBy('mahasantri.nama_lengkap', 'ASC')->findAll();

        $terisiKamar = $this->getTerisiPerKamar();
        $terisiGedung = $this->getTerisiPerGedung();

        $allKamars = $this->kamarModel
            ->select('kamar.*, gedung.nama_gedung, gedung.jenis_asrama, gedung.kapasitas_total AS kapasitas_gedung')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'inner')
            ->orderBy('gedung.nama_gedung', 'ASC')
            ->orderBy('kamar.nomor_kamar', 'ASC')
            ->findAll();

        $kamarTersedia = [];
        foreach ($allKamars as $k) {
            $idK = (int) $k['id_kamar'];
            $idG = (int) $k['id_gedung'];
            $terisiK = $terisiKamar[$idK] ?? 0;
            $terisiG = $terisiGedung[$idG] ?? 0;
            $sisaKamar = max(0, (int) $k['kapasitas'] - $terisiK);
            $sisaGedung = max(0, (int) $k['kapasitas_gedung'] - $terisiG);

            $k['terisi_kamar'] = $terisiK;
            $k['sisa_kamar'] = $sisaKamar;
            $k['sisa_gedung'] = $sisaGedung;
            $kamarTersedia[] = $k;
        }

        $terpilih = null;
        if ($selectedId > 0) {
            foreach ($menungguList as $m) {
                if ((int) $m['id_pendaftaran'] === $selectedId) {
                    $terpilih = $m;
                    break;
                }
            }
        }
        if (! $terpilih && ! empty($menungguList)) {
            $terpilih = $menungguList[0];
        }

        return view('pengurus/checkin_penempatan', [
            'title'         => 'Check-in & Penempatan Kamar - Ma\'had Al-Jami\'ah UINSA',
            'menungguList'  => $menungguList,
            'terpilih'      => $terpilih,
            'kamarTersedia' => $kamarTersedia,
            'q'             => $q,
            'asrama'        => $asrama,
        ]);
    }

    public function tempatkan()
    {
        $idPendaftaran = (int) $this->request->getPost('id_pendaftaran');
        $idKamar = (int) $this->request->getPost('id_kamar');
        $dokBukti = $this->request->getPost('dok_bukti_pendaftaran') ? 1 : 0;
        $dokPernyataan = $this->request->getPost('dok_surat_pernyataan') ? 1 : 0;
        $dokBayar = $this->request->getPost('dok_bukti_pembayaran') ? 1 : 0;
        $dokFoto = $this->request->getPost('dok_pasfoto') ? 1 : 0;
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        $pendaftaran = $this->pendaftaranModel->getDetailLengkap($idPendaftaran);
        if (! $pendaftaran) {
            return redirect()->to('/pengurus/checkin')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        if ($pendaftaran['status_pendaftaran'] !== 'MUKIM_RESMI') {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Penempatan kamar hanya dapat dilakukan setelah berstatus MUKIM_RESMI (lunas & periode pendaftaran ditutup). Status saat ini: ' . $pendaftaran['status_pendaftaran'] . '.');
        }

        if ($dokBukti !== 1 || $dokPernyataan !== 1 || $dokBayar !== 1 || $dokFoto !== 1) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Seluruh dokumen check-in wajib dicentang dan diverifikasi sebelum penempatan kamar.');
        }

        $kamar = $this->kamarModel
            ->select('kamar.*, gedung.nama_gedung, gedung.jenis_asrama, gedung.kapasitas_total AS kapasitas_gedung')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'inner')
            ->where('kamar.id_kamar', $idKamar)
            ->first();

        if (! $kamar) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Kamar tujuan tidak ditemukan.');
        }

        if ($kamar['jenis_asrama'] !== $pendaftaran['jenis_asrama']) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Jenis asrama kamar (' . $kamar['jenis_asrama'] . ') tidak sesuai dengan jenis kelamin/asrama mahasantri (' . $pendaftaran['jenis_asrama'] . ').');
        }

        $terisiKamar = $this->getTerisiPerKamar();
        $terisiGedung = $this->getTerisiPerGedung();

        $terisiK = $terisiKamar[$idKamar] ?? 0;
        $terisiG = $terisiGedung[(int) $kamar['id_gedung']] ?? 0;

        if ($terisiK >= (int) $kamar['kapasitas']) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Penempatan ditolak: kamar ' . $kamar['nomor_kamar'] . ' sudah mencapai kapasitas maksimal (' . $kamar['kapasitas'] . ').');
        }

        if ($terisiG >= (int) $kamar['kapasitas_gedung']) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Penempatan ditolak: kapasitas gedung ' . $kamar['nama_gedung'] . ' sudah penuh.');
        }

        $idPengurus = $this->getIdPengurusAktif();

        $db = \Config\Database::connect();
        $db->transStart();

        $existingCheckin = $this->checkinModel->where('id_pendaftaran', $idPendaftaran)->first();
        $checkinData = [
            'id_pendaftaran'        => $idPendaftaran,
            'id_pengurus'           => $idPengurus,
            'dok_bukti_pendaftaran' => $dokBukti,
            'dok_surat_pernyataan'  => $dokPernyataan,
            'dok_bukti_pembayaran'  => $dokBayar,
            'dok_pasfoto'           => $dokFoto,
            'waktu_checkin'         => date('Y-m-d H:i:s'),
        ];

        if ($existingCheckin) {
            $this->checkinModel->update((int) $existingCheckin['id_checkin'], $checkinData);
        } else {
            $this->checkinModel->insert($checkinData);
        }

        $existingPenempatan = $this->penempatanModel->where('id_pendaftaran', $idPendaftaran)->first();
        $penempatanData = [
            'id_pendaftaran' => $idPendaftaran,
            'id_kamar'       => $idKamar,
            'id_pengurus'    => $idPengurus,
            'tgl_masuk'      => date('Y-m-d'),
            'tgl_keluar'     => null,
            'keterangan'     => $keterangan !== '' ? $keterangan : 'Check-in & penempatan kamar resmi',
        ];

        if ($existingPenempatan) {
            $this->penempatanModel->update((int) $existingPenempatan['id_penempatan'], $penempatanData);
            $idPenempatan = (int) $existingPenempatan['id_penempatan'];
        } else {
            $this->penempatanModel->insert($penempatanData);
            $idPenempatan = (int) $this->penempatanModel->getInsertID();
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Gagal menyimpan penempatan kamar ke database.');
        }

        $this->auditService->catat(
            'PENGURUS',
            'Penempatan kamar',
            'Kamar ' . $kamar['nomor_kamar'] . ' (' . $kamar['nama_gedung'] . ')',
            'penempatan_kamar',
            $idPenempatan,
            'Menempatkan ' . $pendaftaran['nama_lengkap'] . ' (' . $pendaftaran['nomor_registrasi'] . ') ke kamar ' . $kamar['nomor_kamar'],
            null,
            'Kamar ' . $kamar['nomor_kamar'] . ' - ' .$kamar['nama_gedung']
        );

        return redirect()->to('/pengurus/mukim')
            ->with('success', $pendaftaran['nama_lengkap'] . ' berhasil ditempatkan di kamar ' . $kamar['nomor_kamar'] . ' (' .$kamar['nama_gedung'] . ').');
    }

    public function mukim()
    {
        $q = trim((string)$this->request->getGet('q'));
        $statusFilter = strtoupper((string) ($this->request->getGet('status') ?: 'SEMUA'));
        $asramaFilter = strtoupper((string) ($this->request->getGet('jenis_asrama') ?: 'SEMUA'));
        $gedungFilter = (int) ($this->request->getGet('gedung_id') ?: 0);
        $jalurFilter  = strtoupper((string) ($this->request->getGet('jalur') ?: 'SEMUA'));

        $builder =$this->pendaftaranModel
            ->select('
                pendaftaran.*,
                mahasantri.nama_lengkap,
                mahasantri.nim,
                gedung.id_gedung,
                gedung.nama_gedung,
                kamar.nomor_kamar,
                penempatan_kamar.id_penempatan,
                penempatan_kamar.tgl_masuk
            ')
            ->join('mahasantri', 'mahasantri.id_mahasantri = pendaftaran.id_mahasantri', 'inner')
            ->join('penempatan_kamar', 'penempatan_kamar.id_pendaftaran = pendaftaran.id_pendaftaran', 'left')
            ->join('kamar', 'kamar.id_kamar = penempatan_kamar.id_kamar', 'left')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'left')
            ->whereIn('pendaftaran.status_pendaftaran', ['MUKIM_RESMI', 'TIDAK_MUKIM']);

        if ($q !== '') {$builder->groupStart()
                ->like('mahasantri.nama_lengkap', $q)
                ->orLike('pendaftaran.nomor_registrasi', $q)
                ->groupEnd();
        }

        if ($statusFilter !== 'SEMUA' && in_array($statusFilter, ['MUKIM_RESMI', 'TIDAK_MUKIM'], true)) {
            $builder->where('pendaftaran.status_pendaftaran',$statusFilter);
        }

        if (in_array($asramaFilter, ['PUTRA', 'PUTRI'], true)) {
            $builder->where('pendaftaran.jenis_asrama',$asramaFilter);
        }

        if ($gedungFilter > 0) {
            $builder->where('gedung.id_gedung',$gedungFilter);
        }

        if (in_array($jalurFilter, ['BARU', 'LAMA'], true)) {
            $builder->where('pendaftaran.kategori_pendaftar',$jalurFilter);
        }

        $mukimList =$builder->orderBy('mahasantri.nama_lengkap', 'ASC')->findAll();
        $gedungs =$this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();

        return view('pengurus/mahasantri_mukim', [
            'title'     => 'Data Mahasantri Mukim - Ma\'had Al-Jami\'ah UINSA',
            'mukimList' => $mukimList,
            'gedungs'   => $gedungs,
            'filters'   => [
                'q'            => $q,
                'status'       => $statusFilter,
                'jenis_asrama' => $asramaFilter,
                'gedung_id'    => $gedungFilter,
                'jalur'        => $jalurFilter,
            ],
        ]);
    }

    public function ubahStatusMukim()
    {
        $idPendaftaran = (int)$this->request->getPost('id_pendaftaran');
        $alasan = strtoupper(trim((string)$this->request->getPost('alasan_tidak_mukim')));
        $kataKunci = trim((string)$this->request->getPost('kata_kunci'));

        $allowedAlasan = ['MENGUNDURKAN_DIRI', 'DIKELUARKAN', 'BERHENTI_TINGGAL'];
        if (! in_array($alasan,$allowedAlasan, true)) {
            return redirect()->to('/pengurus/mukim')->with('error', 'Pilih alasan wajib (Mengundurkan diri, Dikeluarkan, atau Berhenti tinggal).');
        }

        if (strtoupper($kataKunci) !== 'TIDAK MUKIM') {
            return redirect()->to('/pengurus/mukim')->with('error', 'Konfirmasi gagal: Anda wajib mengetik kata kunci TIDAK MUKIM.');
        }

        $pendaftaran = $this->pendaftaranModel->getDetailLengkap($idPendaftaran);
        if (! $pendaftaran ||$pendaftaran['status_pendaftaran'] !== 'MUKIM_RESMI') {
            return redirect()->to('/pengurus/mukim')->with('error', 'Hanya mahasantri berstatus MUKIM_RESMI yang dapat diubah menjadi TIDAK MUKIM.');
        }

        $nowStr = date('Y-m-d H:i:s');$todayStr = date('Y-m-d');

        $db = \Config\Database::connect();$db->transStart();

        $this->pendaftaranModel->update($idPendaftaran, [
            'status_pendaftaran' => 'TIDAK_MUKIM',
            'alasan_tidak_mukim' => $alasan,
            'waktu_tidak_mukim'  => $nowStr,
        ]);

        // Lepas penempatan kamar aktif sehingga kamar & kuota tersedia kembali
        $this->penempatanModel
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('tgl_keluar', null)
            ->set([
                'tgl_keluar' => $todayStr,
                'keterangan' => 'Status diubah menjadi TIDAK MUKIM (' . $alasan . '). Dana non-refundable.',
            ])
            ->update();

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/pengurus/mukim')->with('error', 'Gagal memperbarui status mahasantri mukim.');
        }

        $this->auditService->catat(
            'PENGURUS',
            'Ubah status mukim',
            'Pendaftar ' . $pendaftaran['nomor_registrasi'],
            'pendaftaran',
            $idPendaftaran,
            'Mengubah status ' . $pendaftaran['nama_lengkap'] . ' menjadi TIDAK MUKIM (Alasan: ' .$alasan . ', dana non-refundable, kamar & kuota dilepas)',
            'MUKIM_RESMI',
            'TIDAK_MUKIM (' . $alasan . ')'
        );

        return redirect()->to('/pengurus/mukim')
            ->with('success', 'Status ' . $pendaftaran['nama_lengkap'] . ' berhasil diubah menjadi TIDAK MUKIM. Kamar dan slot kuota telah dilepas.');
    }

    public function okupansi()
    {
        $periodes =$this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $selectedPeriodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $asramaFilter = strtoupper((string) ($this->request->getGet('jenis_asrama') ?: 'SEMUA'));

        $gedungs =$this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();
        $allKamars =$this->kamarModel->findAll();
        $terisiKamar =$this->getTerisiPerKamar();
        $terisiGedung =$this->getTerisiPerGedung();

        $kamarPerGedung = [];
        foreach ($allKamars as $k) {$idG = (int) $k['id_gedung'];$idK = (int) $k['id_kamar'];$kap = (int) $k['kapasitas'];$terisi = $terisiKamar[$idK] ?? 0;

            if (! isset($kamarPerGedung[$idG])) {
                $kamarPerGedung[$idG] = ['penuh' => 0, 'kosong' => 0];
            }

            if ($terisi <= 0) {
                $kamarPerGedung[$idG]['kosong']++;
            } elseif ($terisi >=$kap) {
                $kamarPerGedung[$idG]['penuh']++;
            }
        }

        $rincianGedung = [];$totalKapasitas = 0;
        $totalTerisi = 0;
        $kapPutra = 0;
        $terisiPutra = 0;
        $kapPutri = 0;
        $terisiPutri = 0;
        $gedungSisaTerbesar = null;

        foreach ($gedungs as $g) {$idG = (int) $g['id_gedung'];$kap = (int) $g['kapasitas_total'];$terisi = $terisiGedung[$idG] ?? 0;
            $sisa = max(0, $kap -$terisi);
            $persen =$kap > 0 ? round(($terisi / $kap) * 100, 1) : 0.0;

            if ($g['jenis_asrama'] === 'PUTRA') {
                $kapPutra +=$kap;
                $terisiPutra +=$terisi;
            } else {
                $kapPutri +=$kap;
                $terisiPutri +=$terisi;
            }

            if (in_array($asramaFilter, ['PUTRA', 'PUTRI'], true) && $g['jenis_asrama'] !==$asramaFilter) {
                continue;
            }

            $totalKapasitas +=$kap;
            $totalTerisi +=$terisi;

            $item = [
                'id_gedung'    => $idG,
                'nama_gedung'  => $g['nama_gedung'],
                'jenis_asrama' => $g['jenis_asrama'],
                'kapasitas'    => $kap,
                'terisi'       => $terisi,
                'sisa'         => $sisa,
                'persen'       => $persen,
                'kamar_penuh'  => $kamarPerGedung[$idG]['penuh'] ?? 0,
                'kamar_kosong' => $kamarPerGedung[$idG]['kosong'] ?? 0,
            ];
            $rincianGedung[] =$item;

            if ($gedungSisaTerbesar === null || $sisa >$gedungSisaTerbesar['sisa']) {
                $gedungSisaTerbesar =$item;
            }
        }

        $totalSisa = max(0, $totalKapasitas -$totalTerisi);
        $tingkatOkupansi =$totalKapasitas > 0 ? round(($totalTerisi / $totalKapasitas) * 100, 1) : 0.0;

        return view('pengurus/rekap_okupansi', [
            'title'               => 'Rekap Okupansi Asrama - Ma\'had Al-Jami\'ah UINSA',
            'periodes'            => $periodes,
            'selectedPeriodeId'   => $selectedPeriodeId,
            'asramaFilter'        => $asramaFilter,
            'rincianGedung'       => $rincianGedung,
            'totalKapasitas'      => $totalKapasitas,
            'totalTerisi'         => $totalTerisi,
            'totalSisa'           => $totalSisa,
            'tingkatOkupansi'     => $tingkatOkupansi,
            'kapPutra'            => $kapPutra,
            'terisiPutra'         => $terisiPutra,
            'persenPutra'         => $kapPutra > 0 ? round(($terisiPutra / $kapPutra) * 100, 1) : 0.0,
            'kapPutri'            =>$kapPutri,
            'terisiPutri'         => $terisiPutri,
            'persenPutri'         => $kapPutri > 0 ? round(($terisiPutri / $kapPutri) * 100, 1) : 0.0,
            'gedungSisaTerbesar'  =>$gedungSisaTerbesar,
        ]);
    }
}