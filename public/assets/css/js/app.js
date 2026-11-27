document.addEventListener('DOMContentLoaded', function () {
    const navToggle = document.querySelector('.public-nav-toggle');
    const publicNav = navToggle ? document.getElementById(navToggle.getAttribute('aria-controls')) : null;

    if (navToggle && publicNav) {
        navToggle.addEventListener('click', function () {
            const isOpen = navToggle.getAttribute('aria-expanded') === 'true';
            navToggle.setAttribute('aria-expanded', String(!isOpen));
            publicNav.classList.toggle('is-open', !isOpen);
        });

        publicNav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navToggle.setAttribute('aria-expanded', 'false');
                publicNav.classList.remove('is-open');
            });
        });
    }

    // Toggle lihat / sembunyikan kata sandi
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetSelector = btn.getAttribute('data-toggle-password');
            const input = targetSelector ? document.querySelector(targetSelector) : null;
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    // Salin teks (misalnya nomor Virtual Account)
    document.querySelectorAll('[data-copy-text]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const text = btn.getAttribute('data-copy-text') || '';
            if (!text) return;

            const originalHtml = btn.innerHTML;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    btn.innerHTML = 'Tersalin';
                    setTimeout(function () {
                        btn.innerHTML = originalHtml;
                    }, 1800);
                });
            } else {
                const temp = document.createElement('textarea');
                temp.value = text;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                btn.innerHTML = 'Tersalin';
                setTimeout(function () {
                    btn.innerHTML = originalHtml;
                }, 1800);
            }
        });
    });
});