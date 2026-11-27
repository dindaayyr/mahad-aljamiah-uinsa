<?= $this->extend('layouts/publik') ?>

<?= $this->section('content') ?>
<section class="hero-grid">
    <div class="hero-card">
        <span class="pill-badge">Pendaftaran Gelombang Aktif • Terbuka</span>
        <h1 class="hero-title">Pendaftaran<br>Tinggal di Asrama</h1>
        <p class="hero-desc">
            Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya • Tahun Akademik <?= esc((string) ($periodeAktif['tahun_ajaran'] ?? '2026/2027')) ?>
        </p>

        <div class="hero-cta">
            <a href="<?= base_url('/daftar/baru') ?>" class="btn btn-primary">Daftar Mahasantri Baru</a>
            <a href="<?= base_url('/daftar/lama') ?>" class="btn btn-outline">Daftar Ulang (Lama)</a>
        </div>

        <p class="hero-meta">
            Periode aktif: <?= esc((string) ($periodeAktif['nama_periode'] ?? 'Gelombang I - TA 2026/2027')) ?>
            • Data diperbarui <?= esc((string) $waktuData) ?>
        </p>
    </div>

    <aside class="quota-aside" id="kuota">
        <div class="aside-header">
            <h2>Kuota Hari Ini</h2>
            <small>Terpakai: <?= (int) $totalTerpakai ?> / <?= (int) $totalKuota ?> • Sisa <?= (int) $totalSisa ?></small>
        </div>

        <div class="quota-rows">
            <?php foreach ($kuotaItems as $item): ?>
                <?php
                $kap = max(1, (int) $item['kuota']);
                $persen = min(100, round(((int) $item['terpakai'] / $kap) * 100));
                ?>
                <div class="quota-row-item">
                    <div class="quota-row-top">
                        <span><?= esc($item['label']) ?></span>
                        <strong>sisa <?= (int) $item['sisa'] ?> dari <?= (int) $item['kuota'] ?></strong>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill <?= $item['penuh'] ? 'bg-danger' : ($persen >= 85 ? 'bg-warn' : 'bg-green') ?>" style="width: <?= $persen ?>%;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="aside-note">
            Kuota dihitung terpakai sejak slot dijamin (DP min. Rp 5.000.000 terverifikasi) & dipisah per jenis kelamin Putra/Putri.
        </p>
    </aside>
</section>

