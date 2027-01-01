// Server-side Blogger automation (no browser, no device). Run by .github/workflows/blogger-api.yml; also usable locally.
//   node blogger/api/daily.js publish [N]    publish up to N articles this run (default: today's target spread over the runs left today)
//   node blogger/api/daily.js relayout [N]   prepend the shop front to live posts lacking <!--oxf--> (default ≤15 per run)
//   node blogger/api/daily.js status         print today's target, counts and mix (no writes)
// Owner order 2026-11-08:
//   • mix of NEW articles: 60% A/C, 40% cold rooms / freezer rooms / refrigeration (every blog, through its own trade's angle); 70% Makkah
//   • per day: 2/3 new articles + 1/3 old generator articles of the blog's own specialty (target 120 new + 60 old = 180)
//   • volume ramps up safely: 60/day, +20 every 7 days without a Blogger block, up to 180; a block (403/429) stops the day and steps back 20
//   • optional AI (blogger/api/ai.js: Gemini, then Groq, then OpenRouter) adds 3 unique sections to every article
// State lives in blogger/state/published.json (the workflow commits it). Stops on first 429/403 so Blogger limits are respected.
const fs = require('fs'), path = require('path'), cp = require('child_process')
const B = require('./blogger'), AI = require('./ai'), { front, bodyWords, MIN_WORDS } = require('../storefront')
const ROOT = path.join(__dirname, '..'), SF = path.join(ROOT, 'state', 'published.json')
const NET = require('../network.json'), st = JSON.parse(fs.readFileSync(SF, 'utf8'))
// blogs fully set up (theme + pages): state.api_blogs when set, otherwise every blog with a blog_id whose pages are done
const ALLOW = st.api_blogs || NET.filter((b) => b.blog_id && !(st.pages_pending || {})[b.id]).map((b) => b.id)
// a blog of the second Google account is used only once its key is on the server (BLOGGER_REFRESH_TOKEN_2)
const hasKey = (b) => B.hasAccount(b.account || 1, b.host)
const live = NET.filter((b) => b.blog_id && ALLOW.includes(b.id) && hasKey(b))
const now = new Date(Date.now() + 3 * 3600e3), today = now.toISOString().slice(0, 10), hourRiyadh = now.getUTCHours()
// batches every 3 hours, Riyadh time (owner order 2026-12-02): hours come from blogger/accounts.json → schedule.batchHours
const RUN_HOURS = (() => { try { const h = require('../accounts.json').schedule.batchHours; if (Array.isArray(h) && h.length) return h.map(Number).sort((a, b) => a - b) } catch (e) { /* default below */ } return Array.from({ length: 24 }, (_, h) => h) })()
// blogs whose own trade IS A/C or cold rooms (or covers them fully) get twice the slots of the other trades (owner order 2026-11-17)
const CORE_SPECS = ['ac', 'fridge', 'appliances', 'general', 'corporate', 'satellite', 'moving', 'cleaning']
const W = (b) => (CORE_SPECS.includes(b.spec) ? 2 : 1)
const ACC_N = Math.max(1, Math.min(6, Number(process.env.ACC_PARALLEL) || 1))   // Gmails working in this run; the 15/hour rule now applies PER Gmail
const PER_RUN_MAX = 15 * ACC_N                                          // never more than 15 Blogger writes in one hour (owner rule after the 2026-11-02 block)
const save = () => fs.writeFileSync(SF, JSON.stringify(st, null, 1))
const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')
const H2 = 'font-size:20px;font-weight:800;color:#075985;margin:22px 0 10px;padding-right:10px;border-right:5px solid #0ea5e9;border-top:3px dashed #bae6fd;padding-top:16px;margin-top:28px'
const sleep = (ms) => new Promise((r) => setTimeout(r, ms))
// the network's article memory on the hub; unreachable → null (the article goes out as before)
const FP_GATE = 0.30, FP_URL = process.env.FP_URL || 'https://oxygen11.com/wp-json/mutqan/v1/fp'
async function fpCall(op, body) {
  if (process.env.BLOGGER_DRY) return null
  try { const r = await fetch(FP_URL, { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op, ...body }), signal: AbortSignal.timeout(20000) }); const j = await r.json(); return j && j.data ? j.data : null } catch { return null }
}
// Every headline the network already carries (this ledger's log + titles_all), normalised, so no two blogs share one.
const normTitle = (t) => String(t || '').replace(/[ًٌٍَُِّْـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[^\p{L}\p{N}]+/gu, ' ').trim().slice(0, 80)
const seenTitles = new Set([...(st.titles_all || []), ...(st.log || []).flatMap((l) => (Array.isArray(l.published) ? l.published : []).map((p) => normTitle(p && p.title)))])

// daily target: 60, +20 for every 7 clean days, max 180 (all overridable in state.ramp). A block restarts the count one step lower.
function target() {
  // owner order 2026-11-17: more volume — 120/day now, +30 every 7 days without a block, up to 300; 90% new buy-intent articles
  const R = (st.ramp = Object.assign({ start: today, base: 120, step: 30, max: 300, every_days: 7, last_block: null, after_block: null, new_share: 0.9 }, st.ramp || {}))
  if (!R.v2) Object.assign(R, { v2: '2026-11-17', start: today, base: 120, step: 30, max: 300, new_share: 0.9, last_block: null, after_block: null })
  const from = R.last_block || R.start, base = R.last_block ? R.after_block : R.base
  const clean = Math.max(0, Math.floor((Date.parse(today) - Date.parse(from)) / 864e5))
  const fixed = Number(process.env.DAILY_TARGET)   // owner order 2026-12-03: a fixed daily target set from the server's environment beats the ramp
  if (fixed > 0) return { total: fixed, R }   // owner order 2026-12-03: no ceiling — the rate is set by the Gmail waves and the server load, not by a number
  return { total: Math.min(R.max, base + R.step * Math.floor(clean / R.every_days)), R }
}

// Blogger's API quota day turns at midnight Pacific time (08:00 UTC in winter, 07:00 in summer)
function quotaReset(now) {
  const la = new Date(new Date(now).toLocaleString('en-US', { timeZone: 'America/Los_Angeles' }))
  const ms = (24 - la.getHours()) * 3600e3 - la.getMinutes() * 60e3 - la.getSeconds() * 1e3
  return now + Math.max(60e3, ms)
}

async function publish(nArg) {
  const day = (st.api_day = st.api_day && st.api_day.date === today ? st.api_day : { date: today, counts: {}, cursor: 0, n: 0, new: 0, old: 0, ac: 0, fridge: 0, mk: 0 })
  const { total, R } = target()
  day.target = total
  // Blogger's daily quota comes back at midnight Pacific (08:00 UTC = 11:00 Makkah), not at midnight Makkah:
  // a block only holds until then, so the rest of the Makkah day is not lost (2026-11-20 audit).
  // A Blogger 429 is not a whole-day verdict: on 2026-11-20 the quota came back at 15:18 UTC while the old rule kept
  // articles off until midnight. Each hourly run now tries again; if Blogger still refuses, the first insert 429s and the
  // run stops after that one call. Pages answering again (loop.sh runs them first) is the sign it is back.
  // Still refused last hour: this run is a probe — ONE article (one AI call) goes first, and the run stops if Blogger refuses it,
  // instead of writing article after article with the AI only for Blogger to turn each one down (2026-12-05: every hour of a
  // blocked night spent the AI quota too).
  const probing = !!day.blocked
  if (day.blocked) { console.log('Blogger refused earlier — this hour starts with one probe article'); day.blocked = false; delete day.blockedUntil }
  if (!live.length) return console.log('no live blogs')
  const runsLeft = Math.max(1, RUN_HOURS.filter((h) => h >= hourRiyadh).length)
  const left = Math.max(0, total - day.n)
  const room = process.env.MAX_WRITES !== undefined ? Math.max(0, +process.env.MAX_WRITES || 0) : PER_RUN_MAX   // writes left this hour (VPS run.sh: 15 − pages)
  let n = Math.min(PER_RUN_MAX, room, nArg || Math.ceil(left / runsLeft), left)
  if (!n) { console.log(`today's target reached (${day.n}/${total})`); return save() }
  // per-blog daily cap grows with the target so the load stays spread over all live blogs
  const wsum = live.reduce((s, b) => s + W(b), 0), unit = Math.max(1, Math.ceil(total / wsum))
  const POOL = require('./pool'), perSite = Number((POOL.cfg() || {}).perSite) || 0   // the desk's «حد كل موقع في اليوم»
  const capOf = (b) => perSite ? perSite : Math.max(st.daily_cap_per_blog || 4, unit * W(b))
  // owner order 2026-12-02: at most 2 Gmails work in one run, taken one after another from a rolling cursor; after the last one it wraps to the first
  const owner = (b) => { const a = POOL.forHost(b.host); return a ? a.id : 'env' }
  const open = live.filter((b) => (day.counts[b.id] || 0) < capOf(b)), order = [...new Set(live.slice().sort((x, y) => POOL.rank(x.host) - POOL.rank(y.host)).map(owner))].filter((id) => open.some((b) => owner(b) === id))
  const maxAcc = Math.max(1, Math.min(6, Number(process.env.ACC_PARALLEL) || Number((POOL.cfg() || {}).parallel) || 2)), start = order.length ? (st.acct_cursor || 0) % order.length : 0
  const turn = order.length > maxAcc ? [...Array(maxAcc)].map((_, k) => order[(start + k) % order.length]) : order
  if (order.length) st.acct_cursor = (start + maxAcc) % order.length
  const ring = live.filter((b) => turn.includes(owner(b))).sort((x, y) => POOL.rank(x.host) - POOL.rank(y.host)).flatMap((b) => Array(W(b)).fill(b))   // the account leading today goes first           // core blogs appear twice in the rotation
  const picks = []
  for (let k = 0, i = day.cursor % ring.length; k < ring.length * 2 && picks.length < n; k++, i++) {
    const b = ring[i % ring.length]
    if (!picks.includes(b.id) && (day.counts[b.id] || 0) < capOf(b)) picks.push(b.id)   // one post per blog per run
    day.cursor = (i + 1) % ring.length
  }
  if (!picks.length) { console.log('daily cap reached for all blogs'); return save() }
  // choose the slot type so the day's running shares stay on target: 2/3 new (60% A/C, 40% cold rooms; 70% Makkah), 1/3 old
  const sim = { n: day.n, new: day.new, old: day.old, ac: day.ac, fridge: day.fridge, mk: day.mk }
  const args = picks.map((id) => {
    // owner order 2026-11-19: A/C + cold rooms are the top priority — old generator articles only on blogs whose own trade is A/C or cold rooms;
    // every other blog fills that slot with a new A/C / cold-room topic seen through its own angle
    const spec = (NET.find((y) => y.id === id) || {}).spec
    const wantOld = ['ac', 'fridge'].includes(spec) && sim.old < (sim.n + 1) * (1 - R.new_share) && (st.pending_long[id] || []).length
    const kind = sim.ac <= 0.6 * (sim.ac + sim.fridge + 1) - 0.0001 ? 'ac' : 'fridge'
    const city = sim.mk < 0.7 * (sim.new + 1) ? 'mk' : 'jd'
    sim.n++
    sim[kind]++                                                 // a held old slot falls back to a new topic of this kind
    if (wantOld) { sim.old++; return `${id}:old:${kind}` }
    sim.new++; if (city === 'mk') sim.mk++
    return `${id}:${kind}:${city}`
  })
  const env = Object.assign({}, process.env, AI.available().length ? { OLD_MIN: '850' } : {})
  const out = cp.execFileSync('node', [path.join(ROOT, 'content', 'make_queue.js'), ...args], { encoding: 'utf8', env })
  const info = JSON.parse(out.slice(0, out.lastIndexOf(']') + 1)), q = JSON.parse(fs.readFileSync(path.join(ROOT, 'content', 'queue.json'), 'utf8'))
  const done = [], errors = [], skipped = []
  // owner order 2026-12-05: one blog's Blogger 429 must not stop the whole network. A blog that answers 429 cools off for today
  // and the run goes on with the others; only three different blogs refusing in one run counts as a real block of the account.
  // A refused blog cools off until Blogger's quota day turns (midnight Pacific), not until midnight Makkah: a blog refused at
  // 04:00 Makkah is back at ~11:00, not the next day. Old ledgers kept «1» per blog for the day: read as «until the reset».
  if (!st.cool || typeof st.cool !== 'object') st.cool = { ids: {} }
  st.cool.ids = st.cool.ids || {}
  for (const k of Object.keys(st.cool.ids)) { const u = st.cool.ids[k]; if (u === 1 || u === true) st.cool.ids[k] = quotaReset(Date.now()); else if (+u <= Date.now()) delete st.cool.ids[k] }
  let blogFails = 0, tried = 0
  for (const x of info) {
    if (st.cool.ids[x.id] && +st.cool.ids[x.id] > Date.now()) { skipped.push(x.id + ': cooling off until ' + new Date(+st.cool.ids[x.id]).toISOString().slice(11, 16) + 'Z (Blogger 429)'); continue }
    if (probing && tried >= 1 && !done.length) break   // the probe was refused (handled below) or produced nothing to post: stop here
    tried++
    const b = NET.find((y) => y.id === x.id); let [title, labels, html] = q[x.id][x.qi || 0]
    // AI: three extra unique sections (keeps two posts of the network from reading alike); required for short old articles
    let ai = null
    if (AI.available().length) {
      const where = (title.match(/حي .+? (?:بمكة المكرمة|بجدة)/) || [/جدة/.test(title) ? 'جدة' : 'مكة المكرمة'])[0]
      ai = await AI.enrich({ title, kind: x.kind, spec: b.angle_label || b.spec, where, brand: b.name, angle: b.angle_label, headings: (html.match(/<h2[^>]*>([^<]+)/g) || []).map((h) => h.replace(/<h2[^>]*>/, '')), errors })
      if (ai) html = AI.insert(html, ai.html)
    }
    const words = bodyWords(html)
    if (words < MIN_WORDS) { skipped.push(`${x.id}: ${words} words < ${MIN_WORDS} (${title.slice(0, 50)})`); continue }
    // one title once in the whole network: two blogs carrying the same headline was flagged by the review (2026-11-19)
    const tk = normTitle(title)
    if (seenTitles.has(tk)) { skipped.push(`${x.id}: title already used in the network (${title.slice(0, 50)})`); continue }
    // one article, one place on the web: compared with every WordPress site and blog of the network (hub memory, Mutqan_Fp)
    const art = String(html).split('شرح المقال').pop()   // the article itself, without the shop front every post opens with
    let fp = await fpCall('check', { text: art })
    // too close to something already published: the AI writes the explanation from scratch, then it is checked again
    if (fp && fp.sim >= FP_GATE && AI.available().length) {
      const cut = html.indexOf('</h2>', html.lastIndexOf('شرح المقال'))
      const rw = cut > 0 ? await AI.rewrite({ title, kind: x.kind, spec: b.angle_label || b.spec, where: (title.match(/حي .+? (?:بمكة المكرمة|بجدة)/) || [/جدة/.test(title) ? 'جدة' : 'مكة المكرمة'])[0], brand: b.name, angle: b.angle_label, errors }) : null
      if (rw) {
        const was = Math.round(fp.sim * 100)
        const html2 = html.slice(0, cut + 5) + rw.html, art2 = html2.split('شرح المقال').pop()
        const fp2 = await fpCall('check', { text: art2 })
        if (!fp2 || fp2.sim < FP_GATE) { html = html2; fp = fp2; ai = { provider: rw.provider + ' (rewrite ' + was + '%)' } }
      }
    }
    if (fp && fp.sim >= FP_GATE) { skipped.push(`${x.id}: ${Math.round(fp.sim * 100)}% like ${fp.url} (${title.slice(0, 40)})`); continue }
    try {
      const r = await B.insert(b.blog_id, title, html, String(labels || '').split(/[,،]/).map((s) => s.trim()).filter(Boolean))
      const isOld = x.src.startsWith('old')
      done.push({ brand: x.id, title, url: r.url, kind: x.kind, old: isOld, cooling: !!x.cool, makkah: !!x.mk, words, ai: ai ? ai.provider : null })
      seenTitles.add(tk); (st.titles_all = st.titles_all || []).push(tk)
      if (r.url) await fpCall('add', { site: x.id, url: String(r.url).replace(/^http:/, 'https:'), key: 'b:' + (r.id || ''), text: String(html).split('شرح المقال').pop() })
      day.counts[x.id] = (day.counts[x.id] || 0) + 1; day.n++
      if (x.kind === 'ac') day.ac++; else if (x.kind === 'fridge') day.fridge++
      if (isOld) day.old++; else { day.new++; if (x.mk) day.mk++ }
      if (!isOld) (st.published_topics_buy[x.id] = st.published_topics_buy[x.id] || []).push(x.t)
      else { const pi = +x.src.split('#')[1]; st.pending_long[x.id] = (st.pending_long[x.id] || []).filter((v) => v !== pi) }
      save()                                                       // keep the ledger right even if the job is cut off
      await sleep(process.env.BLOGGER_DRY ? 0 : 20000)
    } catch (e) {
      errors.push(x.id + ': ' + e.message)
      if (e.status === 403 || e.status === 429) {
        st.cool.ids[x.id] = quotaReset(Date.now()); blogFails++
        if (blogFails < 3 && !(probing && !done.length)) continue   // this blog only: try the next one (a refused probe ends the run)
        day.blocked = true; R.last_block = today; R.after_block = Math.max(R.base, total - R.step)
        break
      }
    }
  }
  const c = done.filter((d) => d.kind === 'ac').length, f = done.filter((d) => d.kind === 'fridge').length, m = done.filter((d) => d.makkah).length
  st.mix = { date: today, n: day.n, new: day.new, old: day.old, ac: day.ac, fridge: day.fridge, makkah: day.mk, target: { total, ac: 0.6, fridge: 0.4, makkah: 0.7, new_share: R.new_share } }
  st.log.push({ date: today, time: new Date().toISOString().slice(11, 16) + 'Z', task: 'api-publish', target: total, published: done, mix: { n: done.length, ac: c, fridge: f, makkah: m }, skipped, blocked: !!day.blocked && errors.some((e) => /403|429/.test(e)), errors })
  save(); console.log(JSON.stringify({ published: done.length, today: `${day.n}/${total}`, skipped: skipped.length, errors }))
}

function status() {
  const { total } = target(), d = st.api_day && st.api_day.date === today ? st.api_day : { n: 0 }
  console.log(JSON.stringify({ today, live: live.length, target: total, done: d.n, mix: st.mix, ai: AI.available() }, null, 1))
}

const srcParam = (t) => '&amp;src=' + encodeURIComponent(String(t || '').slice(0, 70))

// Old shop fronts link to the app without the article: add «&src=<title>» so an order from them names its article.
async function retag(max) {
  let n = 0; const done = [], errors = []
  for (const b of live) {
    if (n >= max) break
    let posts; try { posts = await B.livePosts(b.blog_id) } catch (e) { errors.push(b.id + ': ' + e.message); continue }
    const plain = `/app/?via=${b.id}#`
    for (const p of posts) {
      if (n >= max) break
      const c = p.content || ''
      if (!c.includes('<!--oxf-->') || !c.includes(plain)) continue
      const html = c.split(plain).join(`/app/?via=${b.id}${srcParam(p.title)}#`)
      try { await B.patch(b.blog_id, p.id, html); n++; done.push(b.id + ': ' + p.title.slice(0, 40)); await sleep(process.env.BLOGGER_DRY ? 0 : 15000) } catch (e) { errors.push(b.id + ': ' + e.message); if (e.status === 403 || e.status === 429) { max = 0; break } }
    }
  }
  st.log.push({ date: today, time: new Date().toISOString().slice(11, 16) + 'Z', task: 'api-retag', done, errors }); save(); console.log(JSON.stringify({ retagged: n, errors }))
}

async function relayout(max) {
  let n = 0; const done = [], errors = []
  for (const b of live) {
    if (n >= max) break
    let posts; try { posts = await B.livePosts(b.blog_id) } catch (e) { errors.push(b.id + ': ' + e.message); continue }
    for (const p of posts) {
      if (n >= max) break
      if ((p.content || '').includes('<!--oxf-->')) continue
      const html = front(b, '@@T@@').split('@@SRC@@').join(srcParam(p.title)).split('@@T@@').join(esc(p.title)) + `<h2 style="${H2}">شرح المقال: ${esc(p.title)}</h2>` + p.content
      try { await B.patch(b.blog_id, p.id, html); n++; done.push(b.id + ': ' + p.title.slice(0, 40)); await sleep(process.env.BLOGGER_DRY ? 0 : 15000) } catch (e) { errors.push(b.id + ': ' + e.message); if (e.status === 403 || e.status === 429) { max = 0; break } }
    }
  }
  st.log.push({ date: today, time: new Date().toISOString().slice(11, 16) + 'Z', task: 'api-relayout', done, errors }); save(); console.log(JSON.stringify({ updated: n, errors }))
}

// Repairs what the network review flags on published posts (owner order 2026-11-23), ≤ max writes a run:
//   • the same headline on two blogs → the later post gets its blog's name in the title;
//   • a forbidden claim (price, percentage, phone number, licence, years of experience, rating) → that sentence is removed.
const CLAIM = /ريال|ر\.\s?س(?!\p{L})|(?<![A-Za-z])SAR(?![A-Za-z])|[0-9٠-٩]+(?:[.,٫][0-9٠-٩]+)?\s?(?:%|٪|بالمئة|بالمائة)|(?<![0-9٠-٩])(?:\+?966|00966|0)\s?5[0-9٠-٩](?:[\s-]?[0-9٠-٩]){7}|مرخص|ترخيص|تراخيص|رخص[ةه]|(?:سنوات|سنة|أعوام|عاما?)\s+(?:من\s+)?(?:ال)?خبر[ةه]|[0-9٠-٩]+\s*(?:سنة|سنوات|عاما?|أعوام)\s+(?:من\s+)?(?:ال)?خبر|★|⭐|نجوم/u
const visible = (h) => String(h).replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ')
function stripClaims(html) {
  const [front, ...rest] = String(html).split('شرح المقال')   // the shop front (prices of the offers app) stays as built
  if (!rest.length) return html
  let art = rest.join('شرح المقال')
  if (!CLAIM.test(visible(art))) return html
  art = art.replace(/<(p|li|h[2-6]|td)\b([^>]*)>([\s\S]*?)<\/\1>/g, (m, tag, attr, inner) => {
    if (!CLAIM.test(visible(inner))) return m
    if (tag !== 'p' && tag !== 'td') return ''
    const keep = inner.split(/(?<=[.!؟?…؛])\s+/).filter((x) => !CLAIM.test(visible(x))).join(' ').trim()
    return visible(keep).trim() ? `<${tag}${attr}>${keep}</${tag}>` : ''
  }).replace(/<(ul|ol)\b[^>]*>\s*<\/\1>/g, '')
  return front + 'شرح المقال' + art
}
async function fix(max) {
  let n = 0; const done = [], errors = [], seen = new Map()
  const all = []
  for (const b of NET.filter((y) => y.blog_id && hasKey(y))) {
    try { for (const p of await B.livePosts(b.blog_id)) all.push({ b, p }) } catch (e) { errors.push(b.id + ': ' + e.message) }
  }
  all.sort((x, y) => String(x.p.published).localeCompare(String(y.p.published)))   // the oldest keeps its headline
  for (const { b, p } of all) {
    if (n >= max) break
    const tk = normTitle(p.title); const upd = {}
    if (seen.has(tk) && seen.get(tk) !== b.id) {
      let t = `${p.title.replace(/\s*\|\s*[^|]+$/, '')} | ${b.name}`
      if (seen.has(normTitle(t))) t = `${t} — ${p.published.slice(0, 10)}`
      upd.title = t
    } else if (!seen.has(tk)) seen.set(tk, b.id)
    const html = stripClaims(p.content || '')
    if (html !== p.content) upd.content = html
    if (!Object.keys(upd).length) continue
    try {
      await B.patchPost(b.blog_id, p.id, upd); n++
      if (upd.title) { seen.set(normTitle(upd.title), b.id); (st.titles_all = st.titles_all || []).push(normTitle(upd.title)) }
      done.push(`${b.id}: ${upd.title ? 'title → ' + upd.title.slice(0, 60) : ''}${upd.content ? ' claims removed' : ''} (${p.url})`)
      await sleep(process.env.BLOGGER_DRY ? 0 : 15000)
    } catch (e) { errors.push(b.id + ': ' + e.message); if (e.status === 403 || e.status === 429) break }
  }
  st.log.push({ date: today, time: new Date().toISOString().slice(11, 16) + 'Z', task: 'api-fix', done, errors }); save(); console.log(JSON.stringify({ fixed: n, done, errors }))
}

const [mode, arg] = process.argv.slice(2)
// library trial (owner order 2026-12-08): while it is on, the old publisher stays off. Off again: library/config.json → enabled:false
const LIB = require('../library/config.json').enabled
;(mode === 'publish' ? (LIB ? require(require('../library/config.json').mode === 'day30' ? '../library/day30' : '../library/run').tick() : publish(+arg || 0)) : mode === 'relayout' ? relayout(+arg || 15) : mode === 'retag' ? Promise.resolve(console.log('{"retagged":0,"off":true}'))   /* Ali 2027-01-01: nothing already published is edited; a running loop.sh may still call this */ : mode === 'fix' ? fix(+arg || 10) : mode === 'status' ? Promise.resolve(status()) : Promise.reject(new Error('usage: daily.js publish|relayout|retag|fix|status [N]')))
  .catch((e) => { console.error(e.message); process.exit(1) })
