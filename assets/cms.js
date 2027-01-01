const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)], icon = d => `<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`;

/* ---------- unsaved changes, Ctrl+S ---------- */
let dirty = false;
const save = $('#save'), touch = (on = true) => { dirty = on; const d = $('#dirty'); if (d) d.hidden = !on; };
save?.form?.addEventListener('input', () => touch());
addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
addEventListener('keydown', e => { if (save && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save.click(); } });
setInterval(() => { if (dirty) fetch(location.href).catch(() => { }); }, 6e5); // keeps the login while there is unsaved work
addEventListener('pageshow', () => $$('form').forEach(f => { f.sent = false; $$('[aria-busy]').forEach(b => b.removeAttribute('aria-busy')); }));

/* a login can run out while a page is open. This gets a fresh form token, or returns what is wrong, so no text is lost */
const box = $('#toast'), LATE = 'You were logged out. Log in again in another tab, then try again here. Your text stays on this page.';
const late = async f => {
  const h = await fetch(location.href).then(r => r.text()).catch(() => ''), d = new DOMParser().parseFromString(h, 'text/html'), c = d.body.classList.contains('cms') === !!box && $('[name=csrf]', d);
  if (c) f.elements.csrf.value = c.value; return c ? '' : h ? LATE : 'No connection. Check your internet, then try again. Your text stays on this page.';
};

