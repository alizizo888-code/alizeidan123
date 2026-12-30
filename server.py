"""استوديو الصوت: نص ← صوت، تسجيل ← صوت، تسجيل ← نص. كله على السيرفر، من غير أي API ولا توكن.
الموديلات: Supertonic 3 (نطق) وWhisper small (تفريغ). الطلبات موقّعة RSA من oxygen11.com، والمفتاح العام هنا بس."""
import base64, collections, io, json, os, re, subprocess, sys, tempfile, threading, time, wave
from fractions import Fraction
import numpy as np
import say

DATA = os.environ.get('DATA', '/data'); T3 = f'{DATA}/sherpa-onnx-supertonic-3-tts-int8-2026-05-11/'; WH = f'{DATA}/sherpa-onnx-whisper-small/small-'
MAXTEXT, MAXSEC, SR = 1500, 120, 44100
# الأصوات: رقم الموديل، والاسم، والوصف
VOICES = {9: ('عبدالعزيز', 'تخين وفخم'), 6: ('سالم', 'عميق وثابت'), 7: ('ناصر', 'غليظ ومتصل'), 8: ('خالد', 'هادي ومتزن')}   # رجالي بس (علي 2026-12-30)
# النبرات: سرعة، سماكة (أقل = أتخن)، وقفة بين الجمل، تنويع بين الجمل، وفلاتر
TONES = {
    'friendly': dict(speed=1.10, k=1.00, gap=.24, eq='equalizer=f=200:t=q:w=1:g=1.5,equalizer=f=3000:t=q:w=1:g=1'),
    'formal':   dict(speed=1.05, k=.985, gap=.30, eq='equalizer=f=180:t=q:w=1:g=1.5,equalizer=f=2800:t=q:w=1:g=1.5'),
    'sharp':    dict(speed=1.18, k=1.00, gap=.16, eq='equalizer=f=180:t=q:w=1:g=1,equalizer=f=2800:t=q:w=1.2:g=3.5', comp=4.5),
    'system':   dict(speed=1.10, k=.99, gap=.26, eq='equalizer=f=170:t=q:w=1:g=2,equalizer=f=2400:t=q:w=1:g=2', comp=3.5),
    'comic':    dict(speed=1.20, k=1.03, gap=.18, eq='equalizer=f=2400:t=q:w=1:g=2'),
}
LOCK, EAR = threading.Lock(), threading.Lock(); _tts = None


def tts():
    global _tts
    if _tts is None:
        import sherpa_onnx as s
        m = s.OfflineTtsSupertonicModelConfig(duration_predictor=T3 + 'duration_predictor.int8.onnx', text_encoder=T3 + 'text_encoder.int8.onnx', vector_estimator=T3 + 'vector_estimator.int8.onnx', vocoder=T3 + 'vocoder.int8.onnx', tts_json=T3 + 'tts.json', unicode_indexer=T3 + 'unicode_indexer.bin', voice_style=T3 + 'voice.bin')
        _tts = s.OfflineTts(s.OfflineTtsConfig(model=s.OfflineTtsModelConfig(supertonic=m, num_threads=int(os.environ.get('THREADS', '1')))))
    return _tts


def clamp(v, a, b, d=0):
    try: return min(b, max(a, float(v)))
    except (TypeError, ValueError): return d


def knobs(o):
    """النبرة + التخن (-10..10) + الهيبة (0..10) + السرعة ← أرقام"""
    t = TONES.get(o.get('tone'), TONES['friendly']); th, aw, sp = clamp(o.get('thick'), 0, 10), clamp(o.get('awe'), 0, 10), clamp(o.get('speed'), .7, 1.4, 1)
    return t, dict(k=max(.84, min(1.03, t['k'] * (1 - .010 * th) * (1 - .004 * aw))), speed=t['speed'] * sp * (1 - .010 * aw), gap=t['gap'] * (1 + .05 * aw), th=th, aw=aw)


def chain(t, q):
    """فلاتر الاستوديو: النبرة، دفا الصوت، الضغط، صدى خفيف للهيبة"""
    f = ['highpass=f=60', t['eq']]
    low = max(0, q['th']) * .45 + q['aw'] * .3 + min(0, q['th']) * .3
    if abs(low) > .1: f.append(f'bass=g={low:.2f}:f=160:w=0.7')
    f.append(f"acompressor=threshold=-20dB:ratio={t.get('comp', 2.5) + q['aw'] * .12:.2f}:attack=8:release=160:makeup=1.6")
    if q['aw'] >= 1: f.append(f"aecho=0.95:0.9:38|61:{.012 * q['aw']:.3f}|{.008 * q['aw']:.3f}")
    return ','.join(f)


