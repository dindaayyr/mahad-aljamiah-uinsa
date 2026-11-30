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
- Instruksi pembayaran Midtrans Snap, status pembayaran, riwayat transaksi, dokumen, dan pembatalan dengan konfirmasi.

### Pengurus
- Dashboard dan data pendaftar.
- Monitoring pembayaran.
- Manajemen gedung dan kamar.
- Check-in dan penempatan kamar.
- Data Mahasantri Mukim dan rekap okupansi.
- Laporan penerimaan.
- Pengaturan periode dan kuota.
- Audit Trail.

## Konfigurasi Midtrans

Pembayaran menggunakan Midtrans Snap yang sudah terintegrasi. Isi `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, dan `MIDTRANS_IS_PRODUCTION` di `.env` dengan kredensial dari administrator/merchant Midtrans; jangan menyimpan kredensial tersebut di repository. Daftarkan callback publik HTTPS `/midtrans/callback` pada dashboard Midtrans. Redirect setelah pembayaran bukan bukti transaksi berhasil: status pembayaran diperbarui hanya sesudah callback Midtrans tervalidasi.

Nomor Virtual Account ditentukan oleh kanal pembayaran yang dipilih pada Midtrans Snap. Aplikasi tidak membuat nomor VA lokal; bila nomor VA belum dikembalikan dan tersimpan pada `virtual_account.nomor_va`, email pendaftaran akan mengarahkan pendaftar ke instruksi pembayaran.

## Notifikasi email otomatis

Atur host, port, enkripsi, akun SMTP, `email.fromEmail`, dan `email.fromName` di `.env` memakai nilai resmi administrator SMTP. Jalankan `php spark migrate` untuk menambah kolom pelacakan email. Untuk pengingat H-7/H-3/H-1, jadwalkan `php spark notifikasi:proses-pengingat` sekali sehari. Email uji ke alamat pribadi menggunakan pendaftar/transaksi nyata tersedia melalui:

```bash
php spark email:test alamat-anda@example.com ID_PENDAFTARAN pendaftaran
```

Gunakan skenario `pembayaran-dp`, `pembayaran-cicilan`, `pelunasan`, `pengingat-7`, `pengingat-3`, `pengingat-1`, atau `pembatalan` untuk template lain. Skenario yang membutuhkan pembayaran atau pembatalan hanya dapat dijalankan bila data tersebut memang tercatat di database; perintah tidak membuat transaksi uji.

## Penyesuaian kapasitas gedung

Dump SQL terbaru hanya memakai Gedung A–D: A+B berkapasitas 170 Putra dan C+D berkapasitas 170 Putri, sesuai total 340 pada SDD. Jika database lokal sudah terlanjur diimpor dari ZIP versi sebelumnya yang masih memiliki gedung contoh GD-PA1/GD-PI1, backup database lalu jalankan `database/align_capacity_sdd.sql` satu kali. Script tersebut menghapus dua gedung contoh lama setelah memindahkan penempatan contoh ke kamar Gedung A/C.


## Pemeriksaan teknis

Semua file PHP pada folder `app` diperiksa menggunakan `php -l`. Pengujian runtime/database tetap perlu dilakukan pada XAMPP karena lingkungan build tidak memiliki ekstensi `mbstring` yang dibutuhkan CodeIgniter. Pastikan ekstensi `intl`, `mbstring`, dan `mysqli` aktif di PHP XAMPP.
