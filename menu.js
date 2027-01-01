// 🔢 سيستم رقم 2: خدمة العملاء بالأرقام (زي قايمة الواتساب)، وسيستم رقم 3: مكالمة التقييم بعد الشغل. من غير ذكاء: أسئلة ثابتة، والعميل يضغط أو يقول الرقم.
import {beep, rms} from './audio.js';
const wait = ms => new Promise(r => setTimeout(r, ms)), N = {1: 'واحد', 2: 'اثنين', 3: 'ثلاثة', 4: 'أربعة', 5: 'خمسة', 6: 'ستة', 7: 'سبعة', 8: 'ثمانية', 9: 'تسعة'};
const LINE = (t, L) => t + ' ' + L.map(([k, x]) => x + '، اضغط ' + (k === '0' ? 'صفر' : N[k])).join('. ') + '.';
const HUMAN = ['0', 'لخدمة العملاء أو الدعم الفني'];
const AC = [['1', 'سبليت'], ['2', 'شباك'], ['3', 'كاسيت'], ['4', 'دولابي'], ['5', 'مخفي']];
export const T = {
  main: LINE('', [['1', 'لخدمات التكييف'], ['2', 'لغرف التبريد والتجميد'], ['3', 'للسباكة والكهرباء والصيانة العامة'], HUMAN]),
  ac: LINE('خدمات التكييف.', [['1', 'للغسيل والتنظيف'], ['2', 'للصيانة والإصلاح'], ['3', 'للتركيب'], ['4', 'للفك أو النقل'], HUMAN]),
  type: LINE('وش نوع المكيف؟', AC), qty: 'كم عدد المكيفات؟ اضغط العدد.',
  side: LINE('تبي الغسيل', [['1', 'داخلي وخارجي'], ['2', 'الوحدة الداخلية بس']]),
  fault: LINE('وش المشكلة؟', [['1', 'ما يبرد'], ['2', 'ينقط ماء'], ['3', 'ما يشتغل'], ['4', 'صوت أو ريحة'], ['5', 'مشكلة ثانية']]),
  move: LINE('', [['1', 'للفك بس'], ['2', 'للنقل، فك وتركيب']]),
  cold: LINE('غرف التبريد والتجميد.', [['1', 'لصيانة غرفة تبريد'], ['2', 'لصيانة غرفة تجميد'], ['3', 'لتركيب غرفة جديدة'], HUMAN]),
  home: LINE('', [['1', 'للسباكة'], ['2', 'للكهرباء'], ['3', 'للنجارة'], ['4', 'لصيانة عامة'], HUMAN]),
  city: LINE('وين موقعك؟', [['1', 'مكة'], ['2', 'جدة']]),
  time: LINE('متى يناسبك؟', [['1', 'أقرب وقت'], ['2', 'بكرة الصباح'], ['3', 'بكرة المساء']]),
  who: 'قل اسمك واسم الحي بعد الصفارة.', after: 'السعر يتحدد بعد الكشف، والكشف مجاني لحد مكيفين.',
  deal: LINE('', [['1', 'لو السعر مناسب'], ['2', 'لو تبي سعر أفضل'], HUMAN]), last: LINE('هذا آخر سعر.', [['1', 'لو مناسب'], HUMAN]),
  ok: LINE('', [['1', 'لتأكيد الطلب'], ['2', 'للبدء من جديد'], HUMAN]),
  again: 'ما وصلني ردك. اضغط الرقم أو قله بصوتك، مثل: واحد.', bad: 'ما وصلتني واضحة. قل الرقم بصوتك، مثل: واحد أو اثنين.', free: 'خلنا نكملها بالكلام أسهل. أنا أسمعك.', wa: 'يوصلك الآن إشعار على الواتساب. اضغط الرابط ويتحدد موقعك، ونكمل معك هناك.', hold: 'لحظة، أوصلك الآن بخدمة العملاء. خلك معي على الخط.', still: 'لسه نوصلك، خلك معي.',
  none: LINE('خدمة العملاء مشغولة الآن.', [['1', 'لتسجيل طلبك'], ['2', 'لترك رسالة صوتية']]), more: LINE('تحتاج شي ثاني؟', [['1', 'للقائمة الرئيسية'], ['2', 'لإنهاء المكالمة']]),
  phone: 'طلبك جاهز. اكتب رقم جوالك في الخانة اللي على الشاشة، والتفاصيل توصلك واتساب.', fail: 'تعذر تسجيل الطلب. أحولك لخدمة العملاء.',
};
export const R = {
  hi: 'السلام عليكم، معك أكسجين للصيانة، والمكالمة مسجلة لجودة الخدمة. نبي رأيك في آخر خدمة، ونصف دقيقة تكفي. كم تعطينا من خمسة؟ اضغط الرقم أو قله.',
  work: LINE('هل انتهى الشغل مثل ما تبي؟', [['1', 'نعم'], ['2', 'لا']]), note: 'لو عندك شكوى أو ملاحظة، قلها بعد الصفارة. ولو ما عندك، اضغط واحد.',
  bad: 'نعتذر منك. ملاحظتك توصل الإدارة الآن، ونتواصل معك نحلها. شكرًا لك.', good: 'شكرًا لك، ونسعد بخدمتك دايم. مع السلامة.',
};
const AR = '٠١٢٣٤٥٦٧٨٩', WORDS = [['0', /صفر|خدم[هة] العملاء|الدعم|موظف|المهندس|المسؤول/], ['1', /واحد|وحد[هة]|^ ?نعم|^ ?اي|^ ?أي/], ['2', /اثن|اتن|ثنين|تنين|^ ?لا /], ['3', /ثلاث|تلات/], ['4', /[اأ]ربع/], ['5', /خمس/], ['6', /ست[هة]?( |$)/], ['7', /سبع/], ['8', /ثمان|تمان/], ['9', /تسع/]];
/** الرقم من كلام العميل: رقم مكتوب، أو كلمة رقم، أو اسم الاختيار نفسه */
export function pick(t, keys, names = {}) {
  const s = ' ' + String(t || '').replace(/[٠-٩]/g, d => AR.indexOf(d)).replace(/[.,،!؟?]/g, ' ').replace(/\s+/g, ' ').trim() + ' '; for (const k of keys) if (names[k] && names[k].test(s)) return k;
  const d = s.match(/\d+/); if (d && keys.includes(d[0])) return d[0]; for (const [k, r] of WORDS) if (keys.includes(k) && r.test(s)) return k; return '';
}
const NAMES = {main: {1: /تكييف|مكيف/, 2: /تبريد|تجميد|ثلاج/, 3: /سباك|كهرب|نجار|عام/}, ac: {1: /غسيل|غسل|تنظيف/, 2: /صيان|[إا]صلاح|عطل|خراب/, 3: /تركيب/, 4: /فك|نقل/}, type: {1: /سبل[يت]/, 2: /شباك/, 3: /كاسيت/, 4: /دولاب/, 5: /مخفي|كونس/}, fault: {1: /يبرد|حار/, 2: /ينقط|ماء|موي|تسريب/, 3: /يشتغل/, 4: /صوت|ريح/}, city: {1: /مك[هة]/, 2: /جد[هة]/}, side: {2: /داخلي(ة|ه)? بس|الداخلي/, 1: /خارجي|كامل/}};

