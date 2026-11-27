<?php

namespace App\Libraries;

use App\Models\KuotaModel;
use App\Models\PembatalanModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;
use App\Models\VirtualAccountModel;
use CodeIgniter\Database\BaseConnection;

class KuotaService
{
    protected BaseConnection $db;
    protected PeriodePendaftaranModel $periodeModel;
    protected KuotaModel $kuotaModel;
    protected PendaftaranModel $pendaftaranModel;
    protected VirtualAccountModel $vaModel;
    protected PembatalanModel $pembatalanModel;
    protected AuditService $audit;
    protected NotifikasiService $notif;

    public function __construct()
    {
        $this->db               = \Config\Database::connect();
        $this->periodeModel     = new PeriodePendaftaranModel();
        $this->kuotaModel       = new KuotaModel();
        $this->pendaftaranModel = new PendaftaranModel();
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
        $today = date('Y-m-d');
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
        $now = date('Y-m-d H:i:s');

        $totalBayarRow = $this->db->table('pembayaran pb')
            ->selectSum('pb.nominal', 'total')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->where('va.id_pendaftaran', $idPendaftaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();

        $totalDibayar = (float) ($totalBayarRow['total'] ?? 0);

        $this->db->transStart();

        $this->pendaftaranModel->update($idPendaftaran, [
            'status_pendaftaran' => 'DIBATALKAN',
        ]);

        $this->vaModel->where('id_pendaftaran', $idPendaftaran)->set([
            'status_va' => 'NONAKTIF',
        ])->update();

        $adaPembatalan = $this->pembatalanModel->where('id_pendaftaran', $idPendaftaran)->first();
        if (! $adaPembatalan) {
            $this->pembatalanModel->insert([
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
            ['status_pendaftaran' => $pendaftaran['status_pendaftaran']],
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
     * Menghitung jumlah kuota terpakai (Slot Tentatif, Lunas, Mukim Resmi) pada kategori & asrama tertentu.
     */
    public function hitungTerpakai(int $idPeriode, string $kategori, string $jenisAsrama): int
    {
        $row = $this->db->table('pendaftaran')
            ->selectCount('id_pendaftaran', 'terpakai')
            ->where('id_periode', $idPeriode)
            ->where('kategori_pendaftar', strtoupper($kategori))
            ->where('jenis_asrama', strtoupper($jenisAsrama))
            ->whereIn('status_pendaftaran', ['SLOT_TENTATIF', 'LUNAS', 'MUKIM_RESMI'])
            ->get()
            ->getRowArray();

        return (int) ($row['terpakai'] ?? 0);
    }

    /**
     * Mengembalikan ringkasan kuota per kategori pada periode tertentu.
     */
    public function getRingkasanKuota(int $idPeriode): array
    {
        $periode = $this->periodeModel->find($idPeriode);
        $statusPeriode = $periode['status_periode'] ?? 'DITUTUP';
        $today = date('Y-m-d');
        $tanggalAktif = $periode
            && $today >= (string) ($periode['tgl_buka'] ?? '9999-12-31')
            && $today <= (string) ($periode['tgl_tutup'] ?? '0000-01-01');

        $rows = $this->kuotaModel->where('id_periode', $idPeriode)->findAll();
        $result = [];

        foreach ($rows as $q) {
            $kat = strtoupper($q['kategori_pendaftar']);
            $jk  = strtoupper($q['jenis_asrama']);
            $totalKuota = (int) $q['jumlah_kuota'];
            $terpakai   = $this->hitungTerpakai($idPeriode, $kat, $jk);
            $sisa       = max(0, $totalKuota - $terpakai);

            $terbuka = ($statusPeriode === 'DIBUKA') && $tanggalAktif && ($sisa > 0);
            $labelStatus = ! $terbuka
                ? 'Penuh / Ditutup'
                : ($sisa <= 10 ? 'Hampir penuh' : 'Tersedia');

            $result[$kat . '_' . $jk] = [
                'id_kuota'           => (int) $q['id_kuota'],
                'kategori_pendaftar' => $kat,
                'jenis_asrama'       => $jk,
                'jumlah_kuota'       => $totalKuota,
                'terpakai'           => $terpakai,
                'sisa'               => $sisa,
                'terbuka'            => $terbuka,
                'label_status'       => $labelStatus,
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
        return $this->hitungTerpakai($idPeriode, $kategori, $jenisAsrama);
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
            - $this->getTerpakaiKategori($idPeriode, $kategori, $jenisAsrama));
    }

    public function cekSlotTersedia(int $idPeriode, string $kategori, string $jenisAsrama): bool
    {
        $periode = $this->periodeModel->find($idPeriode);
        $today = date('Y-m-d');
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

        $terpakai = $this->hitungTerpakai($idPeriode, $kategori, $jenisAsrama);
        return $terpakai < (int) $kuotaRow['jumlah_kuota'];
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
}