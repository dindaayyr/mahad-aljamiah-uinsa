<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$sekarang = \App\Libraries\Waktu::sekarang();
$tglCetak = $sekarang->format('j') . ' ' . $bulanIndo[(int) $sekarang->format('n')] . ' ' . $sekarang->format('Y');

$statusCode  = strtoupper((string) ($pendaftaran['status_pendaftaran'] ?? 'TERDAFTAR'));
$statusLabel = ['TERDAFTAR' => 'Terdaftar', 'SLOT_TENTATIF' => 'Slot Tentatif', 'LUNAS' => 'Lunas', 'MUKIM_RESMI' => 'Mukim Resmi', 'DIBATALKAN' => 'Dibatalkan', 'TIDAK_MUKIM' => 'Tidak Mukim'][$statusCode] ?? $statusCode;
$statusChip  = ['LUNAS' => '', 'MUKIM_RESMI' => '', 'SLOT_TENTATIF' => 'is-info', 'TERDAFTAR' => 'is-warn', 'DIBATALKAN' => 'is-bad', 'TIDAK_MUKIM' => 'is-bad'][$statusCode] ?? '';

$skemaLabel = ['LUNAS' => 'Bayar Lunas', 'ANGSUR_2_KALI' => 'Angsuran 2 tahap'][(string) ($pendaftaran['skema_pembayaran'] ?? '')] ?? 'Belum dipilih';
$totalTagihan = (float) ($pendaftaran['total_tagihan'] ?? 8000000);
$terbayar     = (float) ($total_terverifikasi ?? 0);
$sisa         = isset($sisa_tagihan) ? (float) $sisa_tagihan : max(0.0, $totalTagihan - $terbayar);
$rp = static fn (float $n): string => 'Rp ' . number_format($n, 0, ',', '.');

$namaBerkas = ['PASFOTO_3X4' => 'Pasfoto 3x4', 'BUKTI_UKT' => 'Bukti UKT', 'BUKTI_UKT_UINSA' => 'Bukti UKT UINSA'];
?>
<?= view('partials/dokumen_style') ?>

<div class="doc-page">
    <div class="doc-toolbar no-print">
        <div>
            <a href="<?= site_url('mahasantri/status-pembayaran') ?>" class="doc-back">&larr; Kembali ke Status &amp; Pembayaran</a>
            <h1 class="doc-title">Bukti Pendaftaran</h1>
            <p class="doc-sub">Cetak atau simpan sebagai PDF, lalu bawa saat check-in asrama bersama surat pernyataan, bukti pembayaran, dan pasfoto 3x4.</p>
        </div>
        <div class="doc-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <article class="doc-paper">
        <div class="doc-kop">
            <img src="<?= base_url('assets/img/logo-mahad.jpeg') ?>" alt="Logo Ma'had Al-Jami'ah">
            <div>
                <div class="doc-kop-title">PUSAT MA'HAD AL-JAMI'AH</div>
                <div class="doc-kop-sub">UIN Sunan Ampel Surabaya</div>
            </div>
        </div>

        <h2 class="doc-heading">Bukti Pendaftaran Mahasantri</h2>
        <div class="doc-meta">
            <span><?= esc($periode['nama_periode'] ?? 'Periode Aktif') ?></span>
            <span>&bull;</span>
            <span>No. Reg: <strong style="color:var(--mahad-text);"><?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></strong></span>
            <span class="doc-chip <?= esc($statusChip, 'attr') ?>"><?= esc($statusLabel) ?></span>
        </div>

        <div class="doc-section-title">Data Mahasantri</div>
        <dl class="doc-grid">
            <dt>Nama Lengkap</dt><dd><?= esc($mahasantri['nama_lengkap'] ?? '-') ?></dd>
            <dt>NIM / Semester</dt><dd><?= esc(! empty($mahasantri['nim']) ? $mahasantri['nim'] : '-') ?> / Semester <?= esc($mahasantri['semester'] ?? '-') ?></dd>
            <dt>Fakultas / Prodi</dt><dd><?= esc($mahasantri['fakultas'] ?? '-') ?> / <?= esc($mahasantri['program_studi'] ?? '-') ?></dd>
            <dt>Jalur &amp; Asrama</dt><dd><?= esc($pendaftaran['kategori_pendaftar'] ?? '-') ?> &mdash; <?= esc($pendaftaran['jenis_asrama'] ?? '-') ?></dd>
        </dl>

        <div class="doc-section-title">Pembayaran</div>
        <dl class="doc-grid">
            <dt>Metode</dt><dd>Virtual Account BCA (melalui Midtrans)</dd>
            <dt>Skema</dt><dd><?= esc($skemaLabel) ?></dd>
            <dt>Total Tagihan</dt><dd><?= esc($rp($totalTagihan)) ?></dd>
            <dt>Terbayar</dt><dd><?= esc($rp($terbayar)) ?></dd>
            <dt>Sisa Tagihan</dt><dd><?= esc($rp($sisa)) ?></dd>
        </dl>

        <div class="doc-section-title">Orang Tua / Wali &amp; Kemampuan</div>
        <dl class="doc-grid">
            <dt>Orang Tua / Wali</dt><dd>Ayah: <?= esc($ortu['nama_ayah'] ?? '-') ?> &bull; Ibu: <?= esc($ortu['nama_ibu'] ?? '-') ?> &bull; WA: <?= esc($ortu['no_whatsapp_wali'] ?? '-') ?></dd>
            <dt>Kemampuan</dt><dd>Arab: <?= esc($kemampuan['bahasa_arab'] ?? '-') ?>, Inggris: <?= esc($kemampuan['bahasa_inggris'] ?? '-') ?>, Baca Al-Qur'an: <?= esc($kemampuan['baca_alquran'] ?? '-') ?>, Hafalan: <?= esc($kemampuan['hafalan_alquran'] ?? '-') ?></dd>
        </dl>

        <div class="doc-section-title">Berkas Pendaftaran</div>
        <table class="doc-table">
            <thead>
                <tr><th>Jenis Berkas</th><th>Nama File</th><th>Format / Ukuran</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($berkasList)): ?>
                    <tr><td colspan="4">Tidak ada berkas tercatat.</td></tr>
                <?php else: ?>
                    <?php foreach ($berkasList as $b): ?>
                        <tr>
                            <td><?= esc($namaBerkas[(string) $b['jenis_berkas']] ?? ucwords(strtolower(str_replace('_', ' ', (string) $b['jenis_berkas'])))) ?></td>
                            <td><?= esc($b['nama_file']) ?></td>
                            <td><?= esc($b['format_file']) ?> (<?= (int) ($b['ukuran_kb'] ?? 0) ?> KB)</td>
                            <td><?= esc(ucwords(strtolower(str_replace('_', ' ', (string) $b['status_validasi'])))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="doc-foot">
            <span>Dokumen ini dibuat otomatis oleh sistem pendaftaran Ma'had Al-Jami'ah.</span>
            <span>Dicetak: <?= esc($tglCetak) ?></span>
        </div>
    </article>
</div>
<?= $this->endSection() ?>
