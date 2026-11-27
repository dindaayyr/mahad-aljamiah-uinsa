<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<div class="card-box" style="max-width:520px;margin:20px auto;">
    <h1 style="margin:0 0 8px;font-size:24px;">Buat <span class="title-highlight">Kata Sandi Baru</span></h1>
    <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 18px;">
        Masukkan kata sandi baru minimal 8 karakter untuk akun Anda.
    </p>

    <form action="<?= site_url('atur-ulang-kata-sandi/' . esc($token)) ?>" method="post">
        <?= csrf_field() ?>
        <div class="form-group">
            <label class="form-label" for="password">Kata sandi baru *</label>
            <input type="password" id="password" name="password" minlength="8" required class="form-control">
        </div>
        <div class="form-group">
            <label class="form-label" for="password_confirm">Konfirmasi kata sandi baru *</label>
            <input type="password" id="password_confirm" name="password_confirm" minlength="8" required class="form-control">
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;">Simpan Kata Sandi Baru</button>
    </form>
</div>
<?= $this->endSection() ?>