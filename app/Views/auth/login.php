<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$session = session();
$authFailed = (bool) $session->getFlashdata('auth_failed');
$errMsg = (string) ($session->getFlashdata('error') ?? '');
?>
<div style="max-width:920px;margin:12px auto;">
    <div class="login-layout" style="display:grid;grid-template-columns:0.95fr 1.15fr;background:#ffffff;border:1px solid var(--mahad-border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-md);">
        <div style="background:var(--mahad-primary);color:#ffffff;padding:32px 28px;display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <span class="badge" style="background:rgba(255,255,255,0.14);color:#ffffff;margin-bottom:14px;">Pusat Ma'had Al-Jami'ah</span>
                <h2 style="margin:0 0 8px;font-size:22px;line-height:1.25;color:#ffffff;">Sistem Informasi Manajemen Pendaftaran & Pembayaran Mahasantri</h2>
                <p style="margin:0 0 22px;font-size:12.5px;opacity:0.85;font-style:italic;">"Mahasantri Berdikari, Mahasantri Berprestasi"</p>
                <div style="font-size:12.5px;line-height:1.7;opacity:0.92;">
                    <div style="margin-bottom:8px;">• Kode VA dan pengingat pelunasan tampil di portal Anda</div>
                    <div style="margin-bottom:8px;">• Status pembayaran diperbarui otomatis</div>
                    <div>• Hak akses dibatasi sesuai peran (Mahasantri / Pengurus)</div>
                </div>
            </div>
            <div style="font-size:11.5px;opacity:0.75;margin-top:24px;">UIN Sunan Ampel Surabaya</div>
        </div>

        <div style="padding:32px 30px;">
            <h1 style="margin:0 0 6px;font-size:24px;">Masuk</h1>
            <p style="margin:0 0 18px;color:var(--mahad-muted);font-size:13px;">Gunakan email aktif dan kata sandi Anda.</p>

            <?php if ($authFailed && $errMsg !== ''): ?>
                <div class="alert-box alert-danger">
                    <strong>Autentikasi Gagal</strong><br>
                    <?= esc($errMsg) ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('login') ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="email">Email aktif *</label>
                    <input type="email" id="email" name="email" value="<?= esc(old('email')) ?>" placeholder="nama@email.com" required class="form-control" style="<?= $authFailed ? 'border-color:var(--mahad-danger);' : '' ?>">
                    <div class="form-hint">Gunakan email aktif yang Anda daftarkan.</div>
                </div>

                <div class="form-group">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <label class="form-label" for="password" style="margin:0;">Kata sandi *</label>
                        <a href="<?= site_url('lupa-password') ?>" style="font-size:12px;font-weight:600;">Lupa kata sandi?</a>
                    </div>
                    <div style="position:relative;">
                        <input type="password" id="password" name="password" placeholder="Masukkan kata sandi Anda" required class="form-control" style="padding-right:42px;<?= $authFailed ? 'border-color:var(--mahad-danger);' : '' ?>">
                        <button type="button" data-toggle-password="#password" aria-label="Tampilkan kata sandi" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--mahad-muted);font-size:12px;">Lihat</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;padding:11px 16px;margin-top:6px;">Masuk →</button>
            </form>

            <div style="margin-top:18px;font-size:13px;color:var(--mahad-muted);">
                Belum mendaftar? <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" style="font-weight:600;">Daftar Sekarang ›</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>