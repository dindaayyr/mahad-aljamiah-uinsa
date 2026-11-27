<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Models\MahasantriModel;
use App\Models\PendaftaranModel;
use App\Models\PeriodePendaftaranModel;
use CodeIgniter\HTTP\ResponseInterface;

class Dashboard extends BaseController
{
    protected KuotaService $kuotaService;
    protected AuditService $audit;
    protected PeriodePendaftaranModel $periodeModel;
    protected PendaftaranModel $pendaftaranModel;
    protected MahasantriModel $mahasantriModel;

    public function __construct()
    {
        $this->kuotaService     = new KuotaService();
        $this->audit            = new AuditService();$this->periodeModel     = new PeriodePendaftaranModel();
        $this->pendaftaranModel = new PendaftaranModel();$this->mahasantriModel  = new MahasantriModel();
    }

    private function bangunQueryPendaftar(int $idPeriode, array$filters = [])
    {
        $db = \Config\Database::connect();
        $builder =$db->table('pendaftaran p')
            ->select('p.*, m.nama_lengkap, m.nim, m.fakultas, m.program_studi, m.semester, m.no_whatsapp, m.pernah_mukim, pg.email, NULL AS nomor_va, NULL AS status_va', false)
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna', 'left')
            ->join('virtual_account va', 'va.id_pendaftaran = p.id_pendaftaran', 'left')
            ->where('p.id_periode', $idPeriode);

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {$builder->groupStart()
                ->like('p.nomor_registrasi', $search)
                ->orLike('m.nama_lengkap', $search)
                ->orLike('m.nim', $search)
                ->orLike('pg.email', $search)
                ->groupEnd();
        }

        $kategori = strtoupper(trim((string) ($filters['kategori'] ?? '')));
        if (in_array($kategori, ['BARU', 'LAMA'], true)) {
            $builder->where('p.kategori_pendaftar',$kategori);
        }

        $asrama = strtoupper(trim((string) ($filters['asrama'] ?? '')));
        if (in_array($asrama, ['PUTRA', 'PUTRI'], true)) {
            $builder->where('p.jenis_asrama',$asrama);
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $builder->where('p.status_pendaftaran',$status);
        }

        return $builder->orderBy('p.waktu_daftar', 'DESC');
    }

