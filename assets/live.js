/* Live prices on every page that shows them. Elements: [data-q=SYMBOL] with [data-f=p|c|d|hl|v|day|yr|sp] inside. */
(() => {
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], src = $('#lv'); if (!src) return;
const calm = matchMedia('(prefers-reduced-motion:reduce)').matches; let M = JSON.parse(src.textContent), fails = 0, tm;
const nf = (n, d = 2) => Number(n).toLocaleString('en-IN', { maximumFractionDigits: d, minimumFractionDigits: d }), pc = c => (c >= 0 ? '+' : '−') + Math.abs(c).toFixed(2) + '%', df = v => (v >= 0 ? '+' : '−') + nf(Math.abs(v));
const vol = v => v >= 1e7 ? (v / 1e7).toFixed(2) + ' Cr' : v >= 1e5 ? (v / 1e5).toFixed(2) + ' L' : v ? nf(v, 0) : 'n/a', css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
const F = { p: q => nf(q.p), c: q => pc(q.c), d: q => df(q.p - q.pv), hl: q => nf(q.h) + ' / ' + nf(q.l), v: q => vol(q.v), o: q => nf(q.o), pv: q => nf(q.pv) };
/* roll a number from its old value to the new one */
const roll = (el, a, b, f) => { cancelAnimationFrame(el._r); if (calm || a === b || document.hidden) { el.textContent = f(b); return; } const t0 = performance.now(), go = t => { const k = Math.min(1, (t - t0) / 600), e = 1 - (1 - k) ** 3; el.textContent = f(a + (b - a) * e); if (k < 1) el._r = requestAnimationFrame(go); }; el._r = requestAnimationFrame(go); };
const flash = (el, up) => { if (!calm) el.animate([{ backgroundColor: (up ? css('--up') : css('--down')) + '55' }, { backgroundColor: 'transparent' }], { duration: 1200, easing: 'ease-out' }); };
const spark = (svg, q) => { const v = q.i; if (!v || v.length < 2) return; const lo = Math.min(...v), hi = Math.max(...v), n = Math.max(75, v.length - 1); $('polyline', svg)?.setAttribute('points', v.map((y, i) => (i / n * 300).toFixed(1) + ',' + (70 - (y - lo) / (hi - lo || 1) * 62).toFixed(1)).join(' ')); };

const paint = old => { $$('[data-q]').forEach(b => { const q = M.q[b.dataset.q], o = old?.q[b.dataset.q]; if (!q) return; const moved = o && o.p !== q.p;
    $$('[data-f]', b).forEach(el => { const f = el.dataset.f;
      if (f === 'sp') { spark(el, q); el.style.color = `var(--${q.c >= 0 ? 'up' : 'down'})`; return; }
      if (f === 'day' || f === 'yr') { const [l, h] = f === 'day' ? [q.l, q.h] : [q.yl, q.yh]; if (h > l) el.style.setProperty('--at', Math.max(0, Math.min(100, (q.p - l) / (h - l) * 100)) + '%'); return; }
      if (f === 'p' && moved) { roll(el, o.p, q.p, nf); flash(el, q.p > o.p); } else if (F[f]) { const t = F[f](q); if (el.textContent !== t) el.textContent = t; }
      if (f === 'c' || f === 'd') { el.classList.toggle('up', q.c >= 0); el.classList.toggle('down', q.c < 0); } }); });
  $$('[data-lbl]').forEach(l => l.textContent = fails > 1 ? 'Not updating' + (M.asof ? ', last price ' + M.asof : '') : M.label); $$('[data-state]').forEach(l => l.dataset.state = fails > 1 ? 'closed' : M.state);
  $$('[data-short]').forEach(l => l.textContent = { live: 'Live', delayed: 'Delayed', closed: 'Closed', sample: 'Sample data' }[fails > 1 ? 'delayed' : M.state]);
  board(); movers(); overview(); };

/* index board: intraday line, previous close and a reading under the pointer */
const bd = $('.board'); let cur = bd?.dataset.sel, hov = -1, first = true;
const board = redraw => { if (!bd) return; const q = M.q[cur], svg = $('.bch svg', bd); if (!q) return; const W = svg.clientWidth, H = svg.clientHeight, v = q.i; if (!W || v.length < 2) return;
  const lo = Math.min(q.pv, ...v), hi = Math.max(q.pv, ...v), pad = (hi - lo) * .08 || 1, n = Math.max(75, v.length - 1), X = i => i / n * (W - 8) + 2, Y = y => 14 + (hi + pad - y) / (hi - lo + 2 * pad) * (H - 42), col = css(q.c >= 0 ? '--up-d' : '--down-d'), L = v.map((y, i) => X(i).toFixed(1) + ' ' + Y(y).toFixed(1)).join('L'), e = v.length - 1, py = Y(q.pv), k = Math.min(hov, e), anim = first && !calm;
  svg.innerHTML = `<defs><linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop stop-color="${col}" stop-opacity=".38"/><stop offset="1" stop-color="${col}" stop-opacity="0"/></linearGradient></defs><path d="M${L}L${X(e)} ${H - 24}L${X(0)} ${H - 24}Z" fill="url(#bg)" ${anim ? 'class="fadein"' : ''}/><path d="M0 ${py}H${W}" stroke="#ffffff66" stroke-dasharray="3 5"/><text x="${W - 4}" y="${py > H / 2 ? py + 15 : py - 7}" text-anchor="end">Previous close ${nf(q.pv)}</text><path d="M${L}" fill="none" stroke="${col}" stroke-width="2.4" stroke-linejoin="round" ${anim ? 'class="draw" pathLength="1"' : ''}/><circle cx="${X(e)}" cy="${Y(v[e])}" r="4" fill="${col}"/>${M.state === 'live' ? `<circle class="ping" cx="${X(e)}" cy="${Y(v[e])}" r="4" fill="${col}"/>` : ''}<text x="2" y="${H - 5}">9:15 AM</text><text x="${W / 2}" y="${H - 5}" text-anchor="middle">12:20 PM</text><text x="${W - 4}" y="${H - 5}" text-anchor="end">3:30 PM</text>${k >= 0 ? `<path d="M${X(k)} 0V${H - 24}" stroke="#ffffff88"/><circle cx="${X(k)}" cy="${Y(v[k])}" r="5" fill="#fff"/>` : ''}`;
  first = false; const t = 555 + Math.min(k, 75) * 5, r = $('.brd', bd); r.textContent = k >= 0 ? `${(t / 60 | 0) % 12 || 12}:${String(t % 60).padStart(2, '0')} ${t < 720 ? 'AM' : 'PM'}: ${nf(v[k])}` : `Day range ${nf(q.l)} to ${nf(q.h)}`; };
if (bd) { const svg = $('.bch svg', bd), sel = b => { cur = b.dataset.q; first = true; hov = -1; $$('.bix button', bd).forEach(x => x.setAttribute('aria-pressed', x === b)); const m = $('.bnow', bd); m.dataset.q = cur; $('h3', m).textContent = M.q[cur].n; paint(); };
  $$('.bix button', bd).forEach(b => b.onclick = () => sel(b)); svg.onpointermove = e => { const r = svg.getBoundingClientRect(), n = Math.max(75, M.q[cur].i.length - 1); hov = Math.max(0, Math.min(M.q[cur].i.length - 1, Math.round((e.clientX - r.left - 2) / (r.width - 8) * n))); board(); }; svg.onpointerleave = () => { hov = -1; board(); }; new ResizeObserver(() => board()).observe(svg.parentElement); }

/* gainers and losers keep their order as prices change */
const stocks = () => Object.entries(M.q).filter(x => !x[1].n);
const movers = () => $$('[data-mv]').forEach(b => { const up = b.dataset.mv === 'up', l = stocks().sort((a, z) => up ? z[1].c - a[1].c : a[1].c - z[1].c); let any = 0; $$('[data-q]', b).forEach((r, i) => { const [s, q] = l[i] || []; if (!s) return; r.hidden = up ? q.c <= 0 : q.c >= 0; any += !r.hidden; const changed = r.dataset.q !== s; r.dataset.q = s; const a = $('a', r); if (a) { a.textContent = s; a.href = a.href.replace(/s=[^&]*$/, 's=' + encodeURIComponent(s)); } $('[data-f=p]', r).textContent = F.p(q); const c = $('[data-f=c]', r); c.textContent = F.c(q); c.className = q.c >= 0 ? 'up' : 'down'; if (changed && !calm) r.animate([{ opacity: 0, transform: 'translateX(16px)' }, { opacity: 1, transform: 'none' }], { duration: 400, delay: i * 40, fill: 'backwards', easing: 'ease-out' }); }); $('.none', b).hidden = any > 0; });

/* overview page: breadth, sectors and the full table */
const tb = $('#all tbody');
const overview = () => { const s = stocks(), up = s.filter(x => x[1].c > 0).length, dn = s.filter(x => x[1].c < 0).length, br = $('.brth'); if (br) { br.style.setProperty('--u', up / (up + dn || 1) * 100 + '%'); $('[data-up]').textContent = up; $('[data-dn]').textContent = dn; }
  const G = {}; if (tb) $$('tr', tb).forEach(r => { const q = M.q[r.dataset.q]; if (q) (G[r.dataset.sec] ??= []).push(q.c); }); const A = Object.fromEntries(Object.entries(G).map(([k, v]) => [k, v.reduce((a, b) => a + b, 0) / v.length])), mx = Math.max(.01, ...Object.values(A).map(Math.abs));
  $$('[data-sector]').forEach(r => { const c = A[r.dataset.sector]; if (c == null) return; const i = $('i', r); i.style.width = Math.abs(c) / mx * 50 + '%'; i.className = c >= 0 ? 'pos' : 'neg'; const b = $('b', r); b.textContent = pc(c); b.className = c >= 0 ? 'up' : 'down'; }); if (tb && sk) sort(); };
let sk = '', dir = -1; const sort = () => { const g = r => { const q = M.q[r.dataset.q]; return sk === 's' ? r.dataset.q : sk === 'day' ? (q.p - q.l) / (q.h - q.l || 1) : sk === 'yr' ? (q.p - q.yl) / (q.yh - q.yl || 1) : q[sk]; }; const R = $$('tr', tb), N = [...R].sort((a, b) => { const x = g(a), y = g(b); return (typeof x === 'string' ? x.localeCompare(y) : x - y) * dir; }); if (N.some((r, i) => r !== R[i])) tb.append(...N); };
if (tb) { $$('#all [data-sort]').forEach(b => b.onclick = () => { const k = b.dataset.sort; dir = k === sk ? -dir : k === 's' ? 1 : -1; sk = k; $$('#all th').forEach(h => h.removeAttribute('aria-sort')); b.closest('th').setAttribute('aria-sort', dir > 0 ? 'ascending' : 'descending'); sort(); });
  $('#find').oninput = e => { const v = e.target.value.trim().toLowerCase(); let n = 0; $$('tr', tb).forEach(r => { r.hidden = !r.textContent.toLowerCase().includes(v); n += !r.hidden; }); $('#none').hidden = n > 0; }; }

/* polling: only while the page is visible, slower when the market is closed */
const next = () => { clearTimeout(tm); if (M.every) tm = setTimeout(poll, M.every * 1000 * Math.min(8, 2 ** Math.max(0, fails - 1))); };
const poll = async () => { clearTimeout(tm); if (document.hidden) return; const old = M; try { const r = await fetch(src.dataset.api, { cache: 'no-store', signal: AbortSignal.timeout(15000) }); if (!r.ok) throw 0; const j = await r.json(); if (!j.q) throw 0; M = j; fails = 0; } catch { fails++; } paint(old); if (!fails) document.dispatchEvent(new CustomEvent('market', { detail: M })); next(); };
document.addEventListener('visibilitychange', () => { if (!document.hidden && M.every) poll(); }); paint(); if (M.every) next();
})();
