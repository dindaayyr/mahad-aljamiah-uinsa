<?php

namespace App\Libraries;

use App\Models\KuotaModel;
use App\Models\PembatalanModel;
use App\Models\PeriodePendaftaranModel;
use App\Models\VirtualAccountModel;
use CodeIgniter\Database\BaseConnection;

class KuotaService
{
    public const STATUS_PENDAFTARAN_MENGISI_KUOTA = [
        'TERDAFTAR',
        'Terdaftar',
        'SLOT_TENTATIF',
        'LUNAS',
        'MUKIM_RESMI',
    ];

    private const STATUS_PENDAFTARAN_MENGHITUNG_KUOTA = [
        'TERDAFTAR',
        'Terdaftar',
        'MUKIM_RESMI',
    ];

    protected BaseConnection $db;
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaModel $kuotaModel;
    protected VirtualAccountModel $vaModel;
    protected PembatalanModel $pembatalanModel;
    protected AuditService $audit;
    protected NotifikasiService $notif;

    public function __construct()
    {
        $this->db               = \Config\Database::connect();
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->kuotaModel       = new KuotaModel();
        $this->vaModel          = new VirtualAccountModel();
        $this->pembatalanModel  = new PembatalanModel();
        $this->audit            = new AuditService();
        $this->notif            = new NotifikasiService();
    }

    /**
     * Mengambil periode yang benar-benar sedang dibuka.
     * Status DIBUKA saja tidak cukup: tanggal mulai dan tutup tetap menjadi
     * sumber kebenaran agar periode lama tidak menerima pendaftaran baru.
     */
    public function getPeriodeAktif(): ?array
    {
        return $this->periodeModel->getPeriodeAktif();
    }

    /**
     * Menjalankan pembatalan otomatis:
     * 1) Pembayaran pertama tidak masuk dalam 24 jam sejak mendaftar.
     * 2) Belum lunas hingga batas tenggat pelunasan (H-3 penutupan gelombang).
     */
    public function prosesPembatalanOtomatis(?int $idPeriode = null): int
    {
        $this->sinkronkanPeriodeBerakhir();
        $now = date('Y-m-d H:i:s');
        $jumlahBatal = 0;

        // 1. Lewat batas 24 jam pembayaran pertama (status masih Terdaftar)
        $builder24 = $this->db->table('pendaftaran p')
            ->select('p.*, m.nama_lengkap, pg.email, pg.id_pengguna')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->where('p.status_pendaftaran', 'TERDAFTAR')
            ->where('p.is_simulasi', 0)
            ->where('p.batas_pembayaran_pertama <', $now);

        if ($idPeriode !== null) {
            $builder24->where('p.id_periode', $idPeriode);
        }

        foreach ($builder24->get()->getResultArray() as $row) {
            if ($this->batalkanOtomatisRecord($row, 'SISTEM_24JAM', 'Pembayaran pertama tidak masuk dalam 24 jam sejak mendaftar')) {
                $jumlahBatal++;
            }
        }

        // 2. Lewat batas pelunasan cicilan (H-3 penutupan gelombang) untuk status Slot Tentatif atau Terdaftar
        $builderH3 = $this->db->table('pendaftaran p')
            ->select('p.*, pr.tgl_tenggat_pelunasan, m.nama_lengkap, pg.email, pg.id_pengguna')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->where('p.status_pendaftaran', 'SLOT_TENTATIF')
            ->where('p.is_simulasi', 0)
            ->where('pr.tgl_tenggat_pelunasan <', date('Y-m-d'));

        if ($idPeriode !== null) {
            $builderH3->where('p.id_periode', $idPeriode);
        }

        foreach ($builderH3->get()->getResultArray() as $row) {
            if ($this->batalkanOtomatisRecord($row, 'SISTEM_H3', 'Belum melunasi tagihan hingga batas waktu H-3 sebelum gelombang ditutup')) {
                $jumlahBatal++;
            }
        }

        return $jumlahBatal;
    }

