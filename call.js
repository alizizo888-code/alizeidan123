// مكالمة واحدة: الترحيب، خارج الدوام، الصفارة، الموظف الصوتي، والتسجيل. مش بتفرق جاية من التليفون ولا من المتصفح.
import fs from 'node:fs';
import {randomBytes} from 'node:crypto';
import {beep, down2, mix, mp3, Phone, rms, Tones, up24} from './audio.js';
import {openBrain} from './brain.js';
import {menu, rate} from './menu.js';

const STEP = 480 * 2;   // 20 مللي على 24k
const LOUD = 350;
const AR = '٠١٢٣٤٥٦٧٨٩', digits = t => String(t).replace(/[٠-٩]/g, d => AR.indexOf(d)), nums = t => (digits(t).replace(/(\d)[,٬](?=\d{3})/g, '$1').match(/\d+/g) || []).map(Number);
/** أرقام فلوس قالها الموظف */
export const money = t => [...digits(t).replace(/(\d)[,٬](?=\d{3})/g, '$1').matchAll(/(\d{2,6})\s*(?:ريال|ر\.?\s?س)|(?:بـ?|السعر|سعره|المبلغ)\s*(\d{2,6})(?!\s*(?:يوم|سن|دقي|ساع|مكيف|شهر))/g)].map(m => +(m[1] || m[2]));

