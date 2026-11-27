<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Dokumen Pendaftaran Mahasantri') ?></title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 28px; line-height: 1.5; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #0f766e; padding-bottom: 14px; margin-bottom: 20px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; background: #ecfdf5; color: #047857; font-size: 12px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f8fafc; width: 28%; }
        .no-print { margin-bottom: 16px; }
        @media print { .no-print { display: none; } body { margin: 12px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <a href="<?= site_url('mahasantri/status') ?>" style="margin-left:10px;">Kembali ke Status</a>
    </div>

    <?php $statusCode = strtoupper((string) ($pendaftaran['status_pendaftaran'] ?? 'TERDAFTAR')); $statusLabel = ['TERDAFTAR' => 'Terdaftar', 'SLOT_TENTATIF' => 'Slot Tentatif', 'LUNAS' => 'Lunas', 'MUKIM_RESMI' => 'Mukim Resmi', 'DIBATALKAN' => 'Dibatalkan', 'TIDAK_MUKIM' => 'Tidak Mukim'][$statusCode] ?? $statusCode; ?>
    <div class="header">
        <div>
            <h1 style="margin:0 0 4px;font-size:20px;">BUKTI PENDAFTARAN MAHASANTRI</h1>
            <div style="font-size:13px;color:#475569;">Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya — <?= esc($periode['nama_periode'] ?? 'Periode Aktif') ?></div>
        </div>
        <div style="text-align:right;">
            <span class="badge"><?= esc($statusLabel) ?></span>
            <div style="font-size:13px;margin-top:6px;"><strong>No. Reg:</strong> <?= esc($pendaftaran['nomor_registrasi'] ?? '-') ?></div>
        </div>
    </div>

    <table>
        <tr><th>Nama Lengkap</th><td><?= esc($mahasantri['nama_lengkap'] ?? '-') ?></td></tr>
        <tr><th>NIM / Semester</th><td><?= esc($mahasantri['nim'] ?? '-') ?> / Semester <?= esc($mahasantri['semester'] ?? '-') ?></td></tr>
        <tr><th>Fakultas / Prodi</th><td><?= esc($mahasantri['fakultas'] ?? '-') ?> / <?= esc($mahasantri['program_studi'] ?? '-') ?></td></tr>
        <tr><th>Jalur & Asrama</th><td><?= esc($pendaftaran['kategori_pendaftar'] ?? '-') ?> — <?= esc($pendaftaran['jenis_asrama'] ?? '-') ?></td></tr>
        <tr><th>Metode Pembayaran</th><td>Finpay Hosted Payment Development; kanal pembayaran ditampilkan pada halaman Finpay jika tersedia.</td></tr>
        <tr><th>Total Tagihan / Terbayar</th><td>Rp <?= number_format((float) ($pendaftaran['total_tagihan'] ?? 8000000), 0, ',', '.') ?> / Rp <?= number_format((float) ($total_terverifikasi ?? 0), 0, ',', '.') ?></td></tr>
        <tr><th>Orang Tua / Wali</th><td>Ayah: <?= esc($ortu['nama_ayah'] ?? '-') ?> • Ibu: <?= esc($ortu['nama_ibu'] ?? '-') ?> • WA: <?= esc($ortu['no_whatsapp_wali'] ?? '-') ?></td></tr>
        <tr><th>Kemampuan</th><td>Arab: <?= esc($kemampuan['bahasa_arab'] ?? '-') ?>, Inggris: <?= esc($kemampuan['bahasa_inggris'] ?? '-') ?>, Baca Al-Qur'an: <?= esc($kemampuan['baca_alquran'] ?? '-') ?>, Hafalan: <?= esc($kemampuan['hafalan_alquran'] ?? '-') ?></td></tr>
    </table>

    <h3 style="font-size:15px;margin:0 0 8px;">Berkas Pendaftaran</h3>
    <table>
        <thead>
            <tr>
                <th style="width:auto;">Jenis Berkas</th>
                <th style="width:auto;">Nama File</th>
                <th style="width:auto;">Format / Ukuran</th>
                <th style="width:auto;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($berkasList)): ?>
                <tr><td colspan="4">Tidak ada berkas tercatat.</td></tr>
            <?php else: ?>
                <?php foreach ($berkasList as $b): ?>
                    <tr>
                        <td><?= esc($b['jenis_berkas']) ?></td>
                        <td><?= esc($b['nama_file']) ?></td>
                        <td><?= esc($b['format_file']) ?> (<?= (int) ($b['ukuran_kb'] ?? 0) ?> KB)</td>
                        <td><?= esc($b['status_validasi']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>