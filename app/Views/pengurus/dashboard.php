<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<?php
$qList = is_array($kuota ?? null) ? $kuota : [];
$capGedung = is_array($kapasitasGedung ?? null) ? $kapasitasGedung : ['PUTRA' => 0, 'PUTRI' => 0];
$rekap = is_array($rekapStatus ?? null) ? $rekapStatus : [];
$pendaftar = is_array($pendaftarList ?? null) ? $pendaftarList : [];
$logs = is_array($auditLogs ?? null) ? $auditLogs : [];
$f = is_array($filters ?? null) ? $filters : [];

$totalKuotaSlot = 0;
$totalTerpakaiSlot = 0;
foreach ($qList as $item) {
    $totalKuotaSlot += (int) ($item['jumlah_kuota'] ?? 0);
    $totalTerpakaiSlot += (int) ($item['terpakai'] ?? 0);
}
$totalSisaSlot = max(0, $totalKuotaSlot - $totalTerpakaiSlot);

$exportQuery = http_build_query(array_filter([
    'q'        => $f['q'] ?? '',
    'kategori' => $f['kategori'] ?? '',
    'asrama'   => $f['asrama'] ?? '',
    'status'   => $f['status'] ?? '',
]));
?>

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:20px;">
    <div>
        <span class="badge badge-info" style="margin-bottom:8px;">
            <?= esc($periode['nama_periode'] ?? 'Periode Aktif') ?> • PORTAL PENGURUS
        </span>
        <h1 style="margin:0 0 4px;font-size:28px;">
            Dashboard <span class="title-highlight">Pengurus Ma'had</span>
        </h1>
        <p style="margin:0;color:var(--mahad-muted);font-size:13px;">
            Pemantauan kuota Putra/Putri, kapasitas asrama, status pembayaran/pendaftaran, serta ekspor rekap data.
        </p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= site_url('pengurus/ekspor-csv' . ($exportQuery ? '?' . $exportQuery : '')) ?>" class="btn btn-primary">
            Ekspor Rekap CSV
        </a>
    </div>
</div>

<!-- Kartu Metrik Utama -->
<div class="grid-3" style="margin-bottom:20px;">
    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">TOTAL PENDAFTAR TERCATAT</div>
        <div style="font-size:24px;font-weight:800;margin:6px 0;"><?= (int) ($totalPendaftar ?? 0) ?></div>
        <div class="form-hint">
            Lunas: <strong><?= (int) ($rekap['LUNAS'] ?? 0) ?></strong> •
            Tentatif: <strong><?= (int) ($rekap['SLOT_TENTATIF'] ?? 0) ?></strong> •
            Mukim: <strong><?= (int) ($rekap['MUKIM_RESMI'] ?? 0) ?></strong>
        </div>
    </div>

    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">SLOT KUOTA TERPAKAI / TOTAL</div>
        <div style="font-size:24px;font-weight:800;margin:6px 0;color:var(--mahad-primary);">
            <?= $totalTerpakaiSlot ?> / <?= $totalKuotaSlot ?>
        </div>
        <div class="form-hint">Sisa slot tersedia saat ini: <strong><?= $totalSisaSlot ?></strong></div>
    </div>

    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">KAPASITAS GEDUNG ASRAMA</div>
        <div style="font-size:24px;font-weight:800;margin:6px 0;">
            <?= (int) ($capGedung['PUTRA'] + $capGedung['PUTRI']) ?>
        </div>
        <div class="form-hint">
            Gedung Putra: <strong><?= (int) $capGedung['PUTRA'] ?></strong> •
            Gedung Putri: <strong><?= (int) $capGedung['PUTRI'] ?></strong>
        </div>
    </div>
</div>

