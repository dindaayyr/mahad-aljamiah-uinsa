<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'SIM Pendaftaran & Pembayaran Mahasantri') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/layout.css') ?>">
</head>
<body>
    <?php
    $session = session();
    $isLoggedIn = (bool) $session->get('isLoggedIn');
    $peran = strtoupper((string) ($session->get('peran') ?? ''));
    $namaUser = (string) ($session->get('nama_lengkap') ?? '');
    ?>
    <header class="public-header">
        <div class="public-header-inner">
            <a href="<?= site_url('/') ?>" class="brand-lockup">
<img src="<?= base_url('assets/img/logo-mahad.jpeg') ?>" alt="Logo Ma'had Al-Jami'ah UINSA" class="brand-badge-logo">                <div>
                    <div class="brand-title">Pusat Ma'had Al-Jami'ah</div>
                    <div class="brand-sub">UIN Sunan Ampel Surabaya</div>
                </div>
            </a>

            <button type="button" class="public-nav-toggle" aria-controls="public-nav" aria-expanded="false">
                Menu
            </button>

            <nav class="public-nav" id="public-nav" aria-label="Navigasi Utama">
                <a href="<?= site_url('/#jadwal') ?>">Jadwal</a>
                <a href="<?= site_url('/#kuota') ?>">Kuota</a>
                <a href="<?= site_url('/#biaya') ?>">Biaya</a>
                <a href="<?= site_url('/#alur') ?>">Alur</a>
                <a href="<?= site_url('/#faq') ?>">FAQ</a>
            </nav>

            <div class="public-actions">
                <?php if ($isLoggedIn): ?>
                    <span class="badge badge-success"><?= esc($namaUser) ?></span>
                    <?php if ($peran === 'PENGURUS'): ?>
                        <a href="<?= site_url('pengurus/dashboard') ?>" class="btn btn-outline">Dashboard</a>
                    <?php else: ?>
                        <a href="<?= site_url('mahasantri/status') ?>" class="btn btn-outline">Status & Pembayaran</a>
                    <?php endif; ?>
                    <a href="<?= site_url('logout') ?>" class="btn btn-outline">Keluar</a>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="btn btn-outline">Masuk</a>
                    <a href="<?= site_url('pendaftaran/pilih-jalur') ?>" class="btn btn-primary">Daftar Sekarang</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container-main">
        <?php if ($session->getFlashdata('success')): ?>
            <div class="alert-box alert-success"><?= esc($session->getFlashdata('success')) ?></div>
        <?php endif; ?>
        <?php if ($session->getFlashdata('warning')): ?>
            <div class="alert-box alert-warning"><?= esc($session->getFlashdata('warning')) ?></div>
        <?php endif; ?>
        <?php if ($session->getFlashdata('error') && ! $session->getFlashdata('auth_failed')): ?>
            <div class="alert-box alert-danger"><?= esc($session->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <?= $this->renderSection('content') ?>
    </main>

    <footer class="site-footer">
        <div class="site-footer-inner">
            <div>
                <strong>Pusat Ma'had Al-Jami'ah</strong> — © <?= date('Y') ?> UIN Sunan Ampel Surabaya. Hak Cipta Dilindungi.
            </div>
            <div>
                Portal: <a href="https://uinsa.ac.id" target="_blank" rel="noopener">uinsa.ac.id</a> • <strong>#Mahasantri Berdikari, Mahasantri Berprestasi</strong>
            </div>
        </div>
    </footer>

    <?= $this->renderSection('scripts') ?>
    <script src="<?= base_url('assets/css/js/app.js') ?>"></script>
</body>
</html>