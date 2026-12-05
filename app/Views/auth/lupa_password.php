<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<div class="card-box" style="max-width:520px;margin:20px auto;">
    <h1 style="margin:0 0 8px;font-size:24px;">Atur Ulang <span class="title-highlight">Kata Sandi</span></h1>
    <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 18px;">
        Untuk memastikan ini benar-benar Anda, isi data yang sama dengan saat mendaftar.
        Jika ketiganya cocok, Anda langsung dapat membuat kata sandi baru.
    </p>

    <form action="<?= site_url('lupa-password') ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label" for="reset_email">Email akun *</label>
            <input type="email" id="reset_email" name="email" value="<?= esc((string) old('email')) ?>" placeholder="nama@email.com" required class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label" for="reset_wa">Nomor WhatsApp saat mendaftar *</label>
            <input type="tel" id="reset_wa" name="no_whatsapp" value="<?= esc((string) old('no_whatsapp')) ?>" placeholder="08xxxxxxxxxx" required class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label" for="reset_tgl">Tanggal lahir *</label>
            <input type="date" id="reset_tgl" name="tgl_lahir" value="<?= esc((string) old('tgl_lahir')) ?>" required class="form-control">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Verifikasi &amp; Lanjut →</button>
    </form>

    <p style="color:var(--mahad-muted);font-size:12px;margin:14px 0 0;">
        Akun Pengurus tidak dapat diatur ulang dari halaman ini; hubungi administrator sistem.
    </p>
    <div style="margin-top:16px;font-size:13px;">
        <a href="<?= site_url('login') ?>">← Kembali ke Masuk</a>
    </div>
</div>
<?= $this->endSection() ?>
