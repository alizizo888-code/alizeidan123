// 🗣️ الشات بوت الصوتي بتاعنا: بيرد ويسعّر ويسجل الطلب من غير أي ذكاء خارجي ولا توكن. آخر سلّم البدايل، فالمكالمة عمرها ما تقف.
import fs from 'node:fs';
const J = JSON.parse(fs.readFileSync(new URL('./kb.json', import.meta.url))), AR = '٠١٢٣٤٥٦٧٨٩';
export const fold = t => String(t || '').replace(/[٠-٩]/g, d => AR.indexOf(d)).replace(/[\u064B-\u0652\u0640]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي').replace(/ئ/g, 'ي').replace(/ؤ/g, 'و').replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/g, ' ').trim();
const stem = w => w.replace(/^(وال|بال|فال|كال|لل|ال|و(?=.{4}))/, '').replace(/(ات|ها|هم|كم|ين|ون|ه|ي)$/, ''), words = t => fold(t).split(' ').map(stem).filter(w => w.length > 2 && !STOP.has(w));
const STOP = new Set('عند عندي عندك هذا هذه ذاك اللي الي لين كيف وش ايش كان يكون بعد قبل لما عشان مثل شوي واحد مكيف مكيفات ابغي ابغا ابي يعني طيب والله'.split(' ').map(x => stem(fold(x))));
const KB = J.kb.map(x => ({a: x.a, id: x.id, k: x.k.map(words).filter(k => k.length)})), DF = new Map(); for (const x of KB) for (const w of new Set(x.k.flat())) DF.set(w, (DF.get(w) || 0) + 1);
/** أقرب رد من المكتبة */
export function lookup(t) { const q = new Set(words(t)); let best = null, top = 0; for (const x of KB) for (const k of x.k) { let hit = 0, all = 0; for (const w of k) { const v = 1 / Math.sqrt(DF.get(w) || 1); all += v; if (q.has(w)) hit += v; } const s = hit / all * Math.min(1, 0.55 + hit * 0.5); if (s > top) { top = s; best = x; } } return top >= 0.62 ? best : null; }
const NUM = {واحد: 1, وحده: 1, واحده: 1, اثنين: 2, اتنين: 2, ثنتين: 2, مكيفين: 2, وحدتين: 2, ثلاث: 3, ثلاثه: 3, تلاته: 3, اربع: 4, اربعه: 4, خمس: 5, خمسه: 5, ست: 6, سته: 6, سبع: 7, سبعه: 7, ثمان: 8, ثمانيه: 8, تمانيه: 8, تسع: 9, تسعه: 9, عشر: 10, عشره: 10, عشرين: 20}, TENS = {عشرين: 20, ثلاثين: 30, اربعين: 40, خمسين: 50, ستين: 60, سبعين: 70, ثمانين: 80, تسعين: 90, ميه: 100, مايه: 100, ميتين: 200, مايتين: 200, مييه: 100};
const qty = (s, bare) => { const m = s.match(/(\d{1,2})(?!\d)\s*(مكيف|وحد|سبليت|شباك|حب)?/); if (m && (bare || m[2] || /مكيف|سبليت|شباك|عدد/.test(s)) && +m[1] > 0 && +m[1] <= 50) return +m[1]; for (const w of s.split(' ')) { const k = NUM[w] ?? NUM[w.replace(/^ال/, '')]; if (k && (bare || /مكيف|سبليت|شباك|عدد|وحد/.test(s))) return k; } return 0; };
const bid = s => { const m = s.match(/(\d{2,4})/); if (m) return +m[1]; let n = 0; for (const w of s.split(' ')) { const v = w.replace(/^(ب|و|ال)/, ''); n += TENS[w] || TENS[v] || 0; } return n; };
const place = s => { const q = ' ' + s + ' ', f = L => L.map(x => [x, fold(x)]).filter(([, y]) => y.length > 3 && (q.includes(' ' + y + ' ') || q.includes(' ب' + y + ' ') || q.includes(' ' + y.replace(/^ال/, 'لل') + ' '))).sort((a, b) => b[1].length - a[1].length)[0]?.[0]; const a = f(J.mk), b = f(J.jd); return {district: a || b || '', city: a && !b ? 'مكة' : b && !a ? 'جدة' : ''}; };
const YES = /^(اي|ايه|ايوه|ايوا|نعم|تمام|طيب|اوكي|اوك|موافق|ابشر|ماشي|صح|اكيد|يلا|خلاص تمام|زين|حلو|مناسب)( |$)|موافق|مناسب(?! لا)|سجل|احجز|اعتمد|توكل/, NO = /^(لا|لاء|مو|ما ابغ|ما ابي|مش)( |$)|ما ابغ|ما ابي|غير مناسب|مو مناسب|مو موافق|الغ/;
const V = {
  hi: ['وعليكم السلام، حياك الله. وش الخدمة اللي تحتاجها؟', 'أهلًا وسهلًا، أنا معك. قل لي وش تحتاج؟'], how: ['بخير الله يسلمك. كيف أقدر أخدمك؟'],
  what: ['أخدمك في غسيل المكيفات وصيانتها وتركيبها، وغرف التبريد، والسباكة والكهرباء. وش اللي تحتاجه؟', 'قل لي وش المشكلة أو الخدمة، وأرتبها لك.'],
  miss: ['ما فهمت عليك زين. تقصد مكيف، ولا غرفة تبريد، ولا خدمة ثانية؟', 'عذرًا، ما وضح لي. قلها لي بكلمة: غسيل، صيانة، تركيب، أو خدمة العملاء.', 'الصوت ما وضح. تبي أوصلك بخدمة العملاء؟'],
  qty: ['كم عدد المكيفات؟', 'تمام، كم مكيف عندك؟'], type: ['وش نوع المكيف: سبليت ولا شباك؟', 'المكيف سبليت، شباك، ولا كاسيت؟'], inner: ['تبي الغسيل داخلي وخارجي، ولا الوحدة الداخلية بس؟'],
  fault: ['وش المشكلة في المكيف؟', 'وش اللي صاير مع المكيف بالضبط؟'], city: ['أنت في مكة ولا جدة؟', 'الموقع في مكة ولا جدة؟'], dist: ['في أي حي؟', 'وش اسم الحي؟'], name: ['وش الاسم الكريم؟', 'باسم مين أسجل الطلب؟'], time: ['متى يناسبك؟ أقرب وقت، ولا وقت محدد؟', 'تبيه أقرب وقت ولا تحدد موعد؟'],
  ok: ['أسجل الطلب؟', 'تمام كذا؟ أعتمد الطلب؟'], deal: ['يناسبك؟', 'تمام معك السعر؟'], more: ['تحتاج شي ثاني؟', 'في شي ثاني أخدمك فيه؟'], bye: ['شكرًا لك، نسعد بخدمتك. مع السلامة.'], ack: ['أبشر.', 'تمام.', 'فهمت عليك.', 'حاضر.'],
  cost: ['السعر يتحدد بعد الكشف، والكشف مجاني لحد مكيفين.'], who: ['أنا المساعد الآلي لأكسجين للصيانة، وأقدر أسعّر لك وأسجل طلبك الآن. ولو تحب تكلم خدمة العملاء قل لي.'],
  pay: ['الدفع بعد ما يخلص الشغل: كاش، مدى، أو تحويل.'], warr: ['الغسيل عليه ضمان خمسة عشر يوم، وضمان القطع والتركيب يوضحه لك الفني حسب الشغل.'], hours: ['نستقبل طلبك في أي وقت، والفني يأكد معك الموعد.'], area: ['نخدم مكة وجدة وكل أحيائها.'], still: ['أنا معك، تفضل.', 'خذ راحتك، أنا أسمعك.', 'أنت معي على الخط؟'], angry: ['حقك علينا، ونعتذر لك. بوصلك الآن بالمسؤول.'], stop: ['ما فيه مشكلة. لو احتجت شي إحنا بالخدمة.'],
};
const WORK = [['غسيل', /غسيل|غسل|اغسل|تغسيل|تنظيف|انظف/], ['نقل', /نقل|انقل/], ['فك', /(^| )(فك|افك|نفك)( |$)/], ['تركيب', /تركيب|اركب|تركب|يركب/]], FAULT = [['المكيف ما يبرد', /يبرد|بارد|هوا.? حار|ضعيف/], ['المكيف ينقط ماء', /ينقط|يقطر|يسرب|تسريب|مويه|ماء/], ['المكيف ما يشتغل', /يشتغل|شغال|طافي|ميت|خربان|خراب|عطلان/], ['صوت من المكيف', /صوت|يطقطق|ازعاج/], ['ريحة من المكيف', /ريح/], ['المكيف يثلج', /ثلج|يتجمد/], ['المكيف يفصل', /يفصل|يطفي|القاطع/], ['تعبئة فريون', /فريون|غاز/]];
const TYPE = [['شباك', /شباك/], ['كاسيت', /كاسيت|كست/], ['دولابي', /دولاب/], ['مخفي', /مخفي|كونسيلد|دكت/], ['مركزي', /مركزي/], ['سبليت', /سبل|سبيل|جداري/]];
/** سؤال البيع اللي في آخر الرد المكتوب: البوت عنده سؤاله هو */
const cut = t => t.replace(/[^.؟!]+[؟?]\s*$/, '').trim() || t;
/** بوت لمكالمة واحدة. turn(text) و tool(name, result) و note(text) بيرجعوا {say, act, args} */
export class Bot {
  constructor({phone = '', site = false} = {}) { this.o = {}; this.ask = ''; this.n = {}; this.misses = 0; this.hasPhone = !!phone; this.site = site; this.price = null; this.saved = false; }
  v(k) { const L = V[k], i = this.n[k] = (this.n[k] ?? -1) + 1; return L[i % L.length]; }
  /** السؤال الناقص عشان الطلب يكمل */
  next(pre = '') {
    const o = this.o, q = (k, t) => { this.ask = k; return {say: (pre + ' ' + t).trim()}; }; if (this.saved) return q('more', this.v('more')); if (!o.service && !o.work && !o.ac) return q('what', this.v('what'));
    if (o.ac || o.work) {
      if (!o.work && !o.fault) return q('fault', this.v('fault')); if (!o.type) return q('type', this.v('type')); if (!o.qty) return q('qty', this.v('qty')); if (o.work === 'غسيل' && o.type === 'سبليت' && o.inner === undefined) return q('inner', this.v('inner'));
      if (o.work && !this.price && !this.noPrice) { this.ask = 'price'; return {say: pre, act: 'price', args: this.args()}; } if (!o.work && !this.toldCost) { this.toldCost = true; pre = (pre + ' ' + this.v('cost')).trim(); }
    }
    if (this.price && !this.agreed) return q('deal', this.v('deal')); if (!o.city) return q('city', this.v('city')); if (!o.district) return q('dist', this.v('dist')); if (!o.name) return q('name', this.v('name')); if (!o.time) return q('time', this.v('time'));
    return q('ok', `${this.title()}، في ${o.city}، ${o.district}، ${o.time}${this.price ? '، بسعر ' + this.price.price + ' ريال' : ''}. ` + this.v('ok'));
  }
  title() { const o = this.o; if (o.service) return o.service; const n = o.qty === 1 ? 'مكيف واحد' : o.qty === 2 ? 'مكيفين' : o.qty + ' مكيفات'; return `${o.work || o.fault + ':'} ${n} ${o.type}` + (o.work === 'غسيل' && o.type === 'سبليت' ? o.inner ? ' داخلي بس' : ' داخلي وخارجي' : ''); }
  args(x = {}) { const o = this.o; return {work: o.work, type: o.type, qty: o.qty, ...(o.work === 'غسيل' && o.type === 'سبليت' ? {inner_only: !!o.inner} : {}), ...x}; }
  human(why, say = '') { this.ask = ''; return {say: say || 'أبشر، أوصلك الآن بخدمة العملاء. خلك معي على الخط.', act: 'need_human', args: {why}}; }
  tool(n, r) {
    if (n === 'price') { if (!r || !r.price) { if (r && r.ask && /داخلي/.test(r.note || '')) { this.o.inner = undefined; return this.next(); } this.noPrice = true; return this.next(this.v('cost')); } const was = this.price; this.price = r; this.ask = 'deal'; return {say: (was && r.price < was.price ? 'عشانك: ' : was ? 'هذا آخر سعر عندنا، ' : '') + (r.say || r.price + ' ريال') + '. ' + this.v('deal')}; }
    if (n === 'save_order') { if (r && r.error) { return this.human('تسجيل الطلب ما كملش: ' + this.title(), 'عذرًا، ما قدرت أسجل الطلب. أوصلك بخدمة العملاء يكملون معك.'); } this.saved = true; this.ask = 'more'; if (!r.number && /خانه|خانة/.test(r.note || '')) return {say: 'طلبك جاهز. اكتب رقم جوالك في الخانة اللي على الشاشة، والتفاصيل توصلك واتساب.'}; return {say: 'تم تسجيل طلبك' + (/^\d+$/.test(r.number || '') ? ' رقم ' + String(r.number).split('').join(' ') : '') + '، والتفاصيل توصلك واتساب. ' + this.v('more')}; }
    if (n === 'need_human') return {say: ''}; return {say: ''};
  }
  /** ملاحظات السيستم ([…]) اللي بتروح للذكاء: هنا ليها رد جاهز */
  note(t) {
    if (/ساكت/.test(t)) return {say: this.v('still')}; if (/المهندس ما رد|المسؤول ما رد/.test(t)) return this.next('المسؤول مشغول الآن، وبيتصل بك أول ما يفضى. وأنا أكمل معك.'); if (/خلّص كلامه|خلص كلامه/.test(t)) { this.saved = this.saved || false; this.ask = 'more'; return {say: this.v('more')}; }
    if (/انقطع|رجعت المكالمة|الاتصال/.test(t)) return this.next('أنا معك.'); if (/كتب رقمه/.test(t)) { this.saved = true; this.ask = 'more'; return {say: 'وصل رقمك وتسجل طلبك. ' + this.v('more')}; } if (/زر التحويل/.test(t)) return {say: 'أبشر، أرن على المسؤول الآن. خلك معي.'}; if (/دقيقة ونص/.test(t)) return this.saved ? {say: ''} : this.next();
    const m = t.match(/السعر الصحيح: ([^.]+)/); if (m) return {say: 'أصحح لك: ' + m[1] + '.'}; if (/وصل من شاشة العميل/.test(t)) return {say: 'وصلت بياناتك، شكرًا لك.'}; return {say: ''};
  }
  turn(text) {
    const s = fold(text), o = this.o, a = this.ask; if (!s) return {say: this.v('miss')}; const before = JSON.stringify(o), had = () => JSON.stringify(o) !== before;
    if (/موظف|خدمه العملاء|الدعم|المهندس|مهندس|المسوول|احد يكلمني|كلمني احد|ادمي|انسان|حولني|المدير/.test(s)) return this.human('العميل طلب خدمة العملاء' + (this.o.ac || this.o.work || this.o.service ? '. ' + [o.service, o.work, o.fault, o.type].filter(Boolean).join(' ') : ''));
    if (/شكوي|اشتكي|زعلان|نصاب|سييء|خربتوا|خربتو|ما جا|ما جاني|تاخر|كذاب|فلوسي/.test(s)) return this.human('شكوى: ' + text.slice(0, 200), this.v('angry'));
    if (/مع السلامه|باي|في امان الله|خلاص شكرا|لا شكرا|انهاء/.test(s) || (a === 'more' && (NO.test(s) || /شكرا|سلامتك|يعطيك/.test(s)))) return {say: this.v('bye'), act: 'end_call', args: {}};
    if (/ريحه غاز|تسريب غاز|تسرب غاز|غاز في|انبوبه|دخان|حريق|شراره|شرار|كهربني|ريحه حرق/.test(s)) { const k = lookup(/غاز|انبوبه/.test(s) ? 'ريحة غاز' : 'شرارة كهرباء'); return {say: /غاز|انبوبه/.test(s) ? 'سلامتك أولًا: لا تشغل أي مفتاح كهرباء أو ولاعة، افتح النوافذ، واخرج من المكان، واتصل 911 الآن.' : k ? k.a : 'سلامتك أولًا: افصل القاطع الرئيسي وابتعد، ولو فيه دخان أو نار اتصل 911 الآن.'}; }
    if (/^(السلام عليكم|سلام عليكم|السلام|سلام)( ورحمه.*)?$/.test(s)) return o.ac || o.work || o.service ? this.next('وعليكم السلام.') : {say: this.v('hi')};
    if (/(^| )(كل كم|كل قد|كيف|ليش|ليه|وش الفرق|متي|كم طن|كم يستغرق|كم ياخذ|هل|ينفع|افضل)( |$)/.test(s) && !/سعر|بكم|ابغي|ابي |احجز/.test(s)) { const k = lookup(text); if (k) { this.misses = 0; return o.ac || o.work || o.service ? this.next(cut(k.a)) : {say: cut(k.a) + ' تحب أسجل لك طلب؟'}; } }
    // اللي قاله عن الخدمة
    const w = WORK.find(x => x[1].test(s)), f = FAULT.find(x => x[1].test(s)), t = TYPE.find(x => x[1].test(s)), ac = /مكيف|تكييف|سبليت|شباك/.test(s); if (this.saved && (w || (f && ac))) { this.o = {city: o.city, district: o.district, name: o.name}; this.saved = this.agreed = false; this.price = null; return this.turn(text); }
    if (/غرف.? (ال)?(تبريد|تجميد)|ثلاجه|فريزر|مستودع بارد/.test(s) && !ac) o.service = (/تركيب|انشاء|بناء|جديد/.test(s) ? 'تركيب ' : 'صيانة ') + (/تجميد|فريزر/.test(s) ? 'غرفة تجميد' : /ثلاجه/.test(s) ? 'ثلاجة' : 'غرفة تبريد'); else if (!ac && !o.ac && !o.work && /سباك|مويه|حمام|مغسله|سخان|انسداد/.test(s)) o.service = 'سباكة: ' + text.slice(0, 90); else if (!ac && !o.ac && !o.work && /كهرب|لمبه|افياش|فيش|قاطع/.test(s)) o.service = 'كهرباء: ' + text.slice(0, 90); else if (!ac && !o.ac && /نجار|باب|دولاب خشب|اثاث/.test(s) && !o.work) o.service = 'نجارة: ' + text.slice(0, 90);
    if (!o.service) { if (w && !/غسال/.test(s)) { if (o.work !== w[0]) { o.work = w[0]; this.price = null; this.agreed = false; } } else if (f && (ac || o.ac || a === 'fault')) { o.fault = o.fault || f[0]; o.ac = 1; } else if (/صيانه|اصلاح|عطل/.test(s) && ac) o.ac = 1; if (ac) o.ac = 1; if (t && (ac || o.ac || o.work || a === 'type')) { if (o.type !== t[0]) { this.price = null; this.agreed = false; } o.type = t[0]; } const n = qty(s, a === 'qty'); if (n && (o.ac || o.work) && a !== 'deal') { if (o.qty !== n) { this.price = null; this.agreed = false; } o.qty = n; } }
    if (o.work === 'غسيل') { if (/خارجي|كامل|الاثنين|كلها|داخلي وخارجي/.test(s)) { if (o.inner !== false) this.price = null; o.inner = false; } else if (/داخلي|الداخليه/.test(s)) { if (o.inner !== true) this.price = null; o.inner = true; } }
    if (a === 'fault' && !o.fault && !o.work) { o.fault = f ? f[0] : 'صيانة مكيف'; if (!f) o.details = text.slice(0, 200); }
    const p = ['city', 'dist', 'fix'].includes(a) || /(^| )(حي|في|بحي|مكه|جده|بمكه|بجده|عند|ساكن|موقعي|شارع)( |$)/.test(s) ? place(s) : {}; if (/مكه/.test(s)) p.city = 'مكة'; if (/جده/.test(s)) p.city = 'جدة'; if (p.city) o.city = p.city; if (p.district) o.district = p.district; else if (a === 'dist' && s.length < 60) o.district = text.replace(/^(في |بحي |حي |انا في )/, '').trim().slice(0, 60);
    const nm = s.match(/(?:اسمي|معك|انا ابو|انا ام) ?([\p{L}]+(?: [\p{L}]+)?)/u); if (nm && /اسمي|معك/.test(nm[0])) o.name = nm[1]; else if (/انا (ابو|ام) /.test(s)) o.name = s.match(/(ابو|ام) [\p{L}]+/u)[0]; else if (a === 'name' && s.length < 40) o.name = text.replace(/^(اسمي|أنا|انا|باسم) /, '').trim().slice(0, 40);
    if (/اقرب وقت|الحين|الان|حالا|ضروري|مستعجل|اليوم|بكر|الصبح|الصباح|العصر|المغرب|العشا|الظهر|المسا|الليل|الخميس|الجمعه|السبت|الاحد|الاثنين القادم|الثلاثاء|الاربعاء|الساعه/.test(s) && (a === 'time' || o.city || /موعد|يجي|تجون/.test(s))) o.time = /اقرب وقت|الحين|الان|حالا|ضروري|مستعجل/.test(s) ? 'أقرب وقت' : text.slice(0, 60); else if (a === 'time') o.time = YES.test(s) ? 'أقرب وقت' : text.slice(0, 60);
    // المفاصلة والموافقة
    if (this.price && !this.agreed) { const b = bid(s); if (/غالي|كثير|خصم|نزل|ارخص|اقل|اخر|تخفيض|راعي|زياده/.test(s) || (b && b < this.price.price && a === 'deal')) return {say: '', act: 'price', args: this.args(b && b < this.price.price ? {bid: b} : {lower: true})}; if (YES.test(s)) { this.agreed = true; return this.next('ممتاز.'); } if (a === 'deal' && NO.test(s)) return {say: '', act: 'price', args: this.args({lower: true})}; }
    if (a === 'ok') { if (YES.test(s) && !NO.test(s)) return {say: 'ثواني أسجله لك.', act: 'save_order', args: this.final()}; if (NO.test(s) && !had()) { this.ask = 'fix'; return {say: 'وش تحب نعدل: الخدمة، المكان، ولا الموعد؟'}; } }
    if (a === 'fix' && !had()) { if (/موعد|وقت/.test(s)) { o.time = ''; return this.next(); } if (/مكان|موقع|حي/.test(s)) { o.city = o.district = ''; return this.next(); } if (/خدم|نوع|عدد/.test(s)) { this.o = {city: o.city, district: o.district, name: o.name, time: o.time}; this.price = null; this.agreed = false; return this.next(); } }
    if (had()) { this.misses = 0; const k = f && !this.advised && o.ac && !o.work ? lookup(text) : null; if (k) { this.advised = true; return this.next(cut(k.a)); } return this.next(this.v('ack')); }
    // أسئلة عامة
    const G = [[/^(السلام|سلام|هلا|اهلا|مرحبا|الو|صباح|مسا)/, o.ac || o.work || o.service ? 'still' : 'hi'], [/كيف حالك|كيفك|شلونك|اخبارك/, 'how'], [/(انت|هذا) (روبوت|الي|ذكاء|مين)|مين معي|من معي|رد الي/, 'who'], [/ضمان/, 'warr'], [/الدفع|ادفع|مدي|كاش|تحويل|تقسيط|شبكه/, 'pay'], [/متي تفتح|دوامكم|مواعيد|تشتغلون/, 'hours'], [/وين موقعكم|وين مكانكم|تخدمون|تغطون/, 'area']].find(x => x[0].test(s)); if (G) { this.misses = 0; const x = V[G[1]] && this.v(G[1]); return ['hi', 'still'].includes(G[1]) && a !== '' && a !== 'what' ? this.next(x) : G[1] === 'hi' || G[1] === 'how' || G[1] === 'who' ? {say: x} : this.next(x); }
    if (/كم|سعر|بكم|تكلف/.test(s)) { this.misses = 0; return o.ac || o.work || o.service ? this.next(o.work ? '' : this.v('cost')) : this.next(); }
    const k = lookup(text); if (k) { this.misses = 0; return o.ac || o.work || o.service ? this.next(cut(k.a)) : {say: cut(k.a) + ' تحب أسجل لك طلب؟'}; }
    if (YES.test(s)) return this.next(); if (NO.test(s)) { this.ask = 'more'; return {say: this.v('stop') + ' ' + this.v('more')}; }
    if (++this.misses >= 3) { this.misses = 0; return this.human('البوت ما فهمش العميل. آخر كلامه: ' + text.slice(0, 150), 'خلني أوصلك بخدمة العملاء يخدمونك أسرع.'); } return this.ask && this.ask !== 'what' && this.misses < 2 ? this.next('عذرًا، ما وضح لي.') : {say: this.v('miss')};
  }
  final() { const o = this.o; return {service: this.title(), name: o.name, city: o.city, district: o.district, qty: o.qty, time: o.time, details: ['الشات بوت الصوتي', o.details].filter(Boolean).join('. ')}; }
}
/** الجمل الثابتة اللي بتتجهز بدري */
export const lines = [...Object.values(V).flat(), 'أبشر، أوصلك الآن بخدمة العملاء. خلك معي على الخط.', 'ثواني أسجله لك.'], answers = J.kb.map(x => x.a);
