<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$defaultSlots = [
    'BARU_PUTRA' => ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0, 'label_status' => 'Kuota belum tersedia'],
    'BARU_PUTRI' => ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0, 'label_status' => 'Kuota belum tersedia'],
    'LAMA_PUTRA' => ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0, 'label_status' => 'Kuota belum tersedia'],
    'LAMA_PUTRI' => ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0, 'label_status' => 'Kuota belum tersedia'],
];

$kuotaData = is_array($kuota ?? null) ? $kuota : [];
$kuotaRows = [
    ['label' => 'Mahasantri Baru Putra', 'key' => 'BARU_PUTRA'],
    ['label' => 'Mahasantri Baru Putri', 'key' => 'BARU_PUTRI'],
    ['label' => 'Mahasantri Lama Putra', 'key' => 'LAMA_PUTRA'],
    ['label' => 'Mahasantri Lama Putri', 'key' => 'LAMA_PUTRI'],
];

foreach ($kuotaRows as &$row) {
    $slot = $kuotaData[$row['key']] ?? [];
    $row['data'] = is_array($slot)
        ? array_merge($defaultSlots[$row['key']], $slot)
        : $defaultSlots[$row['key']];
}
unset($row);

$periodeAktif = is_array($periodeAktif ?? null) ? $periodeAktif : [];
$periodeList = is_array($semuaPeriode ?? null) ? $semuaPeriode : [];
$biayaTotal = (float) ($periodeAktif['biaya_total'] ?? 8000000);
$dpMinimal = (float) ($periodeAktif['biaya_dp_minimal'] ?? 5000000);
$sisaCicilan = max(0, $biayaTotal - $dpMinimal);
$periodeTerbuka = strtoupper((string) ($periodeAktif['status_tampilan'] ?? 'DITUTUP')) === 'DIBUKA';
$namaPeriode = (string) ($periodeAktif['nama_periode'] ?? 'Penerimaan Mahasantri Baru & Lama');
$waktuUpdate = (string) ($waktuUpdate ?? '');
$formatTanggal = static function ($tanggal): string {
    $timestamp = strtotime((string) $tanggal);
    return $timestamp ? date('d M Y', $timestamp) : '-';
};
?>

