// Kapso (official WhatsApp Cloud API through kapso.ai) as one more line of the hub, beside the QR lines and the center.
//
// One number, kept as line «kapso:<phone_number_id>». Customers who write to it go into the same brain (bot, room, office
// assistant), and every answer to them goes back out through Kapso. The owner pastes the API key, the phone number id and
// the webhook secret in the panel once; the key never comes back out of the hub.
import crypto from 'node:crypto'

export const isKapso = (line) => /^kapso:\S+$/.test(String(line || ''))
const BASE = 'https://api.kapso.ai/meta/whatsapp/v24.0'
const digits = (s) => String(s || '').replace(/\D/g, '')

/** Kapso signs the raw body: hex HMAC-SHA256 with the webhook's secret key, no prefix. */
export function validSig(raw, sig, secret) {
  if (!secret || !sig) return false
  const want = crypto.createHmac('sha256', String(secret)).update(String(raw)).digest('hex')
  const a = Buffer.from(String(sig).trim().replace(/^sha256=/, '')); const b = Buffer.from(want)
  return a.length === b.length && crypto.timingSafeEqual(a, b)
}

/** One webhook body (single or batched) → the inbound messages it carries, in the hub's own shape. */
export function inboundOf(body) {
  const items = Array.isArray(body?.data) ? body.data : [body]
  const out = []
  for (const it of items) {
    const m = it?.message; if (!m) continue
    const k = m.kapso || {}
    if (k.direction && k.direction !== 'inbound') continue
    const type = String(m.type || 'text')
    const conv = it.conversation || {}
    const text = (m.text && m.text.body) || (type === 'audio' && m.audio && m.audio.transcript && m.audio.transcript.text) || (m.transcript && m.transcript.text)
      || (m.image && m.image.caption) || (m.video && m.video.caption) || (m.document && m.document.caption) || (m.button && m.button.text)
      || (m.interactive && ((m.interactive.button_reply && m.interactive.button_reply.title) || (m.interactive.list_reply && m.interactive.list_reply.title))) || k.content || ''
    const phone = digits(m.from || conv.phone_number)
    if (phone.length < 8) continue
    out.push({
      id: String(m.id || ''), phone, name: String(conv.contact_name || ''), kind: type === 'text' ? 'text' : type,
      text: String(text || ''), media: /^https:\/\//.test(String(k.media_url || '')) ? String(k.media_url) : '',
      phoneNumberId: String(it.phone_number_id || conv.phone_number_id || ''),
    })
  }
  return out
}

