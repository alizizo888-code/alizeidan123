// The voice office assistant: what it understands, who may ask what, and that nothing changes without a spoken yes.
import * as A from '../src/assistant.js'
let pass = 0; let fail = 0
const t = (n, ok, x = '') => { if (ok) { pass++; console.log('PASS assistant: ' + n) } else { fail++; console.log('FAIL assistant: ' + n + (x ? '\n   ' + JSON.stringify(x) : '')) } }

const calls = []
const brain = { room: async (w, text) => { calls.push(['room', w.name, text]); return '✅ تم: ' + text }, technician: async (w, text) => { calls.push(['tech', w.name, text]); return 'سجّلت ' + text } }
const lookups = { customer: [{ name: 'أحمد السالم', phone: '0501234567' }] }
const wp = async (op, b) => { calls.push(['wp', op, JSON.stringify(b)]); if (op === 'find') return lookups[b.kind] || []; if (op === 'who') return { kind: 'customer', name: 'أحمد' }; return null }
const logs = []; const store = { log: (k, x) => logs.push([k, x]) }
let clock = 1000000
const mk = () => A.createAssistant({ brain, wp, store, now: () => clock })
const owner = { role: 'owner', name: 'علي' }; const ops = { role: 'operations', name: 'سالم' }; const tech = { role: 'tech', name: 'محمود', phone: '0550000000' }; const cust = { role: 'customer', name: 'زبون', phone: '0560000000' }

// ---- understanding
const p = A.parse
t('help, with and without a greeting', p('مساعدة').id === 'help' && p('يا مساعد، مساعدة').id === 'help' && p('يا مساعد تقرير').id === 'report')
t('report in plain speech', p('وريني تقرير اليوم').id === 'report' && p('تقرير').id === 'report')
t('technicians / orders / cancelled', p('فين الفنيين').id === 'techs' && p('الطلبات المفتوحة').id === 'orders' && p('الملغي').id === 'cancelled')
t('order by number, Arabic-Indic digits too', p('طلب ١٠٠٢').num === '1002' && p('وريني الطلب رقم 1002').id === 'show')
t('assign: «وجّه الطلب ١٠٠٢ للفني محمود»', JSON.stringify(p('وجّه الطلب ١٠٠٢ للفني محمود')) === JSON.stringify({ id: 'assign', num: '1002', name: 'محمود' }), p('وجّه الطلب ١٠٠٢ للفني محمود'))
t('assign: «اسند 1002 لمحمود»', p('اسند 1002 لمحمود')?.name === 'محمود')
t('approve / unassign / reopen', p('اعتمد 1002').id === 'approve' && p('اسحب الطلب 1002').id === 'unassign' && p('رجع طلب 1002').id === 'reopen')
t('cancel keeps the reason as spoken', JSON.stringify(p('الغي الطلب 1002 العميل مش موجود')) === JSON.stringify({ id: 'cancel', num: '1002', why: 'العميل مش موجود' }), p('الغي الطلب 1002 العميل مش موجود'))
const m1 = p('ابعت للعميل 0501234567 وقوله الفني جاي في الطريق')
t('message to a customer by number keeps the words', m1?.id === 'msg_customer' && m1.phone === '966501234567' && m1.text === 'الفني جاي في الطريق', m1)
const m2 = p('رد على طلب 1002 وقوله هنتأخر ربع ساعة')
t('reply on an order', m2?.id === 'msg_order' && m2.num === '1002' && m2.text === 'هنتأخر ربع ساعة', m2)
const m3 = p('ابعت لعميل أحمد وقوله شكرا لك')
t('message by customer name', m3?.id === 'msg_customer' && m3.name === 'أحمد' && m3.text === 'شكرا لك', m3)
t('find a customer / invoice / quote', p('دور على عميل أحمد').kind === 'customer' && p('دور على فاتورة 0501234567').kind === 'invoice' && p('ابحث عن عرض سعر باسم خالد').kind === 'quote')
t('who owns a number', p('مين صاحب الرقم 0501234567').id === 'who')
t('«طلباتي» is the technician\'s own list, not the open orders', p('طلباتي').id === 'tech_jobs' && p('الطلبات').id === 'orders')
t('nonsense is not an action', p('النهارده الجو حلو') === null)

