// Visitors-by-location world map (admin). Loaded on demand.
import { geoNaturalEarth1, geoPath } from 'd3-geo';
import { feature } from 'topojson-client';
import world from 'world-atlas/countries-110m.json';

const NS = 'http://www.w3.org/2000/svg';
const W = 960;
const H = 470;

function el(name, attrs = {}, parent = null) {
    const node = document.createElementNS(NS, name);
    for (const [k, v] of Object.entries(attrs)) node.setAttribute(k, v);
    if (parent) parent.appendChild(node);
    return node;
}

/**
 * Draws the map into `container` and returns { zoomIn, zoomOut, reset, destroy }.
 * points: [{ name, city, lat, lon, visitors, color }]
 */
export function drawWorldMap(container, points) {
    const land = feature(world, world.objects.countries);
    land.features = land.features.filter((f) => f.id !== '010'); // no Antarctica

    const projection = geoNaturalEarth1().fitExtent([[6, 6], [W - 6, H - 6]], land);
    const path = geoPath(projection);

    const svg = el('svg', { viewBox: `0 0 ${W} ${H}`, class: 'wm-svg', role: 'img', 'aria-label': 'World map of visitor locations' });
    const defs = el('defs', {}, svg);
    const stage = el('g', {}, svg);
    const countries = el('g', { class: 'wm-countries' }, stage);
    land.features.forEach((f) => el('path', { d: path(f) }, countries));

    const max = Math.max(1, ...points.map((p) => p.visitors));
    const dots = el('g', { class: 'wm-dots' }, stage);
    const located = points.filter((p) => p.lat !== null && p.lon !== null);

    // Smallest dots on top so they stay clickable
    [...located].sort((a, b) => b.visitors - a.visitors).forEach((p, i) => {
        const [x, y] = projection([p.lon, p.lat]);
        const r = 4.5 + Math.sqrt(p.visitors / max) * 6;
        const gid = `wm-glow-${i}`;
        const grad = el('radialGradient', { id: gid }, defs);
        el('stop', { offset: '0%', 'stop-color': p.color, 'stop-opacity': '0.45' }, grad);
        el('stop', { offset: '100%', 'stop-color': p.color, 'stop-opacity': '0' }, grad);

        const g = el('g', { class: 'wm-dot', transform: `translate(${x} ${y})`, tabindex: '0' }, dots);
        el('circle', { r: r * 3.2, fill: `url(#${gid})`, class: 'wm-glow' }, g);
        if (p.visitors === max) el('circle', { r: r, fill: p.color, class: 'wm-pulse' }, g);
        el('circle', { r: r + 1.6, fill: '#fff' }, g);
        el('circle', { r, fill: p.color }, g);
        const t = el('title', {}, g);
        t.textContent = `${p.city ? p.city + ', ' : ''}${p.name}: ${p.visitors.toLocaleString('en')} visitor${p.visitors === 1 ? '' : 's'}`;
    });

    container.replaceChildren(svg);

    // ---- zoom & pan ----
    let k = 1, tx = 0, ty = 0;
    const apply = () => {
        stage.setAttribute('transform', `translate(${tx} ${ty}) scale(${k})`);
        svg.style.setProperty('--wm-k', k);
    };
    const clamp = () => {
        tx = Math.min(0, Math.max(W - W * k, tx));
        ty = Math.min(0, Math.max(H - H * k, ty));
    };
    const zoomTo = (nk, cx = W / 2, cy = H / 2) => {
        nk = Math.min(8, Math.max(1, nk));
        tx = cx - ((cx - tx) / k) * nk;
        ty = cy - ((cy - ty) / k) * nk;
        k = nk;
        clamp();
        apply();
    };

    let drag = null;
    const toSvg = (e) => {
        const r = svg.getBoundingClientRect();
        return [((e.clientX - r.left) / r.width) * W, ((e.clientY - r.top) / r.height) * H];
    };
    svg.addEventListener('pointerdown', (e) => {
        if (k === 1) return;
        drag = { p: toSvg(e), tx, ty };
        svg.setPointerCapture(e.pointerId);
        svg.classList.add('is-dragging');
    });
    svg.addEventListener('pointermove', (e) => {
        if (!drag) return;
        const [x, y] = toSvg(e);
        tx = drag.tx + (x - drag.p[0]);
        ty = drag.ty + (y - drag.p[1]);
        clamp();
        apply();
    });
    const end = () => { drag = null; svg.classList.remove('is-dragging'); };
    svg.addEventListener('pointerup', end);
    svg.addEventListener('pointercancel', end);
    svg.addEventListener('dblclick', (e) => { const [x, y] = toSvg(e); zoomTo(k * 1.8, x, y); });

    apply();

    return {
        zoomIn: () => zoomTo(k * 1.6),
        zoomOut: () => zoomTo(k / 1.6),
        reset: () => { k = 1; tx = 0; ty = 0; apply(); },
        scale: () => k,
    };
}
