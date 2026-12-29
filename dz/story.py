# حكايات أكسجين المرسومة (علي 2026-12-22): مشاهد متحركة بشخصيات من تصميمنا، والكلمة اللي عليها الدور بتنوّر، وتحتها إنجليزي
import zlib, math, random, os, subprocess, sys, io
import cairocffi as cairo
from PIL import Image, ImageDraw
import design as D, kinds as K
from illus import rr, lin, rad, rgb, snowflake
W, H, FPS = 1080, 1920, 30
P2 = 2 * math.pi
LOGO = Image.open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'logo.png'))
_sc0 = cairo.Context.scale
def _scale(self, x, y=None):
    """تكبير قريب من صفر بيوقّع cairo (مصفوفة مالهاش معكوس) والفيديو كله بيقع: حد أدنى"""
    y = x if y is None else y; f = lambda v: v if abs(v) >= 1e-3 else (-1e-3 if v < 0 else 1e-3); _sc0(self, f(x), f(y))
if cairo.Context.scale.__name__ != '_scale': cairo.Context.scale = _scale
def ez(x): x = max(0., min(1., x)); return x * x * (3 - 2 * x)
def surf(im):
    im = im.convert('RGBa'); r, g, b, a = im.split(); buf = bytearray(Image.merge('RGBa', (b, g, r, a)).tobytes())
    return cairo.ImageSurface(cairo.FORMAT_ARGB32, im.width, im.height, buf, im.width * 4)
def put(c, s, x, y, a=1.): c.set_source_surface(s, x, y); c.paint_with_alpha(a)
def poly(c, pts, col=None, a=1.):
    c.move_to(*pts[0]); [c.line_to(*p) for p in pts[1:]]; c.close_path()
    if col: c.set_source_rgba(*rgb(col), a); c.fill()
def circ(c, x, y, r, col, a=1.): c.arc(x, y, r, 0, P2); c.set_source_rgba(*rgb(col), a); c.fill()
def box(c, x, y, w, h, r, col, a=1.): rr(c, x, y, w, h, r); c.set_source_rgba(*rgb(col), a); c.fill()
def limb(c, pts, w, col): c.set_line_cap(cairo.LINE_CAP_ROUND); c.set_line_join(cairo.LINE_JOIN_ROUND); c.set_line_width(w); c.set_source_rgb(*rgb(col)); c.move_to(*pts[0]); [c.line_to(*p) for p in pts[1:]]; c.stroke()
def glow(c, x, y, r, col, a):
    g = cairo.RadialGradient(x, y, 0, x, y, r); q = rgb(col); g.add_color_stop_rgba(0, *q, a); g.add_color_stop_rgba(.35, *q, a * .38); g.add_color_stop_rgba(1, *q, 0)
    c.save(); c.set_operator(cairo.OPERATOR_ADD); c.set_source(g); c.arc(x, y, r, 0, P2); c.fill(); c.restore()
_C = {}
def cached(key, w, h, fn):
    if key not in _C:
        s = cairo.ImageSurface(cairo.FORMAT_ARGB32, w, h); fn(cairo.Context(s)); _C[key] = s
    return _C[key]
# ---------- الشخصيات ----------
SK, SK2 = '#c98d5e', '#a9713f'
def lg(c, x, y, d, a=1.):
    s = cached('lgd', 360, 360, lambda k: put(k, surf(LOGO.convert('RGBA').resize((360, 360), Image.LANCZOS)), 0, 0)); c.save(); c.translate(x, y); c.arc(0, 0, d / 2 + d * .05, 0, P2); c.set_source_rgba(1, 1, 1, a); c.fill(); c.arc(0, 0, d / 2, 0, P2); c.clip(); c.scale(d / 360, d / 360); c.set_source_surface(s, -180, -180); c.paint_with_alpha(a); c.restore()
def head(c, x, y, s, hat, face=1, talk=0.):
    """رأس من قدام مع لحية. face: اتجاه النظر"""
    box(c, x - 13 * s, y + 34 * s, 26 * s, 34 * s, 8 * s, SK2); c.save(); c.translate(x, y); c.scale(s, s)
    c.save(); c.scale(1, 1.14); circ(c, 0, 0, 40, SK); c.restore()
    bd = {'old': '#e5e7eb', 'teen': None, 'kid': None}.get(hat, '#2a1c14')
    if bd: c.move_to(-39, 2); c.curve_to(-40, 62 + (16 if hat == 'old' else 0), 40, 62 + (16 if hat == 'old' else 0), 39, 2); c.curve_to(30, 26, 18, 14, 0, 15); c.curve_to(-18, 14, -30, 26, -39, 2); c.set_source_rgb(*rgb(bd)); c.fill()
    c.save(); c.translate(face * 3, 27); c.scale(1, .28 + .6 * talk); circ(c, 0, 0, 9, '#7c3a2d'); c.restore()
    for e in (-14, 14): circ(c, e + face * 5, -5, 4.2, '#1b1410'); limb(c, [(e + face * 5 - 7, -17), (e + face * 5 + 7, -17)], 4, '#e5e7eb' if hat == 'old' else '#2a1c14')
    if hat == 'cap':
        c.move_to(-42, -12); c.curve_to(-44, -62, 44, -62, 42, -12); c.close_path(); c.set_source_rgb(*rgb('#0b63b8')); c.fill(); box(c, -44, -18, 88, 11, 5, '#084a8c'); rr(c, (4 if face > 0 else -64), -17, 60, 11, 5); c.set_source_rgb(*rgb('#f97316')); c.fill(); lg(c, 0, -37, 34)
    elif hat == 'chef':
        box(c, -40, -52, 80, 40, 8, '#ffffff'); [circ(c, q, -62, 27, '#ffffff') for q in (-30, 0, 30)]; circ(c, 0, -74, 28, '#ffffff'); box(c, -40, -22, 80, 6, 2, '#d5dde6')
    elif hat == 'helmet':
        c.move_to(-46, -14); c.curve_to(-46, -72, 46, -72, 46, -14); c.close_path(); c.set_source_rgb(*rgb('#facc15')); c.fill(); box(c, -54, -20, 108, 11, 5, '#eab308'); box(c, -7, -58, 14, 42, 6, '#fde047')
    elif hat in ('doc', 'suit', 'teen', 'kid', 'sport', 'mech'):
        c.move_to(-41, -4); c.curve_to(-50, -64, 50, -66, 41, -4); c.curve_to(36, -26, 14, -30, -4, -26); c.curve_to(-22, -24, -36, -22, -41, -4); c.set_source_rgb(*rgb('#1b120c')); c.fill()
        if hat in ('doc', 'suit'): [(c.new_path(), c.arc(e_ + face * 5, -5, 12, 0, P2), c.set_line_width(3), c.set_source_rgb(*rgb('#1f2937')), c.stroke()) for e_ in (-14, 14)]
        if hat == 'mech': box(c, -42, -44, 84, 24, 10, '#334155')
        if hat == 'sport': box(c, -42, -34, 84, 11, 4, '#f43f5e')
    elif hat == 'guard':
        c.move_to(-44, -14); c.curve_to(-50, -62, 50, -62, 44, -14); c.close_path(); c.set_source_rgb(*rgb('#1e3a5f')); c.fill(); box(c, -48, -20, 96, 12, 5, '#0b1f38'); circ(c, 0, -38, 9, '#facc15')
    elif hat in ('red', 'white', 'old'):
        q = '#c8323a' if hat == 'red' else '#f8fafc'; e = '#a3242c' if hat == 'red' else '#dbe3ec'
        c.move_to(-46, -10); c.curve_to(-50, -66, 50, -66, 46, -10); c.curve_to(58, 40, 62, 66, 66, 88); c.line_to(38, 76); c.curve_to(44, 40, 42, 10, 37, -18); c.line_to(-37, -18); c.curve_to(-42, 10, -44, 40, -38, 76); c.line_to(-66, 88); c.curve_to(-62, 66, -58, 40, -46, -10); c.set_source_rgb(*rgb(q)); c.fill_preserve(); c.set_source_rgb(*rgb(e)); c.set_line_width(2); c.stroke()
        for yy in (-37, -28): limb(c, [(-42, yy + 4), (0, yy), (42, yy + 4)], 7, '#111111')
    c.restore()
def _phone(c, x, y, s, face):
    c.save(); c.translate(x, y); c.scale(s, s); c.rotate(.16 * face); box(c, -15, -44, 30, 78, 8, '#0f172a'); box(c, -11, -38, 22, 58, 4, '#38bdf8'); circ(c, 0, 14, 20, SK); c.restore()
def saudi(c, x, y, s=1., hat='white', vest=None, face=1, t=0., arms='call', talk=0.):
    """زبون سعودي: ثوب وشماغ. y = الأرض"""
    if hat == 'kid': s *= .64
    b = math.sin(t * 9) * 5 * s; c.save(); c.translate(x, y + (b if arms == 'run' else 0)); c.scale(s, s); wk = hat in ('chef', 'helmet', 'doc', 'suit', 'guard', 'sport', 'mech'); slv = '#ece6da'
    c.save(); c.scale(1, .16); circ(c, 0, 0, 105, '#000000', .28); c.restore()
    for q in (-28, 28): box(c, q - 20, -14, 40, 16, 7, '#5b3a21' if not wk else '#1f2937')
    if wk:
        a_, b2 = {'chef': ('#f8fafc', '#334155'), 'doc': ('#ffffff', '#3b5876'), 'suit': ('#1f2f4d', '#182338'), 'guard': ('#8fb1d8', '#1e3a5f'), 'sport': ('#f43f5e', '#1f2937'), 'mech': ('#3f6f8f', '#2f556f')}.get(hat, ('#64748b', '#475569')); slv = a_; [limb(c, [(q, -170), (q * 1.25, -22)], 48, b2) for q in (-26, 26)]; rr(c, -64, -322, 128, 176, 24); c.set_source_rgb(*rgb(a_)); c.fill()
        if hat == 'chef': poly(c, [(-44, -230), (44, -230), (56, -84), (-56, -84)], '#e2572b'); [circ(c, q, yy, 5, '#94a3b8') for q in (-16, 16) for yy in (-300, -276, -252)]
        elif hat == 'doc':
            box(c, -64, -200, 128, 116, 16, '#ffffff'); poly(c, [(-20, -322), (20, -322), (0, -250)], '#7dd3fc'); limb(c, [(0, -250), (0, -90)], 3, '#cbd5e1'); limb(c, [(-26, -318), (-30, -262), (-14, -238)], 6, '#334155'); limb(c, [(26, -318), (30, -262)], 6, '#334155'); circ(c, -14, -232, 10, '#94a3b8'); box(c, 18, -244, 34, 24, 4, '#e2e8f0'); box(c, 24, -258, 6, 22, 2, '#2563eb')
        elif hat == 'suit':
            poly(c, [(-24, -322), (24, -322), (0, -224)], '#ffffff'); poly(c, [(-7, -314), (7, -314), (11, -248), (0, -230), (-11, -248)], '#dc2626'); limb(c, [(0, -224), (0, -150)], 3, '#0f1a2e'); box(c, 30, -278, 22, 10, 2, '#ffffff')
        elif hat == 'guard': box(c, -64, -172, 128, 16, 3, '#0b1f38'); circ(c, 0, -164, 8, '#facc15'); box(c, 18, -282, 32, 12, 3, '#facc15'); box(c, -64, -322, 34, 12, 4, '#0b1f38'); box(c, 30, -322, 34, 12, 4, '#0b1f38')
        elif hat == 'sport': box(c, -64, -262, 128, 18, 2, '#ffffff'); tput(c, txt('7', 60, '#ffffff'), 0, -210)
        elif hat == 'mech': box(c, -40, -270, 80, 100, 8, '#2f556f'); [limb(c, [(q, -318), (q, -260)], 13, '#2f556f') for q in (-34, 34)]; box(c, -18, -240, 36, 30, 4, '#94a3b8')
        else: rr(c, -58, -322, 116, 160, 20); c.set_source_rgb(*rgb('#f97316')); c.fill(); [box(c, q, -322, 15, 160, 2, '#fef08a') for q in (-40, 25)]; box(c, -58, -226, 116, 15, 2, '#fef08a')
    else: poly(c, [(-62, -318), (62, -318), (82, -10), (-82, -10)], '#f4efe6'); poly(c, [(20, -318), (62, -318), (82, -10), (40, -10)], '#ddd5c7', .75); limb(c, [(0, -314), (0, -150)], 3, '#cfc6b6')
    A = {'call': [(-66, -300, -128, -352, -112, -436), (66, -300, 128, -352, 112, -436)], 'run': [(-66, -300, -112, -240, -72, -196), (66, -300, 130, -290, 166, -340)], 'idle': [(-66, -300, -92, -220, -80, -146), (66, -300, 92, -220, 80, -146)], 'happy': [(-66, -300, -92, -220, -80, -146), (66, -300, 120, -290, 112, -376)], 'phone': [(-66 * face, -300, -92 * face, -220, -80 * face, -146), (66 * face, -300, 128 * face, -300, 66 * face, -392)], 'point': [(-66 * face, -300, -92 * face, -220, -80 * face, -146), (66 * face, -300, 136 * face, -318, 206 * face, -346)]}[arms]
    w = math.sin(t * 12) * 9 if arms == 'call' else 0
    if vest: poly(c, [(-66, -318), (-10, -318), (-22, -150), (-76, -150)], vest); poly(c, [(66, -318), (10, -318), (22, -150), (76, -150)], vest)
    for i, (a, b_, m, n, p, q) in enumerate(A): limb(c, [(a, b_ + 14), (m, n), (p + w * (1 if i else -1), q)], 40, vest or slv); circ(c, p + w * (1 if i else -1), q - 6, 19, SK)
    if hat == 'old': limb(c, [(-92, -146), (-98, -6)], 9, '#7a4a22')
    if hat == 'teen': poly(c, [(-50, -318), (-30, -318), (-24, -190), (-44, -190)], '#2563eb'); poly(c, [(50, -318), (30, -318), (24, -190), (44, -190)], '#2563eb')
    if arms == 'happy': limb(c, [(112, -384), (114, -416)], 13, SK)
    ph_ = arms == 'phone'
    c.restore(); head(c, x, y + (b if arms == 'run' else 0) - 392 * s, s * 1.12, hat, face, talk)
    if ph_: _phone(c, x + 54 * face * s, y - 404 * s, s, face)
def tech(c, x, y, s=1., face=1, t=0., pose='idle', lamp=1., talk=0.):
    """فني أكسجين: أفرول أزرق وكاب وحزام عدة وكشاف"""
    walk = pose == 'walk'; ph = t * 6.2; bob = abs(math.sin(ph)) * 9 * s if walk else math.sin(t * 2) * 2 * s; c.save(); c.translate(x, y); c.save(); c.scale(s, s * .16); circ(c, 0, 0, 108, '#000000', .32); c.restore(); c.translate(0, -bob); c.scale(s * face, s)
    B1, B2, B3 = '#1767b3', '#0f4f8f', '#0b3c70'
    for k, col in ((-1, B3), (1, B2)):
        a = math.sin(ph) * .52 * k if walk else .07 * k; kx, ky = math.sin(a) * 84, -176 + math.cos(a) * 84; a2 = a - (max(0, math.sin(ph * 1 + (0 if k < 0 else math.pi))) * .75 if walk else 0); fx, fy = kx + math.sin(a2) * 82, ky + math.cos(a2) * 74
        ox = 0 if walk else k * 20; limb(c, [(ox, -178), (ox + kx, ky), (ox + fx, fy - 6)], 46, col); box(c, ox + fx - 24, fy - 16, 62, 26, 10, '#2b2118')
    sw = math.sin(ph) * .5 if walk else 0
    ax, ay = -math.sin(sw) * 70, -306 + 66; limb(c, [(-30, -300), (-44 + ax * .5, ay), (-34 + ax, ay + 58)], 38, B3); circ(c, -34 + ax, ay + 66, 17, SK2)
    if pose in ('walk', 'idle', 'talk'): box(c, -78 + ax, ay + 78, 88, 52, 8, '#ea580c'); limb(c, [(-54 + ax, ay + 80), (-54 + ax, ay + 66), (-14 + ax, ay + 66), (-14 + ax, ay + 80)], 6, '#7c2d12'); box(c, -78 + ax, ay + 96, 88, 7, 2, '#9a3412')
    rr(c, -60, -334, 120, 178, 30); lin(c, -60, 0, 60, 0, [(0, rgb(B3)), (.6, rgb(B1)), (1, rgb('#2b83d6'))]); c.fill(); limb(c, [(6, -326), (6, -190)], 3, '#0a3767'); box(c, -62, -182, 124, 22, 6, '#5b3a21'); box(c, 26, -172, 16, 34, 4, '#94a3b8'); box(c, 46, -172, 10, 40, 4, '#f97316')
    if pose == 'walk' or pose == 'talk': hx, hy = 112, -262 + math.sin(ph) * 5; limb(c, [(34, -300), (74, -244), (hx, hy)], 38, B1)
    elif pose == 'work': hx, hy = 96 + math.sin(t * 7) * 12, -452 + math.cos(t * 7) * 10; limb(c, [(34, -304), (96, -350), (hx, hy)], 38, B1)
    elif pose == 'phone': hx, hy = 62, -392; limb(c, [(34, -300), (112, -296), (hx, hy)], 38, B1)
    elif pose == 'ok': hx, hy = 100, -386; limb(c, [(34, -300), (104, -290), (hx, hy)], 38, B1); limb(c, [(hx, hy - 8), (hx + 2, hy - 42)], 13, SK)
    else: hx, hy = 62, -166; limb(c, [(34, -300), (66, -232), (hx, hy)], 38, B1)
    circ(c, hx, hy, 19, SK); c.restore()
    lg(c, x + 14 * face * s, y - bob - 262 * s, 62 * s)
    X = x + hx * s * face; Y = y - bob + hy * s
    head(c, x + 4 * face * s, y - bob - 402 * s, s * 1.1, 'cap', face, talk)
    if pose == 'phone': _phone(c, x + 58 * face * s, y - bob - 414 * s, s, face)
    if lamp and pose in ('walk', 'talk'):
        f = 1 + .05 * math.sin(t * 17) + .04 * math.sin(t * 7.3); c.save(); c.translate(X, Y); c.scale(s, s); c.rotate(math.sin(ph) * .07 if walk else 0)
        limb(c, [(0, 0), (0, 22)], 5, '#334155'); box(c, -20, 20, 40, 12, 4, '#334155'); box(c, -17, 32, 34, 52, 8, '#dff6ff'); box(c, -8, 38, 16, 40, 6, '#ffffff'); box(c, -21, 82, 42, 12, 4, '#334155'); c.restore()
        glow(c, X, Y + 58 * s, (430 if walk else 280) * s * f, '#6fd3ff', (.55 if walk else .42) * lamp); glow(c, X, Y + 58 * s, 90 * s, '#ffffff', .6 * lamp)
    return X, Y
# ---------- الخلفيات ----------
def sky(c, w, cols, stars=0, seed=1, h=H):
    lin(c, 0, 0, 0, h, [(i / (len(cols) - 1), rgb(q)) for i, q in enumerate(cols)]); c.paint(); R = random.Random(seed)
    for _ in range(stars): circ(c, R.random() * w, R.random() * h * .55, R.uniform(1, 3.2), '#ffffff', R.uniform(.25, .9))
def city(c, w, base, col, seed, hmin, hmax, lit=.0, litc='#ffd58a'):
    R = random.Random(seed); x = -20
    while x < w:
        bw, bh = R.uniform(80, 170), R.uniform(hmin, hmax); c.rectangle(x, base - bh, bw + 2, bh + 4); c.set_source_rgb(*rgb(col)); c.fill(); k = R.random()
        if k < .16: c.arc(x + bw / 2, base - bh, bw * .3, math.pi, P2); c.set_source_rgb(*rgb(col)); c.fill()
        elif k < .3: c.rectangle(x + bw * .4, base - bh - 90, 16, 96); c.fill(); poly(c, [(x + bw * .4 - 6, base - bh - 88), (x + bw * .4 + 22, base - bh - 88), (x + bw * .4 + 8, base - bh - 134)], col)
        elif k < .6: c.rectangle(x + 12, base - bh - 18, 34, 20); c.fill()
        for yy in range(int(base - bh + 26), int(base - 40), 50):
            for xx in range(int(x + 16), int(x + bw - 26), 36):
                if R.random() < lit: box(c, xx, yy, 17, 25, 3, litc, R.uniform(.55, 1))
        x += bw
def ground(c, w, y, a, b, line='#ffffff'):
    lin(c, 0, y, 0, H, [(0, rgb(a)), (1, rgb(b))]); c.rectangle(0, y, w, H - y); c.fill(); c.set_line_width(2)
    for i in range(1, 9): yy = y + (H - y) * (i / 9) ** 1.7; c.set_source_rgba(*rgb(line), .06); c.move_to(0, yy); c.line_to(w, yy); c.stroke()
GY = 1400
def dust(c, t, n, col, seed=3, up=1, amax=.5):
    R = random.Random(seed)
    for _ in range(n): x, y, v, r = R.random() * W, R.random() * H, R.uniform(14, 50), R.uniform(1.5, 4.5); circ(c, (x + math.sin(t * .7 + x) * 26) % W, (y - up * v * t) % H, r, col, R.uniform(.12, amax))
def sc_call(c, t, T, o):
    cols = ('#1b1638', '#472457', '#c4522f', '#ff9d3c') if o.get('sky', 'dusk') == 'dusk' else ('#061431', '#0d2a57', '#1f5a8f', '#6cb6dc')
    def bg(k): sky(k, W, cols, 90, 5, GY + 60); city(k, W, GY, '#1b1330' if o.get('sky', 'dusk') == 'dusk' else '#0a1c3c', 4, 60, 210, .25); ground(k, W, GY, '#4a3528', '#1d1512')
    put(c, cached('call' + o.get('sky', 'dusk'), W, H, bg), 0, 0); g = ez(t / 1.0); m = o.get('men', ['white', 'red']); run = t < 1.0
    for i, h in enumerate(m[::-1]): i = len(m) - 1 - i; saudi(c, -260 - i * 170 + g * (590 if i == 0 else 560), GY + 80 - i * 16, 1.18, h, [None, '#7a5a3a', '#25584a'][i % 3], 1, t + i * .4, 'run' if run else ('call' if i == 0 else 'idle'), abs(math.sin(t * 11)) if i == 0 and not run else 0)
    tech(c, 800, GY + 90, 1.2, -1, t, 'talk', 1.); dust(c, t, 36, '#ffd9a0')
