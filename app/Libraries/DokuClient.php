<?php

namespace App\Libraries;

class DokuClient
{
    private string $clientId;
    private string $secret;
    private string $base;
    private string $keyPath;

    public function __construct()
    {
        $this->clientId = trim((string) getenv('DOKU_CLIENT_ID'));
        $this->secret   = trim((string) getenv('DOKU_SECRET_KEY'));
        $this->base     = rtrim(trim((string) getenv('DOKU_BASE_URL')), '/');
        $this->keyPath  = ROOTPATH . trim((string) getenv('DOKU_PRIVATE_KEY_PATH'));
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->secret !== '' && $this->base !== ''
            && is_file($this->keyPath);
    }

    /** Token B2B berlaku 900 detik; disimpan 800 detik di cache. */
    private function token(): string
    {
        $cached = cache('doku_b2b_token');
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $timestamp  = date('c');
        $privateKey = openssl_pkey_get_private((string) file_get_contents($this->keyPath));
        if (! $privateKey) {
            throw new \RuntimeException('Private key DOKU tidak dapat dibaca.');
        }
        openssl_sign($this->clientId . '|' . $timestamp, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        [$code, $data] = $this->curl('POST', '/authorization/v1/access-token/b2b', [
            'Content-Type: application/json',
            'X-CLIENT-KEY: ' . $this->clientId,
            'X-TIMESTAMP: ' . $timestamp,
            'X-SIGNATURE: ' . base64_encode($signature),
        ], '{"grantType":"client_credentials"}');

        $token = (string) ($data['accessToken'] ?? '');
        if ($token === '') {
            throw new \RuntimeException('Gagal mengambil token DOKU (HTTP ' . $code . '): ' . ($data['responseMessage'] ?? '-'));
        }
        cache()->save('doku_b2b_token', $token, 800);

        return $token;
    }

    /** Kirim request SNAP bertanda tangan. Mengembalikan [httpCode, responArray]. */
    public function request(string $method, string $path, array $payload): array
    {
        $token = $this->token();
        $body  = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $ts    = date('c');

        $stringToSign = $method . ':' . $path . ':' . $token . ':' . strtolower(hash('sha256', $body)) . ':' . $ts;
        $signature    = base64_encode(hash_hmac('sha512', $stringToSign, $this->secret, true));

        return $this->curl($method, $path, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'X-TIMESTAMP: ' . $ts,
            'X-SIGNATURE: ' . $signature,
            'X-PARTNER-ID: ' . $this->clientId,
            'X-EXTERNAL-ID: ' . (string) round(microtime(true) * 1000),
            'CHANNEL-ID: H2H',
        ], $body);
    }

    /** Cek X-SIGNATURE (HMAC-SHA512 simetris) pada notifikasi masuk dari DOKU. */
    public function verifySignature(string $method, string $path, string $token, string $body, string $timestamp, string $signature): bool
    {
        if ($this->secret === '' || $signature === '' || $timestamp === '') {
            return false;
        }
        $stringToSign = $method . ':' . $path . ':' . $token . ':' . strtolower(hash('sha256', $body)) . ':' . $timestamp;
        $expected     = base64_encode(hash_hmac('sha512', $stringToSign, $this->secret, true));

        return hash_equals($expected, $signature);
    }

    private function curl(string $method, string $path, array $headers, string $body): array
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 30,
        ]);
        $response = curl_exec($ch);
        $error    = $response === false ? curl_error($ch) : null;
        $code     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error !== null) {
            throw new \RuntimeException('Koneksi ke DOKU gagal: ' . $error);
        }

        return [$code, json_decode((string) $response, true) ?: []];
    }
}