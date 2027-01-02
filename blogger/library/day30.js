// Ali 2027-01-01: Blogger = 30 articles a day for the whole network. 50 candidates are written and checked (2027-01-02; was 40), the 30 cleanest go out,
// the other 20 are checked again next day against everything published since, and dropped if they lose again.
// Nothing already published is edited (no recycling here).
const fs = require('fs'), path = require('path')
const cfg = require('./config.json'), R = require('./run'), F = require('./filter'), { planAt } = require('./plan'), { seriesPlan, MIX, total, unsafe } = require('./series')
const DATA = process.env.DATA || '/data', FILE = () => path.join(DATA, 'library-day.json')
const read = (f, d) => { try { return JSON.parse(fs.readFileSync(f, 'utf8')) } catch { return d } }
const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
const LOOK = [['#0f766e', '#f0fdfa'], ['#1d4ed8', '#eff6ff'], ['#9a3412', '#fff7ed'], ['#334155', '#f8fafc']]

// field articles do not wear the A/C shop front: a plain page of their own
function fieldHtml(p, html) {
  const [c, bg] = LOOK[p.variant % LOOK.length], wa = encodeURIComponent(`السلام عليكم، ${p.cta} في مكة`)
  const call = `<p style="background:${bg};border-right:5px solid ${c};border-radius:10px;padding:14px;font-weight:700"><a style="color:${c}" href="tel:0549423050">اتصال: 0549423050</a> · <a style="color:${c}" href="tel:0536554731">0536554731</a> · <a style="color:${c}" href="whatsapp://send?phone=966549423050&amp;text=${wa}">${p.cta} على الواتساب</a></p>`
  const body = html.replace(/<h2>/g, `<h2 style="color:${c};font-size:20px;margin:26px 0 8px">`)
  const parts = p.variant % 2 ? [body, call] : [call, body, call]
  return `<div dir="rtl" style="font-size:16px;line-height:1.95">${parts.join('')}<p><a href="https://oxygen11.com/">الموقع الرئيسي</a></p></div>`
}
const planOf = (c, NET) => { const b = NET.find((x) => x.id === c.blog); return c.series ? seriesPlan(c.series, c.k, b) : planAt(c.blog, c.n) }

