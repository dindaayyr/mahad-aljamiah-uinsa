(function () {
    // Toggle Sidebar Mobile
    const btnSidebar = document.getElementById('btnToggleSidebar');
    const sidebar = document.getElementById('adminSidebar');
    if (btnSidebar && sidebar) {
        btnSidebar.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    // Salin Nomor VA ke Clipboard
    document.querySelectorAll('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const targetSel = btn.getAttribute('data-copy-target');
            const el = targetSel ? document.querySelector(targetSel) : null;
            if (!el) return;
            const text = (el.textContent || '').trim();
            if (!text) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    const orig = btn.textContent;
                    btn.textContent = 'Tersalin!';
                    setTimeout(() => { btn.textContent = orig; }, 1500);
                });
            }
        });
    });

    // Modal Tambah / Edit / Hapus Gedung
    const modalGedung = document.getElementById('modalGedung');
    const btnOpenTambahGedung = document.getElementById('btnOpenTambahGedung');
    if (btnOpenTambahGedung && modalGedung) {
        btnOpenTambahGedung.addEventListener('click', function () {
            document.getElementById('modalGedungTitle').textContent = 'Tambah Gedung Asrama';
            document.getElementById('gedung_id').value = '0';
            document.getElementById('kode_gedung').value = '';
            document.getElementById('nama_gedung').value = '';
            document.getElementById('jenis_asrama').value = 'PUTRA';
            document.getElementById('jumlah_lantai').value = '4';
            document.getElementById('kapasitas_total').value = '100';
            modalGedung.style.display = 'flex';
        });
    }

    document.querySelectorAll('.btn-edit-gedung').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modalGedung) return;
            document.getElementById('modalGedungTitle').textContent = 'Ubah Data Gedung';
            document.getElementById('gedung_id').value = btn.getAttribute('data-id') || '0';
            document.getElementById('kode_gedung').value = btn.getAttribute('data-kode') || '';
            document.getElementById('nama_gedung').value = btn.getAttribute('data-nama') || '';
            document.getElementById('jenis_asrama').value = btn.getAttribute('data-asrama') || 'PUTRA';
            document.getElementById('jumlah_lantai').value = btn.getAttribute('data-lantai') || '4';
            document.getElementById('kapasitas_total').value = btn.getAttribute('data-kapasitas') || '100';
            modalGedung.style.display = 'flex';
        });
    });

    const modalHapusGedung = document.getElementById('modalHapusGedung');
    document.querySelectorAll('.btn-delete-gedung').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modalHapusGedung) return;
            document.getElementById('hapus_gedung_id').value = btn.getAttribute('data-id') || '';
            document.getElementById('hapusGedungNama').textContent = btn.getAttribute('data-nama') || '';
            document.getElementById('hapus_gedung_keyword').value = '';
            modalHapusGedung.style.display = 'flex';
        });
    });

    // Modal Tambah / Edit / Hapus Kamar
    const modalKamar = document.getElementById('modalKamar');
    const btnOpenTambahKamar = document.getElementById('btnOpenTambahKamar');
    const selectGedungKamar = document.getElementById('kamar_gedung_id');
    const inputLantaiKamar = document.getElementById('kamar_lantai');
    const hintLantaiKamar = document.getElementById('kamar_lantai_hint');

    function syncMaxLantaiKamar() {
        if (!selectGedungKamar || !inputLantaiKamar) return;
        const opt = selectGedungKamar.options[selectGedungKamar.selectedIndex];
        const maxLantai = opt ? opt.getAttribute('data-max-lantai') : null;
        if (maxLantai) {
            inputLantaiKamar.max = maxLantai;
            if (hintLantaiKamar) {
                hintLantaiKamar.textContent = `Maks. Lantai ${maxLantai} (sesuai jumlah lantai gedung)`;
            }
        }
    }

    if (selectGedungKamar) {
        selectGedungKamar.addEventListener('change', syncMaxLantaiKamar);
    }

    if (btnOpenTambahKamar && modalKamar) {
        btnOpenTambahKamar.addEventListener('click', function () {
            document.getElementById('modalKamarTitle').textContent = 'Tambah Kamar Asrama';
            document.getElementById('kamar_id').value = '0';
            document.getElementById('nomor_kamar').value = '';
            document.getElementById('kamar_lantai').value = '1';
            document.getElementById('kamar_kapasitas').value = '4';
            syncMaxLantaiKamar();
            modalKamar.style.display = 'flex';
        });
    }

    document.querySelectorAll('.btn-edit-kamar').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modalKamar) return;
            document.getElementById('modalKamarTitle').textContent = 'Ubah Data Kamar';
            document.getElementById('kamar_id').value = btn.getAttribute('data-id') || '0';
            document.getElementById('kamar_gedung_id').value = btn.getAttribute('data-gedung') || '';
            document.getElementById('nomor_kamar').value = btn.getAttribute('data-nomor') || '';
            document.getElementById('kamar_lantai').value = btn.getAttribute('data-lantai') || '1';
            document.getElementById('kamar_kapasitas').value = btn.getAttribute('data-kapasitas') || '4';
            syncMaxLantaiKamar();
            modalKamar.style.display = 'flex';
        });
    });

    const modalHapusKamar = document.getElementById('modalHapusKamar');
    document.querySelectorAll('.btn-delete-kamar').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modalHapusKamar) return;
            document.getElementById('hapus_kamar_id').value = btn.getAttribute('data-id') || '';
            document.getElementById('hapusKamarNomor').textContent = btn.getAttribute('data-nomor') || '';
            document.getElementById('hapus_kamar_keyword').value = '';
            modalHapusKamar.style.display = 'flex';
        });
    });

    // Switch Mode Kartu / Tabel di Halaman Kamar
    const modeInput = document.getElementById('kamarViewModeInput');
    document.querySelectorAll('[data-kamar-mode]').forEach((btn) => {
        btn.addEventListener('click', function () {
            if (!modeInput || !modeInput.form) return;
            modeInput.value = btn.getAttribute('data-kamar-mode') || 'kartu';
            modeInput.form.submit();
        });
    });
})();