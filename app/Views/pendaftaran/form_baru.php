<?php
$jalur = 'BARU';
$isLama = false;
$labelJalur = 'Mahasantri Baru';
$step = (int) ($step ?? 1);
$pct = (int) round(($step / 6) * 100);
$d = is_array($draft ?? null) ? $draft : [];
$files = is_array($uploadedFiles ?? null) ? $uploadedFiles : [];
$errs = is_array($fileErrors ?? null) ? $fileErrors : [];
$kuotaPenuhInfo = session()->getFlashdata('kuota_penuh_info');
$kuotaRingkasan = is_array($kuota ?? null) ? $kuota : [];

$stepsMeta = [
    1 => ['title' => 'Akses Akun', 'sub' => 'Kredensial login & email'],
    2 => ['title' => 'Data Mahasantri', 'sub' => 'Identitas & prodi kampus'],
    3 => ['title' => 'Data Orang Tua', 'sub' => 'Wali & kontak darurat'],
    4 => ['title' => 'Kemampuan', 'sub' => 'Tahfidz & baca Al-Qur\'an'],
    5 => ['title' => 'Berkas', 'sub' => 'Foto & slip bukti'],
    6 => ['title' => 'Tinjau & Kirim', 'sub' => 'Verifikasi final'],
];
?>
<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<div style="margin-bottom:18px;">
    <span class="badge badge-success" style="margin-bottom:8px;">
        <?= esc($periode['nama_periode'] ?? 'PENERIMAAN MAHASANTRI 2026/2027') ?> • MAHASANTRI BARU
    </span>
    <h1 style="margin:0 0 4px;font-size:28px;">
        Pendaftaran Mahasantri Baru: <span class="title-highlight"><?= esc($stepsMeta[$step]['title']) ?></span>
    </h1>
    <p style="margin:0;color:var(--mahad-muted);font-size:13px;">
        Langkah <?= $step ?> dari 6 — Data draf tersimpan otomatis saat berpindah langkah.
    </p>
</div>

<?php if (!empty($errs)): ?>
    <div class="alert-box alert-danger"
        style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <div>
            <strong>Perhatian: Berkas Belum Berhasil Diproses</strong><br>
            Satu atau lebih berkas belum memenuhi spesifikasi. Periksa kembali berkas sebelum melanjutkan ke tahap tinjauan.
        </div>
        <span class="badge badge-danger"><?= count($errs) ?> BERKAS BERMASALAH</span>
    </div>
<?php endif; ?>

<?php if (is_array($kuotaPenuhInfo)): ?>
    <div class="alert-box alert-danger">
        <strong>Kuota Penuh</strong><br>
        <?= esc($kuotaPenuhInfo['pesan']) ?>
        <div style="margin-top:10px;display:flex;gap:10px;flex-wrap:wrap;">
            <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" class="btn btn-outline">Pilih Jalur Lain</a>
            <a href="<?= site_url('/') ?>" class="btn btn-outline">Kembali ke Beranda</a>
        </div>
    </div>
<?php endif; ?>

