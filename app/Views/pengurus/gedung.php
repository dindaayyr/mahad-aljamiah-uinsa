<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Manajemen Gedung Asrama</h1>
        <p class="muted">Kelola data gedung asrama, kategori (Putra/Putri), jumlah lantai, dan kapasitas total penghuni.</p>
    </div>
    <button type="button" id="btnOpenTambahGedung" class="btn btn-primary">+ Tambah Gedung</button>
</div>

<div class="grid-2 mb-20">
    <div class="card-box">
        <div class="flex-between mb-8">
            <span class="badge-soft">KATEGORI PUTRA</span>
            <small class="muted"><?= (int) $jumlahGedungPutra ?> Gedung Aktif</small>
        </div>
        <h3>Total Kapasitas Putra</h3>
        <div class="metric-big"><?= (int) $totalTerisiPutra ?> / <?= (int) $totalKapasitasPutra ?> <small>penghuni</small></div>
        <div class="progress-bar mt-8">
            <?php $pctPa = $totalKapasitasPutra > 0 ? min(100, round(($totalTerisiPutra / $totalKapasitasPutra) * 100)) : 0; ?>
            <div class="progress-fill bg-green" style="width: <?= $pctPa ?>%;"></div>
        </div>
    </div>

    <div class="card-box">
        <div class="flex-between mb-8">
            <span class="badge-soft">KATEGORI PUTRI</span>
            <small class="muted"><?= (int) $jumlahGedungPutri ?> Gedung Aktif</small>
        </div>
        <h3>Total Kapasitas Putri</h3>
        <div class="metric-big"><?= (int) $totalTerisiPutri ?> / <?= (int) $totalKapasitasPutri ?> <small>penghuni</small></div>
        <div class="progress-bar mt-8">
            <?php $pctPi = $totalKapasitasPutri > 0 ? min(100, round(($totalTerisiPutri / $totalKapasitasPutri) * 100)) : 0; ?>
            <div class="progress-fill bg-green" style="width: <?= $pctPi ?>%;"></div>
        </div>
    </div>
</div>

<div class="card-box">
    <h3>Daftar Gedung Asrama</h3>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Gedung</th>
                    <th>Kategori</th>
                    <th>Lantai</th>
                    <th>Terisi / Kapasitas</th>
                    <th>Sisa</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($gedungs as $g): ?>
                    <tr>
                        <td><code><?= esc((string) $g['kode_gedung']) ?></code></td>
                        <td><strong><?= esc((string) $g['nama_gedung']) ?></strong></td>
                        <td><span class="badge-gray"><?= esc((string) $g['jenis_asrama']) ?></span></td>
                        <td><?= (int) $g['jumlah_lantai'] ?> Lantai</td>
                        <td><strong><?= (int) $g['terisi'] ?></strong> / <?= (int) $g['kapasitas_total'] ?></td>
                        <td><?= (int) $g['sisa'] ?></td>
                        <td class="action-cell">
                            <a href="<?= base_url('/pengurus/kamar?gedung_id=' . (int) $g['id_gedung']) ?>" class="btn btn-sm btn-outline">Kamar</a>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline btn-edit-gedung"
                                data-id="<?= (int) $g['id_gedung'] ?>"
                                data-kode="<?= esc((string) $g['kode_gedung']) ?>"
                                data-nama="<?= esc((string) $g['nama_gedung']) ?>"
                                data-asrama="<?= esc((string) $g['jenis_asrama']) ?>"
                                data-lantai="<?= (int) $g['jumlah_lantai'] ?>"
                                data-kapasitas="<?= (int) $g['kapasitas_total'] ?>"
                            >Edit</button>
                            <button
                                type="button"
                                class="btn btn-sm btn-danger-outline btn-delete-gedung"
                                data-id="<?= (int) $g['id_gedung'] ?>"
                                data-nama="<?= esc((string) $g['nama_gedung']) ?>"
                            >Hapus</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah / Edit Gedung -->
<div id="modalGedung" class="modal-backdrop modal-draggable-wrap" style="display:none;" aria-modal="true" role="dialog">
    <div class="modal-card modal-draggable">
        <div class="modal-header-draggable" title="Klik dan tahan untuk menggeser modal">
            <h3 id="modalGedungTitle">Tambah Gedung Asrama</h3>
            <span class="drag-hint">⋮⋮ Geser Modal</span>
            <button type="button" class="btn-close-modal" data-close-modal="#modalGedung" title="Tutup">&times;</button>
        </div>
        <form action="<?= base_url('/pengurus/gedung/simpan') ?>" method="post" class="form-stack mt-8">
            <?= csrf_field() ?>
            <input type="hidden" id="gedung_id" name="id_gedung" value="0">

            <div class="grid-2">
                <div class="form-group">
                    <label for="kode_gedung">Kode Gedung <span class="req">*</span></label>
                    <input type="text" id="kode_gedung" name="kode_gedung" placeholder="Contoh: GD-PA1" required>
                </div>
                <div class="form-group">
                    <label for="jenis_asrama">Kategori Asrama <span class="req">*</span></label>
                    <select id="jenis_asrama" name="jenis_asrama" required>
                        <option value="PUTRA">PUTRA</option>
                        <option value="PUTRI">PUTRI</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="nama_gedung">Nama Gedung <span class="req">*</span></label>
                <input type="text" id="nama_gedung" name="nama_gedung" placeholder="Contoh: Rusunawa Putra A" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="jumlah_lantai">Jumlah Lantai <span class="req">*</span></label>
                    <input type="number" id="jumlah_lantai" name="jumlah_lantai" min="1" max="20" value="4" required>
                </div>
                <div class="form-group">
                    <label for="kapasitas_total">Kapasitas Total <span class="req">*</span></label>
                    <input type="number" id="kapasitas_total" name="kapasitas_total" min="1" value="100" required>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="#modalGedung">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Gedung</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Gedung (Ketik HAPUS) -->
<div id="modalHapusGedung" class="modal-backdrop" style="display:none;" aria-modal="true" role="dialog">
    <div class="modal-card">
        <span class="badge-status st-danger mb-8">Konfirmasi Penghapusan</span>
        <h3>Hapus Gedung Asrama?</h3>
        <p class="muted-sm mb-12">Anda akan menghapus gedung <strong id="hapusGedungNama"></strong>. Tindakan ini tidak dapat dibatalkan.</p>
        <form action="<?= base_url('/pengurus/gedung/hapus') ?>" method="post" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" id="hapus_gedung_id" name="id_gedung" value="">
            <div class="form-group">
                <label for="hapus_gedung_keyword">Ketik kata kunci <strong>HAPUS</strong> <span class="req">*</span></label>
                <input type="text" id="hapus_gedung_keyword" name="kata_kunci" placeholder="Ketik HAPUS" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="#modalHapusGedung">Batal</button>
                <button type="submit" class="btn btn-danger">Hapus Gedung</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>