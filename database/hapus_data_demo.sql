-- =============================================================================
-- Skrip Pembersihan Data Demo Mahad Al-Jami'ah UINSA
-- Kompatibilitas: MariaDB 10.4 / MySQL 8.0
--
-- FUNGSI:
-- Menghapus seluruh data demo pendaftaran, transaksi pembayaran, data orang tua,
-- kemampuan santri, dan akun mahasantri yang memiliki penanda domain email
-- '%@demo.mahad-uinsa.invalid'.
--
-- PERINGATAN PENTING:
-- Jalankan skrip ini sebelum aplikasi digunakan secara resmi di lingkungan produksi/nyata.
-- Skrip ini dirancang aman:
-- 1. Dijalankan dalam satu transaksi (START TRANSACTION / COMMIT).
-- 2. Menghapus tabel turunan terlebih dahulu sesuai hierarki Foreign Key.
-- 3. HANYA menghapus rekaman milik akun demo, data pendaftar asli dan master tetap utuh.
-- =============================================================================

START TRANSACTION;

-- 1. Hapus transaksi pembayaran demo (turunan virtual_account)
DELETE pb FROM pembayaran pb
INNER JOIN virtual_account va ON va.id_va = pb.id_va
INNER JOIN pendaftaran p ON p.id_pendaftaran = va.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 2. Hapus virtual account demo (turunan pendaftaran)
DELETE va FROM virtual_account va
INNER JOIN pendaftaran p ON p.id_pendaftaran = va.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 3. Hapus catatan pembatalan demo (turunan pendaftaran dan pengguna)
DELETE b FROM pembatalan b
LEFT JOIN pendaftaran p ON p.id_pendaftaran = b.id_pendaftaran
LEFT JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
LEFT JOIN pengguna pg ON (pg.id_pengguna = b.id_pengguna OR pg.id_pengguna = m.id_pengguna)
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 4. Hapus kemampuan mahasantri demo (turunan pendaftaran)
DELETE k FROM kemampuan_mahasantri k
INNER JOIN pendaftaran p ON p.id_pendaftaran = k.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 5. Hapus data orang tua demo (turunan pendaftaran)
DELETE o FROM data_orang_tua o
INNER JOIN pendaftaran p ON p.id_pendaftaran = o.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 6. Hapus penempatan kamar demo (turunan pendaftaran)
DELETE pk FROM penempatan_kamar pk
INNER JOIN pendaftaran p ON p.id_pendaftaran = pk.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 7. Hapus check-in demo (turunan pendaftaran)
DELETE c FROM checkin c
INNER JOIN pendaftaran p ON p.id_pendaftaran = c.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 8. Hapus berkas pendaftaran demo (turunan pendaftaran)
DELETE bk FROM berkas_pendaftaran bk
INNER JOIN pendaftaran p ON p.id_pendaftaran = bk.id_pendaftaran
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 9. Hapus notifikasi email demo (turunan pendaftaran dan pengguna)
DELETE n FROM notifikasi_email n
LEFT JOIN pendaftaran p ON p.id_pendaftaran = n.id_pendaftaran
LEFT JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
LEFT JOIN pengguna pg ON (pg.id_pengguna = n.id_pengguna OR pg.id_pengguna = m.id_pengguna)
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 10. Hapus draf formulir demo (turunan pengguna)
DELETE d FROM draf_formulir d
INNER JOIN pengguna pg ON pg.id_pengguna = d.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 11. Hapus token reset password demo (turunan pengguna)
DELETE t FROM token_reset_password t
INNER JOIN pengguna pg ON pg.id_pengguna = t.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 12. Hapus catatan audit trail yang ditautkan ke pengguna demo
DELETE a FROM audit_trail a
INNER JOIN pengguna pg ON pg.id_pengguna = a.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 13. Hapus pendaftaran demo (turunan mahasantri)
DELETE p FROM pendaftaran p
INNER JOIN mahasantri m ON m.id_mahasantri = p.id_mahasantri
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 14. Hapus mahasantri demo (turunan pengguna)
DELETE m FROM mahasantri m
INNER JOIN pengguna pg ON pg.id_pengguna = m.id_pengguna
WHERE pg.email LIKE '%@demo.mahad-uinsa.invalid';

-- 15. Hapus akun pengguna demo
DELETE FROM pengguna WHERE email LIKE '%@demo.mahad-uinsa.invalid';

COMMIT;
