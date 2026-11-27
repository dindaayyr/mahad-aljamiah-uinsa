<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\NotifikasiService;
use App\Models\MahasantriModel;
use App\Models\PenggunaModel;
use App\Models\PengurusModel;
use App\Models\TokenResetPasswordModel;

class Auth extends BaseController
{
    protected PenggunaModel $penggunaModel;
    protected MahasantriModel $mahasantriModel;
    protected PengurusModel $pengurusModel;
    protected TokenResetPasswordModel $tokenModel;
    protected AuditService $audit;
    protected NotifikasiService $notif;

    public function __construct()
    {
        $this->penggunaModel   = new PenggunaModel();
        $this->mahasantriModel = new MahasantriModel();
        $this->pengurusModel   = new PengurusModel();
        $this->tokenModel      = new TokenResetPasswordModel();
        $this->audit           = new AuditService();
        $this->notif           = new NotifikasiService();
    }

    public function login()
    {
        $session = session();
        if ($session->get('isLoggedIn')) {
            return $this->redirectByRole((string) $session->get('peran'));
        }

        return view('auth/login', [
            'title' => 'Masuk - SIM Pendaftaran & Pembayaran Mahasantri',
        ]);
    }

    public function attemptLogin()
    {
        $session = session();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        if ($email === '' || $password === '') {
            $session->setFlashdata('error', 'Email aktif dan kata sandi wajib diisi.');
            $session->setFlashdata('auth_failed', true);
            return redirect()->to('/login')->withInput();
        }

        $user = $this->penggunaModel->where('email', $email)->first();

        if (! $user || ! password_verify($password, (string) $user['password_hash'])) {
            $session->setFlashdata('error', 'Email atau kata sandi salah. Periksa kembali lalu coba lagi.');
            $session->setFlashdata('auth_failed', true);
            return redirect()->to('/login')->withInput();
        }

        if ((int) ($user['status_aktif'] ?? 1) !== 1) {
            $session->setFlashdata('error', 'Akun Anda sedang tidak aktif. Hubungi pengurus Ma\'had.');
            $session->setFlashdata('auth_failed', true);
            return redirect()->to('/login')->withInput();
        }

        $peran = strtoupper((string) $user['peran']);
        $namaLengkap = $email;

        if ($peran === 'PENGURUS') {
            $profil = $this->pengurusModel->where('id_pengguna', (int) $user['id_pengguna'])->first();
            if ($profil && ! empty($profil['nama_lengkap'])) {
                $namaLengkap = $profil['nama_lengkap'];
            }
        } elseif ($peran === 'MAHASANTRI') {
            $profil = $this->mahasantriModel->where('id_pengguna', (int) $user['id_pengguna'])->first();
            if ($profil && ! empty($profil['nama_lengkap'])) {
                $namaLengkap = $profil['nama_lengkap'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->penggunaModel->update((int) $user['id_pengguna'], [
            'login_terakhir' => $now,
        ]);

        $session->regenerate();
        $session->set([
            'isLoggedIn'    => true,
            'id_pengguna'   => (int) $user['id_pengguna'],
            'email'         => (string) $user['email'],
            'peran'         => $peran,
            'nama_lengkap'  => $namaLengkap,
            'last_activity' => time(),
        ]);

        $this->audit->log(
            $peran,
            'Login sistem',
            'pengguna',
            (int) $user['id_pengguna'],
            "Pengguna {$email} ({$peran}) berhasil masuk ke sistem."
        );

        return $this->redirectByRole($peran);
    }

    public function logout()
    {
        $session = session();
        $idUser = $session->get('id_pengguna') ? (int) $session->get('id_pengguna') : null;
        $peran  = (string) ($session->get('peran') ?? 'SISTEM');
        $email  = (string) ($session->get('email') ?? '');

        if ($idUser) {
            $this->audit->log($peran, 'Logout sistem', 'pengguna', $idUser, "Pengguna {$email} keluar dari sistem.", null, null, $idUser);
        }

        $session->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }

    public function lupaPassword(): string
    {
        $sentEmail = session()->getFlashdata('reset_sent_email');
        $resetLink = session()->getFlashdata('reset_debug_link');

        return view('auth/lupa_password', [
            'title'     => 'Atur Ulang Kata Sandi - SIM Pendaftaran & Pembayaran Mahasantri',
            'sentEmail' => $sentEmail,
            'resetLink' => $resetLink,
        ]);
    }

    public function kirimTautanReset()
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/lupa-password')->with('error', 'Masukkan alamat email aktif yang valid.');
        }

        $user = $this->penggunaModel->where('email', $email)->first();
        $resetUrl = null;

        if ($user) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            $now = date('Y-m-d H:i:s');
            $expiredAt = date('Y-m-d H:i:s', time() + 3600);

            $this->tokenModel->insert([
                'id_pengguna'       => (int) $user['id_pengguna'],
                'token_hash'        => $tokenHash,
                'waktu_kedaluwarsa' => $expiredAt,
                'waktu_digunakan'   => null,
                'dibuat_pada'       => $now,
            ]);

            $resetUrl = site_url('atur-ulang-kata-sandi/' . $rawToken);
            $this->notif->kirim(
                $email,
                'Tautan Atur Ulang Kata Sandi - Ma\'had Al-Jami\'ah UINSA',
                "Assalamu'alaikum,\n\nGunakan tautan berikut untuk mengatur ulang kata sandi akun Anda (berlaku 1 jam):\n{$resetUrl}\n\nJika Anda tidak meminta pengaturan ulang ini, abaikan pesan ini.",
                'RESET_PASSWORD',
                (int) $user['id_pengguna']
            );
        }

        session()->setFlashdata('reset_sent_email', $email);
        if (ENVIRONMENT !== 'production' && $resetUrl !== null) {
            session()->setFlashdata('reset_debug_link', $resetUrl);
        }

        return redirect()->to('/lupa-password');
    }

