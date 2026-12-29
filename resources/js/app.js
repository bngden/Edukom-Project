// Tombol kirim berubah menjadi "Menyimpan…" agar tidak terkirim dua kali. Simpan label aslinya supaya
// bisa dipulihkan saat halaman dibuka lagi lewat tombol Back (bfcache), karena tanpa itu tombol tetap terkunci.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }
    // Tombol pengirim bisa berada di luar <form> (atribut form="..."), jadi utamakan event.submitter.
    const button = event.submitter?.matches('[data-pending-label]') ? event.submitter : event.target.querySelector('[data-pending-label]');
    if (!button) {
        return;
    }
    if (button.disabled) {
        event.preventDefault();
        return;
    }
    button.dataset.idleLabel ??= button.innerHTML;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.textContent = button.dataset.pendingLabel;
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }
    document.querySelectorAll('[data-pending-label][aria-busy="true"]').forEach((button) => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        if (button.dataset.idleLabel !== undefined) {
            button.innerHTML = button.dataset.idleLabel;
        }
    });
});

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (toggle) {
        const input = document.getElementById(toggle.dataset.passwordToggle);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(show));
        toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        toggle.querySelector('[data-icon-show]').hidden = show;
        toggle.querySelector('[data-icon-hide]').hidden = !show;
        return;
    }

    const navToggle = event.target.closest('[data-nav-toggle]');
    if (navToggle) {
        const nav = document.getElementById(navToggle.getAttribute('aria-controls'));
        const open = navToggle.getAttribute('aria-expanded') !== 'true';
        navToggle.setAttribute('aria-expanded', String(open));
        nav.hidden = !open;
    }
});

// Panel melayang (notifikasi, menu akun): tombol [data-popover] dengan aria-controls. Tutup saat klik di luar atau Esc.
const closePopovers = (except = null) => {
    document.querySelectorAll('[data-popover][aria-expanded="true"]').forEach((button) => {
        if (button === except) {
            return;
        }
        button.setAttribute('aria-expanded', 'false');
        document.getElementById(button.getAttribute('aria-controls')).hidden = true;
    });
};

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-popover]');
    if (button) {
        const panel = document.getElementById(button.getAttribute('aria-controls'));
        const open = button.getAttribute('aria-expanded') !== 'true';
        closePopovers(button);
        button.setAttribute('aria-expanded', String(open));
        panel.hidden = !open;
        return;
    }
    if (!event.target.closest('[data-popover-panel]')) {
        closePopovers();
    }
});

// Drawer sidebar di layar kecil.
const setDrawer = (open) => {
    document.documentElement.toggleAttribute('data-drawer-open', open);
    document.querySelectorAll('[data-drawer-toggle]').forEach((b) => b.setAttribute('aria-expanded', String(open)));
};

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-drawer-toggle]')) {
        setDrawer(!document.documentElement.hasAttribute('data-drawer-open'));
    } else if (event.target.closest('[data-drawer-close]')) {
        setDrawer(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closePopovers();
        setDrawer(false);
    }
});

// Pastikan menu aktif terlihat di sidebar yang bisa digulir (layar pendek).
document.querySelector('#owner-sidebar [aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
document.querySelector('#admin-sidebar [aria-current="page"]')?.scrollIntoView({ block: 'nearest' });

// Dialog bawaan: tombol [data-dialog-open="id"], tutup lewat [data-dialog-close]; [data-open-on-load] dibuka saat ada galat.
// Tombol pembuka juga diberi atribut bawaan browser `commandfor` + `command="show-modal"` (lihat x-dialog-button),
// jadi di browser yang mendukung dialog tetap terbuka walaupun JS ini gagal dimuat. openDialog aman dipanggil dua kali.
const openDialog = (id) => {
    const dialog = document.getElementById(id);
    if (!(dialog instanceof HTMLDialogElement)) {
        console.warn(`[edukom] dialog #${id} tidak ditemukan di halaman ini`);
        return false;
    }
    if (!dialog.open) {
        dialog.showModal();
    }
    dialog.querySelector('[autofocus], input:not([type=hidden]), select, textarea')?.focus();
    return true;
};

document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        event.preventDefault();
        openDialog(opener.dataset.dialogOpen);
        return;
    }
    if (event.target.closest('[data-dialog-close]')) {
        event.target.closest('dialog')?.close();
        return;
    }
    // Tautan "Buat Baru" ke halaman yang sedang dibuka (hanya #id berubah): browser tidak memuat ulang
    // halaman, jadi dialognya dibuka langsung di sini. Juga berlaku bila #id-nya sama dengan sebelumnya.
    const link = event.target.closest('a[href*="#"]');
    if (link && link.origin === window.location.origin && link.pathname === window.location.pathname && link.hash.length > 1) {
        if (openDialog(link.hash.slice(1))) {
            event.preventDefault();
            closePopovers();
            setDrawer(false);
        }
    }
});
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => {
    if (!dialog.open) {
        dialog.showModal();
    }
});

