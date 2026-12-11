import Alpine from 'alpinejs';
import { initPinMap } from './map';

// Live updates: poll a tiny version token; when it changes, re-fetch this page and
// morph the nav + main into place (no full reload, Alpine state and typed input kept).
const meta = document.querySelector('meta[name="live-version"]');
const POLL_MS = 4000;

const typingIn = (form) => form.contains(document.activeElement) || form.dataset.dirty === '1';
document.addEventListener('input', (e) => { const f = e.target.closest('form'); if (f) f.dataset.dirty = '1'; });

async function refresh() {
    const res = await fetch(location.href, { headers: { 'X-Live': '1' }, credentials: 'same-origin' });
    if (!res.ok || res.redirected) return;
    const next = new DOMParser().parseFromString(await res.text(), 'text/html');
    const remaps = [];

    for (const sel of ['nav', 'main']) {
        const from = document.querySelector(sel);
        const to = next.querySelector(sel);
        if (!from || !to) continue;
        Alpine.morph(from, to, {
            updating(el, toEl, childrenOnly, skip) {
                if (el.nodeType !== 1) return;
                if (el.matches('form') && typingIn(el)) return skip();
                if (el.matches('canvas')) return skip();
                if (el.matches('[data-pin-map]')) {
                    // Leaflet owns this node; rebuild it only if its pins changed.
                    const same = ['markers', 'lat', 'lng'].every((k) => el.dataset[k] === toEl.dataset[k]);
                    if (!same) remaps.push([el, toEl.cloneNode(false)]);
                    return skip();
                }
            },
        });
    }
    remaps.forEach(([old, fresh]) => { old.replaceWith(fresh); initPinMap(fresh); });
}

if (meta) {
    let version = meta.content;
    let busy = false;
    setInterval(async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const res = await fetch(meta.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const { v } = await res.json();
            if (v !== version) {
                version = v;
                await refresh();
            }
        } catch {
            // offline or deploy in progress: try again next tick
        } finally {
            busy = false;
        }
    }, POLL_MS);
}