// ---- reading is immediate, changing waits for a yes
let a = mk(); calls.length = 0
let r = await a.handle({ who: owner, text: 'تقرير', session: 's1' })
t('a read runs at once', calls.some((c) => c[0] === 'room' && c[2] === 'تقرير') && r.done)
calls.length = 0
r = await a.handle({ who: owner, text: 'وجّه الطلب 1002 لمحمود', session: 's1' })
t('a change reads back and waits — nothing ran yet', r.confirm && !calls.length && /محمود/.test(r.say), r)
r = await a.handle({ who: owner, text: 'أيوه', session: 's1' })
t('«أيوه» runs exactly the room command', calls.length === 1 && calls[0][2] === 'وجّه 1002 الى محمود' && r.done, calls)
r = await a.handle({ who: owner, text: 'أيوه', session: 's1' })
t('a second «أيوه» does nothing (no replay)', calls.length === 1 && r.unknown, calls)

calls.length = 0
await a.handle({ who: owner, text: 'الغي الطلب 1002 العميل مش موجود', session: 's2' })
r = await a.handle({ who: owner, text: 'لأ', session: 's2' })
t('«لأ» drops it', !calls.length && /لغيت/.test(r.say))
await a.handle({ who: owner, text: 'اسحب 1002', session: 's3' })
r = await a.handle({ who: owner, text: 'طب وريني التقرير', session: 's3' })
t('a new sentence never confirms the old one', calls.length === 1 && calls[0][2] === 'تقرير', calls)
r = await a.handle({ who: owner, text: 'أيوه', session: 's3' })
t('…and the old one is gone', calls.length === 1)

await a.handle({ who: owner, text: 'اعتمد 1003', session: 's4' }); clock += 120000
r = await a.handle({ who: owner, text: 'أيوه', session: 's4' })
t('a yes after 90 seconds does nothing', !calls.some((c) => c[2] === 'اعتمد 1003') && r.unknown)

await a.handle({ who: owner, text: 'اعتمد 1004', session: 's5' })
r = await a.handle({ who: tech, text: 'أيوه', session: 's5' })
t('another role cannot confirm what the owner asked', !calls.some((c) => c[2] === 'اعتمد 1004'))

// ---- messages to customers
calls.length = 0
r = await a.handle({ who: ops, text: 'ابعت للعميل 0501234567 وقوله الفني جاي في الطريق', session: 's6' })
t('message: reads the words back first', r.confirm && /الفني جاي في الطريق/.test(r.say) && !calls.length)
await a.handle({ who: ops, text: 'تمام', session: 's6' })
t('message: goes out through the room «عميل» command, once', calls.length === 1 && calls[0][2] === 'عميل 966501234567 الفني جاي في الطريق', calls)
calls.length = 0
r = await a.handle({ who: ops, text: 'ابعت لعميل أحمد وقوله شكرا لك', session: 's7' })
t('by name: one match → read back with the found number', r.confirm && /أحمد السالم/.test(r.say), r)
await a.handle({ who: ops, text: 'أيوه', session: 's7' })
t('by name: sent to the found number', calls.at(-1)[2] === 'عميل 966501234567 شكرا لك', calls)
lookups.customer = [{ name: 'أحمد السالم', phone: '0501234567' }, { name: 'أحمد علي', phone: '0507654321' }]
r = await a.handle({ who: ops, text: 'ابعت لعميل أحمد وقوله شكرا', session: 's8' })
t('by name: several → asks which, sends nothing', r.choose && /1\)/.test(r.say))
r = await a.handle({ who: ops, text: '2', session: 's8' })
t('…the number picks one, then still waits for yes', r.confirm && /0507654321|966507654321|أحمد علي/.test(r.say))
lookups.customer = []
r = await a.handle({ who: ops, text: 'ابعت لعميل خالد وقوله شكرا', session: 's9' })
t('by name: no match → says so, sends nothing', /مالقيتش/.test(r.say) && !r.confirm)

// ---- search answers read well aloud
const wp2 = async (op, b) => b.kind === 'invoice' ? { items: [{ title: 'فاتورة 77', name: 'سعيد الغامدي', phone: '966501112222', number: '77', total: 350, status: 'issued' }] } : { items: [{ name: 'سعيد', phone: '0501112222', status: 'عميل سابق', title: '2 طلب، منها 2 مكتمل' }] }
const a2 = A.createAssistant({ brain, wp: wp2, store, now: () => clock })
r = await a2.handle({ who: owner, text: 'دور على فاتورة سعيد', session: 'f1' })
t('an invoice answer: title, client, status and amount — no doubled number', /فاتورة 77 — سعيد الغامدي/.test(r.say) && /350 ريال/.test(r.say) && !/رقم 77/.test(r.say), r.say)
r = await a2.handle({ who: owner, text: 'دور على عميل 0501112222', session: 'f2' })
t('a customer answer: name, phone, kind, history', /سعيد — 2 طلب/.test(r.say) && /عميل سابق/.test(r.say), r.say)

