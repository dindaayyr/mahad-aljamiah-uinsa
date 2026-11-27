<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

class FinpayClient
{
    private const DEVELOPMENT_BASE_URL = 'https://devo.finnet.co.id';
    private const CHECKOUT_HOST = 'devo.finpay.id';
    private const INITIATE_PATH = '/pg/payment/card/initiate';
    private const CHECK_PATH = '/pg/payment/card/check/';

    public function isConfigured(): bool
    {
        return $this->configurationError() === null;
    }

    public function configurationError(): ?string
    {
        if (strtolower(trim((string) getenv('FINPAY_ENVIRONMENT'))) !== 'development'
            || rtrim(trim((string) getenv('FINPAY_API_BASE_URL')), '/') !== self::DEVELOPMENT_BASE_URL) {
            return 'Pembayaran hanya tersedia pada Finpay Development. Atur FINPAY_ENVIRONMENT=development dan gunakan https://devo.finnet.co.id.';
        }

        if ($this->merchantId() === '' || $this->merchantKey() === '') {
            return 'Merchant ID dan Merchant Key Finpay Development belum diisi pada .env.';
        }

        if (! $this->isPublicHttpsUrl($this->callbackUrl())) {
            return 'FINPAY_CALLBACK_URL harus berupa URL HTTPS publik yang didaftarkan pada merchant Finpay.';
        }

        if (! $this->isHttpUrl(trim((string) getenv('FINPAY_REDIRECT_URL')))) {
            return 'FINPAY_REDIRECT_URL harus berupa URL status pembayaran yang valid.';
        }

        return null;
    }

    public function createHostedPayment(array $payload): array
    {
        $configurationError = $this->configurationError();
        if ($configurationError !== null) {
            return ['ok' => false, 'definitive' => true, 'message' => $configurationError];
        }

        try {
            $response = $this->send('POST', self::INITIATE_PATH, $payload);
            $data = $this->decodeResponse($response);
            if ($response->getStatusCode() !== 200 || (string) ($data['responseCode'] ?? '') !== '2000000') {
                $responseCode = (string) ($data['responseCode'] ?? '');
                return [
                    'ok' => false,
                    'definitive' => ($response->getStatusCode() >= 400 && $response->getStatusCode() < 500)
                        || ($response->getStatusCode() === 200 && $responseCode !== '' && $responseCode !== '2000000'),
                    'message' => 'Finpay tidak menerima pembuatan transaksi. ' . $this->safeMessage($data),
                    'response' => $data,
                ];
            }

            $redirectUrl = trim((string) ($data['redirecturl'] ?? ''));
            if (! $this->isTrustedCheckoutUrl($redirectUrl)) {
                return [
                    'ok' => false,
                    'definitive' => false,
                    'message' => 'Finpay menerima transaksi, tetapi URL Hosted Payment tidak dapat divalidasi. Jangan membuat transaksi baru; minta Pengurus melakukan rekonsiliasi.',
                    'response' => $data,
                ];
            }

            return [
                'ok' => true,
                'redirect_url' => $redirectUrl,
                'payment_code' => trim((string) ($data['paymentCode'] ?? '')),
                'expiry_link' => trim((string) ($data['expiryLink'] ?? '')),
                'response' => $data,
            ];
        } catch (RuntimeException $exception) {
            log_message('error', 'Finpay Development initiation failed: ' . $exception->getMessage());
            return [
                'ok' => false,
                'definitive' => false,
                'message' => 'Respons pembuatan transaksi Finpay belum dapat dipastikan. Jangan mengirim ulang; minta Pengurus melakukan rekonsiliasi.',
            ];
        }
    }

