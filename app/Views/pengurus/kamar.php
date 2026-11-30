<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Manajemen Kamar Asrama</h1>
        <p class="muted">Kelola kamar per gedung, kapasitas hunian, dan pantau ketersediaan slot secara real-time.</p>
    </div>
    <button type="button" id="btnOpenTambahKamar" class="btn btn-primary">+ Tambah Kamar</button>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/kamar') ?>" method="get" class="filter-bar">
        <select name="gedung_id" class="select-compact" onchange="this.form.submit()">
            <?php foreach ($gedungs as$g): ?>
                <option value="<?= (int) $g['id_gedung'] ?>" <?= (int) $g['id_gedung'] === (int)$selectedGedungId ? 'selected' : '' ?>>
                    <?= esc((string) $g['nama_gedung']) ?> (<?= esc((string)$g['jenis_asrama']) ?>)
                </option>
            <?php endforeach; ?>
        </select>

        <select name="lantai" class="select-compact" onchange="this.form.submit()">
            <option value="SEMUA" <?= $filterLantai === 'SEMUA' ? 'selected' : '' ?>>Semua Lantai</option>
            <?php $maxLantai = (int) ($gedungAktif['jumlah_lantai'] ?? 4); ?>
            <?php for ($l = 1; $l <= $maxLantai; $l++): ?>
                <option value="<?= $l ?>" <?= (string) $filterLantai === (string) $l ? 'selected' : '' ?>>Lantai <?= $l ?></option>
            <?php endfor; ?>
        </select>

        <select name="status" class="select-compact" onchange="this.form.submit()">
            <option value="SEMUA" <?= $filterStatus === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
            <option value="KOSONG" <?= $filterStatus === 'KOSONG' ? 'selected' : '' ?>>Kosong</option>
            <option value="TERISI_SEBAGIAN" <?= $filterStatus === 'TERISI_SEBAGIAN' ? 'selected' : '' ?>>Terisi Sebagian</option>
            <option value="PENUH" <?= $filterStatus === 'PENUH' ? 'selected' : '' ?>>Penuh</option>
        </select>

        <input type="hidden" name="mode" id="kamarViewModeInput" value="<?= esc($viewMode) ?>">
        <div class="btn-group-inline">
            <button type="button" class="btn btn-sm <?= $viewMode === 'kartu' ? 'btn-primary' : 'btn-outline' ?>" data-kamar-mode="kartu">Kartu</button>
            <button type="button" class="btn btn-sm <?= $viewMode === 'tabel' ? 'btn-primary' : 'btn-outline' ?>" data-kamar-mode="tabel">Tabel</button>
        </div>
    </form>
</div>

<?php if ($gedungAktif): ?>
    <div class="card-box mb-16">
        <div class="flex-between">
            <div>
                <h3><?= esc((string) $gedungAktif['nama_gedung']) ?></h3>
                <p class="muted-sm">
                    Kode: <code><?= esc((string) $gedungAktif['kode_gedung']) ?></code> •
                    Kategori: <strong><?= esc((string) $gedungAktif['jenis_asrama']) ?></strong> •
                    <?= (int) $gedungAktif['jumlah_lantai'] ?> Lantai •
                    Terisi: <strong><?= (int) ($gedungAktif['terisi'] ?? 0) ?> / <?= (int)$gedungAktif['kapasitas_total'] ?></strong>
                </p>
            </div>
            <span class="badge-soft"><?= count($kamars) ?> Kamar Ditampilkan</span>
        </div>
    </div>
<?php endif; ?>

<?php if (empty($kamars)): ?>
    <div class="card-box">
        <p class="muted">Tidak ada kamar yang sesuai dengan filter yang dipilih.</p>
    </div>
