// 🪜 سلّم البدايل للموظف الصوتي. كل درجة بتقف، اللي بعدها يمسك نفس المكالمة بنفس الكلام اللي فات:
//  1) Gemini Live بكل المفاتيح. 2) الكلام بالدور: سمع ← تفكير ← نطق، والتفكير من باقي الـAPI المجانية وبعدها كلود (حساب، والتاني). 3) الشات بوت الصوتي بتاعنا (bot.js) من غير أي API.
//  لو الصوت نفسه وقف: قايمة الأرقام المسجلة (menu.js)، وبعدها الصفارة.
import {createHash} from 'node:crypto';
import {down2, rms} from './audio.js';
import {Bot, DealBot} from './bot.js';
import {dealTools, openLive} from './live.js';
const wait = ms => new Promise(r => setTimeout(r, ms)), cool = new Map(), kid = k => createHash('sha256').update(String(k)).digest('hex').slice(0, 8), hot = id => (cool.get(id) || 0) > Date.now();
const rest = (id, e) => { const m = /429|quota|RESOURCE|exhaust|limit/i.test(e) ? 12 : /API.?key|1008|401|403|PERMISSION|UNAUTH/i.test(e) ? 360 : 1; cool.set(id, Date.now() + m * 60000 * +(process.env.COOL || 1)); };
const keysOf = c => [...new Set([c.key, ...(c.keys || [])].filter(Boolean))];
/** للشاشة: مين جاهز ومين مرتاح */
export const status = c => ({live: keysOf(c).length, rest: keysOf(c).filter(k => hot(kid(k))).length, think: hot('think') ? 0 : 1});
export const used = why => { if (why) console.log('[brain]', why); };

