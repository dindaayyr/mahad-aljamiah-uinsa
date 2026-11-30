<?php

namespace App\Libraries;

use App\Models\NotifikasiEmailModel;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Services;

class EmailNotifikasiService
{
    private BaseConnection $db;
    private NotifikasiEmailModel $notificationModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->notificationModel = new NotifikasiEmailModel();
    }

    public function kirimPendaftaran(int $idPendaftaran, ?string $penerimaUji = null): bool
    {
        $registration = $this->getPendaftaran($idPendaftaran);
        if (! $registration) {
            throw new \RuntimeException('Data pendaftaran untuk notifikasi tidak ditemukan.');
        }

        $firstPayment = (float) ($registration['biaya_dp_minimal'] ?? 5000000);
        $va = trim((string) ($registration['nomor_va'] ?? ''));
        $vaInfo = $va !== ''
            ? $va
            : 'Belum diterbitkan. Nomor VA BTN akan ditampilkan di halaman pembayaran setelah transaksi dibuat.';

        return $this->kirimTemplate(
            $registration,
            'PENDAFTARAN_BERHASIL',
            'Pendaftaran berhasil',
            'Assalamu’alaikum ' . $registration['nama_lengkap'] . ', pendaftaran Anda berhasil disimpan.',
            [
                'Nama pendaftar' => $registration['nama_lengkap'],
                'Nomor pendaftaran' => $registration['nomor_registrasi'],
                'Nomor Virtual Account BTN' => $vaInfo,
                'Pembayaran tahap pertama' => $this->rupiah($firstPayment),
                'Batas pembayaran pertama' => $this->tanggal($registration['batas_pembayaran_pertama']) . ' (24 jam sejak pendaftaran)',
            ],
            'Silakan masuk ke portal Mahasantri untuk memilih skema pembayaran dan memulai transaksi Midtrans. Gunakan nomor VA BTN yang ditampilkan pada instruksi pembayaran apabila kanal BTN dipilih. Slot belum dijamin sebelum pembayaran minimum tervalidasi melalui callback pembayaran.',
            $penerimaUji,
            $penerimaUji === null ? 'PENDAFTARAN:' . $idPendaftaran : null,
            $penerimaUji !== null
        );
    }

    public function kirimKonfirmasiPembayaran(int $idPembayaran): bool
    {
        $payment = $this->getPembayaranTerverifikasi($idPembayaran);
        if (! $payment) {
            throw new \RuntimeException('Pembayaran tervalidasi untuk notifikasi tidak ditemukan.');
        }

        $paymentType = (string) $payment['jenis_pembayaran'];
        $type = match ($paymentType) {
            'DP_TENTATIF' => 'PEMBAYARAN_DP',
            'PELUNASAN' => 'PEMBAYARAN_CICILAN',
            default => 'PEMBAYARAN_LUNAS',
        };
        $title = match ($type) {
            'PEMBAYARAN_DP' => 'Pembayaran tahap pertama berhasil',
            'PEMBAYARAN_CICILAN' => 'Pembayaran cicilan berhasil',
            default => 'Pembayaran berhasil',
        };
        $totalDibayar = (float) $payment['total_terbayar'];
        $sisaTagihan = max(0, (float) $payment['total_tagihan'] - $totalDibayar);
        $details = [
            'Nama pendaftar' => $payment['nama_lengkap'],
            'Nomor pendaftaran' => $payment['nomor_registrasi'],
            'Pembayaran diterima' => $this->rupiah((float) $payment['nominal']),
            'Total pembayaran kumulatif' => $this->rupiah($totalDibayar),
            'Sisa tagihan' => $this->rupiah($sisaTagihan),
            'Status pendaftaran' => $payment['status_pendaftaran'],
        ];

        $sent = $this->kirimTemplate(
            $payment,
            $type,
            $title,
            'Assalamu’alaikum ' . $payment['nama_lengkap'] . ', pembayaran Anda telah berhasil diverifikasi.',
            $details,
            $sisaTagihan > 0
                ? 'Simpan email ini sebagai bukti konfirmasi pembayaran. Pembayaran berikutnya dapat dilakukan melalui portal Mahasantri.'
                : 'Seluruh tagihan telah terpenuhi.',
            null,
            'PEMBAYARAN:' . $idPembayaran
        );

        if ($totalDibayar >= 8000000) {
            $lunasSent = $this->kirimTemplate(
                $payment,
                'PELUNASAN_LUNAS',
                'Pembayaran telah LUNAS',
                'Alhamdulillah, pembayaran pendaftaran Anda telah LUNAS.',
                $details,
                'Terima kasih. Status pendaftaran Anda telah diperbarui menjadi ' . $payment['status_pendaftaran'] . '.',
                null,
                'LUNAS:' . $idPembayaran
            );
            return $sent && $lunasSent;
        }

        return $sent;
    }

    public function kirimPembatalan(int $idPendaftaran): bool
    {
        $registration = $this->getPendaftaran($idPendaftaran);
        $cancellation = $this->db->table('pembatalan')
            ->where('id_pendaftaran', $idPendaftaran)
            ->get()
            ->getRowArray();

        if (! $registration || ! $cancellation) {
            throw new \RuntimeException('Data pembatalan untuk notifikasi tidak ditemukan.');
        }

        return $this->kirimTemplate(
            $registration,
            'PEMBATALAN_OTOMATIS',
            'Pendaftaran dibatalkan otomatis',
            'Assalamu’alaikum ' . $registration['nama_lengkap'] . ', sistem telah membatalkan pendaftaran Anda.',
            [
                'Nama pendaftar' => $registration['nama_lengkap'],
                'Nomor pendaftaran' => $registration['nomor_registrasi'],
                'Alasan pembatalan' => $cancellation['alasan'],
                'Status terbaru' => $registration['status_pendaftaran'],
            ],
            'Slot pendaftaran telah dilepas. Silakan hubungi Pengurus apabila Anda memerlukan informasi lebih lanjut.',
            null,
            'PEMBATALAN:' . $idPendaftaran
        );
    }

    public function prosesPengingatPelunasan(): int
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Asia/Jakarta'));
        $registrations = $this->db->table('pendaftaran p')
            ->select('p.id_pendaftaran, p.nomor_registrasi, p.status_pendaftaran, p.total_tagihan, p.batas_pembayaran_pertama, m.nama_lengkap, pg.email, pg.id_pengguna, pr.tgl_tenggat_pelunasan, pr.biaya_dp_minimal, va.nomor_va')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->join('virtual_account va', 'va.id_pendaftaran = p.id_pendaftaran', 'left')
            ->where('p.status_pendaftaran', 'SLOT_TENTATIF')
            ->where('p.is_simulasi', 0)
            ->get()
            ->getResultArray();

        $sent = 0;
        foreach ($registrations as $registration) {
            $deadline = new \DateTimeImmutable((string) $registration['tgl_tenggat_pelunasan'], new \DateTimeZone('Asia/Jakarta'));
            foreach ([7, 3, 1] as $days) {
                if ($deadline->modify('-' . $days . ' days')->format('Y-m-d') !== $today->format('Y-m-d')) {
                    continue;
                }

                if ($this->kirimPengingat($registration, $days)) {
                    $sent++;
                }
                break;
            }
        }

        return $sent;
    }

    public function kirimUjiCoba(string $emailTujuan, int $idPendaftaran, string $skenario): bool
    {
        if (filter_var($emailTujuan, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Alamat email uji tidak valid.');
        }

        $registration = $this->getPendaftaran($idPendaftaran);
        if (! $registration) {
            throw new \RuntimeException('Pendaftar tidak ditemukan di database.');
        }
        if ((int) ($registration['is_simulasi'] ?? 0) === 1) {
            throw new \RuntimeException('Uji email hanya dapat memakai pendaftar non-simulasi.');
        }

        if ($skenario === 'pendaftaran') {
            return $this->kirimPendaftaran($idPendaftaran, $emailTujuan);
        }

        if (preg_match('/^pengingat-(7|3|1)$/', $skenario, $match) === 1) {
            if ($registration['status_pendaftaran'] !== 'SLOT_TENTATIF') {
                throw new \RuntimeException('Uji pengingat hanya dapat menggunakan pendaftar berstatus SLOT_TENTATIF.');
            }
            return $this->kirimPengingat($registration, (int) $match[1], $emailTujuan);
        }

        if ($skenario === 'pembatalan') {
            if ($registration['status_pendaftaran'] !== 'DIBATALKAN') {
                throw new \RuntimeException('Uji pembatalan hanya dapat menggunakan pendaftaran yang benar-benar telah dibatalkan.');
            }
            return $this->kirimPembatalanUji($registration, $emailTujuan);
        }

        $paymentType = match ($skenario) {
            'pembayaran-dp' => 'DP_TENTATIF',
            'pembayaran-cicilan' => 'PELUNASAN',
            'pelunasan' => null,
            default => throw new \InvalidArgumentException('Skenario uji email tidak dikenal.'),
        };
        $payments = $this->db->table('pembayaran')
            ->join('virtual_account', 'virtual_account.id_va = pembayaran.id_va')
            ->where('virtual_account.id_pendaftaran', $idPendaftaran)
            ->where('pembayaran.status_pembayaran', 'TERVERIFIKASI')
            ->orderBy('pembayaran.waktu_verifikasi', 'DESC')
            ->get()
            ->getResultArray();

        $verifiedTotal = $this->totalTerverifikasi($idPendaftaran);
        $payment = null;
        foreach ($payments as $candidate) {
            if ($skenario === 'pelunasan'
                && $verifiedTotal >= 8000000
                && in_array($registration['status_pendaftaran'], ['LUNAS', 'MUKIM_RESMI'], true)) {
                $payment = $candidate;
                break;
            }
            if ($paymentType !== null && $candidate['jenis_pembayaran'] === $paymentType) {
                $payment = $candidate;
                break;
            }
        }

        if (! $payment) {
            throw new \RuntimeException('Skenario ini memerlukan transaksi tervalidasi yang memang tercatat di database; transaksi uji tidak dibuat.');
        }

        return $this->kirimPembayaranUji($payment, $emailTujuan, $skenario === 'pelunasan');
    }

    private function kirimPengingat(array $registration, int $days, ?string $penerimaUji = null): bool
    {
        $deadline = $this->tanggal($registration['tgl_tenggat_pelunasan']);
        return $this->kirimTemplate(
            $registration,
            'PENGINGAT_H' . $days,
            'Pengingat pelunasan H-' . $days,
            'Assalamu’alaikum ' . $registration['nama_lengkap'] . ', ini adalah pengingat pelunasan pendaftaran Ma’had UINSA.',
            [
                'Nama pendaftar' => $registration['nama_lengkap'],
                'Nomor pendaftaran' => $registration['nomor_registrasi'],
                'Batas pelunasan' => $deadline,
                'Status pendaftaran' => $registration['status_pendaftaran'],
            ],
            'Mohon selesaikan sisa pembayaran sebelum batas pelunasan. Slot tetap berstatus tentatif hingga pembayaran minimum tervalidasi.',
            $penerimaUji,
            $penerimaUji === null
                ? 'PENGINGAT:' . $registration['id_pendaftaran'] . ':H-' . $days
                : null,
            $penerimaUji !== null
        );
    }

    private function kirimPembatalanUji(array $registration, string $emailTujuan): bool
    {
        $cancellation = $this->db->table('pembatalan')
            ->where('id_pendaftaran', (int) $registration['id_pendaftaran'])
            ->get()
            ->getRowArray();
        if (! $cancellation) {
            throw new \RuntimeException('Catatan pembatalan asli tidak ditemukan.');
        }
        if (! in_array($cancellation['pemicu'], ['SISTEM_24JAM', 'SISTEM_H3'], true)) {
            throw new \RuntimeException('Pendaftar ini tidak dibatalkan otomatis oleh sistem.');
        }

        return $this->kirimTemplate(
            $registration,
            'UJI_COBA_PEMBATALAN',
            '[UJI COBA] Pemberitahuan pembatalan otomatis',
            'Email uji untuk pendaftar ' . $registration['nama_lengkap'] . '. Ini bukan pemberitahuan transaksi baru.',
            [
                'Nomor pendaftaran' => $registration['nomor_registrasi'],
                'Alasan pembatalan tercatat' => $cancellation['alasan'],
                'Status saat ini' => $registration['status_pendaftaran'],
            ],
            'Uji coba ini tidak mengubah status pendaftaran atau slot.',
            $emailTujuan,
            null,
            true
        );
    }

    private function kirimPembayaranUji(array $payment, string $emailTujuan, bool $pelunasan): bool
    {
        $paymentId = (int) $payment['id_pembayaran'];
        $record = $this->getPembayaranTerverifikasi($paymentId);
        if (! $record) {
            throw new \RuntimeException('Data transaksi tervalidasi tidak ditemukan.');
        }
        $sent = $this->kirimTemplate(
            $record,
            'UJI_COBA_PEMBAYARAN',
            '[UJI COBA] Konfirmasi pembayaran',
            'Email uji untuk transaksi yang sudah tervalidasi di database. Ini bukan konfirmasi pembayaran baru.',
            [
                'Nama pendaftar' => $record['nama_lengkap'],
                'Nomor pendaftaran' => $record['nomor_registrasi'],
                'Pembayaran tercatat' => $this->rupiah((float) $record['nominal']),
                'Total pembayaran kumulatif' => $this->rupiah((float) $record['total_terbayar']),
                'Sisa tagihan saat ini' => $this->rupiah(max(0, (float) $record['total_tagihan'] - (float) $record['total_terbayar'])),
                'Status saat ini' => $record['status_pendaftaran'],
            ],
            'Uji coba tidak membuat atau mengubah transaksi.',
            $emailTujuan,
            null,
            true
        );
        if ($pelunasan && (float) $record['total_terbayar'] >= 8000000) {
            return $this->kirimTemplate(
                $record,
                'UJI_COBA_PELUNASAN',
                '[UJI COBA] Email pelunasan',
                'Email uji pelunasan untuk pendaftar yang memang sudah LUNAS di database.',
                [
                    'Nomor pendaftaran' => $record['nomor_registrasi'],
                    'Total pembayaran kumulatif' => $this->rupiah((float) $record['total_terbayar']),
                    'Status saat ini' => $record['status_pendaftaran'],
                ],
                'Uji coba tidak mengubah transaksi atau status pendaftaran.',
                $emailTujuan,
                null,
                true
            );
        }

        return $sent;
    }

    private function kirimTemplate(
        array $registration,
        string $type,
        string $title,
        string $intro,
        array $details,
        string $notice,
        ?string $recipientOverride = null,
        ?string $idempotencyKey = null,
        bool $test = false
    ): bool {
        $recipient = $recipientOverride ?? (string) ($registration['email'] ?? '');
        if (filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
            throw new \RuntimeException('Alamat email pendaftar tidak valid atau belum tersedia.');
        }

        $subject = ($test ? '[UJI COBA] ' : '') . $title . ' - ' . $registration['nomor_registrasi'];
        $message = view('emails/notifikasi', [
            'title' => $title,
            'intro' => $intro,
            'details' => $details,
            'notice' => $notice,
            'isTest' => $test,
        ]);
        $now = date('Y-m-d H:i:s');

        if ($idempotencyKey !== null) {
            $existing = $this->notificationModel->where('kunci_idempotensi', $idempotencyKey)->first();
            if ($existing) {
                return false;
            }
        }

        $messageColumn = $this->db->fieldExists('pesan', 'notifikasi_email') ? 'pesan' : 'isi_pesan';

        try {
            $inserted = $this->notificationModel->insert([
                'id_pengguna' => $registration['id_pengguna'] ?? null,
                'id_pendaftaran' => $registration['id_pendaftaran'] ?? null,
                'nomor_registrasi' => $registration['nomor_registrasi'] ?? null,
                'kunci_idempotensi' => $idempotencyKey,
                'jenis_notifikasi' => $test ? 'UJI_COBA_' . $type : $type,
                'kanal' => 'EMAIL',
                'email_tujuan' => $recipient,
                'subjek' => mb_substr($subject, 0, 180),
                'status_kirim' => 'PENDING',
                'pesan_error' => null,
                'sudah_dibaca' => 0,
                'waktu_dibuat' => $now,
                'waktu_kirim' => null,
                $messageColumn => $message,
            ]);
        } catch (DatabaseException $exception) {
            if ($idempotencyKey !== null && $this->notificationModel->where('kunci_idempotensi', $idempotencyKey)->first()) {
                return false;
            }
            throw $exception;
        }

        if ($inserted === false) {
            throw new \RuntimeException('Riwayat notifikasi email tidak dapat disimpan.');
        }

        $status = 'GAGAL';
        $error = null;
        try {
            $email = Services::email();
            $email->clear(true);
            $email->setFrom((string) config('Email')->fromEmail, (string) config('Email')->fromName);
            $email->setTo($recipient);
            $email->setSubject($subject);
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

        if (! $this->notificationModel->update((int) $inserted, [
            'status_kirim' => $status,
            'pesan_error' => $error,
            'waktu_kirim' => $status === 'TERKIRIM' ? date('Y-m-d H:i:s') : null,
        ])) {
            throw new \RuntimeException('Status pengiriman email tidak dapat dicatat.');
        }

        if ($status !== 'TERKIRIM') {
            log_message('error', 'Pengiriman email notifikasi gagal. ID notifikasi: {id}; alasan: {reason}', [
                'id' => $inserted,
                'reason' => $error,
            ]);
            return false;
        }

        return true;
    }

    private function getPendaftaran(int $idPendaftaran): ?array
    {
        $row = $this->db->table('pendaftaran p')
            ->select('p.*, m.nama_lengkap, pg.email, pg.id_pengguna, pr.biaya_dp_minimal, pr.tgl_tenggat_pelunasan, va.nomor_va')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->join('periode_pendaftaran pr', 'pr.id_periode = p.id_periode')
            ->join('virtual_account va', 'va.id_pendaftaran = p.id_pendaftaran', 'left')
            ->where('p.id_pendaftaran', $idPendaftaran)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function getPembayaranTerverifikasi(int $idPembayaran): ?array
    {
        $row = $this->db->table('pembayaran pb')
            ->select('pb.id_pembayaran, pb.jenis_pembayaran, pb.nominal, pb.status_pembayaran, p.id_pendaftaran, p.nomor_registrasi, p.status_pendaftaran, p.total_tagihan, p.skema_pembayaran, m.nama_lengkap, pg.email, pg.id_pengguna')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->join('pendaftaran p', 'p.id_pendaftaran = va.id_pendaftaran')
            ->join('mahasantri m', 'm.id_mahasantri = p.id_mahasantri')
            ->join('pengguna pg', 'pg.id_pengguna = m.id_pengguna')
            ->where('pb.id_pembayaran', $idPembayaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();
        if (! $row) {
            return null;
        }

        $row['total_terbayar'] = $this->totalTerverifikasi((int) $row['id_pendaftaran']);
        return $row;
    }

    private function totalTerverifikasi(int $idPendaftaran): float
    {
        $row = $this->db->table('pembayaran pb')
            ->selectSum('pb.nominal', 'total')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->where('va.id_pendaftaran', $idPendaftaran)
            ->where('pb.status_pembayaran', 'TERVERIFIKASI')
            ->get()
            ->getRowArray();
        return (float) ($row['total'] ?? 0);
    }

    private function rupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }

    private function tanggal(?string $date): string
    {
        return $date ? date('d M Y, H.i', strtotime($date)) . ' WIB' : '-';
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
