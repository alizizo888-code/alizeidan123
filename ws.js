/* محوّل الحسابات (علي 2026-12-24): أكسجين / ESOO / حساب جديد — في مركز الواتساب وصفحة النشر. الاختيار بيتحفظ على الجهاز وبيروح مع كل طلب. */
(function () {
  'use strict';
  if (typeof API === 'undefined' || !API.req || document.getElementById('wsbar')) return;
  const wa = !!document.getElementById('side'), cur = window.MWC_WS || 'oxygen';
  const E = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const st = document.createElement('style');
  st.textContent = '#wsbar{display:flex;gap:6px;align-items:center;padding:8px 12px;overflow-x:auto;flex:none;background:var(--panel,#111b21);border-bottom:1px solid var(--line,#222d34)}#wsbar button{flex:none;min-height:38px;padding:5px 13px;border-radius:10px;border:1px solid var(--line,#2a3942);background:none;color:inherit;font:inherit;font-size:14px;cursor:pointer;display:flex;gap:7px;align-items:center}#wsbar button i{width:10px;height:10px;border-radius:50%}#wsbar button.on{background:var(--panel3,#2a3942);font-weight:700}#wsbar small{opacity:.7}'
    + (cur !== 'oxygen' ? '#btnSM,a[href*="staff/assistant"]{display:none!important}' : '');
  document.head.append(st);
  const go = id => { try { localStorage.setItem('mwc_ws', id); } catch (e) {} if (!wa && id !== 'oxygen') location.href = '/esoo/?ws=' + encodeURIComponent(id); else { history.replaceState(null, '', location.pathname); location.reload(); } };
  const say = (t, ms) => typeof toast === 'function' ? toast(t, ms) : alert(t);
  async function add() {
    const n = prompt('اسم الحساب الجديد (مثلاً: اسم المحل أو العميل):'); if (!n || !n.trim()) return;
    try { const r = await API.req('POST', '/ws', {name: n.trim()}); try { localStorage.setItem('mwc_ws', r.id); } catch (e) {} location.href = '/esoo/?ws=' + r.id; } catch (e) { say(e.message, 6000); }
  }
  async function draw() {
    let r; try { r = await API.req('GET', '/ws'); } catch (e) { return; }
    if (!r.list.some(x => x.id === cur)) { if (cur !== 'oxygen' && r.list.length) go(r.list[0].id); return; }
    if (r.list.length < 2 && !r.owner) return;
    const b = document.createElement('div'); b.id = 'wsbar'; b.setAttribute('role', 'group'); b.setAttribute('aria-label', 'الحساب اللي شغال عليه');
    b.innerHTML = r.list.map(x => `<button data-ws="${E(x.id)}" class="${x.id === cur ? 'on' : ''}" aria-pressed="${x.id === cur}"><i style="background:${E(x.color)}"></i>${E(x.name)}<small>${x.wa || ''}</small></button>`).join('') + (r.owner ? '<button data-add="1">+ حساب جديد</button>' : '') + (cur !== 'oxygen' ? '<button data-adm="pub">📤 نشر المنصات</button><button data-adm="wa">🟢 حالات الواتساب</button><button data-adm="bot">🤖 الرد الآلي</button><button data-adm="num">🔗 ربط الأرقام</button>' : '');
    const at = wa ? document.querySelector('#side .search') : document.querySelector('header'); if (!at) return; wa ? at.before(b) : at.after(b);
    b.onclick = e => { const t = e.target.closest('button'); if (!t) return; if (t.dataset.add) return add(); if (t.dataset.adm) { location.href = '/esoo/?ws=' + encodeURIComponent(cur) + '#' + t.dataset.adm; return; } if (t.dataset.ws !== cur) go(t.dataset.ws); };
  }
  // إشعار فتح محادثة تبع حساب تاني: نحوّل للحساب الصح الأول
  const cid = wa && new URLSearchParams(location.search).get('chat');
  if (cid) API.req('GET', '/ws/chat?id=' + encodeURIComponent(cid)).then(r => { if (r.ws && r.ws !== cur) { try { localStorage.setItem('mwc_ws', r.ws); } catch (e) {} location.reload(); } }).catch(() => {});
  // علي 2026-12-26: من صفحة الطلبات في الديسك — ?phone=9665…&line=mwc:3 (أو رقم الخط) → نفتح محادثة العميل على الخط اللي جه منه
  const qp = wa && new URLSearchParams(location.search), wantPhone = qp && (qp.get('phone') || '').replace(/\D/g, '');
  if (wantPhone && !cid) {
    const last9 = x => String(x || '').replace(/\D/g, '').slice(-9), line = qp.get('line') || '';
    let n = 0; const t = setInterval(async () => {
      if (++n > 60) { clearInterval(t); return; }
      if (typeof S === 'undefined' || !S.accounts || !S.accounts.length || typeof openChat !== 'function') return;
      clearInterval(t);
      const m = line.match(/^mwc:(\d+)$/);
      const acc = m ? S.accounts.find(a => +a.id === +m[1]) : (last9(line).length === 9 ? S.accounts.find(a => last9(a.phone) === last9(line)) : null);
      const all = [...S.chats.values()].filter(c => last9(c.wa_id || c.phone) === last9(wantPhone));
      const pick = (acc && all.find(c => +c.account_id === +acc.id)) || all.sort((a, b) => (b.last_ts || b.last_in_ts || 0) - (a.last_ts || a.last_in_ts || 0))[0];
      try { history.replaceState(null, '', location.pathname); } catch (e) {}
      if (typeof setView === 'function') setView('chats');
      if (pick) return openChat(pick.id);
      const actives = S.accounts.filter(a => a.active), useAcc = acc || (actives.length === 1 ? actives[0] : null);
      if (!useAcc) return say('العميل ده مالوش محادثة لسه — اختار الرقم اللي تكلّمه منه', 6000);
      try { const c = await API.start(useAcc.id, wantPhone, ''); S.chats.set(c.id, Object.assign(S.chats.get(c.id) || {}, c)); openChat(c.id); } catch (e) { say(e.message, 6000); }
    }, 500);
  }
  let tries = 0; const wait = setInterval(() => { if (API.tok || (typeof S !== 'undefined' && S.accounts && S.accounts.length) || ++tries > 60) { clearInterval(wait); draw(); } }, 500);
})();
