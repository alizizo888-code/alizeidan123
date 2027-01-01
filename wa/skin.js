/* مركز الواتساب (علي 2026-12-28: «بيتوهني، خليه سهل») — مع skin.css. شاشة واحدة لكل حاجة: محادثات، عملاء، حملات، والمزيد. مفيش وظيفة اتشالت. */
(function () {
  if (window.__mwcSkin || typeof window.renderList !== 'function') return; window.__mwcSkin = 1;
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const no = a => +((String(a && a.label || '').match(/^واتس\s*(\d+)/) || [])[1] || 0), bare = l => String(l || '').replace(/^واتس\s*\d+\s*[·—-]\s*/, '');
  const acc = id => (S.accounts || []).find(a => +a.id === +id), lname = a => no(a) ? 'واتس ' + no(a) : (a ? a.label : ''), phone = () => innerWidth <= 760;
  const I = d => `<svg viewBox="0 0 24 24" aria-hidden="true">${d}</svg>`;
  const IC = {chats: I('<path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H9l-5 4V5a1 1 0 0 1 0-1z"/>'), leads: I('<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.4-4 3-6 6.500-6s6.100 2 6.500 6"/><path d="M16 5a3.500 3.500 0 0 1 0 6.500M18 14.500c2 .8 3.200 2.600 3.500 5.500"/>'), campaigns: I('<path d="M4 10v4h3l8 5V5l-8 5zM18.500 9a4 4 0 0 1 0 6"/>'), more: I('<path d="M4 7h16M4 12h16M4 17h16"/>'), down: I('<path d="M7 10l5 5 5-5"/>')};

  /* ---------- ورقة من تحت: كل اختيار باسمه ---------- */
  function sheet(title, groups) {
    $$('.sksheet').forEach(x => x.remove());
    const m = document.createElement('div'); m.className = 'modal sksheet'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-label', title); const acts = [];
    m.innerHTML = `<div class="skbox"><h2>${esc(title)}</h2>${groups.filter(g => g[1].length).map(g => (g[0] ? `<h3>${esc(g[0])}</h3>` : '') + g[1].map(x => { acts.push(x.go); return `<button data-i="${acts.length - 1}" class="${x.on ? 'on' : ''}">${x.ico || ''}<span><b>${esc(x.t)}</b>${x.s ? `<small class="${x.bad ? 'bad' : ''}">${esc(x.s)}</small>` : ''}</span>${x.n ? `<i class="bdg">${x.n}</i>` : (x.on ? '<i class="ok">✓</i>' : '')}</button>`; }).join('')).join('')}</div>`;
    document.body.append(m); m.onclick = e => { const b = e.target.closest('[data-i]'); if (b) { const f = acts[+b.dataset.i]; m.remove(); setTimeout(() => f(e), 0); } else if (e.target === m) m.remove(); };
  }

  /* ---------- الأرقام: زرار واحد فوق ---------- */
  const ST = {open: 'متصل', qr: 'محتاج مسح QR', connecting: 'بيتصل', close: 'مفصول', error: 'خطأ في الربط', refused: 'مفصول', not_configured: 'محتاج إعداد'};
  const isC = c => c.status !== 'auto' && (c.last_in_ts > 0 || !String(c.source || '').startsWith('حملة'));
  const un = id => [...S.chats.values()].filter(c => c.unread && !c.archived && isC(c) && (!id || +c.account_id === +id)).length;
  const lines = () => (S.accounts || []).filter(a => a.active && a.phone).sort((a, b) => (a.status !== 'open') - (b.status !== 'open') || (no(a) || 99) - (no(b) || 99));
  function pick() {
    const go = id => () => { S.curAcc = id; window.renderRail(); window.renderFilters(); window.renderList(); };
    sheet('تشوف محادثات أنهي رقم؟', [['', [{t: 'كل الأرقام', s: 'كل المحادثات في مكان واحد', on: !S.curAcc, go: go(0), ico: '<em class="no">∑</em>'}, ...lines().map(a => ({t: lname(a) + (no(a) ? ' · ' + bare(a.label) : ''), s: localPhone(a.phone) + ' · ' + (ST[a.status] || a.status), bad: a.status !== 'open', on: +S.curAcc === +a.id, n: un(a.id), go: go(+a.id), ico: `<em class="no" style="background:${esc(a.color)};color:#111">${no(a) || '•'}</em>`}))]],
      ['', can('accounts') ? [{t: 'إضافة رقم', go: () => openSettings('accounts', 'new'), ico: '<em class="no">+</em>'}] : []]]);
  }
  window.renderAccHead = function () {
    const a = S.curAcc ? acc(S.curAcc) : null, T = $('#accTitle'); if (!T) return; const off = lines().filter(x => x.status !== 'open' && no(x) && no(x) < 8).length;
    T.innerHTML = `<button id="skpick" aria-haspopup="dialog">${esc(a ? lname(a) : 'كل الأرقام')}${IC.down}</button>`; $('#skpick').onclick = pick;
    $('#accSub').textContent = a ? bare(a.label) + ' · ' + localPhone(a.phone) + (a.status !== 'open' ? ' · ' + (ST[a.status] || a.status) : '') : (off ? off + ' رقم مفصول' : ''); $('#accSub').classList.toggle('bad', !!(a ? a.status !== 'open' : off));
  };

  /* ---------- التنقل: 4 أماكن بأساميها ---------- */
  const NAV = [['chats', 'المحادثات'], ['leads', 'العملاء'], ['campaigns', 'الحملات']];
  window.renderRail = function () {
    const V = k => (typeof VIEWS !== 'undefined' ? VIEWS : []).find(v => v[0] === k), cur = S.view || 'chats', L = NAV.filter(n => V(n[0]) && can(V(n[0])[3])), n = un(0);
    $('#rail').innerHTML = L.map(x => `<button class="nv ${cur === x[0] ? 'on' : ''}" data-v="${x[0]}" ${cur === x[0] ? 'aria-current="page"' : ''}>${IC[x[0]]}<span>${x[1]}</span>${x[0] === 'chats' && n ? `<i class="bdg">${n > 99 ? '99+' : n}</i>` : ''}</button>`).join('') + `<button class="nv ${L.some(x => x[0] === cur) ? '' : 'on'}" data-v="more">${IC.more}<span>المزيد</span></button>`;
    $$('#rail .nv').forEach(b => b.onclick = () => b.dataset.v === 'more' ? more() : setView(b.dataset.v)); window.renderAccHead();
  };
  function more() {
    const e = k => `<em>${k}</em>`, V = (k, t, s, i) => { const v = VIEWS.find(x => x[0] === k); return v && can(v[3]) ? [{t, s, ico: e(i), on: S.view === k, go: () => setView(k)}] : []; };
    const B = (id, t, s, i) => { const b = $(id); return b && b.style.display !== 'none' ? [{t, s, ico: e(i), go: () => b.click()}] : []; }, light = document.body.classList.contains('light');
    const ws = $$('#wsbar button').filter(b => !b.classList.contains('on')).map(b => ({t: b.textContent.trim(), ico: e('🔁'), go: () => b.click()}));
    sheet('المزيد', [
      ['المتابعة', [...V('center', 'مركز المدير', 'مين محتاج رد وحالة الأرقام', '🎯'), ...B('#btnCL', 'المكالمات والتليفونات', 'المكالمات والتحويلات، وكود ربط التليفون', '📞'), ...B('#btnCM', 'التعليقات', 'تعليقات المنصات والرد عليها', '💬'), ...(window.mwcAgent ? [{t: 'المساعد', s: 'تحكّم في الرد الآلي بالكلام', ico: e('🤖'), go: () => window.mwcAgent()}] : [])]],
      ['الإرسال والنشر', [...B('#btnRR', 'الرسايل الصوتية', 'اكتب أو سجّل، وابعتها لأي عميل', '🎙️'), ...B('#btnSM', 'الستوري والمنصات', '', '🖼️'), ...V('maps', 'سحب أرقام من الخرائط', '', '🗺️')]],
      ['الحسابات', ws],
      ['الإعدادات', [...(window.mwcLex ? [{t: 'المعجم والفهم', s: 'الكلمات اللي البوت بيفهمها واللي اتعلمها', ico: e('🧠'), go: () => window.mwcLex()}] : []), ...B('#btnNotif', 'الإشعارات والصوت', '', '🔔'), {t: light ? 'الوضع الليلي' : 'الوضع النهاري', ico: e(light ? '🌙' : '☀️'), go: () => { document.body.classList.toggle('light'); try { localStorage.setItem('mwc_theme', light ? 'dark' : 'light'); } catch (x) {} }}, ...V('logs', 'السجلات', '', '📜'), ...($('#btnSettings') && !$('#btnSettings').classList.contains('hidden') ? [{t: 'إعدادات المركز', s: 'الأرقام والمستخدمين والبوت', ico: e('⚙️'), go: () => openSettings('accounts')}] : [])]]]);
  }

  /* ---------- الفلاتر: 3 بس، والباقي ورا «فلتر» ---------- */
  const fil0 = window.renderFilters, vis0 = window.visibleChats; let extra = [];
  window.visibleChats = function () { const L = vis0.apply(this, arguments); if (String(S.q || '').trim()) return L; return S.filter === 'cust' || S.filter === 'unread' ? L.filter(isC) : L; };
  window.renderFilters = function () {
    fil0.apply(this, arguments); const F = $('#filters'); if (!F) return;
    extra = $$('button', F).filter(b => !['all', 'unread'].includes(b.dataset.f)).map(b => ({t: b.textContent.trim(), on: b.classList.contains('on'), go: () => b.click()})); const sel = extra.find(x => x.on), n = un(S.curAcc);
    F.innerHTML = [['cust', 'العملاء'], ['unread', 'غير مقروءة' + (n ? ' ' + n : '')], ['all', 'الكل']].map(x => `<button class="chip ${S.filter === x[0] ? 'on' : ''}" aria-pressed="${S.filter === x[0]}" data-k="${x[0]}">${x[1]}</button>`).join('') + `<button class="chip ${sel ? 'on' : ''}" data-k="+">${sel ? esc(sel.t) : 'فلتر'}${IC.down}</button>`;
    $$('button', F).forEach(b => b.onclick = () => { if (b.dataset.k === '+') return sheet('فلتر المحادثات', [['', extra]]); S.filter = b.dataset.k; window.renderFilters(); window.renderList(); });
  };

  /* ---------- القايمة: اسم، آخر كلام، وعلى أنهي واتس ---------- */
  const from = c => { const s = String(c.source || ''); return /إعلان ممول/.test(s) ? 'إعلان ممول' : /تيك توك|tiktok/i.test(s) ? 'تيك توك' : /سناب/.test(s) ? 'سناب شات' : /إنست|انست/.test(s) ? 'إنستجرام' : /^حملة/.test(s) ? 'ترويج واتساب' : /بحث|مقال|مدون|blogger/i.test(s) ? 'مقالات' : /^واتساب مباشر|^$/.test(s) ? '' : s.replace(/^https?:\/\/(www\.)?/, '').slice(0, 26); };
  let show = 80, key = '';
  window.renderList = function () {
    const box = $('#list'), k = [S.filter, S.curAcc, S.q].join('|'); if (!box) return; if (k !== key) { key = k; show = 80; box.scrollTop = 0; } const L = window.visibleChats(), G = Object.fromEntries((S.config.labels || []).map(l => [l.name, l.color]));
    if (!L.length) { box.innerHTML = `<div class="empty">${S.q ? 'مفيش نتيجة. جرّب الرقم أو جزء من الاسم.' : S.filter === 'unread' ? 'كله مقروء 👍' : 'مفيش محادثات هنا'}</div>`; return; }
    box.innerHTML = L.slice(0, show).map(c => { const a = acc(c.account_id), nm = (c.name || c.push_name || '').trim() || nameOf(c), last = (S.msgs.get(c.id) || []).slice(-1)[0], tk = last && last.dir === 'out' && typeof TICKS !== 'undefined' ? `<span class="tick ${last.status}">${TICKS[last.status] || ''}</span>` : '';
      const by = [S.curAcc ? '' : lname(a), from(c), c.bot === 'off' ? 'البوت موقوف' : c.bot === 'ai' ? 'الذكاء بيرد' : ''].filter(Boolean).map(esc), lb = (c.labels || []).slice(0, 1).map(l => `<u style="--c:${esc(G[l] || '#889')}">${esc(l)}</u>`).join('');
      return `<div class="citem ${c.id === S.curChat ? 'on' : ''} ${c.unread ? 'unread' : ''}" data-id="${c.id}" role="button" tabindex="0">${avatar(c)}<div class="body"><div class="t1"><span class="nm ell">${esc(nm)}</span>${c.pinned ? '<span class="pin" title="مثبتة">📌</span>' : ''}<span class="tm">${fmtListTime(c.last_ts)}</span></div><div class="t2">${tk}<span class="pv ell">${esc(c.preview || '')}</span>${c.unread ? `<span class="bdg">${c.unread}</span>` : ''}</div>${by.length || lb ? `<div class="by ell">${lb}${by.join(' · ')}</div>` : ''}</div></div>`; }).join('') + (L.length > show ? `<button id="skmore">باقي ${L.length - show} محادثة</button>` : '');
    $$('.citem', box).forEach(e => { const id = +e.dataset.id; e.onclick = () => openChat(id); e.onkeydown = ev => { if (ev.key === 'Enter') openChat(id); }; e.oncontextmenu = ev => { ev.preventDefault(); window.chatMenu(id, ev); }; longPress(e, ev => window.chatMenu(id, ev)); });
    const b = $('#skmore'); if (b) b.onclick = () => { show += 120; window.renderList(); };
  };

  /* ---------- المحادثة: الاسم والرقم، اتصال، و⋮ فيها الباقي ---------- */
  const head0 = window.renderChatHead;
  window.renderChatHead = function () { const r = head0.apply(this, arguments), c = S.chats.get(S.curChat), s = $('#chead .grow .muted'), t = $('#chead .grow > div'); if (c && s) { const a = acc(c.account_id); s.innerHTML = `${esc(lname(a))} · <bdi dir="ltr">${esc(String(c.wa_id).startsWith('lid:') ? 'الرقم مخفي' : localPhone(c.wa_id))}</bdi>${from(c) ? ' · ' + esc(from(c)) : ''}`; if (t) t.textContent = (c.name || c.push_name || '').trim() || nameOf(c); } return r; };
  const cm = window.chatMenu;
  window.chatMenu = function (id, ev) {
    const inside = document.body.classList.contains('inchat') || S.curChat === id, m0 = window.menu;
    window.menu = function (items, e) {
      window.menu = m0; const L = items.filter(i => i && /تصنيف:/.test(i[0])).map(i => [i[0].replace('تصنيف: ', ''), i[1]]);
      let x = items.filter(i => i && !/تصنيف:/.test(i[0]) && !(inside && (/^💬 فتح/.test(i[0]) || (phone() && /^📞 اتصال/.test(i[0])) || /^🔀 تحويل/.test(i[0])))); if (L.length) x.push(['🏷️ التصنيف', () => m0(L, e)]);
      if (inside && phone()) x = [['#hRR', '🎙️ ردود جاهزة بالصوت'], ['#hSum', '📝 ملخص المحادثة'], ['#hAi', '🧠 الذكاء يتولى / يرجّعها'], ['#hTr', '🔀 تحويل المحادثة']].filter(([s]) => $(s)).map(([s, t]) => [t, () => setTimeout(() => $(s) && $(s).click(), 0)]).concat([null], x);
      return m0(x, e);
    };
    try { return cm(id, ev); } finally { window.menu = m0; }
  };

  const C = $('#composer'), T = $('#tbox');
  if (C && T && !$('#skpill')) { const p = document.createElement('div'); p.id = 'skpill'; T.before(p); p.append(...['#btnEmoji', '#tbox', '#btnQR', '#btnAttach'].map(s => $(s)).filter(Boolean)); T.placeholder = 'اكتب رسالة'; T.setAttribute('aria-label', 'اكتب رسالة'); }
  if ($('#btnNew')) { const b = document.createElement('button'); b.id = 'skfab'; b.title = 'محادثة جديدة'; b.setAttribute('aria-label', 'محادثة جديدة'); b.innerHTML = I('<path d="M12 5v14M5 12h14"/>'); b.onclick = () => $('#btnNew').click(); document.body.append(b); }
  const q = $('#q'); if (q) q.placeholder = 'ابحث باسم أو رقم';
  const tc = $('meta[name=theme-color]'), th = () => tc && (tc.content = document.body.classList.contains('light') ? '#ffffff' : '#0f171c'); th(); new MutationObserver(th).observe(document.body, {attributes: true, attributeFilter: ['class']});
  const go = () => { if (!S.filter || S.filter === 'all') S.filter = 'cust'; window.renderRail(); window.renderFilters(); window.renderList(); }, ready = () => typeof S !== 'undefined' && S.accounts && S.accounts.length && S.config;
  if (ready()) go(); else { const t = setInterval(() => { if (ready()) { clearInterval(t); go(); } }, 150); setTimeout(() => clearInterval(t), 60000); }
})();