def run_filters(x, sr, spec, out=SR):
    """x (float32 mono) ← فلاتر ffmpeg (من جوه PyAV) ← float32 mono بتردد out"""
    import av
    g = av.filter.Graph(); src = g.add_abuffer(sample_rate=sr, format='flt', layout='mono', time_base=Fraction(1, sr)); last = src
    for part in [p for p in spec.split(',') if p] + [f'aresample={out}', 'aformat=sample_fmts=flt:channel_layouts=mono']:
        n, _, a = part.partition('='); f = g.add(n, a or None); last.link_to(f); last = f
    sink = g.add('abuffersink'); last.link_to(sink); g.configure(); got = []

    def pull():
        while True:
            try: got.append(g.pull().to_ndarray().reshape(-1))
            except (av.BlockingIOError, av.EOFError, BlockingIOError, EOFError): return
    n = 4096
    for i in range(0, len(x), n):
        fr = av.AudioFrame.from_ndarray(np.ascontiguousarray(x[i:i + n], np.float32).reshape(1, -1), format='flt', layout='mono'); fr.sample_rate = sr; fr.pts = i; fr.time_base = Fraction(1, sr); g.push(fr); pull()
    g.push(None); pull()
    return np.concatenate(got) if got else np.zeros(0, np.float32)


def shift(x, sr, k):
    """k < 1 = أتخن. بيشغّل العينات أبطأ أو أسرع (النبرة والحنجرة مع بعض) والتردد زي ما هو"""
    if abs(k - 1) < .004: return x
    return run_filters(x, sr, f'asetrate={int(sr * k)}', sr)


def flow(x, sr, comma, stop):
    """كلام متصل: السكتات الطويلة بتقصر (فاصلة / آخر جملة)، والوقفات الطبيعية جوه الكلمة ما بتتلمسش. والقص بتلاشي ناعم من غير تكّة"""
    n = int(sr * .01); e = np.array([np.sqrt((x[i:i + n] ** 2).mean()) for i in range(0, len(x), n)]); q = e < max(.0015, np.percentile(e, 95) * .02); out = []; i = 0; f = int(sr * .012); last = 0
    while i < len(q):
        if not q[i]: i += 1; continue
        j = i
        while j < len(q) and q[j]: j += 1
        w = (j - i) * .01; keep = 0.03 if i == 0 or j == len(q) else (stop if w > .45 else comma)
        if w > keep + .05:
            a = i * n + (0 if i == 0 else int(sr * keep / 2)); b = min(len(x), j * n) - (0 if j == len(q) else int(sr * keep / 2)); y = x[last:a].copy()
            if len(y) > f: y[-f:] *= np.linspace(1, 0, f, dtype=np.float32)
            out.append(y); last = b; x[b:b + f] *= np.linspace(0, 1, len(x[b:b + f]), dtype=np.float32)
        i = j
    out.append(x[last:]); return np.concatenate(out)


def trim(x, sr, keep=.05):
    e = np.convolve(np.abs(x), np.ones(int(sr * .01)) / int(sr * .01), 'same'); i = np.where(e > max(.004, e.max() * .02))[0]
    return x if not len(i) else x[max(0, i[0] - int(sr * keep)):i[-1] + int(sr * (keep + .04))]


def level(x, db=-17.0):
    """مستوى ثابت لكل الرسايل، ومن غير تشويش في القمم"""
    v = x[np.abs(x) > .01]
    if not len(v): return x
    x = x * (10 ** (db / 20) / np.sqrt((v ** 2).mean())); p = np.abs(x).max()
    return np.where(np.abs(x) > .8, np.sign(x) * (.8 + .17 * np.tanh((np.abs(x) - .8) / .17)), x) if p > .8 else x