/* ---------- errors under each field; the server checks everything again ---------- */
const put = (i, m) => { const b = $('.er', i.closest('.fd') || document.createElement('i')); if (b) b.textContent = m; m ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid'); };
$$('form').forEach(f => {
  let first = null; if (f.matches('.tg')) return;
  f.addEventListener('invalid', e => { e.preventDefault(); const i = e.target, v = i.validity; put(i, v.valueMissing ? 'This field is required.' : (v.patternMismatch || v.typeMismatch) && i.title ? i.title : i.validationMessage); if (!first) { first = i; i.focus({ preventScroll: true }); (i.closest('.fd') || i).scrollIntoView({ block: 'center' }); setTimeout(() => first = null); } }, true);
  f.addEventListener('input', e => put(e.target, ''));
  f.addEventListener('submit', async e => {
    if (f.dataset.sure && !f.sure) { e.preventDefault(); return ask(f); }
    if (e.defaultPrevented || f.id === 'pf') return; e.preventDefault(); if (f.sent) return;
    f.sent = true; const b = e.submitter; b?.setAttribute('aria-busy', 'true'); const m = await late(f);
    if (!m || !box) { dirty = false; return f.submit(); } f.sent = f.sure = false; b?.removeAttribute('aria-busy'); note(m);
  });
});
const wrong = $('[aria-invalid]'); if (wrong) { wrong.focus(); touch(); }
/* ---------- pop-up boxes ---------- */
/* opened from the text editor, it puts the cursor back in the text when it closes */
function popup(cls, title, text, html, ed) {
  const d = document.createElement('dialog'), back = ed?.hasFocus(); d.className = cls; d.tabIndex = -1; d.setAttribute('aria-labelledby', 'pop-h');
  d.innerHTML = `<div><header><div><h2 id="pop-h"></h2><p></p></div><button type="button" class="ib" aria-label="Close">${icon('<path d="M6.500 6.500l11 11M17.500 6.500l-11 11"/>')}</button></header>${html}</div>`;
  $('h2', d).textContent = title; $('header p', d).textContent = text; $('header .ib', d).onclick = () => d.close(); d.addEventListener('close', () => { d.remove(); if (back) ed.focus(); });
  document.body.append(d); d.showModal(); d.focus(); return d;
}
function ask(f) {
  const d = popup('ask', f.dataset.sure, f.dataset.why || '', '<footer><button type="button" class="btn g">Cancel</button><button type="button" class="btn r"></button></footer>'), y = $('.r', d);
  y.textContent = f.dataset.yes || 'Delete'; $('.g', d).onclick = () => d.close(); y.onclick = () => { d.close(); f.sure = true; f.requestSubmit(); };
}

/* ---------- messages ---------- */
const say = t => {
  if (!t) return; box.replaceChildren(t); const go = () => { t.classList.add('bye'); setTimeout(() => t.remove(), 250); }; $('button', t).onclick = go;
  if (!t.matches('.bad')) { let k = setTimeout(go, 6000); t.onmouseenter = () => clearTimeout(k); t.onmouseleave = () => k = setTimeout(go, 3000); }
};
if (box) say($('.toast', box));
const note = m => {
  const t = document.createElement('p'); t.className = 'toast bad'; t.innerHTML = `${icon('<circle cx="12" cy="12" r="9"/><path d="M12 7.500v5.500M12 16.300v.1"/>')}<span></span><button type="button" aria-label="Close message">${icon('<path d="M6.500 6.500l11 11M17.500 6.500l-11 11"/>')}</button>`;
  $('span', t).textContent = m; if (m === LATE) $('span', t).insertAdjacentHTML('beforeend', ` <a href="${$('.logo').href}" target="_blank">Log in</a>`); say(t);
};

/* ---------- small controls ---------- */
$('.side nav [aria-current]')?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'instant' }); // long phone menu
$$('.see').forEach(b => b.onclick = () => { const i = b.previousElementSibling, on = i.type === 'password'; i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Hide password' : 'Show password'); });
$$('[data-count]').forEach(i => { const n = document.createElement('span'), m = i.maxLength, go = () => { n.textContent = `${i.value.length} / ${m}`; n.classList.toggle('hot', i.value.length >= m); if (!CSS.supports('field-sizing', 'content')) { i.style.height = 0; i.style.height = i.scrollHeight + 1 + 'px'; } }; n.className = 'n'; i.closest('.fd').querySelector('label').append(n); i.addEventListener('input', go); go(); });

/* ---------- lists ---------- */
const list = $('#list');
/* the on and off switch saves without reloading the page */
list?.addEventListener('submit', async e => {
  const f = e.target, b = $('button', f), li = f.closest('li'); e.preventDefault(); if (f.wait) return; f.wait = true;
  b.setAttribute('aria-checked', b.getAttribute('aria-checked') !== 'true');
  const h = await fetch(f.action, { method: 'POST', body: new FormData(f) }).then(r => r.text()).catch(() => ''), d = new DOMParser().parseFromString(h, 'text/html'), n = $$('#list li', d)[$$('li', list).indexOf(li)];
  if (!h) { f.wait = false; b.setAttribute('aria-checked', b.getAttribute('aria-checked') !== 'true'); return note('No connection. Check your internet, then try again.'); }
  if (!n) return location.reload(); // logged out: show the login page
  const nb = $('.tg button', n); li.className = n.className; b.title = nb.title; b.setAttribute('aria-checked', nb.getAttribute('aria-checked')); $('#sub').textContent = $('#sub', d).textContent; say($('.toast', d)); f.wait = false;
});
const tabs = $$('.seg button'), find = $('#find');
if (tabs.length) {
  const go = () => { const st = $('.seg [aria-pressed=true]').dataset.st, w = (find?.value || '').trim().toLowerCase(); let n = 0; $$('li', list).forEach(l => { const on = (!st || l.dataset.st === st) && $('.nm', l).textContent.toLowerCase().includes(w); l.hidden = !on; n += on; }); $('.zero').hidden = n > 0; };
  tabs.forEach(t => t.onclick = () => { tabs.forEach(x => x.setAttribute('aria-pressed', x === t)); go(); }); find?.addEventListener('input', go);
}

/* ---------- settings: mark the section on screen ---------- */
const jump = $$('.jump a');
if (jump.length) {
  const S = jump.map(a => $(a.hash)); let hold = 0;
  const on = i => jump.forEach((a, n) => { a.classList.toggle('on', n === i); if (n === i && a.parentNode.scrollWidth > a.parentNode.clientWidth) a.parentNode.scrollTo({ left: a.offsetLeft - 60, behavior: 'smooth' }); });
  const go = () => { if (Date.now() < hold) return; const i = S.findLastIndex(s => s.getBoundingClientRect().top < innerHeight * .32); on(innerHeight + scrollY > document.documentElement.scrollHeight - 4 ? S.length - 1 : Math.max(0, i)); };
  jump.forEach((a, i) => a.onclick = () => { hold = Date.now() + 1000; on(i); }); addEventListener('scroll', go, { passive: true }); go();
}

/* ---------- plan card: live preview ---------- */
const cf = $('#cf'), host = $('#pv');
if (cf) {
  const old = $('template', host); if (old) { host.attachShadow({ mode: 'open' }).append(old.content); old.remove(); } // browsers without declarative shadow DOM
  const pv = host.shadowRoot, el = n => cf.elements[n], num = n => +el(n).value.replace(/[^\d]/g, ''), inr = n => '₹' + n.toLocaleString('en-IN'), mo = n => n + (n === 1 ? ' month' : ' months');
  const draw = () => {
    const c = $('.plan', pv), p = num('price'), g = Math.round(p * .18), fr = num('free_months'), lo = num('cap_min'), hi = num('cap_max');
    $('.seg', c).textContent = el('segment').value || 'Label'; $('h3', c).lastChild.textContent = el('name').value || 'Plan name';
    $('.price', c).firstChild.textContent = inr(p) + ' '; $('.price .tag', c)?.remove(); if (el('price_sample').checked) $('.price', c).insertAdjacentHTML('beforeend', ' <span class="tag">Sample price</span>');
    $('.ttl', c).textContent = inr(p + g) + ' including GST'; $('#gst').innerHTML = p ? `<span>Price</span><b>${inr(p)}</b><span>GST 18%</span><b>${inr(g)}</b><span class="t">Client pays</span><b class="t">${inr(p + g)}</b>` : '';
    const v = $('.vald', c); v.textContent = mo(num('paid') || 1); if (fr) { const s = document.createElement('span'); s.className = 'free'; s.textContent = ` + ${mo(fr)} free`; v.append(s); }
    $('.cap', c).textContent = 'Capital: ' + (hi ? inr(lo) + ' – ' + inr(hi) : 'Ask our desk');
    $('ul', c).replaceChildren(...(el('features').value.split('\n').map(x => x.trim()).filter(Boolean).slice(0, 4)).map(x => { const l = document.createElement('li'); l.textContent = x; return l; }));
    const a = $('[name=art]:checked', cf); if (a) $('.art', c).replaceWith($('.art', a.parentNode).cloneNode(true));
    const hot = el('featured').checked; c.classList.toggle('hot', hot); $('.feat', c)?.remove(); if (hot) c.insertAdjacentHTML('afterbegin', '<span class="feat">Featured</span>');
    el('cap_max').setCustomValidity(lo && !hi ? 'Enter the highest amount, or leave both empty.' : lo && hi <= lo ? 'This must be more than the lowest amount.' : ''); el('cap_min').setCustomValidity(hi && !lo ? 'Enter the lowest amount, or leave both empty.' : '');
    el('price').setCustomValidity(el('price').value && p < 1 ? 'The price must be more than 0.' : p > 151000 ? 'The most you can charge is ₹1,51,000 before GST.' : '');
  };
  cf.addEventListener('input', draw); draw();
}

/* ---------- blog and news form ---------- */
const pf = $('#pf'), TYPES = ['image/jpeg', 'image/png', 'image/webp'];
if (pf) {
  const t = pf.elements.body, f = pf.elements.image, off = pf.elements.image_off, ip = $('#ip'), cov = $('#cov'), cx = $('#cx'), bx = $('#bx'), er = $('.er', bx);
  /* cover picture */
  const shown = on => { ip.hidden = !on; cov.classList.toggle('has', on); cx.hidden = !on; };
  const bad = m => { f.setCustomValidity(m); f.checkValidity(); if (m) shown(false); };
  f.onchange = () => {
    const g = f.files[0]; f.setCustomValidity(''); put(f, ''); if (!g) return shown(false);
    if (!TYPES.includes(g.type)) return bad('Use a JPG, PNG or WebP picture.'); if (g.size > 5242880) return bad('Use a picture of 5 MB or less.');
    off.checked = false; ip.onload = () => { if (f.files[0] === g && (ip.naturalWidth < 600 || ip.naturalHeight < 300)) bad(`Use a picture at least 600 x 300 pixels. This one is ${ip.naturalWidth} x ${ip.naturalHeight}.`); }; ip.onerror = () => f.files[0] === g && bad('This picture could not be read. Try another one.'); ip.src = URL.createObjectURL(g); shown(true);
  };
  cx.onclick = () => { f.value = ''; f.setCustomValidity(''); put(f, ''); off.checked = true; shown(false); touch(); f.focus(); };
  ['dragenter', 'dragover'].forEach(n => cov.addEventListener(n, () => cov.classList.add('over'))); ['dragleave', 'drop'].forEach(n => cov.addEventListener(n, () => cov.classList.remove('over')));
  /* the button says what will happen; times are in the website's time zone */
  const when = $('#when'), c = pf.elements.created, skew = new Date(when.dataset.now) - Date.now(), live = save.dataset.live === '1';
  const says = () => {
    const dr = pf.elements.draft.value === '1', d = new Date(c.value), later = d - Date.now() > skew;
    save.textContent = dr ? 'Save draft' : later ? 'Schedule' : live ? 'Save changes' : 'Publish';
    when.textContent = dr ? 'Not on the website until you publish it.' : later ? `Goes on the website on ${d.toLocaleString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit' })}.` : live ? 'On the website now.' : 'Goes on the website as soon as you save.';
  };
  pf.addEventListener('input', says); says();
  pf.elements.title.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); pf.elements.summary.focus(); } });
  /* text and pictures */
  const fail = m => { er.textContent = m; bx.classList.toggle('bad', !!m); if (m) bx.scrollIntoView({ block: 'start' }); }; if (er.textContent) bx.classList.add('bad');
  let at = null;
  const upload = async (blob, name) => {
    if (!TYPES.includes(blob.type)) throw { message: 'Use a JPG, PNG or WebP picture.' }; if (blob.size > 5242880) throw { message: 'Use a picture of 5 MB or less.' };
    const no = await late(pf); if (no) throw { message: no };
    const d = new FormData(); d.append('csrf', pf.elements.csrf.value); d.append('file', blob, name);
    const r = await fetch(t.dataset.up, { method: 'POST', body: d }).catch(() => null), j = r && await r.json().catch(() => null);
    if (!j) throw { message: 'The picture did not upload. Try again.' };
    if (j.error) throw { message: j.error }; return j.location;
  };
  const LAY = '<rect x="4" y="4" width="16" height="7" rx="2"/><rect x="4" y="14" width="7" height="6" rx="2"/><rect x="14" y="14" width="6" height="6" rx="2"/>', wide = innerWidth > 960, slim = innerWidth < 1340;
  window.tinymce?.addI18n('en', { 'Row header': 'Heading row', 'Insert row after': 'Add a row below', 'Delete row': 'Delete this row', 'Insert column after': 'Add a column to the right', 'Delete column': 'Delete this column', 'Delete table': 'Delete the table' });
  window.tinymce?.init({
    target: t, min_height: 440, menubar: false, branding: false, promotion: false, statusbar: false, convert_urls: false, browser_spellcheck: true, contextmenu: false,
    plugins: 'autoresize lists table autolink', autoresize_bottom_margin: 60, toolbar_mode: wide ? 'wrap' : 'scrolling', toolbar_sticky: true, toolbar_sticky_offset: wide ? 80 : 62,
    toolbar: [(wide && slim ? '' : 'undo redo | ') + 'blocks | bold italic underline forecolor | alignleft aligncenter alignright | bullist numlist blockquote', 'pic lay tbl lnk htm'],
    block_formats: 'Paragraph=p;Heading=h2;Small heading=h3', content_css: t.dataset.css.split(','), body_class: 'prose rich', content_style: 'body{background:#fff;color:var(--ink);padding:24px 2px 0;margin:0;min-height:0;outline:0;overflow-x:auto}:focus-visible{outline:0!important;border-radius:0}body>:first-child{margin-top:0}img[src*="cms-picture.svg"]{cursor:pointer}.rich table{border:1px solid var(--line);border-collapse:separate!important;border-spacing:0;border-radius:14px;margin:24px 0}.rich :is(th,td){overflow-wrap:anywhere;min-width:0}.rich table:not(:has(tr>:nth-child(4))) :is(th,td){min-width:88px;overflow-wrap:normal}img[data-mce-selected]{outline:3px solid var(--violet)!important;outline-offset:-3px}table[data-mce-selected]{outline:2px solid var(--violet)!important}a[data-mce-selected]{background:color-mix(in srgb,var(--lilac) 45%,#fff)!important}div.mce-resizehandle{background:#fff!important;border:2.5px solid var(--violet)!important;border-radius:50%;width:13px!important;height:13px!important;margin:-1px}',
    automatic_uploads: true, paste_data_images: true, images_file_types: 'jpg,jpeg,png,webp', images_upload_handler: b => upload(b.blob(), b.filename()).catch(x => { throw { ...x, remove: true }; }),
    color_cols: 6, color_map: ['160f20', 'Black', '5f5570', 'Grey', '7b57f0', 'Violet', '1d4ed8', 'Blue', '0f766e', 'Teal', '0b7a4b', 'Green', '8a5a00', 'Gold', 'b8480a', 'Orange', 'b3261e', 'Red', 'b0185f', 'Pink', '7a4a2b', 'Brown', '1e2a5a', 'Navy'],
    table_toolbar: 'tablerowheader | tableinsertrowafter tabledeleterow | tableinsertcolafter tabledeletecol | tabledelete',     table_default_attributes: {}, table_default_styles: {}, table_sizing_mode: 'responsive', table_header_type: 'sectionCells',
    setup: ed => {
      const r = ed.ui.registry, b = (n, i, text, tooltip, onAction) => r.addButton(n, { icon: i, text, tooltip, onAction });
      r.addIcon('lay', `<svg width="24" height="24" viewBox="0 0 24 24">${LAY}</svg>`);
      b('pic', 'image', 'Picture', 'Add a picture where the cursor is', () => picture(ed, upload)); b('pic2', 'image', 'Change picture', 'Change this picture or its position', () => picture(ed, upload));
      r.addContextToolbar('picbar', { predicate: n => n.nodeName === 'IMG', items: 'pic2', position: 'node', scope: 'node' });
      b('lay', 'lay', 'Layout', 'Insert a ready-made layout', () => layouts(ed, t.dataset.base)); b('lnk', 'link', 'Link', 'Add a link', () => linkbox(ed)); b('lnk2', 'link', 'Change link', 'Change or remove this link', () => linkbox(ed)); b('htm', 'sourcecode', 'HTML', 'Paste or edit HTML', () => codebox(ed));
      r.addContextToolbar('linkbar', { predicate: n => n.nodeName === 'A' && !!n.href, items: 'lnk2', position: 'node', scope: 'node' });
      r.addMenuButton('tbl', { icon: 'table', text: 'Table', tooltip: 'Insert a table', fetch: cb => cb([{ type: 'fancymenuitem', fancytype: 'inserttable', onAction: x => ed.execCommand('mceInsertTable', false, { rows: x.numRows, columns: x.numColumns }) }]) });
      ed.addShortcut('meta+s', 'Save', () => save.click()); ed.addShortcut('meta+k', 'Link', () => linkbox(ed));
      ed.on('click dblclick', e => { const i = e.target; if (i.nodeName === 'IMG' && (e.type === 'dblclick' || i.src.includes('cms-picture.svg')) && !$('dialog')) picture(ed, upload, i); });
      ed.on('input change undo redo', () => { if (ed.isDirty()) touch(); if (er.textContent && ed.getContent() !== at) fail(''); });
    }
  });
  let busy = false; const idle = () => { busy = false; save.removeAttribute('aria-busy'); };
  pf.addEventListener('submit', async e => {
    const ed = window.tinymce?.get('body'); if (!ed) { dirty = false; return; } // no editor: the box is plain HTML and the server checks it
    e.preventDefault(); if (busy) return; busy = true; save.setAttribute('aria-busy', 'true');
    const no = await late(pf); if (no) { idle(); return note(no); }
    try { await ed.uploadImages(); } catch { }
    const n = ed.getContent({ format: 'text' }).replace(/\s+/g, ' ').trim().length, h = ed.getContent(), stop = m => { idle(); at = h; fail(m); };
    if (n < 50) return stop(n ? `Use at least 50 characters of text. This has ${n}.` : 'Enter the text.');
    if (h.includes('cms-picture.svg')) return stop('Replace or remove the sample pictures first. Click one to choose yours.');
    if (/src="(blob|data):/.test(h)) return stop('A picture did not upload. Remove it and add it again.');
    ed.save(); dirty = false; pf.submit();
  });
}
/* small drawings: picture, lines of text, heading, box */
const P = (x, y, w, h) => `<rect class="p" x="${x}" y="${y}" width="${w}" height="${h}" rx="5"/><path class="m" d="M${x + w * .16} ${y + h * .8}l${w * .22}-${h * .34} ${w * .14} ${h * .16} ${w * .18}-${h * .26} ${w * .16} ${h * .44}z"/><circle class="m" cx="${x + w * .3}" cy="${y + h * .28}" r="${Math.min(w, h) * .075}"/>`;
const T = (x, y, w, n = 3) => Array.from({ length: n }, (_, i) => `<rect class="t" x="${x}" y="${y + i * 9}" width="${i === n - 1 ? w * .6 : w}" height="4" rx="2"/>`).join(''), H = (x, y, w) => `<rect class="h" x="${x}" y="${y}" width="${w}" height="6" rx="3"/>`, R = (x, y, w, h) => `<rect class="b" x="${x}" y="${y}" width="${w}" height="${h}" rx="7"/>`;
/* puts HTML at the cursor and never replaces selected text */
const insert = (ed, html) => { ed.focus(); ed.selection.collapse(); ed.undoManager.transact(() => { ed.insertContent(html); if (ed.getBody().lastElementChild?.nodeName !== 'P') ed.dom.add(ed.getBody(), 'p', {}, '<br data-mce-bogus="1">'); }); touch(); };

