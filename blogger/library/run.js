// One calm step per hour on the test blog: write one approved plan (one AI request), check it, publish it.
const fs = require('fs'), path = require('path')
const cfg = require('./config.json'), { plans } = require('./plan'), F = require('./filter')
const ROOT = path.join(__dirname, '..'), LEDGER = path.join(ROOT, 'state', 'published.json')
const DATA = process.env.DATA || '/data'
const read = (f, d) => { try { return JSON.parse(fs.readFileSync(f, 'utf8')) } catch { return d } }

function contact(b) {
  const ac = b.angle === 'ac'
  const cold = `https://mutqan.oxygen11.com/${ac ? 'ac' : 'cold'}/?via=${b.id}&amp;utm_source=article&amp;utm_medium=blogger&amp;utm_content=${b.id}`
  return `<h2>تواصل معنا</h2><p><a href="tel:0536554731">اتصال: 0536554731</a> · <a href="tel:0549423050">0549423050</a></p>`
    + `<p><a href="whatsapp://send?phone=966536554731">واتساب مباشر</a></p><p><a href="${cold}">${ac ? 'اطلب فني تكييف' : 'اطلب فني غرف تبريد وتجميد'}</a> · <a href="https://oxygen11.com/">الموقع الرئيسي</a></p>`
}

// every linked Gmail key (desk pool + environment), once
function keys() {
  const pool = read(path.join(DATA, 'pool.json'), { accounts: [] })
  const env = [...String(process.env.BLOGGER_REFRESH_TOKEN || '').split(','), process.env.BLOGGER_REFRESH_TOKEN_2 || ''].map((t) => t.trim()).filter(Boolean)
  const list = [
    ...(pool.accounts || []).map((a) => ({ rt: a.refresh_token, id: a.client_id || pool.client_id || process.env.BLOGGER_CLIENT_ID, secret: a.client_secret || pool.client_secret || process.env.BLOGGER_CLIENT_SECRET })),
    ...env.map((rt) => ({ rt, id: process.env.BLOGGER_CLIENT_ID, secret: process.env.BLOGGER_CLIENT_SECRET })),
  ].filter((a, i, all) => a.rt && all.findIndex((x) => x.rt === a.rt) === i)
  return list
}
async function blogsOf(a) {
  try {
    const t = await (await fetch('https://oauth2.googleapis.com/token', { method: 'POST', body: new URLSearchParams({ client_id: a.id, client_secret: a.secret, refresh_token: a.rt, grant_type: 'refresh_token' }), signal: AbortSignal.timeout(20000) })).json()
    if (!t.access_token) return null
    const j = await (await fetch('https://www.googleapis.com/blogger/v3/users/self/blogs', { headers: { authorization: 'Bearer ' + t.access_token }, signal: AbortSignal.timeout(20000) })).json()
    return { token: t.access_token, ids: (j.items || []).map((x) => x.id).sort() }
  } catch { return null }
}

// publish with a Gmail that really has this blog (not the one the desk merely assigned it to)
async function insertAsOwner(blogId, title, content, labels) {
  let last = new Error('no linked Gmail has this blog')
  for (const a of keys()) {
    const g = await blogsOf(a)
    if (!g || !g.ids.includes(blogId)) continue
    const r = await fetch(`https://www.googleapis.com/blogger/v3/blogs/${blogId}/posts?isDraft=false`, { method: 'POST', headers: { authorization: 'Bearer ' + g.token, 'content-type': 'application/json' }, body: JSON.stringify({ kind: 'blogger#post', title, content, labels }), signal: AbortSignal.timeout(30000) })
    const j = await r.json().catch(() => ({}))
    if (r.ok) return j
    last = new Error(`${r.status} ${(j.error && j.error.message) || ''}`)
    if (r.status === 429) break   // Blogger asks to wait: next hour
  }
  throw last
}

// real count: Gmails whose key works AND that have at least one blog
async function countGmails() {
  const list = keys()
  let alive = 0; const owners = new Set()
  for (const a of list) {
    const g = await blogsOf(a)
    if (!g) continue
    alive++
    if (g.ids.length) owners.add(g.ids.join())   // the same account linked twice counts once
  }
  return { linked: list.length, alive, withBlog: owners.size, dailyTarget: owners.size * cfg.perGmail }
}

function report(s, id = cfg.testBlog) {
  const lines = [`# تجربة المكتبة — ${s.date}`, '', `الجيميلات: ${s.count ? `${s.count.linked} مفتاح · ${s.count.alive} صالح · ${s.count.withBlog} عنده مدونة` : 'لم تُعد'}`,
    `المنشور: ${s.done.length} من ${plans(id).length}`, '', ...s.done.map((d) => `- ${d.n}. [${d.title}](${d.url}) — ${d.words} كلمة — ${d.ai}`), '', '## آخر الأحداث', ...s.events.slice(-12).map((e) => '- ' + e)]
  fs.mkdirSync(path.join(DATA, 'reports'), { recursive: true })
  fs.writeFileSync(path.join(DATA, 'reports', id === cfg.testBlog ? 'library.md' : `library-${id}.md`), lines.join('\n') + '\n')
}

