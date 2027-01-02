// Search Console from the server (owner order 2026-11-19): every blog and every WordPress site of the network has its
// sitemaps submitted in the domain property sc-domain:oxygen11.com, and the day's status is written to a report.
//   node blogger/api/gsc.js            submit what is missing or failed, then report
//   node blogger/api/gsc.js status     report only
// Env: BLOGGER_CLIENT_ID, BLOGGER_CLIENT_SECRET, GSC_REFRESH_TOKEN (scope webmasters; falls back to BLOGGER_REFRESH_TOKEN).
const fs = require('fs'), path = require('path')
const ROOT = path.join(__dirname, '..'), NET = require('../network.json')
const PROP = 'sc-domain:oxygen11.com'
const API = 'https://www.googleapis.com/webmasters/v3/sites/' + encodeURIComponent(PROP)
const WP = (() => { try { return JSON.parse(fs.readFileSync(path.join(ROOT, '..', 'network', 'wp-sites.json'), 'utf8')) } catch { return [] } })()

async function token() {
  const r = await fetch('https://oauth2.googleapis.com/token', { method: 'POST', headers: { 'content-type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ client_id: process.env.BLOGGER_CLIENT_ID, client_secret: process.env.BLOGGER_CLIENT_SECRET, refresh_token: process.env.GSC_REFRESH_TOKEN || process.env.BLOGGER_REFRESH_TOKEN, grant_type: 'refresh_token' }) })
  const j = await r.json(); if (!r.ok) throw new Error('token: ' + (j.error_description || j.error)); return j.access_token
}

/** blog-*.oxygen11.com hosts that do not answer (the blog lives on blogspot.com, outside this property): their sitemaps can never be read (2027-01-02). */
const dead = new Set()
async function probe() {
  const hosts = NET.filter((b) => b.blog_id && b.host).map((b) => b.host)
  for (let i = 0; i < hosts.length; i += 8) await Promise.all(hosts.slice(i, i + 8).map(async (h) => {
    let bad = 0
    for (let t = 0; t < 2; t++) { try { const r = await fetch(`https://${h}/sitemap.xml`, { signal: AbortSignal.timeout(15000) }); if (r.status === 404 || r.status === 410) bad++; else break } catch { bad++ } }
    if (bad === 2) dead.add(h)
  }))
  if (dead.size > hosts.length / 2) { console.error(`probe: ${dead.size}/${hosts.length} hosts down — looks like our network, nothing skipped`); dead.clear() }
}
/** Every sitemap the network should have: Blogger posts + pages, WordPress index, and the small «new articles» map of the two core sites. */
const NEW_MAPS = ['https://oxygen11.com/new-articles-sitemap.xml', 'https://mutqan.oxygen11.com/new-articles-sitemap.xml']
function wanted() {
  const out = [...NEW_MAPS]
  for (const b of NET) if (b.blog_id && b.host && !dead.has(b.host)) { out.push(`https://${b.host}/sitemap.xml`, `https://${b.host}/sitemap-pages.xml`) }
  // the two core sites run Yoast (sitemap_index.xml); the faces use WordPress's own sitemap (wp-sitemap.xml)
  const sites = WP.length ? WP : [{ host: 'oxygen11.com', core: true }, { host: 'mutqan.oxygen11.com', core: true }]
  for (const w of sites) out.push(`https://${w.host}/${w.core ? 'sitemap_index.xml' : 'wp-sitemap.xml'}`)
  return [...new Set(out)]
}

async function main(mode) {
  const at = await token(), H = { authorization: 'Bearer ' + at }
  if (mode !== 'status') await probe()
  const list = await (await fetch(API + '/sitemaps', { headers: H })).json()
  if (list.error) throw new Error('sitemaps.list: ' + list.error.message)
  const have = new Map((list.sitemap || []).map((s) => [s.path, s]))
  const done = [], errors = []
  if (mode !== 'status') {
    for (const u of wanted()) {
      const s = have.get(u)
      // resubmit what is missing, failed, or not read for 3 days (Google re-fetches a resubmitted sitemap soon)
      const stale = !s || s.errors > 0 || s.isPending === false && (!s.lastDownloaded || Date.now() - Date.parse(s.lastDownloaded) > 3 * 864e5)
      if (!stale) continue
      const r = await fetch(API + '/sitemaps/' + encodeURIComponent(u), { method: 'PUT', headers: H })
      if (r.ok) done.push(u); else errors.push(u + ' → ' + r.status)
      await new Promise((ok) => setTimeout(ok, 400))
    }
    // old entries that fail and are not part of the network any more (feeds, typos, retired hosts) are removed
    const W = new Set(wanted())
    for (const s of list.sitemap || []) {
      if (+s.errors > 0 && !W.has(s.path)) { const r = await fetch(API + '/sitemaps/' + encodeURIComponent(s.path), { method: 'DELETE', headers: H }); if (r.ok) done.push('removed ' + s.path) }
    }
  }
  const rows = (list.sitemap || []).map((s) => ({ path: s.path, read: s.lastDownloaded || '', errors: +s.errors || 0, warnings: +s.warnings || 0, pending: !!s.isPending, urls: (s.contents || []).reduce((n, c) => n + (+c.submitted || 0), 0) }))
  const ok = rows.filter((r) => r.read && !r.errors).length
  const rep = { date: new Date().toISOString().slice(0, 10), property: PROP, sitemaps: rows.length, readOk: ok, failing: rows.filter((r) => r.errors).map((r) => r.path), submittedNow: done, submitErrors: errors, urls: rows.reduce((n, r) => n + r.urls, 0) }
  const dir = path.join(ROOT, 'state'); fs.mkdirSync(dir, { recursive: true })
  fs.writeFileSync(path.join(dir, 'gsc.json'), JSON.stringify({ ...rep, rows }, null, 1))
  console.log(JSON.stringify(rep))
}

/**
 * Indexing check (owner order 2026-12-02): looks at the published articles' real index state with the URL Inspection API
 * (quota 2000/day per property — we use at most N a run, default 60), keeps the result in state/gsc-index.json,
 * and lists what is NOT indexed so the daily report can say it. Anything not indexed gets its blog's sitemap resubmitted
 * (done by main() above on the next run: a resubmitted sitemap is the supported way to ask Google to look again —
 * the Indexing API is for jobs / live streams only, so it is not used for blog posts).
 *   node blogger/api/gsc.js inspect [N]
 */
async function inspect(n) {
  const at = await token(), H = { authorization: 'Bearer ' + at, 'content-type': 'application/json' }
  const st = JSON.parse(fs.readFileSync(path.join(ROOT, 'state', 'published.json'), 'utf8'))
  const file = path.join(ROOT, 'state', 'gsc-index.json')
  const memo = (() => { try { return JSON.parse(fs.readFileSync(file, 'utf8')) } catch { return { urls: {} } } })()
  // new WordPress articles first (Ali 2027-01-02), then the blogs; blogspot.com addresses are outside this property and only waste the run
  const wp = []; for (const m of NEW_MAPS) { try { const x = await (await fetch(m, { signal: AbortSignal.timeout(20000) })).text(); wp.push(...[...x.matchAll(/<loc>([^<]+)<\/loc>/g)].map((k) => k[1].replace(/&#0?38;|&amp;/g, '&'))) } catch (e) { console.error(m + ': ' + e.message) } }
  const mine = (u) => /^https:\/\/([a-z0-9-]+\.)*oxygen11\.com\//i.test(u), W = new Set(wp)
  const urls = [...new Set([...wp, ...(st.log || []).flatMap((e) => (Array.isArray(e.published) ? e.published : []).map((p) => String(p.url || '').replace(/^http:/, 'https:')))])].filter(mine)
  // first: never checked; then the ones last seen not indexed (oldest check first); indexed ones are rechecked after 14 days
  const age = (u) => { const m = memo.urls[u]; return m ? Date.parse(m.checkedAt) : 0 }
  const due = urls.filter((u) => { const m = memo.urls[u]; return !m || (m.indexed ? Date.now() - age(u) > 14 * 864e5 : Date.now() - age(u) > 12 * 36e5) }).sort((a, b) => age(a) - age(b)); const half = due.filter((u) => W.has(u)).slice(0, Math.ceil(n * .7)); due.splice(0, due.length, ...half, ...due.filter((u) => !W.has(u)).slice(0, n - half.length))
  let ok = 0, fail = []
  const t0 = Date.now(); let stop = false
  const one = async (u) => {
    try {
      const r = await fetch('https://searchconsole.googleapis.com/v1/urlInspection/index:inspect', { method: 'POST', headers: H, signal: AbortSignal.timeout(40000), body: JSON.stringify({ inspectionUrl: u, siteUrl: PROP, languageCode: 'ar' }) })
      const j = await r.json()
      if (r.status === 429) { fail.push('quota 429 — stopped'); stop = true; return }
      if (!r.ok) { fail.push(u + ' → ' + r.status + ' ' + ((j.error && j.error.message) || '').slice(0, 80)); return }
      const x = (j.inspectionResult || {}).indexStatusResult || {}
      memo.urls[u] = { indexed: x.verdict === 'PASS', verdict: x.verdict || '', state: x.coverageState || '', lastCrawl: x.lastCrawlTime || '', robots: x.robotsTxtState || '', checkedAt: new Date().toISOString() }
      ok++
    } catch (e) { fail.push(u + ' → ' + e.message) }
    await new Promise((r) => setTimeout(r, 700))
  }
  // four at a time, and what was checked is always saved: stops by itself after 6 minutes
  const q = [...due]; await Promise.all([0, 1, 2, 3].map(async () => { while (q.length && !stop && Date.now() - t0 < 6 * 60e3) await one(q.shift()) }))
  const all = Object.values(memo.urls), idx = all.filter((m) => m.indexed).length
  const bad = Object.entries(memo.urls).filter(([, m]) => !m.indexed)
  const byState = bad.reduce((o, [, m]) => ((o[m.state || m.verdict || '?'] = (o[m.state || m.verdict || '?'] || 0) + 1), o), {})
  const wa = Object.entries(memo.urls).filter(([u]) => W.has(u)), wpSum = { urls: wp.length, checked: wa.length, indexed: wa.filter(([, m]) => m.indexed).length }
  memo.summary = { wp: wpSum, date: new Date().toISOString().slice(0, 10), published: urls.length, checked: all.length, indexed: idx, notIndexed: bad.length, byState, inspectedNow: ok, errors: fail.slice(0, 5) }
  fs.writeFileSync(file, JSON.stringify(memo, null, 1))
  console.log(JSON.stringify(memo.summary))
}

if (process.argv[2] === 'inspect') inspect(Math.min(300, Math.max(1, +process.argv[3] || 60))).catch((e) => { console.error(e.message); process.exit(1) })
else main(process.argv[2]).catch((e) => { console.error(e.message); process.exit(1) })