/* ready-made layouts */
function layouts(ed, base) {
  const pic = `<img src="${base}cms-picture.svg" alt="">`, tx = '<p>Write your text here. Keep each paragraph short.</p>', cap = `<figure>${pic}<figcaption>Caption</figcaption></figure>`;
  const L = [
    ['Picture left, text right', 'One column on phones', P(16, 24, 78, 62) + H(106, 32, 44) + T(106, 48, 78), `<div class="cols"><div>${pic}</div><div><h3>Heading</h3>${tx}</div></div>`],
    ['Text left, picture right', 'One column on phones', H(16, 32, 44) + T(16, 48, 78) + P(106, 24, 78, 62), `<div class="cols"><div><h3>Heading</h3>${tx}</div><div>${pic}</div></div>`],
    ['Two pictures', 'Side by side, with captions', P(16, 20, 80, 58) + P(104, 20, 80, 58) + T(16, 86, 60, 1) + T(104, 86, 60, 1), `<div class="cols"><div>${pic}<p>Caption</p></div><div>${pic}<p>Caption</p></div></div>`],
    ['Three pictures', 'Side by side', P(16, 32, 51, 46) + P(74, 32, 51, 46) + P(133, 32, 51, 46), `<div class="cols3"><div>${pic}</div><div>${pic}</div><div>${pic}</div></div>`],
    ['Full picture', 'Wide, with a caption', P(16, 14, 168, 70) + T(16, 92, 110, 1), cap],
    ['Two text columns', 'Good for comparing', H(16, 28, 44) + T(16, 44, 76, 4) + H(108, 28, 44) + T(108, 44, 76, 4), `<div class="cols"><div><h3>First</h3>${tx}</div><div><h3>Second</h3>${tx}</div></div>`],
    ['Highlight box', 'For a key point', R(16, 22, 168, 66) + H(30, 36, 54) + T(30, 52, 138), `<div class="box"><h3>Key point</h3>${tx}</div>`],
    ['Full article', 'Pictures, sections, summary', T(16, 10, 168, 2) + P(16, 30, 168, 30) + P(16, 68, 50, 32) + H(76, 70, 40) + T(76, 82, 108, 2), `${tx}${cap}<h2>First section</h2>${tx}<div class="cols"><div>${pic}</div><div><h3>Heading</h3>${tx}</div></div><h2>Second section</h2>${tx}<ul><li>First point</li><li>Second point</li></ul><div class="box"><h3>Summary</h3>${tx}</div>`],
    ['News item', 'Facts, numbers, what is next', H(16, 12, 70) + T(16, 25, 168, 2) + P(16, 46, 78, 52) + R(106, 46, 78, 52) + T(114, 56, 62, 4), `<h2>What happened</h2>${tx}${cap}<h2>Key numbers</h2><table><thead><tr><th>Item</th><th>Now</th><th>Before</th></tr></thead><tbody><tr><td>Name</td><td>0</td><td>0</td></tr></tbody></table><h2>What is next</h2>${tx}`]
  ];
  const d = popup('lay', 'Insert a layout', 'It goes in where your cursor is. Then click a sample picture to choose yours.', `<ul>${L.map(l => `<li><button type="button"><svg viewBox="0 0 200 110" aria-hidden="true">${l[2]}</svg><span>${l[0]}<small>${l[1]}</small></span></button></li>`).join('')}</ul>`, ed);
  d.onclick = e => { if (e.target === d) d.close(); }; $$('li button', d).forEach((b, i) => b.onclick = () => { d.close(); insert(ed, L[i][3]); });
}