async function tick(deps = {}) {
  const now = deps.now || Date.now(), ry = new Date(now + 3 * 3600e3), date = ry.toISOString().slice(0, 10), h = ry.getUTCHours(), hk = ry.toISOString().slice(0, 13)
  const NET = require('../network.json'), D = Object.assign({ date: '', hour: '', seq: 0, series: {}, tried: 0, written: 0, dropped: 0, pool: [], log: [] }, read(FILE(), {}))
  if (D.hour === hk) return D
  if (D.v !== 2) Object.assign(D, { v: 2, pool: [], written: 0, tried: 0, dropped: 0 })   // drafts written for the old question titles are not used
  D.hour = hk; fs.mkdirSync(DATA, { recursive: true })
  const { networkSim, usedTitles } = require('./build'), sim = deps.sim || networkSim, write = deps.write || require('../api/ai').rewrite, insert = deps.insert || R.insertAsOwner
  const save = () => fs.writeFileSync(FILE(), JSON.stringify(D)), note = (t) => { D.log.push(`${hk.slice(5).replace('T', ' ')}h ${t}`); D.log = D.log.slice(-80); console.log('day30: ' + t) }
  const own = await (deps.owners || R.ownersMap)(), St = {}
  const blogs = own.accounts.flatMap((a) => a.blogs.map((id) => ({ id, acc: a.key }))); for (const b of blogs) St[b.id] = R.load(b.id)
  const paused = new Set(blogs.filter((b) => (St[b.id].blockedUntil || 0) > now).map((b) => b.acc)), live = blogs.filter((b) => !paused.has(b.acc))
  const today = (id) => R.countOn(St[id], date), out = () => blogs.reduce((n, b) => n + today(b.id), 0)
  const recheck = async (c, seen) => { const p = planOf(c, NET), others = [...R.recentHtml(c.blog, St[c.blog]), ...D.pool.filter((x) => x !== c).map((x) => x.html)]
    const r = F.check({ title: p.title, html: c.html }, { others, seen, network: await sim(c.html) }); c.sim = r.network === null ? null : Math.max(r.local, r.network); const u = c.series ? unsafe(c.series, c.html) : ''; if (u) { r.ok = false; r.reasons.push(u) } return r }

  if (D.date !== date) {   // new day: the leftovers are filtered again, harder; yesterday's twice-losers go
    const seen = usedTitles(), keep = []; let gone = 0
    for (const c of D.pool.sort((a, b) => (a.sim ?? 1) - (b.sim ?? 1))) { if (c.old || !St[c.blog] || keep.length >= cfg.day.write - cfg.day.publish) { gone++; continue } const r = await recheck(c, seen); if (r.ok && c.sim <= cfg.maxSimilarity.blogger * .8) { c.old = 1; keep.push(c) } else gone++ }
    if (D.date) note(`يوم جديد: ${keep.length} من الاحتياطي عدّوا الفلتر التاني، و${gone} اترموا`)
    Object.assign(D, { date, tried: 0, written: keep.length, dropped: gone, pool: keep })
  }
  // 1) write candidates until cfg.day.write clean ones exist (what went out today counts)
  const seen = usedTitles(); let wrote = 0
  while (live.length && D.written < cfg.day.write && D.tried < cfg.day.maxTries && wrote < cfg.day.perHour) {
    const kind = MIX[D.seq % MIX.length], load = (id) => D.pool.filter((c) => c.blog === id).length + today(id)
    let cand = null
    const cs = live.slice().sort((a, b) => load(a.id) - load(b.id) || a.id.localeCompare(b.id)).filter((b) => load(b.id) < 4)
    if (!cs.length) break
    if (kind === 'ac') { const b = cs.find((x) => NET.find((y) => y.id === x.id).angle === 'ac'); if (!b) { D.seq++; continue } const s = St[b.id]; while (seen.has(F.titleKey(planAt(b.id, s.next).title))) s.next++; cand = { blog: b.id, n: s.next++ }; fs.writeFileSync(R.stateFile(b.id), JSON.stringify(s)) }
    else { const b = cs[0]; let k = D.series[kind] || 0; while (k < total(kind) && seen.has(F.titleKey(seriesPlan(kind, k, NET.find((y) => y.id === b.id)).title))) k++; D.series[kind] = k + 1; if (k >= total(kind)) { D.seq++; wrote++; note(`مواضيع ${kind} خلصت، محتاجة مواضيع جديدة`); continue } cand = { blog: b.id, series: kind, k } }
    D.seq++; D.tried++; wrote++
    const p = planOf(cand, NET), errors = [], a = await write({ title: p.title, kind: p.kind, spec: p.spec, where: p.where || p.city, brand: p.brand, outline: p.outline, styleHint: p.styleHint, angle: p.hook && `صفحة لعميل يريد طلب الخدمة الآن، وقسم واحد فقط يجيب عن: ${p.hook}`, errors })
    if (!a) { note(`${p.title.slice(0, 40)}: ما اتكتبش (${errors.slice(-1)[0] || 'رد مرفوض'})`); if (cand.series) D.series[kind]--; save(); if (errors.length) break; continue }
    Object.assign(cand, { html: a.html, ai: a.provider, title: p.title })
    const r = await recheck(cand, seen); cand.words = r.words
    if (r.ok || (r.network === null && r.reasons.length === 1)) { D.pool.push(cand); D.written++; seen.add(F.titleKey(p.title)) } else { D.dropped++; note(`اترفض: ${p.title.slice(0, 40)} (${r.reasons.join(' · ')})`) }
    save()
  }
  // 2) publish the cleanest ones through the day, once the choice is real (40 ready, or midday)
  if (h >= cfg.day.from && (D.written >= cfg.day.write || h >= 12)) {
    const due = Math.min(cfg.day.publish, Math.ceil(cfg.day.publish * (h - cfg.day.from + 1) / (24 - cfg.day.from))); let tries = 0
    while (out() < due && tries++ < 8) {
      for (const c of D.pool) if (c.sim === null || c.sim === undefined) await recheck(c, usedTitles())
      const c = D.pool.filter((x) => typeof x.sim === 'number' && x.sim <= cfg.maxSimilarity.blogger && live.some((b) => b.id === x.blog) && today(x.blog) < cfg.day.perBlog).sort((a, b) => a.sim - b.sim)[0]
      if (!c) break
      const r = await recheck(c, usedTitles()); if (!r.ok) { D.pool = D.pool.filter((x) => x !== c); D.dropped++; continue }
      const b = NET.find((x) => x.id === c.blog), p = planOf(c, NET), s = St[c.blog]
      const html = c.series && c.series !== 'cold' ? fieldHtml(p, c.html) : require('../storefront').wrap(c.series ? { ...b, angle: 'fridge', angle_label: 'غرف التبريد والتجميد' } : b, p.title, c.html + R.contact(c.series ? { ...b, angle: 'fridge' } : b), p.variant)
      try {
        const x = await insert(b.blog_id, p.title, html, p.labels), file = c.series ? `${c.series}-${c.k}` : c.n
        R.writeHtml(c.blog, file, c.html); s.done.push({ n: file, title: p.title, url: x.url, id: x.id, words: c.words, ai: c.ai, style: p.style, date, sim: c.sim })
        fs.writeFileSync(R.stateFile(c.blog), JSON.stringify(s)); R.report(c.blog, s)
        const L = deps.ledger || R.LEDGER, st = read(L, null)
        if (st) { (st.log = st.log || []).push({ date, published: [{ brand: b.id, title: p.title, url: x.url, kind: p.kind, words: c.words, ai: c.ai }] }); (st.titles_all = st.titles_all || []).push(F.titleKey(p.title)); fs.writeFileSync(L, JSON.stringify(st, null, 1)) }
        if (!deps.insert) await fetch(R.FP(), { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op: 'add', site: b.id, url: String(x.url).replace(/^http:/, 'https:'), key: 'b:' + x.id, text: c.html }), signal: AbortSignal.timeout(20000) }).catch(() => {})
        D.pool = D.pool.filter((y) => y !== c); note(`اتنشر (تشابه ${Math.round(c.sim * 100)}%): ${x.url}`)
      } catch (e) {
        note(`النشر فشل: ${String(e.message).slice(0, 140)}`)
        if (/\b403\b/.test(e.message)) { s.blockedUntil = now + cfg.blockDays * 86400e3; fs.writeFileSync(R.stateFile(c.blog), JSON.stringify(s)); const acc = blogs.find((y) => y.id === c.blog).acc; for (let i = live.length - 1; i >= 0; i--) if (live[i].acc === acc) live.splice(i, 1) }
        else break
      }
      save(); await sleep(deps.gap == null ? 40000 + Math.floor(Math.random() * 80000) : deps.gap)
    }
  }
  save(); if (!deps.insert) { try { require('../api/gsc-once')(DATA) } catch (e) { console.log('gsc-once: ' + e.message) } }
  fs.mkdirSync(path.join(DATA, 'reports'), { recursive: true })
  fs.writeFileSync(path.join(DATA, 'reports', 'library.md'), [`# مكتبة المقالات — ${date}`, '', `الجيميلات: ${own.linked} مفتاح · ${own.alive} صالح · ${own.accounts.length} حساب · ${blogs.length} مدونة`,
    `الهدف اليومي: ${cfg.day.publish} مقالة من أنضف ${cfg.day.write} (التشابه ≤ ${Math.round(cfg.maxSimilarity.blogger * 100)}%) · حسابات موقوفة: ${[...paused].join('، ') || 'لا يوجد'}`,
    `اتكتب ونجح: ${D.written} · اترفض: ${D.dropped} · اتنشر: ${out()} · احتياطي: ${D.pool.length}`, '', ...blogs.map((b) => `- ${b.id} (حساب ${b.acc}): ${today(b.id)}/${cfg.day.perBlog} اليوم`), '', '## آخر الأحداث', ...D.log.slice(-25).map((x) => '- ' + x)].join('\n') + '\n')
  return D
}
module.exports = { tick, fieldHtml }
