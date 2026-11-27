<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Models\MahasantriModel;
use App\Models\PenggunaModel;
use App\Models\PengurusModel;
use App\Models\TokenResetPasswordModel;

class AuthController extends BaseController
{
    protected PenggunaModel $penggunaModel;
    protected MahasantriModel $mahasantriModel;
    protected PengurusModel $pengurusModel;
    protected TokenResetPasswordModel $tokenModel;
    protected AuditService $auditService;

    public function __construct()
    {
        $this->penggunaModel   = new PenggunaModel();
        $this->mahasantriModel = new MahasantriModel();
        $this->pengurusModel   = new PengurusModel();
        $this->tokenModel      = new TokenResetPasswordModel();
        $this->auditService    = new AuditService();
    }

    public function login()
    {
        if (session()->get('is_logged_in')) {
            $peran = strtoupper((string) session()->get('peran'));
            return redirect()->to($peran === 'PENGURUS' ? '/pengurus/dashboard' : '/mahasantri/status');
        }

        return view('auth/login', [
            'title' => 'Masuk - Sistem Informasi Ma\'had Al-Jami\'ah UINSA',
        ]);
    }

    public function prosesLogin()
    {
        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        if ($email === '' || $password === '') {
            session()->setFlashdata('error', 'Email aktif dan kata sandi wajib diisi.');
            return redirect()->to('/login')->withInput();
        }

        $user = $this->penggunaModel->cariByEmail($email);

        if (! $user || (int) $user['status_aktif'] !== 1 || ! password_verify($password, (string) $user['password_hash'])) {
            session()->setFlashdata('error', 'Email atau kata sandi salah. Periksa kembali lalu coba lagi.');
            return redirect()->to('/login')->withInput();
        }

        $namaTampil = $user['email'];
        if ($user['peran'] === 'PENGURUS') {
            $profil = $this->pengurusModel->where('id_pengguna', (int) $user['id_pengguna'])->first();
            if ($profil) {
                $namaTampil = (string) $profil['nama_lengkap'];
            }
        } else {
            $profil = $this->mahasantriModel->where('id_pengguna', (int) $user['id_pengguna'])->first();
            if ($profil) {
                $namaTampil = (string) $profil['nama_lengkap'];
            }
        }

        $this->penggunaModel->update((int) $user['id_pengguna'], [
            'login_terakhir' => date('Y-m-d H:i:s'),
        ]);

        session()->regenerate();
        session()->set([
            'is_logged_in'  => true,
            'id_pengguna'   => (int) $user['id_pengguna'],
            'email'         => (string) $user['email'],
            'peran'         => (string) $user['peran'],
            'nama_tampil'   => $namaTampil,
            'last_activity' => time(),
        ]);

        $this->auditService->catat(
            $user['peran'] === 'PENGURUS' ? 'PENGURUS' : 'MAHASANTRI',
            'Login sistem',
            'Akun ' . $user['email'],
            'pengguna',
            (int) $user['id_pengguna'],
            'Pengguna ' . $namaTampil . ' (' . $user['peran'] . ') berhasil masuk',
            null,
            'LOGIN_BERHASIL',
            (int) $user['id_pengguna']
        );

        if ($user['peran'] === 'PENGURUS') {
            return redirect()->to('/pengurus/dashboard')->with('success', 'Selamat datang kembali, ' . $namaTampil . '.');
        }

        return redirect()->to('/mahasantri/status')->with('success', 'Selamat datang kembali, ' . $namaTampil . '.');
    }

    public function logout()
    {
        $idPengguna = session()->get('id_pengguna');
        $email      = session()->get('email');
        $peran      = session()->get('peran');

        if ($idPengguna) {
            $this->auditService->catat(
                strtoupper((string) $peran) === 'PENGURUS' ? 'PENGURUS' : 'MAHASANTRI',
                'Logout sistem',
                'Akun ' . (string) $email,
                'pengguna',
                (int) $idPengguna,
                'Pengguna keluar dari sistem',
                null,
                'LOGOUT',
                (int) $idPengguna
            );
        }

        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function lupaPassword()
    {
        return view('auth/reset_password', [
            'title'         => 'Atur Ulang Kata Sandi - Ma\'had Al-Jami\'ah UINSA',
            'email_terkirim'=> session()->getFlashdata('reset_email'),
        ]);
    }

    public function prosesLupaPassword()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));

        $rules = [
            'email' => 'required|valid_email',
        ];

        if (! $this->validate($rules)) {
            session()->setFlashdata('error', 'Masukkan alamat email aktif yang valid.');
            return redirect()->to('/lupa-password')->withInput();
        }

        $user = $this->penggunaModel->cariByEmail($email);
        if ($user) {
            $rawToken = bin2hex(random_bytes(24));
            $this->tokenModel->insert([
                'id_pengguna'       => (int) $user['id_pengguna'],
                'token_hash'        => hash('sha256', $rawToken),
                'waktu_kedaluwarsa' => date('Y-m-d H:i:s', strtotime('+1 hour')),
                'waktu_digunakan'   => null,
                'dibuat_pada'       => date('Y-m-d H:i:s'),
            ]);
        }

        session()->setFlashdata('reset_email', $email);
        session()->setFlashdata('success', 'Jika email terdaftar, instruksi pengaturan ulang kata sandi telah diproses ke ' . $email . '.');
        return redirect()->to('/lupa-password');
    }
}