<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$pemicuLabel = [
    'MAHASANTRI'   => 'Dibatalkan sendiri oleh Anda',
    'SISTEM_24JAM' => 'Otomatis: pembayaran pertama tidak masuk dalam 24 jam',
    'SISTEM_H3'    => 'Otomatis: belum lunas hingga tenggat H-3 sebelum gelombang ditutup',
];
$pemicu = (string) ($pembatalan['pemicu'] ?? '');
?>
<div class="card-box" style="max-width:720px;margin:24px auto;">
    <span class="badge badge-danger">DIBATALKAN</span>
    <h1 style="margin-top:10px;">Pendaftaran Dibatalkan</h1>
    <p class="muted">Pendaftaran Anda tidak lagi aktif dan slot sudah dilepas.</p>

    <dl class="notif-facts" style="margin-top:14px;">
        <div><dt>Nomor registrasi</dt><dd><?= esc((string) $pendaftaran['nomor_registrasi']) ?></dd></div>
        <?php if ($namaLengkap !== ''): ?><div><dt>Nama</dt><dd><?= esc($namaLengkap) ?></dd></div><?php endif; ?>
        <?php if ($pembatalan): ?>
            <div><dt>Waktu pembatalan</dt><dd><?= esc((string) $pembatalan['waktu_pembatalan']) ?> WIB</dd></div>
            <div><dt>Penyebab</dt><dd><?= esc($pemicuLabel[$pemicu] ?? $pemicu) ?></dd></div>
            <?php if (! empty($pembatalan['alasan'])): ?><div><dt>Keterangan</dt><dd><?= esc((string) $pembatalan['alasan']) ?></dd></div><?php endif; ?>
            <div><dt>Total dibayar</dt><dd>Rp <?= number_format((float) $pembatalan['total_dibayar'], 0, ',', '.') ?></dd></div>
            <div><dt>Dana hangus (non-refundable)</dt><dd>Rp <?= number_format((float) $pembatalan['nominal_hangus'], 0, ',', '.') ?></dd></div>
        <?php endif; ?>
        <div><dt>Virtual Account</dt><dd>Dinonaktifkan</dd></div>
    </dl>

    <p class="notif-note" style="margin-top:14px;">Dana yang sudah masuk tidak dapat dikembalikan (non-refundable). Pembatalan oleh Anda sendiri bersifat final.</p>

    <div style="display:flex;gap:10px;margin-top:18px;flex-wrap:wrap;">
        <?php if (! empty($bisaDaftarUlang)): ?>
            <form action="<?= site_url('mahasantri/daftar-ulang') ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary">Daftar Ulang</button>
            </form>
        <?php endif; ?>
        <a href="<?= site_url('mahasantri/status-pembayaran') ?>" class="btn btn-outline">Kembali ke Status</a>
        <a href="<?= site_url('/') ?>" class="btn btn-outline">Beranda</a>
    </div>
</div>
<?= $this->endSection() ?>