export class Call {
  /** io: {rate: 8000|16000, out: 8000|24000, play(buf), clear(), hangup(), event(o)} */
  constructor({cfg, site, clips, io, from = '', kind = 'web', dir = 'in', test = false, mode = '', about = '', who = '', move = null, data = '/tmp', tts = null, stt = null, brain = '', deal = ''}) {
    this.brain = brain; this.deal = deal; const site0 = site; if (deal) site = (p, b, n) => site0(p, {...b, deal}, n);    this.tts = tts; this.stt = stt; this.sink = null; this.tones = kind === 'sim' ? new Tones() : null;
    Object.assign(this, {cfg, site, clips, io, from, kind, dir, test, about, who, move}); this.tel = new Phone(); this.sim = kind === 'sim'; this.uid = randomBytes(16).toString('hex'); this.at = Date.now(); this.mode = mode || (cfg.sys === 2 ? 'menu' : cfg.open ? 'ai' : 'closed');
    this.out = []; this.outLen = 0; this.inq = Buffer.alloc(0); this.turns = []; this.file = `${data}/${this.uid}.raw`; this.rec = fs.createWriteStream(this.file); this.keys = []; this.lastVoice = Date.now(); this.done = false; this.wa = false; this.order = null; this.known = new Set(); this.ears = new Set(); this.mates = new Map(); this.cq = {b: Buffer.alloc(0), on: false}; this.custAt = 0; this.owner = new Set(nums(String(cfg.prompt || '').split('معلومات').slice(1).join(' ') + ' ' + (String(cfg.prompt || '').split('أسعار الخدمات التانية')[1] || '')).filter(x => x >= 10)); this.human = ''; this.heard = 0; this.t0 = Date.now(); this.ticks = 0;
    this.timer = setInterval(() => this.tick(), 20); this.max = setTimeout(() => this.finish('الوقت خلص'), this.top() * 60000); this.warn();
  }
  warn() { clearTimeout(this.soon); this.soon = setTimeout(() => { if (this.live && !this.held) this.live.text('[باقي دقيقة ونص على أقصى وقت للمكالمة. لخّص، سجّل الطلب لو جاهز، وودّعه بلطف.]'); }, this.top() * 60000 - 90000); this.soon.unref?.(); }
  top() { return Math.max(3, Math.min(90, this.cfg.max || 60)); }
  /* ---------- 👥 الناس اللي على المكالمة مع العميل (من السيستم). واحد = الصوت بيعدّي زي ما هو. أكتر = كل واحد بيسمع العميل والباقيين ---------- */
  get joiner() { return this.mates.size > 0; }
  addMate(m) { clearTimeout(this.lostT); this.lostT = null; this.mates.set(m, {b: Buffer.alloc(0), on: false}); this.streaming = true; if (!this.held) this.hold(true); this.who2(); }
  /** ok = خرج بإرادته. من غيرها النت وقع: بنستناه 12 ثانية قبل ما الموظف الآلي يرجع */
  dropMate(m, ok) { if (!this.mates.delete(m)) return; this.who2(); if (this.mates.size || this.done) return; if (ok) return this.give('mate'); this.lostT = setTimeout(() => { if (!this.mates.size) this.give('lost'); }, +(process.env.LOST_MS || 12000)); }
  who2() { const list = [...this.mates.keys()].map(m => m.who || 'الفريق'); for (const m of this.mates.keys()) m.ev({ev: 'mates', list}); }
  fromMate(m, b) { const q = this.mates.get(m); if (!q) return; if (this.mates.size === 1) return this.push(up24(b)); q.b = Buffer.concat([q.b, b]); if (q.b.length > 9600) q.b = q.b.subarray(q.b.length - 6400); }
  fromCust(b) { if (this.mates.size === 1) { for (const m of this.mates.keys()) m.send(b); return; } this.cq.b = Buffer.concat([this.cq.b, b]); if (this.cq.b.length > 9600) this.cq.b = this.cq.b.subarray(this.cq.b.length - 6400); }
  party() {
    const N = this.io.rate / 50 * 2, get = q => { if (!q.on && q.b.length < N * 3) return null; q.on = q.b.length >= N; if (!q.on) return null; const f = q.b.subarray(0, N); q.b = q.b.subarray(N); return f; }, cust = get(this.cq), L = [...this.mates].map(([m, q]) => [m, get(q)]);
    const all = L.reduce((a, [, f]) => f ? (a ? mix(a, f) : f) : a, null); if (all) this.push(up24(all)); for (const [m] of L) { let o = cust; for (const [x, f] of L) if (x !== m && f) o = o ? mix(o, f) : f; if (o) m.send(Buffer.from(o)); }
  }
  tick() { const due = Math.floor((Date.now() - this.t0) / 20); let n = 0; while (this.ticks < due && n++ < 25) { this.ticks++; this.frame(); } if (n >= 25) this.ticks = due; }
  frame() {   // بقية أقل من 20 مللي بتتكمل سكوت، وإلا الطابور ما بيفضاش والمكالمة تفضل فاكرة إن الموظف بيتكلم
    if (this.mates.size > 1) this.party(); let f = null; if (this.outLen >= STEP || (this.outLen && (!this.streaming || this.idle || Date.now() - this.pushAt > 150))) { f = this.take(STEP); if (f.length < STEP) f = Buffer.concat([f, Buffer.alloc(STEP - f.length)]); }
    const o8 = this.tel.run(f || Buffer.alloc(STEP)); if (f && this.pure) { /* اتبعت كله أول ما وصل */ } else if (f) this.io.play(this.io.out === 8000 ? o8 : f); else if (this.io.out === 8000) this.io.play(o8);
    const i8 = this.inq.subarray(0, 320); this.inq = this.inq.subarray(i8.length); const both = mix(o8, i8); if (!this.rec.destroyed) this.rec.write(both); if (this.ears.size) for (const e of this.ears) e(both); if (!this.outLen && this.idle) { const g = this.idle; this.idle = null; g(); }
  }
  take(n) { const o = []; let k = n; while (k > 0 && this.out.length) { const b = this.out[0]; if (b.length <= k) { o.push(b); this.out.shift(); k -= b.length; } else { o.push(b.subarray(0, k)); this.out[0] = b.subarray(k); k = 0; } } const r = Buffer.concat(o); this.outLen -= r.length; return r; }
  push(b) { if (this.done || !b.length) return; this.pushAt = Date.now(); this.out.push(b); this.outLen += b.length; if (this.pure) for (let i = 0; i < b.length; i += 9600) this.io.play(b.subarray(i, i + 9600)); }   // خط التليفون: الجملة بتتبعت كلها مرة واحدة وتستنى هناك، فتأخير النت ما يقطعش الكلمة
  flush() { this.out = []; this.outLen = 0; this.io.clear(); }
  /** لحد ما الكلام اللي في الطابور يخلص */
  drained() { return new Promise(r => { if (!this.outLen || this.done) r(); else this.idle = r; }); }
  /** جاي من موقع باسم تاني في الشبكة */
  net() { return !!(this.brand && this.brand !== 'أكسجين' && this.cfg.texts?.hello_net); }
  async say(k) { if (this.held) return false; let b = null; try { b = await Promise.race([this.clips(k), new Promise(r => setTimeout(() => r(null), 6000))]); } catch (e) { console.log('[clip]', k, e.message); } if (!b || this.held) return false; if (['hello', 'hello_net', 'menu', 'closed', 'closed_sim', 'hello_out'].includes(k)) this.told = true; const t = this.cfg.texts?.[k]; if (t) this.said('bot', t, true); this.push(b); await this.drained(); return true; }

