// أدوات الصوت: كله PCM 16 بت أحادي
import {spawn} from 'node:child_process';

/** 24k → 8k: متوسط كل 3 عينات */
export function down3(b) { const n = Math.floor(b.length / 6), o = Buffer.alloc(n * 2); for (let i = 0; i < n; i++) o.writeInt16LE(Math.round((b.readInt16LE(i * 6) + b.readInt16LE(i * 6 + 2) + b.readInt16LE(i * 6 + 4)) / 3), i * 2); return o; }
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