def furn(c, kind, q):
    a = q
    if kind == 'home':
        box(c, 90, 1330, 540, 190, 40, a[0]); box(c, 70, 1410, 610, 150, 34, a[1]); box(c, 50, 1380, 90, 190, 36, a[0]); box(c, 610, 1380, 90, 190, 36, a[0]); box(c, 170, 1370, 120, 90, 20, '#f59e0b'); box(c, 440, 1370, 120, 90, 20, '#e2e8f0')
    elif kind == 'hotel':
        box(c, 60, 1230, 60, 330, 14, '#5b3a21'); box(c, 90, 1430, 640, 130, 20, '#6b4426'); box(c, 100, 1360, 620, 100, 34, '#f8fafc'); box(c, 330, 1372, 390, 96, 30, a[1]); box(c, 120, 1318, 180, 74, 30, '#ffffff'); box(c, 760, 1420, 110, 140, 10, '#6b4426'); box(c, 804, 1340, 20, 84, 4, '#94a3b8'); poly(c, [(768, 1346), (862, 1346), (844, 1270), (786, 1270)], '#fde68a')
    elif kind == 'food':
        for x in (70, 420):
            box(c, x + 130, 1400, 22, 160, 4, '#5b3a21'); box(c, x, 1380, 290, 28, 12, '#8b5a2b'); box(c, x + 90, 1556, 104, 12, 6, '#5b3a21'); c.save(); c.translate(x + 145, 1374); c.scale(1, .3); circ(c, 0, 0, 78, '#ffffff'); circ(c, 0, 0, 54, '#e7b04a'); c.restore()
            box(c, x - 18, 1440, 70, 16, 6, a[0]); box(c, x - 18, 1340, 14, 220, 5, a[0]); box(c, x + 246, 1440, 70, 16, 6, a[0]); box(c, x + 302, 1340, 14, 220, 5, a[0])
    elif kind == 'kitchen':
        box(c, 60, 1130, 620, 60, 10, '#cbd5e1'); poly(c, [(180, 1130), (560, 1130), (500, 1040), (240, 1040)], '#94a3b8'); box(c, 60, 1370, 620, 190, 10, '#9aa8b8'); box(c, 60, 1360, 620, 20, 4, '#e2e8f0')
        for q in (90, 300, 510): box(c, q, 1410, 160, 120, 8, '#64748b'); box(c, q + 20, 1424, 120, 10, 4, '#cbd5e1')
        for q, h_ in ((120, 90), (330, 130), (540, 80)): box(c, q, 1360 - h_, 120, h_, 12, '#475569'); box(c, q - 12, 1360 - h_, 144, 12, 6, '#94a3b8'); poly(c, [(q + 10, 1362), (q + 110, 1362), (q + 60, 1344)], '#fb923c')
    elif kind == 'cater':
        for q in (60, 280, 500): c.save(); c.translate(q + 95, 1330); box(c, -95, 0, 190, 150, 26, '#aab6c4'); c.scale(1, .26); circ(c, 0, 0, 95, '#e2e8f0'); circ(c, 0, 0, 78, '#e7a63c'); c.restore(); box(c, q + 20, 1480, 150, 20, 4, '#475569')
        box(c, 40, 1500, 680, 60, 8, '#64748b')
        for q in range(6): box(c, 70 + q * 104, 1250 - (q % 2) * 10, 88, 30, 6, '#f8fafc'); box(c, 78 + q * 104, 1240 - (q % 2) * 10, 72, 12, 5, a[1])
    elif kind == 'factory':
        for i, (q, R_) in enumerate(((170, 96), (330, 70), (500, 108))):
            c.save(); c.translate(q, 1330); [(c.rotate(P2 / 10), box(c, -14, -R_ - 18, 28, 36, 5, '#64748b')) for _ in range(10)]; circ(c, 0, 0, R_, '#7b8794'); circ(c, 0, 0, R_ * .45, '#334155'); c.restore()
        box(c, 50, 1430, 640, 130, 10, '#475569'); box(c, 50, 1430, 640, 20, 4, '#facc15'); [box(c, 60 + q * 64, 1430, 32, 20, 0, '#1f2937') for q in range(10)]; box(c, 600, 1180, 60, 260, 6, '#64748b')
    elif kind == 'mosque':
        for q in (150, 540): box(c, q - 34, 1010, 68, 540, 10, '#e9dcc0'); box(c, q - 48, 990, 96, 34, 8, '#cda85a'); box(c, q - 48, 1526, 96, 34, 8, '#cda85a')
        c.move_to(230, 1550); c.line_to(230, 1160); c.curve_to(230, 1060, 300, 1010, 345, 980); c.curve_to(390, 1010, 460, 1060, 460, 1160); c.line_to(460, 1550); c.close_path(); c.set_source_rgb(*rgb('#cda85a')); c.fill(); c.move_to(252, 1550); c.line_to(252, 1170); c.curve_to(252, 1080, 310, 1035, 345, 1010); c.curve_to(380, 1035, 438, 1080, 438, 1170); c.line_to(438, 1550); c.close_path(); c.set_source_rgb(*rgb('#0f5b4a')); c.fill()
        for k in range(4): c.save(); c.translate(345, 1200 + k * 80); c.rotate(math.pi / 4); box(c, -20, -20, 40, 40, 3, '#e6c878', .8); c.restore()
        box(c, 40, 1560, 690, 60, 6, '#8f1d2c'); [box(c, 60 + q * 112, 1566, 86, 48, 20, '#c9a24f', .75) for q in range(6)]
    elif kind == 'school':
        box(c, 70, 1010, 600, 250, 10, '#7a5230'); box(c, 88, 1028, 564, 214, 4, '#14513f'); c.set_line_width(5); c.set_source_rgba(1, 1, 1, .8)
        for k, w_ in enumerate((300, 220, 260)): c.move_to(620, 1075 + k * 50); c.line_to(620 - w_, 1075 + k * 50); c.stroke()
        c.arc(190, 1130, 46, 0, P2); c.stroke(); c.move_to(144, 1130); c.line_to(236, 1130); c.stroke()
        for q in (60, 290, 520): box(c, q, 1390, 190, 22, 8, '#d9a25f'); box(c, q + 14, 1412, 12, 148, 4, '#475569'); box(c, q + 164, 1412, 12, 148, 4, '#475569'); box(c, q + 50, 1368, 70, 22, 4, a[1]); box(c, q + 30, 1470, 130, 18, 8, a[0])
    elif kind == 'clinic':
        box(c, 60, 1400, 560, 70, 22, '#ffffff'); box(c, 80, 1350, 150, 62, 26, '#dbeafe'); box(c, 250, 1382, 370, 62, 20, '#7dd3c8'); box(c, 50, 1290, 20, 200, 8, '#94a3b8'); box(c, 612, 1340, 18, 150, 8, '#94a3b8'); box(c, 70, 1470, 540, 20, 6, '#94a3b8'); [circ(c, q, 1530, 24, '#475569') for q in (120, 560)]; [box(c, q - 6, 1488, 12, 40, 2, '#94a3b8') for q in (120, 560)]
        box(c, 330, 1130, 220, 150, 14, '#1e293b'); box(c, 344, 1144, 192, 122, 6, '#04211c'); limb(c, [(350, 1210), (400, 1210), (416, 1170), (436, 1244), (452, 1210), (530, 1210)], 5, '#4ade80'); box(c, 432, 1280, 14, 100, 3, '#64748b'); box(c, 660, 1130, 10, 430, 4, '#94a3b8'); box(c, 632, 1130, 66, 100, 18, '#bfe8ff')
        box(c, 110, 1130, 110, 110, 18, '#ffffff'); box(c, 152, 1146, 26, 78, 4, '#dc2626'); box(c, 126, 1172, 78, 26, 4, '#dc2626')
    elif kind == 'shop':
        R = random.Random(8)
        for r in range(3):
            box(c, 50, 1130 + r * 130, 440, 14, 3, '#8b9bb0')
            for k in range(8): h_ = R.randint(56, 100); box(c, 62 + k * 53, 1130 + r * 130 - h_, 42, h_, 7, R.choice(['#f97316', '#facc15', '#22c55e', '#38bdf8', '#ef4444', '#f8fafc', '#a78bfa'])); box(c, 66 + k * 53, 1130 + r * 130 - h_ * .6, 34, 16, 3, '#ffffff', .75)
        box(c, 36, 1010, 16, 550, 4, '#64748b'); box(c, 488, 1010, 16, 550, 4, '#64748b'); box(c, 520, 1400, 210, 160, 12, a[0]); box(c, 510, 1386, 230, 22, 8, '#e2e8f0'); box(c, 570, 1310, 100, 66, 8, '#1e293b'); box(c, 580, 1318, 80, 46, 4, '#67e8f9'); box(c, 50, 1480, 440, 80, 6, '#64748b')
    elif kind == 'majlis':
        box(c, 40, 1470, 700, 90, 26, '#7f1d2d'); box(c, 40, 1370, 700, 104, 22, '#9f2436')
        for q in range(4): box(c, 52 + q * 172, 1382, 156, 82, 16, '#b8313f'); [poly(c, [(130 + q * 172 + d_, 1394), (150 + q * 172 + d_, 1422), (130 + q * 172 + d_, 1450), (110 + q * 172 + d_, 1422)], '#f1d08a') for d_ in (-34, 14)]
        for q in (230, 560): box(c, q - 40, 1400, 80, 80, 18, '#111827'); box(c, q - 40, 1430, 80, 12, 2, '#f1d08a')
        c.save(); c.translate(400, 1590); c.scale(1, .3); circ(c, 0, 0, 170, '#c9a24f'); circ(c, 0, 0, 150, '#e6c878'); c.restore(); poly(c, [(360, 1580), (440, 1580), (420, 1500), (432, 1450), (368, 1450), (380, 1500)], '#d9a441'); poly(c, [(368, 1450), (432, 1450), (400, 1404)], '#b9822b'); limb(c, [(372, 1520), (330, 1496), (316, 1470)], 11, '#d9a441'); [box(c, q, 1552, 34, 30, 9, '#ffffff') for q in (480, 526)]
    elif kind == 'bakery':
        box(c, 50, 1090, 380, 470, 24, '#8a4b2c'); [box(c, 60 + (k % 5) * 74 - (k // 5 % 2) * 14, 1100 + (k // 5) * 48, 66, 40, 5, '#a35b36') for k in range(45) if 1100 + (k // 5) * 48 < 1520]; c.move_to(110, 1450); c.line_to(110, 1330); c.curve_to(110, 1210, 370, 1210, 370, 1330); c.line_to(370, 1450); c.close_path(); c.set_source_rgb(*rgb('#1c0d07')); c.fill(); poly(c, [(140, 1450), (180, 1350), (215, 1420), (245, 1320), (280, 1415), (310, 1360), (345, 1450)], '#fb923c'); poly(c, [(190, 1450), (225, 1390), (250, 1430), (275, 1380), (300, 1450)], '#fde047')
        box(c, 460, 1400, 270, 24, 8, '#d9a25f'); box(c, 476, 1424, 16, 136, 4, '#7a5230'); box(c, 700, 1424, 16, 136, 4, '#7a5230')
        for r in range(2):
            for k in range(3 - r): c.save(); c.translate(515 + k * 80 + r * 40, 1382 - r * 34); c.scale(1, .5); circ(c, 0, 0, 40, '#c98a3f'); circ(c, -6, -10, 28, '#e7b566'); c.restore()
    elif kind == 'server':
        for q in (60, 280, 500):
            box(c, q, 1030, 200, 530, 12, '#0b1220'); box(c, q + 10, 1040, 180, 510, 6, '#1e293b')
            for k in range(11):
                box(c, q + 18, 1052 + k * 45, 164, 34, 4, '#334155'); [circ(c, q + 34 + z * 16, 1069 + k * 45, 5, ('#4ade80', '#38bdf8', '#facc15', '#ef4444')[(k * 3 + z + q) % 4]) for z in range(4)]; box(c, q + 104, 1064 + k * 45, 66, 10, 3, '#0f172a')
    else:
        box(c, 80, 1380, 600, 28, 10, '#8b5a2b'); box(c, 100, 1400, 24, 160, 4, '#5b3a21'); box(c, 636, 1400, 24, 160, 4, '#5b3a21'); box(c, 270, 1236, 210, 126, 10, '#1e293b'); box(c, 282, 1248, 186, 102, 5, a[1]); box(c, 362, 1360, 26, 22, 3, '#475569'); box(c, 530, 1310, 90, 70, 6, '#f8fafc')
def room(c, kind, f):
    """f = 0 حر، 1 برد"""
    mix = lambda a, b: '#%02x%02x%02x' % tuple(int((p + (q - p) * f) * 255) for p, q in zip(rgb(a), rgb(b)))
    lin(c, 0, 0, 0, 1560, [(0, rgb(mix('#4a1410', '#062a4d'))), (.45, rgb(mix('#a33a17', '#0f5c92'))), (1, rgb(mix('#ea7a2a', '#4fb3df')))]); c.paint()
    for i in range(1, 9): c.set_source_rgba(1, 1, 1, .035); c.rectangle(i * 135, 0, 3, 1560); c.fill()
    lin(c, 0, 1560, 0, H, [(0, rgb(mix('#5a2412', '#123c5e'))), (1, rgb(mix('#1f0b06', '#061a2e')))]); c.rectangle(0, 1560, W, 400); c.fill(); box(c, 0, 1548, W, 14, 0, mix('#2f1009', '#0a2b46'))
    box(c, 745, 760, 250, 330, 14, mix('#3a140a', '#0b3050')); lin(c, 0, 770, 0, 1080, [(0, rgb(mix('#ffcf5c', '#12264d'))), (1, rgb(mix('#ff7a2a', '#2f6ca3')))]); c.rectangle(760, 775, 220, 300); c.fill()
    circ(c, 905, 860, 44, mix('#fff3c0', '#e8f3ff')); city(c, 0, 1, '#000000', 1, 1, 2)
    c.save(); c.rectangle(760, 775, 220, 300); c.clip(); c.translate(740, 0); city(c, 260, 1076, mix('#7a2f12', '#0a1d38'), 6, 40, 120, .3 * f); c.restore()
    box(c, 866, 775, 8, 300, 0, mix('#3a140a', '#0b3050')); furn(c, kind, (mix('#7c2d12', '#1d4e79'), mix('#b45309', '#38bdf8')))
def split(c, x, y, w, on, t, deg):
    h = w * .32; box(c, x + 8, y + 12, w, h, 26, '#000000', .25); lin(c, 0, y, 0, y + h, [(0, (1, 1, 1)), (1, rgb('#cbd5e1'))]); rr(c, x, y, w, h, 26); c.fill()
    box(c, x + w * .07, y + h * .72, w * .86, h * .15, 8, '#1e293b'); box(c, x + w * .73, y + h * .2, w * .19, h * .32, 8, '#0f172a'); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(h * .24); c.set_source_rgb(*rgb('#22d3ee' if on else '#f87171')); c.move_to(x + w * .75, y + h * .44); c.show_text(deg)
    c.set_line_width(2); c.set_source_rgba(.4, .5, .6, .25)
    for k in range(4): c.move_to(x + w * .06, y + h * (.18 + k * .12)); c.line_to(x + w * .68, y + h * (.18 + k * .12)); c.stroke()
_air0 = K._air
def unit(c, kind, x, y, on, t, deg='', fault=''):
    """أي نوع مكيف في مكان السبليت (480 عرض). fault: noise يهز"""
    if fault == 'noise': x += math.sin(t * 61) * 5; y += math.cos(t * 53) * 4
    if kind == 'split': return split(c, x, y, 480, on, t, deg)
    if kind == 'console':
        x, y = x + 60, y + 500; box(c, x + 10, y + 14, 380, 300, 24, '#000000', .25); lin(c, 0, y, 0, y + 300, [(0, (1, 1, 1)), (1, rgb('#cbd5e1'))]); rr(c, x, y, 380, 300, 24); c.fill(); box(c, x + 24, y + 20, 332, 46, 10, '#1e293b'); c.set_line_width(4)
        for k in range(11): c.set_source_rgba(.4, .5, .6, .5); c.move_to(x + 34, y + 150 + k * 12); c.line_to(x + 346, y + 150 + k * 12); c.stroke()
        box(c, x + 270, y + 84, 78, 42, 8, '#0f172a'); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(28); c.set_source_rgb(*rgb('#22d3ee' if on else '#f87171')); c.move_to(x + 280, y + 115); c.show_text(deg); lg(c, x + 70, y + 104, 46)
        if on:
            c.set_line_cap(cairo.LINE_CAP_ROUND)
            for k in range(6): u = (t * .7 + k * .17) % 1; X = x + 50 + k * 56; c.set_line_width(9); c.set_source_rgba(.72, .93, 1, .7 * math.sin(u * math.pi)); Y = y - u * 230; c.move_to(X, Y); c.curve_to(X + 26, Y - 34, X - 26, Y - 70, X + 8, Y - 104); c.stroke()
        return
    K._air = _air0 if on else (lambda *a: None); z = {'window': 1.9, 'cassette': 1.85, 'duct': 1.85, 'central': 1.85, 'standing': 3.3}[kind]; dx, dy = {'standing': (-250, 390), 'window': (-45, -50)}.get(kind, (-38, -30))
    c.save(); c.translate(x + dx, y + dy); c.scale(z, z); K.K[kind][1](c, random.Random(kind)); c.restore(); K._air = _air0
def faults(c, f, x, y, t, a=1.):
    R = random.Random(4); w, h = 480, 155
    if f == 'drip':
        for k in range(5): u = (t * .8 + k * .2) % 1; circ(c, x + 60 + k * 92, y + h + 8 + u * u * 560, 10 * (1 - u * .3), '#8bd3ff', .95)
        for k in range(3): c.save(); c.translate(x + 120 + k * 120, 1600); c.scale(1, .22); circ(c, 0, 0, 40 + 16 * math.sin(t * 5 + k * 2), '#8bd3ff', .5); c.restore()
    elif f == 'noise':
        c.set_line_cap(cairo.LINE_CAP_ROUND)
        for sd in (0, 1):
            for k in range(4): u = (t * 1.6 + k * .25) % 1; c.set_line_width(11 * (1 - u) + 3); c.set_source_rgba(1, .85, .3, (1 - u) * .9); cx = x + (w + 14 if sd else -14); a0 = -.6 if sd else math.pi - .6; c.new_path(); c.arc(cx, y + h / 2, 24 + u * 120, a0, a0 + 1.2); c.stroke()
    elif f == 'smell':
        for k in range(7): u = (t * .45 + k * .143) % 1; X, Y = x + 40 + k * 66, y + h + u * 430; c.set_line_cap(cairo.LINE_CAP_ROUND); c.set_line_width(15); c.set_source_rgba(*rgb('#a3c644'), .75 * math.sin(u * math.pi)); c.move_to(X, Y); c.curve_to(X + 40, Y + 40, X - 40, Y + 80, X, Y + 120); c.stroke()
    elif f == 'ice':
        g = ez(t / 1.6)
        for k in range(26): circ(c, x + R.random() * w, y + R.random() * h, R.uniform(18, 46) * g, '#e8f7ff', .72)
        for k in range(12): X = x + 20 + k * 40; L = R.uniform(50, 130) * g; poly(c, [(X - 14, y + h - 8), (X + 14, y + h - 8), (X, y + h + L)], '#d8f1ff', .95)
        for k in range(8): snowflake(c, x + R.random() * w, y + R.random() * h, 18 * g + .1, .9, rgb('#38bdf8'))
    elif f == 'spark':
        on = (t * 1.7) % 1
        if on < .28:
            glow(c, x + w * .8, y + h * .6, 330, '#ffe27a', .9)
            for k in range(9): a0 = k * .7 + int(t * 1.7) * 1.3; X, Y = x + w * .8, y + h * .6; limb(c, [(X, Y), (X + math.cos(a0) * 60, Y + math.sin(a0) * 46), (X + math.cos(a0 + .4) * 120, Y + math.sin(a0 + .4) * 104)], 6, '#fff3b0')
        elif on < .75: c.set_source_rgba(0, 0, 0, .55); c.paint()
    elif f == 'weak':
        _c = .28; cool_air(c, x + 120, y + h, 240, t * .5, _c)
        for k in range(18): u = (t * .3 + R.random()) % 1; circ(c, x + R.random() * w, y + h + u * 380, R.uniform(4, 10), '#a07a4e', .7 * (1 - u))
def therm(c, x, y, v, a):
    box(c, x - 26, y, 52, 300, 26, '#0b1220', .75); box(c, x - 11, y + 20, 22, 220, 11, '#e2e8f0'); f = (v - 10) / 35; q = '#ef4444' if v > 28 else '#38bdf8'; circ(c, x, y + 256, 25, q); box(c, x - 8, y + 240 - 205 * f, 16, 205 * f + 12, 8, q)
    c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(48); c.set_source_rgb(1, 1, 1); s = f'{v:.0f}°'; e = c.text_extents(s); c.move_to(x - e[2] / 2 - 4, y - 22); c.show_text(s)
def cool_air(c, x, y, w, t, a=1.):
    c.set_line_cap(cairo.LINE_CAP_ROUND)
    for k in range(8):
        X = x + w * (.08 + k * .12); u = (t * .55 + k * .137) % 1; L = 420; c.set_line_width(9); c.set_source_rgba(.72, .93, 1, a * .6 * math.sin(u * math.pi)); y0 = y + u * 260; c.move_to(X - u * 90, y0); c.curve_to(X - u * 90 - 34, y0 + L * .12, X - u * 90 + 24, y0 + L * .22, X - u * 90 - 26, y0 + L * .34); c.stroke()
    R = random.Random(9)
    for k in range(20): u = (t * .22 + R.random()) % 1; snowflake(c, x + R.random() * w - u * 130 + math.sin(t + k) * 26, y + u * 760, R.uniform(10, 21), a * .85 * math.sin(u * math.pi), (1, 1, 1))
def sc_hot(c, t, T, o):
    kd, u_, f = o.get('kind', 'home'), o.get('unit', 'split'), o.get('fault', 'drip'); put(c, cached('hot' + kd, W, H, lambda k: room(k, kd, 0)), 0, 0); unit(c, u_, 120, 690, False, t, '--', f); fx = (0, 390) if u_ == 'standing' else (0, 0); faults(c, f, 120 + fx[0], (690 if u_ != 'standing' else 1100), t)
    therm(c, 675, 800, 30 + 9 * ez(t / (T * .7)), 1); c.set_line_cap(cairo.LINE_CAP_ROUND)
    for k in range(7): u = (t * .4 + k * .143) % 1; x = 110 + k * 145; y = 1500 - u * 620; c.set_line_width(10); c.set_source_rgba(1, .72, .3, .30 * math.sin(u * math.pi)); c.move_to(x, y); c.curve_to(x + 36, y - 50, x - 36, y - 100, x, y - 150); c.stroke()
    who = o.get('w', 'c'); tk = abs(math.sin(t * 10)) if o.get('_talk', 1) else 0
    if who == 't': tech(c, 600, 1720, 1.24, -1, t, 'ok', 0, tk); saudi(c, 890, 1700, 1.1, o.get('hat', 'red'), o.get('vest'), -1, t, 'idle')
    else: saudi(c, 850, 1690, 1.16, o.get('hat', 'red'), o.get('vest'), -1, t, 'call' if math.sin(t * 1.4) > -.4 else 'point', tk)
    if o.get('kid'): saudi(c, 640, 1740, 1.16, 'kid', None, 1, t + .6, 'call' if math.sin(t * 1.1) > 0 else 'idle')
    glow(c, 870, 880, 520, '#ff8a2a', .35 + .08 * math.sin(t * 3)); dust(c, t, 24, '#ffce8a')
def sc_walk(c, t, T, o):
    def far(k): sky(k, W, ('#030816', '#081a3a', '#143864', '#1d4f7f'), 130, 8, GY + 40); circ(k, 820, 700, 62, '#f4f8ff'); circ(k, 846, 684, 56, '#0a2044')
    put(c, cached('nfar', W, H, far), 0, 0); glow(c, 815, 705, 300, '#9cc7ff', .3)
    for key, sp, col, a, b, lit, sd in (('n1', 26, '#0c2546', 150, 420, .22, 12), ('n2', 70, '#071831', 70, 250, .34, 21)):
        s = cached(key, 2600, 560, lambda k: city(k, 2600, 558, col, sd, a, b, lit)); x = -(t * sp + o.get('off', 0)) % 2600 - 2600
        put(c, s, x, GY - 556); put(c, s, x + 2600, GY - 556)
    put(c, cached('ngr', W, H - GY, lambda k: (k.translate(0, -GY), ground(k, W, GY, '#13263f', '#040a14'))), 0, GY); c.set_source_rgba(1, 1, 1, .16)
    for k in range(5): c.rectangle((k * 300 - t * 230) % 1500 - 200, GY + 190, 150, 9); c.fill()
    X, Y = tech(c, 430 + 40 * math.sin(t * .5), GY + 110, 1.5, 1, t, 'walk', 1., abs(math.sin(t * 9)) * .8)
    c.save(); c.translate(X, GY + 120); c.scale(1, .2); glow(c, 0, 0, 480, '#6fd3ff', .5); c.restore(); dust(c, t, 46, '#cfeaff', 5)
def sc_top(c, t, T, o):
    def bg(k):
        lin(k, 0, 0, 0, H, [(0, rgb('#0b1526')), (1, rgb('#0a1322'))]); k.paint(); R = random.Random(4)
        for r in range(9):
            for q in range(5):
                x, y = q * 236 - 60 + R.uniform(-12, 12), r * 226 - 60 + R.uniform(-12, 12)
                if abs(x + 100 - 540) < 190 or abs(y + 95 - 1180) < 190: continue
                box(k, x + 12, y + 14, 200, 190, 10, '#000000', .4); box(k, x, y, 200, 190, 10, R.choice(['#23344f', '#2a3b57', '#1d2c45'])); box(k, x + 12, y + 12, 176, 166, 6, '#31456a', .5)
                for z in range(R.randint(1, 3)): xx, yy = x + 24 + z * 56, y + R.uniform(24, 100); box(k, xx, yy, 46, 46, 5, '#aebccd'); circ(k, xx + 23, yy + 23, 17, '#1e293b')
        box(k, 440, 0, 200, H, 0, '#18243a'); box(k, 0, 1080, W, 200, 0, '#18243a'); circ(k, 540, 1180, 170, '#22314d'); k.set_source_rgba(1, 1, 1, .18); [k.rectangle(536, y, 8, 60) for y in range(0, H, 130) if abs(y - 1160) > 190]; [k.rectangle(x, 1176, 60, 8) for x in range(0, W, 130) if abs(x - 520) > 190]; k.fill()
    z = 1.28 - .2 * ez(t / T); c.save(); c.translate(540, 1180); c.scale(z, z); c.translate(-540, -1180); put(c, cached('top', W, H, bg), 0, 0)
    for i, (dx, dy, q) in enumerate(((0, -1, '#ff9d3c'), (1, 0, '#38bdf8'), (0, 1, '#34d399'), (-1, 0, '#a78bfa'))):
        g = ez((t - i * T * .17) / .8)
        for k in range(1, 9):
            if k / 8 <= g: glow(c, 540 + dx * k * 74, 1180 + dy * k * 84, 96, q, .55)
    for r, a in ((200, .10), (140, .16)): circ(c, 540, 1180, r + 8 * math.sin(t * 3), '#6fd3ff', a)
    c.translate(540, 1180); c.rotate(.35 * math.sin(t * .9)); c.save(); c.scale(1.35, 1); circ(c, 0, 6, 74, '#1767b3'); c.restore(); circ(c, 0, 0, 50, '#0b63b8'); circ(c, 0, 0, 44, '#1478d4'); c.arc(0, 0, 52, -.9, .9); c.set_line_width(20); c.set_source_rgb(*rgb('#f97316')); c.stroke(); circ(c, 0, 0, 13, '#ffffff'); circ(c, 0, 0, 7, '#ef4444'); circ(c, 92, 62, 18, SK); c.restore(); glow(c, 540 + 150, 1270, 330, '#6fd3ff', .6); dust(c, t, 30, '#cfeaff', 6)
def ladder(c, x, y, h):
    for q in (0, 96): limb(c, [(x + q, y), (x + 20 + q * .6, y - h)], 13, '#cbd5e1')
    for k in range(1, 7): u = k / 7; limb(c, [(x + 20 * u, y - h * u), (x + 96 - 18.4 * u, y - h * u)], 10, '#94a3b8')
def sc_fix(c, t, T, o):
    md = o.get('mode', 'wash'); kd = o.get('kind', 'home'); put(c, cached('mid' + kd, W, H, lambda k: room(k, kd, .82)), 0, 0); g = ez(t / .9)
    if md == 'install':
        x = 470 + 0; y = 740 - 130 * (1 - ez(t / 1.4)); box(c, 452, 716, 516, 8, 3, '#94a3b8', .8); split(c, x, y, 480, t > T * .7, t, '20°' if t > T * .7 else '--'); limb(c, [(960, 850), (1010, 850), (1010, 1560)], 16, '#c2703d'); limb(c, [(960, 868), (992, 868), (992, 1560)], 12, '#e2e8f0')
        u = ez((t - 1.2) / .6); box(c, 560, 640, 300, 42, 12, '#facc15', u); box(c, 670, 648, 80, 26, 12, '#bbf7d0', u); circ(c, 710 + 22 * math.sin(t * 5) * (1 - ez((t - 1.6) / 1.2)), 661, 11, '#15803d', u)
    else:
        u_ = o.get('unit', 'split'); unit(c, u_ if u_ != 'standing' else 'split', 470, 740, False, t, '--')
        if u_ in ('split', 'standing'):
            box(c, 494, 740 - 96 * g, 432, 98, 18, '#e2e8f0', .96)
            for k in range(24): box(c, 506 + k * 17.4, 752, 5, 78, 1, '#8fa3b8')
        R = random.Random(2)
        if md == 'wash':
            dirt = 1 - ez((t - .8) / (T * .6))
            for k in range(46): circ(c, 505 + R.random() * 410, 752 + R.random() * 78, R.uniform(4, 11), '#6b4a2a', .85 * dirt)
            for k in range(26): u = (t * 1.7 + k * .0385) % 1; a = -.5 + (k % 7) * .05; circ(c, 520 + u * 210 + math.cos(a + k) * u * 90, 930 - u * 150 + math.sin(k) * 34 * u, 7, '#aee6ff', .85)
            for k in range(18): u = (t * .5 + R.random()) % 1; x = 500 + R.random() * 420; y = 830 + u * 540; r = R.uniform(9, 24); circ(c, x, y, r, '#ffffff', .42 * (1 - u)); circ(c, x - r * .3, y - r * .3, r * .25, '#ffffff', .9 * (1 - u))
            for k in range(6): u = (t + k * .17) % 1; box(c, 540 + k * 66, 846 + u * 560, 7, 34, 3, '#7ccbf5' if t > T * .5 else '#8a6a45', .8 * (1 - u))
        else:
            for k in range(9): u = (t * 2 + k * .111) % 1; q = k * 1.7; circ(c, 560 + math.cos(q) * u * 120, 800 + math.sin(q) * u * 90, 6 * (1 - u) + 1, '#ffe08a', 1 - u); 
            glow(c, 560, 800, 160, '#ffd27a', .4 + .3 * math.sin(t * 30))
            for i, q in enumerate(('#2563eb', '#dc2626')):
                X = 720 + i * 170; circ(c, X, 1010, 78, q); circ(c, X, 1010, 62, '#ffffff'); an = -2.4 + 2.6 * ez((t - .6 - i * .3) / 2) + .04 * math.sin(t * 9); limb(c, [(X, 1010), (X + math.cos(an) * 48, 1010 + math.sin(an) * 48)], 7, '#111827'); limb(c, [(X, 930), (X - 40, 880), (680 + i * 60, 836)], 11, q)
    ladder(c, 300, 1700, 420); tech(c, 372, 1480, 1.28, 1, t, 'work', 0)
    if md == 'wash': limb(c, [(488, 910), (536, 886)], 24, '#f97316'); limb(c, [(488, 918), (430, 1190), (240, 1500), (180, 1700)], 11, '#334155')
    glow(c, 640, 840, 420, '#8fdcff', .28); dust(c, t, 20, '#d8f1ff', 7)
def sc_cool(c, t, T, o):
    kd = o.get('kind', 'home'); f = ez(t / 1.5); put(c, cached('mid' + kd, W, H, lambda k: room(k, kd, .82)), 0, 0); put(c, cached('cold' + kd, W, H, lambda k: room(k, kd, 1)), 0, 0, f)
    unit(c, o.get('unit', 'split'), 120, 690, True, t, f'{30 - 10 * f:.0f}°'); therm(c, 675, 800, 36 - 16 * f, 1); cool_air(c, 120, 850, 480, t, f)
    saudi(c, 880, 1690, 1.12, o.get('hat', 'red'), o.get('vest'), -1, t, 'happy', abs(math.sin(t * 9)) * .8); tech(c, 520, 1720, 1.2, 1, t, 'ok', 0); glow(c, 360, 860, 560, '#8fdcff', .42 * f)
    if o.get('kid'): saudi(c, 250, 1760, 1.16, 'kid', None, 1, t + .6, 'happy')
def sc_store(c, t, T, o):
    """غرفة تجميد: mode bad / fix / ok"""
    md = o.get('mode', 'ok'); f = {'bad': 0, 'ok': 1}.get(md, ez((t - T * .35) / (T * .45)))
    def bg(cold):
        def fn(k):
            lin(k, 0, 0, 0, H, [(0, rgb('#0a1c33' if cold else '#2a1a1c')), (1, rgb('#123c63' if cold else '#4b2a22'))]); k.paint(); lin(k, 60, 0, 1020, 0, [(0, rgb('#dfeefa' if cold else '#cdbfb2')), (1, rgb('#a9cbe6' if cold else '#a08d7e'))]); rr(k, 60, 640, 960, 960, 18); k.fill()
            for i in range(1, 8): box(k, 60 + i * 120, 640, 3, 960, 0, '#5b7a96', .3)
            lin(k, 120, 0, 660, 0, [(0, rgb('#7cc0ee' if cold else '#8a7466')), (1, rgb('#d5efff' if cold else '#b39e8e'))]); k.rectangle(120, 720, 560, 880); k.fill()
            for y in (960, 1230, 1500): box(k, 130, y, 540, 14, 3, '#64748b')
            R = random.Random(3)
            for y in (960, 1230, 1500):
                for i in range(5): q = R.choice(['#38bdf8', '#0ea5e9', '#7dd3fc'] if cold else ['#b45309', '#a16207', '#92400e']); hh = R.uniform(90, 150); box(k, 142 + i * 106, y - hh, 94, hh, 8, q); box(k, 142 + i * 106, y - hh * .6, 94, 12, 0, '#ffffff', .35)
            lin(k, 0, 1600, 0, H, [(0, rgb('#12304d' if cold else '#3a221c')), (1, rgb('#050d18'))]); k.rectangle(0, 1600, W, 320); k.fill()
        return fn
    put(c, cached('stB', W, H, bg(False)), 0, 0)
    if f > 0: put(c, cached('stC', W, H, bg(True)), 0, 0, f)
    box(c, 200, 740, 400, 130, 16, '#e2e8f0'); 
    for i in range(2):
        X = 300 + i * 200; circ(c, X, 805, 54, '#1e293b'); a0 = t * (13 * f)
        for q in range(5): c.move_to(X, 805); c.arc(X, 805, 48, a0 + q * P2 / 5, a0 + q * P2 / 5 + .62); c.close_path(); c.set_source_rgb(*rgb('#7b8ca3')); c.fill()
    dw = 330; c.save(); c.translate(690, 0); lin(c, 0, 0, dw, 0, [(0, (1, 1, 1)), (1, rgb('#bccbd9'))]); rr(c, 0, 700, dw - 20, 900, 14); c.fill_preserve(); c.set_source_rgb(*rgb('#64748b')); c.set_line_width(6); c.stroke(); box(c, 26, 1100, 22, 150, 10, '#475569'); snowflake(c, 160, 1330, 70, .9 * f + .12, rgb('#0ea5e9')); box(c, 70, 780, 190, 96, 14, '#0b1220'); v = 9 - 27 * f; c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(56); c.set_source_rgb(*rgb('#38bdf8' if v < -2 else '#f87171')); s = f'{v:+.0f}°'; e = c.text_extents(s); c.move_to(165 - e[2] / 2 - 5, 850); c.show_text(s); c.restore()
    if f < 1:
        for k in range(9): u = (t * .7 + k * .111) % 1; circ(c, 150 + (k * 97) % 520, 890 + u * u * 700, 9, '#7dcff8', (1 - f) * .9)
        glow(c, 855, 826, 260, '#ff3b30', (1 - f) * (.35 + .35 * math.sin(t * 7)))
    if f > 0:
        R = random.Random(8)
        for k in range(34): u = (t * .2 + R.random()) % 1; snowflake(c, 110 + R.random() * 600 + math.sin(t + k) * 20, 880 + u * 720, R.uniform(9, 20), f * .9 * math.sin(u * math.pi), (1, 1, 1))
        for k in range(8): u = (t * .25 + k * .125) % 1; glow(c, 120 + k * 80 + u * 60, 1590 - u * 40, 190, '#cfeeff', .26 * f * math.sin(u * math.pi))
        glow(c, 400, 1100, 620, '#8fdcff', .30 * f)
    if md == 'bad': saudi(c, 860, 1740, 1.12, o.get('hat', 'white'), o.get('vest', '#7a5a3a'), -1, t, 'call', abs(math.sin(t * 10)))
    elif md == 'fix': tech(c, 470, 1740, 1.3, 1 if t < T * .5 else -1, t, 'work' if t < T * .7 else 'ok', 0)
    else: tech(c, 400, 1740, 1.22, 1, t, 'ok', 0); saudi(c, 840, 1740, 1.12, o.get('hat', 'white'), o.get('vest', '#7a5a3a'), -1, t, 'happy', abs(math.sin(t * 9)) * .8)
def sc_roof(c, t, T, o):
    def bg(k): sky(k, W, ('#0a1a3c', '#24427a', '#e07a45', '#ffc774'), 50, 11, GY + 60); city(k, W, GY, '#16213f', 14, 70, 240, .3); ground(k, W, GY, '#4b5563', '#111827')
    put(c, cached('roof', W, H, bg), 0, 0)
    for i in range(3):
        x = 330 + i * 235; y = 930; box(c, x + 12, y + 20, 212, 500, 16, '#000000', .28); lin(c, x, 0, x + 212, 0, [(0, (1, 1, 1)), (1, rgb('#bfccd9'))]); rr(c, x, y, 212, 500, 16); c.fill(); on = ez((t - .5 - i * T * .16) / .6)
        for k in (0, 1):
            X, Y = x + 106, y + 122 + k * 196; circ(c, X, Y, 82, '#1e293b'); a0 = t * 15 * on + i
            for q in range(5): c.move_to(X, Y); c.arc(X, Y, 72, a0 + q * P2 / 5, a0 + q * P2 / 5 + .62); c.close_path(); c.set_source_rgb(*rgb('#7b8ca3')); c.fill()
            circ(c, X, Y, 13, '#e2e8f0')
        circ(c, x + 106, y + 452, 13, '#22c55e' if on > .5 else '#ef4444'); glow(c, x + 106, y + 452, 60, '#22c55e' if on > .5 else '#ef4444', .7); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(26); c.set_source_rgb(*rgb('#0369a1')); c.move_to(x + 20, y + 462); c.show_text('VRF')
    limb(c, [(330, 1476), (1080, 1476)], 14, '#c2703d'); limb(c, [(330, 1502), (1080, 1502)], 14, '#e2e8f0'); tech(c, 190, 1660, 1.42, 1, t, 'talk' if t < T * .6 else 'ok', 1., abs(math.sin(t * 9)) * .8); dust(c, t, 26, '#ffe3b0', 9)
def sc_phone(c, t, T, o):
    """مكالمة: الزبون في ناحية والفني في ناحية"""
    who = o.get('w', 'c'); tk = abs(math.sin(t * 10))
    def side(cols, seed, st_): return lambda k: (sky(k, W, cols, 0, seed), [(k.set_source_rgba(1, 1, 1, .05), k.rectangle(i * 135, 0, 60, H), k.fill()) for i in range(8)])
    put(c, cached('phA', W, H, side(('#3b0f0a', '#9a3412', '#ea580c', '#fdba74'), 1, 0)), 0, 0); c.save(); q = 24 * math.sin(t * .8); poly_ = [(600 + q, 0), (W, 0), (W, H), (420 + q, H)]; c.move_to(*poly_[0]); [c.line_to(*p_) for p_ in poly_[1:]]; c.close_path(); c.clip()
    put(c, cached('phB', W, H, side(('#031126', '#0a3a6b', '#0e7490', '#67e8f9'), 2, 0)), 0, 0); c.restore(); limb(c, [(600 + q, -20), (420 + q, H + 20)], 16, '#ffffff')
    for sx, on, col in ((250, who == 'c', '#ffd9a0'), (800, who == 't', '#a5f3fc')):
        if on:
            glow(c, sx, 1150, 460, col, .5)
            for k in range(3): u = (t * 1.3 + k * .33) % 1; c.new_path(); c.arc(sx + (60 if sx < 540 else -60), 1060, 90 + u * 170, -.9 + (0 if sx < 540 else math.pi), .5 + (0 if sx < 540 else math.pi)); c.set_line_width(12 * (1 - u) + 2); c.set_source_rgba(1, 1, 1, .8 * (1 - u)); c.stroke()
    saudi(c, 245, 1660, 1.5, o.get('hat', 'red'), o.get('vest'), 1, t, 'phone', tk if who == 'c' else 0); tech(c, 800, 1670, 1.5, -1, t, 'phone', 0, tk if who == 't' else 0); dust(c, t, 24, '#ffffff', 6)
def sc_van(c, t, T, o):
    """سيارة أكسجين في الطريق"""
    sc_bg = cached('nfar', W, H, lambda k: (sky(k, W, ('#030816', '#081a3a', '#143864', '#1d4f7f'), 130, 8, GY + 40), circ(k, 820, 700, 62, '#f4f8ff'), circ(k, 846, 684, 56, '#0a2044'))); put(c, sc_bg, 0, 0)
    for key, sp, col, a, b, lit, sd in (('n1', 90, '#0c2546', 150, 420, .22, 12), ('n2', 260, '#071831', 70, 250, .34, 21)):
        s = cached(key, 2600, 560, lambda k: city(k, 2600, 558, col, sd, a, b, lit)); x = -(t * sp + o.get('off', 0)) % 2600 - 2600; put(c, s, x, GY - 556); put(c, s, x + 2600, GY - 556)
    put(c, cached('ngr', W, H - GY, lambda k: (k.translate(0, -GY), ground(k, W, GY, '#13263f', '#040a14'))), 0, GY); c.set_source_rgba(1, 1, 1, .3)
    for k in range(6): c.rectangle((k * 300 - t * 900) % 1800 - 300, GY + 215, 170, 11); c.fill()
    x, y = 150 + 60 * ez(t / T) - 420 * (1 - ez(t / .8)), 1080 + 5 * math.sin(t * 19); box(c, x + 20, y + 440, 760, 34, 17, '#000000', .4)
    rr(c, x, y, 560, 400, 34); lin(c, 0, y, 0, y + 400, [(0, (1, 1, 1)), (1, rgb('#cfdbe7'))]); c.fill(); c.move_to(x + 540, y + 90); c.line_to(x + 680, y + 100); c.curve_to(x + 740, y + 130, x + 770, y + 230, x + 800, y + 250); c.line_to(x + 800, y + 400); c.line_to(x + 540, y + 400); c.close_path(); c.set_source_rgb(*rgb('#1767b3')); c.fill()
    poly(c, [(x + 580, y + 130), (x + 676, y + 136), (x + 742, y + 240), (x + 580, y + 240)], '#bfe8ff'); box(c, x, y + 300, 800, 34, 0, '#f97316'); lg(c, x + 180, y + 155, 220); im = cached('vantx', 300, 180, lambda k: put(k, surf(_vt()), 0, 0)); put(c, im, x + 300, y + 60); box(c, x + 780, y + 290, 30, 40, 8, '#fff3b0')
    for wx in (150, 660):
        circ(c, x + wx, y + 410, 74, '#0b1220'); circ(c, x + wx, y + 410, 40, '#94a3b8')
        for k in range(5): a = t * 14 + k * P2 / 5; limb(c, [(x + wx, y + 410), (x + wx + math.cos(a) * 34, y + 410 + math.sin(a) * 34)], 8, '#475569')
    g = cairo.LinearGradient(x + 800, 0, x + 1250, 0); g.add_color_stop_rgba(0, 1, .95, .7, .6); g.add_color_stop_rgba(1, 1, .95, .7, 0); c.move_to(x + 805, y + 300); c.line_to(x + 1300, y + 210); c.line_to(x + 1300, y + 520); c.line_to(x + 805, y + 330); c.close_path(); c.set_source(g); c.fill()
    for k in range(7): u = (t * 2.2 + k * .143) % 1; limb(c, [(x - 40 - u * 300, y + 60 + k * 52), (x - 130 - u * 300, y + 60 + k * 52)], 6 * (1 - u) + 1, '#9fd8ff')
def _vt():
    im = Image.new('RGBA', (300, 180), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.text((112, 50), 'أكسجين', font=D.F(9, 56), fill=(12, 58, 112), anchor='mm', direction='rtl'); d.text((112, 114), 'للصيانة', font=D.F(9, 46), fill=(249, 115, 22), anchor='mm', direction='rtl'); return im
def sc_filter(c, t, T, o):
    """لقطة قريبة: فلتر وسخ بيتغسل ويرجع نظيف"""
    put(c, cached('fibg', W, H, lambda k: sky(k, W, ('#03132b', '#0a3d6e', '#1288b8', '#8be0f7'), 0, 3)), 0, 0)
    def mesh(dirty):
        def fn(k):
            box(k, 0, 0, 860, 700, 40, '#e2e8f0'); box(k, 34, 34, 792, 632, 20, '#f8fdff' if not dirty else '#8a6b48'); k.set_line_width(4); k.set_source_rgba(*rgb('#7aa5c4' if not dirty else '#4d3a24'), .75)
            for i in range(1, 27): k.move_to(34 + i * 29.4, 34); k.line_to(34 + i * 29.4, 666); k.stroke()
            for i in range(1, 22): k.move_to(34, 34 + i * 28.8); k.line_to(826, 34 + i * 28.8); k.stroke()
            for i in (1, 2): box(k, 34 + i * 264 - 9, 34, 18, 632, 0, '#cbd5e1')
            if dirty:
                R = random.Random(6)
                for _ in range(170): circ(k, 40 + R.random() * 780, 40 + R.random() * 620, R.uniform(10, 48), R.choice(['#5b4227', '#6e5233', '#3f2d19', '#87694a']), .55)
        return fn
    x0, y0 = 110, 760; u = ez((t - .5) / (T * .7)); X = x0 + 860 * (1 - u); put(c, cached('fiD', 860, 700, mesh(True)), x0, y0); c.save(); c.rectangle(X, y0 - 10, 900, 730); c.clip(); put(c, cached('fiC', 860, 700, mesh(False)), x0, y0); c.restore(); R = random.Random(3)
    if u < 1:
        glow(c, X, y0 + 350, 420, '#c8f2ff', .5)
        for k in range(60): q = (t * 2.4 + R.random()) % 1; yy = y0 + R.random() * 700; circ(c, X + (R.random() - .25) * 190 * q, yy + q * q * 190, 6 + 12 * (1 - q), '#dff7ff', .85 * (1 - q))
    for k in range(26): q = (t * .5 + R.random()) % 1; r_ = R.uniform(10, 34); xx = x0 + R.random() * 860; circ(c, xx, y0 + 700 + 260 * q - 160, r_, '#ffffff', .35 * (1 - q)); circ(c, xx - r_ * .3, y0 + 540 + 260 * q - r_ * .3 + 0, r_ * .22, '#ffffff', .8 * (1 - q))
    if u > .97:
        for k in range(7): a = k * .9; q = (t * 1.4 + k * .3) % 1; snowflake(c, 200 + k * 115, 850 + 220 * math.sin(a * 3), 34 * math.sin(q * math.pi) + 1, .95, (1, 1, 1))
def fan(c, X, Y, R_, a0, col='#7b8ca3', sy=1.):
    c.save(); c.translate(X, Y); c.scale(1, sy); circ(c, 0, 0, R_, '#1e293b')
    for q in range(5): c.move_to(0, 0); c.arc(0, 0, R_ * .88, a0 + q * P2 / 5, a0 + q * P2 / 5 + .62); c.close_path(); c.set_source_rgb(*rgb(col)); c.fill()
    circ(c, 0, 0, R_ * .15, '#e2e8f0'); c.restore()
def steel(c, x, y, w, h, r=16): box(c, x + 12, y + 16, w, h, r, '#000000', .28); lin(c, x, 0, x + w, 0, [(0, rgb('#e9eef4')), (.3, (1, 1, 1)), (.7, rgb('#cdd7e1')), (1, rgb('#a9b7c6'))]); rr(c, x, y, w, h, r); c.fill()
def cyl(c, x, y, w, h, col): lin(c, 0, y, 0, y + h, [(0, rgb('#f8fafc')), (.35, rgb(col)), (1, rgb('#334155'))]); rr(c, x, y, w, h, h / 2); c.fill(); [box(c, x + q, y, 9, h, 3, '#475569', .6) for q in (h * .5, w - h * .5)]
EQ_BG = {'package': 'roof', 'chiller': 'roof', 'vrf': 'roof'}
def equip(c, k, f, t):
    """رسمة المعدة. f: 0 عطلان، 1 شغال"""
    a = t * 14 * f; lamp = '#22c55e' if f > .5 else '#ef4444'
    if k == 'package':
        lin(c, 0, 1010, 0, 1190, [(0, rgb('#f1f5f9')), (1, rgb('#94a3b8'))]); c.rectangle(700, 1090, 330, 150); c.fill(); [box(c, 740 + q * 70, 1090, 6, 150, 0, '#64748b', .6) for q in range(4)]; steel(c, 70, 960, 650, 540); [fan(c, 230 + q * 310, 950, 112, a + q, sy=.34) for q in (0, 1)]
        for q in range(15): box(c, 100, 1040 + q * 26, 270, 9, 3, '#7b8ca3', .8)
        for q in (400, 560): c.set_source_rgba(*rgb('#64748b'), .7); c.set_line_width(4); rr(c, q, 1030, 140, 420, 8); c.stroke(); box(c, q + 112, 1220, 14, 50, 5, '#475569')
        LX, LY = 470, 1090
    elif k == 'chiller':
        for q in range(3): c.save(); steel(c, 80 + q * 215, 850, 200, 210, 10); fan(c, 180 + q * 215, 850, 88, a + q, sy=.36); [box(c, 96 + q * 215, 900 + z * 24, 168, 9, 3, '#7b8ca3', .8) for z in range(6)]; c.restore()
        cyl(c, 70, 1100, 660, 150, '#38bdf8'); cyl(c, 70, 1290, 660, 150, '#f97316'); steel(c, 300, 1060, 200, 80, 30); box(c, 100, 1440, 40, 70, 4, '#475569'); box(c, 660, 1440, 40, 70, 4, '#475569'); limb(c, [(730, 1175), (1000, 1175), (1000, 1500)], 44, '#2563eb'); limb(c, [(730, 1365), (900, 1365), (900, 1500)], 44, '#dc2626')
        for q in range(6): u = (t * .8 * f + q / 6) % 1; circ(c, 740 + u * 250, 1175, 9, '#bfdbfe', f)
        LX, LY = 400, 1098
    elif k == 'vrf':
        for i in range(3):
            x = 70 + i * 235; steel(c, x, 950, 215, 540); [fan(c, x + 107, 1070 + z * 200, 86, a + i + z) for z in (0, 1)]; c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(30); c.set_source_rgb(*rgb('#0369a1')); c.move_to(x + 24, 1450); c.show_text('VRV'); circ(c, x + 180, 1440, 12, lamp)
        LX, LY = 175, 1440
    elif k == 'cooler':
        steel(c, 200, 900, 430, 640, 26); box(c, 230, 930, 370, 90, 12, '#0f172a'); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(54); c.set_source_rgb(*rgb('#38bdf8' if f > .5 else '#f87171')); c.move_to(300, 995); c.show_text(f'{24 - 18 * f:.0f}°C'); box(c, 216, 1200, 398, 40, 10, '#64748b'); box(c, 216, 1236, 398, 16, 6, '#334155')
        for q in range(3):
            X = 285 + q * 130; limb(c, [(X, 1072), (X, 1110)], 24, '#475569'); circ(c, X, 1066, 22, '#0ea5e9')
            if f > .4: c.set_line_width(12); c.set_source_rgba(*rgb('#7dd3fc'), .9 * f); c.move_to(X, 1118); c.line_to(X + 2 * math.sin(t * 20 + q), 1200); c.stroke()
        poly(c, [(255, 1152), (315, 1152), (306, 1202), (264, 1202)], '#e0f2fe', .8); lg(c, 415, 1390, 150); LX, LY = 560, 975
    elif k == 'ice':
        steel(c, 130, 860, 560, 680, 26); box(c, 160, 900, 500, 210, 14, '#e8f1f9'); [box(c, 178 + q * 80, 918 + z * 60, 66, 48, 8, '#7dd3fc' if f > .4 else '#94a3b8', .9) for q in range(6) for z in range(3)]; box(c, 160, 1150, 500, 330, 18, '#0f2c47'); R = random.Random(5); n = int(8 + 46 * f)
        for q in range(n): X, Y = 176 + (q % 9) * 52, 1424 - (q // 9) * 46; c.save(); c.translate(X + 22, Y + 20); c.rotate(R.uniform(-.4, .4)); box(c, -21, -21, 42, 42, 9, R.choice(['#e0f7ff', '#bae6fd', '#ffffff']), .92); c.restore()
        if f > .3:
            for q in range(7): u = (t * 1.1 + q / 7) % 1; box(c, 190 + q * 66, 1110 + u * u * 250, 38, 38, 8, '#ffffff', .95 * f)
        LX, LY = 640, 880
    elif k == 'tunnel':
        steel(c, 60, 900, 700, 420, 22); lin(c, 0, 960, 0, 1290, [(0, rgb('#7cc7f2' if f > .5 else '#8b7d74')), (1, rgb('#e0f4ff' if f > .5 else '#b8aaa0'))]); rr(c, 100, 960, 620, 330, 14); c.fill(); [fan(c, 200 + q * 210, 1010, 50, a + q) for q in range(3)]; box(c, 0, 1296, 1080, 44, 8, '#334155')
        for q in range(12): X = (q * 100 + t * 90 * f) % 1200 - 60; box(c, X, 1230, 74, 66, 8, '#fb7185' if X < 380 or f < .4 else '#bae6fd'); box(c, X, 1230, 74, 14, 4, '#ffffff', .5)
        [circ(c, 40 + q * 100, 1360, 24, '#64748b') for q in range(11)]; [box(c, q, 1370, 34, 150, 4, '#475569') for q in (90, 400, 690)]; LX, LY = 720, 930
    else:   # hangar عنبر
        c.move_to(0, 1130); c.curve_to(180, 690, 900, 690, 1080, 1130); c.line_to(1080, 1000); c.curve_to(900, 560, 180, 560, 0, 1000); c.close_path(); c.set_source_rgb(*rgb('#64748b')); c.fill()
        for q in (150, 480): steel(c, q, 850, 250, 100, 12); [fan(c, q + 70 + z * 110, 900, 42, a + z) for z in (0, 1)]
        R = random.Random(4)
        for z in range(3):
            for q in range(3): X, Y = 60 + q * 235, 1120 + z * 150; box(c, X, Y + 106, 220, 12, 2, '#f97316'); box(c, X, Y - 20, 10, 150, 2, '#1d4ed8'); [box(c, X + 16 + m * 66, Y + 106 - 74, 60, 74, 5, R.choice(['#b98a55', '#a9773f', '#c79a66'])) for m in range(3)]
        LX, LY = 440, 870
    circ(c, LX, LY, 14, lamp); glow(c, LX, LY, 90, lamp, .8)
def sc_eq(c, t, T, o):
    """معدة كبيرة: bad عطلانة، fix الفني يشتغل، ok رجعت"""
    md = o.get('mode', 'ok'); k = o['eq']; f = {'bad': 0, 'ok': 1}.get(md, ez((t - T * .4) / (T * .4))); roof = EQ_BG.get(k) == 'roof'
    def bg(cold):
        def fn(q):
            if roof: sky(q, W, ('#0a1a3c', '#24427a', '#4a90c4', '#bfe6f7') if cold else ('#2a1030', '#7a2e3a', '#e0702f', '#ffc774'), 40, 11, GY + 60); city(q, W, GY, '#16213f', 14, 70, 240, .3); ground(q, W, GY + 40, '#4b5563', '#111827')
            else: lin(q, 0, 0, 0, 1500, [(0, rgb('#06233f' if cold else '#3a1712')), (1, rgb('#2f86b5' if cold else '#c2622f'))]); q.paint(); [box(q, i * 150, 0, 4, 1500, 0, '#ffffff', .05) for i in range(8)]; lin(q, 0, 1500, 0, H, [(0, rgb('#274358' if cold else '#4a2a1e')), (1, rgb('#081420'))]); q.rectangle(0, 1500, W, 420); q.fill()
        return fn
    put(c, cached('eqb' + str(roof), W, H, bg(False)), 0, 0)
    if f > 0: put(c, cached('eqc' + str(roof), W, H, bg(True)), 0, 0, f)
    fl = o.get('fault', 'w'); sh = (1 - f) * 5 if fl == 'noise' else 0; c.save(); c.translate(math.sin(t * 60) * sh, math.cos(t * 50) * sh); equip(c, k, f, t); c.restore()
    if f < .6: faults(c, {'weak': 'smell' if k in ('chiller', 'package') and False else 'weak'}.get(fl, fl), 160, 960, t); glow(c, 400, 1150, 620, '#ff5a2a', (1 - f) * .3)
    if f > .3:
        R = random.Random(9); glow(c, 400, 1150, 640, '#8fdcff', .32 * f)
        for q in range(26): u = (t * .22 + R.random()) % 1; snowflake(c, 60 + R.random() * 760 + math.sin(t + q) * 24, 900 + u * 640, R.uniform(9, 22), f * .85 * math.sin(u * math.pi), (1, 1, 1))
    hat = o.get('hat', 'white'); tk = abs(math.sin(t * 10))
    if md == 'bad': saudi(c, 870, 1740, 1.18, hat, o.get('vest'), -1, t, 'call' if math.sin(t * 1.4) > -.4 else 'point', tk)
    elif md == 'fix': tech(c, 800, 1750, 1.4, -1, t, 'work' if t < T * .7 else 'ok', 0, tk)
    else: tech(c, 560, 1760, 1.2, 1, t, 'ok', 0); saudi(c, 880, 1740, 1.14, hat, o.get('vest'), -1, t, 'happy', tk * .8)
    dust(c, t, 22, '#ffffff', 5)
def sc_alert(c, t, T, o):
    """تنبيه (مثلث أحمر/أصفر) أو نصيحة (لمبة) من الفني"""
    al = o.get('mode', 'tip') == 'alert'; put(c, cached('al' + str(al), W, H, lambda k: (sky(k, W, ('#2a0710', '#5c0f1c', '#a3261f', '#e2622b') if al else ('#04142e', '#0a3a63', '#0e7490', '#2dd4bf'), 40, 3), ground(k, W, 1560, '#3a0d12' if al else '#0b3b52', '#120406' if al else '#04141f'))), 0, 0)
    q = 1 + .05 * math.sin(t * 6); g = ez(t / .4); glow(c, 690, 1000, 560, '#ffb020' if al else '#fff1a8', .5 + .15 * math.sin(t * 6)); c.save(); c.translate(690, 1000); c.scale(q * g + .01, q * g + .01)
    if al:
        c.set_line_join(cairo.LINE_JOIN_ROUND)
        for w, col in ((70, '#ffffff'), (40, '#facc15')): c.move_to(0, -190); c.line_to(210, 170); c.line_to(-210, 170); c.close_path(); c.set_source_rgb(*rgb(col)); c.set_line_width(w); c.stroke_preserve(); c.fill()
        box(c, -21, -100, 42, 160, 20, '#1f1206'); circ(c, 0, 116, 25, '#1f1206')
    else:
        for k in range(10): a = k * P2 / 10 + t * .5; limb(c, [(math.cos(a) * 215, -40 + math.sin(a) * 215), (math.cos(a) * 262, -40 + math.sin(a) * 262)], 15, '#fff1a8')
        circ(c, 0, -40, 165, '#fde047'); circ(c, -45, -90, 40, '#fffbe0', .8); poly(c, [(-74, 88), (74, 88), (58, 150), (-58, 150)], '#fde047'); [box(c, -60, 152 + k * 30, 120, 22, 10, '#94a3b8') for k in range(3)]; limb(c, [(-36, 40), (-14, -40), (14, -40), (36, 40)], 9, '#c2860a')
    c.restore(); s_ = cached('lab' + str(al), 460, 130, lambda k: put(k, surf(_lab('تنبيه مهم' if al else 'نصيحة الفني', al)), 0, 0)); put(c, s_, 460, 1290, g); tech(c, 270, 1740, 1.5, 1, t, 'ok' if math.sin(t * 1.3) > -.3 else 'talk', 0, abs(math.sin(t * 10)) if o.get('_talk', 1) else 0); dust(c, t, 30, '#ffe9b0', 5)
def _lab(x, al):
    im = Image.new('RGBA', (460, 130), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((4, 4, 456, 126), 60, fill=(220, 38, 38, 255) if al else (13, 148, 136, 255), outline=(255, 255, 255, 255), width=5); d.text((230, 62), x, font=D.F(9, 60), fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def sc_types(c, t, T, o):
    put(c, cached('tybg', W, H, lambda k: sky(k, W, ('#030816', '#0a2348', '#155a8c', '#38a3d1'), 60, 3)), 0, 0); glow(c, 540, 1100, 700, '#6fd3ff', .25); cw, ch = 316, 268
    for i, k in enumerate(K.ALL):
        s = cached('k' + k, cw, ch, lambda q: put(q, surf(tycard(k, cw, ch)), 0, 0)); g = ez((t - .1 - i * T * .075) / .45); x = W - 36 - (i % 3 + 1) * cw - (i % 3) * 30; y = 700 + (i // 3) * (ch + 28)
        if g > .002: c.save(); c.translate(x + cw / 2, y + ch / 2 + 40 * (1 - g)); q = .7 + .3 * g + .04 * math.sin(max(0, 1 - g) * 9); c.scale(q, q); put(c, s, -cw / 2, -ch / 2, g); c.restore()
    dust(c, t, 26, '#d8f1ff', 4)
def tycard(k, w, h):
    im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im); cold = k in ('cool', 'freeze'); d.rounded_rectangle((1, 1, w - 2, h - 2), 28, fill=(222, 241, 255, 255) if cold else (255, 255, 255, 255), outline=(14, 165, 233, 255) if cold else (148, 178, 205, 255), width=4)
    a = K.art(k, 300); im.alpha_composite(a, ((w - a.width) // 2, 34)); d.text((w // 2, h - 46), K.K[k][0], font=D.F(9, 38), fill=(12, 35, 64), anchor='mm', direction='rtl'); return im
AREAS = (['العزيزية', 'الشوقية', 'العوالي', 'النسيم', 'الرصيفة', 'الزاهر', 'الشرائع', 'العتيبية', 'الكعكية', 'بطحاء قريش', 'النوارية', 'ولي العهد', 'العمرة', 'المسفلة', 'الخالدية', 'الهنداوية'],
         ['الصفا', 'المروة', 'السلامة', 'النعيم', 'الروضة', 'الحمدانية', 'أبحر', 'الفيصلية', 'الربوة', 'البوادي', 'الشاطئ', 'النزهة', 'السامر', 'النسيم', 'الرحاب', 'العزيزية'])
def endcard(o):
    """شاشة الختام: الخدمات، العرض الشغال، زرار الاتصال، متقن الذكي، وصف اللايك"""
    im = Image.new('RGBA', (W, H), (0, 0, 0, 0)); d = ImageDraw.Draw(im); l = D.logo_disc(LOGO, 236); im.alpha_composite(l, ((W - l.width) // 2, 150)); Y = 470; cold = 'تبريد' in o.get('tags', '') or 'تجميد' in o.get('tags', '')
    for s, z, q, w in o.get('lines', [('صيانة وإصلاح وغسيل', 92, (255, 255, 255), 9), ('جميع أنواع المكيفات', 92, (125, 220, 255), 9), ('وغرف التبريد والتجميد', 78, (255, 255, 255), 9), ('مكة وجدة.. وكل الأحياء', 66, (255, 214, 102), 9)]):
        f = D.F(w, z)
        while D.tw(s, f) > W - 110: z -= 2; f = D.F(w, z)
        d.text((W // 2, Y), s, font=f, fill=q, anchor='mm', direction='rtl'); Y += int(z * 1.24)
    a, b = o.get('of') or (('بضاعتك أمانة عندنا', 'صيانة وتركيب للمطاعم والمصانع والمستودعات') if cold else ('كل ما زاد العدد.. قلّ السعر', 'السعر واضح لك قبل ما نبدأ'))
    d.rounded_rectangle((70, 878, W - 70, 1056), 34, fill=(255, 210, 31), outline=(255, 255, 255), width=6); z = 66
    while D.tw(a, D.F(9, z)) > W - 330: z -= 2
    im.alpha_composite(D.emo('1f381', 112), (W - 206, 912)); d.text(((W - 130) / 2 + 10, 934), a, font=D.F(9, z), fill=(120, 14, 14), anchor='mm', direction='rtl'); z = 42
    while D.tw(b, D.F(9, z)) > W - 330: z -= 2
    d.text(((W - 130) / 2 + 10, 1010), b, font=D.F(9, z), fill=(20, 26, 48), anchor='mm', direction='rtl')
    d.text((W // 2, 1402), 'فحص وصيانة وتركيب  •  ضمان على الشغل' if cold else 'الكشف مجاني لحد مكيفين  •  ضمان 15 يوم', font=D.F(9, 44), fill=(255, 255, 255), anchor='mm', direction='rtl')
    d.rounded_rectangle((90, 1452, W - 90, 1572), 60, fill=(14, 116, 144, 235), outline=(125, 220, 255), width=4); d.text((W // 2, 1490), 'متقن الذكي يرد عليك ويجهّز طلبك', font=D.F(9, 40), fill=(255, 255, 255), anchor='mm', direction='rtl'); d.text((W // 2, 1540), 'mutqan.oxygen11.com', font=D.F(9, 38), fill=(255, 226, 140), anchor='mm')
    d.text((W // 2, 1768), o.get('tags', '#صيانة_مكيفات_مكة  #غرف_تبريد'), font=D.F(7, 34), fill=(150, 215, 245), anchor='mm', direction='rtl')
    h = zlib.crc32((o.get('tags', '') + str(o.get('of')) + o.get('ar', '')).encode()); mk, jd = AREAS
    d.rounded_rectangle((50, 1738, W - 50, 1856), 30, fill=(3, 12, 30, 190))
    d.text((W // 2, 1768), o.get('tags', '#صيانة_مكيفات_مكة  #غرف_تبريد'), font=D.F(7, 34), fill=(150, 215, 245), anchor='mm', direction='rtl')
    d.text((W // 2, 1826), 'مكة: ' + '، '.join(mk[(h + i * 7) % len(mk)] for i in range(3)) + '  •  جدة: ' + '، '.join(jd[(h // 7 + i * 7) % len(jd)] for i in range(3)), font=D.F(7, 32), fill=(255, 226, 140), anchor='mm', direction='rtl'); return im
def _cta(o):
    im = Image.new('RGBA', (900, 260), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((8, 8, 892, 252), 48, fill=(249, 115, 22, 255), outline=(255, 255, 255), width=7); d.text((560, 50), 'اتصل الآن', font=D.F(9, 58), fill=(255, 255, 255), anchor='mm', direction='rtl')
    for i, p in enumerate(D.PHONES): d.text((560, 122 + i * 80), p, font=D.F(9, 78), fill=(255, 255, 255), anchor='mm')
    return im
def _soc(i):
    """لايك، جرس، اشتراك، مشاركة"""
    im = Image.new('RGBA', (230, 130), (0, 0, 0, 0)); d = ImageDraw.Draw(im); c_ = [(37, 99, 235), (220, 38, 38), (22, 163, 74)][i]; d.rounded_rectangle((3, 3, 227, 127), 34, fill=c_ + (245,), outline=(255, 255, 255), width=4); w = (255, 255, 255)
    if i == 0: d.rounded_rectangle((92, 44, 106, 74), 3, fill=w); d.polygon([(110, 46), (122, 16), (134, 20), (130, 42), (150, 42), (146, 74), (110, 74)], fill=w)
    elif i == 1: d.pieslice((93, 18, 137, 66), 180, 360, fill=w); d.rectangle((93, 41, 137, 62), fill=w); d.rounded_rectangle((86, 60, 144, 69), 4, fill=w); d.ellipse((108, 66, 122, 79), fill=w)
    else: d.rounded_rectangle((108, 18, 122, 76), 4, fill=w); d.rounded_rectangle((86, 40, 144, 54), 4, fill=w)
    d.text((115, 100), ('لايك', 'فعّل الجرس', 'اشترك')[i], font=D.F(9, 34), fill=w, anchor='mm', direction='rtl'); return im
def sc_end(c, t, T, o):
    put(c, cached('nfar2', W, H, lambda k: (sky(k, W, ('#030816', '#081f45', '#0f4a7a', '#1a78ad'), 120, 8), city(k, W, 1920, '#051630', 12, 120, 330, .35))), 0, 0); glow(c, 540, 420, 560 + 20 * math.sin(t * 2), '#6fd3ff', .4); R = random.Random(5)
    for k in range(26): u = (t * .12 + R.random()) % 1; snowflake(c, R.random() * W + math.sin(t + k) * 24, u * H, R.uniform(8, 20), .5, (1, 1, 1))
    s = cached('end' + o.get('tags', '') + o.get('ar', '') + str(o.get('of')), W, H, lambda k: put(k, surf(endcard(o)), 0, 0)); g = ez(t / .6); c.save(); c.translate(540, 960); q = .92 + .08 * g; c.scale(q, q); put(c, s, -540, -960, g); c.restore()
    e = ez((t - .25) / .35); z = e * (1 + .035 * max(0, math.sin(t * 6)))   # زرار الاتصال بينبض
    if e > .002: c.save(); c.translate(540, 1218); c.scale(z, z); put(c, cached('ecta', 900, 260, lambda k: put(k, surf(_cta(o)), 0, 0)), -450, -130); c.translate(-340, 0); c.rotate(.22 * math.sin(t * 26) * (1 if (t % 1.3) < .6 else 0)); put(c, cached('eph', 130, 130, lambda k: put(k, surf(D.emo('phone', 130)), 0, 0)), -65, -65); c.restore()
    for i in range(3):
        e = ez((t - .8 - i * .22) / .25); h = t - 1.7 - i * .45; z = e * (1 - .14 * math.sin(math.pi * h / .3) if 0 < h < .3 else 1)
        if e > .002: c.save(); c.translate(810 - i * 270, 1662); c.scale(z, z); put(c, cached('esoc' + str(i), 230, 130, lambda k, i=i: put(k, surf(_soc(i)), 0, 0)), -115, -65); c.restore()
def _sunburst(c, t, a='#b91c1c', b='#dc2626'):
    c.set_source_rgb(*rgb(a)); c.paint(); c.set_source_rgb(*rgb(b)); c.save(); c.translate(540, 900); c.rotate(t * .12)
    for i in range(14): c.move_to(0, 0); c.arc(0, 0, 1700, i * P2 / 14, i * P2 / 14 + P2 / 28); c.close_path(); c.fill()
    c.restore(); glow(c, 540, 900, 1000, '#ffd21f', .38)
def _ofcard(x):
    im = Image.new('RGBA', (960, 760), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((6, 6, 954, 754), 60, fill=(255, 255, 255), outline=(255, 210, 31), width=12); q = 'غسيل ' + x['q'] + ' سبليت'; z = 88
    while D.tw(q, D.F(9, z)) > 860: z -= 2
    d.text((480, 96), q, font=D.F(9, z), fill=(8, 60, 120), anchor='mm', direction='rtl'); n = D.tw(x['p'], D.F(9, 330)); f = D.F(9, 100); X = 480 + 120
    d.text((X, 370), x['p'], font=D.F(9, 330), fill=(220, 38, 38), anchor='mm'); d.text((X - n / 2 - 40, 420), 'ريال', font=f, fill=(220, 38, 38), anchor='rm', direction='rtl')
    o = 'بدل ' + x['old'] + ' ريال'; f = D.F(9, 74); w = D.tw(o, f); d.text((480, 590), o, font=f, fill=(100, 116, 139), anchor='mm', direction='rtl'); d.line((480 - w / 2 - 14, 600, 480 + w / 2 + 14, 580), fill=(220, 38, 38), width=9)
    d.text((480, 690), x.get('sub') or 'داخلي وخارجي • ضمان 15 يوم • السعر قبل الضريبة', font=D.F(9, 38), fill=(20, 26, 48), anchor='mm', direction='rtl'); return im
def _ofhead(x):
    im = Image.new('RGBA', (1000, 170), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((60, 10, 940, 160), 75, fill=(255, 210, 31), outline=(255, 255, 255), width=8); d.text((455, 80), 'عرض محدود', font=D.F(9, 82), fill=(120, 14, 14), anchor='mm', direction='rtl'); im.alpha_composite(D.emo('23f3', 104), (818, 33)); return im
def _digit(s, l):
    im = Image.new('RGBA', (210, 290), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((5, 5, 205, 215), 34, fill=(15, 23, 42), outline=(255, 210, 31), width=6); d.line((8, 110, 202, 110), fill=(51, 65, 85), width=4); d.text((105, 106), s, font=D.F(9, 130), fill=(255, 255, 255), anchor='mm'); d.text((105, 252), l, font=D.F(9, 48), fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def sc_offer(c, t, T, o):
    """العرض المحدود: بطاقة السعر، أو العدّاد التنازلي الحقيقي لحد نهاية العرض"""
    x = o['of']; _sunburst(c, t); g = ez(t / .3); c.save(); c.translate(540, 420); c.scale(g + .001, g + .001); c.rotate(.02 * math.sin(t * 7)); put(c, cached('ofh', 1000, 170, lambda k: put(k, surf(_ofhead(x)), 0, 0)), -500, -85); c.restore()
    if not o.get('cd'):
        e = ez((t - .12) / .3); z = e * (1 + .12 * math.sin(min(1, max(0, t - .12) / .5) * math.pi) + .012 * math.sin(t * 6)); c.save(); c.translate(540, 940); c.scale(z + .001, z + .001); put(c, cached('ofc' + x['p'] + x['q'] + str(x.get('sub')), 960, 760, lambda k: put(k, surf(_ofcard(x)), 0, 0)), -480, -380); c.restore()
    else:
        e = ez(t / .3); c.save(); c.translate(540, 720); c.rotate(.16 * math.sin(t * 9) * (1 if t % 1.4 < .8 else .15)); z = e * (1 + .05 * math.sin(t * 6)); c.scale(z + .001, z + .001); put(c, cached('ofg', 330, 330, lambda k: put(k, surf(D.emo('23f3', 330)), 0, 0)), -165, -165); c.restore()
        e = ez((t - .15) / .25); z = e * (1 + .10 * math.sin(min(1, max(0, t - .15) / .4) * math.pi) + .02 * math.sin(t * 7)); c.save(); c.translate(540, 985); c.scale(z + .001, z + .001); tput(c, txt(x['hl'], 116, '#ffffff', 9, '#7f1d1d'), 0, 0); c.restore()
        box(c, 110, 1090, 860, 230, 50, '#ffffff'); tput(c, txt(x['q'] + ' بـ' + x['p'] + ' ريال', 92, '#dc2626'), 540, 1158); tput(c, txt('اتصل واسأل عن العرض', 60, '#0f172a'), 540, 1260)
    dust(c, t, 26, '#ffffff', 7)
def offer_poster(st):
    x = next(s for s in st if s['s'] == 'offer')['of']; sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, 1350); c = cairo.Context(sf); _sunburst(c, .4); put(c, surf(_ofhead(x)), 40, 190); put(c, surf(_ofcard(x).resize((816, 646), Image.LANCZOS)), 132, 375)
    tput(c, txt('الحق قبل ما يخلص العرض', 88, '#ffffff', 8, '#7f1d1d'), 540, 1085); tput(c, txt('اتصل واسأل عن العرض', 62, '#ffd21f', 5, '#7f1d1d'), 540, 1172)
    sf.flush(); im = Image.frombuffer('RGBA', (W, 1350), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGBA'); im.alpha_composite(D.logo_disc(LOGO, 150), (465, 22)); d = ImageDraw.Draw(im); d.rectangle((0, 1232, W, 1350), fill=(249, 115, 22)); im.alpha_composite(D.emo('phone', 64), (508, 1259)); d.text((270, 1289), D.PHONES[0], font=D.F(9, 62), fill=(255, 255, 255), anchor='mm'); d.text((810, 1289), D.PHONES[1], font=D.F(9, 62), fill=(255, 255, 255), anchor='mm')
    b = io.BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=92); return b.getvalue()
def txt(s, z, col, st=0, sc='#060a16', wt=9):
    """كلمة جاهزة كصورة (متخزنة)"""
    def go():
        f = D.F(wt, z); n = D.tw(s, f); im = Image.new('RGBA', (n + 60, int(z * 1.9)), (0, 0, 0, 0)); ImageDraw.Draw(im).text((n / 2 + 30, z * .92), s, font=f, fill=col, anchor='mm', direction='rtl', stroke_width=st, stroke_fill=sc); return surf(im)
    k = 'tx' + repr((s, z, col, st, sc))
    if k not in _C: _C[k] = go()
    return _C[k]
def tput(c, q, x, y, a=1.): put(c, q, x - q.get_width() / 2, y - q.get_height() / 2, a)
def sc_sign(c, t, T, o):
    """علامة رقم كذا: الفني بيشاور على العطل"""
    u_, f, n = o.get('unit', 'split'), o.get('fault', 'drip'), o.get('n', 1); put(c, cached('sg' + str(n), W, H, lambda k: (sky(k, W, (('#1b0b3a', '#43207a', '#7c3aed', '#c4b5fd'), ('#052e2b', '#0f5c55', '#0d9488', '#99f6e4'), ('#3b0a24', '#86164b', '#db2777', '#fbcfe8'))[(n - 1) % 3], 30, n), ground(k, W, 1560, '#142238', '#050b16'), [(k.set_source_rgba(1, 1, 1, .05), k.arc(700, 960, r, 0, P2), k.fill()) for r in (260, 380, 500)])), 0, 0)
    g = ez(t / .45); box(c, 396, 716, 640, 600, 44, '#0b1a30', .55 * g); c.save(); c.translate(716, 0); c.scale(g + .001, 1); c.translate(-716, 0)
    if u_ in ('cool', 'freeze'):
        a = cached('sga' + u_, 520, 520, lambda k: put(k, surf(K.art(u_, 500)), 10, 10)); put(c, a, 456, 850); faults(c, f, 476, 900, t)
    else: unit(c, u_, 476, 830, False, t, '--', f); faults(c, f, 476, 830, t)
    c.restore(); q = 1 + .12 * math.sin(t * 5) * max(0, 1 - t / 1.4); c.save(); c.translate(400, 716); c.scale(q * g + .001, q * g + .001); circ(c, 0, 0, 92, '#ffffff'); circ(c, 0, 0, 80, '#f97316'); tput(c, txt(str(n), 110, '#ffffff'), 0, 4); c.restore()
    tech(c, 220, 1750, 1.45, 1, t, 'ok' if math.sin(t * 1.6) > 0 else 'talk', 0, abs(math.sin(t * 10))); dust(c, t, 28, '#ffffff', 5)
def sc_judge(c, t, T, o):
    """صح ولا غلط"""
    m = o.get('mode', 'q'); cols = {'q': ('#2a1a05', '#7a4a08', '#d97706', '#fde68a'), 'no': ('#2a0710', '#6b0f1c', '#b91c1c', '#fca5a5'), 'yes': ('#03241a', '#065f46', '#059669', '#a7f3d0')}[m]
    put(c, cached('jd' + m, W, H, lambda k: (sky(k, W, cols, 20, 4), ground(k, W, 1560, '#1f2937', '#070c14'))), 0, 0); c.save(); c.translate(540, 960)
    for k in range(12): c.rotate(P2 / 12); poly(c, [(0, 0), (-70, -900), (70, -900)], '#ffffff', .045)
    c.restore(); g = ez(t / .35); q = (1.9 - .9 * g) if m != 'q' else g * (1 + .05 * math.sin(t * 5)); c.save(); c.translate(540, 960); c.rotate((-.1 if m == 'no' else .06) * g + (.08 * math.sin(t * 3) if m == 'q' else 0)); c.scale(q + .001, q + .001); circ(c, 8, 14, 205, '#000000', .3 * g); circ(c, 0, 0, 205, '#ffffff', g); circ(c, 0, 0, 180, {'q': '#f59e0b', 'no': '#dc2626', 'yes': '#16a34a'}[m], g)
    if m == 'q': tput(c, txt('؟', 260, '#ffffff'), 0, 0)
    elif g > .3:
        w = min(1, max(0, (t - .2) / .35))
        if m == 'no': limb(c, [(-80, -80), (-80 + 160 * w, -80 + 160 * w)], 44, '#ffffff'); w > .6 and limb(c, [(80, -80), (-80, 80)], 44, '#ffffff')
        else: limb(c, [(-90, 5), (-25, 72)], 42, '#ffffff'); w > .5 and limb(c, [(-25, 72), (98, -66)], 42, '#ffffff')
    c.restore(); m != 'q' and tput(c, txt('غلط' if m == 'no' else 'صح', 96, '#ffffff', 8), 540, 1235, g); w = o.get('w', 'c'); tk = abs(math.sin(t * 10))
    saudi(c, 235, 1760, 1.35, o.get('hat', 'red'), o.get('vest'), 1, t, 'call' if m == 'q' else 'idle' if m == 'no' else 'happy', tk if w == 'c' else 0); tech(c, 830, 1770, 1.38, -1, t, 'ok' if m == 'yes' else 'talk', 0, tk if w == 't' else 0); dust(c, t, 26, '#ffffff', 5)
def sc_ba(c, t, T, o):
    """قبل وبعد: خط بيتحرك على نفس المكان"""
    kd, u_, f = o.get('kind', 'home'), o.get('unit', 'split'), o.get('fault', 'drip'); X = W * (1.02 - .56 * ez(t / 1.5)) if t < 1.5 else W * (.46 + .2 * math.sin((t - 1.5) * 1.3))
    put(c, cached('hot' + kd, W, H, lambda k: room(k, kd, 0)), 0, 0); unit(c, u_, 300, 690, False, t, '--', f); R = random.Random(2)
    if u_ == 'split': [circ(c, 320 + R.random() * 440, 705 + R.random() * 120, R.uniform(5, 15), '#6b4a2a', .7) for _ in range(50)]
    faults(c, f, 300, 690, t); glow(c, 300, 900, 520, '#ff8a2a', .3); c.save(); c.rectangle(X, 0, W, H); c.clip(); put(c, cached('cold' + kd, W, H, lambda k: room(k, kd, 1)), 0, 0); unit(c, u_, 300, 690, True, t, '20°'); cool_air(c, 300, 850, 480, t, 1); c.restore()
    box(c, X - 6, 0, 12, H, 0, '#ffffff'); circ(c, X, 1180, 46, '#ffffff'); poly(c, [(X - 14, 1158), (X - 32, 1180), (X - 14, 1202)], '#0b63b8'); poly(c, [(X + 14, 1158), (X + 32, 1180), (X + 14, 1202)], '#0b63b8')
    for s_, x, col in (('قبل', X - 170, '#dc2626'), ('بعد', X + 170, '#16a34a')): box(c, x - 110, 1650, 220, 100, 50, col); tput(c, txt(s_, 62, '#ffffff'), x, 1700)
def sc_face(c, t, T, o):
    """المكيف (أو غرفة التبريد) هو اللي بيتكلم"""
    ok = o.get('mode') == 'ok'; u_, kd, f = o.get('unit', 'split'), o.get('kind', 'home'), o.get('fault', 'smell'); put(c, cached(('cold' if ok else 'hot') + kd, W, H, lambda k: room(k, kd, 1 if ok else 0)), 0, 0); glow(c, 540, 1000, 720, '#8fdcff' if ok else '#ff8a2a', .4)
    tk = abs(math.sin(t * 11)); b = math.sin(t * 2.4) * 12; g = ez(t / .45); art = u_ != 'split'; c.save(); c.translate(540, 960 + b); q = (.6 + .4 * g) * (1 + .012 * math.sin(t * 11)); c.scale(q, q); c.rotate(math.sin(t * 1.7) * (.02 if ok else .035))
    if art: a = cached('fa' + u_, 860, 640, lambda k: put(k, surf(K.art(u_, 820)), 20, 20)); put(c, a, -430, -300); ey, my = -110, 70
    else: c.save(); c.scale(1.8, 1.8); split(c, -240, -78, 480, ok, t, '20°' if ok else '--'); c.restore(); ey, my = -40, 66
    R = random.Random(7)
    if not ok and u_ == 'split': [circ(c, R.uniform(-400, 400), R.uniform(-120, 110), R.uniform(6, 18), '#6b4a2a', .6) for _ in range(40)]
    bl = .12 if (t % 2.7) < .12 else 1
    for sd in (-1, 1):
        c.save(); c.translate(sd * 105 - (40 if u_ == 'split' else 0), ey); c.scale(1, bl); circ(c, 0, 0, 58, '#0b1220'); circ(c, 0, 0, 52, '#ffffff'); circ(c, 14 * math.sin(t * 1.3), 8, 25, '#0b1220'); circ(c, 14 * math.sin(t * 1.3) + 8, -2, 8, '#ffffff'); c.restore()
        limb(c, [(sd * 105 - (40 if u_ == 'split' else 0) - 46, ey - 74 - (0 if ok else sd * 14)), (sd * 105 - (40 if u_ == 'split' else 0) + 46, ey - 74 + (0 if ok else sd * 14))], 14, '#0b1220')
    c.save(); c.translate(-40 if u_ == 'split' else 0, my + (0 if u_ != 'split' else 44)); c.scale(1, .3 + .8 * tk)
    if ok: c.new_path(); c.arc(0, -16, 62, .1, math.pi - .1); c.close_path(); c.set_source_rgb(*rgb('#7c1d2b')); c.fill_preserve(); c.set_source_rgb(*rgb('#0b1220')); c.set_line_width(8); c.stroke()
    else: circ(c, 0, 14, 46, '#0b1220'); circ(c, 0, 20, 34, '#7c1d2b')
    c.restore(); c.restore()
    if ok: cool_air(c, 300, 1120, 480, t, 1)
    else:
        faults(c, f if f != 'ice' else 'drip', 300, 960, t)
        for k in range(3): u = (t * .7 + k * .33) % 1; circ(c, 150 + k * 30, 860 + u * 260, 13 * (1 - u * .4), '#8bd3ff', .9 * (1 - u))
    if o.get('w') == 't' or ok: tech(c, 230, 1760, 1.3, 1, t, 'ok', 0, tk if o.get('w') == 't' else 0)
    dust(c, t, 26, '#d8f1ff' if ok else '#ffce8a')
def bub(x, me):
    """فقاعة رسالة: me = الزبون"""
    f = D.F(9, 50); ws = x.split(); L = [[]]
    for w in ws:
        if L[-1] and D.tw(' '.join(L[-1] + [w]), f) > 600: L.append([])
        L[-1].append(w)
    L = [' '.join(q) for q in L]; w = max(D.tw(q, f) for q in L) + 80; h = 46 + 74 * len(L) + 30; im = Image.new('RGBA', (w + 20, h + 10), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((8, 6, w + 8, h), 34, fill=(255, 255, 255, 255) if me else (11, 99, 184, 255)); col = (15, 30, 52) if me else (255, 255, 255)
    for i, q in enumerate(L): d.text((w - 32, 56 + i * 74), q, font=f, fill=col, anchor='rm', direction='rtl')
    return surf(im)
def sc_chat(c, t, T, o):
    """محادثة مكتوبة: الرسايل بتنزل واحدة واحدة"""
    put(c, cached('chbg', W, H, lambda k: (sky(k, W, ('#04142e', '#0a3a63', '#0f6a8c', '#5cc6dd'), 50, 9), city(k, W, 1920, '#05203c', 5, 160, 420, .3))), 0, 0); glow(c, 540, 1150, 760, '#6fd3ff', .22)
    def ph(k):
        box(k, 90, 330, 900, 1440, 70, '#0b1220'); box(k, 114, 354, 852, 1392, 52, '#e6eef5'); box(k, 114, 354, 852, 170, 52, '#0b63b8'); box(k, 114, 450, 852, 80, 0, '#0b63b8'); lg(k, 880, 442, 104); tput(k, txt('أكسجين للصيانة', 50, '#ffffff'), 610, 420); tput(k, txt('متصل الآن', 34, '#bbf7d0'), 720, 484)
        box(k, 140, 1640, 800, 80, 40, '#ffffff'); circ(k, 186, 1680, 30, '#f97316'); tput(k, txt('اكتب رسالتك..', 34, '#94a3b8'), 760, 1680)
    put(c, cached('chph', W, H, ph), 0, 0); L = list(o.get('log', [])) + [[o['w'], o['ar']]]; it = [(w, x, cached('bb' + w + x, 760, 420, lambda k, w=w, x=x: put(k, bub(x, w == 'c'), 0, 0)), bub_h(x)) for w, x in L]; y = 1430; g = ez(t / .3); c.save(); c.rectangle(114, 540, 852, 1080); c.clip()
    for i, (w, x, sf_, (bw, bh)) in enumerate(it[::-1]):
        y -= (bh + 26) * (g if i == 0 else 1); a = g if i == 0 else 1.; X = 946 - bw if w == 'c' else 134; c.save(); c.translate(X + bw / 2, y + bh / 2); q = .8 + .2 * a; c.scale(q, q); put(c, sf_, -bw / 2, -bh / 2, a); c.restore()
        if y < 420: break
    c.restore(); sd = o['w'] == 'c'
    (saudi(c, 940, 1900, 1.05, o.get('hat', 'red'), o.get('vest'), -1, t, 'phone', abs(math.sin(t * 10))) if sd else tech(c, 160, 1900, 1.1, 1, t, 'phone', 0, abs(math.sin(t * 10)))); dust(c, t, 22, '#ffffff', 5)
def bub_h(x):
    k = 'bh' + x
    if k not in _C: q = bub(x, True); _C[k] = (q.get_width(), q.get_height())
    return _C[k]
def sc_spot(c, t, T, o):
    """رسالة موجهة: الشخصية تحت الكشاف وتحتها لافتة المهنة/العمر"""
    q = o.get('pal', 0) % 5; cols = [('#0b1030', '#1e2a6b', '#3b4fc4', '#a5b4fc'), ('#04241f', '#0b4f45', '#0f9b83', '#a7f3d0'), ('#2a0f05', '#6b2a0b', '#d9651b', '#fed7aa'), ('#1d0a2e', '#4a1a70', '#8b3fd1', '#e9d5ff'), ('#05202e', '#0a4a66', '#0e86b8', '#bae6fd')][q]
    put(c, cached('sp' + str(q), W, H, lambda k: (sky(k, W, cols, 40, q + 3), ground(k, W, 1600, '#111c33', '#05080f'))), 0, 0); c.save(); c.translate(540, 1050)
    for i in range(14): c.rotate(P2 / 14); poly(c, [(0, 0), (-50, -1100), (50, -1100)], '#ffffff', .03 + .012 * math.sin(t * 2 + i))
    c.restore(); g = ez(t / .5); sw = 60 * math.sin(t * .9)
    for sd in (-1, 1):
        c.save(); c.set_operator(cairo.OPERATOR_ADD); L = cairo.LinearGradient(0, 520, 0, 1700); L.add_color_stop_rgba(0, 1, 1, .9, .30); L.add_color_stop_rgba(1, 1, 1, .9, .03); c.move_to(540 + sd * 420, 480); c.line_to(540 - sd * 60 + sw - 250, 1700); c.line_to(540 - sd * 60 + sw + 250, 1700); c.close_path(); c.set_source(L); c.fill(); c.restore()
    c.save(); c.translate(540, 1560); c.scale(1, .2); circ(c, 0, 0, 330, '#ffffff', .9); circ(c, 0, 0, 300, cols[2]); c.restore()
    saudi(c, 540, 1560 + 60 * (1 - g), 1.95, o.get('hat', 'red'), o.get('vest'), 1, t, 'happy' if o.get('w') == 't' else 'idle' if math.sin(t * 1.5) > 0 else 'point', abs(math.sin(t * 10)) if o.get('w') == 'c' else 0)
    if o.get('w') == 't': tech(c, 180, 1740, 1.05, 1, t, 'talk', 0, abs(math.sin(t * 10)))
    if o.get('who'): lb = cached('spl' + o['who'], 900, 170, lambda k: put(k, surf(_who(o['who'])), 0, 0)); u = ez((t - .2) / .4); c.save(); c.translate(540, 1690); c.scale(u + .001, u + .001); put(c, lb, -450, -85); c.restore()
    R = random.Random(4)
    for k in range(22): u = (t * .35 + R.random()) % 1; c.save(); c.translate(R.random() * W, 600 + u * 1200); c.rotate(t * 2 + k); box(c, -8, -4, 16, 8, 2, ['#facc15', '#f97316', '#38bdf8', '#ffffff'][k % 4], .75 * (1 - u)); c.restore()
def _who(x):
    im = Image.new('RGBA', (900, 170), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 74
    while D.tw(x, D.F(9, z)) > 780: z -= 2
    n = D.tw(x, D.F(9, z)) + 110; a = (900 - n) // 2; d.rounded_rectangle((a, 14, a + n, 150), 66, fill=(249, 115, 22, 255), outline=(255, 255, 255, 255), width=7); d.text((450, 80), x, font=D.F(9, z), fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def sc_wise(c, t, T, o):
    """حكمة: شايب في حوش بالليل وفانوس ودلة"""
    def bg(k):
        sky(k, W, ('#050817', '#10183f', '#3a2a6b', '#b8683f'), 160, 21, 1500); circ(k, 200, 760, 74, '#fff6d8'); circ(k, 230, 742, 66, '#141b45'); city(k, W, 1420, '#0b0d26', 17, 60, 230, .28); box(k, 0, 1400, W, 170, 0, '#3b2416'); [box(k, i * 108 + (r % 2) * 54 - 54, 1404 + r * 42, 100, 36, 4, '#57351f') for r in range(4) for i in range(12)]; ground(k, W, 1560, '#2a1a12', '#0c0705')
        c_ = k; box(c_, 60, 1640, 960, 130, 30, '#7f1d2d'); [box(c_, 80 + i * 118, 1652, 100, 24, 10, '#f1d08a', .8) for i in range(8)]; box(c_, 700, 1500, 250, 150, 34, '#9f2436'); [poly(c_, [(760 + d_, 1530), (785 + d_, 1575), (760 + d_, 1620), (735 + d_, 1575)], '#f1d08a') for d_ in (0, 66, 130)]
        poly(c_, [(180, 1660), (290, 1660), (262, 1560), (278, 1500), (192, 1500), (208, 1560)], '#d9a441'); poly(c_, [(192, 1500), (278, 1500), (235, 1440)], '#b9822b'); limb(c_, [(200, 1580), (150, 1550), (132, 1512)], 14, '#d9a441'); [box(c_, x_, 1630, 40, 34, 10, '#ffffff') for x_ in (330, 390)]
    put(c, cached('wise', W, H, bg), 0, 0); sw = .1 * math.sin(t * 1.6); c.save(); c.translate(330, 640); c.rotate(sw); limb(c, [(0, -200), (0, 0)], 6, '#8a6a2a'); poly(c, [(-60, 40), (60, 40), (34, 0), (-34, 0)], '#c9973a'); box(c, -52, 40, 104, 150, 14, '#ffcf5c', .92); [box(c, x_, 40, 8, 150, 2, '#8a5f1f') for x_ in (-52, -4, 44)]; poly(c, [(-60, 190), (60, 190), (30, 226), (-30, 226)], '#c9973a'); c.restore(); glow(c, 330 - sw * 130, 760, 620 + 26 * math.sin(t * 7), '#ffb84d', .55)
    saudi(c, 700, 1680, 1.45, o.get('hat', 'old'), None, -1, t, 'point' if math.sin(t * 1.2) > 0 else 'idle', abs(math.sin(t * 8)) if o.get('w') == 'c' else 0)
    lb = cached('wlb' + o.get('lab', ''), 520, 150, lambda k: tput(k, txt(o.get('lab', 'حكمة اليوم'), 66, '#ffd166', 5), 260, 75)); put(c, lb, 30, 1010, ez(t / .5)); dust(c, t, 40, '#ffe2a0', 6)
# ---------- كوميديا مجسّمة 3D (قوالب مرندرة جاهزة في dz/clips، بنركّب عليها الكلام والصوت) ----------
CLIPS = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'clips'); CLIP_URL = 'https://raw.githubusercontent.com/alizizo888-code/alizeidan123/wa-status-dist/dz/clips/'; CN = 48
def clip_file(n):
    f = os.path.join(CLIPS, n + '.mp4')
    if not os.path.exists(f):
        import urllib.request; os.makedirs(CLIPS, exist_ok=True); b = urllib.request.urlopen(CLIP_URL + n + '.mp4', timeout=90).read(); open(f + '.part', 'wb').write(b); os.rename(f + '.part', f)
    return f
class Clip:
    """قارئ فريمات بالترتيب (من غير ما يشيل الفيديو كله في الذاكرة)"""
    cur = None
    def __init__(s, n): s.n = n; s.i = -1; s.sf = s.pv = None; s.p = subprocess.Popen(['ffmpeg', '-nostdin', '-loglevel', 'error', '-i', clip_file(n), '-vf', f'scale={W}:{H}:flags=bicubic', '-f', 'rawvideo', '-pix_fmt', 'bgra', '-'], stdout=subprocess.PIPE, stderr=subprocess.DEVNULL)
    def close(s): s.p.stdout.close(); s.p.kill(); s.p.wait()
    @classmethod
    def at(k, n, i):
        c = k.cur
        if not c or c.n != n or i < c.i:
            if c: c.close()
            c = k.cur = k(n)
        while c.i < i:
            b = c.p.stdout.read(W * H * 4)
            if len(b) < W * H * 4: break
            c.i += 1; c.pv = c.sf; c.sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H, bytearray(b), W * 4)
        return c.sf
def sc_clip(c, t, T, o):
    sf = Clip.at(f"{o['tpl']}-{o['i']}", min(CN - 1, max(0, int(t / T * CN)))); put(c, sf, 0, 0)
    if o.get('chip'):
        g = ez(t / .3); q = g * (1 + .10 * math.sin(min(1, t / .5) * math.pi)); lb = cached('chip' + o['chip'], 800, 150, lambda k: put(k, surf(_chip(o['chip'])), 0, 0)); c.save(); c.translate(540, 390); c.rotate(-.03 + .02 * math.sin(t * 5)); c.scale(q + .001, q + .001); put(c, lb, -400, -75); c.restore()
# ---------- «نصايح غبية»: لقطات سريعة بعيون وشخصيات، ملصقات، أبيض وأسود على «غلط» ----------
SKC = {'1': '#f97316', '2': '#7c3aed', '3': '#0891b2', 'x': '#dc2626', 'n': '#dc2626', 'w': '#f59e0b', 'z': '#16a34a', 'ok': '#16a34a', 'a': '#b91c1c', 'q': '#2563eb', 'v': '#7c3aed', 'h': '#92400e', 'r1': '#1d4ed8', 'r2': '#c2410c', 'r3': '#15803d'}
def _stk(x, k):
    im = Image.new('RGBA', (900, 210), (0, 0, 0, 0)); d = ImageDraw.Draw(im); f = D.F(9, 84); tw_ = D.tw(x, f); n = tw_ + 200; a = (900 - n) // 2; col = tuple(int(v * 255) for v in rgb(SKC[k])); d.rounded_rectangle((a, 20, a + n, 190), 46, fill=(255, 255, 255, 255)); d.rounded_rectangle((a + 11, 31, a + n - 11, 179), 38, fill=col + (255,)); cx = a + n - 82; cy = 105; d.ellipse((cx - 44, cy - 44, cx + 44, cy + 44), fill=(255, 255, 255)); L = dict(fill=col, width=14)
    if k in ('x', 'n'): d.line((cx - 20, cy - 20, cx + 20, cy + 20), **L); d.line((cx - 20, cy + 20, cx + 20, cy - 20), **L)
    elif k in ('ok', 'z'): d.line((cx - 24, cy + 2, cx - 6, cy + 20), **L); d.line((cx - 8, cy + 20, cx + 24, cy - 18), **L)
    elif k == 'q': d.text((cx, cy - 4), '؟', font=D.F(9, 74), fill=col, anchor='mm')
    elif k == 'v': [d.line((cx - 22, cy - 16 + j * 16, cx + (22 if j < 2 else 6), cy - 16 + j * 16), fill=col, width=9) for j in range(3)]
    elif k == 'a': [d.ellipse((cx - q_, cy - q_, cx + q_, cy + q_), **({'fill': col} if q_ == 13 else {'outline': col, 'width': 7})) for q_ in (13, 28)]
    elif k[0] == 'r': d.polygon([(cx - 14, cy - 24), (cx + 26, cy), (cx - 14, cy + 24)], fill=col)
    elif k in ('w', 'h'): d.line((cx, cy - 28, cx, cy + 8), **L); d.ellipse((cx - 8, cy + 17, cx + 8, cy + 33), fill=col)
    else: d.ellipse((cx - 17, cy - 28, cx + 17, cy + 8), fill=col); d.rectangle((cx - 9, cy + 6, cx + 9, cy + 16), fill=col); d.line((cx - 9, cy + 25, cx + 9, cy + 25), fill=col, width=7)
    d.text((a + 40 + tw_ / 2, 103), x, font=f, fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def _opt(x, n, st_):
    """اختيار في المسابقة. st_: 0 عادي، 1 صح"""
    im = Image.new('RGBA', (960, 150), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 70
    while D.tw(x, D.F(9, z)) > 700: z -= 2
    d.rounded_rectangle((10, 8, 950, 142), 48, fill=(22, 163, 74, 255) if st_ else (15, 30, 74, 240), outline=(255, 255, 255, 255), width=7); d.ellipse((820, 22, 926, 128), fill=(255, 255, 255) if st_ else (250, 204, 21))
    if st_: d.line((846, 76, 866, 98), fill=(22, 163, 74), width=15); d.line((864, 98, 902, 54), fill=(22, 163, 74), width=15)
    else: d.text((873, 72), '١٢٣'[n], font=D.F(9, 72), fill=(15, 30, 74), anchor='mm')
    d.text((420, 73), x, font=D.F(9, z), fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def _card(d_):
    """بطاقة تعريف الشخصية: الاسم وثلاث صفات"""
    im = Image.new('RGBA', (980, 190), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 116
    while D.tw(d_['n'], D.F(9, z)) > 820: z -= 4
    d.rounded_rectangle((10, 12, 970, 176), 60, fill=(255, 255, 255), outline=(249, 115, 22), width=12); d.text((490, 92), d_['n'], font=D.F(9, z), fill=(15, 30, 52), anchor='mm', direction='rtl'); return im
def _bar(l):
    im = Image.new('RGBA', (980, 92), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((20, 6, 960, 86), 40, fill=(8, 18, 42, 215)); d.text((930, 45), l, font=D.F(9, 50), fill=(255, 255, 255), anchor='rm', direction='rtl'); d.rounded_rectangle((50, 26, 610, 66), 20, fill=(51, 65, 85)); return im
def card(c, t, o):
    q = o['card']; g = ez(t / .25); z = g * (1 + .14 * math.sin(min(1, t / .5) * math.pi)); lb = cached('cd' + q['n'], 980, 190, lambda k: put(k, surf(_card(q)), 0, 0)); c.save(); c.translate(540, 335); c.scale(z + .001, z + .001); put(c, lb, -490, -95); c.restore()
    for i, (l, v) in enumerate(q['s']):
        a = ez((t - .35 - i * .22) / .25)
        if a <= 0: continue
        y = 442 + i * 98; lb = cached('br' + l, 980, 92, lambda k, l=l: put(k, surf(_bar(l)), 0, 0)); x = 50 + (1 - a) * 900 * (1 if i % 2 else -1); put(c, lb, x, y, a); w = 560 * v / 10 * ez((t - .5 - i * .22) / .7); w > 24 and box(c, x + 610 - w, y + 26, w, 40, 20, '#ef4444' if v < 4 else '#22c55e' if v > 7 else '#facc15')
def _num(v, l):
    im = Image.new('RGBA', (900, 330), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 62
    while D.tw(l, D.F(9, z)) > 780: z -= 2
    d.rounded_rectangle((20, 10, 880, 320), 70, fill=(255, 255, 255), outline=(37, 99, 235), width=12); [d.polygon([(450 + (j - 2) * 140 + (60 if q % 2 == 0 else 25) * math.sin(q * math.pi / 5), 122 - (60 if q % 2 == 0 else 25) * math.cos(q * math.pi / 5)) for q in range(10)], fill=(249, 115, 22)) for j in range(5)] if v == '★' else d.text((450, 118), v[:-1] if v.endswith('-') else v, font=D.F(9, 190), fill=(249, 115, 22), anchor='mm')
    if v.endswith('-'): d.rounded_rectangle((250, 108, 320, 128), 8, fill=(249, 115, 22))
    d.text((450, 262), l, font=D.F(9, z), fill=(15, 30, 52), anchor='mm', direction='rtl'); return im
def number(c, t, o):
    v, l = o['num']; g = ez(t / .22); z = g * (1 + .16 * math.sin(min(1, t / .45) * math.pi)); lb = cached('nm' + v + l, 900, 330, lambda k: put(k, surf(_num(v, l)), 0, 0)); c.save(); c.translate(540, 440); c.scale(z + .001, z + .001); put(c, lb, -450, -165); c.restore()
def options(c, t, T, o):
    if 'ans' in o:
        x = o['opt'][o['ans']]; g = ez(t / .18); q = g * (1 + .16 * math.sin(min(1, t / .4) * math.pi)); lb = cached('op1' + x, 960, 150, lambda k: put(k, surf(_opt(x, o['ans'], 1)), 0, 0)); c.save(); c.translate(540, 410); c.scale(q + .001, q + .001); put(c, lb, -480, -75); c.restore(); return
    for i, x in enumerate(o['opt']): g = ez((t - .25 - i * .28) / .22); lb = cached('op0' + str(i) + x, 960, 150, lambda k, x=x, i=i: put(k, surf(_opt(x, i, 0)), 0, 0)); g > 0 and put(c, lb, 60 + (1 - g) * 1000 * (1 if i % 2 else -1), 300 + i * 158, g)
    lf = T - t; n = 3.
    if lf < n:   # العداد
        c.save(); circ(c, 540, 1620, 118, '#0f1e4a', .92); c.set_line_width(20); c.set_source_rgba(*rgb('#facc15'), 1); c.arc(540, 1620, 108, -math.pi / 2, -math.pi / 2 + P2 * lf / n); c.stroke(); k = '١٢٣'[min(2, int(lf / n * 3))]; z = 1 + .3 * (lf / n * 3 % 1); c.translate(540, 1620); c.scale(z, z); tput(c, txt(k, 130, '#ffffff'), 0, 0); c.restore()
def sc_skit(c, t, T, o):
    k = o.get('k'); z = 1 + (0 if o['n'].split('_')[0] in ('anchor', 'judge', 'witness', 'host', 'players', 'lineup', 'teacher', 'signal') else .10) * o.get('z', 0) + (.05 * math.exp(-7 * t) * math.sin(t * 60) if k in ('x', 'n', 'w') else 0)
    c.save(); c.translate(540, 960); c.scale(-z if o.get('z', 0) % 2 and 'fatura' not in o['n'] and o['n'].split('_')[0] not in ('card', 'duoa', 'duob', 'gang', 'van', 'phonecall', 'crowd', 'rocket', 'snowman', 'host', 'players', 'xray', 'lineup', 'teacher', 'signal', 'portal', 'beam', 'fly', 'cop', 'anchor', 'judge', 'witness', 'show', 'reporter', 'champ', 'tech', 'tech-ac', 'cold-ok', 'money', 'push', 'fridges', 'cold-door', 'cold-fan', 'cold-ice') else z, z); c.translate(-540, -960); put(c, Clip.at(f"sk-{o['n']}", min(CN - 1, max(0, int(t / max(T, 2.2) * CN)))), 0, 0); c.restore()
    if k in ('x', 'n') and t < .75:   # أبيض وأسود لحظة «غلط»
        c.save(); c.set_operator(cairo.OPERATOR_HSL_SATURATION); c.set_source_rgba(.5, .5, .5, 1 if t < .55 else (.75 - t) / .2); c.paint(); c.restore()
    if o.get('card'): card(c, t, o)
    elif o.get('num'): number(c, t, o)
    elif o.get('opt'): options(c, t, T, o)
    elif k:
        g = ez(t / .16); q = g * (1 + .22 * math.sin(min(1, t / .32) * math.pi)); lb = cached('stk' + k + o['stk'], 900, 210, lambda key: put(key, surf(_stk(o['stk'], k)), 0, 0)); c.save(); c.translate(540, 420); c.rotate((-.07 if k in ('1', 'x', 'w') else .05) + .02 * math.sin(t * 6)); c.scale(q + .001, q + .001); put(c, lb, -450, -105); c.restore()
def _chip(x):
    im = Image.new('RGBA', (800, 150), (0, 0, 0, 0)); d = ImageDraw.Draw(im); f = D.F(9, 70); n = D.tw(x, f) + 190; a = (800 - n) // 2; d.rounded_rectangle((a, 10, a + n, 136), 40, fill=(255, 255, 255, 255), outline=(249, 115, 22, 255), width=8); cx = a + n - 72; d.ellipse((cx - 38, 35, cx + 38, 111), fill=(249, 115, 22, 255)); d.line((cx, 73, cx, 48), fill=(255, 255, 255), width=8); d.line((cx, 73, cx + 18, 84), fill=(255, 255, 255), width=8); d.text((a + (n - 120) / 2 + 6, 70), x, font=f, fill=(15, 30, 52), anchor='mm', direction='rtl'); return im
def pop(c, s, t):
    """كلمة كلمة في نص الشاشة التحتاني (كل كلمة مع صوتها)"""
    ws = s['ar'].split(); C = s['_c']; n = len(ws)
    for i in range(n):
        if C.t[i] <= t < (C.t[i + 1] if i < n - 1 else 99):
            w = ws[i]; big = '!' in w; q = txt(w, 150 if len(w) < 9 else 118, '#ffd21f' if big else '#ffffff', 14); u = (t - C.t[i]) / .14; z = .72 + .28 * ez(u) + .14 * math.sin(min(1, max(0, u)) * math.pi); c.save(); c.translate(540, 1390); c.rotate(-.04 if i % 2 else .03); c.scale(z, z); tput(c, q, 0, 0); c.restore(); break
def popline(c, s, t):
    """جملة قصيرة والكلمة المنطوقة منوّرة على توقيت الصوت"""
    ws = s['ar'].split(); C = s['_c'].t; n = len(ws)
    if 'gr' not in s:
        G = [[]]
        for i, w in enumerate(ws):
            if G[-1] and (len(G[-1]) >= 4 or D.tw(' '.join(ws[j] for j in G[-1] + [i]), D.F(9, 100)) > 880 or ws[i - 1][-1] in '.؟!'): G.append([])
            G[-1].append(i)
        s['gr'] = G
    k = max([i for i in range(n) if C[i] <= t] or [-1])
    if k < 0: return
    g = next(q for q in s['gr'] if k in q); sp = 40; W_ = [D.tw(ws[i].rstrip('.'), D.F(9, 100)) for i in g]; tot = sum(W_) + sp * (len(g) - 1); x = 540 + tot / 2; e = ez((t - C[g[0]]) / .16); y = 1400 + 26 * (1 - e)
    for i, w in zip(g, W_):
        on = i == k; q = txt(ws[i].rstrip('.'), 100, '#ffd21f' if on else '#ffffff', 13); z = 1 + (.13 * math.sin(min(1, max(0, (t - C[i]) / .2)) * math.pi) + .04 if on else 0); c.save(); c.translate(x - w / 2, y); c.scale(z, z); tput(c, q, 0, 0, e * (1 if i <= k else .55)); c.restore(); x -= w + sp
# ---------- برا الصندوق: «مكيفك يتصل» و«قروب المكيفات» و«أوقف الشاشة» (علي 2026-12-26) ----------
EYE = {'split': (500, 748, 1.0, 175), 'drip-split': (505, 770, 1.0, 180), 'cool-split': (500, 772, 1.0, 180), 'window': (520, 800, 1.05, 190), 'cassette': (550, 790, .95, 200), 'cond': (470, 905, 1.35, 260), 'package': (480, 960, 1.15, 230), 'cold': (520, 850, 1.5, 300), 'freezer': (420, 850, 1.5, 300), 'resto': (550, 800, 1.2, 330), 'fridge': (540, 820, 1.2, 320), 'display': (548, 850, 1.2, 300)}
def _face3(c, x, y, z, t, talk, ex, gap=180):
    """عيون وبق كرتوني فوق المجسم. ex: h مبسوط، w زعلان، a معصب"""
    bl = .1 if (t % 2.9) < .12 else 1; lk = 13 * math.sin(t * 1.4); c.save(); c.translate(x, y + 5 * math.sin(t * 2.3)); c.scale(z, z); c.rotate((.05 if ex == 'a' else .025) * math.sin(t * (9 if ex == 'a' else 2)))
    for sd in (-1, 1):
        c.save(); c.translate(sd * 88, -30); c.scale(1, bl); circ(c, 0, 0, 66, '#0b1220'); circ(c, 0, 0, 58, '#ffffff'); circ(c, lk, 9, 30, '#0b1220'); circ(c, lk + 10, -3, 10, '#ffffff'); circ(c, lk - 8, 19, 5, '#ffffff', .8); c.restore()
        a, b = (-104, -80) if ex == 'a' else (-86, -112) if ex == 'w' else (-104, -104); limb(c, [(sd * 142, a if ex != 'a' else -122), (sd * 40, b if ex != 'a' else -84)] if ex != 'h' else [(sd * 136, -104), (sd * 88, -122), (sd * 40, -104)], 17, '#0b1220')
    c.translate(0, 84); k = .22 + .95 * talk; c.save(); c.scale(1, k)
    if ex == 'h': c.new_path(); c.arc(0, -26, 74, .05, math.pi - .05); c.close_path(); c.set_source_rgb(*rgb('#7c1d2b')); c.fill_preserve(); c.set_source_rgb(*rgb('#0b1220')); c.set_line_width(10); c.stroke(); circ(c, 0, 26, 24, '#f87171')
    else: circ(c, 0, 8, 58, '#0b1220'); circ(c, 0, 10, 46, '#7c1d2b'); circ(c, 0, 30, 22, '#f87171')
    c.restore()
    if ex == 'w': u = (t * .8) % 1; circ(c, 150, -80 + 190 * u, 17 * (1 - .4 * u), '#8bd3ff', 1 - u); poly(c, [(150 - 9, -86 + 190 * u), (150 + 9, -86 + 190 * u), (150, -112 + 190 * u)], '#8bd3ff', 1 - u)
    c.restore()
def _tk(o, t):
    v = o.get('env')
    if not v: return abs(math.sin(t * 11)) * (.55 + .45 * math.sin(t * 3.1) ** 2)
    return _mouth(o, t)[1]
def _unitshot(c, o, t, talk):
    n = o['n']; _hq(c, n, .40 + .05 * t / max(1, o['T'])); e = EYE.get(n) or EYE[n.split('-')[-1]]; _face3(c, e[0], e[1], e[2], t, talk, o.get('ex', 'w'))
def _cbtn(k, x, y, r, col, kind):
    circ(k, x, y, r, col); w = '#ffffff'
    if kind == 'end': k.save(); k.translate(x, y); k.rotate(2.36); put(k, cached('hsw', 100, 100, lambda q: _hs(q, w)), -50, -50); k.restore()
    elif kind == 'ans': put(k, cached('hsw', 100, 100, lambda q: _hs(q, w)), x - 50, y - 50)
    elif kind == 'mic': box(k, x - 13, y - 34, 26, 44, 13, w); k.set_source_rgb(1, 1, 1); k.set_line_width(6); k.arc(x, y - 6, 26, 0, math.pi); k.stroke(); box(k, x - 3, y + 20, 6, 16, 2, w)
    else: box(k, x - 34, y - 22, 46, 44, 10, w); poly(k, [(x + 16, y), (x + 36, y - 18), (x + 36, y + 18)], w)
def _hs(q, w):
    q.set_source_rgb(*rgb(w)); q.set_line_cap(cairo.LINE_CAP_ROUND); q.set_line_width(20); q.arc(74, 26, 52, math.pi * .56, math.pi * .94); q.stroke(); q.translate(50, 50); q.rotate(math.pi / 4)
    for sd in (-1, 1): box(q, sd * 36 - 13, -2, 26, 26, 8, w)
def sc_ring(c, t, T, o):
    """مكالمة فيديو واردة من المكيف"""
    q = cached('rgbg', 135, 240, lambda k: None); g = cairo.Context(q); g.save(); g.scale(.125, .125); _hq(g, o['n'], .40 + .05 * t / max(1, o['T'])); g.restore(); q.flush(); c.save(); c.scale(8, 8); c.set_source_surface(q, 0, 0); c.paint(); c.restore(); c.set_source_rgba(.01, .04, .11, .72); c.paint()
    bz = 1 if (t % 1.5) < .85 else 0; c.save(); c.translate(bz * 7 * math.sin(t * 75), bz * 4 * math.cos(t * 63))
    for k in range(3): u = (t * .75 + k / 3) % 1; c.arc(540, 890, 300 + 210 * u, 0, P2); c.set_source_rgba(.45, .85, 1, .5 * (1 - u)); c.set_line_width(10); c.stroke()
    e = EYE.get(o['n']) or EYE[o['n'].split('-')[-1]]; z = 300 / (e[2] * 215); c.save(); c.arc(540, 890, 300, 0, P2); c.clip(); c.translate(540, 890); c.scale(z, z); c.translate(-e[0], -e[1] - 15); _unitshot(c, o, t, _tk(o, t)); c.restore(); c.arc(540, 890, 300, 0, P2); c.set_source_rgb(1, 1, 1); c.set_line_width(14); c.stroke()
    tput(c, txt('مكالمة فيديو واردة', 60, '#bae6fd'), 540, 350); tput(c, txt(o['nm'], 124, '#ffffff', 6), 540, 480)
    if o.get('mis'): m = cached('mis' + o['mis'], 700, 110, lambda k: (box(k, 6, 6, 688, 98, 49, '#dc2626'), tput(k, txt(o['mis'], 52, '#ffffff'), 350, 52))); h = ez((t - .3) / .25); c.save(); c.translate(540, 1255); c.scale(h + .001, h + .001); put(c, m, -350, -55); c.restore()
    c.restore(); y = 1660
    for x, col, kd, tx in ((270, '#dc2626', 'end', 'بعدين'), (810, '#16a34a', 'ans', 'رد')): b = 1 + (.09 * abs(math.sin(t * 6)) if kd == 'ans' else 0); c.save(); c.translate(x, y); c.rotate(.18 * math.sin(t * 28) * bz if kd == 'ans' else 0); c.scale(b, b); _cbtn(c, 0, 0, 98, col, kd); c.restore(); tput(c, txt(tx, 50, '#ffffff'), x, y + 142)
def sc_vcall(c, t, T, o):
    """جوه المكالمة: المكيف بيتكلم ملء الشاشة، والفني في الشاشة الصغيرة لما يدخل"""
    te = o['w'] == 't'; _unitshot(c, o, t, 0 if te else _tk(o, t)); g = cairo.LinearGradient(0, 0, 0, 480); g.add_color_stop_rgba(0, 0, .02, .07, .88); g.add_color_stop_rgba(1, 0, .02, .07, 0); c.set_source(g); c.rectangle(0, 0, W, 480); c.fill()
    s_ = int(o.get('t0', 0) + t); tput(c, txt(o['nm'], 72, '#ffffff', 4), 540, 312); q = f'{s_ // 60:02d}:{s_ % 60:02d}'; circ(c, 452, 394, 12, '#ef4444', .4 + .6 * (t % 1 < .5)); tput(c, txt(q, 48, '#bae6fd'), 545, 392)
    if o.get('pip'):
        h = ez(t / .3) if o.get('nwp') else 1; X, Y, w_, h_ = 690, 940, 340, 380; c.save(); c.translate(X + w_ / 2, Y + h_ / 2); c.scale(h + .001, h + .001); c.translate(-X - w_ / 2, -Y - h_ / 2); rr(c, X, Y, w_, h_, 40); c.save(); c.clip(); lin(c, X, Y, X, Y + h_, [(0, rgb('#0ea5e9')), (1, rgb('#0b3b66'))]); c.rectangle(X, Y, w_, h_); c.fill(); tech(c, X + w_ / 2, Y + 60 + 672, 1.6, 1, t, 'talk' if te else 'ok', 0, _tk(o, t) if te else 0); c.restore()
        rr(c, X, Y, w_, h_, 40); c.set_source_rgb(*rgb('#22c55e' if te else '#ffffff')); c.set_line_width(9 if te else 6); c.stroke(); l = cached('ppl', 330, 70, lambda k: (box(k, 0, 0, 330, 70, 35, '#16a34a'), tput(k, txt('فني أكسجين', 42, '#ffffff'), 165, 33))); put(c, l, X + 5, Y - 40); c.restore()
    for x, col, kd in ((330, '#334155', 'mic'), (540, '#dc2626', 'end'), (750, '#334155', 'vid')): _cbtn(c, x, 1762, 66, col, kd)
GC = {'الصالة': '#f97316', 'المجلس': '#8b5cf6', 'غرفة النوم': '#0ea5e9', 'المطبخ': '#e11d48', 'الملحق': '#0d9488', 'فني أكسجين': '#16a34a', 'المدير': '#7c3aed', 'الاستقبال': '#0ea5e9', 'غرفة السيرفر': '#dc2626', 'الثلاجة': '#0284c7', 'الفريزر': '#4f46e5', 'غرفة التبريد': '#0891b2', 'الكاشير': '#d97706', 'صاحب البيت': '#475569', 'صاحب المحل': '#475569', 'الشباك العجوز': '#a16207'}
def _fz(x, z, w):
    while D.tw(x, D.F(9, z)) > w: z -= 1
    return z
def _gc(nm): return GC.get(nm) or ('#475569' if nm.startswith('صاحب') else ('#f97316', '#8b5cf6', '#0ea5e9', '#e11d48', '#0d9488', '#4f46e5', '#d97706', '#0891b2')[sum(map(ord, nm)) % 8])
def _gb(nm, x):
    k = 'gb' + nm + x
    if k in _C: return _C[k]
    f = D.F(9, 54); ws = x.split(); L = [[]]
    for w in ws:
        if L[-1] and D.tw(' '.join(L[-1] + [w]), f) > 620: L.append([])
        L[-1].append(w)
    L = [' '.join(q) for q in L]; fn = D.F(9, 40); w = max([D.tw(q, f) for q in L] + [D.tw(nm, fn)]) + 80; h = 92 + 78 * len(L) + 24; me = nm == 'فني أكسجين'; own = nm.startswith('صاحب') or nm == 'المدير'
    im = Image.new('RGBA', (w + 20, h + 12), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((8, 10, w + 8, h + 8), 38, fill=(0, 20, 40, 60)); d.rounded_rectangle((8, 4, w + 8, h), 38, fill=(220, 252, 231) if me else (254, 243, 199) if own else (255, 255, 255)); q = tuple(int(v * 255) for v in rgb(_gc(nm))); d.text((w - 30, 44), nm, font=fn, fill=q, anchor='rm', direction='rtl')
    for i, z in enumerate(L): d.text((w - 30, 108 + i * 78), z, font=f, fill=(15, 30, 52), anchor='rm', direction='rtl')
    _C[k] = (surf(im), im.width, im.height); return _C[k]
def _av(c, nm, x, y, t, on):
    col = _gc(nm); circ(c, x, y, 58, '#ffffff'); circ(c, x, y, 52, col)
    if nm == 'فني أكسجين': lg(c, x, y, 92); return
    if nm.startswith('صاحب') or nm == 'المدير': circ(c, x, y - 12, 19, '#ffffff'); c.arc(x, y + 40, 32, math.pi, 0); c.set_source_rgb(1, 1, 1); c.fill(); return
    box(c, x - 40, y - 20, 80, 42, 12, '#ffffff')
    for sd in (-1, 1): circ(c, x + sd * 16, y - 4, 9, '#0b1220'); circ(c, x + sd * 16 + 3, y - 7, 3, '#ffffff')
    c.save(); c.translate(x, y + 11); c.scale(1, .35 + (.9 * abs(math.sin(t * 11)) if on else 0)); circ(c, 0, 0, 8, '#7c1d2b'); c.restore()
def sc_grp(c, t, T, o):
    """قروب المكيفات: كل جهاز بيكتب باسمه"""
    put(c, cached('gbg', W, H, lambda k: (lin(k, 0, 0, 0, H, [(0, rgb('#0b3b66')), (1, rgb('#7dd3fc'))]), k.paint(), [snowflake(k, 70 + (i * 211) % 960, 330 + (i * 317) % 1500, 26 + i % 4 * 9, .16, (1, 1, 1)) for i in range(26)])), 0, 0)
    ms = o['msgs']; y = 1560; g = ez(t / .26)
    for i in range(len(ms) - 1, -1, -1):
        nm, x = ms[i]; b, bw, bh = _gb(nm, x); e = g if i == len(ms) - 1 else 1; y -= (bh + 22) * e
        if y < 300: break
        me = nm == 'فني أكسجين'; X = 150 if me else W - 150 - bw; z = .7 + .3 * e; jx = 9 * math.sin(t * 50) * max(0, 1 - t / .5) if i == len(ms) - 1 and o.get('ex') == 'a' else 0; c.save(); c.translate(X + bw / 2 + jx, y + bh / 2); c.scale(z, z); put(c, b, -bw / 2, -bh / 2, e); c.restore(); _av(c, nm, 78 if me else W - 78, y + 58, t, i == len(ms) - 1)
    hd = cached('ghd' + o['gn'], W, 440, lambda k: (box(k, 0, -40, W, 476, 0, '#06294a'), circ(k, W - 120, 336, 66, '#ffffff'), circ(k, W - 120, 336, 60, '#0ea5e9'), [box(k, W - 168 + a, 310 + b, 56, 28, 8, '#ffffff') for a, b in ((0, 0), (38, 34))], tput(k, txt(o['gn'], 76, '#ffffff'), W - 215 - txt(o['gn'], 76, '#ffffff').get_width() / 2 + 30, 306), tput(k, txt(o['gm'], _fz(o['gm'], 42, 800), '#bae6fd'), W - 215 - txt(o['gm'], _fz(o['gm'], 42, 800), '#bae6fd').get_width() / 2 + 30, 384))); put(c, hd, 0, 0)
STP = [('ملك الهدوء', 'يبرّد وما أحد يسمعه', '#0ea5e9'), ('الممثل', 'صوت عالي.. وهوا قليل', '#dc2626'), ('السبّاح', 'ينقّط أكثر مما يبرّد', '#2563eb'), ('العجوز الشاطر', 'كبير بس ما يخذلك', '#a16207'), ('المليونير', 'يحب فاتورتك أكثر منك', '#ca8a04'), ('الشاعر', 'يطلّع كل يوم صوت جديد', '#7c3aed'), ('البخيل', 'يعطيك هوا بالقطّارة', '#475569'), ('النظيف', 'غسلته من قريب.. كفو!', '#16a34a'), ('جامع الغبار', 'فلتره يبغى إجازة', '#92400e'), ('الثلاجة', 'تبغى جاكيت في الصالة', '#0891b2'), ('المزاجي', 'يوم بارد ويوم حار', '#db2777'), ('البطل', 'شغال من غير ما يشتكي', '#ea580c')]
def _stpc(i):
    a, b, col = STP[i]; im = Image.new('RGBA', (920, 900), (0, 0, 0, 0)); d = ImageDraw.Draw(im); q = tuple(int(v * 255) for v in rgb(col)); d.rounded_rectangle((6, 6, 914, 894), 70, fill=(255, 255, 255), outline=q, width=20); d.text((460, 130), 'مكيفك هو', font=D.F(9, 70), fill=(71, 85, 105), anchor='mm', direction='rtl'); z = 150
    while D.tw(a, D.F(9, z)) > 800: z -= 4
    d.text((460, 270), a, font=D.F(9, z), fill=q, anchor='mm', direction='rtl'); z = 70
    while D.tw(b, D.F(9, z)) > 800: z -= 2
    d.text((460, 780), b, font=D.F(9, z), fill=(15, 23, 42), anchor='mm', direction='rtl'); return im
def sc_stop(c, t, T, o):
    """أوقف الشاشة: كروت بتتغير بسرعة، اللي يوقف الفيديو يطلعله كارت"""
    _sunburst(c, t * 3, '#4c1d95', '#6d28d9'); go = o.get('go'); i = (int(t * 9) * 5 + o.get('sd', 0)) % len(STP) if go else 0; pl = math.sin((t * 9 % 1) * math.pi) if go else 0
    if go: im = cached(f'stp{i}', 920, 900, lambda k: put(k, surf(_stpc(i)), 0, 0)); c.save(); c.translate(540, 885); c.scale(.85 + .02 * pl, .85 + .02 * pl); put(c, im, -460, -450); ex = 'h' if i in (0, 3, 7, 9, 11) else 'a' if i in (1, 4, 5) else 'w'; box(c, -330, -70, 660, 240, 50, '#e2e8f0'); box(c, -330, 130, 660, 26, 10, '#94a3b8'); _face3(c, 0, 20, .95, 1. + t * .2, .5, ex); c.restore()
    else:
        z = 1 + .06 * math.sin(t * 8); c.save(); c.translate(540, 940); c.scale(z, z); circ(c, 0, 0, 290, '#ffffff'); circ(c, 0, 0, 262, '#dc2626'); box(c, -95, -120, 66, 240, 18, '#ffffff'); box(c, 29, -120, 66, 240, 18, '#ffffff'); c.restore()
    tput(c, txt(o.get('hd', 'أوقف الشاشة!'), 118, '#ffd21f', 10, '#1e1b4b'), 540, 390); dust(c, t, 26, '#ffffff', 7)
def _nt(nm, x):
    k = 'nt' + nm + x
    if k in _C: return _C[k]
    f = D.F(9, 50); ws = x.split(); L = [[]]
    for w in ws:
        if L[-1] and D.tw(' '.join(L[-1] + [w]), f) > 700: L.append([])
        L[-1].append(w)
    L = [' '.join(q) for q in L]; h = 104 + 70 * len(L) + 26; im = Image.new('RGBA', (960, h + 14), (0, 0, 0, 0)); d = ImageDraw.Draw(im); me = nm == 'فني أكسجين'; d.rounded_rectangle((6, 10, 954, h + 10), 48, fill=(0, 10, 30, 70)); d.rounded_rectangle((6, 4, 954, h), 48, fill=(220, 252, 231, 250) if me else (255, 255, 255, 244)); q = tuple(int(v * 255) for v in rgb(_gc(nm)))
    d.text((800, 58), nm, font=D.F(9, 46), fill=q, anchor='rm', direction='rtl'); d.text((50, 58), 'الحين', font=D.F(7, 34), fill=(100, 116, 139), anchor='lm', direction='rtl')
    for i, z in enumerate(L): d.text((800, 128 + i * 70), z, font=f, fill=(15, 30, 52), anchor='rm', direction='rtl')
    _C[k] = (surf(im), h); return _C[k]
def sc_ntf(c, t, T, o):
    """شاشة القفل: إشعارات من مكيفات البيت بتنزل فوق بعض"""
    q = cached('nfbg', 135, 240, lambda k: None); g = cairo.Context(q); g.save(); g.scale(.125, .125); _hq(g, o['n'], .40 + .05 * t / max(1, T)); g.restore(); q.flush(); c.save(); c.scale(8, 8); c.set_source_surface(q, 0, 0); c.paint(); c.restore(); c.set_source_rgba(.01, .05, .13, .5); c.paint()
    tput(c, txt(o.get('clk', '3:07'), 230, '#ffffff', 0, '#000000'), 540, 420); tput(c, txt(o['sub'], 56, '#e0f2fe'), 540, 580); ms = o['msgs']; y = 680; g = ez(t / .3)
    for i in range(len(ms) - 1, -1, -1):
        nm, x = ms[i]; b, h = _nt(nm, x); new = i == len(ms) - 1; e = g if new else 1
        if y > 1560: break
        jx = 8 * math.sin(t * 60) * max(0, 1 - t / .45) if new else 0; z = .8 + .2 * e; c.save(); c.translate(540 + jx, y + h / 2 * e); c.scale(z, z); put(c, b, -480, -h / 2, e * (1 if y < 1380 else .55)); _av(c, nm, 480 - 72, -h / 2 + 74, t, new); c.restore(); y += (h + 24) * e
    if o.get('cnt'): b = cached('ntc' + o['cnt'], 620, 96, lambda k: (box(k, 0, 0, 620, 96, 48, '#dc2626'), tput(k, txt(o['cnt'], 48, '#ffffff'), 310, 46))); put(c, b, 230, 1700)
def _rv(o):
    im = Image.new('RGBA', (940, 760), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((6, 6, 934, 754), 64, fill=(255, 255, 255), outline=(255, 210, 31), width=12); z = 84
    while D.tw(o['nm'], D.F(9, z)) > 800: z -= 2
    d.text((470, 292), o['nm'], font=D.F(9, z), fill=(8, 60, 120), anchor='mm', direction='rtl'); L, z = _fit(d, '«' + o['ar'] + '»', 72, 820, 2)
    for i, x in enumerate(L): d.text((470, (610 if len(L) == 1 else 570) + i * z * 1.3), x, font=D.F(9, z), fill=(15, 23, 42), anchor='mm', direction='rtl')
    return im
def _star(c, x, y, r, col):
    c.new_path(); [c.line_to(x + (r if k % 2 == 0 else r * .46) * math.sin(k * math.pi / 5), y - (r if k % 2 == 0 else r * .46) * math.cos(k * math.pi / 5)) for k in range(10)]; c.close_path(); c.set_source_rgb(*rgb(col)); c.fill()
def sc_rate(c, t, T, o):
    """المكيف هو اللي بيقيّم صاحبه: نجوم + تعليق"""
    n = o['st5']; ok = n >= 4; _sunburst(c, t, '#0c4a6e' if ok else '#7c2d12', '#0369a1' if ok else '#9a3412'); tput(c, txt('المكيف يقيّمك', 104, '#ffd21f', 9, '#0b1220'), 540, 350); e = ez(t / .3); c.save(); c.translate(540, 1010); c.scale(.86 + .14 * e, .86 + .14 * e); put(c, cached('rv' + o['nm'] + o['ar'], 940, 760, lambda k: put(k, surf(_rv(o)), 0, 0)), -470, -380, e)
    box(c, -300, -520, 600, 250, 56, '#f1f5f9'); box(c, -300, -330, 600, 26, 10, '#94a3b8'); lg(c, 235, -480, 58); _face3(c, 0, -420, .95, t, .5 * abs(math.sin(t * 9)) if t < T - .6 else 0, 'h' if ok else 'a' if n == 1 else 'w')
    for i in range(5):
        x = 260 - i * 130; _star(c, x, 62, 58, '#cbd5e1'); u = (t - .45 - i * .2) / .2
        if i < n and u > .03: z = ez(u) * (1 + .35 * math.sin(min(1, u) * math.pi)); _star(c, x, 62, 58 * z, '#f59e0b')
    c.restore(); dust(c, t, 24, '#ffffff', 7)
def _wrap(d, x, z, w):
    f = D.F(9, z); L = [[]]
    for q in x.split():
        if L[-1] and D.tw(' '.join(L[-1] + [q]), f) > w: L.append([])
        L[-1].append(q)
    return [' '.join(q) for q in L]
def _sug(x, i, hot):
    im = Image.new('RGBA', (900, 118), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 50
    while D.tw(x, D.F(9, z)) > 740: z -= 2
    d.rounded_rectangle((4, 4, 896, 114), 30, fill=(224, 242, 254) if hot else (255, 255, 255)); d.ellipse((824, 36, 856, 68), outline=(100, 116, 139), width=7); d.line((830, 66, 814, 84), fill=(100, 116, 139), width=8); d.text((790, 57), x, font=D.F(9, z), fill=(15, 23, 42), anchor='rm', direction='rtl'); return im
def sc_srch(c, t, T, o):
    """بحث الناس: السؤال بيتكتب حرف حرف والاقتراحات بتنزل، وبعدها إجابة الفني"""
    if o.get('ans'):
        _hq(c, o['n'], min(1, t / T)); a = o['ans']; e = ez(t / .3); L = _wrap(None, o['ar'], 62, 800); h = 190 + 88 * len(L); c.save(); c.translate(540, 1240 + 60 * (1 - e)); c.scale(.9 + .1 * e, .9 + .1 * e)
        def cd(k): box(k, 10, 14, 920, h, 46, '#000000', .22); box(k, 6, 6, 920, h, 46, '#ffffff'); box(k, 900, 60, 14, h - 110, 7, '#f97316'); tput(k, txt(a, 58, '#ea580c'), 866 - txt(a, 58, '#ea580c').get_width() / 2 + 30, 76); [tput(k, txt(x, 62, '#0f172a'), 866 - txt(x, 62, '#0f172a').get_width() / 2 + 30, 172 + i * 88) for i, x in enumerate(L)]
        put(c, cached('sra' + a + o['ar'], 950, h + 40, cd), -470, -h / 2, e); c.restore(); return
    q = cached('srbg', 135, 240, lambda k: None); g = cairo.Context(q); g.save(); g.scale(.125, .125); _hq(g, o['n'], .40 + .05 * t / max(1, T)); g.restore(); q.flush()
    c.save(); c.scale(8, 8); c.set_source_surface(q, 0, 0); c.paint(); c.restore(); c.set_source_rgba(.95, .98, 1, .55); c.paint(); tput(c, txt('اسأل فني أكسجين', 78, '#0b3b66'), 540, 440); w = o['ar']; tt = min(1.9, T * .55); n = int(len(w) * min(1, t / tt)); s = w[:n]; z = 62
    while D.tw(w, D.F(9, z)) > 720: z -= 2
    box(c, 74, 552, 940, 160, 80, '#000000', .18); box(c, 70, 540, 940, 160, 80, '#ffffff'); c.arc(934, 612, 24, 0, P2); c.set_source_rgb(*rgb('#f97316')); c.set_line_width(10); c.stroke(); limb(c, [(917, 631), (900, 650)], 11, '#f97316')
    if s: m = txt(s, z, '#0f172a'); put(c, m, 878 - m.get_width() + 30, 620 - m.get_height() / 2)
    if t % .8 < .45: box(c, 868 - (D.tw(s, D.F(9, z)) if s else 0) - 8, 578, 6, 84, 3, '#0ea5e9')
    for i, x in enumerate(o['sg']):
        e = ez((t - tt * .45 - i * .32) / .25)
        if e > .002: put(c, cached('sg' + x, 900, 118, lambda k, x=x, i=i: put(k, surf(_sug(x, i, i == len(o['sg']) - 1)), 0, 0)), 90, 730 + i * 130 + 24 * (1 - e), e)
def sc_bill(c, t, T, o):
    """فاتورة الإهمال: ورقة بتطلع من الطابعة بند بند، وفي الآخر ختم"""
    _sunburst(c, t * .5, '#134e4a', '#0f766e'); it = o['it']; n = len(it); H1 = 250 + n * 128 + (190 if o.get('tot') else 40); g = ez(t / .45)
    def pg(k):
        box(k, 0, 0, 860, H1, 10, '#fffef5'); [poly(k, [(i * 43, H1 - 1), (i * 43 + 21.5, H1 + 22), (i * 43 + 43, H1 - 1)], '#fffef5') for i in range(20)]; tput(k, txt(o['hd'], 84, '#0f172a'), 430, 82); tput(k, txt(o.get('sub') or 'الصندوق: مكيفك العزيز', 42, '#64748b'), 430, 164); [box(k, 40 + i * 27, 212, 15, 5, 2, '#94a3b8') for i in range(29)]
        for i, (a, b) in enumerate(it):
            y = 286 + i * 128; za = 54
            while D.tw(a, D.F(9, za)) + D.tw(b, D.F(9, 46)) > 740: za -= 2
            m = txt(a, za, '#0f172a'); put(k, m, 820 - m.get_width() + 30, y - m.get_height() / 2); m = txt(b, 46, '#b91c1c'); put(k, m, 40 - 30, y - m.get_height() / 2); [box(k, 44 + j * 27, y + 60, 12, 3, 1, '#e2e8f0') for j in range(29)]
        if o.get('tot'): y = 286 + n * 128; box(k, 30, y - 20, 800, 120, 24, '#0f172a'); tput(k, txt(o['tot'], _fz(o['tot'], 56, 760), '#ffd21f'), 430, y + 40)
    s = cached('bl' + repr(it) + str(o.get('tot')), 860, H1 + 30, pg); add = 128 if n > 1 else H1; off = add * (1 - g) if not o.get('tot') else 190 * (1 - g); c.save(); c.rectangle(0, 432, W, H); c.clip(); put(c, s, 110, 432 - off); c.restore(); box(c, 60, 392, 960, 56, 28, '#0b1220'); box(c, 96, 412, 888, 14, 7, '#334155')
    if o.get('stp'): u = ez((t - .7) / .16); z = 2.4 - 1.4 * u; c.save(); c.translate(540, 940); c.rotate(-.2); c.scale(z, z); im = cached('stmp' + o['stp'], 860, 260, lambda k: (rr(k, 10, 10, 840, 240, 36), k.set_source_rgba(1, 1, 1, .88), k.fill_preserve(), k.set_source_rgb(*rgb('#16a34a')), k.set_line_width(15), k.stroke(), tput(k, txt(o['stp'], _fz(o['stp'], 110, 760), '#16a34a'), 430, 126))); put(c, im, -430, -130, u); c.restore()
    dust(c, t, 20, '#ffffff', 5)
def sc_cin(c, t, T, o):
    """مقدمة التجميعة: لقطة من أول حلقة + اسم المسلسل + عدد الحلقات"""
    def bg(k):
        im = Image.open(o['bg']).convert('RGB').resize((W, H)); from PIL import ImageFilter; put(k, surf(im.resize((270, 480)).filter(ImageFilter.GaussianBlur(7)).resize((W, H)).convert('RGBA')), 0, 0); k.set_source_rgba(.01, .05, .15, .62); k.paint()
    z = 1.06 + .05 * t / max(1, T); c.save(); c.translate(540, 960); c.scale(z, z); put(c, cached('cin' + o['bg'], W, H, bg), -540, -960); c.restore(); a, b, n = o['ti']
    for i in range(3): g = ez((t - .08 * i) / .3); box(c, 120 + i * 40, 640 - i * 34, 840 - i * 80, 90, 34, ('#ffffff', '#7dd3fc', '#38bdf8')[i], .9 * g) if i else None
    e = ez(t / .3); c.save(); c.translate(540, 900); c.scale(.7 + .3 * e, .7 + .3 * e); box(c, -450, -290, 900, 560, 60, '#0b2a4a', .94); box(c, -450, -290, 900, 18, 9, '#f97316'); tput(c, txt('تجميعة', 70, '#7dd3fc'), 0, -200); tput(c, txt(a, _fz(a, 150, 780), '#ffd21f', 8), 0, -50); tput(c, txt(b, _fz(b, 70, 780), '#ffffff'), 0, 100); box(c, -270, 170, 540, 110, 55, '#f97316'); tput(c, txt(n, _fz(n, 56, 480), '#ffffff'), 0, 222); c.restore(); dust(c, t, 30, '#ffd9a0', 6)
def alt_poster(st):
    """غلاف النوعيات الجديدة: أول مشهد كامل + العنوان + الأرقام"""
    a = st[0]; k = dict(a); k.setdefault('T', 4); sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf); q = next((dict(s) for s in st if s['s'] == 'stop' and s.get('go')), k) if a['s'] == 'stop' else dict(next(s for s in st if s['s'] == a['s'] and len(s['msgs']) >= 4)) if a['s'] in ('grp', 'ntf') else dict(next(s for s in st if s.get('it') and len(s['it']) >= 3)) if a['s'] == 'bill' else k; q.pop('env', 0); q['T'] = 4; SC[q['s']](c, {'rate': 2.2, 'srch': 3.6}.get(q['s'], 1.13), 4, q); sf.flush(); im = Image.frombuffer('RGBA', (W, H), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGBA'); y0 = {'ring': 240, 'stop': 260, 'grp': 0, 'ntf': 290, 'rate': 260, 'srch': 250, 'bill': 250, 'cin': 300}[a['s']]; o = im.crop((0, y0, W, y0 + 1350)) if a['s'] != 'grp' else Image.alpha_composite(Image.new('RGBA', (W, 1350)), Image.new('RGBA', (W, 1350)))
    if a['s'] == 'grp': o.paste(im.crop((0, 250, W, 440)), (0, 0)); o.paste(im.crop((0, 1600 - 890, W, 1600)), (0, 190)); o.paste(im.crop((0, 1600, W, 1870)), (0, 1080))
    d = ImageDraw.Draw(o); d.rectangle((0, 1225, W, 1350), fill=(249, 115, 22)); o.alpha_composite(D.emo('phone', 64), (508, 1256)); d.text((270, 1286), D.PHONES[0], font=D.F(9, 62), fill=(255, 255, 255), anchor='mm'); d.text((810, 1286), D.PHONES[1], font=D.F(9, 62), fill=(255, 255, 255), anchor='mm'); ti = a['ti'][1]; z = 84
    while D.tw(ti, D.F(9, z)) > 940: z -= 2
    n = D.tw(ti, D.F(9, z)) + 90; d.rounded_rectangle((540 - n / 2, 1085, 540 + n / 2, 1205), 60, fill=(255, 210, 31)); d.text((540, 1142), ti, font=D.F(9, z), fill=(20, 26, 48), anchor='mm', direction='rtl'); b = io.BytesIO(); o.convert('RGB').save(b, 'JPEG', quality=92); return b.getvalue()
SC = {'clip': sc_clip, 'cin': sc_cin, 'srch': sc_srch, 'bill': sc_bill, 'ntf': sc_ntf, 'rate': sc_rate, 'ring': sc_ring, 'vcall': sc_vcall, 'grp': sc_grp, 'stop': sc_stop, 'offer': sc_offer, 'skit': sc_skit, 'spot': sc_spot, 'wise': sc_wise, 'face': sc_face, 'chat': sc_chat, 'sign': sc_sign, 'judge': sc_judge, 'ba': sc_ba, 'call': sc_call, 'hot': sc_hot, 'walk': sc_walk, 'top': sc_top, 'fix': sc_fix, 'cool': sc_cool, 'store': sc_store, 'roof': sc_roof, 'types': sc_types, 'alert': sc_alert, 'phone': sc_phone, 'van': sc_van, 'filter': sc_filter, 'eq': sc_eq, 'end': sc_end}
# ---------- الكلام ----------
class Cap:
    def __init__(s, ar, en, T, v=None):
        en = en or ''; s.has_en = bool(en); words = ar.split(); z = 92
        while True:
            f = D.F(9, z); sp = D.tw(' ', f) + 8; Ls = [[]]; w = 0
            for i, q in enumerate(words):
                n = D.tw(q, f)
                if Ls[-1] and w + sp + n > W - 130: Ls.append([]); w = 0
                Ls[-1].append((i, q, n)); w += n + (sp if len(Ls[-1]) > 1 else 0)
            if len(Ls) == 2:   # سطرين متوازنين، من غير كلمة لوحدها
                A = [q for L in Ls for q in L]; wd = lambda L: sum(q[2] for q in L) + sp * (len(L) - 1)
                k = min(range(1, len(A)), key=lambda k: abs(wd(A[:k]) - wd(A[k:])) if max(wd(A[:k]), wd(A[k:])) <= W - 130 else 9e9); Ls = [A[:k], A[k:]]
            if len(Ls) <= 2 or z < 60: break
            z -= 4
        s.w = []; y = 330 if len(Ls) == 2 else 385
        for L in Ls:
            tot = sum(n for _, _, n in L) + sp * (len(L) - 1); x = (W + tot) / 2
            for i, q, n in L: s.w.append((i, s.mk(q, f, (255, 255, 255)), s.mk(q, f, (255, 209, 72)), x - n - 24, y - 40)); x -= n + sp
            y += int(z * 1.36)
        s.w.sort(key=lambda q: q[0]); tot = sum(len(q) + 2 for q in words); s.t = []; a = .15; run = v or min(T * .72, .36 * len(words) + .5)
        for q in words: s.t.append(a); a += run * (len(q) + 2) / tot
        s.t.append(a); f = D.F(5, 38); im = Image.new('RGBA', (W, 70), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
        g = 38
        while d.textlength(en, font=D.F(5, g)) > W - 100: g -= 1
        d.text((W // 2, 34), en, font=D.F(5, g), fill=(232, 240, 250), anchor='mm', stroke_width=3, stroke_fill=(5, 10, 20)); s.en = surf(im); s.ey = y - int(z * 1.36) + 112
    @staticmethod
    def mk(q, f, col):
        n = D.tw(q, f); im = Image.new('RGBA', (n + 48, 190), (0, 0, 0, 0)); ImageDraw.Draw(im).text((n / 2 + 24, 90), q, font=f, fill=col, anchor='mm', direction='rtl', stroke_width=8, stroke_fill=(6, 10, 22)); return surf(im)
    def draw(s, c, t):
        for i, a, b, x, y in s.w:
            on = s.t[i] <= t < s.t[i + 1]; put(c, b if on else a, x, y, 1. if t >= s.t[i] else .30)
        if s.has_en: put(c, s.en, 0, s.ey, .92 * ez(t / .4))
def _wm():
    """علامة مائية كبيرة شفافة (ضد سرقة المحتوى)"""
    im = Image.new('RGBA', (1000, 1000), (0, 0, 0, 0)); l = LOGO.convert('RGBA').resize((620, 620), Image.LANCZOS); m = Image.new('L', (620, 620), 0); ImageDraw.Draw(m).ellipse((4, 4, 616, 616), fill=255); im.paste(l, (190, 90), m); d = ImageDraw.Draw(im); d.ellipse((184, 84, 816, 716), outline=(255, 255, 255, 255), width=12); d.text((500, 810), 'أكسجين للصيانة', font=D.F(9, 118), fill=(255, 255, 255, 255), anchor='mm', direction='rtl', stroke_width=3, stroke_fill=(0, 0, 0, 160)); d.text((500, 915), '0549423050', font=D.F(9, 78), fill=(255, 255, 255, 255), anchor='mm'); return im
def brandbar(c):
    s = cached('brand', W, 130, lambda k: put(k, surf(_brand()), 0, 0)); put(c, s, 0, 118, .96)
def _brand():
    im = Image.new('RGBA', (W, 130), (0, 0, 0, 0)); l = D.logo_disc(LOGO, 92); d = ImageDraw.Draw(im); t = 'أكسجين للصيانة'; f = D.F(9, 40); n = D.tw(t, f); x = (W + n + l.width + 16) // 2; im.alpha_composite(l, (x - l.width, 6)); d.text((x - l.width - 16, 34), t, font=f, fill=(255, 255, 255), anchor='rm', direction='rtl', stroke_width=3, stroke_fill=(6, 10, 22)); d.text((x - l.width - 16, 84), 'مكة وجدة', font=D.F(9, 34), fill=(255, 214, 102), anchor='rm', direction='rtl', stroke_width=3, stroke_fill=(6, 10, 22)); return im
# ---------- المزاج: إيقاع واحد بيحرّك الإضاءة والفلاشات والدخول والخروج والمؤثرات (غيّر سطر واحد يتغير كله مع بعض) ----------
# (نبضة/دقيقة، لون الشدة، لون الراحة، الانتقال، تردد النبضة، شكل المؤثر). من غير آلات موسيقية
MOOD = {'fire': (108, '#ff5a1f', '#6fd3ff', 'whip', 52, 'whoosh'), 'ice': (78, '#7dd3fc', '#e0f7ff', 'frost', 44, 'air'), 'power': (96, '#ffb020', '#8fdcff', 'flash', 60, 'metal'), 'pulse': (120, '#f43f5e', '#34d399', 'zoom', 48, 'whoosh'), 'gold': (84, '#ffd166', '#a5f3fc', 'iris', 41, 'air'), 'clean': (92, '#22d3ee', '#bbf7d0', 'wipe', 55, 'water')}
# ---------- «أكسجين سينما»: لقطات بتتبع أشعة للأجهزة نفسها (hq-*) ----------
HN = 60; HL = {'hot': ('المشكلة', '#dc2626'), 'drip': ('المشكلة', '#dc2626'), 'noise': ('المشكلة', '#dc2626'), 'power': ('المشكلة', '#dc2626'), 'smell': ('المشكلة', '#dc2626'), 'dust': ('المشكلة', '#dc2626'), 'dirty': ('السبب', '#b45309'), 'scan': ('الفحص', '#0891b2'), 'open': ('الكشف', '#7c3aed'), 'wash': ('الغسيل', '#0284c7'), 'build': ('التركيب', '#ea580c'), 'pipe': ('التأسيس', '#ea580c'), 'asm': ('التركيب', '#ea580c'), 'gauge': ('القياس', '#0f766e'), 'cool': ('النتيجة', '#16a34a')}
def _hk(o): return o['n'].split('-')[0]
def _icbg(c, n):
    """خلفية مرسومة للأجهزة اللي مالهاش مجسم (دولابي، ماكينة ثلج): ic-<نوع من kinds> أو em-<إيموجي>"""
    def f(k):
        sky(k, W, ('#062033', '#0b4a6f', '#1583b0', '#7cd0ee'), 60, 3); glow(k, 540, 700, 620, '#e6fbff', .55); k.set_source_rgba(1, 1, 1, .94); k.arc(540, 700, 400, 0, P2); k.fill()
        a = K.art(n[3:], 760) if n[:3] == 'ic-' else D.emo(n[3:], 560); a = a.crop(a.getbbox()); m = min(560 / a.width, 620 / a.height); a = a.resize((int(a.width * m), int(a.height * m)), Image.LANCZOS); put(k, surf(a), 540 - a.width / 2, 700 - a.height / 2)
    put(c, cached('icbg' + n, W, H, f), 0, 0)
def _hq(c, n, u):
    if n[:3] in ('ic-', 'em-'): return _icbg(c, n)
    p = max(0., min(HN - 1.001, u * (HN - 1))); a = int(p); sf = Clip.at('hq-' + n, a + 1); k = Clip.cur; back = k.pv if k.i == a + 1 and k.pv else sf; put(c, back, 0, 0); f = p - a
    if f > .04 and back is not sf: put(c, sf, 0, 0, f)
def _pill(x, col):
    im = Image.new('RGBA', (460, 110), (0, 0, 0, 0)); d = ImageDraw.Draw(im); f = D.F(9, 54); n = D.tw(x, f) + 120; a = (460 - n) // 2; q = tuple(int(v * 255) for v in rgb(col)); d.rounded_rectangle((a, 8, a + n, 102), 47, fill=q + (240,), outline=(255, 255, 255, 235), width=5); d.ellipse((a + n - 68, 40, a + n - 38, 70), fill=(255, 255, 255)); d.text((a + (n - 40) / 2, 52), x, font=f, fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def _title(a, b):
    """واجهة أول مشهد: الخدمة + الجهاز"""
    im = Image.new('RGBA', (1080, 330), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 150
    while D.tw(a, D.F(9, z)) > 900: z -= 4
    d.text((540, 92), a, font=D.F(9, z), fill=(255, 214, 72), anchor='mm', direction='rtl', stroke_width=9, stroke_fill=(4, 14, 34)); f = D.F(9, 78); n = D.tw(b, f) + 90; d.rounded_rectangle((540 - n / 2, 196, 540 + n / 2, 312), 58, fill=(255, 255, 255)); d.text((540, 251), b, font=f, fill=(8, 60, 120), anchor='mm', direction='rtl'); return im
def sc_hq(c, t, T, o):
    if o.get('vg'): return sc_veg(c, t, T, o)
    _hq(c, o['n'], t / T)
# ---------- حارة الخضار: شخصيات 3D بطبقات (جسم + راس)، والفم بيتحرك من طاقة الصوت نفسه ----------
VEG = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'veg'); _VG = {}
VK = {'o': 'orange', 'e': 'eggplant', 'u': 'cucumber', 'n': 'onion', 'p': 'pepper', 'm': 'melon', 'g': 'mango', 'c': 'carrot', 'K': 'mishmish', 'B': 'abu', 'S': 'sultan', 'M': 'siamo', 'W': 'thalj', 'G': 'qarq', 'F': 'fox', 'R': 'hare', 'L': 'lion', 'D': 'deek'}; VP = {'r': 'rest', 't': 'talk', 'p': 'point', 's': 'shock'}; VX = {'h': 'hap', 'w': 'wor', 'a': 'ang'}
VN = {'o': ('برتقال', 'فني أكسجين', '#0b5fb5'), 'e': ('باذنجان', 'التاجر', '#5b2a86'), 'u': ('خيار', 'الموظف', '#2f7d32'), 'n': ('أبو بصل', 'رب البيت', '#a85a1c'), 'p': ('فلفل', 'العصبي', '#b91c1c'), 'm': ('بطيخ', 'الشيف', '#17612f'), 'g': ('العم مانجو', 'حكيم الحارة', '#b7791f'), 'c': ('جزر', 'الفني الرخيص', '#c2570c'),
      'K': ('مشمش', 'شبل البيت', '#d9731a'), 'B': ('أبو مشمش', 'رب البيت', '#8a4a1c'), 'S': ('سلطان', 'فني أكسجين', '#0b5fb5'), 'M': ('سيامو', 'التاجر', '#4a1f2a'), 'W': ('ثلجون', 'بيّاع السمك', '#0f6a8a'), 'G': ('قرقوش', 'الفهلوي', '#4b5340')}
def _vs(n):
    if n not in _VG:
        f = os.path.join(VEG, n + '.webp')
        if not os.path.exists(f):
            import urllib.request; os.makedirs(VEG, exist_ok=True); b = urllib.request.urlopen(CLIP_URL.replace('clips/', 'veg/') + n + '.webp', timeout=60).read(); open(f + '.part', 'wb').write(b); os.rename(f + '.part', f)
        if len(_VG) > 26: _VG.pop(next(iter(_VG)))
        _VG[n] = surf(Image.open(f).convert('RGBA'))
    else: _VG[n] = _VG.pop(n)
    return _VG[n]
def env(pcm, a, b):
    """قوة الصوت لكل فريم (0..1)"""
    import array
    h = SR // FPS; x = array.array('h', pcm[int(max(0, a) * SR) * 2:int(b * SR) * 2]); n = len(x) // h
    e = [math.sqrt(sum(v * v for v in x[i * h:(i + 1) * h:5]) / (h / 5)) for i in range(n)]; m = sorted(e)[int(n * .93)] if n else 1; return [round(min(1, v / (m or 1)), 2) for v in e]
def _mouth(o, t):
    """شكل الفم: بيتغير كل فريمين، ومقفول في السكتات"""
    e = o.get('env'); i = int(t * FPS); i -= i % 2
    if e is None: v = max(0, math.sin(t * 17) * .6 + .45 * math.sin(t * 7.3) + .25) if .15 < t < .15 + o.get('v', 2) else 0
    else: j = int(i - .19 * FPS); v = max(e[max(0, j):j + 2] or [0]) if 0 <= j < len(e) else 0
    return 'm' if v < .13 else 's' if v < .38 else ('o' if (i // 2) % 3 == 1 else 's') if v < .62 else ('o' if (i // 2) % 5 == 3 else 'a'), v
def _actor(c, k, p, x, talk, X, Y, Z, t, flip, T, o, new, sd):
    """X نص الجسم، Y آخر الراس من تحت، Z بكسل لكل وحدة"""
    m, v = _mouth(o, t) if talk else ('m', 0); bl = (t + sd * 1.3) % 3.1; sh = x == 'w' and p == 's'; vb = _vs(f'b-{VK[k]}-{VP[p]}'); hd = _vs(f'h-{VK[k]}-{VX[x]}-' + ('b' if bl > 2.97 and m == 'm' else m)); e = ez((t - .02) / .28) if new else 1
    sw = math.sin(t * 1.9 + sd * 2); bob = (v * .035 if talk else .008 * math.sin(t * 2.4 + sd)); jx = 5 * math.sin(t * 46) * max(0, 1 - t / .5) if sh else 0; f = -1 if flip else 1; c.save(); c.translate(X + jx + (1 - e) * (-700 if X < 540 else 700), Y); c.scale(f, 1); c.rotate(.010 * sw)
    q = Z / 339.; c.save(); br = 1 + .008 * math.sin(t * 2.1 + sd); c.translate(0, -.20 * Z); c.scale(q, q * br); c.set_source_surface(vb, -500, 0); c.paint(); c.restore()
    q = Z / 263.7; c.save(); c.translate(0, -.02 * Z + bob * Z * -.6); c.rotate(.022 * math.sin(t * 2.7 + sd) + (.03 * (v - .4) * math.sin(t * 5) if talk else 0)); c.scale(q, q * (1 + bob * .5)); c.set_source_surface(hd, -430, -989 + 180); c.paint(); c.restore(); c.restore()
def _desk(k, bad):
    """كاونتر قدام الشخصيات"""
    a, b, e = ('#5a2a17', '#260f09', '#d98a4a') if bad else ('#123f6e', '#071c36', '#7cc6ff'); g = cairo.LinearGradient(0, 40, 0, 330); g.add_color_stop_rgba(0, *rgb(a), 1); g.add_color_stop_rgba(1, *rgb(b), 1); rr(k, -40, 34, W + 80, 420, 30); k.set_source(g); k.fill(); g = cairo.LinearGradient(0, 0, 0, 52); g.add_color_stop_rgba(0, *rgb(e), 1); g.add_color_stop_rgba(1, *rgb(a), 1); rr(k, -40, 6, W + 80, 50, 22); k.set_source(g); k.fill(); k.set_source_rgba(1, 1, 1, .55); rr(k, -40, 8, W + 80, 6, 3); k.fill()
    for x in range(90, W, 180): k.set_source_rgba(0, 0, 0, .16); k.rectangle(x, 60, 5, 270); k.fill()
def _tag(k):
    a, b, col = VN[k]; im = Image.new('RGBA', (560, 150), (0, 0, 0, 0)); d = ImageDraw.Draw(im); w = max(D.tw(a, D.F(9, 62)), D.tw(b, D.F(7, 40))) + 90; x0 = 280 - w / 2; h = tuple(int(col[i:i + 2], 16) for i in (1, 3, 5)); d.rounded_rectangle((x0, 4, x0 + w, 146), 34, fill=h + (245,), outline=(255, 255, 255), width=5); d.text((280, 48), a, font=D.F(9, 62), fill=(255, 255, 255), anchor='mm', direction='rtl'); d.text((280, 108), b, font=D.F(7, 40), fill=(255, 226, 140), anchor='mm', direction='rtl'); return im
def hud_veg(c, t, o):
    if o.get('ti'): hud(c, t, o)
    else: put(c, cached('vgep' + o['ep'], 460, 110, lambda k: put(k, surf(_pill(o['ep'], '#ef7a1a')), 0, 0)), 640, 214)
def sc_veg(c, t, T, o):
    A = o['vg'].split('+'); n = len(A); u = t / T; q = cached('vgbg', 270, 480, lambda k: None); g = cairo.Context(q); g.save(); g.scale(.25, .25); _hq(g, o['n'], u); g.restore(); q.flush(); pz = 1.10 + .05 * u; c.save(); c.translate(540, 800); c.scale(4 * pz, 4 * pz); c.translate(-135, -200); c.set_source_surface(q, 0, 0); c.get_source().set_filter(cairo.FILTER_BILINEAR); c.paint(); c.restore()
    g = cairo.LinearGradient(0, 900, 0, 1920); g.add_color_stop_rgba(0, .01, .03, .09, 0); g.add_color_stop_rgba(1, .01, .03, .09, .72); c.set_source(g); c.paint(); nw = o.get('nw', ''); ti = 90 if o.get('ti') else 0
    P = [(540, 1130 + ti * .6, 345 + 22 * u)] if n == 1 else [(284, 1150 + ti * .5, 258), (806, 1150 + ti * .5, 258)]
    I = sorted(range(n), key=lambda i: A[i].endswith('*'))   # المتكلم قدام
    for i in I:
        a = A[i]; X, Y, Z = P[i]; tk = a.endswith('*'); z = Z * (1.05 if tk and n > 1 else 1) * {'u': .84, 'n': .88, 'm': .90, 'c': .94, 'K': .80}.get(a[0], 1); Y += 95 if a[0] == 'K' else 0; _actor(c, a[0], a[1], a[2], tk, X, Y + (0 if tk or n == 1 else 14), z, t, n == 2 and i == 1 and a[0] not in 'oS', T, o, a[0] in nw, i + 1)
    put(c, cached('vgdesk' + ('w' if _hk(o) in ('hot', 'dirty', 'drip', 'noise', 'smell', 'power', 'dust') else 'b'), W, 330, lambda k: _desk(k, _hk(o) in ('hot', 'dirty', 'drip', 'noise', 'smell', 'power', 'dust'))), 0, 1590)
    for i, a in enumerate(A):
        if a[0] in o.get('tg', '') and t > .25: e = ez((t - .25) / .25) * (1 - ez((t - 2.3) / .25)); e > 0 and put(c, cached('vgt' + a[0], 560, 150, lambda k, a=a: put(k, surf(_tag(a[0])), 0, 0)), P[i][0] - 280, 1716 + (1 - e) * 60, e)
def hud(c, t, o):
    if o.get('ti'):
        a, b = o['ti']; g = ez((t + .12) / .3); z = g * (1 + .07 * math.sin(min(1, (t + .1) / .5) * math.pi)); lb = cached('ti' + a + b, 1080, 330, lambda k: put(k, surf(_title(a, b)), 0, 0)); c.save(); c.translate(540, 425); c.scale(z + .001, z + .001); put(c, lb, -540, -165); c.restore()
    elif _hk(o) in HL:
        x, col = HL[_hk(o)]; x = o.get('hl', x); g = ez(t / .22); lb = cached('pl' + x + col, 460, 110, lambda k: put(k, surf(_pill(x, col)), 0, 0)); put(c, lb, 310, 268 - 60 * (1 - g), g)
def _badge(x):
    im = Image.new('RGBA', (560, 96), (0, 0, 0, 0)); d = ImageDraw.Draw(im); f = D.F(9, 42); a = 'من جوّا'; n1 = D.tw(a, f) + 44; n2 = D.tw(x, f) + 44; X = 556; d.rounded_rectangle((X - n1 - n2, 8, X, 88), 24, fill=(9, 30, 66, 235), outline=(255, 210, 31, 255), width=4); d.rounded_rectangle((X - n1, 8, X, 88), 24, fill=(255, 210, 31)); d.text((X - n1 / 2, 46), a, font=f, fill=(8, 22, 48), anchor='mm', direction='rtl'); d.text((X - n1 - n2 / 2, 46), x, font=f, fill=(255, 255, 255), anchor='mm', direction='rtl'); return im
def _count(a, b):
    im = Image.new('RGBA', (250, 130), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((4, 4, 246, 126), 28, fill=(9, 30, 66, 235), outline=(255, 255, 255, 120), width=3); d.text((226, 34), 'القطع', font=D.F(9, 32), fill=(190, 210, 235), anchor='rm', direction='rtl'); d.text((24, 80), str(a), font=D.F(9, 78), fill=(255, 210, 31), anchor='lm'); d.text((30 + D.tw(str(a), D.F(9, 78)), 92), '/' + str(b), font=D.F(9, 40), fill=(255, 255, 255), anchor='lm'); return im
def _legend(ns):
    r = (len(ns) + 1) // 2; h = 66 * r + 40; im = Image.new('RGBA', (1000, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((3, 3, 997, h - 3), 36, fill=(9, 26, 58, 225), outline=(255, 210, 31, 255), width=4)
    for i, x in enumerate(ns): X = 970 - (i // r) * 490; y = 20 + 33 + (i % r) * 66; d.ellipse((X - 48, y - 24, X, y + 24), fill=(255, 210, 31)); d.text((X - 24, y - 1), str(i + 1), font=D.F(9, 34), fill=(8, 22, 48), anchor='mm'); d.text((X - 64, y - 1), x, font=D.F(9, 40), fill=(255, 255, 255), anchor='rm', direction='rtl')
    return im
def _btn(x, k):
    im = Image.new('RGBA', (500, 130), (0, 0, 0, 0)); d = ImageDraw.Draw(im); z = 54
    while D.tw(x, D.F(9, z)) > 440: z -= 2
    d.rounded_rectangle((5, 5, 495, 125), 40, fill=(255, 210, 31, 255) if k else (255, 255, 255, 255), outline=(9, 30, 66, 255), width=6); d.text((250, 63), x, font=D.F(9, z), fill=(8, 22, 48), anchor='mm', direction='rtl'); return im
def hud_cut(c, t, T, o):
    """من جوّا: شارة السلسلة + عدّاد القطع + قايمة القطع + سؤال للمتابع"""
    if not o.get('ti'): x = o['ep']; put(c, cached('bd' + x, 560, 96, lambda k: put(k, surf(_badge(x)), 0, 0)), 490, 262, ez(t / .2))
    if o.get('cnt'):
        a, b = o['cnt']; sp = _hk(o) == 'cx'; a = min(b, 1 + int(b * max(0, t / T - .5) / .36)) if sp else a if t > .38 * T else a - 1; put(c, cached(f'ct{a}-{b}', 250, 130, lambda k: put(k, surf(_count(a, b)), 0, 0)), 36, 250)
    if o.get('lg'): ns = o['lg']; h = 66 * ((len(ns) + 1) // 2) + 40; g = ez((t - .1) / .35); put(c, cached('lg' + ns[0] + str(len(ns)) + ns[-1], 1000, h, lambda k: put(k, surf(_legend(ns)), 0, 0)), 40, 1290 - h + 60 * (1 - g), g)
    if o.get('op'):
        for i, x in enumerate(o['op']): g = ez((t - .42 * T - i * .16) / .2); z = g * (1 + .12 * math.sin(min(1, max(0, (t - .42 * T - i * .16) / .4)) * math.pi)) * (1 + .02 * math.sin(t * 7 + i * 3)); lb = cached('bt' + str(i) + x, 500, 130, lambda k, x=x, i=i: put(k, surf(_btn(x, i == 0)), 0, 0)); g > 0 and (c.save(), c.translate(805 - i * 530, 1570), c.scale(z, z), put(c, lb, -250, -65, g), c.restore())
def _fk(q):
    """نوع المؤثر للقطات من جوّا"""
    import re; m = re.match(r'cf\d+([a-z]+)', q)
    if m: return {'stain': 'drip', 'gas': 'gas', 'ice': 'cool', 'ok': 'done'}.get(m[1], m[1])
    return {'cw': 'cwh', 'cx': 'open', 'cr': 'scan'}.get(q, 'cb' if q.startswith('cb') else 'cp' if q.startswith('cp') else q)
def steps(c, st, i, u, T):
    """شريط الخطوات فوق: كل مشهد جزء"""
    n = len(st) - 1; w = (W - 80 - 12 * (n - 1)) / n
    for j in range(n):
        x = W - 40 - w - j * (w + 12); box(c, x, 96, w, 9, 4.5, '#ffffff', .30); q = 1 if j < i else u / T if j == i else 0
        if q > .02: box(c, x + w * (1 - q), 96, w * q, 9, 4.5, '#ffd21f', 1)
SC['hq'] = sc_hq
def mood(st):
    m = st[0].get('m'); return MOOD.get(m) or MOOD[sorted(MOOD)[sum(map(ord, st[0]['ar'])) % len(MOOD)]]
def calm(s): return s['s'] in ('poem', 'esend') or (s['s'] == 'hq' and _hk(s) in ('cool', 'build')) or s.get('i') == 5 or str(s.get('n', '')).startswith(('tech', 'cold-ok', 'laundry', 'champ', 'beam', 'fly', 'crowd', 'van')) or s['s'] in ('cool', 'ba', 'end') or s.get('mode') in ('ok', 'yes', 'fix', 'tip')
TR = .24
def trans(c, kind, u, col):
    """قبل رسم المشهد. u: -1..0 خروج، 0..1 دخول (0 = لحظة القطع)"""
    a = 1 - abs(u); e = a * a
    if kind == 'whip': c.translate(-W * 1.05 * e if u < 0 else W * 1.05 * e, 0)
    elif kind == 'zoom': z = 1 + .8 * e if u < 0 else 1 + .45 * e; c.translate(540, 1050); c.scale(z, z); c.translate(-540, -1050)
    elif kind == 'iris': c.new_path(); c.arc(540, 1050, 1300 * (1 - e) + 1, 0, P2); c.clip()
def trans2(c, kind, u, col):
    """فوق المشهد"""
    a = 1 - abs(u); e = a * a; q = rgb(col)
    if kind == 'flash': c.set_source_rgba(1, 1, 1, e); c.paint()
    elif kind == 'whip':
        R = random.Random(3); [(c.set_source_rgba(*q, .5 * a), c.rectangle(0, R.random() * H, W, R.uniform(3, 14)), c.fill()) for _ in range(14)]
    elif kind == 'zoom': c.set_source_rgba(*q, .55 * e); c.paint()
    elif kind == 'iris': glow(c, 540, 1050, 1300 * (1 - e) + 60, col, .5 * a)
    elif kind == 'frost':
        c.set_source_rgba(.86, .96, 1, .92 * e); c.paint(); R = random.Random(9); [snowflake(c, R.random() * W, R.random() * H, R.uniform(30, 110) * a + 1, a, (1, 1, 1)) for _ in range(20)]
    elif kind == 'wipe':
        w_ = 1900
        X = -w_ - 300 + (u + 1) * (W + w_ + 600) / 2; poly(c, [(X + 300, 0), (X + 300 + w_, 0), (X + w_, H), (X, H)], col, .96); poly(c, [(X + 300 + w_, 0), (X + 360 + w_, 0), (X + 60 + w_, H), (X + w_, H)], '#ffffff', .9); lg(c, X + w_ / 2 + 150, 960, 380)
def lights(c, M, s, t, u):
    """نبضة ضوء على نفس إيقاع الصوت + شعاع بيعدّي أول كل مشهد"""
    P = 60. / M[0]; b = math.exp(-5 * ((t % P) / P)); col = M[2] if calm(s) else M[1]; k = int(t / P) % 4; x = (90, 990, 90, 990)[k]; glow(c, x, 640 if k < 2 else 1500, 620, col, .30 * b)
    if u < .9:
        g = u / .9; c.save(); c.set_operator(cairo.OPERATOR_ADD); X = -500 + g * 2100; q = rgb(col); L = cairo.LinearGradient(X, 0, X + 260, 90); [L.add_color_stop_rgba(p_, *q, a_ * .22 * math.sin(g * math.pi)) for p_, a_ in ((0, 0), (.5, 1), (1, 0))]; c.set_source(L); c.paint(); c.restore()
def beat(st, voice):
    if st[0]['s'] == 'poem': return []
    """صوت المزاج: نبضة هادية طول الفيديو + مؤثر على كل قطع"""
    M = mood(st); P = 60. / M[0]; T = total(st); f = M[4]; out = [(f"aevalsrc='0.6*sin(2*PI*{f}*mod(t,{P:.4f}))*exp(-11*mod(t,{P:.4f}))+0.12*sin(2*PI*{f * 2}*mod(t,{P * 2:.4f}))*exp(-7*mod(t,{P * 2:.4f}))':s=44100:d={T:.2f},afade=t=in:d=0.6,afade=t=out:st={T - 1:.2f}:d=1", 0, .5)]; at = 0
    W_ = {'whoosh': "anoisesrc=d=0.5:c=pink:a=0.9,bandpass=f=1100:width_type=o:w=2,afade=t=in:d=0.22,afade=t=out:st=0.24:d=0.26", 'air': "anoisesrc=d=0.8:c=pink:a=0.8,highpass=f=1800,afade=t=in:d=0.25,afade=t=out:st=0.28:d=0.5", 'metal': "aevalsrc='(0.5*sin(2*PI*523*t)+0.35*sin(2*PI*1187*t)+0.25*sin(2*PI*2093*t))*exp(-9*t)':s=44100:d=0.7", 'water': "aevalsrc='0.6*sin(2*PI*(420+900*t)*t)*exp(-8*t)+0.4*sin(2*PI*(700+1500*t)*t)*exp(-12*t)':s=44100:d=0.5"}[M[5]]
    for s in st[:-1]: at += s['T']; out.append((W_, max(0, at - (.03 if M[5] in ('metal', 'water') else .24)), .42))
    return out
def frame(st, t, sf=None):
    sf = sf or cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf); a = 0
    for i, s in enumerate(st):
        if t < a + s['T'] or i == len(st) - 1: break
        a += s['T']
    u = t - a; M = mood(st); tv = None
    cut = lambda j: 0 < j < len(st) and (st[j]['s'] == 'poem' or st[j]['s'] == 'skit' and st[j].get('k') not in ('x', 'n', 'ok') or st[j]['s'] == 'hq' and _hk(st[j]) not in ('wash', 'cool', 'asm', 'cw', 'cr'))   # النصايح: قطع سريع، والانتقال بس على «غلط» و«الصح»
    if i and u < TR and not cut(i): tv = u / TR if u > 0 else .001
    elif i < len(st) - 1 and s['T'] - u < TR and not cut(i + 1): tv = -(s['T'] - u) / TR
    c.set_source_rgb(.02, .05, .1); c.paint(); c.save(); c.save(); tv is not None and trans(c, M[3], tv, M[1]); z = 1 + .035 * u / s['T']; c.translate(540, 1050); c.scale(z, z) if s['s'] not in ('poem', 'esend') else None; c.translate(-540, -1050); SC[s['s']](c, u, s['T'], s); c.restore(); s['s'] not in ('hq', 'poem', 'esend') and lights(c, M, s, t, u); c.restore(); c.save()
    if s['s'] not in ('end', 'poem', 'esend'):
        g = cairo.LinearGradient(0, 0, 0, 760 if s['s'] not in ('chat', 'clip', 'skit', 'hq', 'offer', 'ring', 'vcall', 'grp', 'stop', 'ntf', 'rate', 'srch', 'bill', 'cin') else 330); g.add_color_stop_rgba(0, 0, .01, .04, .72); g.add_color_stop_rgba(.7, 0, .01, .04, .42); g.add_color_stop_rgba(1, 0, .01, .04, 0); c.set_source(g); c.rectangle(0, 0, W, 760 if s['s'] not in ('chat', 'clip', 'skit', 'hq', 'offer', 'ring', 'vcall', 'grp', 'stop', 'ntf', 'rate', 'srch', 'bill', 'cin') else 330); c.fill(); brandbar(c); s['s'] == 'hq' and (steps(c, st, i, u, s['T']), (hud_veg if s.get('vg') else hud)(c, u, s), s.get('ep') and not s.get('vg') and hud_cut(c, u, s['T'], s))
        if '_c' not in s: s['_c'] = Cap(s['ar'], s.get('en', ''), s['T'], s.get('v')); s['_c'].t = s.get('vt') or s['_c'].t
        if s['s'] in ('hq', 'offer', 'ring', 'vcall', 'stop'): popline(c, s, u)
        elif s['s'] in ('clip', 'skit'): pop(c, s, u)
        elif s['s'] not in ('chat', 'grp', 'ntf', 'rate', 'srch', 'bill', 'cin'): s['_c'].draw(c, u)
    if s['s'] in ('poem', 'esend'): c.restore(); tv is not None and trans2(c, 'flash', tv, M[2]); return sf
    wm = cached('wm', 1000, 1000, lambda k_: put(k_, surf(_wm()), 0, 0)); c.save(); c.translate(540 + 36 * math.sin(t * .5), 1090 + 50 * math.cos(t * .37)); c.rotate(-.12); put(c, wm, -500, -500, .05 if s['s'] in ('ring', 'vcall', 'stop', 'offer', 'grp', 'ntf', 'rate', 'srch', 'bill', 'cin') else .17 if s['s'] not in ('end', 'hq') else .08 if s['s'] in ('hq',) else .0); c.restore()
    c.restore(); tv is not None and trans2(c, M[3], tv, M[2] if calm(s) and M[3] != 'wipe' else M[1])
    if not i and u < .3: c.set_source_rgba(1, 1, 1, .8 * (1 - u / .3)); c.paint()
    return sf
def total(st): return sum(s['T'] for s in st)
# الصيغة المتوافقة مع كل المنصات والجوالات: من غير B-frames ولا edit list، مفتاح كل ثانيتين، ألوان bt709، صوت 48k
SAFEV = ['-vf', 'scale=out_color_matrix=bt709:out_range=tv,format=yuv420p', '-profile:v', 'high', '-level', '4.0', '-bf', '0', '-g', '60', '-flags', '+cgop', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-colorspace', 'bt709', '-color_range', 'tv']
def render(st, out, crf=21, preset='veryfast'):
    n = round(total(st) * FPS); p = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'bgra', '-s', f'{W}x{H}', '-r', str(FPS), '-i', '-', '-c:v', 'libx264', '-preset', preset, '-crf', str(crf), *SAFEV, '-threads', '1', '-movflags', '+faststart', '-use_editlist', '0', out + '.part.mp4'], stdin=subprocess.PIPE)
    sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H)
    for i in range(n): frame(st, i / FPS, sf); sf.flush(); p.stdin.write(sf.get_data())
    p.stdin.close()
    if p.wait() == 0: os.rename(out + '.part.mp4', out)

# ---------- الصوت ----------
def align(wav, lines, alt=False):
    """بيقسم التسجيل على الجمل: السكتات + طول كل جملة → [(بداية، نهاية)]"""
    e = subprocess.run(['ffmpeg', '-hide_banner', '-i', wav, '-af', 'silencedetect=n=-36dB:d=0.22', '-f', 'null', '-'], capture_output=True).stderr.decode()
    tot = float(subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', wav], capture_output=True).stdout.decode()); a = [float(x.split()[0]) for x in e.split('silence_start: ')[1:]]; b = [float(x.split()[0]) for x in e.split('silence_end: ')[1:]]
    if len(b) < len(a): b.append(tot)
    G = [(x, y) for x, y in zip(a, b)]; st = G[0][1] if G and G[0][0] < .06 else 0.; en = G[-1][0] if G and G[-1][1] > tot - .06 else tot; G = [g for g in G if g[0] > st + .2 and g[1] < en - .2]
    n = len(lines); m = n - 1; L = [len(x) + 5 for x in lines]; S = float(sum(L))
    if len(G) < m:
        if n > 12: raise RuntimeError(f'voice split {len(G)}<{m}')
        ex = []; q = 0
        for x in L[:-1]: q += x; ex.append(st + (en - st) * q / S)
        cut = [(x - .05, x + .05) for x in ex]
    else:   # أحسن تقسيم: مدة كل جملة قريبة من طولها، والسكتة الأطول أولى (بيشتغل لحوار واحد أو كذا حوار في تسجيل واحد)
        voiced = (en - st) - sum(sorted((b_ - a_ for a_, b_ in G), reverse=True)[:m]); rt = voiced / S
        seg = (lambda i, a_, b_: min(2.5, abs(math.log(max(.05, b_ - a_) / (L[i] * rt)))) ** 1.5 * 4 + (6 if b_ - a_ < .3 else 0)) if alt else (lambda i, a_, b_: min(4., abs((b_ - a_) - L[i] * rt) / (L[i] * rt)) * 1.6 + (6 if b_ - a_ < .3 else 0))
        pb = lambda k: -min(G[k][1] - G[k][0], 1.4) * 1.3
        B = [[9e9] * len(G) for _ in range(m)]; P = [[-1] * len(G) for _ in range(m)]
        for k in range(len(G)):
            if m: B[0][k] = seg(0, st, G[k][0]) + pb(k)
        for i in range(1, m):
            for k in range(i, len(G)):
                for z in range(max(i - 1, k - 14), k):
                    v = B[i - 1][z] + seg(i, G[z][1], G[k][0]) + pb(k)
                    if v < B[i][k]: B[i][k] = v; P[i][k] = z
        cut = []
        if m:
            k = min(range(len(G)), key=lambda z: B[m - 1][z] + seg(m, G[z][1], en))
            for i in range(m - 1, -1, -1): cut.append(G[k]); k = P[i][k]
        cut = cut[::-1]
    e0 = [st] + [g[1] for g in cut]; e1 = [g[0] for g in cut] + [en]; return list(zip(e0, e1))
SFX = {'call': [("anoisesrc=d=0.7:c=pink:a=0.5,highpass=f=300,lowpass=f=4000,afade=t=in:d=0.25,afade=t=out:st=0.3:d=0.4", 0, .5)], 'walk': 'steps', 'phone': [("sine=f=440:d=0.35,tremolo=f=22:d=0.8,afade=t=out:st=0.25:d=0.1", 0, .3), ("sine=f=480:d=0.35,tremolo=f=22:d=0.8,afade=t=out:st=0.25:d=0.1", 0, .3)], 'top': [("anoisesrc=d=1.2:c=pink:a=0.4,lowpass=f=900,afade=t=in:d=0.5,afade=t=out:st=0.6:d=0.6", 0, .5)], 'alert': [("sine=f=1180:d=0.5,afade=t=out:st=0.02:d=0.48", 0, .35), ("sine=f=1570:d=0.7,afade=t=out:st=0.02:d=0.68", .22, .3)], 'end': [("sine=f=1320:d=1.1,afade=t=out:st=0.05:d=1", .1, .3), ("sine=f=1760:d=1.2,afade=t=out:st=0.05:d=1.1", .3, .22)], 'cool': [("anoisesrc=d=3:c=pink:a=0.35,lowpass=f=1100,afade=t=in:d=0.8,afade=t=out:st=1.8:d=1.2", 0, .4), ("sine=f=1480:d=0.8,afade=t=out:st=0.03:d=0.77", .1, .22)]}
def fx(s):
    k = s['s']; T = s['T']
    if k == 'poem': return [("anoisesrc=d=0.45:c=pink:a=0.7,bandpass=f=2300:width_type=o:w=1.6,afade=t=in:d=0.12,afade=t=out:st=0.16:d=0.29", 0, .38)] + ([("aevalsrc='0.7*sin(2*PI*1200*t)*exp(-30*t)':s=44100:d=0.15", T - 3 + i * .5, .5) for i in range(6)] if s.get('q') else [])   # قلبة الصفحة بس
    if k == 'esend': return []
    if k == 'ring': return [(f"aevalsrc='(0.45*sin(2*PI*880*t)+0.3*sin(2*PI*1109*t))*(0.5+0.5*sin(2*PI*22*t))*between(mod(t,1.5),0,0.85)':s=44100:d={T:.2f}", 0, .34), (f"aevalsrc='0.5*sin(2*PI*72*t)*between(mod(t,1.5),0,0.85)':s=44100:d={T:.2f}", 0, .45)]
    if k == 'srch' and not s.get('ans'): return [("anoisesrc=d=0.03:c=white:a=0.6,highpass=f=1800,afade=t=out:d=0.03", .06 + i * .095, .5) for i in range(int(min(1.9, T * .55) / .095))] + [("sine=f=1175:d=0.09,afade=t=out:d=0.09", min(1.9, T * .55) * .45 + i * .32, .35) for i in range(len(s['sg']))]
    if k == 'srch': return [("aevalsrc='0.4*sin(2*PI*784*t)*exp(-7*t)+0.35*sin(2*PI*1175*max(0,t-0.12))*gt(t,0.12)*exp(-7*max(0,t-0.12))':s=44100:d=0.6", .02, .5)]
    if k == 'bill': return [("anoisesrc=d=0.5:c=white:a=0.5,highpass=f=900,tremolo=f=34:d=0.9", 0, .3)] + ([("aevalsrc='0.9*sin(2*PI*(130-70*t)*t)*exp(-12*t)':s=44100:d=0.4", .84, .9)] if s.get('stp') else [])
    if k == 'rate': return [(f"aevalsrc='0.5*sin(2*PI*{620 + i * 110}*t)*exp(-9*t)':s=44100:d=0.4", .45 + i * .2, .6) for i in range(s['st5'])] + ([("aevalsrc='0.6*sin(2*PI*(210-90*t)*t)*exp(-3*t)':s=44100:d=0.8", 1., .5)] if s['st5'] < 3 else [])
    if k == 'ntf': return [("aevalsrc='0.45*sin(2*PI*1318*t)*exp(-8*t)+0.35*sin(2*PI*1760*max(0,t-0.1))*gt(t,0.1)*exp(-8*max(0,t-0.1))':s=44100:d=0.6", .02, .6), ("aevalsrc='0.5*sin(2*PI*75*t)*lt(t,0.3)':s=44100:d=0.35", .02, .5)]
    if k == 'grp': return [("aevalsrc='0.5*sin(2*PI*(900+700*t)*t)*exp(-14*t)+0.3*sin(2*PI*1568*t)*exp(-9*t)':s=44100:d=0.45", .02, .55)]
    if k == 'vcall' and s.get('nwp'): return [("aevalsrc='0.4*sin(2*PI*660*t)*exp(-6*t)+0.4*sin(2*PI*990*max(0,t-0.14))*gt(t,0.14)*exp(-6*max(0,t-0.14))':s=44100:d=0.7", 0, .5)]
    if k == 'stop': return [("sine=f=1250:d=0.04,afade=t=out:d=0.04", i / 9, .3) for i in range(int(T * 9))] if s.get('go') else [("sine=f=880:d=0.12,afade=t=out:d=0.12", i * .5, .4) for i in range(int(T / .5))]
    if k == 'walk': return [("sine=f=88:d=0.1,afade=t=out:d=0.1", .15 + i * .505, .8) for i in range(int(T / .505))]
    if k == 'eq' and s.get('mode') != 'bad': return [(f"anoisesrc=d={T:.2f}:c=brown:a=0.6,lowpass=f=320,afade=t=in:d=1", 0, .3)]
    if k == 'hot' or (k in ('store', 'eq') and s.get('mode') == 'bad'):
        f = s.get('fault', 'drip')
        if f == 'noise': return [(f"anoisesrc=d={T:.2f}:c=brown:a=0.9,tremolo=f=17:d=0.9,lowpass=f=700", 0, .28)]
        if f == 'spark': return [("anoisesrc=d=0.18:c=white:a=0.7,highpass=f=2500,afade=t=out:d=0.18", i / 1.7, .5) for i in range(int(T * 1.7))]
        if f in ('drip',) or k == 'store': return [("sine=f=1650:d=0.07,afade=t=out:d=0.07", .2 + i * .5, .3) for i in range(int(T / .5))]
        return [(f"anoisesrc=d={T:.2f}:c=brown:a=0.5,lowpass=f=420", 0, .3)]
    if k == 'skit':
        q = s['n'].split('_')[0]; nz = lambda c_, f_, v, x='': (f"anoisesrc=d={T:.2f}:c={c_}:a=0.9,{f_}{x}", 0, v); boing = ("aevalsrc='0.6*sin(2*PI*(260+240*exp(-5*t)*sin(2*PI*9*t))*t)*exp(-5*t)':s=44100:d=0.7", .1, .4)
        r = {'ac-angry': [nz('brown', 'tremolo=f=17:d=0.9,lowpass=f=800', .34)], 'pillow': [nz('brown', 'tremolo=f=15:d=0.95,lowpass=f=1300', .34)], 'ac-cry': [nz('pink', 'lowpass=f=1600', .26)], 'umbrella': [nz('pink', 'highpass=f=900,lowpass=f=4200', .2)], 'buckets': [("sine=f=1650:d=0.07,afade=t=out:d=0.07", .1 + i * .34, .35) for i in range(int(T / .34))],
            'ac-sleep': [(f"anoisesrc=d={T:.2f}:c=brown:a=1,lowpass=f=420,tremolo=f=0.8:d=0.95", 0, .5)], 'hit': [("aevalsrc='0.9*sin(2*PI*(190-60*t)*t)*exp(-16*t)':s=44100:d=0.3", .15 + i * .52, .75) for i in range(int(T / .52))], 'ac-walk': [("sine=f=130:d=0.09,afade=t=out:d=0.09", i * .27, .6) for i in range(int(T / .27))], 'push': [("aevalsrc='0.8*sin(2*PI*85*t)*exp(-9*t)':s=44100:d=0.4", i * .4, .6) for i in range(int(T / .4))],
            'panel': [(f"aevalsrc='0.4*sin(2*PI*100*t)*gt(sin(2*PI*11*t),0.1)+0.25*sin(2*PI*3100*t)*gt(sin(2*PI*17*t),0.75)':s=44100:d={T:.2f}", 0, .4)], 'egg': [nz('white', 'highpass=f=3200,tremolo=f=22:d=0.7', .2)], 'perfume': [("anoisesrc=d=0.3:c=white:a=0.6,highpass=f=3500,afade=t=out:st=0.1:d=0.2", .2 + i * .55, .4) for i in range(int(T / .55))], 'laundry': [("aevalsrc='0.5*sin(2*PI*(500+900*t)*t)*exp(-12*t)':s=44100:d=0.3", i * .23, .3) for i in range(int(T / .23))],
            'sun': [nz('brown', 'lowpass=f=500,tremolo=f=5:d=0.4', .3)], 'mask': [nz('brown', 'lowpass=f=1100', .3)], 'door': [nz('brown', 'tremolo=f=19:d=0.9,lowpass=f=700', .3)], 'money': [nz('white', 'bandpass=f=3800:width_type=o:w=1.4,tremolo=f=13:d=0.95', .3)], 'comp-eyes': [nz('brown', 'tremolo=f=9:d=0.9,lowpass=f=520', .42)], 'cold-peng': [nz('white', 'highpass=f=5200,tremolo=f=9:d=0.9', .14)], 'frozen': [nz('pink', 'highpass=f=1500,tremolo=f=0.7:d=0.7', .24)], 'fridges': [(f"aevalsrc='0.9*sin(2*PI*70*t)*exp(-9*mod(t,0.4))':s=44100:d={T:.2f}", 0, .5)],
            'anchor': [("aevalsrc='(0.5*sin(2*PI*587*t)+0.3*sin(2*PI*880*t))*exp(-7*mod(t,0.18))':s=44100:d=0.7,afade=t=out:st=0.5:d=0.2", 0, .4)], 'judge': [("aevalsrc='0.95*sin(2*PI*(240-90*t)*t)*exp(-20*t)':s=44100:d=0.25", .05 + i * .28, .8) for i in range(3)], 'jail': [("aevalsrc='(0.5*sin(2*PI*310*t)+0.4*sin(2*PI*823*t))*exp(-6*t)':s=44100:d=0.7", .05, .45)], 'ring': [("aevalsrc='(0.6*sin(2*PI*1046*t)+0.4*sin(2*PI*1568*t))*exp(-3*t)':s=44100:d=1", 0, .4)] + [("aevalsrc='0.9*sin(2*PI*(150-50*t)*t)*exp(-18*t)':s=44100:d=0.25", .4 + i * .52, .6) for i in range(int(T / .52))], 'ko': [("aevalsrc='0.95*sin(2*PI*(110-40*t)*t)*exp(-7*t)':s=44100:d=0.7", .3, .85), ("aevalsrc='0.4*sin(2*PI*(1900+500*sin(2*PI*6*t))*t)*exp(-1.5*t)':s=44100:d=1.2", .6, .16)], 'champ': [nz('pink', 'bandpass=f=1400:width_type=o:w=2,tremolo=f=11:d=0.6', .4), ("sine=f=1046:d=0.2,afade=t=out:d=0.2", .05, .3), ("sine=f=1318:d=0.2,afade=t=out:d=0.2", .2, .3), ("sine=f=1568:d=0.6,afade=t=out:d=0.6", .35, .3)],
            'dustball': [nz('brown', 'lowpass=f=700,tremolo=f=4:d=0.8', .5)], 'chicken': [("aevalsrc='0.5*sin(2*PI*(620+260*sin(2*PI*5*t))*t)*exp(-9*mod(t,0.16))':s=44100:d=0.6", .05, .3)], 'cat-ac': [("aevalsrc='0.3*sin(2*PI*(520+180*sin(2*PI*1.4*t))*t)*exp(-2*t)':s=44100:d=0.8", .1, .22)], 'gym': [nz('brown', 'tremolo=f=9:d=0.9,lowpass=f=520', .3), ("aevalsrc='(0.5*sin(2*PI*410*t)+0.4*sin(2*PI*1190*t))*exp(-9*t)':s=44100:d=0.4", .5, .4)], 'wallet': [("anoisesrc=d=0.12:c=pink:a=0.8,lowpass=f=1500,afade=t=out:d=0.12", i * .2, .5) for i in range(int(T / .2))], 'king': [("sine=f=784:d=0.25,afade=t=out:d=0.25", .05, .28), ("sine=f=1046:d=0.6,afade=t=out:d=0.6", .28, .28)], 'icecream': [("sine=f=900:d=0.07,afade=t=out:d=0.07", .1 + i * .3, .35) for i in range(int(T / .3))], 'bed': [("sine=f=2100:d=0.03,afade=t=out:d=0.03", i * .5, .35) for i in range(int(T / .5))], 'show': [("aevalsrc='0.6*sin(2*PI*(500+1400*t)*t)*exp(-14*t)':s=44100:d=0.3", .02, .4)],
            'van': [nz('brown', 'lowpass=f=300,tremolo=f=11:d=0.5,afade=t=out:st=0.9:d=0.4', .6), ("sine=f=415:d=0.14,afade=t=out:d=0.14", 1.0, .35), ("sine=f=415:d=0.22,afade=t=out:d=0.22", 1.2, .35)], 'phonecall': [("aevalsrc='0.4*sin(2*PI*440*t)+0.4*sin(2*PI*480*t)':s=44100:d=0.6,afade=t=out:st=0.5:d=0.1", i * 1.0, .35) for i in range(int(T))], 'crowd': [nz('pink', 'bandpass=f=1300:width_type=o:w=2,tremolo=f=9:d=0.7', .5)], 'rocket': [nz('brown', 'lowpass=f=900', .7)], 'snowman': [nz('white', 'highpass=f=4200,tremolo=f=5:d=0.8', .12), boing], 'fishes': [("aevalsrc='0.5*sin(2*PI*(420+900*t)*t)*exp(-8*t)':s=44100:d=0.4", i * .38, .4) for i in range(int(T / .38))], 'camp': [nz('brown', 'highpass=f=500,tremolo=f=17:d=0.95', .3)], 'baby': [("aevalsrc='0.4*sin(2*PI*(880+220*sin(2*PI*4*t))*t)*exp(-3*t)':s=44100:d=0.6", .1, .25)],
            'card': [("sine=f=%d:d=0.14,afade=t=out:d=0.14" % f_, .05 + i * .1, .28) for i, f_ in enumerate((659, 784, 988, 1318))] + [("aevalsrc='0.4*sin(2*PI*(500+700*t)*t)*exp(-6*t)':s=44100:d=0.3", .5 + i * .22, .35) for i in range(3)], 'chase': [("sine=f=%d:d=0.08,afade=t=out:d=0.08" % (150 + 40 * (i % 2)), i * .16, .5) for i in range(int(T / .16))], 'gang': [nz('pink', 'bandpass=f=1000:width_type=o:w=2,tremolo=f=6:d=0.6', .35)], 'solo': [boing],
            'host': [("sine=f=%d:d=0.16,afade=t=out:d=0.16" % f_, .05 + i * .12, .28) for i, f_ in enumerate((523, 659, 784, 1046))], 'players': [(f"aevalsrc='0.3*sin(2*PI*110*t)*exp(-6*mod(t,0.5))+0.2*sin(2*PI*165*t)*exp(-6*mod(t+0.25,0.5))':s=44100:d={T:.2f}", 0, .5)], 'villain': [nz('brown', 'lowpass=f=520,tremolo=f=6:d=0.7', .55), ("aevalsrc='0.6*sin(2*PI*(90+30*sin(2*PI*7*t))*t)*exp(-1.6*t)':s=44100:d=1.2", .1, .6)], 'signal': [(f"aevalsrc='0.5*sin(2*PI*55*t)+0.3*sin(2*PI*82.5*t)':s=44100:d={T:.2f},afade=t=in:d=0.4", 0, .5)], 'fly': [nz('pink', 'bandpass=f=900:width_type=o:w=2', .4), ("sine=f=392:d=0.2,afade=t=out:d=0.2", 0, .35), ("sine=f=523:d=0.2,afade=t=out:d=0.2", .17, .35), ("sine=f=784:d=0.8,afade=t=out:d=0.8", .34, .35)], 'beam': [nz('white', 'highpass=f=2400,tremolo=f=13:d=0.5', .34)], 'cop': [("aevalsrc='0.5*sin(2*PI*98*t)*exp(-2.2*t)+0.3*sin(2*PI*196*t)*exp(-4*t)':s=44100:d=1.2", .05, .6)], 'lineup': [("aevalsrc='0.95*sin(2*PI*120*t)*exp(-16*t)':s=44100:d=0.3", .1 + i * .4, .6) for i in range(3)], 'interro': [(f"aevalsrc='0.3*sin(2*PI*50*t)*(0.7+0.3*sin(2*PI*1.2*t))':s=44100:d={T:.2f}", 0, .6)], 'patient': [("sine=f=990:d=0.09,afade=t=out:d=0.09", i * .62, .32) for i in range(int(T / .62))], 'xray': [("aevalsrc='0.4*sin(2*PI*(300+1500*t)*t)*exp(-3*t)':s=44100:d=0.7", .05, .35)], 'teacher': [("aevalsrc='0.9*sin(2*PI*700*t)*exp(-60*t)':s=44100:d=0.1", .1 + i * .22, .6) for i in range(3)], 'pot': [nz('brown', 'bandpass=f=300:width_type=o:w=1,tremolo=f=8:d=0.9', .7)], 'portal': [(f"aevalsrc='0.35*sin(2*PI*(220+120*sin(2*PI*0.9*t))*t)*(0.6+0.4*sin(2*PI*7*t))':s=44100:d={T:.2f}", 0, .4)], 'robot': [("aevalsrc='0.4*sin(2*PI*(700+300*floor(mod(t*12,4)))*t)':s=44100:d=0.5,afade=t=out:st=0.35:d=0.15", .05, .28), nz('pink', 'highpass=f=1200', .12)], 'grandpa': [boing],
            'dance': [("aevalsrc='0.9*sin(2*PI*(120-50*t)*t)*exp(-14*t)':s=44100:d=0.25", i * .4, .7) for i in range(int(T / .4))], 'reporter': [nz('pink', 'lowpass=f=1500', .15)], 'thermo': [(f"aevalsrc='0.35*sin(2*PI*(300+260*t)*t)':s=44100:d={T:.2f},afade=t=in:d=0.2", 0, .16)], 'meat-cry': [boing], 'camel': [boing], 'penguin': [boing], 'hug': [boing], 'screws': [("aevalsrc='(0.5*sin(2*PI*1523*t)+0.35*sin(2*PI*2187*t))*exp(-16*t)':s=44100:d=0.3", .2 + .17 * i, .4 - .03 * i) for i in range(8)]}.get(q, [])[:]
        if s.get('opt') and 'ans' not in s: r += [("aevalsrc='0.7*sin(2*PI*1200*t)*exp(-30*t)':s=44100:d=0.15", T - 3 + i * .5, .6) for i in range(6)]
        r += {'x': [("aevalsrc='0.55*sin(2*PI*147*t)+0.4*sin(2*PI*196*t)':s=44100:d=0.55,tremolo=f=22:d=0.6,afade=t=out:st=0.35:d=0.2", 0, .55)], 'n': [("aevalsrc='0.55*sin(2*PI*147*t)+0.4*sin(2*PI*196*t)':s=44100:d=0.55,tremolo=f=22:d=0.6,afade=t=out:st=0.35:d=0.2", 0, .55)], 'ok': [("sine=f=1046:d=0.3,afade=t=out:d=0.3", .1, .3), ("sine=f=1318:d=0.3,afade=t=out:d=0.3", .22, .3), ("sine=f=1568:d=0.7,afade=t=out:d=0.7", .34, .3)], None: []}.get(s.get('k'), [("aevalsrc='0.6*sin(2*PI*(500+1400*t)*t)*exp(-14*t)':s=44100:d=0.3", .02, .5)]); return r
    if k == 'hq':
        q = _fk(_hk(s)); m = T / 2.5; nz = lambda c_, f_, v, d0=0., d=None: (f"anoisesrc=d={d or T:.2f}:c={c_}:a=0.9,{f_},afade=t=in:d=0.08,afade=t=out:st={max(.05, (d or T) - .25):.2f}:d=0.25", d0, v); tk = lambda at, v=.5, f_=1523: (f"aevalsrc='(0.5*sin(2*PI*{f_}*t)+0.35*sin(2*PI*{f_ * 1.43:.0f}*t))*exp(-22*t)':s=44100:d=0.25", at, v); th = lambda at, v=.7: ("aevalsrc='0.9*sin(2*PI*(130-50*t)*t)*exp(-15*t)':s=44100:d=0.3", at, v); wh = lambda at, v=.4: ("anoisesrc=d=0.5:c=pink:a=0.8,bandpass=f=1000:width_type=o:w=2,afade=t=in:d=0.2,afade=t=out:st=0.24:d=0.26", at, v); ding = lambda at: [("sine=f=%d:d=0.6,afade=t=out:d=0.6" % f_, at + j * .11, .26) for j, f_ in enumerate((1046, 1318, 1568))]
        n_ = 6
        return {'hot': [nz('brown', 'lowpass=f=520,tremolo=f=5:d=0.4', .34)] + [("sine=f=940:d=0.12,afade=t=out:d=0.12", .1 + i * .62, .2) for i in range(int(T / .62))], 'drip': [("sine=f=1650:d=0.07,afade=t=out:d=0.07", .12 + i * .31, .36) for i in range(int(T / .31))], 'noise': [nz('brown', 'tremolo=f=17:d=0.95,lowpass=f=900', .5)], 'smell': [nz('pink', 'lowpass=f=800,tremolo=f=2:d=0.5', .2)], 'dust': [nz('brown', 'lowpass=f=900,tremolo=f=3:d=0.5', .4)],
            'power': [(f"aevalsrc='0.4*sin(2*PI*100*t)*gt(sin(2*PI*13*t),0.1)+0.3*sin(2*PI*3100*t)*gt(sin(2*PI*21*t),0.6)':s=44100:d={.45 * m:.2f}", x_ * m, .55) for x_ in (0, 1.4)], 'dirty': [nz('brown', 'lowpass=f=260', .4)], 'wash': [nz('white', 'highpass=f=1500,lowpass=f=8200', .30, 0, T * .88), nz('pink', 'lowpass=f=1400', .3, 0, T * .9)] + ding(T * .82), 'scan': [("aevalsrc='0.4*sin(2*PI*(700+500*t)*t)*exp(-3*t)':s=44100:d=0.5", 0, .22)] + [("sine=f=1760:d=0.05,afade=t=out:d=0.05", T * (.25 + .25 * i), .28) for i in range(3)],
            'open': [wh(0)] + [tk((.12 + .11 * i) * T, .34, 1300 + 130 * i) for i in range(n_)], 'build': [tk((.30 + .085 * i) * T, .34, 1900 - 120 * i) for i in range(n_)] + [th(.86 * T, .8)] + ding(.88 * T), 'gauge': [nz('white', 'highpass=f=5200', .10), tk(.1, .4, 900), tk(.8 * T, .4, 1200)], 'pipe': [nz('pink', 'bandpass=f=700:width_type=o:w=1.5', .2, 0, T * .5), tk(.42 * T, .4), tk(.5 * T, .4, 1300), th(.97 * T - .1, .6)], 'asm': [th((.12 + .13 * i) * T, .6) for i in range(6)], 'cool': [nz('pink', 'highpass=f=500,lowpass=f=3200', .22)] + ding(.05), 'hero': [wh(0, .5)], 'cwh': [wh(0, .45), nz('pink', 'highpass=f=500,lowpass=f=2600', .14)], 'cb': [wh(0, .34), th(.36 * T, .75), tk(.40 * T, .34), ('sine=f=1320:d=0.16,afade=t=out:d=0.16', .5 * T, .16)], 'cp': [wh(0, .26), tk(.16 * T, .34, 1700)], 'gas': [nz('white', 'highpass=f=4200', .30), ('sine=f=880:d=0.12,afade=t=out:d=0.12', .2, .2), ('sine=f=880:d=0.12,afade=t=out:d=0.12', .7, .2)], 'done': [wh(0, .26)] + ding(.45 * T), 'tech': [("aevalsrc='0.5*sin(2*PI*(500+1200*t)*t)*exp(-14*t)':s=44100:d=0.3", .02, .4)]}.get(q, [])
    if k == 'clip':
        x = s['tpl'].split('-')[1]; i = s['i']
        if i == 5: return [("aevalsrc='0.8*sin(2*PI*(150-90*t)*t)*exp(-6*t)':s=44100:d=0.6", .12, .7), ("sine=f=1046:d=0.3,afade=t=out:d=0.3", .5, .28), ("sine=f=1318:d=0.3,afade=t=out:d=0.3", .62, .28), ("sine=f=1568:d=0.7,afade=t=out:d=0.7", .74, .28)]
        v = .16 + .11 * i; base = {'water': f"anoisesrc=d={T:.2f}:c=pink:a=0.8,lowpass=f={900 + i * 500}", 'ice': f"anoisesrc=d={T:.2f}:c=white:a=0.5,highpass=f=5200,tremolo=f=9:d=0.9", 'dust': f"anoisesrc=d={T:.2f}:c=brown:a=0.9,lowpass=f={500 + i * 160}", 'bills': f"anoisesrc=d={T:.2f}:c=white:a=0.5,bandpass=f=3800:width_type=o:w=1.4,tremolo=f=13:d=0.95",
            'heat': f"anoisesrc=d={T:.2f}:c=brown:a=0.9,lowpass=f={400 + i * 220},tremolo=f=5:d=0.4", 'coil': f"anoisesrc=d={T:.2f}:c=pink:a=0.6,highpass=f=2600,tremolo=f=6:d=0.7", 'smell': f"aevalsrc='0.35*sin(2*PI*(190+14*sin(2*PI*7*t))*t)*(0.6+0.4*sin(2*PI*1.3*t))':s=44100:d={T:.2f}", 'spoil': f"aevalsrc='0.35*sin(2*PI*(210+18*sin(2*PI*6*t))*t)*(0.6+0.4*sin(2*PI*1.1*t))':s=44100:d={T:.2f}",
            'noise': f"anoisesrc=d={T:.2f}:c=brown:a=1,tremolo=f=15:d=0.95,lowpass=f={600 + i * 350}", 'comp': f"anoisesrc=d={T:.2f}:c=brown:a=1,tremolo=f=9:d=0.9,lowpass=f={350 + i * 180}", 'power': f"aevalsrc='0.4*sin(2*PI*100*t)*gt(sin(2*PI*11*t),0.1)+0.25*sin(2*PI*3100*t)*gt(sin(2*PI*17*t),0.75)':s=44100:d={T:.2f}", 'fridge': f"aevalsrc='0.9*sin(2*PI*70*t)*exp(-9*mod(t,0.55))':s=44100:d={T:.2f}", 'move': f"aevalsrc='0.8*sin(2*PI*95*t)*exp(-12*mod(t,0.42))':s=44100:d={T:.2f}"}[x]; r = [(base, 0, v)]
        if s.get('chip'): r.append(("aevalsrc='0.6*sin(2*PI*(500+1400*t)*t)*exp(-14*t)':s=44100:d=0.3", .05, .5))
        if i in (3, 4): r.append(("aevalsrc='0.5*sin(2*PI*(700+160*sin(2*PI*3*t))*t)':s=44100:d=1.4,afade=t=out:st=0.9:d=0.5", .1, .10))
        return r
    if k == 'spot': return [("anoisesrc=d=0.6:c=pink:a=0.7,bandpass=f=900:width_type=o:w=2,afade=t=in:d=0.3,afade=t=out:st=0.32:d=0.28", 0, .4), ("sine=f=1175:d=0.5,afade=t=out:st=0.03:d=0.47", .35, .28)]
    if k == 'wise': return [(f"aevalsrc='0.25*sin(2*PI*4100*t)*gt(sin(2*PI*17*t),0.2)*gt(sin(2*PI*0.8*t),0.1)':s=44100:d={T:.2f}", 0, .16), (f"anoisesrc=d={T:.2f}:c=pink:a=0.3,lowpass=f=700,afade=t=in:d=0.6", 0, .22)]
    if k == 'chat': return [("aevalsrc='0.5*sin(2*PI*(1100+700*t)*t)*exp(-22*t)':s=44100:d=0.25", .02, .6)]
    if k == 'face': return [(f"anoisesrc=d={T:.2f}:c=pink:a=0.35,lowpass=f=1300,afade=t=in:d=0.5", 0, .25)] if s.get('mode') == 'ok' else [(f"anoisesrc=d={T:.2f}:c=brown:a=0.9,tremolo=f=13:d=0.8,lowpass=f=600", 0, .25)]
    if k == 'sign': return [("sine=f=880:d=0.25,afade=t=out:st=0.02:d=0.23", 0, .3), ("sine=f=1320:d=0.35,afade=t=out:st=0.02:d=0.33", .12, .28)]
    if k == 'judge': return {'q': [("sine=f=620:d=0.2,afade=t=out:d=0.2", 0, .3), ("sine=f=830:d=0.3,afade=t=out:d=0.3", .2, .3)], 'no': [("sine=f=196:d=0.5,tremolo=f=18:d=0.6,afade=t=out:st=0.2:d=0.3", .1, .5)], 'yes': [("sine=f=1046:d=0.3,afade=t=out:d=0.3", .1, .3), ("sine=f=1568:d=0.6,afade=t=out:d=0.6", .26, .3)]}[s.get('mode', 'q')]
    if k == 'ba': return [("anoisesrc=d=1.4:c=pink:a=0.45,lowpass=f=1600,afade=t=in:d=0.6,afade=t=out:st=0.7:d=0.7", 0, .45), ("sine=f=1480:d=0.8,afade=t=out:st=0.03:d=0.77", 1.3, .22)]
    if k == 'van': return [(f"anoisesrc=d={T:.2f}:c=brown:a=0.9,lowpass=f=240,tremolo=f=11:d=0.4,afade=t=in:d=0.5", 0, .4)]
    if k == 'filter': return [(f"anoisesrc=d={T:.2f}:c=white:a=0.4,bandpass=f=2700:width_type=o:w=2,afade=t=in:d=0.4,afade=t=out:st={T - .8:.2f}:d=0.7", 0, .24)]
    if k == 'fix': return [(f"anoisesrc=d={max(1, T - .6):.2f}:c=white:a=0.4,bandpass=f=3200:width_type=o:w=2,afade=t=in:d=0.4", .5, .2)] if s.get('mode') == 'wash' else [("anoisesrc=d=0.09:c=white:a=0.6,bandpass=f=2600:width_type=o:w=1", .6 + i * .32, .3) for i in range(int((T - 1) / .32))]
    if k in ('store', 'roof'): return [(f"anoisesrc=d={T:.2f}:c=brown:a=0.6,lowpass=f=300,afade=t=in:d=1", 0, .3)]
    v = SFX.get(k, []); return v if isinstance(v, list) else []
def words(pcm, a, b, ar):
    """بداية كل كلمة من طاقة الصوت نفسه: الكلمات بتتوزع على وقت الكلام الفعلي، والوقفة «..» على أقرب سكتة حقيقية"""
    import array
    h = SR // 100; x = array.array('h', pcm[int(a * SR) * 2:int(b * SR) * 2]); n = len(x) // h; ws = ar.split()
    if n < 12 or len(ws) < 2: return None
    e = [math.sqrt(sum(v * v for v in x[i * h:(i + 1) * h:4]) / (h / 4)) for i in range(n)]; e = [max(e[max(0, i - 1):i + 2]) for i in range(n)]; th = .09 * sorted(e)[int(n * .92)]; on = [v > th for v in e]; cum = [0]
    for v in on: cum.append(cum[-1] + v)
    tot = cum[-1] or 1; gaps = []; i = 0
    while i < n:
        if not on[i]:
            j = i
            while j < n and not on[j]: j += 1
            if j - i >= 7 and i > 4 and j < n - 4: gaps.append((i, j))
            i = j
        else: i += 1
    wt = [len(w.strip('.!؟،?')) + 1.6 for w in ws]; S_ = sum(wt); br = [i + 1 for i, w in enumerate(ws[:-1]) if w[-1] in '.؟!،?']; pts = [(0, 0)]; lo = 0
    for k in br:   # كل وقفة مكتوبة على السكتة المناسبة
        f = sum(wt[:k]) / S_; c_ = [(abs(cum[p] / tot - f) * 3 - min(.6, (q - p) / 100) * .7, q) for p, q in gaps if p > lo and abs(cum[p] / tot - f) < .24]
        if c_: q = min(c_)[1]; pts.append((k, q)); lo = q
    pts.append((len(ws), n)); out = []
    for (k0, f0), (k1, f1) in zip(pts, pts[1:]):
        z = cum[f1] - cum[f0] or 1; w = sum(wt[k0:k1]); acc = 0
        for k in range(k0, k1):
            g = cum[f0] + z * acc / w; f = f0
            while f < f1 - 1 and (cum[f + 1] <= g or not on[f]): f += 1
            out.append(f0 / 100 if k == k0 else f / 100); acc += wt[k]
    for i in range(1, len(out)): out[i] = max(out[i], out[i - 1] + .06)
    return [round(.17 + v, 3) for v in out] + [round(.19 + b - a, 3)]
def prep(st, wav=None, vl=None, vo=0):
    """توقيت كل مشهد من الصوت. بيرجع أماكن قص الصوت"""
    if not wav: 
        for s in st: s.setdefault('T', max(3.6, .36 * len(s['ar'].split()) + 1.6) if s['s'] != 'end' else 5)
        return None
    A = align(wav, vl)[vo:vo + len(st)] if vl else align(wav, [s['ar'] for s in st])
    if vl:   # تأكد إن مدة كل جملة منطقية لطولها، وإلا جرّب التقسيم التاني، وإلا الفيديو ما يطلعش
        def bad(A): r = sorted((b - a) / (len(s['ar']) + 5) for s, (a, b) in zip(st, A)); m_ = r[len(r) // 2]; return r[0] < m_ * .4 or r[-1] > m_ * 2.4
        if bad(A): A = align(wav, vl, True)[vo:vo + len(st)]
        if bad(A): raise RuntimeError('voice split bad ' + str([round(b - a, 1) for a, b in A]))
    for s, (a, b) in zip(st, A): s['v'] = b - a; s['T'] = max(5. if s['s'] == 'end' else 2.9 if s['s'] == 'clip' and s['i'] in (3, 5) else 2.3 if s['s'] == 'clip' else 3.4 if s.get('card') or s.get('num') or s['s'] == 'offer' else 1.7 if s['s'] == 'skit' else 2.1 if s['s'] == 'hq' else 2.6, b - a + (.34 if s['s'] in ('skit', 'hq') else .62) + s.get('xt', 0))
    for s in st:
        if s.get('opt') and 'ans' not in s: s['T'] = max(4.6, s['v'] + 3.3)   # وقت للتفكير
    pcm = _pcm(['-i', wav], None, 1.5)
    for s, (a, b) in zip(st, A):
        s['T'] = math.ceil(s['T'] * FPS - 1e-6) / FPS   # القطع على فريم كامل
        if s.get('vg') or s['s'] in ('ring', 'vcall', 'esend'): s['env'] = env(pcm, a, b)
        try: s['vt'] = words(pcm, a, b, s['ar'])
        except Exception as e: print('words', repr(e)[:80], flush=True)
    return A
SR = 44100
def _add(a, b):
    try:
        import audioop; return audioop.add(a, b, 2)
    except ImportError:
        import array; x, y = array.array('h', a), array.array('h', b); return array.array('h', [max(-32768, min(32767, p + q)) for p, q in zip(x, y)]).tobytes()
def _pcm(args, dur, vol, key=None):
    """أي مصدر صوت → PCM مونو 44100. كل مؤثر لوحده وبحد زمني، ولو فشل بنكمل من غيره (الفلتر الكبير الواحد كان بيعلّق على السيرفر)"""
    k = 'pcm' + repr((args, dur, vol))
    if k not in _C:
        try: r = subprocess.run(['ffmpeg', '-nostdin', '-loglevel', 'error'] + (['-t', f'{dur:.3f}'] if dur else []) + args + ['-af', f'volume={vol:.3f}', '-ac', '1', '-ar', str(SR), '-f', 's16le'] + (['-t', f'{dur:.3f}'] if dur else []) + ['-'], capture_output=True, timeout=40).stdout
        except subprocess.TimeoutExpired: print('sfx skip', str(args)[:120], flush=True); r = b''
        _C[k] = r[:len(r) // 2 * 2]
    return _C[k]
def _dur(sp):
    import re; m = re.search(r'(?:anoisesrc=d|:d)=([0-9.]+)', sp); return float(m.group(1)) if m else 1.
def track(st, wav, nasheed, A):
    T = total(st); N = int(T * SR); buf = bytearray(N * 2); vb = bytearray(N * 2)
    def at_(pcm, t, buf=buf):
        i = max(0, int(t * SR)) * 2; n = min(len(pcm), len(buf) - i)
        if n > 0: buf[i:i + n] = _add(bytes(buf[i:i + n]), pcm[:n])
    t0 = 0; v = _pcm(['-i', wav], None, 1.5) if A else b''
    for i, s in enumerate(st):
        if A: a, b = A[i]; at_(v[max(0, int((a - .04) * SR)) * 2:int((b + .1) * SR) * 2], t0 + .15, vb)
        for sp, d, vol in fx(s): at_(_pcm(['-f', 'lavfi', '-i', sp], _dur(sp), vol * (.8 if A else .5)), t0 + d)
        t0 += s['T']
    for sp, d, vol in beat(st, bool(A)): at_(_pcm(['-f', 'lavfi', '-i', sp], _dur(sp), vol), d)
    if nasheed and not A: at_(_pcm(['-stream_loop', '-1', '-i', nasheed], T, .9), 0)
    return bytes(buf), bytes(vb)
def make(st, out, wav=None, nasheed=None, vl=None, vo=0, crf=None):
    A = prep(st, wav, vl, vo); tmp = out + '.v.mp4'; render(st, tmp, crf or 26 if crf or any(x in 'KBSMWGFRLD' for s in st for x in s.get('vg', '')[:1]) else 22); T = total(st); w = out + '.pcm'; w2 = out + '.v.pcm'; fxs, vo_ = track(st, wav, nasheed, A); open(w, 'wb').write(fxs); open(w2, 'wb').write(vo_); raw = ['-f', 's16le', '-ar', str(SR), '-ac', '1', '-i']
    fc = '[2:a]highpass=f=85,equalizer=f=3000:t=q:w=1:g=2.5,acompressor=threshold=-20dB:ratio=3:attack=8:release=140:makeup=2,asplit=2[v][k];[1:a][k]sidechaincompress=threshold=0.02:ratio=9:attack=15:release=320[b];[b][v]amix=inputs=2:normalize=0,' if A else '[1:a]'
    r = subprocess.run(['ffmpeg', '-nostdin', '-y', '-loglevel', 'error', '-i', tmp] + raw + [w] + raw + [w2] + ['-filter_complex', fc + 'loudnorm=I=-14:TP=-1.5:LRA=9,aresample=48000[a]', '-map', '0:v', '-map', '[a]', '-c:v', 'copy', '-ac', '2', '-c:a', 'aac', '-b:a', '160k', '-movflags', '+faststart', '-use_editlist', '0', '-t', f'{T:.3f}', out], capture_output=True, timeout=150)
    if r.returncode: raise RuntimeError('mix ' + r.stderr.decode()[-300:])
    q = [float(x) for x in subprocess.run(['ffprobe', '-v', 'error', '-show_entries', 'stream=duration', '-of', 'csv=p=0', out], capture_output=True, text=True).stdout.split()]
    if len(q) == 2 and abs(q[0] - q[1]) > .15: raise RuntimeError(f'sync {q}')   # الصوت والصورة لازم نفس الطول
    os.remove(tmp); os.remove(w); os.remove(w2); return T
# ---------- صورة «المشكلة والحل» ----------
def shot(s, u, box_):
    sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf); SC[s['s']](c, u, s.get('T', 4), s); sf.flush(); return Image.frombuffer('RGBA', (W, H), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGB').crop(box_)
def _still(o, u):
    sf = cairo.ImageSurface(cairo.FORMAT_ARGB32, W, H); c = cairo.Context(sf)
    if o.get('vg'): sc_veg(c, .3, 9, {k: v for k, v in o.items() if k not in ('ti', 'tg', 'nw')})
    elif o['s'] == 'hq': _hq(c, o['n'], u)
    else: put(c, Clip.at('sk-' + o['n'], int(u * (CN - 1))), 0, 0)
    sf.flush(); return Image.frombuffer('RGBA', (W, H), bytes(sf.get_data()), 'raw', 'BGRA', 0, 1).convert('RGB')
def _fit(d, x, z, w, lines=2):
    """سطر أو سطرين متوازنين"""
    if D.tw(x, D.F(9, z)) <= w: return [x], z
    ws = x.split(); L = [x]
    if lines > 1 and len(ws) > 2: k = min(range(1, len(ws)), key=lambda k: abs(D.tw(' '.join(ws[:k]), D.F(9, z)) - D.tw(' '.join(ws[k:]), D.F(9, z)))); L = [' '.join(ws[:k]), ' '.join(ws[k:])]
    while max(D.tw(q, D.F(9, z)) for q in L) > w: z -= 2
    return L, z
def cover(st):
    """غلاف سينمائي: لقطة كاملة + عنوان كبير + دايرة النتيجة + الأرقام"""
    hq = st[0]['s'] == 'hq'; Z = [s for s in st if s['s'] in ('hq', 'skit')]; PW, PH = W, 1350
    if hq: pr = {'غسيل': ('wash',), 'تركيب': ('build', 'asm', 'pipe'), 'تأسيس': ('pipe', 'asm', 'build')}; sv, un = st[0]['ti']; w_ = next((v for k, v in pr.items() if sv.startswith(k)), ('hot', 'drip', 'noise', 'power', 'dust', 'smell', 'open')); ct = None if st[0].get('vg') else st[0].get('ep'); m = max(Z[:-2], key=lambda s: (s['vg'].count('+'), 's' in s['vg'].replace('*', '')[1:2], 'w' in s['vg'])) if st[0].get('vg') else next((s for s in Z if _hk(s) == 'cx'), Z[0]) if ct else next((s for x in w_ for s in Z if _hk(s) == x), Z[0]); ok = Z[0] if ct else Z[-1]; sv = 'من جوّا' if ct else sv; im = _still(m, .985 if ct else .34 if _hk(m) == 'build' else .62); hook = st[0]['ar']
    else: m = next((s for s in Z if s.get('k') in ('1', 'v', 'w', 'x')), Z[1]); ok = next((s for s in Z[::-1] if s.get('k') == 'ok'), Z[-1]); im = _still(m, .5); sv, un = Z[0]['ar'], st[0].get('pl', 'نصيحة غبية'); hook = ok['ar']
    in_ = _still(ok, .5); of = (170 if st[0].get('ep') else 210) if hq else -190; bg = im.crop((0, 0, W, 2)).resize((W, PH)); bg.paste(im.crop((0, max(0, of), W, PH + of)), (0, max(0, -of))); im = bg.convert('RGBA'); g = Image.new('L', (1, PH)); g.putdata([int(255 * max(.80 * (1 - y / 520) if y < 520 else 0, .94 * min(1, (y - 760) / 260) if y > 760 else 0)) for y in range(PH)]); dk = Image.new('RGBA', (PW, PH), (3, 16, 38, 255)); dk.putalpha(g.resize((PW, PH))); im.alpha_composite(dk); im.alpha_composite(_brand(), (0, 14)); d = ImageDraw.Draw(im)
    L, z = _fit(d, sv, 150 if hq else 92, PW - 90, 1 if hq else 2); y = 205 if len(L) == 1 else 180
    for i, x in enumerate(L): d.text((PW // 2, y + i * z * 1.15), x, font=D.F(9, z), fill=(255, 214, 72), anchor='mm', direction='rtl', stroke_width=8, stroke_fill=(3, 14, 34))
    y += (len(L) - 1) * z * 1.15 + z * .62 + 62; f = D.F(9, 64 if hq else 50); n = D.tw(un, f) + 90; d.rounded_rectangle((PW / 2 - n / 2, y - 48, PW / 2 + n / 2, y + 48), 48, fill=(255, 255, 255)); d.text((PW / 2, y - 3), un, font=f, fill=(8, 60, 120), anchor='mm', direction='rtl')
    q = 300; cr = in_.crop((90, 330, 990, 1230)).resize((q, q), Image.LANCZOS); mk = Image.new('L', (q * 2, q * 2), 0); ImageDraw.Draw(mk).ellipse((0, 0, q * 2, q * 2), fill=255); X, Y = 40, 830; d.ellipse((X - 10, Y - 10, X + q + 10, Y + q + 10), fill=(22, 163, 74)); im.paste(cr, (X, Y), mk.resize((q, q))); d.rounded_rectangle((X + 18, Y + q - 40, X + q - 18, Y + q + 28), 34, fill=(22, 163, 74)); d.text((X + q / 2, Y + q - 9), (st[0]['ep'] if st[0].get('ep') else 'النتيجة') if hq else 'الصح', font=D.F(9, 44), fill=(255, 255, 255), anchor='mm', direction='rtl')
    L, z = _fit(d, hook, 66, PW - 480); [d.text((PW - 50, 985 + (i - (len(L) - 1) / 2) * z * 1.35), x, font=D.F(9, z), fill=(255, 255, 255), anchor='rm', direction='rtl', stroke_width=4, stroke_fill=(3, 14, 34)) for i, x in enumerate(L)]
    d.rounded_rectangle((30, 1200, PW - 30, 1318), 58, fill=(249, 115, 22)); d.text((PW // 2 + 40, 1256), '0549423050  •  0536554731', font=D.F(9, 58), fill=(255, 255, 255), anchor='mm'); im.alpha_composite(D.emo('phone', 70), (66, 1224)); b = __import__('io').BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=92); return b.getvalue()
POEM = None
def poster(st):
    if st[0]['s'] == 'poem': return POEM.poster(st)
    if st[0]['s'] in ('ring', 'grp', 'stop', 'ntf', 'rate', 'srch', 'bill', 'cin'): return alt_poster(st)
    if any(s['s'] == 'offer' for s in st): return offer_poster(st)
    if st[0]['s'] in ('hq', 'skit'): return cover(st)
    if any(s['s'] == 'skit' for s in st): z_ = [s for s in st if s['s'] == 'skit']; b_ = next((s for s in z_ if s.get('k') == '1'), None) or next((s for s in z_ if s.get('k') in ('v', 'w', 'x')), z_[1]); o_ = next(s for s in z_[::-1] if s['n'].startswith(('tech-ac', 'cold-ok', 'champ'))) if any(s['n'].startswith(('tech-ac', 'cold-ok', 'champ')) for s in z_) else z_[-1]; st = [dict(st[0], s='clip', tpl='', i=0)] + [dict(b_, s='clip', i=3, skit=1), dict(o_, s='clip', i=5, skit=1), dict(b_, s='clip', i=3, skit=1), dict(b_, s='clip', i=3, skit=1), dict(o_, s='clip', i=5, skit=1), st[-1]]
    K_ = [s for s in st if s['s'] == 'clip']; J = next((s for s in st if s['s'] == 'judge' and s['mode'] == 'no'), None); G_ = [s for s in st if s['s'] == 'sign']
    bad = J or (K_[3] if K_ else None) or (G_[0] if G_ else None) or next((s for s in st if s['s'] == 'hot' or s.get('mode') == 'bad'), None) or st[0]; q0 = next((s for s in st if s.get('w') == 'c'), bad); ok = next((s for s in st if s['s'] == 'judge' and s['mode'] == 'yes'), None) or (K_[5] if K_ else None) or (G_[1] if len(G_) > 1 else None) or next((s for s in st[::-1] if s['s'] in ('cool', 'store', 'ba') or (s['s'] in ('eq', 'face') and s.get('mode') == 'ok')), st[-2]); tip = next((s for s in st if s['s'] == 'alert'), None) or (dict(ar=st[0]['tip'], mode='tip') if st[0].get('tip') else None); LB = (st[0].get('pl', 'نصيحة غبية'), 'الصح') if st[1].get('skit') else ('الغلط', 'الصح') if J else ('علامة ١', 'علامة ٢') if G_ else ('لو أجّلت', 'مع أكسجين') if K_ else ('المشكلة', 'الحل'); ok = dict(ok, s='cool') if ok['s'] == 'ba' else ok
    PW, PH = W, 1350; im = Image.new('RGB', (PW, PH)); g = Image.new('L', (1, 256)); g.putdata(range(256)); im.paste((5, 22, 48), (0, 0, PW, PH)); im.paste((14, 92, 146), (0, 0), g.resize((PW, PH))); im = im.convert('RGBA'); im.alpha_composite(_brand(), (0, 6)); d = ImageDraw.Draw(im)
    z = 78; q = '«' + (bad if bad['s'] == 'call' else (bad if bad.get('w') == 'c' else q0))['ar'] + '»'
    while D.tw(q, D.F(9, z)) > PW - 80 and z > 46: z -= 2
    ws = q.split(); ls = [q]
    if z <= 54: k = min(range(1, len(ws)), key=lambda k: abs(D.tw(' '.join(ws[:k]), D.F(9, 60)) - D.tw(' '.join(ws[k:]), D.F(9, 60)))); ls = [' '.join(ws[:k]), ' '.join(ws[k:])]; z = 62
    for i, x in enumerate(ls):
        zz = z
        while D.tw(x, D.F(9, zz)) > PW - 80: zz -= 2
        d.text((PW // 2, (205 if len(ls) == 1 else 158) + i * 78), x, font=D.F(9, zz), fill=(255, 214, 72), anchor='mm', direction='rtl', stroke_width=5, stroke_fill=(4, 12, 28))
    pw, ph, y = 500, 610, 330
    for s, u, x, lb, col in ((bad, 1.9, PW - 30 - pw, LB[0], (220, 38, 38)), (ok, 2.6, 30, LB[1], (22, 163, 74))):
        p = (shot(dict(s, s='skit' if s.get('skit') else 'clip', chip=None, k=None, z=0, T=4), 3.4, (60, 460, 1040, 1656)) if K_ else shot(s, u, (60, 540, 1040, 1736) if G_ else (60, 600, 1040, 1796))).resize((pw, ph), Image.LANCZOS); m = Image.new('L', (pw * 2, ph * 2), 0); ImageDraw.Draw(m).rounded_rectangle((0, 0, pw * 2, ph * 2), 80, fill=255); im.paste(p, (x, y), m.resize((pw, ph))); d.rounded_rectangle((x, y, x + pw, y + ph), 40, outline=col, width=9); d.rounded_rectangle((x + pw // 2 - 125, y - 34, x + pw // 2 + 125, y + 40), 37, fill=col if not G_ else (249, 115, 22)); d.text((x + pw // 2, y + 1), lb, font=D.F(9, 44 if len(lb) < 9 else 38), fill=(255, 255, 255), anchor='mm', direction='rtl')
    if tip:
        al = tip.get('mode') == 'alert'; d.rounded_rectangle((30, 966, PW - 30, 1150), 36, fill=(255, 255, 255)); d.rounded_rectangle((PW - 300, 940, PW - 60, 1000), 30, fill=(220, 38, 38) if al else (13, 148, 136)); d.text((PW - 180, 968), 'تنبيه' if al else 'نصيحة الفني', font=D.F(9, 36), fill=(255, 255, 255), anchor='mm', direction='rtl'); x = tip['ar']; zz = 50
        while D.tw(x, D.F(9, zz)) > PW - 120 and zz > 40: zz -= 2
        ws = x.split(); ls = [x]
        if D.tw(x, D.F(9, zz)) > PW - 120: k = min(range(1, len(ws)), key=lambda k: abs(D.tw(' '.join(ws[:k]), D.F(9, 40)) - D.tw(' '.join(ws[k:]), D.F(9, 40)))); ls = [' '.join(ws[:k]), ' '.join(ws[k:])]; zz = 46
        for i, x in enumerate(ls): d.text((PW // 2, (1076 if len(ls) == 1 else 1044) + i * 62), x, font=D.F(9, zz), fill=(12, 35, 64), anchor='mm', direction='rtl')
    d.rounded_rectangle((30, 1182, PW - 30, 1300), 58, fill=(249, 115, 22)); d.text((PW // 2 + 40, 1238), '0549423050  •  0536554731', font=D.F(9, 58), fill=(255, 255, 255), anchor='mm'); im.alpha_composite(D.emo('phone', 70), (66, 1206))
    w = _wm().resize((760, 760), Image.LANCZOS); w.putalpha(w.getchannel('A').point(lambda v: int(v * .13))); im.alpha_composite(w, (160, 300)); b = __import__('io').BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=90); return b.getvalue()
if __name__ != '__main__':
    import sys as _sys; _sys.modules.setdefault('story', _sys.modules[__name__])
    try: import poem as POEM
    except Exception as e: print('poem', repr(e)[:200], flush=True)