// ---- free speech: the AI may only name a library action, and only what was really said survives
let aiSays = null; const aiAsked = []
const wp3 = async (op, b) => { if (op === 'intent') { aiAsked.push(b); if (aiSays instanceof Error) throw aiSays; return aiSays } return wp(op, b) }
const a3 = A.createAssistant({ brain, wp: wp3, store, now: () => clock })
calls.length = 0
aiSays = { id: 'orders' }
r = await a3.handle({ who: owner, text: 'عايز أشوف إيه اللي لسه مستني عندنا النهارده', session: 'ai1' })
t('free speech → a read action, run at once', calls.at(-1)?.[2] === 'الطلبات' && aiAsked[0].role === 'owner', calls)
calls.length = 0
aiSays = { id: 'assign', num: '1002', name: 'محمود' }
r = await a3.handle({ who: owner, text: 'خلي محمود ياخد شغل 1002 ده', session: 'ai2' })
t('free speech → a change still reads back and waits', r.confirm && !calls.length && /محمود/.test(r.say), r)
await a3.handle({ who: owner, text: 'أيوه', session: 'ai2' })
t('…and runs the same room command after the yes', calls.at(-1)?.[2] === 'وجّه 1002 الى محمود', calls)
calls.length = 0
aiSays = { id: 'cancel', num: '9999', why: 'x' }
r = await a3.handle({ who: owner, text: 'الطلب اللي كان متأخر ده كنسله', session: 'ai3' })
t('a number the speaker never said is thrown away', !r.confirm && !calls.length, r)
aiSays = { id: 'msg_customer', phone: '0509999999', text: 'مرحبا' }
r = await a3.handle({ who: owner, text: 'طمن العميل أبو سعد', session: 'ai4' })
t('a phone the speaker never said is thrown away', !r.confirm && !calls.length, r)
aiSays = { id: 'format_disk' }
r = await a3.handle({ who: owner, text: 'امسح كل حاجة بالله عليك', session: 'ai5' })
t('an action that is not in the library does nothing', !r.confirm && !calls.length)
aiSays = new Error('ai down')
r = await a3.handle({ who: owner, text: 'عايز أعرف الوضع كله دلوقتي', session: 'ai6' })
t('AI down → the same «ما فهمتش», nothing else', r.unknown && !calls.length)
aiAsked.length = 0; aiSays = { id: 'report' }
r = await a3.handle({ who: cust, text: 'عايز أعرف الوضع كله دلوقتي', session: 'ai7' })
t('a customer never reaches the AI step', !aiAsked.length && r.unknown)
aiSays = { id: 'approve', num: '1002' }
r = await a3.handle({ who: tech, text: 'اعتمد لي 1002 ده', session: 'ai8' })
t('a technician cannot get an operations action through the AI step', r.denied && !calls.length, r)
aiSays = { id: 'tech_step', text: 'وصلت' }
calls.length = 0
r = await a3.handle({ who: tech, text: 'أنا قدام باب العميل دلوقتي', session: 'ai9' })
t('a technician\'s free sentence becomes a real step', calls.at(-1)?.[0] === 'tech' && calls.at(-1)[2] === 'وصلت', calls)
aiSays = { id: 'tech_step', text: 'اعمل اي حاجة' }
calls.length = 0
r = await a3.handle({ who: tech, text: 'اعمللي اي حاجة بقى', session: 'ai10' })
t('…but only a known step word', !calls.length)
t('fromIntent: spoken digits in Arabic-Indic form still match', A.fromIntent({ id: 'show', num: '1002' }, 'طلب ١٠٠٢')?.num === '1002')
t('fromIntent: find needs a known kind', A.fromIntent({ id: 'find', kind: 'password', q: 'x' }, 'x') === null && A.fromIntent({ id: 'find', kind: 'quote', q: 'خالد' }, 'خالد')?.kind === 'quote')

// ---- the customer: only his own open order, found by the phone the site vouches for
const wp4 = async (op, b) => { calls.push(['wp', op, JSON.stringify(b)]); if (op === 'order' && b.phone === '0560000000' && b.open) return { number: '1007', statusLabel: 'في الطريق', techName: 'محمود' }; return null }
const a4 = A.createAssistant({ brain, wp: wp4, store, now: () => clock })
t('«طلبي فين» / «الفني فين» are the customer\'s', p('طلبي فين').id === 'my_order' && p('الفني فين').id === 'my_order' && p('ايه اخبار طلبي').id === 'my_order')
r = await a4.handle({ who: cust, text: 'طلبي فين', session: 'cu1' })
t('…answered from his own phone: number, status, technician', /1007/.test(r.say) && /في الطريق/.test(r.say) && /محمود/.test(r.say), r.say)
r = await a4.handle({ who: { role: 'customer', name: 'x', phone: '0569999999' }, text: 'الفني فين', session: 'cu2' })
t('…no open order → says so', /مفيش طلب مفتوح/.test(r.say))
r = await a4.handle({ who: owner, text: 'طلبي فين', session: 'cu3' })
t('the owner asking «طلبي فين» is not a customer lookup', r.denied)

