<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddPaymentPlanAndExpiryStatus extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('pendaftaran') && ! $this->db->fieldExists('skema_pembayaran', 'pendaftaran')) {
            $this->forge->addColumn('pendaftaran', [
                'skema_pembayaran' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'total_tagihan',
                ],
            ]);
        }

        if ($this->db->tableExists('pembayaran') && $this->db->fieldExists('status_pembayaran', 'pembayaran')) {
            $statusField = null;
            foreach ($this->db->getFieldData('pembayaran') as $field) {
                if ($field->name === 'status_pembayaran') {
                    $statusField = $field;
                    break;
                }
            }

            if ($statusField !== null && stripos((string) $statusField->type, 'enum') !== false
                && stripos((string) $statusField->type, 'KEDALUWARSA') === false) {
                $table = $this->db->prefixTable('pembayaran');
                $this->db->query(
                    "ALTER TABLE `{$table}` MODIFY `status_pembayaran` "
                    . "ENUM('MENUNGGU','TERVERIFIKASI','GAGAL','KEDALUWARSA') "
                    . "NOT NULL DEFAULT 'TERVERIFIKASI'"
                );
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('pembayaran') && $this->db->fieldExists('status_pembayaran', 'pembayaran')) {
            $hasExpiredRows = $this->db->table('pembayaran')
                ->where('status_pembayaran', 'KEDALUWARSA')
                ->countAllResults() > 0;

            if ($hasExpiredRows) {
                throw new RuntimeException('Cannot remove KEDALUWARSA while payment history uses that status.');
            }

            $statusField = null;
            foreach ($this->db->getFieldData('pembayaran') as $field) {
                if ($field->name === 'status_pembayaran') {
                    $statusField = $field;
                    break;
                }
            }

            if ($statusField !== null && stripos((string) $statusField->type, 'enum') !== false
                && stripos((string) $statusField->type, 'KEDALUWARSA') !== false) {
                $table = $this->db->prefixTable('pembayaran');
                $this->db->query(
                    "ALTER TABLE `{$table}` MODIFY `status_pembayaran` "
                    . "ENUM('MENUNGGU','TERVERIFIKASI','GAGAL') "
                    . "NOT NULL DEFAULT 'TERVERIFIKASI'"
                );
            }
        }

        if ($this->db->tableExists('pendaftaran') && $this->db->fieldExists('skema_pembayaran', 'pendaftaran')) {
            $this->forge->dropColumn('pendaftaran', 'skema_pembayaran');
        }
    }
}
