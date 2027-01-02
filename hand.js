/* 🎛 التحكم: الطلبات، السحب للمسح، الضغط المطوّل، أوامر رقم العميل، الذاكرة، والتسعير (class-mwc-hand.php) */
(function () {
  'use strict';
  const M = () => window.MWCCalls, esc = s => M().esc(s), $ = (s, r) => M().$(s, r), F = {f: 'open', q: ''};
  const run = f => async e => { const b = e && e.currentTarget; if (b && b.tagName === 'BUTTON') b.disabled = true; try { await f(e); } catch (x) { M().say(x.message, 6000); } if (b && b.isConnected) b.disabled = false; };
  const num = v => +String(v).replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));

  /* ---------- «تراجع» ---------- */
  let ut;
  function undo(t, f) {
    const o = document.getElementById('undo'); if (o) o.remove(); clearTimeout(ut); const d = document.createElement('div'); d.id = 'undo'; d.setAttribute('role', 'status'); d.innerHTML = `<span>${esc(t)}</span><button class="btn g">تراجع</button>`;
    d.querySelector('button').onclick = run(async () => { await f(); d.remove(); M().say('رجع'); M().load(); }); document.body.append(d); ut = setTimeout(() => d.remove(), 8000);
  }

  /* ---------- السحب الجانبي والضغط المطوّل على أي قايمة ---------- */
  /** رفعة الصباع بعد الضغط المطوّل ما تدوسش على زرار في القايمة اللي لسه طالعة */
  function shield() { const eat = e => { e.preventDefault(); e.stopPropagation(); }, off = () => setTimeout(() => document.removeEventListener('click', eat, true), 400); document.addEventListener('click', eat, true); ['pointerup', 'pointercancel'].forEach(k => window.addEventListener(k, off, {once: true, capture: true})); setTimeout(off, 6000); }
  function swipe(list, o) {
    [...list.children].filter(r => r.classList.contains('row')).forEach((r, i) => {
      const w = document.createElement('div'); w.className = 'swb'; w.innerHTML = '<div class="swd" aria-hidden="true"><span>مسح</span><span>مسح</span></div>'; r.replaceWith(w); w.append(r); r.classList.add('sw');
      let x0 = 0, y0 = 0, dx = 0, on = false, drag = false, held = false, t; const back = () => { w.classList.remove('mv'); r.style.transform = ''; };
      const end = () => { on = false; clearTimeout(t); r.classList.remove('hold'); };
      r.addEventListener('pointerdown', e => { if (e.button) return; on = true; drag = held = false; dx = 0; x0 = e.clientX; y0 = e.clientY; clearTimeout(t); if (o.hold) t = setTimeout(() => { if (!on || drag) return; held = true; r.classList.add('hold'); try { navigator.vibrate(20); } catch (x) {} end(); shield(); o.hold(i); }, 480); });
      r.addEventListener('pointermove', e => {
        if (!on) return; dx = e.clientX - x0; const dy = e.clientY - y0;
        if (!drag) { if (Math.abs(dy) > 10 && Math.abs(dy) > Math.abs(dx)) return end(); if (Math.abs(dx) < 12) return; clearTimeout(t); if (!o.del) return; drag = true; w.classList.add('mv'); try { r.setPointerCapture(e.pointerId); } catch (x) {} }
        r.style.transform = `translateX(${dx}px)`;
      });
      r.addEventListener('pointerup', async () => {
        if (!on) return; end(); if (!drag) return; if (Math.abs(dx) < Math.min(130, r.offsetWidth * .33)) return back(); if (o.can && !o.can(i)) { back(); return M().say(o.no || 'ما ينفعش يتمسح', 4000); }
        w.classList.remove('mv'); r.style.transform = `translateX(${dx > 0 ? 110 : -110}%)`; try { await o.del(i); w.style.display = 'none'; } catch (x) { back(); M().say(x.message, 6000); }
      });
      r.addEventListener('pointercancel', () => { end(); back(); });
      r.addEventListener('click', e => { if (drag || held) { e.preventDefault(); e.stopPropagation(); drag = held = false; } }, true);
      r.addEventListener('contextmenu', e => { if (!o.hold) return; e.preventDefault(); if (!held) { held = true; end(); o.hold(i); setTimeout(() => { held = false; }, 600); } });
    });
  }

  /* ---------- الطلبات ---------- */
  const get = () => M().api('/calls/orders', F);
  const TG = {open: 'ask', done: 'work', dead: 'back'};
  function draw(D) {
    $('#devs').hidden = !D.owner; const foc = document.activeElement && document.activeElement.id === 'oq', bin = D.f === 'bin';
    $('#main').innerHTML = M().tabs(D.owner, true) + `<div class="chips">${[['open', 'شغالة'], ['done', 'خلصت'], ['dead', 'ملغية'], ...(D.owner ? [['bin', 'المحذوفات']] : [])].map(([k, t]) => `<button data-o="${k}" class="${F.f === k && !F.q ? 'on' : ''}" aria-pressed="${F.f === k}">${t} · ${D.n[k]}</button>`).join('')}</div>
      <div class="fld" style="margin-top:0"><input id="oq" type="search" aria-label="دوّر في الطلبات" placeholder="دوّر برقم الطلب أو الجوال أو الاسم" value="${esc(F.q)}"></div>
      ${D.list.length ? `<p class="muted" style="margin:0 0 8px">${bin ? 'الطلب بيفضل هنا ' + D.days + ' يوم، وبعدها بيتمسح نهائي.' : D.owner ? 'اسحب الطلب على الجنب يتمسح. دوس عليه مطوّل تطلع الأوامر.' : 'دوس على الطلب تطلع التفاصيل والأوامر.'}</p><div class="list" id="ol">${D.list.map((x, i) => bin ? `<div class="row"><span class="g"><b>${esc(x.label)}</b><small>مسحه ${esc(x.by || 'النظام')} · <span class="ltr">${esc(x.at)}</span></small></span><button class="btn g" data-bk="${i}">رجّعه</button></div>` : `<button class="row" data-i="${i}"><span class="g"><b>${esc(x.no)} · ${esc(x.name || x.phone || 'من غير اسم')}</b><small>${esc([x.svc, x.price ? x.price + ' ريال' + (x.paid ? ' مدفوع' : '') : ''].filter(Boolean).join(' · ') || 'من غير تفاصيل')}</small>${x.act ? `<small class="w" style="color:var(--link)">${esc(x.act)}</small>` : ''}</span><span class="e"><span class="tag ${TG[x.g]}">${esc(x.state)}</span><br><span class="ltr">${esc(x.at)}</span></span></button>`).join('')}</div>` : `<p class="empty">${F.q ? 'مفيش طلب مطابق' : bin ? 'مفيش طلبات ممسوحة' : 'مفيش طلبات هنا'}</p>`}`;
    M().bind(); document.querySelectorAll('[data-o]').forEach(b => b.onclick = () => { F.f = b.dataset.o; F.q = ''; M().load(); });
    const Q = $('#oq'); Q.oninput = () => { F.q = Q.value; if (F.f === 'bin') F.f = 'open'; clearTimeout(Q._t); Q._t = setTimeout(() => M().load(), 400); }; if (foc) { Q.focus(); Q.setSelectionRange(Q.value.length, Q.value.length); }
    const L = $('#ol'); if (!L) return; if (bin) { L.querySelectorAll('[data-bk]').forEach(b => b.onclick = run(async () => { const r = await M().api('/calls/order', {act: 'restore', tid: D.list[+b.dataset.bk].tid}); M().say('طلب ' + r.no + ' رجع'); M().load(); })); return; }
    L.onclick = e => { const b = e.target.closest('[data-i]'); if (b) order(D.list[+b.dataset.i].id); };
    swipe(L, {hold: i => order(D.list[i].id), del: D.owner ? async i => { const x = D.list[i], r = await M().api('/calls/order', {act: 'del', id: x.id}); undo('طلب ' + x.no + ' اتمسح', () => M().api('/calls/order', {act: 'restore', tid: r.tid})); } : null});
  }

  const trail = T => T.length ? `<div class="log" style="margin-top:0">${T.map(x => `<div><span class="ltr muted" style="flex:none">${esc(x.at)}</span><span style="flex:1">${esc(x.t)}</span></div>`).join('')}</div>` : '<p class="muted">لسه مفيش إجراءات على الرقم ده.</p>';
  const ask = (t, v) => { const x = prompt(t, v || ''); return x === null ? null : x.trim(); };
  /** أوامر رقم العميل: نفس الأزرار في كارت الطلب وكارت الرقم */
  const custBtns = (c, edit, owner) => `<div class="cmds"><a class="btn" href="tel:${esc(c.phone)}">اتصل بيه</a>${c.chat ? `<a class="btn g" href="/wa-center/?chat=${c.chat}">محادثته</a>` : c.intl ? `<a class="btn g" href="https://wa.me/${esc(c.intl)}">واتساب</a>` : ''}${c.dial && !c.ban && !c.nocall ? '<button class="btn g" data-c="ai">الموظف الآلي يكلمه</button>' : ''}<button class="btn g" data-c="copy">انسخ الرقم</button>${edit ? `<button class="btn g" data-c="wa">ابعتله رسالة</button><button class="btn g" data-c="pay">ابعتله طرق الدفع</button><button class="btn g" data-c="did">سجّل إجراء</button>${c.bot === null ? '' : `<button class="btn g" data-c="${c.bot ? 'nobot' : 'bot'}">${c.bot ? 'وقّف رد البوت' : 'شغّل رد البوت'}</button>`}<button class="btn g" data-c="${c.nocall ? 'call' : 'nocall'}">${c.nocall ? 'اسمح للآلي يتصل' : 'الآلي ما يتصلش بيه'}</button><button class="btn r" data-c="block">${c.block ? 'غيّر الحظر' : 'احظره'}</button>` : ''}${owner ? `<button class="btn g" data-c="${c.forgot ? 'recall' : 'forget'}">${c.forgot ? 'رجّع ذاكرته' : 'امسح ذاكرته'}</button>` : ''}</div>`;
  const ASKS = {nobot: 'البوت مش هيرد على العميل ده على الواتساب. تمام؟', nocall: 'الموظف الآلي مش هيتصل بالعميل ده، وأي مكالمة مستنية له هتتلغي. تمام؟', forget: 'الموظف الآلي هينسى كل مكالمات العميل ده القديمة. طلباته وتسجيلاته مش هتتمسح. تمام؟', pay: 'هيوصله واتساب فيه حسابات الدفع. تمام؟'};
  function custBind(h, c, again) {
    h.querySelectorAll('[data-c]').forEach(b => b.onclick = run(async () => {
      const a = b.dataset.c, S = M(); if (a === 'copy') { try { await navigator.clipboard.writeText(c.phone); S.say('اتنسخ'); } catch (e) { S.say(c.phone, 6000); } return; }
      if (a === 'block') { h.close(); return block(c.phone); } if (a === 'ai') { h.close(); return window.MWCCC.callTo(c.phone, c.label); } const q = {act: a, phone: c.phone}; if (ASKS[a] && !confirm(ASKS[a])) return;
      if (a === 'wa') { q.text = ask('الرسالة اللي هتوصل للعميل واتساب دلوقتي'); if (!q.text) return; } if (a === 'did') { q.text = ask('عملت إيه مع العميل؟ مثلًا: اتفقنا يستنى لبكرة'); if (!q.text) return; }
      await S.api('/calls/cust', q); S.say(a === 'wa' || a === 'pay' ? 'اتبعتت' : 'تم'); h.close(); again();
    }));
  }
  async function cust(phone) {
    let r; try { r = await M().api('/calls/cust', {phone}); } catch (e) { return M().say(e.message, 5000); } const c = r.c;
    const h = M().sheet(c.label, `<p class="muted" style="margin:0"><span class="ltr">${esc(c.phone)}</span>${[c.block ? 'محظور' : c.ban ? 'ممنوع التعامل' : '', c.bot === 0 ? 'البوت واقف معاه' : '', c.nocall ? 'الآلي ما يتصلش بيه' : '', c.forgot ? 'ذاكرته ممسوحة' : ''].filter(Boolean).map(x => ' · ' + x).join('')}</p>${custBtns(c, r.edit, r.owner)}${c.orders.length ? `<h2>طلباته</h2><div class="list">${c.orders.map(o => `<button class="row" data-od="${esc(o.id)}"><span class="g"><b>${esc(o.no)}</b><small>${esc(o.s)}</small></span><span class="tag">${esc(o.st)}</span></button>`).join('')}</div>` : ''}<h2>الإجراءات اللي اتاخدت</h2>${trail(r.trail)}`);
    custBind(h, c, () => cust(phone)); h.querySelectorAll('[data-od]').forEach(b => b.onclick = () => { h.close(); order(b.dataset.od); });
  }

  /* ---------- الطلب: تفاصيله وأوامره ---------- */
  async function order(id) {
    let r; try { r = await M().api('/calls/order', {id}); } catch (e) { return M().say(e.message, 5000); } const o = r.o, c = r.cust, S = M();
    const B = (k, t, cl = 'g') => `<button class="btn ${cl}" data-a="${k}">${t}</button>`;
    const h = S.sheet('طلب ' + o.no + (o.name ? ' · ' + o.name : ''), `<p style="margin:0"><span class="tag ${TG[o.g]}">${esc(o.state)}</span> ${o.price ? `<b>${esc(String(o.price))} ريال</b>` : '<span class="muted">من غير سعر</span>'} <span class="muted">${o.paid ? 'مدفوع' : 'مش مدفوع'}${o.at ? ` · <span class="ltr">${esc(o.at)}</span>` : ''}</span></p>
      ${r.edit ? `<h2>أوامر الطلب</h2><div class="cmds">${o.g !== 'done' ? B('completed', 'خلص، تمت', '') : ''}${o.g !== 'open' ? B('new', 'افتحه تاني') : ''}${o.paid ? '' : B('price', 'غيّر السعر') + B('cash', 'اندفع كاش') + B('transfer', 'اندفع تحويل')}${B('time', 'غيّر الموعد')}${B('note', 'زوّد ملاحظة')}${!o.paid && c ? B('pay_wa', 'ابعتله الحساب والمبلغ') : ''}${o.g !== 'dead' && !o.paid ? B('cancelled', 'الغي الطلب', 'r') : ''}${r.owner ? B('del', 'امسح الطلب', 'r') : ''}</div>` : ''}
      ${r.d.map(([k, v]) => `<div class="fld"><span>${esc(k)}</span><div style="white-space:pre-wrap">${esc(v)}</div></div>`).join('')}${r.map ? `<div class="btns"><a class="btn g" target="_blank" rel="noopener" href="https://maps.google.com/?q=${esc(r.map)}">الموقع على الخريطة</a></div>` : ''}
      ${c ? `<h2>رقم العميل <span class="ltr">${esc(c.phone)}</span></h2>${custBtns({...c, pay: 0}, r.edit, r.owner)}` : '<p class="muted">الطلب من غير رقم عميل.</p>'}<h2>الإجراءات اللي اتاخدت</h2>${trail(r.trail)}`);
    if (c) { const p = h.querySelector('[data-c="pay"]'); if (p) p.remove(); custBind(h, c, () => order(id)); }
    const wa = 'لو رسايل الطلبات شغالة، العميل ممكن يوصله واتساب بالتغيير.', Q = {completed: 'الطلب خلص؟ ' + wa + (r.on4 ? ' وبعد ' + r.delay + ' دقيقة بيوصله التقييم والضمان.' : ''), cancelled: 'تلغي الطلب؟ ' + wa, new: 'تفتح الطلب تاني؟ ' + wa, cash: 'تسجّل الطلب مدفوع كاش؟', transfer: 'تسجّل الطلب مدفوع تحويل؟', pay_wa: 'هيوصله واتساب فيه المبلغ وحسابات الدفع. تمام؟'};
    h.querySelectorAll('[data-a]').forEach(b => b.onclick = run(async () => {
      const a = b.dataset.a; if (Q[a] && !confirm(Q[a])) return; if (a === 'del') { const x = await S.api('/calls/order', {act: 'del', id}); h.close(); S.load(); return undo('طلب ' + o.no + ' اتمسح', () => S.api('/calls/order', {act: 'restore', tid: x.tid})); }
      let q = {completed: {act: 'status', to: a}, cancelled: {act: 'status', to: a}, new: {act: 'status', to: a}, cash: {act: 'paid', to: a}, transfer: {act: 'paid', to: a}, pay_wa: {act: a}}[a];
      if (!q) { const v = ask({price: 'السعر الجديد بالريال', time: 'الموعد الجديد، مثلًا: بكرة العصر', note: 'الملاحظة'}[a], a === 'price' && o.price ? o.price : ''); if (!v) return; q = {act: a, to: v}; }
      await S.api('/calls/order', {id, ...q}); S.say('تم'); h.close(); S.load(); order(id);
    }));
  }

  /* ---------- مسح الذاكرة ---------- */
  async function mem(d) {
    const S = M(); if (!d) try { d = await S.api('/calls/mem', {}); } catch (e) { return S.say(e.message, 6000); } const sel = (id, O) => `<select id="${id}" style="flex:1" aria-label="اختار">${O.map(([v, t]) => `<option value="${v}">${t}</option>`).join('')}</select>`, box = (t, p, b) => `<section class="hero"><p><b>${t}</b></p><p class="sub">${p}</p><div class="btns" style="margin-bottom:0">${b}</div></section>`, go = (k, t, x = 'r') => `<button class="btn ${x}" data-m="${k}">${t}</button>`;
    const h = S.sheet('مسح الذاكرة', `${d.undo ? box('آخر مسحة: ' + esc(d.undo), 'ترجع زي ما كانت.', go('undo', 'رجّعها', '')) : ''}
      ${box('ذاكرة الموظف الآلي', d.since ? 'ناسي كل المكالمات اللي قبل <span class="ltr">' + esc(d.since) + '</span>.' : 'فاكر مكالمات كل عميل وبيكمل معاه. المسح بيخليه يبدأ من جديد، والتسجيلات بتفضل عندك.', d.since ? go('recall', 'رجّع الذاكرة', 'g') + go('forget', 'انسى لحد دلوقتي') : go('forget', 'انسى كل العملاء'))}
      ${box('المعلومات اللي اتعلمها', d.know ? d.know + ' معلومة وطريقة كلام. الأسعار مش بتتمسح.' : 'مفيش معلومات متعلّمها.', (d.know ? go('know', 'امسحها') : '') + (d.kbak ? go('know_back', 'رجّع الممسوحة', 'g') : ''))}
      ${box('المكالمات والتسجيلات', `بتختفي من القايمة، والتسجيل بيتمسح نهائي بعد 30 يوم.${d.hold ? ' المحفوظ كدليل (' + d.hold + ') ما بيتمسحش.' : ''}`, sel('mc', [[90, 'أقدم من 90 يوم (' + d.calls[90] + ')'], [30, 'أقدم من 30 يوم (' + d.calls[30] + ')'], [7, 'أقدم من 7 أيام (' + d.calls[7] + ')'], [0, 'كل المكالمات (' + d.calls[0] + ')']]) + go('calls', 'امسح'))}
      ${box('الطلبات', 'بتروح «المحذوفات» وتفضل 90 يوم تقدر ترجّعها. المسح من متقن نفسه، فبتختفي من كل الشاشات.', sel('mo', [['dead', 'الملغية (' + d.orders.dead + ')'], ['done', 'اللي خلصت (' + d.orders.done + ')'], ['all', 'كل الطلبات (' + (d.orders.open + d.orders.done + d.orders.dead) + ')']]) + go('orders', 'امسح'))}`);
    h.querySelectorAll('[data-m]').forEach(b => b.onclick = run(async () => {
      const k = b.dataset.m, q = {act: k}, tx = i => $(i, h).selectedOptions[0].textContent; if (k === 'calls') q.days = +$('#mc', h).value; if (k === 'orders') q.g = $('#mo', h).value;
      const T = {forget: 'الموظف الآلي هينسى كل مكالمات العملاء القديمة. تمام؟', know: 'كل المعلومات اللي علمتها له هتتمسح. تمام؟', calls: 'تمسح المكالمات: ' + (k === 'calls' ? tx('#mc') : '') + '؟', orders: 'تمسح الطلبات: ' + (k === 'orders' ? tx('#mo') : '') + '؟' + (q.g === 'all' ? ' فيهم طلبات لسه شغالة.' : '')}; if (T[k] && !confirm(T[k])) return;
      let r = await S.api('/calls/mem', q); while (r.left) { b.textContent = 'باقي ' + r.left; r = await S.api('/calls/mem', {...q, more: 1}); } S.say(r.did, 4500); h.close(); S.load(); mem(r);
    }));
  }

  /* ---------- التسعير والفصال ---------- */
  const MODE = {auto: 'حسب شغل اليوم', loose: 'مرن، على أقل سعر', tight: 'ماسك، على أعلى سعر', fixed: 'السعر الرسمي من غير فصال'};
  async function price(d) {
    const S = M(); if (!d) try { d = await S.api('/calls/price', {}); } catch (e) { return S.say(e.message, 6000); } const B = d.band, seg = (on, k, t, s) => `<button data-au="${k}" aria-pressed="${on}" style="text-align:start;border:2px solid ${on ? 'var(--link)' : 'var(--line)'};border-radius:14px;padding:10px 12px;background:${on ? 'var(--p3)' : 'var(--p2)'}"><b>${t}</b><br><small class="muted">${s}</small></button>`;
    const h = S.sheet('التسعير والفصال', `<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">${seg(d.auto, 1, 'تلقائي', 'من متقن وأكسجين، وبيتحدث لوحده')}${seg(!d.auto, 0, 'يدوي', 'من اللي علّمته للموظف')}</div>
      <p class="muted">${d.auto ? 'أي تغيير في متقن الموظف بيمشي عليه من المكالمة الجاية. متزامن الساعة <span class="ltr">' + esc(d.at) + '</span>.' : 'حد الفصال ' + d.disc + '%، ومش بياخد من متقن غير جدول الأسعار.'}</p>
      <h2>الأسعار اللي الموظف شغال بيها دلوقتي</h2><div class="list" style="padding:4px 14px">${[['', 'السعر', 'آخر فصال'], ...d.ex.map(x => [x.l, x.p, x.o ? 'عرض ثابت' : x.f])].map((x, i) => `<div style="display:grid;grid-template-columns:1.5fr 1fr 1fr;gap:6px;padding:7px 0;${i ? 'border-top:1px solid var(--line)' : 'color:var(--muted);font-size:13px'}"><span>${esc(x[0])}</span><span>${esc(x[1])}</span><span>${esc(x[2])}</span></div>`).join('')}</div><div class="btns"><button class="btn g" id="ptb">عدّل جدول الأسعار</button></div>
      ${B ? `<h2>الفصال</h2><p class="muted" style="margin:0">${esc(d.day)}. التغيير هنا بيمشي على الواتساب والموقع كمان.</p><div class="fld"><label for="pm">الطريقة</label><select id="pm">${Object.entries(MODE).map(([k, t]) => `<option value="${k}" ${B.mode === k ? 'selected' : ''}>${t}</option>`).join('')}</select></div><div class="fld"><label for="pc">أقصى خصم % (السقف ${d.top})</label><input id="pc" inputmode="numeric" value="${d.cap}"></div>
      <p class="muted" style="margin:0">من ${B.fromQty} مكيفات غسيل كامل وطالع، سعر المكيف الواحد:</p><div style="display:grid;grid-template-columns:1fr 1fr;gap:8px"><div class="fld"><label for="pn">المينيمم (يوم هادي)</label><input id="pn" inputmode="numeric" value="${B.minUnit}"></div><div class="fld"><label for="px">الماكسيمم (يوم زحمة)</label><input id="px" inputmode="numeric" value="${B.maxUnit}"></div></div><div class="btns"><button class="btn" id="ps">احفظ الفصال</button></div>` : ''}
      <h2>أسلوب الكلام والفصال</h2>${d.style.length ? d.style.map((x, i) => `<div style="display:flex;gap:8px;align-items:center"><span style="flex:1">${esc(x)}</span><button class="x" data-nd="${i}" aria-label="امسح">✕</button></div>`).join('') : '<p class="muted">لسه مفيش تعليمات. مثلًا: ركّز على الضمان قبل أي خصم.</p>'}<div style="display:flex;gap:8px"><input id="pa" maxlength="300" aria-label="تعليمة جديدة" placeholder="اكتب تعليمة"><button class="btn g" id="pb" style="flex:none">ضيفها</button></div>
      <h2>طرق الدفع</h2><p style="margin:0">${d.pays.length ? d.pays.map(esc).join('، ') : '<span class="muted">مفيش طريقة شغالة في متقن.</span>'}</p><p class="muted" style="margin:4px 0 0">بتتعدّل من «طرق الدفع» في متقن. رقم الحساب بيوصل للعميل واتساب، وما بيتقالش في المكالمة.</p><h2>أرقام التواصل</h2><p style="margin:0">${d.lines.map(x => `<bdi>${esc(x)}</bdi>`).join('، ')}</p>`);
    const go = b => run(async () => { const r = await S.api('/calls/price', typeof b === 'function' ? b() : b); S.say(r.did || 'تم'); h.close(); price(r); });
    h.querySelectorAll('[data-au]').forEach(b => b.onclick = go({auto: +b.dataset.au})); $('#ptb', h).onclick = () => { h.close(); window.MWCCC.teach(); }; h.querySelectorAll('[data-nd]').forEach(b => b.onclick = go({note_del: d.style[+b.dataset.nd]}));
    $('#pb', h).onclick = go(() => { const v = $('#pa', h).value.trim(); if (!v) throw new Error('اكتب التعليمة'); return {note: v}; });
    if ($('#ps', h)) $('#ps', h).onclick = go(() => ({cap: num($('#pc', h).value), band: {mode: $('#pm', h).value, minUnit: num($('#pn', h).value), maxUnit: num($('#px', h).value)}}));
  }

  /* ---------- الحظر ---------- */
  const HOW = {no: 'المكالمة بتترفض قبل ما ترن، وما يقدرش يكلمك من الموقع.', ai: 'بيرن عليك عادي، والآلي ما يردش عليه ولا يبعتله.', busy: 'التليفون يفتح من غير رنة، ويقول له الخط مشغول، ويقفل.', off: 'التليفون يفتح من غير رنة، ويقول له الرقم غير متاح، ويقفل.'};
  async function block(phone, d) {
    const S = M(); if (!d) try { d = await S.api('/calls/block', {}); } catch (e) { return S.say(e.message, 6000); } const cur = phone ? (d.list.find(x => x.phone === phone) || {}).k : ''; let k = cur || 'no';
    const warn = d.devs.length ? d.devs.map(x => !x.live ? x.name + ' مش متصل دلوقتي. الحظر اللي عليه شغال، والجديد بيوصله أول ما يتصل.' : !x.role ? x.name + ': الحظر ناقص خطوة. افتح التطبيق عليه، «الإعدادات»، واسمح له يفرز المكالمات.' : !x.con ? x.name + ': الأرقام المحفوظة في جهات الاتصال محتاجة إذن «جهات الاتصال» للتطبيق.' : !x.line ? x.name + ': رسالة المشغول محتاجة خط الصوت (Shizuku). من غيره المكالمة بتترفض.' : '').filter(Boolean) : ['حدّث التطبيق على التليفون لنسخة 4.3 عشان الحظر يشتغل عليه.'];
    const h = S.sheet('الحظر', `${warn.map(x => `<p style="color:var(--warn);margin:4px 0">${esc(x)}</p>`).join('')}<div class="fld"><label for="bp">الرقم</label><input id="bp" dir="ltr" inputmode="tel" placeholder="05xxxxxxxx" value="${esc(phone || '')}"></div>
      <div id="bk" role="radiogroup" aria-label="نوع الحظر" style="display:grid;gap:8px">${Object.entries(d.kinds).map(([i, t]) => `<button role="radio" data-bk="${i}" style="text-align:start;border:2px solid var(--line);border-radius:14px;padding:10px 12px;background:var(--p2)"><b>${esc(t)}</b><br><small class="muted">${HOW[i]}${d.clips[i] === 0 ? ' الصوت لسه بيتجهز، ولحد ما يجهز المكالمة بتترفض.' : ''}</small></button>`).join('')}</div><div class="btns"><button class="btn" id="bs">احظره</button></div>
      ${d.list.length ? `<h2>المحظورين (${d.list.length})</h2><div class="list">${d.list.map((x, i) => `<div class="row"><span class="g"><b>${esc(x.label)}</b>${x.label !== x.phone ? `<small class="ltr" style="text-align:right">${esc(x.phone)}</small>` : ''}<small class="w">${esc(d.kinds[x.k])}</small>${x.n ? `<small>حاول ${x.n} مرة، آخرها <span class="ltr">${esc(x.last)}</span></small>` : ''}</span><button class="btn g" style="flex:none;padding:0 12px" data-bd="${i}">شيل الحظر</button></div>`).join('')}</div>` : '<p class="empty">مفيش أرقام محظورة.</p>'}`);
    const paint = () => h.querySelectorAll('[data-bk]').forEach(b => { const on = b.dataset.bk === k; b.setAttribute('aria-checked', on); b.style.borderColor = on ? 'var(--link)' : 'var(--line)'; b.style.background = on ? 'var(--p3)' : 'var(--p2)'; }); paint(); h.querySelectorAll('[data-bk]').forEach(b => b.onclick = () => { k = b.dataset.bk; paint(); });
    const go = (b, t) => run(async () => { const r = await S.api('/calls/block', typeof b === 'function' ? b() : b); S.say(t, 4000); h.close(); block('', r); });
    $('#bs', h).onclick = go(() => { const p = $('#bp', h).value.trim(); if (!p) throw new Error('اكتب الرقم'); return {set: {phone: p, k}}; }, 'اتحظر. بيوصل للتليفون في أقل من دقيقة'); h.querySelectorAll('[data-bd]').forEach(b => b.onclick = go({del: d.list[+b.dataset.bd].t}, 'الحظر اتشال'));
  }

  /** قايمة مكالمات السنترال: سحب = مسح، ومطوّل = أوامر الرقم */
  function calls(L, D) { swipe(L, {can: i => !D.list[i].hold, no: 'المكالمة محفوظة كدليل', hold: i => D.list[i].phone && !D.list[i].test ? cust(D.list[i].phone) : M().say('المكالمة دي من غير رقم'), del: D.owner ? async i => { const x = D.list[i]; await M().api('/calls/gone', {id: x.id}); undo('المكالمة اتمسحت', () => M().api('/calls/gone', {id: x.id, back: 1})); } : null}); }
  window.MWCHand = {fetch: get, draw, swipe, calls, cust, order, mem, price, block};
})();