class Gone extends Error {}   // العميل قفل
class Held extends Error {}   // حد من الفريق دخل
function guard(c) { if (c.done) throw new Gone(); if (c.held) throw new Held(); }
async function say(c, t) { guard(c); let b = null; try { b = await Promise.race([c.tts(t), wait(20000)]); } catch (e) { console.log('[menu]', e.message); } guard(c); if (!b) throw new Error('صوت القايمة مش جاهز'); c.said('bot', t, true); c.push(b); }
/** بيقول السؤال ويستنى ضغطة (حتى أثناء الكلام)، أو كلام بعده. '' = مفيش رد */
async function hear(c, t, keys, o = {}) {
  if (c.keep && c.keys.length) c.keep = false; else { c.keys = []; c.keep = false; await say(c, t); } let buf = [], loud = 0, hush = 0, t0 = 0; const ms = o.ms || 7000, sink = b => { if (c.outLen) return; if (rms(b) > 400) { loud += b.length / 16; hush = 0; } else if (loud) hush += b.length / 16; if (loud || buf.length < 15) buf.push(b); else { buf.push(b); buf.shift(); } }; c.sink = sink;
  try {
    for (;;) {
      await wait(40); guard(c); const k = c.keys.shift(); if (k !== undefined) { if (c.outLen) c.flush(); if (keys.includes(k)) { c.said('cust', 'ضغط ' + k, true); return k; } if (k !== '#' && k !== '*') return 'x'; continue; }
      if (c.outLen) { t0 = Date.now(); continue; } t0 = t0 || Date.now();
      if (loud > 200 && (hush > (o.quiet || 800) || Date.now() - t0 > (o.max || 9000))) { const a = Buffer.concat(buf); buf = []; loud = hush = 0; c.sink = null; let x = ''; try { x = String(await Promise.race([c.stt(a), wait(12000)]) || '').trim(); } catch (e) { console.log('[menu] stt', e.message); } guard(c); if (x) c.said('cust', x, true); else if (c.tones && Date.now() - c.tones.near < 15000) return 'x'; if (o.free) return x; if (c.keys.length) { c.sink = sink; continue; } return pick(x, keys, o.names) || (x ? 'x' : ''); }
      if (!loud && Date.now() - t0 > ms) return '';
    }
  } finally { c.sink = null; }
}
/** السؤال لحد 3 مرات. null = ما ردش خالص */
async function ask(c, t, keys, names) { let pre = ''; for (let i = 0; i < 3; i++) { if (pre) await say(c, pre); const k = await hear(c, t, keys, {names}); if (k && k !== 'x') { c.miss = 0; return k; } c.miss = (c.miss || 0) + 1; if (c.miss >= 2 && c.cfg.ai && !c.smart && c.mode === 'menu') { c.smart = true; throw new Smart(); } pre = k === 'x' ? T.bad : T.again; } return null; }
const keysOf = s => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'].filter(k => s.includes('اضغط ' + (k === '0' ? 'صفر' : N[k])));
const q = async (c, k) => { const r = await ask(c, T[k], keysOf(T[k]), NAMES[k]); if (r === null) throw new Silent(); if (r === '0') throw new Person(); return r; };
class Silent extends Error {} class Person extends Error {}
class Smart extends Error {}   // الضغطات مش بتوصل من تليفونه: نكمل بالكلام مع الموظف الآلي
const units = (n, t) => n === 1 ? 'مكيف واحد ' + t : n === 2 ? 'مكيفين ' + t : n + ' مكيفات ' + t;

