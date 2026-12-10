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

// ---- landing-page layouts (owner order 2026-12-10: templates like engazmakkah.com — hero with dual CTA, service cards, trust bar, numbered steps, FAQ, CTA band, districts, closing CTA)
// The article text sits in the middle under «شرح المقال». Wording is picked per blog/post from pools so no two posts share one wrapper.
const TEL = '0536554731', WA = 'https://wa.me/966536554731'
const SERV = { ac: [['🧼', 'غسيل المكيفات', 'غسيل داخلي وخارجي للسبليت والشباك والمخفي بمواد مناسبة لنوع الوحدة.'], ['🔧', 'صيانة وإصلاح الأعطال', 'فحص التبريد والمراوح والمكثف وتحديد العطل قبل أي استبدال.'], ['🛠️', 'تركيب ونقل وفك', 'تركيب وفك ونقل الوحدات مع اختبار التشغيل بعد التركيب.'], ['❄️', 'فحص الغاز والتبريد', 'قياس الضغط والتأكد من كفاءة التبريد وكشف أي تسريب.']],
  cold: [['🧊', 'صيانة غرف التبريد', 'فحص الوحدة والتحكم والعزل لضمان ثبات درجة الحرارة.'], ['🥶', 'غرف التجميد', 'متابعة المبخر وإذابة الثلج ومعالجة أسبابه.'], ['⚙️', 'الكمبروسر والتكثيف', 'فحص الكمبروسر ووحدة التكثيف وأصوات التشغيل.'], ['📋', 'صيانة وقائية', 'زيارات دورية تقلل الأعطال المفاجئة قبل موسم الزحام.']] }
const TRUST = [['⚡', 'حجز مباشر بلا تسجيل'], ['✅', 'تأكيد فوري للطلب'], ['👷', 'فنيون مختصون'], ['📍', 'تغطية مكة وجدة'], ['📞', 'تواصل هاتفي وواتساب'], ['🧾', 'تقرير واضح بما تم']]
const STEPS = [['استلام الطلب', 'ترسل الخدمة والموقع ونتواصل معك لتأكيد الموعد.'], ['المعاينة', 'يفحص الفني الوحدة ويحدد المشكلة ويشرحها لك.'], ['التنفيذ', 'يتم الإصلاح أو الغسيل أو التركيب بحسب ما اتفقنا عليه.'], ['الاختبار والتسليم', 'نجرب التشغيل معك ونسلمك ملخصًا بما تم.']]
const WHY = [['👷', 'فنيون يعرفون المناخ', 'خبرة في حرارة مكة ورطوبة جدة وأثرها على الأجهزة.'], ['💬', 'تواصل واضح', 'تعرف ما سيتم قبل البدء وتتابع طلبك خطوة بخطوة.'], ['🧰', 'عدة وقطع مناسبة', 'نستخدم أدوات ومواد مناسبة لنوع الجهاز.'], ['🕒', 'التزام بالموعد', 'نحدد وقتًا ونتواصل معك عند الوصول.']]
const FAQ = { ac: [['كم يستغرق غسيل المكيف؟', 'يختلف بحسب نوع الوحدة وحالتها، وغالبًا يحدد الفني المدة بعد المعاينة.'], ['هل أحتاج فني إذا كان المكيف يبرد ضعيفًا؟', 'نعم، لأن ضعف التبريد له أسباب متعددة (فلاتر، غاز، مكثف) ولا تُعرف إلا بالفحص.'], ['هل يمكن حجز الزيارة في اليوم نفسه؟', 'نحاول ذلك بحسب جدول الفنيين في منطقتك، وتأكد من التوفر عند التواصل.'], ['هل تخدمون مكة وجدة؟', 'نعم، نغطي أحياء مكة المكرمة وجدة، وسنؤكد لك تغطية حيك عند الطلب.'], ['ماذا أجهز قبل وصول الفني؟', 'أخلِ المساحة حول الوحدة وتأكد من توفر الكهرباء ومكان الصعود للوحدة الخارجية.'], ['هل تركبون المكيفات الجديدة؟', 'نعم، تركيب ونقل وفك مع اختبار التشغيل بعد التركيب.']],
  cold: [['متى أطلب فني لغرفة التبريد؟', 'عند ارتفاع الحرارة عن المعتاد أو تراكم ثلج أو تغيّر صوت الكمبروسر.'], ['هل تفحصون غرف التجميد؟', 'نعم، نفحص المبخر والتحكم والعزل وأسباب تراكم الثلج.'], ['هل توجد صيانة دورية؟', 'نعم، تُرتب زيارات وقائية حسب نوع النشاط وحجم الغرفة.'], ['هل تخدمون المطاعم والمحلات؟', 'نعم، ونتابع المواعيد بما يقلل تأثير التوقف على العمل.'], ['ماذا أفعل عند انقطاع الكهرباء؟', 'أبقِ الأبواب مغلقة قدر الإمكان واتصل بنا لتقييم الوحدة قبل إعادة التشغيل.'], ['هل تخدمون مكة وجدة؟', 'نعم، ونؤكد التغطية عند الطلب.']] }
