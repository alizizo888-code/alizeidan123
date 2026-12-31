// The article library, run by the server loop once an hour.
// Owner orders 2026-12-08/09: articles are prepared ahead (ONE AI request each, 1200+ words, sections with 3 wordings, six structural templates),
// checked for similarity (<= 38 % on Blogger), and every BLOG publishes up to 10 clean articles a day (accounts with several blogs publish 10 on each)
// (daytime several accounts in turn, 8 pm - 6 am more of them, never two in the same minute). After 120 days a saved article is RECYCLED:
// rewritten from scratch under the same title and the same post is updated in place (no duplicate post, fresh date).
const fs = require('fs'), path = require('path')
const cfg = require('./config.json'), { planAt, STRUCT, STYLES } = require('./plan'), F = require('./filter')
const ROOT = path.join(__dirname, '..'), LEDGER = path.join(ROOT, 'state', 'published.json')
const DATA = process.env.DATA || '/data'
const DAY = 86400e3
const read = (f, d) => { try { return JSON.parse(fs.readFileSync(f, 'utf8')) } catch { return d } }
const stateFile = (id) => path.join(DATA, id === cfg.testBlog ? 'library.json' : `library-${id}.json`)
const htmlFile = (id, n) => path.join(DATA, 'library-html', id, `${n}.html`)
const readHtml = (id, n) => { try { return fs.readFileSync(htmlFile(id, n), 'utf8') } catch { return '' } }
const writeHtml = (id, n, html) => { fs.mkdirSync(path.dirname(htmlFile(id, n)), { recursive: true }); fs.writeFileSync(htmlFile(id, n), html) }
const FP = () => process.env.FP_URL || 'https://oxygen11.com/wp-json/mutqan/v1/fp'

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

// publish / update with a Gmail that really has this blog (not the one the desk merely assigned it to)
async function asOwner(blogId, call) {
  let last = new Error('no linked Gmail has this blog'), tried = 0
  for (const a of keys()) {
    const g = await blogsOf(a)
    if (!g || !g.ids.includes(blogId)) continue
    tried++
    const r = await call(g.token)
    const j = await r.json().catch(() => ({}))
    if (r.ok) return j
    last = new Error(`${r.status} ${(j.error && j.error.message) || ''} [keys listing this blog: ${tried}, ${(j.error && j.error.errors && j.error.errors[0] && j.error.errors[0].reason) || ''}]`)
    if (r.status === 429) break   // Blogger asks to wait: next hour
  }
  throw last
}
const H = (t) => ({ authorization: 'Bearer ' + t, 'content-type': 'application/json' })
const insertAsOwner = (blogId, title, content, labels) => asOwner(blogId, (t) => fetch(`https://www.googleapis.com/blogger/v3/blogs/${blogId}/posts?isDraft=false`, { method: 'POST', headers: H(t), body: JSON.stringify({ kind: 'blogger#post', title, content, labels }), signal: AbortSignal.timeout(30000) }))
// recycling: the SAME post gets the new text and a fresh publish date (older entries only know their url, so the id is looked up by path)
async function updateAsOwner(blogId, post, title, content, labels) {
  return asOwner(blogId, async (t) => {
    let id = post.id
    if (!id && post.url) {
      const f = await fetch(`https://www.googleapis.com/blogger/v3/blogs/${blogId}/posts/bypath?path=${encodeURIComponent(new URL(post.url).pathname)}`, { headers: H(t), signal: AbortSignal.timeout(20000) })
      id = (await f.json().catch(() => ({}))).id
    }
    if (!id) return new Response(JSON.stringify({ error: { message: 'post id not found' } }), { status: 404 })
    return fetch(`https://www.googleapis.com/blogger/v3/blogs/${blogId}/posts/${id}`, { method: 'PATCH', headers: H(t), body: JSON.stringify({ title, content, labels, published: new Date().toISOString() }), signal: AbortSignal.timeout(30000) })
  })
}

