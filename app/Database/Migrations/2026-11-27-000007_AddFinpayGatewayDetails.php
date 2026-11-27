<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFinpayGatewayDetails extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('pembayaran')) {
            $columns = [
                'gateway_provider' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true],
                'gateway_provider_reference' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'gateway_payment_code' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'gateway_redirect_url' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'gateway_payment_method' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'gateway_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            ];
            foreach ($columns as $name => $definition) {
                if (! $this->db->fieldExists($name, 'pembayaran')) {
                    $this->forge->addColumn('pembayaran', [$name => $definition]);
                }
            }

            if ($this->db->fieldExists('doku_external_id', 'pembayaran')) {
                $this->db->query(
                    'UPDATE ' . $this->db->prefixTable('pembayaran')
                    . " SET gateway_provider = 'DOKU' WHERE gateway_provider IS NULL "
                    . "AND (doku_external_id IS NOT NULL OR doku_reference_no IS NOT NULL "
                    . "OR doku_virtual_account_no IS NOT NULL OR kanal_pembayaran LIKE '%DOKU%')"
                );
            }
        }

        if ($this->db->tableExists('log_callback_gateway')
            && $this->db->fieldExists('provider_event_id', 'log_callback_gateway')) {
            $this->forge->modifyColumn('log_callback_gateway', [
                'provider_event_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            ]);
        }
    }

    public function down(): void
    {
        // Keep provider transaction metadata so rolling back code cannot erase payment history.
    }
}