    public function formResetPassword(string $token)
    {
        $tokenHash = hash('sha256', $token);
        $row = $this->tokenModel
            ->where('token_hash', $tokenHash)
            ->where('waktu_digunakan', null)
            ->where('waktu_kedaluwarsa >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $row) {
            return redirect()->to('/lupa-password')->with('error', 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset_password', [
            'title' => 'Buat Kata Sandi Baru - SIM Pendaftaran & Pembayaran Mahasantri',
            'token' => $token,
        ]);
    }

    public function prosesResetPassword(string $token)
    {
        $password = (string) $this->request->getPost('password');
        $confirm  = (string) $this->request->getPost('password_confirm');

        if (strlen($password) < 8) {
            return redirect()->back()->with('error', 'Kata sandi baru minimal 8 karakter.');
        }
        if ($password !== $confirm) {
            return redirect()->back()->with('error', 'Konfirmasi kata sandi tidak sama.');
        }

        $tokenHash = hash('sha256', $token);
        $row = $this->tokenModel
            ->where('token_hash', $tokenHash)
            ->where('waktu_digunakan', null)
            ->where('waktu_kedaluwarsa >=', date('Y-m-d H:i:s'))
            ->first();

        if (! $row) {
            return redirect()->to('/lupa-password')->with('error', 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.');
        }

        $now = date('Y-m-d H:i:s');
        $this->penggunaModel->update((int) $row['id_pengguna'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $this->tokenModel->update((int) $row['id_token'], [
            'waktu_digunakan' => $now,
        ]);

        $this->audit->log(
            'SISTEM',
            'Reset kata sandi',
            'pengguna',
            (int) $row['id_pengguna'],
            'Kata sandi akun berhasil diperbarui melalui tautan pemulihan.',
            null,
            null,
            (int) $row['id_pengguna']
        );

        return redirect()->to('/login')->with('success', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.');
    }

    public function aksesDitolak(): string
    {
        return view('auth/akses_ditolak', [
            'title' => 'Akses Ditolak - SIM Pendaftaran & Pembayaran Mahasantri',
        ]);
    }

    private function redirectByRole(string $peran)
    {
        if (strtoupper($peran) === 'PENGURUS') {
            return redirect()->to('/pengurus/dashboard');
        }
        return redirect()->to('/mahasantri/status');
    }
}