/* 👻 إدارة سناب شات + 📊 حالة المنصات (علي 2026-12-29) */
(function () {
  const box = 'border:1px solid #2a3942;border-radius:12px;padding:12px;margin:10px 0', isV = u => /\.(mp4|mov)$/i.test(u);
  const copy = async t => { try { await navigator.clipboard.writeText(t); toast('اتنسخ ✅'); } catch (e) { prompt('انسخ النص:', t); } };
  /* ---------- 📊 ---------- */
  const DOT = {ok: ['🟢', 'شغال'], weak: ['🟡', 'ضعيف'], down: ['🔴', 'واقف'], hand: ['🔵', 'محتاج ضغطة منك'], off: ['⚪', 'مقفول']};
  const ago = t => { if (!t) return 'لسه ما نشرش'; const h = Math.floor((Date.now() / 1000 - t) / 3600); return h < 1 ? 'من أقل من ساعة' : h < 24 ? 'من ' + h + ' ساعة' : 'من ' + Math.floor(h / 24) + ' يوم'; };
  async function health() {
    const k = modal('📊 حالة المنصات', '<div id="hlb" class="muted">بيحمّل…</div>', '<button class="btn" id="hlc">🔄 افحص الربط دلوقتي</button><button class="btn ghost" data-close>قفل</button>', true);
    const draw = d => {
      const n = s => d.ch.filter(c => c.st === s).length;
      $('#hlb', k).innerHTML = `<p style="font-size:16px;margin-top:0">🟢 ${n('ok')} شغال • 🟡 ${n('weak')} ضعيف • 🔴 ${n('down')} واقف • 🔵 ${n('hand')} محتاج ضغطة منك</p>` + d.ch.map(c => `<div style="${box}"><div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><b>${DOT[c.st][0]} ${esc(c.pname)} — ${esc(c.name)}</b><span class="muted">${DOT[c.st][1]}</span></div>
        <div class="muted" style="font-size:13px;margin-top:4px">النهارده: ${c.ok}${c.bad ? ' • فشل ' + c.bad : ''} • آخر 7 أيام: ${c.ok7} • آخر نشر ${ago(c.last)}${c.q ? ' • في الطابور ' + c.q : ''}</div>
        ${c.why ? `<div style="margin-top:6px">${esc(c.why)}${c.fix ? '<br><b>الحل:</b> ' + esc(c.fix) : ''}</div>` : ''}
        ${c.btn === 'connect' ? `<a class="btn" style="display:inline-block;margin-top:8px;text-decoration:none" href="/publish/?connect=${esc(c.app)}">🔗 اربطه تاني</a>` : c.btn === 'snap' ? '<button class="btn" data-snap style="margin-top:8px;background:#fffc00;color:#111">👻 مهام سناب</button>' : ''}</div>`).join('')
        + (d.miss.length ? `<h4>منصات لسه مفيش عليها حساب</h4><div style="display:flex;gap:8px;flex-wrap:wrap">${d.miss.map(m => m.p === 'snapchat' ? '<button class="btn ghost" data-snap>➕ سناب شات</button>' : m.ready ? `<a class="btn" style="text-decoration:none" href="/publish/?connect=${esc(m.app)}">➕ ${esc(m.pname)}</a>` : `<span class="btn ghost">${esc(m.pname)} (محتاج إعداد ⚙️)</span>`).join('')}</div>` : '');
      $$('[data-snap]', k).forEach(b => b.onclick = snap);
    };
    try { draw(await API.req('GET', '/health')); } catch (e) { $('#hlb', k).textContent = e.message; }
    $('#hlc', k).onclick = async ev => { ev.target.disabled = true; ev.target.textContent = '⏳ بيفحص كل حساب…'; try { draw(await API.req('POST', '/health/check', {})); toast('اتفحص ✅'); } catch (e) { toast(e.message, 6000); } ev.target.disabled = false; ev.target.textContent = '🔄 افحص الربط دلوقتي'; };
  }
  /* ---------- 👻 ---------- */
  async function snap() {
    const k = modal('👻 إدارة سناب شات', '<div id="snb" class="muted">بيحمّل…</div>', '<button class="btn ghost" data-close>قفل</button>', true); let S, cur = 0; const F = {};
    const post = async b => { try { S = await API.req('POST', '/snap', b); draw(); } catch (e) { toast(e.message, 6000); } };
    // ملفات الدفعة المفتوحة بس بتتحمّل من بدري: المشاركة لازم تفتح من أول ضغطة، ومن غير ما نسحب باقة النت على اليوم كله
    const ready = t => F[t.id] && F[t.id] !== 'w', KN = {spot: '🎬 سبوتلايت', story: '📹 ستوري فيديو', image: '🖼️ ستوري صورة'};
    const paint = () => $$('[data-need]', k).forEach(b => { const n = b.dataset.need.split(','), r = n.filter(id => F[id] && F[id] !== 'w').length; b.disabled = r < n.length; b.textContent = r < n.length ? `⏳ بيجهز ${r} من ${n.length}…` : b.dataset.lbl; });
    const pre = t => { if (F[t.id] || t.done) return; F[t.id] = 'w'; fetch(t.url).then(r => { if (!r.ok) throw 0; return r.blob(); }).then(b => { const v = isV(t.url); F[t.id] = new File([b], 'oxygen-' + t.id + (v ? '.mp4' : '.jpg'), {type: v ? 'video/mp4' : 'image/jpeg'}); }).catch(() => { F[t.id] = 'x'; }).then(paint); };
    const share = async (T, cap) => { try { navigator.clipboard && navigator.clipboard.writeText(cap).catch(() => {}); } catch (e) {}
      const fs = T.map(t => F[t.id]).filter(f => f instanceof File);
      if (fs.length === T.length && navigator.canShare && navigator.canShare({files: fs})) { try { await navigator.share({files: fs}); toast('بعد ما تنشر، ارجع ودوس «✓ نزلت»', 8000); } catch (e) { if (e.name !== 'AbortError') toast(e.message, 5000); } return; }
      T.forEach((t, i) => setTimeout(() => { const l = document.createElement('a'); l.href = t.url; l.download = ''; l.target = '_blank'; l.click(); }, i * 600)); toast('نزّلت الملفات: افتح سناب وارفعها من ألبوم الصور', 9000); };
    let openS = -1;
    const draw = () => {
      if (!S.acc.length) { $('#snb', k).innerHTML = `<p>اكتب يوزر سناب شات بتاع أكسجين، والباقي عليّا.</p><input id="snu" placeholder="اليوزر من غير @" style="width:100%"><button class="btn" id="sna" style="margin-top:8px">➕ ضيف الحساب</button>`; add(); return; }
      cur = Math.min(cur, S.acc.length - 1); const a = S.acc[cur], st = S.steps, dn = st.filter(x => a.steps[x.k]).length, left = a.tasks.filter(t => !t.done).length, L = a.nums[a.nums.length - 1], P = a.nums[a.nums.length - 2];
      if (openS < 0) { const f = a.tasks.find(t => !t.done); openS = f ? f.slot : 9; }
      $('#snb', k).classList.remove('muted'); $('#snb', k).innerHTML = `
        <div style="display:flex;gap:6px;flex-wrap:wrap">${S.acc.map((x, i) => `<button class="btn${i === cur ? '' : ' ghost'}" data-ac="${i}">${esc(x.name)}</button>`).join('')}<button class="btn ghost" id="snn">➕ حساب تاني</button><a class="btn ghost" href="${esc(a.view)}" target="_blank" rel="noopener" style="text-decoration:none">👁️ افتح الحساب</a></div>
        <div style="${box}"><h4 style="margin:0 0 6px">📅 شغل النهارده: نزل ${a.tasks.length - left} من ${a.tasks.length}</h4>${a.auto ? '<p class="muted">🤖 النشر آلي على الحساب ده، مش محتاج تعمل حاجة.</p>' : ''}
          <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-bottom:8px"><span class="muted">في اليوم:</span>${[[2, 10], [3, 15], [5, 25]].map(x => `<button class="btn${a.lvl === x[0] ? '' : ' ghost'}" data-lv="${x[0]}">${x[1]}</button>`).join('')}</div>
          ${S.slots.map((sl, i) => { const T = a.tasks.filter(t => t.slot === i), L = T.filter(t => !t.done); if (!T.length) return ''; const op = i === openS, ids = L.map(t => t.id);
            return `<div style="border-top:1px solid #2a3942;padding:10px 0"><button data-op="${i}" style="width:100%;text-align:right;display:flex;justify-content:space-between"><b>${L.length ? '⬜' : '✅'} ${esc(sl.t)}</b><span class="muted">${sl.h > 12 ? sl.h - 12 + ' م' : sl.h + ' ص'} • ${L.length ? L.length + ' فاضلين' : 'نزلت'} ${op ? '▲' : '▼'}</span></button>
            ${op ? (L.length ? `<div style="display:flex;gap:6px;flex-wrap:wrap;margin:10px 0 4px"><button class="btn" data-all="${i}" data-need="${ids}" data-lbl="👻 انشر الدفعة (${L.length})" disabled style="background:#fffc00;color:#111"></button><button class="btn ghost" data-okall="${ids}">✓ نزلت كلها</button></div><div class="muted" style="font-size:12px">لو سناب ما فتحش الدفعة مرة واحدة، اختار «حفظ» وارفعها من ألبوم الصور، أو انشر كل واحد لوحده من تحت.</div>` : '') + T.map(t => `<div style="display:flex;gap:10px;padding:10px 0;${t.done ? 'opacity:.55' : ''}">${isV(t.url) ? `<video src="${esc(t.url)}#t=0.5" muted playsinline controls preload="none" style="width:84px;height:149px;object-fit:cover;border-radius:10px;background:#000"></video>` : `<img loading="lazy" src="${esc(t.url)}" style="width:84px;height:149px;object-fit:cover;border-radius:10px">`}
            <div style="flex:1;min-width:0"><b>${KN[t.kind] || ''}</b><div style="white-space:pre-wrap;font-size:13px;margin:6px 0">${esc(t.cap)}</div>
            ${t.done ? '✅ نزلت' : `<div style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn" data-go="${t.id}" data-need="${t.id}" data-lbl="👻 انشر" disabled style="background:#fffc00;color:#111"></button><button class="btn ghost" data-ok="${t.id}">✓ نزلت</button><button class="btn ghost" data-sw="${t.id}">🔁 غيرها</button><button class="btn ghost" data-cp="${t.id}">📋 النص</button></div>${t.kind === 'spot' ? '<div class="muted" style="font-size:12px;margin-top:6px">في سناب اختار «سبوتلايت» والصق النص.</div>' : ''}`}</div></div>`).join('') : ''}</div>`; }).join('') || '<p class="muted">شغل النهارده بيتجهز من الساعة 9 الصبح.</p>'}</div>
        <details style="${box}"><summary style="cursor:pointer"><b>💬 ردود جاهزة لرسايل سناب</b></summary>${S.say.map((x, i) => `<div style="border-top:1px solid #2a3942;padding:8px 0"><b>${esc(x[0])}</b><div style="font-size:13px;margin:4px 0">${esc(x[1])}</div><button class="btn ghost" data-sy="${i}">📋 انسخ الرد</button></div>`).join('')}</details>
        <div style="${box}"><h4 style="margin:0 0 6px">🧑‍🎨 تجهيز البروفايل (${dn} من ${st.length})</h4><div style="height:8px;border-radius:8px;background:#2a3942"><div style="height:8px;border-radius:8px;background:#fffc00;width:${Math.round(dn / st.length * 100)}%"></div></div>
          ${st.map((s, i) => `<details ${!a.steps[s.k] && st.findIndex(x => !a.steps[x.k]) === i ? 'open' : ''} style="border-top:1px solid #2a3942;padding:8px 0"><summary style="cursor:pointer">${a.steps[s.k] ? '✅' : '⬜'} ${i + 1}. ${esc(s.t)}</summary><p>${esc(s.how)}</p>${s.img ? `<img src="${esc(s.img)}" style="width:120px;border-radius:10px;display:block;margin-bottom:6px"><a class="btn ghost" href="${esc(s.img)}" download style="text-decoration:none">⬇️ نزّل الصورة</a> ` : ''}${s.v ? `<div style="white-space:pre-wrap;background:#111b21;border-radius:8px;padding:8px;margin:6px 0">${esc(s.v)}</div><button class="btn ghost" data-cs="${s.k}">📋 انسخ</button> ` : ''}<button class="btn${a.steps[s.k] ? ' ghost' : ''}" data-st="${s.k}">${a.steps[s.k] ? 'لسه ما خلصتش' : '✓ خلصتها'}</button></details>`).join('')}</div>
        <div style="${box}"><h4 style="margin:0 0 6px">📈 التتبع</h4><p style="margin:4px 0">نزل آخر 7 أيام: <b>${a.week}</b> من ${a.lvl * 35} • أيام ورا بعض: <b>${a.streak}</b> • زيارات للموقع من رابط سناب: <b>${S.clicks}</b></p>
          <p class="muted" style="font-size:13px">مرة في الأسبوع افتح «الإحصاءات» في ملفك العام واكتب الرقمين دول:</p><div style="display:flex;gap:6px;flex-wrap:wrap"><input id="sns" type="number" min="0" placeholder="المتابعين" style="width:120px"><input id="snv" type="number" min="0" placeholder="المشاهدات" style="width:120px"><button class="btn" id="snm">حفظ</button></div>
          ${L ? `<p>المتابعين: <b>${L.subs}</b>${P ? ` (${L.subs - P.subs >= 0 ? '+' : ''}${L.subs - P.subs})` : ''} • المشاهدات: <b>${L.views}</b> <span class="muted">يوم ${new Date(L.at * 1000).toLocaleDateString('ar-EG')}</span></p>` : ''}</div>
        <details style="${box}"><summary style="cursor:pointer"><b>🤖 النشر الآلي من غير موبايل</b> ${a.auto ? '✅ شغال' : '(محتاج موافقة سناب)'}</summary>
          <p>سناب بيفتح النشر الآلي للتطبيقات اللي بيوافق عليها بس. الجزء البرمجي جاهز عندنا، والباقي 3 خطوات مرة واحدة:</p>
          <p>1. افتح <a href="https://ads.snapchat.com" target="_blank" rel="noopener">Ads Manager</a> ← Business Details ← OAuth Apps، واعمل تطبيق بالرابط ده:</p><button class="btn ghost" id="snr">📋 انسخ رابط الرجوع</button>
          <p>2. الصق البيانات هنا (بتتحفظ على السيرفر وما بتظهرش تاني):</p><input id="sni" placeholder="OAuth Client ID" value="${esc(S.cid)}" style="width:100%;margin-bottom:6px"><input id="snx" type="password" placeholder="${S.app ? 'السر محفوظ ✅' : 'Client Secret'}" style="width:100%"><button class="btn" id="snz" style="margin-top:6px">حفظ</button>
          <p>3. انسخ الطلب وابعته لدعم سناب للأعمال، وبعد الموافقة دوس «اربط»:</p><button class="btn ghost" id="snq">📋 انسخ طلب الموافقة</button> <button class="btn" id="snl" ${S.app ? '' : 'disabled'}>🔗 اربط الحساب</button></details>`;
      a.tasks.filter(t => t.slot === openS).forEach(pre); paint(); add();
      $$('[data-op]', k).forEach(b => b.onclick = () => { openS = +b.dataset.op === openS ? 9 : +b.dataset.op; draw(); }); $$('[data-sy]', k).forEach(b => b.onclick = () => copy(S.say[b.dataset.sy][1]));
      $$('[data-lv]', k).forEach(b => b.onclick = () => { if (+b.dataset.lv === a.lvl) return; b.textContent = '⏳'; openS = -1; post({id: a.id, lvl: +b.dataset.lv}); });
      $$('[data-ac]', k).forEach(b => b.onclick = () => { cur = +b.dataset.ac; openS = -1; draw(); });
      const T = id => a.tasks.find(t => t.id === id);
      $$('[data-go]', k).forEach(b => b.onclick = () => share([T(b.dataset.go)], T(b.dataset.go).cap));
      $$('[data-all]', k).forEach(b => b.onclick = () => { const L = a.tasks.filter(t => t.slot === +b.dataset.all && !t.done); share(L, (L.find(t => t.kind === 'spot') || L[0]).cap); });
      $$('[data-okall]', k).forEach(b => b.onclick = () => { openS = -1; post({done: b.dataset.okall.split(',')}); });
      $$('[data-ok]', k).forEach(b => b.onclick = () => post({done: b.dataset.ok})); $$('[data-sw]', k).forEach(b => b.onclick = () => { delete F[b.dataset.sw]; b.textContent = '⏳'; post({swap: b.dataset.sw}); }); $$('[data-cp]', k).forEach(b => b.onclick = () => copy(T(b.dataset.cp).cap));
      $$('[data-cs]', k).forEach(b => b.onclick = () => copy(st.find(s => s.k === b.dataset.cs).v)); $$('[data-st]', k).forEach(b => b.onclick = () => post({id: a.id, step: b.dataset.st, v: a.steps[b.dataset.st] ? 0 : 1}));
      $('#snm', k).onclick = () => { if ($('#sns', k).value === '') return toast('اكتب عدد المتابعين'); post({id: a.id, subs: +$('#sns', k).value, views: +$('#snv', k).value || 0}); };
      $('#snr', k).onclick = () => copy(S.redirect); $('#snq', k).onclick = () => copy(S.ask);
      $('#snz', k).onclick = async () => { try { await API.req('POST', '/social/apps', {app: 'snapchat', id: $('#sni', k).value.trim(), secret: $('#snx', k).value.trim()}); await load(); toast('اتحفظ ✅'); } catch (e) { toast(e.message, 6000); } };
      $('#snl', k).onclick = async () => { try { const r = await API.req('POST', '/social/connect', {app: 'snapchat', api: 1}); if (r.url) location.href = r.url; } catch (e) { toast(e.message, 7000); } };
    };
    const newAcc = async u => { u = (u || '').trim().replace(/^@/, ''); if (!u) return; try { await API.req('POST', '/social/connect', {app: 'snapchat', name: u}); await load(); toast('اتضاف ✅ أول مهام بتتجهز الساعة 9 الصبح'); } catch (e) { toast(e.message, 6000); } };
    const add = () => { const b = $('#sna', k), n = $('#snn', k); if (b) b.onclick = () => newAcc($('#snu', k).value); if (n) n.onclick = () => newAcc(prompt('يوزر سناب التاني:')); };
    const load = async () => { S = await API.req('GET', '/snap'); draw(); };
    try { await load(); } catch (e) { $('#snb', k).textContent = e.message; }
  }
  window.MWCSnap = {open: snap, health};
  try { const q = new URLSearchParams(location.search); if (typeof modal === 'function' && API.tok) { if (q.get('snap')) snap(); else if (q.get('health')) health(); } } catch (e) {}
})();
