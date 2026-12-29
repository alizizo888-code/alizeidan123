/* 📞 شاشة سجل المكالمات (/calls/) */
(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s), esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const ls = (k, v) => { try { return v === undefined ? localStorage.getItem(k) || '' : localStorage.setItem(k, v); } catch (e) { return ''; } };
  const say = (t, ms = 3000) => { const e = $('#toast'); e.textContent = t; e.classList.add('show'); clearTimeout(e._t); e._t = setTimeout(() => e.classList.remove('show'), ms); };
  const CONF = {sure: '', likely: 'على الأغلب ', maybe: 'احتمال '}, DIR = {in: '↙ جاية', out: '↗ طالعة', miss: '✕ فايتة'};
  const S = {r: 'today', f: '', q: '', line: 0, from: '', to: '', n: 0, al: '', pg: 0, tab: {'#money': 'money', '#photos': 'photos', '#recs': 'recs', '#cc': 'cc'}[location.hash] || 'calls'}; let D = null;
  async function api(path, body) {
    const r = await fetch(window.MWC_API + path, {method: 'POST', credentials: 'same-origin', headers: {'Content-Type': 'application/json', 'X-MWC-Token': ls('mwc_token')}, body: JSON.stringify(body || {})});
    let j = null; try { j = await r.json(); } catch (e) {}
    if (r.status === 401 && path !== '/login') { login(); throw new Error('سجّل دخول الأول'); }
    if (!r.ok) throw new Error((j && j.message) || 'السيرفر ما ردش (' + r.status + ')'); return j;
  }
  const ymd = d => new Date(Date.now() + 3 * 36e5 - d * 864e5).toISOString().slice(0, 10);   // توقيت السعودية
  const range = () => ({today: [ymd(0), ymd(0)], yest: [ymd(1), ymd(1)], w: [ymd(6), ymd(0)], m: [ymd(29), ymd(0)], c: [S.from || ymd(0), S.to || ymd(0)]}[S.r]);
  const q = () => { const [from, to] = range(); return {from, to, f: S.f, q: S.q, line: S.line}; };
  const dur = s => s ? (s >= 60 ? Math.floor(s / 60) + 'د ' : '') + (s % 60) + 'ث' : '';
  const src = p => p.src ? (p.conf === 'sure' ? '' : CONF[p.conf]) + p.src : '';

  function login() {
    $('#devs').hidden = true;
    $('#main').innerHTML = `<form id="login"><h2>الدخول</h2><p class="muted">نفس اسمك ورقمك السري في مركز الواتساب.</p><div class="fld"><label for="ln">الاسم</label><input id="ln" autocomplete="username" value="${esc(ls('mwc_name'))}"></div><div class="fld"><label for="lp">الرقم السري</label><input id="lp" type="password" inputmode="numeric" autocomplete="current-password"></div><button class="btn">دخول</button></form>`;
    $('#login').onsubmit = async e => { e.preventDefault(); try { ls('mwc_name', $('#ln').value); const j = await api('/login', {pin: $('#lp').value, name: $('#ln').value}); ls('mwc_token', j.token); load(); } catch (x) { say(x.message, 5000); } };
  }
  async function load() {
    const me = ++S.n; if (!D) $('#main').innerHTML = '<p class="empty">بيحمّل المكالمات…</p>';
    try { if (S.tab === 'cc') { if (!window.MWCCC) throw new Error('حدّث الصفحة'); const j = await api('/calls/cc_state'); if (me !== S.n) return; D = j; window.MWCCC.draw(D); return; } const j = await (S.tab === 'recs' ? api('/calls/recs', {}) : S.tab === 'photos' ? api('/calls/photos', {album: S.al, page: S.pg}) : api(S.tab === 'money' ? '/calls/money' : '/calls/list', q())); if (me !== S.n) return; D = j; S.tab === 'recs' ? drawRecs() : S.tab === 'photos' ? drawPhotos() : S.tab === 'money' ? drawMoney() : draw(); } catch (e) { if (me === S.n && !D && !$('#login')) $('#main').innerHTML = `<div class="empty"><b>المكالمات ما اتحملتش</b>${esc(e.message)}<div class="btns" style="justify-content:center"><button class="btn g" id="again">جرّب تاني</button></div></div>`; else say(e.message, 5000); const a = $('#again'); if (a) a.onclick = load; }
  }
  const chip = (k, t) => `<button data-r="${k}" class="${S.r === k ? 'on' : ''}" aria-pressed="${S.r === k}">${t}</button>`;
  const chips = extra => `<div class="chips">${chip('today', 'النهارده')}${chip('yest', 'امبارح')}${chip('w', 'آخر 7 أيام')}${chip('m', 'آخر 30 يوم')}${chip('c', 'فترة تانية')}${extra || ''}</div>${S.r === 'c' ? `<div class="dates"><input type="date" id="d1" aria-label="من" value="${esc(D.from)}"><input type="date" id="d2" aria-label="إلى" value="${esc(D.to)}"></div>` : ''}`;
  const tabs = (owner, cc) => owner || cc ? `<div class="seg tabs">${[['calls', 'المكالمات'], ['cc', 'السنترال'], ...(owner ? [['money', 'التحويلات'], ['photos', 'الصور'], ['recs', 'التسجيلات']] : [])].map(([k, t]) => `<button data-t="${k}" class="${S.tab === k ? 'on' : ''}" aria-pressed="${S.tab === k}">${t}</button>`).join('')}</div>` : '';
  function bind() {
    document.querySelectorAll('[data-t]').forEach(b => b.onclick = () => { if (S.tab === b.dataset.t) return; S.tab = b.dataset.t; D = null; history.replaceState(null, '', S.tab === 'calls' ? location.pathname : '#' + S.tab); load(); });
    document.querySelectorAll('[data-r]').forEach(b => b.onclick = () => { S.r = b.dataset.r; load(); }); if ($('#d1')) $('#d1').onchange = $('#d2').onchange = () => { S.from = $('#d1').value; S.to = $('#d2').value; load(); };
  }
  const CUR = {SAR: 'ريال', EGP: 'جنيه', USD: 'دولار'}, cash = (a, c) => Number(a).toLocaleString('en-US', {maximumFractionDigits: 2}) + ' ' + (CUR[c] || c);
  function drawMoney() {
    const T = Object.entries(D.tot), rc = D.receipts || []; $('#devs').hidden = false;
    $('#main').innerHTML = tabs(true) + chips() + (T.length ? T.map(([c, t]) => `<section class="hero"><p class="big">وصل ${esc(cash(t.in, c))}</p><p class="sub">مؤكد من عملاء: ${esc(cash(t.cust, c))}. لسه مش مربوط: ${esc(cash(t.open, c))}.${t.out ? ' اتصرف: ' + esc(cash(t.out, c)) + '.' : ''}</p></section>`).join('') : '<section class="hero"><p class="big">مفيش تحويلات في الفترة دي</p><p class="sub">بتوصل من تطبيق التليفون بعد ما تشغّل «قراية إشعارات البنك» فيه.</p></section>')
      + (rc.length ? `<h2>إيصالات لسه ما اتقابلتش</h2><div class="list">${rc.map(x => `<a class="row" style="color:inherit;text-decoration:none" href="/wa-center/?chat=${x.chat}"><span class="g"><b>${esc(x.label)}${x.amt ? ' · ' + esc(cash(x.amt, x.cur)) : ''}</b><small>${esc(x.why)}</small></span><span class="e"><span class="ltr">${esc(x.at)}</span></span></a>`).join('')}</div><h2>كل التحويلات</h2>` : '') + (D.list.length ? `<div class="list" id="ml">${D.list.map((m, i) => `<button class="row" data-i="${i}"><span class="g"><b>${esc(cash(m.amt, m.cur))}${m.party ? ' · ' + esc(m.party) : ''}</b><small>${m.dir === 'out' ? 'مصروف' : m.cust ? (m.cust.sure ? '' : 'غالبًا ') + esc(m.cust.label) + ' (' + esc(m.cust.why) + ')' : m.st === 'not' ? 'مش من عميل' : 'لمين التحويل ده؟'}</small></span><span class="e">${m.dir === 'out' ? '<span class="tag">طالع</span>' : m.cust && m.cust.sure ? '<span class="tag work">مربوط</span>' : m.st === 'not' ? '<span class="tag">مش عميل</span>' : '<span class="tag ask">اربطه</span>'}<br><span class="ltr">${esc(m.at)}</span></span></button>`).join('')}</div>` : '') + (D.cut ? '<p class="muted">معروض آخر 1000 تحويل. صغّر الفترة.</p>' : '');
    bind(); if ($('#ml')) $('#ml').onclick = e => { const b = e.target.closest('[data-i]'); if (b) pay(D.list[+b.dataset.i]); };
  }
  function pay(m) {
    const g = m.cust && !m.cust.sure ? m.cust : null;
    const h = sheet(cash(m.amt, m.cur), `<p class="muted" style="margin:0">${[m.party && (m.dir === 'in' ? 'من ' : 'إلى ') + m.party, m.bank, m.acct && 'حساب آخره ' + m.acct, m.at].filter(Boolean).map(esc).join(' · ')}</p>
      ${m.dir === 'in' ? `${g ? `<div class="fld"><span>اقتراح: ${esc(g.why)}</span><button class="btn" id="yes">أيوه، من ${esc(g.label)}</button></div>` : ''}${m.cust && m.cust.sure ? `<div class="btns"><button class="btn g" id="open">افتح كارت ${esc(m.cust.label)}</button>${m.ord ? `<button class="btn r" id="undo">ارجع في دفع طلب ${esc(m.ord)}</button>` : ''}</div>` : ''}${m.ord ? '' : `
      <div class="fld"><label for="mc">${m.cust ? 'عميل تاني' : 'من أنهي عميل'}؟ جواله أو «عميل 12»</label><input id="mc"></div><div class="btns"><button class="btn${g ? ' g' : ''}" id="lk">اربطه</button><button class="btn g" id="no">مش من عميل</button></div>`}` : ''}`);
    const go = async b => { try { const r = await api('/calls/money_link', {id: m.id, ...b}); h.close(); say(r.order ? 'اتربط، وطلب ' + r.order + ' اتسجل مدفوع' : 'اتحفظ', 4000); load(); } catch (e) { say(e.message, 5000); } };
    if ($('#undo', h)) $('#undo', h).onclick = async () => { if (!confirm('الطلب ' + m.ord + ' هيرجع «مش مدفوع»، والتحويل هيبقى من غير عميل. تمام؟')) return; try { await api('/calls/money_undo', {id: m.id}); h.close(); say('رجع'); load(); } catch (e) { say(e.message, 5000); } };
    if ($('#yes', h)) $('#yes', h).onclick = () => go({st: 'cust', cust: m.cust.id}); if ($('#open', h)) $('#open', h).onclick = () => one(m.cust.id); if ($('#lk', h)) { $('#lk', h).onclick = () => go({st: 'cust', cust: $('#mc', h).value}); $('#no', h).onclick = () => go({st: 'not'}); }
  }
  function drawRecs() {
    $('#devs').hidden = false; const c = D.cfg;
    $('#main').innerHTML = tabs(true) + `<section class="hero"><p class="big">${c.on ? 'التسجيل شغال' : 'التسجيل مقفول'}</p><p class="sub">${c.on ? 'بيتحفظ بس لما اللي كلّم العميل يأكد إنه بلّغه. التسجيل بيتمسح بعد ' + c.days + ' يوم، إلا اللي تحفظه كدليل.' : 'لازم العميل يعرف إن المكالمة مسجلة. اقرا الشروط وشغّله.'}</p><div class="btns"><button class="btn g" id="rc">الإعدادات</button></div></section>`
      + (D.recs.length ? `<div class="list" id="rl">${D.recs.map((r, i) => `<button class="row" data-i="${i}"><span class="g"><b>${esc(r.label)}</b><small>${esc(r.note || (r.dir === 'out' ? 'طالعة' : 'جاية'))}${r.dur ? ' · ' + dur(r.dur) : ''}</small></span><span class="e">${r.hold ? '<span class="tag ask">دليل</span><br>' : ''}<span class="ltr">${esc(r.at)}</span></span></button>`).join('')}</div>` : '<p class="empty">لسه مفيش تسجيلات</p>');
    bind(); $('#rc').onclick = recCfg; if ($('#rl')) $('#rl').onclick = e => { const b = e.target.closest('[data-i]'); if (b) rec(D.recs[+b.dataset.i]); };
  }
  function recCfg() {
    const c = D.cfg, h = sheet('إعدادات التسجيل', `<div class="fld"><label for="rs">الجملة اللي تتقال في أول المكالمة</label><textarea id="rs" maxlength="300">${esc(c.say)}</textarea></div><div class="fld"><label for="rd">يتمسح بعد كام يوم</label><input id="rd" inputmode="numeric" value="${c.days}"></div>
      <label style="display:flex;gap:10px;align-items:flex-start"><input type="checkbox" id="ro" style="width:24px;min-height:24px;flex:none" ${c.on ? 'checked' : ''}><span>كل اللي بيكلم العملاء من عندي هيقول الجملة دي في أول المكالمة، والفنيين والموظفين عارفين إن مكالمات خط الشغل بتتسجل.</span></label><div class="btns"><button class="btn" id="rv">${c.on ? 'احفظ' : 'شغّل التسجيل'}</button>${c.on ? '<button class="btn r" id="rx">اقفل التسجيل</button>' : ''}</div>`);
    const go = async on => { try { await api('/calls/rec_cfg', {on, ok: $('#ro', h).checked, say: $('#rs', h).value, days: +$('#rd', h).value}); h.close(); say('اتحفظ'); load(); } catch (e) { say(e.message, 5000); } };
    $('#rv', h).onclick = () => $('#ro', h).checked ? go(1) : say('علّم على الموافقة الأول', 4000); if ($('#rx', h)) $('#rx', h).onclick = () => go(0);
  }
  function rec(r) {
    const h = sheet(r.label, `<p class="muted" style="margin:0"><span class="ltr">${esc(r.at)}</span>${r.dur ? ' · ' + dur(r.dur) : ''}</p><div class="btns"><button class="btn" id="pl">اسمع</button><button class="btn g" id="rdl">نزّل</button><button class="btn g" id="rh">${r.hold ? 'شيل علامة الدليل' : 'احفظه كدليل'}</button></div><audio id="au" controls hidden style="width:100%"></audio>
      <div class="fld"><span>إثبات التنبيه</span><div>${esc(r.told)}: «${esc(r.told_txt)}»</div></div><div class="fld"><label for="rn">ملاحظة</label><textarea id="rn" maxlength="500">${esc(r.note)}</textarea></div><div class="btns"><button class="btn g" id="rns">احفظ الملاحظة</button></div>
      <div class="fld"><span>الكلام المكتوب</span><div id="tx">${r.txt ? esc(r.txt) : 'لسه ما اتفرّغش'}</div></div>${r.txt ? '' : '<div class="btns"><button class="btn g" id="rt">فرّغه كتابة</button></div><p class="muted">الصوت بيتبعت لخدمة ذكاء بره السيستم عشان يتكتب، والمكتوب بحد أقصى 2000 حرف.</p>'}
      <details class="fld"><summary>التوثيق وسجل الاستعمال</summary><p class="muted">بصمة الملف (SHA-256): <span class="ltr" style="word-break:break-all">${esc(r.sha)}</span></p>${r.until ? `<p class="muted">بيتمسح لوحده يوم ${esc(r.until)}</p>` : ''}<div id="lg">بيحمّل…</div></details><div class="btns"><button class="btn r" id="rm">امسحه</button></div>`);
    const get = async dl => { const x = await api('/calls/rec_get', {id: r.id, dl}), b = Uint8Array.from(atob(x.data), c => c.charCodeAt(0)); return [URL.createObjectURL(new Blob([b], {type: x.mime})), x.name]; }, run = f => async () => { try { await f(); } catch (e) { say(e.message, 5000); } }, save = async (b, t) => { await api('/calls/rec_save', {id: r.id, ...b}); h.close(); say(t); load(); };
    $('#pl', h).onclick = run(async () => { const [u] = await get(0), a = $('#au', h); a.src = u; a.hidden = false; a.play().catch(() => {}); }); $('#rdl', h).onclick = run(async () => { const [u, n] = await get(1), a = document.createElement('a'); a.href = u; a.download = n; a.click(); }); $('#rh', h).onclick = run(() => save({hold: r.hold ? 0 : 1}, 'اتحفظ')); $('#rns', h).onclick = run(() => save({note: $('#rn', h).value}, 'اتحفظ'));
    if ($('#rt', h)) $('#rt', h).onclick = run(async () => { $('#tx', h).textContent = 'بيتفرّغ…'; try { $('#tx', h).textContent = (await api('/calls/rec_save', {id: r.id, text: 1})).txt; } catch (e) { $('#tx', h).textContent = 'ما اتفرّغش'; throw e; } });
    $('details', h).ontoggle = run(async () => { const x = await api('/calls/rec_log', {id: r.id}); $('#lg', h).innerHTML = x.log.map(l => `<div><span class="ltr">${esc(l.at)}</span> · ${esc(l.who)}: ${esc(l.act)}</div>`).join(''); }); $('#rm', h).onclick = run(async () => { const w = prompt('سبب المسح؟ بيتحفظ في السجل، والمسح ما بيرجعش.'); if (w) await save({del: 1, why: w}, 'اتمسح'); });
  }
  const SEL = new Set();
  function drawPhotos() {
    $('#devs').hidden = false; const P = D.photos;
    $('#main').innerHTML = tabs(true) + `<div class="chips"><button data-al="" class="${S.al === '' ? 'on' : ''}" aria-pressed="${S.al === ''}">كل الألبومات</button>${D.albums.map(a => `<button data-al="${esc(a.album)}" class="${S.al === a.album ? 'on' : ''}" aria-pressed="${S.al === a.album}">${esc(a.album)} · ${a.n}</button>`).join('')}</div>`
      + (P.length ? `<p class="muted">علّم على الصور واختار تروح فين. الأصل بييجي من التليفون في حدود ربع ساعة، أو على طول لو التطبيق مفتوح عليه.</p><div class="pics" id="pics">${P.map(p => `<button data-p="${p.id}" class="${SEL.has(p.id) ? 'on' : ''}" aria-pressed="${SEL.has(p.id)}" aria-label="${esc(p.name || 'صورة')} ${esc(p.at)}">${p.img ? `<img src="${p.img}" alt="">` : ''}<span>${p.wait ? 'جاية من التليفون' : p.note ? 'ما كملتش' : p.full ? 'جاهزة للتنزيل' : esc(p.at)}</span></button>`).join('')}</div><div class="btns">${S.pg ? '<button class="btn g" data-g="-1">الأحدث</button>' : ''}${D.more ? '<button class="btn g" data-g="1">الأقدم</button>' : ''}</div>${P.filter(p => p.note).map(p => `<p class="muted">${esc(p.name)}: ${esc(p.note)}</p>`).join('')}<div class="bar" id="bar" hidden><b id="cnt"></b><button class="btn" id="go">توديهم فين؟</button></div>`
        : '<div class="empty"><b>لسه مفيش صور</b>من التطبيق على التليفون، «صور الشغل»، علّم على الألبومات اللي عايزها تظهر هنا.</div>');
    bind(); document.querySelectorAll('[data-al]').forEach(b => b.onclick = () => { S.al = b.dataset.al; S.pg = 0; load(); }); document.querySelectorAll('[data-g]').forEach(b => b.onclick = () => { S.pg = Math.max(0, S.pg + +b.dataset.g); load(); scrollTo(0, 0); });
    const bar = () => { if (!$('#bar')) return; $('#bar').hidden = !SEL.size; $('#cnt').textContent = 'متعلّم على ' + SEL.size; }; bar();
    if ($('#pics')) $('#pics').onclick = e => { const b = e.target.closest('[data-p]'); if (!b) return; const id = +b.dataset.p; SEL.has(id) ? SEL.delete(id) : SEL.add(id); b.classList.toggle('on', SEL.has(id)); b.setAttribute('aria-pressed', SEL.has(id)); bar(); };
    if ($('#go')) $('#go').onclick = send;
  }
  function send() {
    const one1 = SEL.size === 1 ? D.photos.find(p => SEL.has(p.id)) : null;
    const h = sheet(SEL.size === 1 ? 'صورة واحدة' : SEL.size + ' صور', `<div class="fld"><label for="fo">لمكتبة النشر (تحت المراجعة لحد ما توافق)</label><select id="fo">${D.folders.map(f => `<option value="${esc(f.k)}">${esc(f.n)}</option>`).join('')}</select></div><div class="btns"><button class="btn" id="tl">ودّيها المكتبة</button></div>
      <div class="fld"><label for="pc">لعميل على الواتساب: جواله أو «عميل 12»</label><input id="pc"></div><div class="fld"><label for="pt">كلام مع الصورة</label><textarea id="pt" maxlength="900"></textarea></div><div class="btns"><button class="btn g" id="tw">ابعتها للعميل</button></div>
      <h2>على الجهاز ده</h2><div class="btns">${one1 && one1.full ? '<button class="btn g" id="dl">نزّلها دلوقتي</button>' : '<button class="btn g" id="tg">هاتها من التليفون للتنزيل</button>'}</div>`);
    const go = async b => { try { const r = await api('/calls/photo_want', {ids: [...SEL], ...b}); h.close(); SEL.clear(); say(r.wait ? 'اتطلبت من التليفون، وهتكمل أول ما توصل' : 'تم', 4500); load(); } catch (e) { say(e.message, 5000); } };
    $('#tl', h).onclick = () => go({to: 'lib', folder: $('#fo', h).value}); $('#tw', h).onclick = () => go({to: 'wa', cust: $('#pc', h).value, text: $('#pt', h).value}); if ($('#tg', h)) $('#tg', h).onclick = () => go({to: 'get'});
    if ($('#dl', h)) $('#dl', h).onclick = async () => { try { const r = await api('/calls/photo_get', {id: one1.id}), a = document.createElement('a'); a.href = 'data:image/jpeg;base64,' + r.data; a.download = r.name; a.click(); } catch (e) { say(e.message, 5000); } };
  }
  function draw() {
    const c = D.calls, n = D.n, kpi = (k, v, t) => `<button data-f="${k}" class="${S.f === k ? 'on' : ''}" aria-pressed="${S.f === k}"><b>${v}</b><span>${t}</span></button>`;
    const any = c.in || c.out, max = Math.max(1, ...Object.values(D.src)), ad = D.ad, focus = document.activeElement && document.activeElement.id === 'q', adn = ad.sure + ad.likely;
    $('#devs').hidden = !D.owner;
    $('#main').innerHTML = `${tabs(D.owner, D.cc)}${chips(`<select id="line" aria-label="الخط"><option value="0">كل الخطوط</option>${D.lines.map(l => `<option value="${l.id}" ${l.id === S.line ? 'selected' : ''}>${esc(l.label)}</option>`).join('')}</select>`)}
      <section class="hero">${any ? `<p class="big">${n.work} عميل شغل اتصلوا، من ${n.people} رقم</p><p class="sub">${c.in} مكالمة جاية، منها ${c.miss} فايتة. ${c.out} طالعة.${c.hidden ? ' ' + c.hidden + ' من رقم مخفي.' : ''}${D.cut ? ' الفترة كبيرة، والمعروض آخر 20 ألف مكالمة.' : ''}</p>` : '<p class="big">مفيش مكالمات في الفترة دي</p><p class="sub">لو التليفون لسه ما اتربطش، اربطه من «التليفونات» فوق.</p>'}${n.wa ? `<p class="sub">على الواتساب كتبلنا ${n.wa}${n.both ? '، منهم ' + n.both + ' اتصلوا كمان' : ''}.</p>` : ''}</section>
      <div class="kpis">${kpi('work', n.work, 'شغل')}${kpi('ask', n.ask, 'محتاج تصنيف')}${kpi('back', n.back, 'ما رجعناش عليه')}${kpi('ordered', n.ordered, 'طلب بعد المكالمة')}</div>
      <div class="fld"><input id="q" type="search" aria-label="بحث" placeholder="دوّر برقم أو اسم أو موضوع" value="${esc(S.q)}"></div>
      <div class="list" id="list">${D.people.length ? D.people.map((p, i) => `<button class="row" data-i="${i}"><span class="g"><b>${esc(p.label)}</b><small>${[p.label !== p.phone && p.phone ? `<span class="ltr">${esc(p.phone)}</span>` : '', esc(p.topic), esc(src(p))].filter(Boolean).join(' · ') || esc(p.basis) || 'رقم جديد'}</small></span><span class="e">${p.back ? '<span class="tag back">ارجع عليه</span>' : p.kind === 'work' ? '<span class="tag work">شغل</span>' : p.kind === '' ? '<span class="tag ask">صنّفه</span>' : `<span class="tag">${esc(D.kinds[p.kind])}</span>`}<br>${p.in + p.out > 1 ? (p.in + p.out) + ' مكالمات · ' : ''}<span class="ltr">${esc(p.at)}</span></span></button>`).join('') : `<p class="empty">${S.f || S.q ? 'مفيش أرقام مطابقة للاختيار ده' : 'أول ما تيجي مكالمة هتظهر هنا'}</p>`}</div>
      ${D.shown > D.people.length ? `<p class="muted">معروض ${D.people.length} من ${D.shown}. صغّر الفترة أو نزّل الملف كامل.</p>` : ''}
      ${Object.keys(D.src).length ? `<h2>عملاء الشغل جم منين</h2><div class="list src">${Object.entries(D.src).map(([k, v]) => `<button data-f="src:${esc(k)}" aria-pressed="${S.f === 'src:' + k}"><span>${esc(k)}</span><b>${v}</b><i style="width:${v / max * 100}%"></i></button>`).join('')}</div>` : ''}
      ${adn || ad.maybe || ad.clicks || ad.cost ? `<h2>الإعلانات والتليفون</h2><section class="hero"><p>${ad.sure} متصل مؤكد من الإعلان، و${ad.likely} على الأغلب${ad.maybe ? '، و' + ad.maybe + ' احتمال (مش محسوبين)' : ''}. ضغطات «اتصال» على صفحات الإعلان: ${ad.clicks}.</p><div class="fld"><label for="cost">صرف الإعلان في الفترة دي</label><input id="cost" inputmode="decimal" value="${ad.cost || ''}" placeholder="اكتب المبلغ"></div><p id="cpc" class="big"></p></section>` : ''}
      ${D.owner && any ? '<div class="btns"><button class="btn g" id="xls">نزّل Excel</button></div>' : ''}`;
    bind(); document.querySelectorAll('[data-f]').forEach(b => b.onclick = () => { S.f = S.f === b.dataset.f ? '' : b.dataset.f; load(); });
    $('#line').onchange = e => { S.line = +e.target.value; load(); };
    const Q = $('#q'); Q.oninput = () => { S.q = Q.value; clearTimeout(Q._t); Q._t = setTimeout(load, 400); }; if (focus) { Q.focus(); Q.setSelectionRange(Q.value.length, Q.value.length); }
    $('#list').onclick = e => { const b = e.target.closest('[data-i]'); if (b) one(D.people[+b.dataset.i].id); };
    const cost = $('#cost'); if (cost) { const f = () => { const v = parseFloat(cost.value.replace(/[٠-٩]/g, x => '٠١٢٣٤٥٦٧٨٩'.indexOf(x))); $('#cpc').textContent = v > 0 && adn ? 'المتصل الواحد بـ ' + (v / adn).toFixed(1) + ' (المؤكد + على الأغلب)' : ''; }; cost.oninput = f; f(); }
    if ($('#xls')) $('#xls').onclick = async () => { try { const r = await api('/calls/export', q()), a = document.createElement('a'); a.href = 'data:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet;base64,' + r.data; a.download = r.name; a.click(); } catch (e) { say(e.message, 5000); } };
  }
  function sheet(title, html) {
    document.querySelectorAll('.sheet').forEach(x => x.remove()); const m = document.createElement('div'); m.className = 'sheet'; m.innerHTML = `<div role="dialog" aria-modal="true" aria-label="${esc(title)}"><div class="top"><h3>${esc(title)}</h3><button class="x" data-x aria-label="قفل">✕</button></div>${html}</div>`;
    const back = document.activeElement, close = () => { m.remove(); document.removeEventListener('keydown', k); back && back.focus && back.focus(); }, k = e => { if (e.key === 'Escape') close(); }; document.addEventListener('keydown', k);
    m.onclick = e => { if (e.target === m || e.target.closest('[data-x]')) close(); }; document.body.append(m); $('[data-x]', m).focus(); m.close = close; return m;
  }
  async function one(id) {
    let p; try { p = await api('/calls/one', {id}); } catch (e) { return say(e.message, 5000); }
    const kinds = [['work', 'شغل'], ['other', 'مش شغل'], ['staff', 'من الفريق']], other = p.nums.filter(x => x !== p.phone); let kind = p.manual ? p.kind : '';
    const m = sheet(p.label, `<p class="muted" style="margin:0">${[p.basis, src(p) ? 'جاي من ' + src(p) : 'المصدر مش معروف', p.ban ? 'ممنوع التعامل' : ''].filter(Boolean).map(esc).join(' · ')}</p>
      <div class="btns"><a class="btn" href="tel:${esc(p.phone)}">اتصل&nbsp;&nbsp;<span class="ltr">${esc(p.phone)}</span></a>${p.chat ? `<a class="btn g" href="/wa-center/?chat=${p.chat}">محادثته</a>` : p.intl ? `<a class="btn g" href="https://wa.me/${esc(p.intl)}">واتساب</a>` : ''}<button class="btn g" id="cp">انسخ الرقم</button><a class="btn g" target="_blank" rel="noopener noreferrer" href="https://www.truecaller.com/search/sa/${esc(p.intl || p.phone)}">تروكولر</a></div>
      ${p.orders.length ? `<div class="fld"><span>طلباته</span>${p.orders.map(o => `<div>طلب ${esc(o.no)}: ${esc(o.service || 'من غير تفاصيل')}</div>`).join('')}</div>` : ''}${(p.money || []).length ? `<div class="fld"><span>حوّل</span>${p.money.map(x => `<div>${esc(cash(x.amt, x.cur))} · <span class="ltr">${esc(x.at)}</span></div>`).join('')}</div>` : ''}${other.length ? `<div class="fld"><span>أرقامه التانية</span><div>${other.map(x => `<bdi class="ltr">${esc(x)}</bdi>`).join('، ')}</div></div>` : ''}
      ${D.edit ? `<div class="fld"><span>المكالمة دي</span><div class="seg">${kinds.map(([k, t]) => `<button data-k="${k}" class="${kind === k ? 'on' : ''}" aria-pressed="${kind === k}">${t}</button>`).join('')}</div></div>
      <div class="fld"><label for="tp">كلّمنا عن إيه</label><textarea id="tp" maxlength="500">${esc(p.topic)}</textarea></div><div class="fld"><label for="nm">الاسم</label><input id="nm" maxlength="120" value="${esc(p.name)}"></div>
      <div class="fld"><label for="sr">جاي منين</label><select id="sr"><option value="">${p.src && p.conf !== 'sure' ? esc(src(p)) : 'زي ما السيستم عارف'}</option>${[...new Set([...D.srcs, ...(p.src && p.conf === 'sure' ? [p.src] : [])])].map(s => `<option ${p.conf === 'sure' && s === p.src ? 'selected' : ''}>${esc(s)}</option>`).join('')}</select></div>
      <div class="fld"><label for="or">رقم الطلب</label><input id="or" inputmode="numeric" placeholder="مثلًا 1031"></div><div class="fld"><label for="sm">ده رقم تاني لعميل عندنا؟ اكتب جواله أو «عميل 12»</label><input id="sm"></div>
      <div class="btns"><button class="btn" id="sv">احفظ</button>${D.owner ? '<button class="btn r" id="pv">رقم شخصي، امسحه</button>' : ''}</div>` : ''}
      <div class="log">${p.calls.map(c => `<div><span>${DIR[c.dir]}</span><span class="muted">${esc(c.line)}${p.nums.length > 1 ? ' · <span class="ltr">' + esc(c.phone) + '</span>' : ''}</span><span>${dur(c.dur)}</span><span class="ltr">${esc(c.at)}</span></div>`).join('')}</div>`);
    $('#cp', m).onclick = () => navigator.clipboard.writeText(p.phone).then(() => say('اتنسخ'), () => say(p.phone, 6000)); if (!D.edit) return;
    m.querySelectorAll('[data-k]').forEach(b => b.onclick = () => { kind = kind === b.dataset.k ? '' : b.dataset.k; m.querySelectorAll('[data-k]').forEach(x => { x.classList.toggle('on', x.dataset.k === kind); x.setAttribute('aria-pressed', x.dataset.k === kind); }); });
    const s0 = $('#sr', m).value;
    $('#sv', m).onclick = async e => { const b = {id: p.id}; if (kind !== (p.manual ? p.kind : '')) b.kind = kind; if ($('#tp', m).value !== p.topic) b.topic = $('#tp', m).value; if ($('#nm', m).value !== p.name) b.name = $('#nm', m).value; if ($('#sr', m).value !== s0) b.src = $('#sr', m).value; if ($('#or', m).value.trim()) b.order = $('#or', m).value; if ($('#sm', m).value.trim()) b.same_as = $('#sm', m).value;
      e.target.disabled = true; try { await api('/calls/tag', b); m.close(); say('اتحفظ'); load(); } catch (x) { e.target.disabled = false; say(x.message, 5000); } };
    if ($('#pv', m)) $('#pv', m).onclick = async () => { if (!confirm('هيتمسح كل سجل مكالمات الرقم ده من السيستم، ومش هيتسجل تاني. المسح ما بيرجعش. تمام؟')) return; try { await api('/calls/tag', {id: p.id, kind: 'private'}); m.close(); say('اتمسح'); load(); } catch (x) { say(x.message, 5000); } };
  }
  async function devs() {
    let r; try { r = await api('/calls/devs'); } catch (e) { return say(e.message, 5000); }
    const m = sheet('التليفونات المربوطة', `${r.list.length ? r.list.map(d => `<div class="row" style="padding-inline:0"><span class="g"><b>${esc(d.name)}</b><small>${esc(d.model)}${d.sims ? ' · ' + esc(d.sims) : ''}</small><small${d.late ? ' style="color:var(--warn)"' : ''}>آخر اتصال بالسيستم <span class="ltr">${esc(d.seen)}</span>${d.late ? '، افتح التطبيق عليه' : ''}</small></span><button class="btn r" data-off="${d.id}">افصله</button></div>`).join('') : '<p class="muted">لسه مفيش تليفون مربوط.</p>'}
      <h2>اربط تليفون</h2><p class="muted">نزّل التطبيق على التليفون (أندرويد)، وافتحه، واكتب الكود اللي هيطلع هنا.</p><div class="btns"><a class="btn g" href="/calls/app.apk">نزّل التطبيق</a></div><div class="fld"><label for="dn">اسم التليفون</label><input id="dn" placeholder="مثلًا: تليفون العمليات" maxlength="80"></div><div class="btns"><button class="btn" id="mk">طلّع كود</button></div><div id="code" aria-live="polite"></div>`);
    m.querySelectorAll('[data-off]').forEach(b => b.onclick = async () => { if (!confirm('التليفون هيبطّل يبعت مكالمات. اللي اتسجل قبل كده هيفضل. تفصله؟')) return; try { await api('/calls/devs', {off: +b.dataset.off}); devs(); } catch (e) { say(e.message, 5000); } });
    $('#mk', m).onclick = async () => { try { const c = await api('/calls/code', {name: $('#dn', m).value}); $('#code', m).innerHTML = `<p class="code ltr">${esc(c.code.slice(0, 4) + ' ' + c.code.slice(4))}</p><p class="muted">شغال ${c.min} دقيقة، ولتليفون واحد.</p>`; } catch (e) { say(e.message, 5000); } };
  }
  window.MWCCalls = {api, sheet, esc, say, tabs, bind, dur, $, one, load: () => load()};
  $('#devs').onclick = devs; if (S.tab === 'cc' && !window.MWCCC) addEventListener('load', () => load()); ls('mwc_token') ? load() : login(); setInterval(() => { if (D && !document.hidden && !$('.sheet') && !$('#login') && !SEL.size && !window.MWCCC_BUSY && (!document.activeElement || !/INPUT|SELECT/.test(document.activeElement.tagName))) load(); }, 60000);
})();
