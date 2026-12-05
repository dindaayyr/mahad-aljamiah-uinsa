<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? 'SIM Pengurus - Ma\'had Al-Jami\'ah') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/layout.css') ?>">
</head>
<body>
    <?= view('partials/banner_demo') ?>
    <?php
    $session = session();
    $uri = service('uri');
    $seg2 = (string) ($uri->getSegment(2) ?? '');
    $namaPengurus = (string) ($session->get('nama_lengkap') ?? 'Pengurus Ma\'had');
       if (empty($labelPeriode)) {
        $periodeAktif = (new \App\Libraries\KuotaService())->getPeriodeAktif();
        $labelPeriode = (string) ($periodeAktif['nama_periode'] ?? 'Belum ada periode');
    }
    $labelPeriode = (string) $labelPeriode;
    ?>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-sidebar-brand">
<img src="<?= base_url('assets/img/logo-mahad.jpeg') ?>" alt="Logo Ma'had Al-Jami'ah UINSA" class="brand-badge-logo">                <div>
                    <div style="font-weight:700;font-size:13.5px;line-height:1.2;">SIM Pengurus</div>
                    <div style="font-size:11px;opacity:0.78;">Pusat Ma'had Al-Jami'ah</div>
                </div>
            </div>

            <div class="admin-nav-section">Ringkasan</div>
            <a href="<?= site_url('pengurus/dashboard') ?>" class="admin-nav-link <?= $seg2 === 'dashboard' ? 'active' : '' ?>">Dashboard</a>

            <div class="admin-nav-section">Pendaftaran</div>
            <a href="<?= site_url('pengurus/pendaftar') ?>" class="admin-nav-link <?= $seg2 === 'pendaftar' ? 'active' : '' ?>">Data Pendaftar</a>
            <a href="<?= site_url('pengurus/pembayaran') ?>" class="admin-nav-link <?= $seg2 === 'pembayaran' ? 'active' : '' ?>">Pembayaran</a>

            <div class="admin-nav-section">Asrama</div>
            <a href="<?= site_url('pengurus/gedung') ?>" class="admin-nav-link <?= $seg2 === 'gedung' ? 'active' : '' ?>">Gedung</a>
            <a href="<?= site_url('pengurus/kamar') ?>" class="admin-nav-link <?= $seg2 === 'kamar' ? 'active' : '' ?>">Kamar</a>
            <a href="<?= site_url('pengurus/checkin') ?>" class="admin-nav-link <?= $seg2 === 'checkin' ? 'active' : '' ?>">Check-in & Penempatan</a>
            <a href="<?= site_url('pengurus/mukim') ?>" class="admin-nav-link <?= $seg2 === 'mukim' ? 'active' : '' ?>">Mahasantri Mukim</a>
            <a href="<?= site_url('pengurus/okupansi') ?>" class="admin-nav-link <?= $seg2 === 'okupansi' ? 'active' : '' ?>">Rekap Okupansi</a>

            <div class="admin-nav-section">Laporan</div>
            <a href="<?= site_url('pengurus/laporan') ?>" class="admin-nav-link <?= $seg2 === 'laporan' ? 'active' : '' ?>">Laporan Penerimaan</a>
            <a href="<?= site_url('pengurus/audit-trail') ?>" class="admin-nav-link <?= $seg2 === 'audit-trail' ? 'active' : '' ?>">Audit Trail</a>

            <div class="admin-nav-section">Pengaturan</div>
            <a href="<?= site_url('pengurus/pengaturan') ?>" class="admin-nav-link <?= $seg2 === 'pengaturan' ? 'active' : '' ?>">Periode & Kuota</a>
        </aside>

        <div class="admin-main-wrap">
            <header class="admin-topbar">
                <div class="admin-topbar-meta">
                    <span>SIM Pengurus</span>
                    <span>/</span>
                    <strong><?= esc($breadcrumb ?? 'Dashboard') ?></strong>
                </div>
                <div class="admin-topbar-meta">
                    <span class="badge badge-neutral"><?= esc($labelPeriode) ?></span>
                    <span class="badge badge-success">PENGURUS</span>
                    <strong><?= esc($namaPengurus) ?></strong>
                    <a href="<?= site_url('logout') ?>" style="color:var(--mahad-danger);font-weight:600;text-decoration:none;">Keluar</a>
                </div>
            </header>

            <main class="admin-content">
                <?php if ($session->getFlashdata('success')): ?>
                    <div class="alert-box alert-success"><?= esc($session->getFlashdata('success')) ?></div>
                <?php endif; ?>
                <?php if ($session->getFlashdata('warning')): ?>
                    <div class="alert-box alert-warning"><?= esc($session->getFlashdata('warning')) ?></div>
                <?php endif; ?>
                <?php if ($session->getFlashdata('error')): ?>
                    <div class="alert-box alert-danger"><?= esc($session->getFlashdata('error')) ?></div>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </main>

            <footer class="site-footer">
                <div class="site-footer-inner">
                    <div>© <?= date('Y') ?> Pusat Ma'had Al-Jami'ah UIN Sunan Ampel Surabaya</div>
                    <div>Sistem Informasi Manajemen Pendaftaran & Pembayaran Mahasantri</div>
                </div>
            </footer>
        </div>
    </div>

    <script src="<?= base_url('assets/css/js/app.js') ?>"></script>
    <script src="<?= base_url('assets/css/js/double-confirm.js') ?>"></script>
    <script src="<?= base_url('assets/css/js/pengurus-ui.js') ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>