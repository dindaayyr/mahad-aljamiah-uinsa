<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'Portal Mahasantri - Ma\'had Al-Jami\'ah UINSA') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/layout.css') ?>">
</head>
<body class="page-mahasantri">
    <?= view('partials/banner_demo') ?>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="<?= base_url('/') ?>" class="brand">
                <span class="brand-badge">SIM</span>
                <span class="brand-text">
                    <strong>SIM Mahasantri</strong>
                    <small>Pusat Ma'had Al-Jami'ah UINSA</small>
                </span>
            </a>

            <nav class="nav-links">
                <a href="<?= base_url('/') ?>">Beranda</a>
                <a href="<?= base_url('/mahasantri/status') ?>" class="active">Status & Pembayaran</a>
                <a href="<?= base_url('/mahasantri/notifikasi') ?>">Notifikasi<?php helper('notifikasi'); $n = jumlah_notifikasi_belum_dibaca(); echo $n > 0 ? ' (' . $n . ')' : ''; ?></a>
            </nav>

            <div class="nav-actions user-box">
                <div class="user-info">
                    <strong><?= esc((string) (session()->get('nama_tampil') ?: 'Mahasantri')) ?></strong>
                    <small>MAHASANTRI</small>
                </div>
                <a href="<?= base_url('/logout') ?>" class="btn btn-sm btn-outline-danger">Keluar</a>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?= $this->include('partials/flash_alert') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>Pusat Ma'had Al-Jami'ah</strong>
                <p>© <?= date('Y') ?> Pusat Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya</p>
            </div>
            <div class="footer-meta">
                <span class="tag-yellow">#Mahasantri Berdikari, Mahasantri Berprestasi</span>
            </div>
        </div>
    </footer>

    <script src="<?= base_url('assets/css/js/app.js') ?>"></script>
    <script src="<?= base_url('assets/css/js/double-confirm.js') ?>"></script>
    <script src="<?= base_url('assets/css/js/pengurus-ui.js') ?>"></script>
</body>
</html>