<?php elseif ($viewMode === 'tabel'): ?>
    <div class="card-box">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nomor Kamar</th>
                        <th>Gedung</th>
                        <th>Lantai</th>
                        <th>Kapasitas</th>
                        <th>Terisi</th>
                        <th>Sisa</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kamars as$k): ?>
                        <tr>
                            <td><strong><?= esc((string) $k['nomor_kamar']) ?></strong></td>
                            <td><?= esc((string) $k['nama_gedung']) ?></td>
                            <td>Lantai <?= (int) $k['lantai'] ?></td>
                            <td><?= (int) $k['kapasitas'] ?></td>
                            <td><?= (int) $k['terisi'] ?></td>
                            <td><?= (int) $k['sisa'] ?></td>
                            <td>
                                <span class="badge-status <?= $k['status_kamar'] === 'PENUH' ? 'st-danger' : ($k['status_kamar'] === 'KOSONG' ? 'st-info' : 'st-success') ?>">
                                    <?= esc(str_replace('_', ' ', (string) $k['status_kamar'])) ?>
                                </span>
                            </td>
                            <td class="action-cell">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline btn-edit-kamar"
                                    data-id="<?= (int) $k['id_kamar'] ?>"
                                    data-gedung="<?= (int) $k['id_gedung'] ?>"
                                    data-nomor="<?= esc((string) $k['nomor_kamar']) ?>"
                                    data-lantai="<?= (int) $k['lantai'] ?>"
                                    data-kapasitas="<?= (int) $k['kapasitas'] ?>"
                                >Edit</button>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-danger-outline btn-delete-kamar"
                                    data-id="<?= (int) $k['id_kamar'] ?>"
                                    data-nomor="<?= esc((string) $k['nomor_kamar']) ?>"
                                >Hapus</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="grid-4">
        <?php foreach ($kamars as$k): ?>
            <?php
            $kap = max(1, (int) $k['kapasitas']);$pct = min(100, round(((int) $k['terisi'] /$kap) * 100));
            ?>
            <div class="card-metric">
                <div class="flex-between mb-6">
                    <span class="badge-gray">LT <?= (int) $k['lantai'] ?></span>
                    <span class="badge-status <?= $k['status_kamar'] === 'PENUH' ? 'st-danger' : ($k['status_kamar'] === 'KOSONG' ? 'st-info' : 'st-success') ?>">
                        <?= esc(str_replace('_', ' ', (string) $k['status_kamar'])) ?>
                    </span>
                </div>
                <h3>Kamar <?= esc((string) $k['nomor_kamar']) ?></h3>
                <div class="metric-med"><?= (int) $k['terisi'] ?> / <?= (int)$k['kapasitas'] ?> <small>penghuni</small></div>
                <p class="muted-sm mb-8">Sisa <?= (int) $k['sisa'] ?> slot</p>
                <div class="progress-bar mb-12">
                    <div class="progress-fill <?= $k['status_kamar'] === 'PENUH' ? 'bg-danger' : 'bg-green' ?>" style="width: <?= $pct ?>%;"></div>
                </div>
                <div class="action-cell">
                    <button
                        type="button"
                        class="btn btn-sm btn-outline btn-edit-kamar"
                        data-id="<?= (int) $k['id_kamar'] ?>"
                        data-gedung="<?= (int) $k['id_gedung'] ?>"
                        data-nomor="<?= esc((string) $k['nomor_kamar']) ?>"
                        data-lantai="<?= (int) $k['lantai'] ?>"
                        data-kapasitas="<?= (int) $k['kapasitas'] ?>"
                    >Edit</button>
                    <button
                        type="button"
                        class="btn btn-sm btn-danger-outline btn-delete-kamar"
                        data-id="<?= (int) $k['id_kamar'] ?>"
                        data-nomor="<?= esc((string) $k['nomor_kamar']) ?>"
                    >Hapus</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Tambah / Edit Kamar -->
<div id="modalKamar" class="modal-backdrop modal-draggable-wrap" style="display:none;" aria-modal="true" role="dialog">
    <div class="modal-card modal-draggable">
        <div class="modal-header-draggable">
            <h3 id="modalKamarTitle">Tambah Kamar Asrama</h3>
            <button type="button" class="btn-close-modal" data-close-modal="#modalKamar" title="Tutup">&times;</button>
        </div>
        <form action="<?= base_url('/pengurus/kamar/simpan') ?>" method="post" class="form-stack mt-8">
            <?= csrf_field() ?>
            <input type="hidden" id="kamar_id" name="id_kamar" value="0">

            <div class="form-group">
                <label for="kamar_gedung_id">Gedung Asrama <span class="req">*</span></label>
                <select id="kamar_gedung_id" name="id_gedung" required>
                    <?php foreach ($gedungs as$g): ?>
                        <option value="<?= (int) $g['id_gedung'] ?>" data-max-lantai="<?= (int) $g['jumlah_lantai'] ?>" <?= (int) $g['id_gedung'] === (int)$selectedGedungId ? 'selected' : '' ?>>
                            <?= esc((string) $g['nama_gedung']) ?> (<?= esc((string)$g['jenis_asrama']) ?> - <?= (int) $g['jumlah_lantai'] ?> Lantai)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="nomor_kamar">Nomor Kamar <span class="req">*</span></label>
                    <input type="text" id="nomor_kamar" name="nomor_kamar" placeholder="Contoh: PA-105" required>
                </div>
                <div class="form-group">
                    <label for="kamar_lantai">Lantai <span class="req">*</span></label>
                    <input type="number" id="kamar_lantai" name="lantai" min="1" max="20" value="1" required>
                    <small class="muted-sm" id="kamar_lantai_hint" style="display:block;margin-top:4px;font-size:11.5px;color:var(--mahad-muted);"></small>
                </div>
            </div>

            <div class="form-group">
                <label for="kamar_kapasitas">Kapasitas (Tempat Tidur) <span class="req">*</span></label>
                <input type="number" id="kamar_kapasitas" name="kapasitas" min="1" max="20" value="4" required>
                <small class="form-hint">Jumlah mahasantri yang dapat menempati kamar ini (biasanya 2–4 orang).</small>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="#modalKamar">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kamar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Kamar (Ketik HAPUS) -->
<div id="modalHapusKamar" class="modal-backdrop" style="display:none;" aria-modal="true" role="dialog">
    <div class="modal-card">
        <span class="badge-status st-danger mb-8">Konfirmasi Penghapusan</span>
        <h3>Hapus Kamar Asrama?</h3>
        <p class="muted-sm mb-12">Anda akan menghapus kamar <strong id="hapusKamarNomor"></strong>.</p>
        <form action="<?= base_url('/pengurus/kamar/hapus') ?>" method="post" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" id="hapus_kamar_id" name="id_kamar" value="">
            <div class="form-group">
                <label for="hapus_kamar_keyword">Ketik kata kunci <strong>HAPUS</strong> <span class="req">*</span></label>
                <input type="text" id="hapus_kamar_keyword" name="kata_kunci" placeholder="Ketik HAPUS" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="#modalHapusKamar">Batal</button>
                <button type="submit" class="btn btn-danger">Hapus Kamar</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>