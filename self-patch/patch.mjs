// «كلّم نفسك» على خط المكتب (علي 2026-12-29): الموقع بيبعت كلام المالك لنفسه، والمساعد بيرد بصلاحيات المالك.
// Tolerant anchors on the LIVE hub; any miss = exit 1, nothing uploaded.
import fs from 'node:fs'
const die = (m) => { console.error('PATCH-FAIL ' + m); process.exit(1) }
const S = '/work/src/server.js'
let s = fs.readFileSync(S, 'utf8')
if (s.includes("'POST /center/ask'")) { console.log('PATCH-OK (already)'); process.exit(0) }
if (!/^const assistant = createAssistant\(/m.test(s)) die('server: no assistant')
const an = "    if (route === 'POST /center/in') {"; if (!s.includes(an)) die('server: /center/in')
s = s.replace(an, fs.readFileSync('/patch/route.txt', 'utf8') + an)
fs.writeFileSync(S, s); console.log('PATCH-OK')
