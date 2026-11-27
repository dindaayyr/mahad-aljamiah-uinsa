(function () {
    const layout = document.querySelector('.wizard-layout');
    if (!layout) return;

    const form = document.getElementById('pendaftaranForm');
    const panels = Array.from(layout.querySelectorAll('[data-step-panel]'));
    const navItems = Array.from(layout.querySelectorAll('#stepperNav li'));
    const btnPrev = document.getElementById('btnPrevStep');
    const btnNext = document.getElementById('btnNextStep');
    const btnSubmit = document.getElementById('btnSubmitForm');
    const btnSaveDraft = document.getElementById('btnSaveDraft');
    const stepInput = document.getElementById('langkahTerakhirInput');
    const progressBar = document.getElementById('wizardProgressBar');
    const progressText = document.getElementById('wizardProgressText');
    const draftStatus = document.getElementById('draftSaveStatus');
    const summaryBox = document.getElementById('ringkasanDataBox');

    const totalSteps = panels.length;
    let currentStep = parseInt(layout.getAttribute('data-initial-step') || '1', 10);
    if (isNaN(currentStep) || currentStep < 1 || currentStep > totalSteps) {
        currentStep = 1;
    }

    function updateSummary() {
        if (!summaryBox || !form) return;
        const val = (id) => {
            const el = form.querySelector('#' + id);
            return el ? (el.value || '-') : '-';
        };
        summaryBox.innerHTML =
            '<div><strong>Email:</strong> ' + escapeHtml(val('email')) + '</div>' +
            '<div><strong>Nama Lengkap:</strong> ' + escapeHtml(val('nama_lengkap')) + '</div>' +
            '<div><strong>Asrama / Semester:</strong> ' + escapeHtml(val('jenis_asrama')) + ' / Semester ' + escapeHtml(val('semester')) + '</div>' +
            '<div><strong>Fakultas / Prodi:</strong> ' + escapeHtml(val('fakultas')) + ' / ' + escapeHtml(val('program_studi')) + '</div>' +
            '<div><strong>Orang Tua / Wali:</strong> ' + escapeHtml(val('nama_ayah')) + ' & ' + escapeHtml(val('nama_ibu')) + ' (WA: ' + escapeHtml(val('no_whatsapp_wali')) + ')</div>' +
            '<div><strong>Baca / Hafalan Al-Qur\'an:</strong> ' + escapeHtml(val('baca_alquran')) + ' / ' + escapeHtml(val('hafalan_alquran')) + '</div>' +
            '<div><strong>Status Beasiswa:</strong> ' + escapeHtml(val('status_beasiswa')) + '</div>';
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&')
            .replace(/</g, '<')
            .replace(/>/g, '>')
            .replace(/"/g, '"');
    }

    function showStep(step) {
        currentStep = Math.max(1, Math.min(totalSteps, step));
        panels.forEach((p) => {
            const pStep = parseInt(p.getAttribute('data-step-panel'), 10);
            p.style.display = pStep === currentStep ? 'block' : 'none';
        });

        navItems.forEach((item) => {
            const itemStep = parseInt(item.getAttribute('data-step'), 10);
            item.classList.toggle('active', itemStep === currentStep);
        });

        if (stepInput) stepInput.value = String(currentStep);
        if (btnPrev) btnPrev.style.display = currentStep > 1 ? 'inline-flex' : 'none';
        if (btnNext) btnNext.style.display = currentStep < totalSteps ? 'inline-flex' : 'none';
        if (btnSubmit) btnSubmit.style.display = currentStep === totalSteps ? 'inline-flex' : 'none';

        const pct = Math.round((currentStep / totalSteps) * 100);
        if (progressBar) progressBar.style.width = pct + '%';
        if (progressText) progressText.textContent = 'Langkah ' + currentStep + ' dari ' + totalSteps + ' (' + pct + '%)';

        if (currentStep === totalSteps) {
            updateSummary();
        }
    }

    function validateCurrentStep() {
        const activePanel = panels.find((p) => parseInt(p.getAttribute('data-step-panel'), 10) === currentStep);
        if (!activePanel) return true;

        const requiredFields = Array.from(activePanel.querySelectorAll('input[required], select[required], textarea[required]'));
        for (const field of requiredFields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        if (currentStep === 1) {
            const pass = form.querySelector('#password');
            const passConf = form.querySelector('#password_confirm');
            if (pass && passConf && pass.value !== '' && pass.value !== passConf.value) {
                passConf.setCustomValidity('Konfirmasi kata sandi tidak sama.');
                passConf.reportValidity();
                return false;
            }
            if (passConf) passConf.setCustomValidity('');
        }

        return true;
    }

    function saveDraft(silent) {
        const draftUrl = layout.getAttribute('data-draft-url');
        if (!draftUrl || !form) return;

        const fd = new FormData(form);
        fd.set('langkah_terakhir', String(currentStep));

        fetch(draftUrl, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((res) => res.json())
            .then((data) => {
                if (draftStatus && data && data.message) {
                    draftStatus.textContent = data.message;
                }
            })
            .catch(() => {
                if (!silent && draftStatus) {
                    draftStatus.textContent = 'Draf lokal siap dikirim saat submit.';
                }
            });
    }

    if (btnNext) {
        btnNext.addEventListener('click', function () {
            if (!validateCurrentStep()) return;
            saveDraft(true);
            showStep(currentStep + 1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (btnPrev) {
        btnPrev.addEventListener('click', function () {
            showStep(currentStep - 1);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    if (btnSaveDraft) {
        btnSaveDraft.addEventListener('click', function () {
            saveDraft(false);
        });
    }

    navItems.forEach((item) => {
        item.addEventListener('click', function () {
            const targetStep = parseInt(item.getAttribute('data-step'), 10);
            if (targetStep <= currentStep || validateCurrentStep()) {
                showStep(targetStep);
            }
        });
    });

    const chkSamaAlamat = document.getElementById('sama_dengan_alamat_mahasantri');
    const inpDomisili = document.getElementById('alamat_domisili');
    const inpAlamatOrtu = document.getElementById('alamat_orang_tua');
    if (chkSamaAlamat && inpDomisili && inpAlamatOrtu) {
        const syncAlamat = () => {
            if (chkSamaAlamat.checked) {
                inpAlamatOrtu.value = inpDomisili.value;
            }
        };
        chkSamaAlamat.addEventListener('change', syncAlamat);
        inpDomisili.addEventListener('input', syncAlamat);
    }

    showStep(currentStep);
})();