<div class="registration-layout" style="display:grid;grid-template-columns:270px 1fr;gap:22px;align-items:start;">
    <div>
        <div class="card-box" style="margin-bottom:14px;">
            <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;margin-bottom:6px;">
                <span>PROGRES FORMULIR</span>
                <span><?= $pct ?>%</span>
            </div>
            <div style="height:6px;background:#e2e8f0;border-radius:999px;overflow:hidden;margin-bottom:14px;">
                <div style="height:100%;width:<?= $pct ?>%;background:var(--mahad-primary);"></div>
            </div>

            <?php foreach ($stepsMeta as $num => $meta):
                $isActive = ($num === $step);
                $isDone = ($num < $step);
                ?>
                <a href="<?= site_url('pendaftaran/formulir/baru?step=' . $num) ?>"
                    style="display:flex;gap:10px;align-items:flex-start;padding:8px 10px;border-radius:8px;margin-bottom:4px;text-decoration:none;background:<?= $isActive ? 'var(--mahad-primary-soft)' : 'transparent' ?>;color:var(--mahad-text);">
                    <span class="badge <?= $isActive ? 'badge-success' : ($isDone ? 'badge-info' : 'badge-neutral') ?>"
                        style="min-width:24px;justify-content:center;"><?= $num ?></span>
                    <div>
                        <div style="font-size:12.5px;font-weight:<?= $isActive ? '700' : '600' ?>;">
                            <?= esc($meta['title']) ?></div>
                        <div style="font-size:11px;color:var(--mahad-muted);"><?= esc($meta['sub']) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card-box" style="font-size:12px;color:var(--mahad-muted);">
            <strong style="color:var(--mahad-text);display:block;margin-bottom:6px;">Ketentuan Singkat</strong>
            <div style="margin-bottom:6px;">• Pasfoto 3x4 (JPG/JPEG, maks. 1 MB) & bukti UKT/diterima UINSA (PDF, maks.
                1 MB).</div>
            <div style="margin-bottom:6px;">• Setelah memilih skema, Anda dapat melanjutkan pembayaran melalui Midtrans
                dan memilih kanal yang tersedia untuk merchant.</div>
            <div>• Kuota Putra (150) & Putri (150) dihitung terpisah.</div>
        </div>
    </div>

    <div class="card-box">
        <?php if ($step < 6): ?>
            <form action="<?= site_url('pendaftaran/simpan-langkah/baru') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="current_step" value="<?= $step ?>">
                <input type="hidden" name="target_step" value="<?= $step + 1 ?>">
                <input type="hidden" name="action" value="next">

                <?php if ($step === 1): ?>
                    <h2 style="margin:0 0 6px;font-size:20px;">Informasi Kredensial Akun</h2>
                    <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 18px;">
                        Pembuatan akses akun berada pada Langkah 1. Pastikan email aktif dan kata sandi mudah diingat namun
                        aman.
                    </p>
                    <?php if (!empty($isLoggedIn)): ?>
                        <div class="alert-box alert-info">
                            Anda sudah masuk menggunakan akun <strong><?= esc($loggedEmail) ?></strong>. Anda dapat langsung
                            melanjutkan ke langkah berikutnya.
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label class="form-label" for="email">Email aktif *</label>
                            <input type="email" id="email" name="email" value="<?= esc((string) ($d['email'] ?? '')) ?>"
                                placeholder="nama@email.com" required class="form-control">
                            <div class="form-hint">Email ini dipakai untuk masuk ke portal. Pastikan email sudah benar.</div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password">Kata sandi *</label>
                            <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" minlength="8"
                                <?= empty($d['password_set']) ? 'required' : '' ?> class="form-control">
                            <div class="form-hint">Minimal 8
                                karakter<?= !empty($d['password_set']) ? ' (sudah tersimpan di sesi saat ini; isi ulang jika ingin mengganti)' : '' ?>.
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password_confirm">Konfirmasi kata sandi *</label>
                            <input type="password" id="password_confirm" name="password_confirm"
                                placeholder="Masukkan kembali kata sandi yang sama persis" minlength="8"
                                <?= empty($d['password_set']) ? 'required' : '' ?> class="form-control">
                        </div>
                    <?php endif; ?>

                <?php elseif ($step === 2): ?>
                    <h2 style="margin:0 0 6px;font-size:20px;">Data Mahasantri Baru</h2>
                    <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 18px;">
                        Lengkapi identitas diri, pilihan jenis kelamin/asrama (Putra atau Putri), serta data akademik UINSA.
                    </p>
                    <div class="grid-2 mb-12">
                        <?php foreach (['PUTRA', 'PUTRI'] as $asrama):
                            $slot = $kuotaRingkasan[$jalur . '_' . $asrama] ?? ['jumlah_kuota' => 0, 'terpakai' => 0, 'sisa' => 0, 'persentase_terisi' => 0];
                            $persen = min(100, max(0, (int) $slot['persentase_terisi']));
                            ?>
                            <div class="summary-box">
                                <div class="flex-between">
                                    <strong>Kuota <?= ucfirst(strtolower($asrama)) ?></strong>
                                    <span class="muted-sm"><?= $persen ?>%</span>
                                </div>
                                <div class="muted-sm">Total <?= (int) $slot['jumlah_kuota'] ?> • Terisi
                                    <?= (int) $slot['terpakai'] ?> • Sisa <?= (int) $slot['sisa'] ?></div>
                                <div class="progress-bar mt-12" role="progressbar"
                                    aria-label="<?= esc('Kuota ' . strtolower($asrama) . ' terpakai') ?>" aria-valuemin="0"
                                    aria-valuemax="100" aria-valuenow="<?= $persen ?>">
                                    <div class="progress-fill" style="width:<?= $persen ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="nama_lengkap">Nama lengkap *</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap"
                                value="<?= esc((string) ($d['nama_lengkap'] ?? '')) ?>" required class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="jenis_asrama">Jenis kelamin / kategori asrama *</label>
                            <select id="jenis_asrama" name="jenis_asrama" required class="form-select">
                                <option value="">-- Pilih Jenis Kelamin --</option>
                                <option value="PUTRA" <?= strtoupper((string) ($d['jenis_asrama'] ?? '')) === 'PUTRA' ? 'selected' : '' ?>>Putra (Asrama Putra)</option>
                                <option value="PUTRI" <?= strtoupper((string) ($d['jenis_asrama'] ?? '')) === 'PUTRI' ? 'selected' : '' ?>>Putri (Asrama Putri)</option>
                            </select>
                        </div>
                    </div>
                    <?php
                    $opsiJalurMasuk = ['SNBT', 'SPAN PTKIN', 'SNBP', 'UM PTKIN', 'MANDIRI', 'MANDIRI PRESTASI'];
                    $jalurTersimpan = trim((string) ($d['jalur_masuk'] ?? ''));
                    $pilihanJalur = (string) ($d['jalur_masuk_pilihan'] ?? '');
                    $jalurLain = (string) ($d['jalur_masuk_lainnya'] ?? '');
                    if ($pilihanJalur === '' && $jalurTersimpan !== '' && $jalurTersimpan !== 'SNBP / SNBT / Mandiri') {
                        if (in_array($jalurTersimpan, $opsiJalurMasuk, true)) {
                            $pilihanJalur = $jalurTersimpan;
                        } else {
                            $pilihanJalur = 'LAINNYA';
                            $jalurLain = $jalurTersimpan;
                        }
                    }
                    ?>
                    <div class="form-group">
                        <label class="form-label" for="jalur_masuk_pilihan">Jalur masuk UINSA *</label>
                        <select id="jalur_masuk_pilihan" name="jalur_masuk_pilihan" required class="form-select">
                            <option value="">-- Pilih Jalur Masuk --</option>
                            <?php foreach ($opsiJalurMasuk as $opsi): ?>
                                <option value="<?= esc($opsi) ?>" <?= $pilihanJalur === $opsi ? 'selected' : '' ?>><?= esc($opsi) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="LAINNYA" <?= $pilihanJalur === 'LAINNYA' ? 'selected' : '' ?>>Yang lain</option>
                        </select>
                    </div>
                    <div class="form-group" id="jalur_lain_wrap"
                        style="<?= $pilihanJalur === 'LAINNYA' ? '' : 'display:none;' ?>">
                        <label class="form-label" for="jalur_masuk_lainnya">Tuliskan jalur masuk Anda *</label>
                        <input type="text" id="jalur_masuk_lainnya" name="jalur_masuk_lainnya" maxlength="50"
                            value="<?= esc($jalurLain) ?>" <?= $pilihanJalur === 'LAINNYA' ? 'required' : '' ?>
                            class="form-control">
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="tempat_lahir">Tempat lahir *</label>
                            <input type="text" id="tempat_lahir" name="tempat_lahir"
                                value="<?= esc((string) ($d['tempat_lahir'] ?? '')) ?>" required class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="tgl_lahir">Tanggal lahir *</label>
                            <input type="date" id="tgl_lahir" name="tgl_lahir" min="<?= \App\Libraries\Waktu::sekarang()->modify('-46 years +1 day')->format('Y-m-d') ?>" max="<?= \App\Libraries\Waktu::sekarang()->modify('-15 years')->format('Y-m-d') ?>"
                                value="<?= esc((string) ($d['tgl_lahir'] ?? '')) ?>" required class="form-control">
                        </div>
                    </div>
                    <div class="grid-2">
                        <?php
                        $opsiFakultas = config('Fakultas')->daftar;
                        $fakultasTersimpan = trim((string) ($d['fakultas'] ?? ''));
                        ?>
                        <div class="form-group">
                            <label class="form-label" for="fakultas">Fakultas *</label>
                            <select id="fakultas" name="fakultas" required class="form-select">
                                <option value="">-- Pilih Fakultas --</option>
                                <?php foreach ($opsiFakultas as $opsi): ?>
                                    <option value="<?= esc($opsi) ?>" <?= $fakultasTersimpan === $opsi ? 'selected' : '' ?>>
                                        <?= esc($opsi) ?></option>
                                <?php endforeach; ?>
                                <?php if ($fakultasTersimpan !== '' && !in_array($fakultasTersimpan, $opsiFakultas, true)): ?>
                                    <?php /* Draf lama yang diketik manual: tetap ditampilkan agar tidak hilang */ ?>
                                    <option value="<?= esc($fakultasTersimpan) ?>" selected><?= esc($fakultasTersimpan) ?></option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="program_studi">Program studi *</label>
                            <input type="text" id="program_studi" name="program_studi"
                                value="<?= esc((string) ($d['program_studi'] ?? '')) ?>" required class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="no_whatsapp">Nomor WhatsApp aktif *</label>
                        <input type="text" id="no_whatsapp" name="no_whatsapp"
                            value="<?= esc((string) ($d['no_whatsapp'] ?? '')) ?>" placeholder="08xxxxxxxxxx" required
                            class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="alamat_domisili">Alamat domisili asal *</label>
                        <textarea id="alamat_domisili" name="alamat_domisili" rows="2" required
                            class="form-control"><?= esc((string) ($d['alamat_domisili'] ?? '')) ?></textarea>
                    </div>

                <?php elseif ($step === 3): ?>
                    <h2 style="margin:0 0 6px;font-size:20px;">Data Orang Tua / Wali</h2>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="nama_ayah">Nama ayah *</label>
                            <input type="text" id="nama_ayah" name="nama_ayah"
                                value="<?= esc((string) ($d['nama_ayah'] ?? '')) ?>" required class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pekerjaan_ayah">Pekerjaan ayah *</label>
                            <input type="text" id="pekerjaan_ayah" name="pekerjaan_ayah"
                                value="<?= esc((string) ($d['pekerjaan_ayah'] ?? '')) ?>" required class="form-control">
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="nama_ibu">Nama ibu *</label>
                            <input type="text" id="nama_ibu" name="nama_ibu" value="<?= esc((string) ($d['nama_ibu'] ?? '')) ?>"
                                required class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pekerjaan_ibu">Pekerjaan ibu *</label>
                            <input type="text" id="pekerjaan_ibu" name="pekerjaan_ibu"
                                value="<?= esc((string) ($d['pekerjaan_ibu'] ?? '')) ?>" required class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            <input type="checkbox" id="sama_alamat" name="sama_dengan_alamat_mahasantri" value="1" <?= !empty($d['sama_dengan_alamat_mahasantri']) ? 'checked' : '' ?>>
                            Alamat orang tua sama dengan alamat mahasantri
                        </label>
                        <small class="form-hint">Jika dicentang, alamat orang tua otomatis memakai alamat domisili yang sudah
                            Anda isi sebelumnya.</small>
                    </div>
                    <div class="form-group" id="alamat_ortu_wrap"
                        style="<?= !empty($d['sama_dengan_alamat_mahasantri']) ? 'display:none;' : '' ?>">
                        <label class="form-label" for="alamat_orang_tua">Alamat orang tua / wali *</label>
                        <textarea id="alamat_orang_tua" name="alamat_orang_tua" rows="2" class="form-control"
                            <?= empty($d['sama_dengan_alamat_mahasantri']) ? 'required' : '' ?>><?= esc((string) ($d['alamat_orang_tua'] ?? '')) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="no_whatsapp_wali">Nomor WhatsApp orang tua / wali (kontak darurat)
                            *</label>
                        <input type="text" id="no_whatsapp_wali" name="no_whatsapp_wali"
                            value="<?= esc((string) ($d['no_whatsapp_wali'] ?? '')) ?>" required class="form-control">
                    </div>

                <?php elseif ($step === 4): ?>
                    <h2 style="margin:0 0 6px;font-size:20px;">Kemampuan Bahasa, Al-Qur'an & Prestasi</h2>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="bahasa_arab">Kemampuan Bahasa Arab *</label>
                            <select id="bahasa_arab" name="bahasa_arab" required class="form-select">
                                <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= ($d['bahasa_arab'] ?? 'Cukup') === $opt ? 'selected' : '' ?>>
                                        <?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="bahasa_inggris">Kemampuan Bahasa Inggris *</label>
                            <select id="bahasa_inggris" name="bahasa_inggris" required class="form-select">
                                <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= ($d['bahasa_inggris'] ?? 'Cukup') === $opt ? 'selected' : '' ?>>
                                        <?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="baca_alquran">Kemampuan baca Al-Qur'an *</label>
                            <select id="baca_alquran" name="baca_alquran" required class="form-select">
                                <?php foreach (['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'] as $opt): ?>
                                    <option value="<?= $opt ?>" <?= ($d['baca_alquran'] ?? 'Baik') === $opt ? 'selected' : '' ?>>
                                        <?= $opt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="hafalan_alquran">Hafalan Al-Qur'an *</label>
                            <input type="text" id="hafalan_alquran" name="hafalan_alquran"
                                value="<?= esc((string) ($d['hafalan_alquran'] ?? 'Juz 30')) ?>" required class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="prestasi">Prestasi / pengalaman pendukung (opsional)</label>
                        <textarea id="prestasi" name="prestasi" rows="3"
                            class="form-control"><?= esc((string) ($d['prestasi'] ?? '')) ?></textarea>
                    </div>

                <?php elseif ($step === 5): ?>
                    <h2 style="margin:0 0 6px;font-size:20px;">Unggah Berkas & Status Beasiswa</h2>
                    <div class="form-group">
                        <label class="form-label" for="status_beasiswa">Status kepesertaan beasiswa kuliah *</label>
                        <select id="status_beasiswa" name="status_beasiswa" required class="form-select">
                            <option value="Non Beasiswa" <?= ($d['status_beasiswa'] ?? 'Non Beasiswa') === 'Non Beasiswa' ? 'selected' : '' ?>>Non Beasiswa</option>
                            <option value="Beasiswa" <?= ($d['status_beasiswa'] ?? '') === 'Beasiswa' ? 'selected' : '' ?>>Beasiswa
                            </option>
                        </select>
                    </div>
                    <div class="card-box"
                        style="margin-bottom:14px;<?= isset($errs['pasfoto']) ? 'border-color:var(--mahad-danger);background:var(--mahad-danger-soft);' : '' ?>">
                        <label class="form-label" for="pasfoto">Pasfoto 3x4 Resmi Calon Mahasantri * (JPG/JPEG, maks. 1
                            MB)</label>
                        <?php if (isset($errs['pasfoto'])): ?>
                            <div class="alert-box alert-danger" style="margin-bottom:10px;">
                                <strong><?= esc($errs['pasfoto']['pesan']) ?></strong><br>
                                <span style="font-size:12px;">Berkas: <code><?= esc($errs['pasfoto']['nama_file']) ?></code>
                                    (<?= esc($errs['pasfoto']['ukuran_mb']) ?> MB)</span>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="pasfoto" name="pasfoto" accept=".jpg,.jpeg,image/jpeg" class="form-control">
                        <?php if (!empty($files['pasfoto'])): ?>
                            <div class="form-hint">Berkas tersimpan: <strong><?= esc($files['pasfoto']['nama_file']) ?></strong>
                                (<?= (int) $files['pasfoto']['ukuran_kb'] ?> KB)</div>
                        <?php endif; ?>
                    </div>
                    <div class="card-box"
                        style="<?= isset($errs['bukti_ukt']) ? 'border-color:var(--mahad-danger);background:var(--mahad-danger-soft);' : '' ?>">
                        <label class="form-label" for="bukti_ukt">Bukti Pembayaran UKT / Bukti Diterima di UINSA * (PDF, maks. 1
                            MB)</label>
                        <?php if (isset($errs['bukti_ukt'])): ?>
                            <div class="alert-box alert-danger" style="margin-bottom:10px;">
                                <strong><?= esc($errs['bukti_ukt']['pesan']) ?></strong><br>
                                <span style="font-size:12px;">Berkas: <code><?= esc($errs['bukti_ukt']['nama_file']) ?></code>
                                    (<?= esc($errs['bukti_ukt']['ukuran_mb']) ?> MB)</span>
                            </div>
                        <?php endif; ?>
                        <input type="file" id="bukti_ukt" name="bukti_ukt" accept=".pdf,application/pdf" class="form-control">
                        <?php if (!empty($files['bukti_ukt'])): ?>
                            <div class="form-hint">Berkas tersimpan: <strong><?= esc($files['bukti_ukt']['nama_file']) ?></strong>
                                (<?= (int) $files['bukti_ukt']['ukuran_kb'] ?> KB)</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div
                    style="display:flex;justify-content:space-between;align-items:center;margin-top:22px;padding-top:16px;border-top:1px solid var(--mahad-border);">
                    <?php if ($step > 1): ?>
                        <a href="<?= site_url('pendaftaran/formulir/baru?step=' . ($step - 1)) ?>" class="btn btn-outline">←
                            Kembali</a>
                    <?php else: ?>
                        <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" class="btn btn-outline">← Pilih Jalur</a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary">Simpan & Lanjut →</button>
                </div>
            </form>
        <?php else: ?>
            <h2 style="margin:0 0 6px;font-size:20px;">Tinjau & Kirim Pendaftaran Mahasantri Baru</h2>
            <div class="card-box" style="background:#f8fafc;margin-bottom:14px;">
                <div class="grid-2" style="font-size:13px;gap:10px;">
                    <div><strong>Jalur:</strong> Mahasantri Baru</div>
                    <div><strong>Jenis Asrama:</strong> <?= esc(strtoupper((string) ($d['jenis_asrama'] ?? '-'))) ?></div>
                    <div><strong>Email Akun:</strong> <?= esc((string) ($d['email'] ?? $loggedEmail ?? '-')) ?></div>
                    <div><strong>Nama Lengkap:</strong> <?= esc((string) ($d['nama_lengkap'] ?? '-')) ?></div>
                    <div><strong>Jalur Masuk:</strong> <?= esc((string) ($d['jalur_masuk'] ?? '-')) ?></div>
                    <div><strong>Fakultas / Prodi:</strong> <?= esc((string) ($d['fakultas'] ?? '-')) ?> /
                        <?= esc((string) ($d['program_studi'] ?? '-')) ?></div>
                    <div><strong>No. WhatsApp:</strong> <?= esc((string) ($d['no_whatsapp'] ?? '-')) ?></div>
                    <div><strong>Status Beasiswa:</strong> <?= esc((string) ($d['status_beasiswa'] ?? 'Non Beasiswa')) ?>
                    </div>
                    <div><strong>Pasfoto 3x4:</strong>
                        <?= esc((string) ($files['pasfoto']['nama_file'] ?? 'Belum diunggah')) ?></div>
                    <div><strong>Bukti UKT / UINSA:</strong>
                        <?= esc((string) ($files['bukti_ukt']['nama_file'] ?? 'Belum diunggah')) ?></div>
                </div>
            </div>
            <form action="<?= site_url('pendaftaran/kirim/baru') ?>" method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" style="font-weight:500;">
                        <input type="checkbox" name="setuju_pernyataan" value="1" required>
                        Saya menyatakan data yang diisikan adalah benar, memahami bahwa pembayaran pertama wajib dalam 24
                        jam, dan seluruh pembayaran yang masuk bersifat <strong>non-refundable</strong>.
                    </label>
                </div>
                <div
                    style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;padding-top:16px;border-top:1px solid var(--mahad-border);">
                    <a href="<?= site_url('pendaftaran/formulir/baru?step=5') ?>" class="btn btn-outline">← Kembali ke
                        Berkas</a>
                    <button type="submit" class="btn btn-primary">Kirim Pendaftaran & Terbitkan VA →</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        var pilih = document.getElementById('jalur_masuk_pilihan');
        var wrap = document.getElementById('jalur_lain_wrap');
        var lain = document.getElementById('jalur_masuk_lainnya');
        if (pilih && wrap && lain) {
            var ubahJalur = function () {
                var aktif = pilih.value === 'LAINNYA';
                wrap.style.display = aktif ? '' : 'none';
                lain.required = aktif;
                if (!aktif) { lain.value = ''; }
            };
            pilih.addEventListener('change', ubahJalur);
            ubahJalur();
        }

        var sama = document.getElementById('sama_alamat');
        var ortu = document.getElementById('alamat_ortu_wrap');
        var teks = document.getElementById('alamat_orang_tua');
        if (sama && ortu && teks) {
            var aturAlamat = function () {
                ortu.style.display = sama.checked ? 'none' : '';
                teks.required = !sama.checked;
            };
            sama.addEventListener('change', aturAlamat);
            aturAlamat();
        }
    })();
</script>
<?= $this->endSection() ?>