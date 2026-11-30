# Catatan Implementasi SDD — Mahad UINSA

Dokumen ini merangkum penyesuaian kode pada project CodeIgniter 4 terhadap SDD Kelompok 2 dan alur antarmuka Figma yang telah ditinjau sebelumnya.

## Pemetaan layar

### Mahasantri & Publik
- Landing page informasi gelombang, kuota, biaya, syarat, dan alur.
- Login, lupa kata sandi, dan reset kata sandi.
- Pemilihan jalur Mahasantri Baru/Lama.
- Formulir enam langkah, penyimpanan draf, validasi NIM/semester Mahasantri Lama, serta validasi unggahan JPG/PDF maksimal 1 MB.
- Midtrans Snap, tenggat 24 jam, pilihan bayar lunas/angsuran, status pembayaran, riwayat, dokumen, dan pembatalan dua tahap.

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
- Pembayaran pengguna diarahkan ke Midtrans Snap. Callback Midtrans diverifikasi dengan signature SHA-512 dan dicocokkan dengan order ID, nominal, tahap, skema, serta status transaksi; callback duplikat tidak memproses pembayaran dua kali.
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

- Transaksi Midtrans belum dapat diuji end-to-end sampai `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan URL callback HTTPS publik terdaftar/diisi pada merchant sandbox.
- Status pembayaran diputuskan dari callback Midtrans yang signature-nya valid dan cocok dengan transaksi tersimpan. Redirect pengguna bukan bukti pembayaran.
- Kolom gateway lama tetap dipertahankan sebagai histori database; Midtrans tetap menjadi integrasi pembayaran yang berjalan.
- Email membutuhkan konfigurasi SMTP institusi agar notifikasi benar-benar terkirim.
- Pengingat terjadwal H-7/H-3/H-1 memerlukan scheduler/cron server; belum dapat berjalan otomatis hanya dengan kunjungan halaman.

## Notifikasi email otomatis

- Email pendaftaran, pembayaran tervalidasi, pelunasan, pembatalan otomatis, dan pengingat menggunakan template HTML responsif berwarna hijau, putih, dan aksen kuning.
- Konfirmasi pembayaran hanya dipicu sesudah callback Midtrans diverifikasi dan transaksi berstatus `TERVERIFIKASI`. Kunci idempotensi pada `notifikasi_email` mencegah email callback duplikat, termasuk email khusus pelunasan.
- Riwayat mencatat penerima, jenis notifikasi, nomor pendaftaran, status, waktu kirim, dan pesan gagal. Kredensial SMTP tidak disimpan dalam riwayat/log.
- Konfigurasikan `email.protocol`, `email.fromEmail`, `email.fromName`, `email.SMTPHost`, `email.SMTPUser`, `email.SMTPPass`, `email.SMTPPort`, `email.SMTPCrypto`, dan `email.SMTPTimeout` pada `.env`. Salin contoh nama variabel dari `.env.example`; isi host, pengguna, kata sandi, dan alamat pengirim resmi dari administrator SMTP.
- Jalankan migration baru dengan `php spark migrate`.
- Jadwalkan `php spark notifikasi:proses-pengingat` sekali sehari pada zona waktu `Asia/Jakarta`. Contoh cron Linux: `0 8 * * * cd /path/ke/mahad-uinsa && php spark notifikasi:proses-pengingat`. Pada hosting Windows/XAMPP, buat task harian di Task Scheduler yang menjalankan `php.exe` dengan argumen `spark notifikasi:proses-pengingat` dan direktori kerja project.
- Uji email pribadi tanpa transaksi buatan: `php spark email:test alamat-anda@example.com ID_PENDAFTARAN skenario`. Skenario: `pendaftaran`, `pembayaran-dp`, `pembayaran-cicilan`, `pelunasan`, `pengingat-7`, `pengingat-3`, `pengingat-1`, dan `pembatalan`. Skenario pembayaran/pembatalan hanya dapat memakai data/transaksi yang benar-benar telah tercatat; uji pengingat perlu pendaftar `SLOT_TENTATIF`. Email uji diberi penanda dan tidak mengubah data.
- Uji kegagalan SMTP di lingkungan development dengan host SMTP yang tidak dapat dijangkau, kirim email uji ke alamat sendiri, lalu pastikan riwayat berstatus `GAGAL` dan memiliki `pesan_error`; pulihkan konfigurasi SMTP setelahnya. Uji callback duplikat hanya pada transaksi sandbox yang sah dengan mengirim ulang callback valid yang sama dan memastikan satu kunci notifikasi tetap tercatat untuk transaksi tersebut.
- Proyek saat ini menyimpan nomor VA nullable saat pembuatan transaksi Midtrans, bukan saat pendaftaran. Karena Midtrans Snap belum menyediakan nomor VA BTN sebelum transaksi pembayaran dimulai, email pendaftaran menyebut VA belum diterbitkan dan mengarahkan pendaftar ke instruksi pembayaran; aplikasi tidak mengarang nomor VA. Nomor baru dapat disertakan jika integrasi mengembalikannya dan menyimpannya pada `virtual_account.nomor_va`.

