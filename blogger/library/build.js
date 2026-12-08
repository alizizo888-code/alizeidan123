// Writes the drafts into blogger/library/drafts — ONE AI request per article. Never publishes.
// node blogger/library/build.js   (does nothing unless config.enabled or LIBRARY_ENABLED=1)
const fs = require('fs'), path = require('path')
const cfg = require('./config.json'), { plans } = require('./plan'), F = require('./filter')
const OUT = path.join(__dirname, 'drafts')
const FP_URL = process.env.FP_URL || 'https://oxygen11.com/wp-json/mutqan/v1/fp'

async function networkSim(text) {
  try {
    const r = await fetch(FP_URL, { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify({ op: 'check', text }), signal: AbortSignal.timeout(20000) })
    const d = (await r.json()).data
    return d && typeof d.sim === 'number' ? d.sim : null
  } catch { return null }
}
function usedTitles() {
  let st = {}; try { st = JSON.parse(fs.readFileSync(process.env.LEDGER || path.join(__dirname, '..', 'state', 'published.json'), 'utf8')) } catch { /* none */ }
  return new Set([...(st.titles_all || []), ...(st.log || []).flatMap((l) => (Array.isArray(l.published) ? l.published : []).map((p) => F.titleKey(p && p.title)))])
}
async function main() {
  if (!cfg.enabled && process.env.LIBRARY_ENABLED !== '1') return console.log('library is off (feature flag)')
  const AI = require('../api/ai'), seen = usedTitles(), others = [], errors = []
  fs.mkdirSync(OUT, { recursive: true })
  for (const p of plans()) {
    const a = await AI.rewrite({ title: p.title, kind: p.kind, where: p.city, brand: p.brand, outline: p.outline, errors })
    if (!a) { console.log(p.n, 'no article (quota or rejected answer)'); continue }
    const res = F.check({ title: p.title, html: a.html }, { others, seen, network: await networkSim(a.html) })
    fs.writeFileSync(path.join(OUT, `${p.blog}-${p.n}.json`), JSON.stringify({ ...p, provider: a.provider, check: res, html: a.html }, null, 1))
    console.log(p.n, res.ok ? 'ok' : res.reasons.join(' · '), res.words, 'words', a.provider)
    if (res.ok) { others.push(a.html); seen.add(F.titleKey(p.title)) }
  }
  if (errors.length) console.log(errors.slice(0, 8).join('\n'))
}
if (require.main === module) main()
module.exports = { networkSim, usedTitles }