    /**
     * Menutup periode secara otomatis setelah tanggal penutupan dan
     * mengesahkan pendaftar yang sudah LUNAS menjadi MUKIM_RESMI.
     */
    public function sinkronkanPeriodeBerakhir(): int
    {
        $today = $this->tanggalHariIni();
        $expired = $this->periodeModel
            ->where('status_periode !=', 'DITUTUP')
            ->where('tgl_tutup <', $today)
            ->findAll();

        $jumlah = 0;
        foreach ($expired as $periode) {
            $idPeriode = (int) $periode['id_periode'];
            $this->db->transStart();
            $this->periodeModel->update($idPeriode, ['status_periode' => 'DITUTUP']);
            $this->db->table('pendaftaran')
                ->where('id_periode', $idPeriode)
                ->where('status_pendaftaran', 'LUNAS')
                ->update([
                    'status_pendaftaran' => 'MUKIM_RESMI',
                    'waktu_mukim_resmi' => date('Y-m-d H:i:s'),
                ]);
            $this->db->transComplete();

            if ($this->db->transStatus() !== false) {
                $jumlah++;
                $this->audit->log(
                    'SISTEM',
                    'Penutupan periode otomatis',
                    'periode_pendaftaran',
                    $idPeriode,
                    'Periode ' . ($periode['nama_periode'] ?? $idPeriode) . ' ditutup otomatis berdasarkan tanggal penutupan; pendaftar LUNAS disahkan menjadi Mukim Resmi.'
                );
            }
        }

        return $jumlah;
    }

