<?php

namespace App\Controllers;

use App\Libraries\AuditService;
use App\Libraries\KuotaService;
use App\Libraries\PembayaranService;
use App\Models\BerkasPendaftaranModel;
use App\Models\DataOrangTuaModel;
use App\Models\DrafFormulirModel;
use App\Models\KemampuanMahasantriModel;
use App\Models\MahasantriModel;
use App\Models\PendaftaranModel;
use App\Models\PenggunaModel;
use App\Models\PeriodePendaftaranModel;

class Pendaftaran extends BaseController
{
    protected KuotaService $kuotaService;
    protected PembayaranService $pembayaranService;
    protected AuditService $audit;
    protected PeriodePendaftaranModel $periodeModel;
    protected DrafFormulirModel $drafModel;
    protected PenggunaModel $penggunaModel;
    protected MahasantriModel $mahasantriModel;
    protected PendaftaranModel $pendaftaranModel;
    protected DataOrangTuaModel $ortuModel;
    protected KemampuanMahasantriModel $kemampuanModel;
    protected BerkasPendaftaranModel $berkasModel;

    public function __construct()
    {
        $this->kuotaService = new KuotaService();
        $this->pembayaranService = new PembayaranService();
        $this->audit = new AuditService();
        $this->periodeModel = new PeriodePendaftaranModel();
        $this->drafModel = new DrafFormulirModel();
        $this->penggunaModel = new PenggunaModel();
        $this->mahasantriModel = new MahasantriModel();
        $this->pendaftaranModel = new PendaftaranModel();
        $this->ortuModel = new DataOrangTuaModel();
        $this->kemampuanModel = new KemampuanMahasantriModel();
        $this->berkasModel = new BerkasPendaftaranModel();
    }

    public function pilihJalur(): string
    {
        $this->kuotaService->prosesPembatalanOtomatis();
        $periode = $this->kuotaService->getPeriodeAktif();
        $ringkasanKuota = $periode ? $this->kuotaService->getRingkasanKuota((int) $periode['id_periode']) : [];

        return view('pendaftaran/pilih_jalur', [
            'title' => 'Pilih Jalur Pendaftaran - SIM Mahasantri',
            'periode' => $periode,
            'kuota' => $ringkasanKuota,
        ]);
    }

    public function formulir(string $jalur = 'baru')
    {
        $this->kuotaService->prosesPembatalanOtomatis();
        $jalurNorm = strtoupper(trim($jalur)) === 'LAMA' ? 'LAMA' : 'BARU';
        $periode = $this->kuotaService->getPeriodeAktif();

        if (!$periode) {
            return redirect()->to('/')->with('error', 'Periode pendaftaran belum tersedia.');
        }

        $idPeriode = (int) $periode['id_periode'];
        $ringkasanKuota = $this->kuotaService->getRingkasanKuota($idPeriode);

        $session = session();
        $draftData = [];
        $langkahAktif = (int) ($this->request->getGet('step') ?? 1);
        if ($langkahAktif < 1 || $langkahAktif > 6) {
            $langkahAktif = 1;
        }

        $sessionDraftKey = 'wizard_draft_' . $jalurNorm . '_' . $idPeriode;
        $sessDraft = $session->get($sessionDraftKey);
        if (is_array($sessDraft)) {
            $draftData = $sessDraft;
        }

        $idPengguna = $session->get('id_pengguna') ? (int) $session->get('id_pengguna') : null;
        if ($idPengguna) {
            $dbDraft = $this->drafModel
                ->where('id_pengguna', $idPengguna)
                ->where('id_periode', $idPeriode)
                ->first();

            if ($dbDraft && !empty($dbDraft['data_draf'])) {
                $decoded = json_decode((string) $dbDraft['data_draf'], true);
                if (is_array($decoded)) {
                    $draftData = array_merge($decoded, $draftData);
                }
                if (!$this->request->getGet('step') && !empty($dbDraft['langkah_terakhir'])) {
                    $langkahAktif = (int) $dbDraft['langkah_terakhir'];
                }
            }

            $mhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
            if ($mhs) {
                $existingReg = $this->pendaftaranModel
                    ->where('id_mahasantri', (int) $mhs['id_mahasantri'])
                    ->where('id_periode', $idPeriode)
                    ->first();
                if ($existingReg && strtoupper((string) $session->get('peran')) === 'MAHASANTRI') {
                    return redirect()->to('mahasantri/status')->with('info', 'Anda sudah terdaftar pada periode ini.');
                }
            }
        }

        $fileErrors = $session->getFlashdata('file_errors') ?? [];
        $uploadedFiles = $session->get('wizard_files_' . $jalurNorm . '_' . $idPeriode) ?? [];

        $formView = $jalurNorm === 'LAMA'
            ? 'pendaftaran/form_lama'
            : 'pendaftaran/form_baru';

        return view($formView, [
            'title' => 'Formulir Pendaftaran Mahasantri ' . ($jalurNorm === 'LAMA' ? 'Lama' : 'Baru'),
            'jalur' => $jalurNorm,
            'periode' => $periode,
            'kuota' => $ringkasanKuota,
            'draft' => $draftData,
            'step' => $langkahAktif,
            'fileErrors' => is_array($fileErrors) ? $fileErrors : [],
            'uploadedFiles' => is_array($uploadedFiles) ? $uploadedFiles : [],
            'isLoggedIn' => (bool) $session->get('isLoggedIn'),
            'loggedEmail' => (string) ($session->get('email') ?? ''),
        ]);
    }

