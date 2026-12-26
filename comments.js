/* 💬 التعليقات والرد الآلي (علي 2026-12-26) — بيشتغل في /publish/ وفي مركز الواتساب بنفس أدوات lib-publish.js */
(function () {
  'use strict';
  if (typeof API === 'undefined' || !API.req) return;
  const ICON = {facebook: '📘', instagram: '📸', youtube: '▶️', tiktok: '🎵', messenger: '💬', igdm: '✉️'};
  const MODE = {off: 'مقفول', draft: 'يقترح وأنا أوافق', ready: 'آلي: ردود جاهزة بس', ai: 'آلي: جاهز + ذكاء اصطناعي'};
  const TABS = {open: 'محتاج رد', replied: 'اترد عليه', skip: 'متجاهَل'};
  async function open(first) {
    const m = modal('💬 التعليقات والرد الآلي', '<div id="cmb"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
    let S, view = first || 'box', tab = 'open', plat = '', todo = null, tch = '';
    const B = $('#cmb', m), isOpen = x => ['new', 'wait', 'human', 'sending'].includes(x.st);
    const act = async (b, fn) => { b.disabled = true; try { await fn(); } catch (e) { toast('⚠️ ' + e.message, 7000); } b.disabled = false; };
    const load = async () => { S = await API.req('GET', '/comments'); draw(); };
    const cfg = async (b, body, msg) => act(b, async () => { S = await API.req('POST', '/comments/cfg', body); toast(msg || '✅ اتحفظ'); draw(); });
    const card = x => `<div data-i="${esc(x.id)}" style="border:1px solid #2a3942;border-radius:12px;padding:12px;margin:8px 0">
      <div class="row" style="flex-wrap:wrap;gap:6px"><b>${ICON[x.p] || ''} ${esc(x.who || 'من غير اسم')}</b><span class="muted" style="font-size:12.5px">${esc(S.platforms[x.p])}${x.at > 1 ? ' • ' + new Date(x.at * 1000).toLocaleString('ar-EG') : ''} • ${esc(S.intents[x.intent] || '')}</span>${/^https:\/\//.test(x.url) ? `<a href="${esc(x.url)}" target="_blank" rel="noopener" style="font-size:12.5px">افتحه</a>` : ''}</div>
      <p style="margin:6px 0;white-space:pre-wrap;overflow-wrap:anywhere">${esc(x.text || '(من غير كلام)')}</p>
      ${x.title ? `<div class="muted" style="font-size:12px">على: ${esc(x.title.slice(0, 90))}</div>` : ''}${x.err ? `<div style="color:#f59e0b;font-size:12.5px">⚠️ ${esc(x.err)}</div>` : ''}
      ${x.st === 'sending' ? '<div style="color:#f59e0b;font-size:13px">الرد كان بيتبعت والاتصال اتقطع. افتح التعليق واتأكد: اتنشر ولا لأ؟</div><div class="row" style="flex-wrap:wrap;margin-top:6px"><button class="btn" data-a="seen">اتنشر</button><button class="btn ghost" data-a="back">ما اتنشرش</button></div>'
        : isOpen(x) ? `${['complaint', 'spam'].includes(x.intent) ? '<div style="color:#f15c6d;font-size:13px">محتاج ردك انت، مفيش رد آلي على ده</div>' : ''}<textarea rows="2" aria-label="الرد" placeholder="اكتب الرد">${esc(x.reply || '')}</textarea><div class="row" style="flex-wrap:wrap;margin-top:6px"><button class="btn" data-a="reply">انشر الرد</button><button class="btn ghost" data-a="suggest">اقترح رد</button><button class="btn ghost" data-a="skip">تجاهل</button></div>`
        : x.st === 'replied' ? `<div style="border-inline-start:3px solid #00a884;padding-inline-start:8px;font-size:14px">${x.reply ? esc(x.reply) : '<span class="muted">اترد عليه من المنصة</span>'} <span class="muted" style="font-size:12px">${({ai: 'ذكاء اصطناعي', ready: 'رد جاهز', user: 'منك'})[x.by] || ''}</span></div>` : '<button class="btn ghost" data-a="back">رجّعه</button>'}</div>`;
    const vBox = () => {
      const L = S.items.filter(x => (!plat || x.p === plat) && (tab === 'open' ? isOpen(x) : x.st === tab));
      return `<div class="row" style="flex-wrap:wrap;gap:6px">${Object.entries(TABS).map(([k, v]) => `<button class="btn ${tab === k ? '' : 'ghost'}" data-t="${k}">${v} (${S.items.filter(x => (!plat || x.p === plat) && (k === 'open' ? isOpen(x) : x.st === k)).length})</button>`).join('')}
        <select id="cmp" aria-label="المنصة" style="width:auto"><option value="">كل المنصات</option>${Object.entries(S.platforms).map(([k, v]) => `<option value="${k}" ${plat === k ? 'selected' : ''}>${v}</option>`).join('')}</select><button class="btn ghost" id="cmsync">🔄 هات الجديد</button></div>
        ${L.slice(0, 80).map(card).join('') || `<p class="muted" style="padding:24px 0;text-align:center">${tab === 'open' ? 'مفيش تعليقات مستنية رد' : 'مفيش حاجة هنا'}</p>`}`;
    };
    const vSet = () => `<div class="row" style="flex-wrap:wrap;margin-bottom:8px">${S.cfg.stop ? '<button class="btn" id="cmgo">▶️ رجّع الرد الآلي</button><span style="color:#f59e0b">الرد الآلي واقف على كل المنصات</span>' : '<button class="btn ghost" id="cmstop">⏸️ وقّف الرد الآلي كله</button>'}</div>
      ${Object.entries(S.platforms).map(([p, n]) => { const C = S.channels.filter(c => c.p === p); return `<div style="border:1px solid #2a3942;border-radius:12px;padding:12px;margin:8px 0"><div class="row" style="flex-wrap:wrap"><b class="grow">${ICON[p]} ${n}</b><select data-mode="${p}" aria-label="وضع ${n}" style="width:auto">${Object.entries(MODE).map(([k, v]) => `<option value="${k}" ${S.cfg.mode[p] === k ? 'selected' : ''}>${v}</option>`).join('')}</select></div>
        <div class="muted" style="font-size:12.5px;margin-top:4px">${C.length ? C.map(c => `${esc(c.name)}: ${c.err ? `<span style="color:#f59e0b">⚠️ ${esc(c.err)}</span>` : c.write === false ? '<span style="color:#f59e0b">⚠️ بيقرا بس. اربط القناة تاني عشان يقدر يرد</span>' : c.at ? '✅ آخر سحب ' + new Date(c.at * 1000).toLocaleTimeString('ar-EG') : 'لسه ما اتسحبش'}`).join('<br>') : p === 'tiktok' ? 'محتاج مفتاح Windsor.ai (تحت)' : 'مفيش حساب مربوط'} • ردود آلية النهارده: ${S.used[p]}</div></div>`; }).join('')}
      <div class="fld"><label for="cmday">أقصى ردود آلية في اليوم لكل منصة</label><input id="cmday" type="number" min="0" max="200" value="${S.cfg.day}" style="width:100px"> <button class="btn ghost" id="cmdays">حفظ</button></div>
      <details><summary><b>🎵 ربط تعليقات تيك توك (Windsor.ai)</b> ${S.cfg.has_wkey ? '✓' : ''}</summary><p class="muted" style="font-size:12.5px">تطبيق تيك توك بتاعنا مالوش صلاحية تعليقات، فالقراية والرد بيعدوا على Windsor.ai. اربط حساب تيك توك هناك (TikTok Organic)، وفعّل Write actions من Settings ← API Access، وحط المفتاح ورقم الحساب هنا. البيانات عندهم ممكن تتأخر لحد 6 ساعات.</p>
        <input id="cmwk" type="password" autocomplete="new-password" placeholder="API key${S.cfg.has_wkey ? ' (محفوظ)' : ''}" style="direction:ltr;width:100%"><input id="cmwa" placeholder="Account ID" value="${esc(S.cfg.wacc)}" style="direction:ltr;width:100%;margin-top:6px"><div class="row" style="margin-top:6px"><button class="btn ghost" id="cmws">حفظ</button>${S.cfg.has_wkey ? '<button class="btn ghost" id="cmwx">شيل المفتاح</button>' : ''}</div></details>`;
    const vReady = () => `<p class="muted">كل رد في سطر، والنظام بيبدّل بينهم. اكتب {phone} في مكان الرقم وهو بيحط رقم من الرقمين.</p>${Object.keys(S.cfg.ready).map(k => `<div class="fld"><label for="cmr-${k}">${esc(S.intents[k])}</label><textarea id="cmr-${k}" data-r="${k}" rows="3">${esc(S.cfg.ready[k].join('\n'))}</textarea></div>`).join('')}<button class="btn" id="cmrs">حفظ الردود</button>`;
    const vInfo = () => { const C = S.channels.filter(c => ['facebook', 'instagram', 'youtube'].includes(c.p)); return `<p class="muted">الفيديوهات المنشورة اللي ناقصها رقم أو أحياء أو هاشتاجات. على يوتيوب بيتكمّل الوصف نفسه، وعلى فيسبوك وانستجرام بينزل تعليق من الحساب. الآلي بيعمل واحد كل 20 دقيقة من 9ص لـ10م.</p>
      ${C.map(c => `<div class="row" style="flex-wrap:wrap;margin:8px 0"><b class="grow">${ICON[c.p]} ${esc(c.name)}</b><label><input type="checkbox" data-inf="${c.p}" ${S.cfg.info[c.p] ? 'checked' : ''}> آلي</label><button class="btn ghost" data-prev="${esc(c.id)}">شوف الناقص</button></div>${c.ierr ? `<div style="color:#f59e0b;font-size:12.5px">⚠️ ${esc(c.ierr)}</div>` : ''}`).join('') || '<p>مفيش حساب مربوط</p>'}
      <div class="fld"><label for="cmid">أقصى عدد فيديوهات في اليوم لكل حساب</label><input id="cmid" type="number" min="1" max="30" value="${S.cfg.info_day}" style="width:100px"> <button class="btn ghost" id="cmids">حفظ</button></div>
      ${todo ? `<h4>ناقص بيانات: ${todo.n}</h4>${todo.todo.map(x => `<details data-v="${esc(x.id)}" style="border:1px solid #2a3942;border-radius:10px;padding:8px;margin:6px 0"><summary>${esc(x.title || x.id)}</summary><pre style="white-space:pre-wrap;font:inherit;font-size:13px">${esc(x.new)}</pre><button class="btn" data-do="${esc(x.id)}">انشره</button> ${/^https:\/\//.test(x.url) ? `<a href="${esc(x.url)}" target="_blank" rel="noopener">افتح الفيديو</a>` : ''}</details>`).join('')}` : ''}`; };
    const draw = () => {
      B.innerHTML = `<div class="row" style="flex-wrap:wrap;gap:6px;margin-bottom:12px">${Object.entries({box: '📥 الصندوق', set: '⚙️ الرد الآلي', ready: '📝 الردود الجاهزة', info: '#️⃣ بيانات الفيديوهات'}).map(([k, v]) => `<button class="btn ${view === k ? '' : 'ghost'}" data-w="${k}">${v}</button>`).join('')}</div>` + ({box: vBox, set: vSet, ready: vReady, info: vInfo})[view]();
      $$('[data-w]', B).forEach(b => b.onclick = () => { view = b.dataset.w; draw(); }); $$('[data-t]', B).forEach(b => b.onclick = () => { tab = b.dataset.t; draw(); });
      const on = (s, f) => { const e = $(s, B); if (e) e.onclick = () => f(e); };
      if ($('#cmp', B)) $('#cmp', B).onchange = e => { plat = e.target.value; draw(); };
      on('#cmsync', b => act(b, async () => { S = await API.req('POST', '/comments/sync', {}); toast('وصل ' + S.added + ' جديد'); draw(); }));
      $$('[data-a]', B).forEach(b => b.onclick = () => act(b, async () => { const d = b.closest('[data-i]'), t = $('textarea', d), r = await API.req('POST', '/comments/act', {id: d.dataset.i, do: b.dataset.a, text: t ? t.value : ''});
        if (b.dataset.a === 'suggest') { t.value = r.text; const x = S.items.find(y => y.id === d.dataset.i); if (x) x.reply = r.text; return; }
        S.items = S.items.map(x => x.id === d.dataset.i ? r.item : x); if (b.dataset.a === 'reply') toast('✅ الرد اتنشر'); draw(); }));
      $$('[data-mode]', B).forEach(s => s.onchange = () => cfg(s, {mode: {[s.dataset.mode]: s.value}}, ['ai', 'ready'].includes(s.value) ? '✅ الآلي شغال على الجديد من دلوقتي' : '✅ اتحفظ'));
      on('#cmstop', b => cfg(b, {stop: 1}, 'الرد الآلي وقف')); on('#cmgo', b => cfg(b, {stop: 0}, 'الرد الآلي رجع'));
      on('#cmdays', b => cfg(b, {day: +$('#cmday', B).value})); on('#cmids', b => cfg(b, {info_day: +$('#cmid', B).value}));
      on('#cmws', b => cfg(b, {wkey: $('#cmwk', B).value.trim(), wacc: $('#cmwa', B).value.trim()})); on('#cmwx', b => cfg(b, {wclear: 1}));
      on('#cmrs', b => { const r = {}; $$('[data-r]', B).forEach(t => r[t.dataset.r] = t.value.split('\n').map(x => x.trim()).filter(Boolean)); cfg(b, {ready: r}); });
      $$('[data-inf]', B).forEach(c => c.onchange = () => cfg(c, {info: {[c.dataset.inf]: c.checked ? 1 : 0}}));
      $$('[data-prev]', B).forEach(b => b.onclick = () => act(b, async () => { tch = b.dataset.prev; todo = await API.req('POST', '/comments/info', {ch: tch}); draw(); }));
      $$('[data-do]', B).forEach(b => b.onclick = () => act(b, async () => { await API.req('POST', '/comments/info', {ch: tch, id: b.dataset.do}); todo.todo = todo.todo.filter(x => x.id !== b.dataset.do); todo.n--; toast('✅ اتنشر'); draw(); }));
    };
    try { await load(); } catch (e) { B.textContent = '⚠️ ' + e.message; }
  }
  window.MWCCom = {open};
})();
