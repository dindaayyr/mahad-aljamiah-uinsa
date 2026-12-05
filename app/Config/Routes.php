<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// Halaman publik
$routes->get('/', 'Home::index');

// Autentikasi dan pemulihan akun
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attemptLogin');
$routes->get('logout', 'Auth::logout');
$routes->get('lupa-password', 'Auth::lupaPassword');
$routes->post('lupa-password', 'Auth::verifikasiIdentitas');
$routes->get('atur-ulang-kata-sandi/(:segment)', 'Auth::formResetPassword/$1');
$routes->post('atur-ulang-kata-sandi/(:segment)', 'Auth::prosesResetPassword/$1');
$routes->get('akses-ditolak', 'Auth::aksesDitolak');

// Pendaftaran enam langkah
$routes->group('pendaftaran', static function (RouteCollection $routes) {
    $routes->get('pilih-jalur', 'Pendaftaran::pilihJalur');
    $routes->get('formulir', 'Pendaftaran::formulir/baru');
    $routes->get('formulir/(:segment)', 'Pendaftaran::formulir/$1');
    $routes->post('simpan-langkah/(:segment)', 'Pendaftaran::simpanLangkah/$1');
    $routes->post('kirim/(:segment)', 'Pendaftaran::kirimPendaftaran/$1');
});

// Pembayaran dan callback gateway
$routes->get('pembayaran', 'Pembayaran::index', ['filter' => 'mahadAuth']);
$routes->post('midtrans/callback', 'MidtransCallbackController::handle');

// Portal Mahasantri
$routes->group('mahasantri', ['filter' => ['mahadAuth', 'mahadRole:MAHASANTRI']], static function (RouteCollection $routes) {
    $routes->get('status', 'PortalMahasantriController::index');
    $routes->get('status-pembayaran', 'PortalMahasantriController::index');
    $routes->post('pembayaran/skema', 'PortalMahasantriController::pilihSkema');
    $routes->post('pembayaran/midtrans', 'PortalMahasantriController::mulaiPembayaranMidtrans');
    $routes->get('instruksi-va', 'PortalMahasantriController::instruksiVa');
    $routes->post('pembayaran/perbarui', 'PortalMahasantriController::perbaruiStatus');
    $routes->get('dokumen/(:segment)', 'MahasantriPortal::unduhDokumen/$1');
    $routes->post('batalkan', 'MahasantriPortal::batalkan');
    $routes->post('daftar-ulang', 'PortalMahasantriController::daftarUlang');
    $routes->get('notifikasi', 'NotifikasiController::index');
    $routes->post('notifikasi/buka/(:num)', 'NotifikasiController::buka/$1');
    $routes->post('notifikasi/baca/(:num)', 'NotifikasiController::bacaSistem/$1');
    $routes->get('hasil-pembatalan', 'PortalMahasantriController::hasilPembatalan');
    $routes->post('notifikasi/baca-semua', 'NotifikasiController::bacaSemua');
});

// Panel Pengurus
$routes->group('pengurus', ['filter' => ['mahadAuth', 'mahadRole:PENGURUS']], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('ekspor-csv', 'Dashboard::eksporCsv');
    $routes->get('pendaftar', 'PendaftarPengurusController::index');
    $routes->get('pendaftar/(:num)', 'PendaftarPengurusController::detail/$1');
    $routes->get('pendaftar/(:num)/berkas/(:num)', 'PendaftarPengurusController::berkas/$1/$2');
    $routes->get('pembayaran', 'PembayaranPengurusController::index');
    $routes->get('gedung', 'AsramaPengurusController::gedung');
    $routes->post('gedung/simpan', 'AsramaPengurusController::simpanGedung');
    $routes->post('gedung/hapus', 'AsramaPengurusController::hapusGedung');
    $routes->get('kamar', 'AsramaPengurusController::kamar');
    $routes->post('kamar/simpan', 'AsramaPengurusController::simpanKamar');
    $routes->post('kamar/hapus', 'AsramaPengurusController::hapusKamar');
    $routes->get('checkin', 'AsramaPengurusController::checkin');
    $routes->get('check-in', 'AsramaPengurusController::checkin');
    $routes->get('mahasantri-mukim', 'AsramaPengurusController::mukim');
    $routes->get('rekap-okupansi', 'AsramaPengurusController::okupansi');
    $routes->get('laporan-penerimaan', 'LaporanPengurusController::index');
    $routes->get('periode-kuota', 'PengaturanPengurusController::index');
    $routes->post('checkin/tempatkan', 'AsramaPengurusController::tempatkan');
    $routes->post('check-in/tempatkan', 'AsramaPengurusController::tempatkan');
    $routes->get('mukim', 'AsramaPengurusController::mukim');
    $routes->post('mukim/ubah-status', 'AsramaPengurusController::ubahStatusMukim');
    $routes->post('mukim/pindah-kamar', 'AsramaPengurusController::pindahKamar');
    $routes->get('okupansi', 'AsramaPengurusController::okupansi');
    $routes->get('laporan', 'LaporanPengurusController::index');
    $routes->get('laporan/export/(:alpha)', 'LaporanPengurusController::export/$1');
    $routes->get('pengaturan', 'PengaturanPengurusController::index');
    $routes->post('pengaturan/simpan', 'PengaturanPengurusController::simpan');
    $routes->post('pengaturan/simpan-tanggal', 'PengaturanPengurusController::simpanTanggal');
    $routes->post('pengaturan/tambah-periode', 'PengaturanPengurusController::tambahPeriode');
    $routes->get('audit-trail', 'AuditTrailController::index');
});
