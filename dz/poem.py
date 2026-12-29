"""ديوان أكسجين وحكايات إيسو بالشِّعر: صفحة كتاب، شباك فيه المشهد بشخصيات 3D، والبيت بيتكتب كلمة كلمة مع الصوت.
مشهد {'s':'poem','a':الصدر,'z':العجز,'n':خلفية,'vg':الشخصيات,'pal':لون,'ti':عنوان,'i':رقم البيت,'N':عددهم,'q':1 سؤال الفزّورة,'rf':1 لازمة النشيد,'lt':حروف,'es':1 إيسو}"""
import math, os, io, cairocffi as cairo, story as S, design as D
from PIL import Image, ImageDraw, ImageFont
W, H = S.W, S.H; HERE = os.path.dirname(os.path.abspath(__file__)); _f = {}
# ورق، حبر، لون الكلمة، إطار، شريط
PAL = {'amber': ('#fbf1dc', '#3b1f0c', '#c2410c', '#c98b2b', '#7c2d12'), 'emerald': ('#f2f7e9', '#0f3325', '#0f8a5f', '#b8923a', '#065f46'), 'teal': ('#ebf6f8', '#0b2f3d', '#0e7490', '#c39a45', '#155e75'), 'rose': ('#fdf0ec', '#4a1420', '#be123c', '#c78f3c', '#881337'), 'es': ('#fff1f3', '#4d1330', '#c2185b', '#d6a04a', '#8e2457'), 'esv': ('#f8f0fb', '#35164d', '#8b2fb8', '#d0a04c', '#5b2a86')}
EX = {'g': 'mg-w', 'G': 'mk-h', 'b': 'br-w', 'B': 'br-h', 'e': 'eg-w', 'E': 'eg-h', 's': 'st-w', 'S': 'st-h', 'A': 'av-h'}
def F(z, w='Amiri_700'):
    if (w, z) not in _f: _f[w, z] = ImageFont.truetype(os.path.join(HERE, 'fonts', w + '.ttf'), z, layout_engine=ImageFont.Layout.RAQM)
    return _f[w, z]
def logo_():
    f = os.path.join(HERE, 'veg', 'es-logo.webp')
    if not os.path.exists(f): import urllib.request; os.makedirs(os.path.dirname(f), exist_ok=True); b = urllib.request.urlopen(S.CLIP_URL.replace('clips/', 'veg/') + 'es-logo.webp', timeout=60).read(); open(f, 'wb').write(b)
    return Image.open(f).convert('RGBA')
def clean(x): return ''.join(q for q in x if q not in ':!.«»…')
def tw(x, f): return f.getlength(x, direction='rtl')
def arch(c, x0=70, x1=1010, y0=330, y1=1130):
    m = (x0 + x1) / 2; sp = y0 + 200; c.new_path(); c.move_to(x0, y1); c.line_to(x0, sp); c.curve_to(x0, y0 + 40, m - 190, y0 + 30, m, y0 - 20); c.curve_to(m + 190, y0 + 30, x1, y0 + 40, x1, sp); c.line_to(x1, y1); c.close_path()
def star(c, x, y, r, col, a=1.):
    c.save(); c.translate(x, y)
    for k in (0, math.pi / 4): c.save(); c.rotate(k); c.rectangle(-r, -r, 2 * r, 2 * r); c.set_source_rgba(*S.rgb(col), a); c.fill(); c.restore()
    c.restore()
