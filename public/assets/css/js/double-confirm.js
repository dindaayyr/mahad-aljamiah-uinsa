(function () {
    // 1. Modal Pembatalan Pendaftaran Mahasantri (2 Langkah)
    const btnOpenCancel = document.getElementById('btnOpenCancelModal');
    const modalCancel = document.getElementById('modalBatalkanPendaftaran');
    const step1Box = document.getElementById('cancelStep1');
    const step2Form = document.getElementById('cancelStep2Form');
    const btnToStep2 = document.getElementById('btnToCancelStep2');
    const btnBackStep1 = document.getElementById('btnBackToCancelStep1');
    const waktuPeringatan1Input = document.getElementById('waktuPeringatan1');

    if (btnOpenCancel && modalCancel) {
        btnOpenCancel.addEventListener('click', function () {
            if (step1Box) step1Box.style.display = 'block';
            if (step2Form) step2Form.style.display = 'none';
            modalCancel.style.display = 'flex';
        });
    }

    if (btnToStep2 && step1Box && step2Form) {
        btnToStep2.addEventListener('click', function () {
            if (waktuPeringatan1Input && !waktuPeringatan1Input.value) {
                const now = new Date();
                waktuPeringatan1Input.value = now.toISOString().slice(0, 19).replace('T', ' ');
            }
            step1Box.style.display = 'none';
            step2Form.style.display = 'block';
        });
    }

    if (btnBackStep1 && step1Box && step2Form) {
        btnBackStep1.addEventListener('click', function () {
            step2Form.style.display = 'none';
            step1Box.style.display = 'block';
        });
    }

    if (step2Form) {
        step2Form.addEventListener('submit', function (e) {
            const kw = step2Form.querySelector('input[name="kata_kunci_batalkan"]');
            if (!kw || kw.value.trim().toUpperCase() !== 'BATALKAN') {
                e.preventDefault();
                alert('Ketik kata kunci BATALKAN untuk mengonfirmasi pembatalan pendaftaran.');
            }
        });
    }

    // 2. Modal Ubah Status Menjadi TIDAK MUKIM (Pengurus)
    const modalTidakMukim = document.getElementById('modalTidakMukim');
    document.querySelectorAll('.btn-ubah-tidak-mukim').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modalTidakMukim) return;
            document.getElementById('tm_pendaftaran_id').value = btn.getAttribute('data-id') || '';
            document.getElementById('tmNama').textContent = btn.getAttribute('data-nama') || '';
            document.getElementById('tmNoreg').textContent = btn.getAttribute('data-noreg') || '';
            modalTidakMukim.style.display = 'flex';
        });
    });

    // 3. Tutup Modal generik
    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const selector = btn.getAttribute('data-close-modal');
            const target = selector ? document.querySelector(selector) : null;
            if (target) target.style.display = 'none';
        });
    });
})();