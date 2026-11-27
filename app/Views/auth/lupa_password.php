<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<div class="grid-2" style="max-width:960px;margin:12px auto;">
    <div class="card-box">
        <span class="badge badge-success" style="margin-bottom:10px;">State 1: Formulir Pengajuan</span>
        <h1 style="margin:0 0 8px;font-size:24px;">Atur Ulang <span class="title-highlight">Kata Sandi</span></h1>
        <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 18px;">
            Masukkan email aktif yang terdaftar saat registrasi. Kami akan mengirimkan tautan untuk membuat kata sandi baru.
        </p>

        <form action="<?= site_url('lupa-password') ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="reset_email">Email aktif *</label>
                <input type="email" id="reset_email" name="email" value="<?= esc(old('email', (string) ($sentEmail ?? ''))) ?>" placeholder="nama@email.com" required class="form-control">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;">Kirim Tautan →</button>
        </form>

        <div style="margin-top:16px;font-size:13px;">
            <a href="<?= site_url('login') ?>">← Kembali ke Masuk</a>
        </div>
    </div>

    <div class="card-box">
        <span class="badge badge-success" style="margin-bottom:10px;">State 2: Tautan Email Terkirim</span>
        <h2 style="margin:0 0 8px;font-size:22px;">Atur Ulang <span class="title-highlight">Kata Sandi</span></h2>
        <?php if (! empty($sentEmail)): ?>
            <div class="alert-box alert-success" style="margin-top:12px;">
                Tautan telah dikirim ke <strong><?= esc($sentEmail) ?></strong>. Periksa kotak masuk dan folder spam.
            </div>
            <?php if (! empty($resetLink)): ?>
                <div class="alert-box alert-info" style="font-size:12px;">
                    <strong>Mode Lokal (Non-Production):</strong> <a href="<?= esc($resetLink) ?>"><?= esc($resetLink) ?></a>
                </div>
            <?php endif; ?>
            <a href="<?= site_url('login') ?>" class="btn btn-primary" style="width:100%;">Kembali ke Masuk</a>
        <?php else: ?>
            <p style="color:var(--mahad-muted);font-size:13px;">
                Setelah Anda mengirimkan alamat email terdaftar, konfirmasi pengiriman tautan akan tampil di bagian ini.
            </p>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>