/* add a picture, or change the one that is selected */
const PLACES = [['', 'Full width', P(8, 8, 84, 46)], ['im-l', 'Left', P(8, 16, 38, 30) + T(54, 17, 38, 4)], ['im-r', 'Right', T(8, 17, 38, 4) + P(54, 16, 38, 30)], ['im-c', 'Medium', P(20, 12, 60, 38)], ['im-s', 'Small', P(31, 18, 38, 26)]];
function picture(ed, send, img) {
  if (!img) { const n = ed.selection.getNode(); img = n.nodeName === 'IMG' ? n : n.nodeName === 'FIGURE' ? $('img', n) : null; }
  const fig = img?.closest('figure'), old = fig || img, sample = img?.src.includes('cms-picture.svg'), cell = !!img?.closest('.cols,.cols3'), was = PLACES.find(p => p[0] && old?.classList.contains(p[0]))?.[0] || '';
  let src = img && !sample ? img.getAttribute('src') : '', size = null;
  const d = popup('pict', img && !sample ? 'Change picture' : 'Add a picture', '', `<div class="pg"><div class="fd"><div class="cov"><img alt="" hidden><span>${icon('<rect x="3.500" y="4.500" width="17" height="15" rx="3"/><circle cx="9" cy="10" r="1.600"/><path d="M4 17.500l4.500-4.200 3.500 3.200 3.500-3.500 5 4.500"/>')}<b>Choose a picture</b><small>or drop one here</small></span><input type="file" accept="${TYPES}" aria-label="Choose a picture"></div><small class="help">JPG, PNG or WebP, up to 5 MB. It resizes to fit every screen.</small><span class="er" role="alert"></span></div>
<div class="pf3"><div class="fd" ${cell ? 'hidden' : ''}><span class="lb" id="plc">Position</span><div class="pos" role="radiogroup" aria-labelledby="plc">${PLACES.map(p => `<label><input type="radio" name="pos" value="${p[0]}" ${p[0] === was ? 'checked' : ''}><svg viewBox="0 0 100 62" aria-hidden="true">${p[2]}</svg>${p[1]}</label>`).join('')}</div></div>
<div class="fd"><label for="pcap">Caption <i>optional</i></label><input id="pcap" maxlength="160" placeholder="Shown under the picture"></div><div class="fd"><label for="palt">Describe the picture <i>optional</i></label><input id="palt" maxlength="150" placeholder="e.g. Nifty chart for December"><small class="help">Read aloud to visitors who cannot see it.</small></div></div></div>
<footer>${img ? '<button type="button" class="lnk">Remove picture</button>' : ''}<button type="button" class="btn g">Cancel</button><button type="button" class="btn">${img && !sample ? 'Save picture' : 'Insert picture'}</button></footer>`, ed);
  const cov = $('.cov', d), pv = $('img', cov), file = $('input', cov), er = $('.er', d), ok = $('footer .btn:last-child', d), cap = $('#pcap', d), alt = $('#palt', d);
  const look = () => { pv.hidden = !src; if (src) pv.src = src; cov.classList.toggle('has', !!src); ok.disabled = !src; };
  cap.value = fig && !sample ? $('figcaption', fig)?.textContent.trim() || '' : ''; alt.value = img?.alt || ''; look();
  file.onchange = async () => {
    const f = file.files[0]; file.value = ''; if (!f) return; er.textContent = ''; cov.classList.add('load'); ok.disabled = true;
    try { const u = await send(f, f.name); pv.src = u; await pv.decode(); src = u; size = [pv.naturalWidth, pv.naturalHeight]; } catch (x) { er.textContent = x.message || 'This picture could not be shown. Try another one.'; }
    cov.classList.remove('load'); look();
  };
  ['dragenter', 'dragover'].forEach(n => cov.addEventListener(n, () => cov.classList.add('over'))); ['dragleave', 'drop'].forEach(n => cov.addEventListener(n, () => cov.classList.remove('over')));
  const tidy = p => { if (p !== ed.getBody() && !p.textContent.trim() && !$('img,table', p)) p.nodeName === 'P' ? p.remove() : ed.dom.setHTML(p, '<p><br data-mce-bogus="1"></p>'); };
  const end = f => { d.close(); ed.focus(); ed.undoManager.transact(f); ed.nodeChanged(); touch(); };
  $('.g', d).onclick = () => d.close();
  if (img) $('.lnk', d).onclick = () => end(() => { const p = old.parentNode; old.remove(); tidy(p); });
  ok.onclick = () => {
    const pos = cell ? '' : $('[name=pos]:checked', d).value, c = cap.value.trim(), wh = size || (img && !sample && img.getAttribute('width') ? [img.getAttribute('width'), img.getAttribute('height')] : null);
    const one = ed.dom.createHTML('img', { src, alt: alt.value.trim(), ...(wh ? { width: wh[0], height: wh[1] } : {}), ...(pos && !c ? { class: pos } : {}) });
    const html = c ? `<figure${pos ? ` class="${pos}"` : ''}>${one}<figcaption>${ed.dom.encode(c)}</figcaption></figure>` : one;
    if (!img) { d.close(); return insert(ed, html); }
    end(() => {
      const n = ed.dom.create('div', {}, fig && !c && fig.parentNode === ed.getBody() ? `<p>${html}</p>` : html).firstChild, p = c && !fig ? ed.dom.getParent(img, 'p,h2,h3,h4') : null;
      if (p) { p.before(n); img.remove(); tidy(p); } else old.replaceWith(n); // a captioned picture cannot sit inside a paragraph
      ed.selection.select(n.nodeName === 'IMG' ? n : $('img', n));
    });
  };
}

