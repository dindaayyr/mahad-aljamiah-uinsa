<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php helper('notifikasi'); ?>
<div class="notif-head">
    <div>
        <?php if ($belumDibaca > 0): ?>
            <div class="notif-unread"><?= esc((string) $belumDibaca) ?> belum dibaca</div>
        <?php else: ?>
            <div class="notif-unread is-clear">Semua sudah dibaca</div>
        <?php endif; ?>
        <h1>Notifikasi</h1>
        <p>Pengingat batas pelunasan Ma'had muncul otomatis pada H-7, H-3, H-1, dan hari H tenggat.</p>
    </div>
    <?php if ($belumDibaca > 0): ?>
        <form action="<?= site_url('mahasantri/notifikasi/baca-semua') ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline">Tandai semua dibaca</button>
        </form>
    <?php endif; ?>
</div>

<div class="notif-layout">
    <div class="notif-main">
    <?php if (empty($daftar)): ?>
        <div class="card-box notif-empty">
            <h2>Belum ada notifikasi</h2>
            <p class="muted">Pengingat pelunasan akan tampil di sini setelah Anda berstatus Slot Tentatif dan batas pelunasan mendekat.</p>
        </div>
    <?php else: ?>
        <ol class="notif-feed">
            <?php foreach ($daftar as $n): ?>
                <li class="notif-item lv-<?= esc($n['level'], 'attr') ?><?= $n['sudah_dibaca'] ? '' : ' is-unread' ?><?= $n['aktif'] ? '' : ' is-inactive' ?>">
                    <article class="notif-card">
                        <div class="notif-top">
                            <span class="notif-stage"><?= esc($n['label']) ?></span>
                            <span class="notif-time">
                                <?php if (! $n['sudah_dibaca'] && $n['aktif']): ?><span class="notif-dot" title="Belum dibaca"></span><?php endif; ?>
                                <?= esc(format_tanggal_indonesia($n['tgl_pengingat'])) ?>
                            </span>
                        </div>
                        <h3><?= esc($n['judul']) ?></h3>
                        <p class="notif-text"><?= esc($n['pesan']) ?></p>
                        <dl class="notif-facts">
                            <div><dt>Nomor pendaftaran</dt><dd>#<?= esc($n['nomor_registrasi']) ?></dd></div>
                            <div><dt>Tenggat</dt><dd><?= esc(format_tanggal_indonesia($n['tgl_tenggat'])) ?></dd></div>
                            <?php if ($n['aktif']): ?>
                                <div><dt>Sisa tagihan</dt><dd>Rp <?= number_format($n['sisa_tagihan'], 0, ',', '.') ?></dd></div>
                            <?php endif; ?>
                        </dl>
                        <?php if ($n['keterangan']): ?>
                            <p class="notif-note"><?= esc($n['keterangan']) ?></p>
                        <?php endif; ?>
                        <?php if ($n['aktif']): ?>
                            <div class="notif-actions">
                                <a href="<?= site_url('mahasantri/notifikasi/buka/' . $n['id_notifikasi']) ?>" class="btn btn-sm btn-outline">Lihat pembayaran</a>
                            </div>
                        <?php endif; ?>
                    </article>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    </div>

    <?php if ($konteks): ?>
    <aside class="notif-aside" aria-label="Ringkasan pelunasan">
        <section class="notif-deadline">
            <p class="nd-label">Sisa waktu pelunasan</p>
            <div class="nd-count">
                <?php if ($konteks['sisa_hari'] > 1): ?>
                    <span class="nd-num"><?= esc((string) $konteks['sisa_hari']) ?></span><span class="nd-unit">hari lagi</span>
                <?php elseif ($konteks['sisa_hari'] === 1): ?>
                    <span class="nd-word">Besok</span>
                <?php elseif ($konteks['sisa_hari'] === 0): ?>
                    <span class="nd-word">Hari ini</span>
                <?php else: ?>
                    <span class="nd-word">Telah lewat</span>
                <?php endif; ?>
            </div>
            <dl>
                <div class="nd-row"><dt>Batas pelunasan</dt><dd><?= esc(format_tanggal_indonesia($konteks['tgl_tenggat'])) ?></dd></div>
                <div class="nd-row"><dt>Sisa tagihan</dt><dd>Rp <?= number_format($konteks['sisa_tagihan'], 0, ',', '.') ?></dd></div>
            </dl>
            <a href="<?= site_url('mahasantri/status-pembayaran') ?>" class="nd-cta">Bayar pelunasan</a>
        </section>
        <?php if ($konteks['pengingat_berikutnya']): ?>
            <p class="notif-next">Pengingat pertama (H-7) akan muncul pada <?= esc(format_tanggal_indonesia($konteks['pengingat_berikutnya'])) ?>.</p>
        <?php endif; ?>
    </aside>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
