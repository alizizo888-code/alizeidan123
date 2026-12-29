/* «عميل رقم» (علي 2026-12-27): رقم لكل عميل + اتصال وتثبيت من القايمة + علامات + تحويل لطلب + كارت نية الطلب وقرار البوت + مصدر العميل.
 * بيركب فوق شاشة المركز من غير ما يلمسها: الاسم الحقيقي في القاعدة زي ما هو، و«عميل 12» بيتعرض للفريق بس. */
(function () {
  'use strict';
  if (typeof S === 'undefined' || typeof API === 'undefined' || !API.req || !document.getElementById('list')) return;
  const OX = (window.MWC_WS || 'oxygen') === 'oxygen';   // الترقيم والطلبات لأكسجين بس؛ الحسابات التانية: اتصال وتثبيت ونسخ
  const N = {rows: {}, since: 0, flags: {money: 'عليه فلوس', work: 'محتاج شغل', ban: 'ممنوع التعامل'}, svc: {}, edit: false, owner: false, ready: false, seen: {}};
  const FC = {money: '#b45309', work: '#0369a1', ban: '#b91c1c'}, post = (p, b) => API.req('POST', '/num/' + p, b || {});
  const row = c => (c && N.rows[c.contact_id]) || null, noOf = c => (row(c) || {}).no || 0, lid = c => String(c.wa_id || '').startsWith('lid:');
  const PIN = '<svg class="ic" viewBox="0 0 24 24"><path d="M16 9V4h1V2H7v2h1v5a3 3 0 0 1-3 3v2h6v7l1 1 1-1v-7h6v-2a3 3 0 0 1-3-3z"/></svg>';
  const st = document.createElement('style');
  st.textContent = '#list .citem{padding-inline-end:6px}.nq{display:flex;flex-direction:column;gap:2px;flex:none}.nq button{width:38px;height:34px;border-radius:9px;display:grid;place-items:center;color:var(--muted)}.nq button .ic{width:19px}.nq button:hover{background:var(--panel3)}.nq .on{color:var(--accent)}'
    + '.nflag{font-size:11px;padding:1px 7px;border-radius:9px;color:#fff;white-space:nowrap;flex:none}.nsrc{font-size:11px;padding:1px 7px;border-radius:9px;white-space:nowrap;flex:none;border:1px solid var(--line);color:var(--muted)}.nsrc.ad{background:#7c2d12;color:#ffedd5;border-color:transparent}.nsrc.art{background:#14532d;color:#dcfce7;border-color:transparent}.nsrc.site{background:#1e3a8a;color:#dbeafe;border-color:transparent}'
    + '#nbar{display:flex;gap:6px;align-items:center;overflow-x:auto;padding:7px 10px;background:var(--panel);border-bottom:1px solid var(--line);flex:none}#nbar button{flex:none;min-height:38px;padding:6px 12px;border-radius:10px;background:var(--panel2);font-size:14px;display:flex;gap:6px;align-items:center}#nbar button .ic{width:17px}#nbar .ph{direction:ltr;font-weight:600}#nbar .nnm{flex:none;max-width:46vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:15px}@media(min-width:761px){#nbar .nnm{display:none}}body:has(#ninline) #fabRR{display:none}#nbar .go{background:var(--accent);color:#111b21;font-weight:600}'
    + '.ncard{background:var(--panel2);color:var(--text);border:1px solid var(--line);border-radius:14px;padding:12px 14px}.ncard b{display:block;font-size:16px;line-height:1.5}.ncard p{margin:2px 0 10px;color:var(--muted);font-size:14px;line-height:1.6;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}.ncard .bt{display:flex;gap:8px;flex-wrap:wrap}.ncard .bt button{flex:1 1 96px;min-height:44px;border-radius:11px;padding:8px 10px;font-weight:600;background:var(--panel3)}.ncard .bt .y{background:var(--accent);color:#111b21}.ncard .bt .x{background:#b91c1c;color:#fff}'
    + '#nfloat{position:fixed;z-index:70;top:calc(10px + env(safe-area-inset-top));inset-inline:10px;margin:auto;max-width:460px;box-shadow:0 10px 30px rgba(0,0,0,.45);border-radius:14px}#nfloat .hit{display:block;width:100%;text-align:right}#ninline{padding:8px 10px;background:var(--panel);flex:none}'
    + '.nform label{display:block;font-size:13.5px;color:var(--muted);margin:10px 0 4px}.nform .two{display:grid;grid-template-columns:1fr 1fr;gap:10px}.nf{display:flex;flex-wrap:wrap;gap:8px}.nf button{min-height:42px;padding:7px 14px;border-radius:10px;background:var(--panel3)}.nf button[aria-pressed=true]{color:#fff;font-weight:600}.nerr{color:var(--danger);font-size:13.5px;min-height:20px;margin-top:8px}.nrow{display:flex;gap:10px;align-items:center;padding:9px 0;border-bottom:1px solid var(--line)}';
  document.head.append(st);

  /* ---------- الاسم والصورة: «عميل 12 · أم خالد» ---------- */
  const name0 = window.nameOf, av0 = window.avatar, bare = c => (c.name || c.push_name || '').trim();
  window.nameOf = c => { const n = c && !isReports(c) && noOf(c); return n ? 'عميل ' + n + (bare(c) ? ' · ' + bare(c) : '') : name0(c); };
  window.avatar = (c, cls = '') => { const n = c && !c.avatar && !isReports(c) && noOf(c); return n ? `<div class="av ${cls}" style="background:${colorFor(c.wa_id)};font-size:${n > 999 ? 13 : 16}px">${n}</div>` : av0(c, cls); };

  /* ---------- جه منين: إعلان ممول / مقال / موقع / خرائط / حملة / مباشر ---------- */
  function src(c) {
    const s = String(c.source || ''), u = String(c.source_url || '');
    if (/إعلان|ممول|google ads|gclid/i.test(s + u)) return ['ad', '📢 إعلان ممول'];
    if (/مقال/.test(s)) return ['art', '📄 مقال'];
    if (/^حملة|ترويج/.test(s)) return ['', '📣 حملتنا'];
    if (/خرائط/.test(s)) return ['', '🗺️ خرائط'];
    if (/سناب|تيك|انستا|فيسبوك|يوتيوب/.test(s)) return ['', '📱 سوشيال'];
    if (/موقع|\.com|oxygen11|أكسجين —|متقن —/.test(s + u)) return ['site', '🌐 الموقع'];
    return s ? ['', '💬 مباشر'] : null;
  }

  /* ---------- القايمة: زر اتصال وتثبيت، والعلامات والمصدر ---------- */
  const flagsHTML = r => (r && r.flags || []).map(f => `<span class="nflag" style="background:${FC[f]}">${esc(N.flags[f] || f)}${f === 'money' && r.amt ? ' ' + r.amt : ''}</span>`).join('');
  const call = c => { if (lid(c)) return toast('رقم العميل ده مخفي في واتساب — عدّل الجوال الأول'); location.href = 'tel:+' + c.wa_id; };
  const list0 = window.renderList;
  window.renderList = function () {
    list0.apply(this, arguments);
    document.querySelectorAll('#list .citem').forEach(e => {
      const c = S.chats.get(+e.dataset.id); if (!c || isReports(c)) return; const r = row(c), s = src(c), t2 = e.querySelector('.t2');
      if (t2) { const pv = t2.querySelector('.pv'); const x = document.createElement('template'); x.innerHTML = flagsHTML(r) + (s ? `<span class="nsrc ${s[0]}">${s[1]}</span>` : ''); (pv || t2.lastChild).after(x.content); }
      const q = document.createElement('div'); q.className = 'nq'; q.innerHTML = `<button data-q="call" aria-label="اتصال" title="اتصال">${ICON.phone}</button><button data-q="pin" class="${c.pinned ? 'on' : ''}" aria-pressed="${!!c.pinned}" aria-label="تثبيت" title="تثبيت">${PIN}</button>`;
      q.onclick = ev => { ev.stopPropagation(); const b = ev.target.closest('button'); if (!b) return; if (b.dataset.q === 'call') call(c); else { setChat(c.id, {pinned: c.pinned ? 0 : 1}); toast(c.pinned ? 'اتثبت فوق 📌' : 'اتشال التثبيت'); } };
      e.append(q);
    });
  };
  const vis0 = window.visibleChats;
  window.visibleChats = function () {
    const L = vis0.apply(this, arguments), f = String(S.filter || ''), q = String(S.q || '').trim().replace(/[٠-٩]/g, d => d.charCodeAt(0) - 1632), m = q.match(/^(?:عميل\s*(?:رقم)?\s*#?|#)\s*(\d+)$/);
    if (m) return [...S.chats.values()].filter(c => noOf(c) === +m[1] && (!S.curAcc || +c.account_id === +S.curAcc)).sort((a, b) => b.last_ts - a.last_ts);
    if (f.startsWith('n:')) return L.filter(c => ((row(c) || {}).flags || []).includes(f.slice(2)));
    if (/^\d{1,5}$/.test(q)) L.sort((a, b) => (noOf(b) === +q) - (noOf(a) === +q));
    return L;
  };
  const fil0 = window.renderFilters;
  window.renderFilters = function () {
    fil0.apply(this, arguments); const F = document.getElementById('filters'); if (!F || !OX) return;
    const x = document.createElement('template'); x.innerHTML = Object.keys(N.flags).map(k => `<button class="chip ${S.filter === 'n:' + k ? 'on' : ''}" data-nf="${k}">${esc(N.flags[k])}</button>`).join('') + '<button class="chip" data-nf="*">🔢 أرقام العملاء</button>'; F.append(x.content);
    F.querySelectorAll('[data-nf]').forEach(b => b.onclick = async () => { const k = b.dataset.nf; if (k === '*') return manager(); S.filter = S.filter === 'n:' + k ? 'all' : 'n:' + k; window.renderFilters(); window.renderList(); if (S.filter !== 'all') { await find({flag: k}); window.renderList(); } });
  };
  async function find(b) { try { const r = await post('find', b); r.chats.forEach(c => { if (!S.chats.has(c.id)) S.chats.set(c.id, c); }); return r.chats; } catch (e) { return []; } }
  let ft; const q0 = document.getElementById('q');
  q0 && q0.addEventListener('input', () => { clearTimeout(ft); const v = q0.value.trim(); if (v.length < 1) return; if (!OX) return; ft = setTimeout(async () => { const L = await find({q: v}); if (L.length && q0.value.trim() === v) window.renderList(); }, 350); });

  /* ---------- شريط العميل فوق المحادثة ---------- */
  const head0 = window.renderChatHead;
  window.renderChatHead = function () {
    head0.apply(this, arguments); const c = S.chats.get(S.curChat), H = document.getElementById('chead'); document.getElementById('nbar')?.remove(); if (!c || !H || isReports(c)) return inline();
    const r = row(c), s = src(c), b = document.createElement('div'); b.id = 'nbar';
    b.innerHTML = `<b class="nnm">${esc(nameOf(c))}</b>` + (lid(c) ? '' : `<button class="ph" data-n="copy" title="نسخ الرقم">${ICON.copy}${esc(localPhone(c.wa_id))}</button>`) + `<button data-n="call">${ICON.phone}اتصال</button>${OX && can('chat_send') ? '<button class="go" data-n="order">🧾 حوّله لطلب</button>' : ''}${lid(c) ? '' : '<button data-n="wa">واتساب الجوال</button>'}${OX && can('contacts_edit') ? '<button data-n="edit">✏️ تعديل وعلامات</button>' : ''}${flagsHTML(r)}${s ? `<span class="nsrc ${s[0]}" title="${esc(c.source)}">${s[1]}</span>` : ''}`;
    H.after(b); b.onclick = e => { const k = e.target.closest('[data-n]')?.dataset.n; if (k === 'copy') copy(localPhone(c.wa_id)); else if (k === 'call') call(c); else if (k === 'order') order(c); else if (k === 'wa') openWA(c); else if (k === 'edit') edit(c); };
    inline();
  };
  const menu0 = window.menu, cm0 = window.chatMenu; let mc = null;
  window.chatMenu = function (id, ev) { mc = S.chats.get(id); try { return cm0(id, ev); } finally { mc = null; } };
  window.menu = function (items, ev) { const c = mc; if (c && !isReports(c)) items = [['📞 اتصال', () => call(c)], OX && can('chat_send') ? ['🧾 حوّله لطلب', () => order(c)] : null, OX && can('contacts_edit') ? ['✏️ رقم العميل والعلامات', () => edit(c)] : null, lid(c) ? null : ['🟢 افتح في واتساب الجوال', () => openWA(c)], null, ...items].filter((x, i, a) => x || (i && a[i - 1])); return menu0(items, ev); };

  /* ---------- واتساب الجوال، ولو مش موجود: المحادثة مفتوحة في المركز ---------- */
  async function openWA(c) {
    if (S.chats.has(c.id) && S.curChat !== c.id) openChat(c.id);
    if (lid(c)) return toast('رقمه مخفي في واتساب، فالمحادثة اتفتحت هنا');
    const u = 'whatsapp://send?phone=' + c.wa_id, P = (window.Capacitor && window.Capacitor.Plugins) || {}, no = () => toast('واتساب مش على الجهاز ده، فالمحادثة اتفتحت هنا');
    if (P.MqNative && P.MqNative.openUrl) { try { const r = await P.MqNative.openUrl({url: u}); if (r && r.ok === false) no(); } catch (e) { no(); } return; }
    if (/Android/i.test(navigator.userAgent)) { location.href = 'intent://send?phone=' + c.wa_id + '#Intent;scheme=whatsapp;S.browser_fallback_url=' + encodeURIComponent(location.origin + '/wa-center/?chat=' + c.id) + ';end'; return; }
    let left = false; const f = () => { if (document.hidden) left = true; }; document.addEventListener('visibilitychange', f); addEventListener('blur', () => { left = true; }, {once: true});
    const a = document.createElement('a'); a.href = u; document.body.append(a); a.click(); a.remove(); setTimeout(() => { document.removeEventListener('visibilitychange', f); if (!left) no(); }, 1800);
  }

  /* ---------- التعديل والعلامات ---------- */
  const fail = (m, e) => { const x = m.querySelector('.nerr'); if (x) x.textContent = e.message || String(e); };
  function edit(c) {
    const r = row(c) || {flags: [], amt: 0, note: '', no: 0}, F = new Set(r.flags);
    const m = modal('بيانات العميل', `<div class="nform"><div class="two"><div><label for="nno">رقم العميل</label><input id="nno" inputmode="numeric" value="${r.no || ''}"></div><div><label for="nph2">الجوال</label><input id="nph2" inputmode="tel" dir="ltr" value="${lid(c) ? '' : esc(localPhone(c.wa_id))}" ${lid(c) ? 'placeholder="05xxxxxxxx"' : ''}></div></div>
      <label for="nnm2">اللقب أو الوصف</label><input id="nnm2" value="${esc(bare(c))}" placeholder="مثلًا: أم خالد، الشوقية"><label>العلامات</label><div class="nf">${Object.keys(N.flags).map(k => `<button data-fl="${k}" aria-pressed="${F.has(k)}" style="${F.has(k) ? 'background:' + FC[k] : ''}">${esc(N.flags[k])}</button>`).join('')}</div>
      <div id="namt" class="${F.has('money') ? '' : 'hidden'}"><label for="nam">المبلغ اللي عليه (ر.س)</label><input id="nam" inputmode="decimal" value="${r.amt || ''}"></div><p id="nban" class="muted ${F.has('ban') ? '' : 'hidden'}" style="font-size:13px;margin:8px 0 0">ممنوع التعامل: البوت مش هيرد عليه، والحملات مش هتبعتله.</p>
      <label for="nnt">ملاحظة</label><input id="nnt" value="${esc(r.note)}"><div class="nerr" aria-live="polite"></div>${r.no ? '<button id="nskip" style="color:var(--danger);padding:8px 0">مش عميل (مورد أو معرفة) — شيله من الترقيم</button>' : ''}</div>`, '<button class="btn" id="nsv">حفظ</button><button class="btn ghost" data-close>إلغاء</button>');
    m.querySelectorAll('[data-fl]').forEach(b => b.onclick = () => { const k = b.dataset.fl; F.has(k) ? F.delete(k) : F.add(k); b.setAttribute('aria-pressed', F.has(k)); b.style.background = F.has(k) ? FC[k] : ''; $('#namt', m).classList.toggle('hidden', !F.has('money')); $('#nban', m).classList.toggle('hidden', !F.has('ban')); });
    const save = async x => { try { const j = await post('save', Object.assign({cid: c.contact_id}, x)); apply(c, j); m.remove(); toast('اتحفظ ✅'); } catch (e) { fail(m, e); } };
    $('#nsv', m).onclick = () => { const x = {name: $('#nnm2', m).value.trim(), note: $('#nnt', m).value, flags: [...F], amt: F.has('money') ? parseFloat($('#nam', m).value) || 0 : 0}, n = parseInt($('#nno', m).value, 10), p = $('#nph2', m).value.trim(); if (n) x.no = n; if (p && p !== localPhone(c.wa_id)) x.phone = p; save(x); };
    const sk = $('#nskip', m); if (sk) sk.onclick = () => save({skip: 1});
  }
  function apply(c, j) { N.rows[c.contact_id] = j.row; S.chats.forEach(x => { if (x.contact_id === c.contact_id) { if (j.name !== undefined) x.name = j.name; if (j.wa_id) x.wa_id = j.wa_id; if (j.bot) x.bot = j.bot; } }); redraw(); }
  const redraw = () => { window.renderList(); if (S.curChat) window.renderChatHead(); };

  /* ---------- تحويل لطلب في السستم ---------- */
  async function order(c) {
    let k; try { k = await post('order', {cid: c.contact_id, peek: 1}); } catch (e) { return toast(e.message, 5000); }
    const m = modal('تحويل لطلب — ' + esc(nameOf(c)), `<div class="nform">${k.open ? `<p style="margin:0 0 8px;color:var(--warn)">عنده طلب مفتوح رقم ${esc(k.open)}. لو كمّلت هيتسجل طلب تاني.</p>` : ''}<div class="two"><div><label for="osv">الخدمة</label><select id="osv">${Object.entries(N.svc).map(([a, b]) => `<option value="${a}">${esc(b)}</option>`).join('')}</select></div><div><label for="oq">العدد</label><input id="oq" inputmode="numeric" placeholder="1"></div></div>
      <label for="od">التفاصيل</label><input id="od" placeholder="سبليت 18، مش بيبرد"><label for="ot">الموعد</label><input id="ot" placeholder="أقرب وقت ممكن">${k.loc ? '<p class="muted" style="margin:10px 0 0">📍 اللوكيشن اللي بعته هيتحط في الطلب</p>' : ''}<label for="oa">العنوان${k.loc ? ' (اختياري)' : ''}</label><input id="oa" placeholder="الحي والشارع"><label for="on">ملاحظة للعمليات</label><input id="on"><div class="nerr" aria-live="polite"></div></div>`, '<button class="btn" id="ogo">سجّل الطلب</button><button class="btn ghost" data-close>إلغاء</button>');
    $('#ogo', m).onclick = async e => { const b = e.currentTarget; b.disabled = true; try { const j = await post('order', {cid: c.contact_id, chat: c.id, svc: $('#osv', m).value, qty: $('#oq', m).value, detail: $('#od', m).value, time: $('#ot', m).value, address: $('#oa', m).value, note: $('#on', m).value, again: k.open ? 1 : 0}); N.rows[c.contact_id] = j.row; m.remove(); hide(); redraw(); toast('اتسجل طلب رقم ' + j.number + ' ✅', 4000); } catch (x) { b.disabled = false; fail(m, x); } };
  }

  /* ---------- الكروت: نية الطلب، وقرار البوت. الاختيار بيقفل الكارت على طول ---------- */
  const chatOfRow = async (cid, r) => { let c = S.chats.get(r.card_chat); if (!c && r.no) { await find({q: 'عميل ' + r.no}); c = S.chats.get(r.card_chat); } return c || null; };
  const cardHTML = (c, r) => r.card === 'bot'
    ? `<div class="ncard" data-cid="${c.contact_id}"><b>🤖 البوت وقف مع ${esc(nameOf(c))}</b><p>رديت عليه بنفسك. تحب البوت يعمل إيه؟</p><div class="bt"><button class="y" data-d="resume">رجّع البوت</button><button class="x" data-d="stop">إيقاف نهائي</button><button data-d="ignore">طنّش</button></div></div>`
    : `<div class="ncard" data-cid="${c.contact_id}"><button class="hit" data-d="wa"><b>🛠 ${esc(nameOf(c))} عايز يطلب</b><p>${esc(r.card_txt || '')}</p></button><div class="bt"><button class="y" data-d="wa">افتح واتساب</button><button data-d="order">حوّله لطلب</button><button data-d="ignorecard">طنّش</button></div></div>`;
  const hide = () => document.getElementById('nfloat')?.remove();
  function wire(el, c) {
    el.onclick = async e => {
      const d = e.target.closest('[data-d]')?.dataset.d; if (!d) return; const old = N.rows[c.contact_id]; hide(); document.getElementById('ninline')?.remove();
      if (d === 'wa') { openWA(c); } if (d === 'order') return order(c);
      N.rows[c.contact_id] = Object.assign({}, old, {card: ''});
      const act = {wa: 'done', ignorecard: 'done'}[d] || d;
      try { const j = await post('decide', {cid: c.contact_id, do: act}); apply(c, j); const t = {resume: 'البوت رجع يرد عليه ✅', stop: 'البوت وقف معاه نهائي', ignore: 'سبته على حاله. لو كتب بعد يوم البوت هيرد عليه'}[act]; if (t) toast(t, 3500); }
      catch (x) { N.rows[c.contact_id] = old; toast(x.message, 5000); inline(); }
    };
  }
  /** جوه المحادثة المفتوحة: شريط فوق مربع الكتابة */
  /* سحب الكارت يمين أو شمال = طنّش (علي 2026-12-28) */
  function swipe(box) {
    const k = box.querySelector('.ncard'); if (!k) return; let x0 = 0, y0 = 0, dx = 0, on = false; k.style.touchAction = 'pan-y'; k.style.userSelect = 'none';
    k.addEventListener('touchstart', e => { e.stopPropagation(); x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; dx = 0; on = false; k.style.transition = 'none'; }, {passive: true});
    k.addEventListener('touchmove', e => { e.stopPropagation(); const x = e.touches[0].clientX - x0, y = e.touches[0].clientY - y0; if (!on && Math.abs(x) > 12 && Math.abs(x) > Math.abs(y)) on = true; if (on) { dx = x; k.style.transform = `translateX(${x}px)`; k.style.opacity = Math.max(.25, 1 - Math.abs(x) / 320); } }, {passive: true});
    const end = e => { e.stopPropagation(); if (!on) return; k.style.transition = 'transform .18s ease-out, opacity .18s'; if (Math.abs(dx) < 70) { k.style.transform = ''; k.style.opacity = ''; return; } k.style.transform = `translateX(${dx > 0 ? 110 : -110}%)`; k.style.opacity = 0; const b = k.querySelector('[data-d=ignore],[data-d=ignorecard]'); setTimeout(() => b && b.click(), 170); };
    k.addEventListener('touchend', end); k.addEventListener('touchcancel', end);
    k.addEventListener('click', e => { if (on && Math.abs(dx) > 12 && e.isTrusted) { e.preventDefault(); e.stopImmediatePropagation(); } }, true);
  }
  function inline() { document.getElementById('ninline')?.remove(); const c = S.chats.get(S.curChat), r = row(c); if (!c || !r || r.card !== 'bot' || !can('chat_send')) return; const d = document.createElement('div'); d.id = 'ninline'; d.innerHTML = cardHTML(c, r); document.getElementById('composer')?.before(d); wire(d, c); swipe(d); }
  async function float(cid, force) {
    const r = N.rows[cid]; if (!r || !r.card || !can('chat_send')) return; const k = cid + ':' + r.card_at; if (!force && N.seen[k]) return; N.seen[k] = 1; try { localStorage.setItem('mwc_nseen', JSON.stringify(Object.fromEntries(Object.entries(N.seen).slice(-200)))); } catch (e) {}
    const c = await chatOfRow(cid, r); if (!c || (r.card === 'bot' && S.curChat === c.id)) return; hide(); const d = document.createElement('div'); d.id = 'nfloat'; d.setAttribute('role', 'dialog'); d.innerHTML = cardHTML(c, r); document.body.append(d); wire(d, c); swipe(d);
  }

  /* ---------- صفحة أرقام العملاء: التصدير والشرايح والنسخ ---------- */
  async function give(j) { if (window.Capacitor && window.mwcOpenExt && (window.Capacitor.isNativePlatform ? window.Capacitor.isNativePlatform() : 0)) return window.mwcOpenExt(j.data, j.name); const b = await (await fetch(j.data)).blob(); download(URL.createObjectURL(b), j.name); }
  function manager() {
    const all = Object.values(N.rows), n = all.filter(r => r.no).length, cnt = f => all.filter(r => r.flags.includes(f)).length, due = all.reduce((a, r) => a + (r.flags.includes('money') ? r.amt : 0), 0);
    const m = modal('🔢 أرقام العملاء', `<div class="nform"><p style="margin:0">${n} عميل مرقّم · ${cnt('work')} محتاج شغل · ${cnt('money')} عليه فلوس${due ? ' (' + Math.round(due).toLocaleString('en') + ' ر.س)' : ''} · ${cnt('ban')} ممنوع</p>
      <div class="two"><div><label for="gf">العلامة</label><select id="gf"><option value="">كل العملاء</option>${Object.entries(N.flags).map(([a, b]) => `<option value="${a}">${esc(b)}</option>`).join('')}</select></div><div><label for="gq">آخر تواصل</label><select id="gq"><option value="">أي وقت</option><option value="7">من أكتر من أسبوع</option><option value="30">من أكتر من شهر</option><option value="90">من أكتر من 3 شهور</option></select></div></div>
      <label for="ga">الخط</label><select id="ga"><option value="">كل الخطوط</option>${S.accounts.map(a => `<option value="${a.id}">${esc(a.label)}</option>`).join('')}</select>
      ${N.owner ? '<div class="nf" style="margin-top:14px"><button data-x="xlsx">⬇️ Excel</button><button data-x="vcf">⬇️ جهات اتصال للجوال</button></div><p class="muted" style="font-size:13px">ملف جهات الاتصال: اختار الخط، وافتح الملف على جوال الخط ده، والأسماء هتظهر في الواتساب «عميل 12 · الاسم».</p>' : ''}
      ${can('leads') ? '<label for="gn">اعمل شريحة لنظام الرسائل</label><div class="row"><input id="gn" placeholder="اسم الشريحة، مثلًا: عملاء قدام مكة"><button class="btn" id="gs">حفظ</button></div><p class="muted" id="gc" style="font-size:13px"></p>' : ''}<div class="nerr" aria-live="polite"></div>${N.owner ? '<label>النسخ الاحتياطية</label><div id="gb" class="muted">بيحمّل…</div>' : ''}</div>`);
    const f = () => ({flag: $('#gf', m).value, quiet: $('#gq', m).value, acc: $('#ga', m).value});
    m.querySelectorAll('[data-x]').forEach(b => b.onclick = async () => { b.disabled = true; try { const j = await post('export', Object.assign({as: b.dataset.x}, f())); await give(j); toast('اتجهز ملف فيه ' + j.n + ' عميل ✅'); } catch (e) { fail(m, e); } b.disabled = false; });
    const count = async () => { const g = $('#gc', m); if (g) try { g.textContent = 'هتضم ' + (await post('segment', Object.assign({count: 1}, f()))).n + ' عميل. الممنوعين واللي طلبوا الإيقاف متشالين.'; } catch (e) { g.textContent = ''; } }; m.querySelectorAll('select').forEach(s => s.onchange = count); count();
    const gs = $('#gs', m); if (gs) gs.onclick = async () => { try { const j = await post('segment', Object.assign({name: $('#gn', m).value}, f())); toast('اتحفظت «' + j.tag + '» وفيها ' + j.n + ' عميل. هتلاقيها في التاجات وقت الحملة', 6000); } catch (e) { fail(m, e); } };
    const bk = async b => { const G = $('#gb', m); if (!G) return; try { const j = await post('backups', b || {}); if (j.restored !== undefined) { toast('رجعت أرقام ' + j.restored + ' عميل ✅'); N.since = 0; N.rows = {}; await pull(); } G.innerHTML = '<button class="btn ghost" data-b="now">نسخة الآن</button>' + (j.list.map(x => `<div class="nrow"><span class="grow">${esc(new Date(x.at * 1000).toLocaleString('ar-EG-u-nu-latn', {dateStyle: 'medium', timeStyle: 'short'}))} · ${x.n} عميل</span><button class="chip" data-b="${esc(x.k)}">استرجاع</button></div>`).join('') || '<p>لسه مفيش نسخ. أول نسخة بتتعمل لوحدها النهارده.</p>'); G.querySelectorAll('[data-b]').forEach(t => t.onclick = () => { if (t.dataset.b === 'now') return bk({now: 1}); if (t.dataset.sure) return bk({restore: t.dataset.b}); t.dataset.sure = 1; t.textContent = 'متأكد؟ اضغط تاني'; }); } catch (e) { G.textContent = e.message; } }; bk();
  }

  /* ---------- التحميل والتحديث ---------- */
  async function pull() {
    const j = await post('list', {since: N.since}), first = !N.ready; N.since = j.now; N.flags = j.flags; N.svc = j.svc; N.edit = j.edit; N.owner = j.owner; N.ready = true; let ch = first; const fresh = [];
    for (const [k, v] of Object.entries(j.rows)) { const o = N.rows[k]; if (JSON.stringify(o) !== JSON.stringify(v)) { ch = true; if (v.card && (!o || o.card !== v.card || o.card_at !== v.card_at)) fresh.push([+k, v]); } N.rows[k] = v; }
    if (ch) { if (first) window.renderFilters(); redraw(); }
    return {first, fresh: fresh.sort((a, b) => b[1].card_at - a[1].card_at)};
  }
  async function start() {
    if (!S.me || !S.since) return setTimeout(start, 400); if (!OX) return redraw();
    try { Object.assign(N.seen, JSON.parse(localStorage.getItem('mwc_nseen') || '{}')); } catch (e) {}
    const p = new URLSearchParams(location.search), want = +p.get('chat');
    try {
      const {fresh} = await pull(); let done = false;
      if (want) { let c = S.chats.get(want); if (!c) { try { c = await API.updateChat(want, {}); if (c && c.id) S.chats.set(c.id, c); } catch (e) {} } if (c) { if (S.curChat !== c.id) openChat(c.id); if (p.get('wa')) { if (window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.MqNative) { openWA(c); post('decide', {cid: c.contact_id, do: 'done'}).then(j => apply(c, j)).catch(() => {}); done = true; } else if (row(c) && row(c).card === 'order') { await float(c.contact_id, true); done = true; } } else if (row(c) && row(c).card) { inline(); done = true; } } if (p.get('wa') || p.get('ask')) history.replaceState(null, '', location.pathname + '?chat=' + want); }
      if (!done && fresh.length) float(fresh[0][0]);
    } catch (e) { console.warn('num', e.message); }
    const loop = async () => { if (!document.hidden && document.getElementById('login') === null) try { const {fresh} = await pull(); if (fresh.length) float(fresh[0][0]); } catch (e) {} setTimeout(loop, 12000); }; setTimeout(loop, 12000);
  }
  /* لينك المحادثة (/w/…) أو جوال عميل جوه أي رسالة: يفتح محادثته هنا على الواتس اللي كلّمنا عليه (علي 2026-12-28) */
  const link0 = window.linkify, ours = p => (S.accounts || []).some(a => String(a.phone || '').slice(-9) === p.slice(-9));
  if (typeof link0 === 'function') window.linkify = function (t) { return link0(t).replace(/(<a [\s\S]*?<\/a>)|(^|[^\d\/=.&#;])((?:\+?966|0)(5\d{8}))(?!\d)/g, (m, a, b, w, n) => a || ours(n) ? m : `${b}<a href="#" data-cust="966${n}">${w}</a>`); };
  async function goChat(id) { let c = S.chats.get(id); if (!c) { try { c = await API.updateChat(id, {}); if (c && c.id) S.chats.set(c.id, c); } catch (e) {} } if (c) openChat(c.id); else toast('المحادثة مش موجودة أو مش على أرقامك'); }
  document.addEventListener('click', async e => {
    const a = e.target.closest && e.target.closest('a[data-cust], a[href*="/w/"]'); if (!a) return; const m = a.href.match(/\/w\/(\d+)-[a-f0-9]{8}/), p = a.dataset.cust; if (!m && !p) return;
    e.preventDefault(); e.stopPropagation(); if (m) return goChat(+m[1]);
    const mine = L => L.filter(c => c.wa_id === p).sort((x, y) => (y.last_in_ts || y.last_ts || 0) - (x.last_in_ts || x.last_ts || 0))[0], c = mine([...S.chats.values()]) || mine(await find({q: '0' + p.slice(3)})); if (c) openChat(c.id); else toast('العميل ده لسه ما كلّمناش على أي واتس');
  }, true);
  start();
  window.MWCNum = {edit, order, openWA, manager, rows: N.rows};
})();
