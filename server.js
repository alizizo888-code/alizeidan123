// سيرفر الاتصالات (أكسجين): بيربط السنترال والمتصفح بالموظف الصوتي، والسيستم على oxygen11.com هو المتحكم.
import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import {createHash, createHmac, randomBytes, randomUUID, timingSafeEqual} from 'node:crypto';
import {WebSocketServer} from 'ws';
import {Call, upload} from './call.js';
import {decode, mp3, mu, unmu, Wide} from './audio.js';
import {writeLine, Ami} from './pbx.js';
import {openLive} from './live.js';
import {phrases} from './menu.js';
import {split as cutAll, status} from './brain.js';
import {lines, answers} from './bot.js';

const API = process.env.SITE_API || 'https://oxygen11.com/wp-json/mwc/v1', DATA = process.env.DATA_DIR || '/data', PBX = process.env.PBX_DIR || '/pbx', PORT = +(process.env.PORT || 8790), APORT = +(process.env.AUDIO_PORT || 9092), HPORT = +(process.env.PBX_HTTP || 9093), MAX = 6;
fs.mkdirSync(DATA + '/calls', {recursive: true}); fs.mkdirSync(PBX, {recursive: true});
const KF = DATA + '/key'; if (!fs.existsSync(KF)) fs.writeFileSync(KF, randomBytes(32).toString('hex'), {mode: 0o600}); const KEY = fs.readFileSync(KF, 'utf8').trim(), CODE = createHash('sha256').update('code|' + KEY).digest('hex').slice(0, 6).toUpperCase();
const log = (...a) => console.log(new Date().toISOString().slice(0, 19), ...a);
let station = null, cfg = null, active = new Set(), ami = null, lineSig = '';

async function site(path, body, tries = 1) {
  for (let i = 1; ; i++) { try { const r = await fetch(API + path, {method: 'POST', headers: {'Content-Type': 'application/json', 'X-CC-Key': KEY, 'User-Agent': 'OxygenCallCenter/1.0'}, body: JSON.stringify(body || {}), signal: AbortSignal.timeout(60000)}); const j = await r.json().catch(() => ({})); if (!r.ok) { const e = new Error(j.message || 'site ' + r.status); e.code = r.status; throw e; } return j; } catch (e) { if (i >= tries || (e.code && e.code < 500)) throw e; await new Promise(r => setTimeout(r, 4000 * i)); } }
}
async function refresh() {
  try { cfg = await site('/cc/cfg', {active: active.size, calls: [...active].filter(c => !c.done).map(c => ({uid: c.uid, from: c.from, kind: c.kind, test: c.test, at: Math.floor(c.at / 1000), why: c.human, held: !!c.held})), line: ami ? ami.state : '', clips: have(), brain: cfg ? status(cfg) : null, station: station ? 1 : 0}); await line(); warm(); }
  catch (e) { if (e.code === 401) { cfg = null; try { await site('/cc/hello', {key: KEY}); } catch (x) { log('hello', x.message); } log('مستني الموافقة من صفحة السنترال. الكود:', CODE); } else log('cfg', e.message); }
}
async function line() {
  const sig = JSON.stringify(cfg.line || null); if (sig === lineSig) return; lineSig = sig; const on = writeLine(PBX, cfg.line, {audio: APORT, http: HPORT}); log('الخط:', on ? 'اتكتبت إعداداته' : 'مفيش خط متوصل');
  if (on && !ami) { ami = new Ami(PBX, ev => { if (ev.Event === 'DTMFEnd' && ev.Direction === 'Received') for (const c of active) if (c.chan === ev.Channel) c.key(ev.Digit); }); ami.start(); } if (!on && ami) { ami.stop(); ami = null; }
}
const cache = new Map();
const tf = (t, v) => DATA + '/say-' + createHash('md5').update(v + '|' + t).digest('hex') + '.pcm', norm = s => String(s).replace(/[^\p{L}\p{N}]+/gu, ' ').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').trim();
const have = () => Object.keys(cfg?.texts || {}).filter(k => cache.has(k) || (cfg.clips?.[k] ? false : fs.existsSync(tf(cfg.texts[k], cfg.voice)))).length;
/** جملة بصوت الموظف من خدمة الصوت اللحظي، بتتعمل مرة وتتحفظ. لو قال كلام غير المكتوب ما بتتحفظش */
async function speak(t, v = cfg.voice) {
  const f = tf(t, v); if (fs.existsSync(f)) return fs.readFileSync(f); if (!cfg.key) return null; const A = []; let said = '', L, end; const over = new Promise((ok, no) => { end = ok; setTimeout(() => no(new Error('speak timeout')), 45000).unref(); });
  L = await openLive({url: cfg.liveUrl, key: cfg.key, models: cfg.models, voice: v, tools: false, prompt: 'أنت قارئ نصوص. كل رسالة بتوصلك هي نص عربي. اقراه بصوتك بالحرف وبهدوء، من أوله لآخره، من غير ما ترد عليه ولا تزود ولا تنقص كلمة.', on: {audio: b => A.push(b), interrupted: () => {}, said: (w, x) => { if (w === 'bot') said += x; }, turn: () => end(), closed: () => end(), tool: () => ({})}});
  over.catch(() => {}); try { L.text('اقرا النص ده بالحرف: ' + t); await over; await new Promise(r => setTimeout(r, 900)); } finally { L.close(); } const b = Buffer.concat(A), x = norm(t).split(' '), y = new Set(norm(said).split(' ')), hit = x.filter(w => y.has(w)).length / x.length; if (b.length < 24000) throw new Error('مفيش صوت'); if (hit < 0.6) throw new Error('قال كلام مختلف: ' + said.slice(0, 80)); fs.writeFileSync(f, b); log('صوت جاهز', Math.round(hit * 100) + '%', t.slice(0, 30)); return b;
}
let warming = false, coolUntil = 0; async function warm() { if (warming || !cfg || Date.now() < coolUntil) return; warming = true; let bad = 0; for (const t of cfg.hellos || []) if (!fs.existsSync(tf(t, cfg.voice))) try { await speak(t); } catch (e) { bad++; log('ترحيب', e.message); } for (const k of Object.keys(cfg.texts || {})) for (let i = 0; i < 2 && (!cache.has(k) || cache.get(k).u !== src(k)); i++) try { await clip(k); } catch (e) { bad++; log('صوت', k, e.message); } for (const t of FIX) if (!said.has(t)) try { await tts(t); } catch (e) { bad++; log('قايمة', e.message); if (bad > 3) break; } if (said.size && !warm.ok) { warm.ok = 1; log('جمل القايمة جاهزة', said.size); } let n = 0; for (const t of answers.flatMap(x => cutAll(x))) { if (n >= 3 || active.size || bad > 3) break; if (!fs.existsSync(DATA + '/menu-' + createHash('md5').update(t).digest('hex') + '.pcm')) { n++; try { await tts(t); } catch (e) { bad++; log('رد', e.message); } } }
  if (bad > 3) coolUntil = Date.now() + 10 * 60000; warming = false; }
