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

    // Slider foto dokumentasi: otomatis ganti, bisa dipilih lewat titik, berhenti saat disorot kursor.
    const slider = root.querySelector('[data-slider]');
    if (slider) {
        const slides = [...slider.querySelectorAll('.lp-slide')];
        const dots = [...slider.querySelectorAll('[data-slide-dot]')];
        let cur = 0;
        let timer = null;
        const show = (n) => {
            cur = (n + slides.length) % slides.length;
            slides.forEach((s, i) => s.classList.toggle('is-active', i === cur));
            dots.forEach((d, i) => d.classList.toggle('is-active', i === cur));
        };
        const stop = () => { clearInterval(timer); timer = null; };
        const start = () => { if (!reduced && !timer && slides.length > 1) timer = setInterval(() => show(cur + 1), 4500); };
        dots.forEach((d, i) => d.addEventListener('click', () => { show(i); stop(); start(); }));
        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);
        start();
    }
}
