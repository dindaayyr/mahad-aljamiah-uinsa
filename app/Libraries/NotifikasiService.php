<?php

namespace App\Libraries;

use App\Models\NotifikasiEmailModel;
use Config\Services;

class NotifikasiService
{
    protected NotifikasiEmailModel $notifModel;

    public function __construct()
    {
        $this->notifModel = new NotifikasiEmailModel();
    }

    public function kirim(
        string $emailTujuan,
        string $subjek,
        string $pesan,
        string $jenisNotifikasi = 'INFORMASI',
        ?int $idPengguna = null,
        ?int $idPendaftaran = null,
        string $kanal = 'EMAIL'
    ): int|bool {
        $now        = date('Y-m-d H:i:s');
        $statusKirim = 'PENDING';$waktuKirim  = null;

        try {
            $email = Services::email();
            $email->setTo($emailTujuan);
            $email->setSubject($subjek);
            $email->setMessage(nl2br(esc($pesan)));
            if ($email->send(false)) {$statusKirim = 'TERKIRIM';
                $waktuKirim  =$now;
            }
        } catch (\Throwable $e) {
            log_message('info', 'Notifikasi email dicatat ke DB (SMTP belum aktif/gagal): ' . $e->getMessage());
        }

        return $this->notifModel->insert([
            'id_pengguna'      => $idPengguna,
            'id_pendaftaran'   => $idPendaftaran,
            'jenis_notifikasi' => $jenisNotifikasi,
            'kanal'            => strtoupper($kanal),
            'email_tujuan'     => $emailTujuan,
            'subjek'           => (function_exists('mb_substr') ? mb_substr($subjek, 0, 180) : substr($subjek, 0, 180)), 'isi_pesan'        => $pesan,
            'status_kirim'     => $statusKirim,
            'sudah_dibaca'     => 0,
            'waktu_dibuat'     => $now,
            'waktu_kirim'      => $waktuKirim,
        ]);
    }
}