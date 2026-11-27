<?php

namespace App\Libraries;

use App\Models\AuditTrailModel;
use Config\Services;

class AuditService
{
    protected AuditTrailModel $auditModel;

    public function __construct()
    {
        $this->auditModel = new AuditTrailModel();
    }

    /**
     * Mencatat log audit trail yang bersifat append-only / immutable.
     */
    public function log(
        string $aktor,
        string $aksi,
        string $namaTabel,
        ?int $idRekaman,
        string $detail,
        $nilaiLama = null,$nilaiBaru = null,
        ?int $idPengguna = null,
        ?string $alamatIp = null,
        ?string $objek = null
    ): int|bool {
        $request = Services::request();$session = Services::session();

        $resolvedUserId =$idPengguna ?? ($session->get('id_pengguna') ? (int)$session->get('id_pengguna') : null);
        $resolvedIp     =$alamatIp ?? ($request ? $request->getIPAddress() : '127.0.0.1');

        $payload = [
            'id_pengguna' => $resolvedUserId,
            'aktor'       => in_array(strtoupper(trim($aktor)), ['PENGURUS', 'MAHASANTRI'], true) ? strtoupper(trim($aktor)) : 'SISTEM',
            'aksi'        => trim($aksi),
            'nama_tabel'  => trim($namaTabel),
            'objek'       => $objek !== null ? (function_exists('mb_substr') ? mb_substr(trim($objek), 0, 120) : substr(trim($objek), 0, 120)) : null,
            'id_rekaman'  => $idRekaman,
            'detail'      => (function_exists('mb_substr') ? mb_substr(trim($detail), 0, 255) : substr(trim($detail), 0, 255)),
            'nilai_lama'  => $this->serializeValue($nilaiLama),
            'nilai_baru'  => $this->serializeValue($nilaiBaru),
            'alamat_ip'   => substr((string) $resolvedIp, 0, 45),
            'waktu'       => date('Y-m-d H:i:s'),
        ];

        return $this->auditModel->insert($payload);
    }

    public function catat(string $aktor, string $aksi, string $objek, string $namaTabel, ?int $idRekaman, string $detail, $nilaiLama = null, $nilaiBaru = null, ?int $idPengguna = null): int|bool
    {
        return $this->log($aktor, $aksi, $namaTabel, $idRekaman, $detail, $nilaiLama, $nilaiBaru, $idPengguna, null, $objek);
    }

    private function serializeValue($val): ?string
    {
        if ($val === null) {
            return null;
        }
        if (is_string($val)) {
            return $val;
        }
        $encoded = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return $encoded !== false ? $encoded : (string)$val;
    }
}