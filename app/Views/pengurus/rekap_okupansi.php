<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Rekap Okupansi Asrama</h1>
        <p class="muted">Ringkasan hunian per gedung, ketersediaan kamar, dan perbandingan kapasitas Putra & Putri.</p>
    </div>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/okupansi') ?>" method="get" class="filter-bar">
        <select name="periode_id" class="select-compact" onchange="this.form.submit()">
            <option value="0">Semua Periode</option>
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= (int) $selectedPeriodeId === (int) $p['id_periode'] ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="jenis_asrama" class="select-compact" onchange="this.form.submit()">
            <option value="SEMUA" <?= $asramaFilter === 'SEMUA' ? 'selected' : '' ?>>Putra & Putri</option>
            <option value="PUTRA" <?= $asramaFilter === 'PUTRA' ? 'selected' : '' ?>>Putra</option>
            <option value="PUTRI" <?= $asramaFilter === 'PUTRI' ? 'selected' : '' ?>>Putri</option>
        </select>

        <span class="badge badge-neutral">Cakupan: <?= esc((string) ($labelPeriode ?? 'Semua Periode')) ?></span>
    </form>
</div>

<div class="grid-4 mb-20">
    <div class="card-metric">
        <small class="muted">TOTAL KAPASITAS</small>
        <div class="metric-big"><?= (int) $totalKapasitas ?></div>
        <p class="metric-sub">Kapasitas kamar terdaftar</p>
    </div>
    <div class="card-metric">
        <small class="muted">TERISI MUKIM RESMI</small>
        <div class="metric-big text-green"><?= (int) $totalTerisi ?></div>
        <p class="metric-sub">Penghuni aktif ditempatkan</p>
    </div>
    <div class="card-metric">
        <small class="muted">SISA KAPASITAS</small>
        <div class="metric-big"><?= (int) $totalSisa ?></div>
        <p class="metric-sub">Slot masih tersedia</p>
    </div>
    <div class="card-metric">
        <small class="muted">TINGKAT OKUPANSI</small>
        <div class="metric-big"><?= esc((string) $tingkatOkupansi) ?>%</div>
        <p class="metric-sub">Rasio terisi terhadap kapasitas</p>
    </div>
</div>

<div class="grid-2 mb-20">
    <div class="card-box">
        <h3>Perbandingan Okupansi Putra vs Putri</h3>
        <div class="mb-12">
            <div class="flex-between mb-4"><span>Asrama Putra</span><strong><?= (int) $terisiPutra ?> / <?= (int) $kapPutra ?> (<?= esc((string) $persenPutra) ?>%)</strong></div>
            <div class="progress-bar"><div class="progress-fill bg-green" style="width: <?= min(100, (float) $persenPutra) ?>%;"></div></div>
        </div>
        <div>
            <div class="flex-between mb-4"><span>Asrama Putri</span><strong><?= (int) $terisiPutri ?> / <?= (int) $kapPutri ?> (<?= esc((string) $persenPutri) ?>%)</strong></div>
            <div class="progress-bar"><div class="progress-fill bg-green" style="width: <?= min(100, (float) $persenPutri) ?>%;"></div></div>
        </div>
    </div>

    <div class="card-box">
        <h3>Gedung dengan Sisa Terbesar</h3>
        <?php if ($gedungSisaTerbesar): ?>
            <div class="metric-big text-green"><?= esc((string) $gedungSisaTerbesar['nama_gedung']) ?></div>
            <p class="muted-sm mt-8">
                Sisa kapasitas: <strong><?= (int) $gedungSisaTerbesar['sisa'] ?> slot</strong> dari <?= (int) $gedungSisaTerbesar['kapasitas'] ?> kapasitas
                (<?= esc((string) $gedungSisaTerbesar['jenis_asrama']) ?>).
            </p>
        <?php else: ?>
            <p class="muted-sm">Belum ada data gedung.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card-box">
    <h3>Rincian Hunian per Gedung</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Gedung</th>
                    <th>Kategori</th>
                    <th>Kapasitas</th>
                    <th>Terisi</th>
                    <th>Sisa</th>
                    <th>Okupansi</th>
                    <th>Kamar Penuh / Kosong</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rincianGedung as $rg): ?>
                    <tr>
                        <td><strong><?= esc((string) $rg['nama_gedung']) ?></strong></td>
                        <td><span class="badge-gray"><?= esc((string) $rg['jenis_asrama']) ?></span></td>
                        <td>
                            <strong><?= (int) $rg['kapasitas'] ?></strong>
                            <br><small class="muted">Batas gedung: <?= (int) ($rg['batas_gedung'] ?? 0) ?></small>
                        </td>
                        <td><strong><?= (int) $rg['terisi'] ?></strong></td>
                        <td><?= (int) $rg['sisa'] ?></td>
                        <td><?= esc((string) $rg['persen']) ?>%</td>
                        <td><?= (int) $rg['kamar_penuh'] ?> Penuh • <?= (int) $rg['kamar_kosong'] ?> Kosong</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>