// A draft enters the library only when title, length and similarity all pass.
const cfg = require('./config.json')
const norm = (t) => String(t || '').replace(/<[^>]+>/g, ' ').replace(/[ًٌٍَُِّْـ]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/[^\p{L}\p{N}]+/gu, ' ').trim()
const words = (t) => norm(t).split(' ').filter(Boolean)
const shingles = (t) => { const w = words(t), s = new Set(); for (let i = 0; i + 4 <= w.length; i++) s.add(w.slice(i, i + 4).join(' ')); return s }
const similarity = (a, b) => { const x = shingles(a), y = shingles(b); if (!x.size || !y.size) return 0; let n = 0; for (const k of x) if (y.has(k)) n++; return n / x.size }
const titleKey = (t) => norm(t).slice(0, 160)

// others = explanation html of drafts already accepted; seen = Set of used title keys;
// network = similarity (0..1) from the hub's article memory, or null when it did not answer (then the draft waits)
function check({ title, html }, { others = [], seen = new Set(), network = null, platform = 'blogger' } = {}) {
  const max = cfg.maxSimilarity[platform], reasons = []
  const count = words(html).length
  const local = others.reduce((m, o) => Math.max(m, similarity(html, o)), 0)
  if (seen.has(titleKey(title))) reasons.push('title used')
  if (count < cfg.minWords) reasons.push(`short: ${count} words`)
  if (local > max) reasons.push(`like another draft: ${Math.round(local * 100)}%`)
  if (network === null) reasons.push('network similarity not checked')
  else if (network > max) reasons.push(`like a published post: ${Math.round(network * 100)}%`)
  return { ok: !reasons.length, reasons, words: count, local, network }
}
module.exports = { check, similarity, titleKey, words }
