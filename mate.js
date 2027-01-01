/* 👥 دخول حد على مكالمة شغالة (المالك، الفريق، أو ضيف بلينك): صوت، ومايك، ورجوع لوحده لو النت قطع. اللي بيستعمله: cc.js وصفحة الضيف */
(function () {
  'use strict'; const MIC = "registerProcessor('m',class extends AudioWorkletProcessor{constructor(){super();this.b=[]}process(i){const c=i[0][0];if(c){for(const x of c)this.b.push(Math.max(-1,Math.min(1,x))*32767);while(this.b.length>=320)this.port.postMessage(new Int16Array(this.b.splice(0,320)).buffer)}return true}})";
  /** ticket() بيرجع {url, ticket} جديد كل مرة. on(event) = كل اللي بيحصل */
  window.MWCMate = function (ticket, on) {
    let w = null, inC = null, outC = new AudioContext(), strm = null, at = 0, rate = 16000, inn = false, want = false, over = false, tries = 0, seen = 0, iv = null, mute = false, lock = null;
    outC.resume().catch(() => {});
    const micOff = () => { if (strm) strm.getTracks().forEach(t => t.stop()); if (inC) inC.close().catch(() => {}); strm = inC = null; };
    const close = () => { over = true; clearInterval(iv); micOff(); if (outC) outC.close().catch(() => {}); outC = null; if (lock) lock.release().catch(() => {}); lock = null; const x = w; w = null; if (x) { x.onclose = null; x.close(); } };
    const send = o => { if (w && w.readyState === 1) { w.send(JSON.stringify(o)); return true; } return false; };
    const play = d => { if (!outC || outC.state !== 'running') return; const i = new Int16Array(d); if (!i.length) return; const b = outC.createBuffer(1, i.length, rate), c = b.getChannelData(0); for (let k = 0; k < i.length; k++) c[k] = i[k] / 32768; const s = outC.createBufferSource(); s.buffer = b; s.connect(outC.destination); if (at < outC.currentTime || at > outC.currentTime + 1) at = outC.currentTime + 0.12; s.start(at); at += b.duration; };
    async function go() {
      let t; try { t = await ticket(); } catch (e) { if (tries && tries < 8 && !e.code) return again(); over = true; on({ev: 'no', m: e.message}); return close(); } if (over) return; const me = w = new WebSocket(t.url); me.binaryType = 'arraybuffer'; seen = Date.now(); me.onopen = () => me.send(JSON.stringify({ticket: t.ticket}));
      me.onmessage = e => { seen = Date.now(); if (typeof e.data !== 'string') return play(e.data); const j = JSON.parse(e.data); if (j.ev === 'tk') return; if (j.ev === 'listen') { const was = inn; rate = j.rate; inn = false; tries = 0; if (want) return send({take: 1}); if (was) micOff(); }   // من غير ما كان جوه = لسه بيفتح المايك، ما نقفلوش عليه
        else if (j.ev === 'join') { rate = j.rate; inn = true; tries = 0; } else if (j.ev === 'end' || j.ev === 'no') { on(j); return close(); } else if (j.ev === 'out') { want = inn = false; micOff(); } on(j); };
      me.onclose = () => { if (w !== me || over) return; w = null; inn = false; again(); };
    }
    const again = () => { if (over) return; if (++tries > 8) { on({ev: 'no', m: 'النت ضعيف والاتصال ما رجعش. الرد الآلي مكمّل مع العميل'}); return close(); } on({ev: 'again', n: tries}); setTimeout(go, Math.min(3000, 300 * tries)); };
    iv = setInterval(() => { if (w && w.readyState === 1 && Date.now() - seen > 9000) { const x = w; x.onclose = null; x.close(); w = null; inn = false; again(); } }, 1500); addEventListener('online', () => { if (!over && !w) go(); });
    go();
    return {
      /** لازم من ضغطة */
      async take() { if (outC) outC.resume(); if (!strm) { try { strm = await navigator.mediaDevices.getUserMedia({audio: {echoCancellation: true, noiseSuppression: true, autoGainControl: true, channelCount: 1}}); } catch (e) { throw new Error('المتصفح محتاج إذن الميكروفون'); } inC = new AudioContext({sampleRate: 16000}); const u = URL.createObjectURL(new Blob([MIC], {type: 'text/javascript'})); await inC.audioWorklet.addModule(u); URL.revokeObjectURL(u); const n = new AudioWorkletNode(inC, 'm'); inC.createMediaStreamSource(strm).connect(n); n.port.onmessage = e => { if (inn && !mute && w && w.readyState === 1) w.send(e.data); }; } want = true; try { lock = await navigator.wakeLock.request('screen'); } catch (e) {} send({take: 1}); },
      back() { want = false; send({back: 1}); }, leave() { want = false; send({leave: 1}); setTimeout(close, 300); }, bye() { send({bye: 1}); }, xfer() { send({xfer: 1}); }, tell(t) { send({tell: t}); }, mute() { mute = !mute; return mute; }, wake() { if (outC) outC.resume(); }, quiet: () => !!outC && outC.state !== 'running', close, get on() { return !!w && !over; }, get inn() { return inn; }, get over() { return over; }
    };
  };
})();
