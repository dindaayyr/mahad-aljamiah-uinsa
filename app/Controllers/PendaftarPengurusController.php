<?php

namespace App\Controllers;

use App\Models\BerkasPendaftaranModel;
use App\Models\DataOrangTuaModel;
use App\Models\KemampuanMahasantriModel;
use App\Models\PembayaranModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;

class PendaftarPengurusController extends BaseController
{
    protected PendaftaranModel $pendaftaranModel;
    protected PeriodePendaftaranModel $periodeModel;
    protected DataOrangTuaModel $ortuModel;
    protected KemampuanMahasantriModel $kemampuanModel;
    protected BerkasPendaftaranModel $berkasModel;
    protected PembayaranModel $pembayaranModel;

    public function __construct()
    {
        $this->pendaftaranModel = new PendaftaranModel();
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->ortuModel        = new DataOrangTuaModel();
        $this->kemampuanModel = new KemampuanMahasantriModel();
        $this->berkasModel      = new BerkasPendaftaranModel();
        $this->pembayaranModel  = new PembayaranModel();
    }

    public function index()
    {
        $q         = trim((string) $this->request->getGet('q'));
        $jalur     = strtoupper(trim((string) $this->request->getGet('jalur')));
        $status    = strtoupper(trim((string) $this->request->getGet('status')));
        $asrama    = strtoupper(trim((string) $this->request->getGet('jenis_asrama')));
        $periodeId = (int) ($this->request->getGet('periode_id') ?: 0);
        $tampilBatal24 = (int) $this->request->getGet('tampil_batal24') === 1;
        $perPage   = (int) ($this->request->getGet('per_page') ?: 8);
        $perPage   = in_array($perPage, [5, 8, 15, 25], true) ? $perPage : 8;

        $builder = $this->pendaftaranModel
            ->select('
                pendaftaran.*,
                mahasantri.nim,
                mahasantri.nama_lengkap,
                mahasantri.fakultas,
                mahasantri.program_studi,
                mahasantri.semester,
                periode_pendaftaran.nama_periode,
                COALESCE((
                    SELECT SUM(pembayaran.nominal)
                    FROM pembayaran
                    INNER JOIN virtual_account ON virtual_account.id_va = pembayaran.id_va
                    WHERE virtual_account.id_pendaftaran = pendaftaran.id_pendaftaran
                      AND pembayaran.status_pembayaran = \'TERVERIFIKASI\'
                ), 0) AS total_terbayar
            ')
            ->join('mahasantri', 'mahasantri.id_mahasantri = pendaftaran.id_mahasantri', 'inner')
            ->join('periode_pendaftaran', 'periode_pendaftaran.id_periode = pendaftaran.id_periode', 'inner')
            ->where('pendaftaran.is_simulasi', 0);

        // Batal otomatis 24 jam (tanpa pembayaran) disembunyikan kecuali diminta lewat filter.
        if (! $tampilBatal24) {
            $builder->where("pendaftaran.id_pendaftaran NOT IN (SELECT pb24.id_pendaftaran FROM pembatalan pb24 WHERE pb24.pemicu = 'SISTEM_24JAM')", null, false);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('pendaftaran.nomor_registrasi', $q)
                ->orLike('mahasantri.nama_lengkap', $q)
                ->orLike('mahasantri.nim', $q)
                ->groupEnd();
        }

        if (in_array($jalur, ['BARU', 'LAMA'], true)) {
            $builder->where('pendaftaran.kategori_pendaftar', $jalur);
        }

        if ($status !== '' && $status !== 'SEMUA') {
            $builder->where('pendaftaran.status_pendaftaran', $status);
        }

        if (in_array($asrama, ['PUTRA', 'PUTRI'], true)) {
            $builder->where('pendaftaran.jenis_asrama', $asrama);
        }

        if ($periodeId > 0) {
            $builder->where('pendaftaran.id_periode', $periodeId);
        }

        $pendaftarList = $builder->orderBy('pendaftaran.waktu_daftar', 'DESC')->paginate($perPage, 'pendaftar');
        $pager         = $this->pendaftaranModel->pager;

        $totalSemua = (int) $this->pendaftaranModel->where('is_simulasi', 0)->countAllResults();
        $totalBaru  = (int) $this->pendaftaranModel->where('is_simulasi', 0)->where('kategori_pendaftar', 'BARU')->countAllResults();
        $totalLama  = (int) $this->pendaftaranModel->where('is_simulasi', 0)->where('kategori_pendaftar', 'LAMA')->countAllResults();

        return view('pengurus/data_pendaftar', [
            'title'         => 'Data Pendaftar - Ma\'had Al-Jami\'ah UINSA',
            'pendaftarList' => $pendaftarList,
            'pager'         => $pager,
            'periodes'      => $this->periodeModel->orderBy('gelombang_ke', 'ASC')->findAll(),
            'totalSemua'    => $totalSemua,
            'totalBaru'     => $totalBaru,
            'totalLama'     => $totalLama,
            'perPage'       => $perPage,
            'filters'       => [
                'q'            => $q,
                'jalur'        => $jalur,
                'status'       => $status,
                'jenis_asrama' => $asrama,
                'periode_id'   => $periodeId,
                'tampil_batal24' => $tampilBatal24 ? 1 : 0,
            ],
        ]);
    }

    /**
     * Mengirim berkas pendaftar ke Pengurus. Berkas unggahan asli disimpan di WRITEPATH
     * (di luar public/), jadi tidak bisa dibuka lewat URL langsung.
     */
    public function berkas(int $idPendaftaran, int $idBerkas)
    {
        $berkas = $this->berkasModel
            ->where('id_berkas', $idBerkas)
            ->where('id_pendaftaran', $idPendaftaran)
            ->first();

        if (! $berkas) {
            return redirect()->to('/pengurus/pendaftar/' . $idPendaftaran . '?tab=berkas')
                ->with('error', 'Berkas tidak ditemukan.');
        }

        $path = str_replace('\\', '/', (string) $berkas['path_file']);
        $absolut = false;
        $baseAman = null;

        if (str_starts_with($path, 'writable/uploads/')) {
            $baseAman = realpath(WRITEPATH . 'uploads');
            $absolut = realpath(WRITEPATH . substr($path, strlen('writable/')));
        } elseif (str_starts_with($path, 'assets/uploads/')) {
            $baseAman = realpath(FCPATH . 'assets/uploads');
            $absolut = realpath(FCPATH . $path);
        }

        // Cegah akses di luar folder unggahan dan file yang tidak ada (mis. data demo hasil seeder).
        if ($baseAman === false || $baseAman === null || $absolut === false
            || ! str_starts_with($absolut, $baseAman . DIRECTORY_SEPARATOR) || ! is_file($absolut)) {
            return redirect()->to('/pengurus/pendaftar/' . $idPendaftaran . '?tab=berkas')
                ->with('error', 'File fisik berkas tidak ditemukan di server. Jika ini data demo hasil seeder, berkas memang tidak pernah diunggah.');
        }

        $ext = strtolower(pathinfo($absolut, PATHINFO_EXTENSION));
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][$ext] ?? 'application/octet-stream';
        $namaAman = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $berkas['nama_file']);

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $namaAman . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($absolut));
    }

    public function detail(int $idPendaftaran)
    {
        $detail = $this->pendaftaranModel->getDetailLengkap($idPendaftaran);
        if (! $detail) {
            return redirect()->to('/pengurus/pendaftar')->with('error', 'Data pendaftar tidak ditemukan.');
        }

        $ortu = $this->ortuModel->where('id_pendaftaran', $idPendaftaran)->first();
        $kemampuan = $this->kemampuanModel->where('id_pendaftaran', $idPendaftaran)->first();
        $berkas = $this->berkasModel->where('id_pendaftaran', $idPendaftaran)->findAll();
        $totalTerbayar = $this->pembayaranModel->getTotalTerverifikasiByPendaftaran($idPendaftaran);

        $pembayaranList = [];
        if (! empty($detail['id_va'])) {
            $pembayaranList = $this->pembayaranModel
                ->where('id_va', (int) $detail['id_va'])
                ->orderBy('waktu_bayar', 'DESC')
                ->findAll();
        }

        $db = \Config\Database::connect();
        $penempatanRiwayat = $db->table('penempatan_kamar')
            ->select('penempatan_kamar.*, kamar.nomor_kamar, kamar.lantai, gedung.nama_gedung')
            ->join('kamar', 'kamar.id_kamar = penempatan_kamar.id_kamar', 'inner')
            ->join('gedung', 'gedung.id_gedung = kamar.id_gedung', 'inner')
            ->where('penempatan_kamar.id_pendaftaran', $idPendaftaran)
            ->orderBy('penempatan_kamar.id_penempatan', 'DESC')
            ->get()
            ->getResultArray();
        $penempatan = null;
        foreach ($penempatanRiwayat as $item) {
            if ($item['tgl_keluar'] === null && $item['status_penempatan'] === 'AKTIF') {
                $penempatan = $item;
                break;
            }
        }
        $penempatan = $penempatan ?? ($penempatanRiwayat[0] ?? null);
        $pembatalan = $db->table('pembatalan')
            ->where('id_pendaftaran', $idPendaftaran)
            ->get()
            ->getRowArray();

        return view('pengurus/detail_pendaftar', [
            'title'         => 'Detail Pendaftar - ' . ($detail['nomor_registrasi'] ?? ''),
            'detail'        => $detail,
            'ortu'          => $ortu,
            'kemampuan'     => $kemampuan,
            'berkas'        => $berkas,
            'pembayaranList'=> $pembayaranList,
            'totalTerbayar' => $totalTerbayar,
            'sisaTagihan'   => max(0.0, (float) $detail['total_tagihan'] - $totalTerbayar),
            'penempatan'    => $penempatan,
            'penempatanRiwayat' => $penempatanRiwayat,
            'pembatalan'    => $pembatalan,
            'tabAktif'      => (string) ($this->request->getGet('tab') ?: 'data-diri'),
        ]);
    }
}