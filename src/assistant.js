// The voice office assistant: one library of ready actions between what a person says and what the hub already does.
//
// A sentence (typed, or heard by the browser/phone) → one action from the library → (for anything that changes
// something) a read-back and a spoken «أيوه» → the SAME executor the operations room uses on WhatsApp (brain.room /
// brain.technician), so every rule, log line and customer message stays in one place. What a role may ask for is
// decided here, by the role the SITE vouches for (signed), never by what the speaker claims.
import * as T from './text.js'

const fix = (s) => T.norm(s).replace(/[ـ]/g, '')
// what a voice reads aloud: no markdown stars, no emoji, no links, short
export function speakable(text, max = 420) {
  const s = String(text || '')
    .replace(/https?:\/\/\S+/g, '')
    .replace(/[\u{1F000}-\u{1FFFF}\u{2600}-\u{27BF}\u{FE0F}]/gu, '')
    .replace(/[*_`~#>|]/g, '')
    .replace(/\n{2,}/g, '\n').replace(/[ \t]+/g, ' ').trim()
  if (s.length <= max) return s
  const cut = s.slice(0, max); const i = Math.max(cut.lastIndexOf('\n'), cut.lastIndexOf('. '), cut.lastIndexOf('،'))
  return (i > max * 0.5 ? cut.slice(0, i) : cut).trim() + ' … والباقي على الشاشة.'
}

const FILLER = /^(?:(?:طب|طيب|يلا|خلاص|تمام كده|بعدين)\s*[،,]?\s*)?(?:(?:يا\s*)?(?:مساعد|متقن|اوكسجين|أكسجين)(?=[\s،,]|$)\s*[،,]?\s*)?(?:لو\s*سمحت\s*|من\s*فضلك\s*|ممكن\s*|عايز\s*|عاوز\s*|اعمل\s*لي\s*|اعملي\s*|خلي\s*|قولي\s*|وريني\s*|ورّيني\s*|هات\s*لي\s*|هاتلي\s*)*/
const ORD = '(?:ال)?(?:طلب|اوردر|أوردر)?\\s*(?:رقم\\s*)?#?(\\d{3,})'
const PHONE = '(\\+?[\\d][\\d\\s\\-]{7,17}\\d)'

/** Every action the assistant knows. `roles`: who may ask. `change`: needs a read-back and a yes. */
export const ACTIONS = {
  report: { roles: ['owner', 'operations'], label: 'التقرير' },
  techs: { roles: ['owner', 'operations'], label: 'حالة الفنيين' },
  orders: { roles: ['owner', 'operations'], label: 'الطلبات المفتوحة' },
  cancelled: { roles: ['owner', 'operations'], label: 'الطلبات الملغية' },
  show: { roles: ['owner', 'operations'], label: 'بيانات طلب' },
  who: { roles: ['owner', 'operations'], label: 'مين صاحب الرقم' },
  find: { roles: ['owner', 'operations'], label: 'بحث' },
  approve: { roles: ['owner', 'operations'], change: true, label: 'اعتماد وتوزيع' },
  assign: { roles: ['owner', 'operations'], change: true, label: 'إسناد لفني' },
  unassign: { roles: ['owner', 'operations'], change: true, label: 'سحب من الفني' },
  reopen: { roles: ['owner', 'operations'], change: true, label: 'إرجاع طلب' },
  cancel: { roles: ['owner', 'operations'], change: true, label: 'إلغاء طلب' },
  msg_customer: { roles: ['owner', 'operations'], change: true, label: 'رسالة لعميل' },
  msg_order: { roles: ['owner', 'operations'], change: true, label: 'رد على عميل طلب' },
  tech_step: { roles: ['tech'], label: 'خطوة الفني' },
  tech_jobs: { roles: ['tech'], label: 'مهامي' },
  my_order: { roles: ['customer'], label: 'طلبي' },
  help: { roles: ['owner', 'operations', 'tech', 'customer'], label: 'مساعدة' },
}

const DIG = (s) => String(s || '').replace(/[٠-٩]/g, (c) => '٠١٢٣٤٥٦٧٨٩'.indexOf(c)).replace(/[۰-۹]/g, (c) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(c)).replace(/[ً-ْـ]/g, '').replace(/\s+/g, ' ').trim()
const SAY = '(?:(?:و|ثم )?(?:[قك]وله|[قك]ولها|[قك]ولهم|[قك]ول له|[قك]ول لها)|[اأإ]ن|:|،|,)'
const TO = '(?:ل|لل|إلى|الى|على|علي)?'

export function parse(raw) {
  const original = DIG(raw)
  let t = fix(original).replace(FILLER, '').replace(/[؟?!]+$/g, '').trim()
  t = fix(t)
  const o = original.replace(/^(?:(?:يا\s*)?(?:مساعد|متقن)(?=[\s،,])\s*[،,]?\s*)/, '').replace(/^(?:لو سمحت|من فضلك|ممكن)\s+/, '')
  let m
  if (!t || /^(مساعده|الاوامر|اوامر|ايه الاوامر|تقدر تعمل ايه|help)$/.test(t)) return { id: 'help' }
  // a message to a customer: the words after «وقوله» are the person's own, never normalised
  if ((m = o.match(new RegExp('^(?:[اأإ]بعت|[اأإ]رسل|كلّ?م|رد)\\s*(?:رسالة\\s*)?' + TO + '\\s*(?:ال)?عميل\\s*' + PHONE + '\\s*' + SAY + '?\\s*([\\s\\S]+)$')))) {
    return { id: 'msg_customer', phone: T.intl(m[1]), text: m[2].trim() }
  }
  if ((m = o.match(new RegExp('^(?:[اأإ]بعت|[اأإ]رسل|كلّ?م|رد)\\s*(?:رسالة\\s*)?' + TO + '\\s*(?:ال)?(?:طلب|[اأإ]وردر)\\s*(?:رقم\\s*)?#?(\\d{3,})\\s*' + SAY + '?\\s*([\\s\\S]+)$')))) {
    return { id: 'msg_order', num: m[1], text: m[2].trim() }
  }
  if ((m = o.match(new RegExp('^(?:[اأإ]بعت|[اأإ]رسل|كلّ?م|رد)\\s*(?:رسالة\\s*)?' + TO + '\\s*(?:ال)?عميل\\s+([^\\d:،,]{2,40}?)\\s+' + SAY + '\\s*([\\s\\S]+)$')))) {
    return { id: 'msg_customer', name: m[1].trim(), text: m[2].trim() }
  }
  const nm = (x) => String(x || '').replace(/^(?:ال)?فني\s*/, '').trim()
  if ((m = o.match(new RegExp('^(?:وجّ?[هه]|[اأإ]سند|حوّ?ل|[اأإ]بعت)\\s*(?:ال)?(?:طلب|[اأإ]وردر)?\\s*(?:رقم\\s*)?#?(\\d{3,})\\s*(?:[اإ]لى|لل|ل)\\s*(?:ال)?(?:فني\\s*)?(.+)$'))) && m[2]) return { id: 'assign', num: m[1], name: nm(m[2]) }
  if ((m = t.match(new RegExp('^(?:اعتمد|وزع)\\s*' + ORD)))) return { id: 'approve', num: m[1] }
  if ((m = t.match(new RegExp('^(?:اسحب|فك)\\s*' + ORD)))) return { id: 'unassign', num: m[1] }
  if ((m = t.match(new RegExp('^(?:رجع|ارجع|افتح)\\s*' + ORD)))) return { id: 'reopen', num: m[1] }
  if ((m = o.match(new RegExp('^(?:[اأإ]لغي|[اأإ]لغاء|إلغاء|كنسل)\\s*(?:ال)?(?:طلب|[اأإ]وردر)?\\s*(?:رقم\\s*)?#?(\\d{3,})\\s*([\\s\\S]*)$')))) return { id: 'cancel', num: m[1], why: m[2].trim() }
  if ((m = t.match(/^(?:(?:تفاصيل|بيانات|حاله|فين|افتح)\s*)?(?:ال)?(?:طلب|اوردر)\s*(?:رقم\s*)?#?(\d{3,})$/)) || (m = t.match(/^(?:تفاصيل|بيانات)\s*#?(\d{3,})$/))) return { id: 'show', num: m[1] }
  if ((m = o.match(new RegExp('^(?:مين|من)\\s*(?:صاحب|هو|هي)?\\s*(?:ال)?(?:رقم)?\\s*' + PHONE + '$')))) return { id: 'who', phone: T.intl(m[1]) }
  if ((m = t.match(/^(?:دور|ابحث|لاقي|هات|شوف)\s*(?:لي)?\s*(?:علي|عن)?\s*(?:ال)?(عميل|فاتوره|عرض سعر|عرض)\s*(?:رقم|برقم|باسم|اسمه|اسم|صفته|صفه|بصفه)?\s*(.+)$/))) {
    const kind = /فاتور/.test(m[1]) ? 'invoice' : /عرض/.test(m[1]) ? 'quote' : 'customer'
    const q = o.match(/(?:عميل|فاتورة|عرض سعر|عرض)\s*(?:رقم|برقم|باسم|اسمه|اسم|صفته|صفة|بصفة)?\s*(.+)$/)
    return { id: 'find', kind, q: (q ? q[1] : m[2]).trim() }
  }
  if (/^(?:ال)?(?:تقرير|ملخص|وضع|حاله|ايه الاخبار)/.test(t)) return { id: 'report' }
  if (/^(?:(?:حاله |فين )?(?:ال)?فنيين|فين الفنيين)/.test(t)) return { id: 'techs' }
  if (/^(?:طلباتي|مهامي|ايه مهامي|شغلي)/.test(t)) return { id: 'tech_jobs' }
  if (/^(?:(?:ال)?طلبات(?!ي)|المعلقه|المفتوحه)/.test(t)) return { id: 'orders' }
  if (/^(?:ال)?(?:ملغي|ملغيه|ملغاه|الملغيه)/.test(t)) return { id: 'cancelled' }
  if (/^(?:(?:فين|حاله|ايه اخبار|اخبار)\s*)?طلبي(?:\s*فين)?$|^(?:الفني\s*(?:فين|وصل|جاي)|فين الفني|امتى الفني)/.test(t)) return { id: 'my_order' }
  if (/^(?:طلباتي|مهامي|ايه مهامي|شغلي)/.test(t)) return { id: 'tech_jobs' }
  if (T.stepOf && T.stepOf(original)) return { id: 'tech_step', text: original }
  return null
}

/** The canonical text the room executor already understands. */
export function toRoomText(a) {
  switch (a.id) {
    case 'report': return 'تقرير'
    case 'techs': return 'الفنيين'
    case 'orders': return 'الطلبات'
    case 'cancelled': return 'الملغي'
    case 'show': return 'طلب ' + a.num
    case 'approve': return 'اعتمد ' + a.num
    case 'assign': return 'وجّه ' + a.num + ' الى ' + a.name
    case 'unassign': return 'اسحب ' + a.num
    case 'reopen': return 'رجع ' + a.num
    case 'cancel': return 'الغي ' + a.num + (a.why ? ' ' + a.why : '')
    case 'msg_customer': return 'عميل ' + a.phone + ' ' + a.text
    case 'msg_order': return 'رد ' + a.num + ' ' + a.text
    default: return ''
  }
}

const readBack = (a) => ({
  approve: () => 'هعتمد طلب ' + a.num + ' وأوزّعه على أنسب فني.',
  assign: () => 'هوجّه طلب ' + a.num + ' للفني ' + a.name + '.',
  unassign: () => 'هسحب طلب ' + a.num + ' من الفني وأرجّعه للعمليات.',
  reopen: () => 'هرجّع طلب ' + a.num + ' جديد وأبلّغ العميل.',
  cancel: () => 'هلغي طلب ' + a.num + (a.why ? ' بسبب: ' + a.why : '') + '.',
  msg_customer: () => 'هبعت للعميل ' + (a.label || ('0' + String(a.phone || '').replace(/\D/g, '').slice(-9))) + ' الرسالة دي: ' + a.text + '.',
  msg_order: () => 'هرد على عميل طلب ' + a.num + ' بالرسالة دي: ' + a.text + '.',
}[a.id]?.() || '')

const digitsOf = (s) => String(s || '').replace(/[٠-٩]/g, (c) => '٠١٢٣٤٥٦٧٨٩'.indexOf(c)).replace(/\D/g, '')
const KINDS = ['customer', 'invoice', 'quote']
/** What the free-speech step returned → an action, or null. Numbers and phones must really be in the sentence; nothing else is trusted. */
export function fromIntent(r, said) {
  if (!r || typeof r.id !== 'string' || r.id === 'none' || !ACTIONS[r.id] || r.id === 'help') return null
  const spoken = digitsOf(said); const str = (v, n) => String(v == null ? '' : v).trim().slice(0, n)
  const num = (v) => { const d = digitsOf(v); return /^\d{3,}$/.test(d) && spoken.includes(d) ? d : '' }
  // the site may hide phone numbers from the AI («[رقم]»): when the model could not see the number, the one number really
  // spoken in the sentence is used — never a number that was not said, and never a guess between two
  const saidPhones = [...new Set((String(said || '').replace(/[٠-٩]/g, (c) => '٠١٢٣٤٥٦٧٨٩'.indexOf(c)).match(/\+?\d[\d\s-]{7,16}\d/g) || []).map((x) => x.replace(/\D/g, '')).filter((d) => d.length >= 9 && d.length <= 15))]
  const phone = (v) => { const d = digitsOf(v); if (d.length >= 9 && d.length <= 15 && spoken.includes(d.slice(-9))) return T.intl(d); return saidPhones.length === 1 && (!d || d.length < 9) ? T.intl(saidPhones[0]) : '' }
  switch (r.id) {
    case 'report': case 'techs': case 'orders': case 'cancelled': case 'tech_jobs': return { id: r.id, viaAi: true }
    case 'show': case 'approve': case 'unassign': case 'reopen': { const n = num(r.num); return n ? { id: r.id, num: n, viaAi: true } : null }
    case 'cancel': { const n = num(r.num); return n ? { id: 'cancel', num: n, why: str(r.why, 200), viaAi: true } : null }
    case 'assign': { const n = num(r.num); const nm = str(r.name, 40).replace(/^(?:ال)?فني\s*/, ''); return n && nm.length >= 2 ? { id: 'assign', num: n, name: nm, viaAi: true } : null }
    case 'who': { const ph = phone(r.phone); return ph ? { id: 'who', phone: ph, viaAi: true } : null }
    case 'find': { const q = str(r.q, 60); return KINDS.includes(r.kind) && q ? { id: 'find', kind: r.kind, q, viaAi: true } : null }
    case 'msg_order': { const n = num(r.num); const tx = str(r.text, 600); return n && tx ? { id: 'msg_order', num: n, text: tx, viaAi: true } : null }
    case 'msg_customer': {
      const tx = str(r.text, 600); if (!tx) return null
      const ph = (r.phone || (!r.name && saidPhones.length === 1)) ? phone(r.phone) : ''; if (r.phone && !ph) return null
      if (ph) return { id: 'msg_customer', phone: ph, text: tx, viaAi: true }
      const nm = str(r.name, 40); return nm.length >= 2 ? { id: 'msg_customer', name: nm, text: tx, viaAi: true } : null
    }
    case 'tech_step': { const tx = str(r.text, 40); return T.stepOf && T.stepOf(tx) ? { id: 'tech_step', text: tx, viaAi: true } : null }
    default: return null
  }
}

export const HELP = 'أقدر: تقرير اليوم، حالة الفنيين، الطلبات المفتوحة، تفاصيل طلب برقمه، البحث عن عميل أو فاتورة أو عرض سعر بالاسم أو الرقم، '
  + 'اعتماد طلب، توجيه طلب لفني، سحبه، إلغاءه، وإرسال رسالة لعميل. أي حاجة بتغيّر شيء هقولك عليها وأستنى «أيوه».'
const TECH_HELP = 'قولي «طلباتي» أو بلّغني بخطوتك: قبلت، في الطريق، وصلت، شغال، تم.'

/**
 * @param brain  { room(w,text), technician(w,text) }   what the hub already runs for WhatsApp
 * @param wp     the signed questions to the site (who / order / find)
 */
export function createAssistant({ brain, wp, store, log = () => {}, now = () => Date.now(), ttlMs = 90000 }) {
  const pend = new Map()     // session → { a, w, at } the one thing waiting for «أيوه»
  const pick = new Map()     // session → { list, a, at } several matches: say which one
  const sweep = () => { for (const [k, v] of pend) if (now() - v.at > ttlMs) pend.delete(k); for (const [k, v] of pick) if (now() - v.at > ttlMs) pick.delete(k) }
  const out = (say, extra = {}) => ({ say: speakable(say), text: String(say || ''), ...extra })
  const audit = (w, a, how) => { try { store.log('assistant', (w.name || '—') + ' [' + w.role + '] ' + a.id + ' ' + how + ' ' + JSON.stringify({ ...a, text: a.text ? String(a.text).slice(0, 60) : undefined })) } catch {} }

  async function run(w, a) {
    if (a.id === 'tech_step') { const r = await brain.technician(w, a.text); return r }
    if (a.id === 'tech_jobs') {
      // fresh from the site (the WhatsApp path would note «طلباتي» on his open order instead of answering it)
      let jobs = w.jobs || []
      try { const f = w.phone ? await wp('who', { phone: w.phone }) : null; if (f && f.kind === 'tech') jobs = f.jobs || [] } catch {}
      if (!jobs.length) return 'مفيش طلبات مفتوحة معاك دلوقتي.'
      return 'معاك ' + jobs.length + ' ' + (jobs.length === 1 ? 'طلب' : 'طلبات') + ': ' + jobs.slice(0, 6).map((o) => T.num(o) + ' — ' + (o.service || 'صيانة') + ' — ' + (o.statusLabel || o.status)).join('، ')
    }
    if (a.id === 'my_order') {
      const o = w.phone ? await wp('order', { phone: w.phone, open: true }) : null
      if (!o) return 'مفيش طلب مفتوح على رقمك دلوقتي. لو عايز تطلب خدمة قول «عايز أطلب» أو كلّم الفريق.'
      return 'طلبك رقم ' + T.num(o) + ': ' + (o.statusLabel || o.status || 'جاري') + (o.techName ? '، مع الفني ' + o.techName : '، ولسه بنحدد الفني') + '.'
    }
    if (a.id === 'who') {
      const r = await wp('who', { phone: a.phone }); if (!r) return 'مالقيتش الرقم ده.'
      let name = r.name || ''
      if (!name && r.kind === 'customer') { try { const f = await wp('find', { kind: 'customer', q: a.phone }); const x = (Array.isArray(f) ? f : f?.items || [])[0]; if (x) return 'ده العميل ' + (x.name || '') + ' — ' + [x.title, x.status].filter(Boolean).join(' — ') } catch {} return 'رقم عميل جديد، مالوش طلبات عندنا.' }
      return (name ? name + ' — ' : '') + ({ customer: 'عميل', tech: 'فني', staff: 'من الفريق', line: 'رقم من أرقام الشركة' }[r.kind] || r.kind || 'رقم غير معروف')
    }
    if (a.id === 'find') {
      let r; try { r = await wp('find', { kind: a.kind, q: a.q }) } catch (e) { return 'البحث بالاسم لسه ما اتفعّلش في الموقع: ' + (e.message || e) }
      const list = Array.isArray(r) ? r : (r && r.items) || []
      if (!list.length) return 'مالقيتش ' + ({ customer: 'عميل', invoice: 'فاتورة', quote: 'عرض سعر' }[a.kind]) + ' بـ «' + a.q + '».'
      return 'لقيت ' + list.length + ': ' + list.slice(0, 3).map((x, i) => (i + 1) + ') ' + (x.number ? [x.title, x.name, x.phone, x.status, x.total && (x.total + ' ريال')] : [x.name, x.title, x.phone, x.status]).filter(Boolean).join(' — ')).join(' ، ')
    }
    const r = await brain.room(w, toRoomText(a))
    return r == null ? 'ما فهمتش الأمر ده.' : r
  }

  /** @returns {Promise<{say:string,text:string,confirm?:boolean,done?:boolean}>} */
  async function handle({ who, text, session = 'default' }) {
    sweep()
    const w = { kind: who.role === 'tech' ? 'tech' : 'staff', ...who }
    const role = w.role
    const yesNo = T.isYes(text) ? 'yes' : /^(?:لا|لأ|لاا|الغي|بلاش|وقف|ما تبعتش|مش عايز|cancel|no)(?:\s|$)/.test(fix(text)) ? 'no' : ''
    const p = pend.get(session)
    if (p) {
      if (yesNo === 'yes' && p.w.role === role) {
        pend.delete(session); audit(w, p.a, 'confirmed')
        try { return out(await run(w, p.a), { done: true }) } catch (e) { log('error', 'assistant ' + p.a.id + ': ' + e.message); return out('ما اتنفذش: ' + (e.message || 'خطأ')) }
      }
      pend.delete(session)
      if (yesNo === 'no') { audit(w, p.a, 'declined'); return out('تمام، لغيت. مفيش حاجة اتنفذت.') }
      // anything else: a new sentence replaces the waiting one (never executes it by accident)
    }
    const pk = pick.get(session)
    if (pk) {
      const n = Number(fix(text).match(/\d+/)?.[0]); pick.delete(session)
      const hit = n >= 1 && pk.list[n - 1]
      if (hit) return propose(w, { ...pk.a, phone: T.intl(hit.phone), label: hit.name || hit.phone }, session)
    }
    let a = parse(text)
    // not one of the fixed phrases: the free AI chain may name ONE library action for it (checked here, confirmed as usual)
    if (!a && !yesNo && ['owner', 'operations', 'tech'].includes(role) && String(text || '').trim().length >= 3) {
      try { a = fromIntent(await wp('intent', { text: String(text).slice(0, 400), role }), String(text)) } catch (e) { a = null }
    }
    if (!a) return out(role === 'tech' ? TECH_HELP : 'ما فهمتش. ' + (role === 'customer' ? 'قول «طلبي فين» أو كلّم الفريق.' : 'قول «مساعدة» أعرّفك على اللي أقدر عليه.'), { unknown: true })
    if (a.id === 'help') return out(role === 'tech' ? TECH_HELP : role === 'customer' ? 'اسألني «طلبي فين» أو «الفني فين» وأقولك حالة طلبك.' : HELP)
    const spec = ACTIONS[a.id]
    if (!spec || !spec.roles.includes(role)) { audit(w, a, 'denied'); return out(role === 'customer' ? 'ده مش متاح لحسابك، كلّم الفريق وهيساعدوك.' : 'الأمر ده مش من صلاحياتك.', { denied: true }) }
    if (a.id === 'msg_customer' && a.name && !a.phone) {
      let list = []
      try { const r = await wp('find', { kind: 'customer', q: a.name }); list = (Array.isArray(r) ? r : (r && r.items) || []).filter((x) => x.phone) } catch (e) { return out('البحث بالاسم لسه ما اتفعّلش في الموقع. قولي رقم العميل.') }
      if (!list.length) return out('مالقيتش عميل اسمه «' + a.name + '». قولي رقمه.')
      if (list.length > 1) { pick.set(session, { list: list.slice(0, 5), a, at: now() }); return out('لقيت ' + Math.min(list.length, 5) + ' عملاء: ' + list.slice(0, 5).map((x, i) => (i + 1) + ') ' + (x.name || '') + ' ' + x.phone).join(' ، ') + '. تقصد أنهي رقم؟', { choose: true }) }
      a = { ...a, phone: T.intl(list[0].phone), label: list[0].name || list[0].phone }
    }
    return propose(w, a, session)
  }

  async function propose(w, a, session) {
    const spec = ACTIONS[a.id]
    if (!spec.change) { audit(w, a, 'run'); try { return out(await run(w, a), { done: true }) } catch (e) { log('error', 'assistant ' + a.id + ': ' + e.message); return out('ما اتنفذش: ' + (e.message || 'خطأ')) } }
    if ((a.id === 'msg_customer' || a.id === 'msg_order') && !String(a.text || '').trim()) return out('قولي الرسالة اللي عايزني أبعتها.')
    pend.set(session, { a, w, at: now() })
    audit(w, a, 'asked')
    return out(readBack(a) + ' أنفّذ؟ قول «أيوه» أو «لأ».', { confirm: true, action: a.id })
  }

  return { handle, parse, ACTIONS }
}
