import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const textTooltip = (text) => {
    const span = document.createElement('span');
    span.textContent = text;
    return span;
};

const pinIcon = (color, label = '') => L.divIcon({
    className: '',
    iconSize: [28, 28],
    iconAnchor: [14, 28],
    html: `<div style="width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);background:${color};border:3px solid #fff;box-shadow:0 2px 6px rgba(15,23,42,.35);display:grid;place-items:center"><span style="transform:rotate(45deg);color:#fff;font:700 11px 'Plus Jakarta Sans',sans-serif">${label}</span></div>`,
});

export function initPinMap(el) {
    const campus = JSON.parse(el.dataset.campus);
    const editable = el.dataset.editable === '1';
    const latInput = el.dataset.latInput ? document.getElementById(el.dataset.latInput) : null;
    const lngInput = el.dataset.lngInput ? document.getElementById(el.dataset.lngInput) : null;
    const start = latInput?.value && lngInput?.value
        ? [parseFloat(latInput.value), parseFloat(lngInput.value)]
        : (el.dataset.lat ? [parseFloat(el.dataset.lat), parseFloat(el.dataset.lng)] : null);

    const map = L.map(el, { scrollWheelZoom: false, zoomControl: true }).setView(start ?? [campus.lat, campus.lng], start ? 14 : 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    L.marker([campus.lat, campus.lng], { icon: pinIcon('#0f172a', 'C'), title: campus.name })
        .addTo(map).bindTooltip(textTooltip(campus.name), { direction: 'top', offset: [0, -26] });

    const bounds = [[campus.lat, campus.lng]];
    let pin = null;
    let circle = null;
    const radiusKm = parseFloat(el.dataset.circleKm || '0');

    const setPin = (latlng, fire = true) => {
        if (pin) pin.setLatLng(latlng); else pin = L.marker(latlng, { icon: pinIcon('#047857', ''), draggable: editable }).addTo(map);
        if (radiusKm) {
            if (circle) circle.setLatLng(latlng);
            else circle = L.circle(latlng, { radius: radiusKm * 1000, color: '#047857', weight: 1.5, fillColor: '#10b981', fillOpacity: 0.08 }).addTo(map);
        }
        if (latInput) latInput.value = latlng.lat.toFixed(7);
        if (lngInput) lngInput.value = latlng.lng.toFixed(7);
        if (fire) window.dispatchEvent(new CustomEvent('pin-changed', { detail: { lat: latlng.lat, lng: latlng.lng } }));
        if (editable) pin.off('dragend').on('dragend', () => setPin(pin.getLatLng()));
    };

    if (start) {
        setPin(L.latLng(start[0], start[1]), false);
        bounds.push(start);
    }
    if (editable) map.on('click', (e) => setPin(e.latlng));

    JSON.parse(el.dataset.markers || '[]').forEach((m) => {
        const marker = L.marker([m.lat, m.lng], { icon: pinIcon('#0284c7', m.badge ?? '') }).addTo(map);
        if (m.label) marker.bindTooltip(textTooltip(m.label), { direction: 'top', offset: [0, -26] });
        if (m.url) marker.on('click', () => { window.location.href = m.url; });
        bounds.push([m.lat, m.lng]);
    });

    if (bounds.length > 1 && el.dataset.fit !== '0') map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14, animate: false });
    if (circle && el.dataset.fit !== '0') map.fitBounds(circle.getBounds().extend([campus.lat, campus.lng]), { padding: [30, 30], animate: false });

    el.closest('[data-pin-map-root]')?.querySelector('[data-locate]')?.addEventListener('click', () => {
        navigator.geolocation?.getCurrentPosition((p) => {
            const ll = L.latLng(p.coords.latitude, p.coords.longitude);
            setPin(ll);
            map.setView(ll, 14);
        });
    });
}

document.querySelectorAll('[data-pin-map]').forEach(initPinMap);