// who owns what: one entry per linked Gmail ACCOUNT, with the library blogs it owns
async function ownersMap() {
  const NET = require('../network.json'), byId = new Map(NET.filter((b) => b.blog_id).map((b) => [String(b.blog_id), b.id])), want = new Set(cfg.blogs)
  const seen = new Map(); let linked = 0, alive = 0
  for (const a of keys()) {
    linked++
    const g = await blogsOf(a); if (!g) continue
    alive++
    const mine = g.ids.map((i) => byId.get(String(i))).filter((id) => id && want.has(id))
    if (mine.length && !seen.has(g.ids.join())) seen.set(g.ids.join(), { key: g.ids[0].slice(-6), blogs: mine })
  }
  return { linked, alive, accounts: [...seen.values()] }
}
async function countGmails() { const o = await ownersMap(); return { linked: o.linked, alive: o.alive, withBlog: o.accounts.length, dailyTarget: o.accounts.reduce((n, a) => n + a.blogs.length, 0) * cfg.perBlog } }

// ---- per-blog state: a small json; the article texts live in files
function load(blogId) {
  const s = Object.assign({ done: [], events: [], draft: null, next: 1 }, read(stateFile(blogId), {}))
  for (const d of s.done) if (d.html) { writeHtml(blogId, d.n, d.html); delete d.html }   // old format: the text was inside the json
  if (s.next === 1 && s.done.length) s.next = Math.max(0, ...s.done.map((d) => +d.n || 0), ...Object.keys(s.failed || {}).map((x) => +x || 0)) + 1
  return s
}
const countOn = (s, date) => s.done.filter((d) => d.date === date).length + ((s.recycled || {})[date] || 0)
const recentHtml = (id, s, n = 12) => s.done.slice(-n).map((d) => readHtml(id, d.n)).filter(Boolean)
const dueForRecycle = (s, now) => s.done.filter((d) => d.date && (d.url || d.id) && now - Date.parse(d.recycled || d.date) >= cfg.recycleDays * DAY).sort((a, b) => Date.parse(a.recycled || a.date) - Date.parse(b.recycled || b.date))[0]

function report(id, s) {
  const lines = [`# مكتبة ${id}`, '', `المنشور: ${s.done.length} · المعاد تدويره: ${s.done.filter((d) => d.recycled).length}`, '',
    ...s.done.slice(-15).map((d) => `- ${d.n}. [${d.title}](${d.url}) — ${d.words} كلمة — ${d.ai} — ${d.style || ''} — ${d.date || ''}${d.recycled ? ' ↻' + d.recycled : ''}`), '', '## آخر الأحداث', ...s.events.slice(-12).map((e) => '- ' + e)]
  fs.mkdirSync(path.join(DATA, 'reports'), { recursive: true })
  fs.writeFileSync(path.join(DATA, 'reports', `library-${id}.md`), lines.join('\n') + '\n')
}

