import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Pemilih titik lokasi dan radius area sekolah (AC-AD-01.4). Isian lintang/bujur/radius tetap
// menjadi sumber data yang dikirim; peta hanya cara lain untuk mengisinya.

const FALLBACK_CENTER = [-7.7956, 110.3695];
const FALLBACK_ZOOM = 11;
const POINT_ZOOM = 17;

function parse(input) {
    const value = Number.parseFloat(String(input.value).replace(',', '.'));
    return Number.isFinite(value) ? value : null;
}

// Tile Geoapify bila key tersedia (atribusi Geoapify dan OpenStreetMap wajib tampil); tanpa key
// kembali ke tile OpenStreetMap agar peta tetap berfungsi.
function tileLayerFor(root) {
    const key = root.dataset.geoapifyKey;
    const style = root.dataset.tileStyle || 'osm-bright';
    const osm = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

    if (!key) {
        return L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: osm });
    }

    return L.tileLayer(`https://maps.geoapify.com/v1/tile/${style}/{z}/{x}/{y}{r}.png?apiKey=${encodeURIComponent(key)}`, {
        maxZoom: 19,
        attribution: `Powered by <a href="https://www.geoapify.com/">Geoapify</a> | ${osm} contributors`,
    });
}

// Pencarian alamat (lewat proxy backend, key tidak keluar ke browser) dan tombol lokasi perangkat.
// Debounce 450 ms dan minimal 3 karakter untuk menghemat kuota harian.
function setupSearch(root, apply) {
    const input = root.querySelector('[data-location-search]');
    const list = root.querySelector('[data-location-results]');
    const status = root.querySelector('[data-location-status]');
    const here = root.querySelector('[data-location-here]');

    if (!input || !list) {
        return;
    }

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
            say('Mencari…');
            try {
                const response = await fetch(`${root.dataset.searchUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                const body = await response.json().catch(() => ({}));
                if (mine !== seq) {
                    return;
                }
                if (!response.ok) {
                    close();
                    say(body.message ?? 'Pencarian alamat gagal. Isi lintang dan bujur secara manual.');
                    return;
                }
                const results = body.results ?? [];
                list.replaceChildren(...results.map((item) => {
                    const li = document.createElement('li');
                    li.setAttribute('role', 'option');
                    li.tabIndex = 0;
                    li.textContent = item.label;
                    li.className = 'cursor-pointer px-3 py-2 hover:bg-quiet focus:bg-quiet focus:outline-none';
                    const pick = () => {
                        apply(item);
                        input.value = item.label;
                        close();
                        say('');
                    };
                    li.addEventListener('click', pick);
                    li.addEventListener('keydown', (e) => (e.key === 'Enter' || e.key === ' ') && (e.preventDefault(), pick()));
                    return li;
                }));
                list.hidden = results.length === 0;
                input.setAttribute('aria-expanded', String(results.length > 0));
                say(results.length === 0 ? 'Alamat tidak ditemukan. Klik peta atau isi lintang dan bujur.' : '');
            } catch {
                close();
                say('Pencarian alamat gagal. Isi lintang dan bujur secara manual.');
            }
        }, 450);
    });

    document.addEventListener('click', (e) => root.contains(e.target) || close());

    here?.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
            say('Perangkat ini tidak mendukung lokasi.');
            return;
        }
        say('Mengambil lokasi perangkat…');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                apply({ lat: pos.coords.latitude, lng: pos.coords.longitude });
                say('');
            },
            (err) => say(err.code === 1
                ? 'Izin lokasi ditolak. Aktifkan izin lokasi (butuh HTTPS) atau klik peta.'
                : 'Lokasi perangkat tidak tersedia. Klik peta atau isi manual.'),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    });
}

function setup(root) {
    const lat = root.querySelector('[data-location-lat]');
    const lng = root.querySelector('[data-location-lng]');
    const radius = root.querySelector('[data-location-radius]');
    const canvas = root.querySelector('[data-location-map]');
    let map = null;
    let marker = null;
    let circle = null;

    const point = () => {
        const a = parse(lat);
        const b = parse(lng);
        return a === null || b === null ? null : [a, b];
    };

    const radiusMeters = () => {
        const r = Number.parseInt(radius.value, 10);
        return Number.isFinite(r) && r > 0 ? r : Number.parseInt(radius.dataset.default ?? '0', 10) || 0;
    };

    const draw = (pan = false) => {
        const p = point();

        if (p === null) {
            marker?.remove();
            circle?.remove();
            marker = circle = null;
            return;
        }

        if (marker === null) {
            marker = L.marker(p, {
                draggable: true,
                keyboard: true,
                title: 'Titik lokasi sekolah',
                icon: L.divIcon({ className: 'location-pin', iconSize: [20, 20], iconAnchor: [10, 10] }),
            }).addTo(map);
            marker.on('dragend', () => write(marker.getLatLng()));
            circle = L.circle(p, { radius: radiusMeters(), color: '#2b5fd9', weight: 2, fillOpacity: 0.12 }).addTo(map);
        } else {
            marker.setLatLng(p);
            circle.setLatLng(p);
        }

        circle.setRadius(radiusMeters());

        if (pan) {
            map.setView(p, Math.max(map.getZoom(), POINT_ZOOM));
        }
    };

    const write = (latlng) => {
        lat.value = latlng.lat.toFixed(7);
        lng.value = latlng.lng.toFixed(7);
        draw();
    };

    const init = () => {
        const p = point();
        map = L.map(canvas, { scrollWheelZoom: false }).setView(p ?? FALLBACK_CENTER, p ? POINT_ZOOM : FALLBACK_ZOOM);
        tileLayerFor(root).addTo(map);
        map.on('click', (e) => write(e.latlng));
        draw();
    };

    // Peta di dalam <dialog> berukuran nol saat halaman dimuat: buat peta saat kanvas mulai terlihat,
    // dan hitung ulang ukurannya setiap kali dialog dibuka lagi.
    new ResizeObserver(() => {
        if (canvas.offsetWidth === 0) {
            return;
        }

        if (map === null) {
            init();
        } else {
            map.invalidateSize();
        }
    }).observe(canvas);

    setupSearch(root, (point) => {
        lat.value = point.lat.toFixed(7);
        lng.value = point.lng.toFixed(7);
        if (map) {
            draw(true);
        }
    });

    [lat, lng].forEach((input) => input.addEventListener('change', () => map && draw(true)));
    radius.addEventListener('input', () => map && draw());
}

document.querySelectorAll('[data-location-picker]').forEach(setup);
