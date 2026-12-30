(() => {
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const calm = matchMedia('(prefers-reduced-motion:reduce)').matches, preview = document.documentElement.dataset.preview;
const toast = t => { $('.flash')?.remove(); const d = document.createElement('div'); d.className = 'flash'; d.setAttribute('role', 'status'); d.textContent = t; document.body.append(d); setTimeout(() => d.remove(), 6500); };
if ($('.flash')) setTimeout(() => $('.flash')?.remove(), 12000);
/* menu */
const nav = $('.nav'), bg = $('.burger');
bg?.addEventListener('click', () => bg.setAttribute('aria-expanded', nav.classList.toggle('open')));
document.addEventListener('click', e => $$('.nav details[open]').forEach(d => d.contains(e.target) || (d.open = false)));
document.addEventListener('keydown', e => { if (e.key === 'Escape') { $$('.nav details[open]').forEach(d => d.open = false); if (chat && !chat.hidden) { chat.hidden = true; } } });
/* static preview: explain instead of sending */
if (preview) document.addEventListener('submit', e => { if (e.target.dataset.go) { e.preventDefault(); location.href = e.target.dataset.go; } else if (e.target.method === 'post') { e.preventDefault(); toast('This is a design preview, so nothing was sent. The form works on the PHP site.'); } });
/* rotating headline word */
const sw = $('.swap');
if (sw && !calm) { const w = JSON.parse(sw.dataset.w); let i = 0; setInterval(() => { if (document.hidden) return; i = (i + 1) % w.length; const s = document.createElement('span'); s.className = 'go'; s.textContent = w[i]; sw.replaceChildren(s); }, 2800); }
/* tool showcase */
const sh = $('.show');
if (sh) { const t = $$('[role=tab]', sh), p = $$('[role=tabpanel]', sh); let i = 0, tm;
  const set = n => { i = (n + t.length) % t.length; t.forEach((x, k) => { x.setAttribute('aria-selected', k === i); x.tabIndex = k === i ? 0 : -1; p[k].hidden = k !== i; }); };
  const run = () => { clearTimeout(tm); if (!calm && !sh.classList.contains('hold')) tm = setTimeout(() => { if (!document.hidden) set(i + 1); run(); }, 6000); };
  t.forEach((x, k) => { x.onclick = () => { sh.classList.add('hold'); set(k); }; x.onkeydown = e => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); sh.classList.add('hold'); set(i + d); t[i].focus(); } }; });
  sh.addEventListener('pointerenter', () => { sh.classList.add('hold'); clearTimeout(tm); }); sh.addEventListener('pointerleave', () => { sh.classList.remove('hold'); run(); });
  sh.addEventListener('focusin', () => sh.classList.add('hold')); set(0); run(); }
/* the floating buttons stay out of the way of the home page hero and the candle chart */
const fab = $('div.fab'), hs = $('.slides') || $('#cc'); if (fab && hs) new IntersectionObserver(e => fab.classList.toggle('wait', e[0].isIntersecting && e[0].intersectionRatio > .15), { threshold: [0, .15, .3] }).observe(hs);
/* plan filter */
$$('[data-filter]').forEach(b => b.onclick = () => { $$('[data-filter]').forEach(x => x.setAttribute('aria-pressed', x === b)); $$('[data-grp]').forEach(c => c.hidden = b.dataset.filter !== 'all-plans' && c.dataset.grp !== b.dataset.filter); });
/* plan finder */
const qz = $('#finder');
qz?.addEventListener('input', () => { const v = n => qz.elements[n].value, cap = +v('cap'), seg = v('seg'), risk = v('risk'), out = $('#found');
  let s = seg === 'cash' || risk === 'low' ? 'cash' : cap >= 500000 && seg === 'all' ? 'hni' : cap >= 120000 && seg === 'all' ? 'premium' : { index: 'index-option', sensex: 'sensex', stock: 'stock-option', all: 'cash' }[seg];
  const P = JSON.parse(qz.dataset.plans); const p = P[s]; if (!p) return;
  out.replaceChildren(); const h = document.createElement('h3'), t = document.createElement('p'), a = document.createElement('a');
  if (cap < 30000) { h.textContent = 'Start with the free tools'; t.textContent = 'Every plan suggests at least ₹30,000 of trading capital. Learn with the free tools and updates first.'; a.href = qz.dataset.tools; a.textContent = 'Open free tools'; }
  else { h.textContent = p.name; t.textContent = p.segment + '. Suggested capital ' + p.cap + '.' + (risk === 'low' && seg !== 'cash' ? ' F&O can lose money quickly, so cash research suits a low risk choice better.' : ''); a.href = p.url; a.textContent = 'See this plan'; }
  a.className = 'btn'; out.append(h, t, a); });