def speak(o):
    text = str(o.get('text') or '').strip()
    if not text or len(text) > MAXTEXT: raise ValueError('text')
    import sherpa_onnx as s
    t, q = knobs(o); sid = int(clamp(o.get('voice', 9), 0, 9, 9)); ar = bool(re.search('[\u0600-\u06ff]', text)); parts = say.sentences(say.prepare(text) if ar else re.sub(r'https?://\S+|[^\x20-\x7e]', ' ', text)); out = []
    if not parts: raise ValueError('text')
    with LOCK:
        for p in parts:
            c = s.GenerationConfig(); c.sid = sid; c.num_steps = int(clamp(o.get('steps', 12), 4, 16, 12)); c.speed = float(max(.7, min(1.7, q['speed'] / q['k']))); c.silence_scale = 1.0; c.extra = {'lang': 'ar' if ar else 'en'}
            a = tts().generate(p, c); x = np.array(a.samples, np.float32); sr = a.sample_rate
            if not len(x): raise RuntimeError('no audio')
            out += [flow(shift(x, sr, q['k']), sr, q['gap'] * .6, q['gap']), np.zeros(int(sr * q['gap']), np.float32)]
    return level(run_filters(np.concatenate(out[:-1]), sr, chain(t, q)))


def decode(raw, sr=SR):
    import av
    with av.open(io.BytesIO(raw), format=None, options={'protocol_whitelist': 'pipe'}) as f:
        st = f.streams.audio[0]; r = av.AudioResampler(format='flt', layout='mono', rate=sr); got = []; n = 0
        for fr in f.decode(st):
            for y in r.resample(fr): y = y.to_ndarray().reshape(-1); got.append(y); n += len(y)
            if n > MAXSEC * sr: raise ValueError('long')
        for y in r.resample(None): got.append(y.to_ndarray().reshape(-1))
    if not got: raise ValueError('audio')
    return np.concatenate(got).astype(np.float32)


def recolor(raw, o):
    """نفس أداء صاحب التسجيل: تنضيف، وتخن وهيبة ونبرة، من غير تغيير الكلام ولا التوقيت"""
    t, q = knobs(o); x = decode(raw); k = q['k']; sp = max(.6, min(1.6, clamp(o.get('speed'), .7, 1.4, 1)))
    x = run_filters(x, SR, f'highpass=f=70,afftdn=nr=14:nf=-32:tn=1,asetrate={int(SR * k)},aresample={SR},atempo={sp / k:.4f}'); return level(run_filters(trim(x, SR), SR, chain(t, q)))