async function tickOne(blogId, deps = {}) {
  const now = deps.now || Date.now(), stamp = new Date(now + 3 * 3600e3).toISOString(), date = stamp.slice(0, 10), hour = stamp.slice(0, 13)
  const SF = path.join(DATA, blogId === cfg.testBlog ? 'library.json' : `library-${blogId}.json`)
  const s = Object.assign({ done: [], events: [], draft: null }, read(SF, {}))
  if (s.hour === hour) return   // the server loop calls this several times an hour; only the first one works
  s.hour = hour
  const note = (t) => { s.events.push(`${stamp.slice(0, 16).replace('T', ' ')} ${t}`); s.events = s.events.slice(-40); console.log('library: ' + t) }
  const save = () => { fs.mkdirSync(DATA, { recursive: true }); fs.writeFileSync(SF, JSON.stringify(s)); report(s, blogId) }
  if (s.date !== date || !s.count) { s.date = date; s.count = await (deps.count || countGmails)(); note('gmails ' + JSON.stringify(s.count)) }
  const b = require('../network.json').find((x) => x.id === blogId)
  const plan = plans(blogId).find((p) => !s.done.some((d) => d.n === p.n) && !(s.failed || {})[p.n])
  if (!plan) { note('no plan left: waiting for new approved plans'); return save() }
  const { networkSim, usedTitles } = require('./build')
  const sim = deps.sim || networkSim, seen = usedTitles()
  if (!s.draft || s.draft.n !== plan.n) {
    const errors = []
    const a = await (deps.write || require('../api/ai').rewrite)({ title: plan.title, kind: plan.kind, where: plan.city, brand: plan.brand, outline: plan.outline, errors })
    if (!a) { note(`plan ${plan.n}: no article (${errors.slice(-2).join(' | ') || 'rejected answer'})`); return save() }
    const res = F.check({ title: plan.title, html: a.html }, { others: s.done.map((d) => d.html), seen, network: await sim(a.html) })
    if (!res.ok) {
      s.tries = s.tries || {}; s.tries[plan.n] = (s.tries[plan.n] || 0) + 1
      if (s.tries[plan.n] >= 3) { s.failed = s.failed || {}; s.failed[plan.n] = res.reasons }
      note(`plan ${plan.n} rejected: ${res.reasons.join(' · ')}`); return save()
    }
    s.draft = { n: plan.n, html: a.html, words: res.words, ai: a.provider }
  }
  const { wrap } = require('../storefront')
  try {
    const r = await (deps.insert || insertAsOwner)(b.blog_id, plan.title, wrap(b, plan.title, s.draft.html + contact(b)), plan.labels)
    s.done.push({ n: plan.n, title: plan.title, url: r.url, words: s.draft.words, ai: s.draft.ai, html: s.draft.html })
    const st = read(deps.ledger || LEDGER, null)
    if (st) {
      (st.log = st.log || []).push({ date, published: [{ brand: b.id, title: plan.title, url: r.url, kind: plan.kind, words: s.draft.words, ai: s.draft.ai }] });
      (st.titles_all = st.titles_all || []).push(F.titleKey(plan.title))
      fs.writeFileSync(deps.ledger || LEDGER, JSON.stringify(st, null, 1))
    }
    if (!deps.insert) await fetch(process.env.FP_URL || 'https://oxygen11.com/wp-json/mutqan/v1/fp', { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op: 'add', site: b.id, url: String(r.url).replace(/^http:/, 'https:'), key: 'b:' + r.id, text: s.draft.html }), signal: AbortSignal.timeout(20000) }).catch(() => {})
    note(`published ${plan.n}: ${r.url}`); s.draft = null
  } catch (e) { note(`publish failed, draft kept for next hour: ${String(e.message).slice(0, 160)}`) }   // 429/403 → one hour of silence by design
  save()
}
// Several blogs: each hour a few of them publish one article each — 2 by day, 4 at night (Riyadh 20:00-06:00),
// walking the list so neighbours belong to different Gmails, a minute apart (never all in the same minute).
const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
async function tick(deps = {}) {
  const ids = cfg.blogs && cfg.blogs.length ? cfg.blogs : [cfg.testBlog]
  if (ids.length === 1) return tickOne(ids[0], deps)
  const now = deps.now || Date.now(), riyadh = new Date(now + 3 * 3600e3), hourKey = riyadh.toISOString().slice(0, 13)
  const G = path.join(DATA, 'library-run.json')
  if (read(G, {}).hour === hourKey) return   // the server loop calls this several times an hour; only the first one works
  fs.mkdirSync(DATA, { recursive: true }); fs.writeFileSync(G, JSON.stringify({ hour: hourKey }))
  const h = riyadh.getUTCHours(), k = h >= 20 || h < 6 ? 4 : 2
  const left = (id) => { const s = read(path.join(DATA, id === cfg.testBlog ? 'library.json' : `library-${id}.json`), {}); return plans(id).some((p) => !(s.done || []).some((d) => d.n === p.n) && !(s.failed || {})[p.n]) }
  const open = ids.filter(left)
  const start = Math.floor(now / 3600e3) * k
  const pick = open.length ? Array.from({ length: Math.min(k, open.length) }, (_, i) => open[(start + i) % open.length]) : [ids[0]]
  for (let i = 0; i < pick.length; i++) { if (i) await sleep(deps.gap == null ? 60000 : deps.gap); await tickOne(pick[i], deps) }
}
module.exports = { tick, tickOne, countGmails, contact }
