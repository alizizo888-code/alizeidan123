/* مكتبة الحالات + المنصات + البوستات والهاشتاجات (علي 2026-12-17)
 * نفس الكود بيشتغل جوه مركز الواتساب (/wa-center/) وفي صفحة «مركز النشر» (/publish/) — نفس الربط ونفس الإعدادات.
 * محتاج من الصفحة: $, $$, esc, toast, modal, alertBox, can, API, window.MWC_API */
(function () {
  'use strict';
  if (typeof API === 'undefined' || !API.req) return;
  /* ---------- مكتبة الحالات (فولدرات الستوري) ---------- */
  const STC = {ready: '#00a884', pending: '#f59e0b', scheduled: '#53bdeb', published: '#7c3aed', archived: '#8696a0'};
  async function statusFolders(tab) {
    const m = modal('🖼️ مكتبة حالات الواتساب', '<div id="smb"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
    let D, cur = tab || 'ac-maint', fCat = '', fSt = '', fAcc = '', fTop = '';
    const fin = document.createElement('input'); fin.type = 'file'; fin.accept = 'image/jpeg,image/png,image/webp'; fin.multiple = true; fin.hidden = true; m.append(fin);
    const vin = document.createElement('input'); vin.type = 'file'; vin.accept = 'video/mp4,video/quicktime,video/*'; vin.multiple = true; vin.hidden = true; m.append(vin);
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
      if (cur === 'videos') return drawV();
      const F = D.folders.find(f => f.key === cur) || D.folders[0];
      const L = F.files.filter(x => (!fCat || x.meta.cat === fCat) && (!fSt || x.meta.state === fSt) && (!fAcc || String(x.meta.acc) === fAcc) && (cur !== 'designs' || !fTop || (x.meta.topic || 'brand') === fTop));
      const DZS = {'ac-wash': '🧼 غسيل', 'ac-maint': '🔧 صيانة وإصلاح', 'ac-install': '🛠️ تركيب', 'cold-maint': '❄️ غرف تبريد', 'tips-general': '💡 نصايح', 'tips-guide': '⚠️ تنبيهات وجداول', 'brand': '🏷️ أكسجين وعروض'};
      const pend = D.folders.reduce((n, f) => n + f.files.filter(x => x.meta.state === 'pending').length, 0);
      const fname = k => (D.folders.find(f => f.key === k) || {}).name || k;
      const bh = D.burst_hour || 8, plan = (D.plan || []).map(x => fname(x.f)).join('، ');
      $('#smb', m).innerHTML = `<p class="muted" style="margin-top:0">📅 كل يوم الساعة ${bh > 12 ? bh - 12 : bh}${bh < 12 ? 'ص' : 'م'} كل الأرقام المتصلة بتتحدث مرة واحدة: كل رقم بياخد صورة من كل فولدر (${esc(plan)})، والصور مختلفة بين رقم والتاني. ♾️ الجدولة مفتوحة: كل فولدر بيلف على صوره بالترتيب من أول صورة اترفعت لآخر صورة، ولما يخلص يبدأ من الأول تاني، وأي صورة جديدة بترفعها بتدخل في الدور على طول. الصورة المتربوطة برقم بتتنشر على الرقم ده بس. «تحت المراجعة» ما بتتنشرش غير لما توافق.${pend ? ` <b style="color:#f59e0b">في ${pend} صورة مستنية موافقتك/تصنيف.</b> <button class="btn" data-okall="1" style="background:#00a884">✅ وافق على الكل (${pend})</button> <button class="btn ghost" data-showpend="1">👀 اعرضهم</button>` : ''}${D.pubq ? ` • 🚀 في الطابور: ${D.pubq}` : ''}</p>
        <div class="sm-tabs">${D.folders.map(f => `<button data-f="${f.key}" class="${f.key === cur ? 'on' : ''}">${f.custom ? '🗂️ ' : ''}${esc(f.name)} (${f.files.filter(x => x.meta.state !== 'archived').length})${f.key === 'cold-maint' && !D.cfg.cold ? ' ⏸' : ''}</button>`).join('')}<button id="smnewf" title="فولدر خاص لحساب أو تخصص معيّن (مثلاً الشعر)">➕ فولدر خاص</button><button data-trash="1">🗑️ المحذوفات</button></div>
        ${cur === 'designs' ? `<div class="sm-tabs" style="margin-top:8px"><button data-top="" class="${!fTop ? 'on' : ''}">كل الأقسام (${F.files.length})</button>${Object.entries(DZS).map(([k, v]) => `<button data-top="${k}" class="${fTop === k ? 'on' : ''}">${v} (${F.files.filter(x => (x.meta.topic || 'brand') === k).length})</button>`).join('')}<button data-dz="1" style="background:#0d9488;color:#fff">🎨 الإعدادات والتطوير</button></div>` : ''}
        ${F.custom ? `<div class="row" style="gap:8px;margin-top:8px;flex-wrap:wrap"><span class="muted">🗂️ فولدر خاص: بيتنشر بس على الحسابات والأرقام اللي تختاره ليها.</span><button class="btn ghost" id="smrenf">✏️ تغيير الاسم</button><button class="btn ghost" id="smdelf">🗑️ حذف الفولدر (لو فاضي)</button></div>` : ''}
        <div class="row" style="gap:6px;margin-top:8px;flex-wrap:wrap">
          <select id="smcat" style="width:auto"><option value="">كل التصنيفات</option>${Object.entries(D.cats).map(([k, v]) => `<option value="${k}" ${fCat === k ? 'selected' : ''}>${esc(v)} (${F.files.filter(x => x.meta.cat === k).length})</option>`).join('')}</select>
          <select id="smst2" style="width:auto"><option value="">كل الحالات</option>${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${fSt === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select>
          <select id="smacc" style="width:auto"><option value="">كل الأرقام</option>${(D.accounts || []).map(a => `<option value="${a.id}" ${fAcc == a.id ? 'selected' : ''}>${esc(a.label)} ${esc(a.phone)}</option>`).join('')}</select>
        </div>
        ${F.key === 'cold-maint' ? `<label class="row" style="gap:8px;margin-top:10px"><input type="checkbox" id="smcold" ${D.cfg.cold ? 'checked' : ''} ${can('settings') ? '' : 'disabled'}> نشر صور غرف التبريد والتجميد مع الباقي</label>` : ''}
        <div class="row" style="gap:8px;margin-top:10px;flex-wrap:wrap"><button class="btn" id="smup">⬆️ رفع صور على «${esc(F.name)}»</button><button class="btn" id="smzip">🗜️ رفع ملف مضغوط (ZIP) ويتوزع لوحده</button><button class="btn" data-link="1" style="background:#0ea5e9">🔗 من لينك</button><button class="btn" data-dz="1" style="background:#0d9488">🎨 تصميمات أكسجين</button>${F.key !== 'inbox' ? '<button class="btn ghost" id="smnow">🚀 انشر صورة من الفولدر ده دلوقتي</button>' : ''}<button class="btn" id="small2" style="background:#7c3aed">🚀 انشر الكل على كل الأرقام دلوقتي</button>${can('settings') ? '<button class="btn" id="smsoc" style="background:#0ea5e9">🌐 المنصات (فيسبوك • انستجرام • يوتيوب • X • تيك توك • حراج)</button>' : ''}<button class="btn ghost" id="smaccf">📱 فولدرات كل رقم واتساب</button><button class="btn ghost" id="smpl">#️⃣ مكتبة البوستات والهاشتاجات</button><button class="btn ghost" id="smlog">📜 سجل النشر والاستيراد</button>${L.length ? '<button class="btn ghost" id="small">⬇️ تنزيل المعروض</button>' : ''}${can('settings') ? `<button class="btn ghost" id="smkey">🤖 ربط ChatGPT${D.has_key ? ' ✓' : ''}</button>` : ''}<span class="muted" id="smst"></span></div>
        <div class="sm-grid">${L.map(x => `<figure data-n="${esc(x.name)}"><img loading="lazy" src="${esc(x.url)}" data-view="1"><div style="padding:4px 6px;font-size:11.5px;line-height:1.5"><span style="background:${STC[x.meta.state] || '#888'};color:#fff;border-radius:8px;padding:1px 6px">${esc(D.states[x.meta.state] || x.meta.state)}</span> ${esc(D.cats[x.meta.cat] || '')}<br><span class="muted">📱 ${esc(accName(x.meta.acc))} • ${x.meta.src === 'chatgpt' ? '🤖 ChatGPT' : 'رفع يدوي'} • ${new Date((x.meta.added || x.ts) * 1000).toLocaleDateString('ar-EG')}</span></div><figcaption>${x.meta.state === 'pending' ? '<button data-ok="1" style="flex-basis:100%;background:#00a884;color:#fff;font-weight:bold">✅ موافقة</button>' : (x.meta.state !== 'archived' && cur !== 'inbox' ? '<button data-pub="1" title="انشر دلوقتي">🚀</button>' : '')}<button data-ed="1">✏️</button><a href="${esc(x.url)}" download="${esc(x.name)}" target="_blank">⬇️</a>${x.meta.state === 'archived' ? '<button data-re="1">↩️</button>' : '<button data-del="1" title="أرشفة">🗄️</button>'}<button data-rmf="1" title="حذف الملف">🗑️ حذف</button></figcaption></figure>`).join('') || '<p class="muted">مفيش صور بالفلتر ده.</p>'}</div>`;
      $$('[data-f]', m).forEach(b => b.onclick = () => { cur = b.dataset.f; fTop = ''; draw(); }); $$('[data-top]', m).forEach(b => b.onclick = () => { fTop = b.dataset.top; draw(); });
      $$('[data-trash]', m).forEach(b => b.onclick = trashPanel);
      $$('[data-link]', m).forEach(b => b.onclick = linkPanel);
      $$('[data-aud]', m).forEach(b => b.onclick = audPanel); $$('[data-promo]', m).forEach(b => b.onclick = promoPanel); $$('[data-dz]', m).forEach(b => b.onclick = dzPanel);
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
      $('#smnewf', m).onclick = async () => { const n = prompt('اسم الفولدر الخاص (مثلاً: الشعر، عروض رمضان):'); if (!n) return; try { const r = await API.req('POST', '/status-media/folder', {name: n}); cur = r.key; await reload(); toast('اتعمل الفولدر ✅ — اختاره للحسابات اللي هتنشر منه'); } catch (e) { toast(e.message, 5000); } };
      $('#smrenf', m) && ($('#smrenf', m).onclick = async () => { const n = prompt('الاسم الجديد:', F.name); if (!n) return; try { await API.req('POST', '/status-media/folder', {key: cur, name: n}); await reload(); } catch (e) { toast(e.message, 5000); } });
      $('#smdelf', m) && ($('#smdelf', m).onclick = async () => { if (!confirm('تحذف الفولدر الخاص «' + F.name + '»؟ (لازم يكون فاضي)')) return; try { await API.req('POST', '/status-media/folder', {key: cur, remove: 1}); cur = 'ac-maint'; await reload(); } catch (e) { toast(e.message, 6000); } });
      $('#smaccf', m).onclick = accfPanel;
      $('#smpl', m).onclick = postLib;
      $('#small', m) && ($('#small', m).onclick = () => L.forEach((x, i) => setTimeout(() => { const a = document.createElement('a'); a.href = x.url; a.download = x.name; a.target = '_blank'; document.body.append(a); a.click(); a.remove(); }, i * 400)));
      const fx = el => { const n = el.closest('[data-n]').dataset.n; return F.files.find(x => x.name === n); };
      const put = async (x, f) => { try { const r = await API.req('POST', '/status-media/meta', Object.assign({folder: cur, name: x.name}, f)); x.meta = Object.assign(x.meta, r.meta); draw(); } catch (e) { toast(e.message); } };
      $$('[data-ok]', m).forEach(b => b.onclick = async () => { const x = fx(b); try { const r = await API.req('POST', '/status-media/approve', {items: [cur + '/' + x.name]}); toast('✅ ' + r.text, 5000); await reload(); } catch (e) { toast(e.message, 6000); } });
      $$('[data-okall]', m).forEach(b => b.onclick = async () => { if (!confirm('توافق على كل الصور اللي تحت المراجعة؟ اللي في «غير مصنّفة» هيتنقل لفولدره من اسمه.')) return; try { const r = await API.req('POST', '/status-media/approve', {all: 1}); toast('✅ ' + r.text, 8000); await reload(); } catch (e) { toast(e.message, 6000); } });
      $$('[data-showpend]', m).forEach(b => b.onclick = () => { const f = D.folders.find(f => f.files.some(x => x.meta.state === 'pending')); if (f) cur = f.key; fSt = 'pending'; draw(); });
      $$('[data-pub]', m).forEach(b => b.onclick = () => pub({folder: cur, name: fx(b).name}, 'تنشر الصورة دي دلوقتي ستوري' + (fx(b).meta.acc ? ' على ' + accName(fx(b).meta.acc) : ' على كل الأرقام المتصلة') + '؟'));
      $$('[data-rmf]', m).forEach(b => b.onclick = () => rmFile(cur, fx(b), 'الصورة'));
      $$('[data-del]', m).forEach(b => b.onclick = () => { if (confirm('تأرشف الصورة؟ (الملف الأصلي بيفضل محفوظ، بس ما بيتنشرش)')) put(fx(b), {state: 'archived'}); });
      $$('[data-re]', m).forEach(b => b.onclick = () => put(fx(b), {state: 'ready'}));
      $$('[data-view]', m).forEach(i => i.onclick = () => { const x = fx(i); alertBox('معاينة', `<img src="${esc(x.url)}" style="max-width:100%;max-height:70dvh;display:block;margin:auto;border-radius:10px"><p>📱 ${esc(accName(x.meta.acc))}</p>${x.meta.caption ? `<p>${esc(x.meta.caption)}</p>` : ''}`); });
      $$('[data-ed]', m).forEach(b => b.onclick = () => { const x = fx(b);
        const e = modal('✏️ بيانات الصورة', `<img src="${esc(x.url)}" style="max-height:30dvh;display:block;margin:0 auto 8px;border-radius:8px">
          <div class="fld"><label>الفولدر</label><select id="ef">${D.folders.filter(f => f.key !== 'videos').map(f => `<option value="${f.key}" ${f.key === cur ? 'selected' : ''}>${esc(f.name)}</option>`).join('')}</select></div>
          <div class="fld"><label>التصنيف</label><select id="ec">${Object.entries(D.cats).map(([k, v]) => `<option value="${k}" ${x.meta.cat === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
          <div class="fld"><label>رقم النشر (لازم يطابق الرقم المكتوب في الصورة)</label><select id="ea"><option value="0">كل الأرقام</option>${(D.accounts || []).map(a => `<option value="${a.id}" ${x.meta.acc == a.id ? 'selected' : ''}>${esc(a.label)} ${esc(a.phone)}</option>`).join('')}</select></div>
          <div class="fld"><label>الحالة</label><select id="es">${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${x.meta.state === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
          <div class="fld"><label>نص الحالة (الكابشن)</label><textarea id="et" rows="3">${esc(x.meta.caption || '')}</textarea></div>`, '<button class="btn" id="esv">حفظ</button><button class="btn ghost" data-close>إلغاء</button>');
        $('#esv', e).onclick = async () => { const to = $('#ef', e).value; const f = {cat: $('#ec', e).value, acc: +$('#ea', e).value, state: $('#es', e).value, caption: $('#et', e).value};
          if (to !== cur) { try { await API.req('POST', '/status-media/meta', Object.assign({folder: cur, name: x.name, move: to}, f)); e.remove(); await reload(); toast('اتنقلت ✅'); } catch (er) { toast(er.message); } return; }
          await put(x, f); e.remove(); }; });
    };
    /* ---------- 🎬 فولدر الفيديوهات: كل فيديو = ريلز + ستوري + بوست على المنصات + حالة واتساب، ولكل فيديو «يروح لمين» ---------- */
    const tname = id => id === 'all' ? 'كل المنصات وكل الأرقام' : id === 'wa:all' ? 'كل أرقام الواتساب' : ((D.targets || []).find(t => t.id === id) || {}).name || id;
    async function rmFile(folder, x, what) {
      if (!x || !confirm('تحذف ' + what + ' «' + x.name + '»؟\nهتختفي من المكتبة ومش هتتنشر تاني. لو حذفتها بالغلط ترجّعها من «🗑️ المحذوفات» خلال 30 يوم.')) return;
      try { await API.req('POST', '/status-media/delete', {folder, name: x.name, hard: 1}); await reload(); toast('🗑️ اتحذفت — ترجّعها من «المحذوفات» لو احتجت', 5000); } catch (e) { toast(e.message, 6000); }
    }
    /* 🔗 من لينك (علي 2026-12-21): فيديو أو صورة بلينك يدخل المكتبة ويتعاد تدويره على المنصات */
    async function linkPanel() {
      const opts = D.folders.filter(f => f.key !== 'videos').map(f => `<option value="${esc(f.key)}" ${f.key === cur ? 'selected' : ''}>${esc(f.name)}</option>`).join('');
      const e = modal('🔗 إضافة من لينك', `<p class="muted">حط لينك أو أكتر (كل لينك في سطر): فيديو يوتيوب/تيك توك/فيسبوك/انستجرام/سناب/X، أو لينك مباشر لفيديو MP4 أو صورة. الفيديو بيدخل «الفيديوهات» والصورة في الفولدر اللي تختاره. استخدم محتواك أو محتوى عندك إذن بيه — المنصات بتقفل الحسابات اللي بتعيد رفع شغل غيرها.</p>
        <textarea id="lku" rows="4" style="width:100%" placeholder="https://..."></textarea>
        <label>الفولدر/الموضوع: <select id="lkf" style="width:auto">${opts}</select></label>
        <textarea id="lkc" rows="2" style="width:100%;margin-top:6px" placeholder="كابشن (اختياري — لو فاضي بيتكتب أوتوماتيك)"></textarea>
        <label style="display:block;margin:6px 0"><input type="checkbox" id="lkn" checked> 🚀 انشره على المنصات أول ما يتحمّل</label>
        <div class="row" style="gap:8px"><button class="btn" id="lkgo">⬇️ حمّل</button></div><div id="lkout" style="margin-top:8px;font-size:13px"></div>`);
      const show = async () => { try { const r = await API.req('GET', '/status-media/link'); const st = {wait: '⏳ مستني السيرفر', run: '⬇️ بيتحمّل', ok: '✅', fail: '❌'};
        $('#lkout', e).innerHTML = (r.jobs || []).map(j => `<div>${st[j.st] || j.st} <span class="muted">${esc(j.url.slice(0, 60))}</span> ${esc(j.msg || '')}</div>`).join(''); } catch (er) {} };
      show();
      $('#lkgo', e).onclick = async () => {
        const b = $('#lkgo', e); b.disabled = true; b.textContent = '⏳ ...';
        try { const r = await API.req('POST', '/status-media/link', {url: $('#lku', e).value, folder: $('#lkf', e).value, caption: $('#lkc', e).value, now: $('#lkn', e).checked ? 1 : 0});
          $('#lkout', e).innerHTML = (r.items || []).map(x => `<div>${x.ok ? '✅' : '❌'} ${esc(x.text)} <span class="muted">${esc(x.url.slice(0, 60))}</span></div>`).join(''); $('#lku', e).value = ''; await reload(); setTimeout(show, 60000);
        } catch (er) { toast(er.message, 6000); }
        b.disabled = false; b.textContent = '⬇️ حمّل';
      };
    }
    /* 🎨 تصميمات أكسجين (علي 2026-12-21): كل صورة → بوست مصمم + ريل 15 ثانية على السيرفر */
    async function dzPanel() {
      let r; try { r = await API.req('GET', '/status-media/design'); } catch (e) { return toast(e.message, 6000); }
      const e = modal('🎨 مكتبة تصميمات أكسجين', '<div id="dzb"></div>');
      const tbl = (t, L) => L.length ? `<p style="margin:8px 0 2px"><b>${t}</b></p>` + L.map((x, i) => `<div style="font-size:13px">${i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉' : '•'} ${esc(x.name)} <span class="muted">— متوسط تفاعل ${x.avg} من ${x.n} تصميم</span></div>`).join('') : '';
      const draw4 = () => { $('#dzb', e).innerHTML = `<p class="muted">كل صورة في المكتبة بيتعملها على السيرفر <b>بوست مصمم</b> و<b>ريل 15 ثانية</b> بستايل ريل ClimaOps. التصميمات بتتجمع في فولدر «🎨 تصميمات أكسجين» (والريلز في الفيديوهات) وبتتنشر في الجدول، والأصل ما بيتلمسش.<br>🧠 <b>بتطوّر نفسها:</b> كل يوم بنقيس التفاعل (لايكات وكومنتات وشير) على فيسبوك وانستجرام: الشكل والألوان والعناوين الأقوى بتاخد فرص أكتر، والعناوين الضعيفة بتتقاعد ويتولّد بدالها جديد، والتصميم الضعيف بيتأرشف (مش بيتمسح)، وبتتعمل دفعة تصميمات جديدة كل يوم.</p>
        <label><input type="checkbox" id="dzon" ${r.cfg.on ? 'checked' : ''}> شغّال</label> &nbsp; <label><input type="checkbox" id="dzimg" ${r.cfg.img ? 'checked' : ''}> بوست</label> &nbsp; <label><input type="checkbox" id="dzvid" ${r.cfg.vid ? 'checked' : ''}> ريل</label> &nbsp; <label><input type="checkbox" id="dzev" ${r.cfg.evolve ? 'checked' : ''}> تطوير تلقائي</label>
        <div class="row" style="gap:8px;align-items:center;margin-top:6px">🖌️ رسومات جديدة كل يوم: <input type="number" id="dzi" min="0" max="40" value="${r.cfg.illus ?? 10}" style="width:70px"> <button class="btn ghost" id="dziw">➕ 20 رسمة دلوقتي</button> <span class="muted">(عندك ${r.rasm || 0} رسمة)</span></div>
        <div class="row" style="gap:8px;align-items:center;margin-top:6px">تصميمات جديدة كل يوم: <input type="number" id="dzd" min="0" max="30" value="${r.cfg.daily}" style="width:70px"> <button class="btn ghost" id="dzw">➕ دفعة دلوقتي</button> <button class="btn ghost" id="dzrf">🔄</button></div>
        <p>🖼️ ${r.imgs} بوست • 🎬 ${r.vids} ريل • اتصمم ${r.designed} من ${r.sources} صورة • ⏳ في الطابور ${r.queue} • 📣 اتنشر ${r.pubs} مرة • ✍️ عناوين شغالة ${r.heads}</p>
        <div class="row" style="gap:8px;margin:6px 0"><button class="btn" id="dzgo" style="background:#e11d48">🚀 انشر من كل قسم دلوقتي</button></div>
        <p style="margin:8px 0 2px"><b>الأقسام</b></p>${Object.values(r.sections || {}).map(x => `<div style="font-size:13px">${esc(x.name)}: 🖼️ ${x.img} • 🎬 ${x.vid}</div>`).join('')}
        <p style="margin:10px 0 2px"><b>📅 جدول المناسبات</b> <span class="muted">(زيادة فوق النشر اليومي، وبتقف لوحدها بعد المناسبة)</span></p>${(r.seasons || []).map(s => `<div style="border-bottom:1px solid #2a3942;padding:8px 0;font-size:13px"><label><input type="checkbox" data-szo="${esc(s.k)}" ${s.on ? 'checked' : ''}> <b>${esc(s.n)}</b></label> ${({live: '🟢 شغالة', prep: '🟡 بتتجهز', soon: '⏳ مجدولة', done: '📦 خلصت', off: '⏸️ مقفولة'})[s.st]}<div class="row" style="gap:6px;margin-top:4px;flex-wrap:wrap">من <input type="date" data-szf="${esc(s.k)}" value="${esc(s.from)}" style="width:150px"> لحد <input type="date" data-szt="${esc(s.k)}" value="${esc(s.to)}" style="width:150px"></div><div class="muted">🖼️ ${s.img} • 🎬 ${s.vid} • 📝 ${s.txt} — ${s.gap === 1 ? 'كل يوم' : 'يوم ويوم'} • جاهز: ${s.imgs} صورة و${s.vids} ريل${s.wait ? ' • في الطابور ' + s.wait : ''}<br>${esc(s.heads.join(' • '))}<br>${esc(s.tags.join(' '))}</div></div>`).join('')}
        ${tbl('الأشكال', r.lay)}${tbl('الألوان', r.pal)}${tbl('أقوى العناوين', r.top)}
        ${(r.log || []).length ? '<p style="margin:8px 0 2px"><b>سجل التطوير</b></p>' + r.log.map(l => `<div class="muted" style="font-size:12px">${new Date(l.at * 1000).toLocaleString('ar-EG')} — ${esc(l.t)}</div>`).join('') : ''}`;
        const sv = async b => { r = await API.req('POST', '/status-media/design', b); draw4(); };
        $('#dzon', e).onchange = ev => sv({on: ev.target.checked ? 1 : 0}); $('#dzimg', e).onchange = ev => sv({img: ev.target.checked ? 1 : 0}); $('#dzvid', e).onchange = ev => sv({vid: ev.target.checked ? 1 : 0}); $('#dzev', e).onchange = ev => sv({evolve: ev.target.checked ? 1 : 0});
        $('#dzd', e).onchange = ev => sv({daily: +ev.target.value}); $('#dzi', e).onchange = ev => sv({illus: +ev.target.value}); $('#dziw', e).onclick = () => { sv({illus_now: 20}); toast('🖌️ 20 رسمة جديدة دخلت الطابور', 5000); }; $('#dzw', e).onclick = () => { sv({wave: 1}); toast('➕ دفعة جديدة دخلت الطابور — السيرفر بيخلصها خلال دقايق', 5000); };
        const sz = (k, b) => sv({season: Object.assign({k}, b)}); $$('[data-szo]', e).forEach(b => b.onchange = () => sz(b.dataset.szo, {on: b.checked ? 1 : 0})); $$('[data-szf]', e).forEach(b => b.onchange = () => sz(b.dataset.szf, {from: b.value})); $$('[data-szt]', e).forEach(b => b.onchange = () => sz(b.dataset.szt, {to: b.value}));
        $('#dzrf', e).onclick = async () => { r = await API.req('GET', '/status-media/design'); draw4(); };
        $('#dzgo', e).onclick = async () => { if (!confirm('تنشر تصميم من كل قسم على كل المنصات + ريلز + حالات واتساب دلوقتي؟')) return; try { r = await API.req('POST', '/status-media/design', {launch: 1}); toast('🚀 ' + r.text, 9000); draw4(); } catch (er) { toast(er.message, 6000); } };
      };
      draw4();
    }
    /* 📢 ترويج مكة الأسبوعي (علي 2026-12-22) */
    async function promoPanel() {
      let r; try { r = await API.req('GET', '/promo'); } catch (e) { return toast(e.message, 6000); }
      const e = modal('📢 ترويج مكة الأسبوعي', '<div id="prb"></div>');
      const st = {running: 'شغالة', paused: 'موقوفة', done: 'خلصت', stopped: 'اتقفلت', draft: 'مسودة'};
      const draw5 = () => { $('#prb', e).innerHTML = `<label><input type="checkbox" id="pron" ${+r.cfg.on ? 'checked' : ''}> <b>الإرسال شغال</b></label>
        <p class="muted">رسالة في الأسبوع لكل عميل في مكة، والفنادق والمطاعم رسالتين. كل يوم من 9 الصبح لـ8 بالليل. رد 1 = مهتم ويوصل للعمليات، ورد 2 = يتمنع من المراسلة لوحده.</p>
        <p>📱 ${r.lines.map(esc).join(' • ') || 'مفيش رقم متصل'}<br>حد النهاردة ${r.cap} رسالة لكل رقم • أقصى حد <input id="prmx" type="number" min="5" max="60" value="${+r.cfg.max}" style="width:64px"></p>
        <p>📨 اتبعت ${r.sum.sent} • 💬 ردود ${r.sum.replied} • ⚠️ فشل ${r.sum.failed}<br>🔥 مهتم (1): ${+r.cfg.yes || 0} • 🚫 طلب الإيقاف (2): ${+r.cfg.no || 0}<br><span class="muted">${esc(r.cfg.note || '')}</span></p>
        ${r.list.map(c => `<div style="border-bottom:1px solid #2a3942;padding:4px 0;font-size:13px">${esc(c.name)} — ${st[c.status] || c.status} • ${c.sent}/${c.total} • 💬 ${c.replied}</div>`).join('')}
        <p style="margin:10px 0 4px"><b>شكل الرسايل</b></p>${r.samples.map(s => `<div style="border:1px solid #2a3942;border-radius:10px;padding:8px;margin-bottom:8px"><img src="${esc(s.img)}" loading="lazy" style="width:100%;max-width:260px;border-radius:8px;display:block"><div style="white-space:pre-wrap;font-size:13px;margin-top:6px">${esc(s.text)}</div></div>`).join('')}`;
        const sv = async b => { try { r = await API.req('POST', '/promo', b); draw5(); } catch (x) { toast(x.message, 6000); } };
        $('#pron', e).onchange = ev => sv({on: ev.target.checked ? 1 : 0}); $('#prmx', e).onchange = ev => sv({max: +ev.target.value}); };
      draw5();
    }
    /* 🎵 مكتبة الأناشيد (علي 2026-12-21) */
    async function audPanel() {
      let r; try { r = await API.req('GET', '/status-media/audio'); } catch (e) { return toast(e.message, 6000); }
      const e = modal('🎵 مكتبة الأناشيد', '<div id="aub"></div>');
      const draw3 = () => { $('#aub', e).innerHTML = `<p class="muted">أناشيد صوت بشري بترخيص مفتوح من Pixabay، وكل فيديو بياخد واحدة عشوائية من الأقل استخدامًا. الأصوات القديمة المسحوبة من فيديوهاتنا متعلّم عليها «موقوف» وما بتتركّبش على حاجة جديدة. اسمع وامسح أي صوت مش مناسب.</p>
        <label><input type="checkbox" id="auon" ${r.cfg.on ? 'checked' : ''}> ركّب أنشودة على الفيديوهات الصامتة وفيديوهات الصور</label>
        <p class="muted">🎬 اتركّب صوت على ${r.dubbed} فيديو • ⏳ شغل على السيرفر: ${r.jobs}</p>
        <div class="row" style="gap:8px"><button class="btn ghost" id="auscan">🔄 حدّث دلوقتي</button></div>
        ${(r.tracks || []).slice().sort((a, b) => (b.open ? 1 : 0) - (a.open ? 1 : 0)).map(t => `<div class="row" style="gap:8px;align-items:center;border-bottom:1px solid #2a3942;padding:6px 0"><span class="muted" style="width:90px;font-size:12px">${t.open ? '✅ ' + esc((t.from.match(/\d+/) || [''])[0]) : '⏸️ موقوف'}</span><audio controls preload="none" src="${esc(t.url)}" style="flex:1;height:34px"></audio><button class="btn ghost" data-aurm="${esc(t.name)}">🗑️</button></div>`).join('') || '<p class="muted">الأناشيد بتتحمّل على السيرفر دلوقتي.</p>'}`;
        $('#auon', e).onchange = async ev => { r = await API.req('POST', '/status-media/audio', {on: ev.target.checked ? 1 : 0}); draw3(); };
        $('#auscan', e).onclick = async () => { r = await API.req('POST', '/status-media/audio', {scan: 1}); toast('🔄 اتحدّث — الشغل على السيرفر بيخلص خلال دقايق', 5000); draw3(); };
        $$('[data-aurm]', e).forEach(b => b.onclick = async () => { if (!confirm('تمسح الصوت ده من المكتبة؟')) return; r = await API.req('POST', '/status-media/audio', {delete: b.dataset.aurm}); draw3(); });
      };
      draw3();
    }
    async function trashPanel() {
      let r; try { r = await API.req('GET', '/status-media/trash'); } catch (e) { return toast(e.message, 6000); }
      const e = modal('🗑️ المحذوفات (بتتمسح نهائي بعد 30 يوم)', (r.items || []).map(x => `<div class="row" style="gap:8px;align-items:center;border-bottom:1px solid #2a3942;padding:6px 0"><span style="flex:1;font-size:13px">${x.video ? '🎬' : '🖼️'} ${esc(x.name)}<br><span class="muted">${esc(fname(x.folder))} • اتحذفت ${new Date(x.ts * 1000).toLocaleString('ar-EG')}</span></span><button class="btn ghost" data-rs="${esc(x.id)}">↩️ رجّعها</button></div>`).join('') || '<p class="muted">مفيش حاجة محذوفة.</p>');
      $$('[data-rs]', e).forEach(b => b.onclick = async () => { try { await API.req('POST', '/status-media/trash', {restore: b.dataset.rs}); b.closest('.row').remove(); await reload(); toast('↩️ رجعت مكانها ✅'); } catch (er) { toast(er.message, 6000); } });
    }
    function drawV() {
      const F = D.folders.find(f => f.key === 'videos') || {files: []};
      const L = F.files.filter(x => (!fSt || x.meta.state === fSt));
      $('#smb', m).innerHTML = `<div class="sm-tabs">${D.folders.map(f => `<button data-f="${f.key}" class="${f.key === cur ? 'on' : ''}">${f.custom ? '🗂️ ' : ''}${esc(f.name)} (${f.files.filter(x => x.meta.state !== 'archived').length})</button>`).join('')}</div>
        <p class="muted">🎬 كل فيديو هنا بيتنشر في نفس الوقت: <b>ريلز</b> (وبيظهر بوست في الصفحة) + <b>ستوري</b> على فيسبوك وانستجرام، <b>فيديو</b> على تيك توك ويوتيوب، و<b>حالة</b> على أرقام الواتساب. كل يوم الساعة ${D.burst_hour || 8}ص كل حساب بياخد الفيديو اللي عليه الدور (من الأول للآخر وبعدين من الأول)، أو دوس «📤 وزّع دلوقتي». من ✏️ تختار الفيديو يروح لمين. الحالة على الواتساب بتعرض أول 60–90 ثانية بس.</p>
        <div class="row" style="gap:8px;flex-wrap:wrap"><button class="btn" id="vup">⬆️ رفع فيديوهات</button><button class="btn" data-link="1" style="background:#0ea5e9">🔗 من لينك</button><button class="btn" data-promo="1" style="background:#16a34a">📢 ترويج مكة</button><button class="btn" data-aud="1" style="background:#7c3aed">🎵 مكتبة الأناشيد</button><button class="btn" data-dz="1" style="background:#0d9488">🎨 تصميمات أكسجين</button><button class="btn ghost" data-trash="1">🗑️ المحذوفات</button><select id="smst2" style="width:auto"><option value="">كل الحالات</option>${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${fSt === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select><span class="muted" id="smst"></span></div>
        <div class="sm-grid">${L.map(x => `<figure data-n="${esc(x.name)}"><video preload="metadata" muted playsinline src="${esc(x.url)}#t=0.5" data-vv="1" style="width:100%;aspect-ratio:9/16;object-fit:cover;background:#000;display:block"></video><div style="padding:4px 6px;font-size:11.5px;line-height:1.5"><span style="background:${STC[x.meta.state] || '#888'};color:#fff;border-radius:8px;padding:1px 6px">${esc(D.states[x.meta.state] || x.meta.state)}</span> ${esc(fname(x.meta.topic || 'brand'))}<br><span class="muted">➡️ ${(x.meta.to || ['all']).map(tname).map(esc).join('، ')}</span></div><figcaption>${x.meta.state === 'archived' ? '<button data-re="1">↩️</button>' : '<button data-vd="1" title="وزّع دلوقتي">📤</button><button data-ved="1">✏️</button><a href="' + esc(x.url) + '" download target="_blank">⬇️</a><button data-del="1" title="أرشفة">🗄️</button>'}<button data-rmf="1" title="حذف الملف">🗑️ حذف</button></figcaption></figure>`).join('') || '<p class="muted">لسه مفيش فيديوهات — ارفع من الموبايل أو الكمبيوتر (MP4 أو MOV، لحد 250 ميجا).</p>'}</div>`;
      $$('[data-f]', m).forEach(b => b.onclick = () => { cur = b.dataset.f; draw(); });
      $$('[data-trash]', m).forEach(b => b.onclick = trashPanel);
      $$('[data-link]', m).forEach(b => b.onclick = linkPanel);
      $$('[data-aud]', m).forEach(b => b.onclick = audPanel); $$('[data-promo]', m).forEach(b => b.onclick = promoPanel); $$('[data-dz]', m).forEach(b => b.onclick = dzPanel);
      $('#smst2', m).onchange = e => { fSt = e.target.value; draw(); };
      $('#vup', m).onclick = () => vin.click();
      const fx = el => F.files.find(x => x.name === el.closest('[data-n]').dataset.n);
      const put = async (x, f) => { try { const r = await API.req('POST', '/status-media/meta', Object.assign({folder: 'videos', name: x.name}, f)); x.meta = Object.assign(x.meta, r.meta); draw(); } catch (e) { toast(e.message, 5000); } };
      $$('[data-vv]', m).forEach(v => v.onclick = () => { const x = fx(v); alertBox('🎬 معاينة', `<video src="${esc(x.url)}" controls autoplay playsinline style="max-width:100%;max-height:70dvh;display:block;margin:auto;border-radius:10px"></video><p>➡️ ${(x.meta.to || ['all']).map(tname).map(esc).join('، ')}</p>${x.meta.caption ? `<p>${esc(x.meta.caption)}</p>` : ''}`); });
      $$('[data-vd]', m).forEach(b => b.onclick = async () => { const x = fx(b); if (!confirm('توزّع الفيديو ده دلوقتي على: ' + (x.meta.to || ['all']).map(tname).join('، ') + '؟')) return; try { const r = await API.req('POST', '/status-media/vdist', {name: x.name}); toast('📤 ' + r.text, 8000); await reload(); } catch (e) { toast(e.message, 6000); } });
      $$('[data-rmf]', m).forEach(b => b.onclick = () => rmFile('videos', fx(b), 'الفيديو'));
      $$('[data-del]', m).forEach(b => b.onclick = () => { if (confirm('تأرشف الفيديو؟ (الملف الأصلي بيفضل محفوظ، بس ما بيتنشرش)')) put(fx(b), {state: 'archived'}); });
      $$('[data-re]', m).forEach(b => b.onclick = () => put(fx(b), {state: 'ready'}));
      $$('[data-ved]', m).forEach(b => b.onclick = () => { const x = fx(b), to = x.meta.to || ['all'];
        const T = (D.targets || []), ic = {facebook: '📘', instagram: '📸', tiktok: '🎵', youtube: '▶️', haraj: '🛒', whatsapp: '💬'};
        const e = modal('✏️ الفيديو يروح لمين', `<video src="${esc(x.url)}" controls playsinline style="max-height:28dvh;display:block;margin:0 auto 8px;border-radius:8px"></video>
          <div class="fld"><label><input type="checkbox" id="vall" ${to.includes('all') ? 'checked' : ''}> 🌍 كل حاجة (كل المنصات وكل أرقام الواتساب)</label></div>
          <div id="vlist" style="${to.includes('all') ? 'opacity:.5;pointer-events:none' : ''}"><label style="display:block;margin:3px 0"><input type="checkbox" data-vt value="wa:all" ${to.includes('wa:all') ? 'checked' : ''}> 💬 كل أرقام الواتساب</label>${T.map(t => `<label style="display:block;margin:3px 0"><input type="checkbox" data-vt value="${esc(t.id)}" ${to.includes(t.id) ? 'checked' : ''}> ${ic[t.p] || ''} ${esc(t.name)}</label>`).join('') || '<p class="muted">لسه مفيش حسابات مربوطة.</p>'}</div>
          <div class="fld"><label>موضوع الفيديو (للبوست والهاشتاجات)</label><select id="vtp">${D.folders.filter(f => !['inbox', 'videos'].includes(f.key)).map(f => `<option value="${f.key}" ${(x.meta.topic || 'brand') === f.key ? 'selected' : ''}>${esc(f.name)}</option>`).join('')}</select></div>
          <div class="fld"><label>الحالة</label><select id="vs">${Object.entries(D.states).map(([k, v]) => `<option value="${k}" ${x.meta.state === k ? 'selected' : ''}>${esc(v)}</option>`).join('')}</select></div>
          <div class="fld"><label>نص خاص للفيديو (فاضي = من مكتبة البوستات والهاشتاجات)</label><textarea id="vt" rows="3">${esc(x.meta.caption || '')}</textarea></div>`, '<button class="btn" id="vsv">حفظ</button><button class="btn ghost" data-close>إلغاء</button>');
        $('#vall', e).onchange = ev => { $('#vlist', e).style.cssText = ev.target.checked ? 'opacity:.5;pointer-events:none' : ''; };
        $('#vsv', e).onclick = async () => { const sel = $('#vall', e).checked ? ['all'] : $$('[data-vt]', e).filter(c => c.checked).map(c => c.value); if (!sel.length) return toast('اختار مكان واحد على الأقل'); await put(x, {to: sel, topic: $('#vtp', e).value, state: $('#vs', e).value, caption: $('#vt', e).value}); e.remove(); }; });
    }
    async function upVideo(file, i, n) {
      const CH = 3 * 1024 * 1024, id = Array.from(crypto.getRandomValues(new Uint8Array(10)), b => b.toString(16).padStart(2, '0')).join(''), parts = Math.max(1, Math.ceil(file.size / CH));
      const b64 = blob => new Promise((ok, bad) => { const r = new FileReader(); r.onload = () => ok(String(r.result).split(',')[1] || ''); r.onerror = () => bad(new Error('تعذّر قراءة الفيديو')); r.readAsDataURL(blob); });
      let res;
      for (let k = 0; k < parts; k++) {
        $('#smst', m) && ($('#smst', m).textContent = `🎬 ${i}/${n} — ${Math.round(k / parts * 100)}%`);
        const off = k * CH, data = await b64(file.slice(off, off + CH));
        for (let t = 0; ; t++) { try { res = await API.req('POST', '/status-media/chunk', {id, i: k, n: parts, off, data, name: file.name, to: ['all']}); break; } catch (e) { if (t >= 2 || /موجود قبل|لازم يكون|أكبر من/.test(e.message)) throw e; await new Promise(r => setTimeout(r, 1500)); } }
      }
      return res;
    }
    vin.onchange = async () => {
      const fs = [...vin.files]; vin.value = ''; let ok = 0;
      for (const [i, f] of fs.entries()) { try { if (f.size > 250 * 1024 * 1024) throw new Error('أكبر من 250 ميجا'); await upVideo(f, i + 1, fs.length); ok++; } catch (e) { toast(f.name + ': ' + e.message, 6000); } }
      await reload(); toast(`🎬 اترفع ${ok} من ${fs.length} — من ✏️ اختار كل فيديو يروح لمين، أو سيبه «كل حاجة»`, 7000);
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
    /* ---------- 📱 فولدرات كل رقم واتساب: «زي الكل» أو «مخصص» ---------- */
    function folderChecks(attr, id, sel) { return D.folders.filter(f => f.key !== 'inbox' && f.key !== 'videos').map(f => `<label style="display:inline-block;margin:2px 10px 2px 0"><input type="checkbox" ${attr}="${esc(id)}" value="${esc(f.key)}" ${sel.includes(f.key) ? 'checked' : ''}> ${f.custom ? '🗂️ ' : ''}${esc(f.name)}</label>`).join(''); }
    function accfPanel() {
      const k = modal('📱 فولدرات كل رقم واتساب', '<div id="afb"></div>', '<button class="btn ghost" data-close>قفل</button>', true);
      const draw3 = () => { const A = D.accf || {};
        $('#afb', k).innerHTML = '<p class="muted" style="margin-top:0">«زي الكل» = الرقم بينشر من الفولدرات العامة. «مخصص» = تختار فولدراته بنفسك (ممكن تديله فولدر خاص زي «الشعر»).</p>' + (D.accounts || []).map(a => { const x = A[a.id], cus = x && x.mode === 'custom', sel = cus ? x.folders : (D.enabled || []);
          return `<div class="card" style="padding:10px;margin:6px 0;border:1px solid #2a3942;border-radius:10px"><b>📱 ${esc(a.label)} ${esc(a.phone)}</b>
            <span style="margin-inline-start:10px"><label><input type="radio" name="am${a.id}" data-am="${a.id}" value="all" ${cus ? '' : 'checked'}> زي الكل</label> <label><input type="radio" name="am${a.id}" data-am="${a.id}" value="custom" ${cus ? 'checked' : ''}> مخصص</label></span>
            <div style="font-size:12.5px;margin-top:6px;${cus ? '' : 'opacity:.5;pointer-events:none'}">${folderChecks('data-af', a.id, sel)}</div></div>`; }).join('');
        const save = async id => { const mode = ($(`[data-am="${id}"]:checked`, k) || {}).value || 'all'; const fs = $$(`[data-af="${id}"]`, k).filter(x => x.checked).map(x => x.value);
          try { const r = await API.req('POST', '/status-media/accf', {id, mode, folders: fs}); D.accf = r.accf; draw3(); } catch (e) { toast(e.message, 5000); } };
        $$('[data-am]', k).forEach(b => b.onchange = () => save(b.dataset.am)); $$('[data-af]', k).forEach(b => b.onchange = () => save(b.dataset.af)); };
      draw3();
    }
    /* ---------- #️⃣ مكتبة البوستات والهاشتاجات + توليد آلي ---------- */
    async function postLib() {
      const k = modal('#️⃣ مكتبة البوستات والهاشتاجات', '<div id="plb"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
      let P, ff = '';
      const fnm = f => f === '*' ? 'كل الفولدرات' : ((P.folders || {})[f] || f);
      const draw4 = () => {
        const posts = P.posts.filter(x => !ff || x.f === ff);
        $('#plb', k).innerHTML = `<p class="muted" style="margin-top:0">وقت النشر كل صورة بتاخد بوست من هنا بالدور + هاشتاجات مناسبة لفولدرها وللمنصة (انستجرام ${P.count.instagram}، تيك توك ${P.count.tiktok}، فيسبوك ${P.count.facebook}، واتساب ${P.count.whatsapp}، X ${P.count.x}، يوتيوب ${P.count.youtube}). الصورة اللي مكتوب لها كابشن خاص بتاخده هو.</p>
          <div class="card" style="padding:10px;border:1px solid #2a3942;border-radius:10px"><b>🤖 توليد آلي</b>
            <textarea id="plidea" rows="2" placeholder="اكتب الفكرة: مثلاً «عرض غسيل مكيفين بسعر واحد الأسبوع ده، وركّز على توفير الكهرباء»" style="width:100%;margin-top:6px"></textarea>
            <div style="font-size:12.5px;margin:6px 0">${Object.entries(P.folders).filter(([f]) => f !== 'inbox' && f !== 'videos').map(([f, n]) => `<label style="display:inline-block;margin:2px 10px 2px 0"><input type="checkbox" data-gf value="${esc(f)}" checked> ${esc(n)}</label>`).join('')}</div>
            <label>عدد البوستات لكل فولدر <input id="plper" type="number" min="2" max="8" value="4" style="width:70px"></label>
            <button class="btn" id="plgo" style="margin-inline-start:8px">✨ ولّد بوستات وهاشتاجات</button>${P.ai ? '' : ' <span class="muted">(التوليد مش متاح على الموقع ده)</span>'}<span class="muted" id="plst"></span></div>
          <h4>📝 البوستات (${P.posts.length})</h4>
          <div class="row" style="gap:6px;flex-wrap:wrap"><select id="plff" style="width:auto"><option value="">كل الفولدرات</option>${Object.entries(P.folders).map(([f, n]) => `<option value="${esc(f)}" ${ff === f ? 'selected' : ''}>${esc(n)} (${P.posts.filter(x => x.f === f).length})</option>`).join('')}</select><button class="btn ghost" id="pladd">+ بوست يدوي</button><button class="btn ghost" id="plprev">👁️ معاينة على كل المنصات</button></div>
          ${posts.map(x => `<div style="border-bottom:1px solid #2a3942;padding:8px 0;display:flex;gap:8px"><div style="flex:1;white-space:pre-wrap;font-size:13.5px">${esc(x.text)}<div class="muted" style="font-size:11.5px">${esc(fnm(x.f))}${x.idea ? ' • 💡 ' + esc(x.idea) : ''}</div></div><button class="btn ghost" data-pe="${esc(x.id)}">✏️</button><button class="btn ghost" data-pd="${esc(x.id)}">🗑️</button></div>`).join('') || '<p class="muted">لسه مفيش بوستات — ولّد أو ضيف يدوي.</p>'}
          <h4>#️⃣ الهاشتاجات</h4>
          ${Object.entries(P.groups).map(([g, n]) => `<div class="fld"><label>${esc(n)}</label><textarea data-tg="${g}" rows="2">${esc((P.tags[g] || []).join(' '))}</textarea></div>`).join('')}
          ${Object.entries(P.platforms).map(([pl, n]) => `<div class="fld"><label>خاص بـ ${esc(n)} (بيتحط أول واحد)</label><textarea data-tg="_${pl}" rows="1">${esc((P.tags['_' + pl] || []).join(' '))}</textarea></div>`).join('')}
          <button class="btn" id="pltsv">💾 حفظ الهاشتاجات</button>`;
        $('#plff', k).onchange = e => { ff = e.target.value; draw4(); };
        $('#plgo', k).onclick = async () => { const fs = $$('[data-gf]', k).filter(x => x.checked).map(x => x.value); $('#plst', k).textContent = ' ⏳ بيولّد… (ممكن ياخد دقيقة)';
          try { P = await API.req('POST', '/postlib/generate', {idea: $('#plidea', k).value, folders: fs, per: +$('#plper', k).value || 4}); draw4(); toast('✨ ' + P.text, 6000); } catch (e) { $('#plst', k).textContent = ''; toast(e.message, 6000); } };
        const savePosts = async list => { try { P = await API.req('POST', '/postlib/save', {posts: list}); draw4(); } catch (e) { toast(e.message, 5000); } };
        $('#pladd', k).onclick = () => { const t = prompt('نص البوست:'); if (!t) return; savePosts(P.posts.concat([{text: t, f: ff || '*'}])); };
        $$('[data-pd]', k).forEach(b => b.onclick = () => { if (confirm('تمسح البوست ده من المكتبة؟')) savePosts(P.posts.filter(x => x.id !== b.dataset.pd)); });
        $$('[data-pe]', k).forEach(b => b.onclick = () => { const x = P.posts.find(y => y.id === b.dataset.pe); const t = prompt('تعديل البوست:', x.text); if (t === null) return; savePosts(P.posts.map(y => y.id === x.id ? Object.assign({}, y, {text: t}) : y)); });
        $('#pltsv', k).onclick = async () => { const t = {}; $$('[data-tg]', k).forEach(a => t[a.dataset.tg] = a.value.split(/[\s،,]+/).filter(Boolean)); try { P = await API.req('POST', '/postlib/save', {tags: t}); draw4(); toast('اتحفظت ✅'); } catch (e) { toast(e.message, 5000); } };
        $('#plprev', k).onclick = async () => { const f = ff && ff !== '*' ? ff : 'ac-maint'; try { const r = await API.req('POST', '/postlib/preview', {folder: f}); alertBox('👁️ معاينة «' + fnm(f) + '»', Object.entries(r.preview).map(([pl, t]) => `<h4 style="margin:10px 0 4px">${esc(P.platforms[pl])}</h4><div style="white-space:pre-wrap;font-size:13px;border:1px solid #2a3942;border-radius:8px;padding:8px">${esc(t)}</div>`).join('')); } catch (e) { toast(e.message, 5000); } };
      };
      try { P = await API.req('GET', '/postlib'); draw4(); } catch (e) { $('#plb', k).innerHTML = '<p class="muted">' + esc(e.message) + '</p>'; }
    }
    /* ---------- 🌐 المنصات: نفس الفولدرات ونفس الجدولة المفتوحة على فيسبوك/انستجرام/X/تيك توك + حراج يدوي ---------- */
    async function socialPanel() {
      const ICON = {facebook: '📘', instagram: '📸', x: '✖️', tiktok: '🎵', youtube: '▶️', threads: '🧵', haraj: '🛒', snapchat: '👻'};
      const APP = {meta: {t: 'Meta (فيسبوك + انستجرام)', id: 'App ID', sec: 'App Secret', dev: 'https://developers.facebook.com/apps', how: 'اعمل تطبيق Business، ضيف «Facebook Login for Business» و«Instagram Graph API»، وحط رابط الرجوع ده في Valid OAuth Redirect URIs. حساب الانستجرام لازم يكون Business/Creator ومربوط بصفحة الفيسبوك.'},
        instagram: {t: 'انستجرام مباشر (من غير فيسبوك)', id: 'Instagram App ID', sec: 'Instagram App Secret', dev: 'https://developers.facebook.com/apps', how: 'مرة واحدة بس لكل الحسابات. في نفس تطبيق ميتا: Instagram ← «API setup with Instagram login» ← «Set up Instagram business login»، وحط رابط الرجوع ده في Redirect URL. خد الـInstagram App ID والـSecret من نفس الصفحة (مختلفين عن بتوع فيسبوك). الحساب لازم يكون احترافي (أعمال أو منشئ). ولحد ما ميتا توافق على التطبيق: كل حساب يتضاف الأول في App roles ← Instagram Testers، ويقبل الدعوة من إعدادات انستجرام ← مواقع وتطبيقات.'},
        x: {t: 'X (تويتر)', id: 'Client ID', sec: 'Client Secret', dev: 'https://developer.x.com/en/portal/dashboard', how: 'في إعدادات التطبيق: User authentication ← OAuth 2.0، النوع Web App، الصلاحية Read and write، وحط رابط الرجوع ده في Callback URL. النشر على X مدفوع بالرسالة (اشحن رصيد Credits).'},
        google: {t: 'يوتيوب (جوجل)', id: 'Client ID', sec: 'Client Secret', dev: 'https://console.cloud.google.com/apis/credentials', how: 'في Google Cloud: فعّل YouTube Data API v3، واعمل OAuth client من نوع Web application، وحط رابط الرجوع ده في Authorized redirect URIs. كل صورة بتتحول على السيرفر لفيديو Shorts قصير (8 ثواني) وبيترفع. لحد ما جوجل يراجع التطبيق، الفيديوهات بتنزل «خاص».'},
        threads: {t: 'ثريدز (Threads)', id: 'Threads App ID', sec: 'Threads App Secret', dev: 'https://developers.facebook.com/apps', how: 'في نفس تطبيق ميتا: Add use case ← «Access the Threads API»، فعّل threads_basic و threads_content_publish، وفي إعدادات Threads حط رابط الرجوع ده في Redirect Callback URLs. الـThreads App ID والـSecret بتوعه مختلفين عن بتوع فيسبوك (تحت Use cases ← Threads ← Settings).'},
        tiktok: {t: 'تيك توك', id: 'Client Key', sec: 'Client Secret', dev: 'https://developers.tiktok.com/apps', how: 'ضيف Login Kit و Content Posting API (فعّل Direct Post)، وحط رابط الرجوع ده في Redirect URI، ووثّق الدومين في URL properties. لحد ما تيك توك يوافق على التطبيق (audit) النشر بيبقى «لصاحب الحساب بس».'}};
      const k = modal('🌐 النشر على المنصات', '<div id="sob"><div class="muted">بيحمّل…</div></div>', '<button class="btn ghost" data-close>قفل</button>', true);
      let S2;
      const load = async () => { S2 = await API.req('GET', '/social'); draw2(); };
      const fn = f => (S2.folders || {})[f] || f;
      const draw2 = () => {
        const card = c => `<div class="card" style="padding:10px;margin:6px 0;border:1px solid #2a3942;border-radius:10px">
          <div class="row" style="justify-content:space-between;gap:6px;flex-wrap:wrap"><b>${ICON[c.p] || ''} ${esc(c.pname)} — ${esc(c.name)}</b>${c.direct ? ' <span class="muted" style="font-size:12px">مباشر</span>' : ''}${c.warm ? ` <span style="font-size:12px;color:#f59e0b" title="المعدل بيزيد بالتدريج أول أسبوع">🌱 حساب جديد: ${c.warm} يوم للمعدل الكامل</span>` : ''}
          <span>${c.view ? `<a class="btn ghost" href="${esc(c.view)}" target="_blank" rel="noopener" title="افتح الحساب على المنصة">👁️ معاينة</a> ` : ''}${c.last_post ? `<a class="btn ghost" href="${esc(c.last_post.url)}" target="_blank" rel="noopener" title="آخر بوست اتنشر">🆕 آخر بوست</a> ` : ''}<label><input type="checkbox" data-on="${esc(c.id)}" ${c.on ? 'checked' : ''}> شغال</label> <button class="btn ghost" data-rm="${esc(c.id)}">حذف</button></span></div>
          <div class="muted" style="font-size:12.5px;margin-top:4px">${c.last ? (c.last.ok ? '✅ آخر نشر ' : '⚠️ آخر محاولة ') + new Date(c.last.at * 1000).toLocaleString('ar-EG') + (c.last.msg ? ' — ' + esc(c.last.msg) : '') : 'لسه ما نشرش'}${c.note ? '<br>ℹ️ ' + esc(c.note) : ''}</div>
          <div style="font-size:12.5px;margin-top:6px"><label><input type="radio" name="cm${esc(c.id)}" data-cm="${esc(c.id)}" value="all" ${c.mode !== 'custom' ? 'checked' : ''}> زي الكل</label> <label><input type="radio" name="cm${esc(c.id)}" data-cm="${esc(c.id)}" value="custom" ${c.mode === 'custom' ? 'checked' : ''}> مخصص</label>
            ${['facebook', 'instagram'].includes(c.p) ? `<label style="margin-inline-start:12px"><input type="checkbox" data-st="${esc(c.id)}" ${c.story ? 'checked' : ''}> 📖 كل بوست يتنشر ستوري كمان</label>` : ''}
            ${['facebook', 'instagram', 'tiktok', 'youtube', 'threads', 'haraj', 'snapchat'].includes(c.p) ? `<label style="margin-inline-start:12px"><input type="checkbox" data-vd2="${esc(c.id)}" ${c.vid ? 'checked' : ''}> 🎬 ينشر من فولدر الفيديوهات (${c.p === 'instagram' || c.p === 'facebook' ? 'ريلز + ستوري' : 'فيديو'})</label>` : ''}<br>
            <label>📅 بوستات في اليوم: <input type="number" min="0" max="48" data-pd2="${esc(c.id)}" value="${c.per_day || ''}" placeholder="تلقائي" style="width:80px"></label> <span class="muted">(فاضي = بوست من كل فولدر الساعة ${S2.hour}ص، رقم = يتوزعوا من ${S2.hour}ص لـ 10م)</span></div>
          <div style="font-size:12.5px;margin-top:6px;${c.mode === 'custom' ? '' : 'opacity:.55;pointer-events:none'}">${Object.entries(S2.folders).filter(([f]) => f !== 'inbox' && f !== 'videos').map(([f, n]) => { const g = c.progress[f]; return `<label style="display:inline-block;margin:2px 8px 2px 0"><input type="checkbox" data-f="${esc(c.id)}" value="${esc(f)}" ${c.folders.includes(f) ? 'checked' : ''}> ${(S2.custom || {})[f] ? '🗂️ ' : ''}${esc(n)}${g ? ` <span class="muted">(دورة ${g.round || 1}: ${g.done || 0}/${g.of || 0})</span>` : ''}</label>`; }).join('')}</div></div>`;
        const G = {}; S2.channels.forEach(c => (G[c.src] = G[c.src] || []).push(c));   // كل حساب رئيسي وتحته الحسابات اللي بيوزّع عليها
        const ch = Object.entries(G).map(([s, L]) => { const on = L.filter(c => c.on).length; return `<details open style="margin:10px 0"><summary style="cursor:pointer;font-size:15px"><b>${esc(s)}</b> <span class="muted">— ${L.length} حساب، شغال منهم ${on}</span></summary>
          ${L.length > 1 ? `<div class="row" style="gap:8px;flex-wrap:wrap;margin:6px 0"><button class="btn ghost" data-gon="${esc(s)}" data-v="${on === L.length ? 0 : 1}">${on === L.length ? '⏸️ وقّفهم كلهم' : '▶️ شغّلهم كلهم'}</button><label style="font-size:12.5px">📅 بوستات في اليوم لكل حساب: <input type="number" min="0" max="48" data-gpd="${esc(s)}" placeholder="سيبه زي ما هو" style="width:110px"></label></div>` : ''}${L.map(card).join('')}</details>`; }).join('') || '<p class="muted">لسه مفيش حسابات مربوطة.</p>';
        const apps = Object.entries(APP).map(([a, d]) => { const A = S2.apps[a]; return `<details style="margin:6px 0"><summary><b>${esc(d.t)}</b> ${A.id && A.has_secret ? '✓ جاهز' : '— محتاج بيانات التطبيق'}</summary>
          <p class="muted" style="font-size:12.5px">${esc(d.how)} <a href="${d.dev}" target="_blank" rel="noopener">صفحة المطورين</a></p>
          <div class="muted" style="font-size:12px">رابط الرجوع (انسخه زي ما هو):</div><input readonly value="${esc(A.redirect)}" style="direction:ltr;width:100%;font-size:12px" onclick="this.select()">
          <input data-aid="${a}" placeholder="${esc(d.id)}" value="${esc(A.id)}" style="direction:ltr;width:100%;margin-top:6px">${a === 'meta' ? `<input data-acfg="meta" placeholder="Configuration ID (تسجيل دخول فيسبوك للأعمال ← عمليات التكوين)" value="${esc(A.config || '')}" style="direction:ltr;width:100%;margin-top:6px">` : ''}
          <input data-asec="${a}" type="password" autocomplete="new-password" placeholder="${esc(d.sec)}${A.has_secret ? ' (محفوظ — سيبه فاضي لو مش هتغيره)' : ''}" style="direction:ltr;width:100%;margin-top:6px">
          <button class="btn ghost" data-asave="${a}" style="margin-top:6px">حفظ</button></details>`; }).join('');
        const packs = (S2.packs || []).map(p => `<div class="row" style="gap:8px;align-items:center;margin:6px 0">${/\.(mp4|mov)$/i.test(p.url) ? `<video src="${esc(p.url)}#t=0.5" muted preload="metadata" style="width:56px;height:56px;object-fit:cover;border-radius:8px"></video>` : `<img src="${esc(p.url)}" style="width:56px;height:56px;object-fit:cover;border-radius:8px">`}
          <div style="flex:1;font-size:12.5px">${esc(fn(p.f))}<br><span class="muted">${esc(p.cap)}</span></div>
          <a class="btn ghost" href="${esc(p.url)}" download target="_blank">⬇️</a><button class="btn" data-psh="${esc(p.id)}" ${p.p === 'snapchat' ? 'style="background:#fffc00;color:#111"' : ''}>📤 شارك على ${p.p === 'snapchat' ? 'سناب شات' : 'حراج'}</button><button class="btn ghost" data-pcp="${esc(p.id)}">📋 النص</button><button class="btn ghost" data-pok="${esc(p.id)}">✓ نزّلته</button></div>`).join('');
        $('#sob', k).innerHTML = `<p class="muted" style="margin-top:0">كل يوم الساعة ${S2.hour}ص كل حساب مربوط بياخد صورة من كل فولدر متعلّم عليه — بنفس الجدولة المفتوحة: من أول صورة اترفعت لآخرها وبعدين من الأول، والجديد بيدخل في الدور. كل حساب ليه دورته، فالحسابات ما بتنشرش نفس الصورة في نفس اليوم.${S2.queue ? ' • في الطابور: ' + S2.queue : ''}</p>
          <div class="row" style="gap:8px;flex-wrap:wrap">${['instagram', 'tiktok', 'google', 'meta', 'threads', 'x'].map(a => { const A = S2.apps[a], ok = A && A.id && A.has_secret, L = {instagram: '➕ حساب انستجرام (من غير فيسبوك)', meta: '➕ صفحات فيسبوك وانستجرامها', google: '➕ قناة يوتيوب (Gmail)', x: '➕ حساب X', tiktok: '➕ حساب تيك توك', threads: '➕ حساب ثريدز'}[a]; return `<button class="btn${ok ? '' : ' ghost'}" data-con="${a}">${L}${ok ? '' : ' (محتاج إعداد ⚙️)'}</button>`; }).join('')}<button class="btn ghost" data-con="haraj">➕ حساب حراج</button><button class="btn" data-con="snapchat">➕ حساب سناب شات</button><button class="btn" id="sonow" style="background:#7c3aed">🚀 انشر دلوقتي على المنصات</button><button class="btn ghost" id="sorel">🔄</button></div>
          <p class="muted" style="font-size:12.5px">➕ ضيف أي عدد من الحسابات على نفس المنصة: دوس زرار الإضافة تاني وادخل بالحساب التاني. لما يبقى فيه أكتر من حساب على نفس المنصة، كل واحد بياخد فيديو وكلام وهاشتاجات مختلفة، ولو نفس الفيديو نزل على الاتنين بيبقى بينهم ساعة ونص. الحساب الجديد معدله بيزيد بالتدريج أول أسبوع عشان ما يتحظرش. لو المتصفح دخل على طول بالحساب القديم، اعمل «تسجيل خروج» من المنصة في المتصفح الأول (أو افتح الرابط في متصفح تاني). تيك توك وهو في وضع التجربة: كل حساب جديد لازم يتضاف في «Target users» في صفحة المطورين.</p>
          ${window.MWCCom ? '<button class="btn" id="socm">💬 التعليقات والرد الآلي</button>' : ''} ${window.MWCSnap ? '<button class="btn" id="sohl" style="background:#0ea5e9">📊 حالة المنصات</button> <button class="btn" id="sosn" style="background:#fffc00;color:#111">👻 إدارة سناب شات</button>' : ''}<h4>الحسابات المربوطة</h4>${ch}
          <h4>📝 بوستات النص والمانشيت</h4><p class="muted" style="font-size:12.5px">كل يوم الساعة 9ص على فيسبوك وX وثريدز: بوست نص (شرح + عرض + أحياء + ماركات + الرقمين 0549423050 و0536554731 + هاشتاجات)، مانشيت (سطر عريض قصير)، شعار رنان، ومعلومة عن المكيفات أو غرف التبريد، وعرض من «📣 العروض والباقات». على X كل الصور بتنزل نص وهاشتاجات بس. النصوص من «مكتبة البوستات» بالدور. الفيديوهات ليها الأولوية في النشر دايمًا.</p>
          <div class="row" style="gap:8px;align-items:center;flex-wrap:wrap"><label>📝 نص في اليوم: <input type="number" min="0" max="5" id="tx1" value="${(S2.texts || {}).text ?? 1}" style="width:60px"></label><label>📰 مانشيت في اليوم: <input type="number" min="0" max="5" id="tx2" value="${(S2.texts || {}).headline ?? 1}" style="width:60px"></label><label>📣 شعار: <input type="number" min="0" max="5" id="tx3" value="${(S2.texts || {}).slogan ?? 1}" style="width:60px"></label><label>💡 معلومة: <input type="number" min="0" max="5" id="tx4" value="${(S2.texts || {}).info ?? 1}" style="width:60px"></label><label>🎁 عرض: <input type="number" min="0" max="5" id="tx5" value="${(S2.texts || {}).promo ?? 1}" style="width:60px"></label><button class="btn ghost" id="txs">حفظ</button><button class="btn" id="prm" style="background:#f59e0b">📣 العروض والباقات</button><button class="btn" id="txn">🚀 انشر نص + مانشيت دلوقتي</button></div>
          ${packs ? '<h4>🛒 جاهز للمشاركة (سناب شات وحراج)</h4><p class="muted" style="font-size:12.5px">السيستم بيجهزلك المنشور كل يوم. من الموبايل دوس «شارك» واختار التطبيق، وبعدها «✓ نزّلته».</p>' + packs : ''}
          <h4>⚙️ بيانات تطبيقات المنصات (مرة واحدة)</h4><p class="muted" style="font-size:12.5px">الربط رسمي: بتدوس «ربط»، صفحة المنصة نفسها بتفتح، توافق، وترجع. المفاتيح بتتحفظ على السيرفر بس وما بتظهرش تاني.</p>${apps}
          <h4>📜 السجل</h4>${(S2.log || []).slice(0, 25).map(l => `<div class="muted" style="font-size:12px">${new Date(l.at * 1000).toLocaleString('ar-EG')} — ${l.ok ? '✅' : '⚠️'} ${esc(l.ch)} • ${esc(fn(l.f))}${l.msg && !l.ok ? ' — ' + esc(l.msg) : ''}</div>`).join('') || '<p class="muted">لسه مفيش.</p>'}`;
        const txs = async now => { try { const r = await API.req('POST', '/social/texts', {text: +$('#tx1', k).value, headline: +$('#tx2', k).value, slogan: +$('#tx3', k).value, info: +$('#tx4', k).value, promo: +$('#tx5', k).value, now: now ? 1 : 0}); toast(now ? '🚀 اتحط ' + (r.queued || 0) + ' بوست نص في الطابور' : '✅ اتحفظ', 5000); } catch (e) { toast(e.message, 6000); } };
        $('#socm', k) && ($('#socm', k).onclick = () => window.MWCCom.open());
        $('#sohl', k) && ($('#sohl', k).onclick = () => window.MWCSnap.health()); $('#sosn', k) && ($('#sosn', k).onclick = () => window.MWCSnap.open());
        $('#txs', k).onclick = () => txs(false);
        $('#prm', k).onclick = async () => {
          let r; try { r = await API.req('GET', '/postlib/promos'); } catch (e) { return toast(e.message, 6000); }
          const e = modal('📣 العروض والباقات', '<div id="prb"></div>');
          const row = (x, i) => `<div style="border:1px solid #2a3942;border-radius:10px;padding:8px;margin:6px 0" data-pr="${i}"><label><input type="checkbox" data-k="on" ${x.on ? 'checked' : ''}> شغّال</label>
            <input data-k="t" value="${esc(x.t || '')}" placeholder="اسم العرض أو الباقة (مثلاً 🥇 الباقة الذهبية)" style="width:100%;margin:4px 0">
            <input data-k="d" value="${esc(x.d || '')}" placeholder="التفاصيل (اللي فيها — من غير أسعار لو مش متأكد)" style="width:100%;margin:4px 0">
            <label>⏳ ينتهي يوم (للعد التنازلي — سيبه فاضي لو العرض دايم): <input type="date" data-k="end" value="${esc(x.end || '')}"></label> <button class="btn ghost" data-prx="${i}">🗑️</button></div>`;
          const draw4 = () => { $('#prb', e).innerHTML = `<p class="muted">العروض دي بتظهر بالدور في كل بوست على كل المنصات (غير الواتساب)، والعرض اللي ليه تاريخ نهاية بيكتب «⏳ الحق العرض قبل ما يخلص — باقي X أيام» وبيقف لوحده لما يخلص. كمان فيه بوست «🎁 عرض» نص كل يوم على فيسبوك وX وثريدز. شغّال دلوقتي: ${r.live}.</p>${r.promos.map(row).join('')}<div class="row" style="gap:8px"><button class="btn ghost" id="pradd">➕ عرض/باقة</button><button class="btn" id="prsave">حفظ</button></div>`;
            const read = () => Array.from($$('[data-pr]', e)).map(d => ({on: $('[data-k=on]', d).checked ? 1 : 0, t: $('[data-k=t]', d).value, d: $('[data-k=d]', d).value, end: $('[data-k=end]', d).value}));
            $('#pradd', e).onclick = () => { r.promos = read(); r.promos.push({on: 1, t: '', d: '', end: ''}); draw4(); };
            $$('[data-prx]', e).forEach(b => b.onclick = () => { r.promos = read(); r.promos.splice(+b.dataset.prx, 1); draw4(); });
            $('#prsave', e).onclick = async () => { try { r = await API.req('POST', '/postlib/promos', {promos: read()}); toast('✅ اتحفظ — ' + r.live + ' عرض شغّال', 5000); draw4(); } catch (er) { toast(er.message, 6000); } };
          };
          draw4();
        }; $('#txn', k).onclick = () => txs(true);
        $$('[data-con]', k).forEach(b => b.onclick = async () => {
          const a = b.dataset.con; let body = {app: a};
          if (a === 'snapchat') { const n = prompt('يوزر سناب شات بتاع أكسجين:', 'alizizo780'); if (!n) return; body.name = n; }
          else if (a === 'haraj') { const n = prompt('اسم حساب حراج (للتمييز بس):', 'حراج'); if (n === null) return; body.name = n; }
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
        $$('[data-gon]', k).forEach(b => b.onclick = async () => { try { S2 = await API.req('POST', '/social/group', {src: b.dataset.gon, on: +b.dataset.v}); draw2(); } catch (e) { toast(e.message, 5000); } });
        $$('[data-gpd]', k).forEach(b => b.onchange = async () => { if (b.value === '') return; try { S2 = await API.req('POST', '/social/group', {src: b.dataset.gpd, per_day: +b.value || 0}); draw2(); toast('📅 اتحفظ لكل الحسابات دي'); } catch (e) { toast(e.message, 5000); } });
        $$('[data-rm]', k).forEach(b => b.onclick = async () => { if (!confirm('تشيل الحساب ده من النشر؟')) return; S2 = await API.req('POST', '/social/channel', {id: b.dataset.rm, remove: 1}); draw2(); });
        $$('[data-cm]', k).forEach(b => b.onchange = async () => { S2 = await API.req('POST', '/social/channel', {id: b.dataset.cm, mode: b.value, folders: b.value === 'custom' ? $$(`[data-f="${b.dataset.cm}"]`, k).filter(x => x.checked).map(x => x.value) : undefined}); draw2(); });
        $$('[data-st]', k).forEach(b => b.onchange = async () => { S2 = await API.req('POST', '/social/channel', {id: b.dataset.st, story: b.checked ? 1 : 0}); draw2(); });
        $$('[data-vd2]', k).forEach(b => b.onchange = async () => { S2 = await API.req('POST', '/social/channel', {id: b.dataset.vd2, vid: b.checked ? 1 : 0}); draw2(); });
        $$('[data-pd2]', k).forEach(b => b.onchange = async () => { S2 = await API.req('POST', '/social/channel', {id: b.dataset.pd2, per_day: +b.value || 0}); draw2(); toast(+b.value ? '📅 ' + b.value + ' بوست في اليوم متوزعين' : 'رجع للنشر اليومي العادي'); });
        $$('[data-f]', k).forEach(b => b.onchange = async () => { const id = b.dataset.f; const fs = $$(`[data-f="${id}"]`, k).filter(x => x.checked).map(x => x.value); S2 = await API.req('POST', '/social/channel', {id, folders: fs}); draw2(); });
        $$('[data-pok]', k).forEach(b => b.onclick = async () => { S2 = await API.req('POST', '/social/pack', {id: b.dataset.pok}); draw2(); });
        $$('[data-psh]', k).forEach(b => b.onclick = async () => { const p = S2.packs.find(x => x.id === b.dataset.psh);
          try { await navigator.clipboard.writeText(p.cap); } catch (e) {}
          try { const bl = await (await fetch(p.url)).blob(); const isv = /\.(mp4|mov)$/i.test(p.url), file = new File([bl], isv ? 'oxygen.mp4' : 'oxygen.jpg', {type: bl.type || (isv ? 'video/mp4' : 'image/jpeg')});
            if (navigator.canShare && navigator.canShare({files: [file]})) { await navigator.share({files: [file], text: p.cap}); toast('اختار التطبيق من قايمة المشاركة — النص اتنسخ كمان', 7000); return; } } catch (e) { if (e.name === 'AbortError') return; }
          toast('المشاركة المباشرة مش مدعومة هنا — النص اتنسخ، نزّل الملف بـ ⬇️ وانشره من التطبيق', 8000); });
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

  /* ---------- زرار ربط سريع من الموبايل: /publish/?connect=threads (علي 2026-12-26) ----------
   * بيفتح كارت فيه زرار كبير؛ الدوسة بتودّي نفس التاب على صفحة موافقة المنصة (من غير popup يتقفل) */
  (function quickConnect() {
    let a = ''; try { a = (new URLSearchParams(location.search).get('connect') || '').toLowerCase(); } catch (e) { return; }
    const L = {threads: '🧵 اربط ثريدز', instagram: '📸 اربط انستجرام', meta: '📘 اربط فيسبوك/انستجرام', tiktok: '🎵 اربط تيك توك', google: '▶️ اربط يوتيوب', x: '✖️ اربط X'};
    if (!L[a] || typeof modal !== 'function') return;
    const k = modal(L[a], `<p class="muted" style="margin-top:0">دوس الزرار، هتفتح صفحة ${a === 'threads' ? 'ثريدز' : 'المنصة'} على موبايلك. ${a === 'threads' ? 'ادخل بحساب انستجرام بتاع الشركة (لو مش داخل) ' : ''}ودوس «سماح»، وهترجع لوحدك على صفحة «✅ اتربط».</p><button class="btn" id="qcgo" style="width:100%;font-size:20px;padding:18px">${L[a]}</button>`, '<button class="btn ghost" data-close>قفل</button>');
    $('#qcgo', k).onclick = async (ev) => {
      ev.target.disabled = true; ev.target.textContent = '⏳ لحظة...';
      try { const r = await API.req('POST', '/social/connect', {app: a}); if (r && r.url) { location.href = r.url; return; } toast('اتربط ✅'); k.remove(); }
      catch (e) { toast(e.message, 7000); ev.target.disabled = false; ev.target.textContent = L[a]; }
    };
  })();

  window.MWCPub = {statusFolders};
})();
