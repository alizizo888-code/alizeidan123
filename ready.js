/* مركز الواتساب 1.8.3 (علي 2026-12-17)
 * 1) «🎙️ ردود جاهزة»: زرار جنب 🧠 في راس المحادثة + زرار في راس القايمة — قايمة منسدلة بكل الحالات،
 *    كل رد نص + رسالة صوتية، يتبعت في المحادثة المفتوحة، أو لرقم تاني (محادثة خارجية/جديدة).
 * 2) «🖼️ فولدرات الستوري»: 4 فولدرات (صيانة، غسيل، تركيب، غرف تبريد) رفع/تنزيل/مسح — منها بيتنشر ستوري الواتساب 3 مرات في اليوم.
 */
(function () {
  'use strict';
  if (typeof S === 'undefined' || typeof API === 'undefined' || !API.req) return;
  const R = {list: null, vars: {}};

  /* ---------- تطبيق الأندرويد: الروابط والملفات تتفتح في متصفح الجهاز ----------
   * الـWebView جوه التطبيق مش بيفتح نوافذ جديدة ولا بيعرف «download»: فروابط الربط بالمنصات وملفات الـPDF كانت ما بتعملش حاجة.
   * هنا كل رابط خارجي/ملف/نافذة جديدة بيروح لمتصفح الجهاز. الملفات اللي جوه الصفحة (data:/blob:) بتترفع مؤقتاً لرابط https الأول. */
  const CAP = window.Capacitor, NATIVE = !!(CAP && (CAP.isNativePlatform ? CAP.isNativePlatform() : CAP.platform && CAP.platform !== 'web'));
  async function openExt(url, name) {
    if (!url) return;
    let u = String(url);
    try {
      if (/^(data|blob):/i.test(u)) {
        toast('⏳ بيجهّز الملف…', 2500);
        const b = await (await fetch(u)).blob();
        const data = await new Promise((ok, bad) => { const fr = new FileReader(); fr.onload = () => ok(fr.result); fr.onerror = bad; fr.readAsDataURL(b); });
        u = (await API.req('POST', '/tmpfile', {data, name: name || ''})).url;
      } else u = new URL(u, location.href).href;
    } catch (e) { return toast('تعذّر فتح الملف: ' + e.message, 5000); }
    const P = (CAP && CAP.Plugins) || {};
    try { if (P.MqNative && P.MqNative.openUrl) { const r = await P.MqNative.openUrl({url: u}); if (!r || r.ok !== false) return; } } catch (e) {}
    try { if (P.AppLauncher && P.AppLauncher.openUrl) { await P.AppLauncher.openUrl({url: u}); return; } } catch (e) {}
    location.href = u;
  }
  window.mwcOpenExt = openExt;
  if (NATIVE) {
    window.open = function (url) { if (url && url !== 'about:blank') openExt(url); return null; };
    document.addEventListener('click', e => {
      const a = e.target && e.target.closest && e.target.closest('a[href]'); if (!a) return;
      const h = a.getAttribute('href') || ''; if (!h || h[0] === '#' || /^javascript:/i.test(h)) return;
      let ext = false; try { const x = new URL(h, location.href); ext = /^https?:$/.test(x.protocol) ? x.host !== location.host : !/^(data|blob):$/.test(x.protocol); } catch (er) {}
      if (a.target === '_blank' || a.hasAttribute('download') || ext || /\.pdf(\?|$)/i.test(h) || /^(data|blob):/i.test(h)) {
        e.preventDefault(); e.stopImmediatePropagation(); openExt(a.href || h, a.getAttribute('download') || '');
      }
    }, true);
  }
  const css = document.createElement('style');
  css.textContent = '#rr-pop{position:fixed;z-index:60;width:min(360px,94vw);max-height:65dvh;overflow-y:auto;background:var(--panel2,#202c33);border:1px solid var(--line,#2a3942);border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.45);padding:6px}'
    + '#rr-pop .rr-h{display:flex;gap:6px;align-items:center;padding:6px 8px 8px;font-weight:700}#rr-pop .rr-h input{flex:1;min-width:0}'
    + '#rr-pop button.rr-i{display:block;width:100%;text-align:right;padding:10px 12px;border:0;background:none;color:inherit;border-radius:10px;font:inherit;cursor:pointer}'
    + '#rr-pop button.rr-i:hover{background:var(--panel3,#2a3942)}#rr-pop button.rr-i small{display:block;color:var(--muted,#8696a0);font-size:12px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
    + '.rr-f{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}.rr-f .fld{flex:1 1 140px;margin:0}.rr-btns{display:flex;gap:8px;flex-wrap:wrap}'
    + '.sm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;margin-top:10px}.sm-grid figure{margin:0;position:relative;border-radius:10px;overflow:hidden;background:var(--panel3,#2a3942)}'
    + '.sm-grid img{cursor:zoom-in;width:100%;height:150px;object-fit:cover;display:block}.sm-grid figcaption{display:flex;justify-content:space-between;padding:4px}.sm-grid figcaption a,.sm-grid figcaption button{font-size:13px;background:rgba(0,0,0,.35);border:0;color:#fff;border-radius:8px;padding:3px 8px;cursor:pointer;text-decoration:none}'
    + '.sm-tabs{display:flex;gap:6px;flex-wrap:wrap}.sm-tabs button{border:1px solid var(--line,#2a3942);background:none;color:inherit;border-radius:20px;padding:6px 12px;cursor:pointer;font:inherit}.sm-tabs button.on{background:var(--accent,#00a884);color:#111b21;border-color:transparent}';
  document.head.append(css);

  const load = async (force) => { if (R.list && !force) return R.list; const j = await API.req('GET', '/ready'); R.list = j.replies || []; R.vars = j.vars || {}; return R.list; };
  const brand = () => (S.config && (S.config.brand || S.config.company)) || 'أكسجين للصيانة';
  function fill(t, d) {
    return String(t).replace(/\{(\w+)\}/g, (m, k) => { const v = (d[k] ?? '').toString().trim(); return v; })
      .replace(/أهلاً\s+،/g, 'أهلاً،').replace(/\(\s*\)/g, '').replace(/[ \t]{2,}/g, ' ').replace(/\s+([،.])/g, '$1').trim();
  }
  function closeRR() { document.getElementById('rr-pop')?.remove(); }

  /* ---------- القايمة المنسدلة ---------- */
  async function openRR(anchor, chatId) {
    const was = document.getElementById('rr-pop'); closeRR(); if (was && was.dataset.for === String(chatId || 0)) return;
    if (typeof closePops === 'function') closePops();
    const p = document.createElement('div'); p.id = 'rr-pop'; p.dataset.for = String(chatId || 0);
    p.innerHTML = '<div class="rr-h">🎙️ ردود جاهزة<input placeholder="ابحث…" id="rrq"></div><div id="rrl"><div class="muted" style="padding:10px">بيحمّل…</div></div>';
    document.body.append(p);
    const r = anchor.getBoundingClientRect();
    p.style.top = Math.max(8, r.top > innerHeight / 2 ? r.top - Math.min(p.offsetHeight, innerHeight * .65) - 8 : Math.min(r.bottom + 6, innerHeight - 200)) + 'px';
    p.style.left = Math.max(8, Math.min(r.left - 160, innerWidth - p.offsetWidth - 8)) + 'px';
    setTimeout(() => document.addEventListener('click', function f(e) { if (!p.contains(e.target) && e.target !== anchor) { p.remove(); document.removeEventListener('click', f); } }), 0);
    let L; try { L = await load(); } catch (e) { $('#rrl', p).innerHTML = '<div class="muted" style="padding:10px">' + esc(e.message) + '</div>'; return; }
    const draw = () => {
      const q = ($('#rrq', p).value || '').trim();
      const items = L.map((x, i) => [x, i]).filter(([x]) => !q || x.title.includes(q) || x.text.includes(q));
      $('#rrl', p).innerHTML = items.map(([x, i]) => `<button class="rr-i" data-i="${i}">${esc(x.title)}<small>${esc(x.text)}</small></button>`).join('')
        + (!chatId ? '' : '<button class="rr-i" data-new="1">✍️ رسالة من عندي (نص + صوت)</button>')
        + (can('settings') ? '<button class="rr-i" data-edit="1">⚙️ تعديل الردود الجاهزة</button>' : '');
      $$('[data-i]', p).forEach(b => b.onclick = () => { closeRR(); compose(L[+b.dataset.i], chatId); });
      $('[data-new]', p) && ($('[data-new]', p).onclick = () => { closeRR(); compose({title: '✍️ رسالة جديدة', text: ''}, chatId); });
      $('[data-edit]', p) && ($('[data-edit]', p).onclick = () => { closeRR(); editReplies(); });
    };
    draw(); $('#rrq', p).oninput = draw;
  }

  /* ---------- معاينة + إرسال (نص / صوت / الاتنين) لهنا أو لرقم تاني ---------- */
  function compose(rep, chatId) {
    const c = chatId ? S.chats.get(chatId) : null;
    const accs = S.accounts.filter(a => a.active);
    const needs = k => rep.text.includes('{' + k + '}');
    const m = modal(esc(rep.title), `
      <div class="rr-f">
        ${needs('tech') ? '<div class="fld"><label>اسم الفني</label><input data-v="tech"></div>' : ''}
        ${needs('time') ? '<div class="fld"><label>الوقت / الموعد</label><input data-v="time" placeholder="مثلاً: 20 دقيقة / الساعة 5 العصر"></div>' : ''}
        ${needs('fault') ? '<div class="fld"><label>العطل / القطعة</label><input data-v="fault" placeholder="مثلاً: الكمبروسر"></div>' : ''}
        ${needs('order') ? '<div class="fld"><label>رقم الطلب</label><input data-v="order"></div>' : ''}
      </div>
      <div class="fld"><label>الرسالة (تقدر تعدّلها قبل الإرسال)</label><textarea id="rrt" rows="5"></textarea></div>
      <details ${c ? '' : 'open'} style="margin-top:6px"><summary style="cursor:pointer">${c ? '↗️ ابعتها لرقم تاني / محادثة خارجية' : '📨 لمين؟'}</summary>
        <div class="rr-f"><div class="fld"><label>من رقم</label><select id="rracc">${accs.map(a => `<option value="${a.id}" ${(c ? a.id == c.account_id : a.id == S.curAcc) ? 'selected' : ''}>${esc(a.label)} — ${esc(localPhone(a.phone))}</option>`).join('')}</select></div>
        <div class="fld"><label>رقم العميل</label><input id="rrph" inputmode="tel" placeholder="05xxxxxxxx"></div><div class="fld"><label>الاسم (اختياري)</label><input id="rrnm"></div></div>
      </details>
      <p class="muted" id="rrst" style="font-size:12.5px;min-height:18px"></p>`,
      `<div class="rr-btns"><button class="btn" data-s="both">📝🎤 نص + صوت</button><button class="btn ghost" data-s="text">📝 نص بس</button><button class="btn ghost" data-s="voice">🎤 صوت بس</button><button class="btn ghost" data-close>إلغاء</button></div>`);
    const d = {name: c ? (c.name || c.push_name || '') : '', brand: brand()};
    const paint = () => { $$('[data-v]', m).forEach(i => d[i.dataset.v] = i.value); $('#rrt', m).value = fill(rep.text, d); };
    paint(); $$('[data-v]', m).forEach(i => i.oninput = paint);
    $('#rrnm', m).oninput = e => { if (!c || $('#rrph', m).value) { d.name = e.target.value; paint(); } };
    const st = t => { $('#rrst', m).textContent = t; };
    $$('[data-s]', m).forEach(b => b.onclick = async () => {
      const how = b.dataset.s, text = $('#rrt', m).value.trim();
      if (!text) return toast('الرسالة فاضية');
      const ph = $('#rrph', m).value.trim();
      $$('[data-s]', m).forEach(x => x.disabled = true);
      try {
        let target = chatId;
        if (ph || !chatId) {
          if (!ph) throw new Error('اكتب رقم العميل');
          st('بفتح المحادثة…');
          const nc = await API.start(+$('#rracc', m).value, ph, $('#rrnm', m).value);
          S.chats.set(nc.id, Object.assign(S.chats.get(nc.id) || {}, nc)); target = nc.id;
        }
        let voiceUrl = '';
        if (how !== 'text') {
          st('بجهّز الرسالة الصوتية…');
          try { voiceUrl = (await API.req('POST', '/ready/voice', {text})).url; }
          catch (e) {
            // الصوت الجاهز من غير بيانات العميل (متجهّز قبل كده) لو الحصة خلصت
            const generic = fill(rep.text, {brand: brand()});
            if (generic && generic !== text) { try { voiceUrl = (await API.req('POST', '/ready/voice', {text: generic})).url; } catch (e2) {} }
            if (!voiceUrl) { if (how === 'voice') throw e; toast('⚠️ ' + e.message, 4000); }
          }
        }
        st('ببعت…');
        const send = p => target === S.curChat && typeof sendPayload === 'function' ? sendPayload(p) : API.send(target, p);
        if (how !== 'voice') await send({type: 'text', body: text});
        if (voiceUrl) await send({type: 'voice', media_url: voiceUrl, mime: 'audio/wav', file_name: 'voice.wav', body: ''});
        m.remove();
        toast(how === 'text' || !voiceUrl ? '✅ اتبعت النص' : how === 'voice' ? '✅ اتبعتت الرسالة الصوتية' : '✅ اتبعت النص والصوت');
        if (target !== chatId) { if (typeof renderList === 'function') renderList(); if (typeof openChat === 'function') openChat(target); }
      } catch (e) { st('⚠️ ' + e.message); $$('[data-s]', m).forEach(x => x.disabled = false); }
    });
  }

  /* ---------- تعديل الردود ---------- */
  async function editReplies() {
    let L; try { L = JSON.parse(JSON.stringify(await load(true))); } catch (e) { return toast(e.message); }
    const m = modal('⚙️ الردود الجاهزة (نص + صوت)', '<p class="muted" style="margin-top:0">المتغيرات: ' + Object.entries(R.vars).map(([k, v]) => `<code>${esc(k)}</code> ${esc(v)}`).join('، ') + '</p><div id="rre"></div><button class="btn ghost" id="rradd">+ رد جديد</button>',
      '<button class="btn" id="rrsave">حفظ</button><button class="btn ghost" id="rrwarm">🔊 جهّز الأصوات</button><button class="btn ghost" id="rrreset">رجّع الافتراضي</button><button class="btn ghost" data-close>إلغاء</button>', true);
    const draw = () => { $('#rre', m).innerHTML = L.map((x, i) => `<div class="card" style="margin-bottom:8px"><div class="row" style="gap:6px"><input data-t="${i}" value="${esc(x.title)}" style="flex:1"><button class="btn ghost" data-del="${i}">🗑️</button></div><textarea data-x="${i}" rows="3" style="margin-top:6px">${esc(x.text)}</textarea></div>`).join('');
      $$('[data-t]', m).forEach(e => e.oninput = () => L[+e.dataset.t].title = e.value); $$('[data-x]', m).forEach(e => e.oninput = () => L[+e.dataset.x].text = e.value);
      $$('[data-del]', m).forEach(e => e.onclick = () => { L.splice(+e.dataset.del, 1); draw(); }); };
    draw();
    $('#rradd', m).onclick = () => { L.push({key: 'r' + Date.now(), title: 'رد جديد', text: 'أهلاً {name}، '}); draw(); };
    $('#rrsave', m).onclick = async () => { try { R.list = (await API.req('POST', '/ready', {replies: L})).replies; toast('اتحفظت ✅'); m.remove(); } catch (e) { toast(e.message); } };
    $('#rrreset', m).onclick = async () => { if (!confirm('ترجّع الردود الافتراضية؟')) return; try { R.list = (await API.req('POST', '/ready', {reset: 1})).replies; m.remove(); toast('رجعت الافتراضية'); } catch (e) { toast(e.message); } };
    $('#rrwarm', m).onclick = async e => { const b = e.target; b.disabled = true; let ok = 0, bad = '';
      for (const x of L) { b.textContent = `🔊 ${ok}/${L.length}`; try { await API.req('POST', '/ready/voice', {text: fill(x.text, {brand: brand()})}); ok++; } catch (er) { bad = er.message; break; } }
      b.disabled = false; b.textContent = '🔊 جهّز الأصوات'; toast(bad ? `اتجهز ${ok} — وقف: ${bad}` : `✅ اتجهزت ${ok} رسالة صوتية`, 5000); };
  }

  /* ---------- مكتبة الحالات (فولدرات الستوري) ---------- */
  const STC = {ready: '#00a884', pending: '#f59e0b', scheduled: '#53bdeb', published: '#7c3aed', archived: '#8696a0'};
  async function statusFolders(tab) {
    const m = modal('🖼️ مكتبة حالات الواتساب', '<div id="smb"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
    let D, cur = tab || 'ac-maint', fCat = '', fSt = '', fAcc = '';
    const fin = document.createElement('input'); fin.type = 'file'; fin.accept = 'image/jpeg,image/png,image/webp'; fin.multiple = true; fin.hidden = true; m.append(fin);
    const zin = document.createElement('input'); zin.type = 'file'; zin.accept = '.zip,application/zip'; zin.hidden = true; m.append(zin);
    zin.onchange = async () => {
      const f = zin.files[0]; zin.value = ''; if (!f) return;
      $('#smst', m).textContent = '🗜️ برفع الملف المضغوط وبفرز الصور…';
      try {
        const fd = new FormData(); fd.append('file', f, f.name);
        const res = await fetch(window.MWC_API + '/status-media/zip', {method: 'POST', headers: API.tok ? {'X-Mwc-Token': API.tok} : {}, body: fd, credentials: 'same-origin'});
        const r = await res.json(); if (!res.ok) throw new Error(r.message || ('HTTP ' + res.status));
        await reload();
        alertBox('🗜️ اتوزّعت الصور', `<p>${r.added} صورة اتضافت من ${r.total}${r.dup ? ` — ${r.dup} كانت موجودة قبل كده واتسابت` : ''}.</p>` + Object.entries(r.by || {}).map(([k, v]) => `<div>• ${esc(fname(k))}: <b>${v}</b></div>`).join('') + ((r.by || {}).inbox ? '<p class="muted">اللي في «غير مصنّفة» افتحها وانقلها للفولدر الصح من ✏️.</p>' : ''));
      } catch (e) { toast('⚠️ ' + e.message, 6000); $('#smst', m).textContent = ''; }
    };
    const fname = k => (D.folders.find(f => f.key === k) || {}).name || k;
    const accName = id => { const a = (D.accounts || []).find(x => x.id == id); return a ? a.label + ' ' + a.phone : 'كل الأرقام'; };
    const draw = () => {
      const F = D.folders.find(f => f.key === cur) || D.folders[0];
      const L = F.files.filter(x => (!fCat || x.meta.cat === fCat) && (!fSt || x.meta.state === fSt) && (!fAcc || String(x.meta.acc) === fAcc));
      const pend = D.folders.reduce((n, f) => n + f.files.filter(x => x.meta.state === 'pending').length, 0);
      const fname = k => (D.folders.find(f => f.key === k) || {}).name || k;
      const bh = D.burst_hour || 8, plan = (D.plan || []).map(x => fname(x.f)).join('، ');
      $('#smb', m).innerHTML = `<p class="muted" style="margin-top:0">📅 كل يوم الساعة ${bh > 12 ? bh - 12 : bh}${bh < 12 ? 'ص' : 'م'} كل الأرقام المتصلة بتتحدث مرة واحدة: كل رقم بياخد صورة من كل فولدر (${esc(plan)})، والصور مختلفة بين رقم والتاني. ♾️ الجدولة مفتوحة: كل فولدر بيلف على صوره بالترتيب من أول صورة اترفعت لآخر صورة، ولما يخلص يبدأ من الأول تاني، وأي صورة جديدة بترفعها بتدخل في الدور على طول. الصورة المتربوطة برقم بتتنشر على الرقم ده بس. «تحت المراجعة» ما بتتنشرش غير لما توافق.${pend ? ` <b style="color:#f59e0b">في ${pend} صورة مستنية موافقتك/تصنيف.</b>` : ''}${D.pubq ? ` • 🚀 في الطابور: ${D.pubq}` : ''}</p>
        <div class="sm-tabs">${D.folders.map(f => `<button data-f="${f.key}" class="${f.key === cur ? 'on' : ''}">${esc(f.name)} (${f.files.filter(x => x.meta.state !== 'archived').length})${f.key === 'cold-maint' && !D.cfg.cold ? ' ⏸' : ''}</button>`).join('')}</div>
        <div class="row" style="gap:6px;margin-top:8px;flex-wrap:wrap">
          <select id="smcat" style="width:auto"><option value="">كل التصنيفات</option>${Object.entries(D.cats).map(([k, v]) => `<option value="${k}" ${fCat === k ? 'selected' : ''}>${esc(v)} (${F.files.filter(x => x.meta.cat === k).length})</option>`).join('')}</select>
          <select id="smst2" style="width:auto"><option value="">كل الحالات</option>${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${fSt === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select>
          <select id="smacc" style="width:auto"><option value="">كل الأرقام</option>${(D.accounts || []).map(a => `<option value="${a.id}" ${fAcc == a.id ? 'selected' : ''}>${esc(a.label)} ${esc(a.phone)}</option>`).join('')}</select>
        </div>
        ${F.key === 'cold-maint' ? `<label class="row" style="gap:8px;margin-top:10px"><input type="checkbox" id="smcold" ${D.cfg.cold ? 'checked' : ''} ${can('settings') ? '' : 'disabled'}> نشر صور غرف التبريد والتجميد مع الباقي</label>` : ''}
        <div class="row" style="gap:8px;margin-top:10px;flex-wrap:wrap"><button class="btn" id="smup">⬆️ رفع صور على «${esc(F.name)}»</button><button class="btn" id="smzip">🗜️ رفع ملف مضغوط (ZIP) ويتوزع لوحده</button>${F.key !== 'inbox' ? '<button class="btn ghost" id="smnow">🚀 انشر صورة من الفولدر ده دلوقتي</button>' : ''}<button class="btn" id="small2" style="background:#7c3aed">🚀 انشر الكل على كل الأرقام دلوقتي</button>${can('settings') ? '<button class="btn" id="smsoc" style="background:#0ea5e9">🌐 المنصات (فيسبوك • انستجرام • يوتيوب • X • تيك توك • حراج)</button>' : ''}<button class="btn ghost" id="smlog">📜 سجل النشر والاستيراد</button>${L.length ? '<button class="btn ghost" id="small">⬇️ تنزيل المعروض</button>' : ''}${can('settings') ? `<button class="btn ghost" id="smkey">🤖 ربط ChatGPT${D.has_key ? ' ✓' : ''}</button>` : ''}<span class="muted" id="smst"></span></div>
        <div class="sm-grid">${L.map(x => `<figure data-n="${esc(x.name)}"><img loading="lazy" src="${esc(x.url)}" data-view="1"><div style="padding:4px 6px;font-size:11.5px;line-height:1.5"><span style="background:${STC[x.meta.state] || '#888'};color:#fff;border-radius:8px;padding:1px 6px">${esc(D.states[x.meta.state] || x.meta.state)}</span> ${esc(D.cats[x.meta.cat] || '')}<br><span class="muted">📱 ${esc(accName(x.meta.acc))} • ${x.meta.src === 'chatgpt' ? '🤖 ChatGPT' : 'رفع يدوي'} • ${new Date((x.meta.added || x.ts) * 1000).toLocaleDateString('ar-EG')}</span></div><figcaption>${x.meta.state === 'pending' ? '<button data-ok="1">✅ موافقة</button>' : (x.meta.state !== 'archived' && cur !== 'inbox' ? '<button data-pub="1" title="انشر دلوقتي">🚀</button>' : '')}<button data-ed="1">✏️</button><a href="${esc(x.url)}" download="${esc(x.name)}" target="_blank">⬇️</a>${x.meta.state === 'archived' ? '<button data-re="1">↩️</button>' : '<button data-del="1">🗄️</button>'}</figcaption></figure>`).join('') || '<p class="muted">مفيش صور بالفلتر ده.</p>'}</div>`;
      $$('[data-f]', m).forEach(b => b.onclick = () => { cur = b.dataset.f; draw(); });
      $('#smcat', m).onchange = e => { fCat = e.target.value; draw(); }; $('#smst2', m).onchange = e => { fSt = e.target.value; draw(); }; $('#smacc', m).onchange = e => { fAcc = e.target.value; draw(); };
      $('#smcold', m) && ($('#smcold', m).onchange = async e => { try { const r = await API.req('POST', '/status-media/config', {cold: e.target.checked ? 1 : 0}); D.cfg = r.cfg; draw(); } catch (x) { toast(x.message); } });
      $('#smup', m).onclick = () => fin.click();
      $('#smzip', m).onclick = () => zin.click();
      const pub = async (body, label) => { if (!confirm(label)) return; try { const r = await API.req('POST', '/status-media/publish', body); toast('🚀 ' + r.text, 6000); await reload(); } catch (e) { toast(e.message, 5000); } };
      $('#smnow', m) && ($('#smnow', m).onclick = () => pub({folder: cur}, 'تنشر الصورة الجاية من «' + F.name + '» دلوقتي على كل الأرقام المتصلة؟'));
      $('#small2', m).onclick = async () => { if (!confirm('تنشر دلوقتي على كل الأرقام المتصلة مرة واحدة؟ كل رقم هياخد صورة من كل فولدر، والصور مختلفة بين الأرقام.')) return; try { const r = await API.req('POST', '/status-media/burst', {}); toast('🚀 ' + r.text, 8000); await reload(); } catch (e) { toast(e.message, 6000); } };
      $('#smlog', m).onclick = () => alertBox('📜 السجل', '<h4 style="margin-top:0">النشر اليدوي</h4>' + ((D.publog || []).map(l => `<div class="muted" style="font-size:12.5px">${new Date(l.at * 1000).toLocaleString('ar-EG')} — ${l.ok ? '✅' : '⚠️'} ${esc(l.acc)} • ${esc(fname(l.f))}${l.err ? ' — ' + esc(l.err) : ''}</div>`).join('') || '<p class="muted">لسه مفيش.</p>')
        + '<h4>الملفات المضغوطة</h4>' + ((D.imports || []).map(l => `<div class="muted" style="font-size:12.5px">${new Date(l.at * 1000).toLocaleString('ar-EG')} — ${l.added} اتضافت من ${l.total}${l.dup ? ' (' + l.dup + ' مكررة)' : ''}: ${Object.entries(l.by || {}).map(([k, v]) => esc(fname(k)) + ' ' + v).join('، ')}</div>`).join('') || '<p class="muted">لسه مفيش.</p>'));
      $('#smkey', m) && ($('#smkey', m).onclick = chatgptKey);
      $('#smsoc', m) && ($('#smsoc', m).onclick = socialPanel);
      $('#small', m) && ($('#small', m).onclick = () => L.forEach((x, i) => setTimeout(() => { const a = document.createElement('a'); a.href = x.url; a.download = x.name; a.target = '_blank'; document.body.append(a); a.click(); a.remove(); }, i * 400)));
      const fx = el => { const n = el.closest('[data-n]').dataset.n; return F.files.find(x => x.name === n); };
      const put = async (x, f) => { try { const r = await API.req('POST', '/status-media/meta', Object.assign({folder: cur, name: x.name}, f)); x.meta = Object.assign(x.meta, r.meta); draw(); } catch (e) { toast(e.message); } };
      $$('[data-ok]', m).forEach(b => b.onclick = () => put(fx(b), {state: 'ready'}));
      $$('[data-pub]', m).forEach(b => b.onclick = () => pub({folder: cur, name: fx(b).name}, 'تنشر الصورة دي دلوقتي ستوري' + (fx(b).meta.acc ? ' على ' + accName(fx(b).meta.acc) : ' على كل الأرقام المتصلة') + '؟'));
      $$('[data-del]', m).forEach(b => b.onclick = () => { if (confirm('تأرشف الصورة؟ (الملف الأصلي بيفضل محفوظ، بس ما بيتنشرش)')) put(fx(b), {state: 'archived'}); });
      $$('[data-re]', m).forEach(b => b.onclick = () => put(fx(b), {state: 'ready'}));
      $$('[data-view]', m).forEach(i => i.onclick = () => { const x = fx(i); alertBox('معاينة', `<img src="${esc(x.url)}" style="max-width:100%;max-height:70dvh;display:block;margin:auto;border-radius:10px"><p>📱 ${esc(accName(x.meta.acc))}</p>${x.meta.caption ? `<p>${esc(x.meta.caption)}</p>` : ''}`); });
      $$('[data-ed]', m).forEach(b => b.onclick = () => { const x = fx(b);
        const e = modal('✏️ بيانات الصورة', `<img src="${esc(x.url)}" style="max-height:30dvh;display:block;margin:0 auto 8px;border-radius:8px">
          <div class="fld"><label>الفولدر</label><select id="ef">${D.folders.map(f => `<option value="${f.key}" ${f.key === cur ? 'selected' : ''}>${esc(f.name)}</option>`).join('')}</select></div>
          <div class="fld"><label>التصنيف</label><select id="ec">${Object.entries(D.cats).map(([k, v]) => `<option value="${k}" ${x.meta.cat === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
          <div class="fld"><label>رقم النشر (لازم يطابق الرقم المكتوب في الصورة)</label><select id="ea"><option value="0">كل الأرقام</option>${(D.accounts || []).map(a => `<option value="${a.id}" ${x.meta.acc == a.id ? 'selected' : ''}>${esc(a.label)} ${esc(a.phone)}</option>`).join('')}</select></div>
          <div class="fld"><label>الحالة</label><select id="es">${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${x.meta.state === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
          <div class="fld"><label>نص الحالة (الكابشن)</label><textarea id="et" rows="3">${esc(x.meta.caption || '')}</textarea></div>`, '<button class="btn" id="esv">حفظ</button><button class="btn ghost" data-close>إلغاء</button>');
        $('#esv', e).onclick = async () => { const to = $('#ef', e).value; const f = {cat: $('#ec', e).value, acc: +$('#ea', e).value, state: $('#es', e).value, caption: $('#et', e).value};
          if (to !== cur) { try { await API.req('POST', '/status-media/meta', Object.assign({folder: cur, name: x.name, move: to}, f)); e.remove(); await reload(); toast('اتنقلت ✅'); } catch (er) { toast(er.message); } return; }
          await put(x, f); e.remove(); }; });
    };
    const reload = async () => { D = await API.req('GET', '/status-media'); draw(); };
    fin.onchange = async () => {
      const fs = [...fin.files]; fin.value = ''; let ok = 0;
      for (const f of fs) {
        $('#smst', m).textContent = `برفع ${ok + 1}/${fs.length}…`;
        try { const data = await shrink(f); await API.req('POST', '/status-media/upload', {folder: cur, name: f.name, data, cat: fCat || 'ready', acc: fAcc ? +fAcc : 0}); ok++; } catch (e) { toast(f.name + ': ' + e.message, 4000); }
      }
      await reload(); toast(`✅ اترفع ${ok} من ${fs.length}`);
    };
    /* ---------- 🌐 المنصات: نفس الفولدرات ونفس الجدولة المفتوحة على فيسبوك/انستجرام/X/تيك توك + حراج يدوي ---------- */
    async function socialPanel() {
      const ICON = {facebook: '📘', instagram: '📸', x: '✖️', tiktok: '🎵', youtube: '▶️', haraj: '🛒'};
      const APP = {meta: {t: 'Meta (فيسبوك + انستجرام)', id: 'App ID', sec: 'App Secret', dev: 'https://developers.facebook.com/apps', how: 'اعمل تطبيق Business، ضيف «Facebook Login for Business» و«Instagram Graph API»، وحط رابط الرجوع ده في Valid OAuth Redirect URIs. حساب الانستجرام لازم يكون Business/Creator ومربوط بصفحة الفيسبوك.'},
        x: {t: 'X (تويتر)', id: 'Client ID', sec: 'Client Secret', dev: 'https://developer.x.com/en/portal/dashboard', how: 'في إعدادات التطبيق: User authentication ← OAuth 2.0، النوع Web App، الصلاحية Read and write، وحط رابط الرجوع ده في Callback URL. النشر على X مدفوع بالرسالة (اشحن رصيد Credits).'},
        google: {t: 'يوتيوب (جوجل)', id: 'Client ID', sec: 'Client Secret', dev: 'https://console.cloud.google.com/apis/credentials', how: 'في Google Cloud: فعّل YouTube Data API v3، واعمل OAuth client من نوع Web application، وحط رابط الرجوع ده في Authorized redirect URIs. كل صورة بتتحول على السيرفر لفيديو Shorts قصير (8 ثواني) وبيترفع. لحد ما جوجل يراجع التطبيق، الفيديوهات بتنزل «خاص».'},
        tiktok: {t: 'تيك توك', id: 'Client Key', sec: 'Client Secret', dev: 'https://developers.tiktok.com/apps', how: 'ضيف Login Kit و Content Posting API (فعّل Direct Post)، وحط رابط الرجوع ده في Redirect URI، ووثّق الدومين في URL properties. لحد ما تيك توك يوافق على التطبيق (audit) النشر بيبقى «لصاحب الحساب بس».'}};
      const k = modal('🌐 النشر على المنصات', '<div id="sob"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
      let S2;
      const load = async () => { S2 = await API.req('GET', '/social'); draw2(); };
      const fn = f => (S2.folders || {})[f] || f;
      const draw2 = () => {
        const ch = S2.channels.map(c => `<div class="card" style="padding:10px;margin:6px 0;border:1px solid #2a3942;border-radius:10px">
          <div class="row" style="justify-content:space-between;gap:6px;flex-wrap:wrap"><b>${ICON[c.p] || ''} ${esc(c.pname)} — ${esc(c.name)}</b>
          <span><label><input type="checkbox" data-on="${esc(c.id)}" ${c.on ? 'checked' : ''}> شغال</label> <button class="btn ghost" data-rm="${esc(c.id)}">حذف</button></span></div>
          <div class="muted" style="font-size:12.5px;margin-top:4px">${c.last ? (c.last.ok ? '✅ آخر نشر ' : '⚠️ آخر محاولة ') + new Date(c.last.at * 1000).toLocaleString('ar-EG') + (c.last.msg ? ' — ' + esc(c.last.msg) : '') : 'لسه ما نشرش'}${c.note ? '<br>ℹ️ ' + esc(c.note) : ''}</div>
          <div style="font-size:12.5px;margin-top:6px">${S2.enabled.map(f => { const g = c.progress[f] || {}; return `<label style="display:inline-block;margin:2px 8px 2px 0"><input type="checkbox" data-f="${esc(c.id)}" value="${esc(f)}" ${c.folders.includes(f) ? 'checked' : ''}> ${esc(fn(f))} <span class="muted">(دورة ${g.round || 1}: ${g.done || 0}/${g.of || 0})</span></label>`; }).join('')}</div></div>`).join('') || '<p class="muted">لسه مفيش حسابات مربوطة.</p>';
        const apps = Object.entries(APP).map(([a, d]) => { const A = S2.apps[a]; return `<details style="margin:6px 0"><summary><b>${esc(d.t)}</b> ${A.id && A.has_secret ? '✓ جاهز' : '— محتاج بيانات التطبيق'}</summary>
          <p class="muted" style="font-size:12.5px">${esc(d.how)} <a href="${d.dev}" target="_blank" rel="noopener">صفحة المطورين</a></p>
          <div class="muted" style="font-size:12px">رابط الرجوع (انسخه زي ما هو):</div><input readonly value="${esc(A.redirect)}" style="direction:ltr;width:100%;font-size:12px" onclick="this.select()">
          <input data-aid="${a}" placeholder="${esc(d.id)}" value="${esc(A.id)}" style="direction:ltr;width:100%;margin-top:6px">${a === 'meta' ? `<input data-acfg="meta" placeholder="Configuration ID (تسجيل دخول فيسبوك للأعمال ← عمليات التكوين)" value="${esc(A.config || '')}" style="direction:ltr;width:100%;margin-top:6px">` : ''}
          <input data-asec="${a}" type="password" autocomplete="new-password" placeholder="${esc(d.sec)}${A.has_secret ? ' (محفوظ — سيبه فاضي لو مش هتغيره)' : ''}" style="direction:ltr;width:100%;margin-top:6px">
          <button class="btn ghost" data-asave="${a}" style="margin-top:6px">حفظ</button></details>`; }).join('');
        const packs = (S2.packs || []).map(p => `<div class="row" style="gap:8px;align-items:center;margin:6px 0"><img src="${esc(p.url)}" style="width:56px;height:56px;object-fit:cover;border-radius:8px">
          <div style="flex:1;font-size:12.5px">${esc(fn(p.f))}<br><span class="muted">${esc(p.cap)}</span></div>
          <a class="btn ghost" href="${esc(p.url)}" download target="_blank">⬇️</a><button class="btn ghost" data-pcp="${esc(p.id)}">📋 النص</button><button class="btn ghost" data-pok="${esc(p.id)}">✓ نزّلته</button></div>`).join('');
        $('#sob', k).innerHTML = `<p class="muted" style="margin-top:0">كل يوم الساعة ${S2.hour}ص كل حساب مربوط بياخد صورة من كل فولدر متعلّم عليه — بنفس الجدولة المفتوحة: من أول صورة اترفعت لآخرها وبعدين من الأول، والجديد بيدخل في الدور. كل حساب ليه دورته، فالحسابات ما بتنشرش نفس الصورة في نفس اليوم.${S2.queue ? ' • في الطابور: ' + S2.queue : ''}</p>
          <div class="row" style="gap:8px;flex-wrap:wrap">${['meta', 'google', 'x', 'tiktok'].map(a => { const A = S2.apps[a], ok = A && A.id && A.has_secret, L = {meta: '📘📸 ربط فيسبوك + انستجرام', google: '▶️ ربط يوتيوب', x: '✖️ ربط X', tiktok: '🎵 ربط تيك توك'}[a]; return `<button class="btn${ok ? '' : ' ghost'}" data-con="${a}">${L}${ok ? '' : ' (محتاج إعداد ⚙️)'}</button>`; }).join('')}<button class="btn ghost" data-con="haraj">🛒 إضافة حراج</button><button class="btn" id="sonow" style="background:#7c3aed">🚀 انشر دلوقتي على المنصات</button><button class="btn ghost" id="sorel">🔄</button></div>
          <h4>الحسابات المربوطة</h4>${ch}
          ${packs ? '<h4>🛒 إعلانات حراج الجاهزة</h4><p class="muted" style="font-size:12.5px">حراج مالوش نشر أوتوماتيك رسمي، فالسيستم بيجهزلك الإعلان كل يوم: نزّل الصورة وانسخ النص وانشره من تطبيق حراج.</p>' + packs : ''}
          <h4>⚙️ بيانات تطبيقات المنصات (مرة واحدة)</h4><p class="muted" style="font-size:12.5px">الربط رسمي: بتدوس «ربط»، صفحة المنصة نفسها بتفتح، توافق، وترجع. المفاتيح بتتحفظ على السيرفر بس وما بتظهرش تاني.</p>${apps}
          <h4>📜 السجل</h4>${(S2.log || []).slice(0, 25).map(l => `<div class="muted" style="font-size:12px">${new Date(l.at * 1000).toLocaleString('ar-EG')} — ${l.ok ? '✅' : '⚠️'} ${esc(l.ch)} • ${esc(fn(l.f))}${l.msg && !l.ok ? ' — ' + esc(l.msg) : ''}</div>`).join('') || '<p class="muted">لسه مفيش.</p>'}`;
        $$('[data-con]', k).forEach(b => b.onclick = async () => {
          const a = b.dataset.con; let body = {app: a};
          if (a === 'haraj') { const n = prompt('اسم حساب حراج (للتمييز بس):', 'حراج'); if (n === null) return; body.name = n; }
          else { const A = S2.apps[a]; if (!A || !A.id || !A.has_secret) { const d = $(`[data-aid="${a}"]`, k).closest('details'); d.open = true; d.scrollIntoView({behavior: 'smooth', block: 'center'}); d.style.outline = '2px solid #f59e0b';
            return alertBox('⚙️ محتاج خطوة قبل الربط', `<p>${esc(APP[a].t)} مش بيتربط بتسجيل دخول عادي. لازم الأول تعمل «تطبيق مطوّر» على صفحة المطورين بتاعة المنصة، وتحط الـ${esc(APP[a].id)} والـ${esc(APP[a].sec)} في الخانة اللي اتفتحت تحت ودوس «حفظ».</p><p>بعدها زرار «ربط» هيفتح صفحة المنصة نفسها توافق فيها، وترجع.</p>`); } }
          try {
            const r = await API.req('POST', '/social/connect', body);
            if (!r.url) { S2 = r; draw2(); return; }
            const w = window.open(r.url, '_blank');   // في تطبيق الموبايل بيفتح متصفح الجهاز على صفحة المنصة مباشرة
            if (!w) location.href = r.url;
            toast('كمّل الموافقة في صفحة المنصة، وبعدين ارجع هنا ودوس 🔄', 8000);
          } catch (e) { toast(e.message, 6000); }
        });
        $$('[data-asave]', k).forEach(b => b.onclick = async () => { const a = b.dataset.asave; try { S2 = await API.req('POST', '/social/apps', Object.assign({app: a, id: $(`[data-aid="${a}"]`, k).value.trim(), secret: $(`[data-asec="${a}"]`, k).value.trim()}, $(`[data-acfg="${a}"]`, k) ? {config: $(`[data-acfg="${a}"]`, k).value.trim()} : {})); draw2(); toast('اتحفظ ✅'); } catch (e) { toast(e.message, 5000); } });
        $$('[data-on]', k).forEach(b => b.onchange = async () => { S2 = await API.req('POST', '/social/channel', {id: b.dataset.on, on: b.checked ? 1 : 0}); draw2(); });
        $$('[data-rm]', k).forEach(b => b.onclick = async () => { if (!confirm('تشيل الحساب ده من النشر؟')) return; S2 = await API.req('POST', '/social/channel', {id: b.dataset.rm, remove: 1}); draw2(); });
        $$('[data-f]', k).forEach(b => b.onchange = async () => { const id = b.dataset.f; const fs = $$(`[data-f="${id}"]`, k).filter(x => x.checked).map(x => x.value); S2 = await API.req('POST', '/social/channel', {id, folders: fs}); draw2(); });
        $$('[data-pok]', k).forEach(b => b.onclick = async () => { S2 = await API.req('POST', '/social/pack', {id: b.dataset.pok}); draw2(); });
        $$('[data-pcp]', k).forEach(b => b.onclick = async () => { const p = S2.packs.find(x => x.id === b.dataset.pcp); try { await navigator.clipboard.writeText(p.cap); toast('اتنسخ ✅'); } catch (e) { prompt('انسخ النص:', p.cap); } });
        $('#sorel', k).onclick = () => load().catch(e => toast(e.message));
        $('#sonow', k).onclick = async () => { if (!confirm('تنشر دلوقتي صورة من كل فولدر على كل الحسابات المربوطة؟')) return; try { S2 = await API.req('POST', '/social/now', {}); draw2(); toast('🚀 ' + S2.text, 7000); } catch (e) { toast(e.message, 6000); } };
      };
      window.addEventListener('message', e => { if (e.data === 'mwc-social' && document.body.contains(k)) load(); });
      try { await load(); } catch (e) { $('#sob', k).innerHTML = '<p class="muted">' + esc(e.message) + '</p>'; }
    }
    async function chatgptKey() {
      let r; try { r = await API.req('POST', '/status-media/key', {}); } catch (e) { return toast(e.message); }
      const txt = `ارفع صور حالات واتساب لأكسجين على المكتبة دي.\n1) اقرا التعليمات والحسابات والأرقام الأول (GET):\n${r.brief}?key=${r.key}\n2) ارفع كل صورة (POST JSON) على:\n${r.upload}?key=${r.key}\nالمفتاح في الرابط نفسه (مش محتاج هيدر). الحقول: folder, category, account_id, caption, name, و data (الصورة base64) أو url (رابط https للصورة) — التفاصيل في رد التعليمات.`;
      const k = modal('🤖 ربط ChatGPT بالمكتبة', `<p class="muted" style="margin-top:0">انسخ الكلام ده والصقه لـ ChatGPT (الإصدار اللي بيقدر يبعت طلبات للإنترنت، زي GPT مخصص بـ Action). الصور اللي بيرفعها بتدخل «تحت المراجعة» وما تتنشرش غير بموافقتك. المفتاح سري — ما تنشرهوش.</p><textarea id="kt" rows="9" readonly style="direction:ltr;font-size:12px">${esc(txt)}</textarea>`,
        '<button class="btn" id="kcp">📋 نسخ</button><button class="btn ghost" id="knew">مفتاح جديد</button><button class="btn ghost" id="koff">إلغاء الربط</button><button class="btn ghost" data-close>قفل</button>');
      $('#kcp', k).onclick = async () => { try { await navigator.clipboard.writeText($('#kt', k).value); toast('اتنسخ ✅'); } catch (e) { $('#kt', k).select(); document.execCommand('copy'); toast('اتنسخ'); } };
      $('#knew', k).onclick = async () => { if (!confirm('المفتاح القديم هيبطل يشتغل. تكمل؟')) return; await API.req('POST', '/status-media/key', {new: 1}); k.remove(); chatgptKey(); };
      $('#koff', k).onclick = async () => { if (!confirm('تقفل ربط ChatGPT؟')) return; await API.req('POST', '/status-media/key', {revoke: 1}); k.remove(); toast('اتقفل'); reload(); };
      D.has_key = true;
    }
    try { await reload(); } catch (e) { $('#smb', m).innerHTML = '<p class="muted">' + esc(e.message) + '</p>'; }
  }
  // صورة الستوري: أقصى ضلع 1920 بكسل وJPEG — أخف في الرفع والإرسال، ونفس الجودة على الموبايل
  function shrink(file) {
    return new Promise((ok, bad) => {
      const fr = new FileReader(); fr.onerror = () => bad(new Error('تعذّر قراءة الملف'));
      fr.onload = () => { const img = new Image(); img.onerror = () => bad(new Error('مش صورة'));
        img.onload = () => { const k = Math.min(1, 1920 / Math.max(img.width, img.height)); if (k === 1 && file.size < 1.5e6) return ok(fr.result);
          const cv = document.createElement('canvas'); cv.width = Math.round(img.width * k); cv.height = Math.round(img.height * k);
          cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height); ok(cv.toDataURL('image/jpeg', 0.88)); };
        img.src = fr.result; };
      fr.readAsDataURL(file);
    });
  }

  /* ---------- الأزرار ---------- */
  function headBtn() {
    const h = document.getElementById('chead'); if (!h || !S.curChat || h.querySelector('#hRR') || !can('chat_send')) return;
    const b = document.createElement('button'); b.className = 'ibtn'; b.id = 'hRR'; b.title = 'ردود جاهزة (نص + صوت)'; b.textContent = '🎙️'; b.style.fontSize = '19px';
    b.onclick = e => { e.stopPropagation(); openRR(b, S.curChat); };
    const ai = h.querySelector('#hAi') || h.querySelector('#hTr') || h.querySelector('#hCall');
    ai ? ai.before(b) : h.append(b);
  }
  const ch = document.getElementById('chead');
  if (ch) new MutationObserver(headBtn).observe(ch, {childList: true});
  headBtn();
  const side = document.querySelector('#side .head');
  if (side && !document.getElementById('btnRR')) {
    const b1 = document.createElement('button'); b1.className = 'ibtn'; b1.id = 'btnRR'; b1.title = 'رسالة جاهزة لرقم جديد (نص + صوت)'; b1.textContent = '🎙️'; b1.style.fontSize = '19px';
    b1.onclick = e => { e.stopPropagation(); openRR(b1, 0); };
    const b2 = document.createElement('button'); b2.className = 'ibtn'; b2.id = 'btnSM'; b2.title = 'فولدرات الستوري'; b2.textContent = '🖼️'; b2.style.fontSize = '19px';
    b2.onclick = e => { e.stopPropagation(); statusFolders(); };
    const n = document.getElementById('btnNew'); n ? n.before(b1, b2) : side.append(b1, b2);
    const gate = () => { b2.style.display = can('settings') || can('campaigns') ? '' : 'none'; b1.style.display = can('chat_send') ? '' : 'none'; };
    gate(); setInterval(gate, 5000);
  }
  // زرار عايم فوق 🤖 (علي: «فوق الـAI»): في المحادثة = ردود جاهزة للعميل ده، برّه = رسالة جاهزة لرقم جديد + الفولدرات
  if (!document.getElementById('fabRR')) {
    const f = document.createElement('button'); f.id = 'fabRR'; f.title = 'ردود جاهزة (نص + صوت)'; f.textContent = '🎙️';
    f.style.cssText = 'position:fixed;left:12px;bottom:146px;z-index:99998;width:48px;height:48px;border-radius:50%;border:0;background:#00a884;color:#111b21;font-size:22px;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.3);cursor:pointer';
    f.onclick = e => { e.stopPropagation();
      if (S.curChat && document.body.classList.contains('inchat') || (S.curChat && innerWidth > 760)) return openRR(f, S.curChat);
      menu([['🎙️ رسالة جاهزة لرقم جديد', () => openRR(f, 0)], (can('settings') || can('campaigns')) ? ['🖼️ فولدرات الستوري', () => statusFolders()] : null, can('settings') ? ['⚙️ تعديل الردود الجاهزة', () => editReplies()] : null].filter(Boolean), e); };
    document.body.append(f);
  }

  /* ================= 🤖 مساعد الواتساب (جوه المركز بس) ================= */
  const AG = {k: 'mwca_agent', h: []};
  try { AG.h = JSON.parse(sessionStorage.getItem(AG.k) || '[]'); } catch (e) {}
  const agSave = () => { try { sessionStorage.setItem(AG.k, JSON.stringify(AG.h.slice(-40))); } catch (e) {} };
  css.textContent += '#ag{position:fixed;inset:0;z-index:100000;background:var(--bg,#0b141a);display:flex;flex-direction:column}@media(min-width:761px){#ag{inset:auto 16px 16px auto;width:440px;height:min(680px,90dvh);border-radius:16px;border:1px solid var(--line,#2a3942);box-shadow:0 14px 40px rgba(0,0,0,.5);overflow:hidden}}'
    + '#ag .agh{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#7c3aed;color:#fff}#ag .agh b{flex:1}#ag .agh button{background:none;border:0;color:#fff;font-size:20px;cursor:pointer}'
    + '#ag .ags{font-size:12px;padding:6px 12px;background:var(--panel2,#202c33);color:var(--muted,#8696a0)}'
    + '#ag .agm{flex:1;overflow-y:auto;padding:12px;display:flex;flex-direction:column;gap:8px}'
    + '#ag .b{max-width:90%;padding:8px 11px;border-radius:12px;white-space:pre-wrap;line-height:1.6;font-size:14px}#ag .b.u{align-self:flex-start;background:#005c4b;color:#e9edef}#ag .b.a{align-self:flex-end;background:var(--panel2,#202c33);color:var(--text,#e9edef)}'
    + '#ag .rc{display:flex;gap:8px;align-items:center;padding:6px;border-bottom:1px solid var(--line,#2a3942);font-size:13px;cursor:pointer}#ag .rc small{color:var(--muted,#8696a0);display:block}'
    + '#ag .pc{border:1px solid #7c3aed;border-radius:12px;padding:8px;margin-top:6px;background:rgba(124,58,237,.08)}#ag .pc .rl{max-height:40dvh;overflow-y:auto;margin:6px 0}'
    + '#ag .agf{display:flex;gap:6px;padding:8px;border-top:1px solid var(--line,#2a3942);background:var(--panel2,#202c33)}#ag .agf textarea{flex:1;resize:none;border-radius:20px;padding:9px 14px;border:0;background:var(--panel3,#2a3942);color:inherit;font:inherit;max-height:120px}'
    + '#ag .agf button{width:42px;height:42px;border-radius:50%;border:0;background:#7c3aed;color:#fff;font-size:18px;cursor:pointer;flex:none}#ag .chips{display:flex;gap:6px;overflow-x:auto;padding:0 8px 8px;background:var(--panel2,#202c33)}#ag .chips button{flex:none;border:1px solid var(--line,#2a3942);background:none;color:inherit;border-radius:16px;padding:5px 10px;font-size:12px;cursor:pointer}';
  const CHIPS = ['حالة الرد الآلي', 'وقف الرد الآلي النهارده', 'وقف الرد الآلي للمحادثات الجديدة', 'شغل الرد الآلي', 'ابعت لكل العملاء اللي تواصلنا معاهم الأسبوع ده: ', 'دور على ', 'حالة الإرسال', 'مساعدة'];
  function agState(st) { const e = document.getElementById('agst'); if (e && st) e.textContent = st.bot + (st.queue ? ' • 📣 في الطابور: ' + st.queue : ''); }
  function agOpen() {
    if (document.getElementById('ag')) return;
    const w = document.createElement('div'); w.id = 'ag'; w.dir = 'rtl';
    w.innerHTML = '<div class="agh"><span style="font-size:20px">🤖</span><b>مساعد الواتساب</b><button id="agclr" title="محادثة جديدة">🧹</button><button id="agx" title="قفل">✕</button></div><div class="ags" id="agst">…</div><div class="agm" id="agm"></div>'
      + '<div class="chips">' + CHIPS.map(c => `<button data-c="${esc(c)}">${esc(c.replace(/: $/, '…').replace(/ $/, '…'))}</button>`).join('') + '</div>'
      + '<div class="agf"><textarea id="agt" rows="1" placeholder="اكتب أمر… «وقف الرد الآلي لبكره»"></textarea><button id="agmic" title="بالصوت">🎤</button><button id="agsend" title="تنفيذ">➤</button></div>';
    document.body.append(w);
    const box = $('#agm', w), ta = $('#agt', w);
    const add = (role, text, extra) => { const b = document.createElement('div'); b.className = 'b ' + (role === 'user' ? 'u' : 'a'); b.textContent = text; box.append(b); if (extra) extra(b); box.scrollTop = box.scrollHeight; return b; };
    const chats = (b, L) => { const d = document.createElement('div'); d.style.marginTop = '6px'; d.innerHTML = L.map(c => `<div class="rc" data-chat="${c.chat}"><span>💬</span><span style="flex:1;min-width:0"><b>${esc(c.name || ('0' + String(c.phone).slice(-9)))}</b> <span class="muted">${esc('0' + String(c.phone).slice(-9))}</span>${c.acc ? ' • ' + esc(c.acc) : ''}<small>${esc(c.preview || '')}</small></span></div>`).join(''); b.append(d);
      $$('[data-chat]', d).forEach(r => r.onclick = () => { const id = +r.dataset.chat; if (!id) return; w.remove(); if (typeof openChat === 'function') openChat(id); }); };
    const card = (b, p) => {
      const d = document.createElement('div'); d.className = 'pc';
      const rec = p.recipients || []; const multi = p.kind === 'broadcast';
      d.innerHTML = `<div style="font-weight:700;white-space:pre-wrap">${esc(p.summary || '')}</div>`
        + (rec.length ? `${multi ? '<div style="display:flex;gap:8px;margin-top:6px"><button class="btn ghost" data-all="1" style="padding:3px 10px">الكل</button><button class="btn ghost" data-all="0" style="padding:3px 10px">ولا حد</button><span class="muted" id="cnt"></span></div>' : ''}<div class="rl">${rec.map((c, i) => `<label class="rc"><input type="checkbox" checked data-i="${i}" style="width:auto"><span style="flex:1;min-width:0"><b>${esc(c.name || ('0' + String(c.phone).slice(-9)))}</b> <span class="muted">${esc('0' + String(c.phone).slice(-9))}</span>${c.acc ? ' • ' + esc(c.acc) : ''}<small>${esc(c.preview || '')}</small></span></label>`).join('')}</div>` : '')
        + '<div style="display:flex;gap:8px;margin-top:6px"><button class="btn" data-go="1">✅ تنفيذ</button><button class="btn ghost" data-go="0">إلغاء</button></div>';
      b.append(d);
      const cnt = () => { const c = $('#cnt', d); if (c) c.textContent = $$('input[data-i]:checked', d).length + ' / ' + rec.length; };
      $$('input[data-i]', d).forEach(i => i.onchange = cnt); cnt();
      $$('[data-all]', d).forEach(x => x.onclick = () => { $$('input[data-i]', d).forEach(i => i.checked = x.dataset.all === '1'); cnt(); });
      $$('[data-go]', d).forEach(x => x.onclick = async () => {
        $$('button', d).forEach(y => y.disabled = true);
        const sel = $$('input[data-i]:checked', d).map(i => rec[+i.dataset.i]);
        try {
          const r = await API.req('POST', '/agent/confirm', {id: p.id, cancel: x.dataset.go === '0', pick: multi ? sel.map(c => c.chat) : sel.map(c => c.phone)});
          agState(r.state); AG.h.push({role: 'assistant', text: r.text}); agSave(); add('assistant', r.text);
          if (r.open && typeof openChat === 'function') { if (typeof renderList === 'function') renderList(); }
        } catch (e) { add('assistant', '⚠️ ' + e.message); $$('button', d).forEach(y => y.disabled = false); }
      });
    };
    AG.h.forEach(m => add(m.role, m.text));
    if (!AG.h.length) add('assistant', 'أهلًا 👋 أنا مساعد الواتساب: بدوّر على العملاء والرسايل، أبعت لحد أو رسالة جماعية وتختار مين يستلم، وأوقف/أشغّل الرد الآلي. اكتب «مساعدة» تشوف أمثلة.');
    const send = async (txt) => {
      const t = (txt ?? ta.value).trim(); if (!t) return; ta.value = '';
      add('user', t); const hist = AG.h.slice(-6); AG.h.push({role: 'user', text: t}); agSave();
      const wait = add('assistant', '…');
      try {
        const r = await API.req('POST', '/agent', {text: t, history: hist});
        wait.remove(); agState(r.state); AG.h.push({role: 'assistant', text: r.text}); agSave();
        add('assistant', r.text, b => { if (r.chats && r.chats.length) chats(b, r.chats); if (r.pending) card(b, r.pending); });
      } catch (e) { wait.textContent = '⚠️ ' + e.message; }
    };
    $('#agsend', w).onclick = () => send();
    ta.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
    $$('[data-c]', w).forEach(b => b.onclick = () => { const c = b.dataset.c; if (/[: ]$/.test(c)) { ta.value = c; ta.focus(); } else send(c); });
    $('#agx', w).onclick = () => w.remove();
    $('#agclr', w).onclick = () => { AG.h = []; agSave(); box.innerHTML = ''; add('assistant', 'محادثة جديدة — اكتب أمرك.'); };
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition; let rec = null;
    $('#agmic', w).onclick = () => { if (!SR) return toast('المتصفح ده مش بيدعم الكلام — اكتب الأمر'); if (rec) { rec.stop(); return; }
      rec = new SR(); rec.lang = 'ar-SA'; rec.interimResults = true; const base = ta.value ? ta.value + ' ' : '';
      rec.onresult = e => { let t = ''; for (const x of e.results) t += x[0].transcript; ta.value = base + t; };
      rec.onend = () => { rec = null; $('#agmic', w).textContent = '🎤'; }; $('#agmic', w).textContent = '⏹'; rec.start(); };
    API.req('GET', '/agent/state').then(agState).catch(() => { const e = $('#agst', w); if (e) e.textContent = ''; });
    setTimeout(() => ta.focus(), 50);
  }
  // زرار 🤖 العايم (من إضافة الموقع) كان بيودّي لتطبيق الموقع — دلوقتي بيفتح مساعد الواتساب هنا
  document.addEventListener('click', e => { const a = e.target.closest && e.target.closest('a[href*="staff/assistant"]'); if (!a) return; e.preventDefault(); e.stopPropagation(); agOpen(); }, true);
  window.mwcAgent = agOpen;


  /* ===== صوت رسايل الواتساب جوه تطبيق «واتساب الإدارة» (علي 2026-12-17: «مفيش رسائل صوتية شغالة») =====
   * المركز كان بيسكت الصوت جوه التطبيق ومستني خدمة الموبايل تقوله، والخدمة ساكتة طول ما التطبيق مفتوح — فمحدش بيقول حاجة.
   * دلوقتي: بالنهار «وصلتك رسالة جديدة» بالصوت الرجالي، وبالليل (10 م → 6 ص) رنين بس — زي إعداد «وضع التنبيهات». */
  function nightNow() {
    let n = {on: true, from: '22:00', to: '06:00'}, mode = 'voice';
    try { const d = JSON.parse(localStorage.getItem('mwca_alert') || 'null'); if (d) { n = Object.assign(n, d.night || {}); mode = d.alertMode || mode; } } catch (e) {}
    if (mode === 'ring') return true; if (!n.on) return false;
    const t = new Date(), cur = String(t.getHours()).padStart(2, '0') + ':' + String(t.getMinutes()).padStart(2, '0');
    return n.from <= n.to ? (cur >= n.from && cur < n.to) : (cur >= n.from || cur < n.to);
  }
  let lastVoice = 0;
  function waVoice() {
    if (localStorage.getItem('mwc_voice') === '0' || (typeof S !== 'undefined' && !S.sound)) return;
    if (Date.now() - lastVoice < 8000) return; lastVoice = Date.now();
    if (nightNow()) { try { SND.incoming(); setTimeout(() => SND.incoming(), 900); } catch (e) {} return; }
    try { const a = new Audio((window.MWC_API || '').replace(/\/mwc\/v1\/?$/, '/mutqan/v1') + '/voice?k=message'); a.volume = 1; a.play().catch(() => { try { SND.incoming(); } catch (e) {} }); } catch (e) {}
  }
  if (window.Capacitor && typeof notify === 'function' && !window.__mwcaNotify) {
    window.__mwcaNotify = notify;
    window.notify = function (chat, m) {
      window.__mwcaNotify(chat, m);
      try { if (m && m.dir !== 'out' && !document.hidden && (S.curChat !== chat.id)) setTimeout(waVoice, 700); } catch (e) {}
    };
  }

  // قايمة الإشعارات/الإعدادات: مدخل تاني للفولدرات
  window.mwcStatusFolders = statusFolders; window.mwcReady = openRR;
})();