/** جلسة جاهزة من أعلى درجة شغالة. from: '' السلّم كله، 'talk' من غير Gemini Live، 'bot' الشات بوت بس */
export async function openBrain({cfg, from = '', prompt, on, site, stt, tts, call}) {
  if (from === '') {
    const K = keysOf(cfg); for (const key of K.filter(k => !hot(kid(k)))) { const t0 = Date.now(); try { const L = await openLive({url: cfg.liveUrl, key, models: cfg.models, voice: cfg.voice, prompt, tools: call?.dl ? dealTools(call.dl.items) : true, on: {...on, closed: r => { rest(kid(key), r || ''); on.closed(r); }}}); L.step = 'gemini'; return L; } catch (e) { rest(kid(key), e.message); console.log('[brain] gemini', K.indexOf(key) + 1 + '/' + K.length, String(e.message).slice(0, 120), Date.now() - t0 + 'ms'); } }
  }
  return new Talk({from, prompt, on, site, stt, tts, call});
}
const JSONR = `

أنت الآن بترد بالدور على كلام مكتوب من صوت العميل، وممكن يكون فيه أخطاء سماع. رجّع JSON بس: {"say":"اللي تقوله بصوتك: جملة أو جملتين قصار، من غير رموز ولا قوايم","act":"","args":{}}
act واحدة من: price (args: work من غسيل/تركيب/نقل/فك، type، qty، inner_only، lower، bid)، save_order (service، name، city، district، qty، time، details، phone)، send_whatsapp، need_human (why)، came_from (place)، end_call، أو فاضي.
قبل أي سعر نادِ price، ونتيجته بترجع لك قبل ما تتكلم. ما تقولش إن الطلب اتسجل إلا بعد نتيجة save_order. بعد الوداع نادِ end_call.`;
const ACTS = ['price', 'save_order', 'send_whatsapp', 'need_human', 'came_from', 'end_call'], FILL = ['لحظة من فضلك.', 'ثواني معي.', 'تمام، أشيك لك.'];
/** بيشتغل زي جلسة Live بالظبط (audio / text / close)، بس السمع والتفكير والنطق كل واحد لوحده */
class Talk {
  constructor({from, prompt, on, site, stt, tts, call}) {
    Object.assign(this, {prompt, on, site, stt, tts, call}); this.step = from === 'bot' ? 'bot' : 'talk'; this.only = from === 'bot'; this.model = from === 'bot' ? 'الشات بوت' : 'API'; if (!call.bot) { call.bot = call.dl ? new DealBot(call.dl) : new Bot({phone: call.from, site: call.kind === 'site'}); for (const x of call.turns) if (x.w === 'cust') try { call.bot.turn(x.t); } catch { /* كلام قديم */ } } this.bot = call.bot; if (call.lastPrice && !this.bot.price) this.bot.price = call.lastPrice; if (call.order) this.bot.saved = true; this.run = 0; this.dead = false; this.buf = []; this.pre = []; this.loud = this.hush = 0; this.fill = 0; this.mute = 0; this.slow = 0; this.q = Promise.resolve(); this.log = [];
  }
  close() { this.dead = true; this.run++; }
  audio(b, rate) {
    if (this.dead) return; const x = rate === 16000 ? down2(b) : b, ms = x.length / 16, l = rms(x) > 420; if (l) { this.loud += ms; this.hush = 0; } else if (this.loud) { this.hush += ms; if (!this.on1 && this.hush > 250) { this.loud = 0; this.hush = 0; } }
    if (this.loud > (this.call.outLen ? 320 : 160) && !this.on1) { this.on1 = true; this.buf = [...this.pre]; if (this.call.outLen || this.busy) { this.run++; this.busy = false; this.on.interrupted(); } } if (this.on1) this.buf.push(x); else { this.pre.push(x); if (this.pre.length > 20) this.pre.shift(); }
    const len = this.buf.length * ms; if (this.on1 && (this.hush > 750 || len > 20000)) { const a = Buffer.concat(this.buf); this.on1 = false; this.buf = []; this.pre = []; this.loud = this.hush = 0; this.heard(a); }
  }
  async heard(a) {
    const r = ++this.run; this.busy = true; let t = ''; const f = setTimeout(() => this.filler(r), 2600); try { t = String(await Promise.race([this.stt(a), wait(25000).then(() => '')]) || '').trim(); } catch (e) { console.log('[brain] stt', e.message); } clearTimeout(f); if (this.dead || r !== this.run) { if (t && !this.dead) { this.on.said('cust', t + ' '); this.log.push({w: 'cust', t}); } return; }
    if (!t) { this.busy = false; if (++this.mute % 2) return this.speak(['ما سمعتك زين، عيدها لو سمحت.'], r).then(() => this.on.turn()); return; } this.mute = 0; this.on.said('cust', t); await this.answer(t, r);
  }
  text(s) { if (this.dead) return; const r = ++this.run; if (this.call.outLen && !/^\[/.test(s)) this.on.interrupted(); this.answer(s, r).catch(e => console.log('[brain]', e.message)); }
  filler(r) { if (!this.dead && r === this.run && !this.call.outLen) this.tts(FILL[this.fill++ % FILL.length], 1).then(b => { if (b && !this.dead && r === this.run && !this.call.outLen) this.on.audio(b); }).catch(() => {}); }
  /** الرد: الذكاء الأول، ولو اتأخر أو وقف الشات بوت يرد في نفس اللحظة */
  async answer(t, r) {
    this.busy = true; const note = /^\[/.test(t); this.log.push({w: note ? 'sys' : 'cust', t}); let st = null, ai = !this.only && !hot('think');
    for (let i = 0; i < 5; i++) {
      let o = null; if (ai) { const f = i ? null : setTimeout(() => this.filler(r), 1800); try { o = await Promise.race([this.think(), wait(15000).then(() => { throw new Error('اتأخر'); })]); this.slow = 0; } catch (e) { used('التفكير وقف، والشات بوت مكمّل: ' + e.message); ai = false; if (!/اتأخر/.test(e.message) || ++this.slow >= 2) cool.set('think', Date.now() + 120000 * +(process.env.COOL || 1)); } clearTimeout(f); }
      if (this.dead || r !== this.run) return; if (!o) { this.model = 'الشات بوت'; o = st ? this.bot.tool(st.n, st.r) : note ? this.bot.note(t) : this.bot.turn(t); } else { if (!note && !st) try { this.bot.turn(t); } catch { /* بيفضل عارف اللي اتقال لو مسك مكانه */ } }
      if (!String(this.call.model || '').endsWith(this.model)) this.call.model = (this.call.model && this.call.model !== 'API' ? this.call.model + ' ← ' : '') + this.model;
      const act = ACTS.includes(o.act) ? o.act : '', say = String(o.say || '').trim(); if (say && !(act === 'price' && ai)) { if (await this.speak(split(say), r)) return; } if (!act) break; if (act === 'end_call') { await this.on.tool('end_call', {}); break; }
      let z; try { z = await this.on.tool(act, o.args || {}); } catch (e) { z = {error: String(e.message).slice(0, 200)}; } if (this.dead || r !== this.run) { this.log.push({w: 'sys', t: `[نتيجة ${act}: ${JSON.stringify(z).slice(0, 500)}]`}); return; } this.log.push({w: 'sys', t: `[نتيجة ${act}: ${JSON.stringify(z).slice(0, 700)}]`}); if (ai && act === 'price' && z && z.price) this.bot.price = z; if (ai && act === 'save_order' && z && !z.error) { this.bot.saved = true; this.bot.ask = 'more'; } st = {n: act, r: z}; if (act === 'need_human' && say) break; if (['came_from', 'send_whatsapp'].includes(act) && say) break;
    }
    if (r === this.run) { this.busy = false; this.on.turn(); }
  }
  async think() {
    const past = this.call.turns.slice(0, -1).slice(-22).map(x => (x.w === 'bot' ? 'أنت: ' : 'العميل: ') + x.t.trim()).join('\n'), now = this.log.slice(-6).map(x => x.w === 'sys' ? x.t : 'العميل: ' + x.t).join('\n');
    const j = await this.site('/cc/think', {prompt: this.prompt + JSONR + (this.call.dl?.items.length ? '\nفي المكالمة دي price بالـargs دي بس: item (واحد من: ' + this.call.dl.items.join('، ') + ')، qty، lower، bid. وسعر البداية تقوله من غيرها.' : '') + '\n\nالمكالمة لحد دلوقتي:\n' + past + '\n\nآخر حاجة:\n' + now + '\n\nردك الآن JSON:'}); if (!j || !j.o || typeof j.o !== 'object' || (!j.o.say && !j.o.act)) throw new Error(j?.error || 'مفيش رد'); this.model = String(j.by || 'API'); return j.o;
  }
  /** true = العميل قاطع أو المكالمة راحت */
  async speak(L, r) {
    let next = this.tts(L[0]); for (let i = 0; i < L.length; i++) { let b = null; const cur = next; next = L[i + 1] ? this.tts(L[i + 1]) : null; if (next) next.catch(() => {}); try { b = await cur; } catch (e) { console.log('[brain] tts', e.message); } if (this.dead || r !== this.run) return true; if (!b) { if (++this.fails >= 2 || L.length === 1) { this.dead = true; this.on.closed('tts'); return true; } continue; } this.fails = 0; this.on.said('bot', L[i] + ' '); this.log.push({w: 'bot', t: L[i]}); this.on.audio(b); } return false;
  }
  fails = 0;
}
/** جملة جملة، عشان أول جملة تطلع بسرعة والباقي يتجهز وهي بتتقال */
export function split(t) { const o = []; for (const s of String(t).replace(/[*_#`]/g, '').match(/[^.؟!\n]+[.؟!]*/g) || [t]) { const x = s.trim(); if (!x) continue; if (o.length && (o[o.length - 1] + x).length < 45) o[o.length - 1] += ' ' + x; else o.push(x); } return o.length ? o : [t]; }