// Tautan "Buat Baru" dari halaman lain mengarah ke halaman + #id-dialog, jadi dialognya dibuka setelah halaman siap.
const openHashDialog = () => {
    if (window.location.hash.length > 1 && document.getElementById(window.location.hash.slice(1)) instanceof HTMLDialogElement) {
        openDialog(window.location.hash.slice(1));
    }
};
openHashDialog();
window.addEventListener('hashchange', openHashDialog);

// Editor tingkatan jarak: baris "sampai X km" + baris terakhir "di atas X km" (tanpa batas atas).
const km = (value) => value.replace(/\.0$/, '').replace('.', ',');
const rupiah = (value) => 'Rp' + Number(value).toLocaleString('id-ID');

const refreshTierEditor = (editor) => {
    const rows = [...editor.querySelectorAll('[data-tier-row]')];
    let previous = null;
    let error = '';
    const parts = [];

    rows.forEach((row, index) => {
        const last = index === rows.length - 1;
        const max = row.querySelector('[data-tier-max]');
        const amount = row.querySelector('[data-tier-amount]');
        max.name = `tiers[${index}][max_km]`;
        amount.name = `tiers[${index}][amount]`;

        const raw = last ? '' : max.value.trim().replace(',', '.');
        const maxInvalid = !last && (!/^\d+(\.\d)?$/.test(raw) || Number(raw) <= 0 || (previous !== null && Number(raw) <= Number(previous)));
        const amountInvalid = !/^\d+$/.test(amount.value.trim());

        if (!last) {
            max.toggleAttribute('aria-invalid', maxInvalid && raw !== '');
        }
        amount.toggleAttribute('aria-invalid', amountInvalid && amount.value !== '');

        if (!error && maxInvalid) {
            error = raw === ''
                ? `Isi batas jarak tingkatan ke-${index + 1}.`
                : `Batas tingkatan ke-${index + 1} harus lebih besar dari ${previous === null ? '0' : km(previous)} km, maksimal 1 angka di belakang koma.`;
        }
        if (!error && amountInvalid) {
            error = `Isi nominal tingkatan ke-${index + 1} (angka bulat, Rp0 atau lebih).`;
        }

        if (last) {
            row.querySelector('[data-tier-label]').textContent = previous === null ? 'Semua jarak' : `di atas ${km(previous)} km`;
        }
        const remove = row.querySelector('[data-tier-remove]');
        remove.classList.toggle('invisible', last);
        remove.disabled = last;

        const range = last
            ? (previous === null ? 'Semua jarak' : `> ${km(previous)} km`)
            : (previous === null ? `≤ ${km(raw)} km` : `> ${km(previous)}–${km(raw)} km`);
        parts.push(`${range}: ${amountInvalid ? 'Rp…' : rupiah(amount.value)}`);

        if (!last) {
            previous = raw;
        }
    });

    editor.querySelector('[data-tier-preview]').textContent = parts.join(' · ');
    const message = editor.querySelector('[data-tier-error]');
    message.textContent = error;
    message.hidden = error === '';
    editor.querySelector('[data-tier-submit]').disabled = error !== '';
};

document.querySelectorAll('[data-tier-editor]').forEach((editor) => {
    editor.addEventListener('input', () => refreshTierEditor(editor));
    editor.addEventListener('click', (event) => {
        if (event.target.closest('[data-tier-add]')) {
            const rows = editor.querySelectorAll('[data-tier-row]');
            const row = editor.querySelector('[data-tier-template]').content.firstElementChild.cloneNode(true);
            rows[rows.length - 1].before(row);
            refreshTierEditor(editor);
            row.querySelector('[data-tier-max]').focus();
        }
        const remove = event.target.closest('[data-tier-remove]');
        if (remove) {
            remove.closest('[data-tier-row]').remove();
            refreshTierEditor(editor);
        }
    });
    refreshTierEditor(editor);
});

