// Adds the Kapso line to the LIVE hub (after patch.mjs). Exact anchors seen in the live bundle; any miss = exit 1.
import fs from 'node:fs'
const W = process.env.WORK || '/work'
const die = (m) => { console.error('KAPSO-PATCH-FAIL ' + m); process.exit(1) }
const S = W + '/src/server.js'
let s = fs.readFileSync(S, 'utf8')
if (s.includes("from './kapso.js'")) { console.log('KAPSO-PATCH-OK (already)'); process.exit(0) }
const rep = (a, b, what) => { if (!s.includes(a)) die(what); s = s.replace(a, b) }
rep("import { createAssistant } from './assistant.js'\n", "import { createAssistant } from './assistant.js'\nimport { createKapso, isKapso } from './kapso.js'\n", 'import')
const ca = s.match(/^const assistant = createAssistant\([^\n]*\n/m); if (!ca) die('assistant line')
s = s.replace(ca[0], ca[0] + "// Kapso (official WhatsApp through kapso.ai): one more line; its customers go into the same brain\nconst kapso = createKapso({ store, log, inbound: (m) => { const pk = pkey(m.phone); if (pk) { const c0 = store.chat(pk); if (!c0 || c0.line !== m.line) store.touchChat(pk, { phone: intl(m.phone), line: m.line, ...(m.name && !c0?.name ? { name: m.name } : {}) }) } return brain.inbound(m) } })\n")
rep("let lineId = isCenter(row.line) ? row.line :", "let lineId = (isCenter(row.line) || isKapso(row.line)) ? row.line :", 'pump lineId')
rep("      if (isCenter(lineId)) {\n        if (!CENTER_URL || !CENTER_KEY || busy.has(lineId)) continue", "      if (isCenter(lineId) || isKapso(lineId)) {\n        if ((!isKapso(lineId) && (!CENTER_URL || !CENTER_KEY)) || busy.has(lineId)) continue", 'pump center branch')
// the line above ends without «;»: a line starting with «(» would call it, so the sender is picked into a name first
rep("centerSend({ ...row, line: lineId }).then((r) => {", "const sendVia = isKapso(lineId) ? kapso.send : centerSend\n        sendVia({ ...row, line: lineId }).then((r) => {", 'pump sender')
const route = `    // Kapso calls here when a customer writes to the official number (signed with the webhook's secret)
    if (route === 'POST /kapso/hook') {
      const raw = await body(req, 2 * 1024 * 1024)
      const r = kapso.hook(raw, req.headers)
      return json(res, r.status, r.body)
    }
    if (route === 'GET /kapso') {
      res.writeHead(200, { 'content-type': 'text/html; charset=utf-8', 'cache-control': 'no-store', 'x-frame-options': 'DENY', 'referrer-policy': 'no-referrer' })
      return res.end(fs.readFileSync(path.join(HERE, 'kapso.html')))
    }
`
rep("    if (route === 'POST /center/in') {", route + "    if (route === 'POST /center/in') {", 'center/in route')
const ap = s.match(/^const api = \{\n/m); if (!ap) die('api table')
s = s.replace(ap[0], ap[0] + "  'GET /api/kapso': () => kapso.status(),\n  'POST /api/kapso': (b) => kapso.configure(b || {}),\n")
fs.writeFileSync(S, s)
const P = W + '/package.json'; const p = JSON.parse(fs.readFileSync(P, 'utf8')); if (!p.scripts.test.includes('kapso.test')) p.scripts.test += ' && node --no-warnings test/kapso.test.mjs'; fs.writeFileSync(P, JSON.stringify(p, null, 2) + '\n')
console.log('KAPSO-PATCH-OK')