/** جمل القايمة والتقييم: من استوديو الصوت على السيستم، ولو مش متاح بصوت الموظف الآلي. الجملة بتتعمل مرة واحدة */
const said = new Map(), FIX = new Set([...phrases(1, 1), ...lines]); const making = new Map(); function tts(t) { t = String(t).trim(); if (!making.has(t)) making.set(t, tts1(t).finally(() => making.delete(t))); return making.get(t); }
async function tts1(t) {
  if (said.has(t)) return said.get(t); const f = DATA + '/menu-' + createHash('md5').update(t).digest('hex') + '.pcm'; let b = null; if (fs.existsSync(f)) b = fs.readFileSync(f);
  else { try { const r = await site('/cc/say', {t}); if (r.url) { const x = await fetch(r.url, {signal: AbortSignal.timeout(20000)}); if (x.ok) b = await decode(Buffer.from(await x.arrayBuffer())); } } catch (e) { log('say', e.message); } if (!b || b.length < 9600) b = await speak(t); if (b) fs.writeFileSync(f, b); } if (b && FIX.has(t)) said.set(t, b); return b;
}
/** كلام العميل مكتوب */
async function stt(b8) { const f = DATA + '/stt-' + randomBytes(6).toString('hex'); fs.writeFileSync(f, b8); try { return (await site('/cc/hear', {b: (await mp3(f)).toString('base64')})).text || ''; } finally { fs.rmSync(f, {force: true}); } }
const src = k => cfg?.clips?.[k] || 'say:' + (cfg?.texts?.[k] || '');
async function clip(k) { const u = src(k); if (u === 'say:') return null; if (cache.get(k)?.u === u) return cache.get(k).b; if (u.startsWith('say:')) { const b = await speak(u.slice(4)); if (b) cache.set(k, {u, b}); return b; } if (cache.get(k)?.u === u) return cache.get(k).b; const f = DATA + '/clip-' + createHash('md5').update(u).digest('hex') + '.pcm'; let b; if (fs.existsSync(f)) b = fs.readFileSync(f); else { const r = await fetch(u, {signal: AbortSignal.timeout(20000)}); if (!r.ok) throw new Error('clip ' + r.status); b = await decode(Buffer.from(await r.arrayBuffer())); fs.writeFileSync(f, b); } cache.set(k, {u, b}); return b; }

