<?php
/** صفحة «مركز النشر» المستقلة: /publish/ — نفس مكتبة الحالات والمنصات والبوستات (lib-publish.js) ونفس الربط والإعدادات اللي في مركز الواتساب */
if (!defined('ABSPATH')) exit;
function mwca_publish_page() {
    $api = rtrim(rest_url(MWC_NS), '/');
    $lib = plugins_url('lib-publish.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/lib-publish.js');
    $wa = home_url('/wa-center/');
    nocache_headers(); header('Content-Type: text/html; charset=utf-8');
    ?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><title>📣 مركز النشر — أكسجين ومتقن</title>
<style>
:root{--bg:#0b141a;--panel:#111b21;--panel2:#202c33;--panel3:#2a3942;--line:#222d34;--text:#e9edef;--muted:#8696a0;--accent:#00a884;--danger:#f15c6d;--shadow:0 2px 12px rgba(0,0,0,.35)}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:15px/1.6 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif}
button{font:inherit;cursor:pointer;border:0;color:inherit;background:none}input,select,textarea{font:inherit;background:var(--panel2);color:var(--text);border:1px solid var(--line);border-radius:8px;padding:8px 10px;max-width:100%}
textarea{width:100%}a{color:#53bdeb}
.btn{background:var(--accent);color:#111b21;font-weight:600;border-radius:20px;padding:9px 20px}.btn.ghost{background:var(--panel3);color:var(--text)}
.muted{color:var(--muted)}.row{display:flex;align-items:center;gap:10px}.grow{flex:1;min-width:0}.ibtn{font-size:20px;padding:4px 8px}
.modal{position:fixed;inset:0;background:#000a;z-index:50;display:grid;place-items:center;padding:16px}
.mbox{background:var(--panel);border-radius:12px;width:min(560px,100%);max-height:92dvh;display:flex;flex-direction:column;box-shadow:var(--shadow)}
.mbox.wide{width:min(1100px,100%)}.mhead{display:flex;align-items:center;gap:10px;padding:14px 18px;border-bottom:1px solid var(--line);font-size:17px;font-weight:600}
.mbody{padding:16px 18px;overflow-y:auto;flex:1}.mfoot{padding:12px 18px;border-top:1px solid var(--line);display:flex;gap:10px}
.fld{margin-bottom:12px}.fld label{display:block;font-size:12.5px;color:var(--muted);margin-bottom:4px}
#toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#000d;color:#fff;padding:10px 18px;border-radius:8px;z-index:99;font-size:14px;pointer-events:none;opacity:0;transition:.2s}#toast.show{opacity:1}
header{display:flex;align-items:center;gap:10px;padding:12px 16px;background:var(--panel);border-bottom:1px solid var(--line);position:sticky;top:0;z-index:5}
header h1{font-size:18px;margin:0;flex:1}.home{max-width:1100px;margin:20px auto;padding:0 16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px}
.tile{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:18px;text-align:right}.tile b{display:block;font-size:17px;margin-bottom:4px}
#login{max-width:360px;margin:12vh auto;background:var(--panel);border-radius:14px;padding:22px}
#rr-pop{position:fixed;z-index:60;width:min(360px,94vw);max-height:65dvh;overflow-y:auto;background:var(--panel2,#202c33);border:1px solid var(--line,#2a3942);border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.45);padding:6px}#rr-pop .rr-h{display:flex;gap:6px;align-items:center;padding:6px 8px 8px;font-weight:700}#rr-pop .rr-h input{flex:1;min-width:0}#rr-pop button.rr-i{display:block;width:100%;text-align:right;padding:10px 12px;border:0;background:none;color:inherit;border-radius:10px;font:inherit;cursor:pointer}#rr-pop button.rr-i:hover{background:var(--panel3,#2a3942)}#rr-pop button.rr-i small{display:block;color:var(--muted,#8696a0);font-size:12px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.rr-f{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0}.rr-f .fld{flex:1 1 140px;margin:0}.rr-btns{display:flex;gap:8px;flex-wrap:wrap}.sm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px;margin-top:10px}.sm-grid figure{margin:0;position:relative;border-radius:10px;overflow:hidden;background:var(--panel3,#2a3942)}.sm-grid img{cursor:zoom-in;width:100%;height:150px;object-fit:cover;display:block}.sm-grid figcaption{display:flex;flex-wrap:wrap;gap:4px;justify-content:space-between;padding:4px}.sm-grid figcaption button[data-rmf]{flex:1 0 100%;background:#dc2626;font-weight:700}.sm-grid figcaption a,.sm-grid figcaption button{font-size:13px;background:rgba(0,0,0,.35);border:0;color:#fff;border-radius:8px;padding:3px 8px;cursor:pointer;text-decoration:none}.sm-tabs{display:flex;gap:6px;flex-wrap:wrap}.sm-tabs button{border:1px solid var(--line,#2a3942);background:none;color:inherit;border-radius:20px;padding:6px 12px;cursor:pointer;font:inherit}.sm-tabs button.on{background:var(--accent,#00a884);color:#111b21;border-color:transparent}
</style></head><body>
<header><h1>📣 مركز النشر — أكسجين ومتقن</h1><a class="btn ghost" href="<?php echo esc_url($wa); ?>">💬 مركز الواتساب</a><?php if (function_exists('mwca_calls_page')) echo '<a class="btn ghost" href="' . esc_url(home_url('/calls/')) . '">📞 المكالمات</a>'; ?><button class="btn ghost" id="out">🚪 خروج</button></header>
<main id="main"></main><div id="toast"></div>
<script>
window.MWC_API = <?php echo wp_json_encode($api); ?>;
const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
function toast(t, ms = 2400) { const e = $('#toast'); e.textContent = t; e.classList.add('show'); clearTimeout(e._t); e._t = setTimeout(() => e.classList.remove('show'), ms); }
function modal(title, body, foot = '', wide = false) {
  const m = document.createElement('div'); m.className = 'modal';
  m.innerHTML = `<div class="mbox ${wide ? 'wide' : ''}"><div class="mhead"><span class="grow">${title}</span><button class="ibtn" data-close>✕</button></div><div class="mbody">${body}</div>${foot ? `<div class="mfoot">${foot}</div>` : ''}</div>`;
  document.body.append(m); m.addEventListener('click', e => { if (e.target === m || e.target.closest('[data-close]')) m.remove(); }); return m;
}
function alertBox(t, html) { modal(t, html, '<button class="btn" data-close>تمام</button>'); }
const can = () => true;   // الصلاحيات الحقيقية بيتحقق منها السيرفر
const API = {
  tok: localStorage.getItem('mwc_token') || '',
  async req(method, path, body) {
    const opt = {method, headers: {'X-MWC-Token': this.tok}, credentials: 'same-origin'};
    if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    const r = await fetch(window.MWC_API + path, opt); let j = null; try { j = await r.json(); } catch (e) {}
    if (r.status === 401 && path !== '/login') { login(); throw new Error('سجّل دخول'); }
    if (!r.ok) throw new Error((j && j.message) || ('خطأ ' + r.status));
    return j;
  },
};
function login() {
  $('#main').innerHTML = `<div id="login"><h3 style="margin-top:0">🔐 دخول مركز النشر</h3><p class="muted">نفس اسمك ورقمك السري في مركز الواتساب.</p>
    <div class="fld"><label>الاسم</label><input id="ln" value="${esc(localStorage.getItem('mwc_name') || '')}" style="width:100%"></div>
    <div class="fld"><label>الرقم السري</label><input id="lp" type="password" inputmode="numeric" style="width:100%"></div><button class="btn" id="lgo">دخول</button></div>`;
  $('#lgo').onclick = async () => { try { localStorage.setItem('mwc_name', $('#ln').value); const j = await API.req('POST', '/login', {pin: $('#lp').value, name: $('#ln').value}); API.tok = j.token; localStorage.setItem('mwc_token', j.token); home(); } catch (e) { toast(e.message, 4000); } };
}
function home() {
  $('#main').innerHTML = `<div class="home">
    <button class="tile" data-go="lib"><b>🖼️ مكتبة الصور والفولدرات</b><span class="muted">رفع، تصنيف، فولدرات خاصة، ZIP، نشر فوري على الواتساب</span></button>
    <button class="tile" data-go="vid"><b>🎬 الفيديوهات (ريلز • ستوري • حالات)</b><span class="muted">ارفع الفيديو مرة واحدة: يتنشر ريلز وستوري وبوست على المنصات وحالة على الواتساب — واختار كل فيديو يروح لمين</span></button>
    <button class="tile" data-go="soc"><b>🌐 المنصات والحسابات</b><span class="muted">فيسبوك، انستجرام، يوتيوب، تيك توك، X، حراج — إضافة حسابات، فولدرات ومعدل لكل حساب</span></button>
    <button class="tile" data-go="hl"><b>📊 حالة المنصات</b><span class="muted">مين بينشر، مين ضعيف، مين واقف، والسبب والحل لكل حساب</span></button>
    <button class="tile" data-go="sn"><b>👻 إدارة سناب شات</b><span class="muted">مهام اليوم بضغطة، تجهيز البروفايل خطوة بخطوة، والتتبع</span></button>
    <button class="tile" data-go="cm"><b>💬 التعليقات والرد الآلي</b><span class="muted">فيسبوك، انستجرام، يوتيوب، تيك توك، ماسنجر: ردود جاهزة وآلي وذكاء اصطناعي، وبيانات الفيديوهات</span></button>
    <button class="tile" data-go="pl"><b>#️⃣ البوستات والهاشتاجات</b><span class="muted">توليد آلي من فكرة، هاشتاجات لكل منصة ولكل مجموعة</span></button>
    <button class="tile" data-go="wa"><b>📱 أرقام الواتساب</b><span class="muted">«زي الكل» أو فولدرات مخصصة لكل رقم</span></button></div>`;
  $$('[data-go]').forEach(b => b.onclick = () => openLib(b.dataset.go));
  if (location.hash === '#comments') { history.replaceState(null, '', location.pathname + location.search); window.MWCCom.open(); }   // جاي من زرار الديسك أو إشعار، حتى لو لسه بيسجل دخول
}
async function openLib(go) {
  if (go === 'cm') return window.MWCCom.open(); if (go === 'sn') return window.MWCSnap.open(); if (go === 'hl') return window.MWCSnap.health();
  await window.MWCPub.statusFolders(go === 'vid' ? 'videos' : undefined);
  const want = {soc: '#smsoc', pl: '#smpl', wa: '#smaccf'}[go]; if (!want) return;
  for (let i = 0; i < 40 && !$(want); i++) await new Promise(r => setTimeout(r, 150));
  $(want) && $(want).click();
}
$('#out').onclick = () => { localStorage.removeItem('mwc_token'); API.tok = ''; login(); };
</script>
<script src="<?php echo esc_url($lib); ?>"></script>
<script src="<?php echo esc_url(plugins_url('comments.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/comments.js')); ?>"></script>
<script>API.tok ? home() : login();</script>
<script src="<?php echo esc_url(plugins_url('snap.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/snap.js')); ?>"></script>
<script>window.MWC_WS = 'oxygen';</script><script src="<?php echo esc_url(plugins_url('ws.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ws.js')); ?>"></script>
</body></html><?php
    exit;
}
