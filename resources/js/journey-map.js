import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const STREET = {
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Base/MapServer/tile/{z}/{y}/{x}',
    attribution: 'Tiles &copy; Esri &mdash; Esri, DeLorme, NAVTEQ',
    maxZoom: 16,
};

const LABELS = {
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Dark_Gray_Reference/MapServer/tile/{z}/{y}/{x}',
    maxZoom: 16,
};

const SATELLITE = {
    url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
    attribution: 'Tiles &copy; Esri',
    maxZoom: 17,
};

const pin = (label) =>
    L.divIcon({
        className: '',
        html: `<span class="pp-pin">${label}</span>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15],
    });

const parse = (el, attr) => {
    try {
        return JSON.parse(el.getAttribute(attr) || '[]');
    } catch {
        return [];
    }
};

const hasCoords = (stop) => Number.isFinite(stop.lat) && Number.isFinite(stop.lng);

function initRouteMap(el) {
    if (el.dataset.mapBound === '1') return;
    el.dataset.mapBound = '1';

    const stops = parse(el, 'data-stops').filter(hasCoords);
    if (!stops.length) return;

    const root = el.closest('[data-route-map-root]') || document;
    const map = L.map(el, { zoomControl: false, scrollWheelZoom: false, attributionControl: true });

    let base = L.tileLayer(STREET.url, STREET).addTo(map);
    let labels = L.tileLayer(LABELS.url, LABELS).addTo(map);

    const latlngs = stops.map((s) => [s.lat, s.lng]);
    L.polyline(latlngs, { color: '#d9ccb4', weight: 2, dashArray: '6 8', opacity: 0.9 }).addTo(map);

    const seen = new Set();
    stops.forEach((stop, i) => {
        const key = `${stop.lat},${stop.lng}`;
        if (seen.has(key)) return; // return leg to the same place: keep one marker
        seen.add(key);
        L.marker([stop.lat, stop.lng], { icon: pin(i + 1), title: stop.name })
            .bindTooltip(stop.name, { direction: 'top', offset: [0, -14] })
            .addTo(map);
    });

    if (latlngs.length === 1) {
        map.setView(latlngs[0], 8);
    } else {
        map.fitBounds(latlngs, { padding: [60, 60], maxZoom: 9 });
    }

    root.querySelectorAll('[data-map-layer]').forEach((button) => {
        button.addEventListener('click', () => {
            const satellite = button.dataset.mapLayer === 'satellite';
            map.removeLayer(base);
            if (labels) {
                map.removeLayer(labels);
                labels = null;
            }
            base = L.tileLayer((satellite ? SATELLITE : STREET).url, satellite ? SATELLITE : STREET).addTo(map);
            base.bringToBack();
            if (!satellite) {
                labels = L.tileLayer(LABELS.url, LABELS).addTo(map);
            }
            root.querySelectorAll('[data-map-layer]').forEach((b) => b.classList.toggle('is-active', b === button));
        });
    });

    root.querySelectorAll('[data-map-zoom]').forEach((button) => {
        button.addEventListener('click', () => {
            if (button.dataset.mapZoom === 'in') map.zoomIn();
            else map.zoomOut();
        });
    });

    setTimeout(() => map.invalidateSize(), 200);
}

function initJourneysMap(el, attempt = 0) {
    if (el.dataset.mapBound === '1') return;

    const journeys = parse(el, 'data-journeys');
    if (!journeys.length) return;

    // Leaflet needs a laid-out container; wait until the toggle has revealed it.
    if (el.clientHeight === 0 || el.clientWidth === 0) {
        if (attempt < 20) setTimeout(() => initJourneysMap(el, attempt + 1), 60);
        return;
    }

    el.dataset.mapBound = '1';

    const map = L.map(el, { scrollWheelZoom: false });
    L.tileLayer(STREET.url, STREET).addTo(map);
    L.tileLayer(LABELS.url, LABELS).addTo(map);

    const bounds = [];
    const places = new Map();
    journeys.forEach((journey) => {
        const stops = (journey.stops || []).filter(hasCoords);
        const latlngs = stops.map((s) => [s.lat, s.lng]);
        if (latlngs.length > 1) {
            L.polyline(latlngs, { color: '#d9ccb4', weight: 2, dashArray: '6 8', opacity: 0.45 }).addTo(map);
        }
        stops.forEach((stop) => {
            bounds.push([stop.lat, stop.lng]);
            const key = `${stop.lat},${stop.lng}`;
            if (!places.has(key)) places.set(key, { stop, journeys: new Map() });
            places.get(key).journeys.set(journey.url, journey.name);
        });
    });

    const escape = (value) => String(value).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    places.forEach(({ stop, journeys: through }) => {
        const links = [...through.entries()]
            .map(([url, name]) => `<li><a href="${escape(url)}">${escape(name)}</a></li>`)
            .join('');
        L.marker([stop.lat, stop.lng], { icon: pin(through.size) })
            .bindPopup(`<strong>${escape(stop.name)}</strong><ul style="margin:.4rem 0 0;padding-left:1rem">${links}</ul>`)
            .addTo(map);
    });

    el._ppMap = map;
    el._ppBounds = bounds;
    map.invalidateSize();
    if (bounds.length) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 9 });
    } else {
        map.setView([0.5, 33], 5);
    }
}

export function initMaps() {
    document.querySelectorAll('[data-route-map]').forEach(initRouteMap);
    document.querySelectorAll('[data-journeys-map]').forEach((el) => {
        // Hidden containers (List/Map toggle) are initialised when first shown.
        if (el.offsetParent !== null) initJourneysMap(el);
    });
}

window.addEventListener('pp-map-show', () => {
    document.querySelectorAll('[data-journeys-map]').forEach((el) => {
        initJourneysMap(el);
        setTimeout(() => {
            if (!el._ppMap) return;
            el._ppMap.invalidateSize();
            if (el._ppBounds?.length) el._ppMap.fitBounds(el._ppBounds, { padding: [40, 40], maxZoom: 9 });
        }, 120);
    });
});
