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

    protected function getIdPengurusAktif(): ?int
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $pengurus = $this->pengurusModel->where('id_pengguna', $idPengguna)->first();
        return $pengurus ? (int) $pengurus['id_pengurus'] : null;
    }

    protected function getTerisiPerGedung(?int $idPeriode = null): array
    {
        $builder = $this->penempatanModel
            ->select('kamar.id_gedung, COUNT(penempatan_kamar.id_penempatan) AS terisi')
            ->join('kamar', 'kamar.id_kamar = penempatan_kamar.id_kamar', 'inner')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = penempatan_kamar.id_pendaftaran', 'inner')
            ->where('penempatan_kamar.tgl_keluar', null)
            ->where('penempatan_kamar.status_penempatan', 'AKTIF')
            ->where('pendaftaran.status_pendaftaran', 'MUKIM_RESMI')
            ->where('pendaftaran.is_simulasi', 0);

        if ($idPeriode !== null && $idPeriode > 0) {
            $builder->where('pendaftaran.id_periode', $idPeriode);
        }

        $rows = $builder->groupBy('kamar.id_gedung')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id_gedung']] = (int) $r['terisi'];
        }
        return $map;
    }

    protected function getTerisiPerKamar(?int $idPeriode = null): array
    {
        $builder = $this->penempatanModel
            ->select('penempatan_kamar.id_kamar, COUNT(penempatan_kamar.id_penempatan) AS terisi')
            ->join('pendaftaran', 'pendaftaran.id_pendaftaran = penempatan_kamar.id_pendaftaran', 'inner')
            ->where('penempatan_kamar.tgl_keluar', null)
            ->where('penempatan_kamar.status_penempatan', 'AKTIF')
            ->where('pendaftaran.status_pendaftaran', 'MUKIM_RESMI')
            ->where('pendaftaran.is_simulasi', 0);

        if ($idPeriode !== null && $idPeriode > 0) {
            $builder->where('pendaftaran.id_periode', $idPeriode);
        }

        $rows = $builder->groupBy('penempatan_kamar.id_kamar')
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

        $kamarPerGedung = $this->kamarModel->select('id_gedung, COALESCE(SUM(kapasitas), 0) AS total_kap')
            ->groupBy('id_gedung')
            ->findAll();
        $kapKamarMap = [];
        foreach ($kamarPerGedung as $kp) {
            $kapKamarMap[(int) $kp['id_gedung']] = (int) $kp['total_kap'];
        }

        $totalKapasitasPutra = 0;
        $totalKapasitasGedungPutra = 0;
        $totalTerisiPutra = 0;
        $jumlahGedungPutra = 0;

        $totalKapasitasPutri = 0;
        $totalKapasitasGedungPutri = 0;
        $totalTerisiPutri = 0;
        $jumlahGedungPutri = 0;

        foreach ($gedungs as &$g) {
            $idG = (int) $g['id_gedung'];
            $terisi = $terisiGedung[$idG] ?? 0;
            $kapKamar = $kapKamarMap[$idG] ?? 0;
            $kapGedung = (int) $g['kapasitas_total'];
            $selisih = max(0, $kapGedung - $kapKamar);

            $g['terisi'] = $terisi;
            $g['kapasitas_kamar'] = $kapKamar;
            $g['selisih_kapasitas'] = $selisih;
            $g['sisa'] = max(0, $kapKamar - $terisi);

            if ($g['jenis_asrama'] === 'PUTRA') {
                $totalKapasitasPutra += $kapKamar;
                $totalKapasitasGedungPutra += $kapGedung;
                $totalTerisiPutra += $terisi;
                $jumlahGedungPutra++;
            } else {
                $totalKapasitasPutri += $kapKamar;
                $totalKapasitasGedungPutri += $kapGedung;
                $totalTerisiPutri += $terisi;
                $jumlahGedungPutri++;
            }
        }
        unset($g);

        return view('pengurus/gedung', [
            'title'                     => 'Manajemen Gedung Asrama - Ma\'had Al-Jami\'ah UINSA',
            'gedungs'                   => $gedungs,
            'totalKapasitasPutra'       => $totalKapasitasPutra,
            'totalKapasitasGedungPutra' => $totalKapasitasGedungPutra,
            'totalTerisiPutra'          => $totalTerisiPutra,
            'jumlahGedungPutra'         => $jumlahGedungPutra,
            'totalKapasitasPutri'       => $totalKapasitasPutri,
            'totalKapasitasGedungPutri' => $totalKapasitasGedungPutri,
            'totalTerisiPutri'          => $totalTerisiPutri,
            'jumlahGedungPutri'         => $jumlahGedungPutri,
        ]);
    }

    public function simpanGedung()
    {
        $idGedung = (int) ($this->request->getPost('id_gedung') ?: 0);
        $kodeGedung = strtoupper(trim((string) $this->request->getPost('kode_gedung')));
        $namaGedung = trim((string) $this->request->getPost('nama_gedung'));
        $keterangan = trim((string) ($this->request->getPost('keterangan') ?? ''));
        $jenisAsrama = strtoupper(trim((string) $this->request->getPost('jenis_asrama')));
        $jumlahLantai = (int) $this->request->getPost('jumlah_lantai');
        $kapasitasTotal = (int) $this->request->getPost('kapasitas_total');
        $statusGedung = strtoupper(trim((string) ($this->request->getPost('status_gedung') ?? 'AKTIF')));
        if (! in_array($statusGedung, ['AKTIF', 'NONAKTIF'], true)) {
            $statusGedung = 'AKTIF';
        }

        if ($kodeGedung === '' || $namaGedung === '' || ! in_array($jenisAsrama, ['PUTRA', 'PUTRI'], true) || $jumlahLantai <= 0 || $kapasitasTotal <= 0) {
            return redirect()->to('/pengurus/gedung')->with('error', 'Data gedung tidak lengkap atau tidak valid.');
        }

        $data = [
            'kode_gedung'     => $kodeGedung,
            'nama_gedung'     => $namaGedung,
            'keterangan'      => $keterangan !== '' ? $keterangan : null,
            'jenis_asrama'    => $jenisAsrama,
            'jumlah_lantai'   => $jumlahLantai,
            'kapasitas_total' => $kapasitasTotal,
            'status_gedung'   => $statusGedung,
        ];

        if ($idGedung > 0) {
            $db = \Config\Database::connect();
            $db->transBegin();
            $lama = $db->query(
                'SELECT * FROM ' . $db->prefixTable('gedung') . ' WHERE id_gedung = ? FOR UPDATE',
                [$idGedung]
            )->getRowArray();
            if (! $lama) {
                $db->transRollback();
                return redirect()->to('/pengurus/gedung')->with('error', 'Gedung tidak ditemukan.');
            }
            $terisiSaatIni = $this->getTerisiPerGedung()[$idGedung] ?? 0;
            if ($kapasitasTotal < $terisiSaatIni) {
                $db->transRollback();
                return redirect()->to('/pengurus/gedung')
                    ->with('error', 'Kapasitas total gedung tidak boleh lebih kecil dari jumlah penghuni aktif (' . $terisiSaatIni . ').');
            }
            $totalKapasitasKamar = $this->getTotalKapasitasKamarGedung($idGedung);
            if ($kapasitasTotal < $totalKapasitasKamar) {
                $db->transRollback();
                return redirect()->to('/pengurus/gedung')
                    ->with('error', 'Kapasitas gedung tidak boleh lebih kecil dari total kapasitas kamar (' . $totalKapasitasKamar . ').');
            }
            if ($lama['jenis_asrama'] !== $jenisAsrama && $this->kamarModel->where('id_gedung', $idGedung)->countAllResults() > 0) {
                $db->transRollback();
                return redirect()->to('/pengurus/gedung')
                    ->with('error', 'Jenis asrama gedung tidak dapat diubah selama gedung masih memiliki kamar.');
            }
            $this->gedungModel->update($idGedung, $data);
            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to('/pengurus/gedung')->with('error', 'Gagal memperbarui data gedung.');
            }
            $db->transCommit();
            if ($db->transStatus() === false) {
                return redirect()->to('/pengurus/gedung')->with('error', 'Transaksi perubahan gedung gagal diselesaikan.');
            }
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
        if ($idGedung <= 0) {
            return redirect()->to('/pengurus/kamar')->with('error', 'Pilih gedung induk yang valid.');
        }

        $gedungAwal = $idKamar > 0
            ? $this->kamarModel->find($idKamar)
            : null;
        if ($idKamar > 0 && ! $gedungAwal) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('error', 'Kamar tidak ditemukan.');
        }

        $idGedungTerkunci = array_values(array_unique(array_filter([
            $idGedung,
            (int) ($gedungAwal['id_gedung'] ?? 0),
        ])));
        sort($idGedungTerkunci);
        $db = \Config\Database::connect();
        $db->transBegin();
        $placeholders = implode(',', array_fill(0, count($idGedungTerkunci), '?'));
        $gedungRows = $db->query(
            'SELECT * FROM ' . $db->prefixTable('gedung')
            . ' WHERE id_gedung IN (' . $placeholders . ') ORDER BY id_gedung FOR UPDATE',
            $idGedungTerkunci
        )->getResultArray();
        $gedungMap = [];
        foreach ($gedungRows as $row) {
            $gedungMap[(int) $row['id_gedung']] = $row;
        }
        $gedung = $gedungMap[$idGedung] ?? null;
        if (! $gedung) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar')->with('error', 'Gedung induk tidak ditemukan.');
        }

        $kamarLama = null;
        if ($idKamar > 0) {
            $kamarLama = $db->query(
                'SELECT * FROM ' . $db->prefixTable('kamar') . ' WHERE id_kamar = ? FOR UPDATE',
                [$idKamar]
            )->getRowArray();
            if (! $kamarLama || (int) $kamarLama['id_gedung'] !== (int) $gedungAwal['id_gedung']) {
                $db->transRollback();
                return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                    ->with('error', 'Data kamar berubah saat disimpan. Muat ulang halaman dan coba kembali.');
            }
        }

        if ($nomorKamar === '' || $lantai <= 0 || $lantai > (int) $gedung['jumlah_lantai'] || $kapasitas <= 0) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Periksa nomor kamar, lantai (maks. ' . $gedung['jumlah_lantai'] . '), dan kapasitas kamar.');
        }

        $totalKapKamarLain = $this->getTotalKapasitasKamarGedung($idGedung, $idKamar > 0 ? $idKamar : null);
        if (($totalKapKamarLain + $kapasitas) > (int) $gedung['kapasitas_total']) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Total kapasitas kamar melebihi kapasitas gedung ' . $gedung['nama_gedung'] . ' (' . $gedung['kapasitas_total'] . ').');
        }

        $terisiSaatIni = $idKamar > 0 ? ($this->getTerisiPerKamar()[$idKamar] ?? 0) : 0;
        if ($kapasitas < $terisiSaatIni) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Kapasitas kamar tidak boleh lebih kecil dari penghuni aktif (' . $terisiSaatIni . ').');
        }
        if (
            $idKamar > 0
            && (int) $kamarLama['id_gedung'] !== $idGedung
            && $terisiSaatIni > 0
        ) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Kamar berpenghuni tidak dapat dipindahkan ke gedung lain.');
        }

        $data = [
            'id_gedung'   => $idGedung,
            'nomor_kamar' => $nomorKamar,
            'lantai'      => $lantai,
            'kapasitas'   => $kapasitas,
        ];

        if ($idKamar > 0) {
            $this->kamarModel->update($idKamar, $data);
            $newId = $idKamar;
        } else {
            $this->kamarModel->insert($data);
            $newId = (int) $this->kamarModel->getInsertID();
        }

        if ($db->transStatus() === false || $newId < 1) {
            $db->transRollback();
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('error', 'Gagal menyimpan data kamar.');
        }
        $db->transCommit();
        if ($db->transStatus() === false) {
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)
                ->with('error', 'Transaksi penyimpanan kamar gagal diselesaikan.');
        }

        if ($idKamar > 0) {
            $this->auditService->catat(
                'PENGURUS',
                'Ubah kamar',
                'Kamar ' . $nomorKamar,
                'kamar',
                $idKamar,
                'Ubah kamar ' . $nomorKamar . ' di ' . $gedung['nama_gedung'] . ' (' . $gedung['jenis_asrama'] . ')',
                $kamarLama,
                $data
            );
            return redirect()->to('/pengurus/kamar?gedung_id=' . $idGedung)->with('success', 'Data kamar ' . $nomorKamar . ' berhasil diperbarui.');
        }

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
            ->join('penempatan_kamar', 'penempatan_kamar.id_pendaftaran = pendaftaran.id_pendaftaran AND penempatan_kamar.tgl_keluar IS NULL AND penempatan_kamar.status_penempatan = \'AKTIF\'', 'left')
            ->where('pendaftaran.is_simulasi', 0)
            ->where('pendaftaran.status_pendaftaran', 'MUKIM_RESMI')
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
                ->with('error', 'Penempatan kamar hanya dapat dilakukan setelah berstatus MUKIM_RESMI. Status saat ini: ' . $pendaftaran['status_pendaftaran'] . '.');
        }

        if ($dokBukti !== 1 || $dokPernyataan !== 1 || $dokBayar !== 1 || $dokFoto !== 1) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Seluruh dokumen check-in wajib dicentang dan diverifikasi sebelum penempatan kamar.');
        }

        $idPengurus = $this->getIdPengurusAktif();
        if ($idPengurus === null) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', 'Akun Pengurus belum terhubung dengan data pengurus. Penempatan tidak disimpan.');
        }

        $checkinData = [
            'id_pendaftaran'        => $idPendaftaran,
            'id_pengurus'           => $idPengurus,
            'dok_bukti_pendaftaran' => $dokBukti,
            'dok_surat_pernyataan'  => $dokPernyataan,
            'dok_bukti_pembayaran'  => $dokBayar,
            'dok_pasfoto'           => $dokFoto,
            'waktu_checkin'         => (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s'),
        ];

        $hasil = $this->simpanPenempatanTransaksional(
            $idPendaftaran,
            $idKamar,
            $idPengurus,
            $keterangan !== '' ? $keterangan : 'Check-in & penempatan kamar resmi',
            false,
            $checkinData
        );
        if (! $hasil['berhasil']) {
            return redirect()->to('/pengurus/checkin?pendaftaran_id=' . $idPendaftaran)
                ->with('error', $hasil['pesan']);
        }

        $kamar = $hasil['kamar'];
        $idPenempatan = (int) $hasil['id_penempatan'];
        $this->auditService->catat(
            'PENGURUS',
            'Penempatan kamar',
            'Kamar ' . $kamar['nomor_kamar'] . ' (' . $kamar['nama_gedung'] . ')',
            'penempatan_kamar',
            $idPenempatan,
            'Menempatkan ' . $pendaftaran['nama_lengkap'] . ' (' . $pendaftaran['nomor_registrasi'] . ') ke kamar ' . $kamar['nomor_kamar'],
            null,
            'Kamar ' . $kamar['nomor_kamar'] . ' - ' . $kamar['nama_gedung']
        );

        return redirect()->to('/pengurus/mukim')
            ->with('success', $pendaftaran['nama_lengkap'] . ' berhasil ditempatkan di kamar ' . $kamar['nomor_kamar'] . ' (' . $kamar['nama_gedung'] . ').');
    }

    public function pindahKamar()
    {
        $idPendaftaran = (int) $this->request->getPost('id_pendaftaran');
        $idKamar = (int) $this->request->getPost('id_kamar');
        $pendaftaran = $this->pendaftaranModel->getDetailLengkap($idPendaftaran);

        if (! $pendaftaran || $pendaftaran['status_pendaftaran'] !== 'MUKIM_RESMI') {
            return redirect()->to('/pengurus/mukim')->with('error', 'Hanya Mahasantri Mukim Resmi yang dapat dipindahkan.');
        }

        $idPengurus = $this->getIdPengurusAktif();
        if ($idPengurus === null) {
            return redirect()->to('/pengurus/mukim')
                ->with('error', 'Akun Pengurus belum terhubung dengan data pengurus. Perpindahan tidak disimpan.');
        }

        $hasil = $this->simpanPenempatanTransaksional(
            $idPendaftaran,
            $idKamar,
            $idPengurus,
            'Perpindahan kamar oleh Pengurus',
            true
        );
        if (! $hasil['berhasil']) {
            return redirect()->to('/pengurus/mukim')->with('error', $hasil['pesan']);
        }
        if (! empty($hasil['tidak_berubah'])) {
            return redirect()->to('/pengurus/mukim')->with('success', 'Mahasantri sudah menempati kamar tersebut; tidak ada perubahan.');
        }

        $kamarLama = $hasil['kamar_lama'];
        $kamarBaru = $hasil['kamar'];
        $this->auditService->catat(
            'PENGURUS',
            'Pindah kamar',
            'Pendaftar ' . $pendaftaran['nomor_registrasi'],
            'penempatan_kamar',
            (int) $hasil['id_penempatan'],
            'Memindahkan ' . $pendaftaran['nama_lengkap'] . ' dari '
                . $kamarLama['nomor_kamar'] . ' (' . $kamarLama['nama_gedung'] . ') ke '
                . $kamarBaru['nomor_kamar'] . ' (' . $kamarBaru['nama_gedung'] . ').',
            $kamarLama,
            $kamarBaru
        );

        return redirect()->to('/pengurus/mukim')
            ->with('success', $pendaftaran['nama_lengkap'] . ' berhasil dipindahkan ke kamar ' . $kamarBaru['nomor_kamar'] . '.');
    }

    private function simpanPenempatanTransaksional(
        int $idPendaftaran,
        int $idKamar,
        int $idPengurus,
        string $keterangan,
        bool $wajibSudahDitempatkan,
        ?array $checkinData = null
    ): array {
        $db = \Config\Database::connect();
        $db->transBegin();

        $pendaftaran = $db->query(
            'SELECT id_pendaftaran, status_pendaftaran, jenis_asrama FROM ' . $db->prefixTable('pendaftaran') . ' WHERE id_pendaftaran = ? FOR UPDATE',
            [$idPendaftaran]
        )->getRowArray();
        if (! $pendaftaran || $pendaftaran['status_pendaftaran'] !== 'MUKIM_RESMI') {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Status pendaftaran bukan MUKIM_RESMI; penempatan ditolak.'];
        }

        $penempatanAktif = $db->query(
            'SELECT pk.*, k.nomor_kamar, k.id_gedung, g.nama_gedung FROM ' . $db->prefixTable('penempatan_kamar') . ' pk '
            . 'INNER JOIN ' . $db->prefixTable('kamar') . ' k ON k.id_kamar = pk.id_kamar '
            . 'INNER JOIN ' . $db->prefixTable('gedung') . ' g ON g.id_gedung = k.id_gedung '
            . 'WHERE pk.id_pendaftaran = ? AND pk.tgl_keluar IS NULL AND pk.status_penempatan = ? '
            . 'ORDER BY pk.id_penempatan DESC LIMIT 1',
            [$idPendaftaran, 'AKTIF']
        )->getRowArray();
        if ($wajibSudahDitempatkan && ! $penempatanAktif) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Mahasantri belum memiliki penempatan aktif untuk dipindahkan.'];
        }
        if (! $wajibSudahDitempatkan && $penempatanAktif) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Mahasantri sudah memiliki kamar aktif. Gunakan aksi pindah kamar.'];
        }

        $gedungTujuan = $db->query(
            'SELECT id_gedung FROM ' . $db->prefixTable('kamar') . ' WHERE id_kamar = ?',
            [$idKamar]
        )->getRowArray();
        if (! $gedungTujuan) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Kamar tujuan tidak ditemukan.'];
        }

        $gedungTerkunci = $db->query(
            'SELECT id_gedung FROM ' . $db->prefixTable('gedung') . ' WHERE id_gedung = ? FOR UPDATE',
            [(int) $gedungTujuan['id_gedung']]
        )->getRowArray();
        if (! $gedungTerkunci) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Gedung kamar tujuan tidak ditemukan.'];
        }

        $kamar = $db->query(
            'SELECT k.id_kamar, k.id_gedung, k.nomor_kamar, k.kapasitas, g.nama_gedung, g.jenis_asrama, g.kapasitas_total AS kapasitas_gedung '
            . 'FROM ' . $db->prefixTable('kamar') . ' k INNER JOIN ' . $db->prefixTable('gedung') . ' g ON g.id_gedung = k.id_gedung '
            . 'WHERE k.id_kamar = ? FOR UPDATE',
            [$idKamar]
        )->getRowArray();
        if (! $kamar || (int) $kamar['id_gedung'] !== (int) $gedungTujuan['id_gedung']) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Data kamar tujuan berubah saat diproses. Muat ulang halaman dan coba kembali.'];
        }
        if ($kamar['jenis_asrama'] !== $pendaftaran['jenis_asrama']) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Jenis asrama kamar tidak sesuai dengan pendaftaran.'];
        }

        $kamarTujuanSama = $penempatanAktif && (int) $penempatanAktif['id_kamar'] === $idKamar;
        if ($kamarTujuanSama) {
            $db->transRollback();
            return ['berhasil' => true, 'tidak_berubah' => true];
        }

        $barisTerisiKamar = $db->query(
            'SELECT pk.id_penempatan FROM ' . $db->prefixTable('penempatan_kamar') . ' pk '
            . 'INNER JOIN ' . $db->prefixTable('pendaftaran') . ' p ON p.id_pendaftaran = pk.id_pendaftaran '
            . 'WHERE pk.id_kamar = ? AND pk.tgl_keluar IS NULL AND pk.status_penempatan = ? '
            . 'AND p.status_pendaftaran = ? AND p.is_simulasi = 0 FOR UPDATE',
            [$idKamar, 'AKTIF', 'MUKIM_RESMI']
        )->getResultArray();
        if (count($barisTerisiKamar) >= (int) $kamar['kapasitas']) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Kamar ' . $kamar['nomor_kamar'] . ' sudah mencapai kapasitas maksimal.'];
        }

        $barisTerisiGedung = $db->query(
            'SELECT pk.id_penempatan FROM ' . $db->prefixTable('penempatan_kamar') . ' pk '
            . 'INNER JOIN ' . $db->prefixTable('kamar') . ' k ON k.id_kamar = pk.id_kamar '
            . 'INNER JOIN ' . $db->prefixTable('pendaftaran') . ' p ON p.id_pendaftaran = pk.id_pendaftaran '
            . 'WHERE k.id_gedung = ? AND pk.tgl_keluar IS NULL AND pk.status_penempatan = ? '
            . 'AND p.status_pendaftaran = ? AND p.is_simulasi = 0 FOR UPDATE',
            [(int) $kamar['id_gedung'], 'AKTIF', 'MUKIM_RESMI']
        )->getResultArray();
        $terisiGedungSaatIni = count($barisTerisiGedung);
        if ($penempatanAktif && (int) $penempatanAktif['id_gedung'] === (int) $kamar['id_gedung']) {
            $terisiGedungSaatIni--;
        }
        if ($terisiGedungSaatIni >= (int) $kamar['kapasitas_gedung']) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Kapasitas gedung ' . $kamar['nama_gedung'] . ' sudah penuh.'];
        }

        if ($checkinData !== null) {
            $existingCheckin = $db->table('checkin')->where('id_pendaftaran', $idPendaftaran)->get()->getRowArray();
            if ($existingCheckin) {
                $this->checkinModel->update((int) $existingCheckin['id_checkin'], $checkinData);
            } else {
                $this->checkinModel->insert($checkinData);
            }
        }

        if ($penempatanAktif) {
            $this->penempatanModel->update((int) $penempatanAktif['id_penempatan'], [
                'tgl_keluar'        => (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d'),
                'status_penempatan' => 'SELESAI',
                'keterangan'        => 'Riwayat perpindahan kamar. ' . $keterangan,
            ]);
        }

        $this->penempatanModel->insert([
            'id_pendaftaran'   => $idPendaftaran,
            'id_kamar'         => $idKamar,
            'id_pengurus'      => $idPengurus,
            'tgl_masuk'        => (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d'),
            'tgl_keluar'       => null,
            'status_penempatan'=> 'AKTIF',
            'keterangan'       => $keterangan,
        ]);
        $idPenempatan = (int) $this->penempatanModel->getInsertID();

        if ($db->transStatus() === false || $idPenempatan < 1) {
            $db->transRollback();
            return ['berhasil' => false, 'pesan' => 'Gagal menyimpan penempatan kamar ke database.'];
        }

        $db->transCommit();
        if ($db->transStatus() === false) {
            return ['berhasil' => false, 'pesan' => 'Transaksi penempatan kamar gagal diselesaikan.'];
        }

        $kamarLama = $penempatanAktif
            ? [
                'nomor_kamar' => $penempatanAktif['nomor_kamar'],
                'nama_gedung' => $penempatanAktif['nama_gedung'],
                'id_gedung' => (int) $penempatanAktif['id_gedung'],
            ]
            : null;

        return [
            'berhasil'      => true,
            'id_penempatan' => $idPenempatan,
            'kamar'         => $kamar,
            'kamar_lama'    => $kamarLama,
        ];
    }

    public function mukim()
    {
        $q = trim((string)$this->request->getGet('q'));
        $statusFilter = strtoupper((string) ($this->request->getGet('status') ?: 'SEMUA'));
        $asramaFilter = strtoupper((string) ($this->request->getGet('jenis_asrama') ?: 'SEMUA'));
        $gedungFilter = (int) ($this->request->getGet('gedung_id') ?: 0);
        $jalurFilter  = strtoupper((string) ($this->request->getGet('jalur') ?: 'SEMUA'));
        $periodeFilter = (int) ($this->request->getGet('periode_id') ?: 0);

        $builder =$this->pendaftaranModel
            ->select('
                pendaftaran.*,
                mahasantri.nama_lengkap,
                mahasantri.nim,
                mahasantri.program_studi,
                mahasantri.no_whatsapp,
                periode_pendaftaran.nama_periode,
                periode_pendaftaran.gelombang_ke,
                gedung.id_gedung,
                gedung.nama_gedung,
                kamar.nomor_kamar,
                kamar.id_kamar,
                penempatan_kamar.id_penempatan,
                penempatan_kamar.tgl_masuk,
                CASE
                    WHEN pendaftaran.status_pendaftaran IN (\'LUNAS\', \'MUKIM_RESMI\', \'TIDAK_MUKIM\') THEN \'LUNAS\'
                    WHEN pendaftaran.status_pendaftaran = \'SLOT_TENTATIF\' THEN \'DP / ANGSURAN\'
                    ELSE \'BELUM LUNAS\'
                END AS status_pembayaran
            ', false)
            ->join('mahasantri', 'mahasantri.id_mahasantri = pendaftaran.id_mahasantri', 'inner')
            ->join('periode_pendaftaran', 'periode_pendaftaran.id_periode = pendaftaran.id_periode', 'inner')
            ->join('penempatan_kamar', 'penempatan_kamar.id_pendaftaran = pendaftaran.id_pendaftaran AND penempatan_kamar.tgl_keluar IS NULL AND penempatan_kamar.status_penempatan = \'AKTIF\'', 'left')
            ->join('kamar', 'kamar.id_kamar = penempatan_kamar.id_kamar', 'left')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'left')
            ->where('pendaftaran.is_simulasi', 0)
            ->whereIn('pendaftaran.status_pendaftaran', ['MUKIM_RESMI', 'TIDAK_MUKIM']);

        if ($q !== '') {$builder->groupStart()
                ->like('mahasantri.nama_lengkap', $q)
                ->orLike('pendaftaran.nomor_registrasi', $q)
                ->orLike('mahasantri.nim', $q)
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

        if ($periodeFilter > 0) {
            $builder->where('pendaftaran.id_periode', $periodeFilter);
        }

        $mukimList =$builder->orderBy('mahasantri.nama_lengkap', 'ASC')->findAll();
        $gedungs =$this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();
        $periodes =$this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $terisiKamar = $this->getTerisiPerKamar();
        $terisiGedung = $this->getTerisiPerGedung();
        $kamarPilihan = $this->kamarModel
            ->select('kamar.*, gedung.nama_gedung, gedung.jenis_asrama, gedung.kapasitas_total')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'inner')
            ->orderBy('gedung.nama_gedung', 'ASC')
            ->orderBy('kamar.nomor_kamar', 'ASC')
            ->findAll();
        foreach ($kamarPilihan as &$kamar) {
            $kamar['terisi'] = $terisiKamar[(int) $kamar['id_kamar']] ?? 0;
            $kamar['sisa_kamar'] = max(0, (int) $kamar['kapasitas'] - (int) $kamar['terisi']);
            $kamar['sisa_gedung'] = max(0, (int) $kamar['kapasitas_total'] - ($terisiGedung[(int) $kamar['id_gedung']] ?? 0));
        }
        unset($kamar);

        return view('pengurus/mahasantri_mukim', [
            'title'     => 'Data Mahasantri Mukim - Ma\'had Al-Jami\'ah UINSA',
            'mukimList' => $mukimList,
            'gedungs'   => $gedungs,
            'periodes'  => $periodes,
            'kamarPilihan' => $kamarPilihan,
            'filters'   => [
                'q'            => $q,
                'status'       => $statusFilter,
                'jenis_asrama' => $asramaFilter,
                'gedung_id'    => $gedungFilter,
                'jalur'        => $jalurFilter,
                'periode_id'   => $periodeFilter,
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

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        $nowStr = $now->format('Y-m-d H:i:s');
        $todayStr = $now->format('Y-m-d');
        $db = \Config\Database::connect();
        $db->transBegin();

        $statusTerkunci = $db->query(
            'SELECT status_pendaftaran FROM ' . $db->prefixTable('pendaftaran') . ' WHERE id_pendaftaran = ? FOR UPDATE',
            [$idPendaftaran]
        )->getRowArray();
        if (! $statusTerkunci || $statusTerkunci['status_pendaftaran'] !== 'MUKIM_RESMI') {
            $db->transRollback();
            return redirect()->to('/pengurus/mukim')
                ->with('error', 'Status Mukim berubah sebelum tindakan disimpan; muat ulang data dan coba kembali.');
        }

        $this->pendaftaranModel->where('status_pendaftaran', 'MUKIM_RESMI')->update($idPendaftaran, [
            'status_pendaftaran' => 'TIDAK_MUKIM',
            'alasan_tidak_mukim' => $alasan,
            'waktu_tidak_mukim'  => $nowStr,
        ]);
        if ($db->affectedRows() !== 1) {
            $db->transRollback();
            return redirect()->to('/pengurus/mukim')
                ->with('error', 'Status Mukim berubah sebelum tindakan disimpan; muat ulang data dan coba kembali.');
        }

        // Lepas penempatan kamar aktif sehingga kamar & kuota tersedia kembali
        $this->penempatanModel
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('tgl_keluar', null)
            ->set([
                'tgl_keluar'        => $todayStr,
                'status_penempatan' => 'SELESAI',
                'keterangan' => 'Status diubah menjadi TIDAK MUKIM (' . $alasan . '). Dana non-refundable.',
            ])
            ->update();

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to('/pengurus/mukim')->with('error', 'Gagal memperbarui status mahasantri mukim.');
        }
        $db->transCommit();
        if ($db->transStatus() === false) {
            return redirect()->to('/pengurus/mukim')->with('error', 'Transaksi perubahan status Mukim gagal diselesaikan.');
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
        $periodes = $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll();
        $selectedPeriodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $asramaFilter = strtoupper((string) ($this->request->getGet('jenis_asrama') ?: 'SEMUA'));

        $labelPeriode = 'Semua Periode';
        if ($selectedPeriodeId > 0) {
            foreach ($periodes as $p) {
                if ((int) $p['id_periode'] === $selectedPeriodeId) {
                    $labelPeriode = (string) $p['nama_periode'];
                    break;
                }
            }
        }

        $gedungs = $this->gedungModel->orderBy('id_gedung', 'ASC')->findAll();
        $allKamars = $this->kamarModel->findAll();
        $terisiKamar = $this->getTerisiPerKamar($selectedPeriodeId > 0 ? $selectedPeriodeId : null);
        $terisiGedung = $this->getTerisiPerGedung($selectedPeriodeId > 0 ? $selectedPeriodeId : null);

        $kamarPerGedung = [];
        $kapKamarMap = [];
        foreach ($allKamars as $k) {
            $idG = (int) $k['id_gedung'];
            $idK = (int) $k['id_kamar'];
            $kapKamar = (int) $k['kapasitas'];
            $terisi = $terisiKamar[$idK] ?? 0;

            if (! isset($kapKamarMap[$idG])) {
                $kapKamarMap[$idG] = 0;
            }
            $kapKamarMap[$idG] += $kapKamar;

            if (! isset($kamarPerGedung[$idG])) {
                $kamarPerGedung[$idG] = ['penuh' => 0, 'kosong' => 0];
            }

            if ($terisi <= 0) {
                $kamarPerGedung[$idG]['kosong']++;
            } elseif ($terisi >= $kapKamar) {
                $kamarPerGedung[$idG]['penuh']++;
            }
        }

        $rincianGedung = [];
        $totalKapasitas = 0;
        $totalTerisi = 0;
        $kapPutra = 0;
        $terisiPutra = 0;
        $kapPutri = 0;
        $terisiPutri = 0;
        $gedungSisaTerbesar = null;

        foreach ($gedungs as $g) {
            $idG = (int) $g['id_gedung'];
            $kap = (int) ($kapKamarMap[$idG] ?? 0);
            $batasGedung = (int) $g['kapasitas_total'];
            $terisi = $terisiGedung[$idG] ?? 0;
            $sisa = max(0, $kap - $terisi);
            $persen = $kap > 0 ? round(($terisi / $kap) * 100, 1) : 0.0;

            if ($g['jenis_asrama'] === 'PUTRA') {
                $kapPutra += $kap;
                $terisiPutra += $terisi;
            } else {
                $kapPutri += $kap;
                $terisiPutri += $terisi;
            }

            if (in_array($asramaFilter, ['PUTRA', 'PUTRI'], true) && $g['jenis_asrama'] !== $asramaFilter) {
                continue;
            }

            $totalKapasitas += $kap;
            $totalTerisi += $terisi;

            $item = [
                'id_gedung'    => $idG,
                'nama_gedung'  => $g['nama_gedung'],
                'jenis_asrama' => $g['jenis_asrama'],
                'kapasitas'    => $kap,
                'batas_gedung' => $batasGedung,
                'terisi'       => $terisi,
                'sisa'         => $sisa,
                'persen'       => $persen,
                'kamar_penuh'  => $kamarPerGedung[$idG]['penuh'] ?? 0,
                'kamar_kosong' => $kamarPerGedung[$idG]['kosong'] ?? 0,
            ];
            $rincianGedung[] = $item;

            if ($gedungSisaTerbesar === null || $sisa > $gedungSisaTerbesar['sisa']) {
                $gedungSisaTerbesar = $item;
            }
        }

        $totalSisa = max(0, $totalKapasitas - $totalTerisi);
        $tingkatOkupansi = $totalKapasitas > 0 ? round(($totalTerisi / $totalKapasitas) * 100, 1) : 0.0;

        return view('pengurus/rekap_okupansi', [
            'title'               => 'Rekap Okupansi Asrama - Ma\'had Al-Jami\'ah UINSA',
            'periodes'            => $periodes,
            'selectedPeriodeId'   => $selectedPeriodeId,
            'labelPeriode'        => $labelPeriode,
            'asramaFilter'        => $asramaFilter,
            'rincianGedung'       => $rincianGedung,
            'totalKapasitas'      => $totalKapasitas,
            'totalTerisi'         => $totalTerisi,
            'totalSisa'           => $totalSisa,
            'tingkatOkupansi'     => $tingkatOkupansi,
            'kapPutra'            => $kapPutra,
            'terisiPutra'         => $terisiPutra,
            'persenPutra'         => $kapPutra > 0 ? round(($terisiPutra / $kapPutra) * 100, 1) : 0.0,
            'kapPutri'            => $kapPutri,
            'terisiPutri'         => $terisiPutri,
            'persenPutri'         => $kapPutri > 0 ? round(($terisiPutri / $kapPutri) * 100, 1) : 0.0,
            'gedungSisaTerbesar'  => $gedungSisaTerbesar,
        ]);
    }
}