// Pool of Google accounts managed from the desk page «حسابات جوجل» (owner 2026-12-02). No secret lives in this repo:
// the server pulls the pool over a signed call (HMAC-SHA256 of the body, key GACCOUNTS_SECRET) and keeps it in $DATA/pool.json
// (the VPS volume, never committed). A blog whose host is listed under an account's «sites» is written with THAT account's key;
// every other blog keeps the old BLOGGER_REFRESH_TOKEN[_n] rules. One account's failure is reported back (the owner gets a push)
// and only that account stops.
// CLI: node api/pool.js pull   → refresh the file (exit 0 even when unreachable: the last copy keeps working)
const fs = require('fs'), path = require('path'), crypto = require('crypto')
const FILE = process.env.POOL_FILE || path.join(process.env.DATA || '/data', 'pool.json')
let cache = null
function load() { if (cache) return cache; try { cache = JSON.parse(fs.readFileSync(FILE, 'utf8')) } catch { cache = { accounts: [] } } return cache }
async function call(body) {
  const url = process.env.GACCOUNTS_URL, key = process.env.GACCOUNTS_SECRET
  if (!url || !key) throw new Error('GACCOUNTS_URL / GACCOUNTS_SECRET not set')
  const raw = JSON.stringify({ ts: Math.floor(Date.now() / 1000), ...body })
  const r = await fetch(url, { method: 'POST', headers: { 'content-type': 'application/json', 'x-mutqan-signature': crypto.createHmac('sha256', key).update(raw).digest('hex') }, body: raw })
  const j = await r.json().catch(() => ({})); if (!r.ok) throw new Error('pool ' + r.status + ' ' + ((j.error && j.error.message) || ''))
  return j.data
}
async function pull() {
  const d = await call({ op: 'pull' })
  fs.mkdirSync(path.dirname(FILE), { recursive: true }); fs.writeFileSync(FILE, JSON.stringify(d), { mode: 0o600 }); cache = d
  return (d.accounts || []).length
}
async function report(id, status, error) { try { await call({ op: 'report', id, status, error: String(error || '').slice(0, 200) }) } catch (e) { console.log('pool report failed:', e.message) } }
/** the pool account that owns this host (exact match of «sites»), or null */
function forHost(host) { const h = String(host || '').toLowerCase(); return load().accounts.find((a) => (a.sites || []).some((s) => String(s).toLowerCase() === h)) || null }
const client = () => { const p = load(); return { id: p.client_id || process.env.BLOGGER_CLIENT_ID, secret: p.client_secret || process.env.BLOGGER_CLIENT_SECRET } }
/** the desk's distribution settings (sites per Gmail, each site's daily limit) */
const cfg = () => load().cfg || {}
/** position of the account that owns this host in today's rotation (the desk lists the leading account first); 99 = none */
function rank(host) { const a = forHost(host); return a ? load().accounts.indexOf(a) : 99 }
/** free AI keys kept in the desk vault join the ones from the environment (comma-separated, no duplicates) */
function applyAi() { const ai = load().ai || {}; for (const k of Object.keys(ai)) process.env[k] = [...new Set([...String(process.env[k] || '').split(','), ...String(ai[k]).split(',')].map((x) => x.trim()).filter(Boolean))].join(',') }
/** The server's picture for the desk and the 23:55 report: per account its sites and today's posts, who is new, who is down. */
function summary(date) {
  const D = process.env.DATA || '/data', seenF = path.join(D, 'pool-seen.json')
  let st = {}; try { st = JSON.parse(fs.readFileSync(path.join(D, 'published.json'), 'utf8')) } catch { try { st = JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'state', 'published.json'), 'utf8')) } catch { /* none */ } }
  const net = (() => { try { return JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'network.json'), 'utf8')) } catch { return [] } })()
  const hostOf = Object.fromEntries(net.map((b) => [b.id, b.host]))
  const day = date || new Date(Date.now() + 3 * 3600e3).toISOString().slice(0, 10)
  const log = (st.log || []).filter((e) => e.date === day), pubs = log.flatMap((e) => (Array.isArray(e.published) ? e.published : []))
  const skipped = log.reduce((n, e) => n + (e.skipped || []).length, 0), errors = [...new Set(log.flatMap((e) => e.errors || []).filter((x) => !/^ai /.test(x)))].slice(0, 6)
  let seen = []; try { seen = JSON.parse(fs.readFileSync(seenF, 'utf8')) } catch { /* first run */ }
  const accounts = load().accounts.map((a) => {
    const mine = pubs.filter((p) => { const h = String(hostOf[p.brand] || '').toLowerCase(); return (a.sites || []).some((s) => String(s).toLowerCase() === h) })
    return { id: a.id, label: a.label || '', email: a.email || '', sites: (a.sites || []).length, today: mine.length, status: (a.sites || []).length ? (mine.length ? 'يعمل' : 'مُسنَد — لم ينشر بعد') : 'بدون مواقع' }
  })
  const newAccounts = load().accounts.filter((a) => !seen.includes(a.id)).map((a) => a.id)
  return { accounts, newAccounts, posts: pubs.length, skipped, errors, _seenF: seenF, _ids: load().accounts.map((a) => a.id) }
}
const markSeen = (sum) => { try { fs.writeFileSync(sum._seenF, JSON.stringify(sum._ids)) } catch { /* ignore */ } }
async function ack(run) { const s = summary(); const { _seenF, _ids, ...clean } = s; await call({ op: 'ack', run: run || 0, summary: clean }); markSeen(s); return s }
/** Every 5 minutes: did the desk change (new Gmail, settings, a site moved) or press «حفظ وتنشيط»? Prints RUN when a pass is due now. */
async function watch() {
  const D = process.env.DATA || '/data', F = path.join(D, 'pool-rev.json')
  let prev = {}; try { prev = JSON.parse(fs.readFileSync(F, 'utf8')) } catch { /* first */ }
  const d = await call({ op: 'pull' }); fs.mkdirSync(D, { recursive: true }); fs.writeFileSync(path.join(D, 'pool.json'), JSON.stringify(d), { mode: 0o600 }); cache = d
  const due = (d.rev && d.rev !== prev.rev) || (Number(d.run) > Number(prev.run || 0))
  fs.writeFileSync(F, JSON.stringify({ rev: d.rev, run: d.run || 0 }))
  if (!due) { if (!prev.rev) await ack(0); return 'idle' }
  await reportHosts(); await ack(d.run || 0)
  return 'RUN'
}
module.exports = { pull, summary, ack, watch, report, forHost, cfg, rank, applyAi, client, all: () => load().accounts, _reset: () => { cache = null } }
if (require.main === module && process.argv[2] === 'pull') pull().then((n) => console.log('pool: ' + n + ' accounts')).catch((e) => { console.log('pool: not refreshed — ' + e.message) })

/** Tell the desk which blogs exist and how busy they are, so it can recommend the account for each (signed). */
async function reportHosts() {
  try {
    const net = JSON.parse(fs.readFileSync(path.join(__dirname, '..', 'network.json'), 'utf8'))
    let led = {}; try { led = JSON.parse(fs.readFileSync(path.join(process.env.DATA || '/data', 'ledger.json'), 'utf8')) } catch { /* no ledger */ }
    const hosts = net.filter((b) => b.host).map((b) => ({ host: b.host, posts: Number((led.posts && led.posts[b.id]) || (led[b.id] && led[b.id].posts) || 0), active: !!b.blog_id }))
    await call({ op: 'hosts', hosts })
  } catch (e) { console.log('pool hosts not reported:', e.message) }
}
module.exports.reportHosts = reportHosts
if (require.main === module && process.argv[2] === 'hosts') reportHosts()
if (require.main === module && process.argv[2] === 'watch') watch().then((r) => console.log(r)).catch((e) => console.log('watch: ' + e.message))
if (require.main === module && process.argv[2] === 'ack') ack(0).then(() => console.log('acked')).catch((e) => console.log('ack: ' + e.message))