// One step for one blog: recycle an old article when one is 120+ days old, otherwise write the next new one.
async function tickOne(blogId, deps = {}) {
  const now = deps.now || Date.now(), stamp = new Date(now + 3 * 3600e3).toISOString(), date = stamp.slice(0, 10), hour = stamp.slice(0, 13)
  const s = load(blogId)
  if (s.hour === hour) return   // the server loop calls this several times an hour; only the first one works
  s.hour = hour
  const note = (t) => { s.events.push(`${stamp.slice(0, 16).replace('T', ' ')} ${t}`); s.events = s.events.slice(-40); console.log(`library ${blogId}: ${t}`) }
  const save = () => { fs.mkdirSync(DATA, { recursive: true }); fs.writeFileSync(stateFile(blogId), JSON.stringify(s)); report(blogId, s) }
  const b = require('../network.json').find((x) => x.id === blogId)
  const { networkSim, usedTitles } = require('./build')
  const sim = deps.sim || networkSim, write = deps.write || require('../api/ai').rewrite
  const { wrap } = require('../storefront')
  const block = () => { s.blockedUntil = now + cfg.blockDays * DAY; note(`403 from Google: this blog and its whole Gmail account are paused for ${cfg.blockDays} days (policy block risk)`) }
  const old = dueForRecycle(s, now)

  if (old) {   // ---- recycle
    const plan = planAt(blogId, old.n), oldHtml = readHtml(blogId, old.n), others = [oldHtml, ...recentHtml(blogId, s).filter((h) => h !== oldHtml)].filter(Boolean)
    const style = STYLES[(STYLES.indexOf(old.style || plan.style) + 1) % STYLES.length], errors = []
    const a = await write({ title: old.title, kind: plan.kind, where: plan.city, brand: plan.brand, outline: STRUCT[style].map((v, i) => v[(old.n + i + 1) % 3]), styleHint: style, refresh: true, errors })
    if (!a) { note(`recycle ${old.n}: no article (${errors.slice(-2).join(' | ') || 'rejected answer'})`); return save() }
    const res = F.check({ title: old.title, html: a.html }, { others, seen: new Set(), network: 0 })   // the hub's memory still holds this very post, so only the local check applies
    if (!res.ok) { note(`recycle ${old.n} rejected: ${res.reasons.join(' · ')}`); return save() }
    try {
      await (deps.update || updateAsOwner)(b.blog_id, old, old.title, wrap(b, old.title, a.html + contact(b), plan.variant), plan.labels)
      writeHtml(blogId, old.n, a.html); old.recycled = date; old.words = res.words; old.ai = a.provider; old.style = style
      s.recycled = Object.assign({}, s.recycled, { [date]: ((s.recycled || {})[date] || 0) + 1 })
      for (const k of Object.keys(s.recycled)) if (k < date.slice(0, 8) + '01') delete s.recycled[k]
      if (!deps.update && old.id) await fetch(FP(), { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op: 'add', site: b.id, url: String(old.url).replace(/^http:/, 'https:'), key: 'b:' + old.id, text: a.html }), signal: AbortSignal.timeout(20000) }).catch(() => {})
      note(`recycled ${old.n}: ${old.url}`)
    } catch (e) { note(`recycle failed: ${String(e.message).slice(0, 160)}`); if (/^403|\b403\b/.test(e.message)) block() }
    return save()
  }

  // ---- a new article
  const plan = planAt(blogId, s.next), seen = usedTitles()
  if (!s.draft || s.draft.n !== plan.n) {
    const errors = []
    const a = await write({ title: plan.title, kind: plan.kind, where: plan.city, brand: plan.brand, outline: plan.outline, styleHint: plan.styleHint, errors })
    if (!a) { note(`plan ${plan.n}: no article (${errors.slice(-2).join(' | ') || 'rejected answer'})`); return save() }
    const res = F.check({ title: plan.title, html: a.html }, { others: recentHtml(blogId, s), seen, network: await sim(a.html) })
    if (!res.ok) {
      s.tries = s.tries || {}; s.tries[plan.n] = (s.tries[plan.n] || 0) + 1
      if (s.tries[plan.n] >= 3) { (s.failed = s.failed || {})[plan.n] = res.reasons; s.next = plan.n + 1 }   // a topic that keeps failing is skipped: the next one is always new
      note(`plan ${plan.n} rejected: ${res.reasons.join(' · ')}`); return save()
    }
    s.draft = { n: plan.n, html: a.html, words: res.words, ai: a.provider }
  }
  try {
    const r = await (deps.insert || insertAsOwner)(b.blog_id, plan.title, wrap(b, plan.title, s.draft.html + contact(b), plan.variant), plan.labels)
    writeHtml(blogId, plan.n, s.draft.html)
    s.done.push({ n: plan.n, title: plan.title, url: r.url, id: r.id, words: s.draft.words, ai: s.draft.ai, style: plan.style, date })
    s.next = plan.n + 1
    const st = read(deps.ledger || LEDGER, null)
    if (st) {
      (st.log = st.log || []).push({ date, published: [{ brand: b.id, title: plan.title, url: r.url, kind: plan.kind, words: s.draft.words, ai: s.draft.ai }] });
      (st.titles_all = st.titles_all || []).push(F.titleKey(plan.title))
      fs.writeFileSync(deps.ledger || LEDGER, JSON.stringify(st, null, 1))
    }
    if (!deps.insert) await fetch(FP(), { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op: 'add', site: b.id, url: String(r.url).replace(/^http:/, 'https:'), key: 'b:' + r.id, text: s.draft.html }), signal: AbortSignal.timeout(20000) }).catch(() => {})
    note(`published ${plan.n}: ${r.url}`); s.draft = null
  } catch (e) { note(`publish failed, draft kept: ${String(e.message).slice(0, 160)}`); if (/\b403\b/.test(e.message)) block() }   // 429/403 → one hour of silence by design
  save()
}