<style>
.landing-wrap { --landing-green:#145a3a; --landing-green-dark:#0c3f2a; --landing-mint:#eaf5ee; --landing-ink:#17231d; --landing-muted:#66746d; max-width:1180px; margin:0 auto; padding:8px 0 48px; color:var(--landing-ink); }
.landing-wrap * { box-sizing:border-box; }
.landing-hero { position:relative; display:grid; grid-template-columns:minmax(0,1.15fr) minmax(300px,.85fr); gap:28px; align-items:center; overflow:hidden; padding:48px; border:1px solid #dce9df; border-radius:24px; background:radial-gradient(circle at 88% 12%,rgba(195,229,205,.72),transparent 30%),linear-gradient(135deg,#f5faf5 0%,#eaf5ee 100%); }
.hero-copy { position:relative; z-index:1; }
.landing-eyebrow { display:inline-flex; align-items:center; gap:8px; margin-bottom:16px; padding:7px 12px; border:1px solid #cfe4d4; border-radius:999px; background:rgba(255,255,255,.75); color:var(--landing-green); font-size:12px; font-weight:600; }
.eyebrow-dot { width:8px; height:8px; border-radius:50%; background:#39a66c; box-shadow:0 0 0 4px rgba(57,166,108,.12); }
.landing-title { max-width:650px; margin:0 0 16px; font-size:clamp(32px,4.2vw,48px); line-height:1.15; letter-spacing:-.035em; font-weight:600; }
.landing-title span { color:var(--landing-green); }
.landing-desc { max-width:600px; margin:0 0 24px; color:#53645a; font-size:15px; line-height:1.8; }
.landing-actions { display:flex; flex-wrap:wrap; gap:11px; margin-bottom:28px; }
.btn-landing { display:inline-flex; align-items:center; justify-content:center; min-height:44px; gap:9px; padding:10px 18px; border:1px solid transparent; border-radius:10px; font-size:14px; font-weight:600; text-decoration:none; transition:transform .18s ease,background .18s ease,box-shadow .18s ease; }
.btn-landing:hover { transform:translateY(-2px); text-decoration:none; }
.btn-landing:focus-visible, .landing-wrap a:focus-visible, .landing-wrap summary:focus-visible { outline:3px solid #f1b84b; outline-offset:3px; }
.btn-landing-primary { background:var(--landing-green); color:#fff; box-shadow:0 8px 18px rgba(20,90,58,.16); }
.btn-landing-primary:hover { background:var(--landing-green-dark); color:#fff; }
.btn-landing-outline { border-color:#cddbd1; background:#fff; color:var(--landing-green-dark); }
.btn-landing-outline:hover { background:#f7fbf8; color:var(--landing-green-dark); }
.landing-proof { display:flex; flex-wrap:wrap; gap:18px; color:#516259; font-size:12px; font-weight:500; }
.landing-proof span { display:inline-flex; align-items:center; gap:7px; }
.proof-check { color:var(--landing-green); font-size:15px; }
.hero-panel { position:relative; z-index:1; padding:24px; border-radius:18px; background:var(--landing-green-dark); color:#fff; box-shadow:0 22px 50px rgba(12,63,42,.18); }
.hero-panel-top { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:22px; }
.hero-panel-label { margin:0 0 5px; color:#c9e6d1; font-size:12px; font-weight:600; }
.hero-panel-title { margin:0; font-size:20px; font-weight:600; color:#fff; }
.period-pill { display:inline-flex; flex-shrink:0; padding:6px 9px; border:1px solid rgba(255,255,255,.2); border-radius:999px; background:rgba(255,255,255,.1); color:#e5f5e9; font-size:12px; font-weight:500; }
.quota-row { margin:0 0 17px; }
.quota-head { display:flex; justify-content:space-between; gap:12px; margin-bottom:7px; color:#e6f1e9; font-size:12px; }
.quota-head strong { color:#fff; white-space:nowrap; }
.quota-bar-bg { height:7px; overflow:hidden; border-radius:999px; background:rgba(255,255,255,.18); }
.quota-bar-fill { height:100%; border-radius:inherit; background:#a8dfb5; }
.quota-footer { display:flex; justify-content:space-between; gap:10px; margin-top:18px; padding-top:16px; border-top:1px solid rgba(255,255,255,.15); color:#d5e8da; font-size:12px; }
.landing-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-top:24px; }
.stat-mini { min-width:0; padding:16px; border:1px solid #e0e9e2; border-radius:13px; background:#fff; }
.stat-mini-label { margin-bottom:5px; color:var(--landing-muted); font-size:12px; }
.stat-mini-val { color:var(--landing-green-dark); font-size:clamp(14px,2vw,18px); font-weight:600; }
.landing-section { padding-top:72px; scroll-margin-top:96px; }
.section-heading { max-width:680px; margin:0 auto 28px; text-align:center; }
.section-kicker { display:block; margin-bottom:8px; color:var(--landing-green); font-size:12px; font-weight:600; letter-spacing:.1em; text-transform:uppercase; }
.section-title { margin:0 0 9px; color:var(--landing-ink); font-size:clamp(24px,2.6vw,28px); line-height:1.3; letter-spacing:-.02em; font-weight:600; }
.section-desc { margin:0; color:var(--landing-muted); font-size:14px; line-height:1.7; }
.jalur-grid, .fee-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; }
.landing-card { min-width:0; padding:24px; border:1px solid #e1e9e3; border-radius:16px; background:#fff; box-shadow:0 8px 26px rgba(25,57,38,.045); }
.program-card { display:flex; flex-direction:column; min-height:250px; }
.card-kicker { display:inline-block; align-self:flex-start; margin-bottom:12px; padding:6px 10px; border-radius:999px; background:var(--landing-mint); color:var(--landing-green); font-size:12px; font-weight:600; }
.program-card h3, .fee-card h3 { margin:0 0 9px; font-size:18px; line-height:1.4; font-weight:600; }
.program-card p, .fee-card p { margin:0 0 18px; color:var(--landing-muted); font-size:13px; line-height:1.7; }
.program-meta { margin:auto 0 16px; padding:12px 14px; border-radius:10px; background:#f7faf7; color:#58675d; font-size:12px; line-height:1.8; }
.program-meta strong { color:var(--landing-ink); }
.program-card .btn-landing { align-self:flex-start; }
.quota-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; }
.quota-card { padding:18px; border:1px solid #e1e9e3; border-radius:14px; background:#fff; }
.quota-card-label { min-height:38px; margin-bottom:12px; color:#526258; font-size:12px; font-weight:500; }
.quota-card-count { margin-bottom:3px; color:var(--landing-green-dark); font-size:24px; font-weight:600; letter-spacing:-.02em; }
.quota-card-count small { color:var(--landing-muted); font-size:12px; font-weight:500; letter-spacing:0; }
.quota-card-status { margin-top:10px; color:var(--landing-muted); font-size:12px; }
.timeline-list { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
.timeline-card { padding:20px; border:1px solid #e1e9e3; border-radius:14px; background:#fff; }
.timeline-top { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; }
.timeline-top strong { font-size:13px; font-weight:600; }
.status-pill { padding:5px 9px; border-radius:999px; background:#edf6ef; color:var(--landing-green); font-size:12px; font-weight:500; }
.status-pill.is-closed { background:#f1f3f1; color:#66716a; }
.timeline-dates { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.timeline-dates div { padding:11px 12px; border-radius:9px; background:#f7faf7; }
.timeline-dates span { display:block; margin-bottom:3px; color:var(--landing-muted); font-size:12px; }
.timeline-dates strong { font-size:12px; }
.timeline-empty { grid-column:1/-1; color:var(--landing-muted); text-align:center; }
.fee-card { min-height:210px; }
.fee-amount { margin:2px 0 12px; color:var(--landing-green); font-size:24px; font-weight:600; letter-spacing:-.02em; }
.fee-note { margin-top:18px; padding:16px 18px; border:1px solid #f1dfb6; border-radius:12px; background:#fffaf0; color:#765d2b; font-size:12px; line-height:1.7; }
.steps-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; }
.step-card { padding:19px; border:1px solid #e1e9e3; border-radius:14px; background:#fff; }
.step-number { display:grid; width:34px; height:34px; place-items:center; margin-bottom:13px; border-radius:10px; background:var(--landing-mint); color:var(--landing-green); font-size:12px; font-weight:600; }
.step-card h3 { margin:0 0 7px; font-size:14px; }
.step-card p { margin:0; color:var(--landing-muted); font-size:12px; line-height:1.65; }
.faq-list { max-width:820px; margin:0 auto; border-top:1px solid #e1e9e3; }
.faq-item { border-bottom:1px solid #e1e9e3; }
.faq-item summary { position:relative; padding:18px 34px 18px 2px; color:var(--landing-ink); font-size:14px; font-weight:600; cursor:pointer; list-style:none; }
.faq-item summary::-webkit-details-marker { display:none; }
.faq-item summary::after { position:absolute; top:15px; right:5px; color:var(--landing-green); content:"+"; font-size:21px; font-weight:500; }
.faq-item[open] summary::after { content:"−"; }
.faq-item p { max-width:740px; margin:0; padding:0 28px 18px 2px; color:var(--landing-muted); font-size:13px; line-height:1.75; }
.landing-cta { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-top:72px; padding:26px 30px; border-radius:16px; background:var(--landing-green-dark); color:#fff; }
.landing-cta h2 { margin:0 0 5px; font-size:20px; color:#fff; }
.landing-cta p { margin:0; color:#d3e6d8; font-size:12px; }
.landing-cta .btn-landing { flex-shrink:0; background:#fff; color:var(--landing-green-dark); }
@media (max-width:960px) {
    .landing-wrap { padding-top:0; }
    .landing-hero { gap:20px; padding:34px; }
    .quota-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
}
@media (max-width:700px) {
    .landing-hero { grid-template-columns:1fr; padding:28px 22px; border-radius:18px; }
    .hero-panel { padding:20px; }
    .landing-stats { gap:8px; }
    .stat-mini { padding:12px; }
    .landing-section { padding-top:54px; }
    .jalur-grid, .fee-grid, .timeline-list { grid-template-columns:1fr; }
    .steps-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .landing-cta { align-items:flex-start; flex-direction:column; margin-top:54px; padding:22px; }
}
@media (max-width:460px) {
    .landing-title { font-size:30px; }
    .landing-actions { align-items:stretch; flex-direction:column; }
    .landing-actions .btn-landing { width:100%; }
    .landing-stats { grid-template-columns:1fr; }
    .stat-mini { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .stat-mini-label { margin:0; }
    .quota-grid, .steps-grid { grid-template-columns:1fr; }
    .quota-card-label { min-height:0; }
}
@media (prefers-reduced-motion:reduce) {
    .btn-landing { transition:none; }
}
</style>

<div class="landing-wrap">
    <section class="landing-hero" aria-labelledby="landing-title">
        <div class="hero-copy">
            <span class="landing-eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= esc($namaPeriode) ?></span>
            <h1 class="landing-title" id="landing-title">Mulai perjalananmu di <span>Ma'had Al-Jami'ah</span></h1>
            <p class="landing-desc">
                Pendaftaran terpadu mahasantri baru dan pendaftaran ulang mahasantri lama UIN Sunan Ampel Surabaya. Lengkapi formulir, unggah berkas, dan pantau status pendaftaran serta pembayaran dalam satu portal.
            </p>
            <div class="landing-actions">
                <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" class="btn-landing btn-landing-primary">Pilih Jalur Pendaftaran <span aria-hidden="true">→</span></a>
                <a href="<?= site_url('login') ?>" class="btn-landing btn-landing-outline">Masuk Akun</a>
            </div>
            <div class="landing-proof" aria-label="Informasi pendaftaran">
                <span><b class="proof-check" aria-hidden="true">✓</b> Pendaftaran online</span>
                <span><b class="proof-check" aria-hidden="true">✓</b> Pembayaran Virtual Account BTN</span>
            </div>
        </div>

        <aside class="hero-panel" aria-label="Ringkasan kuota pendaftaran">
            <div class="hero-panel-top">
                <div>
                    <p class="hero-panel-label">Ketersediaan saat ini</p>
                    <h2 class="hero-panel-title">Ringkasan kuota</h2>
                </div>
                <span class="period-pill"><?= $periodeTerbuka ? 'Periode dibuka' : 'Informasi kuota' ?></span>
            </div>
            <?php foreach ($kuotaRows as $row):
                $item = $row['data'];
                $total = max(0, (int) ($item['jumlah_kuota'] ?? 0));
                $sisa = min($total, max(0, (int) ($item['sisa'] ?? 0)));
                $terpakai = min($total, max(0, (int) ($item['terpakai'] ?? 0)));
                $persen = $total > 0 ? (int) round(($terpakai / $total) * 100) : 0;
            ?>
                <div class="quota-row">
                    <div class="quota-head">
                        <span><?= esc($row['label']) ?></span>
                        <strong><?= $terpakai ?> / <?= $total ?> terisi</strong>
                    </div>
                    <div class="quota-bar-bg" role="progressbar" aria-label="<?= esc('Persentase kuota terpakai ' . $row['label']) ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persen ?>">
                        <div class="quota-bar-fill" style="width:<?= $persen ?>%;"></div>
                    </div>
                    <div class="quota-footer" style="margin-top:7px;padding-top:0;border-top:0;">
                        <span><?= $persen ?>% terpakai</span>
                        <span>Sisa <?= $sisa ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        <div class="quota-footer">
                <span>Kuota gabungan Gelombang I &amp; II · Putra &amp; putri dihitung terpisah</span>
                <?php if ($waktuUpdate !== ''): ?><span>Update <?= esc($waktuUpdate) ?></span><?php endif; ?>
            </div>
        </aside>
    </section>

    <div class="landing-stats" id="biaya-ringkas">
        <div class="stat-mini"><span class="stat-mini-label">Total biaya per tahun</span><strong class="stat-mini-val">Rp <?= number_format($biayaTotal, 0, ',', '.') ?></strong></div>
        <div class="stat-mini"><span class="stat-mini-label">Pembayaran tahap pertama</span><strong class="stat-mini-val">Rp <?= number_format($dpMinimal, 0, ',', '.') ?></strong></div>
        <div class="stat-mini"><span class="stat-mini-label">Batas pembayaran awal</span><strong class="stat-mini-val">24 jam</strong></div>
    </div>

    <section class="landing-section" id="jalur" aria-labelledby="jalur-title">
        <div class="section-heading">
            <span class="section-kicker">Pendaftaran</span>
            <h2 class="section-title" id="jalur-title">Pilih jalur yang sesuai</h2>
            <p class="section-desc">Tersedia pendaftaran untuk calon mahasantri baru dan pendaftaran ulang bagi mahasantri lama.</p>
        </div>
        <div class="jalur-grid">
            <article class="landing-card program-card">
                <span class="card-kicker">Jalur baru</span>
                <h3>Mahasantri Baru</h3>
                <p>Untuk calon mahasiswa baru UIN Sunan Ampel Surabaya. Isi data diri, orang tua/wali, kemampuan, dan unggah berkas yang diminta.</p>
                <div class="program-meta"><strong>Kuota:</strong> Putra <?= (int) $kuotaRows[0]['data']['jumlah_kuota'] ?> • Putri <?= (int) $kuotaRows[1]['data']['jumlah_kuota'] ?><br><strong>Proses:</strong> Formulir 6 langkah dan pembayaran VA BTN.</div>
                <a href="<?= site_url('pendaftaran/formulir/baru') ?>" class="btn-landing btn-landing-primary">Mulai pendaftaran baru <span aria-hidden="true">→</span></a>
            </article>
            <article class="landing-card program-card">
                <span class="card-kicker">Jalur lama • Semester 3 &amp; 5</span>
                <h3>Pendaftaran Ulang Mahasantri Lama</h3>
                <p>Untuk mahasiswa aktif Semester 3 atau 5 Program Sarjana UINSA yang ingin melanjutkan kegiatan di Ma'had.</p>
                <div class="program-meta"><strong>Kuota:</strong> Putra <?= (int) $kuotaRows[2]['data']['jumlah_kuota'] ?> • Putri <?= (int) $kuotaRows[3]['data']['jumlah_kuota'] ?><br><strong>Berkas:</strong> Pasfoto dan bukti UKT/KRS.</div>
                <a href="<?= site_url('pendaftaran/formulir/lama') ?>" class="btn-landing btn-landing-outline">Mulai pendaftaran ulang <span aria-hidden="true">→</span></a>
            </article>
        </div>
    </section>

    <section class="landing-section" id="kuota" aria-labelledby="kuota-title">
        <div class="section-heading">
            <span class="section-kicker">Ketersediaan</span>
            <h2 class="section-title" id="kuota-title">Kuota pendaftaran</h2>
            <p class="section-desc">Kuota ditampilkan per jalur dan jenis asrama. Sisa kuota akan mengikuti data periode aktif.</p>
        </div>
        <div class="quota-grid">
            <?php foreach ($kuotaRows as $row):
                $item = $row['data'];
                $total = max(0, (int) ($item['jumlah_kuota'] ?? 0));
                $terpakai = min($total, max(0, (int) ($item['terpakai'] ?? 0)));
                $sisa = min($total, max(0, (int) ($item['sisa'] ?? 0)));
                $persen = $total > 0 ? (int) round(($terpakai / $total) * 100) : 0;
            ?>
                <article class="quota-card">
                    <div class="quota-card-label"><?= esc($row['label']) ?></div>
                    <div class="quota-card-count"><?= $sisa ?> <small>/ <?= $total ?> tersisa</small></div>
                    <div class="quota-card-status"><?= $terpakai ?> terisi • <?= $persen ?>% • <?= esc($item['label_status'] ?? 'Informasi kuota') ?></div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="landing-section" id="jadwal" aria-labelledby="jadwal-title">
        <div class="section-heading">
            <span class="section-kicker">Kalender penerimaan</span>
            <h2 class="section-title" id="jadwal-title">Jadwal penting</h2>
            <p class="section-desc">Periksa jadwal setiap gelombang sebelum memulai pendaftaran dan pembayaran.</p>
        </div>
        <div class="timeline-list">
            <?php if ($periodeList === []): ?>
                <p class="timeline-empty">Jadwal pendaftaran belum tersedia. Silakan kembali lagi nanti.</p>
            <?php else: ?>
                <?php foreach ($periodeList as $periode):
                    if (! is_array($periode)) {
                        continue;
                    }
                    $status = strtoupper((string) ($periode['status_tampilan'] ?? $periode['status_periode'] ?? 'DITUTUP'));
                    $dibuka = $status === 'DIBUKA';
                ?>
                    <article class="timeline-card">
                        <div class="timeline-top">
                            <strong><?= esc($periode['nama_periode'] ?? 'Periode pendaftaran') ?></strong>
                            <span class="status-pill<?= $dibuka ? '' : ' is-closed' ?>"><?= esc(str_replace('_', ' ', $status ?: 'BELUM_DIBUKA')) ?></span>
                        </div>
                        <div class="timeline-dates">
                            <div><span>Pendaftaran</span><strong><?= esc($formatTanggal($periode['tgl_buka'] ?? null)) ?> – <?= esc($formatTanggal($periode['tgl_tutup'] ?? null)) ?></strong></div>
                            <div><span>Pembayaran</span><strong><?= esc($formatTanggal($periode['tgl_buka_pembayaran'] ?? null)) ?> – <?= esc($formatTanggal($periode['tgl_tutup_pembayaran'] ?? null)) ?></strong></div>
                        </div>
                        <div class="quota-card-status">Batas pelunasan: <?= esc($formatTanggal($periode['tgl_tenggat_pelunasan'] ?? null)) ?></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="landing-section" id="biaya" aria-labelledby="biaya-title">
        <div class="section-heading">
            <span class="section-kicker">Informasi pembayaran</span>
            <h2 class="section-title" id="biaya-title">Biaya dan skema pembayaran</h2>
            <p class="section-desc">Pembayaran dilakukan melalui Virtual Account BTN. Nilai biaya mengikuti periode pendaftaran aktif.</p>
        </div>
        <div class="fee-grid">
            <article class="landing-card fee-card">
                <span class="card-kicker">Bayar lunas</span>
                <h3>Pembayaran satu kali</h3>
                <div class="fee-amount">Rp <?= number_format($biayaTotal, 0, ',', '.') ?></div>
                <p>Bayar seluruh biaya melalui nomor Virtual Account BTN yang diterbitkan setelah pendaftaran dikirim.</p>
            </article>
            <article class="landing-card fee-card">
                <span class="card-kicker">Angsur 2 tahap</span>
                <h3>Pembayaran bertahap</h3>
                <div class="fee-amount">Rp <?= number_format($dpMinimal, 0, ',', '.') ?> + Rp <?= number_format($sisaCicilan, 0, ',', '.') ?></div>
                <p>Bayar tahap pertama dalam 24 jam setelah mendaftar. Sisa pembayaran mengikuti tenggat periode dan menggunakan nomor VA yang sama.</p>
            </article>
        </div>
        <div class="fee-note"><strong>Perhatian:</strong> Pembayaran pertama wajib masuk dalam 24 jam sejak mendaftar dan pelunasan dilakukan paling lambat sesuai tenggat gelombang. Seluruh pembayaran yang telah masuk bersifat non-refundable.</div>
    </section>

    <section class="landing-section" id="alur" aria-labelledby="alur-title">
        <div class="section-heading">
            <span class="section-kicker">Langkah pendaftaran</span>
            <h2 class="section-title" id="alur-title">Alur yang mudah diikuti</h2>
            <p class="section-desc">Siapkan data dan dokumen sebelum memulai agar proses pengisian berjalan lancar.</p>
        </div>
        <div class="steps-grid">
            <article class="step-card"><span class="step-number">01</span><h3>Pilih jalur</h3><p>Tentukan pendaftaran baru atau pendaftaran ulang mahasantri lama.</p></article>
            <article class="step-card"><span class="step-number">02</span><h3>Buat akun &amp; isi formulir</h3><p>Masukkan email aktif dan lengkapi data pada formulir pendaftaran.</p></article>
            <article class="step-card"><span class="step-number">03</span><h3>Unggah dokumen</h3><p>Unggah pasfoto dan dokumen pendukung sesuai persyaratan jalur.</p></article>
            <article class="step-card"><span class="step-number">04</span><h3>Tinjau &amp; kirim</h3><p>Periksa kembali ringkasan isian sebelum mengirim pendaftaran.</p></article>
            <article class="step-card"><span class="step-number">05</span><h3>Bayar melalui VA</h3><p>Gunakan nomor Virtual Account BTN yang muncul setelah pendaftaran dikirim.</p></article>
            <article class="step-card"><span class="step-number">06</span><h3>Pantau status</h3><p>Masuk ke akun untuk memeriksa status pendaftaran dan pembayaran.</p></article>
        </div>
    </section>

    <section class="landing-section" id="faq" aria-labelledby="faq-title">
        <div class="section-heading">
            <span class="section-kicker">Pusat bantuan</span>
            <h2 class="section-title" id="faq-title">Pertanyaan yang sering diajukan</h2>
            <p class="section-desc">Jawaban singkat untuk membantu proses pendaftaranmu.</p>
        </div>
        <div class="faq-list">
            <details class="faq-item">
                <summary>Bagaimana cara memulai pendaftaran?</summary>
                <p>Pilih tombol “Pilih Jalur Pendaftaran” atau “Mulai pendaftaran” pada jalur yang sesuai, lalu ikuti langkah pada formulir.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana saya mendapatkan nomor Virtual Account?</summary>
                <p>Nomor Virtual Account BTN ditampilkan setelah pendaftaran berhasil dikirim. Simpan nomor tersebut dan ikuti instruksi pembayaran yang tersedia.</p>
            </details>
            <details class="faq-item">
                <summary>Di mana saya bisa melihat status pendaftaran dan pembayaran?</summary>
                <p>Masuk menggunakan akun pendaftaran, lalu buka halaman Status &amp; Pembayaran untuk melihat informasi terbaru.</p>
            </details>
            <details class="faq-item">
                <summary>Apa yang perlu disiapkan sebelum mengisi formulir?</summary>
                <p>Siapkan email aktif, data diri, dan dokumen sesuai jalur yang dipilih. Persyaratan berkas akan ditampilkan pada formulir pendaftaran.</p>
            </details>
        </div>
    </section>

    <section class="landing-cta" aria-label="Mulai pendaftaran">
        <div>
            <h2>Siap mendaftar ke Ma'had?</h2>
            <p>Pilih jalur yang sesuai dan lanjutkan pengisian formulir secara online.</p>
        </div>
        <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" class="btn-landing">Mulai pendaftaran <span aria-hidden="true">→</span></a>
    </section>
</div>
<?= $this->endSection() ?>
