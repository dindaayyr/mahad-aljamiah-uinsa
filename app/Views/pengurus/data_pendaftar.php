<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Data Pendaftar</h1>
        <p class="muted">Daftar seluruh calon mahasantri baru dan mahasantri lama beserta status pendaftaran dan pembayaran.</p>
    </div>
</div>

<div class="grid-3 mb-16">
    <div class="card-metric">
        <small class="muted">TOTAL PENDAFTAR</small>
        <div class="metric-big"><?= (int) $totalSemua ?></div>
    </div>
    <div class="card-metric">
        <small class="muted">MAHASANTRI BARU</small>
        <div class="metric-big"><?= (int) $totalBaru ?></div>
    </div>
    <div class="card-metric">
        <small class="muted">MAHASANTRI LAMA</small>
        <div class="metric-big"><?= (int) $totalLama ?></div>
    </div>
</div>

<div class="card-box">
    <form action="<?= base_url('/pengurus/pendaftar') ?>" method="get" class="filter-bar mb-16">
        <input type="text" name="q" value="<?= esc((string) $filters['q']) ?>" placeholder="Cari nama, no. registrasi, atau NIM..." class="input-search">

        <select name="jalur" class="select-compact">
            <option value="SEMUA" <?= $filters['jalur'] === '' ? 'selected' : '' ?>>Semua Jalur</option>
            <option value="BARU" <?= $filters['jalur'] === 'BARU' ? 'selected' : '' ?>>Mahasantri Baru</option>
            <option value="LAMA" <?= $filters['jalur'] === 'LAMA' ? 'selected' : '' ?>>Mahasantri Lama</option>
        </select>

        <select name="status" class="select-compact">
            <option value="SEMUA" <?= $filters['status'] === '' || $filters['status'] === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
            <option value="TERDAFTAR" <?= $filters['status'] === 'TERDAFTAR' ? 'selected' : '' ?>>Terdaftar</option>
            <option value="SLOT_TENTATIF" <?= $filters['status'] === 'SLOT_TENTATIF' ? 'selected' : '' ?>>Slot Tentatif</option>
            <option value="LUNAS" <?= $filters['status'] === 'LUNAS' ? 'selected' : '' ?>>Lunas</option>
            <option value="MUKIM_RESMI" <?= $filters['status'] === 'MUKIM_RESMI' ? 'selected' : '' ?>>Mukim Resmi</option>
            <option value="TIDAK_MUKIM" <?= $filters['status'] === 'TIDAK_MUKIM' ? 'selected' : '' ?>>Tidak Mukim</option>
            <option value="DIBATALKAN" <?= $filters['status'] === 'DIBATALKAN' ? 'selected' : '' ?>>Dibatalkan</option>
        </select>

        <select name="jenis_asrama" class="select-compact">
            <option value="" <?= $filters['jenis_asrama'] === '' ? 'selected' : '' ?>>Putra & Putri</option>
            <option value="PUTRA" <?= $filters['jenis_asrama'] === 'PUTRA' ? 'selected' : '' ?>>Putra</option>
            <option value="PUTRI" <?= $filters['jenis_asrama'] === 'PUTRI' ? 'selected' : '' ?>>Putri</option>
        </select>

        <select name="periode_id" class="select-compact">
            <option value="0">Semua Gelombang</option>
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= (int) $filters['periode_id'] === (int) $p['id_periode'] ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label style="font-size:12.5px;display:inline-flex;align-items:center;gap:6px;">
            <input type="checkbox" name="tampil_batal24" value="1" <?= ! empty($filters['tampil_batal24']) ? 'checked' : '' ?>>
            Tampilkan batal 24 jam
        </label>
        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        <a href="<?= base_url('/pengurus/pendaftar') ?>" class="btn btn-outline btn-sm">Reset</a>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Registrasi</th>
                    <th>Nama Pendaftar</th>
                    <th>Jalur</th>
                    <th>Fakultas / Prodi</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                    <th>Gelombang</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendaftarList)): ?>
                    <tr><td colspan="8" class="text-center muted">Tidak ada data pendaftar yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendaftarList as $row): ?>
                        <?php
                        $terbayar = (float) ($row['total_terbayar'] ?? 0);
                        $tagihan = (float) ($row['total_tagihan'] ?? 0);
                        $lunas = $terbayar >= $tagihan && $tagihan > 0;
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc((string) $row['nomor_registrasi']) ?></strong><br>
                                <small class="muted"><?= esc((string) ($row['nim'] ?: '-')) ?></small>
                            </td>
                            <td>
                                <strong><?= esc((string) $row['nama_lengkap']) ?></strong><br>
                                <small class="muted"><?= esc((string) $row['jenis_asrama']) ?> • Smt <?= (int) $row['semester'] ?></small>
                            </td>
                            <td><span class="badge-gray"><?= esc($row['kategori_pendaftar'] === 'LAMA' ? 'Lama' : 'Baru') ?></span></td>
                            <td>
                                <?= esc((string) $row['program_studi']) ?><br>
                                <small class="muted"><?= esc((string) $row['fakultas']) ?></small>
                            </td>
                            <td><span class="badge-status st-info"><?= esc(str_replace('_', ' ', (string) $row['status_pendaftaran'])) ?></span></td>
                            <td>
                                <strong>Rp <?= number_format($terbayar, 0, ',', '.') ?></strong><br>
                                <small class="<?= $lunas ? 'text-green' : 'muted' ?>"><?= $lunas ? 'Lunas' : 'Cicilan / Belum' ?></small>
                            </td>
                            <td><?= esc((string) $row['nama_periode']) ?></td>
                            <td>
                                <a href="<?= base_url('/pengurus/pendaftar/' . (int) $row['id_pendaftaran']) ?>" class="btn btn-sm btn-outline">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pager): ?>
        <div class="mt-16">
            <?= $pager->links('pendaftar') ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>