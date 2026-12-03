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
- Email hanya dipakai untuk tautan atur ulang kata sandi dan membutuhkan konfigurasi SMTP institusi.

## Notifikasi pengingat pelunasan (dalam aplikasi)

- Fitur notifikasi email (pendaftaran, pembayaran tervalidasi, pelunasan, pembatalan, pengingat) beserta command `notifikasi:proses-pengingat` dan `email:test` telah dihapus. Satu-satunya email yang tersisa adalah tautan atur ulang kata sandi (`ResetPasswordMailer`), sesuai SDD ID 1.7.
- Pengganti: ikon lonceng pada header Mahasantri dan halaman `/mahasantri/notifikasi`. Tabel baru `notifikasi_pengingat` (migration `2026-12-03-000012`) menyimpan satu pengingat per pendaftaran per tahap (kunci unik `id_pendaftaran, jenis, tahap`).
- Tahap pengingat: H-7 (4–7 hari sebelum tenggat), H-3 (2–3 hari), H-1 (1 hari), dan H-0 (hari tenggat), dihitung dari `periode_pendaftaran.tgl_tenggat_pelunasan` pada zona `Asia/Jakarta`. Hanya berlaku untuk `SLOT_TENTATIF` non-simulasi; setelah lunas atau dibatalkan, pengingat lama ditandai tidak berlaku dan tidak dihitung pada lencana.
- Pengingat dibuat saat Mahasantri membuka portal (`NotifikasiService::sinkronkanPengingat`), sehingga tidak memerlukan cron/scheduler. Sisa tagihan pada halaman dihitung langsung dari pembayaran `TERVERIFIKASI`.
- Tabel `notifikasi_email` dan kolom pelacakan dari migration `000011` dibiarkan di database sebagai histori; tidak lagi ditulis oleh aplikasi.
- Jalankan `php spark migrate` untuk membuat tabel baru.
