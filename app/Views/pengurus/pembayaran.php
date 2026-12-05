<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Monitoring Pembayaran</h1>
        <p class="muted">Pemantauan transaksi Virtual Account BCA otomatis, pelunasan cicilan, dan kuota asrama Putra/Putri.</p>
    </div>
    <?php
    // Susun URL dasar dengan filter periode aktif agar tab-link tetap membawa filter
    $periodeQs = $idPeriode !== null ? '&periode=' . (int) $idPeriode : '';
    ?>
</div>

<!-- Filter Periode -->
<div class="card-box filter-periode-box mb-16">
    <form method="get" action="<?= base_url('/pengurus/pembayaran') ?>" class="filter-periode-form">
        <label for="filterPeriode" class="filter-periode-label">Periode:</label>
        <select id="filterPeriode" name="periode" class="select-compact" onchange="this.form.submit()">
            <option value="">Semua gelombang</option>
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>"
                    <?= ($idPeriode !== null && (int) $p['id_periode'] === $idPeriode) ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <span class="badge badge-neutral filter-periode-badge">Cakupan: <?= esc((string) $labelCakupan) ?></span>
    </form>
</div>

<!-- 4 Kartu KPI Pembayaran -->
<div class="grid-4 mb-16">
    <div class="card-metric">
        <small class="muted">DANA MASUK TERVERIFIKASI</small>
        <div class="metric-big">Rp <?= number_format((float) $danaMasuk, 0, ',', '.') ?></div>
        <p class="metric-sub"><?= esc((string) $labelCakupan) ?> • via VA BCA</p>
    </div>
    <div class="card-metric">
        <small class="muted">PENDAFTAR LUNAS / MUKIM</small>
        <div class="metric-big text-green"><?= (int) $jumlahLunas ?></div>
        <p class="metric-sub"><?= esc((string) $labelCakupan) ?></p>
    </div>
    <div class="card-metric">
        <small class="muted">BELUM LUNAS / CICILAN</small>
        <div class="metric-big text-warn"><?= (int) $jumlahBelumLunas ?></div>
        <p class="metric-sub"><?= (int) $jumlahTentatif ?> Tentatif • <?= (int) $jumlahTerdaftar ?> Terdaftar</p>
    </div>
    <div class="card-metric">
        <small class="muted">SISA KUOTA BARU (PUTRA / PUTRI)</small>
        <?php if ($idPeriode !== null && $idPeriode > 0): ?>
            <div class="metric-big"><?= (int) $sisaBaruPutra ?> / <?= (int) $sisaBaruPutri ?></div>
            <p class="metric-sub">Putra / Putri tersedia</p>
        <?php else: ?>
            <div class="metric-sub text-warn" style="font-weight:600;margin:10px 0 6px;">Pilih satu periode untuk melihat sisa kuota</div>
            <p class="metric-sub">Cakupan saat ini: Semua gelombang</p>
        <?php endif; ?>
    </div>
</div>

