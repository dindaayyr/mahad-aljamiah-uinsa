<?php

use App\Models\PeriodePendaftaranModel;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PeriodePendaftaranModelTest extends CIUnitTestCase
{
    public function testStatusUsesDatesAndAdministrativeState(): void
    {
        $periode = [
            'tgl_buka' => '2026-11-26',
            'tgl_tutup' => '2026-12-31',
            'status_periode' => 'DIBUKA',
        ];
        $timezone = new \DateTimeZone('Asia/Jakarta');

        $this->assertSame(
            'SEGERA_DIBUKA',
            PeriodePendaftaranModel::getStatusTampilan(
                $periode,
                new \DateTimeImmutable('2026-11-25 23:59:59', $timezone)
            )
        );
        $this->assertSame(
            'DIBUKA',
            PeriodePendaftaranModel::getStatusTampilan(
                $periode,
                new \DateTimeImmutable('2026-11-26 00:00:00', $timezone)
            )
        );
        $this->assertSame(
            'DIBUKA',
            PeriodePendaftaranModel::getStatusTampilan(
                $periode,
                new \DateTimeImmutable('2026-11-29 12:00:00', $timezone)
            )
        );
        $this->assertSame(
            'DITUTUP',
            PeriodePendaftaranModel::getStatusTampilan(
                $periode,
                new \DateTimeImmutable('2027-01-01 00:00:00', $timezone)
            )
        );
    }

    public function testClosedAdministrativeStatusOverridesOpenDates(): void
    {
        $this->assertSame(
            'DITUTUP',
            PeriodePendaftaranModel::getStatusTampilan(
                [
                    'tgl_buka' => '2026-11-26',
                    'tgl_tutup' => '2026-12-31',
                    'status_periode' => 'DITUTUP',
                ],
                new \DateTimeImmutable('2026-11-29', new \DateTimeZone('Asia/Jakarta'))
            )
        );
    }
}
