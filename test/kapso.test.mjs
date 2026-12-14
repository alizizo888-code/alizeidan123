// The Kapso line: signature, inbound shapes (single, batched, audio transcript, image), sending, the 24-hour window.
import crypto from 'node:crypto'
import * as K from '../src/kapso.js'
let pass = 0; let fail = 0
const t = (n, ok, x = '') => { if (ok) { pass++; console.log('PASS kapso: ' + n) } else { fail++; console.log('FAIL kapso: ' + n + (x ? '\n   ' + JSON.stringify(x) : '')) } }
const kv = new Map(); const store = { get: (k) => kv.get(k) ?? null, set: (k, v) => kv.set(k, v) }
const sig = (raw, sec = 'sec123') => crypto.createHmac('sha256', sec).update(raw).digest('hex')
const got = []; let fetched = []; let reply = { ok: true, status: 200, json: { messages: [{ id: 'wamid.OUT1' }] } }
const fetchImpl = async (url, o) => { fetched.push({ url, o, body: JSON.parse(o.body) }); return { ok: reply.ok, status: reply.status, json: async () => reply.json } }
const k = K.createKapso({ store, fetchImpl, inbound: async (m) => { got.push(m) } })
const tick = () => new Promise((r) => setTimeout(r, 5))

t('off by default: the hook refuses', k.hook('{}', {}).status === 404)
let err = ''; try { k.configure({ on: true, apiKey: 'k' }) } catch (e) { err = e.message }
t('cannot switch on without key, number id and secret', /ناقص/.test(err))
const st = k.configure({ on: true, apiKey: 'KEY-1', phoneNumberId: '6470159', secret: 'sec123', label: 'الرسمي', phone: '0536554731' })
t('switched on; the key never comes back out', st.on && st.hasKey && st.hasSecret && !JSON.stringify(st).includes('KEY-1') && st.line === 'kapso:6470159', st)
t('saving again with empty key keeps the saved key', k.configure({ apiKey: '', label: 'رسمي' }).hasKey && kv.get('kapso').apiKey === 'KEY-1')

const one = JSON.stringify({ message: { id: 'wamid.1', from: '966501112222', type: 'text', text: { body: 'عايز غسيل مكيف' }, kapso: { direction: 'inbound' } }, conversation: { contact_name: 'سعيد', phone_number: '966501112222', phone_number_id: '6470159' }, phone_number_id: '6470159', is_new_conversation: true })
t('a wrong signature is refused, nothing reaches the brain', k.hook(one, { 'x-webhook-signature': 'abc', 'x-webhook-event': 'whatsapp.message.received' }).status === 401 && !got.length)
let r = k.hook(one, { 'x-webhook-signature': sig(one), 'x-webhook-event': 'whatsapp.message.received' }); await tick()
t('a signed customer text goes to the brain on the kapso line', r.status === 200 && got.length === 1 && got[0].line === 'kapso:6470159' && got[0].phone === '966501112222' && got[0].text === 'عايز غسيل مكيف' && got[0].name === 'سعيد' && !got[0].fromMe, got)
r = k.hook(one, { 'x-webhook-signature': sig(one), 'x-webhook-event': 'whatsapp.message.received' }); await tick()
t('the same message delivered twice is answered once', got.length === 1)
const other = JSON.stringify({ message: { id: 'wamid.2', from: '9665', type: 'text', text: { body: 'x' } }, phone_number_id: '6470159' })
k.hook(other, { 'x-webhook-signature': sig(other) }); await tick()
t('a message with no real phone is dropped', got.length === 1)
const outEv = JSON.stringify({ message: { id: 'wamid.3', from: '966501112222', type: 'text', text: { body: 'ours' }, kapso: { direction: 'outbound' } }, phone_number_id: '6470159' })
k.hook(outEv, { 'x-webhook-signature': sig(outEv), 'x-webhook-event': 'whatsapp.message.received' }); await tick()
t('our own outgoing messages are not answered', got.length === 1)
k.hook(one.replace('wamid.1', 'wamid.9'), { 'x-webhook-signature': sig(one.replace('wamid.1', 'wamid.9')), 'x-webhook-event': 'whatsapp.message.sent' }); await tick()
t('other events (sent/delivered) are acknowledged and ignored', got.length === 1)
const wrongNum = JSON.stringify({ message: { id: 'wamid.4', from: '966501112222', type: 'text', text: { body: 'x' } }, phone_number_id: '999' })
k.hook(wrongNum, { 'x-webhook-signature': sig(wrongNum) }); await tick()
t('a message for another number of the project is ignored', got.length === 1)
const batch = JSON.stringify({ type: 'whatsapp.message.received', batch: true, data: [
  { message: { id: 'wamid.5', from: '966502223333', type: 'audio', audio: { id: 'a1', transcript: { text: 'المكيف بيفصل' } }, kapso: { direction: 'inbound', has_media: true, media_url: 'https://media.kapso.ai/a1.ogg' } }, conversation: { contact_name: 'خالد', phone_number_id: '6470159' }, phone_number_id: '6470159' },
  { message: { id: 'wamid.6', from: '966503334444', type: 'image', image: { id: 'i1', caption: 'ده العطل' }, kapso: { direction: 'inbound', media_url: 'https://media.kapso.ai/i1.jpg' } }, phone_number_id: '6470159' }] })
