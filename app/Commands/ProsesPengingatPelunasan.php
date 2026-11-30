<?php

namespace App\Commands;

use App\Libraries\EmailNotifikasiService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ProsesPengingatPelunasan extends BaseCommand
{
    protected $group = 'Notifikasi';
    protected $name = 'notifikasi:proses-pengingat';
    protected $description = 'Kirim pengingat pelunasan H-7, H-3, dan H-1 yang jatuh tempo hari ini.';

    public function run(array $params)
    {
        $count = (new EmailNotifikasiService())->prosesPengingatPelunasan();
        CLI::write("Pengingat berhasil dikirim: {$count}", 'green');
    }
}
