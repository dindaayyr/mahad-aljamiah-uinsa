<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Pengaturan Periode & Kuota</h1>
        <p class="muted">Kelola status gelombang pendaftaran dan alokasi kuota per kategori serta jenis kelamin (Putra/Putri).</p>
    </div>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/pengaturan') ?>" method="get" class="filter-bar">
        <label for="pilih_periode_atur"><strong>Pilih Gelombang / Periode:</strong></label>
        <select id="pilih_periode_atur" name="periode_id" class="select-compact" onchange="this.form.submit()">
            <?php foreach ($periodes as $p): ?>
                <option value="<?= (int) $p['id_periode'] ?>" <?= ($periodeAktif && (int) $periodeAktif['id_periode'] === (int) $p['id_periode']) ? 'selected' : '' ?>>
                    <?= esc((string) $p['nama_periode']) ?> (<?= esc((string) $p['status_periode']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($periodeAktif): ?>
    <?php
    $mapKuota = [];
    foreach ($kuotaInfo['items'] as $it) {
        $mapKuota[$it['kategori'] . '_' . $it['jenis_asrama']] = $it;
    }
    $bp = $mapKuota['BARU_PUTRA'] ?? ['kuota' => 150, 'terpakai' => 0, 'sisa' => 150];
    $bi = $mapKuota['BARU_PUTRI'] ?? ['kuota' => 150, 'terpakai' => 0, 'sisa' => 150];
    $lp = $mapKuota['LAMA_PUTRA'] ?? ['kuota' => 20, 'terpakai' => 0, 'sisa' => 20];
    $li = $mapKuota['LAMA_PUTRI'] ?? ['kuota' => 20, 'terpakai' => 0, 'sisa' => 20];
    ?>
    <form action="<?= base_url('/pengurus/pengaturan/simpan') ?>" method="post" class="card-box">
        <?= csrf_field() ?>
        <input type="hidden" name="id_periode" value="<?= (int) $periodeAktif['id_periode'] ?>">

        <div class="flex-between mb-16">
            <div>
                <h3><?= esc((string) $periodeAktif['nama_periode']) ?></h3>
                <p class="muted-sm">
                    Kapasitas Gedung: <strong>Putra <?= (int) $kapPutra ?></strong> • <strong>Putri <?= (int) $kapPutri ?></strong> •
                    Batas Maksimal Mahasantri Lama: <strong><?= (int) ($periodeAktif['kuota_maks_lama'] ?? 40) ?> orang</strong>
                </p>
            </div>
            <div class="form-group">
                <label for="status_periode">Status Periode</label>
                <select id="status_periode" name="status_periode" class="select-compact">
                    <option value="BELUM_DIBUKA" <?= $periodeAktif['status_periode'] === 'BELUM_DIBUKA' ? 'selected' : '' ?>>BELUM DIBUKA</option>
                    <option value="DIBUKA" <?= $periodeAktif['status_periode'] === 'DIBUKA' ? 'selected' : '' ?>>DIBUKA</option>
                    <option value="DITUTUP" <?= $periodeAktif['status_periode'] === 'DITUTUP' ? 'selected' : '' ?>>DITUTUP (Tetapkan Mukim Resmi)</option>
                </select>
            </div>
        </div>

        <div class="grid-2 mb-16">
            <div class="card-metric">
                <span class="badge-soft">MAHASANTRI BARU • PUTRA</span>
                <div class="form-group mt-8">
                    <label for="kuota_baru_putra">Jumlah Kuota Baru Putra</label>
                    <input type="number" id="kuota_baru_putra" name="kuota_baru_putra" min="<?= (int) $bp['terpakai'] ?>" value="<?= (int) $bp['kuota'] ?>" required>
                    <small class="hint">Terpakai: <?= (int) $bp['terpakai'] ?> • Sisa: <?= (int) $bp['sisa'] ?></small>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-soft">MAHASANTRI BARU • PUTRI</span>
                <div class="form-group mt-8">
                    <label for="kuota_baru_putri">Jumlah Kuota Baru Putri</label>
                    <input type="number" id="kuota_baru_putri" name="kuota_baru_putri" min="<?= (int) $bi['terpakai'] ?>" value="<?= (int) $bi['kuota'] ?>" required>
                    <small class="hint">Terpakai: <?= (int) $bi['terpakai'] ?> • Sisa: <?= (int) $bi['sisa'] ?></small>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-gray">MAHASANTRI LAMA • PUTRA</span>
                <div class="form-group mt-8">
                    <label for="kuota_lama_putra">Jumlah Kuota Lama Putra</label>
                    <input type="number" id="kuota_lama_putra" name="kuota_lama_putra" min="<?= (int) $lp['terpakai'] ?>" value="<?= (int) $lp['kuota'] ?>" required>
                    <small class="hint">Terpakai: <?= (int) $lp['terpakai'] ?> • Sisa: <?= (int) $lp['sisa'] ?></small>
                </div>
            </div>

            <div class="card-metric">
                <span class="badge-gray">MAHASANTRI LAMA • PUTRI</span>
                <div class="form-group mt-8">
                    <label for="kuota_lama_putri">Jumlah Kuota Lama Putri</label>
                    <input type="number" id="kuota_lama_putri" name="kuota_lama_putri" min="<?= (int) $li['terpakai'] ?>" value="<?= (int) $li['kuota'] ?>" required>
                    <small class="hint">Terpakai: <?= (int) $li['terpakai'] ?> • Sisa: <?= (int) $li['sisa'] ?></small>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Pengaturan Kuota & Periode</button>
    </form>
<?php endif; ?>
<?= $this->endSection() ?>