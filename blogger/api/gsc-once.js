// 2027-01-02: the container's loop.sh in memory only talks to Search Console at 04 UTC. This sends the maps and checks the
// WordPress URLs right after a code change: once per VERSION. Results go to /data, where the hourly run saves them to GitHub.
const fs = require('fs'), path = require('path'), { spawnSync } = require('child_process')
const VERSION = '2027-01-02a'
module.exports = function once(DATA) {
  const mark = path.join(DATA, 'gsc-once'); try { if (fs.readFileSync(mark, 'utf8') === VERSION) return } catch {}
  if (!process.env.BLOGGER_CLIENT_ID) return
  fs.writeFileSync(mark, VERSION)
  const st = path.join(__dirname, '..', 'state'), g = path.join(__dirname, 'gsc.js'); fs.mkdirSync(st, { recursive: true })
  const cp = (a, b) => { try { fs.copyFileSync(a, b) } catch {} }
  for (const [args, f] of [[[], 'gsc.json'], [['inspect', '150'], 'gsc-index.json']]) {
    cp(path.join(DATA, f), path.join(st, f))
    const r = spawnSync('node', [g, ...args], { encoding: 'utf8', timeout: 8 * 60e3 })
    if (r.status === 0) cp(path.join(st, f), path.join(DATA, f))
    console.log('gsc-once ' + (args[0] || 'submit') + ': ' + (r.status === 0 ? 'ok ' : 'failed ') + String(r.stdout || '').slice(-700) + String(r.stderr || '').slice(-300))
  }
}
