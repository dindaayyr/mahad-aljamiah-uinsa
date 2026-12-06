<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$bulanIndo = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$sekarang = \App\Libraries\Waktu::sekarang();
$tglHariIni = $sekarang->format('j') . ' ' . $bulanIndo[(int) $sekarang->format('n')] . ' ' . $sekarang->format('Y');

$namaWali = ! empty($ortu['nama_ayah'])
    ? (string) $ortu['nama_ayah']
    : (! empty($ortu['nama_ibu']) ? (string) $ortu['nama_ibu'] : '................................................');

$statusPendaftaran = strtoupper((string) ($pendaftaran['status_pendaftaran'] ?? 'TERDAFTAR'));
$statusLabel = ['TERDAFTAR' => 'Terdaftar', 'SLOT_TENTATIF' => 'Slot Tentatif', 'LUNAS' => 'Lunas', 'MUKIM_RESMI' => 'Mukim Resmi', 'DIBATALKAN' => 'Dibatalkan', 'TIDAK_MUKIM' => 'Tidak Mukim'][$statusPendaftaran] ?? $statusPendaftaran;
$statusChip  = ['LUNAS' => '', 'MUKIM_RESMI' => '', 'SLOT_TENTATIF' => 'is-info', 'TERDAFTAR' => 'is-warn', 'DIBATALKAN' => 'is-bad', 'TIDAK_MUKIM' => 'is-bad'][$statusPendaftaran] ?? '';

$showWa = ! empty($pendaftaran['link_grup_wa']) && in_array($statusPendaftaran, ['LUNAS', 'MUKIM_RESMI'], true);
?>
<?= view('partials/dokumen_style') ?>

<div class="doc-page">
    <div class="doc-toolbar no-print">
        <div>
            <a href="<?= site_url('mahasantri/status-pembayaran') ?>" class="doc-back">&larr; Kembali ke Status &amp; Pembayaran</a>
            <h1 class="doc-title">Surat Pernyataan</h1>
            <p class="doc-sub">Cetak, tempel meterai Rp10.000, lalu tanda tangani bersama orang tua / wali. Bawa saat check-in asrama.</p>
        </div>
        <div class="doc-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <?php if ($showWa): ?>
        <div class="doc-callout no-print">
            <div>
                <strong>Grup WhatsApp Resmi Mahasantri</strong>
                Gabung untuk informasi check-in dan kegiatan Ma'had.
            </div>
            <a href="<?= esc((string) $pendaftaran['link_grup_wa'], 'attr') ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Gabung Grup</a>
        </div>
    <?php endif; ?>

    <article class="doc-paper">
        <div class="doc-kop">
            <img src="<?= base_url('assets/img/logo-mahad.jpeg') ?>" alt="Logo Ma'had Al-Jami'ah">
            <div>
                <div class="doc-kop-title">PUSAT MA'HAD AL-JAMI'AH</div>
                <div class="doc-kop-sub">UIN Sunan Ampel Surabaya</div>
            </div>
        </div>

        <h2 class="doc-heading">Surat Pernyataan Kesediaan<br>Mentaati Tata Tertib Ma'had</h2>
        <div class="doc-meta">
            <span><?= esc($periode['nama_periode'] ?? 'Periode Aktif') ?></span>
            <span>&bull;</span>
            <span>No. Reg: <strong style="color:var(--mahad-text);"><?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></strong></span>
            <span class="doc-chip <?= esc($statusChip, 'attr') ?>"><?= esc($statusLabel) ?></span>
        </div>

        <p style="margin:0 0 10px;">Yang bertanda tangan di bawah ini:</p>
        <dl class="doc-grid">
            <dt>Nama Lengkap</dt><dd><?= esc($mahasantri['nama_lengkap'] ?? '-') ?></dd>
            <dt>NIM</dt><dd><?= esc(! empty($mahasantri['nim']) ? $mahasantri['nim'] : '-') ?></dd>
            <dt>Fakultas / Program Studi</dt><dd><?= esc($mahasantri['fakultas'] ?? '-') ?> / <?= esc($mahasantri['program_studi'] ?? '-') ?></dd>
            <dt>Nomor Registrasi</dt><dd><?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></dd>
            <dt>Jalur &amp; Asrama</dt><dd><?= esc($pendaftaran['kategori_pendaftar'] ?? '-') ?> &mdash; <?= esc($pendaftaran['jenis_asrama'] ?? '-') ?></dd>
        </dl>

        <p style="margin:18px 0 4px;">Dengan ini menyatakan dengan penuh kesadaran dan tanpa paksaan dari pihak mana pun bahwa:</p>
        <ol class="doc-list">
            <li>Bersedia mematuhi seluruh tata tertib dan aktif mengikuti seluruh kegiatan kepesantrenan yang ditetapkan oleh Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya.</li>
            <li>Seluruh data dan berkas yang saya isi serta unggah pada sistem pendaftaran adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.</li>
            <li>Memahami dan menyetujui bahwa seluruh pembayaran biaya ma'had yang telah masuk bersifat <em>non-refundable</em> (tidak dapat ditarik kembali atau dialihkan dengan alasan apa pun).</li>
            <li>Bersedia menerima konsekuensi pembatalan status kepesertaan mahasantri serta sanksi lainnya sesuai ketentuan yang berlaku apabila saya melanggar pernyataan ini.</li>
        </ol>

        <p style="margin:0;">Demikian surat pernyataan ini saya buat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>

        <div class="doc-ttd">
            <div>
                <div>Mengetahui,</div>
                <div style="font-weight:700;margin-top:2px;">Orang Tua / Wali</div>
                <div class="doc-ttd-space"></div>
                <div>( <?= esc($namaWali) ?> )</div>
            </div>
            <div>
                <div>Surabaya, <?= esc($tglHariIni) ?></div>
                <div style="font-weight:700;margin-top:2px;">Mahasantri yang Menyatakan,</div>
                <div class="doc-meterai">Meterai<br>Rp10.000</div>
                <div>( <?= esc($mahasantri['nama_lengkap'] ?? 'Mahasantri') ?> )</div>
            </div>
        </div>
    </article>
</div>
<?= $this->endSection() ?>