<section class="section-block" id="jadwal">
    <div class="section-head">
        <span class="section-kicker">TIMELINE</span>
        <h2>Jadwal Penting</h2>
        <p>Ikuti jadwal resmi pendaftaran dan pembayaran tinggal di asrama.</p>
    </div>

    <div class="timeline-list">
        <?php foreach ($periodes as $p): ?>
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-card">
                    <div class="timeline-top">
                        <span class="badge-soft"><?= esc(str_replace('_', ' ', (string) $p['status_periode'])) ?></span>
                        <small>Gelombang <?= (int) $p['gelombang_ke'] ?></small>
                    </div>
                    <h3><?= esc($p['nama_periode']) ?></h3>
                    <p>
                        Pendaftaran: <strong><?= date('d M Y', strtotime((string) $p['tgl_buka'])) ?> – <?= date('d M Y', strtotime((string) $p['tgl_tutup'])) ?></strong>
                        • Pembayaran: <strong><?= date('d M Y', strtotime((string) $p['tgl_buka_pembayaran'])) ?> – <?= date('d M Y', strtotime((string) $p['tgl_tutup_pembayaran'])) ?></strong>
                    </p>
                    <div class="alert-warn-inline">
                        Batas pelunasan cicilan maksimal H-3 penutupan gelombang: <strong><?= date('d M Y', strtotime((string) $p['tgl_tenggat_pelunasan'])) ?></strong>. Pembayaran pertama wajib masuk dalam 24 jam sejak mendaftar.
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <span class="section-kicker">KETERSEDIAAN ASRAMAA</span>
        <h2>Kuota <span class="hl-yellow">Asrama</span></h2>
        <p>Sisa kuota terkini untuk asrama Putra dan Putri secara terpisah.</p>
    </div>

    <div class="grid-4">
        <?php foreach ($kuotaItems as $item): ?>
            <div class="card-metric">
                <div class="metric-tags">
                    <span class="badge-gray"><?= esc($item['kategori'] === 'LAMA' ? 'MAHASANTRI LAMA' : 'MAHASANTRI BARU') ?></span>
                    <span class="badge-status <?= $item['penuh'] ? 'st-danger' : 'st-success' ?>">
                        <?= $item['penuh'] ? 'Penuh' : 'Tersedia' ?>
                    </span>
                </div>
                <h3><?= esc($item['label']) ?></h3>
                <div class="metric-big"><?= (int) $item['sisa'] ?> <small>sisa kuota</small></div>
                <p class="metric-sub">Kuota: <?= (int) $item['kuota'] ?> • Terpakai: <?= (int) $item['terpakai'] ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="section-block" id="biaya">
    <div class="section-head">
        <span class="section-kicker">INFORMASI BIAYA</span>
        <h2>Biaya & Skema <span class="hl-yellow">Pembayaran</span></h2>
        <p>Total biaya Rp 8.000.000 / tahun (Masa tinggal Agustus 2026 – Juni 2027) melalui Virtual Account BTN.</p>
    </div>

    <div class="grid-2">
        <div class="card-box">
            <span class="badge-soft">Bayar Lunas</span>
            <h3>Rp 8.000.000</h3>
            <p>Pembayaran penuh sekaligus melalui nomor Virtual Account BTN. Status langsung menjadi <strong>Lunas</strong> setelah transaksi terverifikasi otomatis.</p>
        </div>
        <div class="card-box">
            <span class="badge-soft">Angsur 2 Kali</span>
            <h3>Tahap 1 Rp 5.000.000 • Tahap 2 Rp 3.000.000</h3>
            <p>Tahap 1 (DP min. Rp 5.000.000) mengunci <strong>Slot Tentatif</strong>. Tahap 2 (Rp 3.000.000) wajib dilunasi paling lambat <strong>H-3</strong> penutupan gelombang memakai nomor VA yang sama.</p>
        </div>
    </div>

    <div class="alert-danger-box">
        <strong>Perhatian: Tidak Ada Pengembalian Dana (Non-Refundable)</strong>
        <p>Seluruh pembayaran yang telah masuk bersifat non-refundable. Pembayaran pertama wajib masuk dalam 24 jam sejak mendaftar atau dibatalkan otomatis. Slot tidak dapat dialihkan kepada pihak lain.</p>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <span class="section-kicker">PERSYARATAN</span>
        <h2>Syarat <span class="hl-yellow">Pendaftaran</span></h2>
        <p>Ketentuan calon mahasantri baru dan mahasantri lama UIN Sunan Ampel Surabaya.</p>
    </div>

    <div class="grid-2">
        <div class="card-box">
            <span class="badge-gray">Kategori Mahasantri Lama</span>
            <h3>Mahasantri Lama</h3>
            <p>Mahasiswa aktif Semester 3 atau 5 Program Sarjana UINSA yang ingin melanjutkan hafalan atau memperbaiki bacaan Al-Qur'an (kuota maks. 40 orang: 20 Putra & 20 Putri).</p>
            <ul class="clean-list">
                <li>Wajib mencantumkan NIM aktif dan memilih Semester 3 atau 5.</li>
                <li>Berkas: Pasfoto 3x4 (JPG, maks. 1 MB) & Bukti UKT/KRS (PDF, maks. 1 MB).</li>
            </ul>
        </div>
        <div class="card-box">
            <span class="badge-gray">Kategori Mahasantri Baru</span>
            <h3>Mahasantri Baru</h3>
            <p>Calon mahasiswa baru UINSA Tahun Akademik 2026/2027 (kuota 150 Putra & 150 Putri).</p>
            <ul class="clean-list">
                <li>Mengisi data diri, orang tua/wali, dan kemampuan dasar/tahfidz.</li>
                <li>Berkas: Pasfoto 3x4 (JPG, maks. 1 MB) & Bukti UKT/Diterima di UINSA (PDF, maks. 1 MB).</li>
            </ul>
        </div>
    </div>
</section>

