<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<div class="card-box" style="max-width:560px;margin:28px auto;text-align:center;">
    <span class="badge badge-danger" style="margin-bottom:10px;">403 • Akses Ditolak</span>
    <h1 style="margin:0 0 8px;font-size:24px;">Akses Ditolak</h1>
    <p style="color:var(--mahad-muted);font-size:13.5px;margin:0 0 20px;">
        Akun Anda tidak memiliki hak akses untuk membuka halaman ini. Pembatasan akses diterapkan berdasarkan peran pengguna (RBAC).
    </p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
        <a href="<?= site_url('/') ?>" class="btn btn-outline">Kembali ke Beranda</a>
        <a href="<?= site_url('logout') ?>" class="btn btn-primary">Ganti Akun / Keluar</a>
    </div>
</div>
<?= $this->endSection() ?>