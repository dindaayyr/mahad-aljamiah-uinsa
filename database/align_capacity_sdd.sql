-- PENYESUAIAN DATA GEDUNG LOKAL AGAR SESUAI SDD
-- Hasil akhir: Gedung A+B = 170 kapasitas Putra; Gedung C+D = 170 kapasitas Putri.
-- BACKUP database terlebih dahulu. Gunakan hanya pada database lokal yang masih
-- memakai dua gedung contoh lama GD-PA1/GD-PI1 (id 1 dan 2).
-- Penempatan contoh pada kamar lama dialihkan ke kamar A-101 (id 5) atau C-101 (id 9).

START TRANSACTION;

UPDATE penempatan_kamar
SET id_kamar = 5
WHERE id_kamar IN (SELECT id_kamar FROM (SELECT id_kamar FROM kamar WHERE id_gedung = 1) AS old_putra);

UPDATE penempatan_kamar
SET id_kamar = 9
WHERE id_kamar IN (SELECT id_kamar FROM (SELECT id_kamar FROM kamar WHERE id_gedung = 2) AS old_putri);

DELETE FROM kamar WHERE id_gedung IN (1, 2);
DELETE FROM gedung WHERE id_gedung IN (1, 2);

COMMIT;

-- Verifikasi kapasitas setelah penyesuaian:
SELECT jenis_asrama, SUM(kapasitas_total) AS total_kapasitas
FROM gedung
GROUP BY jenis_asrama
ORDER BY jenis_asrama;