<section class="section-block" id="alur">
    <div class="section-head">
        <span class="section-kicker">PROSES</span>
        <h2>Alur <span class="hl-yellow">Pendaftaran</span></h2>
        <p>Enam langkah mudah menyelesaikan pendaftaran hingga masuk asrama.</p>
    </div>

    <div class="grid-3">
        <div class="step-card"><span>01</span><h3>Pilih Jalur & Akses Akun</h3><p>Pilih Mahasantri Baru atau Lama, lalu buat akses akun (email aktif & kata sandi) di Langkah 1.</p></div>
        <div class="step-card"><span>02</span><h3>Isi Formulir & Berkas</h3><p>Lengkapi data diri, orang tua/wali, kemampuan, serta unggah pasfoto (JPG) & bukti UKT (PDF) maks. 1 MB.</p></div>
        <div class="step-card"><span>03</span><h3>Tinjau & Kirim</h3><p>Periksa kembali seluruh ringkasan data dan setujui pernyataan sebelum mengirim pendaftaran.</p></div>
        <div class="step-card"><span>04</span><h3>Buat Transaksi Finpay</h3><p>Setelah memilih skema, transaksi dibuat pada Finpay Development dan Anda diarahkan ke Hosted Payment.</p></div>
        <div class="step-card"><span>05</span><h3>Pilih Metode & Bayar</h3><p>Pilih kanal yang diaktifkan untuk merchant Finpay, termasuk VA BTN jika tersedia; bayar sesuai tahap dan tenggat.</p></div>
        <div class="step-card"><span>06</span><h3>Gabung WA & Check-In</h3><p>Setelah berstatus Mukim Resmi, ikuti jadwal check-in dan penempatan kamar sesuai jenis asrama.</p></div>
    </div>
</section>

<section class="section-block" id="faq">
    <div class="section-head">
        <span class="section-kicker">TANYA JAWAB</span>
        <h2>Pertanyaan yang Sering Diajukan (<span class="hl-yellow">FAQ</span>)</h2>
    </div>

    <div class="faq-list">
        <details class="faq-item" open>
            <summary>Bagaimana status pembayaran diverifikasi?</summary>
            <p>Verifikasi pembayaran dilakukan otomatis melalui callback payment gateway kanal Virtual Account BTN tanpa pencocokan laporan manual satu per satu.</p>
        </details>
        <details class="faq-item">
            <summary>Apakah ada pengembalian dana (refund) jika membatalkan pendaftaran?</summary>
            <p>Tidak ada. Seluruh pembayaran yang sudah masuk bersifat non-refundable dan slot yang dilepas tidak dapat dialihkan.</p>
        </details>
        <details class="faq-item">
            <summary>Kapan batas pembayaran pertama dan pelunasan cicilan?</summary>
            <p>Pembayaran pertama wajib masuk maksimal 24 jam sejak mendaftar. Sisa cicilan Rp 3.000.000 wajib lunas paling lambat H-3 sebelum penutupan gelombang.</p>
        </details>
        <details class="faq-item">
            <summary>Bagaimana pembagian kamar dan penempatan mahasantri mukim?</summary>
            <p>Asrama dipisahkan tegas antara Putra dan Putri. Penempatan kamar dilakukan oleh Pengurus setelah mahasantri berstatus Mukim Resmi sesuai kapasitas kamar dan gedung.</p>
        </details>
    </div>
</section>

<section class="section-block">
    <div class="section-head">
        <span class="section-kicker">KONTAK RESMI</span>
        <h2>Hubungi <span class="hl-yellow">Kami</span></h2>
        <p>Layanan informasi panitia penerimaan mahasantri Ma'had Al-Jami'ah UINSA.</p>
    </div>

    <div class="grid-3">
        <div class="contact-card"><strong>Bahtiyar Rifa'i, M.Pd.I</strong><span>Koordinator Asrama Putra</span><small>0857-3158-1321</small></div>
        <div class="contact-card"><strong>Anillah Ilham Akbar, M.Ag</strong><span>Divisi Keuangan & Administrasi</span><small>0852-3333-9956</small></div>
        <div class="contact-card"><strong>Siti Romlah, M.Hum</strong><span>Sekretariat & Kemahasantrian</span><small>0812-3456-7890</small></div>
    </div>
</section>
<?= $this->endSection() ?>