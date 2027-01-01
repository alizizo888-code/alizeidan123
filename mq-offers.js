/* أكسجين / متقن — نافذة العرض + العد التنازلي + «الآن — فورًا» (owner, 2026-12-23)
 * Loaded by the customer app shell (oxygen11.com/app and mutqan.oxygen11.com/app). Works beside the built app:
 *  - offer cards get a live countdown; a card whose countdown ended (and is not set to renew) is hidden
 *  - tapping an offer opens a popup: price, what's included, warranty, validity + countdown, the owner's terms,
 *    optional note, «تأكيد» → takes the location automatically, records the request, opens WhatsApp
 *  - «أقرب وقت ممكن» on the order page becomes «⚡ الآن — فورًا»: location + WhatsApp straight away
 * Offers and their terms come from the owner's single prices page (desk.oxygen11.com/prices).
 */
(function () {
  if (window.__mqOffersFlow) return; window.__mqOffersFlow = 1
  var PREVIEW = !!window.__mqPreviewOnly   // the owner's prices page: show the popup exactly as customers see it, nothing is sent
  var M = window.__MUTQAN__ || {}, B = M.brand || {}
  var API = String(M.api || '/wp-json/mutqan/v1').replace(/\/$/, '')
  var CORE = B.core !== false && (!B.id || B.id === 'oxygen' || B.id === 'mutqan')
  var HOST = location.hostname
  // oxygen11.com: the owner's fixed call/WhatsApp number; other sites: their own brand number
  var WA = /(^|\.)oxygen11\.com$/.test(HOST) && !/^mutqan\./.test(HOST) ? '966536554731' : (String(B.wa || '').replace(/\D/g, '') || '966549423050')
  var BRAND = B.name || (/^mutqan\./.test(HOST) ? 'متقن' : 'أكسجين')
  var MODES = { wash: 'غسيل', install: 'تركيب', maintenance: 'صيانة' }
  var offers = [], loaded = false

  function ls(k) { try { return localStorage.getItem(k) } catch (e) { return null } }
  function anon() { var a = ls('mutqan_anon'); if (!a || !/^[A-Za-z0-9-]{8,64}$/.test(a)) { a = (Date.now().toString(16) + Math.random().toString(16).slice(2)).slice(0, 32); try { localStorage.setItem('mutqan_anon', a) } catch (e) {} } return a }
  function headers() { var h = { 'Content-Type': 'application/json', 'X-Mutqan-Anon': anon() }, t = ls('mutqan_token'); if (t) h['X-Mutqan-Token'] = t; return h }
  function post(path, body) { return fetch(API + path, { method: 'POST', headers: headers(), body: JSON.stringify(body), credentials: 'omit' }).then(function (r) { return r.json() }).then(function (j) { if (j && j.error) throw new Error(j.error.message || 'error'); return j && j.data }) }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c] }) }

  function endOf(o) { var d = +o.days, s = Date.parse(o.startAt || ''); if (!(d > 0) || !s) return 0; var p = d * 864e5, end = s + p, now = Date.now(); if (now > end && o.renew) end = s + Math.ceil((now - s) / p) * p; return end }
  function expired(o) { var e = endOf(o); return e && e <= Date.now() }
  function left(end) { var ms = Math.max(0, end - Date.now()), d = Math.floor(ms / 864e5), h = Math.floor(ms % 864e5 / 36e5), m = Math.floor(ms % 36e5 / 6e4), s = Math.floor(ms % 6e4 / 1e3), z = function (n) { return (n < 10 ? '0' : '') + n }; return (d ? d + ' يوم ' : '') + z(h) + ':' + z(m) + ':' + z(s) }

  var cfg = {}
  function loadCfg() { return post('/db', { op: 'selectShared', coll: 'pricing', filters: {}, opts: { limit: 100 } }).then(function (l) { (l || []).forEach(function (r) { if ((r.serviceId || r.id) === 'ac_calc') cfg = r }) }).catch(function () {}) }
  function n(k) { var v = Number(cfg[k]); return isFinite(v) && v > 0 ? v : 0 }
  // the normal (non-offer) price for the same job, from the owner's price table — so the saving shown is real
  function normal(o) {
    var q = Math.max(1, +o.qty || 1), t = String(o.acType || ''), m = o.acMode
    if (m === 'wash' && /شباك/.test(t) && !/سبليت/.test(t)) { var w = [0, n('win1'), n('win2'), n('win3')]; return q <= 3 ? w[q] : (w[3] ? w[3] + (q - 3) * (n('winExtra') || w[3] / 3) : 0) }
    if (m === 'wash') { var s = [0, n('split1'), n('split2'), n('split3'), n('split4'), n('split5')]; if (s[q]) return s[q]; var top = s[5] ? 5 : s[4] ? 4 : 3; return s[top] ? s[top] + (q - top) * (n('splitExtra') || s[top] / top) : 0 }
    if (m === 'install') { var T = [0, n('inst1'), n('inst2'), n('inst3'), n('inst4')]; if (T[q]) return T[q]; var l = T[4] ? 4 : T[3] ? 3 : T[2] ? 2 : T[1] ? 1 : 0; if (l) return T[l] + (q - l) * (n('instExtra') || T[l] / l); var u = Number((cfg.installPrices || {})['تركيب مكيف']) || 0; return u * q }
    return 0
  }
  function load() {
    return Promise.all([loadCfg(), post('/db', { op: 'selectShared', coll: 'offers', filters: {}, opts: { limit: 50 } })]).then(function (r) { var l = r[1];
      offers = (l || []).filter(function (o) { return o && !o.deleted && o.active !== false }); loaded = true; scan()
    }).catch(function () {})
  }

  /* ---------- styles ---------- */
  var css = '.mq-cd{display:inline-flex;align-items:center;gap:4px;margin:2px 0 4px;font:800 11px/1.4 inherit;color:#be123c;background:#ffe4e6;border-radius:999px;padding:2px 8px;width:fit-content}'
    + '.mq-ov{position:fixed;inset:0;z-index:2147483000;background:rgba(2,6,23,.6);display:flex;align-items:flex-end;justify-content:center;direction:rtl;font-family:inherit}'
    + '.mq-sh{background:#fff;color:#0f172a;width:min(560px,100%);max-height:92vh;overflow:auto;border-radius:22px 22px 0 0;padding:18px 16px calc(16px + env(safe-area-inset-bottom,0px));box-shadow:0 -10px 40px rgba(0,0,0,.25)}'
    + '@media(min-width:700px){.mq-ov{align-items:center}.mq-sh{border-radius:22px}}'
    + '.mq-sh h3{margin:0 0 4px;font-size:19px;font-weight:900}.mq-pr{display:flex;align-items:baseline;gap:8px;margin:6px 0 10px}.mq-pr b{font-size:26px;color:#0284c7}.mq-pr s{color:#94a3b8}'
    + '.mq-im{width:100%;max-height:190px;object-fit:cover;border-radius:16px;margin-bottom:10px}.mq-chips{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 10px}.mq-chips span{background:#f1f5f9;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:800}'
    + '.mq-big{background:#fff1f2;color:#be123c;border-radius:14px;padding:10px;text-align:center;font-weight:900;margin:6px 0 10px}.mq-big small{display:block;font-weight:700;color:#9f1239}'
    + '.mq-t{margin:0 0 10px;padding:0;list-style:none}.mq-t li{padding:6px 0;border-bottom:1px dashed #e2e8f0;font-size:14px;line-height:1.6}'
    + '.mq-sh textarea{width:100%;min-height:64px;border:2px solid #cbd5e1;border-radius:14px;padding:10px;font:inherit;font-size:14px;box-sizing:border-box}'
    + '.mq-go{width:100%;margin-top:10px;border:0;border-radius:16px;padding:14px;font:900 16px inherit;color:#fff;background:#16a34a;cursor:pointer}.mq-go[disabled]{opacity:.7}'
    + '.mq-h{font-weight:900;margin:12px 0 4px;font-size:15px}.mq-v{background:#f0f9ff;border-radius:12px;padding:10px;font-size:14px;line-height:1.8;font-weight:700}.mq-sv{background:#dcfce7;color:#166534;border-radius:999px;padding:2px 10px;font-size:12px;font-weight:900}.mq-big .mq-left{font-size:24px;letter-spacing:1px;margin:4px 0;direction:ltr}'
    + '.mq-x{float:left;border:0;background:#f1f5f9;border-radius:999px;width:34px;height:34px;font-size:18px;cursor:pointer}.mq-hint{font-size:12px;color:#64748b;margin-top:6px;text-align:center}'
  var st = document.createElement('style'); st.textContent = css; (document.head || document.documentElement).appendChild(st)

  /* ---------- location + WhatsApp ---------- */
  function where() {
    return new Promise(function (res) {
      if (!navigator.geolocation) return res(null)
      var done = false, t = setTimeout(function () { if (!done) { done = true; res(null) } }, 7000)
      navigator.geolocation.getCurrentPosition(function (p) { if (done) return; done = true; clearTimeout(t); res({ lat: +p.coords.latitude.toFixed(6), lng: +p.coords.longitude.toFixed(6) }) },
        function () { if (done) return; done = true; clearTimeout(t); res(null) }, { enableHighAccuracy: true, timeout: 6500, maximumAge: 120000 })
    })
  }
  function record(o) {
    // the request lands in the owner's data (orders + the usual new-order alert); WhatsApp opens whatever happens here
    return post('/team', { op: 'groupId' }).then(function (g) { return (g && g.value) || 'main' }).catch(function () { return 'main' }).then(function (gid) {
      return post('/db', { op: 'insertShared', coll: 'orders', data: o, id: null, opts: { groupId: gid, visibleTo: 'creator-and-admin' } })
    }).catch(function () { return null })
  }
  function go(kind, offer, note, btn) {
    if (btn) { btn.disabled = true; btn.textContent = '📍 بنحدد موقعك…' }
    where().then(function (c) {
      var spec = (location.hash.match(/[?&](?:s|specialty|service)=([a-z_]+)/) || [])[1] || 'ac'
      var title = offer ? offer.title : ''
      var order = {
        clientName: '', clientPhone: '', clientType: 'guest', specialtyId: offer ? (offer.specialtyId || 'ac') : spec,
        serviceDetails: offer ? (MODES[offer.acMode] || 'خدمة') + ' — ' + (offer.acType || '') + ' × ' + (offer.qty || 1) + ' (عرض: ' + title + ')' : null,
        qty: offer ? (+offer.qty || 1) : 1,
        acQuote: offer ? { mode: offer.acMode || 'wash', type: offer.acType || 'سبليت', qty: +offer.qty || 1, full: true, warranty: 'بدون', vat: false, total: +offer.price || 0, welcomeOff: 0, offerKey: offer.key || offer.id } : null,
        description: [offer ? '🏷️ عرض: ' + title : '⚡ طلب فوري', note ? '📝 ملاحظة العميل: ' + note : ''].filter(Boolean).join('\n'),
        preferredTime: '⚡ الآن — فورًا', priority: 'urgent', offerKey: offer ? (offer.key || offer.id) : null,
        address: '', lat: c ? c.lat : null, lng: c ? c.lng : null, status: 'new', statusHistory: [{ status: 'new', at: new Date().toISOString(), by: 'client' }],
        source: kind === 'offer' ? 'offer_popup' : 'instant_now', brand: B.id || undefined, deviceId: ls('mutqan_device') || undefined,
      }
      if (btn) btn.textContent = '📲 بنفتح الواتساب…'
      var rec = record(order), timer = new Promise(function (r) { setTimeout(r, 2500) })
      return Promise.race([rec, timer]).then(function (doc) {
        var lines = [
          offer ? '🏷️ *طلب عرض — ' + BRAND + '*' : '⚡ *طلب فوري — ' + BRAND + '*',
          doc && doc.id ? 'رقم الطلب: #' + String(doc.id).slice(-5) : null,
          offer ? '🎁 العرض: ' + title : null,
          offer ? '🛠️ الخدمة: ' + (MODES[offer.acMode] || '') + ' ' + (offer.acType || '') + ' × ' + (offer.qty || 1) : null,
          offer && +offer.price ? '💰 سعر العرض: ' + offer.price + ' ر.س' + (+offer.oldPrice > +offer.price ? ' بدل ' + offer.oldPrice + ' ر.س' : '') : null,
          offer && giftText(offer) ? giftText(offer) : null,
          offer && Array.isArray(offer.extras) && offer.extras.length ? '🎁 هدايا معاه: ' + offer.extras.join('، ') : null,
          offer && offer.warranty ? '🛡️ الضمان: ' + offer.warranty : null,
          offer && endOf(offer) ? '⏳ العرض ساري لحد: ' + fullDate(endOf(offer)) : null,
          '📅 الموعد: ⚡ الآن — فورًا',
          note ? '📝 ملاحظة: ' + note : null,
          c ? '📍 موقعي: https://maps.google.com/?q=' + c.lat + ',' + c.lng : '📍 هبعت الموقع هنا',
        ].filter(Boolean).join('\n')
        location.href = 'https://wa.me/' + WA + '?text=' + encodeURIComponent(lines)
        setTimeout(function () { if (btn) { btn.disabled = false; btn.textContent = '✅ تأكيد والتحويل للواتساب' } }, 4000)
      })
    })
  }

  function giftText(o) { var gq = +o.giftQty || 0; if (o.kind !== 'gift' || !gq) return ''; var bq = +o.buyQty || Math.max(1, (+o.qty || 1) - gq), gu = Math.round(+o.giftUnit || 0)
    return '🎁 ' + (MODES[o.acMode] || 'خدمة') + ' ' + bq + ' و' + (gq === 1 ? 'مكيف زيادة' : gq + ' مكيفات زيادة') + (gu > 0 ? ' بـ ' + gu + ' ر.س للمكيف' : ' هدية مجانًا') }
  // the order form's offer buttons call this (bundle patch): straight to WhatsApp, the form's count/price are not touched
  var lastGo = 0
  window.__mqOffer = function (o) { if (PREVIEW) return previewMsg(o); if (Date.now() - lastGo < 5000) return; lastGo = Date.now(); go('offer', o, '', null) }
  /* ---------- popup ---------- */
  var tick = null
  function close() { var o = document.querySelector('.mq-ov'); if (o) o.remove(); if (tick) { clearInterval(tick); tick = null } }
  function units(q) { q = +q || 1; return q + ' ' + (q > 2 && q < 11 ? 'مكيفات' : q === 2 ? 'مكيفين' : 'مكيف') }
  function fullDate(t) { try { return new Date(t).toLocaleString('ar-SA', { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit' }) } catch (e) { return new Date(t).toLocaleString() } }
  function popup(o) {
    close()
    var q = Math.max(1, +o.qty || 1), pr = +o.price || 0, end = endOf(o), start = Date.parse(o.startAt || '')
    var was = +o.oldPrice > pr ? +o.oldPrice : (normal(o) > pr ? Math.round(normal(o)) : 0), save = was ? was - pr : 0
    var per = pr ? Math.round(pr / q) : 0, m = MODES[o.acMode] || 'خدمة', vat = n('vatPct') || 15
    var owner = String(o.terms || '').split(/\n+/).map(function (x) { return x.trim() }).filter(Boolean)
    var gift = o.kind === 'gift' && +o.giftQty > 0, gq = +o.giftQty || 0, bq = +o.buyQty || Math.max(1, q - gq), gu = Math.round(+o.giftUnit || 0), gn = Math.round(+o.giftNormal || 0)
    var extras = (Array.isArray(o.extras) ? o.extras : []).filter(Boolean)
    var giftLine = gift ? '🎁 ' + m + ' ' + (bq === 2 ? 'مكيفين' : units(bq)) + ' و' + (gq === 1 ? 'مكيف زيادة' : units(gq) + ' زيادة') + (gu > 0 ? ' بـ ' + gu + ' ر.س بس للمكيف' + (gn > gu ? ' بدل ' + gn + ' ر.س' : '') : ' هدية مجانًا') : null
    var parts = [
      giftLine,
      '🛠️ الخدمة: ' + m + ' ' + (o.acType || 'مكيف'),
      '🔢 العدد: ' + units(q),
      o.acMode === 'wash' ? '🧼 الغسيل للوحدة الداخلية والخارجية' : null,
      '💰 سعر العرض: ' + pr + ' ر.س' + (q > 1 && per ? ' (يعني ' + per + ' ر.س للمكيف)' : ''),
      was ? '🏷️ السعر العادي من غير العرض: ' + was + ' ر.س — بتوفر ' + save + ' ر.س' : null,
    ].concat(extras.map(function (x) { return '🎁 هدية مجانية معاه: ' + x })).filter(Boolean)
    var feats = [
      o.warranty ? '🛡️ ضمان ' + o.warranty + ' على الشغل' : null,
      '👷 فني متخصص يوصلك لحد موقعك',
      '🔍 الفني بيأكد معاك السعر قبل ما يبدأ — ومافيش أي مبلغ زيادة من غير موافقتك',
      '📲 الطلب بيتأكد معاك على الواتساب',
    ].filter(Boolean)
    var rules = owner.length ? owner : gift ? [
      'العرض لـ ' + units(bq + gq) + ' (' + units(bq) + ' بالسعر + ' + (gq === 1 ? 'مكيف' : units(gq)) + (gu > 0 ? ' بـ ' + gu + ' ر.س للمكيف' : ' هدية') + ')',
      'لو العدد أقل من ' + units(bq + gq) + ' بيتحسب بالسعر العادي',
      'الأسعار من غير ضريبة القيمة المضافة ' + vat + '%، وبتتضاف بس لو طلبت فاتورة ضريبية',
      'العرض ما يتجمعش مع خصم تاني',
    ] : [
      'العرض للعدد المكتوب (' + units(q) + ')' + (per ? '، ولو العدد أكتر كل مكيف زيادة بـ ' + per + ' ر.س' : ''),
      'لو العدد أقل من ' + units(q) + ' بيتحسب بالسعر العادي',
      'الأسعار من غير ضريبة القيمة المضافة ' + vat + '%، وبتتضاف بس لو طلبت فاتورة ضريبية',
      'العرض ما يتجمعش مع خصم تاني',
    ]
    var valid = end
      ? (start ? '📅 من ' + fullDate(start) + '<br>' : '') + '⛔ لحد ' + fullDate(end) + (o.renew ? '<br><small>بيتجدد تلقائي بعد ما يخلص</small>' : '')
      : '✅ العرض متاح دلوقتي — ومافيش تاريخ انتهاء محدد ليه حاليًا'
    var sec = function (t, l) { return '<div class="mq-h">' + t + '</div><ul class="mq-t">' + l.map(function (x) { return '<li>' + esc(x) + '</li>' }).join('') + '</ul>' }
    var ov = document.createElement('div'); ov.className = 'mq-ov'
    ov.innerHTML = '<div class="mq-sh" role="dialog" aria-modal="true"><button class="mq-x" aria-label="إغلاق">✕</button>'
      + (o.badge ? '<div style="color:#be123c;font-weight:900;font-size:12px">' + esc(o.badge) + '</div>' : '')
      + '<h3>' + esc(o.title) + '</h3>'
      + (o.image ? '<img class="mq-im" alt="" src="' + esc(o.image) + '" onerror="this.remove()">' : '')
      + (gift ? '<div class="mq-big" style="background:#f0fdf4;color:#166534">' + esc(giftLine) + '</div>' : '')
      + '<div class="mq-pr"><b>' + pr + ' ر.س</b>' + (was ? '<s>' + was + ' ر.س</s><span class="mq-sv">وفّر ' + save + ' ر.س</span>' : '') + '</div>'
      + (end ? '<div class="mq-big">⏳ الوقت المتبقي على العرض<div class="mq-left">' + left(end) + '</div><small>بعدها العرض ' + (o.renew ? 'بيتجدد' : 'بيخلص ومش هيكون متاح') + '</small></div>' : '')
      + sec('📦 العرض بيتكون من إيه', parts)
      + sec('⭐ مميزات العرض', feats)
      + '<div class="mq-h">📅 صلاحية العرض</div><div class="mq-v">' + valid + '</div>'
      + sec('📋 شروط العرض', rules)
      + '<textarea placeholder="📝 ملاحظة (اختياري) — مثال: الدور التالت، المكيف بيسرّب مية…"></textarea>'
      + (PREVIEW ? '<button class="mq-go" disabled style="background:#64748b">👁️ معاينة — ده شكل العرض عند العميل (الزرار مش شغال هنا)</button></div>'
        : '<button class="mq-go">✅ تأكيد والتحويل للواتساب</button><div class="mq-hint">بنحدد موقعك تلقائي ونفتح لك الواتساب على طول — وكل اللي مكتوب هنا بيوصلنا مع طلبك</div></div>')
    document.body.appendChild(ov)
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.className === 'mq-x') close() })
    if (!PREVIEW) ov.querySelector('.mq-go').addEventListener('click', function () { go('offer', o, ov.querySelector('textarea').value.trim().slice(0, 500), this) })
    if (end) tick = setInterval(function () { var el = ov.querySelector('.mq-left'); if (el) el.textContent = left(end); if (end <= Date.now()) { clearInterval(tick); if (!o.renew) { var g = ov.querySelector('.mq-go'); g.disabled = true; g.textContent = '⛔ العرض خلص' } } }, 1000)
  }
  function offerLines(o) {
    return ['🏷️ *طلب عرض — ' + BRAND + '*', '🎁 العرض: ' + o.title, '🛠️ الخدمة: ' + (MODES[o.acMode] || '') + ' ' + (o.acType || '') + ' × ' + (o.qty || 1),
      +o.price ? '💰 سعر العرض: ' + o.price + ' ر.س' + (+o.oldPrice > +o.price ? ' بدل ' + o.oldPrice + ' ر.س' : '') : null, giftText(o) || null,
      Array.isArray(o.extras) && o.extras.length ? '🎁 هدايا معاه: ' + o.extras.join('، ') : null, o.warranty ? '🛡️ الضمان: ' + o.warranty : null,
      endOf(o) ? '⏳ العرض ساري لحد: ' + fullDate(endOf(o)) : null, '📅 الموعد: ⚡ الآن — فورًا', '📍 موقعي: (بيتحط تلقائي من جوال العميل)'].filter(Boolean)
  }
  function previewMsg(o) {
    close()
    var ov = document.createElement('div'); ov.className = 'mq-ov'
    ov.innerHTML = '<div class="mq-sh" role="dialog" aria-modal="true"><button class="mq-x" aria-label="إغلاق">✕</button><h3>👁️ لما العميل يدوس على العرض</h3>'
      + '<div class="mq-hint" style="text-align:right;margin-bottom:8px">بيتحدد موقعه وبيتسجل الطلب عندك، وبيتفتح الواتساب على رقمك بالرسالة دي جاهزة:</div>'
      + '<div style="background:#dcf8c6;border-radius:14px;padding:12px;white-space:pre-wrap;line-height:1.9;font-size:14px">' + esc(offerLines(o).join('\n')) + '</div></div>'
    document.body.appendChild(ov)
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.className === 'mq-x') close() })
  }
  function nowSheet() {
    close()
    var ov = document.createElement('div'); ov.className = 'mq-ov'
    ov.innerHTML = '<div class="mq-sh" role="dialog" aria-modal="true"><button class="mq-x" aria-label="إغلاق">✕</button><h3>⚡ الآن — فورًا</h3>'
      + '<div class="mq-hint" style="text-align:right;margin-bottom:8px">بنحدد موقعك تلقائي ونحولك على الواتساب، والفريق يتحرك لك على طول.</div>'
      + '<textarea placeholder="📝 ملاحظة (اختياري)"></textarea><button class="mq-go">📲 اطلب الآن على الواتساب</button></div>'
    document.body.appendChild(ov)
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.className === 'mq-x') close() })
    ov.querySelector('.mq-go').addEventListener('click', function () { go('now', null, ov.querySelector('textarea').value.trim().slice(0, 500), this) })
  }


  /* ---------- «الأسعار التقريبية»: an eye-catching button above the offers → a prices page (owner, 2026-12-23)
   * the page is a full-screen layer with its own history entry, so the phone's normal back closes it and the
   * customer stays on the page he came from (offers / services), never thrown to the home page. */
  var pcss = '.mq-pb{display:flex;align-items:center;gap:10px;width:100%;box-sizing:border-box;margin:0 0 12px;border:0;border-radius:18px;padding:14px 16px;cursor:pointer;color:#fff;font:900 16px/1.4 inherit;text-align:right;direction:rtl;'
    + 'background:linear-gradient(90deg,#f97316,#ef4444,#ec4899,#f97316);background-size:300% 100%;animation:mqg 4s linear infinite,mqp 1.6s ease-in-out infinite;box-shadow:0 0 0 0 rgba(239,68,68,.6)}'
    + '.mq-pb small{display:block;font-weight:700;font-size:12px;opacity:.95}.mq-pb .e{font-size:28px;animation:mqb 1.2s ease-in-out infinite}.mq-pb .go{margin-right:auto;background:#fff;color:#ef4444;border-radius:999px;padding:6px 12px;font-size:13px;white-space:nowrap}'
    + '@keyframes mqg{to{background-position:300% 0}}@keyframes mqp{0%{box-shadow:0 0 0 0 rgba(239,68,68,.55)}70%{box-shadow:0 0 0 12px rgba(239,68,68,0)}100%{box-shadow:0 0 0 0 rgba(239,68,68,0)}}@keyframes mqb{0%,100%{transform:scale(1)}50%{transform:scale(1.2)}}'
    + '.mq-pp{position:fixed;inset:0;z-index:2147482990;background:#f8fafc;color:#0f172a;overflow:auto;direction:rtl;font-family:inherit;padding:0 0 calc(20px + env(safe-area-inset-bottom,0px))}'
    + '.mq-ph{position:sticky;top:0;background:linear-gradient(90deg,#0284c7,#0ea5e9);color:#fff;padding:14px 16px;display:flex;align-items:center;gap:10px;z-index:1}.mq-ph b{flex:1;font-size:18px}.mq-ph button{border:0;background:rgba(255,255,255,.2);color:#fff;border-radius:999px;padding:6px 12px;font:800 14px inherit;cursor:pointer}'
    + '.mq-pw{max-width:620px;margin:0 auto;padding:12px}.mq-pr2{background:#fff;border-radius:16px;padding:12px;margin-bottom:10px;box-shadow:0 1px 4px rgba(0,0,0,.06);display:flex;align-items:center;gap:10px;flex-wrap:wrap}'
    + '.mq-pr2 .nm{flex:1;min-width:150px;font-weight:900}.mq-pr2 .nm small{display:block;color:#64748b;font-weight:700;font-size:12px}.mq-st{display:flex;align-items:center;gap:6px}.mq-st button{width:34px;height:34px;border-radius:10px;border:0;background:#e0f2fe;color:#0369a1;font:900 18px inherit;cursor:pointer}.mq-st span{min-width:26px;text-align:center;font-weight:900}'
    + '.mq-pv{font-weight:900;color:#0284c7;font-size:18px;min-width:80px;text-align:left}.mq-or{border:0;border-radius:12px;background:#16a34a;color:#fff;font:800 13px inherit;padding:8px 12px;cursor:pointer}.mq-sec{font-weight:900;margin:16px 2px 8px;font-size:15px;color:#334155}.mq-nt{font-size:12px;color:#64748b;line-height:1.8;background:#fff7ed;border-radius:12px;padding:10px;margin:6px 0 12px}'
  var ps = document.createElement('style'); ps.textContent = pcss; (document.head || document.documentElement).appendChild(ps)
  var TYPES = ['كونسيلد', 'داكت', 'باكيدج', 'مركزي', 'دولابي', 'كاسيت']
  function pWash(q) { var v = n('split' + q); if (v) return v; var top = n('split5') ? 5 : n('split4') ? 4 : 3, b = n('split' + top); return b ? b + (q - top) * (n('splitExtra') || b / top) : 0 }
  function pWin(q) { var w = [0, n('win1'), n('win2'), n('win3')]; return q <= 3 ? w[q] : (w[3] ? w[3] + (q - 3) * (n('winExtra') || w[3] / 3) : 0) }
  function pInst(q) { var v = n('inst' + q); if (v) return v; for (var l = Math.min(q - 1, 10); l >= 1; l--) { var b = n('inst' + l); if (b) return b + (q - l) * (n('instExtra') || b / l) } var u = Number((cfg.installPrices || {})['تركيب مكيف']) || 0; return u * q }
  function pType(t, q) { var ov = ((cfg.typeOv || {})[t] || {})[q]; if (+ov > 0) return +ov; var u = +((cfg.typeWash || {})[t]) || n('other1'); return u ? u * q : 0 }
  function r5(x) { return Math.round(x / 5) * 5 }
  function services() {
    var L = [['🧼 الغسيل'], { k: 'w', nm: 'غسيل مكيف سبليت', sub: 'الوحدة الداخلية والخارجية', f: pWash }, { k: 'wn', nm: 'غسيل مكيف شباك', f: pWin }]
    TYPES.forEach(function (t) { if (pType(t, 1)) L.push({ k: 't' + t, nm: 'غسيل مكيف ' + t, f: function (q) { return pType(t, q) } }) })
    L.push(['🔧 التركيب والفك'], { k: 'i', nm: 'تركيب مكيف سبليت', sub: 'بالمواسير الموجودة', f: pInst }, { k: 'm', nm: 'فك ونقل وتركيب', f: function (q) { return Math.round(pInst(q) * (1 + n('movePct') / 100)) } })
    if (n('removeUnit')) L.push({ k: 'r', nm: 'فك مكيف فقط', f: function (q) { return n('removeUnit') * q } })
    return L
  }
  var QTY = {}
  function pricesPage(fromPop) {
    if (document.querySelector('.mq-pp')) return
    if (!fromPop) try { history.pushState({ mqPrices: 1, idx: (history.state && history.state.idx || 0) + 1 }, '', location.href) } catch (e) {}
    var pg = document.createElement('div'); pg.className = 'mq-pp'
    var visit = n('visitFee'), vat = n('vatPct') || 15
    pg.innerHTML = '<div class="mq-ph"><button class="mq-bk">→ رجوع</button><b>💰 الأسعار التقريبية للخدمات</b></div><div class="mq-pw"><div class="mq-nt">السعر اللي تحت كل خدمة ثابت للمكيف الواحد. زوّد العدد بـ ➕ والإجمالي بيتحسب معاك على طول. الأسعار تقريبية وغير شاملة الضريبة ' + vat + '%، والفني بيأكد السعر قبل أي شغل.' + (visit ? ' الصيانة وإصلاح الأعطال بتتحدد بعد الكشف (الكشفية ' + visit + ' ر.س).' : ' الصيانة وإصلاح الأعطال بتتحدد بعد الكشف.') + '</div><div class="mq-ls"></div></div>'
    document.body.appendChild(pg); document.documentElement.style.overflow = 'hidden'
    var box = pg.querySelector('.mq-ls')
    function draw() {
      box.innerHTML = services().map(function (s) {
        if (Array.isArray(s)) return '<div class="mq-sec">' + s[0] + '</div>'
        var q = QTY[s.k] || 0, one = Math.round(s.f(1)), v = q ? Math.round(s.f(q)) : 0
        return '<div class="mq-pr2"><div class="nm">' + esc(s.nm) + '<small>' + (one ? one + ' ر.س للمكيف' : 'السعر بعد المعاينة') + (s.sub ? ' · ' + esc(s.sub) : '') + '</small></div><div class="mq-st"><button data-d="-1" data-k="' + esc(s.k) + '">−</button><span>' + q + '</span><button data-d="1" data-k="' + esc(s.k) + '">+</button></div><div class="mq-pv">' + (q ? (v ? v + ' ر.س' : 'بعد المعاينة') : '<small style="color:#94a3b8;font-size:12px">زوّد العدد</small>') + '</div><button class="mq-or" data-o="' + esc(s.k) + '"' + (q ? '' : ' disabled style="opacity:.45"') + '>اطلب</button></div>'
      }).join('')
    }
    draw()
    pg.addEventListener('click', function (e) {
      var t = e.target
      if (t.classList.contains('mq-bk')) { history.back(); return }
      if (t.dataset.d) { var k = t.dataset.k; QTY[k] = Math.max(0, Math.min(50, (QTY[k] || 0) + +t.dataset.d)); draw(); return }
      if (t.dataset.o) { var sv = services().filter(function (x) { return x.k === t.dataset.o })[0]; if (!sv) return; var q = QTY[sv.k] || 0; if (!q) return; var v = Math.round(sv.f(q))
        var msg = 'السلام عليكم، أبغى ' + sv.nm + ' — العدد ' + q + (v ? ' (السعر التقريبي ' + v + ' ر.س)' : '') + ' من صفحة الأسعار في تطبيق ' + BRAND
        location.href = 'https://wa.me/' + WA + '?text=' + encodeURIComponent(msg) }
    })
  }
  function closePrices() { var pg = document.querySelector('.mq-pp'); if (pg) { pg.remove(); document.documentElement.style.overflow = '' } }
  addEventListener('popstate', function () { if (document.querySelector('.mq-pp') && !(history.state && history.state.mqPrices)) closePrices() })
  function priceButton() {
    var b = document.createElement('button'); b.type = 'button'; b.className = 'mq-pb'
    b.innerHTML = '<span class="e">💰</span><span>الأسعار التقريبية للخدمات<small>احسب سعرك في ثانية — غسيل، تركيب، فك ونقل</small></span><span class="go">شوف الأسعار ←</span>'
    b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); pricesPage() }, true)
    return b
  }
  function placeButton(firstCard) {
    if (!CORE || document.querySelector('.mq-pb')) return
    var anchor = null
    if (firstCard && firstCard.parentElement) anchor = firstCard.parentElement
    else if (/^#\/services/.test(location.hash)) { var mn = document.querySelector('main'); anchor = mn && mn.firstElementChild }
    if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(priceButton(), anchor)
  }

  /* ---------- wiring into the app ---------- */
  function byTitle(t) { t = String(t || '').trim(); for (var i = 0; i < offers.length; i++) if (String(offers[i].title || '').trim() === t) return offers[i]; return null }
  function byKey(k) { for (var i = 0; i < offers.length; i++) if (offers[i].id === k || offers[i].key === k) return offers[i]; return null }
  function scan() {
    if (loaded) {
      var hs = document.querySelectorAll('h3'), first = null
      for (var i = 0; i < hs.length; i++) {
        var h = hs[i], o = byTitle(h.textContent); if (!o) continue
        var card = h.closest('.rounded-2xl') || h.parentElement; if (!card || card.closest('.mq-ov')) continue
        if (expired(o)) { card.style.display = 'none'; continue }
        if (!first) first = card
        if (!card.__mq) { card.__mq = 1; card.style.cursor = 'pointer'; card.addEventListener('click', function (oo) { return function (e) { e.preventDefault(); e.stopPropagation(); var c = e.currentTarget; if (c.__busy) return; c.__busy = 1; setTimeout(function () { c.__busy = 0 }, 5000); go('offer', oo, '', null) } }(o), true) }
        var end = endOf(o), cd = card.querySelector('.mq-cd')
        if (end && !cd) { cd = document.createElement('div'); cd.className = 'mq-cd'; h.parentNode.insertBefore(cd, h.nextSibling) }
        if (cd) { var tx = '⏳ ينتهي خلال ' + left(end); if (cd.textContent !== tx) cd.textContent = tx }
      }
    }
    placeButton(loaded ? first : null)
    // «أقرب وقت ممكن» → «⚡ الآن — فورًا»
    var bs = document.querySelectorAll('button')
    for (var j = 0; j < bs.length; j++) {
      var b = bs[j]
      if (!b.__mqNow && /أقرب وقت ممكن/.test(b.textContent)) {
        b.__mqNow = 1
        var tn = document.createTreeWalker(b, NodeFilter.SHOW_TEXT), n; while ((n = tn.nextNode())) n.nodeValue = n.nodeValue.replace('أقرب وقت ممكن', 'الآن — فورًا')
        b.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); nowSheet() }, true)
      }
    }
  }
  // an offer opened by link (#/new?offer=KEY) shows the popup instead of the long order form
  function route() {
    var m = location.hash.match(/^#\/new\?(?:.*&)?offer=([^&]+)/); if (!m) return
    var k = decodeURIComponent(m[1]), show = function () { var o = byKey(k); if (o && !expired(o)) { if (history.state && history.state.idx > 0) history.back(); else location.replace(location.pathname + location.search + '#/offers'); setTimeout(function () { go('offer', o, '', null) }, 80) } }
    loaded ? show() : load().then(show)
  }
  addEventListener('hashchange', route)
  var mo = new MutationObserver(function () { if (!mo.t) mo.t = setTimeout(function () { mo.t = 0; scan() }, 120) })
  if (PREVIEW) { loadCfg(); window.mqPreview = function (o) { previewMsg(o) }; return }
  function start() { mo.observe(document.body, { childList: true, subtree: true }); load().then(route); setInterval(scan, 1000) }
  if (document.body) start(); else document.addEventListener('DOMContentLoaded', start)
})()
