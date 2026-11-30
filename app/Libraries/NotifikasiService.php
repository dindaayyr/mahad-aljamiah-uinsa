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
        $now = date('Y-m-d H:i:s');
        $nomorRegistrasi = null;
        if ($idPendaftaran !== null) {
            $registration = \Config\Database::connect()->table('pendaftaran')
                ->select('nomor_registrasi')
                ->where('id_pendaftaran', $idPendaftaran)
                ->get()
                ->getRowArray();
            $nomorRegistrasi = $registration['nomor_registrasi'] ?? null;
        }

        $message = view('emails/pesan_umum', [
            'subject' => $subjek,
            'message' => $pesan,
        ]);
        $messageColumn = \Config\Database::connect()->fieldExists('pesan', 'notifikasi_email') ? 'pesan' : 'isi_pesan';
        $notificationId = $this->notifModel->insert([
            'id_pengguna' => $idPengguna,
            'id_pendaftaran' => $idPendaftaran,
            'nomor_registrasi' => $nomorRegistrasi,
            'kunci_idempotensi' => null,
            'jenis_notifikasi' => $jenisNotifikasi,
            'kanal' => strtoupper($kanal),
            'email_tujuan' => $emailTujuan,
            'subjek' => mb_substr($subjek, 0, 180),
            'status_kirim' => 'PENDING',
            'pesan_error' => null,
            'sudah_dibaca' => 0,
            'waktu_dibuat' => $now,
            'waktu_kirim' => null,
            $messageColumn => $message,
        ]);
        if ($notificationId === false) {
            throw new \RuntimeException('Riwayat notifikasi email tidak dapat disimpan.');
        }

        $status = 'GAGAL';
        $error = null;
        try {
            $email = Services::email();
            $email->clear(true);
            $email->setFrom((string) config('Email')->fromEmail, (string) config('Email')->fromName);
            $email->setTo($emailTujuan);
            $email->setSubject($subjek);
            $email->setMailType('html');
            $email->setMessage($message);
            if ($email->send(false)) {
                $status = 'TERKIRIM';
            } else {
                $error = 'Pengiriman email gagal. Periksa konfigurasi SMTP dan log server.';
            }
        } catch (\Throwable $exception) {
            $error = $this->sanitizeError($exception->getMessage());
        }

        if (! $this->notifModel->update((int) $notificationId, [
            'status_kirim' => $status,
            'pesan_error' => $error,
            'waktu_kirim' => $status === 'TERKIRIM' ? date('Y-m-d H:i:s') : null,
        ])) {
            throw new \RuntimeException('Status pengiriman email tidak dapat dicatat.');
        }

        if ($status !== 'TERKIRIM') {
            log_message('error', 'Pengiriman email notifikasi gagal. ID notifikasi: {id}; alasan: {reason}', [
                'id' => $notificationId,
                'reason' => $error,
            ]);
        }

        return (int) $notificationId;
    }

    private function sanitizeError(string $message): string
    {
        $emailConfig = config('Email');
        foreach ([$emailConfig->SMTPPass, $emailConfig->SMTPUser] as $secret) {
            if ($secret !== '') {
                $message = str_replace($secret, '[REDACTED]', $message);
            }
        }
        return mb_substr($message, 0, 2000);
    }
}