const pick = (arr, seed, n) => { const a = arr.slice(), out = []; let h = hash(seed); while (out.length < n && a.length) { const i = h % a.length; out.push(a.splice(i, 1)[0]); h = hash(String(h) + out.length) } return out }
function landing(b, title, v) {
  const P = pal(v), H2 = h2(v), cold = b.angle !== 'ac', k = cold ? 'cold' : 'ac', seed = b.id + '|' + title
  const app = `${HUB}/app/?via=${b.id}${title ? '&amp;src=' + encodeURIComponent(String(title).slice(0, 70)) : ''}#/`, blog = (b.live_url || b.blogspot || '/').replace(/\/?$/, '/')
  const A = (href, bg, t) => `<a href="${href}" style="display:inline-block;background:${bg};color:#fff;text-decoration:none;border-radius:99px;padding:10px 22px;font-weight:800;font-size:14px;margin:4px">${t}</a>`
  const card = (c) => `<div style="flex:1 1 44%;min-width:140px;background:#fff;border:1px solid #bae6fd;border-radius:14px;padding:12px;box-sizing:border-box"><span style="font-size:24px">${c[0]}</span><br><b style="color:${P.h}">${e(c[1])}</b><br><span style="font-size:13px;color:#334155">${e(c[2])}</span></div>`
  let h = '<!--oxf--><div dir="rtl" style="font-family:inherit;line-height:1.9">'
  h += `<div style="background:linear-gradient(135deg,${P.g});color:#fff;border-radius:18px;padding:22px 16px;text-align:center"><span style="display:inline-block;background:#fbbf24;color:#4a2c00;font-weight:800;font-size:12px;border-radius:99px;padding:2px 12px">${e(b.name)} · مكة وجدة</span>`
    + `<h1 style="font-size:22px;font-weight:900;line-height:1.5;margin:8px 0 6px;color:#fff">${e(title)}</h1><p style="font-size:14px;margin:0 0 10px;color:#e0f2fe">${e(HERO[hash(seed) % HERO.length].replace('@', b.angle_label || b.name))}</p>`
    + A('tel:' + TEL, 'linear-gradient(135deg,#f43f5e,#db2777)', '📞 اتصل الآن') + A(app + 'new', 'linear-gradient(135deg,#0ea5e9,#2563eb)', '🛠️ احجز موعدًا') + A(WA, 'linear-gradient(135deg,#10b981,#16a34a)', '💬 واتساب') + `<p style="margin:6px 0 0;font-size:13px;color:#e0f2fe">${TEL}</p></div>`
  h += `<h2 style="${H2}">خدماتنا</h2><div style="display:flex;flex-wrap:wrap;gap:8px">${SERV[k].map(card).join('')}</div>`
  h += `<div style="display:flex;flex-wrap:wrap;gap:6px;margin:14px 0">${pick(TRUST, seed + 't', 4).map((t) => `<span style="flex:1 1 22%;min-width:120px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:12px;padding:8px 4px;text-align:center;font-weight:700;font-size:12px;color:${P.h}">${t[0]}<br>${e(t[1])}</span>`).join('')}</div>`
  h += `<h2 style="${h2(v)};border-top:3px dashed #bae6fd;padding-top:16px;margin-top:24px">شرح المقال: ${e(title)}</h2>`
  const after = `<!--oxf-after--><div dir="rtl" style="font-family:inherit;line-height:1.9">`
    + `<h2 style="${H2}">خطوات الخدمة</h2><div>${STEPS.map((s, i) => `<div style="display:flex;gap:10px;align-items:flex-start;margin:8px 0"><span style="flex:0 0 34px;height:34px;border-radius:50%;background:${P.b};color:#fff;font-weight:900;text-align:center;line-height:34px">${i + 1}</span><div><b style="color:${P.h}">${e(s[0])}</b><br><span style="font-size:14px;color:#334155">${e(s[1])}</span></div></div>`).join('')}</div>`
    + `<h2 style="${H2}">لماذا تختارنا</h2><div style="display:flex;flex-wrap:wrap;gap:8px">${pick(WHY, seed + 'w', 3).map(card).join('')}</div>`
    + `<div style="background:linear-gradient(120deg,${P.o});color:#fff;border-radius:16px;padding:16px;text-align:center;margin:16px 0"><b style="font-size:17px">جاهزون لخدمتك في مكة وجدة</b><br>${A(WA, 'linear-gradient(135deg,#10b981,#16a34a)', '💬 تواصل واتساب')}${A('tel:' + TEL, 'linear-gradient(135deg,#f43f5e,#db2777)', '📞 اتصل الآن')}</div>`
    + `<h2 style="${H2}">أسئلة سريعة</h2>${pick(FAQ[k], seed + 'f', 4).map((q) => `<details style="border:1px solid #bae6fd;border-radius:12px;padding:8px 12px;margin:6px 0"><summary style="font-weight:800;color:${P.h};cursor:pointer">${e(q[0])}</summary><p style="margin:6px 0 0;font-size:14px;color:#334155">${e(q[1])}</p></details>`).join('')}`
    + `<h2 style="${H2}">الأحياء التي نخدمها</h2><div>${D.makkah.slice(0, 12).map((d) => chipL(blog, 'حي ' + d, d, P, 1)).join('')}${D.jeddah.slice(0, 5).map((d) => chipL(blog, 'حي ' + d, d, P, 0)).join('')}</div></div>`
  return { head: h, after }
}
const chipL = (blog, txt, q, P, mk) => `<a href="${blog}search?q=${encodeURIComponent(q)}" style="display:inline-block;margin:3px;padding:5px 13px;border-radius:99px;font-size:13px;font-weight:700;text-decoration:none;${mk ? `background:${P.b};color:#fff` : 'background:#f0f9ff;border:1px solid #bae6fd;color:#075985'}">${e(txt)}</a>`
// variant 0,3 = classic shop front; 1,4 = landing page (hero, service cards, trust bar, article, steps, why-us, CTA band, FAQ, districts); 2,5 = landing page with a compact hero first and the steps before the article
const LAYOUT = (v) => [0, 1, 2, 0, 1, 2][(v | 0) % 6]

/** wrap one article: shop front first, the explanation (the article itself) last */
function wrap(b, title, html, v = 0) {
  if (String(html).includes('<!--oxf-->')) return html
  const L = LAYOUT(v)
  if (L === 0) return front(b, title, v) + `<h2 style="${h2(v)};border-top:3px dashed #bae6fd;padding-top:16px;margin-top:28px">شرح المقال: ${e(title)}</h2>` + html
  const l = landing(b, title, v)
  if (L === 1) return l.head + html + l.after
  // layout 2: classic shop front on top (tiles + destinations), article, then the landing tail
  return front(b, title, v) + `<h2 style="${h2(v)};border-top:3px dashed #bae6fd;padding-top:16px;margin-top:28px">شرح المقال: ${e(title)}</h2>` + html + l.after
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
