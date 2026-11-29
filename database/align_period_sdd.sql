-- PERIODE PENDAFTARAN TA 2026/2027
-- Aman dijalankan ulang pada database lokal: hanya mengubah data periode,
-- tidak menghapus pendaftar, pembayaran, audit trail, kuota, atau data master.

START TRANSACTION;

UPDATE periode_pendaftaran
SET nama_periode = 'Gelombang I',
    tgl_buka = '2026-08-16',
    tgl_tutup = '2026-09-10',
    tgl_buka_pembayaran = '2026-08-16',
    tgl_tutup_pembayaran = '2026-09-10',
    tgl_tenggat_pelunasan = '2026-09-08',
    biaya_total = 8000000.00,
    biaya_dp_minimal = 5000000.00,
    status_periode = 'DITUTUP'
WHERE tahun_ajaran = '2026/2027' AND gelombang_ke = 1;

UPDATE periode_pendaftaran
SET nama_periode = 'Gelombang II',
    tgl_buka = '2026-11-26',
    tgl_tutup = '2026-12-31',
    tgl_buka_pembayaran = '2026-11-26',
    tgl_tutup_pembayaran = '2026-12-31',
    tgl_tenggat_pelunasan = '2026-12-28',
    biaya_total = 8000000.00,
    biaya_dp_minimal = 5000000.00,
    status_periode = 'DIBUKA'
WHERE tahun_ajaran = '2026/2027' AND gelombang_ke = 2;

COMMIT;
