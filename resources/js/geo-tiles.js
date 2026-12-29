import L from 'leaflet';

// Tile Geoapify bila key tersedia (atribusi Geoapify dan OpenStreetMap wajib tampil); tanpa key
// kembali ke tile OpenStreetMap agar peta tetap berfungsi.
export function tileLayerFor(root) {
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