/** The message body Kapso (Meta Cloud API shape) expects for one outbox row. */
export function payloadOf(row) {
  const to = digits(row.phone)
  let media = String(row.media || '')
  // the hub keeps a voice note as «voice:<url>»: on Kapso it goes as an audio message
  if (/^voice:https:\/\//.test(media)) return { messaging_product: 'whatsapp', to, type: 'audio', audio: { link: media.slice(6) } }
  if (/^https:\/\/\S+\.(?:mp3|ogg|opus|m4a|aac|amr)(?:\?|$)/i.test(media)) return { messaging_product: 'whatsapp', to, type: 'audio', audio: { link: media } }
  if (/^https:\/\//.test(media)) return { messaging_product: 'whatsapp', to, type: 'image', image: { link: media, caption: String(row.text || '').slice(0, 1024) } }
  return { messaging_product: 'whatsapp', to, type: 'text', text: { body: String(row.text || '').slice(0, 4096), preview_url: true } }
}

export function createKapso({ store, log = () => {}, fetchImpl = fetch, inbound = async () => {} }) {
  const cfg = () => store.get('kapso') || {}
  const seen = new Map()   // message id → time: Kapso retries, WhatsApp must not answer twice
  const line = () => { const c = cfg(); return c.on && c.phoneNumberId ? 'kapso:' + c.phoneNumberId : '' }

  function status() {
    const c = cfg()
    return { on: !!c.on, line: line(), phoneNumberId: c.phoneNumberId || '', label: c.label || '', phone: c.phone || '', hasKey: !!c.apiKey, hasSecret: !!c.secret, hook: '/kapso/hook', lastIn: c.lastIn || 0, lastOut: c.lastOut || 0, lastError: c.lastError || '' }
  }

  /** Owner, from the panel. Empty fields keep what is saved, so the key is pasted once and never shown again. */
  function configure(b = {}) {
    const c = { ...cfg() }
    if (b.apiKey) c.apiKey = String(b.apiKey).trim()
    if (b.secret) c.secret = String(b.secret).trim()
    if (b.phoneNumberId) c.phoneNumberId = digits(b.phoneNumberId)
    if (b.phone !== undefined) c.phone = digits(b.phone)
    if (b.label !== undefined) c.label = String(b.label).slice(0, 40)
    if (b.on !== undefined) c.on = !!b.on
    if (c.on && (!c.apiKey || !c.phoneNumberId || !c.secret)) throw new Error('ناقص: مفتاح Kapso، ورقم الـphone number id، وسر الـwebhook')
    store.set('kapso', c)
    log('kapso', 'إعدادات Kapso اتحفظت' + (c.on ? ' — شغّال على ' + (c.label || c.phoneNumberId) : ' — مقفول'))
    return status()
  }

  async function send(row) {
    const c = cfg()
    if (!c.on || !c.apiKey || !c.phoneNumberId) throw new Error('Kapso مش مفعّل')
    const r = await fetchImpl(BASE + '/' + c.phoneNumberId + '/messages', {
      method: 'POST', headers: { 'content-type': 'application/json', 'x-api-key': c.apiKey }, body: JSON.stringify(payloadOf(row)), signal: AbortSignal.timeout(20000),
    })
    const j = await r.json().catch(() => null)
    if (!r.ok) {
      const why = (j && j.error && (j.error.message || j.error.error_user_msg)) || ('HTTP ' + r.status)
      store.set('kapso', { ...cfg(), lastError: String(why).slice(0, 200) })
      // outside the 24-hour window Meta wants an approved template: not retried, the room is told by the caller's log
      if (/24|re-?engage|template/i.test(String(why))) return { skipped: 'Kapso: العميل برا نافذة الـ24 ساعة (محتاج قالب معتمد)' }
      throw new Error('Kapso: ' + why)
    }
    store.set('kapso', { ...cfg(), lastOut: Date.now(), lastError: '' })
    return { waId: (j && j.messages && j.messages[0] && j.messages[0].id) || '' }
  }

  /** POST /kapso/hook — raw body + headers. Answers fast; the brain runs after. */
  function hook(raw, headers) {
    const c = cfg()
    if (!c.on) return { status: 404, body: { error: 'off' } }
    if (!validSig(raw, headers['x-webhook-signature'], c.secret)) return { status: 401, body: { error: 'bad signature' } }
    let body; try { body = JSON.parse(raw || '{}') } catch { return { status: 400, body: { error: 'bad json' } } }
    const ev = String(headers['x-webhook-event'] || 'whatsapp.message.received')
    if (ev !== 'whatsapp.message.received') return { status: 200, body: { ok: true, ignored: ev } }
    const now = Date.now()
    for (const [k, t] of seen) if (now - t > 3600000) seen.delete(k)
    const list = inboundOf(body).filter((m) => !(m.phoneNumberId && m.phoneNumberId !== c.phoneNumberId) && !(m.id && seen.has(m.id)))
    for (const m of list) if (m.id) seen.set(m.id, now)
    if (list.length) store.set('kapso', { ...cfg(), lastIn: now })
    const lineId = 'kapso:' + c.phoneNumberId
    ;(async () => { for (const m of list) { try { await inbound({ line: lineId, phone: m.phone, text: m.text, kind: m.kind, name: m.name, fromMe: false, media: m.media, mime: '' }) } catch (e) { log('error', 'kapso inbound: ' + (e?.message || e)) } } })()
    return { status: 200, body: { ok: true, n: list.length } }
  }

  return { status, configure, send, hook, line, isKapso }
}
