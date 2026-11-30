<?php
$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$tglHariIni = date('j') . ' ' . ($bulanIndo[(int) date('n')] ?? date('F')) . ' ' . date('Y');

$namaWali = ! empty($ortu['nama_ayah'])
    ? (string) $ortu['nama_ayah']
    : (! empty($ortu['nama_ibu']) ? (string) $ortu['nama_ibu'] : '................................................');

$statusPendaftaran = strtoupper((string) ($pendaftaran['status_pendaftaran'] ?? 'TERDAFTAR'));
$statusLabel = [
    'TERDAFTAR'     => 'Terdaftar',
    'SLOT_TENTATIF' => 'Slot Tentatif',
    'LUNAS'         => 'Lunas',
    'MUKIM_RESMI'   => 'Mukim Resmi',
    'DIBATALKAN'    => 'Dibatalkan',
    'TIDAK_MUKIM'   => 'Tidak Mukim',
][$statusPendaftaran] ?? $statusPendaftaran;

$showWa = ! empty($pendaftaran['link_grup_wa']) && in_array($statusPendaftaran, ['SLOT_TENTATIF', 'LUNAS', 'MUKIM_RESMI'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Surat Pernyataan Mahasantri') ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 28px; line-height: 1.5; font-size: 13px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f766e; padding-bottom: 14px; margin-bottom: 18px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #ecfdf5; color: #047857; font-size: 12px; font-weight: bold; }
        table.identitas { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 13px; }
        table.identitas th, table.identitas td { border: 1px solid #cbd5e1; padding: 7px 10px; text-align: left; }
        table.identitas th { background: #f8fafc; width: 28%; }
        ol.butir-pernyataan { margin: 8px 0 16px 20px; padding: 0; font-size: 13px; }
        ol.butir-pernyataan li { margin-bottom: 8px; text-align: justify; line-height: 1.5; }
        .ttd-wrapper { display: flex; justify-content: space-between; margin-top: 20px; page-break-inside: avoid; }
        .ttd-col { width: 45%; text-align: center; font-size: 13px; }
        .meterai-box { width: 130px; height: 75px; border: 1px dashed #64748b; margin: 10px auto; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #64748b; text-align: center; line-height: 1.3; }
        .ttd-space { height: 75px; margin: 10px auto; }
        .no-print { margin-bottom: 16px; }
        @media print {
            .no-print { display: none; }
            body { margin: 12px; }
            @page { size: A4; margin: 15mm; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="<?= site_url('mahasantri/status') ?>" style="margin-left:10px;">Kembali ke Status</a>
    </div>

    <div class="header">
        <div>
            <h1 style="margin:0 0 4px;font-size:18px;">SURAT PERNYATAAN KESEDIAAN MENTAATI TATA TERTIB MA'HAD</h1>
            <div style="font-size:13px;color:#475569;">Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya — <?= esc($periode['nama_periode'] ?? 'Periode Aktif') ?></div>
        </div>
        <div style="text-align:right;">
            <span class="badge"><?= esc($statusLabel) ?></span>
            <div style="font-size:13px;margin-top:6px;"><strong>No. Reg:</strong> <?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></div>
        </div>
    </div>

    <?php if ($showWa): ?>
        <div style="margin-bottom:16px;padding:9px 12px;background:#ecfdf5;border:1px solid #059669;border-radius:6px;font-size:13px;color:#065f46;">
            <strong>Tautan Grup WhatsApp Resmi Mahasantri:</strong>
            <a href="<?= esc((string) $pendaftaran['link_grup_wa']) ?>" target="_blank" rel="noopener" style="color:#047857;font-weight:bold;margin-left:4px;word-break:break-all;"><?= esc((string) $pendaftaran['link_grup_wa']) ?></a>
        </div>
    <?php endif; ?>

    <p style="margin:0 0 10px;">Yang bertanda tangan di bawah ini:</p>

    <table class="identitas">
        <tr><th>Nama Lengkap</th><td><?= esc($mahasantri['nama_lengkap'] ?? '-') ?></td></tr>
        <tr><th>NIM</th><td><?= esc(! empty($mahasantri['nim']) ? $mahasantri['nim'] : '-') ?></td></tr>
        <tr><th>Fakultas / Program Studi</th><td><?= esc($mahasantri['fakultas'] ?? '-') ?> / <?= esc($mahasantri['program_studi'] ?? '-') ?></td></tr>
        <tr><th>Nomor Registrasi</th><td><?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></td></tr>
        <tr><th>Jalur & Asrama</th><td><?= esc($pendaftaran['kategori_pendaftar'] ?? '-') ?> — <?= esc($pendaftaran['jenis_asrama'] ?? '-') ?></td></tr>
    </table>

    <p style="margin:12px 0 6px;">Dengan ini menyatakan dengan penuh kesadaran dan tanpa paksaan dari pihak mana pun bahwa:</p>
    <ol class="butir-pernyataan">
        <li>Bersedia mematuhi seluruh tata tertib dan aktif mengikuti seluruh kegiatan kepesantrenan yang ditetapkan oleh Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya.</li>
        <li>Seluruh data dan berkas yang saya isi serta unggah pada sistem pendaftaran adalah benar, sah, dan dapat dipertanggungjawabkan secara hukum.</li>
        <li>Memahami dan menyetujui bahwa seluruh pembayaran biaya ma'had yang telah masuk bersifat <em>non-refundable</em> (tidak dapat ditarik kembali atau dialihkan dengan alasan apa pun).</li>
        <li>Bersedia menerima konsekuensi pembatalan status kepesertaan mahasantri serta sanksi lainnya sesuai ketentuan yang berlaku apabila saya melanggar pernyataan ini.</li>
    </ol>

    <p style="margin:10px 0 0;">Demikian surat pernyataan ini saya buat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>

    <div class="ttd-wrapper">
        <div class="ttd-col">
            <div>Mengetahui,</div>
            <div style="font-weight:bold;margin-top:2px;">Orang Tua / Wali</div>
            <div class="ttd-space"></div>
            <div>( <?= esc($namaWali) ?> )</div>
        </div>
        <div class="ttd-col">
            <div>Surabaya, <?= esc($tglHariIni) ?></div>
            <div style="font-weight:bold;margin-top:2px;">Mahasantri yang Menyatakan,</div>
            <div class="meterai-box">Meterai<br>Rp10.000</div>
            <div>( <?= esc($mahasantri['nama_lengkap'] ?? 'Mahasantri') ?> )</div>
        </div>
    </div>
</body>
</html>
