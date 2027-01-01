// أدوات الصوت: كله PCM 16 بت أحادي
import {spawn} from 'node:child_process';

/** 24k → 8k للتليفون: فلتر قبل التقليل، وإلا حروف السين والشين والأرقام بتطلع مشوشة. بيفتكر آخر عينات عشان ما يحصلش طقطقة بين كل 20 مللي والتاني */
const TAPS = 95, FIR = (() => { const h = [], m = (TAPS - 1) / 2; for (let i = 0; i < TAPS; i++) { const x = i - m, s = x ? Math.sin(2 * Math.PI * 3600 / 24000 * x) / (Math.PI * x) : 2 * 3600 / 24000; h.push(s * (0.42 - 0.5 * Math.cos(2 * Math.PI * i / (TAPS - 1)) + 0.08 * Math.cos(4 * Math.PI * i / (TAPS - 1)))); } const k = h.reduce((a, b) => a + b, 0); return h.map(x => x / k); })();
export class Phone {
  constructor() { this.old = new Float64Array(TAPS - 1); }
  run(b) {
    const n = b.length >> 1, x = new Float64Array(TAPS - 1 + n), o = Buffer.alloc(Math.floor(n / 3) * 2); x.set(this.old); for (let i = 0; i < n; i++) x[TAPS - 1 + i] = b.readInt16LE(i * 2);
    for (let i = 0; i < o.length / 2; i++) { let s = 0; for (let k = 0; k < TAPS; k++) s += x[i * 3 + k] * FIR[k]; o.writeInt16LE(Math.max(-32768, Math.min(32767, Math.round(s))), i * 2); } this.old = x.slice(n); return o;
  }
}
/** 24k → 16k بفلتر */
const F16 = (() => { const h = [], N = 96, m = (N - 1) / 2; for (let i = 0; i < N; i++) { const x = i - m, s = Math.sin(2 * Math.PI * 7000 / 48000 * x) / (Math.PI * x); h.push(s * (0.42 - 0.5 * Math.cos(2 * Math.PI * i / (N - 1)) + 0.08 * Math.cos(4 * Math.PI * i / (N - 1)))); } const k = h.reduce((a, b) => a + b, 0) / 2; return h.map(x => x / k); })();
export class Wide {   // ×2 وبعدها ÷3، مع ذاكرة بين القطع
  constructor() { this.x = []; this.p = 0; for (let i = 0; i < 48; i++) this.x.push(0); }
  run(b) { for (let i = 0; i + 1 < b.length; i += 2) this.x.push(b.readInt16LE(i)); const o = []; let p = this.p; for (;; p += 3) { const j = p >> 1, r = p & 1; if (j + 47 >= this.x.length) break; let s = 0; for (let k = 0; k < 48; k++) s += this.x[j + 47 - k] * F16[k * 2 + r]; o.push(Math.max(-32768, Math.min(32767, Math.round(s)))); } const d = p >> 1; this.x.splice(0, d); this.p = p - d * 2; const z = Buffer.alloc(o.length * 2); o.forEach((v, i) => z.writeInt16LE(v, i * 2)); return z; }
}
const enc = v => { const s = v < 0 ? 128 : 0; v = Math.min(32635, Math.abs(v)) + 132; let e = 7; for (let m = 0x4000; e > 0 && !(v & m); m >>= 1) e--; return ~(s | e << 4 | v >> e + 3 & 15) & 255; }, DEC = Array.from({length: 256}, (_, b) => { const u = ~b & 255, v = ((u & 15) << 3) + 132 << (u >> 4 & 7); return u & 128 ? 132 - v : v - 132; });
/** بايت واحد للعينة: ربع حجم الصوت القديم تقريبًا على نت التليفون */
export function mu(b) { const o = Buffer.alloc(b.length >> 1); for (let i = 0; i < o.length; i++) o[i] = enc(b.readInt16LE(i * 2)); return o; }
export function unmu(b) { const o = Buffer.alloc(b.length * 2); for (let i = 0; i < b.length; i++) o.writeInt16LE(DEC[b[i]], i * 2); return o; }
/** 16k → 8k */
export function down2(b) { const n = Math.floor(b.length / 4), o = Buffer.alloc(n * 2); for (let i = 0; i < n; i++) o.writeInt16LE((b.readInt16LE(i * 4) + b.readInt16LE(i * 4 + 2)) >> 1, i * 2); return o; }
export function mix(a, b) { const n = Math.max(a.length, b.length) >> 1, o = Buffer.alloc(n * 2); for (let i = 0; i < n; i++) { const s = (i * 2 + 1 < a.length ? a.readInt16LE(i * 2) : 0) + (i * 2 + 1 < b.length ? b.readInt16LE(i * 2) : 0); o.writeInt16LE(Math.max(-32768, Math.min(32767, s)), i * 2); } return o; }
export function rms(b) { const n = b.length >> 1; if (!n) return 0; let s = 0; for (let i = 0; i < n; i++) { const v = b.readInt16LE(i * 2); s += v * v; } return Math.sqrt(s / n); }
export function beep(ms = 500, hz = 1000, rate = 24000) { const n = Math.floor(rate * ms / 1000), o = Buffer.alloc(n * 2); for (let i = 0; i < n; i++) o.writeInt16LE(Math.round(9000 * Math.sin(2 * Math.PI * hz * i / rate) * Math.min(1, i / 240, (n - i) / 240)), i * 2); return o; }