/* ---------- 🔔 الرن على علي: أي مكالمة من زرار الموقع بترن، ولو العميل طلبه بترن تاني لحد ما حد يرد ---------- */
const watchers = new Set(), cast = o => { const s = JSON.stringify(o); for (const w of watchers) if (w.readyState === 1) w.send(s); };
const card = c => ({ev: 'ring', uid: c.uid, from: c.from || c.phone || '', name: c.cname || '', brand: c.brand || '', src: c.src || '', via: c.via || '', need: c.human ? 1 : 0, why: c.human || '', sec: Math.round((Date.now() - c.at) / 1000)});
const hush = c => { clearInterval(c.rt); c.rt = null; cast({ev: 'stop', uid: c.uid}); };
function ringNew(c) { cast(card(c)); site('/cc/ring', {uid: c.uid, kind: c.kind, vid: c.vid || '', test: c.test, from: c.from, st: 'new'}).catch(e => log('ring', e.message)); }
function ringNeed(c) {
  if (!(c.kind === 'site' || c.pure) || c.rt || c.joiner || c.done) return; let n = 0; c.io.event({ev: 'ringing'});
  const go = () => { if (c.done || c.joiner) return hush(c); if (n >= 4) { hush(c); c.io.event({ev: 'noans'}); c.tried = true; if (c.pure && !c.deal) site('/cc/sim', {sid: c.sid, st: 'transfer', why: c.human}, 2).catch(e => log('sim', e.message)); if (c.live && !c.held) c.live.text('[المسؤول ما رد على الرنة. اعتذر للعميل بجملة، وقل إنه يتصل به، وخذ اسمه ورقم جواله لو ما وصلوا، وكمّل طلبه.]'); return; }
    n++; cast(card(c)); site('/cc/ring', {uid: c.uid, kind: c.kind, vid: c.vid || '', test: c.test, from: c.from, st: 'need', n, why: c.human}).catch(e => log('ring', e.message)); }; c.rt = setInterval(go, +(process.env.RING_MS || 12000)); go();
}
function begin(o) {
  const c = new Call({move: why => { refresh(); if (c.pure && cfg.help && !c.deal) cast(card(c)); else ringNeed(c); return site('/cc/need', {uid: c.uid, kind: c.kind, from: c.from, test: c.test, sid: c.sid || '', inner: c.pure && (!cfg.help || c.deal) ? 1 : 0, why}, 2); }, cfg, site, clips: clip, tts, stt, data: DATA + '/calls', ...o}); active.add(c); setTimeout(refresh, 50);
  c.after = async (r, f) => { active.delete(c); hush(c); refresh(); log('خلصت', r.uid.slice(0, 6), r.kind, r.mode, r.dur + 'ث', r.err); fs.writeFileSync(f + '.json', JSON.stringify(r)); try { await upload((p, b) => site(p, b, 3), r, f); fs.unlinkSync(f + '.json'); } catch (e) { log('upload', e.message); } }; log('مكالمة', c.uid.slice(0, 6), c.kind, c.mode); return c;
}
/** اللي ما اترفعش وقتها بيترفع بعدين */
async function retry() { if (!cfg) return; const keep = new Set([...FIX, ...answers.flatMap(x => cutAll(x))].map(t => 'menu-' + createHash('md5').update(t).digest('hex') + '.pcm')); for (const f of fs.readdirSync(DATA)) if (/^(menu-|stt-)/.test(f) && !keep.has(f) && Date.now() - fs.statSync(DATA + '/' + f).mtimeMs > 2 * 864e5) fs.rmSync(DATA + '/' + f, {force: true});   // جمل اتقالت مرة في مكالمة
  for (const j of fs.readdirSync(DATA + '/calls').filter(x => x.endsWith('.json'))) { const f = DATA + '/calls/' + j; if (Date.now() - fs.statSync(f).mtimeMs < 60000) continue; const raw = f.slice(0, -5); try { if (fs.existsSync(raw)) await upload(site, JSON.parse(fs.readFileSync(f)), raw); fs.unlinkSync(f); } catch (e) { if (Date.now() - fs.statSync(f).mtimeMs > 3 * 864e5) { fs.rmSync(raw, {force: true}); fs.unlinkSync(f); } } } }

/* ---------- تصريح من السيستم: base64url(json).hmac ---------- */
const used = new Map();
function ticket(s) { const [p, h] = String(s || '').split('.'); if (!p || !h) return null; const x = createHmac('sha256', KEY).update(p).digest(), y = Buffer.from(h, 'hex'); if (x.length !== y.length || !timingSafeEqual(x, y)) return null; let j; try { j = JSON.parse(Buffer.from(p, 'base64url')); } catch { return null; } const now = Date.now() / 1000; for (const [k, e] of used) if (e < now) used.delete(k); if (!(j.exp > now) || !j.id || used.has(j.id)) return null; used.set(j.id, j.exp); return j; }