/* chat */
const chat = $('.chat'), openChat = () => { chat.hidden = !chat.hidden; if (!chat.hidden) $('button', chat).focus(); };
$$('[data-chat]').forEach(b => b.onclick = openChat);
if (chat) { $('header button', chat).onclick = () => { chat.hidden = true; };
  $$('.q', chat).forEach(b => b.onclick = () => { const a = $('.a', chat); a.textContent = b.dataset.a; });
  $('form', chat).addEventListener('submit', async e => { e.preventDefault(); if (preview) return; const f = e.target, a = $('.a', chat); a.textContent = 'Sending…';
    try { const r = await fetch(f.action, { method: 'POST', body: new FormData(f) }); const j = await r.json(); a.textContent = j.message; if (j.ok) f.reset(); } catch { a.textContent = 'Could not send. Check your connection and try again.'; } a.scrollIntoView({ block: 'nearest' }); }); }
$$('[data-print]').forEach(b => b.onclick = () => print());
$$('[data-story]').forEach(b => b.onclick = () => { const s = $('.story'); s.scrollBy({ left: +b.dataset.story * s.clientWidth, behavior: calm ? 'auto' : 'smooth' }); });
$$('[data-confirm]').forEach(b => b.onclick = e => { if (!b.dataset.sure) { e.preventDefault(); b.dataset.sure = 1; b.textContent = 'Click again to delete'; } });

/* sections ease in as they arrive. Nothing is hidden beforehand, so content shows even without this script */
if (!calm && 'IntersectionObserver' in window) { const io = new IntersectionObserver(es => es.forEach((e, i) => { if (!e.isIntersecting) return; io.unobserve(e.target); if (e.boundingClientRect.top < innerHeight * .5) return; const n = [...e.target.parentElement.children].indexOf(e.target); e.target.animate([{ opacity: 0, translate: '0 34px' }, { opacity: 1, translate: '0 0' }], { duration: 650, delay: Math.min(n, 5) * 70, fill: 'backwards', easing: 'cubic-bezier(.2,.8,.2,1)' }); }));
  $$('.band .head,.g3>.card,.board,.band .panel,.why>div:not(.rv),.stat,.tl li,.faq details,.band .screen,.trust .in>div').forEach(x => { if (!x.closest('.slides,.stk')) io.observe(x); }); }
/* candles in the page header icon draw themselves */
if (!calm) $$('.phg>svg *').forEach((p, i) => { p.setAttribute('pathLength', 1); p.classList.add('draw'); p.style.animationDelay = i * 140 + 'ms'; });

