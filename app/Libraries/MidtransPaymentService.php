<?php

namespace App\Libraries;

use App\Models\LogCallbackGatewayModel;
use App\Models\PembayaranModel;
use App\Models\VirtualAccountModel;
use CodeIgniter\Database\BaseConnection;

class MidtransPaymentService
{
    private BaseConnection $db;
    private PembayaranService $billing;
    private PembayaranModel $paymentModel;
    private VirtualAccountModel $vaModel;
    private LogCallbackGatewayModel $callbackModel;
    private KuotaService $quota;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->billing = new PembayaranService();
        $this->paymentModel = new PembayaranModel();
        $this->vaModel = new VirtualAccountModel();
        $this->callbackModel = new LogCallbackGatewayModel();
        $this->quota = new KuotaService();
        $this->audit = new AuditService();

        // Konfigurasi Midtrans
        \Midtrans\Config::$serverKey = trim((string) getenv('MIDTRANS_SERVER_KEY'));
        \Midtrans\Config::$isProduction = strtolower(trim((string) getenv('MIDTRANS_IS_PRODUCTION'))) === 'true';
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;
    }

    private function isConfigured(): bool
    {
        return \Midtrans\Config::$serverKey !== '';
    }

    /* ───────────────────────── CREATE PAYMENT ───────────────────────── */

    public function createPayment(int $registrationId, int $userId): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Midtrans belum dikonfigurasi. Periksa MIDTRANS_SERVER_KEY di .env.'];
        }

        $this->expirePendingPayments($registrationId);
        $this->db->transBegin();

        $registration = $this->db->query(
            'SELECT p.*, pr.tgl_tenggat_pelunasan, m.nama_lengkap, m.no_whatsapp, pg.email, pg.id_pengguna '
            . 'FROM pendaftaran p '
            . 'JOIN periode_pendaftaran pr ON pr.id_periode = p.id_periode '
            . 'JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri '
            . 'JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna '
            . 'WHERE p.id_pendaftaran = ? AND pg.id_pengguna = ? FOR UPDATE',
            [$registrationId, $userId]
        )->getRowArray();

        if (! $registration || ! in_array($registration['status_pendaftaran'], ['TERDAFTAR', 'SLOT_TENTATIF'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan ini tidak tersedia untuk pembayaran.'];
        }

        $summary = $this->billing->getRingkasanTagihan($registrationId);
        $scheme = (string) ($registration['skema_pembayaran'] ?? '');
        if (! $summary || ! in_array($scheme, ['LUNAS', 'ANGSUR_2_KALI'], true)
            || (float) $summary['nominal_tagihan'] <= 0) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Pilih skema pembayaran terlebih dahulu atau tidak ada sisa tagihan.'];
        }

        $expectedAmount = $registration['status_pendaftaran'] === 'SLOT_TENTATIF'
            ? 3000000.0
            : ($scheme === 'ANGSUR_2_KALI' ? 5000000.0 : 8000000.0);
        if ((float) $summary['nominal_tagihan'] !== $expectedAmount) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Nominal tagihan tidak sesuai dengan tahap pembayaran SDD. Hubungi Pengurus.'];
        }

        $deadline = $registration['status_pendaftaran'] === 'SLOT_TENTATIF'
            ? (! empty($registration['tgl_tenggat_pelunasan']) ? strtotime($registration['tgl_tenggat_pelunasan'] . ' 23:59:59') : null)
            : (! empty($registration['batas_pembayaran_pertama']) ? strtotime($registration['batas_pembayaran_pertama']) : null);
        if ($deadline !== null && time() > $deadline) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Batas waktu pembayaran tahap ini telah berakhir.'];
        }

        // VA record
        $va = $this->vaModel->where('id_pendaftaran', $registrationId)->first();
        if (! $va) {
            $idVa = (int) $this->vaModel->insert([
                'id_pendaftaran' => $registrationId,
                'nomor_va' => null,
                'status_va' => 'AKTIF',
                'referensi_gateway' => null,
                'waktu_terbit' => date('Y-m-d H:i:s'),
                'pesan_error' => null,
            ]);
            $va = $this->vaModel->find($idVa);
        }
        if (! $va) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Data tagihan pembayaran tidak dapat disiapkan. Silakan hubungi Pengurus.'];
        }

        // Cek transaksi pending
        $pending = $this->paymentModel
            ->where('id_va', (int) $va['id_va'])
            ->where('status_pembayaran', 'MENUNGGU')
            ->first();
        if ($pending) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi sebelumnya masih menunggu konfirmasi. Lanjutkan pembayaran dari detail transaksi; jangan membuat transaksi baru.'];
        }

        $orderId = 'MHAD' . date('ymdHis') . strtoupper(bin2hex(random_bytes(5)));
        $amount = (int) $expectedAmount;
        $paymentType = (string) $summary['jenis_tagihan'];
        $now = time();
        $expiresAt = min($now + 86400, $deadline ?? ($now + 86400));

        // Simpan pembayaran record dulu
        $inserted = $this->paymentModel->insert([
            'id_va' => (int) $va['id_va'],
            'referensi_transaksi' => $orderId,
            'jenis_pembayaran' => $paymentType,
            'kanal_pembayaran' => 'MIDTRANS SNAP',
            'nominal' => $expectedAmount,
            'status_pembayaran' => 'MENUNGGU',
            'waktu_bayar' => date('Y-m-d H:i:s'),
            'gateway_provider' => 'MIDTRANS',
            'gateway_provider_reference' => null,
            'gateway_payment_code' => null,
            'gateway_redirect_url' => null,
            'gateway_payment_method' => null,
            'gateway_status' => 'REQUESTED',
            'expired_at' => date('Y-m-d H:i:s', $expiresAt),
            'payment_instruction_url' => null,
            'gateway_response' => null,
        ]);
        if ($inserted === false) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi pembayaran tidak dapat disimpan. Silakan coba kembali atau hubungi Pengurus.'];
        }
        $paymentId = (int) $this->paymentModel->getInsertID();

        $this->db->transCommit();
        if (! $this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Penyimpanan awal transaksi gagal.'];
        }

        // Panggil Midtrans Snap API
        [$firstName, $lastName] = $this->splitName((string) $registration['nama_lengkap']);
        $phone = $this->normalizePhone((string) ($registration['no_whatsapp'] ?? ''));

        $snapParams = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => (string) $registration['email'],
                'phone' => $phone !== '' ? $phone : '0000000000',
            ],
            'item_details' => [[
                'id' => $paymentType,
                'price' => $amount,
                'quantity' => 1,
                'name' => mb_substr("Pembayaran Ma'had UINSA {$paymentType} {$registration['nomor_registrasi']}", 0, 50),
            ]],
            'callbacks' => [
                'finish' => base_url('/mahasantri/status-pembayaran'),
            ],
            'expiry' => [
                'start_time' => date('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => max(1, (int) ceil(($expiresAt - $now) / 60)),
            ],
        ];

        try {
            $snapResponse = \Midtrans\Snap::createTransaction($snapParams);
            $redirectUrl = $snapResponse->redirect_url ?? '';
            $snapToken = $snapResponse->token ?? '';
        } catch (\Exception $e) {
            $this->paymentModel->update($paymentId, [
                'status_pembayaran' => 'GAGAL',
                'gateway_status' => 'INITIATION_FAILED',
                'gateway_response' => $this->safeJson([
                    'error' => $e->getMessage(),
                ]),
            ]);
            return ['ok' => false, 'message' => 'Midtrans tidak menerima pembuatan transaksi: ' . $e->getMessage()];
        }

        if ($redirectUrl === '') {
            $this->paymentModel->update($paymentId, [
                'status_pembayaran' => 'GAGAL',
                'gateway_status' => 'INITIATION_FAILED',
                'gateway_response' => $this->safeJson(['token' => $snapToken]),
            ]);
            return ['ok' => false, 'message' => 'Midtrans tidak mengembalikan URL pembayaran.'];
        }

        // Update pembayaran dengan Snap token & redirect URL
        $this->db->transBegin();
        $this->paymentModel->update($paymentId, [
            'gateway_payment_code' => $snapToken,
            'gateway_redirect_url' => $redirectUrl,
            'gateway_status' => 'REQUEST_INITIATED',
            'expired_at' => date('Y-m-d H:i:s', $expiresAt),
            'gateway_response' => $this->safeJson([
                'snap_token' => $snapToken,
                'redirect_url' => $redirectUrl,
            ]),
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Midtrans telah membuat transaksi, tetapi penyimpanan detail gagal. Hubungi Pengurus.'];
        }

        $this->audit->log(
            'MAHASANTRI',
            'Membuat transaksi Midtrans Snap',
            'pembayaran',
            $paymentId,
            "Order {$orderId} dibuat untuk pembayaran {$paymentType} sebesar Rp " . number_format($expectedAmount, 0, ',', '.') . '.',
            null,
            ['order_id' => $orderId, 'nominal' => $expectedAmount, 'kanal' => 'MIDTRANS SNAP'],
            $userId
        );

        return [
            'ok' => true,
            'message' => 'Transaksi Midtrans Snap berhasil dibuat.',
            'order_id' => $orderId,
            'redirect_url' => $redirectUrl,
            'snap_token' => $snapToken,
        ];
    }

    /* ───────────────────────── EXPIRE PENDING ───────────────────────── */

    public function expirePendingPayments(int $registrationId): void
    {
        $this->db->query(
            'UPDATE pembayaran pb '
            . 'JOIN virtual_account va ON va.id_va = pb.id_va '
            . 'SET pb.status_pembayaran = ? '
            . 'WHERE va.id_pendaftaran = ? AND pb.status_pembayaran = ? '
            . 'AND pb.expired_at IS NOT NULL AND pb.expired_at < ?',
            ['KEDALUWARSA', $registrationId, 'MENUNGGU', date('Y-m-d H:i:s')]
        );
    }

    /* ───────────────────────── HANDLE NOTIFICATION ───────────────────────── */

    public function handleNotification(string $body): array
    {
        $payload = json_decode($body, true);
        if (! is_array($payload)) {
            return ['ok' => false, 'message' => 'Payload notification Midtrans tidak valid.'];
        }

        $orderId = trim((string) ($payload['order_id'] ?? ''));
        $transactionStatus = strtolower(trim((string) ($payload['transaction_status'] ?? '')));
        $fraudStatus = strtolower(trim((string) ($payload['fraud_status'] ?? '')));
        $statusCode = trim((string) ($payload['status_code'] ?? ''));
        $grossAmount = trim((string) ($payload['gross_amount'] ?? ''));
        $signatureKey = trim((string) ($payload['signature_key'] ?? ''));
        $paymentType = trim((string) ($payload['payment_type'] ?? ''));
        $transactionId = trim((string) ($payload['transaction_id'] ?? ''));

        // Verifikasi signature: SHA512(order_id + status_code + gross_amount + server_key)
        $serverKey = \Midtrans\Config::$serverKey;
        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        $signatureValid = hash_equals($expectedSignature, $signatureKey);

        $eventKey = $orderId !== '' ? hash('sha256', 'midtrans|' . $orderId . '|' . $transactionStatus) : '';
        $safePayload = $this->safeJson([
            'order_id' => $orderId,
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'payment_type' => $paymentType,
            'transaction_id' => $transactionId,
        ]);

        // Log callback
        $callbackId = null;
        if ($signatureValid && $eventKey !== '') {
            $existing = $this->callbackModel->where('provider_event_id', $eventKey)->first();
            if ($existing && in_array($existing['status_proses'], ['BERHASIL', 'DITOLAK'], true)) {
                if ($existing['status_proses'] === 'BERHASIL' && $orderId !== '') {
                    $this->notifyVerifiedPaymentForOrder($orderId);
                }
                return ['ok' => (string) $existing['status_proses'] === 'BERHASIL', 'duplicate' => true];
            }
            if ($existing) {
                $callbackId = (int) $existing['id_callback'];
            }
        }

        $callbackData = [
            'nomor_va' => '-',
            'referensi_transaksi' => $orderId !== '' ? $orderId : '-',
            'nominal' => is_numeric($grossAmount) ? (float) $grossAmount : 0.0,
            'waktu_transaksi' => $this->databaseTime((string) ($payload['transaction_time'] ?? '')) ?? date('Y-m-d H:i:s'),
            'signature' => $signatureKey,
            'signature_valid' => $signatureValid ? 1 : 0,
            'payload' => $safePayload,
            'status_proses' => $signatureValid ? 'DIPERIKSA' : 'DITOLAK',
            'keterangan' => $signatureValid ? 'Menunggu verifikasi status Midtrans.' : 'Signature callback Midtrans tidak valid.',
            'waktu_terima' => date('Y-m-d H:i:s'),
            'provider_event_id' => $signatureValid && $eventKey !== '' ? $eventKey : null,
        ];

        if ($callbackId === null) {
            $callbackId = (int) $this->callbackModel->insert($callbackData);
        } else {
            $this->callbackModel->update($callbackId, $callbackData);
        }

        if (! $signatureValid) {
            $this->audit->log('PAYMENT_GATEWAY', 'Callback Midtrans ditolak', 'log_callback_gateway', $callbackId, 'Signature Midtrans tidak valid.');
            return ['ok' => false, 'retryable' => false, 'message' => 'Signature callback tidak valid.'];
        }

        if ($orderId === '' || ! is_numeric($grossAmount)) {
            return $this->rejectCallback($callbackId, 'Format order atau nominal callback Midtrans tidak valid.', false);
        }

        // Tentukan status berdasarkan transaction_status Midtrans
        $paidAmount = (float) $grossAmount;

        if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
            // Untuk capture, cek fraud_status
            if ($transactionStatus === 'capture' && $fraudStatus !== 'accept') {
                $this->callbackModel->update($callbackId, [
                    'status_proses' => 'PENDING',
                    'keterangan' => 'Capture dengan fraud_status: ' . $fraudStatus . '; menunggu review.',
                ]);
                return ['ok' => true, 'message' => 'Transaksi menunggu review fraud.'];
            }

            return $this->applyVerifiedPayment(
                $orderId,
                $paidAmount,
                $callbackId,
                (string) ($payload['transaction_time'] ?? ''),
                $paymentType,
                $transactionId,
                $transactionStatus
            );
        }

        if (in_array($transactionStatus, ['deny', 'cancel'], true)) {
            $this->paymentModel->where('referensi_transaksi', $orderId)
                ->where('gateway_provider', 'MIDTRANS')
                ->whereIn('status_pembayaran', ['MENUNGGU'])
                ->set(['status_pembayaran' => 'GAGAL', 'gateway_status' => strtoupper($transactionStatus)])
                ->update();
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => 'Midtrans status: ' . $transactionStatus . '; pembayaran ditandai GAGAL.',
            ]);
            return ['ok' => true, 'message' => 'Transaksi Midtrans: ' . $transactionStatus];
        }

        if ($transactionStatus === 'expire') {
            $this->paymentModel->where('referensi_transaksi', $orderId)
                ->where('gateway_provider', 'MIDTRANS')
                ->whereIn('status_pembayaran', ['MENUNGGU'])
                ->set(['status_pembayaran' => 'KEDALUWARSA', 'gateway_status' => 'EXPIRED'])
                ->update();
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => 'Midtrans status: expire; pembayaran ditandai KEDALUWARSA.',
            ]);
            return ['ok' => true, 'message' => 'Transaksi Midtrans kedaluwarsa.'];
        }

        if ($transactionStatus === 'pending') {
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => 'Midtrans status: pending; pembayaran tetap MENUNGGU.',
            ]);
            return ['ok' => true, 'message' => 'Transaksi Midtrans menunggu pembayaran.'];
        }

        // Status lain
        $this->callbackModel->update($callbackId, [
            'status_proses' => 'PENDING',
            'keterangan' => 'Midtrans status tidak dikenal: ' . $transactionStatus,
        ]);
        return ['ok' => true, 'message' => 'Status Midtrans: ' . $transactionStatus];
    }

    /* ───────────────────────── APPLY VERIFIED PAYMENT ───────────────────────── */

    private function applyVerifiedPayment(
        string $orderId,
        float $amount,
        int $callbackId,
        string $paidAt,
        string $paymentType,
        string $transactionId,
        string $gatewayStatus
    ): array {
        $this->db->transBegin();
        $transaction = $this->db->query(
            'SELECT pb.*, va.id_pendaftaran, p.status_pendaftaran, p.skema_pembayaran, '
            . 'p.total_tagihan, p.id_periode, p.kategori_pendaftar, p.jenis_asrama, '
            . 'p.batas_pembayaran_pertama, p.waktu_slot_tentatif, p.waktu_lunas, pr.tgl_tenggat_pelunasan '
            . 'FROM pembayaran pb '
            . 'JOIN virtual_account va ON va.id_va = pb.id_va '
            . 'JOIN pendaftaran p ON p.id_pendaftaran = va.id_pendaftaran '
            . 'JOIN periode_pendaftaran pr ON pr.id_periode = p.id_periode '
            . 'WHERE pb.referensi_transaksi = ? AND pb.gateway_provider = ? FOR UPDATE',
            [$orderId, 'MIDTRANS']
        )->getRowArray();

        if (! $transaction) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Order ID tidak ditemukan pada transaksi Midtrans.', false);
        }

        if ($transaction['status_pembayaran'] === 'TERVERIFIKASI') {
            $this->db->transCommit();
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => 'Callback duplikat; transaksi telah diverifikasi sebelumnya.',
            ]);
            $this->notifyVerifiedPayment((int) $transaction['id_pembayaran']);
            return ['ok' => true, 'duplicate' => true, 'message' => 'Transaksi ini telah terverifikasi sebelumnya.'];
        }

        if (! in_array($transaction['status_pembayaran'], ['MENUNGGU', 'GAGAL', 'KEDALUWARSA'], true)
            || (float) $transaction['nominal'] !== $amount) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Order atau nominal Midtrans tidak cocok.', false);
        }

        $summary = $this->billing->getRingkasanTagihan((int) $transaction['id_pendaftaran']);
        $registrationStatus = (string) $transaction['status_pendaftaran'];
        $scheme = (string) $transaction['skema_pembayaran'];
        $expectedType = $registrationStatus === 'SLOT_TENTATIF'
            ? 'PELUNASAN'
            : ($scheme === 'ANGSUR_2_KALI' ? 'DP_TENTATIF' : 'LUNAS_PENUH');

        if (! $summary || (float) $summary['nominal_tagihan'] !== $amount
            || ! in_array($registrationStatus, ['TERDAFTAR', 'SLOT_TENTATIF'], true)
            || (string) $transaction['jenis_pembayaran'] !== $expectedType) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Transaksi tidak cocok dengan tahap/skema tagihan yang masih aktif.', false);
        }

        $paymentTimestamp = $paidAt !== '' ? strtotime($paidAt) : time();
        if ($paymentTimestamp === false) {
            $paymentTimestamp = time();
        }

        // Cek kuota untuk DP
        if ($expectedType === 'DP_TENTATIF' && ! $this->quota->cekSlotTersedia(
            (int) $transaction['id_periode'],
            (string) $transaction['kategori_pendaftar'],
            (string) $transaction['jenis_asrama']
        )) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Kuota tidak tersedia untuk menerima pembayaran DP.', false);
        }

        if ((float) $summary['total_terbayar'] + $amount > (float) $transaction['total_tagihan']) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Pembayaran akan melebihi total tagihan.', false);
        }

        $newStatus = (float) $summary['total_terbayar'] + $amount >= (float) $transaction['total_tagihan']
            ? 'LUNAS'
            : 'SLOT_TENTATIF';

        $this->paymentModel->update((int) $transaction['id_pembayaran'], [
            'id_callback' => $callbackId,
            'status_pembayaran' => 'TERVERIFIKASI',
            'gateway_provider_reference' => $transactionId,
            'gateway_payment_method' => $paymentType,
            'gateway_status' => strtoupper($gatewayStatus),
            'waktu_bayar' => $this->databaseTime($paidAt) ?? date('Y-m-d H:i:s'),
            'waktu_verifikasi' => date('Y-m-d H:i:s'),
        ]);

        $registrationUpdate = ['status_pendaftaran' => $newStatus];
        if ($newStatus === 'SLOT_TENTATIF' && empty($transaction['waktu_slot_tentatif'])) {
            $registrationUpdate['waktu_slot_tentatif'] = date('Y-m-d H:i:s', $paymentTimestamp);
        }
        if ($newStatus === 'LUNAS' && empty($transaction['waktu_lunas'])) {
            $registrationUpdate['waktu_lunas'] = date('Y-m-d H:i:s', $paymentTimestamp);
        }
        $this->db->table('pendaftaran')
            ->where('id_pendaftaran', (int) $transaction['id_pendaftaran'])
            ->update($registrationUpdate);

        $this->callbackModel->update($callbackId, [
            'status_proses' => 'BERHASIL',
            'keterangan' => "Transaksi Midtrans terverifikasi; status pendaftaran menjadi {$newStatus}.",
        ]);
        $this->audit->log(
            'PAYMENT_GATEWAY',
            'Pembayaran Midtrans terverifikasi',
            'pendaftaran',
            (int) $transaction['id_pendaftaran'],
            "Callback Midtrans: order {$orderId} terverifikasi sebesar Rp " . number_format($amount, 0, ',', '.') . "; status menjadi {$newStatus}.",
            null,
            ['order_id' => $orderId, 'gateway_status' => $gatewayStatus, 'nominal' => $amount]
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'retryable' => true, 'message' => 'Gagal menyimpan transaksi terverifikasi.'];
        }

        $this->notifyVerifiedPayment((int) $transaction['id_pembayaran']);
        return ['ok' => true, 'status_pendaftaran' => $newStatus, 'message' => 'Pembayaran Midtrans terverifikasi.'];
    }

    private function notifyVerifiedPaymentForOrder(string $orderId): void
    {
        $payment = $this->paymentModel
            ->where('referensi_transaksi', $orderId)
            ->where('gateway_provider', 'MIDTRANS')
            ->where('status_pembayaran', 'TERVERIFIKASI')
            ->first();

        if ($payment) {
            $this->notifyVerifiedPayment((int) $payment['id_pembayaran']);
        }
    }

    private function notifyVerifiedPayment(int $paymentId): void
    {
        try {
            (new EmailNotifikasiService())->kirimKonfirmasiPembayaran($paymentId);
        } catch (\Throwable $exception) {
            log_message('error', 'Email konfirmasi pembayaran gagal diproses untuk ID pembayaran {id}: {reason}', [
                'id' => $paymentId,
                'reason' => $exception->getMessage(),
            ]);
        }
    }

    /* ───────────────────────── HELPERS ───────────────────────── */

    private function rejectCallback(int $callbackId, string $reason, bool $retryable): array
    {
        $this->callbackModel->update($callbackId, [
            'status_proses' => $retryable ? 'PENDING' : 'DITOLAK',
            'keterangan' => $reason,
        ]);
        $this->audit->log('PAYMENT_GATEWAY', 'Callback Midtrans ditolak', 'log_callback_gateway', $callbackId, $reason);
        return ['ok' => false, 'retryable' => $retryable, 'message' => $reason];
    }

    private function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];
        $first = trim((string) ($parts[0] ?? 'Calon Mahasantri'));
        $last = trim((string) ($parts[1] ?? '-'));
        return [mb_substr($first, 0, 50), mb_substr($last !== '' ? $last : '-', 0, 50)];
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62' . $digits;
        }
        return $digits !== '' ? '+' . substr($digits, 0, 19) : '';
    }

    private function databaseTime(string $date): ?string
    {
        if ($date === '') {
            return null;
        }
        $timestamp = strtotime($date);
        return $timestamp === false ? null : date('Y-m-d H:i:s', $timestamp);
    }

    private function safeJson(array $payload): string
    {
        return (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
