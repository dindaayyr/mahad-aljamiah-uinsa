<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$mhs = $mahasantri ?? [];
$reg = $pendaftaran ?? [];
$prd = $periode ?? [];
$vaRow = $va ?? null;
$riwayat = is_array($riwayat_pembayaran ?? null) ? $riwayat_pembayaran : [];
$totalTagihan = (float) ($reg['total_tagihan'] ?? 8000000);
$totalBayar = (float) ($total_terverifikasi ?? 0);
$sisaTagihan = (float) ($sisa_tagihan ?? max(0, $totalTagihan - $totalBayar));
$statusReg = strtoupper((string) ($reg['status_pendaftaran'] ?? 'TERDAFTAR'));
$statusLabel = [
    'TERDAFTAR' => 'Terdaftar',
    'SLOT_TENTATIF' => 'Slot Tentatif',
    'LUNAS' => 'Lunas',
    'MUKIM_RESMI' => 'Mukim Resmi',
    'DIBATALKAN' => 'Dibatalkan',
    'TIDAK_MUKIM' => 'Tidak Mukim',
][$statusReg] ?? $statusReg;
$bisaBatal = ! in_array($statusReg, ['DIBATALKAN', 'MUKIM_RESMI', 'TIDAK_MUKIM'], true);
$badgeMap = [
    'TERDAFTAR' => 'badge-info',
    'SLOT_TENTATIF' => 'badge-warning',
    'LUNAS' => 'badge-success',
    'MUKIM_RESMI' => 'badge-success',
    'DIBATALKAN' => 'badge-danger',
    'TIDAK_MUKIM' => 'badge-danger',
];
$badgeClass = $badgeMap[$statusReg] ?? 'badge-neutral';
?>

<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:20px;">
    <div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:8px;">
            <span class="badge <?= esc($badgeClass) ?>"><?= esc($statusLabel) ?></span>
            <span class="badge badge-neutral"><?= esc($prd['nama_periode'] ?? 'Gelombang I') ?></span>
            <span class="badge badge-neutral"># <?= esc($reg['nomor_registrasi'] ?? '-') ?></span>
        </div>
        <h1 style="margin:0 0 4px;font-size:28px;">
            Status & <span class="title-highlight">Riwayat Pembayaran</span>
        </h1>
        <p style="margin:0;color:var(--mahad-muted);font-size:13px;">
            <?= esc($mhs['nama_lengkap'] ?? '-') ?> • Jalur <?= esc(ucfirst(strtolower((string) ($reg['kategori_pendaftar'] ?? 'Baru')))) ?> • <?= esc(ucfirst(strtolower((string) ($reg['jenis_asrama'] ?? '-')))) ?>
        </p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <a href="<?= site_url('mahasantri/instruksi-va') ?>" class="btn btn-outline">Instruksi VA BTN</a>
        <a href="<?= site_url('mahasantri/dokumen/bukti') ?>" target="_blank" class="btn btn-primary">Unduh Bukti Pendaftaran</a>
        <a href="<?= site_url('mahasantri/dokumen/pernyataan') ?>" target="_blank" class="btn btn-outline">Unduh Surat Pernyataan</a>
    </div>
</div>

<?php if ($statusReg === 'DIBATALKAN'): ?>
    <div class="alert-box alert-danger">
        <strong>Pendaftaran Dibatalkan</strong><br>
        Pendaftaran dengan nomor registrasi <strong><?= esc($reg['nomor_registrasi'] ?? '-') ?></strong> telah dibatalkan.
        Virtual Account dinyatakan nonaktif dan dana yang sudah masuk (Rp <?= number_format((float) ($pembatalan['total_dibayar'] ?? $totalBayar), 0, ',', '.') ?>) bersifat <strong>non-refundable</strong>.
    </div>
<?php endif; ?>

<div class="grid-3" style="margin-bottom:20px;">
    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">TOTAL BIAYA MA'HAD</div>
        <div style="font-size:22px;font-weight:800;margin:6px 0;">Rp <?= number_format($totalTagihan, 0, ',', '.') ?></div>
        <div class="form-hint">Skema Lunas atau Cicilan 2 Tahap (DP min. Rp 5.000.000)</div>
    </div>

    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">SUDAH TERVERIFIKASI</div>
        <div style="font-size:22px;font-weight:800;margin:6px 0;color:var(--mahad-primary);">Rp <?= number_format($totalBayar, 0, ',', '.') ?></div>
        <div class="form-hint">Diperbarui otomatis via <em>callback</em> pembayaran</div>
    </div>

    <div class="card-box">
        <div style="font-size:12px;color:var(--mahad-muted);font-weight:700;">SISA TAGIHAN</div>
        <div style="font-size:22px;font-weight:800;margin:6px 0;color:<?= $sisaTagihan > 0 ? '#b45309' : 'var(--mahad-primary)' ?>;">
            Rp <?= number_format($sisaTagihan, 0, ',', '.') ?>
        </div>
        <div class="form-hint">
            Tenggat pelunasan: <?= ! empty($prd['tgl_tenggat_pelunasan']) ? esc(date('d M Y, H.i', strtotime((string) $prd['tgl_tenggat_pelunasan']))) . ' WIB' : '-' ?>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:20px;">
    <div class="card-box">
        <h2 style="margin:0 0 12px;font-size:17px;">Informasi Pembayaran</h2>
        <?php if ($vaRow): ?>
            <div style="font-size:13px;line-height:1.8;">
                <div>Pembayaran dilakukan melalui transfer Virtual Account BTN.</div>
                <div>Nomor Virtual Account ditampilkan di halaman Status &amp; Pembayaran setelah Anda membuat VA.</div>
                <div><strong>Batas Bayar Pertama (24 Jam):</strong> <?= ! empty($reg['batas_pembayaran_pertama']) ? esc(date('d M Y, H.i', strtotime((string) $reg['batas_pembayaran_pertama']))) . ' WIB' : '-' ?></div>
            </div>
        <?php else: ?>
            <div class="form-hint">Detail pembayaran tampil setelah skema dipilih dan transaksi dibuat.</div>
        <?php endif; ?>
    </div>

    <div class="card-box">
        <h2 style="margin:0 0 12px;font-size:17px;">Dokumen & Berkas Terunggah</h2>
        <div style="font-size:13px;line-height:1.8;">
            <div>• <a href="<?= site_url('mahasantri/dokumen/bukti') ?>" target="_blank">Ringkasan Bukti Pendaftaran & Tagihan</a></div>
            <div>• <a href="<?= site_url('mahasantri/dokumen/pernyataan') ?>" target="_blank">Surat Pernyataan Kesediaan Mentaati Tata Tertib</a></div>
        </div>
    </div>
