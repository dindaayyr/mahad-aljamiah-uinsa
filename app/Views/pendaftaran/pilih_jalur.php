<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$qBaruPutra = $kuota['BARU_PUTRA'] ?? ['sisa' => 0, 'jumlah_kuota' => 150, 'label_status' => 'Tersedia'];
$qBaruPutri = $kuota['BARU_PUTRI'] ?? ['sisa' => 0, 'jumlah_kuota' => 150, 'label_status' => 'Tersedia'];
$qLamaPutra = $kuota['LAMA_PUTRA'] ?? ['sisa' => 0, 'jumlah_kuota' => 20,  'label_status' => 'Tersedia'];
$qLamaPutri = $kuota['LAMA_PUTRI'] ?? ['sisa' => 0, 'jumlah_kuota' => 20,  'label_status' => 'Tersedia'];
?>

<div style="max-width:960px;margin:0 auto;">
    <span class="badge badge-success" style="margin-bottom:10px;">
        <?= esc($periode['nama_periode'] ?? 'Penerimaan Mahasantri 2026/2027') ?>
    </span>
    <h1 style="margin:0 0 6px;font-size:28px;">Pilih <span class="title-highlight">Jalur Pendaftaran</span></h1>
    <p style="margin:0 0 22px;color:var(--mahad-muted);font-size:13.5px;">
        Pilih jalur yang sesuai. Pembuatan akses akun (email & kata sandi) dilakukan langsung pada Langkah 1 formulir pendaftaran.
    </p>

    <div class="grid-2" style="margin-bottom:20px;">
        <div class="card-box" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <span class="badge badge-success" style="margin-bottom:10px;">Jalur Baru</span>
                <h2 style="margin:0 0 8px;font-size:20px;">Pendaftaran Mahasantri Baru</h2>
                <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 14px;">
                    Bagi calon mahasiswa baru UIN Sunan Ampel Surabaya. Kuota terpisah Putra (150) dan Putri (150).
                </p>
                <div style="font-size:12.5px;margin-bottom:16px;background:#f8fafc;padding:10px 12px;border-radius:8px;border:1px solid var(--mahad-border);">
                    <div><strong>Sisa Kuota Putra:</strong> <?= (int) $qBaruPutra['sisa'] ?> / <?= (int) $qBaruPutra['jumlah_kuota'] ?> (<?= esc($qBaruPutra['label_status']) ?>)</div>
                    <div><strong>Sisa Kuota Putri:</strong> <?= (int) $qBaruPutri['sisa'] ?> / <?= (int) $qBaruPutri['jumlah_kuota'] ?> (<?= esc($qBaruPutri['label_status']) ?>)</div>
                </div>
            </div>
            <a href="<?= site_url('pendaftaran/formulir/baru') ?>" class="btn btn-primary" style="width:100%;">Mulai Formulir Mahasantri Baru →</a>
        </div>

        <div class="card-box" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <span class="badge badge-info" style="margin-bottom:10px;">Jalur Lama • Semester 3 & 5</span>
                <h2 style="margin:0 0 8px;font-size:20px;">Pendaftaran Ulang Mahasantri Lama</h2>
                <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 14px;">
                    Bagi mahasiswa aktif Semester 3 dan 5 Program Sarjana UINSA yang ingin melanjutkan hafalan atau memperbaiki bacaan Al-Qur'an. Maksimal 40 orang (Putra 20 & Putri 20).
                </p>
                <div style="font-size:12.5px;margin-bottom:16px;background:#f8fafc;padding:10px 12px;border-radius:8px;border:1px solid var(--mahad-border);">
                    <div><strong>Sisa Kuota Putra:</strong> <?= (int) $qLamaPutra['sisa'] ?> / <?= (int) $qLamaPutra['jumlah_kuota'] ?> (<?= esc($qLamaPutra['label_status']) ?>)</div>
                    <div><strong>Sisa Kuota Putri:</strong> <?= (int) $qLamaPutri['sisa'] ?> / <?= (int) $qLamaPutri['jumlah_kuota'] ?> (<?= esc($qLamaPutri['label_status']) ?>)</div>
                </div>
            </div>
            <a href="<?= site_url('pendaftaran/formulir/lama') ?>" class="btn btn-outline" style="width:100%;border-color:var(--mahad-primary);color:var(--mahad-primary);">Mulai Formulir Mahasantri Lama →</a>
        </div>
    </div>

    <div style="font-size:13px;">
        <a href="<?= site_url('/') ?>">← Kembali ke Beranda</a>
    </div>
</div>
<?= $this->endSection() ?>