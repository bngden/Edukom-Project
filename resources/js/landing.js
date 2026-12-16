// Interaksi halaman profil perusahaan: ketik "Yogyakarta", hitung mundur tahun, muncul saat digulir, menu ponsel.
const root = document.querySelector('[data-landing]');

if (root) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

    // Header mendapat bayangan setelah digulir.
    const header = root.querySelector('[data-header]');
    const onScroll = () => header?.setAttribute('data-scrolled', String(window.scrollY > 8));
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    // Menu ponsel.
    const btn = root.querySelector('[data-menu-btn]');
    const menu = root.querySelector('[data-menu]');
    if (btn && menu) {
        const setOpen = (open) => {
            menu.hidden = !open;
            btn.setAttribute('aria-expanded', String(open));
            btn.querySelector('[data-icon-open]')?.classList.toggle('hidden', open);
            btn.querySelector('[data-icon-close]')?.classList.toggle('hidden', !open);
        };
        btn.addEventListener('click', () => setOpen(menu.hidden));
        menu.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => setOpen(false)));
    }

    // Muncul saat digulir.
    const reveals = root.querySelectorAll('[data-reveal]');
    if (reduced || !('IntersectionObserver' in window)) {
        reveals.forEach((el) => el.classList.add('is-in'));
    } else {
        const io = new IntersectionObserver(
            (entries) => entries.forEach((e) => {
                if (e.isIntersecting) {
                    e.target.classList.add('is-in');
                    io.unobserve(e.target);
                }
            }),
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' },
        );
        reveals.forEach((el) => io.observe(el));
    }

    // Efek ketik: tulis, tahan, hapus, tulis lagi, terus berulang.
    const tw = root.querySelector('[data-typewriter]');
    if (tw && !reduced) {
        const word = tw.dataset.typewriter || tw.textContent.trim();
        let alive = true;
        document.addEventListener('visibilitychange', () => { alive = !document.hidden; });
        (async () => {
            tw.textContent = '';
            for (;;) {
                for (let i = 1; i <= word.length; i++) {
                    tw.textContent = word.slice(0, i);
                    await sleep(95 + Math.random() * 60);
                }
                await sleep(2200);
                for (let i = word.length - 1; i >= 0; i--) {
                    tw.textContent = word.slice(0, i);
                    await sleep(55);
                }
                await sleep(650);
                while (!alive) await sleep(300);
            }
        })();
    }

    // Angka statistik. Tahun berdiri berjalan mundur dari tahun ini sampai 2009; angka lain naik dari 0.
    const ease = (t) => 1 - Math.pow(1 - t, 3);
    const run = (el) => {
        const to = Number(el.dataset.countTo);
        const from = el.dataset.countFrom === 'now' ? new Date().getFullYear() : Number(el.dataset.countFrom || 0);
        const dur = Number(el.dataset.countDuration || 1600);
        if (el._raf) cancelAnimationFrame(el._raf);
        const t0 = performance.now();
        const tick = (now) => {
            const p = Math.min((now - t0) / dur, 1);
            el.textContent = String(Math.round(from + (to - from) * ease(p)));
            if (p < 1) el._raf = requestAnimationFrame(tick);
        };
        el._raf = requestAnimationFrame(tick);
    };
    const counters = root.querySelectorAll('[data-count-to]');
    if (!reduced && 'IntersectionObserver' in window) {
        const co = new IntersectionObserver(
            (entries) => entries.forEach((e) => {
                const el = e.target;
                if (e.isIntersecting) {
                    run(el);
                } else {
                    if (el._raf) cancelAnimationFrame(el._raf);
                    el.textContent = el.dataset.countTo; // siap diputar ulang saat terlihat lagi
                }
            }),
            { threshold: 0.6 },
        );
        counters.forEach((el) => co.observe(el));
    }

    // Saring sekolah di ponsel: Kulon Progo / Sleman (di layar lebar semua tampil).
    const chips = [...root.querySelectorAll('[data-filter]')];
    const cards = [...root.querySelectorAll('[data-kab]')];
    chips.forEach((chip) => chip.addEventListener('click', () => {
        chips.forEach((c) => {
            const on = c === chip;
            c.classList.toggle('is-active', on);
            c.setAttribute('aria-pressed', String(on));
        });
        cards.forEach((card) => {
            const hide = card.dataset.kab !== chip.dataset.filter;
            card.classList.toggle('max-lg:hidden', hide);
            if (!hide) card.classList.add('is-in');
        });
    }));
    cards.forEach((card) => card.classList.toggle('max-lg:hidden', card.dataset.kab !== 'kulon'));
}