    private function batalkanOtomatisRecord(array $pendaftaran, string $pemicu, string $alasan): bool
    {
        $idPendaftaran = (int) $pendaftaran['id_pendaftaran'];
        $statusYangDibatalkan = $pemicu === 'SISTEM_24JAM' ? 'TERDAFTAR' : 'SLOT_TENTATIF';
        $now = date('Y-m-d H:i:s');

        $this->db->transStart();

        $this->db->query(
            'UPDATE ' . $this->db->prefixTable('pendaftaran')
                . ' SET status_pendaftaran = status_pendaftaran WHERE id_pendaftaran = ? AND status_pendaftaran = ?',
            [$idPendaftaran, $statusYangDibatalkan]
        );
        $pendaftaranTerkini = $this->db->table('pendaftaran')
            ->where('id_pendaftaran', $idPendaftaran)
            ->get()
            ->getRowArray();

        if (! $pendaftaranTerkini || $pendaftaranTerkini['status_pendaftaran'] !== $statusYangDibatalkan) {
            $this->db->transRollback();
            return false;
        }

        $totalBayarRow = $this->db->table('pembayaran pb')
            ->selectSum('pb.nominal', 'total')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->where('va.id_pendaftaran', $idPendaftaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();

        $totalDibayar = (float) ($totalBayarRow['total'] ?? 0);

        $this->db->table('pendaftaran')
            ->where('id_pendaftaran', $idPendaftaran)
            ->where('status_pendaftaran', $statusYangDibatalkan)
            ->update(['status_pendaftaran' => 'DIBATALKAN']);

        if ($this->db->affectedRows() !== 1) {
            $this->db->transRollback();
            return false;
        }

        $this->vaModel->where('id_pendaftaran', $idPendaftaran)->set(['status_va' => 'NONAKTIF'])->update();

        $adaPembatalan = $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->first();
        if (! $adaPembatalan) {
            $idPembatalan = $this->pembatalanModel->insert([
                'id_pendaftaran'         => $idPendaftaran,
                'id_pengguna'            => $pendaftaran['id_pengguna'] ?? null,
                'pemicu'                 => $pemicu,
                'alasan'                 => $alasan,
                'waktu_peringatan_1'     => $now,
                'waktu_konfirmasi_final' => $now,
                'waktu_pembatalan'       => $now,
                'total_dibayar'          => $totalDibayar,
                'nominal_hangus'         => $totalDibayar,
            ]);

            if ($idPembatalan === false) {
                $this->db->transRollback();
                return false;
            }
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            return false;
        }

        $this->audit->log(
            'SISTEM',
            'Pembatalan otomatis',
            'pendaftaran',
            $idPendaftaran,
            "Pendaftar {$pendaftaran['nomor_registrasi']} ({$pendaftaran['nama_lengkap']}) dibatalkan otomatis: {$alasan}. Slot dilepas.",
            ['status_pendaftaran' => $statusYangDibatalkan],
            ['status_pendaftaran' => 'DIBATALKAN', 'nominal_hangus' => $totalDibayar],
            null
        );

        if (! empty($pendaftaran['email'])) {
            $this->notif->kirim(
                $pendaftaran['email'],
                'Pendaftaran Ma\'had Dibatalkan Otomatis - ' . $pendaftaran['nomor_registrasi'],
                "Assalamu'alaikum {$pendaftaran['nama_lengkap']},\n\nPendaftaran Anda dengan nomor registrasi {$pendaftaran['nomor_registrasi']} telah dibatalkan otomatis oleh sistem karena: {$alasan}.\nSlot pendaftaran telah dilepas dan dana yang sudah masuk (jika ada) bersifat non-refundable.",
                'PEMBATALAN_OTOMATIS',
                $pendaftaran['id_pengguna'] ?? null,
                $idPendaftaran
            );
        }

        return true;
    }

    /**
     * Menghitung pendaftaran aktif yang menempati kuota pada periode, kategori, dan asrama tertentu.
     * Hanya menghitung pendaftaran pada periode tersebut (digunakan untuk per-gelombang).
     */
    public function hitungTerpakai(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        $row = $this->db->table('pendaftaran')
            ->selectCount('id_pendaftaran', 'terpakai')
            ->where('id_periode', $idPeriode)
            ->where('kategori_pendaftar', strtoupper($kategori))
            ->where('jenis_asrama', strtoupper($jenisAsrama))
            ->whereIn('status_pendaftaran', self::STATUS_PENDAFTARAN_MENGHITUNG_KUOTA)
            ->get()
            ->getRowArray();

        return (int) ($row['terpakai'] ?? 0);
    }

    /**
     * Menghitung kuota terpakai GABUNGAN semua gelombang dalam satu tahun ajaran.
     *
     * Ini adalah inti dari sistem kuota gabungan: ketika Gelombang II dibuka,
     * pendaftar Gelombang I tetap dihitung dalam kapasitas yang sama.
     *
     * @param string $tahunAjaran misal '2026/2027'
     * @param string $kategori   'BARU' atau 'LAMA'
     * @param string $jenisAsrama 'PUTRA' atau 'PUTRI'
     */
    public function hitungTerpakaiGabungan(string $tahunAjaran, string $kategori, string $jenisAsrama): int
    {
        $row = $this->db->table('pendaftaran p')
            ->select('COUNT(DISTINCT p.id_pendaftaran) AS terpakai', false)
            ->join('periode_pendaftaran pp', 'pp.id_periode = p.id_periode', 'inner')
            ->where('pp.tahun_ajaran', $tahunAjaran)
            ->whereIn('pp.gelombang_ke', [1, 2])
            ->where('p.kategori_pendaftar', strtoupper($kategori))
            ->where('p.jenis_asrama', strtoupper($jenisAsrama))
            ->whereIn('p.status_pendaftaran', self::STATUS_PENDAFTARAN_MENGHITUNG_KUOTA)
            ->get()
            ->getRowArray();

        return (int) ($row['terpakai'] ?? 0);
    }

    /**
     * Menghitung kuota terpakai gabungan untuk gelombang tertentu dan semua gelombang sebelumnya
     * dalam tahun ajaran yang sama (berdasarkan gelombang_ke yang lebih kecil atau sama).
     */
    public function hitungTerpakaiSdGelombang(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return $this->hitungTerpakai($idPeriode, $kategori, $jenisAsrama);
        }

        $tahunAjaran = (string) $periode['tahun_ajaran'];
        $gelombangKe = (int) $periode['gelombang_ke'];

        // Kuota Gelombang II mencakup pendaftar kedua gelombang dalam tahun ajaran yang sama.
        $periodeIds = $this->db->table('periode_pendaftaran')
            ->select('id_periode')
            ->where('tahun_ajaran', $tahunAjaran)
            ->where('gelombang_ke >=', 1)
            ->where('gelombang_ke <=', min(2, $gelombangKe))
            ->get()
            ->getResultArray();

        $ids = array_column($periodeIds, 'id_periode');
        if (empty($ids)) {
            return 0;
        }

        $row = $this->db->table('pendaftaran p')
            ->select('COUNT(DISTINCT p.id_pendaftaran) AS terpakai', false)
            ->whereIn('p.id_periode', $ids)
            ->where('p.kategori_pendaftar', strtoupper($kategori))
            ->where('p.jenis_asrama', strtoupper($jenisAsrama))
            ->whereIn('p.status_pendaftaran', self::STATUS_PENDAFTARAN_MENGHITUNG_KUOTA)
            ->get()
            ->getRowArray();

        return (int) ($row['terpakai'] ?? 0);
    }