    public function index(): string
    {
        $this->kuotaService->prosesPembatalanOtomatis();
        $periode =$this->kuotaService->getPeriodeAktif();
        if (! $periode) {
            $periode = $this->periodeModel->orderBy('gelombang_ke', 'DESC')->first();
        }
        $idPeriode = (int) ($periode['id_periode'] ?? 0);

        $filters = [
            'q'        => (string) ($this->request->getGet('q') ?? ''),
            'kategori' => (string) ($this->request->getGet('kategori') ?? ''),
            'asrama'   => (string) ($this->request->getGet('asrama') ?? ''),
            'status'   => (string) ($this->request->getGet('status') ?? ''),
        ];

        $ringkasanKuota =$idPeriode > 0 ? $this->kuotaService->getRingkasanKuota($idPeriode) : [];
        $kapasitasGedung =$this->kuotaService->getKapasitasGedungPerAsrama();

        $db = \Config\Database::connect();
        $rekapStatus = [ 'TERDAFTAR'     => 0, 'SLOT_TENTATIF' => 0, 'LUNAS'         => 0, 'MUKIM_RESMI'   => 0, 'DIBATALKAN'    => 0, ];$totalPendaftar = 0;

        if ($idPeriode > 0) {
            $rowsStatus =$db->table('pendaftaran')
                ->select('status_pendaftaran, COUNT(id_pendaftaran) AS jumlah')
                ->where('id_periode', $idPeriode)
                ->groupBy('status_pendaftaran')
                ->get()
                ->getResultArray();

            foreach ($rowsStatus as$rs) {
                $st = (string) ($rs['status_pendaftaran'] ?? '');
                $jml = (int) ($rs['jumlah'] ?? 0);
                $totalPendaftar +=$jml;
                if (isset($rekapStatus[$st])) {$rekapStatus[$st] =$jml;
                }
            }
        }

        $pendaftarList =$idPeriode > 0
            ? $this->bangunQueryPendaftar($idPeriode,$filters)->get()->getResultArray()
            : [];

        $auditLogs =$db->table('audit_trail')
            ->orderBy('waktu', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();

        return view('pengurus/dashboard', [
            'title'           => 'Dashboard Pengurus - SIM Mahasantri',
            'breadcrumb'      => 'Dashboard',
            'labelPeriode'    => $periode['nama_periode'] ?? 'Belum ada periode',
            'periode'         => $periode,
            'filters'         => $filters,
            'kuota'           => $ringkasanKuota,
            'kapasitasGedung' => $kapasitasGedung,
            'rekapStatus'     => $rekapStatus,
            'totalPendaftar'  => $totalPendaftar,
            'pendaftarList'   => $pendaftarList,
            'auditLogs'       => $auditLogs,
        ]);
    }

    public function tetapkanMukim(int $idPendaftaran)
    {
        $pendaftaran = $this->pendaftaranModel->find($idPendaftaran);
        if (! $pendaftaran) {
            return redirect()->to('pengurus/dashboard')->with('error', 'Data pendaftaran tidak ditemukan.');
        }

        $statusLama = (string) ($pendaftaran['status_pendaftaran'] ?? '');
        if ($statusLama !== 'LUNAS') {
            return redirect()->to('pengurus/dashboard')
                ->with('error', "Status hanya dapat diubah menjadi Mukim Resmi apabila status saat ini 'LUNAS' (status saat ini: '{$statusLama}').");
        }

        $this->pendaftaranModel->update($idPendaftaran, [
            'status_pendaftaran' => 'MUKIM_RESMI',
        ]);

        $idPengguna = session()->get('id_pengguna') ? (int) session()->get('id_pengguna') : null;
        $this->audit->log(
            'PENGURUS',
            'Penetapan status Mukim Resmi',
            'pendaftaran',
            $idPendaftaran,
            "Pengurus menetapkan pendaftar {$pendaftaran['nomor_registrasi']} menjadi Mukim Resmi.",
            ['status_pendaftaran' => $statusLama],
            ['status_pendaftaran' => 'MUKIM_RESMI'],
            $idPengguna
        );

        return redirect()->to('pengurus/dashboard')
            ->with('success', "Status pendaftar {$pendaftaran['nomor_registrasi']} berhasil diperbarui menjadi Mukim Resmi.");
    }

    public function eksporCsv(): ResponseInterface
    {
        $periode =$this->kuotaService->getPeriodeAktif();
        if (! $periode) {
            $periode = $this->periodeModel->orderBy('gelombang_ke', 'DESC')->first();
        }
        $idPeriode = (int) ($periode['id_periode'] ?? 0);

        $filters = [
            'q'        => (string) ($this->request->getGet('q') ?? ''),
            'kategori' => (string) ($this->request->getGet('kategori') ?? ''),
            'asrama'   => (string) ($this->request->getGet('asrama') ?? ''),
            'status'   => (string) ($this->request->getGet('status') ?? ''),
        ];

        $rows =$idPeriode > 0
            ? $this->bangunQueryPendaftar($idPeriode,$filters)->get()->getResultArray()
            : [];

        $csvLines = [];$header = [
            'No. Registrasi',
            'Nama Lengkap',
            'NIM',
            'Email',
            'Kategori',
            'Asrama',
            'Semester',
            'Fakultas',
            'Program Studi',
            'No. WhatsApp',
            'No. VA BTN',
            'Total Tagihan',
            'Status Pendaftaran',
            'Waktu Daftar',
        ];
        $csvLines[] = implode(',', array_map(static function ($v) {
            return '"' . str_replace('"', '""', (string) $v) . '"';
        }, $header));

        foreach ($rows as $r) {$line = [
                $r['nomor_registrasi'] ?? '',$r['nama_lengkap'] ?? '',
                $r['nim'] ?? '',$r['email'] ?? '',
                $r['kategori_pendaftar'] ?? '',$r['jenis_asrama'] ?? '',
                $r['semester'] ?? '',$r['fakultas'] ?? '',
                $r['program_studi'] ?? '',$r['no_whatsapp'] ?? '',
                $r['nomor_va'] ?? '',$r['total_tagihan'] ?? 0,
                $r['status_pendaftaran'] ?? '',$r['waktu_daftar'] ?? '',
            ];
            $csvLines[] = implode(',', array_map(static function ($v) {
                return '"' . str_replace('"', '""', (string) $v) . '"';
            }, $line));
        }

        $filename = 'rekap-pendaftar-mahad-' . date('Ymd-His') . '.csv';
        $content = "\xEF\xBB\xBF" . implode("\r\n", $csvLines);

        $idPengguna = session()->get('id_pengguna') ? (int) session()->get('id_pengguna') : null;
        $this->audit->log(
            'PENGURUS',
            'Ekspor rekap CSV pendaftar',
            'pendaftaran',
            null,
            'Pengurus mengekspor rekap pendaftar (' . count($rows) . ' baris) ke file ' .$filename . '.',
            null,
            ['jumlah_baris' => count($rows), 'file' => $filename],$idPengguna
        );

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($content);
    }
}