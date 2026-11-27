# SIM Pendaftaran & Pembayaran Mahasantri Ma'had UINSA

Aplikasi web berbasis CodeIgniter 4 untuk pendaftaran Mahasantri Baru/Lama, pembayaran Virtual Account, portal Mahasantri, dan pengelolaan oleh Pengurus.

## Kebutuhan

- PHP 8.2 atau lebih baru.
- Ekstensi PHP aktif: `intl`, `mbstring`, `mysqli`, `curl`, `fileinfo`, `json`, `openssl`, dan `session`.
- MySQL/MariaDB (XAMPP dapat digunakan).
- Browser modern.

## Instalasi lokal (XAMPP)

1. Ekstrak folder project `mahad-uinsa` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka `http://localhost/phpmyadmin`.
4. Buat database bernama `mahad_uinsa` dengan collation `utf8mb4_unicode_ci`.
5. Pilih database tersebut, lalu impor file `database/mahad_uinsa.sql`.
6. Salin `.env.example` menjadi `.env`.
7. Pastikan pengaturan database di `.env` sesuai MySQL lokal. Untuk XAMPP standar biasanya host `localhost`, username `root`, password kosong, port `3306`.
8. Pastikan ekstensi `intl`, `mbstring`, dan `mysqli` aktif di `php.ini`, lalu restart Apache.
9. Buka terminal pada folder project dan jalankan:

   ```bash
   php spark serve
   ```

10. Akses `http://localhost:8080`.

Alternatif melalui Apache: arahkan DocumentRoot/VirtualHost ke folder `public`, bukan root project.

## Akun contoh dari database

| Peran | Email | Kata sandi contoh |
|---|---|---|
| Pengurus | `pengurus@mahad.uinsa.ac.id` | `password` |
| Mahasantri | `rayhan@gmail.com` | `password` |
| Mahasantri | `ahmad.syarif@gmail.com` | `password` |

Akun contoh menggunakan hash password bawaan dari dump SQL. Segera ganti password setelah login dan jangan gunakan kredensial contoh di server publik.

## Modul yang tersedia

### Publik dan Mahasantri
- Landing page informasi periode, kuota, biaya, dan alur pendaftaran.
- Pemilihan jalur Mahasantri Baru/Lama.
- Formulir pendaftaran bertahap dengan penyimpanan draf dan unggah berkas.
- Login, lupa password, dan reset password.
- Instruksi pembayaran Finpay, status pembayaran, riwayat transaksi, dokumen, dan pembatalan dengan konfirmasi.

### Pengurus
- Dashboard dan data pendaftar.
- Monitoring pembayaran.
- Manajemen gedung dan kamar.
- Check-in dan penempatan kamar.
- Data Mahasantri Mukim dan rekap okupansi.
- Laporan penerimaan.
- Pengaturan periode dan kuota.
- Audit Trail.

## Pengujian Finpay Payment Simulator

Pembayaran menggunakan Finpay Hosted Payment Development. Calon mahasantri diarahkan ke halaman Finpay untuk memilih metode yang tersedia; VA BTN hanya dapat digunakan bila kanal tersebut telah diaktifkan untuk merchant sandbox.

1. Daftarkan/login merchant pada [Finpay Sandbox Dashboard](https://dashboard.finpay.id/), lalu ambil Merchant ID dan Merchant Key di **Settings → Credential Access**.
2. Isi `FINPAY_MERCHANT_ID` dan `FINPAY_MERCHANT_KEY` pada `.env` menggunakan kredensial **Development/Sandbox** saja. Jangan masukkan kredensial produksi ke repository.
3. Isi `FINPAY_CALLBACK_URL` dengan URL HTTPS publik yang mengarah ke `/finpay/callback`, lalu daftarkan URL yang sama pada merchant. `localhost` tidak dapat menerima webhook; gunakan alamat HTTPS publik untuk pengujian lokal.
4. `FINPAY_API_BASE_URL` harus `https://devo.finnet.co.id` dan `FINPAY_ENVIRONMENT` harus `development`. `FINPAY_REDIRECT_URL` digunakan untuk kembali ke portal, bukan bukti pembayaran.
5. Jalankan `php spark migrate` untuk menambahkan metadata Finpay secara aditif. Migration mempertahankan field dan transaksi DOKU terdahulu sebagai histori.
6. Pilih skema dan tekan **Bayar Sekarang via Finpay**. Untuk mencoba BTN, gunakan [Finpay VA BTN Simulator](https://simulator.finpay.id/va/btn) jika dipilih oleh Hosted Payment. Nomor rekening/VA tidak dibuat secara lokal.
7. Status tagihan hanya berubah setelah callback dengan signature HMAC-SHA512 valid serta status/nominal order cocok dengan Check Status API Finpay. Pengurus dapat melakukan rekonsiliasi melalui Check Status; tidak ada aksi manual untuk menandai transaksi berhasil.

Integrasi mengikuti dokumentasi resmi [Hosted Payment](https://docs.finpay.id/finpay-pg/hosted-payment.md), [Notification Callback](https://docs.finpay.id/finpay-pg/after-payment/notification-callback.md), [Status Check](https://docs.finpay.id/finpay-pg/after-payment/status-check-payment-gateway.md), dan [Payment Simulator](https://docs.finpay.id/developer-tools/payment-simulator.md). Transaksi sandbox belum diklaim berhasil sampai kredensial merchant dan callback publik diuji.

## Penyesuaian kapasitas gedung

Dump SQL terbaru hanya memakai Gedung A–D: A+B berkapasitas 170 Putra dan C+D berkapasitas 170 Putri, sesuai total 340 pada SDD. Jika database lokal sudah terlanjur diimpor dari ZIP versi sebelumnya yang masih memiliki gedung contoh GD-PA1/GD-PI1, backup database lalu jalankan `database/align_capacity_sdd.sql` satu kali. Script tersebut menghapus dua gedung contoh lama setelah memindahkan penempatan contoh ke kamar Gedung A/C.


## Pemeriksaan teknis

Semua file PHP pada folder `app` diperiksa menggunakan `php -l`. Pengujian runtime/database tetap perlu dilakukan pada XAMPP karena lingkungan build tidak memiliki ekstensi `mbstring` yang dibutuhkan CodeIgniter. Pastikan ekstensi `intl`, `mbstring`, dan `mysqli` aktif di PHP XAMPP.
