const assert = require('assert'), fs = require('fs'), os = require('os'), path = require('path')
process.env.DATA = fs.mkdtempSync(path.join(os.tmpdir(), 'd30-')); process.env.LEDGER = path.join(process.env.DATA, 'led.json'); fs.writeFileSync(process.env.LEDGER, '{"log":[],"titles_all":[]}')
const D = require('./day30'), ids = ['barq', 'jaleed', 'rabee', 'shamal', 'nadeem', 'marwa', 'aziz', 'ruqi', 'nooraltabreed', 'aseel', 'jood', 'nakheel', 'sahab', 'fakhama', 'nadaac', 'qimma']
let w = 0, posts = [], bad = 0
const deps = { gap: 0, ledger: process.env.LEDGER, owners: async () => ({ linked: 16, alive: 16, accounts: ids.map((x, i) => ({ key: 'a' + (i >> 1), blogs: [x] })) }), insert: async (b, t, h) => { posts.push([t, h]); return { url: 'http://x/' + posts.length, id: posts.length } },
  write: async () => ({ provider: 't', html: Array.from({ length: 1300 }, (_, i) => 'k' + w + 'x' + i).join(' ') + (w++ ? '' : '') }), sim: async (h) => { const n = +/k(\d+)x/.exec(h)[1]; return n % 9 === 4 ? .5 : (n % 28) / 100 } }
;(async () => {
  const day = Date.UTC(2027, 0, 1, 21), per = []
  for (let i = 0; i < 72; i++) { if (i % 24 === 0) per.push(posts.length); await D.tick({ ...deps, now: day + i * 3600e3 }) }
  per.push(posts.length); const n = per.slice(1).map((x, i) => x - per[i]); console.log('per day', n, 'written', w)
  assert.deepStrictEqual(n, [30, 30, 30]); assert.strictEqual(new Set(posts.map((p) => p[0])).size, 90)
  const c = (r) => posts.filter((p) => r.test(p[0])).length; console.log('tank', c(/خزانات (بمكة|مكة)/), 'clean', c(/تنظيف (منازل|شقق|فلل)/), 'core', c(/خرسانة/), 'move', c(/عفش|أثاث/), 'cold', c(/غرف (تبريد|تجميد)/)); assert.ok(!posts.some((p) => /خزانات (بمكة|مكة)|خرسانة/.test(p[0]) && /جدة/.test(p[0])))
  console.log(fs.readFileSync(path.join(process.env.DATA, 'reports/library.md'), 'utf8').split('\n').slice(0, 6).join('\n')); console.log(posts.filter((p) => /كور/.test(p[0]))[0][0])
})().catch((e) => { console.error(e); process.exit(1) })