async function order(c) {
  const m = await q(c, 'main'), a = {details: 'سيستم 2 (بالأرقام)'}; let work = '', fixed = ''; c.info({service: {1: 'تكييف', 2: 'غرف تبريد وتجميد', 3: 'صيانة عامة'}[m]});
  if (m === '1') {
    const w = await q(c, 'ac'); work = {1: 'غسيل', 3: 'تركيب'}[w] || ''; if (w === '4') work = await q(c, 'move') === '1' ? 'فك' : 'نقل'; if (w === '2') fixed = {1: 'المكيف ما يبرد', 2: 'المكيف ينقط ماء', 3: 'المكيف ما يشتغل', 4: 'صوت أو ريحة من المكيف', 5: 'صيانة مكيف'}[await q(c, 'fault')];
    const ty = AC[+(await q(c, 'type')) - 1], n = await ask(c, T.qty, ['1', '2', '3', '4', '5', '6', '7', '8', '9']); if (n === null) throw new Silent(); a.qty = n; a.service = (fixed || work) + ' ' + units(+n, ty[1]); c.info({service: a.service, qty: n});
    if (work) {
      const p = {work, type: ty[1], qty: +n}; if (work === 'غسيل' && ty[1] === 'سبليت') { p.inner_only = await q(c, 'side') === '2'; a.service += p.inner_only ? ' (داخلي بس)' : ' (داخلي وخارجي)'; } let r = await c.site('/cc/price', {uid: c.uid, kind: c.kind, from: c.from, test: c.test, ...p});
      for (let i = 0; i < 6 && r.price; i++) { c.info({price: r.price}); await say(c, 'السعر ' + (r.say || r.price + ' ريال') + '.'); const k = await q(c, r.final ? 'last' : 'deal'); if (k === '1') break; r = await c.site('/cc/price', {uid: c.uid, kind: c.kind, from: c.from, test: c.test, ...p, lower: true}); } if (!r.price) await say(c, T.after);
    } else await say(c, T.after);
  } else if (m === '2') { a.service = {1: 'صيانة غرفة تبريد', 2: 'صيانة غرفة تجميد', 3: 'تركيب غرفة تبريد أو تجميد'}[await q(c, 'cold')]; }
  else a.service = {1: 'سباكة', 2: 'كهرباء', 3: 'نجارة', 4: 'صيانة عامة'}[await q(c, 'home')];
  c.info({service: a.service}); a.city = await q(c, 'city') === '1' ? 'مكة' : 'جدة'; c.info({city: a.city}); a.time = {1: 'أقرب وقت', 2: 'بكرة الصباح', 3: 'بكرة المساء'}[await q(c, 'time')]; c.info({time: a.time});
  for (let i = 0; i < (c.from ? 1 : 2) && !a.district; i++) { await say(c, T.who); c.push(beep(300)); await c.drained(); const x = await listen(c, 9000); if (x) { a.district = x.slice(0, 80); c.info({district: a.district}); a.details += '. قال: ' + x.slice(0, 200); } }
  const k = await ask(c, `طلبك: ${a.service}، في ${a.city}، ${a.time}. ` + T.ok, ['1', '2', '0']); if (k === null) throw new Silent(); if (k === '0') throw new Person(); if (k === '2') return order(c);
  let r; try { r = await c.site('/cc/order', {uid: c.uid, kind: c.kind, from: c.from, test: c.test, ...a}); } catch (e) { console.log('[menu] order', e.message); await say(c, T.fail); throw new Person(); }
  c.order = {...a, ...r}; if (r.phone) { c.io.event({ev: 'phone'}); await say(c, T.phone); for (let i = 0; i < 450 && !c.order.number; i++) { await wait(100); guard(c); } if (!c.order.number) return; }
  await say(c, 'تم تسجيل طلبك' + (/^\d+$/.test(c.order.number || '') ? ' رقم ' + String(c.order.number).split('').join(' ') : '') + '. ' + (c.from && await c.whatsapp() ? T.wa : 'والتفاصيل توصلك واتساب.'));
}
/** كلام حر بعد الصفارة */
async function listen(c, max, stop = []) {
  let buf = [], loud = 0, hush = 0; const t = Date.now(); c.keys = []; c.sink = b => { buf.push(b); if (rms(b) > 400) { loud += b.length / 16; hush = 0; } else if (loud) hush += b.length / 16; };
  try { for (;;) { await wait(50); guard(c); const k = c.keys.shift(); if (k !== undefined && (stop.includes(k) || k === '#')) break; const d = Date.now() - t; if (d > max || (loud > 250 && hush > 1600) || (!loud && d > 6000)) break; } } finally { c.sink = null; }
  if (loud < 250) return ''; let x = ''; try { x = String(await Promise.race([c.stt(Buffer.concat(buf)), wait(15000)]) || '').trim(); } catch (e) { console.log('[menu] stt', e.message); } guard(c); if (x) c.said('cust', x, true); return x;
}
/** عايز خدمة العملاء: رن وتحويل، ولو محدش رد يرجع يكمل. true = اتكلم مع حد */
async function person(c) {
  c.human = c.human || 'العميل طلب خدمة العملاء (سيستم 2)'; c.tried = false; if (c.move) c.move(c.human).catch(e => console.log('[need]', e.message)); await say(c, T.hold); const t = Date.now(); let n = 1;
  while (!c.tried && Date.now() - t < (c.pure ? 30000 : 60000)) { await wait(100); guard(c); if (Date.now() - t > n * 14000) { n++; await say(c, T.still); } }
  const k = await ask(c, T.none, ['1', '2']); if (k === '2') { await c.leave(); guard(c); return 'bye'; } return k ? '' : 'bye';
}
export async function menu(c) {
  c.streaming = false; c.listen = true; let first = true, want = false;
  for (let turn = 0; turn < 12 && !c.done; turn++) {
    try {
      if (first) { first = false; c.onkey = () => { c.keep = true; c.flush(); if (c.idle) { const g = c.idle; c.idle = null; g(); } }; try { await c.say('menu'); } finally { c.onkey = null; } guard(c); }
      if (want) { want = false; if (await person(c) === 'bye') break; } await order(c); const k = await ask(c, T.more, ['1', '2', '0']); if (k === '0') throw new Person(); if (k !== '1') { await c.say('bye'); break; }
    } catch (e) {
      if (e instanceof Gone) return; if (e instanceof Person) { want = true; continue; }
      if (e instanceof Smart) { await say(c, T.free); await c.drained(); if (await c.ai('back', 'keys')) return; continue; }
      if (e instanceof Silent) { if (!c.human) { want = true; continue; } await c.say('bye'); break; }
      if (e instanceof Held) { if (!await c.person()) return; const k = c.backWhy; c.backWhy = ''; try { if (k === 'none') { const r = await ask(c, T.none, ['1', '2']); if (r === '2') { await c.leave(); return; } if (!r) return; } else { const r = await ask(c, T.more, ['1', '2', '0']); if (r === '0') want = true; else if (r !== '1') { await c.say('bye'); return; } } } catch (x) { if (x instanceof Gone) return; if (!(x instanceof Held)) throw x; await c.person(); } continue; }
      throw e;
    }
  }
  await c.drained();
}
/** سيستم 3 */
export async function rate(c) {
  c.streaming = false; c.listen = true; const o = {uid: c.uid, no: c.about, stars: 0, work: '', note: ''};
  try {
    const s = await ask(c, R.hi, ['1', '2', '3', '4', '5']); if (s) { o.stars = +s; const w = await ask(c, R.work, ['1', '2']); o.work = w === '1' ? 'نعم' : w === '2' ? 'لا' : ''; await say(c, R.note); await c.drained(); if (!c.keys.length) { c.push(beep(300)); await c.drained(); o.note = await listen(c, 30000, ['1']); } }
    if (o.stars) { await say(c, o.stars <= 2 || o.work === 'لا' ? R.bad : R.good); await c.drained(); } else await c.say('bye');
  } catch (e) { if (e instanceof Held) { await c.person(); } else if (!(e instanceof Gone)) throw e; }
  finally { await c.site('/cc/rate', o).catch(e => console.log('[rate]', e.message)); }
}
/** كل الجمل الثابتة، بتتجهز قبل ما السيستم يشتغل */
export const phrases = (s2, s3) => [...(s2 ? Object.values(T) : []), ...(s3 ? Object.values(R) : [])];