r = k.hook(batch, { 'x-webhook-signature': sig(batch), 'x-webhook-event': 'whatsapp.message.received' }); await tick()
t('a batched delivery: every message in it reaches the brain', r.body.n === 2 && got.length === 3)
t('a voice note arrives as its transcript, with the audio link', got[1].kind === 'audio' && got[1].text === 'المكيف بيفصل' && got[1].media === 'https://media.kapso.ai/a1.ogg', got[1])
t('a photo arrives with its caption and link', got[2].kind === 'image' && got[2].text === 'ده العطل' && got[2].media === 'https://media.kapso.ai/i1.jpg', got[2])

r = await k.send({ phone: '+966 50 111 2222', text: 'تمام، الطلب اتسجل' })
t('sending: Cloud API text to the number id, with the project key', fetched[0].url === 'https://api.kapso.ai/meta/whatsapp/v24.0/6470159/messages' && fetched[0].o.headers['x-api-key'] === 'KEY-1' && fetched[0].body.to === '966501112222' && fetched[0].body.text.body === 'تمام، الطلب اتسجل' && r.waId === 'wamid.OUT1', fetched[0])
await k.send({ phone: '966501112222', text: 'رد صوتي', media: 'voice:https://oxygen11.com/x.mp3' })
t('a hub voice note goes out as an audio message', fetched[1].body.type === 'audio' && fetched[1].body.audio.link === 'https://oxygen11.com/x.mp3')
await k.send({ phone: '966501112222', text: 'الصورة', media: 'https://oxygen11.com/p.jpg' })
t('a photo goes with the text as its caption', fetched[2].body.type === 'image' && fetched[2].body.image.caption === 'الصورة')
reply = { ok: false, status: 400, json: { error: { message: 'Re-engagement message: more than 24 hours have passed' } } }
r = await k.send({ phone: '966501112222', text: 'x' })
t('outside the 24-hour window: skipped (not retried forever), the reason kept', /24/.test(r.skipped || '') && /24/.test(k.status().lastError))
reply = { ok: false, status: 500, json: {} }
let e2 = ''; try { await k.send({ phone: '966501112222', text: 'x' }) } catch (e) { e2 = e.message }
t('any other failure throws, so the outbox retries it', /Kapso: HTTP 500/.test(e2))
k.configure({ on: false })
e2 = ''; try { await k.send({ phone: '1', text: 'x' }) } catch (e) { e2 = e.message }
t('switched off: nothing is sent', /مش مفعّل/.test(e2) && K.isKapso('kapso:6470159') && !K.isKapso('mwc:0'))

console.log(`\nkapso: ${pass} passed, ${fail} failed`)
process.exit(fail ? 1 : 0)