<!-- Rincian Kuota per Kategori & Asrama -->
<div class="card-box" style="margin-bottom:20px;">
    <h2 style="margin:0 0 12px;font-size:17px;">Rincian Kuota per Jalur & Jenis Kelamin</h2>
    <div style="overflow-x:auto;">
        <table class="table-mahad">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Jenis Kelamin</th>
                    <th>Kuota</th>
                    <th>Terpakai</th>
                    <th>Sisa</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($qList)): ?>
                    <tr><td colspan="6">Data kuota belum tersedia.</td></tr>
                <?php else: ?>
                    <?php foreach ($qList as $q): ?>
                        <tr>
                            <td><strong><?= esc($q['kategori_pendaftar']) ?></strong></td>
                            <td><?= esc($q['jenis_asrama']) ?></td>
                            <td><?= (int) $q['jumlah_kuota'] ?></td>
                            <td><?= (int) $q['terpakai'] ?></td>
                            <td><strong><?= (int) $q['sisa'] ?></strong></td>
                            <td>
                                <span class="badge <?= ! empty($q['terbuka']) ? 'badge-success' : 'badge-danger' ?>">
                                    <?= esc($q['label_status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Filter & Daftar Pendaftar -->
<div class="card-box" style="margin-bottom:20px;">
    <h2 style="margin:0 0 12px;font-size:17px;">Daftar Pendaftar (<?= count($pendaftar) ?>)</h2>

    <form action="<?= site_url('pengurus/dashboard') ?>" method="get" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;margin-bottom:16px;align-items:end;">
        <div>
            <label class="form-label" for="q">Cari (No. Reg / Nama / NIM / Email)</label>
            <input type="text" id="q" name="q" value="<?= esc((string) ($f['q'] ?? '')) ?>" placeholder="Ketik kata kunci..." class="form-control">
        </div>
        <div>
            <label class="form-label" for="kategori">Kategori</label>
            <select id="kategori" name="kategori" class="form-select">
                <option value="">Semua</option>
                <option value="BARU" <?= strtoupper((string) ($f['kategori'] ?? '')) === 'BARU' ? 'selected' : '' ?>>BARU</option>
                <option value="LAMA" <?= strtoupper((string) ($f['kategori'] ?? '')) === 'LAMA' ? 'selected' : '' ?>>LAMA</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="asrama">Asrama</label>
            <select id="asrama" name="asrama" class="form-select">
                <option value="">Semua</option>
                <option value="PUTRA" <?= strtoupper((string) ($f['asrama'] ?? '')) === 'PUTRA' ? 'selected' : '' ?>>PUTRA</option>
                <option value="PUTRI" <?= strtoupper((string) ($f['asrama'] ?? '')) === 'PUTRI' ? 'selected' : '' ?>>PUTRI</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">Semua Status</option>
                <?php foreach (['TERDAFTAR' => 'Terdaftar', 'SLOT_TENTATIF' => 'Slot Tentatif', 'LUNAS' => 'Lunas', 'MUKIM_RESMI' => 'Mukim Resmi', 'DIBATALKAN' => 'Dibatalkan'] as $stOpt => $stLabel): ?>
                    <option value="<?= $stOpt ?>" <?= ($f['status'] ?? '') === $stOpt ? 'selected' : '' ?>><?= esc($stLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= site_url('pengurus/dashboard') ?>" class="btn btn-outline">Reset</a>
        </div>
    </form>

    <div style="overflow-x:auto;">
        <table class="table-mahad">
            <thead>
                <tr>
                    <th>No. Registrasi</th>
                    <th>Nama / NIM</th>
                    <th>Jalur & Asrama</th>
                    <th>Prodi / Sem</th>
                    <th>No. VA BTN</th>
                    <th>Tagihan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pendaftar)): ?>
                    <tr><td colspan="8">Tidak ada data pendaftar yang sesuai dengan filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($pendaftar as $p):
                        $st = (string) ($p['status_pendaftaran'] ?? 'TERDAFTAR');
                        $stLabel = [
                            'TERDAFTAR' => 'Terdaftar',
                            'SLOT_TENTATIF' => 'Slot Tentatif',
                            'LUNAS' => 'Lunas',
                            'MUKIM_RESMI' => 'Mukim Resmi',
                            'DIBATALKAN' => 'Dibatalkan',
                            'TIDAK_MUKIM' => 'Tidak Mukim',
                        ][$st] ?? $st;
                        $badge = match ($st) {
                            'LUNAS', 'MUKIM_RESMI' => 'badge-success',
                            'SLOT_TENTATIF' => 'badge-warning',
                            'DIBATALKAN', 'TIDAK_MUKIM' => 'badge-danger',
                            default => 'badge-info',
                        };
                    ?>
                        <tr>
                            <td><code><?= esc($p['nomor_registrasi']) ?></code></td>
                            <td>
                                <strong><?= esc($p['nama_lengkap']) ?></strong><br>
                                <span style="font-size:11.5px;color:var(--mahad-muted);">NIM: <?= esc($p['nim'] ?: '-') ?></span>
                            </td>
                            <td><?= esc($p['kategori_pendaftar']) ?> • <?= esc($p['jenis_asrama']) ?></td>
                            <td>
                                <?= esc($p['program_studi'] ?: '-') ?><br>
                                <span style="font-size:11.5px;color:var(--mahad-muted);">Sem <?= (int) ($p['semester'] ?? 1) ?></span>
                            </td>
                            <td><code><?= esc($p['nomor_va'] ?: '-') ?></code></td>
                            <td>Rp <?= number_format((float) ($p['total_tagihan'] ?? 8000000), 0, ',', '.') ?></td>
                            <td><span class="badge <?= esc($badge) ?>"><?= esc($stLabel) ?></span></td>
                            <td>
                                <?php if ($st === 'LUNAS'): ?>
                                    <form action="<?= site_url('pengurus/tetapkan-mukim/' . (int) $p['id_pendaftaran']) ?>" method="post" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-primary" style="padding:5px 10px;font-size:12px;">Tetapkan Mukim</button>
                                    </form>
                                <?php else: ?>
                                    <span style="font-size:12px;color:var(--mahad-muted);">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Log Audit Terbaru -->
<div class="card-box">
    <h2 style="margin:0 0 12px;font-size:17px;">Log Audit Sistem Terbaru</h2>
    <div style="overflow-x:auto;">
        <table class="table-mahad">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Aktor</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="4">Belum ada catatan log audit.</td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $lg): ?>
                        <tr>
                            <td><?= esc(date('d M Y, H:i', strtotime((string) ($lg['waktu'] ?? 'now')))) ?></td>
                            <td><span class="badge badge-neutral"><?= esc($lg['aktor'] ?? 'SISTEM') ?></span></td>
                            <td><strong><?= esc($lg['aksi'] ?? '-') ?></strong></td>
                            <td style="font-size:12.5px;"><?= esc($lg['detail'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>