    /**
     * Mengembalikan ringkasan kuota per kategori pada periode tertentu.
     *
     * SISTEM KUOTA GABUNGAN:
     * Kuota yang "terisi" dihitung dari SEMUA gelombang dalam tahun ajaran yang sama
     * dengan gelombang_ke <= gelombang periode ini.
     * Jadi ketika Gelombang II dibuka, kuota Gelombang I tetap dihitung.
     */
    public function getRingkasanKuota(int $idPeriode): array
    {
        $periode = $this->periodeModel->find($idPeriode);
        if (! $periode) {
            return [];
        }

        $statusPeriode = $periode['status_periode'] ?? 'DITUTUP';
        $today = $this->tanggalHariIni();
        $tanggalAktif = $today >= (string) ($periode['tgl_buka'] ?? '9999-12-31')
            && $today <= (string) ($periode['tgl_tutup'] ?? '0000-01-01');

        $rows = $this->kuotaModel->where('id_periode', $idPeriode)->findAll();
        $result = [];

        foreach ($rows as $q) {
            $kat = strtoupper($q['kategori_pendaftar']);
            $jk  = strtoupper($q['jenis_asrama']);
            $totalKuota = (int) $q['jumlah_kuota'];

            // Kuota gabungan: hitung terpakai dari semua gelombang s.d. periode ini
            $terpakai = $this->hitungTerpakaiSdGelombang($idPeriode, $kat, $jk);
            $sisa     = max(0, $totalKuota - $terpakai);
            $persentaseTerisi = $totalKuota > 0
                ? (int) round(min(100, ($terpakai / $totalKuota) * 100))
                : 0;

            $periodeTerbuka = ($statusPeriode === 'DIBUKA') && $tanggalAktif;
            $terbuka = $periodeTerbuka && ($sisa > 0);
            $labelStatus = ! $periodeTerbuka
                ? 'Periode ditutup'
                : ($sisa <= 0 ? 'Kuota Pendaftaran Telah Penuh' : ($sisa <= 10 ? 'Hampir penuh' : 'Tersedia'));

            // Hitung berapa dari periode ini saja dan berapa dari gelombang sebelumnya
            $terpakaiPeriodeIni = $this->hitungTerpakai($idPeriode, $kat, $jk);
            $terpakaiSebelumnya = max(0, $terpakai - $terpakaiPeriodeIni);

            $result[$kat . '_' . $jk] = [
                'id_kuota'              => (int) $q['id_kuota'],
                'kategori_pendaftar'    => $kat,
                'jenis_asrama'          => $jk,
                'jumlah_kuota'          => $totalKuota,
                'terpakai'              => $terpakai,
                'terpakai_periode_ini'  => $terpakaiPeriodeIni,
                'terpakai_sebelumnya'   => $terpakaiSebelumnya,
                'sisa'                  => $sisa,
                'persentase_terisi'     => $persentaseTerisi,
                'terbuka'               => $terbuka,
                'label_status'          => $labelStatus,
            ];
        }

        return $result;
    }

    public function getRingkasanKuotaPeriode(int $idPeriode): array
    {
        return $this->getRingkasanKuota($idPeriode);
    }

    public function getTerpakaiKategori(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        // Menggunakan hitungan gabungan untuk konsistensi
        return $this->hitungTerpakaiSdGelombang($idPeriode, $kategori, $jenisAsrama);
    }

    public function getKuotaKategori(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        $row = $this->kuotaModel->where('id_periode', $idPeriode)
            ->where('kategori_pendaftar', strtoupper($kategori))
            ->where('jenis_asrama', strtoupper($jenisAsrama))->first();
        return (int) ($row['jumlah_kuota'] ?? 0);
    }

    public function getSisaKuotaKategori(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        return max(0, $this->getKuotaKategori($idPeriode, $kategori, $jenisAsrama)
            - $this->hitungTerpakaiSdGelombang($idPeriode, $kategori, $jenisAsrama));
    }