<div class="card-box">
    <div class="tabs-bar mb-16">
        <a href="<?= base_url('/pengurus/pembayaran?tab=belum-lunas' . $periodeQs) ?>" class="tab-link <?= $tab === 'belum-lunas' ? 'active' : '' ?>">Belum Lunas (<?= (int) $jumlahBelumLunas ?>)</a>
        <a href="<?= base_url('/pengurus/pembayaran?tab=riwayat-lunas' . $periodeQs) ?>" class="tab-link <?= $tab === 'riwayat-lunas' ? 'active' : '' ?>">Riwayat Lunas (<?= (int) $jumlahLunas ?>)</a>
        <a href="<?= base_url('/pengurus/pembayaran?tab=semua' . $periodeQs) ?>" class="tab-link <?= $tab === 'semua' ? 'active' : '' ?>">Semua Transaksi</a>
    </div>

    <form action="<?= base_url('/pengurus/pembayaran') ?>" method="get" class="filter-bar mb-16">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <?php if ($idPeriode !== null): ?>
            <input type="hidden" name="periode" value="<?= (int) $idPeriode ?>">
        <?php endif; ?>
        <input type="text" name="q" value="<?= esc((string) $filters['q']) ?>" placeholder="Cari referensi, nama, no. reg, atau VA..." class="input-search">

        <select name="jenis_bayar" class="select-compact">
            <option value="SEMUA">Semua Jenis</option>
            <option value="DP_TENTATIF" <?= $filters['jenis_bayar'] === 'DP_TENTATIF' ? 'selected' : '' ?>>DP Tentatif</option>
            <option value="PELUNASAN" <?= $filters['jenis_bayar'] === 'PELUNASAN' ? 'selected' : '' ?>>Pelunasan</option>
            <option value="LUNAS_PENUH" <?= $filters['jenis_bayar'] === 'LUNAS_PENUH' ? 'selected' : '' ?>>Lunas Penuh</option>
        </select>

        <select name="jenis_asrama" class="select-compact">
            <option value="">Putra & Putri</option>
            <option value="PUTRA" <?= $filters['jenis_asrama'] === 'PUTRA' ? 'selected' : '' ?>>Putra</option>
            <option value="PUTRI" <?= $filters['jenis_asrama'] === 'PUTRI' ? 'selected' : '' ?>>Putri</option>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>No. Referensi</th>
                    <th>Pendaftar</th>
                    <th>Payment Code</th>
                    <th>Order / Referensi Gateway</th>
                    <th>Jenis</th>
                    <th>Nominal</th>
                    <th>Status Bayar</th>
                    <th>Status Daftar</th>
                    <th>Rekonsiliasi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transaksiList)): ?>
                    <tr><td colspan="10" class="text-center muted">Belum ada data transaksi pembayaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($transaksiList as $t): ?>
                        <tr>
                            <td><?= esc((string) $t['waktu_bayar']) ?></td>
                            <td><code><?= esc((string) $t['referensi_transaksi']) ?></code></td>
                            <td>
                                <strong><?= esc((string) $t['nama_lengkap']) ?></strong><br>
                                <small class="muted"><?= esc((string) $t['nomor_registrasi']) ?> • <?= esc((string) $t['jenis_asrama']) ?></small>
                            </td>
                            <td><code><?= esc((string) ($t['gateway_payment_code'] ?? '-')) ?></code></td>
                            <td>
                                <code><?= esc((string) $t['referensi_transaksi']) ?></code><br>
                                <small><?= esc((string) ($t['gateway_provider'] ?? 'Riwayat lama')) ?>: <?= esc((string) ($t['gateway_provider_reference'] ?? '-')) ?> • Status: <?= esc((string) ($t['gateway_status'] ?? '-')) ?></small>
                                <?php if (! empty($t['gateway_response'])): ?>
                                    <details><summary>Respons gateway</summary><pre><?= esc((string) $t['gateway_response']) ?></pre></details>
                                <?php endif; ?>
                            </td>
                            <td><?= esc(str_replace('_', ' ', (string) $t['jenis_pembayaran'])) ?></td>
                            <td><strong>Rp <?= number_format((float) $t['nominal'], 0, ',', '.') ?></strong></td>
                            <td><span class="badge-status <?= $t['status_pembayaran'] === 'TERVERIFIKASI' ? 'st-success' : (in_array($t['status_pembayaran'], ['KEDALUWARSA', 'MENUNGGU'], true) ? 'st-info' : 'st-danger') ?>"><?= esc((string) $t['status_pembayaran']) ?></span></td>
                            <td><span class="badge-status st-info"><?= esc(str_replace('_', ' ', (string) $t['status_pendaftaran'])) ?></span></td>
                            <td><span class="muted-sm">-</span></td>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-box mt-20">
    <h3>Audit Callback Midtrans</h3>
    <p class="muted-sm">Payload audit hanya menyimpan data transaksi yang diperlukan; signature dan data kartu/kredensial tidak disimpan.</p>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>Waktu diterima</th><th>Event key</th><th>Order</th><th>Channel</th><th>Nominal</th><th>Signature</th><th>Proses</th><th>Detail</th></tr>
            </thead>
            <tbody>
                <?php if (empty($callbackLogs)): ?>
                    <tr><td colspan="8" class="text-center muted">Belum ada callback gateway tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($callbackLogs as $log): ?>
                        <?php $callbackPayload = json_decode((string) ($log['payload'] ?? '{}'), true) ?: []; ?>
                        <tr>
                            <td><?= esc((string) $log['waktu_terima']) ?></td>
                            <td><code><?= esc((string) ($log['provider_event_id'] ?? '-')) ?></code></td>
                            <td><code><?= esc((string) $log['referensi_transaksi']) ?></code></td>
                            <td><?= esc((string) ($callbackPayload['payment']['channel'] ?? '-')) ?></td>
                            <td>Rp <?= number_format((float) $log['nominal'], 0, ',', '.') ?></td>
                            <td><?= (int) $log['signature_valid'] === 1 ? 'Valid' : 'Ditolak' ?></td>
                            <td><?= esc((string) $log['status_proses']) ?></td>
                            <td><details><summary>Lihat</summary><p><?= esc((string) ($log['keterangan'] ?? '-')) ?></p><pre><?= esc((string) ($log['payload'] ?? '{}')) ?></pre></details></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>