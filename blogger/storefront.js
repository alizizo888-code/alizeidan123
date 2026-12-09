// Blogger article layout (owner order 2026-11-03): every article opens with the same shop front as the app's home page
// (hero + direct contact, offers banners, specialties, destinations) and the article explanation comes LAST under «شرح المقال».
// Inline styles only (Blogger's editor keeps them; <style>/<script> are stripped). Idempotent: a wrapped article carries <!--oxf-->.
//   module:  const { wrap } = require('./storefront'); wrap(blogEntry, title, html) -> html
//   CLI:     node blogger/storefront.js blogger/content/queue.json   (wraps every article of {brand:[[title,labels,html],...]} in place)
const fs = require('fs'), path = require('path')
const HUB = 'https://oxygen11.com'
const net = JSON.parse(fs.readFileSync(path.join(__dirname, 'network.json'), 'utf8'))
const D = JSON.parse(fs.readFileSync(path.join(__dirname, 'content', 'districts.json'), 'utf8'))
const e = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const TILES = [['ac', '❄️', 'تكييف: غسيل وصيانة وتركيب', 1], ['fridge', '🧊', 'غرف التبريد والتجميد والثلاجات', 1], ['electric', '⚡', 'كهرباء'], ['plumbing', '🚿', 'سباكة'], ['appliances', '🧺', 'أجهزة منزلية'], ['cleaning', '🧽', 'تنظيف وتعقيم'],
  ['pest', '🐜', 'مكافحة الحشرات'], ['tanks', '🚰', 'خزانات المياه'], ['locks', '🔐', 'أقفال ذكية'], ['cameras', '📹', 'كاميرات مراقبة'], ['paint', '🎨', 'دهان وديكور'], ['tiling', '🧱', 'تبليط وترميم'],
  ['moving', '📦', 'نقل الأثاث'], ['solar', '☀️', 'طاقة شمسية'], ['satellite', '📡', 'دش وساتلايت'], ['corporate', '🏢', 'خدمات الشركات']]
const btn = (href, bg, big, small) => `<a href="${href}" style="flex:1 1 30%;min-width:96px;background:${bg};color:#fff;text-decoration:none;border-radius:14px;padding:11px 6px;text-align:center;font-weight:800;font-size:13px;line-height:1.5"><span style="display:block;font-size:22px">${big[0]}</span>${e(big[1])}<span style="display:block;font-weight:600;font-size:10px;opacity:.9">${e(small)}</span></a>`
// The shop front opens every post: its words change per blog and per post so 44 blogs never carry one identical paragraph.
const HERO = ['فنيون ومهندسون مختصون في @، حجز مباشر بلا تسجيل وتأكيد فوري.', 'نصلك في مكة وجدة لخدمة @ — اطلب فنيًا لموقعك واتابع طلبك خطوة بخطوة.', 'خبرتنا في @ تبدأ بالمعاينة وتنتهي بتقرير واضح لما تم إصلاحه.', 'احجز زيارة @ في دقيقة: اختر الخدمة، أرسل موقعك، ونتواصل معك فورًا.', 'فريق متخصص في @ يعمل بمواعيد دقيقة وضمان مكتوب على العمل.', 'من البيوت إلى المحلات والمنشآت: @ بأيدي فنيين يعرفون مناخ المنطقة.']
const hash = (s) => { let h = 2166136261; for (const c of String(s)) { h ^= c.codePointAt(0); h = Math.imul(h, 16777619) >>> 0 } return h }
const H2 = 'font-size:20px;font-weight:800;color:#075985;margin:22px 0 10px;padding-right:10px;border-right:5px solid #0ea5e9'
// layout variants for the article library (owner order 2026-12-09: different designs): variant 0 keeps the classic look
const PALETTES = [
  { g: '#0b3b73,#0c4a6e 60%,#0ea5e9', h: '#075985', b: '#0ea5e9', o: '#0b3b73,#071a33' },
  { g: '#064e3b,#047857 60%,#10b981', h: '#065f46', b: '#10b981', o: '#064e3b,#022c22' },
  { g: '#4c1d95,#6d28d9 60%,#a78bfa', h: '#5b21b6', b: '#8b5cf6', o: '#4c1d95,#2e1065' },
  { g: '#7c2d12,#c2410c 60%,#fb923c', h: '#9a3412', b: '#f97316', o: '#7c2d12,#431407' },
  { g: '#134e4a,#0f766e 60%,#2dd4bf', h: '#115e59', b: '#14b8a6', o: '#134e4a,#042f2e' },
  { g: '#1e293b,#334155 60%,#38bdf8', h: '#1e3a5f', b: '#38bdf8', o: '#1e293b,#0f172a' },
]
const pal = (v) => PALETTES[(v | 0) % PALETTES.length]
const h2 = (v) => { const p = pal(v); return `font-size:20px;font-weight:800;color:${p.h};margin:22px 0 10px;padding-right:10px;border-right:5px solid ${p.b}` }

