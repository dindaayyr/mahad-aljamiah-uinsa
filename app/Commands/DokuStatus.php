<?php

namespace App\Commands;

use App\Libraries\DokuClient;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DokuStatus extends BaseCommand
{
    protected $group       = 'Doku';
    protected $name        = 'doku:status';
    protected $description = 'Tes sementara: cek status VA ke DOKU.';
    protected $usage       = 'doku:status <nomor_va>';
    protected $arguments   = ['nomor_va' => 'Nomor VA lengkap, tanpa spasi'];

    public function run(array $params)
    {
        $va  = preg_replace('/\D+/', '', (string) ($params[0] ?? ''));
        $bin = trim((string) getenv('DOKU_PARTNER_SERVICE_ID'));

        if ($va === '' || $bin === '' || ! str_starts_with($va, $bin)) {
            CLI::error('Pemakaian: php spark doku:status <nomor VA, mis. 9596260000000051052>');
            return;
        }

        $pid        = str_pad($bin, 8, ' ', STR_PAD_LEFT);
        $customerNo = substr($va, strlen($bin));

        try {
            [$code, $res] = (new DokuClient())->request('POST', '/orders/v1.0/transfer-va/status', [
                'partnerServiceId' => $pid,
                'customerNo'       => $customerNo,
                'virtualAccountNo' => $pid . $customerNo,
            ]);
        } catch (\Throwable $e) {
            CLI::error($e->getMessage());
            return;
        }

        CLI::write('HTTP ' . $code);
        CLI::write(json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}   