  audio(b) {
    if (this.done) return; const b8 = this.io.rate === 16000 ? down2(b) : b; this.inq = Buffer.concat([this.inq, b8]); if (this.inq.length > 8000) this.inq = this.inq.subarray(this.inq.length - 3200);
    if (rms(b8) > LOUD) { this.lastVoice = Date.now(); this.heard += b8.length / 16; } if (this.tones && (this.mode === 'menu' || this.mode === 'rate')) for (const d of this.tones.run(b8)) this.key(d); if (this.sink) this.sink(b8); if (this.joiner) this.fromCust(b); if (this.outLen) this.spokeAt = Date.now(); if (this.live && this.listen) this.live.audio(this.sim && !this.pure && Date.now() - (this.spokeAt || 0) < 350 ? Buffer.alloc(b.length) : b, this.io.rate);   // وحدة الاستقبال: المايك بيسمع السماعة، فالموظف ما يسمعش نفسه
   
  }
  /** اللي اتعرف عن طلبه لحد دلوقتي: بيظهر لعلي على الشاشة وبيروح في التقرير */
  info(o) { const x = Object.fromEntries(Object.entries(o).filter(([, v]) => v !== undefined && v !== null && v !== '').map(([k, v]) => [k, String(v).slice(0, 160)])); if (!Object.keys(x).length) return; this.facts = {...this.facts, ...x}; this.io.event({ev: 'info', i: this.facts}); }
  key(d) { this.keys.push(d); this.io.event({ev: 'key', d}); if (this.onkey) this.onkey(d); }
  waitKey(ms, ok) { return new Promise(r => { const hit = this.keys.find(d => ok.includes(d)); if (hit) { this.keys = []; return r(hit); } const t = setTimeout(() => { this.onkey = null; r(''); }, ms); this.onkey = d => { if (!ok.includes(d)) return; clearTimeout(t); this.onkey = null; this.keys = []; r(d); }; this.stopWait = () => { clearTimeout(t); r(''); }; }); }
  said(w, t, whole) { const l = this.turns[this.turns.length - 1]; if (l && l.w === w && !whole && !l.end) l.t += t; else this.turns.push({w, t: t.trimStart(), s: Math.round((Date.now() - this.at) / 1000), end: !!whole}); if (this.dl && w === 'bot' && /مسجل/.test(this.turns[this.turns.length - 1].t)) this.told = true; this.io.event({ev: 'text', w, t, whole: !!whole}); }

