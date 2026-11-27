<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success" role="alert">
        <strong>Berhasil:</strong> <?= esc((string) session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-error" role="alert">
        <strong>Perhatian:</strong> <?= esc((string) session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>