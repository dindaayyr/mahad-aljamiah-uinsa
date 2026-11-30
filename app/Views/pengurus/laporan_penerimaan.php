<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Laporan Penerimaan</h1>
        <p class="muted">Rekapitulasi pendaftar terjamin, dana masuk per kategori, dan sisa tagihan untuk pelaporan resmi ke Rektor/Pusat Bisnis.</p>
    </div>
    <div class="action-cell">
        <a href="<?= base_url('/pengurus/laporan/export/excel?periode_id=' . (int) $periodeId) ?>" class="btn btn-outline">Export Excel (CSV)</a>
        <a href="<?= base_url('/pengurus/laporan/export/pdf?periode_id=' . (int) $periodeId) ?>" target="_blank" rel="noopener" class="btn btn-primary">Export PDF (Cetak)</a>
    </div>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/laporan') ?>" method="get" class="filter-bar">
        <select name="periode_id" class="select-compact" onchange="this.form.submit()">
            <option value="0" <?= (int) $periodeId === 0 ? 'selected' : '' ?>>Semua Gelombang</option>
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= (int) $periodeId === (int) $p['id_periode'] ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="muted-sm">Periode: <strong><?= esc((string) $judulPeriode) ?></strong> • Diperbarui: <?= esc((string) $waktuData) ?></span>
    </form>
</div>

<div class="grid-4 mb-20">
    <div class="card-metric">
        <small class="muted">TOTAL DANA MASUK</small>
        <div class="metric-big">Rp <?= number_format((float) $ringkasan['total_dana_masuk'], 0, ',', '.') ?></div>
        <p class="metric-sub">Pembayaran terverifikasi</p>
    </div>
    <div class="card-metric">
        <small class="muted">PENDAFTAR AKTIF MENGISI KUOTA</small>
        <div class="metric-big text-green"><?= (int) $ringkasan['total_terisi'] ?></div>
        <p class="metric-sub">Terdaftar, Slot Tentatif, Lunas, dan Mukim Resmi</p>
    </div>
    <div class="card-metric">
        <small class="muted">TOTAL LUNAS</small>
        <div class="metric-big"><?= (int) $ringkasan['total_lunas'] ?></div>
        <p class="metric-sub">Pembayaran penuh</p>
    </div>
    <div class="card-metric">
        <small class="muted">SISA TAGIHAN</small>
        <div class="metric-big text-warn">Rp <?= number_format((float) $ringkasan['sisa_tagihan'], 0, ',', '.') ?></div>
        <p class="metric-sub">Cicilan belum dilunasi</p>
    </div>
</div>

<div class="card-box mb-20">
    <div class="flex-between">
        <div>
            <strong>Ringkasan kuota gabungan (termasuk simulasi)</strong>
            <p class="metric-sub">
                Total <?= (int) $ringkasan['total_kuota'] ?> • Terisi <?= (int) $ringkasan['total_terisi'] ?> •
                Tersisa <?= (int) $ringkasan['total_sisa_kuota'] ?>
            </p>
        </div>
        <strong><?= (int) $ringkasan['persentase_kuota'] ?>%</strong>
    </div>
    <div class="progress-bar mt-12" role="progressbar" aria-label="Persentase kuota periode terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $ringkasan['persentase_kuota'] ?>">
        <div class="progress-fill" style="width:<?= (int) $ringkasan['persentase_kuota'] ?>%;"></div>
    </div>
</div>

<div class="grid-3 mb-20">
    <div class="card-box">
        <small class="muted">ALOKASI DANA DARI LUNAS</small>
        <div class="metric-big mt-4">Rp <?= number_format((float) $ringkasan['dana_lunas'], 0, ',', '.') ?></div>
        <p class="muted-sm"><?= (int) $ringkasan['total_lunas'] ?> pendaftar lunas terverifikasi</p>
    </div>
    <div class="card-box">
        <small class="muted">ALOKASI DANA DARI SLOT TENTATIF</small>
        <div class="metric-big mt-4">Rp <?= number_format((float) $ringkasan['dana_tentatif'], 0, ',', '.') ?></div>
        <p class="muted-sm"><?= (int) $ringkasan['total_tentatif'] ?> pendaftar termin cicilan DP</p>
    </div>
    <div class="card-box">
        <small class="muted">DANA DARI PENDAFTAR DIBATALKAN</small>
        <div class="metric-big mt-4">Rp <?= number_format((float) ($ringkasan['dana_lainnya'] ?? 0), 0, ',', '.') ?></div>
        <p class="muted-sm">Non-refundable (status batal / tidak mukim)</p>
    </div>
</div>

<div class="card-box">
    <h3>Rincian per Kategori Pendaftar</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Kuota gabungan (termasuk simulasi)</th>
                    <th>Lunas (per periode terpilih)</th>
                    <th>Slot Tentatif (per periode terpilih)</th>
                    <th>Total Terisi</th>
                    <th>Sisa</th>
                    <th>Persentase</th>
                    <th>Dana Masuk (per periode terpilih)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong><?= esc((string) $r['kategori_label']) ?></strong></td>
                        <td><?= (int) $r['jumlah_kuota'] ?></td>
                        <td><?= (int) $r['jumlah_lunas'] ?></td>
                        <td><?= (int) $r['jumlah_tentatif'] ?></td>
                        <td><strong><?= (int) $r['jumlah_terisi'] ?></strong></td>
                        <td><?= (int) $r['sisa_kuota'] ?></td>
                        <td>
                            <?= (int) $r['persentase'] ?>%
                            <div class="progress-bar" role="progressbar" aria-label="<?= esc('Kuota terpakai kategori ' . $r['kategori_label']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $r['persentase'] ?>" style="min-width:72px;margin-top:4px;">
                                <div class="progress-fill" style="width:<?= (int) $r['persentase'] ?>%;"></div>
                            </div>
                        </td>
                        <td><strong>Rp <?= number_format((float) $r['dana_masuk'], 0, ',', '.') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>