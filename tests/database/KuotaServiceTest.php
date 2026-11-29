<?php

use App\Libraries\KuotaService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

/**
 * @internal
 */
#[RequiresPhpExtension('sqlite3')]
final class KuotaServiceTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate = false;
    protected $refresh = false;
    protected $seed = '';
    private string $originalPrefix = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalPrefix = $this->db->getPrefix();
        $prefix = 'quota_test_';
        $this->db->setPrefix($prefix);
        foreach (['pendaftaran', 'kuota', 'periode_pendaftaran'] as $table) {
            $this->db->query('DROP TABLE IF EXISTS ' . $prefix . $table);
        }

        $this->db->query(
            'CREATE TABLE ' . $prefix . 'periode_pendaftaran (
                id_periode INTEGER PRIMARY KEY,
                tahun_ajaran VARCHAR(20) NOT NULL,
                gelombang_ke INTEGER NOT NULL,
                status_periode VARCHAR(20) NOT NULL,
                tgl_buka DATE NOT NULL,
                tgl_tutup DATE NOT NULL
            )'
        );
        $this->db->query(
            'CREATE TABLE ' . $prefix . 'kuota (
                id_kuota INTEGER PRIMARY KEY AUTOINCREMENT,
                id_periode INTEGER NOT NULL,
                kategori_pendaftar VARCHAR(20) NOT NULL,
                jenis_asrama VARCHAR(10) NOT NULL,
                jumlah_kuota INTEGER NOT NULL
            )'
        );
        $this->db->query(
            'CREATE TABLE ' . $prefix . 'pendaftaran (
                id_pendaftaran INTEGER PRIMARY KEY AUTOINCREMENT,
                id_periode INTEGER NOT NULL,
                kategori_pendaftar VARCHAR(20) NOT NULL,
                jenis_asrama VARCHAR(10) NOT NULL,
                status_pendaftaran VARCHAR(25) NOT NULL,
                is_simulasi INTEGER NOT NULL DEFAULT 0
            )'
        );
    }

    protected function tearDown(): void
    {
        foreach (['pendaftaran', 'kuota', 'periode_pendaftaran'] as $table) {
            $this->db->query('DROP TABLE IF EXISTS quota_test_' . $table);
        }
        $this->db->setPrefix($this->originalPrefix);
        parent::tearDown();
    }

    public function testCountsOnlyActiveRegistrationsAndCancellationReleasesOneSlot(): void
    {
        $this->buatPeriodeDenganKuota(1, 100);
        $this->buatPeriodeDenganKuota(2, 100);

        $idA = $this->buatPendaftaran(1, 'TERDAFTAR');
        $this->buatPendaftaran(1, 'TERDAFTAR');
        $this->buatPendaftaran(1, 'DIBATALKAN');
        $this->buatPendaftaran(1, 'TERDAFTAR', true);
        $this->buatPendaftaran(2, 'TERDAFTAR');

        $service = new KuotaService();
        $ringkasan = $service->getRingkasanKuota(1)['BARU_PUTRA'];
        $this->assertSame(3, $ringkasan['terpakai']);
        $this->assertSame(97, $ringkasan['sisa']);
        $this->assertSame(3, $ringkasan['persentase_terisi']);

        $this->db->table('pendaftaran')
            ->where('id_pendaftaran', $idA)
            ->update(['status_pendaftaran' => 'DIBATALKAN']);
        $this->assertSame(2, $service->hitungTerpakai(1, 'BARU', 'PUTRA'));

        $this->db->table('pendaftaran')
            ->where('id_pendaftaran', $idA)
            ->update(['status_pendaftaran' => 'DIBATALKAN']);
        $this->assertSame(2, $service->hitungTerpakai(1, 'BARU', 'PUTRA'));
        $this->assertSame(1, $service->hitungTerpakai(2, 'BARU', 'PUTRA'));
    }

    public function testCombinedQuotaCountsBothWavesAndSimulationsButOnlyQuotaStatuses(): void
    {
        $this->buatPeriodeDenganKuota(1, 150);
        $this->buatPeriodeDenganKuota(2, 150);
        $service = new KuotaService();

        $this->buatPendaftaranBerjumlah(1, 35, 'TERDAFTAR', true, 'BARU', 'PUTRA');
        $this->buatPendaftaranBerjumlah(1, 1, 'MUKIM_RESMI', false, 'BARU', 'PUTRA');
        $this->buatPendaftaranBerjumlah(2, 2, 'TERDAFTAR', true, 'BARU', 'PUTRA');
        $this->buatPendaftaranBerjumlah(1, 42, 'TERDAFTAR', true, 'BARU', 'PUTRI');
        $this->buatPendaftaranBerjumlah(2, 1, 'TERDAFTAR', true, 'BARU', 'PUTRI');
        $this->buatPendaftaranBerjumlah(1, 1, 'TERDAFTAR', false, 'LAMA', 'PUTRA');
        $this->buatPendaftaranBerjumlah(1, 8, 'TERDAFTAR', true, 'LAMA', 'PUTRA');
        $this->buatPendaftaranBerjumlah(1, 6, 'TERDAFTAR', true, 'LAMA', 'PUTRI');
        $this->buatPendaftaranBerjumlah(2, 1, 'DIBATALKAN', false, 'BARU', 'PUTRA');
        $this->buatPendaftaranBerjumlah(2, 1, 'SLOT_TENTATIF', false, 'BARU', 'PUTRA');

        $this->assertSame(38, $service->hitungTerpakaiGabungan('2026/2027', 'BARU', 'PUTRA'));
        $this->assertSame(43, $service->hitungTerpakaiGabungan('2026/2027', 'BARU', 'PUTRI'));
        $this->assertSame(9, $service->hitungTerpakaiGabungan('2026/2027', 'LAMA', 'PUTRA'));
        $this->assertSame(6, $service->hitungTerpakaiGabungan('2026/2027', 'LAMA', 'PUTRI'));
        $this->assertSame(38, $service->hitungTerpakaiSdGelombang(2, 'BARU', 'PUTRA'));
    }

    public function testFinalSlotLockRejectsTheNextTransactionWhenCapacityIsConsumed(): void
    {
        $this->buatPeriodeDenganKuota(1, 1);
        $service = new KuotaService();

        $this->db->transBegin();
        $this->assertTrue($service->kunciSlotTersedia(1, 'BARU', 'PUTRA'));
        $this->buatPendaftaran(1, 'TERDAFTAR');
        $this->db->transCommit();

        $this->db->transBegin();
        $this->assertFalse($service->kunciSlotTersedia(1, 'BARU', 'PUTRA'));
        $this->db->transRollback();
    }

    private function buatPeriodeDenganKuota(int $idPeriode, int $jumlahKuota): void
    {
        $this->db->table('periode_pendaftaran')->insert([
            'id_periode'    => $idPeriode,
            'tahun_ajaran'  => '2026/2027',
            'gelombang_ke'  => $idPeriode,
            'status_periode' => 'DIBUKA',
            'tgl_buka'      => date('Y-m-d', strtotime('-1 day')),
            'tgl_tutup'     => date('Y-m-d', strtotime('+1 day')),
        ]);
        $this->db->table('kuota')->insert([
            'id_periode'         => $idPeriode,
            'kategori_pendaftar' => 'BARU',
            'jenis_asrama'       => 'PUTRA',
            'jumlah_kuota'       => $jumlahKuota,
        ]);
    }

    private function buatPendaftaran(int $idPeriode, string $status, bool $simulasi = false): int
    {
        return $this->buatPendaftaranBerjumlah(
            $idPeriode,
            1,
            $status,
            $simulasi,
            'BARU',
            'PUTRA'
        );
    }

    private function buatPendaftaranBerjumlah(
        int $idPeriode,
        int $jumlah,
        string $status,
        bool $simulasi,
        string $kategori,
        string $jenisAsrama
    ): int {
        $idTerakhir = 0;
        for ($i = 0; $i < $jumlah; $i++) {
            $this->db->table('pendaftaran')->insert([
                'id_periode'         => $idPeriode,
                'kategori_pendaftar' => $kategori,
                'jenis_asrama'       => $jenisAsrama,
                'status_pendaftaran' => $status,
                'is_simulasi'        => $simulasi ? 1 : 0,
            ]);
            $idTerakhir = (int) $this->db->insertID();
        }

        return $idTerakhir;
    }
}