/* hero: candles orbiting a gravity well, drawn on a 2D canvas */
const cv = $('.hero canvas');
if (cv) { const c = cv.getContext('2d'); let W, H, mx = 0, my = 0, tx = 0, ty = 0, vis = true, raf;
  const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim(), ac = css('--lilac'), ik = css('--ink'), vi = css('--violet'), hx = (h, a) => h + Math.round(Math.max(0, Math.min(1, a)) * 255).toString(16).padStart(2, '0'); const N = 34, R = 8.6, well = r => -4.3 / (1 + r * r * .42);
  const cand = Array.from({ length: 46 }, (_, i) => { const r = 2 + (i / 46) * 6.2, s = Math.sin(i * 12.9898) * 43758.5453, u = s - Math.floor(s); return { r, a: i * .83, h: .45 + u * 1.25, w: .13, up: u > .42, v: .34 / r }; });
  const size = () => { const d = Math.min(devicePixelRatio || 1, 2); W = cv.clientWidth; H = cv.clientHeight; cv.width = W * d; cv.height = H * d; c.setTransform(d, 0, 0, d, 0, 0); };
  const draw = t => { t /= 1000; mx += (tx - mx) * .05; my += (ty - my) * .05; c.clearRect(0, 0, W, H);
    const small = W < 860, cx = small ? W * .6 : W * .56, cy = small ? H * .62 : H * .5, S = small ? W * .95 : Math.min(W * .62, 860), yaw = t * .07 + mx * .35, pit = .56 + my * .14, sy = Math.sin(yaw), cyw = Math.cos(yaw), sp = Math.sin(pit), cp = Math.cos(pit);
    const P = (x, y, z) => { const X = x * cyw - z * sy, Z = x * sy + z * cyw, Y = y * cp - Z * sp, D = y * sp + Z * cp + 15; return [cx + X / D * S, cy - (Y + .6) / D * S, D]; };
    c.lineWidth = 1;
    for (let pass = 0; pass < 2; pass++) for (let i = 0; i <= N; i++) { let prev = null; const q = (i / N * 2 - 1) * R;
      for (let j = 0; j <= N; j++) { const o = (j / N * 2 - 1) * R, x = pass ? o : q, z = pass ? q : o, r = Math.hypot(x, z); if (r > R) { prev = null; continue; }
        const p = P(x, well(r) + Math.sin(r * 1.7 - t * 1.3) * .06, z); if (prev) { const f = Math.max(0, 1 - r / R), a = (.1 + f * .55) * Math.min(1, 1.5 - (p[2] - 8) / 15); c.strokeStyle = hx(ac, a); c.beginPath(); c.moveTo(prev[0], prev[1]); c.lineTo(p[0], p[1]); c.stroke(); } prev = p; } }
    const items = cand.map(k => { const a = k.a + t * k.v, x = Math.cos(a) * k.r, z = Math.sin(a) * k.r; return { k, x, z, y: well(k.r) + .55 + Math.sin(t + k.a) * .1, d: P(x, 0, z)[2] }; }); items.push({ ball: 1, d: P(0, -2.4, 0)[2] }); items.sort((a, b) => b.d - a.d);
    for (const o of items) { if (o.ball) { const p = P(0, -2.75, 0), r = 1.02 / p[2] * S, g = c.createRadialGradient(p[0] - r * .35, p[1] - r * .4, r * .05, p[0], p[1], r); g.addColorStop(0, '#fff'); g.addColorStop(.35, ac); g.addColorStop(1, vi); const h = c.createRadialGradient(p[0], p[1], r * .8, p[0], p[1], r * 3.2); h.addColorStop(0, hx(ac, .42)); h.addColorStop(1, hx(ac, 0)); c.fillStyle = h; c.beginPath(); c.arc(p[0], p[1], r * 3.2, 0, 7); c.fill(); c.fillStyle = g; c.beginPath(); c.arc(p[0], p[1], r, 0, 7); c.fill(); continue; }
      const { k, x, y, z } = o, w = k.w, col = k.up ? ['#8ff0c8', '#4fc795', '#2f8f69'] : ['#ffb3a6', '#f0806d', '#b04c3c'], v = (a, b, d) => P(x + a * w, y + b, z + d * w); c.globalAlpha = Math.min(1, 1.75 - (o.d - 8) / 13);
      const w1 = P(x, y - .28, z), w2 = P(x, y + k.h + .28, z); c.strokeStyle = col[0]; c.lineWidth = 1.4; c.beginPath(); c.moveTo(w1[0], w1[1]); c.lineTo(w2[0], w2[1]); c.stroke();
      const F = [[[-1, 0, -1], [1, 0, -1], [1, 1, -1], [-1, 1, -1]], [[-1, 0, 1], [1, 0, 1], [1, 1, 1], [-1, 1, 1]], [[-1, 0, -1], [-1, 0, 1], [-1, 1, 1], [-1, 1, -1]], [[1, 0, -1], [1, 0, 1], [1, 1, 1], [1, 1, -1]], [[-1, 1, -1], [1, 1, -1], [1, 1, 1], [-1, 1, 1]]].map((f, i) => { const q = f.map(n => v(n[0], n[1] * k.h, n[2])); return { q, i, d: q.reduce((s, n) => s + n[2], 0) }; }).sort((a, b) => b.d - a.d);
      for (const f of F.slice(2)) { c.fillStyle = f.i === 4 ? col[0] : f.i > 1 ? col[2] : col[1]; c.beginPath(); f.q.forEach((n, i) => i ? c.lineTo(n[0], n[1]) : c.moveTo(n[0], n[1])); c.fill(); } c.globalAlpha = 1; }
    /* keeps the headline readable */
    if (!small) { const g = c.createLinearGradient(0, 0, W * .62, 0); g.addColorStop(0, hx(ik, .95)); g.addColorStop(.6, hx(ik, .66)); g.addColorStop(1, hx(ik, 0)); c.fillStyle = g; } else c.fillStyle = hx(ik, .65); c.fillRect(0, 0, W, H); };
  const loop = t => { if (vis && !document.hidden) draw(t); raf = requestAnimationFrame(loop); };
  new ResizeObserver(() => { size(); draw(9000); }).observe(cv); new IntersectionObserver(e => vis = e[0].isIntersecting).observe(cv);
  $('.hero').addEventListener('pointermove', e => { tx = e.clientX / innerWidth - .5; ty = e.clientY / innerHeight - .5; });
  size(); draw(9000); if (!calm) raf = requestAnimationFrame(loop); }
})();
