<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDokuPaymentDetails extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('pendaftaran') && ! $this->db->fieldExists('waktu_slot_tentatif', 'pendaftaran')) {
            $this->forge->addColumn('pendaftaran', [
                'waktu_slot_tentatif' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }

        if ($this->db->tableExists('pembayaran')) {
            $legacyColumns = [
                'id_callback' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'alasan_penolakan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'waktu_verifikasi' => ['type' => 'DATETIME', 'null' => true],
            ];
            foreach ($legacyColumns as $name => $definition) {
                if (! $this->db->fieldExists($name, 'pembayaran')) {
                    $this->forge->addColumn('pembayaran', [$name => $definition]);
                }
            }
        }

        if ($this->db->tableExists('virtual_account') && $this->db->fieldExists('nomor_va', 'virtual_account')) {
            $this->forge->modifyColumn('virtual_account', [
                'nomor_va' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            ]);
        }
        if ($this->db->tableExists('log_callback_gateway') && $this->db->fieldExists('nomor_va', 'log_callback_gateway')) {
            $this->forge->modifyColumn('log_callback_gateway', [
                'nomor_va' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => false],
            ]);
        }

        if ($this->db->tableExists('pembayaran')) {
            $columns = [
                'doku_external_id' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
                'doku_reference_no' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'doku_virtual_account_no' => ['type' => 'VARCHAR', 'constraint' => 28, 'null' => true],
                'doku_customer_no' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'doku_virtual_account_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'expired_at' => ['type' => 'DATETIME', 'null' => true],
                'payment_instruction_url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'gateway_response' => ['type' => 'LONGTEXT', 'null' => true],
            ];
            foreach ($columns as $name => $definition) {
                if (! $this->db->fieldExists($name, 'pembayaran')) {
                    $this->forge->addColumn('pembayaran', [$name => $definition]);
                }
            }
        }

        if ($this->db->tableExists('log_callback_gateway')
            && ! $this->db->fieldExists('provider_event_id', 'log_callback_gateway')) {
            $this->forge->addColumn('log_callback_gateway', [
                'provider_event_id' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            ]);
            $table = $this->db->prefixTable('log_callback_gateway');
            $this->db->query("ALTER TABLE `{$table}` ADD UNIQUE KEY `uq_callback_provider_event` (`provider_event_id`)");
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('log_callback_gateway') && $this->db->fieldExists('provider_event_id', 'log_callback_gateway')) {
            $table = $this->db->prefixTable('log_callback_gateway');
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `uq_callback_provider_event`");
            $this->forge->dropColumn('log_callback_gateway', 'provider_event_id');
        }

        if ($this->db->tableExists('pembayaran')) {
            foreach (['doku_external_id', 'doku_reference_no', 'doku_virtual_account_no', 'doku_customer_no', 'doku_virtual_account_name', 'expired_at', 'payment_instruction_url', 'gateway_response'] as $column) {
                if ($this->db->fieldExists($column, 'pembayaran')) {
                    $this->forge->dropColumn('pembayaran', $column);
                }
            }
        }
    }
}
