<?php

namespace App\Libraries;

use App\Models\LogCallbackGatewayModel;
use App\Models\PembayaranModel;
use App\Models\VirtualAccountModel;
use CodeIgniter\Database\BaseConnection;

class DokuPaymentService
{
    private BaseConnection $db;
    private PembayaranService $billing;
    private PembayaranModel $paymentModel;
    private VirtualAccountModel $vaModel;
    private LogCallbackGatewayModel $callbackModel;
    private KuotaService $quota;
    private AuditService $audit;
    private DokuClient $doku;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->billing = new PembayaranService();
        $this->paymentModel = new PembayaranModel();
        $this->vaModel = new VirtualAccountModel();
        $this->callbackModel = new LogCallbackGatewayModel();
        $this->quota = new KuotaService();
        $this->audit = new AuditService();
        $this->doku = new DokuClient();
    }
    private function isConfigured(): bool
    {
        return $this->doku->isConfigured();
    }

    /* ───────────────────────── CREATE PAYMENT ───────────────────────── */

    public function createPayment(int $registrationId, int $userId): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'DOKU belum dikonfigurasi. Periksa DOKU_CLIENT_ID, DOKU_SECRET_KEY, dan DOKU_PRIVATE_KEY_PATH di .env.'];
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

        if (!$registration || !in_array($registration['status_pendaftaran'], ['TERDAFTAR', 'SLOT_TENTATIF'], true)) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Tagihan ini tidak tersedia untuk pembayaran.'];
        }

        $summary = $this->billing->getRingkasanTagihan($registrationId);
        $scheme = (string) ($registration['skema_pembayaran'] ?? '');
        if (
            !$summary || !in_array($scheme, ['LUNAS', 'ANGSUR_2_KALI'], true)
            || (float) $summary['nominal_tagihan'] <= 0
        ) {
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
            ? (!empty($registration['tgl_tenggat_pelunasan']) ? strtotime($registration['tgl_tenggat_pelunasan'] . ' 23:59:59') : null)
            : (!empty($registration['batas_pembayaran_pertama']) ? strtotime($registration['batas_pembayaran_pertama']) : null);
        if ($deadline !== null && \App\Libraries\Waktu::timestamp() > $deadline) {
            $this->db->transRollback();
            return ['ok' => false, 'message' => 'Batas waktu pembayaran tahap ini telah berakhir.'];
        }

        // VA record
        $va = $this->vaModel->where('id_pendaftaran', $registrationId)->first();
        if (!$va) {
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
        if (!$va) {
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
            // Tagihan VA masih aktif: arahkan kembali ke halaman instruksi, jangan membuat VA baru.
            return ['ok' => true, 'existing' => true, 'message' => 'Anda masih memiliki tagihan Virtual Account yang aktif.'];
        }

        $orderId = 'MHAD' . date('ymdHis') . strtoupper(bin2hex(random_bytes(5)));
        $amount = (int) $expectedAmount;
        $paymentType = (string) $summary['jenis_tagihan'];
        // Aturan tenggat memakai jam sistem (bisa DEMO_TANGGAL); masa berlaku VA di DOKU tetap jam asli.
        $now = time();
        $nowSistem = \App\Libraries\Waktu::timestamp();
        $sisaDetik = min(86400, ($deadline ?? ($nowSistem + 86400)) - $nowSistem);
        $expiresAt = $now + max(60, $sisaDetik);

        // Simpan pembayaran record dulu
        $inserted = $this->paymentModel->insert([
            'id_va' => (int) $va['id_va'],
            'referensi_transaksi' => $orderId,
            'jenis_pembayaran' => $paymentType,
            'kanal_pembayaran' => 'BTN Virtual Account',
            'nominal' => $expectedAmount,
            'status_pembayaran' => 'MENUNGGU',
            'waktu_bayar' => date('Y-m-d H:i:s'),
            'gateway_provider' => 'DOKU',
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
        if (!$this->db->transStatus()) {
            return ['ok' => false, 'message' => 'Penyimpanan awal transaksi gagal.'];
        }

        // Minta nomor Virtual Account BTN ke DOKU (SNAP). Nomor VA langsung ditampilkan di web ini.
        $phone = ltrim($this->normalizePhone((string) ($registration['no_whatsapp'] ?? '')), '+');
        $pid = str_pad(trim((string) getenv('DOKU_PARTNER_SERVICE_ID')), 8, ' ', STR_PAD_LEFT);

        $payload = [
            'partnerServiceId' => $pid,
            'customerNo' => '0',
            'virtualAccountNo' => $pid . '0',
            'virtualAccountName' => mb_substr((string) $registration['nama_lengkap'], 0, 255),
            'virtualAccountEmail' => (string) $registration['email'],
            'trxId' => $orderId,
            'totalAmount' => ['value' => number_format($expectedAmount, 2, '.', ''), 'currency' => 'IDR'],
            'virtualAccountTrxType' => 'C',
            'expiredDate' => date('c', $expiresAt),
            'additionalInfo' => ['channel' => 'VIRTUAL_ACCOUNT_BTN'],
        ];
        if (strlen($phone) >= 9) {
            $payload['virtualAccountPhone'] = $phone;
        }

        try {
            [$httpCode, $res] = $this->doku->request(
                'POST',
                '/virtual-accounts/bi-snap-va/v1.1/transfer-va/create-va',
                $payload
            );
        } catch (\Throwable $e) {
            $this->paymentModel->update($paymentId, [
                'status_pembayaran' => 'GAGAL',
                'gateway_status' => 'INITIATION_FAILED',
                'gateway_response' => $this->safeJson(['error' => $e->getMessage()]),
            ]);
            return ['ok' => false, 'message' => 'DOKU tidak dapat dihubungi: ' . $e->getMessage()];
        }

        $vaData = is_array($res['virtualAccountData'] ?? null) ? $res['virtualAccountData'] : [];
        $vaNumber = trim((string) ($vaData['virtualAccountNo'] ?? ''));
        $bank = 'BTN';
        $customerNo = (string) ($vaData['customerNo'] ?? '');

        if ($httpCode !== 200 || (string) ($res['responseCode'] ?? '') !== '2002700' || $vaNumber === '') {
            $this->paymentModel->update($paymentId, [
                'status_pembayaran' => 'GAGAL',
                'gateway_status' => 'INITIATION_FAILED',
                'gateway_response' => $this->safeJson([
                    'http' => $httpCode,
                    'response_code' => (string) ($res['responseCode'] ?? ''),
                    'response_message' => (string) ($res['responseMessage'] ?? ''),
                ]),
            ]);
            return ['ok' => false, 'message' => 'DOKU tidak menerbitkan nomor VA: ' . ($res['responseMessage'] ?? 'tanpa keterangan')];
        }

        $this->db->transBegin();
        $this->paymentModel->update($paymentId, [
            'kanal_pembayaran' => $bank . ' Virtual Account',
            'gateway_provider_reference' => $customerNo,
            'gateway_payment_code' => $vaNumber,
            'gateway_payment_method' => 'bank_transfer',
            'gateway_status' => 'PENDING',
            'expired_at' => date('Y-m-d H:i:s', $expiresAt),
            'payment_instruction_url' => (string) ($vaData['additionalInfo']['howToPayPage'] ?? ''),
            'gateway_response' => $this->safeJson([
                'va_number' => $vaNumber,
                'customer_no' => $customerNo,
                'bank' => $bank,
                'expired' => (string) ($vaData['expiredDate'] ?? ''),
            ]),
        ]);
        $this->vaModel->update((int) $va['id_va'], [
            'bank' => $bank,
            'nomor_va' => $vaNumber,
            'status_va' => 'AKTIF',
            'referensi_gateway' => $orderId,
            'waktu_terbit' => date('Y-m-d H:i:s'),
            'pesan_error' => null,
        ]);
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return ['ok' => false, 'message' => 'DOKU telah menerbitkan VA, tetapi penyimpanan detail gagal. Hubungi Pengurus.'];
        }

        $this->audit->log(
            'MAHASANTRI',
            'Membuat Virtual Account ' . $bank,
            'pembayaran',
            $paymentId,
            "Order {$orderId} dibuat untuk pembayaran {$paymentType} sebesar Rp " . number_format($expectedAmount, 0, ',', '.') . '.',
            null,
            ['order_id' => $orderId, 'nominal' => $expectedAmount, 'kanal' => $bank . ' Virtual Account'],
            $userId
        );

        return [
            'ok' => true,
            'message' => 'Nomor Virtual Account ' . $bank . ' berhasil dibuat.',
            'order_id' => $orderId,
            'va_number' => $vaNumber,
        ];
    }

    /* Cek status ke DOKU (Check Status VA) untuk transaksi yang masih MENUNGGU.
     * Dipakai saat halaman status dibuka dan lewat tombol "Perbarui status pembayaran",
     * sehingga notifikasi ke URL publik tidak wajib (cocok untuk localhost). */

    public function syncStatus(int $registrationId): array
    {
        $hasil = ['dicek' => 0, 'diperbarui' => 0, 'error' => null, 'pesan' => null, 'status_gateway' => null];
        if (!$this->isConfigured()) {
            $hasil['error'] = 'DOKU belum dikonfigurasi.';
            return $hasil;
        }

        $rows = $this->db->query(
            'SELECT pb.referensi_transaksi, pb.gateway_payment_code FROM pembayaran pb '
            . 'JOIN virtual_account va ON va.id_va = pb.id_va '
            . 'WHERE va.id_pendaftaran = ? AND pb.gateway_provider = ? AND pb.status_pembayaran = ?',
            [$registrationId, 'DOKU', 'MENUNGGU']
        )->getResultArray();

        $bin = trim((string) getenv('DOKU_PARTNER_SERVICE_ID'));

        foreach ($rows as $row) {
            $va = preg_replace('/\D+/', '', (string) ($row['gateway_payment_code'] ?? '')) ?? '';
            if ($va === '' || $bin === '' || !str_starts_with($va, $bin)) {
                $hasil['error'] = 'Nomor VA transaksi tidak sesuai dengan DOKU_PARTNER_SERVICE_ID.';
                continue;
            }

            $pid        = str_pad($bin, 8, ' ', STR_PAD_LEFT);
            $customerNo = substr($va, strlen($bin));

            try {
                [$httpCode, $res] = $this->doku->request('POST', '/orders/v1.0/transfer-va/status', [
                    'partnerServiceId' => $pid,
                    'customerNo'       => $customerNo,
                    'virtualAccountNo' => $pid . $customerNo,
                ]);
            } catch (\Throwable $e) {
                // Mis. tidak ada internet; coba lagi di kunjungan berikutnya.
                $hasil['error'] = $e->getMessage();
                continue;
            }

            if ($httpCode !== 200 || (string) ($res['responseCode'] ?? '') !== '2002600') {
                $hasil['error'] = 'DOKU: ' . (string) ($res['responseMessage'] ?? ('HTTP ' . $httpCode));
                continue;
            }

            $hasil['dicek']++;
            $data   = is_array($res['virtualAccountData'] ?? null) ? $res['virtualAccountData'] : [];
            $reason = is_array($data['paymentFlagReason'] ?? null) ? $data['paymentFlagReason'] : [];
            $hasil['status_gateway'] = (string) ($reason['indonesia'] ?? $reason['english'] ?? '');

            // Hanya status "Success" yang diproses. "Pending" berarti belum dibayar.
            if (strtolower(trim((string) ($reason['english'] ?? ''))) !== 'success') {
                continue;
            }

            // Bentuk payload yang sama dengan notifikasi DOKU; order dari database kita sendiri.
            $payload = [
                'trxId'            => (string) $row['referensi_transaksi'],
                'virtualAccountNo' => $va,
                'paymentRequestId' => (string) ($data['paymentRequestId'] ?? ''),
                'paidAmount'       => ['value' => (string) ($data['paidAmount']['value'] ?? '')],
                'trxDateTime'      => (string) ($data['trxDateTime'] ?? ''),
            ];

            // Hasil didapat langsung dari DOKU lewat HTTPS + kredensial kita, jadi signature tidak dicek ulang.
            $proses = $this->handleNotification((string) json_encode($payload), true);
            if (!empty($proses['ok']) && empty($proses['duplicate'])) {
                $hasil['diperbarui']++;
            } elseif (empty($proses['ok'])) {
                $hasil['pesan'] = (string) ($proses['message'] ?? 'Ditolak tanpa keterangan.');
            }
        }

        return $hasil;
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

    /* $dariStatusApi = true bila isi didapat langsung dari DOKU lewat Check Status (HTTPS + kredensial kita),
     * sehingga signature tidak perlu dicek ulang. Notifikasi dari luar wajib lolos verifikasi X-SIGNATURE.
     * $headers = header request notifikasi, $path = path Notification URL (ikut dalam signature). */
    public function handleNotification(string $body, bool $dariStatusApi = false, array $headers = [], string $path = ''): array
    {
        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return ['ok' => false, 'message' => 'Payload notifikasi DOKU tidak valid.'];
        }

        $trxId            = trim((string) ($payload['trxId'] ?? ''));
        $paidAmountRaw    = trim((string) ($payload['paidAmount']['value'] ?? ''));
        $vaNumber         = trim((string) ($payload['virtualAccountNo'] ?? ''));
        $paymentRequestId = trim((string) ($payload['paymentRequestId'] ?? ''));
        $trxDateTime      = trim((string) ($payload['trxDateTime'] ?? ''));

        $h = [];
        foreach ($headers as $name => $value) {
            $h[strtolower((string) $name)] = trim(is_array($value) ? (string) reset($value) : (string) $value);
        }
        $signatureHeader = (string) ($h['x-signature'] ?? '');

        $signatureValid = $dariStatusApi || $this->verifyNotificationSignature($body, $h, $path);

        $eventKey = $trxId !== '' ? hash('sha256', 'doku|' . $trxId . '|' . $paymentRequestId) : '';
        $safePayload = $this->safeJson([
            'trx_id'             => $trxId,
            'virtual_account_no' => $vaNumber,
            'payment_request_id' => $paymentRequestId,
            'paid_amount'        => $paidAmountRaw,
            'trx_date_time'      => $trxDateTime,
        ]);

        // Log callback + idempotensi
        $callbackId = null;
        if ($signatureValid && $eventKey !== '') {
            $existing = $this->callbackModel->where('provider_event_id', $eventKey)->first();
            if ($existing && in_array($existing['status_proses'], ['BERHASIL', 'DITOLAK'], true)) {
                return [
                    'ok'        => (string) $existing['status_proses'] === 'BERHASIL',
                    'duplicate' => true,
                    'message'   => (string) ($existing['keterangan'] ?? ''),
                ];
            }
            if ($existing) {
                $callbackId = (int) $existing['id_callback'];
            }
        }

        $callbackData = [
            'nomor_va'            => $vaNumber !== '' ? mb_substr($vaNumber, 0, 30) : '-',
            'referensi_transaksi' => $trxId !== '' ? $trxId : '-',
            'nominal'             => is_numeric($paidAmountRaw) ? (float) $paidAmountRaw : 0.0,
            'waktu_transaksi'     => $this->databaseTime($trxDateTime) ?? date('Y-m-d H:i:s'),
            'signature'           => mb_substr($signatureHeader, 0, 255),
            'signature_valid'     => $signatureValid ? 1 : 0,
            'payload'             => $safePayload,
            'status_proses'       => $signatureValid ? 'DIPERIKSA' : 'DITOLAK',
            'keterangan'          => $signatureValid ? 'Menunggu verifikasi pembayaran DOKU.' : 'Signature notifikasi DOKU tidak valid.',
            'waktu_terima'        => date('Y-m-d H:i:s'),
            'provider_event_id'   => $signatureValid && $eventKey !== '' ? $eventKey : null,
        ];

        if ($callbackId === null) {
            $callbackId = (int) $this->callbackModel->insert($callbackData);
        } else {
            $this->callbackModel->update($callbackId, $callbackData);
        }

        if (!$signatureValid) {
            $this->audit->log('PAYMENT_GATEWAY', 'Notifikasi DOKU ditolak', 'log_callback_gateway', $callbackId, 'Signature DOKU tidak valid.');
            return ['ok' => false, 'retryable' => false, 'message' => 'Signature callback tidak valid.'];
        }

        if ($trxId === '' || !is_numeric($paidAmountRaw)) {
            return $this->rejectCallback($callbackId, 'Format trxId atau nominal notifikasi DOKU tidak valid.', false);
        }

        // DOKU hanya mengirim notifikasi saat pembayaran berhasil. Kedaluwarsa ditangani expirePendingPayments().
        return $this->applyVerifiedPayment(
            $trxId,
            (float) $paidAmountRaw,
            $callbackId,
            $trxDateTime,
            'bank_transfer',
            $paymentRequestId,
            'PAID'
        );
    }

    /** Verifikasi X-SIGNATURE notifikasi. $h = header dengan nama huruf kecil. */
    private function verifyNotificationSignature(string $body, array $h, string $path): bool
    {
        if ($path === '') {
            return false;
        }
        $token = trim((string) preg_replace('/^Bearer\s+/i', '', (string) ($h['authorization'] ?? '')));
        $ts    = (string) ($h['x-timestamp'] ?? '');
        $sig   = (string) ($h['x-signature'] ?? '');

        // DOKU menandatangani path yang ia panggil; sertakan variasi dengan/tanpa /index.php.
        $paths = array_values(array_unique([
            $path,
            (string) preg_replace('#^/index\.php#', '', $path),
            '/index.php' . (string) preg_replace('#^/index\.php#', '', $path),
        ]));

        $bodies = [$body];
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            $bodies[] = (string) json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        foreach ($paths as $candidate) {
            foreach (array_unique($bodies) as $candidateBody) {
                if ($this->doku->verifySignature('POST', $candidate, $token, $candidateBody, $ts, $sig)) {
                    return true;
                }
            }
        }
        log_message('warning', 'DOKU notifikasi: signature tidak cocok. Path diterima: ' . $path . ', timestamp: ' . $ts);

        return false;
    }

    /* ───────────────────────── APPLY VERIFIED PAYMENT ───────────────────────── */

    private function applyVerifiedPayment(
        string $orderId,
        float $amount,
        int $callbackId,
        string $paidAt,
        string $paymentType,
        string $paymentRequestId,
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
            [$orderId, 'DOKU']
        )->getRowArray();

        if (!$transaction) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Order ID tidak ditemukan pada transaksi DOKU.', false);
        }

        if ($transaction['status_pembayaran'] === 'TERVERIFIKASI') {
            $this->db->transCommit();
            $this->callbackModel->update($callbackId, [
                'status_proses' => 'BERHASIL',
                'keterangan' => 'Callback duplikat; transaksi telah diverifikasi sebelumnya.',
            ]);
            return ['ok' => true, 'duplicate' => true, 'message' => 'Transaksi ini telah terverifikasi sebelumnya.'];
        }

        if (
            !in_array($transaction['status_pembayaran'], ['MENUNGGU', 'GAGAL', 'KEDALUWARSA'], true)
            || (float) $transaction['nominal'] !== $amount
        ) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Order atau nominal DOKU tidak cocok.', false);
        }

        $summary = $this->billing->getRingkasanTagihan((int) $transaction['id_pendaftaran']);
        $registrationStatus = (string) $transaction['status_pendaftaran'];
        $scheme = (string) $transaction['skema_pembayaran'];
        $expectedType = $registrationStatus === 'SLOT_TENTATIF'
            ? 'PELUNASAN'
            : ($scheme === 'ANGSUR_2_KALI' ? 'DP_TENTATIF' : 'LUNAS_PENUH');

        if (
            !$summary || (float) $summary['nominal_tagihan'] !== $amount
            || !in_array($registrationStatus, ['TERDAFTAR', 'SLOT_TENTATIF'], true)
            || (string) $transaction['jenis_pembayaran'] !== $expectedType
        ) {
            $this->db->transRollback();
            return $this->rejectCallback($callbackId, 'Transaksi tidak cocok dengan tahap/skema tagihan yang masih aktif.', false);
        }

        $paymentTimestamp = $paidAt !== '' ? strtotime($paidAt) : time();
        if ($paymentTimestamp === false) {
            $paymentTimestamp = time();
        }

        // Cek kuota untuk DP
        if (
            $expectedType === 'DP_TENTATIF' && !$this->quota->cekSlotTersedia(
                (int) $transaction['id_periode'],
                (string) $transaction['kategori_pendaftar'],
                (string) $transaction['jenis_asrama']
            )
        ) {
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
            'keterangan' => "Pembayaran DOKU terverifikasi; status pendaftaran menjadi {$newStatus}.",
        ]);
        $this->audit->log(
            'PAYMENT_GATEWAY',
            'Pembayaran DOKU terverifikasi',
            'pendaftaran',
            (int) $transaction['id_pendaftaran'],
            "Notifikasi DOKU: order {$orderId} terverifikasi sebesar Rp " . number_format($amount, 0, ',', '.') . "; status menjadi {$newStatus}.",
            null,
            ['order_id' => $orderId, 'payment_request_id' => $paymentRequestId, 'gateway_status' => $gatewayStatus, 'nominal' => $amount]
        );
        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            return ['ok' => false, 'retryable' => true, 'message' => 'Gagal menyimpan transaksi terverifikasi.'];
        }

        $this->kirimNotifikasiPembayaran((int) $transaction['id_pendaftaran'], (int) $transaction['id_pembayaran'], $amount, $newStatus);

        return ['ok' => true, 'status_pendaftaran' => $newStatus, 'message' => 'Pembayaran DOKU terverifikasi.'];
    }

    private function kirimNotifikasiPembayaran(int $idPendaftaran, int $idPembayaran, float $amount, string $newStatus): void
    {
        $notif = new NotifikasiService();
        $nominal = 'Rp ' . number_format($amount, 0, ',', '.');
        $notif->catat(
            $idPendaftaran,
            'PEMBAYARAN_DITERIMA',
            (string) $idPembayaran,
            'Pembayaran Diterima',
            "Pembayaran {$nominal} melalui Virtual Account BTN telah kami terima dan terverifikasi.",
            'info'
        );
        if ($newStatus === 'LUNAS') {
            $notif->catat(
                $idPendaftaran,
                'LUNAS',
                'lunas',
                'Pembayaran Lunas',
                'Selamat, tagihan Anda sudah lunas. Tautan grup WhatsApp dan dokumen resmi tersedia di halaman Status & Pembayaran.',
                'info'
            );
        }
    }

    /* ───────────────────────── HELPERS ───────────────────────── */

    private function rejectCallback(int $callbackId, string $reason, bool $retryable): array
    {
        $this->callbackModel->update($callbackId, [
            'status_proses' => $retryable ? 'PENDING' : 'DITOLAK',
            'keterangan' => $reason,
        ]);
        $this->audit->log('PAYMENT_GATEWAY', 'Notifikasi DOKU ditolak', 'log_callback_gateway', $callbackId, $reason);
        return ['ok' => false, 'retryable' => $retryable, 'message' => $reason];
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (!str_starts_with($digits, '62')) {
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
