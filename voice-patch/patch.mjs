// Adds the voice office assistant to the LIVE hub sources in /work (tolerant anchors; any miss = exit 1, nothing uploaded).
import fs from 'node:fs'
const die = (m) => { console.error('PATCH-FAIL ' + m); process.exit(1) }
const B = '/work/src/brain.js', S = '/work/src/server.js', P = '/work/package.json'
let b = fs.readFileSync(B, 'utf8')
if (!/async function room\(w, text\)/.test(b) || !/async function technician\(w, text\)/.test(b)) die('brain: room/technician not found')
if (!/room, technician \}/.test(b)) {
  const m = b.match(/\n  return \{ (onEvent[^}]*)\}\n\}\s*$/); if (!m) die('brain: return line')
  b = b.replace(m[0], '\n  return { ' + m[1].trim() + ', room, technician }\n}\n')
}
fs.writeFileSync(B, b)
let s = fs.readFileSync(S, 'utf8')
if (!s.includes("from './assistant.js'")) {
  const im = s.match(/^import \{ createBrain[^\n]*\n/m); if (!im) die('server: brain import'); s = s.replace(im[0], im[0] + "import { createAssistant } from './assistant.js'\n")
  const cb = s.match(/^const brain = createBrain\([^\n]*\n/m); if (!cb) die('server: createBrain'); s = s.replace(cb[0], cb[0] + 'const assistant = createAssistant({ brain, wp, store, log })\n')
  const ap = s.match(/^const api = \{\n/m); if (!ap) die('server: api table')
  s = s.replace(ap[0], ap[0] + fs.readFileSync('/patch/api.txt', 'utf8'))
  const ev = "    if (route === 'POST /wp/events') {"; if (!s.includes(ev)) die('server: /wp/events')
  s = s.replace(ev, fs.readFileSync('/patch/routes.txt', 'utf8') + ev)
}
fs.writeFileSync(S, s)
const p = JSON.parse(fs.readFileSync(P, 'utf8')); if (!p.scripts.test.includes('assistant.test')) p.scripts.test += ' && node --no-warnings test/assistant.test.mjs'; fs.writeFileSync(P, JSON.stringify(p, null, 2) + '\n')
console.log('PATCH-OK')
