-- Jadwal periode TA 2026/2027. Durasi mengikuti SDD (Gelombang I = 31 hari, Gelombang II = 9 hari);
-- tenggat pelunasan = tanggal tutup - 3 hari. Ubah @g2_buka menjadi (hari demo - 1) sebelum demo.
-- Aman dijalankan ulang; tidak menghapus pendaftar, pembayaran, audit trail, kuota, atau data master.

SET @g1_buka = '2026-08-16';
SET @g2_buka = '2026-11-30';

SET @g1_tutup = DATE_ADD(@g1_buka, INTERVAL 30 DAY);
SET @g2_tutup = DATE_ADD(@g2_buka, INTERVAL 8 DAY);

UPDATE periode_pendaftaran SET tgl_buka = @g1_buka, tgl_tutup = @g1_tutup, tgl_buka_pembayaran = @g1_buka, tgl_tutup_pembayaran = @g1_tutup, tgl_tenggat_pelunasan = DATE_SUB(@g1_tutup, INTERVAL 3 DAY), status_periode = 'DITUTUP' WHERE tahun_ajaran = '2026/2027' AND gelombang_ke = 1;

UPDATE periode_pendaftaran SET tgl_buka = @g2_buka, tgl_tutup = @g2_tutup, tgl_buka_pembayaran = @g2_buka, tgl_tutup_pembayaran = @g2_tutup, tgl_tenggat_pelunasan = DATE_SUB(@g2_tutup, INTERVAL 3 DAY), status_periode = 'DIBUKA' WHERE tahun_ajaran = '2026/2027' AND gelombang_ke = 2;

SELECT id_periode, nama_periode, tgl_buka, tgl_tutup, tgl_tenggat_pelunasan, status_periode FROM periode_pendaftaran WHERE tahun_ajaran = '2026/2027';
