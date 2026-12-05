<?= $this->extend('layouts/public_layout') ?>

<?= $this->section('content') ?>
<?php
$tanggalTenggat = ! empty($pendaftaran['tgl_tenggat_pelunasan'] ?? null)
    ? date('d M Y', strtotime((string) $pendaftaran['tgl_tenggat_pelunasan']))
    : '-';
?>
<?php if (! $pendaftaran): ?>
    <div class="card-box">
        <h2>Belum Ada Data Pendaftaran</h2>
        <p class="muted">Anda belum memiliki pendaftaran aktif. Silakan mulai pendaftaran melalui halaman utama.</p>
        <a href="<?= base_url('/') ?>" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
<?php else: ?>
    <div class="page-head-row">
        <div>
            <span class="badge-status st-info"><?= esc(str_replace('_', ' ', (string) $pendaftaran['status_pendaftaran'])) ?></span>
            <span class="badge-gray"><?= esc((string) $pendaftaran['nama_periode']) ?></span>
            <span class="badge-gray"># <?= esc((string) $pendaftaran['nomor_registrasi']) ?></span>
            <h1>Status & <span class="title-highlight">Pembayaran</span></h1>
            <p class="muted">
                <strong><?= esc((string) $pendaftaran['nama_lengkap']) ?></strong> •
                <?= esc((string) $pendaftaran['program_studi']) ?> •
                <?= esc((string) $pendaftaran['fakultas']) ?>
            </p>
        </div>
    </div>

    <div class="card-box mb-16">
        <div class="flex-between mb-8">
            <strong>Progres Pembayaran Mukim: <?= esc((string) $persenProgres) ?>%</strong>
            <span class="muted-sm">Terbayar: Rp <?= number_format($totalTerbayar, 0, ',', '.') ?> dari Rp <?= number_format((float) $pendaftaran['total_tagihan'], 0, ',', '.') ?></span>
        </div>
        <div class="progress-bar">
            <div class="progress-fill bg-green" style="width: <?= esc((string) $persenProgres) ?>%;"></div>
        </div>
    </div>

    <div class="grid-3 mb-20">
        <div class="card-metric">
            <small class="muted">TOTAL BIAYA MA'HAD</small>
            <div class="metric-big">Rp <?= number_format((float) $pendaftaran['total_tagihan'], 0, ',', '.') ?></div>
            <p class="metric-sub">Alokasi mukim penuh 1 tahun</p>
        </div>
        <div class="card-metric">
            <small class="muted">SUDAH DIBAYAR</small>
            <div class="metric-big text-green">Rp <?= number_format($totalTerbayar, 0, ',', '.') ?></div>
            <p class="metric-sub">Terverifikasi otomatis VA BCA</p>
        </div>
        <div class="card-metric">
            <small class="muted">SISA TAGIHAN</small>
            <div class="metric-big">Rp <?= number_format($sisaTagihan, 0, ',', '.') ?></div>
            <p class="metric-sub">Batas pelunasan: <?= esc($tanggalTenggat) ?></p>
        </div>
    </div>

    <?php
    $skemaTersimpan = (string) ($pendaftaran['skema_pembayaran'] ?? '');
    $belumBayar = $totalTerbayar <= 0;
    $bisaPilihSkema = $pendaftaran['status_pendaftaran'] === 'TERDAFTAR' && $belumBayar;
    $nominalSekarang = (float) ($tagihan['nominal_tagihan'] ?? 0);
    $transaksiMenunggu = false;
    $transaksiTahap = [];
    foreach ($riwayatBayar as $trx) {
        if (($trx['status_pembayaran'] ?? '') === 'MENUNGGU') {
            $transaksiMenunggu = true;
        }
        $transaksiTahap[(string) ($trx['jenis_pembayaran'] ?? '')] =
            $transaksiTahap[(string) ($trx['jenis_pembayaran'] ?? '')] ?? (string) ($trx['status_pembayaran'] ?? '');
    }
    $finpayTx = is_array($finpayTx ?? null) ? $finpayTx : null;
    $finpayMenunggu = $finpayTx && ($finpayTx['status_pembayaran'] ?? '') === 'MENUNGGU';
    $isMidtrans = $finpayTx && ($finpayTx['gateway_provider'] ?? '') === 'MIDTRANS';
    $providerLabel = 'Midtrans';
    $skemaLabel = $skemaTersimpan === 'ANGSUR_2_KALI' ? 'Angsur 2 Kali' : ($skemaTersimpan === 'LUNAS' ? 'Bayar Lunas' : 'Belum dipilih');
    $statusTagihan = $sisaTagihan <= 0
        ? 'LUNAS'
        : ((string) ($riwayatBayar[0]['status_pembayaran'] ?? 'MENUNGGU PEMBAYARAN'));
    $stageStatus = static function (string $type) use ($transaksiTahap): string {
        return $transaksiTahap[$type] ?? 'MENUNGGU PEMBAYARAN';
    };
    ?>
    <?php if ($bisaPilihSkema): ?>
        <div class="card-box mb-20">
            <h3>Pilih Skema Pembayaran</h3>
            <p class="muted-sm">Skema disimpan pada pendaftaran Anda. Pembayaran akan ditagihkan sesuai tahap yang sedang berlaku.</p>
            <form action="<?= site_url('mahasantri/pembayaran/skema') ?>" method="post">
                <?= csrf_field() ?>
                <div class="grid-2 mb-12">
                    <label class="card-box payment-plan-option">
                        <input type="radio" name="skema_pembayaran" value="LUNAS" required <?= $skemaTersimpan === 'LUNAS' ? 'checked' : '' ?>>
                        <strong>Bayar Lunas — Rp 8.000.000</strong>
                        <div class="muted-sm">Satu tagihan penuh. Status menjadi LUNAS setelah callback terverifikasi.</div>
                    </label>
                    <label class="card-box payment-plan-option <?= ! $angsuranTersedia ? 'is-disabled' : '' ?>">
                        <input type="radio" name="skema_pembayaran" value="ANGSUR_2_KALI" required <?= $skemaTersimpan === 'ANGSUR_2_KALI' ? 'checked' : '' ?> <?= ! $angsuranTersedia ? 'disabled' : '' ?>>
                        <strong>Angsur 2 Kali — DP Rp 5.000.000 + pelunasan Rp 3.000.000</strong>
                        <div class="muted-sm"><?= $angsuranTersedia ? 'DP mengubah status menjadi SLOT TENTATIF.' : 'Tidak tersedia mulai hari tenggat pelunasan (3 hari sebelum penutupan gelombang).' ?></div>
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Skema</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($skemaTersimpan !== ''): ?>
        <div class="card-box mb-20">
            <div class="flex-between mb-8" style="gap:14px;flex-wrap:wrap;">
                <div>
                    <span class="muted-sm">TAGIHAN MA'HAD</span>
                    <h3 style="margin:4px 0;"><?= esc($skemaLabel) ?></h3>
                </div>
                <span class="badge-status <?= $statusTagihan === 'TERVERIFIKASI' || $statusTagihan === 'LUNAS' ? 'st-success' : (in_array($statusTagihan, ['MENUNGGU', 'MENUNGGU PEMBAYARAN', 'KEDALUWARSA'], true) ? 'st-info' : 'st-danger') ?>"><?= esc(str_replace('_', ' ', $statusTagihan)) ?></span>
            </div>
            <div class="grid-3 mb-16">
                <div class="summary-box"><span class="muted-sm">Total biaya</span><strong>Rp <?= number_format((float) $pendaftaran['total_tagihan'], 0, ',', '.') ?></strong></div>
                <div class="summary-box"><span class="muted-sm">Bayar tahap ini</span><strong>Rp <?= number_format($nominalSekarang, 0, ',', '.') ?></strong></div>
                <div class="summary-box"><span class="muted-sm">Sisa tagihan</span><strong>Rp <?= number_format($sisaTagihan, 0, ',', '.') ?></strong></div>
            </div>

            <?php if ($skemaTersimpan === 'ANGSUR_2_KALI'): ?>
                <div class="payment-timeline mb-16">
                    <div class="payment-step <?= $stageStatus('DP_TENTATIF') === 'TERVERIFIKASI' ? 'is-done' : 'is-current' ?>">
                        <span class="payment-step-icon">1</span>
                        <div><strong>DP / Tahap 1 — Rp 5.000.000</strong><small>Status: <?= esc(str_replace('_', ' ', $stageStatus('DP_TENTATIF'))) ?></small><small>Batas pembayaran pertama: <?= esc(! empty($pendaftaran['batas_pembayaran_pertama']) ? date('d M Y, H.i', strtotime((string) $pendaftaran['batas_pembayaran_pertama'])) . ' WIB' : '-') ?></small></div>
                    </div>
                    <div class="payment-step <?= $stageStatus('PELUNASAN') === 'TERVERIFIKASI' ? 'is-done' : ($pendaftaran['status_pendaftaran'] === 'SLOT_TENTATIF' ? 'is-current' : '') ?>">
                        <span class="payment-step-icon">2</span>
                        <div><strong>Pelunasan / Tahap 2 — Rp 3.000.000</strong><small>Status: <?= esc(str_replace('_', ' ', $stageStatus('PELUNASAN'))) ?></small><small>Tenggat: <?= esc($tanggalTenggat) ?> WIB</small></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="payment-timeline mb-16">
                    <div class="payment-step <?= $stageStatus('LUNAS_PENUH') === 'TERVERIFIKASI' ? 'is-done' : 'is-current' ?>">
                        <span class="payment-step-icon">✓</span>
                        <div><strong>Bayar Lunas — Rp 8.000.000</strong><small>Status: <?= esc(str_replace('_', ' ', $stageStatus('LUNAS_PENUH'))) ?></small><small>Batas pembayaran: <?= esc(! empty($pendaftaran['batas_pembayaran_pertama']) ? date('d M Y, H.i', strtotime((string) $pendaftaran['batas_pembayaran_pertama'])) . ' WIB' : '-') ?></small></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($finpayMenunggu && ! empty($finpayTx['gateway_payment_code']) && ($finpayTx['gateway_payment_method'] ?? '') === 'bank_transfer'): ?>
                <a class="btn btn-primary" href="<?= site_url('mahasantri/instruksi-va') ?>">Lihat Nomor Virtual Account</a>
                <form action="<?= site_url('mahasantri/pembayaran/perbarui') ?>" method="post" style="display:inline-block;">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline">Perbarui status pembayaran</button>
                </form>
                <div class="alert-box alert-warning mt-12">Status pembayaran hanya berubah setelah pembayaran Anda terverifikasi oleh server melalui Midtrans.</div>
            <?php elseif ($nominalSekarang > 0 && ! $transaksiMenunggu && in_array($pendaftaran['status_pendaftaran'], ['TERDAFTAR', 'SLOT_TENTATIF'], true)): ?>
                <form action="<?= site_url('mahasantri/pembayaran/midtrans') ?>" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary">Buat Virtual Account BCA</button>
                </form>
            <?php elseif ($transaksiMenunggu): ?>
                <div class="alert-box alert-warning">Transaksi sebelumnya masih menunggu verifikasi. Hubungi Pengurus bila transaksi berasal dari metode/provider lama atau status belum diperbarui.</div>
            <?php endif; ?>
            <p class="muted-sm mt-12">Pembayaran melalui Virtual Account BCA. Nomor VA langsung ditampilkan di halaman ini setelah Anda menekan tombol di atas.</p>
        </div>
    <?php endif; ?>

    <div class="grid-2">
        <div class="card-box">
            <h3>Detail Transaksi <?= esc($providerLabel ?? 'Midtrans') ?></h3>
            <?php if ($finpayTx): ?>
                <div class="payment-order-details">
                    <div><small class="muted-sm">Nama calon mahasantri</small><br><strong><?= esc((string) $pendaftaran['nama_lengkap']) ?></strong></div>
                    <div><small class="muted-sm">Nominal transaksi</small><br><strong>Rp <?= number_format((float) $finpayTx['nominal'], 0, ',', '.') ?></strong></div>
                    <div><small class="muted-sm">Order ID</small><br><code><?= esc((string) $finpayTx['referensi_transaksi']) ?></code></div>
                    <div><small class="muted-sm">Nomor Virtual Account</small><br><code><?= esc((string) ($finpayTx['gateway_payment_code'] ?? '-')) ?></code></div>
                    <div><small class="muted-sm">Batas waktu transaksi</small><br><strong><?= esc(! empty($finpayTx['expired_at']) ? date('d M Y, H.i', strtotime((string) $finpayTx['expired_at'])) . ' WIB' : '-') ?></strong></div>
                    <div><small class="muted-sm">Status transaksi</small><br><strong><?= esc((string) $finpayTx['status_pembayaran']) ?><?= ! empty($finpayTx['gateway_status']) ? ' • ' . esc((string) $finpayTx['gateway_status']) : '' ?></strong></div>
                </div>
                <?php if (! empty($finpayTx['gateway_payment_code']) && $finpayTx['status_pembayaran'] === 'MENUNGGU'): ?>
                    <a class="btn btn-outline mt-16" href="<?= site_url('mahasantri/instruksi-va') ?>">Buka Instruksi Pembayaran</a>
                <?php endif; ?>
            <?php else: ?>
                <p class="muted-sm">Detail transaksi dan nomor Virtual Account BCA tersedia setelah Anda membuat VA.</p>
            <?php endif; ?>

            <?php if (! in_array($pendaftaran['status_pendaftaran'], ['DIBATALKAN', 'TIDAK_MUKIM', 'MUKIM_RESMI'], true)): ?>
                <div class="mt-16">
                    <button type="button" id="btnOpenCancelModal" class="btn btn-danger-outline">Batalkan Pendaftaran</button>
                </div>
            <?php endif; ?>

            <?php if ($pembatalan): ?>
                <div class="alert-box alert-danger mt-16">
                    <strong>Pendaftaran Dibatalkan (<?= esc((string) $pembatalan['pemicu']) ?>)</strong>
                    <p>Waktu: <?= esc((string) $pembatalan['waktu_pembatalan']) ?> • Dana hangus (non-refundable): Rp <?= number_format((float) $pembatalan['nominal_hangus'], 0, ',', '.') ?></p>
                    <p><a href="<?= site_url('mahasantri/hasil-pembatalan') ?>">Lihat rincian pembatalan</a></p>
                    <?php if (! empty($bisaDaftarUlang)): ?>
                        <p class="muted-sm">Anda belum melakukan pembayaran, sehingga masih boleh mendaftar ulang satu kali tanpa mengisi formulir lagi.</p>
                        <form action="<?= site_url('mahasantri/daftar-ulang') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary">Daftar Ulang</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="card-box">
            <h3>Dokumen Resmi Pendaftaran</h3>
            <p class="muted-sm">Unduh dokumen pendaftaran dan cek persyaratan check-in asrama.</p>

            <div class="doc-actions">
                <a href="<?= base_url('/mahasantri/dokumen/bukti') ?>" class="btn btn-outline btn-block">Unduh Bukti Pendaftaran</a>
                <a href="<?= base_url('/mahasantri/dokumen/pernyataan') ?>" class="btn btn-outline btn-block">Unduh Surat Pernyataan</a>
                <?php if (! empty($pendaftaran['link_grup_wa']) && in_array((string) ($pendaftaran['status_pendaftaran'] ?? ''), ['LUNAS', 'MUKIM_RESMI'], true)): ?>
                    <a href="<?= esc((string) $pendaftaran['link_grup_wa']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-block">Gabung WA Group Mahasantri</a>
                <?php endif; ?>
            </div>

            <h4 class="mt-16">Persyaratan Check-In Asrama</h4>
            <ul class="clean-list">
                <li>Bukti pendaftaran online tercetak</li>
                <li>Surat pernyataan bermeterai Rp 10.000 bertanda tangan mahasantri & wali</li>
                <li>Bukti pembayaran sah transaksi VA BCA</li>
                <li>Pasfoto resmi 3x4 (2 lembar)</li>
            </ul>
        </div>
    </div>

    <div class="card-box mt-20">
        <h3>Riwayat Transaksi Pembayaran</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu Bayar</th>
                        <th>No. Referensi</th>
                        <th>Jenis</th>
                        <th>Kanal</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Provider / Referensi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayatBayar)): ?>
                        <tr><td colspan="7" class="text-center muted">Belum ada transaksi pembayaran tercatat.</td></tr>
                    <?php else: ?>
                        <?php foreach ($riwayatBayar as $trx): ?>
                            <tr>
                                <td><?= esc((string) $trx['waktu_bayar']) ?></td>
                                <td><code><?= esc((string) $trx['referensi_transaksi']) ?></code></td>
                                <td><?= esc(str_replace('_', ' ', (string) $trx['jenis_pembayaran'])) ?></td>
                                <td><?= esc((string) $trx['kanal_pembayaran']) ?></td>
                                <td><strong>Rp <?= number_format((float) $trx['nominal'], 0, ',', '.') ?></strong></td>
                                <td><span class="badge-status <?= $trx['status_pembayaran'] === 'TERVERIFIKASI' ? 'st-success' : (in_array($trx['status_pembayaran'], ['KEDALUWARSA', 'MENUNGGU'], true) ? 'st-info' : 'st-danger') ?>"><?= esc((string) $trx['status_pembayaran']) ?></span></td>
                                <td><?= esc((string) ($trx['gateway_provider'] ?? 'Riwayat lama')) ?><br><small><code><?= esc((string) ($trx['gateway_provider_reference'] ?? $trx['gateway_payment_code'] ?? $trx['referensi_transaksi'])) ?></code></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Konfirmasi Ganda 2 Langkah Pembatalan Pendaftaran (SDD ID 7.1) -->
    <div id="modalBatalkanPendaftaran" class="modal-backdrop" style="display:none;" aria-modal="true" role="dialog">
        <div class="modal-card">
            <div class="modal-head">
                <span class="badge-status st-danger">Peringatan 1 dari 2</span>
                <h3>Batalkan Pendaftaran?</h3>
            </div>

            <div id="cancelStep1">
                <p class="muted-sm">Mohon teliti konsekuensi administratif sebelum membatalkan pendaftaran:</p>
                <div class="summary-box mb-12">
                    <div><strong>No. Registrasi:</strong> <?= esc((string) $pendaftaran['nomor_registrasi']) ?></div>
                    <div><strong>Nama:</strong> <?= esc((string) $pendaftaran['nama_lengkap']) ?></div>
                    <div><strong>Asrama:</strong> <?= esc((string) $pendaftaran['jenis_asrama']) ?></div>
                    <div><strong>Dana Masuk Terverifikasi:</strong> Rp <?= number_format($totalTerbayar, 0, ',', '.') ?></div>
                </div>
                <ul class="warning-list">
                    <li>Keputusan ini <strong>bersifat final</strong> dan pendaftaran tidak dapat dipulihkan kembali.</li>
                    <li>Slot pendaftaran akan <strong>seketika dilepas</strong> ke kuota umum.</li>
                    <li>Nomor Virtual Account BCA akan <strong>dinonaktifkan secara permanen</strong>.</li>
                    <li>Dana yang sudah dibayarkan <strong>tidak dapat dikembalikan (non-refundable)</strong>.</li>
                </ul>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="#modalBatalkanPendaftaran">Kembali</button>
                    <button type="button" id="btnToCancelStep2" class="btn btn-danger">Saya Mengerti, Lanjutkan →</button>
                </div>
            </div>

            <form id="cancelStep2Form" action="<?= base_url('/mahasantri/batalkan') ?>" method="post" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" id="waktuPeringatan1" name="waktu_peringatan_1" value="<?= esc(\App\Libraries\Waktu::stempel(), 'attr') ?>">
    <span class="badge-status st-danger mb-8">Peringatan 2 dari 2 — Konfirmasi Final</span>

    <div class="form-group">
        <label class="form-label" for="cancel_alasan">Alasan pembatalan <span class="muted-sm">(opsional)</span></label>
        <textarea id="cancel_alasan" name="alasan_pembatalan" rows="2" maxlength="255" class="form-control" placeholder="Contoh: Berhalangan tinggal di asrama"></textarea>
    </div>
    <div class="form-group">
        <label class="form-label" for="cancel_keyword">Ketik <strong>BATALKAN</strong> untuk melanjutkan <span class="req">*</span></label>
        <input type="text" id="cancel_keyword" name="kata_kunci_batalkan" class="form-control" placeholder="BATALKAN" autocomplete="off" required>
    </div>
    <div class="form-group">
        <label class="checkbox-inline">
            <input type="checkbox" id="cancel_setuju" name="konfirmasi_langkah_1" value="1" required>
            <span>Saya menyetujui pembatalan bersifat final dan dana non-refundable.</span>
        </label>
    </div>
    <div class="modal-actions">
        <button type="button" id="btnBackToCancelStep1" class="btn btn-outline">← Kembali</button>
        <button type="submit" id="btnKonfirmasiBatal" class="btn btn-danger" disabled>Batalkan Pendaftaran</button>
    </div>
    <script>
    (function () {
        var kata = document.getElementById('cancel_keyword');
        var setuju = document.getElementById('cancel_setuju');
        var tombol = document.getElementById('btnKonfirmasiBatal');
        if (!kata || !setuju || !tombol) { return; }
        var cek = function () {
            tombol.disabled = !(kata.value.trim().toUpperCase() === 'BATALKAN' && setuju.checked);
        };
        kata.addEventListener('input', cek);
        setuju.addEventListener('change', cek);
        cek();
    })();
    </script>
</form>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/css/js/double-confirm.js') ?>"></script>
<?= $this->endSection() ?>