// Klik tanggal pada kalender Tanggal Tidak Efektif membuka dialog Tambah dengan tanggal terisi.
document.querySelectorAll('[data-cal-pick]').forEach((cell) => {
    cell.addEventListener('click', () => {
        const dialog = document.getElementById('tambah-tidak-efektif');
        if (!dialog) {
            return;
        }
        dialog.querySelectorAll('input[name="starts_on"], input[name="ends_on"]').forEach((input) => {
            input.value = cell.dataset.calPick;
        });
        dialog.showModal();
    });
});

// Saran sekolah dari API Indonesia lewat proxy server (form Admin); ringan, tanpa Leaflet.
if (document.querySelector('[data-school-lookup]')) {
    import('./school-lookup.js').catch((error) => console.error('[edukom] pencarian sekolah gagal dimuat', error));
}

// Peta pemilih lokasi sekolah dimuat hanya di halaman yang memakainya (Leaflet cukup besar).
if (document.querySelector('[data-location-picker]')) {
    import('./location-picker.js').catch((error) => console.error('[edukom] peta lokasi gagal dimuat', error));
}

// Peta tampilan titik sekolah (presensi Tentor, serah terima Kurir): dimuat hanya bila ada di halaman.
if (document.querySelector('[data-geo-map]')) {
    import('./geo-map.js').catch((error) => console.error('[edukom] peta gagal dimuat', error));
}

// Tanggal kerja sama terisi otomatis dari tahun ajaran yang dipilih dan tetap dapat diubah (AC-AD-01.5).
document.querySelectorAll('[data-academic-year-dates]').forEach((form) => {
    const select = form.querySelector('[data-academic-year]');
    const start = form.querySelector('[name="start_date"]');
    const end = form.querySelector('[name="end_date"]');
    select?.addEventListener('change', () => {
        const option = select.selectedOptions[0];
        if (option?.dataset.start) {
            start.value = option.dataset.start;
            end.value = option.dataset.end;
        }
    });
});

// Bilah progres di paling atas halaman saat berpindah halaman atau mengirim formulir (layout Tentor).
(() => {
    const bar = () => document.getElementById('topbar');
    const start = () => bar()?.classList.add('is-running');
    const stop = () => bar()?.classList.remove('is-running');

    document.addEventListener('click', (event) => {
        const a = event.target.closest?.('a[href]');
        if (!a || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        if (a.target === '_blank' || a.hasAttribute('download') || a.origin !== location.origin || a.getAttribute('href').startsWith('#')) {
            return;
        }
        start();
    });

    document.addEventListener('submit', (event) => {
        if (!event.defaultPrevented) {
            start();
        }
    });

    window.addEventListener('pageshow', stop);
})();

// Pembantu untuk tombol yang memproses lewat fetch: tampilkan spinner dan teks proses, kembalikan fungsi pemulih.
window.edukomBusy = (button, text) => {
    if (!button) {
        return () => {};
    }
    const idle = button.innerHTML;
    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.textContent = text;
    return () => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.innerHTML = idle;
    };
};

// Tab teks Admin (<x-admin.tabs>): memilih panel [data-tab-panel] dari #fragment, tanpa rute baru.
// Tanpa JS semua panel tetap tampil berurutan.
document.querySelectorAll('[data-tabs]').forEach((tabs) => {
    const links = [...tabs.querySelectorAll('[data-tab]')];
    const panels = [...document.querySelectorAll('[data-tab-panel]')];
    const show = (id) => {
        if (!links.some((link) => link.dataset.tab === id)) {
            id = tabs.dataset.default;
        }
        links.forEach((link) => link.setAttribute('aria-selected', String(link.dataset.tab === id)));
        panels.forEach((panel) => { panel.hidden = panel.dataset.tabPanel !== id; });
    };
    links.forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault();
        history.replaceState(null, '', `#${link.dataset.tab}`);
        show(link.dataset.tab);
    }));
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));
    show(location.hash.slice(1));
});
