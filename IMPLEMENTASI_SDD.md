# Catatan Implementasi SDD — Mahad UINSA

Dokumen ini merangkum penyesuaian kode pada project CodeIgniter 4 terhadap SDD Kelompok 2 dan alur antarmuka Figma yang telah ditinjau sebelumnya.

## Pemetaan layar

### Mahasantri & Publik
- Landing page informasi gelombang, kuota, biaya, syarat, dan alur.
- Login, lupa kata sandi, dan reset kata sandi.
- Pemilihan jalur Mahasantri Baru/Lama.
- Formulir enam langkah, penyimpanan draf, validasi NIM/semester Mahasantri Lama, serta validasi unggahan JPG/PDF maksimal 1 MB.
- Finpay Hosted Payment Development, tenggat 24 jam, pilihan bayar lunas/angsuran, status pembayaran, riwayat, dokumen, dan pembatalan dua tahap.

### Pengurus
- Dashboard, data pendaftar, detail pendaftar, dan monitoring pembayaran.
- Manajemen gedung/kamar, check-in dan penempatan, data Mahasantri Mukim, dan rekap okupansi.
- Laporan penerimaan, pengaturan periode/kuota, dan Audit Trail.

## Perbaikan aturan bisnis dan integritas data

- Periode aktif sekarang harus berstatus `DIBUKA` **dan** berada di antara `tgl_buka` dan `tgl_tutup` berdasarkan tanggal `Asia/Jakarta`. Jika ada periode yang bertumpang tindih, periode dengan tanggal mulai terbaru dipilih.
- Periode yang tanggal penutupannya telah lewat ditutup otomatis saat proses portal berjalan. Pendaftar `LUNAS` pada periode tersebut disahkan menjadi `MUKIM_RESMI`.
- Pembatalan H-3 hanya berlaku untuk `SLOT_TENTATIF` yang belum melunasi dan mulai berlaku setelah tanggal tenggat berakhir. Pendaftar `TERDAFTAR` mengikuti batas pembayaran pertama 24 jam sejak pendaftaran.
- Callback pembayaran publik sekarang memakai verifikasi HMAC; signature yang hanya terisi tidak lagi dianggap valid.
- Skema `LUNAS` dan `ANGSUR_2_KALI` disimpan pada pendaftaran. Tagihan aktif dihitung dari skema dan pembayaran berstatus `TERVERIFIKASI`: lunas Rp8.000.000; angsuran Rp5.000.000 lalu Rp3.000.000.
- Callback mengunci pendaftaran saat memverifikasi transaksi, membatasi nominal sesuai tahap, mencegah pembayaran berlebih/DP ganda, dan idempoten terhadap referensi yang sudah terverifikasi.
- Pembayaran pengguna diarahkan ke Finpay Hosted Payment Development. Callback diverifikasi dengan HMAC-SHA512 sesuai dokumentasi Finpay dan dicocokkan melalui Check Status API, order ID, mata uang, status gateway, skema, serta nominal; callback duplikat tidak memproses pembayaran dua kali.
- Validasi pembayaran memeriksa VA aktif, batas pembayaran pertama 24 jam, tenggat pelunasan H-3, nominal tahap, dan status lunas. Pilihan angsuran ditutup saat memasuki tiga hari terakhir, sementara pendaftar yang telah memilih sebelum batas itu tetap mendapat jendela pembayaran pertama 24 jam.
- Migration `2026-11-26-000005_AddPaymentPlanAndExpiryStatus` menambah kolom nullable `pendaftaran.skema_pembayaran` dan status transaksi `KEDALUWARSA` pada enum aktual. Migration sudah diterapkan tanpa reset database atau menghapus riwayat.
- Nilai status beasiswa dipetakan ke enum database `BEASISWA` / `NON_BEASISWA`.
- Jadwal Gelombang I dan II memakai data periode yang sama pada database, portal, pengaturan, dan dashboard; tanggal/status tampilan dihitung dalam zona waktu `Asia/Jakarta`.
- Gelombang I TA 2026/2027: 16 Agustus–15 September 2026, tenggat pelunasan 12 September, status administrasi ditutup. Gelombang II: 30 November–8 Desember 2026, tenggat pelunasan 5 Desember, dibuka selama tanggal dan administrasi mengizinkan. Durasi gelombang mengikuti SDD (31 hari dan 9 hari) dan jadwal demo dapat disegarkan dengan database/align_period_sdd.sql.
- Pendaftaran simulasi tetap ditandai melalui `pendaftaran.is_simulasi` dan tidak membuat transaksi pembayaran. Perhitungan kuota gabungan menghitung pendaftaran asli maupun simulasi berstatus `TERDAFTAR` atau `MUKIM_RESMI`, serta mengabaikan pendaftaran dibatalkan/status lain.
- Penempatan kamar mendukung riwayat perpindahan pada `penempatan_kamar`; kapasitas kamar/gedung dan perubahan kapasitas master diserialisasi dengan transaksi serta lock, dan hanya pendaftaran `MUKIM_RESMI` yang dapat ditempatkan.
- Migration `2026-11-29-000009_AddCheckinPasfotoVerification` memastikan checklist pasfoto tersimpan pada `checkin.dok_pasfoto` di database yang dibangun dari migration maupun SQL dump.
- Seeder memakai nama kolom `biaya_dp_minimal` yang sesuai dengan skema database.
- Zona waktu aplikasi diatur ke `Asia/Jakarta`.
- Operasi pencatatan pembayaran manual lama dibatasi untuk Pengurus pada mode development; halaman `/pembayaran` diarahkan ke halaman sesuai peran.

