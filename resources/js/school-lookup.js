// Saran sekolah saat mengetik nama (lewat proxy server; key API tidak keluar ke browser).
// Debounce 450 ms dan minimal 3 karakter untuk menghemat kuota. Isian selalu bisa diketik manual.

function setup(root) {
    const input = root.querySelector('[data-school-name]');
    const list = root.querySelector('[data-school-results]');
    const status = root.querySelector('[data-school-status]');
    if (!input || !list) {
        return;
    }
    const fields = {
        npsn: root.querySelector('[data-school-npsn]'),
        regency: root.querySelector('[data-school-regency]'),
        address: root.querySelector('[data-school-address]'),
    };
    let timer = null;
    let seq = 0;

    const say = (text) => {
        status.textContent = text;
        status.hidden = text === '';
    };
    const close = () => {
        list.hidden = true;
        list.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
    };
    const set = (el, value) => {
        if (el && value) {
            el.value = value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };
    const text = (tag, className, value) => {
        const el = document.createElement(tag);
        el.className = className;
        el.textContent = value;
        return el;
    };

    async function pick(item) {
        close();
        input.value = item.name;
        set(fields.npsn, item.npsn);
        set(fields.address, item.address);
        say('Mengambil detail sekolah…');
        try {
            const response = await fetch(`${root.dataset.detailUrl}/${encodeURIComponent(item.npsn)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            const body = await response.json().catch(() => ({}));
            if (response.ok && body.result) {
                set(fields.regency, body.result.regency);
                set(fields.address, body.result.address);
                say('Data terisi dari API Indonesia. Periksa dan ubah bila perlu.');
            } else {
                say('NPSN dan alamat terisi. Kabupaten/kota isi manual.');
            }
        } catch {
            say('NPSN dan alamat terisi. Kabupaten/kota isi manual.');
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        const q = input.value.trim();
        say('');
        if (q.length < 3) {
            close();
            return;
        }
        timer = setTimeout(async () => {
            const mine = ++seq;
            say('Mencari sekolah…');
            try {
                const response = await fetch(`${root.dataset.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const body = await response.json().catch(() => ({}));
                if (mine !== seq) {
                    return;
                }
                if (!response.ok) {
                    close();
                    say(body.message ?? 'Pencarian sekolah gagal. Isi data secara manual.');
                    return;
                }
                const results = body.results ?? [];
                list.replaceChildren(...results.map((item) => {
                    const li = document.createElement('li');
                    li.setAttribute('role', 'option');
                    li.tabIndex = 0;
                    li.className = 'cursor-pointer px-3 py-2 hover:bg-quiet focus:bg-quiet focus:outline-none';
                    li.append(
                        text('div', 'font-medium text-ink', item.name),
                        text('div', 'text-[12px] text-muted', [`NPSN ${item.npsn}`, item.jenis, item.status].filter(Boolean).join(' · ')),
                    );
                    li.addEventListener('click', () => pick(item));
                    li.addEventListener('keydown', (e) => (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), pick(item)));
                    return li;
                }));
                list.hidden = results.length === 0;
                input.setAttribute('aria-expanded', String(results.length > 0));
                say(results.length === 0 ? 'Sekolah tidak ditemukan. Isi data secara manual.' : '');
            } catch {
                close();
                say('Pencarian sekolah gagal. Isi data secara manual.');
            }
        }, 450);
    });

    input.addEventListener('keydown', (e) => e.key === 'Escape' && close());
    document.addEventListener('click', (e) => !root.contains(e.target) && close());
}

document.querySelectorAll('[data-school-lookup]').forEach(setup);