const srv = http.createServer(async (q, r) => {
  const end = (c, o) => { r.writeHead(c, {'Content-Type': 'application/json; charset=utf-8'}); r.end(JSON.stringify(o)); };
  if (q.method === 'GET' && q.url === '/health') return end(200, {ok: true, ready: !!cfg, calls: active.size});
  if (q.method === 'POST' && q.url === '/sim') { let b = ''; for await (const d of q) { b += d; if (b.length > 5000) return end(413, {}); } let t; try { t = ticket(JSON.parse(b).ticket); } catch { t = null; } if (!t || t.t !== 'sim' || !/^[a-f0-9]{16,40}$/.test(t.sid || '')) return end(403, {message: 'مش مسموح'}); return simOp(t, end); }
  if (q.method === 'POST' && q.url === '/dial') { let b = ''; for await (const d of q) { b += d; if (b.length > 5000) return end(413, {}); } let t; try { t = ticket(JSON.parse(b).ticket); } catch { t = null; } if (!t || t.t !== 'dial' || !cfg) return end(403, {message: 'مش مسموح'}); if (!ami || !ami.ok) return end(409, {message: 'مفيش خط تليفون متوصل بالسنترال'}); if (active.size >= MAX) return end(429, {message: 'كل الخطوط مشغولة'}); const id = randomBytes(8).toString('hex'); dials.set(id, t); setTimeout(() => dials.delete(id), 120000); ami.dial(t.to, id); return end(200, {ok: true}); }
  end(404, {});
});
/* ---------- وحدة الاستقبال المجانية: تليفون فيه الشريحة بيفتح، وجهاز جنبه (الصفحة) بيسمع ويتكلم ---------- */
const greetKey = () => cfg.sys === 2 ? 'menu' : cfg.open ? 'hello' : 'closed_sim';
function simOp(t, end) {
  const c = [...active].find(x => x.sid === t.sid) || (station && station.c), mine = c && !c.done && c.sid === t.sid;
  if (t.op === 'ready' && t.solo) { if (!cfg || !cfg.on) return end(409, {message: 'الرد الآلي مقفول'}); if (active.size >= MAX) return end(409, {message: 'كل الخطوط مشغولة'}); if (!cache.has(greetKey())) return end(409, {message: 'مش جاهز'}); return end(200, {ok: true}); }
  if (t.op === 'ready') { if (!cfg || !cfg.on) return end(409, {message: 'الرد الآلي مقفول'}); if (!station) return end(409, {message: 'وحدة الاستقبال مش فاتحة'}); if (c && !c.done) return end(409, {message: 'فيه مكالمة شغالة'}); if (active.size >= MAX || !cache.has(greetKey())) return end(409, {message: 'مش جاهز'}); return end(200, {ok: true}); }
  if (t.op === 'up') { if (!cfg || !station || (c && !c.done)) return end(409, {message: 'وحدة الاستقبال مش جاهزة'}); const s = station, tell = (st, why = '') => site('/cc/sim', {sid: t.sid, st, why}, 3); const n = s.c = begin({io: {rate: 16000, out: 24000, play: b => { if (s.w.readyState === 1) s.w.send(b); }, clear: () => s.ev({ev: 'clear'}), hangup: () => { tell('end').catch(e => log('sim', e.message)); s.ev({ev: 'idle'}); }, event: s.ev}, from: t.from || '', kind: 'sim', test: false}); n.sid = t.sid; n.run(); return end(200, {ok: true}); }
  if (!mine) return end(200, {ok: true, gone: true});
  if (t.op === 'down') c.finish('العميل قفل'); else if (t.op === 'take') c.hold(); else if (t.op === 'back') c.give(); end(200, {ok: true});
}
const dials = new Map(), gone = new Set(), wss = new WebSocketServer({noServer: true, maxPayload: 64 * 1024});
srv.on('upgrade', (q, s, h) => { if (q.url !== '/ws') return s.destroy(); wss.handleUpgrade(q, s, h, w => web(w)); });
function web(w) {
  let c = null, sim = null, st = null, jn = null, wt = null, mine = null, ear = null, guest = false, who = '', alive = true; const T = setTimeout(() => { if (!c) w.close(); }, 8000), ev = o => { if (w.readyState === 1) w.send(JSON.stringify(o)); };
  w.on('message', async (d, bin) => {
    if (wt) return;
    if (jn) { if (bin) { if (!jn.done && w.mu) jn.fromMate(mine, unmu(Buffer.from(d))); else if (!jn.done && d.length % 2 === 0) jn.fromMate(mine, Buffer.from(d)); return; } let j; try { j = JSON.parse(d.toString()); } catch { return; }
      const inn = jn.mates.has(mine); if (j.leave || (w.mu && j.bye)) { jn.dropMate(mine, true); return w.close(); }
      if (j.take && !jn.done && !inn) { if (jn.mates.size >= 5) return ev({ev: 'no', m: 'المكالمة فيها 5 بالفعل'}); if (jn.solo && jn.held && !jn.mates.size && !jn.lostT) return ev({ev: 'no', m: 'صاحب التليفون ماسك المكالمة دلوقتي'}); jn.ears.delete(ear); jn.by = who; ev({ev: 'join', rate: jn.io.rate}); jn.addMate(mine); hush(jn); refresh(); log('دخل المكالمة', jn.uid.slice(0, 6), guest ? 'ضيف' : 'الفريق', jn.mates.size); return; }
      if (guest) return; if (j.bye) jn.finish('الفريق قفل المكالمة'); else if (j.back && inn) { jn.dropMate(mine, true); jn.ears.add(ear); ev({ev: 'listen', rate: 8000}); refresh(); } else if (typeof j.tell === 'string' && j.tell.trim()) ev({ev: 'told', ok: jn.tell(j.tell.trim())}); return; }
    if (st) { if (bin) { if (st.c && !st.c.done && d.length % 2 === 0) st.c.audio(Buffer.from(d)); } else { let j; try { j = JSON.parse(d.toString()); } catch { return; } if (j.take && st.c && !st.c.done) st.c.hold(); if (j.bye && st.c && !st.c.done) st.c.finish('اتقفلت من وحدة الاستقبال'); } return; }
    if (bin) { if (c && c.mu) { if (c.link.w === w) c.audio(unmu(Buffer.from(d))); } else if (c && !sim && d.length % 2 === 0) c.audio(Buffer.from(d)); return; } let j; try { j = JSON.parse(d.toString()); } catch { return; }
    if (c && c.solo) { if (j.take) { for (const m of [...c.mates.keys()]) { m.ev({ev: 'out', m: 'صاحب التليفون أخد المكالمة'}); c.mates.delete(m); } clearTimeout(c.lostT); c.lostT = null; hush(c); c.hold(); } else if (j.back) c.tried = j.why === 'none', c.give(['none', 'left'].includes(j.why) ? j.why : ''); else if (j.bye) c.finish('اتقفلت من التليفون'); return; }
    if (c) { if (typeof j.key === 'string' && /^[0-9*#]$/.test(j.key)) c.key(j.key); if (typeof j.say === 'string' && c.kind === 'site') c.typed(j.say); if (j.phoned && c.kind === 'site' && !c.phonedAt) { c.phonedAt = 1; c.phoned(String(j.phoned).replace(/\D/g, '').slice(0, 10)); } if (j.bye) c.finish('العميل قفل'); if (c.kind === 'site' && j.human && !c.joiner && !c.done && Date.now() - (c.hAt || 0) > 5000) { c.hAt = Date.now(); const again = !!c.human; c.human = c.human || 'العميل ضغط زر «حوّلني للمسؤول»'; if (again) ringNeed(c); else c.move(c.human).catch(e => log('need', e.message)); if (c.live && !c.held) c.live.text('[العميل ضغط زر التحويل للمسؤول. قل له بجملة إنك ترن على المسؤول الآن ويبقى معك على الخط، واسأله عن اسمه ومشكلته لو ما قالهم.]'); }
      if (c.kind === 'site' && j.info && typeof j.info === 'object' && (c.infos = (c.infos || 0) + 1) < 20) { const nm = String(j.info.name || '').replace(/[^\p{L}\p{N} ]/gu, '').trim().slice(0, 40), g = []; if (nm) { c.cname = nm; g.push('اسمه ' + nm); } if (j.info.phone) { c.hasPhone = true; g.push('رقم جواله اتسجل'); } if (j.info.loc) { c.hasLoc = true; g.push('موقعه على الخريطة اتسجل'); } if (g.length && c.live && !c.held) c.live.text('[وصل من شاشة العميل: ' + g.join('، ') + '. اشكره بكلمة، وما تطلبش اللي وصل مرة ثانية.]'); } return; }
    if (typeof j.resume === 'string') {   // نت التليفون وقع ورجع: نفس المكالمة تكمل، واللي ما وصلش يتبعت
      clearTimeout(T); const x = [...active].find(x => x.link && x.link.k === j.resume && !x.done); if (!x) { ev(gone.has(j.resume) ? {ev: 'end'} : {ev: 'no', m: 'المكالمة خلصت'}); return w.close(); } clearTimeout(x.lost); const o = x.link.w; x.link.w = w; c = x; if (o !== w) o.terminate(); ev({ev: 'link', k: x.link.k, c: x.mu ? 'u16' : '', again: 1}); for (const b of x.link.q.splice(0)) w.send(b); log('التليفون رجع', x.uid.slice(0, 6)); return;
    }
    const t = ticket(j.ticket); if (t && t.t === 'station') { clearTimeout(T); if (station) { const o = station; station = null; o.ev({ev: 'gone'}); if (o.c && !o.c.done) o.c.finish('وحدة استقبال تانية اتفتحت'); o.w.close(); } st = station = {w, ev, c: null, who: t.who}; log('وحدة الاستقبال فتحت'); w.on('pong', () => { alive = true; }); st.iv = setInterval(() => { if (!alive) return w.terminate(); alive = false; w.ping(); }, 15000); ev({ev: 'station'}); refresh(); return; }
    if (t && t.t === 'watch') { clearTimeout(T); wt = w; watchers.add(w); w.on('pong', () => { alive = true; }); w.iv = setInterval(() => { if (!alive) return w.terminate(); alive = false; w.ping(); }, 20000); ev({ev: 'watch'}); for (const x of active) if ((x.kind === 'site' || x.pure) && !x.done && !x.joiner && x.human) ev(card(x)); return; }
    if (t && t.t === 'join') {
      clearTimeout(T); const L = [...active].filter(x => !x.done), k = t.uid ? L.find(x => x.uid === t.uid) : L.find(x => x.human && !x.joiner) || L[0]; if (!k) { ev({ev: 'no', m: 'المكالمة خلصت'}); return w.close(); } jn = k; who = t.who; guest = !!t.guest; mine = {who, guest, ev, send: b => { if (w.readyState === 1) w.send(b); }};
      let q = [], n = 0; ear = b => { q.push(b); n += b.length; if (n >= 960) { mine.send(Buffer.concat(q)); q = []; n = 0; } }; const e0 = k.io.event; k.io.event = o => { e0(o); if (w.readyState !== 1) return; if (o.ev === 'end' || (!guest && ['text', 'tool', 'price', 'held', 'back', 'mate', 'mateback'].includes(o.ev))) ev(o); };
      w.iv = setInterval(() => ev({ev: 'tk'}), 2500); if (!guest) k.ears.add(ear); ev({ev: 'listen', rate: 8000, from: guest ? '' : k.from, why: k.human, turns: guest ? [] : k.turns.slice(-20).map(({w, t}) => ({w, t}))}); return; }
    if (t && t.t === 'solo' && t.bridge) {   // عميل الموقع طلب حد: التليفون اتصل بخط من خطوطنا، وده صوته. بيدخل المكالمة زي أي حد من الفريق
      clearTimeout(T); const k = [...active].find(x => x.uid === t.bridge && !x.done); if (!k || k.joiner) { ev({ev: 'end'}); return w.close(); } jn = k; who = t.who || 'الدعم الفني'; guest = true; w.mu = true; mine = {who, guest, ev: o => { if (o.ev === 'end') ev(o); }, send: b => { if (w.readyState === 1) w.send(mu(b)); }}; ear = () => {};
      const e0 = k.io.event; k.io.event = o => { e0(o); if (o.ev === 'end') ev(o); }; w.iv = setInterval(() => { if (w.readyState === 1) w.ping(); }, 1500); k.by = who; k.addMate(mine); hush(k); refresh(); ev({ev: 'start'}); log('دخل المكالمة', k.uid.slice(0, 6), 'من خط تاني'); return;
    }
    if (t && t.t === 'solo' && /^[a-f0-9]{16,40}$/.test(t.sid || '')) {   // تليفون واحد بيعمل كل حاجة: سماعته ومايكه
      clearTimeout(T); if (!cfg || active.size >= MAX) { ev({ev: 'no', m: 'مش جاهز'}); return w.close(); } const tell = () => site('/cc/sim', {sid: t.sid, st: 'end'}, 3).catch(e => log('sim', e.message));
      c = begin({io: {rate: 16000, out: 24000, play: b => { if (w.readyState === 1) w.send(b); }, clear: () => ev({ev: 'clear'}), hangup: () => { tell(); setTimeout(() => w.close(), 600); }, event: ev}, from: t.from || '', kind: 'sim', test: !!t.test, mode: t.mode || '', dir: ['rate', 'deal'].includes(t.mode) ? 'out' : 'in', about: t.about || '', deal: t.mode === 'deal' ? String(t.deal || '') : ''}); c.ready = x => { const f = tf(x, cfg.voice); return fs.existsSync(f) ? fs.readFileSync(f) : null; }; c.sid = t.sid; c.solo = true; c.pure = !!t.line;
      if (c.pure && j.c === 'u16') { const l = c.link = {w, k: randomBytes(24).toString('hex'), q: []}, f = new Wide(), put = (b, keep) => { if (l.w.readyState === 1) l.w.send(b); else if (keep && l.q.length < 400) l.q.push(b); }; c.mu = true; c.io.play = b => put(mu(f.run(b)), true); c.io.clear = () => { l.q = []; put(JSON.stringify({ev: 'clear'})); }; c.io.event = o => { if (o.ev === 'end') { gone.add(l.k); setTimeout(() => gone.delete(l.k), 60000); } put(JSON.stringify(o), ['start', 'held', 'back', 'end'].includes(o.ev)); }; c.io.hangup = () => { tell(); setTimeout(() => l.w.close(), 600); }; l.iv = setInterval(() => { if (c.done) return clearInterval(l.iv); if (l.w.readyState === 1) l.w.ping(); }, 1500); ev({ev: 'link', k: l.k, c: 'u16'}); }
      c.run(); return;
    }
    if (!t || t.t !== 'web') { ev({ev: 'no', m: 'التصريح انتهى، افتح المكالمة تاني'}); return w.close(); } if (!cfg) { ev({ev: 'no', m: 'السيرفر لسه ما اتربطش'}); return w.close(); } if (active.size >= MAX) { ev({ev: 'no', m: 'كل الخطوط مشغولة'}); return w.close(); } clearTimeout(T);
    c = begin({io: {rate: 16000, out: 24000, play: b => { if (w.readyState === 1) w.send(b); }, clear: () => ev({ev: 'clear'}), hangup: () => setTimeout(() => w.close(), 300), event: ev}, from: t.from || '', kind: t.site ? 'site' : 'web', test: t.test !== false, mode: t.mode || '', who: t.who || ''}); c.vid = t.vid || ''; c.brand = String(t.brand || '').slice(0, 30); c.src = String(t.src || '').slice(0, 90); c.via = String(t.via || '').slice(0, 200); if (c.kind === 'site' && !c.test) ringNew(c);
    if (c.kind === 'site' && j.r) {   // نت العميل وقع ورجع: نفس المكالمة بتكمل
      const l = c.link = {w, k: randomBytes(24).toString('hex'), q: []}, put = b => { if (l.w.readyState === 1) l.w.send(b); }; c.io.play = put; c.io.clear = () => put('{"ev":"clear"}'); c.io.hangup = () => setTimeout(() => l.w.close(), 300);
      c.io.event = o => { if (o.ev === 'end') { gone.add(l.k); setTimeout(() => gone.delete(l.k), 60000); } const b = JSON.stringify(o); if (l.w.readyState === 1) l.w.send(b); else if (o.ev !== 'end' && l.q.length < 60) l.q.push(b); }; l.iv = setInterval(() => { if (c.done) return clearInterval(l.iv); put('{"ev":"tk"}'); }, 2000); ev({ev: 'link', k: l.k});
    }
    c.brain = ['talk', 'bot'].includes(t.brain) ? t.brain : ''; if (t.sim) sim = simulate(c, t.sim); c.run();
  });
  w.on('close', () => { clearTimeout(T); if (wt) { clearInterval(w.iv); watchers.delete(w); return; } if (jn) { clearInterval(w.iv); jn.ears.delete(ear); jn.dropMate(mine, false); return; } if (st) { clearInterval(st.iv); if (st.c && !st.c.done) st.c.finish('وحدة الاستقبال اتقفلت'); if (station === st) { station = null; log('وحدة الاستقبال قفلت'); refresh(); } return; } if (sim) clearInterval(sim); if (c && c.link) { if (c.link.w === w && !c.done) { clearTimeout(c.lost); c.lost = setTimeout(() => c.finish(c.kind === 'site' ? 'نت العميل قطع' : 'نت التليفون قطع'), +(process.env.NET_MS || 25000)); } return; } if (c) c.finish('العميل قفل'); }); w.on('error', () => {});
}
/** عميل تجريبي: جمل صوتية جاهزة بتتقال لما الموظف يسكت، بنفس طريق صوت العميل */
function simulate(c, urls) {
  let q = [], buf = Buffer.alloc(0), quiet = 0, sent = 0; (async () => { for (const u of urls.slice(0, 6)) { try { if (/^key:/.test(u)) { q.push(u); continue; } const b = /^say:/.test(u) ? await speak(u.slice(4), 'Puck') : await decode(Buffer.from(await (await fetch(u)).arrayBuffer())); if (!b) continue; const n = Math.floor(b.length / 6), o = Buffer.alloc(n * 4); for (let i = 0; i < n; i++) { const a = b.readInt16LE(i * 6), d = b.readInt16LE(i * 6 + 2), e = b.readInt16LE(i * 6 + 4); o.writeInt16LE(a, i * 4); o.writeInt16LE((d + e) >> 1, i * 4 + 2); } q.push(o); } catch (e) { log('sim', e.message); } } })();
  return setInterval(() => { if (c.done) return; if (!buf.length) { quiet = c.outLen ? 0 : quiet + 1; const ready = c.mode === 'closed' ? true : c.listen; if (q.length && ready && quiet > 75 && (c.mode === 'closed' || !sent || c.pushAt > sent)) {   // بيستنى رد الموظف الأول
      const x = q.shift(); if (typeof x === 'string') c.key(x.slice(4)); else { buf = x; sent = Date.now() + x.length / 32; } quiet = 0; } } const f = buf.subarray(0, 640); buf = buf.subarray(f.length); c.audio(f.length === 640 ? Buffer.from(f) : Buffer.concat([f, Buffer.alloc(640 - f.length)])); }, 20);
}
/* ---------- السنترال (Asterisk): بيسجل المكالمة، وبعدها يفتح الصوت ---------- */
const waiting = new Map();
http.createServer((q, r) => {
  const u = new URL(q.url, 'http://x'), id = randomUUID(); if (u.pathname !== '/start') { r.writeHead(404); return r.end(); } const d = dials.get(u.searchParams.get('dial') || ''), from = d ? d.to : (u.searchParams.get('from') || '').replace(/[^\d+]/g, '').slice(0, 20);
  if (!cfg || !cfg.on && !d || active.size >= MAX || !cache.has(d ? 'hello_out' : cfg.open ? 'hello' : 'closed')) { r.end('busy'); return; }   // من غير جملة «المكالمة مسجلة» السنترال ما بيردش
  waiting.set(id, {from, chan: u.searchParams.get('chan') || '', d}); setTimeout(() => waiting.delete(id), 20000); r.end(id);
}).listen(HPORT, process.env.PBX_BIND || '0.0.0.0');
net.createServer(s => {
  let b = Buffer.alloc(0), c = null; s.setNoDelay(true); const fr = (k, d) => { const h = Buffer.alloc(3); h[0] = k; h.writeUInt16BE(d.length, 1); if (!s.destroyed) s.write(Buffer.concat([h, d])); };
  s.on('data', d => { b = Buffer.concat([b, d]); while (b.length >= 3) { const n = b.readUInt16BE(1); if (b.length < 3 + n) break; const k = b[0], p = b.subarray(3, 3 + n); b = b.subarray(3 + n);
    if (k === 1 && !c) { const x = p.toString('hex'), id = [x.slice(0, 8), x.slice(8, 12), x.slice(12, 16), x.slice(16, 20), x.slice(20)].join('-'), w = waiting.get(id); waiting.delete(id); if (!w || !cfg) return s.destroy(); c = begin({io: {rate: 8000, out: 8000, play: a => fr(0x10, a), clear: () => {}, hangup: () => { fr(0, Buffer.alloc(0)); setTimeout(() => s.end(), 200); }, event: () => {}}, from: w.from, kind: 'sip', dir: w.d ? 'out' : 'in', mode: w.d ? 'ai' : '', about: w.d?.about || '', who: w.d?.who || ''}); c.chan = w.chan; c.run(); }
    else if (k === 0x10 && c) c.audio(Buffer.from(p)); else if (k === 3 && c) c.key(p.toString()); else if (k === 0 && c) c.finish('العميل قفل'); } });
  s.on('close', () => { if (c) c.finish('العميل قفل'); }); s.on('error', () => {});
}).listen(APORT, process.env.PBX_BIND || '0.0.0.0');

srv.listen(PORT, () => log('شغال على', PORT)); await refresh(); setInterval(refresh, 30000); setInterval(retry, 60000);
process.on('unhandledRejection', e => log('خطأ', String(e && e.stack || e).slice(0, 400)));
process.on('SIGTERM', async () => { for (const c of [...active]) await c.finish('السيرفر بيعيد التشغيل'); process.exit(0); });
/* فحص مؤقت: هل ضغطات الأرقام موجودة في صوت العميل؟ */
setTimeout(async () => { try {
  const F = [697, 770, 852, 941, 1209, 1336, 1477], PAD = ['123', '456', '789', '*0#'], {ids} = await site('/cc/dbg', {}); log('dbg ids', ids.join());
  for (const id of ids) { const {b} = await site('/cc/dbg', {id}); if (!b) continue; const p = await decode(Buffer.from(b, 'base64')), n = Math.floor(p.length / 6), x = new Float64Array(n); for (let i = 0; i < n; i++) x[i] = (p.readInt16LE(i * 6) + p.readInt16LE(i * 6 + 2) + p.readInt16LE(i * 6 + 4)) / 3; const N = 400, H = [];
    for (let s = 0; s + N < n; s += 200) { let e = 0; for (let i = 0; i < N; i++) e += x[s + i] ** 2; const q = F.map(hz => { const k = 2 * Math.cos(2 * Math.PI * hz / 8000); let a = 0, c = 0; for (let i = 0; i < N; i++) { const v = x[s + i] + k * a - c; c = a; a = v; } return (a * a + c * c - k * a * c) * 2 / N / (e || 1); }); const l = q.slice(0, 4), h = q.slice(4), i = l.indexOf(Math.max(...l)), j = h.indexOf(Math.max(...h)); if (e / N > 400 && l[i] > 0.12 && h[j] > 0.12 && l[i] + h[j] > 0.45) H.push((s / 8000).toFixed(2) + ':' + PAD[i][j] + ':' + l[i].toFixed(2) + '+' + h[j].toFixed(2) + ':' + Math.round(Math.sqrt(e / N))); }
    site('/cc/dbg', {log: [id, (n / 8000).toFixed(0) + 's', H.length, H.slice(0, 220).join(' ')].join(' ')}); }
} catch (e) { site('/cc/dbg', {log: 'err ' + e.message}).catch(() => {}); } }, 25000);
