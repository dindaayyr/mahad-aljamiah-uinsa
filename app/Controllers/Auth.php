<?php

namespace App\Controllers;

use App\Libraries\AuditService;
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

    public function __construct()
    {
        $this->penggunaModel   = new PenggunaModel();
        $this->mahasantriModel = new MahasantriModel();
        $this->pengurusModel   = new PengurusModel();
        $this->tokenModel      = new TokenResetPasswordModel();
        $this->audit           = new AuditService();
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
        return view('auth/lupa_password', [
            'title' => 'Atur Ulang Kata Sandi - SIM Pendaftaran & Pembayaran Mahasantri',
        ]);
    }

    /**
     * Verifikasi identitas tanpa email: email + nomor WhatsApp + tanggal lahir harus cocok
     * dengan data pendaftaran. Bila cocok, pengguna langsung diarahkan ke form kata sandi baru
     * (memakai token sekali pakai berlaku 15 menit). Semua kegagalan memakai pesan yang sama.
     */
    public function verifikasiIdentitas()
    {
        $ip = (string) $this->request->getIPAddress();
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $wa = $this->normalisasiWa((string) $this->request->getPost('no_whatsapp'));
        $tglLahir = trim((string) $this->request->getPost('tgl_lahir'));

        $throttler = service('throttler');
        if ($throttler->check('lupa_ip_' . md5($ip), 10, 3600) === false
            || $throttler->check('lupa_email_' . md5($email), 5, 3600) === false) {
            return redirect()->to('/lupa-password')->with('error', 'Terlalu banyak percobaan. Silakan coba lagi beberapa saat lagi.');
        }

        $gagal = redirect()->to('/lupa-password')->withInput()
            ->with('error', 'Data yang Anda masukkan tidak cocok. Periksa email, nomor WhatsApp, dan tanggal lahir.');

        $tglValid = \DateTime::createFromFormat('Y-m-d', $tglLahir);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $wa === ''
            || ! $tglValid || $tglValid->format('Y-m-d') !== $tglLahir) {
            return $gagal;
        }

        $row = \Config\Database::connect()->table('pengguna pg')
            ->select('pg.id_pengguna, m.no_whatsapp, m.tgl_lahir')
            ->join('mahasantri m', 'm.id_pengguna = pg.id_pengguna')
            ->where('pg.email', $email)
            ->where('pg.peran', 'MAHASANTRI')
            ->where('pg.status_aktif', 1)
            ->get()
            ->getRowArray();

        if (! $row
            || $this->normalisasiWa((string) $row['no_whatsapp']) !== $wa
            || (string) $row['tgl_lahir'] !== $tglLahir) {
            log_message('warning', 'Verifikasi identitas reset kata sandi gagal untuk {email} dari {ip}', ['email' => $email, 'ip' => $ip]);

            return $gagal;
        }

        $rawToken = bin2hex(random_bytes(32));
        $this->tokenModel->insert([
            'id_pengguna'       => (int) $row['id_pengguna'],
            'token_hash'        => hash('sha256', $rawToken),
            'waktu_kedaluwarsa' => date('Y-m-d H:i:s', time() + 900),
            'waktu_digunakan'   => null,
            'dibuat_pada'       => date('Y-m-d H:i:s'),
        ]);

        $this->audit->log(
            'SISTEM',
            'Verifikasi identitas reset kata sandi',
            'pengguna',
            (int) $row['id_pengguna'],
            'Identitas pengguna terverifikasi (email, nomor WhatsApp, tanggal lahir); form kata sandi baru dibuka.',
            null,
            null,
            (int) $row['id_pengguna']
        );

        return redirect()->to('/atur-ulang-kata-sandi/' . $rawToken);
    }

    /** Samakan format nomor: 0812..., +62812..., 62812... menjadi 62812... */
    private function normalisasiWa(string $nomor): string
    {
        $digit = preg_replace('/\D/', '', $nomor);
        if ($digit === '') {
            return '';
        }
        if (str_starts_with($digit, '62')) {
            return $digit;
        }
        if (str_starts_with($digit, '0')) {
            return '62' . substr($digit, 1);
        }

        return '62' . $digit;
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