    public function cekSlotTersedia(int $idPeriode, string $kategori, string $jenisAsrama): bool
    {
        $periode = $this->periodeModel->find($idPeriode);
        $today = $this->tanggalHariIni();
        if (! $periode
            || ($periode['status_periode'] ?? '') !== 'DIBUKA'
            || $today < (string) ($periode['tgl_buka'] ?? '9999-12-31')
            || $today > (string) ($periode['tgl_tutup'] ?? '0000-01-01')) {
            return false;
        }

        $kuotaRow = $this->kuotaModel
            ->where('id_periode', $idPeriode)
            ->where('kategori_pendaftar', strtoupper($kategori))
            ->where('jenis_asrama', strtoupper($jenisAsrama))
            ->first();

        if (! $kuotaRow) {
            return false;
        }

        // Gunakan hitungan gabungan untuk cek ketersediaan
        $terpakai = $this->hitungTerpakaiSdGelombang($idPeriode, $kategori, $jenisAsrama);
        return $terpakai < (int) $kuotaRow['jumlah_kuota'];
    }

    /**
     * Mengunci kuota dan periode selama transaksi pendaftaran final.
     * SQLite memakai write-lock no-op karena tidak mendukung SELECT FOR UPDATE.
     * Menggunakan hitungan gabungan lintas gelombang.
     */
    public function kunciSlotTersedia(int $idPeriode, string $kategori, string $jenisAsrama): bool
    {
        $kategori = strtoupper($kategori);
        $jenisAsrama = strtoupper($jenisAsrama);
        $sql = 'SELECT q.jumlah_kuota, p.status_periode, p.tgl_buka, p.tgl_tutup
            FROM ' . $this->db->prefixTable('kuota') . ' q
            INNER JOIN ' . $this->db->prefixTable('periode_pendaftaran') . ' p ON p.id_periode = q.id_periode
            WHERE q.id_periode = ? AND q.kategori_pendaftar = ? AND q.jenis_asrama = ?';

        if ($this->db->DBDriver === 'SQLite3') {
            $lockKuota = $this->db->query(
                'UPDATE ' . $this->db->prefixTable('kuota')
                    . ' SET jumlah_kuota = jumlah_kuota WHERE id_periode = ? AND kategori_pendaftar = ? AND jenis_asrama = ?',
                [$idPeriode, $kategori, $jenisAsrama]
            );
            $lockPeriode = $this->db->query(
                'UPDATE ' . $this->db->prefixTable('periode_pendaftaran')
                    . ' SET status_periode = status_periode WHERE id_periode = ?',
                [$idPeriode]
            );

            if ($lockKuota === false || $lockPeriode === false) {
                throw new \RuntimeException('Gagal mengunci kuota pendaftaran.');
            }
        } else {
            $sql .= ' FOR UPDATE';
        }

        $kuotaRow = $this->db->query($sql, [$idPeriode, $kategori, $jenisAsrama])->getRowArray();
        if (! $kuotaRow) {
            return false;
        }

        $today = $this->tanggalHariIni();
        if (($kuotaRow['status_periode'] ?? '') !== 'DIBUKA'
            || $today < (string) ($kuotaRow['tgl_buka'] ?? '9999-12-31')
            || $today > (string) ($kuotaRow['tgl_tutup'] ?? '0000-01-01')) {
            return false;
        }

        return $this->hitungTerpakaiSdGelombang($idPeriode, $kategori, $jenisAsrama) < (int) $kuotaRow['jumlah_kuota'];
    }

    public function getKapasitasGedungPerAsrama(): array
    {
        $rows = $this->db->table('gedung')
            ->select('jenis_asrama, COALESCE(SUM(kapasitas_total), 0) AS total_kapasitas')
            ->groupBy('jenis_asrama')
            ->get()
            ->getResultArray();

        $map = ['PUTRA' => 0, 'PUTRI' => 0];
        foreach ($rows as $r) {
            $jk = strtoupper((string) $r['jenis_asrama']);
            if (isset($map[$jk])) {
                $map[$jk] = (int) $r['total_kapasitas'];
            }
        }
        return $map;
    }

    private function tanggalHariIni(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    }
}