function ff(args, input) {
  return new Promise((ok, no) => { const p = spawn('ffmpeg', ['-hide_banner', '-loglevel', 'error', ...args]); const o = []; let e = ''; p.stdout.on('data', d => o.push(d)); p.stderr.on('data', d => { e += d; }); p.on('error', no); p.stdin.on('error', () => {}); p.on('close', c => c === 0 ? ok(Buffer.concat(o)) : no(new Error('ffmpeg ' + e.slice(0, 200)))); p.stdin.end(input); });
}
/** أي ملف صوت → 24k */
export const decode = buf => ff(['-i', 'pipe:0', '-f', 's16le', '-ac', '1', '-ar', '24000', 'pipe:1'], buf);
/** تسجيل المكالمة: ملف 8k خام → mp3 */
export const mp3 = file => ff(['-f', 's16le', '-ar', '8000', '-ac', '1', '-i', file, '-b:a', '32k', '-f', 'mp3', 'pipe:1'], Buffer.alloc(0));

/** 16k → 24k */
export function up24(b) { const n = b.length >> 1, m = Math.floor(n * 3 / 2), o = Buffer.alloc(m * 2); for (let i = 0; i < m; i++) { const x = i * 2 / 3, k = Math.floor(x), a = b.readInt16LE(k * 2), c = k + 1 < n ? b.readInt16LE(k * 2 + 2) : a; o.writeInt16LE(Math.round(a + (c - a) * (x - k)), i * 2); } return o; }

/**
 * ضغطات الأرقام من صوت المكالمة نفسه (8k). الضغطة على شبكة الجوال بتوصل قصيرة وواطية ونغمة منها أضعف من التانية، وأحيانًا فوقها كلام
 * (مقاسة من مكالمة علي 2027-01-01)، فبنقيس كل 10 مللي على شباك 25 مللي، والرقم بيتاخد بالأغلبية، والكلام بيتعرف من نغماته المضاعفة.
 */
const LO = [697, 770, 852, 941], HI = [1209, 1336, 1477], PAD = ['123', '456', '789', '*0#'], WIN = 205, HOP = 80;
const pw = (f, hz) => { const k = 2 * Math.cos(2 * Math.PI * hz / 8000); let a = 0, c = 0; for (let i = 0; i < WIN; i++) { const x = f[i] + k * a - c; c = a; a = x; } return (a * a + c * c - k * a * c) * 2 / WIN; };
export class Tones {
  constructor() { this.b = Buffer.alloc(0); this.h = []; this.on = ''; this.off = 0; this.near = 0; }
  /** رقم الشباك ده، أو '' */
  one(f) {
    let e = 0; for (const v of f) e += v * v; if (e / WIN < 1200) return ''; const l = LO.map(z => pw(f, z)), h = HI.map(z => pw(f, z)), i = l.indexOf(Math.max(...l)), j = h.indexOf(Math.max(...h)), a = l[i] / e, b = h[j] / e;
    if (a + b > 0.35 && a > 0.05 && b > 0.05) this.near = Date.now(); if (a + b < 0.5 || a < 0.045 || b < 0.045) return ''; if (l.some((x, k) => k !== i && x > l[i] * 0.5) || h.some((x, k) => k !== j && x > h[j] * 0.5)) return '';
    if (pw(f, LO[i] * 2) > l[i] * 0.3 || pw(f, HI[j] * 2) > h[j] * 0.3) return ''; return PAD[i][j] + (a + b > 0.72 ? '!' : '');
  }
  run(b) {
    this.b = Buffer.concat([this.b, b]); const o = []; while (this.b.length >= WIN * 2) {
      const f = new Float64Array(WIN); for (let i = 0; i < WIN; i++) f[i] = this.b.readInt16LE(i * 2); this.b = this.b.subarray(HOP * 2); const d = this.one(f); this.h.push(d); if (this.h.length > 7) this.h.shift();
      const n = {}; for (const x of this.h) if (x) n[x[0]] = (n[x[0]] || 0) + (x[1] ? 1.5 : 1); const t = Object.entries(n).sort((x, y) => y[1] - x[1]), w = t[0] && t[0][1] >= 4 && (!t[1] || t[1][1] <= 1) ? t[0][0] : '';
      if (this.on) { if (d && d[0] === this.on) this.off = 0; else if (++this.off >= 7) { this.on = ''; this.off = 0; this.h = []; } } else if (w) { this.on = w; this.off = 0; o.push(w); }
    } return o;
  }
}
