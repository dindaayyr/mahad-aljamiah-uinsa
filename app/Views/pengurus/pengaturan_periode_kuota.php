<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Pengaturan Periode & Kuota</h1>
        <p class="muted">Kelola status gelombang pendaftaran dan alokasi kuota per kategori serta jenis kelamin (Putra/Putri).</p>
    </div>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/pengaturan') ?>" method="get" class="filter-bar">
        <label for="pilih_periode_atur"><strong>Pilih Gelombang / Periode:</strong></label>
        <select id="pilih_periode_atur" name="periode_id" class="select-compact" onchange="this.form.submit()">
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= ($periodeAktif && (int) $periodeAktif['id_periode'] === (int) $p['id_periode']) ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?> (<?= esc(str_replace('_', ' ', (string) ($p['status_tampilan'] ?? $p['status_periode']))) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($periodeAktif): ?>
    <?php
    $kuotaKosong = ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0];
    $bp = $kuotaInfo['BARU_PUTRA'] ?? $kuotaKosong;
    $bi = $kuotaInfo['BARU_PUTRI'] ?? $kuotaKosong;
    $lp = $kuotaInfo['LAMA_PUTRA'] ?? $kuotaKosong;
    $li = $kuotaInfo['LAMA_PUTRI'] ?? $kuotaKosong;
    ?>
    <form action="<?= base_url('/pengurus/pengaturan/simpan') ?>" method="post" class="card-box">
        <?= csrf_field() ?>
        <input type="hidden" name="id_periode" value="<?= (int) $periodeAktif['id_periode'] ?>">

        <div class="flex-between mb-16">
            <div>
                <h3><?= esc((string) $periodeAktif['nama_periode']) ?></h3>
                <p class="muted-sm">
                    Status tampilan: <strong><?= esc(str_replace('_', ' ', (string) $periodeAktif['status_tampilan'])) ?></strong> •
                    Kapasitas Gedung: <strong>Putra <?= (int) $kapPutra ?></strong> • <strong>Putri <?= (int) $kapPutri ?></strong> •
                    Batas Maksimal Mahasantri Lama: <strong><?= (int) ($periodeAktif['kuota_maks_lama'] ?? 0) ?> orang</strong>
                </p>
                <p class="muted-sm" style="margin-top:4px;color:var(--mahad-warning, #b45309);">
                    <strong>Sistem Kuota Gabungan:</strong> Angka "terpakai" mencakup seluruh pendaftar aktif (asli dan simulasi: status TERDAFTAR, SLOT_TENTATIF, LUNAS, MUKIM_RESMI) dari SEMUA gelombang sebelumnya + gelombang ini.
                    Kapasitas yang ditetapkan adalah kapasitas total penerimaan tahun ajaran ini.
                </p>
            </div>
            <div class="form-group">
                <label for="status_periode">Status Periode</label>
                <select id="status_periode" name="status_periode" class="select-compact">
                    <option value="BELUM_DIBUKA" <?= $periodeAktif['status_periode'] === 'BELUM_DIBUKA' ? 'selected' : '' ?>>BELUM DIBUKA</option>
                    <option value="DIBUKA" <?= $periodeAktif['status_periode'] === 'DIBUKA' ? 'selected' : '' ?>>DIBUKA</option>
                    <option value="DITUTUP" <?= $periodeAktif['status_periode'] === 'DITUTUP' ? 'selected' : '' ?>>DITUTUP (Tetapkan Mukim Resmi)</option>
                </select>
            </div>
        </div>

        <div class="grid-2 mb-16">
            <div class="card-metric">
                <span class="badge-soft">MAHASANTRI BARU • PUTRA</span>
                <div class="form-group mt-8">
                    <label for="kuota_baru_putra">Jumlah Kuota Baru Putra</label>
                    <input type="number" id="kuota_baru_putra" name="kuota_baru_putra" min="<?= (int) $bp['terpakai'] ?>" value="<?= (int) $bp['jumlah_kuota'] ?>" required>
                    <small class="hint">Terpakai gabungan: <strong><?= (int) $bp['terpakai'] ?></strong> (G-I: <?= (int) ($bp['terpakai_sebelumnya'] ?? 0) ?> + G-II: <?= (int) ($bp['terpakai_periode_ini'] ?? 0) ?>) • Sisa: <?= (int) $bp['sisa'] ?> • <?= (int) $bp['persentase_terisi'] ?>%</small>
                    <div class="progress-bar" role="progressbar" aria-label="Kuota baru putra terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $bp['persentase_terisi'] ?>">
                        <div class="progress-fill" style="width:<?= (int) $bp['persentase_terisi'] ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-soft">MAHASANTRI BARU • PUTRI</span>
                <div class="form-group mt-8">
                    <label for="kuota_baru_putri">Jumlah Kuota Baru Putri</label>
                    <input type="number" id="kuota_baru_putri" name="kuota_baru_putri" min="<?= (int) $bi['terpakai'] ?>" value="<?= (int) $bi['jumlah_kuota'] ?>" required>
                    <small class="hint">Terpakai gabungan: <strong><?= (int) $bi['terpakai'] ?></strong> (G-I: <?= (int) ($bi['terpakai_sebelumnya'] ?? 0) ?> + G-II: <?= (int) ($bi['terpakai_periode_ini'] ?? 0) ?>) • Sisa: <?= (int) $bi['sisa'] ?> • <?= (int) $bi['persentase_terisi'] ?>%</small>
                    <div class="progress-bar" role="progressbar" aria-label="Kuota baru putri terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $bi['persentase_terisi'] ?>">
                        <div class="progress-fill" style="width:<?= (int) $bi['persentase_terisi'] ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-gray">MAHASANTRI LAMA • PUTRA</span>
                <div class="form-group mt-8">
                    <label for="kuota_lama_putra">Jumlah Kuota Lama Putra</label>
                    <input type="number" id="kuota_lama_putra" name="kuota_lama_putra" min="<?= (int) $lp['terpakai'] ?>" value="<?= (int) $lp['jumlah_kuota'] ?>" required>
                    <small class="hint">Terpakai gabungan: <strong><?= (int) $lp['terpakai'] ?></strong> (G-I: <?= (int) ($lp['terpakai_sebelumnya'] ?? 0) ?> + G-II: <?= (int) ($lp['terpakai_periode_ini'] ?? 0) ?>) • Sisa: <?= (int) $lp['sisa'] ?> • <?= (int) $lp['persentase_terisi'] ?>%</small>
                    <div class="progress-bar" role="progressbar" aria-label="Kuota lama putra terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $lp['persentase_terisi'] ?>">
                        <div class="progress-fill" style="width:<?= (int) $lp['persentase_terisi'] ?>%;"></div>
                    </div>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-gray">MAHASANTRI LAMA • PUTRI</span>
                <div class="form-group mt-8">
                    <label for="kuota_lama_putri">Jumlah Kuota Lama Putri</label>
                    <input type="number" id="kuota_lama_putri" name="kuota_lama_putri" min="<?= (int) $li['terpakai'] ?>" value="<?= (int) $li['jumlah_kuota'] ?>" required>
                    <small class="hint">Terpakai gabungan: <strong><?= (int) $li['terpakai'] ?></strong> (G-I: <?= (int) ($li['terpakai_sebelumnya'] ?? 0) ?> + G-II: <?= (int) ($li['terpakai_periode_ini'] ?? 0) ?>) • Sisa: <?= (int) $li['sisa'] ?> • <?= (int) $li['persentase_terisi'] ?>%</small>
                    <div class="progress-bar" role="progressbar" aria-label="Kuota lama putri terpakai" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) $li['persentase_terisi'] ?>">
                        <div class="progress-fill" style="width:<?= (int) $li['persentase_terisi'] ?>%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Pengaturan Kuota & Periode</button>
    </form>

    <!-- Form Pengaturan Tanggal Periode -->
    <div class="card-box mt-16">
        <h3 style="margin:0 0 4px;">Pengaturan Tanggal Periode</h3>
        <p class="muted-sm mb-16">Ubah tanggal buka, tutup, dan batas pelunasan. Perubahan tanggal tidak mempengaruhi kuota gabungan yang sudah dihitung.</p>

        <form action="<?= base_url('/pengurus/pengaturan/simpan-tanggal') ?>" method="post" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" name="id_periode" value="<?= (int) $periodeAktif['id_periode'] ?>">

            <div class="grid-2">
                <div class="form-group">
                    <label for="tgl_buka_edit">Tanggal Buka Pendaftaran <span class="req">*</span></label>
                    <input type="date" id="tgl_buka_edit" name="tgl_buka" value="<?= esc((string) $periodeAktif['tgl_buka']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="tgl_tutup_edit">Tanggal Tutup Pendaftaran <span class="req">*</span></label>
                    <input type="date" id="tgl_tutup_edit" name="tgl_tutup" value="<?= esc((string) $periodeAktif['tgl_tutup']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="tgl_buka_bayar_edit">Tanggal Buka Pembayaran <span class="req">*</span></label>
                    <input type="date" id="tgl_buka_bayar_edit" name="tgl_buka_pembayaran" value="<?= esc((string) $periodeAktif['tgl_buka_pembayaran']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="tgl_tutup_bayar_edit">Tanggal Tutup Pembayaran <span class="req">*</span></label>
                    <input type="date" id="tgl_tutup_bayar_edit" name="tgl_tutup_pembayaran" value="<?= esc((string) $periodeAktif['tgl_tutup_pembayaran']) ?>" required>
                </div>
            </div>
            <div class="form-group" style="max-width:320px;">
                <label for="tgl_tenggat_edit">Batas Pelunasan (H-3) <span class="req">*</span></label>
                <input type="date" id="tgl_tenggat_edit" name="tgl_tenggat_pelunasan" value="<?= esc((string) $periodeAktif['tgl_tenggat_pelunasan']) ?>" required>
            </div>
            <div class="form-group">
                <label for="link_wa_edit">Link Grup WhatsApp</label>
                <input type="url" id="link_wa_edit" name="link_grup_wa" value="<?= esc((string) ($periodeAktif['link_grup_wa'] ?? '')) ?>" placeholder="https://chat.whatsapp.com/...">
            </div>
            <button type="submit" class="btn btn-outline">Simpan Tanggal Periode</button>
        </form>
    </div>

