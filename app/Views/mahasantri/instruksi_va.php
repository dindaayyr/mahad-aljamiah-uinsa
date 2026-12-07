<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$nomorVa    = (string) $trx['gateway_payment_code'];
$bank       = strtoupper((string) ($trx['bank'] ?? 'BTN'));
$jenisLabel = [
    'LUNAS_PENUH' => 'Pembayaran Lunas',
    'DP_TENTATIF' => 'DP / Tahap 1',
    'PELUNASAN'   => 'Pelunasan / Tahap 2',
][(string) $trx['jenis_pembayaran']] ?? (string) $trx['jenis_pembayaran'];
$batasBayar = ! empty($trx['expired_at']) ? date('d M Y, H.i', strtotime((string) $trx['expired_at'])) . ' WIB' : '-';
?>
<div class="page-head-row">
    <div>
        <span class="badge-status st-info">MENUNGGU PEMBAYARAN</span>
        <span class="badge-gray"># <?= esc((string) $pendaftaran['nomor_registrasi']) ?></span>
        <h1>Instruksi <span class="title-highlight">Pembayaran</span></h1>
        <p class="muted"><?= esc($jenisLabel) ?> • <?= esc((string) $pendaftaran['nama_lengkap']) ?></p>
    </div>
</div>

<div class="grid-2">
    <div class="card-box">
        <small class="muted-sm">NOMOR VIRTUAL ACCOUNT <?= esc($bank) ?></small>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:8px 0 16px;">
            <strong id="nomorVa" style="font-size:28px;letter-spacing:1px;"><?= esc($nomorVa) ?></strong>
            <button type="button" id="btnSalinVa" class="btn btn-outline" data-va="<?= esc($nomorVa, 'attr') ?>">Salin</button>
        </div>
        <span id="pesanSalin" class="muted-sm" style="display:none;">Nomor VA disalin.</span>

        <div class="payment-order-details">
            <div><small class="muted-sm">Bank</small><br><strong><?= esc($bank) ?></strong></div>
            <div><small class="muted-sm">Nominal yang harus dibayar</small><br><strong>Rp <?= number_format((float) $trx['nominal'], 0, ',', '.') ?></strong></div>
            <div><small class="muted-sm">Atas nama</small><br><strong><?= esc((string) $pendaftaran['nama_lengkap']) ?></strong></div>
            <div><small class="muted-sm">Batas pembayaran</small><br><strong><?= esc($batasBayar) ?></strong></div>
            <div>
                <small class="muted-sm">Sisa waktu</small><br>
                <strong id="hitungMundur" data-sisa="<?= (int) $sisaDetik ?>">-</strong>
            </div>
        </div>

        <form action="<?= site_url('mahasantri/pembayaran/perbarui') ?>" method="post" class="mt-16">
            <?= csrf_field() ?>
            <input type="hidden" name="kembali" value="instruksi">
            <button type="submit" class="btn btn-primary">Perbarui status pembayaran</button>
            <a href="<?= site_url('mahasantri/status-pembayaran') ?>" class="btn btn-outline">Kembali ke Status</a>
        </form>
    </div>

    <div class="card-box">
        <h3>Cara Membayar</h3>
        <ol class="clean-list">
            <li>Buka m-banking, internet banking, atau ATM <?= esc($bank) ?>.</li>
            <li>Pilih menu transfer ke <strong>Virtual Account</strong>.</li>
            <li>Masukkan nomor VA di samping, lalu pastikan nama dan nominal sudah sesuai.</li>
            <li>Selesaikan pembayaran sebelum batas waktu.</li>
            <li>Kembali ke halaman ini lalu tekan <strong>Perbarui status pembayaran</strong>.</li>
        </ol>
        <div class="alert-box alert-warning mt-12">
            Bayar tepat sesuai nominal. Setelah batas waktu lewat, nomor VA tidak berlaku dan Anda harus membuat VA baru
            selama batas pembayaran pendaftaran belum berakhir.
        </div>
    </div>
</div>

<script>
(function () {
    var el = document.getElementById('hitungMundur');
    var sisa = parseInt(el.getAttribute('data-sisa'), 10) || 0;
    function tampil() {
        if (sisa <= 0) { el.textContent = 'Waktu habis'; return; }
        var j = Math.floor(sisa / 3600), m = Math.floor((sisa % 3600) / 60), d = sisa % 60;
        el.textContent = j + ' jam ' + m + ' menit ' + d + ' detik';
        sisa -= 1;
        setTimeout(tampil, 1000);
    }
    tampil();

    var tombol = document.getElementById('btnSalinVa');
    tombol.addEventListener('click', function () {
        var va = tombol.getAttribute('data-va');
        var selesai = function () { document.getElementById('pesanSalin').style.display = 'inline'; };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(va).then(selesai);
        } else {
            var t = document.createElement('textarea');
            t.value = va; document.body.appendChild(t); t.select();
            document.execCommand('copy'); document.body.removeChild(t); selesai();
        }
    });
})();
</script>
<?= $this->endSection() ?>
