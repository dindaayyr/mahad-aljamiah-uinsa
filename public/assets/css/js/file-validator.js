(function () {
    const fileInputs = Array.from(document.querySelectorAll('input[type="file"][data-max-kb]'));
    const alertBox = document.getElementById('fileValidationAlert');

    function showFileError(msg) {
        if (alertBox) {
            alertBox.textContent = msg;
            alertBox.style.display = 'block';
        } else {
            alert(msg);
        }
    }

    function clearFileError() {
        if (alertBox) {
            alertBox.textContent = '';
            alertBox.style.display = 'none';
        }
    }

    fileInputs.forEach((input) => {
        input.addEventListener('change', function () {
            clearFileError();
            if (!input.files || input.files.length === 0) return;

            const file = input.files[0];
            const maxKb = parseInt(input.getAttribute('data-max-kb') || '1024', 10);
            const allowedExts = (input.getAttribute('data-allowed-ext') || '')
                .split(',')
                .map((s) => s.trim().toLowerCase())
                .filter(Boolean);

            const parts = file.name.split('.');
            const ext = parts.length > 1 ? parts.pop().toLowerCase() : '';
            const sizeKb = Math.ceil(file.size / 1024);

            if (allowedExts.length > 0 && !allowedExts.includes(ext)) {
                input.value = '';
                showFileError('Format berkas tidak sesuai (' + file.name + '). Diizinkan: ' + allowedExts.join(', ').toUpperCase() + '.');
                return;
            }

            if (sizeKb > maxKb) {
                input.value = '';
                showFileError('Ukuran berkas "' + file.name + '" (' + sizeKb + ' KB) melebihi batas maksimal ' + maxKb + ' KB (1 MB).');
            }
        });
    });
})();