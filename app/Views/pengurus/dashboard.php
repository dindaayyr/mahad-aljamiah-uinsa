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
$persentaseKuotaTerpakai = $totalKuotaSlot > 0
    ? (int) round(min(100, ($totalTerpakaiSlot / $totalKuotaSlot) * 100))
    : 0;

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
        <div class="progress-bar" role="progressbar" aria-label="Persentase kuota terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persentaseKuotaTerpakai ?>" style="margin-top:10px;">
            <div class="progress-fill" style="width:<?= $persentaseKuotaTerpakai ?>%;"></div>
        </div>
        <div class="form-hint"><?= $persentaseKuotaTerpakai ?>% kuota terpakai</div>
    </div>

    <div class="card-box">
        <div class="card-metric-title">KAPASITAS ASRAMA</div>
        <div class="dashboard-cap-val">
            <?= (int) ($kapasitasKamar ?? 0) ?> <span class="dashboard-cap-sub">/ <?= (int) ($capGedung['PUTRA'] + $capGedung['PUTRI']) ?></span>
        </div>
        <div class="form-hint">
            Putra: <strong><?= (int) ($kapasitasKamarPerAsrama['PUTRA'] ?? 0) ?></strong> kamar (batas <?= (int) ($capGedung['PUTRA'] ?? 0) ?>) •
            Putri: <strong><?= (int) ($kapasitasKamarPerAsrama['PUTRI'] ?? 0) ?></strong> kamar (batas <?= (int) ($capGedung['PUTRI'] ?? 0) ?>)
        </div>
        <?php $selisihDashboard = max(0, (int) ($capGedung['PUTRA'] + $capGedung['PUTRI']) - (int) ($kapasitasKamar ?? 0)); ?>
        <?php if ($selisihDashboard > 0): ?>
            <div class="form-hint text-warn mt-4">
                <?= $selisihDashboard ?> tempat tidur belum didaftarkan sebagai kamar
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom:20px;">
    <div class="card-box">
        <div class="form-hint">MAHASANTRI MUKIM RESMI</div>
        <div style="font-size:24px;font-weight:700;margin:6px 0;"><?= (int) ($totalMukimResmi ?? 0) ?></div>
        <a href="<?= site_url('pengurus/mukim') ?>" class="form-hint">Lihat data mukim</a>
    </div>
    <div class="card-box">
        <div class="form-hint">JUMLAH GEDUNG &amp; KAMAR</div>
        <div style="font-size:24px;font-weight:700;margin:6px 0;"><?= (int) ($jumlahGedung ?? 0) ?> <span class="muted-sm">Gedung</span> • <?= (int) ($jumlahKamar ?? 0) ?> <span class="muted-sm">Kamar</span></div>
        <a href="<?= site_url('pengurus/gedung') ?>" class="form-hint">Kelola gedung &amp; kamar</a>
    </div>
    <div class="card-box">
        <div class="form-hint">KAMAR TERSEDIA / PENUH</div>
        <div style="font-size:24px;font-weight:700;margin:6px 0;"><?= (int) ($kamarTersedia ?? 0) ?> / <?= (int) ($kamarPenuh ?? 0) ?></div>
        <div class="form-hint"><?= (int) ($jumlahKamar ?? 0) ?> kamar • Kapasitas kamar <?= (int) ($kapasitasKamar ?? 0) ?></div>
    </div>
    <div class="card-box">
        <div class="form-hint">STATUS PEMBAYARAN TERVERIFIKASI</div>
        <div style="font-size:24px;font-weight:700;margin:6px 0;"><?= (int) (($statusPembayaran ?? [])['TERVERIFIKASI'] ?? 0) ?></div>
        <div class="form-hint">Tercatat dari pembayaran aktual</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    <?php foreach (($waveStats ?? []) as $wave): ?>
        <section class="card-box">
            <div class="flex-between" style="gap:12px;flex-wrap:wrap;">
                <h2 style="margin:0;font-size:17px;"><?= esc((string) $wave['periode']['nama_periode']) ?></h2>
                <span class="badge badge-neutral"><?= esc(str_replace('_', ' ', (string) $wave['status_tampilan'])) ?></span>
            </div>
            <div class="grid-3" style="margin:14px 0 10px;">
                <div>
                    <div class="form-hint">Pendaftar aktual</div>
                    <strong><?= (int) $wave['total'] ?></strong>
                </div>
                <div>
                    <div class="form-hint">Aktif / Mukim resmi</div>
                    <strong><?= (int) $wave['aktif'] ?> / <?= (int) $wave['mukim'] ?></strong>
                </div>
                <div>
                    <div class="form-hint">Simulasi terpisah</div>
                    <strong><?= (int) $wave['simulasi'] ?></strong>
                </div>
            </div>
            <div class="form-hint">Kuota aktual: <?= (int) $wave['terpakai'] ?> terisi / <?= (int) $wave['kuota'] ?> total • Sisa <?= (int) $wave['sisa'] ?></div>
            <div class="progress-bar" role="progressbar" aria-label="<?= esc('Kuota aktual ' . $wave['periode']['nama_periode']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $wave['persentase'] ?>" style="margin-top:8px;">
                <div class="progress-fill" style="width:<?= (int) $wave['persentase'] ?>%;"></div>
            </div>
            <?php if ((int) $wave['simulasi'] > 0): ?>
                <p class="form-hint" style="margin:8px 0 0;">Pendaftar simulasi (<?php echo (int) $wave['simulasi']; ?>) tidak tampil di daftar dan laporan, tetapi ikut dihitung dalam kuota.</p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    <section class="card-box">
        <h2 style="margin:0 0 12px;font-size:17px;">Grafik Pendaftaran Mingguan</h2>
        <?php if (empty($trenPendaftaran)): ?>
            <p class="form-hint">Belum ada data pendaftaran aktual untuk grafik.</p>
        <?php else: ?>
            <div style="display:flex;align-items:flex-end;gap:12px;min-height:145px;overflow-x:auto;padding:8px 0;">
                <?php foreach ($trenPendaftaran as $minggu): ?>
                    <?php $tinggi = max(8, (int) round(((int) $minggu['jumlah'] / max(1, (int) $maxTrenPendaftaran)) * 100)); ?>
                    <div style="display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:6px;min-width:48px;height:130px;" aria-label="<?= esc('Minggu ' . $minggu['minggu'] . ': ' . $minggu['jumlah'] . ' pendaftar') ?>">
                        <strong class="form-hint"><?= (int) $minggu['jumlah'] ?></strong>
                        <div style="width:28px;height:<?= $tinggi ?>%;min-height:8px;border-radius:6px 6px 2px 2px;background:var(--mahad-primary);"></div>
                        <small class="form-hint"><?= esc((string) $minggu['minggu']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="card-box">
        <h2 style="margin:0 0 12px;font-size:17px;">Ringkasan Status Pembayaran</h2>
        <div class="grid-2">
            <?php foreach (($statusPembayaran ?? []) as $statusBayar => $jumlahBayar): ?>
                <div class="card-metric">
                    <div class="form-hint"><?= esc(str_replace('_', ' ', (string) $statusBayar)) ?></div>
                    <strong style="font-size:20px;"><?= (int) $jumlahBayar ?></strong>
                </div>
            <?php endforeach; ?>
            <?php if (empty($statusPembayaran)): ?>
                <p class="form-hint">Belum ada transaksi pembayaran aktual.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Rincian Kuota per Kategori & Asrama -->
<div class="card-box" style="margin-bottom:20px;">
    <h2 style="margin:0 0 4px;font-size:17px;">Rincian Kuota per Jalur & Jenis Kelamin</h2>
    <p style="margin:0 0 12px;font-size:12px;color:var(--mahad-muted);">
        Kuota dihitung <strong>gabungan Gelombang I &amp; II</strong>. Angka terisi mencakup seluruh pendaftar aktif (termasuk simulasi: TERDAFTAR, SLOT_TENTATIF, LUNAS, MUKIM_RESMI).
    </p>
    <div style="overflow-x:auto;">
        <table class="table-mahad">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Jenis Kelamin</th>
                    <th>Kapasitas Total</th>
                    <th>Terisi G-I</th>
                    <th>Terisi G-II</th>
                    <th>Total Terisi</th>
                    <th>Sisa</th>
                    <th>Persentase</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($qList)): ?>
                    <tr><td colspan="9">Data kuota belum tersedia.</td></tr>
                <?php else: ?>
                    <?php foreach ($qList as $q): ?>
                        <tr>
                            <td><strong><?= esc($q['kategori_pendaftar']) ?></strong></td>
                            <td><?= esc($q['jenis_asrama']) ?></td>
                            <td><strong><?= (int) $q['jumlah_kuota'] ?></strong></td>
                            <td><?= (int) ($q['terpakai_sebelumnya'] ?? 0) ?></td>
                            <td><?= (int) ($q['terpakai_periode_ini'] ?? 0) ?></td>
                            <td><strong><?= (int) $q['terpakai'] ?></strong></td>
                            <td><strong><?= (int) $q['sisa'] ?></strong></td>
                            <td>
                                <?php $persen = min(100, max(0, (int) ($q['persentase_terisi'] ?? 0))); ?>
                                <?= $persen ?>%
                                <div class="progress-bar" role="progressbar" aria-label="<?= esc('Kuota terpakai ' . $q['kategori_pendaftar'] . ' ' . $q['jenis_asrama']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persen ?>" style="min-width:72px;margin-top:4px;">
                                    <div class="progress-fill" style="width:<?= $persen ?>%;"></div>
                                </div>
                            </td>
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

    <form class="dashboard-filter-form" action="<?= site_url('pengurus/dashboard') ?>" method="get" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:10px;margin-bottom:16px;align-items:end;">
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
                <?php foreach (['TERDAFTAR' => 'Terdaftar', 'SLOT_TENTATIF' => 'Slot Tentatif', 'LUNAS' => 'Lunas', 'MUKIM_RESMI' => 'Mukim Resmi', 'TIDAK_MUKIM' => 'Tidak Mukim', 'DIBATALKAN' => 'Dibatalkan'] as $stOpt => $stLabel): ?>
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
                            <td>Rp <?= number_format((float) ($p['total_tagihan'] ?? 0), 0, ',', '.') ?></td>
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