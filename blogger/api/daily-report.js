// The end-of-day report in plain Arabic (owner order 2026-12-02: one message at 23:55 Riyadh, nothing during the day).
//   node blogger/api/daily-report.js [YYYY-MM-DD]   prints the text (no network). loop.sh sends it to the owner.
const fs = require('fs'), path = require('path')
const ROOT = path.join(__dirname, '..')
const st = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'published.json'), 'utf8'))
const NET = require('../network.json'), ACC = (() => { try { return require('../accounts.json').accounts } catch { return [{ id: 1, email: 'account 1' }] } })()
const today = process.argv[2] || new Date(Date.now() + 3 * 3600e3).toISOString().slice(0, 10)
const log = (st.log || []).filter((e) => e.date === today), pubs = log.flatMap((e) => (Array.isArray(e.published) ? e.published : []))
const brandAcc = Object.fromEntries(NET.map((b) => [b.id, b.account || 1]))
const kind = (p) => p.kind || (/غرف|ثلاج|فريزر|تجميد|التبريد/.test(p.title) ? 'fridge' : /مكيف|تكييف|سبليت/.test(p.title) ? 'ac' : 'other')
const cool = pubs.filter((p) => ['ac', 'fridge'].includes(kind(p))).length, mk = pubs.filter((p) => p.makkah || /مكة/.test(p.title)).length
const pct = (a) => (pubs.length ? Math.round((100 * a) / pubs.length) + '%' : '—')
const errs = log.flatMap((e) => e.errors || []), real = errs.filter((x) => !/^ai /.test(x)), ai = errs.filter((x) => /^ai /.test(x))
const day = st.api_day && st.api_day.date === today ? st.api_day : {}
let idx = ''; try { const g = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'gsc-index.json'), 'utf8')).summary; idx = `مفهرس ${g.indexed} من ${g.checked} مفحوص (من ${g.published} منشور) — غير مفهرس ${g.notIndexed}` + (g.notIndexed ? ' [' + Object.entries(g.byState).slice(0, 3).map(([k, v]) => k + ' ' + v).join('، ') + ']' : '') } catch (e) { /* not run yet */ }
let gsc = ''; try { const g = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'gsc.json'), 'utf8')); gsc = JSON.stringify(g.summary || g).slice(0, 220) } catch (e) { /* not run yet */ }
const L = [`📊 تقرير النشر — ${today}`, `المنشور اليوم: ${pubs.length}${day.target ? ' من ' + day.target : ''}`]
for (const a of ACC) {
  const mine = pubs.filter((p) => (brandAcc[p.brand] || 1) === a.id), blogs = NET.filter((b) => b.blog_id && (b.account || 1) === a.id).length
  L.push(`• ${a.label || 'حساب ' + a.id} (${a.email}): ${mine.length} مقال — ${blogs} مدونة شغالة${blogs === 0 ? ' ⚠️ لسه مفيش مدونات للحساب' : ''}`)
}
try {   // Gmails of the desk pool: working / not working, and new ones
  const sm = require('./pool').summary(today)
  if (sm.accounts.length) {
    L.push(`📧 الجيميلات: ${sm.accounts.filter((a) => a.today).length} شغّال من ${sm.accounts.length}`)
    for (const a of sm.accounts) L.push(`  ${a.today ? '✅' : '⚠️'} ${a.label || a.email} — ${a.sites} موقع، ${a.today} مقال اليوم (${a.status})`)
    for (const id of sm.newAccounts) { const a = sm.accounts.find((x) => x.id === id); if (a) L.push(`🆕 جيميل جديد اتضاف: ${a.label || a.email} — اتربط بالسيرفر${a.sites ? ' وبدأ النشر على ' + a.sites + ' موقع' : ' وبانتظار توزيع المواقع'}`) }
  }
} catch (e) { /* no pool yet */ }
const perBlog = pubs.reduce((m, p) => ((m[p.brand] = (m[p.brand] || 0) + 1), m), {})
L.push('بحسب المدونة: ' + (Object.entries(perBlog).map(([k, v]) => `${k} ${v}`).join('، ') || '—'))
L.push(`النسب: تكييف/تبريد ${pct(cool)} (المطلوب 70%+) · مكة ${pct(mk)} (المطلوب 70%+)`)
L.push(`الفهرسة: ${idx || 'لسه ما اتفحصتش'}`)
if (gsc) L.push(`خرائط المواقع: ${gsc}`)
L.push(real.length ? '⚠️ أخطاء: ' + [...new Set(real)].slice(0, 4).map((x) => x.slice(0, 90)).join(' | ') : '✅ مفيش أخطاء نشر')
if (ai.length) L.push(`ℹ️ الذكاء الاصطناعي المجاني اتحدد (${ai.length} مرة) — المقالات اتنشرت بدون الأقسام الإضافية`)
console.log(L.join('\n'))
