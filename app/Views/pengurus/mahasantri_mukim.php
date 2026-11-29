<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Data Mahasantri Mukim</h1>
        <p class="muted">Data mahasiswa, pembayaran, periode, dan penempatan aktif terhubung langsung dengan pendaftaran.</p>
    </div>
</div>

<div class="card-box">
    <form action="<?= base_url('/pengurus/mukim') ?>" method="get" class="filter-bar mb-16">
        <input type="text" name="q" value="<?= esc((string) $filters['q']) ?>" placeholder="Cari nama, NIM, atau no. registrasi..." class="input-search">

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

        <select name="jalur" class="select-compact" onchange="this.form.submit()">
            <option value="SEMUA" <?= ($filters['jalur'] ?? 'SEMUA') === 'SEMUA' ? 'selected' : '' ?>>Semua Jalur</option>
            <option value="BARU" <?= ($filters['jalur'] ?? '') === 'BARU' ? 'selected' : '' ?>>Mahasantri Baru</option>
            <option value="LAMA" <?= ($filters['jalur'] ?? '') === 'LAMA' ? 'selected' : '' ?>>Mahasantri Lama</option>
        </select>

        <select name="periode_id" class="select-compact" onchange="this.form.submit()">
            <option value="0">Semua Gelombang</option>
            <?php foreach ($periodes as $periode): ?>
                <option value="<?= (int) $periode['id_periode'] ?>" <?= (int) $filters['periode_id'] === (int) $periode['id_periode'] ? 'selected' : '' ?>>
                    <?= esc((string) $periode['nama_periode']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Pendaftaran / Periode</th>
                    <th>Gelombang</th>
                    <th>Asrama / Jalur</th>
                    <th>Pembayaran</th>
                    <th>Status Mukim</th>
                    <th>Gedung / Kamar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($mukimList)): ?>
                    <tr><td colspan="8" class="text-center muted">Belum ada data mahasantri mukim yang sesuai filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($mukimList as $row): ?>
                        <tr>
                            <td>
                                <strong><?= esc((string) $row['nama_lengkap']) ?></strong><br>
                                <small class="muted">NIM <?= esc((string) ($row['nim'] ?: '-')) ?> • <?= esc((string) ($row['program_studi'] ?: '-')) ?></small><br>
                                <small class="muted"><?= esc((string) ($row['no_whatsapp'] ?: '-')) ?></small>
                            </td>
                            <td>
                                <code><?= esc((string) $row['nomor_registrasi']) ?></code><br>
                                <small class="muted"><?= esc((string) $row['nama_periode']) ?></small>
                            </td>
                            <td><?= (int) $row['gelombang_ke'] ?></td>
                            <td><?= esc((string) $row['jenis_asrama']) ?> • <?= esc($row['kategori_pendaftar'] === 'LAMA' ? 'Lama' : 'Baru') ?></td>
                            <td>
                                <span class="badge-status <?= $row['status_pembayaran'] === 'LUNAS' ? 'st-success' : 'st-warning' ?>">
                                    <?= esc((string) $row['status_pembayaran']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-status <?= $row['status_pendaftaran'] === 'MUKIM_RESMI' ? 'st-success' : 'st-danger' ?>">
                                    <?= esc(str_replace('_', ' ', (string) $row['status_pendaftaran'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (! empty($row['nomor_kamar']) && $row['status_pendaftaran'] === 'MUKIM_RESMI'): ?>
                                    <strong><?= esc((string) $row['nomor_kamar']) ?></strong> — <?= esc((string) $row['nama_gedung']) ?>
                                    <br><small class="muted">Masuk <?= esc((string) ($row['tgl_masuk'] ?: '-')) ?></small>
                                <?php else: ?>
                                    <span class="muted">Belum ditempatkan / Dilepas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status_pendaftaran'] === 'MUKIM_RESMI'): ?>
                                    <a class="btn btn-sm btn-outline" href="<?= site_url('pengurus/pendaftar/' . (int) $row['id_pendaftaran']) ?>">Detail</a>
                                    <?php if (! empty($row['id_penempatan'])): ?>
                                        <form action="<?= base_url('/pengurus/mukim/pindah-kamar') ?>" method="post" class="form-stack" style="min-width:190px;margin:6px 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_pendaftaran" value="<?= (int) $row['id_pendaftaran'] ?>">
                                            <select name="id_kamar" required aria-label="Pilih kamar tujuan">
                                                <?php foreach ($kamarPilihan as $kamar): ?>
                                                    <?php
                                                    if ($kamar['jenis_asrama'] !== $row['jenis_asrama']) {
                                                        continue;
                                                    }
                                                    $kamarSaatIni = (int) $kamar['id_kamar'] === (int) $row['id_kamar'];
                                                    $penuh = (int) $kamar['sisa_kamar'] <= 0
                                                        || ((int) $kamar['sisa_gedung'] <= 0 && (int) $kamar['id_gedung'] !== (int) $row['id_gedung']);
                                                    ?>
                                                    <option value="<?= (int) $kamar['id_kamar'] ?>" <?= $kamarSaatIni ? 'selected' : '' ?> <?= $penuh && ! $kamarSaatIni ? 'disabled' : '' ?>>
                                                        <?= esc((string) $kamar['nama_gedung'] . ' • ' . $kamar['nomor_kamar'] . ' (sisa ' . $kamar['sisa_kamar'] . ')') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline">Pindah kamar</button>
                                        </form>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-primary" href="<?= site_url('pengurus/checkin?pendaftaran_id=' . (int) $row['id_pendaftaran']) ?>">Tempatkan</a>
                                    <?php endif; ?>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger-outline btn-ubah-tidak-mukim"
                                        data-id="<?= (int) $row['id_pendaftaran'] ?>"
                                        data-nama="<?= esc((string) $row['nama_lengkap']) ?>"
                                        data-noreg="<?= esc((string) $row['nomor_registrasi']) ?>"
                                    >Ubah Tidak Mukim</button>
                                <?php else: ?>
                                    <a class="btn btn-sm btn-outline" href="<?= site_url('pengurus/pendaftar/' . (int) $row['id_pendaftaran']) ?>">Detail</a>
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