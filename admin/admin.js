// Адмінка SetUp: редактор тексту, завантаження зображень, лічильники SEO, повторювані поля, сортування перетягуванням
(function () {
  const CSRF = document.querySelector('meta[name=csrf]')?.content || '';
  const toast = (t) => { const d = document.createElement('div'); d.className = 'toast'; d.textContent = t; document.body.appendChild(d); setTimeout(() => d.remove(), 3500); };

  async function upload(file) {
    const fd = new FormData(); fd.append('file', file); fd.append('csrf', CSRF);
    const r = await fetch('/admin/upload.php', { method: 'POST', body: fd, credentials: 'same-origin' });
    const j = await r.json().catch(() => ({ error: 'Помилка завантаження' }));
    if (!r.ok || !j.url) throw new Error(j.error || 'Помилка завантаження');
    return j.url;
  }
  function pickFile() {
    return new Promise((res) => { const i = document.createElement('input'); i.type = 'file'; i.accept = 'image/*'; i.onchange = () => res(i.files[0]); i.click(); });
  }
  // кнопки «Завантажити» для обкладинок
  document.querySelectorAll('[data-upload]').forEach((b) => b.addEventListener('click', async () => {
    const input = document.querySelector(b.dataset.upload); const prev = document.getElementById(input.id.replace(/I$/, 'P').replace('In', 'Prev'));
    const f = await pickFile(); if (!f) return;
    b.disabled = true; b.textContent = 'Завантаження…';
    try { const url = await upload(f); input.value = url; if (prev) prev.innerHTML = '<img src="' + url + '" alt="">'; }
    catch (e) { toast(e.message); }
    b.disabled = false; b.textContent = 'Завантажити';
  }));

  // ---------- текстовий редактор ----------
  const ALLOWED = { P: 1, H2: 1, H3: 1, H4: 1, STRONG: 1, B: 1, EM: 1, I: 1, A: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, IMG: 1, BR: 1, DIV: 1, IFRAME: 1, FIGURE: 1, FIGCAPTION: 1, TABLE: 1, TR: 1, TD: 1, TH: 1, TBODY: 1, THEAD: 1 };
  function clean(html) {
    const t = document.createElement('template'); t.innerHTML = html;
    t.content.querySelectorAll('script,style,meta,link,o\\:p').forEach((n) => n.remove());
    t.content.querySelectorAll('*').forEach((n) => {
      for (const a of [...n.attributes]) if (!['href', 'src', 'alt', 'title', 'target', 'rel', 'allowfullscreen', 'loading', 'class'].includes(a.name) || (a.name === 'class' && !/^(vid)$/.test(a.value))) n.removeAttribute(a.name);
      if (n.tagName === 'A' && /^javascript:/i.test(n.getAttribute('href') || '')) n.removeAttribute('href');
      if (!ALLOWED[n.tagName]) n.replaceWith(...n.childNodes);
    });
    // b/i → strong/em; текст верхнього рівня — в абзаци
    t.content.querySelectorAll('b,i').forEach((n) => { const r = document.createElement(n.tagName === 'B' ? 'strong' : 'em'); r.append(...n.childNodes); n.replaceWith(r); });
    const BLOCK = /^(P|H2|H3|H4|UL|OL|BLOCKQUOTE|DIV|FIGURE|TABLE|IFRAME)$/; let para = null;
    [...t.content.childNodes].forEach((n) => {
      const inline = n.nodeType === 3 ? n.textContent.trim() !== '' : n.nodeType === 1 && !BLOCK.test(n.tagName);
      if (inline) { if (!para) { para = document.createElement('p'); n.before(para); } para.appendChild(n); }
      else { para = null; if (n.nodeType === 3) n.remove(); }
    });
    t.content.querySelectorAll('div:not(.vid)').forEach((n) => { const p = document.createElement('p'); p.append(...n.childNodes); n.replaceWith(p); });
    return t.innerHTML.replace(/<(p|div)>\s*(<br>)?\s*<\/\1>/g, '').trim();
  }
  document.querySelectorAll('.rte').forEach((ed) => {
    const area = ed.querySelector('.area'), src = ed.querySelector('.src'), out = ed.querySelector('textarea[name]');
    document.execCommand('defaultParagraphSeparator', false, 'p');
    const sync = () => { out.value = ed.classList.contains('code') ? src.value : clean(area.innerHTML); };
    area.addEventListener('input', sync);
    area.addEventListener('paste', (e) => {
      const h = e.clipboardData.getData('text/html');
      if (h) { e.preventDefault(); document.execCommand('insertHTML', false, clean(h)); }
    });
    area.addEventListener('drop', async (e) => {
      const f = [...(e.dataTransfer?.files || [])].find((x) => x.type.startsWith('image/')); if (!f) return;
      e.preventDefault(); try { const url = await upload(f); document.execCommand('insertHTML', false, '<p><img src="' + url + '" alt=""></p>'); sync(); } catch (er) { toast(er.message); }
    });
    ed.querySelectorAll('.tb button').forEach((b) => b.addEventListener('mousedown', (e) => e.preventDefault()));
    ed.querySelectorAll('.tb button').forEach((b) => b.addEventListener('click', async () => {
      const c = b.dataset.cmd;
      if (c === 'html') {
        if (ed.classList.toggle('code')) { src.value = clean(area.innerHTML).replace(/<\/(p|h2|h3|ul|ol|blockquote|li)>/g, '</$1>\n'); b.classList.add('on'); }
        else { area.innerHTML = src.value; b.classList.remove('on'); }
        sync(); return;
      }
      if (ed.classList.contains('code')) return;
      area.focus();
      if (c === 'createLink') { const u = prompt('Адреса посилання (https://…)'); if (u) { document.execCommand('createLink', false, u); if (!u.startsWith('/') && !u.includes('setup.org.ua')) { const s = window.getSelection(); const a = s.anchorNode?.parentElement?.closest('a'); if (a) { a.target = '_blank'; a.rel = 'noopener'; } } } }
      else if (c === 'image') { const f = await pickFile(); if (f) { try { const url = await upload(f); document.execCommand('insertHTML', false, '<p><img src="' + url + '" alt=""></p>'); } catch (er) { toast(er.message); } } }
      else if (c === 'video') { const u = prompt('Посилання на YouTube'); const m = u && u.match(/(?:youtu\.be\/|v=|embed\/|shorts\/)([\w-]{11})/); if (m) document.execCommand('insertHTML', false, '<div class="vid"><iframe src="https://www.youtube-nocookie.com/embed/' + m[1] + '" loading="lazy" allowfullscreen></iframe></div><p><br></p>'); else if (u) toast('Не схоже на посилання YouTube'); }
      else if (c === 'formatBlock') document.execCommand('formatBlock', false, '<' + b.dataset.arg + '>');
      else document.execCommand(c, false, null);
      sync();
    }));
    ed.closest('form')?.addEventListener('submit', sync);
    out.value = out.value || '';
  });
  // попередження про незбережені зміни
  document.querySelectorAll('form.editor-wrap, #cform').forEach((f) => {
    let dirty = false; f.addEventListener('input', () => (dirty = true)); f.addEventListener('submit', () => (dirty = false));
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  // ---------- лічильники символів і передперегляд Google ----------
  document.querySelectorAll('[data-count]').forEach((i) => {
    const max = +i.dataset.count, c = document.createElement('div'); c.className = 'cnt'; i.after(c);
    const upd = () => { const n = (i.value || i.placeholder || '').length; c.textContent = (i.value ? '' : 'за замовчуванням: ') + n + ' / ' + max; c.classList.toggle('over', n > max); };
    i.addEventListener('input', upd); upd();
  });
  document.querySelectorAll('.gprev [data-for]').forEach((s) => {
    const form = s.closest('form') || document;
    const own = document.querySelector('[name="' + s.dataset.for + '"]'); const fb = s.dataset.fallback ? document.querySelector('[name="' + s.dataset.fallback + '"]') : null;
    const upd = () => {
      let v = own?.value.trim();
      if (!v && fb) v = (s.dataset.prefix || '') + fb.value.trim() + (s.dataset.suffix || '');
      if (!v && s.dataset.default) v = s.dataset.default;
      if (!v && s.dataset.for === 'seo_desc') v = (document.querySelector('.rte .area')?.innerText || '').replace(/\s+/g, ' ').trim();
      const lim = s.classList.contains('gt') ? 62 : 158; s.textContent = v.length > lim ? v.slice(0, lim - 1) + '…' : v || '—';
    };
    [own, fb].forEach((x) => x && x.addEventListener('input', upd)); document.querySelector('.rte .area')?.addEventListener('input', upd); upd();
  });

  // ---------- повторювані поля ----------
  document.addEventListener('click', (e) => {
    const rm = e.target.closest('[data-rm]'); if (rm) { const it = rm.closest('.repi'); if (it.parentElement.children.length > 1) it.remove(); else it.querySelectorAll('input:not([type=radio]),textarea').forEach((x) => (x.value = '')); return; }
    const add = e.target.closest('[data-add]'); if (add) { const box = document.querySelector(add.dataset.add); const c = box.lastElementChild.cloneNode(true); c.querySelectorAll('input,textarea').forEach((x) => (x.value = '')); box.appendChild(c); c.querySelector('input')?.focus(); return; }
    const addq = e.target.closest('[data-addq]'); if (addq) {
      const box = document.querySelector(addq.dataset.addq); const i = Date.now() % 100000;
      const d = document.createElement('div'); d.className = 'repi quizq';
      d.innerHTML = '<input name="qq[' + i + ']" placeholder="Питання">' + [0, 1, 2, 3].map((j) => '<label class="qopt"><input type="radio" name="qa[' + i + ']" value="' + j + '"' + (j ? '' : ' checked') + '><input name="qo[' + i + '][]" placeholder="Варіант ' + (j + 1) + '"></label>').join('') + '<button type="button" class="lnk" data-rm>✕ прибрати питання</button>';
      box.appendChild(d); d.querySelector('input').focus();
    }
  });

  // ---------- сортування перетягуванням ----------
  window.sortableCards = function (sel, url, act) {
    const box = document.querySelector(sel); if (!box) return; let drag = null, moved = false;
    box.addEventListener('dragstart', (e) => { drag = e.target.closest('[data-id]'); drag.classList.add('dragging'); moved = false; });
    box.addEventListener('dragend', async () => {
      drag.classList.remove('dragging'); if (!moved) return;
      const fd = new FormData(); fd.append('csrf', CSRF); fd.append('act', act || 'sort');
      [...box.querySelectorAll('[data-id]')].forEach((el, i) => { fd.append('order[]', el.dataset.id); const no = el.querySelector('.no'); if (no) no.textContent = i + 1; });
      const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }); toast(r.ok ? 'Порядок збережено' : 'Не вдалося зберегти порядок');
    });
    box.addEventListener('dragover', (e) => {
      e.preventDefault(); const over = e.target.closest('[data-id]'); if (!over || over === drag) return;
      const r = over.getBoundingClientRect(); const after = box.classList.contains('ccards') ? e.clientX > r.left + r.width / 2 : e.clientY > r.top + r.height / 2;
      over.parentNode.insertBefore(drag, after ? over.nextSibling : over); moved = true;
    });
    box.addEventListener('click', (e) => { if (moved) { e.preventDefault(); moved = false; } }, true);
  };
})();
