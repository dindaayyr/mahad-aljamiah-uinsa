<?php

namespace App\Libraries;

use App\Models\LogCallbackGatewayModel;
use App\Models\PembayaranModel;
use App\Models\VirtualAccountModel;
use CodeIgniter\Database\BaseConnection;

class FinpayPaymentService
{
    private BaseConnection $db;
    private FinpayClient $client;
    private PembayaranService $billing;
    private PembayaranModel $paymentModel;
    private VirtualAccountModel $vaModel;
    private LogCallbackGatewayModel $callbackModel;
    private KuotaService $quota;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->client = new FinpayClient();
        $this->billing = new PembayaranService();
        $this->paymentModel = new PembayaranModel();
        $this->vaModel = new VirtualAccountModel();
        $this->callbackModel = new LogCallbackGatewayModel();
        $this->quota = new KuotaService();
        $this->audit = new AuditService();
    }

    public function createPayment(int $registrationId, int $userId): array
    {
        if (! $this->client->isConfigured()) {
            return ['ok' => false, 'message' => $this->client->configurationError()];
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

        $pending = $this->paymentModel
            ->where('id_va', (int) $va['id_va'])
            ->where('status_pembayaran', 'MENUNGGU')
            ->first();
        if ($pending) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Transaksi sebelumnya masih menunggu konfirmasi Finpay. Lanjutkan pembayaran dari detail transaksi; jangan membuat transaksi baru.'];
        }

        $orderId = 'MHAD' . date('ymdHis') . strtoupper(bin2hex(random_bytes(5)));
        $amount = (int) $expectedAmount;
        $paymentType = (string) $summary['jenis_tagihan'];
        $now = time();
        $expiresAt = min($now + 86400, $deadline ?? ($now + 86400));
        $timeoutMinutes = max(1, (int) ceil(($expiresAt - $now) / 60));

        $inserted = $this->paymentModel->insert([
            'id_va' => (int) $va['id_va'],
            'referensi_transaksi' => $orderId,
            'jenis_pembayaran' => $paymentType,
            'kanal_pembayaran' => 'FINPAY HOSTED',
            'nominal' => $expectedAmount,
            'status_pembayaran' => 'MENUNGGU',
            'waktu_bayar' => date('Y-m-d H:i:s'),
            'gateway_provider' => 'FINPAY',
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
            return ['ok' => false, 'message' => 'Penyimpanan awal transaksi gagal. Tidak ada permintaan yang dikirim ke Finpay.'];
        }

        [$firstName, $lastName] = $this->splitName((string) $registration['nama_lengkap']);
        $phone = $this->normalizePhone((string) ($registration['no_whatsapp'] ?? ''));
        $customer = [
            'id' => (string) $registration['email'],
            'email' => (string) $registration['email'],
            'firstName' => $firstName,
            'lastName' => $lastName,
        ];
        if ($phone !== '') {
            $customer['mobilePhone'] = $phone;
        }
        $payload = [
            'customer' => $customer,
            'order' => [
                'id' => $orderId,
                'amount' => (string) $amount,
                'currency' => 'IDR',
                'description' => 'Pembayaran Ma\'had UINSA ' . $paymentType . ' ' . $registration['nomor_registrasi'],
                'timeout' => $timeoutMinutes,
            ],
            'url' => [
                'callbackUrl' => $this->client->callbackUrl(),
                'successUrl' => trim((string) getenv('FINPAY_REDIRECT_URL')),
                'failUrl' => trim((string) getenv('FINPAY_REDIRECT_URL')),
                'backUrl' => trim((string) getenv('FINPAY_REDIRECT_URL')),
            ],
        ];

        $result = $this->client->createHostedPayment($payload);
        if (empty($result['ok'])) {
            if (! empty($result['definitive'])) {
                $this->paymentModel->update($paymentId, [
                    'status_pembayaran' => 'GAGAL',
                    'gateway_status' => 'INITIATION_FAILED',
                    'gateway_response' => $this->safeJson([
                        'responseCode' => $result['response']['responseCode'] ?? null,
                        'responseMessage' => $result['response']['responseMessage'] ?? $result['message'],
                    ]),
                ]);
            }
            return ['ok' => false, 'message' => (string) $result['message']];
        }

        $expiryLink = $this->databaseTime((string) ($result['expiry_link'] ?? ''));
        if ($expiryLink !== null) {
            $expiresAt = min(strtotime($expiryLink), $expiresAt);
        }

        $this->db->transBegin();
        $this->paymentModel->update($paymentId, [
            'gateway_payment_code' => $result['payment_code'] !== '' ? $result['payment_code'] : null,
            'gateway_redirect_url' => $result['redirect_url'],
            'gateway_status' => 'REQUEST_INITIATED',
            'expired_at' => date('Y-m-d H:i:s', $expiresAt),
            'gateway_response' => $this->safeJson([
                'responseCode' => $result['response']['responseCode'] ?? null,
                'responseMessage' => $result['response']['responseMessage'] ?? null,
                'expiryLink' => $result['expiry_link'] ?? null,
            ]),
        ]);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Finpay telah membuat transaksi, tetapi penyimpanan detail gagal. Hubungi Pengurus untuk rekonsiliasi; jangan membuat transaksi baru.'];
        }

        $this->audit->log(
            'MAHASANTRI',
            'Membuat transaksi Finpay Development',
            'pembayaran',
            $paymentId,
            "Order {$orderId} dibuat untuk pembayaran {$paymentType} sebesar Rp " . number_format($expectedAmount, 0, ',', '.') . '.',
            null,
            ['order_id' => $orderId, 'nominal' => $expectedAmount, 'kanal' => 'FINPAY HOSTED'],
            $userId
        );

        return [
            'ok' => true,
            'message' => 'Transaksi Finpay Development berhasil dibuat.',
            'order_id' => $orderId,
            'redirect_url' => $result['redirect_url'],
        ];
    }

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

    public function handleNotification(string $body, string $requestPath): array
    {
        $payloadObject = json_decode($body);
        $payload = json_decode($body, true);
        $signatureValid = $this->client->verifyNotification($body, $requestPath);
        $order = is_array($payload) ? (array) ($payload['order'] ?? []) : [];
        $payment = is_array($payload) ? (array) (($payload['result']['payment'] ?? [])) : [];
        $orderId = trim((string) ($order['id'] ?? ''));
        $eventId = trim((string) ($payment['reference'] ?? ''));
        $paidAmount = is_numeric($payment['amount'] ?? null) ? (float) $payment['amount'] : 0.0;
        $eventKey = $eventId !== '' || $orderId !== ''
            ? hash('sha256', $orderId . '|' . $eventId)
            : '';
        $callbackId = null;
        $safePayload = $this->safeJson([
            'order' => [
                'id' => $orderId,
                'amount' => $order['amount'] ?? null,
                'currency' => $order['currency'] ?? null,
            ],
            'payment' => [
                'amount' => $payment['amount'] ?? null,
                'status' => $payment['status'] ?? null,
                'channel' => $payment['channel'] ?? null,
                'datetime' => $payment['datetime'] ?? null,
                'reference' => $eventId,
            ],
        ]);

        if ($signatureValid && $eventKey !== '') {
            $existing = $this->callbackModel->where('provider_event_id', $eventKey)->first();
            if ($existing && in_array($existing['status_proses'], ['BERHASIL', 'DITOLAK'], true)) {
                return ['ok' => (string) $existing['status_proses'] === 'BERHASIL', 'duplicate' => true];
            }
            if ($existing) {
                $callbackId = (int) $existing['id_callback'];
            }
        }

        $callbackData = [
            'nomor_va' => '-',
            'referensi_transaksi' => $orderId !== '' ? $orderId : '-',
            'nominal' => $paidAmount,
            'waktu_transaksi' => $this->databaseTime((string) ($payment['datetime'] ?? '')) ?? date('Y-m-d H:i:s'),
            'signature' => '',
            'signature_valid' => $signatureValid ? 1 : 0,
            'payload' => $safePayload,
            'status_proses' => $signatureValid ? 'DIPERIKSA' : 'DITOLAK',
            'keterangan' => $signatureValid ? 'Menunggu verifikasi status Finpay.' : 'Signature callback Finpay tidak valid.',
            'waktu_terima' => date('Y-m-d H:i:s'),
            'provider_event_id' => $signatureValid && $eventKey !== '' ? $eventKey : null,
        ];

        if ($callbackId === null) {
            $callbackId = (int) $this->callbackModel->insert($callbackData);
        } else {
            $this->callbackModel->update($callbackId, $callbackData);
        }

        if (! $signatureValid) {
            $this->audit->log('PAYMENT_GATEWAY', 'Callback Finpay ditolak', 'log_callback_gateway', $callbackId, 'Signature Finpay tidak valid.');
            return ['ok' => false, 'retryable' => false, 'message' => 'Signature callback tidak valid.'];
        }

        if (! is_array($payload) || ! $payloadObject instanceof \stdClass || $orderId === ''
            || ! is_numeric($order['amount'] ?? null) || (string) ($order['currency'] ?? 'IDR') !== 'IDR') {
            return $this->rejectCallback($callbackId, 'Format order atau nominal callback Finpay tidak valid.', false);
        }

        $statusResult = $this->client->checkStatus($orderId);
        if (empty($statusResult['ok'])) {
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'PENDING',
                'keterangan' => 'Signature valid; Finpay status-check belum tersedia. Callback menunggu percobaan ulang.',
            ]);
            return ['ok' => false, 'retryable' => true, 'message' => 'Verifikasi status Finpay belum tersedia; callback dapat dikirim ulang.'];
        }

        $gatewayData = (array) $statusResult['data'];
        if (! $this->gatewayOrderMatches($gatewayData, $orderId, (float) $order['amount'])) {
            return $this->rejectCallback($callbackId, 'Order atau nominal status-check tidak cocok dengan callback Finpay.', false);
        }

        $gatewayPayment = (array) ($gatewayData['result']['payment'] ?? []);
        $gatewayStatus = strtoupper(trim((string) ($gatewayPayment['status'] ?? '')));
        if ($this->isPaidStatus($gatewayStatus)) {
            if (! is_numeric($payment['amount'] ?? null)
                || (float) $payment['amount'] !== (float) $order['amount']
                || ! is_numeric($gatewayPayment['amount'] ?? null)
                || (float) $gatewayPayment['amount'] !== (float) $order['amount']) {
                return $this->rejectCallback($callbackId, 'Nominal pembayaran Finpay tidak cocok dengan order.', false);
            }

            return $this->applyVerifiedPayment(
                $orderId,
                $gatewayData,
                $callbackId,
                (string) ($payment['datetime'] ?? ''),
                0,
                'Callback Finpay'
            );
        }

        $mappedStatus = $this->mappedTransactionStatus($gatewayStatus);
        if ($mappedStatus !== null) {
            $this->paymentModel->where('referensi_transaksi', $orderId)
                ->where('gateway_provider', 'FINPAY')
                ->whereIn('status_pembayaran', ['MENUNGGU', 'GAGAL', 'KEDALUWARSA'])
                ->set(['status_pembayaran' => $mappedStatus, 'gateway_status' => $gatewayStatus])
                ->update();
        }

        $this->callbackModel->update($callbackId, [
            'status_proses' => $mappedStatus !== null ? 'BERHASIL' : 'PENDING',
            'keterangan' => 'Status Finpay terverifikasi: ' . ($gatewayStatus !== '' ? $gatewayStatus : 'belum final') . '; status pendaftaran tidak diubah.',
        ]);
        return ['ok' => true, 'message' => 'Status callback Finpay sudah diverifikasi.'];
    }

    public function reconcilePayment(int $paymentId, int $userId): array
    {
        $payment = $this->db->table('pembayaran pb')
            ->select('pb.*, va.id_pendaftaran, p.nomor_registrasi')
            ->join('virtual_account va', 'va.id_va = pb.id_va')
            ->join('pendaftaran p', 'p.id_pendaftaran = va.id_pendaftaran')
            ->where('pb.id_pembayaran', $paymentId)
            ->get()->getRowArray();

        if (! $payment || (string) ($payment['gateway_provider'] ?? '') !== 'FINPAY'
            || ! in_array($payment['status_pembayaran'], ['MENUNGGU', 'GAGAL', 'KEDALUWARSA'], true)) {
            return ['ok' => false, 'message' => 'Transaksi ini bukan transaksi Finpay yang dapat direkonsiliasi.'];
        }

        $result = $this->client->checkStatus((string) $payment['referensi_transaksi']);
        if (empty($result['ok'])) {
            return ['ok' => false, 'message' => (string) $result['message']];
        }

        $gatewayData = (array) $result['data'];
        $gatewayPayment = (array) ($gatewayData['result']['payment'] ?? []);
        $gatewayStatus = strtoupper(trim((string) ($gatewayPayment['status'] ?? '')));
        if (! $this->gatewayOrderMatches($gatewayData, (string) $payment['referensi_transaksi'], (float) $payment['nominal'])) {
            $this->audit->log(
                'PENGURUS',
                'Rekonsiliasi Finpay tidak cocok',
                'pembayaran',
                $paymentId,
                'Respons status Finpay tidak cocok dengan order/nominal; status pembayaran tidak diubah.',
                null,
                ['gateway_status' => $gatewayStatus],
                $userId
            );
            return ['ok' => false, 'message' => 'Data status Finpay tidak cocok dengan transaksi ini. Status pembayaran tidak diubah.'];
        }

        if ($this->isPaidStatus($gatewayStatus)) {
            if (! is_numeric($gatewayPayment['amount'] ?? null)
                || (float) $gatewayPayment['amount'] !== (float) $payment['nominal']) {
                $this->audit->log(
                    'PENGURUS',
                    'Rekonsiliasi Finpay nominal tidak cocok',
                    'pembayaran',
                    $paymentId,
                    'Nominal pada Check Status Finpay tidak cocok dengan transaksi internal; status tidak diubah.',
                    null,
                    ['gateway_status' => $gatewayStatus, 'gateway_amount' => $gatewayPayment['amount'] ?? null],
                    $userId
                );
                return ['ok' => false, 'message' => 'Nominal status Finpay tidak cocok. Status pembayaran tidak diubah.'];
            }

            return $this->applyVerifiedPayment(
                (string) $payment['referensi_transaksi'],
                $gatewayData,
                null,
                '',
                $userId,
                'Rekonsiliasi Finpay Pengurus'
            );
        }

        $mappedStatus = $this->mappedTransactionStatus($gatewayStatus);
        if ($mappedStatus !== null) {
            $this->paymentModel->update($paymentId, [
                'status_pembayaran' => $mappedStatus,
                'gateway_status' => $gatewayStatus,
            ]);
        } else {
            $this->paymentModel->update($paymentId, ['gateway_status' => $gatewayStatus ?: 'UNKNOWN']);
        }

        $this->audit->log(
            'PENGURUS',
            'Rekonsiliasi status Finpay',
            'pembayaran',
            $paymentId,
            "Pengurus memeriksa order {$payment['referensi_transaksi']}; status gateway: {$gatewayStatus}.",
            null,
            ['gateway_status' => $gatewayStatus, 'gateway_amount' => $gatewayPayment['amount'] ?? null],
            $userId
        );

        return ['ok' => true, 'message' => 'Status Finpay: ' . ($gatewayStatus ?: 'belum tersedia') . '.'];
    }

    private function applyVerifiedPayment(
        string $orderId,
        array $gatewayData,
        ?int $callbackId,
        string $paidAt,
        int $userId,
        string $source
    ): array {
        $gatewayOrder = (array) ($gatewayData['order'] ?? []);
        $gatewayPayment = (array) ($gatewayData['result']['payment'] ?? []);
        $status = strtoupper(trim((string) ($gatewayPayment['status'] ?? '')));
        $amount = (float) ($gatewayPayment['amount'] ?? 0);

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
            [$orderId, 'FINPAY']
        )->getRowArray();

        if (! $transaction) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Order ID tidak ditemukan pada transaksi Finpay.', false);
            }
            return ['ok' => false, 'message' => 'Order ID tidak ditemukan pada transaksi Finpay.'];
        }

        if ($transaction['status_pembayaran'] === 'TERVERIFIKASI') {
            $this->db->transCommit();
            if ($callbackId !== null) {
                $this->callbackModel->update($callbackId, [
                    'status_proses' => 'BERHASIL',
                    'keterangan' => 'Callback duplikat; transaksi telah diverifikasi sebelumnya.',
                ]);
            }
            return ['ok' => true, 'duplicate' => true, 'message' => 'Transaksi ini telah terverifikasi sebelumnya.'];
        }

        if (! in_array($transaction['status_pembayaran'], ['MENUNGGU', 'GAGAL', 'KEDALUWARSA'], true)
            || (float) $transaction['nominal'] !== $amount
            || (float) ($gatewayOrder['amount'] ?? 0) !== $amount
            || (string) ($gatewayOrder['currency'] ?? 'IDR') !== 'IDR'
            || ! $this->isPaidStatus($status)) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Order, nominal, mata uang, atau status Finpay tidak cocok.', false);
            }
            return ['ok' => false, 'message' => 'Order atau status Finpay tidak cocok. Status pembayaran tidak diubah.'];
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
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Transaksi tidak cocok dengan tahap/skema tagihan yang masih aktif.', false);
            }
            return ['ok' => false, 'message' => 'Transaksi tidak cocok dengan tahap tagihan yang masih aktif. Status tidak diubah.'];
        }

        $paymentTimestamp = $paidAt !== '' ? strtotime($paidAt) : time();
        if ($paymentTimestamp === false) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Waktu transaksi Finpay tidak valid.', false);
            }
            return ['ok' => false, 'message' => 'Waktu transaksi Finpay tidak valid. Status tidak diubah.'];
        }

        $deadline = $registrationStatus === 'SLOT_TENTATIF'
            ? (! empty($transaction['tgl_tenggat_pelunasan']) ? strtotime($transaction['tgl_tenggat_pelunasan'] . ' 23:59:59') : null)
            : (! empty($transaction['batas_pembayaran_pertama']) ? strtotime($transaction['batas_pembayaran_pertama']) : null);
        $expiry = ! empty($transaction['expired_at']) ? strtotime((string) $transaction['expired_at']) : null;
        if (($paidAt !== '' && $deadline !== null && $paymentTimestamp > $deadline)
            || ($paidAt !== '' && $expiry !== null && $paymentTimestamp > $expiry)) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Pembayaran terverifikasi setelah batas waktu yang berlaku.', false);
            }
            return ['ok' => false, 'message' => 'Pembayaran terverifikasi setelah batas waktu yang berlaku; status tidak diubah.'];
        }

        if ((float) $summary['total_terbayar'] + $amount > (float) $transaction['total_tagihan']) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Pembayaran akan melebihi total tagihan.', false);
            }
            return ['ok' => false, 'message' => 'Pembayaran akan melebihi total tagihan; status tidak diubah.'];
        }

        if ($expectedType === 'DP_TENTATIF' && ! $this->quota->cekSlotTersedia(
            (int) $transaction['id_periode'],
            (string) $transaction['kategori_pendaftar'],
            (string) $transaction['jenis_asrama']
        )) {
            $this->db->transRollback();
            if ($callbackId !== null) {
                return $this->rejectCallback($callbackId, 'Kuota tidak tersedia untuk menerima pembayaran DP.', false);
            }
            return ['ok' => false, 'message' => 'Kuota tidak tersedia untuk menerima pembayaran DP.'];
        }

        $newStatus = (float) $summary['total_terbayar'] + $amount >= (float) $transaction['total_tagihan']
            ? 'LUNAS'
            : 'SLOT_TENTATIF';
        $this->paymentModel->update((int) $transaction['id_pembayaran'], [
            'id_callback' => $callbackId,
            'status_pembayaran' => 'TERVERIFIKASI',
            'gateway_provider_reference' => (string) ($gatewayPayment['reference'] ?? ''),
            'gateway_payment_method' => (string) ($gatewayPayment['channel'] ?? ''),
            'gateway_status' => $status,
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

        if ($callbackId !== null) {
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => "Transaksi Finpay terverifikasi; status pendaftaran menjadi {$newStatus}.",
            ]);
        }
        $this->audit->log(
            'PAYMENT_GATEWAY',
            'Pembayaran Finpay terverifikasi',
            'pendaftaran',
            (int) $transaction['id_pendaftaran'],
            "{$source}: order {$orderId} terverifikasi sebesar Rp " . number_format($amount, 0, ',', '.') . "; status menjadi {$newStatus}.",
            null,
            ['order_id' => $orderId, 'gateway_status' => $status, 'nominal' => $amount]
        );
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return ['ok' => false, 'retryable' => true, 'message' => 'Gagal menyimpan transaksi terverifikasi.'];
        }

        return ['ok' => true, 'status_pendaftaran' => $newStatus, 'message' => 'Pembayaran Finpay terverifikasi.'];
    }

    private function gatewayOrderMatches(array $data, string $orderId, float $amount): bool
    {
        $order = (array) ($data['order'] ?? []);
        return (string) ($order['id'] ?? '') === $orderId
            && is_numeric($order['amount'] ?? null)
            && (float) $order['amount'] === $amount
            && (string) ($order['currency'] ?? 'IDR') === 'IDR';
    }

    private function rejectCallback(int $callbackId, string $reason, bool $retryable): array
    {
        $this->callbackModel->update($callbackId, [
            'status_proses' => $retryable ? 'PENDING' : 'DITOLAK',
            'keterangan' => $reason,
        ]);
        $this->audit->log('PAYMENT_GATEWAY', 'Callback Finpay ditolak', 'log_callback_gateway', $callbackId, $reason);
        return ['ok' => false, 'retryable' => $retryable, 'message' => $reason];
    }

    private function isPaidStatus(string $status): bool
    {
        return in_array($status, ['PAID', 'CAPTURED'], true);
    }

    private function mappedTransactionStatus(string $gatewayStatus): ?string
    {
        if (in_array($gatewayStatus, ['FAILURE', 'CANCELLED', 'REFUNDED', 'PARTIALLY_REFUNDED'], true)) {
            return 'GAGAL';
        }
        if ($gatewayStatus === 'EXPIRED') {
            return 'KEDALUWARSA';
        }
        return null;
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
