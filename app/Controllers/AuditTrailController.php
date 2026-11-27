<?php

namespace App\Controllers;

use App\Models\AuditTrailModel;

class AuditTrailController extends BaseController
{
    protected AuditTrailModel $auditModel;

    public function __construct()
    {
        $this->auditModel = new AuditTrailModel();
    }

    public function index()
    {
        $q        = trim((string) $this->request->getGet('q'));
        $aktor    = strtoupper(trim((string) $this->request->getGet('aktor')));
        $aksi     = trim((string) $this->request->getGet('aksi'));
        $tglMulai = trim((string) $this->request->getGet('tgl_mulai'));
        $tglAkhir = trim((string) $this->request->getGet('tgl_akhir'));
        $mode     = (string) ($this->request->getGet('mode') ?: 'tabel');
        $perPage  = (int) ($this->request->getGet('per_page') ?: 10);
        $perPage  = in_array($perPage, [5, 10, 20, 50], true) ? $perPage : 10;

        $builder = $this->auditModel->orderBy('waktu', 'DESC')->orderBy('id_audit', 'DESC');

        if ($q !== '') {
            $builder->groupStart()
                ->like('detail', $q)
                ->orLike('nama_tabel', $q)
                ->orLike('aksi', $q)
                ->groupEnd();
        }

        if ($aktor !== '' && $aktor !== 'SEMUA') {
            $builder->where('aktor', $aktor);
        }

        if ($aksi !== '' && $aksi !== 'SEMUA') {
            $builder->like('aksi', $aksi);
        }

        if ($tglMulai !== '') {
            $builder->where('waktu >=', $tglMulai . ' 00:00:00');
        }

        if ($tglAkhir !== '') {
            $builder->where('waktu <=', $tglAkhir . ' 23:59:59');
        }

        $logs  = $builder->paginate($perPage, 'audit');
        $pager = $this->auditModel->pager;

        $distinctAksi = $this->auditModel->select('DISTINCT(aksi) AS aksi')->orderBy('aksi', 'ASC')->findAll();

        return view('pengurus/audit_trail', [
            'title'        => 'Audit Trail - Ma\'had Al-Jami\'ah UINSA',
            'logs'         => $logs,
            'pager'        => $pager,
            'mode'         => $mode,
            'perPage'      => $perPage,
            'distinctAksi' => $distinctAksi,
            'filters'      => [
                'q'         => $q,
                'aktor'     => $aktor,
                'aksi'      => $aksi,
                'tgl_mulai' => $tglMulai,
                'tgl_akhir' => $tglAkhir,
            ],
        ]);
    }
}