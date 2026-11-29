<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$kuotaKosong = ['sisa' => 0, 'terpakai' => 0, 'jumlah_kuota' => 0, 'persentase_terisi' => 0, 'label_status' => 'Kuota belum tersedia'];
$qBaruPutra = $kuota['BARU_PUTRA'] ?? $kuotaKosong;
$qBaruPutri = $kuota['BARU_PUTRI'] ?? $kuotaKosong;
$qLamaPutra = $kuota['LAMA_PUTRA'] ?? $kuotaKosong;
$qLamaPutri = $kuota['LAMA_PUTRI'] ?? $kuotaKosong;
?>

<div style="max-width:960px;margin:0 auto;">
    <span class="badge badge-success" style="margin-bottom:10px;">
        <?= esc($periode['nama_periode'] ?? 'Periode pendaftaran') ?>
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
                    Bagi calon mahasiswa baru UIN Sunan Ampel Surabaya. Kuota Putra dan Putri mengikuti alokasi periode aktif.
                </p>
                <div style="font-size:12.5px;margin-bottom:16px;background:#f8fafc;padding:10px 12px;border-radius:8px;border:1px solid var(--mahad-border);">
                    <?php foreach (['PUTRA' => $qBaruPutra, 'PUTRI' => $qBaruPutri] as $asrama => $slot):
                        $persen = min(100, max(0, (int) $slot['persentase_terisi']));
                    ?>
                        <div style="margin-bottom:8px;">
                            <strong><?= ucfirst(strtolower($asrama)) ?>:</strong>
                            Total <?= (int) $slot['jumlah_kuota'] ?> • Terisi <?= (int) $slot['terpakai'] ?> • Sisa <?= (int) $slot['sisa'] ?> • <?= $persen ?>%
                            <div class="progress-bar" role="progressbar" aria-label="<?= esc('Kuota baru ' . strtolower($asrama) . ' terpakai') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persen ?>">
                                <div class="progress-fill" style="width:<?= $persen ?>%;"></div>
                            </div>
                            <span class="muted-sm"><?= esc($slot['label_status']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="<?= site_url('pendaftaran/formulir/baru') ?>" class="btn btn-primary" style="width:100%;">Mulai Formulir Mahasantri Baru →</a>
        </div>

        <div class="card-box" style="display:flex;flex-direction:column;justify-content:space-between;">
            <div>
                <span class="badge badge-info" style="margin-bottom:10px;">Jalur Lama • Semester 3 & 5</span>
                <h2 style="margin:0 0 8px;font-size:20px;">Pendaftaran Ulang Mahasantri Lama</h2>
                <p style="color:var(--mahad-muted);font-size:13px;margin:0 0 14px;">
                    Bagi mahasiswa aktif Semester 3 dan 5 Program Sarjana UINSA yang ingin melanjutkan hafalan atau memperbaiki bacaan Al-Qur'an. Kuota mengikuti alokasi periode aktif.
                </p>
                <div style="font-size:12.5px;margin-bottom:16px;background:#f8fafc;padding:10px 12px;border-radius:8px;border:1px solid var(--mahad-border);">
                    <?php foreach (['PUTRA' => $qLamaPutra, 'PUTRI' => $qLamaPutri] as $asrama => $slot):
                        $persen = min(100, max(0, (int) $slot['persentase_terisi']));
                    ?>
                        <div style="margin-bottom:8px;">
                            <strong><?= ucfirst(strtolower($asrama)) ?>:</strong>
                            Total <?= (int) $slot['jumlah_kuota'] ?> • Terisi <?= (int) $slot['terpakai'] ?> • Sisa <?= (int) $slot['sisa'] ?> • <?= $persen ?>%
                            <div class="progress-bar" role="progressbar" aria-label="<?= esc('Kuota lama ' . strtolower($asrama) . ' terpakai') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $persen ?>">
                                <div class="progress-fill" style="width:<?= $persen ?>%;"></div>
                            </div>
                            <span class="muted-sm"><?= esc($slot['label_status']) ?></span>
                        </div>
                    <?php endforeach; ?>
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