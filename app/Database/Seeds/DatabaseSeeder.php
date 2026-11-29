<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Central database seeder that runs all required seeders.
 *
 * - MahadInitialSeeder: creates base data, periods, quota tables, gedung & kamar.
 * - SimulationGelombangISeeder: inserts idempotent simulated registrations for Gelombang I.
 * - DemoGelombangDuaSeeder: (already present) creates demo registrations for Gelombang II.
 *
 * Running `php spark db:seed DatabaseSeeder` will execute all of them in order.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Base data (periods, quota, gedung, kamar, admin account)
        $this->call('MahadInitialSeeder');

        // Simulated Gelombang I registrations (idempotent)
        $this->call('SimulationGelombangISeeder');

        // Demo Gelombang II registrations (if not already present)
        $this->call('DemoGelombangDuaSeeder');
    }
}
?>
