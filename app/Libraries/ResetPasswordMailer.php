<?php

namespace App\Libraries;

use Config\Services;

/**
 * Pengirim email khusus untuk tautan atur ulang kata sandi (SDD ID 1.7).
 *
 * Ini BUKAN fitur notifikasi. Notifikasi pendaftaran/pembayaran/pengingat
 * tidak lagi dikirim lewat email; semuanya tampil di halaman Notifikasi
 * portal Mahasantri (lihat NotifikasiService).
 */
class ResetPasswordMailer
{
    public function kirimTautan(string $emailTujuan, string $resetUrl): bool
    {
        try {
            $config = config('Email');
            $email  = Services::email();
            $email->clear(true);
            $email->setFrom((string) $config->fromEmail, (string) $config->fromName);
            $email->setTo($emailTujuan);
            $email->setSubject("Tautan Atur Ulang Kata Sandi - Ma'had Al-Jami'ah UINSA");
            $email->setMailType('text');
            $email->setMessage(
                "Assalamu'alaikum,\n\n"
                . "Gunakan tautan berikut untuk mengatur ulang kata sandi akun Anda (berlaku 1 jam):\n"
                . $resetUrl . "\n\n"
                . 'Jika Anda tidak meminta pengaturan ulang ini, abaikan pesan ini.'
            );

            if ($email->send(false)) {
                return true;
            }
            log_message('error', 'Email atur ulang kata sandi gagal dikirim. Periksa konfigurasi SMTP.');
        } catch (\Throwable $exception) {
            log_message('error', 'Email atur ulang kata sandi gagal dikirim: {reason}', [
                'reason' => $exception->getMessage(),
            ]);
        }

        return false;
    }
}
