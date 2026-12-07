<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="mb-12">
    <a href="<?= base_url('/pengurus/pendaftar') ?>" class="link-muted">← Kembali ke Data Pendaftar</a>
</div>

<div class="page-head-row">
    <div>
        <h1><?= esc((string) $detail['nama_lengkap']) ?></h1>
        <p class="muted">
            No. Reg: <strong><?= esc((string) $detail['nomor_registrasi']) ?></strong> •
            <?= esc((string) $detail['program_studi']) ?> •
            <?= esc((string) $detail['fakultas']) ?> •
            <?= esc((string) $detail['nama_periode']) ?>
        </p>
    </div>
    <div class="badge-group">
        <span class="badge-status st-info"><?= esc(str_replace('_', ' ', (string) $detail['status_pendaftaran'])) ?></span>
        <span class="badge-gray"><?= esc($detail['kategori_pendaftar'] === 'LAMA' ? 'Mahasantri Lama' : 'Mahasantri Baru') ?></span>
        <?php if (! empty($detail['is_simulasi'])): ?>
            <span class="badge-warning">DATA SIMULASI</span>
        <?php endif; ?>
        <span class="badge-gray"><?= esc((string) $detail['jenis_asrama']) ?></span>
    </div>
</div>

<div class="tabs-bar mb-16">
    <a href="?tab=data-diri" class="tab-link <?= $tabAktif === 'data-diri' ? 'active' : '' ?>">Data Diri</a>
    <a href="?tab=berkas" class="tab-link <?= $tabAktif === 'berkas' ? 'active' : '' ?>">Berkas</a>
    <a href="?tab=pembayaran" class="tab-link <?= $tabAktif === 'pembayaran' ? 'active' : '' ?>">Pembayaran</a>
    <a href="?tab=riwayat" class="tab-link <?= $tabAktif === 'riwayat' ? 'active' : '' ?>">Riwayat Status</a>
</div>

<?php if ($tabAktif === 'data-diri'): ?>
    <div class="grid-2">
        <div class="card-box">
            <h3>Identitas Pribadi & Akademik</h3>
            <dl class="detail-dl">
                <dt>Nama Lengkap</dt><dd><?= esc((string) $detail['nama_lengkap']) ?></dd>
                <dt>NIM</dt><dd><?= esc((string) ($detail['nim'] ?: '-')) ?></dd>
                <dt>Email Aktif</dt><dd><?= esc((string) $detail['email']) ?></dd>
                <dt>No. WhatsApp</dt><dd><?= esc((string) $detail['no_whatsapp']) ?></dd>
                <dt>Tempat, Tgl Lahir</dt><dd><?= esc((string) $detail['tempat_lahir']) ?>, <?= esc((string) $detail['tgl_lahir']) ?></dd>
                <dt>Alamat Domisili</dt><dd><?= esc((string) $detail['alamat_domisili']) ?></dd>
                <dt>Jalur Masuk / Semester</dt><dd><?= esc((string) $detail['jalur_masuk']) ?> • Semester <?= (int) $detail['semester'] ?></dd>
                <dt>Status Beasiswa</dt><dd><?= esc((string) $detail['status_beasiswa']) ?></dd>
            </dl>
        </div>

        <div class="card-box">
            <h3>Data Orang Tua / Wali & Kemampuan</h3>
            <dl class="detail-dl">
                <dt>Nama Ayah</dt><dd><?= esc((string) ($ortu['nama_ayah'] ?? '-')) ?> (<?= esc((string) ($ortu['pekerjaan_ayah'] ?? '-')) ?>)</dd>
                <dt>Nama Ibu</dt><dd><?= esc((string) ($ortu['nama_ibu'] ?? '-')) ?> (<?= esc((string) ($ortu['pekerjaan_ibu'] ?? '-')) ?>)</dd>
                <dt>No. WA Wali</dt><dd><?= esc((string) ($ortu['no_whatsapp_wali'] ?? '-')) ?></dd>
                <dt>Alamat Orang Tua</dt><dd><?= esc((string) ($ortu['alamat_orang_tua'] ?? '-')) ?></dd>
                <dt>Bahasa Arab / Inggris</dt><dd><?= esc((string) ($kemampuan['bahasa_arab'] ?? '-')) ?> / <?= esc((string) ($kemampuan['bahasa_inggris'] ?? '-')) ?></dd>
                <dt>Baca Al-Qur'an</dt><dd><?= esc((string) ($kemampuan['baca_alquran'] ?? '-')) ?></dd>
                <dt>Hafalan Al-Qur'an</dt><dd><?= esc((string) ($kemampuan['hafalan_alquran'] ?? '-')) ?></dd>
                <dt>Prestasi</dt><dd><?= esc((string) ($kemampuan['prestasi'] ?: '-')) ?></dd>
            </dl>
        </div>
    </div>
