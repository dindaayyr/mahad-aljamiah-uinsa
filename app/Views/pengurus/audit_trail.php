<?= $this->extend('layouts/pengurus') ?>

<?= $this->section('content') ?>
<div class="page-head-row">
    <div>
        <h1>Audit Trail</h1>
        <p class="muted">Log aktivitas sistem yang tidak dapat diubah (immutable) untuk pemantauan, kepatuhan, dan audit.</p>
    </div>
    <div class="btn-group-inline">
        <a href="<?= base_url('/pengurus/audit-trail?mode=tabel') ?>" class="btn btn-sm <?= $mode === 'tabel' ? 'btn-primary' : 'btn-outline' ?>">Tabel</a>
        <a href="<?= base_url('/pengurus/audit-trail?mode=timeline') ?>" class="btn btn-sm <?= $mode === 'timeline' ? 'btn-primary' : 'btn-outline' ?>">Timeline</a>
    </div>
</div>

<div class="card-box mb-16">
    <form action="<?= base_url('/pengurus/audit-trail') ?>" method="get" class="filter-bar">
        <input type="hidden" name="mode" value="<?= esc($mode) ?>">
        <input type="text" name="q" value="<?= esc((string) $filters['q']) ?>" placeholder="Cari detail, tabel, atau aksi..." class="input-search">

        <select name="aktor" class="select-compact">
            <option value="SEMUA">Semua Aktor</option>
            <option value="PENGURUS" <?= $filters['aktor'] === 'PENGURUS' ? 'selected' : '' ?>>Pengurus</option>
            <option value="SISTEM" <?= $filters['aktor'] === 'SISTEM' ? 'selected' : '' ?>>Sistem</option>
            <option value="MAHASANTRI" <?= $filters['aktor'] === 'MAHASANTRI' ? 'selected' : '' ?>>Mahasantri</option>
        </select>

        <select name="aksi" class="select-compact">
            <option value="SEMUA">Semua Jenis Aksi</option>
            <?php foreach ($distinctAksi as $ak): ?>
                <option value="<?= esc((string) $ak['aksi']) ?>" <?= $filters['aksi'] === (string) $ak['aksi'] ? 'selected' : '' ?>>
                    <?= esc((string) $ak['aksi']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="date" name="tgl_mulai" value="<?= esc((string) $filters['tgl_mulai']) ?>" class="select-compact">
        <input type="date" name="tgl_akhir" value="<?= esc((string) $filters['tgl_akhir']) ?>" class="select-compact">

        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
        <a href="<?= base_url('/pengurus/audit-trail?mode=' . esc($mode)) ?>" class="btn btn-outline btn-sm">Reset</a>
    </form>
</div>

<div class="card-box">
    <?php if (empty($logs)): ?>
        <p class="muted">Tidak ada catatan audit trail yang sesuai filter.</p>
    <?php elseif ($mode === 'timeline'): ?>
        <div class="timeline-list">
            <?php foreach ($logs as $log): ?>
                <div class="timeline-item">
                    <div class="timeline-dot"></div>
                    <div class="timeline-card">
                        <div class="timeline-top">
                            <span class="badge-soft"><?= esc((string) $log['aktor']) ?></span>
                            <small><?= esc((string) $log['waktu']) ?></small>
                        </div>
                        <h3><?= esc((string) $log['aksi']) ?> — <span class="muted"><?= esc((string) $log['nama_tabel']) ?><?php if (! empty($log['id_rekaman'])): ?> #<?= (int) $log['id_rekaman'] ?><?php endif; ?></span></h3>
                        <p><?= esc((string) $log['detail']) ?></p>
                        <?php if (! empty($log['nilai_lama']) || ! empty($log['nilai_baru'])): ?>
                            <small class="muted d-block mt-4">
                                Lama: <code><?= esc((string) ($log['nilai_lama'] ?: '-')) ?></code> →
                                Baru: <code><?= esc((string) ($log['nilai_baru'] ?: '-')) ?></code>
                            </small>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Aksi</th>
                        <th>Objek</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= esc((string) $log['waktu']) ?></td>
                            <td><span class="badge-gray"><?= esc((string) $log['aktor']) ?></span></td>
                            <td><strong><?= esc((string) $log['aksi']) ?></strong></td>
                            <td><?= esc((string) $log['nama_tabel']) ?><?php if (! empty($log['id_rekaman'])): ?> #<?= (int) $log['id_rekaman'] ?><?php endif; ?></td>
                            <td>
                                <?= esc((string) $log['detail']) ?>
                                <?php if (! empty($log['nilai_lama']) || ! empty($log['nilai_baru'])): ?>
                                    <br><small class="muted">Lama: <?= esc((string) ($log['nilai_lama'] ?: '-')) ?> | Baru: <?= esc((string) ($log['nilai_baru'] ?: '-')) ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($pager): ?>
        <div class="mt-16">
            <?= $pager->links('audit') ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>