// the site hides phone numbers from the AI: the one number really spoken is used, never a made-up one
t('masked phone ([رقم]) → the number spoken in the sentence', A.fromIntent({ id: 'msg_customer', phone: '[رقم]', text: 'الفني قرّب' }, 'طمّن صاحب الرقم 0501112222 إن الفني قرّب')?.phone === '966501112222')
t('…also when the model left the phone out', A.fromIntent({ id: 'msg_customer', text: 'الفني قرّب' }, 'طمّن ٠٥٠١١١٢٢٢٢ إن الفني قرّب')?.phone === '966501112222')
t('…and for «who»', A.fromIntent({ id: 'who', phone: '[رقم]' }, 'الرقم 0501112222 ده بتاع مين')?.phone === '966501112222')
t('…two numbers in the sentence: no guessing', A.fromIntent({ id: 'msg_customer', phone: '[رقم]', text: 'x' }, 'ابعت لـ0501112222 أو 0509999999 x') === null)
t('…a different full number than the one spoken is still refused', A.fromIntent({ id: 'msg_customer', phone: '0509999999', text: 'x' }, 'طمّن 0501112222 x') === null)
t('…no number spoken at all: nothing', A.fromIntent({ id: 'msg_customer', phone: '[رقم]', text: 'x' }, 'طمّن العميل x') === null)

// ---- who may ask what
calls.length = 0
r = await a.handle({ who: cust, text: 'تقرير', session: 'c1' })
t('a customer cannot read the room report', r.denied && !calls.length)
r = await a.handle({ who: cust, text: 'الغي الطلب 1002', session: 'c1' })
t('…nor cancel through the operations command', r.denied && !calls.length)
r = await a.handle({ who: tech, text: 'اعتمد 1002', session: 't1' })
t('a technician cannot dispatch', r.denied && !calls.length)
r = await a.handle({ who: tech, text: 'وصلت', session: 't1' })
t('a technician reports a step through the technician flow', calls[0]?.[0] === 'tech' && calls[0][2] === 'وصلت', calls)
r = await A.createAssistant({ brain, wp: async (op) => op === 'who' ? { kind: 'tech', jobs: [{ number: '1001', service: 'غسيل مكيف', statusLabel: 'في الطريق' }] } : null, store }).handle({ who: tech, text: 'طلباتي', session: 't1' })
t('…and asks for his jobs: listed fresh from the site, nothing noted on an order', /1001 — غسيل مكيف — في الطريق/.test(r.say), r.say)
r = await a.handle({ who: owner, text: 'وصلت', session: 'o1' })
t('the owner saying «وصلت» is not a technician step', r.denied || r.unknown)

import * as TX from '../src/text.js'
t('the assign text is what the room parser really reads (name without a stray ـ)', TX.roomCommand(A.toRoomText({ id: 'assign', num: '1002', name: 'محمود' }))?.name === 'محمود', TX.roomCommand(A.toRoomText({ id: 'assign', num: '1002', name: 'محمود' })))
for (const x of [{ id: 'approve', num: '1002' }, { id: 'unassign', num: '1002' }, { id: 'reopen', num: '1002' }, { id: 'cancel', num: '1002', why: 'سبب' }, { id: 'show', num: '1002' }, { id: 'msg_order', num: '1002', text: 'مرحبا' }]) t('room parser reads ' + x.id + ' exactly', TX.roomCommand(A.toRoomText(x))?.num === '1002')

// ---- voice-friendly output
const sp = A.speakable('📋 *طلب #1002* — جديد\n👤 أحمد — 0501\n🔗 https://x.y/abc')
t('speech has no emoji, stars or links', !/[*📋👤🔗]|https/.test(sp) && /طلب/.test(sp), sp)
t('long answers are cut for the ear, the screen keeps the full text', A.speakable('كلام '.repeat(300)).length < 520)
t('every change is written to the audit log with who and what', logs.some((l) => /علي \[owner\] assign confirmed/.test(l[1])) && logs.some((l) => /سالم \[operations\] msg_customer confirmed/.test(l[1])), logs.slice(0, 3))

console.log(`\n${pass} passed, ${fail} failed`)
process.exit(fail ? 1 : 0)