/* add a link, or change the one under the cursor */
function linkbox(ed) {
  const a = ed.dom.getParent(ed.selection.getNode(), 'a[href]'), part = a ? a.innerHTML : ed.selection.getContent(), words = !/<(img|p|h\d|li|td|div|table)\b/i.test(part), was = (a ? a.textContent : ed.selection.getContent({ format: 'text' })).trim();
  const d = popup('slim', a ? 'Change link' : 'Add a link', '', `<form novalidate><div class="fd"><label for="lu">Link address</label><input id="lu" type="url" maxlength="500" autocomplete="off" placeholder="https://"><span class="er" role="alert"></span></div><div class="fd" ${words ? '' : 'hidden'}><label for="lw">Words to show</label><input id="lw" maxlength="200" placeholder="e.g. NSE holiday list"></div>
<footer>${a ? '<button type="button" class="lnk">Remove link</button>' : ''}<button type="button" class="btn g">Cancel</button><button class="btn">${a ? 'Save link' : 'Add link'}</button></footer></form>`, ed), u = $('#lu', d), w = $('#lw', d), er = $('.er', d);
  /* adds what people leave out: example.com, name@example.com, +91 98765 43210 */
  const full = v => /^(https?:\/\/|mailto:|tel:|#|\/(?!\/))/i.test(v) ? v : /^[^\s@/]+@[^\s@/]+\.[a-z]{2,}$/i.test(v) ? 'mailto:' + v : /^\+?\d[\d\s-]{7,}$/.test(v) ? 'tel:' + v.replace(/[\s-]/g, '') : /^[\w-]+(\.[\w-]+)+([/?#:]\S*)?$/.test(v) ? 'https://' + v : '';
  const ok = v => { try { return !/\s/.test(v) && !!new URL(v, location.href); } catch { return false; } };
  const end = f => { d.close(); ed.focus(); ed.undoManager.transact(f); ed.nodeChanged(); touch(); };
  u.value = a?.getAttribute('href') || ''; w.value = words ? was : ''; u.focus(); u.oninput = () => { er.textContent = ''; u.removeAttribute('aria-invalid'); };
  $('.g', d).onclick = () => d.close(); if (a) $('.lnk', d).onclick = () => end(() => ed.dom.remove(a, true));
  $('form', d).onsubmit = e => {
    e.preventDefault(); const h = full(u.value.trim()), x = w.value.trim();
    if (!h || !ok(h)) { er.textContent = u.value.trim() ? 'This is not a complete address. Example: https://www.nseindia.com' : 'Enter the link address.'; u.setAttribute('aria-invalid', 'true'); return u.focus(); }
    end(() => {
      if (a) { ed.dom.setAttrib(a, 'href', h); if (words && x && x !== was) a.textContent = x; }
      else if (!words || (was && x === was)) ed.execCommand('mceInsertLink', false, h);
      else ed.insertContent(ed.dom.createHTML('a', { href: h }, ed.dom.encode(x || u.value.trim())));
    });
  };
}

/* the HTML of the whole text */
function codebox(ed) {
  const d = popup('src', 'HTML', 'Paste a template or edit the code. Anything unsafe is removed when you save.', '<textarea spellcheck="false" aria-label="HTML"></textarea><footer><button type="button" class="btn g">Cancel</button><button type="button" class="btn">Use this HTML</button></footer>', ed), t = $('textarea', d);
  t.value = ed.getContent({ source_view: true }); t.focus(); t.setSelectionRange(0, 0); t.scrollTop = 0; $('.g', d).onclick = () => d.close();
  $('footer .btn:last-child', d).onclick = () => { const v = t.value; d.close(); ed.focus(); ed.undoManager.transact(() => ed.setContent(v)); ed.selection.setCursorLocation(); ed.nodeChanged(); touch(); };
}
