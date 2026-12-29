import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { tileLayerFor } from './geo-tiles.js';

// Peta tampilan: titik sekolah + lingkaran radius, dan posisi perangkat bila pengguna menekan "Posisi saya".
// Hanya informasi. Keputusan geofence tetap dihitung server saat presensi/serah terima.

function meters(a, b) {
    const rad = (d) => (d * Math.PI) / 180;
    const h = Math.sin(rad(b[0] - a[0]) / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(rad(b[1] - a[1]) / 2) ** 2;
    return Math.round(12742000 * Math.asin(Math.sqrt(h)));
}

function setup(root) {
    const canvas = root.querySelector('[data-geo-canvas]');
    const status = root.querySelector('[data-geo-status]');
    const button = root.querySelector('[data-geo-here]');
    const site = [Number(root.dataset.lat), Number(root.dataset.lng)];
    const radius = Number(root.dataset.radius) || 0;
    let map = null;
    let me = null;

    const say = (text) => {
        status.textContent = text;
        status.hidden = text === '';
    };

    const init = () => {
        map = L.map(canvas, { scrollWheelZoom: false }).setView(site, 17);
        tileLayerFor(root).addTo(map);
        L.marker(site, { title: root.dataset.label, icon: L.divIcon({ className: 'location-pin', iconSize: [20, 20], iconAnchor: [10, 10] }) })
            .bindPopup(root.dataset.label).addTo(map);
        if (radius > 0) {
            L.circle(site, { radius, color: '#2b5fd9', weight: 2, fillOpacity: 0.12 }).addTo(map);
        }
    };

    // Peta bisa berada di elemen tersembunyi saat dimuat: buat saat kanvas terlihat.
    new ResizeObserver(() => {
        if (canvas.offsetWidth === 0) {
            return;
        }
        map === null ? init() : map.invalidateSize();
    }).observe(canvas);

    button?.addEventListener('click', () => {
        if (!('geolocation' in navigator)) {
            say('Perangkat ini tidak mendukung lokasi.');
            return;
        }
        say('Mengambil posisi…');
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const here = [pos.coords.latitude, pos.coords.longitude];
                me?.remove();
                me = L.circleMarker(here, { radius: 8, color: '#fff', weight: 3, fillColor: '#F26B3A', fillOpacity: 1 }).bindPopup('Posisi Anda').addTo(map);
                map.fitBounds(L.latLngBounds([site, here]).pad(0.3), { maxZoom: 18 });
                const d = meters(site, here);
                say(radius > 0 ? `Anda sekitar ${d} m dari titik. ${d <= radius ? 'Di dalam' : 'Di luar'} area (${radius} m).` : `Anda sekitar ${d} m dari titik.`);
            },
            (err) => say(err.code === 1 ? 'Izin lokasi ditolak. Aktifkan izin lokasi di pengaturan peramban.' : 'Posisi tidak tersedia. Coba lagi di tempat terbuka.'),
            { enableHighAccuracy: true, timeout: 15000 },
        );
    });
}

document.querySelectorAll('[data-geo-map]').forEach(setup);