    public function checkStatus(string $orderId): array
    {
        $configurationError = $this->configurationError();
        if ($configurationError !== null) {
            return ['ok' => false, 'message' => $configurationError];
        }

        if (! preg_match('/^[A-Za-z0-9-]{1,30}$/', $orderId)) {
            return ['ok' => false, 'message' => 'Order ID Finpay tidak valid.'];
        }

        try {
            $response = $this->send('GET', self::CHECK_PATH . rawurlencode($orderId));
            $data = $this->decodeResponse($response);
            if ($response->getStatusCode() !== 200 || (string) ($data['responseCode'] ?? '') !== '2000000') {
                return ['ok' => false, 'message' => 'Finpay belum dapat mengonfirmasi status transaksi.'];
            }

            return ['ok' => true, 'data' => (array) ($data['data'] ?? [])];
        } catch (RuntimeException $exception) {
            log_message('error', 'Finpay status check failed: ' . $exception->getMessage());
            return ['ok' => false, 'message' => 'Permintaan status transaksi ke Finpay gagal.'];
        }
    }

    public function verifyNotification(string $body, string $requestPath): bool
    {
        if ($this->configurationError() !== null
            || $requestPath !== (string) parse_url($this->callbackUrl(), PHP_URL_PATH)) {
            return false;
        }

        $fields = json_decode($body);
        if (! $fields instanceof \stdClass || ! isset($fields->signature) || ! is_string($fields->signature)) {
            return false;
        }

        $signature = strtolower(trim($fields->signature));
        if (! preg_match('/^[a-f0-9]{128}$/', $signature)) {
            return false;
        }

        unset($fields->signature);
        $encodedFields = json_encode($fields);
        if ($encodedFields === false) {
            return false;
        }

        $expected = hash_hmac('sha512', $encodedFields, $this->merchantKey());
        return hash_equals($expected, $signature);
    }

    public function callbackUrl(): string
    {
        return trim((string) getenv('FINPAY_CALLBACK_URL'));
    }

    private function send(string $method, string $path, ?array $payload = null): ResponseInterface
    {
        $headers = [
            'Authorization' => 'Basic ' . base64_encode($this->merchantId() . ':' . $this->merchantKey()),
            'Accept' => 'application/json',
        ];
        $options = ['headers' => $headers];

        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($body === false) {
                throw new RuntimeException('Finpay request could not be encoded as JSON.');
            }
            $options['headers']['Content-Type'] = 'application/json';
            $options['body'] = $body;
        }

        try {
            return \Config\Services::curlrequest([
                'baseURI' => self::DEVELOPMENT_BASE_URL . '/',
                'timeout' => 20,
                'http_errors' => false,
                'verify' => true,
            ])->request($method, ltrim($path, '/'), $options);
        } catch (\Exception $exception) {
            throw new RuntimeException('Finpay Development connection failed.', 0, $exception);
        }
    }

    private function decodeResponse(ResponseInterface $response): array
    {
        $data = json_decode($response->getBody(), true);
        return is_array($data) ? $data : [];
    }

    private function isTrustedCheckoutUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && strtolower((string) ($parts['host'] ?? '')) === self::CHECKOUT_HOST
            && str_starts_with((string) ($parts['path'] ?? ''), '/pg/payment/card/')
            && empty($parts['user'])
            && empty($parts['pass']);
    }

    private function isPublicHttpsUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || empty($parts['host']) || empty($parts['path'])
            || ! empty($parts['user']) || ! empty($parts['pass'])) {
            return false;
        }

        $host = strtolower((string) $parts['host']);
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;
        }

        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function isHttpUrl(string $url): bool
    {
        $parts = parse_url($url);
        return is_array($parts)
            && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            && ! empty($parts['host'])
            && empty($parts['user'])
            && empty($parts['pass']);
    }

    private function safeMessage(array $response): string
    {
        $message = trim((string) ($response['responseMessage'] ?? ''));
        return $message !== '' ? $message : 'Periksa konfigurasi dan status merchant sandbox.';
    }

    private function merchantId(): string
    {
        return trim((string) getenv('FINPAY_MERCHANT_ID'));
    }

    private function merchantKey(): string
    {
        return trim((string) getenv('FINPAY_MERCHANT_KEY'));
    }
}
