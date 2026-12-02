// Hourly report in plain Arabic (owner order 2026-12-03): for every hourly pass — what was published, on which blog,
// by which Gmail (the desk pool) or the legacy key, on which platform, the article size and AI, and whether Google indexed it.
//   node blogger/api/hourly-report.js [YYYY-MM-DD] > hourly.md      (no network, no tokens)
const fs = require('fs'), path = require('path')
const ROOT = path.join(__dirname, '..')
const st = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'published.json'), 'utf8'))
const NET = require('../network.json')
let POOL = null; try { POOL = require('./pool') } catch (e) { /* no pool */ }
const today = process.argv[2] || new Date(Date.now() + 3 * 3600e3).toISOString().slice(0, 10)
const host = Object.fromEntries(NET.map((b) => [b.id, b.host || '']))
const name = Object.fromEntries(NET.map((b) => [b.id, b.label || b.name || b.id]))
let idx = {}; try { const g = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'gsc-index.json'), 'utf8')); for (const r of g.results || g.items || []) if (r.url) idx[r.url] = r.verdict || r.state || r.status || '' } catch (e) { /* none yet */ }
const who = (brand) => { try { const a = POOL && POOL.forHost(host[brand]); return a ? (a.label || a.email) : 'المفتاح القديم (السيرفر)' } catch (e) { return 'المفتاح القديم (السيرفر)' } }
const hourR = (t) => String((((+String(t || '0:0').slice(0, 2)) + 3) % 24)).padStart(2, '0') + ':' + String(t || '00:00').slice(3, 5)
const runs = (st.log || []).filter((e) => e.date === today && e.task === 'api-publish')
const L = [`# تقرير النشر بالساعة — ${today} (بتوقيت الرياض)`, '', '| الساعة | اتنشر | السبب لو صفر |', '|---|---|---|']
let total = 0
for (const e of runs) {
  const pub = Array.isArray(e.published) ? e.published : [], errs = (e.errors || []).map((x) => (/429/.test(x) ? 'حد الاستخدام (429)' : /API key not valid|400/.test(x) ? 'مفتاح غير صالح' : String(x).slice(0, 40)))
  total += pub.length
  L.push(`| ${hourR(e.time)} | ${pub.length} | ${pub.length ? '' : [...new Set(errs)].join('، ') || 'مفيش مهام مناسبة'} |`)
}
L.push('', `الإجمالي: ${total} مقال`, '', '## المقالات', '', '| الساعة | الجيميل | المنصة | المدونة | العنوان | الكلمات | الذكاء | الفهرسة | الرابط |', '|---|---|---|---|---|---|---|---|---|')
for (const e of runs) for (const p of (Array.isArray(e.published) ? e.published : []))
  L.push(`| ${hourR(e.time)} | ${who(p.brand)} | بلوجر | ${name[p.brand] || p.brand} | ${String(p.title || '').slice(0, 60)} | ${p.words || ''} | ${p.ai || ''} | ${idx[p.url] || 'مجدول/لسه'} | ${p.url || ''} |`)
console.log(L.join('\n'))
