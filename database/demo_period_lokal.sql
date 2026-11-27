-- DEMO PERIODE LOKAL
-- Tidak membuat periode aktif tambahan. Database lokal menggunakan Gelombang I
-- yang sudah ada; gunakan align_period_sdd.sql untuk menyelaraskan datanya.
-- Query ini hanya memverifikasi periode dan kuota yang tersimpan.

SELECT
    p.id_periode,
    p.nama_periode,
    p.tahun_ajaran,
    p.tgl_buka,
    p.tgl_tutup,
    p.status_periode,
    q.kategori_pendaftar,
    q.jenis_asrama,
    q.jumlah_kuota
FROM periode_pendaftaran p
LEFT JOIN kuota q ON q.id_periode = p.id_periode
WHERE p.tahun_ajaran = '2026/2027'
  AND p.gelombang_ke = 1
ORDER BY q.kategori_pendaftar, q.jenis_asrama;