<?php endif; ?>

<!-- Form Tambah Periode Baru -->
<div class="card-box mt-16">
    <h3 style="margin:0 0 4px;">Tambah Periode/Gelombang Baru</h3>
    <p class="muted-sm mb-16">Menambahkan gelombang baru akan menyalin kuota dari gelombang terakhir. Kuota gabungan tetap berlaku lintas gelombang.</p>

    <form action="<?= base_url('/pengurus/pengaturan/tambah-periode') ?>" method="post" class="form-stack">
        <?= csrf_field() ?>
        <div class="grid-2">
            <div class="form-group">
                <label for="tahun_ajaran_baru">Tahun Ajaran <span class="req">*</span></label>
                <input type="text" id="tahun_ajaran_baru" name="tahun_ajaran" value="2026/2027" placeholder="misal: 2026/2027" required>
            </div>
            <div class="form-group">
                <label for="nama_periode_baru">Nama Periode <span class="req">*</span></label>
                <input type="text" id="nama_periode_baru" name="nama_periode" placeholder="misal: Gelombang III" required>
            </div>
            <div class="form-group">
                <label for="tgl_buka_baru">Tanggal Buka <span class="req">*</span></label>
                <input type="date" id="tgl_buka_baru" name="tgl_buka" required>
            </div>
            <div class="form-group">
                <label for="tgl_tutup_baru">Tanggal Tutup <span class="req">*</span></label>
                <input type="date" id="tgl_tutup_baru" name="tgl_tutup" required>
            </div>
        </div>
        <div class="form-group" style="max-width:320px;">
            <label for="tgl_tenggat_baru">Batas Pelunasan <span class="req">*</span></label>
            <input type="date" id="tgl_tenggat_baru" name="tgl_tenggat_pelunasan" required>
        </div>

        <?php $hasPeriodeAcuan = ! empty($periodes); ?>
        <div class="grid-3 mt-8">
            <div class="form-group">
                <label for="biaya_total_baru">Biaya Total (Rp) <?= $hasPeriodeAcuan ? '<small class="muted">(opsional)</small>' : '<span class="req">*</span>' ?></label>
                <input type="number" id="biaya_total_baru" name="biaya_total" min="0" value="<?= esc(old('biaya_total', '')) ?>" placeholder="<?= $hasPeriodeAcuan ? 'Salin dari acuan' : 'Contoh: 8000000' ?>" <?= $hasPeriodeAcuan ? '' : 'required' ?>>
            </div>
            <div class="form-group">
                <label for="biaya_dp_baru">DP Minimal (Rp) <?= $hasPeriodeAcuan ? '<small class="muted">(opsional)</small>' : '<span class="req">*</span>' ?></label>
                <input type="number" id="biaya_dp_baru" name="biaya_dp_minimal" min="0" value="<?= esc(old('biaya_dp_minimal', '')) ?>" placeholder="<?= $hasPeriodeAcuan ? 'Salin dari acuan' : 'Contoh: 5000000' ?>" <?= $hasPeriodeAcuan ? '' : 'required' ?>>
            </div>
            <div class="form-group">
                <label for="kuota_maks_lama_baru">Maks. Santri Lama <?= $hasPeriodeAcuan ? '<small class="muted">(opsional, maks 40)</small>' : '<span class="req">*</span>' ?></label>
                <input type="number" id="kuota_maks_lama_baru" name="kuota_maks_lama" min="0" max="40" value="<?= esc(old('kuota_maks_lama', '')) ?>" placeholder="<?= $hasPeriodeAcuan ? 'Salin (maks 40)' : 'Maks 40' ?>" <?= $hasPeriodeAcuan ? '' : 'required' ?>>
            </div>
        </div>

        <button type="submit" class="btn btn-outline">Tambah Periode Baru</button>
    </form>
</div>
<?= $this->endSection() ?>