function front(b, title, v = 0) {
  const P = pal(v), H2 = h2(v)
  // ?src=<title> tells the order which article the customer was reading (Blogger only sends the blog's origin as referrer)
  const app = `${HUB}/app/?via=${b.id}${title && title !== '@@T@@' ? '&amp;src=' + encodeURIComponent(String(title).slice(0, 70)) : title === '@@T@@' ? '@@SRC@@' : ''}#/`, blog = (b.live_url || b.blogspot || '/').replace(/\/?$/, '/')
  let h = '<!--oxf--><div dir="rtl" style="font-family:inherit;line-height:1.9">'
  h += `<div style="background:linear-gradient(135deg,${P.g});color:#fff;border-radius:18px;padding:20px 16px;text-align:center">`
    + `<span style="display:inline-block;background:#fbbf24;color:#4a2c00;font-weight:800;font-size:12px;border-radius:99px;padding:2px 12px">${e(b.name)} · مكة وجدة</span>`
    + `<p style="font-size:22px;font-weight:900;line-height:1.5;margin:8px 0 6px;color:#fff">${e(title)}</p>`
    + `<p style="font-size:14px;margin:0 0 12px;color:#e0f2fe">${e(HERO[(hash(b.id + '|' + title)) % HERO.length].replace('@', b.angle_label || b.name))}</p>`
    + `<div style="display:flex;gap:8px;flex-wrap:wrap">${btn(app + 'contact', 'linear-gradient(135deg,#f43f5e,#db2777)', ['📞', 'اتصال مباشر'], 'تحدث مع خدمة العملاء')}${btn(app + 'new', 'linear-gradient(135deg,#0ea5e9,#2563eb)', ['🛠️', 'اطلب فني الآن'], 'خدمة سريعة 24 ساعة')}${btn(app + 'ai', 'linear-gradient(135deg,#10b981,#16a34a)', ['💬', 'اسأل المساعد'], 'رد سريع وفوري')}</div></div>`
  // offers banners
  const offers = [['حجز سريع', 'اطلب فني صيانة الآن بدون تسجيل', app + 'new'], ['ضمان', 'غسيل وصيانة المكيفات وغرف التبريد بضمان', app + 'services'], ['عروض', 'تصفح عروض الأسبوع واحجز بخصم', app + 'offers']]
  h += `<div style="display:flex;gap:8px;overflow-x:auto;margin:12px 0">` + offers.map((o) => `<a href="${o[2]}" style="flex:0 0 78%;background:linear-gradient(120deg,${P.o});color:#fff;text-decoration:none;border-radius:16px;padding:14px"><span style="background:#fbbf24;color:#4a2c00;font-size:11px;font-weight:800;border-radius:99px;padding:1px 10px">${o[0]}</span><br><b style="font-size:16px">${e(o[1])}</b><br><span style="background:${P.b};border-radius:99px;padding:3px 14px;font-size:13px;font-weight:800;display:inline-block;margin-top:6px">اطلب الآن</span></a>`).join('') + '</div>'
  // specialties — cooling first
  h += `<h2 style="${H2}">تخصصاتنا</h2><div style="display:flex;flex-wrap:wrap;gap:8px">` + TILES.map((t) => `<a href="${app}new?specialty=${t[0]}" style="flex:1 1 22%;min-width:92px;background:${t[3] ? 'linear-gradient(180deg,#e0f2fe,#fff)' : '#fff'};border:1px solid ${t[3] ? '#38bdf8' : '#bae6fd'};border-radius:12px;padding:8px 4px;text-align:center;text-decoration:none;color:#0f172a;font-weight:800;font-size:12px;line-height:1.4"><span style="display:block;font-size:22px">${t[1]}</span>${e(t[2])}</a>`).join('') + '</div>'
  // destinations — Makkah first (70% of the chips)
  const chip = (txt, q, mk) => `<a href="${blog}search?q=${encodeURIComponent(q)}" style="display:inline-block;margin:3px;padding:5px 13px;border-radius:99px;font-size:13px;font-weight:700;text-decoration:none;${mk ? `background:${P.b};color:#fff` : 'background:#f0f9ff;border:1px solid #bae6fd;color:#075985'}">${e(txt)}</a>`
  h += `<h2 style="${H2}">وجهاتنا: نصلك أينما كنت</h2><div>` + chip('مكة المكرمة', 'مكة', 1) + D.makkah.slice(0, 14).map((d) => chip('حي ' + d, d, 1)).join('') + chip('جدة', 'جدة', 0) + D.jeddah.slice(0, 6).map((d) => chip('حي ' + d, d, 0)).join('') + '</div>'
  return h + '</div>'
}