## Periode lokal dan pengujian

- DemoPendaftarSeeder membuat 30 pendaftar demo (is_simulasi = 0) yang dapat dihapus dengan database/hapus_data_demo.sql, dan harus dibersihkan sebelum pemakaian sungguhan.

Database lokal sebelumnya memiliki 6 pendaftaran Gelombang I dan belum memiliki pendaftar Gelombang II. Migration terbaru menyelaraskan tanggal kedua gelombang tanpa menghapus relasi atau transaksi. `DemoGelombangDuaSeeder` membuat tiga akun dan pendaftaran fiktif yang diberi penanda simulasi, nonaktif untuk login, dan tanpa transaksi pembayaran. Pendaftaran simulasi berstatus aktif tetap tercakup dalam kuota gabungan, sesuai aturan kuota bersama. Kuota pendaftaran yang tersimpan tetap menjadi sumber kapasitas resmi; kapasitas gedung/kamar dihitung dari tabel master dan penempatan aktif.

Pemeriksaan lokal: migration sampai versi `000009` sukses; flow transaksi MySQL sintetis dalam transaksi rollback lulus untuk pemilihan angsuran, DP Rp5.000.000 → `SLOT_TENTATIF`, callback berulang, penolakan nominal berlebih/DP kedua, pelunasan Rp3.000.000 → `LUNAS`, bayar lunas Rp8.000.000, gagal, dan kedaluwarsa. Data uji tidak tertinggal. Pemeriksaan sintaks lulus untuk seluruh 147 file PHP di `app`, `public`, dan `tests`. PHPUnit terbaru menjalankan 9 test: 6 lulus, 1 dilewati karena membutuhkan `sqlite3`, dan 2 test database bawaan error karena ekstensi PHP `sqlite3` tidak tersedia.

## Batasan yang masih memerlukan konfigurasi eksternal

- Transaksi Finpay belum dapat diuji end-to-end sampai `FINPAY_MERCHANT_ID`, `FINPAY_MERCHANT_KEY`, dan URL callback HTTPS publik terdaftar/diisi pada merchant sandbox.
- Aplikasi memakai endpoint development Finpay `https://devo.finnet.co.id/pg/payment/card/initiate` dan Hosted Payment `devo.finpay.id`. Metode BTN tersedia melalui Finpay VA BTN Simulator bila kanal diaktifkan di merchant; aplikasi tidak mengarang nomor VA.
- Status pembayaran diputuskan dari callback yang signature-nya valid dan status-check Finpay, atau rekonsiliasi Check Status oleh Pengurus. Redirect pengguna tidak menjadi bukti pembayaran dan tidak ada perubahan sukses manual.
- Transaksi dan kolom DOKU lama tetap dipertahankan sebagai histori database; tidak dipakai lagi untuk pembuatan pembayaran baru.
- Email membutuhkan konfigurasi SMTP institusi agar notifikasi benar-benar terkirim.
- Pengingat terjadwal H-7/H-3/H-1 memerlukan scheduler/cron server; belum dapat berjalan otomatis hanya dengan kunjungan halaman.