    public function formBaru()
    {
        return $this->formulir('baru');
    }

    public function formLama()
    {
        return $this->formulir('lama');
    }

    public function simpanLangkah(string $jalur = 'baru')
    {
        $jalurNorm = strtoupper(trim($jalur)) === 'LAMA' ? 'LAMA' : 'BARU';
        $periode = $this->kuotaService->getPeriodeAktif();

        if (!$periode) {
            return redirect()->to('/')->with('error', 'Periode pendaftaran tidak aktif.');
        }

        $idPeriode = (int) $periode['id_periode'];
        $session = session();
        $sessionDraftKey = 'wizard_draft_' . $jalurNorm . '_' . $idPeriode;
        $sessionFilesKey = 'wizard_files_' . $jalurNorm . '_' . $idPeriode;

        $currentDraft = $session->get($sessionDraftKey);
        if (!is_array($currentDraft)) {
            $currentDraft = [];
        }

        $currentStep = (int) ($this->request->getPost('current_step') ?? 1);
        $targetStep = (int) ($this->request->getPost('target_step') ?? ($currentStep + 1));
        $action = (string) ($this->request->getPost('action') ?? 'next');

        $post = $this->request->getPost();
        unset($post['csrf_test_name'], $post['current_step'], $post['target_step'], $post['action']);

        // Kata sandi tidak pernah disimpan sebagai teks asli: hanya hash-nya yang masuk sesi.
        $errorSandi = null;
        if (isset($post['password']) && (string) $post['password'] !== '') {
            $sandiMentah = (string) $post['password'];
            $sandiUlang  = (string) ($post['password_confirm'] ?? '');
            if (mb_strlen($sandiMentah) < 8) {
                $errorSandi = 'Kata sandi minimal 8 karakter.';
            } elseif ($sandiMentah !== $sandiUlang) {
                $errorSandi = 'Konfirmasi kata sandi tidak sama dengan kata sandi.';
            } else {
                $post['password_set'] = 1;
                $session->set('wizard_pwd_' . $jalurNorm . '_' . $idPeriode, password_hash($sandiMentah, PASSWORD_DEFAULT));
            }
            unset($post['password'], $post['password_confirm'], $sandiMentah, $sandiUlang);
        }

        $merged = array_merge($currentDraft, $post);

        // Kotak "alamat sama" hanya dibaca dari langkah 3, supaya melepas centang benar-benar berlaku.
        if ($currentStep === 3) {
            $merged['sama_dengan_alamat_mahasantri'] = !empty($post['sama_dengan_alamat_mahasantri']) ? 1 : 0;
        }
        if (!empty($merged['sama_dengan_alamat_mahasantri']) && !empty($merged['alamat_domisili'])) {
            $merged['alamat_orang_tua'] = $merged['alamat_domisili'];
        }

        // Jalur masuk Mahasantri Baru: dari dropdown, atau teks bebas jika memilih "Yang lain".
        if ($jalurNorm === 'BARU' && $currentStep === 2) {
            $opsiJalur = ['SNBT', 'SPAN PTKIN', 'SNBP', 'UM PTKIN', 'MANDIRI', 'MANDIRI PRESTASI'];
            $pilihan = trim((string) ($post['jalur_masuk_pilihan'] ?? ''));
            $lainnya = mb_substr(trim((string) ($post['jalur_masuk_lainnya'] ?? '')), 0, 50);

            if ($pilihan === 'LAINNYA') {
                $merged['jalur_masuk'] = $lainnya;
            } elseif (in_array($pilihan, $opsiJalur, true)) {
                $merged['jalur_masuk'] = $pilihan;
                $merged['jalur_masuk_lainnya'] = '';
            } else {
                $merged['jalur_masuk'] = '';
            }
        }

        $session->set($sessionDraftKey, $merged);

        if ($action === 'next') {
            if ($currentStep === 1 && !$session->get('isLoggedIn')) {
                $email = strtolower(trim((string) ($merged['email'] ?? '')));
                $pwdHash = (string) ($session->get('wizard_pwd_' . $jalurNorm . '_' . $idPeriode) ?? '');

                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                        ->with('error', 'Alamat email aktif wajib diisi dengan format yang valid pada Langkah 1.');
                }

                $existingUser = $this->penggunaModel->where('email', $email)->first();
                if ($existingUser) {
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                        ->with('error', 'Email sudah terdaftar. Silakan masuk melalui halaman Masuk atau gunakan email aktif lain.');
                }

                if ($errorSandi !== null) {
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                        ->with('error', $errorSandi);
                }

                if ($pwdHash === '') {
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                        ->with('error', 'Kata sandi minimal 8 karakter.');
                }
            }

            if (in_array($currentStep, [2, 3, 4, 5], true)) {
                $errorLangkah = $this->validasiLangkah($currentStep, $merged, $jalurNorm);
                if ($errorLangkah !== null) {
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=' . $currentStep)
                        ->with('error', $errorLangkah);
                }
            }

            if ($currentStep === 5) {
                $fileErrors = $this->prosesUnggahBerkas($jalurNorm, $idPeriode, $sessionFilesKey);
                if (!empty($fileErrors)) {
                    $session->setFlashdata('file_errors', $fileErrors);
                    return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=5')
                        ->with('error', 'Satu atau lebih berkas belum memenuhi ketentuan ukuran/format.');
                }
            }
        }

