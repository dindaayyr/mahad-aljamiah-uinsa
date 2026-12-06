<?php if (\App\Libraries\Waktu::modeDemo()): ?>
    <div class="banner-demo no-print" style="background:#fff3cd;color:#664d03;border-bottom:1px solid #ffda6a;padding:6px 14px;font-size:12.5px;text-align:center;position:relative;z-index:50;">
        <strong>MODE DEMO</strong> — tanggal sistem diatur ke
        <strong><?= esc(date('d M Y', strtotime(\App\Libraries\Waktu::hariIni()))) ?></strong>
        (bukan tanggal asli). Hapus <code>DEMO_TANGGAL</code> di .env untuk kembali ke tanggal sebenarnya.
    </div>
<?php endif; ?>