</div>

<div class="card-box" style="margin-bottom:22px;">
    <h2 style="margin:0 0 12px;font-size:17px;">Riwayat Pembayaran</h2>
    <?php if (empty($riwayat)): ?>
        <div class="alert-box alert-info" style="margin:0;">
            Belum ada pembayaran yang tercatat pada Virtual Account Anda. Batas pembayaran pertama adalah 24 jam sejak mendaftar.
        </div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="table-mahad">
                <thead>
                    <tr>
                        <th>Waktu Bayar</th>
                        <th>Referensi</th>
                        <th>Kanal</th>
                        <th>Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $row): ?>
                        <tr>
                            <td><?= esc(date('d M Y, H.i', strtotime((string) ($row['waktu_bayar'] ?? 'now')))) ?> WIB</td>
                            <td><code><?= esc($row['referensi_transaksi'] ?? '-') ?></code></td>
                            <td><?= esc($row['kanal_pembayaran'] ?? 'BTN VA') ?></td>
                            <td><strong>Rp <?= number_format((float) ($row['nominal'] ?? 0), 0, ',', '.') ?></strong></td>
                            <td><span class="badge badge-success"><?= esc($row['status_pembayaran'] ?? 'TERVERIFIKASI') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($bisaBatal): ?>
    <div class="card-box" style="border-color:#fecaca;background:#fff5f5;">
        <h2 style="margin:0 0 6px;font-size:17px;color:var(--mahad-danger);">Pembatalan Pendaftaran Mandiri</h2>
        <p style="margin:0 0 14px;font-size:13px;color:#7f1d1d;">
            Membatalkan pendaftaran akan melepaskan slot kuota, menonaktifkan Virtual Account, dan menetapkan seluruh dana yang sudah masuk bersifat <strong>non-refundable</strong>.
        </p>

        <button type="button" id="btnBukaModalBatal" class="btn btn-danger">Batalkan Pendaftaran</button>

        <div id="modalKonfirmasiBatal" style="display:none;margin-top:16px;padding:18px;border-radius:10px;background:#ffffff;border:1px solid #fca5a5;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <strong style="font-size:15px;color:var(--mahad-danger);">Konfirmasi Ganda Pembatalan Pendaftaran (2 Langkah)</strong>
                <button type="button" id="btnTutupModalBatal" class="btn btn-outline" style="padding:4px 10px;font-size:12px;">Tutup</button>
            </div>

            <form action="<?= site_url('mahasantri/batalkan') ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" style="font-weight:600;color:#7f1d1d;">
                        <input type="checkbox" name="konfirmasi_langkah_1" value="1" required>
                        Langkah 1: Saya memahami bahwa pembatalan bersifat permanen, slot akan dilepas, dan dana yang sudah dibayarkan bersifat <strong>non-refundable</strong>.
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label" for="alasan_pembatalan">Alasan pembatalan (opsional)</label>
                    <input type="text" id="alasan_pembatalan" name="alasan_pembatalan" placeholder="Contoh: Berhalangan mengikuti program asrama" class="form-control">
                </div>

                <div class="form-group">
                    <label class="form-label" for="kata_kunci_batalkan">Langkah 2: Ketik kata <code>BATALKAN</code> untuk mengonfirmasi *</label>
                    <input type="text" id="kata_kunci_batalkan" name="kata_kunci_batalkan" placeholder="Ketik BATALKAN" required autocomplete="off" class="form-control">
                </div>

                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="submit" class="btn btn-danger">Ya, Batalkan Pendaftaran Sekarang</button>
                    <button type="button" id="btnBatalModalBatal" class="btn btn-outline">Kembali</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const openBtn = document.getElementById('btnBukaModalBatal');
    const closeBtn = document.getElementById('btnTutupModalBatal');
    const cancelBtn = document.getElementById('btnBatalModalBatal');
    const modalBox = document.getElementById('modalKonfirmasiBatal');

    if (openBtn && modalBox) {
        openBtn.addEventListener('click', function () {
            modalBox.style.display = modalBox.style.display === 'none' ? 'block' : 'none';
        });
    }
    [closeBtn, cancelBtn].forEach(function (btn) {
        if (btn && modalBox) {
            btn.addEventListener('click', function () {
                modalBox.style.display = 'none';
            });
        }
    });
});
</script>
<?= $this->endSection() ?>