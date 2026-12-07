<?php

namespace App\Commands;

use App\Libraries\DokuClient;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DokuTes extends BaseCommand
{
    protected $group       = 'Doku';
    protected $name        = 'doku:tes';
    protected $description = 'Tes sementara: buat VA percobaan lewat DokuClient.';

    public function run(array $params)
    {
        $client = new DokuClient();
        if (! $client->isConfigured()) {
            CLI::error('DOKU belum dikonfigurasi di .env');
            return;
        }

        $pid = str_pad(trim((string) getenv('DOKU_PARTNER_SERVICE_ID')), 8, ' ', STR_PAD_LEFT);
        [$code, $res] = $client->request('POST', '/virtual-accounts/bi-snap-va/v1.1/transfer-va/create-va', [
            'partnerServiceId'      => $pid,
            'customerNo'            => '0',
            'virtualAccountNo'      => $pid . '0',
            'virtualAccountName'    => 'Tes Client',
            'virtualAccountEmail'   => 'tes@example.com',
            'virtualAccountPhone'   => '6281234567890',
            'trxId'                 => 'TESTC' . date('ymdHis'),
            'totalAmount'           => ['value' => '10000.00', 'currency' => 'IDR'],
            'virtualAccountTrxType' => 'C',
            'expiredDate'           => date('c', time() + 3600),
            'additionalInfo'        => ['channel' => 'VIRTUAL_ACCOUNT_BTN'],
        ]);

        CLI::write('HTTP ' . $code);
        CLI::write(json_encode($res, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}