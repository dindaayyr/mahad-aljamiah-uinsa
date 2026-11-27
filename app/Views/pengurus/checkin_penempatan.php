<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Check-in & Penempatan Kamar</h1>
        <p class="muted">Verifikasi kelengkapan berkas saat kedatangan dan tetapkan kamar sesuai kategori & jenis asrama.</p>
    </div>
</div>

<div class="grid-2">
    <div class="card-box">
        <h3>Mahasantri Menunggu Penempatan</h3>
        <p class="muted-sm mb-12">Menampilkan pendaftar berstatus Mukim Resmi / Lunas yang belum memiliki kamar aktif.</p>

        <form action="<?= base_url('/pengurus/checkin') ?>" method="get" class="filter-bar mb-12">
            <input type="text" name="q" value="<?= esc((string) $q) ?>" placeholder="Cari nama atau no. registrasi..." class="input-search">
            <select name="jenis_asrama" class="select-compact" onchange="this.form.submit()">
                <option value="SEMUA" <?= $asrama === 'SEMUA' ? 'selected' : '' ?>>Semua</option>
                <option value="PUTRA" <?= $asrama === 'PUTRA' ? 'selected' : '' ?>>Putra</option>
                <option value="PUTRI" <?= $asrama === 'PUTRI' ? 'selected' : '' ?>>Putri</option>
            </select>
            <button type="submit" class="btn btn-sm btn-outline">Cari</button>
        </form>

        <div class="candidate-list">
            <?php if (empty($menungguList)): ?>
                <p class="muted-sm">Tidak ada mahasantri yang menunggu penempatan kamar.</p>
            <?php else: ?>
                <?php foreach ($menungguList as$m): ?>
                    <?php $isSel =$terpilih && (int) $terpilih['id_pendaftaran'] === (int)$m['id_pendaftaran']; ?>
                    <a href="<?= base_url('/pengurus/checkin?pendaftaran_id=' . (int) $m['id_pendaftaran']) ?>" class="candidate-item <?= $isSel ? 'active' : '' ?>">
                        <div>
                            <strong><?= esc((string) $m['nama_lengkap']) ?></strong>
                            <small class="muted d-block"><?= esc((string) $m['nomor_registrasi']) ?> • <?= esc((string)$m['program_studi']) ?></small>
                        </div>
                        <div class="text-right">
                            <span class="badge-gray"><?= esc((string) $m['jenis_asrama']) ?></span>
                            <small class="d-block muted"><?= esc(str_replace('_', ' ', (string) $m['status_pendaftaran'])) ?></small>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-box">
        <?php if (! $terpilih): ?>
            <p class="muted">Pilih mahasantri pada daftar di sebelah kiri untuk melakukan check-in dan penempatan kamar.</p>
        <?php else: ?>
            <h3>Formulir Check-in & Penempatan Kamar</h3>
            <div class="summary-box mb-16">
                <div><strong>Nama:</strong> <?= esc((string) $terpilih['nama_lengkap']) ?></div>
                <div><strong>No. Registrasi:</strong> <?= esc((string) $terpilih['nomor_registrasi']) ?></div>
                <div><strong>Status:</strong> <span class="badge-status st-success"><?= esc(str_replace('_', ' ', (string) $terpilih['status_pendaftaran'])) ?></span></div>
                <div><strong>Asrama Wajib:</strong> <strong><?= esc((string) $terpilih['jenis_asrama']) ?></strong></div>
            </div>

            <form action="<?= base_url('/pengurus/checkin/tempatkan') ?>" method="post" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="id_pendaftaran" value="<?= (int) $terpilih['id_pendaftaran'] ?>">

                <h4>1. Checklist Dokumen Kedatangan (Wajib Lengkap)</h4>
                <label class="checkbox-inline"><input type="checkbox" name="dok_bukti_pendaftaran" value="1" required> <span>Bukti pendaftaran online tercetak</span></label>
                <label class="checkbox-inline"><input type="checkbox" name="dok_surat_pernyataan" value="1" required> <span>Surat pernyataan bermeterai Rp 10.000 bertanda tangan mahasantri & wali</span></label>
                <label class="checkbox-inline"><input type="checkbox" name="dok_bukti_pembayaran" value="1" required> <span>Bukti pembayaran sah transaksi VA BTN</span></label>
                <label class="checkbox-inline"><input type="checkbox" name="dok_pasfoto" value="1" required> <span>Pasfoto resmi 3x4</span></label>

                <div class="form-group mt-12">
                    <label for="id_kamar">2. Pilih Kamar Tujuan (Sesuai <?= esc((string) $terpilih['jenis_asrama']) ?>) <span class="req">*</span></label>
                    <select id="id_kamar" name="id_kamar" required>
                        <option value="">-- Pilih Kamar --</option>
                        <?php foreach ($kamarTersedia as$k): ?>
                            <?php if ($k['jenis_asrama'] !==$terpilih['jenis_asrama']) continue; ?>
                            <?php $disabled = ((int) $k['sisa_kamar'] <= 0 || (int) $k['sisa_gedung'] <= 0); ?>
                            <option value="<?= (int) $k['id_kamar'] ?>" <?= $disabled ? 'disabled' : '' ?>>
                                <?= esc((string) $k['nama_gedung']) ?> — Kamar <?= esc((string) $k['nomor_kamar']) ?> (Lt <?= (int)$k['lantai'] ?>) • Sisa kamar: <?= (int) $k['sisa_kamar'] ?> <?=$disabled ? '[PENUH]' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="keterangan">Catatan Penempatan (Opsional)</label>
                    <input type="text" id="keterangan" name="keterangan" placeholder="Contoh: Penempatan awal gelombang I">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Simpan Check-in & Tempatkan Kamar</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>