/** wrap one article: shop front first, the explanation (the article itself) last */
function wrap(b, title, html, v = 0) {
  if (String(html).includes('<!--oxf-->')) return html
  return front(b, title, v) + `<h2 style="${h2(v)};border-top:3px dashed #bae6fd;padding-top:16px;margin-top:28px">شرح المقال: ${e(title)}</h2>` + html
}
// Owner order 2026-11-03: no article under MIN_WORDS, counted on the explanation only (the shop front does not count).
const MIN_WORDS = 1200
const bodyWords = (html) => { const h = String(html), i = h.lastIndexOf('شرح المقال'); return (i >= 0 ? h.slice(i) : h).replace(/<[^>]+>/g, ' ').split(/\s+/).filter(Boolean).length }
module.exports = { wrap, front, bodyWords, MIN_WORDS }

if (require.main === module) {
  const f = process.argv[2]; if (!f) { console.error('usage: node blogger/storefront.js <queue.json>'); process.exit(1) }
  const q = JSON.parse(fs.readFileSync(f, 'utf8')); let n = 0
  for (const brand of Object.keys(q)) { // the gate: short articles leave the queue and are never published
    const arr = Array.isArray(q[brand][0]) ? q[brand] : [q[brand]]
    const keep = arr.filter((it) => { const w = bodyWords(it[it.length - 1]); if (w < MIN_WORDS) console.error(`REJECTED ${brand}: ${w} words < ${MIN_WORDS}: ${it[0]}`); return w >= MIN_WORDS })
    if (keep.length) q[brand] = keep; else delete q[brand]
  }
  for (const [brand, list] of Object.entries(q)) {
    const b = net.find((x) => x.id === brand); if (!b) continue
    const arr = Array.isArray(list[0]) ? list : [list]
    for (const it of arr) { const w = wrap(b, it[0], it[it.length - 1]); if (w !== it[it.length - 1]) { it[it.length - 1] = w; n++ } }
  }
  fs.writeFileSync(f, JSON.stringify(q)); console.log('wrapped', n, 'articles in', f)
}