// Every hour: pick some ACCOUNTS (the fewest articles today first), one article each from the account's emptiest blog, a minute apart.
// Day: cfg.slots.day accounts, night (Riyadh 20:00-06:00): cfg.slots.night. An account never goes past cfg.perBlog a day.
const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
async function tick(deps = {}) {
  const now = deps.now || Date.now(), riyadh = new Date(now + 3 * 3600e3), hourKey = riyadh.toISOString().slice(0, 13), date = riyadh.toISOString().slice(0, 10)
  const G = path.join(DATA, 'library-run.json')
  if (read(G, {}).hour === hourKey) return   // the server loop calls this several times an hour; only the first one works
  fs.mkdirSync(DATA, { recursive: true }); fs.writeFileSync(G, JSON.stringify({ hour: hourKey }))
  const h = riyadh.getUTCHours(), k = h >= 20 || h < 6 ? cfg.slots.night : cfg.slots.day
  const own = await (deps.owners || ownersMap)()
  const blogs = own.accounts.flatMap((a) => a.blogs.map((id) => ({ id, acc: a.key, s: load(id) }))).map((x) => ({ ...x, today: countOn(x.s, date) }))
  const paused = new Set(blogs.filter((x) => (x.s.blockedUntil || 0) > now).map((x) => x.acc))   // a 403 on one blog pauses the whole Gmail account: Google blocks per account
  const accToday = {}; for (const x of blogs) accToday[x.acc] = (accToday[x.acc] || 0) + x.today
  const room = blogs.filter((x) => x.today < cfg.perBlog && !paused.has(x.acc) && accToday[x.acc] < cfg.perAccountMax).sort((x, y) => x.today - y.today || x.id.localeCompare(y.id))
  const start = room.length ? Math.floor(now / 3600e3) % room.length : 0
  const rot = [...room.slice(start), ...room.slice(0, start)].sort((x, y) => x.today - y.today)   // rotate first, then the emptiest blogs win (stable sort)
  const pick = [], used = new Set()
  for (const x of rot) if (pick.length < k && !used.has(x.acc)) { pick.push(x); used.add(x.acc) }   // one blog per account first: spreads the hour over accounts
  for (const x of rot) if (pick.length < k && !pick.includes(x)) pick.push(x)
  const lines = [`# مكتبة المقالات — ${date}`, '', `الجيميلات: ${own.linked} مفتاح · ${own.alive} صالح · ${own.accounts.length} حساب · ${blogs.length} مدونة`, `الهدف اليومي: ${blogs.length * cfg.perBlog} مقالة (${cfg.perBlog} لكل مدونة، وحد أعلى ${cfg.perAccountMax} للحساب) · حسابات موقوفة: ${[...paused].join('، ') || 'لا شيء'}`, '',
    ...blogs.map((x) => `- ${x.id} (حساب ${x.acc}): ${x.today}/${cfg.perBlog} اليوم`)]
  fs.mkdirSync(path.join(DATA, 'reports'), { recursive: true }); fs.writeFileSync(path.join(DATA, 'reports', 'library.md'), lines.join('\n') + '\n')
  console.log(`library: hour ${hourKey}, ${pick.length} blogs of ${room.length} with room (${blogs.length} blogs)`)
  for (let i = 0; i < pick.length; i++) {
    if (i) await sleep(deps.gap == null ? 20000 + Math.floor(Math.random() * 70000) : deps.gap)   // random 20-90 s, never a fixed rhythm
    const blog = pick[i]
    try { await tickOne(blog.id, deps) } catch (e) { console.log(`library ${blog.id}: ${String(e.message).slice(0, 160)}`) }
  }
}
module.exports = { tick, tickOne, countGmails, ownersMap, contact, countOn, dueForRecycle, load, stateFile, writeHtml, recentHtml, report, insertAsOwner, FP, LEDGER }