def stt(raw):
    """تفريغ في عملية لوحدها: الموديل بياخد حوالي نص جيجا، فبيتقفل أول ما يخلص"""
    av_mb = next((int(l.split()[1]) // 1024 for l in open('/proc/meminfo') if l.startswith('MemAvailable')), 9999)
    if av_mb < 1100: raise RuntimeError('busy')
    x = decode(raw, 16000)
    with EAR, tempfile.NamedTemporaryFile(suffix='.f32') as f:
        x.tofile(f.name); p = subprocess.run([sys.executable, __file__, 'stt', f.name], capture_output=True, timeout=240)
    if p.returncode: raise RuntimeError('stt ' + p.stderr.decode(errors='replace')[-200:])
    return json.loads(p.stdout.decode().strip().splitlines()[-1])['text']


def stt_worker(path):
    import sherpa_onnx as s
    x = np.fromfile(path, np.float32); r = s.OfflineRecognizer.from_whisper(WH + 'encoder.int8.onnx', WH + 'decoder.int8.onnx', WH + 'tokens.txt', language='ar', num_threads=int(os.environ.get('THREADS', '1'))); out = []; i = 0; W = 16000
    while i < len(x):
        j = min(len(x), i + 26 * W)
        if j < len(x):   # القطع عند أهدى نقطة في آخر 8 ثواني
            seg = x[j - 8 * W:j]; e = np.convolve(seg ** 2, np.ones(W // 5), 'same'); j = j - 8 * W + int(e[W // 5:-W // 5].argmin()) + W // 5
        c = x[i:j]; i = j
        if np.sqrt((c ** 2).mean()) < .002 or len(c) < W // 3: continue
        st = r.create_stream(); st.set_option('max_tokens_per_second', '16'); st.accept_waveform(W, c); r.decode_stream(st); out.append(st.result.text.strip())
    print(json.dumps({'text': ' '.join(z for z in out if z)}))


def pack(x, sr, fmt):
    pcm = (np.clip(x, -1, 1) * 32767).astype('<i2'); b = io.BytesIO()
    if fmt == 'pcm': return pcm.tobytes(), 'application/octet-stream'
    if fmt == 'ogg':   # رسالة واتساب صوتية
        import av
        with av.open(b, 'w', format='ogg') as f:
            st = f.add_stream('libopus', rate=48000); st.codec_context.layout = 'mono'; st.codec_context.bit_rate = 48000; fifo = av.AudioFifo(); fr = av.AudioFrame.from_ndarray(pcm.reshape(1, -1), format='s16', layout='mono'); fr.sample_rate = sr; fr.pts = 0
            for y in av.AudioResampler(format='s16', layout='mono', rate=48000).resample(fr): y.pts = None; fifo.write(y)
            while fifo.samples:
                y = fifo.read(960, partial=True)
                for p in st.encode(y): f.mux(p)
            for p in st.encode(None): f.mux(p)
        return b.getvalue(), 'audio/ogg'
    with wave.open(b, 'wb') as w: w.setnchannels(1); w.setsampwidth(2); w.setframerate(sr); w.writeframes(pcm.tobytes())
    return b.getvalue(), 'audio/wav'


def handle(path, o):
    raw = base64.b64decode(o['audio']) if o.get('audio') else b''; rate = 24000 if o.get('rate') == 24000 else SR; fmt = o.get('fmt', 'wav')
    if path.endswith('/stt'): return {'ok': True, 'text': stt(raw)}
    if path.endswith('/recolor'): x = recolor(raw, o)
    elif path.endswith('/tts'): x = speak(o)
    else: return None
    if rate != SR: x = run_filters(x, SR, '', rate)
    b, mime = pack(x, rate, fmt); return {'ok': True, 'audio': base64.b64encode(b).decode(), 'mime': mime, 'dur': round(len(x) / rate, 2)}


def serve():
    from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
    from cryptography.hazmat.primitives import hashes, serialization
    from cryptography.hazmat.primitives.asymmetric import padding
    pub = serialization.load_pem_public_key(base64.b64decode(os.environ['PUB'])); seen = collections.OrderedDict(); gate = threading.BoundedSemaphore(4); sl = threading.Lock()

    class H(BaseHTTPRequestHandler):
        timeout = 60

        def out(self, c, j):
            b = json.dumps(j, ensure_ascii=False).encode(); self.send_response(c); self.send_header('content-type', 'application/json; charset=utf-8'); self.send_header('content-length', str(len(b))); self.end_headers(); self.wfile.write(b)

        def do_GET(self): self.out(200, {'ok': True, 'ready': _tts is not None}) if self.path == '/studio/health' else self.out(404, {'ok': False})

        def do_POST(self):
            t0 = time.time(); n = int(self.headers.get('content-length') or 0)
            if n > 14_000_000: self.close_connection = True; return self.out(413, {'ok': False, 'error': 'big'})
            raw = self.rfile.read(n)
            try:
                pub.verify(base64.b64decode(self.headers.get('x-mq-sig') or ''), raw, padding.PKCS1v15(), hashes.SHA256()); o = json.loads(raw)
                if o.get('kind') != 'voice' or o.get('path') != self.path or abs(time.time() - float(o['ts'])) > 300: raise ValueError
                with sl:
                    if o['n'] in seen: raise ValueError
                    seen[o['n']] = 1
                    if len(seen) > 4000: seen.popitem(last=False)
            except Exception: return self.out(401, {'ok': False, 'error': 'sig'})
            if not gate.acquire(blocking=False): return self.out(503, {'ok': False, 'error': 'busy'})
            try: r = handle(self.path, o); self.out(200, r) if r else self.out(404, {'ok': False})
            except ValueError as e: self.out(400, {'ok': False, 'error': str(e)[:80] or 'bad'})
            except Exception as e: print('ERR', self.path, repr(e)[:300], flush=True); self.out(503, {'ok': False, 'error': 'busy' if str(e) == 'busy' else 'engine'})
            finally: gate.release(); print(self.path, round(time.time() - t0, 2), 's', flush=True)

        def log_message(self, *a): pass

    a = time.time(); w = speak({'text': 'أهلاً وسهلاً، استوديو الصوت جاهز.'}); print('ready', round(time.time() - a, 1), 's for', round(len(w) / SR, 1), 's audio', flush=True)
    ThreadingHTTPServer(('0.0.0.0', int(os.environ.get('PORT', '8791'))), H).serve_forever()


if __name__ == '__main__': stt_worker(sys.argv[2]) if sys.argv[1:2] == ['stt'] else serve()
