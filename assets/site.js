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
/* the floating buttons stay out of the way of the home page hero and the candle chart */
const fab = $('div.fab'), hs = $('.hx') || $('#cc'); if (fab && hs) new IntersectionObserver(e => fab.classList.toggle('wait', e[0].isIntersecting && e[0].intersectionRatio > .15), { threshold: [0, .15, .3] }).observe(hs);
/* plan filter */
$$('[data-filter]').forEach(b => b.onclick = () => { $$('[data-filter]').forEach(x => x.setAttribute('aria-pressed', x === b)); $$('[data-grp]').forEach(c => c.hidden = b.dataset.filter !== 'all-plans' && c.dataset.grp !== b.dataset.filter); const n = $$('[data-grp]').filter(c => !c.hidden).length; if ($('#shown')) $('#shown').textContent = `Showing ${n} ${n === 1 ? 'plan' : 'plans'}`; $('.pgrid')?.scrollTo({ left: 0 }); });
/* plan finder */
const qz = $('#finder');
qz?.addEventListener('input', () => { const v = n => qz.elements[n].value, cap = +v('cap'), seg = v('seg'), risk = v('risk'), out = $('#found');
  let s = seg === 'cash' || risk === 'low' ? 'cash' : cap >= 500000 && seg === 'all' ? 'hni' : cap >= 120000 && seg === 'all' ? 'premium' : { nifty: 'nifty', commodity: 'commodities', index: 'index-option', sensex: 'sensex', stock: 'stock-option', all: 'cash' }[seg];
  const P = JSON.parse(qz.dataset.plans); const p = P[s]; if (!p) { out.textContent = 'We have no matching plan right now. Ask the desk and we will help.'; return; }
  out.replaceChildren(); const h = document.createElement('h3'), t = document.createElement('p'), a = document.createElement('a');
  if (cap < 30000) { h.textContent = 'Start with the free tools'; t.textContent = 'Our plans suggest at least ₹30,000 of trading capital. Learn with the free tools and updates first.'; a.href = qz.dataset.tools; a.textContent = 'Open free tools'; }
  else { h.textContent = p.name; t.textContent = p.segment + '. Fee ' + p.fee + ' + 18% GST.' + (p.cap ? ' Suggested capital ' + p.cap + '.' : '') + (risk === 'low' && seg !== 'cash' ? ' F&O can lose money quickly, so cash research suits a low risk choice better.' : ''); a.href = p.url; a.textContent = 'See this plan'; }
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
  $$('.band .head,.g3>.card,.board,.band .panel,.why>div:not(.rv),.stat,.tl li,.faq details,.band .screen,.trust .in>div').forEach(x => { if (!x.closest('.stk')) io.observe(x); }); }
/* candles in the page header icon draw themselves */
if (!calm) $$('.phg>svg *').forEach((p, i) => { p.setAttribute('pathLength', 1); p.classList.add('draw'); p.style.animationDelay = i * 140 + 'ms'; });

/* hero: the phone plays a call step by step, and the scene leans towards the pointer */
const hx = $('.hx');
if (hx) { const ph = $('.phone', hx), ti = $('.tilt', hx); let st = calm ? 4 : 0, seen = true; const show = () => { ph.dataset.step = st; $$('[data-st]', ph).forEach(x => { x.classList.toggle('on', +x.dataset.st <= st); x.classList.toggle('now', +x.dataset.st === st); }); }; show();
  if (!calm) { new IntersectionObserver(e => { seen = e[0].isIntersecting; hx.classList.toggle('rest', !seen); }).observe(hx); setInterval(() => { if (document.hidden || !seen) return; st = (st + 1) % 6; show(); }, 1700);
    if (matchMedia('(hover:hover)').matches) { let tx = 0, ty = 0, x = 0, y = 0, raf = 0; const go = () => { x += (tx - x) * .08; y += (ty - y) * .08; ti.style.setProperty('--mx', x.toFixed(3)); ti.style.setProperty('--my', y.toFixed(3)); raf = Math.abs(tx - x) + Math.abs(ty - y) > .004 ? requestAnimationFrame(go) : 0; }; const to = (a, b) => { tx = a; ty = b; if (!raf) raf = requestAnimationFrame(go); };
      hx.addEventListener('pointermove', e => to(e.clientX / innerWidth * 2 - 1, (e.clientY - hx.getBoundingClientRect().top) / hx.clientHeight * 2 - 1)); hx.addEventListener('pointerleave', () => to(0, 0)); } } }
})();
