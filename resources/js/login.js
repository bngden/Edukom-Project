// Halaman masuk: efek ketik "Selamat Datang" (ketik, tahan, hapus, ulang) dan getar saat gagal.
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const typed = document.querySelector('[data-typed]');
if (typed && !reduce) {
    const text = typed.dataset.typed;
    let n = text.length;
    let dir = -1;
    const render = () => { typed.textContent = text.slice(0, n); };
    const tick = () => {
        n += dir;
        render();
        let wait = dir > 0 ? 95 : 55;
        if (n >= text.length) { dir = -1; wait = 2600; }
        else if (n <= 0) { dir = 1; wait = 550; }
        setTimeout(tick, wait);
    };
    setTimeout(tick, 2600);
}

const form = document.querySelector('[data-login-form]');
if (form) {
    if (form.dataset.failed === '1' && !reduce) {
        const card = form.closest('[data-shake]') ?? form;
        card.classList.add('lg-shake');
        form.querySelectorAll('[data-field]').forEach((el) => el.classList.add('lg-flash'));
        const pw = form.querySelector('input[name=password]');
        pw?.focus();
    }
    // Hapus status galat begitu pengguna mulai mengetik ulang.
    form.querySelectorAll('input').forEach((i) => i.addEventListener('input', () => {
        form.querySelector('[data-error]')?.classList.add('hidden');
        form.querySelectorAll('[data-field]').forEach((el) => el.classList.remove('!border-danger'));
    }));
}