        $idPengguna = $session->get('id_pengguna') ? (int) $session->get('id_pengguna') : null;
        if ($idPengguna) {
            $safeDraft = $merged;
            unset($safeDraft['password'], $safeDraft['password_confirm']);
            $existingDraft = $this->drafModel
                ->where('id_pengguna', $idPengguna)
                ->where('id_periode', $idPeriode)
                ->first();

            $drafPayload = [
                'id_pengguna' => $idPengguna,
                'id_periode' => $idPeriode,
                'jalur_pendaftaran' => $jalurNorm,
                'langkah_terakhir' => max(1, min(6, $targetStep)),
                'data_draf' => json_encode($safeDraft, JSON_UNESCAPED_UNICODE),
                'diperbarui_pada' => date('Y-m-d H:i:s'),
            ];

            if ($existingDraft) {
                $this->drafModel->update((int) $existingDraft['id_draf'], $drafPayload);
            } else {
                $this->drafModel->insert($drafPayload);
            }
        }

        $nextStep = max(1, min(6, $targetStep));
        return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=' . $nextStep);
    }

    // Batas usia pendaftar (tahun). Ubah di sini bila perlu.
    private const UMUR_MINIMAL = 15;
    private const UMUR_MAKSIMAL = 45;

    private const TINGKAT_KEMAMPUAN = ['Sangat Baik', 'Baik', 'Cukup', 'Kurang', 'Sangat Kurang'];

    /**
     * Validasi sisi server untuk langkah 2 (data diri), 3 (orang tua), 4 (kemampuan), dan 5 (status beasiswa).
     * Mengembalikan pesan kesalahan, atau null bila semua isian benar.
     */
    private function validasiLangkah(int $step, array $d, string $jalurNorm): ?string
    {
        $isi = static fn (string $k): string => trim((string) ($d[$k] ?? ''));

        if ($step === 2) {
            if (mb_strlen($isi('nama_lengkap')) < 3) {
                return 'Nama lengkap wajib diisi (minimal 3 karakter).';
            }
            if (! in_array(strtoupper($isi('jenis_asrama')), ['PUTRA', 'PUTRI'], true)) {
                return 'Jenis kelamin / asrama (Putra atau Putri) wajib dipilih.';
            }
            if ($jalurNorm === 'BARU' && $isi('jalur_masuk') === '') {
                return 'Jalur masuk wajib dipilih. Jika memilih "Yang lain", tuliskan jalur masuk Anda.';
            }
            if ($isi('tempat_lahir') === '') {
                return 'Tempat lahir wajib diisi.';
            }
            $tgl = \DateTime::createFromFormat('Y-m-d', $isi('tgl_lahir'));
            if (! $tgl || $tgl->format('Y-m-d') !== $isi('tgl_lahir')) {
                return 'Tanggal lahir wajib diisi dengan tanggal yang valid.';
            }
            $hariIniWaktu = \DateTime::createFromImmutable(\App\Libraries\Waktu::sekarang()->setTime(0, 0));
            $umur = (int) $tgl->diff($hariIniWaktu)->format('%y');
            if ($tgl > $hariIniWaktu || $umur < self::UMUR_MINIMAL || $umur > self::UMUR_MAKSIMAL) {
                $paling_awal = (clone $hariIniWaktu)->modify('-' . (self::UMUR_MAKSIMAL + 1) . ' years +1 day')->format('d-m-Y');
                $paling_akhir = (clone $hariIniWaktu)->modify('-' . self::UMUR_MINIMAL . ' years')->format('d-m-Y');
                return 'Tanggal lahir tidak sesuai. Usia pendaftar harus ' . self::UMUR_MINIMAL . '-' . self::UMUR_MAKSIMAL
                    . ' tahun (tanggal lahir antara ' . $paling_awal . ' dan ' . $paling_akhir . ').';
            }
            if (! in_array($isi('fakultas'), config('Fakultas')->daftar, true)) {
                return 'Fakultas wajib dipilih dari daftar yang tersedia.';
            }
            if ($isi('program_studi') === '') {
                return 'Program studi wajib diisi.';
            }
            if (! $this->nomorWaValid($isi('no_whatsapp'))) {
                return 'Nomor WhatsApp tidak valid. Contoh: 081234567890.';
            }
            if ($isi('alamat_domisili') === '') {
                return 'Alamat domisili wajib diisi.';
            }
            if ($jalurNorm === 'LAMA') {
                if ($isi('nim') === '' || ! in_array((int) ($d['semester'] ?? 0), [3, 5], true)) {
                    return 'Mahasantri Lama wajib mengisi NIM dan memilih semester 3 atau 5.';
                }
            }
            $idPenggunaSesi = session()->get('id_pengguna') ? (int) session()->get('id_pengguna') : null;
            $duplikat = $this->cekDuplikatAktif($d, $idPenggunaSesi);
            if ($duplikat !== null) {
                return $duplikat;
            }
        }

        if ($step === 3) {
            foreach (['nama_ayah' => 'Nama ayah', 'pekerjaan_ayah' => 'Pekerjaan ayah', 'nama_ibu' => 'Nama ibu', 'pekerjaan_ibu' => 'Pekerjaan ibu'] as $k => $label) {
                if ($isi($k) === '') {
                    return $label . ' wajib diisi.';
                }
            }
            $samaAlamat = ! empty($d['sama_dengan_alamat_mahasantri']);
            if (! $samaAlamat && $isi('alamat_orang_tua') === '') {
                return 'Alamat orang tua / wali wajib diisi, atau centang "Alamat orang tua sama dengan alamat mahasantri".';
            }
            if (! $this->nomorWaValid($isi('no_whatsapp_wali'))) {
                return 'Nomor WhatsApp orang tua / wali tidak valid. Contoh: 081234567890.';
            }
        }

        if ($step === 4) {
            foreach (['bahasa_arab' => 'Kemampuan Bahasa Arab', 'bahasa_inggris' => 'Kemampuan Bahasa Inggris', 'baca_alquran' => 'Kemampuan baca Al-Qur\'an'] as $k => $label) {
                if (! in_array($isi($k), self::TINGKAT_KEMAMPUAN, true)) {
                    return $label . ' wajib dipilih dari daftar.';
                }
            }
            if ($isi('hafalan_alquran') === '') {
                return 'Hafalan Al-Qur\'an wajib diisi (tulis "Belum ada" bila belum menghafal).';
            }
        }

        // Status beasiswa dipilih bersama unggah berkas (langkah 5).
        if ($step === 5) {
            if (! in_array($isi('status_beasiswa'), ['Beasiswa', 'Non Beasiswa'], true)) {
                return 'Status beasiswa wajib dipilih.';
            }
        }

        return null;
    }

    /**
     * NIM dan nomor WhatsApp tidak boleh dipakai pendaftaran AKTIF milik akun lain
     * (mengurangi pendaftar ganda/iseng). Pendaftaran batal atau data simulasi tidak dihitung.
     */
    private function cekDuplikatAktif(array $d, ?int $idPengguna): ?string
    {
        $nim = trim((string) ($d['nim'] ?? ''));
        $wa  = preg_replace('/[\s\-().]/', '', (string) ($d['no_whatsapp'] ?? ''));
        if ($nim === '' && $wa === '') {
            return null;
        }

        $builder = \Config\Database::connect()->table('mahasantri m')
            ->select('m.nim, m.no_whatsapp')
            ->join('pendaftaran p', 'p.id_mahasantri = m.id_mahasantri')
            ->whereIn('p.status_pendaftaran', ['TERDAFTAR', 'SLOT_TENTATIF', 'LUNAS', 'MUKIM_RESMI'])
            ->where('p.is_simulasi', 0);
        if ($idPengguna !== null) {
            $builder->where('m.id_pengguna !=', $idPengguna);
        }
        $builder->groupStart();
        if ($nim !== '') {
            $builder->where('m.nim', $nim);
        }
        if ($wa !== '') {
            $nim !== '' ? $builder->orWhere('m.no_whatsapp', $wa) : $builder->where('m.no_whatsapp', $wa);
        }
        $builder->groupEnd();

        foreach ($builder->get()->getResultArray() as $row) {
            if ($nim !== '' && (string) $row['nim'] === $nim) {
                return 'NIM ini sudah dipakai oleh pendaftaran lain yang masih aktif.';
            }
            if ($wa !== '' && (string) $row['no_whatsapp'] === $wa) {
                return 'Nomor WhatsApp ini sudah dipakai oleh pendaftaran lain yang masih aktif.';
            }
        }

        return null;
    }

    private function nomorWaValid(string $nomor): bool
    {
        $bersih = preg_replace('/[\s\-().]/', '', $nomor) ?? '';

        return (bool) preg_match('/^(\+62|62|0)8[1-9][0-9]{7,11}$/', $bersih);
    }

    private function prosesUnggahBerkas(string $jalurNorm, int $idPeriode, string $sessionFilesKey): array
    {
        $session = session();
        $uploaded = $session->get($sessionFilesKey);
        if (!is_array($uploaded)) {
            $uploaded = [];
        }

        $errors = [];
        $targetDir = WRITEPATH . 'uploads/pendaftaran/' . $idPeriode;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $pasfoto = $this->request->getFile('pasfoto');
        if ($pasfoto && $pasfoto->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$pasfoto->isValid()) {
                $errors['pasfoto'] = [
                    'nama_file' => $pasfoto->getClientName() ?: 'pasfoto',
                    'ukuran_mb' => number_format($pasfoto->getSizeByUnit('mb'), 2),
                    'pesan' => 'Berkas pasfoto gagal diproses atau melebihi batas ukuran.',
                ];
            } else {
                $ext = strtolower((string) $pasfoto->getClientExtension());
                $sizeBytes = (int) $pasfoto->getSize();
                if (!in_array($ext, ['jpg', 'jpeg'], true) || $sizeBytes > 1048576) {
                    $errors['pasfoto'] = [
                        'nama_file' => $pasfoto->getClientName(),
                        'ukuran_mb' => number_format($sizeBytes / 1048576, 2),
                        'pesan' => 'Pasfoto 3x4 harus berformat JPG/JPEG dan berukuran maksimal 1 MB.',
                    ];
                } else {
                    $newName = 'pasfoto_' . uniqid('', true) . '.' . $ext;
                    $pasfoto->move($targetDir, $newName);
                    $uploaded['pasfoto'] = [
                        'jenis_berkas' => 'PASFOTO_3X4',
                        'nama_file' => $pasfoto->getClientName(),
                        'path_file' => 'writable/uploads/pendaftaran/' . $idPeriode . '/' . $newName,
                        'format_file' => strtoupper($ext),
                        'ukuran_kb' => max(1, (int) ceil($sizeBytes / 1024)),
                    ];
                }
            }
        } elseif (empty($uploaded['pasfoto'])) {
            $errors['pasfoto'] = [
                'nama_file' => '-',
                'ukuran_mb' => '0.00',
                'pesan' => 'Pasfoto resmi 3x4 (JPG, maks. 1 MB) wajib diunggah.',
            ];
        }

        $buktiUkt = $this->request->getFile('bukti_ukt');
        if ($buktiUkt && $buktiUkt->getError() !== UPLOAD_ERR_NO_FILE) {
            if (!$buktiUkt->isValid()) {
                $errors['bukti_ukt'] = [
                    'nama_file' => $buktiUkt->getClientName() ?: 'bukti_ukt.pdf',
                    'ukuran_mb' => number_format($buktiUkt->getSizeByUnit('mb'), 2),
                    'pesan' => 'Berkas bukti UKT/diterima UINSA gagal diproses.',
                ];
            } else {
                $ext = strtolower((string) $buktiUkt->getClientExtension());
                $sizeBytes = (int) $buktiUkt->getSize();
                if ($ext !== 'pdf' || $sizeBytes > 1048576) {
                    $errors['bukti_ukt'] = [
                        'nama_file' => $buktiUkt->getClientName(),
                        'ukuran_mb' => number_format($sizeBytes / 1048576, 2),
                        'pesan' => 'Bukti UKT / bukti diterima di UINSA harus berformat PDF dan berukuran maksimal 1 MB.',
                    ];
                } else {
                    $newName = 'bukti_ukt_' . uniqid('', true) . '.pdf';
                    $buktiUkt->move($targetDir, $newName);
                    $uploaded['bukti_ukt'] = [
                        'jenis_berkas' => 'BUKTI_UKT_UINSA',
                        'nama_file' => $buktiUkt->getClientName(),
                        'path_file' => 'writable/uploads/pendaftaran/' . $idPeriode . '/' . $newName,
                        'format_file' => 'PDF',
                        'ukuran_kb' => max(1, (int) ceil($sizeBytes / 1024)),
                    ];
                }
            }
        } elseif (empty($uploaded['bukti_ukt'])) {
            $errors['bukti_ukt'] = [
                'nama_file' => '-',
                'ukuran_mb' => '0.00',
                'pesan' => 'Bukti UKT atau bukti diterima di UINSA (PDF, maks. 1 MB) wajib diunggah.',
            ];
        }

        $session->set($sessionFilesKey, $uploaded);
        return $errors;
    }

    public function kirimPendaftaran(string $jalur = 'baru')
    {
        $jalurNorm = strtoupper(trim($jalur)) === 'LAMA' ? 'LAMA' : 'BARU';
        $periode = $this->kuotaService->getPeriodeAktif();

        if (!$periode) {
            return redirect()->to('/')->with('error', 'Periode pendaftaran tidak tersedia.');
        }

        $idPeriode = (int) $periode['id_periode'];
        $session = session();
        $sessionDraftKey = 'wizard_draft_' . $jalurNorm . '_' . $idPeriode;
        $sessionFilesKey = 'wizard_files_' . $jalurNorm . '_' . $idPeriode;
        $sessionPwdKey = 'wizard_pwd_' . $jalurNorm . '_' . $idPeriode;

        $draft = $session->get($sessionDraftKey);
        if (!is_array($draft)) {
            $draft = [];
        }

        // Batas pengiriman formulir per perangkat (alamat IP) per jam; atur lewat PENDAFTARAN_MAKS_PER_JAM di .env.
        $maksPerJam = max(1, (int) env('PENDAFTARAN_MAKS_PER_JAM', 10));
        if (service('throttler')->check('kirim_daftar_' . md5((string) $this->request->getIPAddress()), $maksPerJam, 3600) === false) {
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=6')
                ->with('error', 'Terlalu banyak percobaan pengiriman dari perangkat ini. Silakan coba lagi beberapa menit lagi.');
        }

        $setuju = (int) ($this->request->getPost('setuju_pernyataan') ?? 0);
        if ($setuju !== 1) {
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=6')
                ->with('error', 'Anda wajib mencentang pernyataan kebenaran data dan ketentuan sebelum mengirim pendaftaran.');
        }

        // Validasi ulang semua langkah di server: draf di sesi tidak boleh dipercaya begitu saja.
        foreach ([2, 3, 4, 5] as $langkahCek) {
            $errorLangkah = $this->validasiLangkah($langkahCek, $draft, $jalurNorm);
            if ($errorLangkah !== null) {
                return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=' . $langkahCek)
                    ->with('error', $errorLangkah);
            }
        }

        $jenisAsrama = strtoupper(trim((string) ($draft['jenis_asrama'] ?? '')));

        if (!$this->kuotaService->cekSlotTersedia($idPeriode, $jalurNorm, $jenisAsrama)) {
            $kuotaPenuh = $this->kuotaService->getSisaKuotaKategori($idPeriode, $jalurNorm, $jenisAsrama) <= 0;
            $pesanKuota = $kuotaPenuh
                ? 'Kuota Pendaftaran Telah Penuh untuk kategori ini.'
                : 'Periode pendaftaran sedang ditutup.';
            $session->setFlashdata('kuota_penuh_info', [
                'kategori' => $jalurNorm,
                'asrama' => $jenisAsrama,
                'pesan' => $pesanKuota . ' Data draf Anda tetap dipertahankan.',
            ]);
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=6')
                ->with('error', $pesanKuota . ' Silakan pilih jalur lain yang masih tersedia atau kembali ke beranda.');
        }

        $uploadedFiles = $session->get($sessionFilesKey);
        if (!is_array($uploadedFiles) || empty($uploadedFiles['pasfoto']) || empty($uploadedFiles['bukti_ukt'])) {
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=5')
                ->with('error', 'Berkas pasfoto 3x4 (JPG, maks. 1 MB) dan bukti UKT/diterima UINSA (PDF, maks. 1 MB) wajib lengkap sebelum mengirim.');
        }

        $db = \Config\Database::connect();
        $now = \App\Libraries\Waktu::stempel();
        $batas24Jam = date('Y-m-d H:i:s', \App\Libraries\Waktu::timestamp() + 86400);

        $loggedUserId = $session->get('id_pengguna') ? (int) $session->get('id_pengguna') : null;
        $email = $loggedUserId
            ? (string) $session->get('email')
            : strtolower(trim((string) ($draft['email'] ?? '')));

        $passwordHash = (string) ($session->get($sessionPwdKey) ?? '');

        if (!$loggedUserId && ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $passwordHash === '')) {
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                ->with('error', 'Email aktif dan kata sandi (minimal 8 karakter) wajib diisi pada Langkah 1.');
        }

        $db->transStart();

        if (!$this->kuotaService->kunciSlotTersedia($idPeriode, $jalurNorm, $jenisAsrama)) {
            $db->transRollback();
            $session->setFlashdata('kuota_penuh_info', [
                'kategori' => $jalurNorm,
                'asrama' => $jenisAsrama,
                'pesan' => 'Kuota Pendaftaran Telah Penuh atau periode pendaftaran telah ditutup. Data draf Anda tetap dipertahankan.',
            ]);

            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=6')
                ->with('error', 'Kuota Pendaftaran Telah Penuh atau periode pendaftaran telah ditutup. Pendaftaran Anda belum disimpan.');
        }

        if (!$loggedUserId) {
            if ($this->penggunaModel->where('email', $email)->countAllResults() > 0) {
                $db->transRollback();
                return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=1')
                    ->with('error', 'Email sudah terdaftar. Silakan masuk melalui halaman Masuk atau gunakan email aktif lain.');
            }

            $idPengguna = (int) $this->penggunaModel->insert([
                'email' => $email,
                'password_hash' => $passwordHash,
                'peran' => 'MAHASANTRI',
                'status_aktif' => 1,
                'dibuat_pada' => $now,
            ]);
        } else {
            $idPengguna = $loggedUserId;
        }

        $nimInput = trim((string) ($draft['nim'] ?? ''));
        $nimValue = $nimInput !== '' ? $nimInput : null;
        $semesterValue = $jalurNorm === 'LAMA' ? (int) ($draft['semester'] ?? 3) : 1;

        $existingMhs = $this->mahasantriModel->where('id_pengguna', $idPengguna)->first();
        $mhsPayload = [
            'id_pengguna' => $idPengguna,
            'nim' => $nimValue,
            'nama_lengkap' => trim((string) $draft['nama_lengkap']),
            'tempat_lahir' => trim((string) $draft['tempat_lahir']),
            'tgl_lahir' => (string) $draft['tgl_lahir'],
            'alamat_domisili' => trim((string) $draft['alamat_domisili']),
            'no_whatsapp' => preg_replace('/[\s\-().]/', '', (string) $draft['no_whatsapp']),
            'fakultas' => trim((string) $draft['fakultas']),
            'program_studi' => trim((string) $draft['program_studi']),
            'jalur_masuk' => $jalurNorm === 'LAMA' ? (trim((string) ($draft['jalur_masuk'] ?? '')) ?: 'Mahasiswa Aktif UINSA') : trim((string) $draft['jalur_masuk']),
            'semester' => $semesterValue,
            'pernah_mukim' => !empty($draft['pernah_mukim']) ? 1 : 0,
        ];

        if ($existingMhs) {
            $this->mahasantriModel->update((int) $existingMhs['id_mahasantri'], $mhsPayload);
            $idMahasantri = (int) $existingMhs['id_mahasantri'];
        } else {
            $idMahasantri = (int) $this->mahasantriModel->insert($mhsPayload);
        }

        do {
            $noReg = 'REG-' . \App\Libraries\Waktu::sekarang()->format('Y') . '-' . str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        } while ($this->pendaftaranModel->where('nomor_registrasi', $noReg)->countAllResults() > 0);
        $biayaTotal = (float) ($periode['biaya_total'] ?? 8000000.00);
        $statusBeasiswaInput = strtolower(trim((string) ($draft['status_beasiswa'] ?? '')));
        $statusBeasiswa = in_array($statusBeasiswaInput, ['beasiswa', 'non beasiswa', 'non_beasiswa'], true)
            ? ($statusBeasiswaInput === 'beasiswa' ? 'BEASISWA' : 'NON_BEASISWA')
            : 'NON_BEASISWA';

        $idPendaftaran = (int) $this->pendaftaranModel->insert([
            'nomor_registrasi' => $noReg,
            'id_mahasantri' => $idMahasantri,
            'id_periode' => $idPeriode,
            'kategori_pendaftar' => $jalurNorm,
            'jenis_asrama' => $jenisAsrama,
            'status_beasiswa' => $statusBeasiswa,
            'setuju_pernyataan' => 1,
            'total_tagihan' => $biayaTotal,
            'status_pendaftaran' => 'TERDAFTAR',
            'waktu_daftar' => $now,
            'batas_pembayaran_pertama' => $batas24Jam,
        ]);

        $alamatOrtu = !empty($draft['sama_dengan_alamat_mahasantri'])
            ? $mhsPayload['alamat_domisili']
            : trim((string) ($draft['alamat_orang_tua'] ?? $mhsPayload['alamat_domisili']));

        $this->ortuModel->insert([
            'id_pendaftaran' => $idPendaftaran,
            'nama_ayah' => trim((string) $draft['nama_ayah']),
            'pekerjaan_ayah' => trim((string) $draft['pekerjaan_ayah']),
            'nama_ibu' => trim((string) $draft['nama_ibu']),
            'pekerjaan_ibu' => trim((string) $draft['pekerjaan_ibu']),
            'alamat_orang_tua' => $alamatOrtu,
            'sama_dengan_alamat_mahasantri' => !empty($draft['sama_dengan_alamat_mahasantri']) ? 1 : 0,
            'no_whatsapp_wali' => preg_replace('/[\s\-().]/', '', (string) $draft['no_whatsapp_wali']),
        ]);

        $this->kemampuanModel->insert([
            'id_pendaftaran' => $idPendaftaran,
            'bahasa_arab' => trim((string) $draft['bahasa_arab']),
            'bahasa_inggris' => trim((string) $draft['bahasa_inggris']),
            'baca_alquran' => trim((string) $draft['baca_alquran']),
            'hafalan_alquran' => trim((string) $draft['hafalan_alquran']),
            'prestasi' => trim((string) ($draft['prestasi'] ?? '')),
        ]);

        foreach (['pasfoto', 'bukti_ukt'] as $keyFile) {
            $f = $uploadedFiles[$keyFile];
            $this->berkasModel->insert([
                'id_pendaftaran' => $idPendaftaran,
                'jenis_berkas' => $f['jenis_berkas'],
                'nama_file' => $f['nama_file'],
                'path_file' => $f['path_file'],
                'format_file' => $f['format_file'],
                'ukuran_kb' => $f['ukuran_kb'],
                'status_validasi' => 'TERVALIDASI',
                'waktu_unggah' => $now,
            ]);
        }

        $this->drafModel->where('id_pengguna', $idPengguna)->where('id_periode', $idPeriode)->delete();

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('pendaftaran/formulir/' . strtolower($jalurNorm) . '?step=6')
                ->with('error', 'Terjadi kesalahan saat menyimpan pendaftaran. Silakan coba kembali.');
        }

        $session->remove([$sessionDraftKey, $sessionFilesKey, $sessionPwdKey]);

        if (!$loggedUserId) {
            $session->regenerate();
            $session->set([
                'isLoggedIn' => true,
                'id_pengguna' => $idPengguna,
                'email' => $email,
                'peran' => 'MAHASANTRI',
                'nama_lengkap' => $mhsPayload['nama_lengkap'],
                'last_activity' => time(),
            ]);
        }

        $this->audit->log(
            'MAHASANTRI',
            'Pendaftaran baru tersimpan',
            'pendaftaran',
            $idPendaftaran,
            "Pendaftaran {$noReg} ({$mhsPayload['nama_lengkap']}, {$jalurNorm} - {$jenisAsrama}) tersimpan dengan status TERDAFTAR.",
            null,
            ['nomor_registrasi' => $noReg, 'status_pendaftaran' => 'TERDAFTAR'],
            $idPengguna
        );

        return redirect()->to('mahasantri/status-pembayaran')
            ->with('success', 'Pendaftaran berhasil dikirim. Pilih skema pembayaran untuk melanjutkan melalui Midtrans.');
    }
}