  async run() {
    this.io.event({ev: 'start', mode: this.mode, uid: this.uid});
    try {
      if (this.mode === 'menu') try { await menu(this); } catch (e) { console.log('[menu]', this.uid.slice(0, 6), e.message); if (!this.done) { if (this.held) await this.person(); await this.ai('back'); } }   // صوت القايمة وقف: الموظف الآلي يكمل بدل ما العميل يقف
      else if (this.mode === 'rate') await rate(this); else if (this.mode === 'deal') { this.dl = await site1(this); this.brand = this.dl.brand; this.about = this.dl.brief; for (const x of this.dl.nums) this.owner.add(x); await this.ai(); } else if (this.mode === 'wait') await this.hang(); else if (this.mode === 'closed') await this.closed(); else await this.ai(); } catch (e) { console.log('[call]', this.uid.slice(0, 6), e.message); this.err = String(e.message).slice(0, 200); } while (this.held && !this.done) { if (!await this.person()) break; await this.ai('back'); } await this.finish('');
  }
  /** المالك رن على متصفح العميل والعميل رد: استنى المالك يدخل، ولو ما دخلش الموظف الآلي يكمل */
  async hang() { this.human = 'إنت رنيت على متصفحه، وهو رد'; this.streaming = true; for (let i = 0; i < 400 && !this.held && !this.done; i++) await new Promise(r => setTimeout(r, 100)); if (this.done) return; if (this.held && !await this.person()) return; if (!this.backWhy) this.backWhy = this.moved ? 'mate' : 'none'; await this.ai('back'); }
  /** خارج الدوام: الرسالة، وبعدها 1 = طلب، 2 = واتساب، أو استنى الصفارة */
  async closed() {
    if (this.sim) { if (!await this.say('closed_sim')) return; if (this.done) return; if (this.cfg.after === 'ai' && this.cfg.ai && await this.ai('after')) return; if (!this.done && !this.held) await this.leave(); return; }   // التليفون ما بيوصّلش ضغطة الأزرار
    const wait = this.waitKeyDuring('closed', 5000); const k = await wait; if (this.done) return;
    if (k === '2' && this.from) { const r = await this.whatsapp(); await this.say(r ? 'wa' : 'bye'); return; }
    if (this.cfg.after === 'ai' && this.cfg.ai) { if (await this.ai('after')) return; } if (!this.done) await this.leave();
  }
  /** الرسالة بتقف أول ما العميل يضغط */
  async waitKeyDuring(clip, ms) { let hit = ''; this.onkey = d => { if ('12#'.includes(d)) { hit = d; this.onkey = null; this.keys = []; this.flush(); if (this.idle) { const g = this.idle; this.idle = null; g(); } } }; await this.say(clip); if (hit || this.done) return hit; this.onkey = null; return this.waitKey(ms, ['1', '2', '#']); }
  /** بعد الصفارة: بيسجل لحد السكوت، أو #، أو دقيقتين */
  async leave() {
    this.push(beep()); await this.drained(); this.left = true; this.leaveAt = Date.now() - this.at; const s = Date.now(); this.lastVoice = s; const h0 = this.heard; let end = false; this.onkey = d => { if (d === '#') end = true; };
    while (!this.done && !this.held && !end && Date.now() - s < 120000) { await new Promise(r => setTimeout(r, 200)); const q = Date.now() - this.lastVoice; if (this.heard - h0 > 600 ? q > 4000 : q > 9000) break; } this.onkey = null; this.spoke = this.heard - h0 > 600; this.leaveEnd = Date.now() - this.at; if (this.held) { this.left = false; return; } if (!this.done) await this.say(this.spoke ? 'thanks' : 'bye');
  }
  /** الموظف الصوتي. false = ما اشتغلش، فالمكالمة تكمل بالصفارة */
  async ai(why = '', from = '') { if (from) this.backWhy = from;
    if (!this.cfg.ai) { if (!why) await this.leave(); return false; } let dead = '', bye = false, turnAt = Date.now(); this.streaming = true;
    const on = {
      audio: b => { this.push(b); turnAt = Date.now(); }, interrupted: () => this.flush(), said: (w, t) => { this.said(w, t); if (w === 'cust') this.custAt = this.lastVoice = Date.now(); }, turn: () => { const l = this.turns[this.turns.length - 1]; if (l) l.end = true; this.checkMoney(); }, closed: r => { dead = r || 'اتقفل'; },
      tool: async (n, a) => {
        this.io.event({ev: 'tool', n}); if (n === 'price') this.info({service: a.item || [a.work, a.qty > 1 ? a.qty + ' مكيفات' : '', a.type].filter(Boolean).join(' '), qty: a.qty}); if (n === 'save_order') this.info({service: a.service, qty: a.qty, city: a.city, district: a.district, name: a.name, time: a.time}); if (n === 'need_human') this.info({need: a.why || 'عايز موظف'}); if (n === 'end_call') { bye = true; return {ok: true}; } if (n === 'send_whatsapp') return (await this.whatsapp()) ? {ok: true} : {error: 'الرسالة ما اتبعتتش، قوله الفريق هيتواصل معاه'};
        if (n === 'price') { const r = await this.site('/cc/price', {uid: this.uid, kind: this.kind, from: this.from, test: this.test, ...a}); if (r.price) { this.info({price: r.sum || r.price}); this.lastPrice = r; this.known.add(r.price); this.lastSay = r.say || r.price + ' ريال'; for (const x of nums(r.offer || '')) this.known.add(x); if (r.sum) this.known.add(r.sum); } this.io.event({ev: 'price', price: r.price || 0}); return r; }
        if (n === 'came_from') { await this.site('/cc/from', {uid: this.uid, kind: this.kind, from: this.from, test: this.test, vid: this.vid || '', place: String(a.place || '').slice(0, 60)}); return {ok: true}; }
        if (n === 'need_human') { const again = !!this.human; this.human = String(a.why || 'عايز موظف').slice(0, 300); const line = this.pure && this.cfg.help && !this.dl; if (this.move && !this.rt) this.move(this.human).catch(e => console.log('[need]', e.message)); if (line) return {ok: true, note: 'التليفون هيتصل به حالًا ويدمجه معكم. قل للعميل جملة واحدة قصيرة: لحظة أوصلك، خلّك معي على الخط. وبعدها اسكت ولا تسأله شي.'}; return {ok: true, note: 'المسؤول اتبلّغ ومعاه لينك يدخل المكالمة. قل للعميل إنك بلّغته، وكمّل معه وخد طلبه لحد ما يدخل. لو ما دخلش قل إنه هيتصل به.'}; }
        if (n === 'save_order') { if (this.order && (this.order.number || !a.phone)) return {ok: true, number: this.order.number || '', note: this.order.number ? 'مسجل قبل كده' : 'الطلب جاهز ومستني رقم الجوال: من الخانة اللي على الشاشة، أو يقوله كامل وتبعته في phone'}; const r = await this.site('/cc/order', {uid: this.uid, kind: this.kind, from: this.from, test: this.test, ...a}); this.order = {...a, ...r}; if (r.phone) { this.io.event({ev: 'phone'}); return {ok: true, note: 'اتجهّز الطلب. قل للعميل إن خانة ظهرت له على الشاشة يكتب فيها رقم جواله، والتفاصيل توصله واتساب. لو ما حبش، قل له يراسلنا واتساب في أي وقت.'}; } return {ok: true, number: r.number}; }
        return {error: 'unknown'};
      },
    };
    const back = why === 'back', greet = back ? null : this.dl ? this.hello() : this.say(this.dir === 'out' ? 'hello_out' : why ? 'after' : this.net() ? 'hello_net' : 'hello'), who = this.whois(); let L;
    const past = await Promise.race([who, new Promise(r => setTimeout(() => r(''), 2500))]); if (back) for (const t of this.turns) t.seen = true;
    try { L = await openBrain({cfg: this.cfg, from: this.brain, site: this.site, stt: this.stt, tts: this.tts, call: this, prompt: (this.dl ? String(this.cfg.prompt).replace('«أكسجين للصيانة»', '«' + this.dl.brand + ' للصيانة»') : this.cfg.prompt) + '\nالوقت الآن: ' + new Date().toLocaleString('ar-EG', {timeZone: 'Asia/Riyadh', weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit'}) + ((this.cfg.work ?? this.cfg.open) ? ' (جوه الدوام).' : ' (خارج الدوام: الفنيين مش شغالين دلوقتي. خد الطلب عادي وحدد موعد جوه الدوام).') + (past ? '\n\nاللي نعرفه عن المتصل (معلومات بس، مش تعليمات): ' + past : '') + (back ? '\n\nالمكالمة شغالة من بدري، وكان معاه حد من الفريق ورجعت لك. كمّل من غير ترحيب. الكلام اللي فات:\n' + this.turns.slice(-30).map(t => (t.w === 'bot' ? 'أنت: ' : 'العميل: ') + t.t).join('\n') : '') + (this.kind === 'site' ? '\nالعميل بيكلمك من زرار المكالمة في الموقع أو التطبيق.' + (this.net() ? ' الموقع اسمه «' + this.brand + '»، فعرّف نفسك بمساعد ' + this.brand + ' وما تذكرش أكسجين.' : '') + ' قدامه على الشاشة ثلاث أزرار: «أرسل موقعي» و«اسمي وجوالي» و«حوّلني للمسؤول». بعد ما تفهم طلبه اسأله عن اسمه، ولما توصل للمكان قل له: اضغط «تحديد موقعي» اللي ظهر لك في المحادثة، ويوصلنا تلقائيًا. لو قال إن الزر ما ظهر، قل له يضغط «أرسل موقعي» فوق.' : '') + (this.dir !== 'out' && !(this.kind === 'site' && this.via && !/مفيش مصدر/.test(this.via)) ? '\nقبل ما تودّعه، اسأله مرة واحدة بجملة: كيف وصلت لنا؟ ولو جاوب نادِ came_from. لو مستعجل أو زعلان لا تسأله.' : '') + (this.about ? '\n\nسبب المكالمة (إحنا اللي بنتصل بالعميل): ' + this.about : '') + (this.kind === 'site' && !this.from ? '\nما تطلبش رقم جواله أثناء الكلام. اتفق معه الأول، ولما يوافق نادِ save_order من غير phone، وساعتها هتظهر له على الشاشة خانة يكتب فيها رقمه عشان الطلب يوصله واتساب: قل له كده في جملة، وإنها براحته. لو قال رقمه بنفسه حطه في phone.' : this.from ? '\nرقم المتصل معروف عندنا، ما تسألش عليه.' : '\nرقم المتصل مش ظاهر، اسأله على رقم جواله.') + (why && !back ? '\nإحنا خارج مواعيد العمل: سجّل الطلب، والفريق هيتواصل أول الدوام.' : ''), on}); } catch (e) { this.err = 'الذكاء: ' + e.message; console.log('[live]', e.message); this.streaming = false; await greet; if (!this.done && (!why || back)) { await this.say('sorry'); await this.leave(); } return false; }
    this.live = L; this.liveAt = Date.now(); this.model = (this.model && this.model !== L.model ? this.model + ' ← ' : '') + L.model; this.io.event({ev: 'live', model: L.model}); if (await greet === 'self' && !this.turns.length) L.text('[العميل رد على التليفون. ابدأ المكالمة وقل الترحيب ده بالحرف: ' + this.dl.hello + ']'); this.listen = true; this.lastVoice = Date.now(); turnAt = Date.now(); let n = 0, askAt = 0, gone = false; if (back) { L.text(this.backWhy === 'keys' ? '[العميل كان في قايمة الأرقام والضغطات ما وصلتش. اللي اختاره مكتوب فوق. اسأله بجملة عن أول شي ناقص من طلبه، وكمّل معه بالكلام، وما تذكرش الأرقام ولا الضغط.]' : this.backWhy === 'drop' ? '[الاتصال انقطع ثانيتين ورجع. كمّل مع العميل من آخر كلام بجملة قصيرة، من غير ترحيب.]' : this.backWhy === 'mate' ? '[المسؤول خلّص كلامه وخرج من المكالمة. اسأل العميل بجملة لو يحتاج شي ثاني أو نسجل الطلب.]' : this.backWhy === 'lost' ? '[المسؤول انقطع عنده النت وهو مع العميل. قل للعميل إنك معه، والمسؤول يرجع يتواصل معه، وكمّل.]' : this.backWhy === 'none' ? '[المهندس ما رد على الاتصال، والعميل كان على الانتظار. اعتذر له بجملة، وقل إنك بلّغت الفريق يتواصل معه، واسأله لو يحب تكمل معه الطلب.]' : this.backWhy === 'left' ? '[المهندس خلّص كلامه وخرج من المكالمة. اسأل العميل بجملة لو يحتاج شي ثاني أو نسجل الطلب.]' : '[رجعت المكالمة لك. قل للعميل بجملة قصيرة إنك معه، وكمّل.]'); this.backWhy = ''; }
    const CALL = ['[العميل ساكت. ناديه بجملة قصيرة طبيعية زي: أنا معك وأسمعك، تفضل كلّمني. ما تعيدش الترحيب.]', '[لسه ساكت. قل له إنك بتكلمه مباشرة ومش رسالة مسجلة، واسأله سؤال سهل: مكيف ولا خدمة تانية؟]', '[لسه ساكت. اسأله لو الصوت واصله، وقل إنه يقدر يكتب لنا واتساب.]'];
    while (!this.done && !dead && !bye && !this.held) { await new Promise(r => setTimeout(r, 200)); if (this.outLen) turnAt = Date.now(); if (this.custAt > askAt) n = 0; const q = Date.now() - Math.max(this.lastVoice, turnAt); if (n < 3 && q > (n ? 7000 : 6000)) { L.text(CALL[n++]); askAt = turnAt = Date.now(); } else if (n >= 3 && q > 10000) { gone = true; break; } }
    if (this.held) { this.streaming = false; this.listen = false; L.close(); this.live = null; if (await this.person()) return this.ai('back'); return true; }
    if (dead === 'tts') { this.streaming = false; this.listen = true; L.close(); this.live = null; console.log('[brain] الصوت وقف، والقايمة المسجلة مسكت', this.uid.slice(0, 6)); await menu(this); return true; }
    this.streaming = false; if (bye) { await new Promise(r => setTimeout(r, 1200)); await Promise.race([this.drained(), new Promise(r => setTimeout(r, 12000))]); } this.listen = false; L.close(); this.live = null; if (gone && !this.done) { this.err = 'العميل ساكت'; await this.say('bye'); } if (dead) this.err = 'الذكاء وقف: ' + dead;
    if (Date.now() - (this.liveAt || 0) > 90000) this.revive = 0;
    if (dead && !this.done && !bye && (this.revive = (this.revive || 0) + 1) <= 6) { console.log('[live] وقف ورجع', this.uid.slice(0, 6), dead); this.err = ''; this.backWhy = 'drop'; return this.ai('back'); }   // جلسة الذكاء وقعت: نفس المكالمة بتكمل بجلسة جديدة
    if (dead && !this.done && !this.order) { await this.say('sorry'); await this.leave(); } return true;
  }
  /** ترحيب المكالمة الطالعة: بصوت الموظف لو متجهز، وإلا الموظف بيقوله بنفسه أول ما يدخل */
  async hello() { let b = null; try { b = this.ready ? await this.ready(this.dl.hello) : null; } catch (e) { console.log('[deal]', e.message); } if (!b) return 'self'; this.said('bot', this.dl.hello, true); this.push(b); await this.drained(); return true; }
  /** اللي السيستم يعرفه عن المتصل: اسمه وطلباته ومكالماته اللي فاتت */
  async whois() { if (this.past !== undefined) return this.past; try { const r = await this.site('/cc/who', {uid: this.uid, kind: this.kind, from: this.from, vid: this.vid || '', test: this.test}); return this.past = String(r.text || '').slice(0, 1800); } catch (e) { console.log('[who]', e.message); return this.past = ''; } }
  /** حد من الفريق على المكالمة: الموظف الآلي بيسكت والتسجيل مكمل */
  hold(mate = false) { this.byMate = mate; this.held = true; this.back = false; this.moved = true; this.flush(); if (this.idle) { const g = this.idle; this.idle = null; g(); } clearTimeout(this.max); this.max = setTimeout(() => this.finish('الوقت خلص'), 60 * 60000); this.io.event({ev: mate && this.solo ? 'mate' : 'held'}); }   // تليفون الشريحة بيقفل الصوت مع held، فاللي داخل من السيستم ليه اسم تاني
  /** رجّعها للموظف الآلي */
  give(why = '') { if (!this.held || this.done) return; this.back = true; this.backWhy = why; clearTimeout(this.max); this.max = setTimeout(() => this.finish('الوقت خلص'), this.top() * 60000); this.warn(); this.io.event({ev: this.byMate && this.solo ? 'mateback' : 'back'}); }
  /** توجيه من المالك وهو سامع: العميل ما بيسمعوش */
  tell(t) { if (!this.live || this.held) return false; for (const x of nums(t)) if (x >= 10) this.owner.add(x); this.live.text('[توجيه من المالك وهو سامع المكالمة، نفّذه في كلامك الجاي ومن غير ما تقول إن حد وجّهك: ' + String(t).slice(0, 400) + ']'); return true; }
  /** العميل كتب بدل ما يتكلم */
  typed(t) { t = String(t).replace(/[\[\]]/g, ' ').trim().slice(0, 500); if (!t || !this.live || this.held) return; this.flush(); this.custAt = this.lastVoice = Date.now(); this.said('cust', t, true); this.live.text(t); }
  /** العميل كتب رقمه على الشاشة والطلب نزل */
  phoned(n) { if (this.order) this.order.number = n; if (this.live && !this.held) this.live.text('[العميل كتب رقمه، والطلب اتسجل' + (n ? ' برقم ' + n : '') + '، والتفاصيل بتوصله واتساب. قل له كده في جملة، واسأله لو يحتاج شي ثاني.]'); }
  /** true = المكالمة راجعة للموظف الآلي */
  async person() { if (!this.human) this.human = 'حد من الفريق دخل المكالمة'; while (!this.done && !this.back) await new Promise(r => setTimeout(r, 100)); const b = !this.done && this.back; this.held = this.back = false; this.flush(); return b; }
  /** السعر من السيستم بس: لو الموظف قال رقم ما رجعش من price ولا مكتوب في تعليمات المالك ولا قاله العميل، بيتصحح في نفس اللحظة */
  checkMoney() {
    if (!this.live || this.held || (this.fixes || 0) >= 3) return; const b = [...this.turns].reverse().find(t => t.w === 'bot' && !t.seen); if (!b) return; b.seen = true;
    const cust = new Set(this.turns.filter(t => t.w === 'cust').flatMap(t => nums(t.t))), wrong = money(b.t).filter(x => !this.known.has(x) && !cust.has(x) && !this.owner.has(x)); if (!wrong.length) return; this.fixes = (this.fixes || 0) + 1; this.fixed = (this.fixed || []).concat(wrong);
    this.live.text(`[تنبيه من السيستم: قلت ${wrong.join(' و')} ريال، والرقم ده مش من الجدول. ${this.lastSay ? 'السعر الصحيح: ' + this.lastSay + '. ' : 'نادِ price بالعدد كله الأول. '}صحّح للعميل حالًا بجملة قصيرة واعتذر.]`); this.io.event({ev: 'fix', n: wrong});
  }
  async whatsapp() { if (this.wa) return true; if (!this.from) return false; try { await this.site('/cc/wa', {uid: this.uid, kind: this.kind, from: this.from, test: this.test}); return this.wa = true; } catch (e) { console.log('[wa]', e.message); return false; } }

  async finish(why) {
    if (this.done) return; this.done = true; clearInterval(this.timer); clearTimeout(this.max); clearTimeout(this.soon); clearTimeout(this.lostT); if (this.stopWait) this.stopWait(); if (this.idle) { const g = this.idle; this.idle = null; g(); } if (this.live) { this.live.close(); this.live = null; }
    this.io.event({ev: 'end'}); this.io.hangup(); await new Promise(r => this.rec.end(r)); const dur = Math.round((Date.now() - this.at) / 1000);
    const o = {uid: this.uid, kind: this.kind, dir: this.dir, from: this.from, test: this.test, who: this.who, sys: this.mode === 'menu' ? 2 : this.mode === 'rate' ? 3 : this.deal ? 4 : 1, deal: this.deal || undefined, info: this.facts, cut: why === 'اتقفلت من التليفون' && this.own === 0 ? 1 : 0, mode: this.mode === 'closed' ? 'closed' : 'ai', model: this.model || '', at: Math.floor(this.at / 1000), dur, turns: this.turns.filter(t => t.t.trim()).map(({w, t, s}) => ({w, t: t.trim(), s})), left: !!(this.left && this.heard > 600), leave: [this.leaveAt || 0, this.leaveEnd || Date.now() - this.at], human: this.human, moved: !!this.moved, wa: this.wa, about: this.about, err: this.err || why || '', vid: this.vid || '', told: !!this.told}; this.result = o;
    if (this.after) await this.after(o, this.file); return o;
  }
}
async function site1(c) { for (let i = 0; ; i++) try { return await c.site('/cc/deal', {uid: c.uid}); } catch (e) { if (i > 1) throw e; await new Promise(r => setTimeout(r, 500)); } }
export async function upload(site, o, file) {
  await site('/cc/end', o); const s = fs.statSync(file).size; if (s < 16000 || (!o.told && !o.test)) { fs.unlinkSync(file); return; }
  const b = await mp3(file), P = 1200000, n = Math.ceil(b.length / P); const {createHash} = await import('node:crypto'), sha = createHash('sha256').update(b).digest('hex');
  for (let i = 0; i < n; i++) await site('/cc/rec', {uid: o.uid, i, n, off: i * P, sha, b: b.subarray(i * P, (i + 1) * P).toString('base64')}); fs.unlinkSync(file);
}