<?php elseif ($tabAktif === 'berkas'): ?>
    <div class="card-box">
        <h3>Berkas Unggahan Pendaftar</h3>
        <div class="grid-2">
            <?php foreach ($berkas as $b): ?>
                <div class="doc-preview-card">
                    <strong><?= esc((string) $b['jenis_berkas']) ?></strong>
                    <p class="muted-sm"><?= esc((string) $b['nama_file']) ?> (<?= strtoupper((string) $b['format_file']) ?>, <?= (int) $b['ukuran_kb'] ?> KB)</p>
                    <span class="badge-status st-success"><?= esc((string) $b['status_validasi']) ?></span>
                    <div class="mt-12">
                        <a href="<?= base_url('pengurus/pendaftar/' . (int) $b['id_pendaftaran'] . '/berkas/' . (int) $b['id_berkas']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Lihat / Buka Berkas</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php elseif ($tabAktif === 'pembayaran'): ?>
    <div class="card-box">
        <h3>Ringkasan & Riwayat Pembayaran VA BTN</h3>
        <p class="muted-sm mb-12">
            Nomor VA: <strong><?= esc((string) ($detail['nomor_va'] ?? '-')) ?></strong> •
            Terbayar: <strong>Rp <?= number_format($totalTerbayar, 0, ',', '.') ?></strong> •
            Sisa: <strong>Rp <?= number_format($sisaTagihan, 0, ',', '.') ?></strong>
        </p>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Referensi</th>
                        <th>Jenis</th>
                        <th>Kanal</th>
                        <th>Nominal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pembayaranList)): ?>
                        <tr><td colspan="6" class="text-center muted">Belum ada transaksi pembayaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pembayaranList as $trx): ?>
                            <tr>
                                <td><?= esc((string) $trx['waktu_bayar']) ?></td>
                                <td><code><?= esc((string) $trx['referensi_transaksi']) ?></code></td>
                                <td><?= esc((string) $trx['jenis_pembayaran']) ?></td>
                                <td><?= esc((string) $trx['kanal_pembayaran']) ?></td>
                                <td>Rp <?= number_format((float) $trx['nominal'], 0, ',', '.') ?></td>
                                <td><span class="badge-status st-success"><?= esc((string) $trx['status_pembayaran']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card-box">
        <h3>Riwayat Status & Penempatan Asrama</h3>
        <dl class="detail-dl">
            <dt>Waktu Daftar</dt><dd><?= esc((string) $detail['waktu_daftar']) ?></dd>
            <dt>Batas Bayar Pertama (24 Jam)</dt><dd><?= esc((string) $detail['batas_pembayaran_pertama']) ?></dd>
            <dt>Waktu Slot Tentatif</dt><dd><?= esc((string) ($detail['waktu_slot_tentatif'] ?: '-')) ?></dd>
            <dt>Waktu Lunas</dt><dd><?= esc((string) ($detail['waktu_lunas'] ?: '-')) ?></dd>
            <dt>Waktu Mukim Resmi</dt><dd><?= esc((string) ($detail['waktu_mukim_resmi'] ?: '-')) ?></dd>
            <dt>Penempatan Kamar</dt>
            <dd>
                <?php if ($penempatan): ?>
                    <?= esc((string) $penempatan['nama_gedung']) ?> — Kamar <?= esc((string) $penempatan['nomor_kamar']) ?> (Masuk: <?= esc((string) $penempatan['tgl_masuk']) ?>)
                <?php else: ?>
                    Belum ditempatkan
                <?php endif; ?>
            </dd>
        </dl>
        <?php if ($pembatalan): ?>
            <div class="alert-danger-box" style="margin-top:16px;">
                <strong>Riwayat pembatalan</strong>
                <p class="muted-sm">
                    <?= esc((string) $pembatalan['waktu_pembatalan']) ?> • <?= esc((string) $pembatalan['pemicu']) ?><br>
                    <?= esc((string) $pembatalan['alasan']) ?>
                </p>
            </div>
        <?php endif; ?>
        <?php if (! empty($penempatanRiwayat)): ?>
            <h4>Riwayat Perubahan Kamar</h4>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Gedung / Kamar</th>
                            <th>Tanggal Masuk</th>
                            <th>Tanggal Keluar</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($penempatanRiwayat as $riwayat): ?>
                            <tr>
                                <td><?= esc((string) $riwayat['nama_gedung']) ?> / <?= esc((string) $riwayat['nomor_kamar']) ?></td>
                                <td><?= esc((string) $riwayat['tgl_masuk']) ?></td>
                                <td><?= esc((string) ($riwayat['tgl_keluar'] ?: '-')) ?></td>
                                <td><?= esc((string) $riwayat['status_penempatan']) ?></td>
                                <td><?= esc((string) ($riwayat['keterangan'] ?: '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>