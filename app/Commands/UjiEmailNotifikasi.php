<?php

namespace App\Commands;

use App\Libraries\EmailNotifikasiService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class UjiEmailNotifikasi extends BaseCommand
{
    protected $group = 'Notifikasi';
    protected $name = 'email:test';
    protected $description = 'Kirim email uji menggunakan data pendaftar dan transaksi yang benar-benar tersimpan.';
    protected $usage = 'email:test <email-anda> <id-pendaftaran> <skenario>';
    protected $arguments = [
        'email-anda' => 'Alamat email Anda untuk menerima email uji.',
        'id-pendaftaran' => 'ID pendaftaran yang sudah ada di database.',
        'skenario' => 'pendaftaran, pembayaran-dp, pembayaran-cicilan, pelunasan, pengingat-7, pengingat-3, pengingat-1, atau pembatalan.',
    ];

    public function run(array $params)
    {
        if (count($params) !== 3 || ! ctype_digit((string) $params[1])) {
            CLI::error('Gunakan: ' . $this->usage);
            return;
        }

        try {
            $sent = (new EmailNotifikasiService())->kirimUjiCoba(
                (string) $params[0],
                (int) $params[1],
                (string) $params[2]
            );
            if ($sent) {
                CLI::write('Email uji berhasil dikirim dan riwayatnya dicatat.', 'green');
            } else {
                CLI::error('Email uji tidak terkirim. Periksa riwayat notifikasi dan konfigurasi SMTP.');
            }
        } catch (\Throwable $exception) {
            CLI::error($exception->getMessage());
        }
    }
}