def head(o):
    p = PAL[o['pal']]; im = Image.new('RGBA', (W, 330), (0, 0, 0, 0)); d = ImageDraw.Draw(im); h = lambda q: tuple(int(q[i:i + 2], 16) for i in (1, 3, 5)); t = o.get('ti') or ''; z = 92
    while tw(clean(t), F(z, 'Ruqaa_700')) > 960: z -= 3
    d.text((540, 214), clean(t), font=F(z, 'Ruqaa_700'), fill=h(p[4]), anchor='mm', direction='rtl', stroke_width=1, stroke_fill=h(p[4])); lb = 'حكايات إيسو بالشِّعر' if o.get('es') else 'ديوان أكسجين'; f = F(46); n = tw(lb, f)
    l = logo_() if o.get('es') else D.logo_disc(S.LOGO, 84); l.thumbnail((190, 92)); x = (W + n + l.width + 22) / 2; im.alpha_composite(l, (int(x - l.width), 112 - l.height // 2)); d.text((x - l.width - 22, 112), lb, font=f, fill=h(p[1]), anchor='rm', direction='rtl'); return im
def page(c, o):
    p = PAL[o['pal']]; c.set_source_rgb(*S.rgb(p[0])); c.paint(); g = cairo.RadialGradient(540, 900, 300, 540, 960, 1250); g.add_color_stop_rgba(0, *S.rgb(p[3]), 0); g.add_color_stop_rgba(1, *S.rgb(p[3]), .34); c.set_source(g); c.paint()
    for y in range(0, H + 90, 90):   # زخرفة خفيفة
        for x in range((y // 90 % 2) * 45, W + 90, 90): star(c, x, y, 13, p[3], .10)
    for q, w in ((26, 5), (42, 2)): S.rr(c, q, q, W - 2 * q, H - 2 * q, 34); c.set_source_rgba(*S.rgb(p[3]), .95); c.set_line_width(w); c.stroke()
    for x, y in ((34, 34), (W - 34, 34), (34, H - 34), (W - 34, H - 34)): star(c, x, y, 20, p[4]); star(c, x, y, 10, p[3])
    S.put(c, S.surf(head(o)), 0, 0)
def frame_(c, o):
    Y1 = 900 if o.get('ps') else 1130
    p = PAL[o['pal']]
    for w, col in ((26, p[4]), (16, p[3]), (4, '#fff6d8')): arch(c, y1=Y1); c.set_source_rgb(*S.rgb(col)); c.set_line_width(w); c.stroke()
    star(c, 540, 306, 25, p[4]); star(c, 540, 306, 13, p[3])
class Verse:
    """الشطرين: كلمة كلمة، المكتوب باهت لحد ما يتقال"""
    def __init__(s, o):
        p = PAL[o['pal']]; h = lambda q: tuple(int(q[i:i + 2], 16) for i in (1, 3, 5)); A, Z = o['a'].split(), o['z'].split(); z = 92; f = F(z); gap = .27
        L = [[clean(q) for q in A], [clean(q) for q in Z]]; w_ = lambda L_, f, z: sum(tw(q, f) for q in L_) + gap * z * (len(L_) - 1)
        while max(w_(q, F(z), z) for q in L) > 850: z -= 2
        f = F(z); s.w = []; s.k = len(A) + len(Z); i = 0
        for r, (l, y) in enumerate(zip(L, (1272, 1424))):
            t = w_(l, f, z); x = min(1000, 540 + t / 2 + (34 if r == 0 else -34))
            for q in l:
                n = tw(q, f); s.w.append((i, s.mk(q, f, h(p[1]), z), s.mk(q, f, h(p[2]), z), x - n / 2, y)); x -= n + gap * z; i += 1
        v = o.get('v') or o.get('T', 4) * .75; tot = sum(len(q) + 2 for q in A + Z); a = .15; s.t = o.get('vt') or []
        if len(s.t) != s.k + 1:
            s.t = []
            for q in A + Z: s.t.append(a); a += v * (len(q) + 2) / tot
            s.t.append(a)
    @staticmethod
    def mk(q, f, col, z):
        n = int(tw(q, f)); im = Image.new('RGBA', (n + 60, 260), (0, 0, 0, 0)); ImageDraw.Draw(im).text((n / 2 + 30, 170), q, font=f, fill=col, anchor='ms', direction='rtl'); return S.surf(im)
    def draw(s, c, t, rf):
        for i, a, b, x, y in s.w:
            on = s.t[i] <= t < s.t[i + 1]; q = b if on else a; k = 1 + (.07 * math.sin(min(1, (t - s.t[i]) / .22) * math.pi) if on else 0); dy = -5 * abs(math.sin(t * 6 + i)) if rf and t >= s.t[i] else 0; c.save(); c.translate(x, y + dy); c.scale(k, k); S.put(c, q, -q.get_width() / 2, -140, 1. if t >= s.t[i] else .26); c.restore()
def esimg(n): return S._vs('es-' + n)
def es_actor(c, code, x, y, h, t, o, talk, sd, flip):
    k = EX[code]; m, v = S._mouth(o, t) if talk else ('m', 0); bl = (t + sd * 1.3) % 3.1 > 2.97 and m == 'm'
    if code == 'A': m = 'm'
    im = esimg(f'{k}-' + ('b' if bl else m)); q = h / im.get_height(); c.save(); c.translate(x, y); c.rotate(.016 * math.sin(t * 1.9 + sd * 2) + (.02 * v * math.sin(t * 6) if talk else 0)); c.scale(-q if flip else q, q * (1 + .012 * math.sin(t * 2.3 + sd) + (.03 * v if talk else 0))); S.put(c, im, -im.get_width() / 2, -im.get_height()); c.restore()
def mark(x, z, col): return S.txt(x, z, col, 0)
def sc_poem(c, t, T, o):
    es = o.get('es'); p = PAL[o['pal']]; pk = o['pal'] + str(o.get('ti')); sh = 230 if o.get('ps') else 0; S.put(c, S.cached('pg' + pk, W, H, lambda k: page(k, o)), 0, 0); u = t / T; A = [q for q in o['vg'].split('+') if q]; e = S.ez(t / .35)
    c.save(); arch(c, y1=1130 - sh); c.clip()
    if es:
        b = esimg('bg-' + o['n']); z = 960 / b.get_width() * (1.0 + .06 * u); c.save(); c.translate(540, 1250 - sh); c.scale(z, z); S.put(c, b, -b.get_width() / 2, -b.get_height()); c.restore(); n = len(A); I = sorted(range(n), key=lambda i: A[i].endswith('*'))
        for i in I: tk = A[i].endswith('*'); x = 540 if n == 1 else (320, 760)[i]; hh = 760 if n == 1 else 690 if tk else 640; g = S.ez((t - .05) / .3) if A[i][0] in o.get('nw', '') else 1; es_actor(c, A[i][0], x + (1 - g) * (-600 if x < 540 else 600), 1150 - sh * .7, hh, t, o, tk, i + 1, i == 1)
    else:
        n = len(A); z = .92 + .05 * u; c.save(); sd = 0 if n > 1 else (1, -1)[o.get('i', 0) % 2]; c.translate(540 + 130 * sd, 730 - sh * .55); z += .22 * abs(sd); c.scale(z, z); c.translate(-540, -o.get('fy', 960)); S._hq(c, o['n'], u); c.restore(); g = cairo.LinearGradient(0, 760 - sh, 0, 1130 - sh); g.add_color_stop_rgba(0, 0, .02, .06, 0); g.add_color_stop_rgba(1, 0, .02, .06, .55); c.set_source(g); c.paint()
        for i in sorted(range(n), key=lambda i: A[i].endswith('*')): a = A[i]; tk = a.endswith('*'); X, Z = (540 - 190 * sd if n == 1 else (280, 800)[i], (182 if n == 1 else 166) * (1.05 if tk else .97) * (.86 if a[0] == 'K' else 1)); S._actor(c, a[0], a[1], a[2], tk, X, 1010 - sh * .92 + (24 if a[0] == 'K' else 0), Z, t, n == 2 and i == 1 and a[0] not in 'SF', T, o, a[0] in o.get('nw', ''), i + 1)
    if o.get('q') and t > (T - 3.2):   # وقت التفكير في الفزّورة
        r = T - t; k = max(1, min(3, math.ceil(r))); f = r % 1; c.set_source_rgba(0, 0, 0, .35); c.paint(); S.circ(c, 540, 640, 150, '#ffffff', .95); c.arc(540, 640, 132, -math.pi / 2, -math.pi / 2 + 2 * math.pi * max(0, min(1, r / 3))); c.set_source_rgb(*S.rgb(p[2])); c.set_line_width(20); c.stroke(); S.tput(c, S.cached('pcn%d%s' % (k, p[4]), 300, 300, lambda q: S.tput(q, S.txt('٠١٢٣'[k], 170, p[4]), 150, 130)), 540, 650)
    elif o.get('q'): b = 1 + .08 * math.sin(t * 5); c.save(); c.translate(540, 500); c.scale(b, b); c.rotate(.12 * math.sin(t * 3)); S.tput(c, S.cached('pqm' + p[2], 340, 340, lambda q: S.tput(q, S.txt('؟', 240, '#ffd21f', 10, p[4]), 170, 150)), 0, 0); c.restore()
    if o.get('lt'):
        for i, l in enumerate(o['lt'].split()):
            ed = S.ez((t - (.1 if i == 0 else T * .46)) / .3)
            if ed > .01: c.save(); c.translate((800, 280)[i], 560); c.rotate((.08, -.08)[i] + .04 * math.sin(t * 3 + i)); c.scale(ed, ed); S.box(c, -115, -115, 230, 230, 44, '#ffffff', .96); S.box(c, -98, -98, 196, 196, 36, (p[2], p[4])[i]); S.tput(c, S.cached('plt' + l + p[2], 240, 240, lambda q: S.tput(q, S.txt(l, 130, '#ffffff'), 120, 104)), 0, 4); c.restore()
    if t < .35 and o.get('i', 0): c.set_source_rgba(*S.rgb(p[0]), 1 - e); c.paint()   # صفحة جديدة
    c.restore(); S.put(c, S.cached('pf' + pk + str(sh), W, H, lambda k: frame_(k, o)), 0, 0)
    if o.get('rf'):
        for i in range(14): a = i * 2.4 + t * .5; r = 420 + 60 * math.sin(i * 1.7 + t * 2); x, y = 540 + r * math.cos(a) * 1.05, 1340 + 190 * math.sin(a); star(c, x, y, 7 + 4 * math.sin(t * 4 + i), (p[2], p[3])[i % 2], .45)
    if '_pv' not in o: o['_pv'] = Verse(o)
    c.save(); c.translate(0, -sh); star(c, 540, 1190, 9, p[3]); [S.box(c, 540 + s * 130 - 90, 1188, 180, 4, 2, p[3], .8) for s in (-1, 1)]; o['_pv'].draw(c, t, o.get('rf')); c.restore(); n = 0 if sh else o.get('N', 1)
    for i in range(n): star(c, 540 + (n - 1) * 21 - i * 42, 1548, 8 if i == o.get('i', 0) else 5, p[2] if i <= o.get('i', 0) else p[3], 1 if i <= o.get('i', 0) else .4)
    s = S.cached('pph' + o['pal'], W, 110, lambda k: phones(k, o)); S.put(c, s, 0, 1300 if sh else 1590)
def phones(k, o):
    p = PAL[o['pal']]; t = '01035350894' if o.get('es') else '0549423050  •  0536554731'; S.box(k, 170 if not o.get('es') else 300, 8, 740 if not o.get('es') else 480, 84, 42, p[4]); im = Image.new('RGBA', (W, 110), (0, 0, 0, 0)); ImageDraw.Draw(im).text((540, 48), t, font=D.F(9, 48), fill=(255, 255, 255), anchor='mm'); S.put(k, S.surf(im), 0, 0)
def esend(o):
    p = PAL['es']; h = lambda q: tuple(int(q[i:i + 2], 16) for i in (1, 3, 5)); sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf); q = dict(o, pal='es', ti='احجزي معادك', es=1); page(c, q); sf.flush(); im = Image.frombuffer('RGBA', (W, H), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGBA'); d = ImageDraw.Draw(im); l = logo_(); l.thumbnail((620, 420)); im.alpha_composite(l, (540 - l.width // 2, 420)); T = lambda y, x, z, col, w=9: d.text((540, y), x, font=D.F(w, z), fill=h(col), anchor='mm', direction='rtl')
    d.rounded_rectangle((110, 900, 970, 1040), 70, fill=h(p[2])); T(966, 'خصومات توصل لـ ٥٠٪', 74, '#ffffff'); T(1130, 'احكيلنا مشكلة شعرك أو بشرتك', 56, p[1]); T(1212, 'ونقولك اللي يناسبك إنتي', 56, p[1]); d.rounded_rectangle((190, 1290, 890, 1430), 70, fill=h(p[4])); d.text((540, 1358), '01035350894', font=D.F(9, 88), fill=(255, 255, 255), anchor='mm'); T(1510, 'درشابة، مركز الرحمانية، البحيرة', 46, p[1], 7); T(1575, 'خلف المدرسة الابتدائي', 42, p[1], 7); return im
def sc_esend(c, t, T, o):
    s = S.cached('esend', W, H, lambda k: S.put(k, S.surf(esend(o)), 0, 0)); g = S.ez(t / .5); q = 1.03 - .03 * g + .006 * math.sin(t * 3); c.set_source_rgb(1, .94, .95); c.paint(); c.save(); c.translate(540, 960); c.scale(q, q); S.put(c, s, -540, -960, g); c.restore(); es_actor(c, 'G', 210, 1880, 330, t, o, True, 1, False)
def poster(st):
    """الغلاف: أول بيت كامل بالعنوان"""
    k = {q: v for q, v in st[0].items() if q not in ('env', '_pv', 'vt')}; k.update(T=4, v=3., ps=1, i=0); sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf); k.pop('q', 0); sc_poem(c, 3.95, 4, k); sf.flush(); im = Image.frombuffer('RGBA', (W, H), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGB').crop((0, 48, W, 1398)); b = io.BytesIO(); im.save(b, 'JPEG', quality=92); return b.getvalue()
S.SC.update(poem=sc_poem, esend=sc_esend)
