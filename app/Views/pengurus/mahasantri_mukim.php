<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Data Mahasantri Mukim</h1>
        <p class="muted">Daftar mahasantri berstatus Mukim Resmi maupun Tidak Mukim beserta penempatan kamar dan pengelolaan status mukim.</p>
    </div>
</div>

<div class="card-box">
    <form action="<?= base_url('/pengurus/mukim') ?>" method="get" class="filter-bar mb-16">
        <input type="text" name="q" value="<?= esc((string) $filters['q']) ?>" placeholder="Cari nama atau no. registrasi..." class="input-search">

        <select name="status" class="select-compact" onchange="this.form.submit()">
            <option value="SEMUA" <?= $filters['status'] === 'SEMUA' ? 'selected' : '' ?>>Semua Status</option>
            <option value="MUKIM_RESMI" <?= $filters['status'] === 'MUKIM_RESMI' ? 'selected' : '' ?>>Mukim Resmi</option>
            <option value="TIDAK_MUKIM" <?= $filters['status'] === 'TIDAK_MUKIM' ? 'selected' : '' ?>>Tidak Mukim</option>
        </select>

        <select name="jenis_asrama" class="select-compact" onchange="this.form.submit()">
            <option value="" <?= $filters['jenis_asrama'] === '' ? 'selected' : '' ?>>Putra & Putri</option>
            <option value="PUTRA" <?= $filters['jenis_asrama'] === 'PUTRA' ? 'selected' : '' ?>>Putra</option>
            <option value="PUTRI" <?= $filters['jenis_asrama'] === 'PUTRI' ? 'selected' : '' ?>>Putri</option>
        </select>

        <select name="gedung_id" class="select-compact" onchange="this.form.submit()">
            <option value="0">Semua Gedung</option>
            <?php foreach ($gedungs as $g): ?>
                <option value="<?= (int) $g['id_gedung'] ?>" <?= (int) $filters['gedung_id'] === (int) $g['id_gedung'] ? 'selected' : '' ?>>
                    <?= esc((string) $g['nama_gedung']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nama Mahasantri</th>
                    <th>No. Registrasi</th>
                    <th>Asrama / Jalur</th>
                    <th>Gedung & Kamar</th>
                    <th>Status</th>
                    <th>Tgl Masuk</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mukimList)): ?>
                    <tr><td colspan="7" class="text-center muted">Belum ada data mahasantri mukim yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($mukimList as $row): ?>
                        <tr>
                            <td><strong><?= esc((string) $row['nama_lengkap']) ?></strong></td>
                            <td><code><?= esc((string) $row['nomor_registrasi']) ?></code></td>
                            <td><?= esc((string) $row['jenis_asrama']) ?> • <?= esc($row['kategori_pendaftar'] === 'LAMA' ? 'Lama' : 'Baru') ?></td>
                            <td>
                                <?php if (! empty($row['nomor_kamar']) && $row['status_pendaftaran'] === 'MUKIM_RESMI'): ?>
                                    <strong><?= esc((string) $row['nomor_kamar']) ?></strong> — <?= esc((string) $row['nama_gedung']) ?>
                                <?php else: ?>
                                    <span class="muted">Belum ditempatkan / Dilepas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge-status <?= $row['status_pendaftaran'] === 'MUKIM_RESMI' ? 'st-success' : 'st-danger' ?>">
                                    <?= esc(str_replace('_', ' ', (string) $row['status_pendaftaran'])) ?>
                                </span>
                            </td>
                            <td><?= esc((string) ($row['tgl_masuk'] ?: '-')) ?></td>
                            <td>
                                <?php if ($row['status_pendaftaran'] === 'MUKIM_RESMI'): ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger-outline btn-ubah-tidak-mukim"
                                        data-id="<?= (int) $row['id_pendaftaran'] ?>"
                                        data-nama="<?= esc((string) $row['nama_lengkap']) ?>"
                                        data-noreg="<?= esc((string) $row['nomor_registrasi']) ?>"
                                    >Ubah Tidak Mukim</button>
                                <?php else: ?>
                                    <small class="muted"><?= esc((string) ($row['alasan_tidak_mukim'] ?: '-')) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Konfirmasi Ubah Status Menjadi TIDAK MUKIM (SDD ID 7.2) -->
<div id="modalTidakMukim" class="modal-backdrop" style="display:none;" aria-modal="true" role="dialog">
    <div class="modal-card">
        <span class="badge-status st-danger mb-8">Perubahan Status Kritis</span>
        <h3>Ubah Status Menjadi Tidak Mukim?</h3>
        <p class="muted-sm mb-12">
            Mahasantri: <strong id="tmNama"></strong> (<code id="tmNoreg"></code>).<br>
            Kamar dan slot kuota akan langsung dilepas ke ketersediaan sistem, dan dana yang telah masuk bersifat <strong>non-refundable</strong>.
        </p>

        <form action="<?= base_url('/pengurus/mukim/ubah-status') ?>" method="post" class="form-stack">
            <?= csrf_field() ?>
            <input type="hidden" id="tm_pendaftaran_id" name="id_pendaftaran" value="">

            <div class="form-group">
                <label for="alasan_tidak_mukim">Alasan Perubahan Status <span class="req">*</span></label>
                <select id="alasan_tidak_mukim" name="alasan_tidak_mukim" required>
                    <option value="">-- Pilih Alasan --</option>
                    <option value="MENGUNDURKAN_DIRI">Mengundurkan diri</option>
                    <option value="DIKELUARKAN">Dikeluarkan</option>
                    <option value="BERHENTI_TINGGAL">Berhenti tinggal</option>
                </select>
            </div>

            <div class="form-group">
                <label for="tm_keyword">Ketik kata kunci <strong>TIDAK MUKIM</strong> untuk konfirmasi <span class="req">*</span></label>
                <input type="text" id="tm_keyword" name="kata_kunci" placeholder="Ketik TIDAK MUKIM" required>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="#modalTidakMukim">Batal</button>
                <button type="submit" class="btn btn-danger">Konfirmasi Tidak Mukim</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>