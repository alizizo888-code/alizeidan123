# Oxygen «motion card» designs: post image (1080x1350) + reel (1080x1920, 15s) from one library photo.
# Style: dark navy, teal + coral accents, pill tag, two-tone Arabic headline, rounded cards (like the ClimaOps reel Ali sent 2026-12-21).
import io, os, math, subprocess
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps

NAVY0, NAVY1 = (5, 16, 28), (10, 36, 54)
TEAL, CORAL, WHITE, MUTED = (46, 196, 214), (255, 99, 84), (255, 255, 255), (178, 198, 212)
CARD = (14, 40, 58)
PALS = {'teal': ((46, 196, 214), (255, 99, 84), (5, 16, 28), (10, 36, 54), (14, 40, 58)),
        'coral': ((255, 99, 84), (46, 196, 214), (6, 14, 26), (14, 30, 50), (18, 36, 56)),
        'gold': ((245, 184, 61), (46, 196, 214), (8, 12, 22), (24, 28, 44), (28, 32, 50)),
        'green': ((52, 211, 153), (56, 189, 248), (3, 18, 18), (8, 42, 40), (10, 46, 44))}
def apply_pal(name):
    global TEAL, CORAL, NAVY0, NAVY1, CARD
    TEAL, CORAL, NAVY0, NAVY1, CARD = PALS.get(name, PALS['teal'])
PHONES = ['0549423050', '0536554731']
FD = os.environ.get('FONTS', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'fonts'))
_fc = {}
def F(w, s):
    k = (w, s)
    if k not in _fc: _fc[k] = ImageFont.truetype(os.path.join(FD, {5: 'Cairo_500Medium.ttf', 7: 'Cairo_700Bold.ttf', 9: 'Cairo_900Black.ttf'}[w]), s, layout_engine=ImageFont.Layout.RAQM)
    return _fc[k]

ED = os.path.join(os.path.dirname(FD), 'emoji'); _ec = {}
E = {'snow': '2744-fe0f', 'fire': '1f525', 'wind': '1f4a8', 'spark': '2728', 'wrench': '1f527', 'soap': '1f9fc', 'tools': '1f6e0-fe0f', 'thermo': '1f321-fe0f',
     'bolt': '26a1', 'gift': '1f381', 'shield': '1f6e1-fe0f', 'check': '2705', 'phone': '1f4de', 'pin': '1f4cd', 'trophy': '1f3c6', 'star': '2b50', 'money': '1f4b0',
     'hour': '23f3', 'bulb': '1f4a1', 'warn': '26a0-fe0f', 'tag': '1f3f7-fe0f', 'ice': '1f9ca', 'mobile': '1f4f2', 'ok': '1f44c', 'hundred': '1f4af'}
TOPIC_E = {'ac-wash': 'soap', 'ac-maint': 'wrench', 'ac-install': 'tools', 'cold-maint': 'snow', 'tips-general': 'bulb', 'tips-guide': 'warn', 'brand': 'trophy'}
def emo(name, s):
    k = (name, s)
    if k not in _ec:
        p = os.path.join(ED, E.get(name, name) + '.png')
        _ec[k] = Image.open(p).convert('RGBA').resize((s, s), Image.LANCZOS) if os.path.exists(p) else Image.new('RGBA', (s, s), (0, 0, 0, 0))
    return _ec[k]

# ---- effects ----
def particles(W, H, n, seed, top=0, bottom=None):
    """نقط تلج/لمعة ثابتة (للصور) — بترجع قايمة (x, y, r, a)"""
    import random; R = random.Random(seed); bottom = bottom or H
    return [(R.uniform(0, W), R.uniform(top, bottom), R.choice([2, 2, 3, 4, 6]), R.randint(50, 170)) for _ in range(n)]
PSTYLE = {'ac-wash': 'bubble', 'cold-maint': 'snow', 'ac-maint': 'spark', 'ac-install': 'spark', 'brand': 'star'}
def draw_particles(im, P, dy=0.0, H=None, style='snow'):
    d = ImageDraw.Draw(im, 'RGBA'); H = H or im.height
    for x, y, r, a in P:
        yy = (y - dy * (1.6 if style == 'spark' else 1)) % H
        if style == 'bubble': rr = r * 2.2; d.ellipse((x - rr, yy - rr, x + rr, yy + rr), outline=(190, 240, 255, a), width=2); d.ellipse((x - rr * .5, yy - rr * .6, x - rr * .1, yy - rr * .2), fill=(255, 255, 255, a)); continue
        if style == 'spark': d.ellipse((x - r * .7, yy - r * .7, x + r * .7, yy + r * .7), fill=(255, 190, 90, a)); d.line((x, yy, x, yy + r * 4), fill=(255, 160, 60, a // 3), width=2); continue
        d.ellipse((x - r, yy - r, x + r, yy + r), fill=(255, 255, 255, a))
        if r >= 6: d.line((x - r * 2, yy, x + r * 2, yy), fill=(255, 255, 255, a // 2), width=1); d.line((x, yy - r * 2, x, yy + r * 2), fill=(255, 255, 255, a // 2), width=1)
def streak(W, H, x0=0.55, a=38):
    """شعاع نور مايل"""
    m = Image.new('L', (W, H), 0); d = ImageDraw.Draw(m)
    for i, w in enumerate((260, 140, 60)): d.polygon([(W * x0, 0), (W * x0 + w, 0), (W * x0 + w - H * 0.45, H), (W * x0 - H * 0.45, H)], fill=a // 3 * (i + 1))
    m = m.filter(ImageFilter.GaussianBlur(40)); lay = Image.new('RGBA', (W, H), (255, 255, 255, 0)); lay.putalpha(m); return lay
def glow_text(t, f, fill, glow):
    l = text_layer(t, f, fill); g = Image.new('RGBA', (l.width + 60, l.height + 60), (0, 0, 0, 0))
    sh = Image.new('RGBA', l.size, glow + (0,)); sh.putalpha(l.getchannel('A').point(lambda v: int(v * 0.75)))
    g.alpha_composite(sh, (30, 30)); g = g.filter(ImageFilter.GaussianBlur(16)); g.alpha_composite(l, (30, 30)); return g
def sticker(top, big, s=230, col=None):
    """ستيكر عرض دايري مايل (🔥 + خصم)"""
    col = col or CORAL; im = Image.new('RGBA', (s, s), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.ellipse((6, 6, s - 6, s - 6), fill=col + (255,)); d.ellipse((20, 20, s - 20, s - 20), outline=(255, 255, 255, 200), width=3)
    im.alpha_composite(emo('fire', 54), ((s - 54) // 2, 30))
    fb = F(9, 46); fb = fb if tw(big, fb) < s * .72 else F(9, int(46 * s * .72 / tw(big, fb)))
    ft = F(7, 22); ft = ft if tw(top, ft) < s * .66 else F(7, max(14, int(22 * s * .66 / tw(top, ft))))
    d.text((s // 2, s * .55), big, font=fb, fill=WHITE, anchor='mm', direction='rtl')
    d.text((s // 2, s * .74), top, font=ft, fill=WHITE, anchor='mm', direction='rtl')
    return im.rotate(-12, resample=Image.BICUBIC, expand=True)
STICKERS = [('أول طلب بالتطبيق', 'خصم 30%'), ('لحد مكيفين', 'كشف مجاني'), ('ضمان على الشغل', 'مضمون'), ('في مكة وجدة', 'نفس اليوم')]

def bg(W, H, glow=(0.85, 0.12)):
    im = Image.linear_gradient('L').resize((W, H)); g = Image.merge('RGB', [im.point(lambda v, a=a, b=b: a + (b - a) * v / 255) for a, b in zip(NAVY0, NAVY1)])
    g = g.transpose(Image.FLIP_TOP_BOTTOM)
    m = Image.new('L', (W // 4, H // 4), 0); cx, cy, rr = W * glow[0] / 4, H * glow[1] / 4, W * 0.32 / 4
    ImageDraw.Draw(m).ellipse((cx - rr, cy - rr, cx + rr, cy + rr), fill=75); m = m.filter(ImageFilter.GaussianBlur(W / 4 * 0.18)).resize((W, H), Image.BILINEAR)
    g.paste(TEAL, (0, 0), m)
    return g.convert('RGBA')

def tw(t, f): return int(f.getlength(t, direction='rtl'))
def text_layer(t, f, fill):
    w = tw(t, f) + 20; a, d = f.getmetrics(); im = Image.new('RGBA', (w, a + d + 20), (0, 0, 0, 0))
    ImageDraw.Draw(im).text((10, 10), t, font=f, fill=fill, direction='rtl'); return im
def fit(t, w, size, wt=9):
    while size > 48 and tw(t, F(wt, size)) > w: size -= 6
    return size
def two_tone(a, b, f, ca=WHITE, cb=TEAL):
    """سطر واحد: كلمة بيضا + كلمة ملونة (اليمين للأبيض)"""
    la, lb = text_layer(a, f, ca), text_layer(b, f, cb); sp = int(f.size * 0.25)
    im = Image.new('RGBA', (la.width + lb.width + sp - 20, max(la.height, lb.height)), (0, 0, 0, 0))
    im.alpha_composite(la, (im.width - la.width, 0)); im.alpha_composite(lb, (0, 0)); return im

def pill(t, s=34, col=None, e=None):
    col = col or TEAL; f = F(7, s); es = int(s * 1.25); w = tw(t, f) + s * 2 + 30 + (es if e else 0); h = int(s * 2.1)
    im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, w - 1, h - 1), h // 2, fill=col + (38,), outline=col + (150,), width=2)
    if e: im.alpha_composite(emo(e, es), (w - s - es + 6, (h - es) // 2)); x = w - s - es - 10
    else: d.ellipse((w - s - 6, h // 2 - 7, w - s + 8, h // 2 + 7), fill=col); x = w - s - 22
    d.text((x, h // 2), t, font=f, fill=col, anchor='rm', direction='rtl'); return im

def rounded(img, r):
    m = Image.new('L', img.size, 0); ImageDraw.Draw(m).rounded_rectangle((0, 0, img.width - 1, img.height - 1), r, fill=255)
    o = img.convert('RGBA'); o.putalpha(m); return o
def shadowed(card, r=30, blur=30, alpha=150):
    pad = blur * 2; sh = Image.new('RGBA', (card.width + pad * 2, card.height + pad * 2), (0, 0, 0, 0))
    m = Image.new('L', card.size, 0); ImageDraw.Draw(m).rounded_rectangle((0, 0, card.width - 1, card.height - 1), r, fill=alpha)
    sh.paste((0, 0, 0, 255), (pad, pad + 14), m); sh = sh.filter(ImageFilter.GaussianBlur(blur)); sh.alpha_composite(card, (pad, pad)); return sh
def photo_card(src, maxw, maxh, r=34):
    p = ImageOps.contain(src.convert('RGB'), (maxw, maxh), Image.LANCZOS); c = rounded(p, r)
    ImageDraw.Draw(c).rounded_rectangle((0, 0, c.width - 1, c.height - 1), r, outline=(255, 255, 255, 60), width=3)
    return shadowed(c)

def icon(d, kind, cx, cy, s, col):
    if kind == 'check': d.line([(cx - s * .45, cy), (cx - s * .12, cy + s * .32), (cx + s * .48, cy - s * .35)], fill=col, width=int(s * .16), joint='curve')
    elif kind == 'star': d.polygon([(cx + s * .5 * math.cos(math.pi / 2 + i * math.pi / 5) * (1 if i % 2 == 0 else .45), cy - s * .5 * math.sin(math.pi / 2 + i * math.pi / 5) * (1 if i % 2 == 0 else .45)) for i in range(10)], fill=col)
    elif kind == 'bolt': d.polygon([(cx + s * .12, cy - s * .55), (cx - s * .35, cy + s * .08), (cx - s * .02, cy + s * .08), (cx - s * .12, cy + s * .55), (cx + s * .35, cy - s * .08), (cx + s * .02, cy - s * .08)], fill=col)
    else: d.text((cx, cy), '%', font=F(9, int(s * 1.0)), fill=col, anchor='mm')
def chip_card(ic, title, sub, w, accent=TEAL):
    big = w >= 600; h = 150 if big else 128; ts, ss, b = (46, 30, 96) if big else (34, 23, 76)
    im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, w - 1, h - 1), 28, fill=CARD + (235,), outline=(255, 255, 255, 30), width=2)
    y0 = (h - b) // 2 - 4; d.rounded_rectangle((w - 22 - b, y0, w - 22, y0 + b), 22, fill=accent + (45,))
    EM = {'check': 'check', 'star': 'shield', 'pct': 'gift', 'bolt': 'bolt'}
    if ic in EM: es = int(b * .62); im.alpha_composite(emo(EM[ic], es), (int(w - 22 - b / 2 - es / 2), int(y0 + b / 2 - es / 2)))
    else: icon(d, ic, w - 22 - b / 2, y0 + b / 2, b * .5, accent)
    d.text((w - 44 - b, h * .36), title, font=F(9, ts), fill=WHITE, anchor='rm', direction='rtl')
    d.text((w - 44 - b, h * .72), sub, font=F(5, ss), fill=MUTED, anchor='rm', direction='rtl')
    d.rounded_rectangle((30, h - 16, 30 + int((w - 60) * 0.62), h - 10), 3, fill=accent)
    return im

def logo_disc(logo, s):
    m = Image.new('L', (s, s), 0); ImageDraw.Draw(m).ellipse((0, 0, s - 1, s - 1), fill=255)
    l = ImageOps.fit(logo.convert('RGB'), (s, s), Image.LANCZOS).convert('RGBA'); l.putalpha(m)
    ring = Image.new('RGBA', (s + 24, s + 24), (0, 0, 0, 0)); ImageDraw.Draw(ring).ellipse((0, 0, s + 23, s + 23), outline=TEAL + (200,), width=5)
    ring.alpha_composite(l, (12, 12)); return ring

def phone_bar(w):
    h = 120; im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, w - 1, h - 1), h // 2, fill=CORAL + (255,))
    d.text((w // 2 - 45, h // 2 - 4), '  •  '.join(PHONES[::-1]), font=F(9, 52), fill=WHITE, anchor='mm')
    im.alpha_composite(emo('phone', 58), (w - 92, (h - 58) // 2)); return im

OFFERS = [('check', 'فحص مجاني', 'لحد مكيفين في الزيارة'), ('star', 'ضمان على الشغل', 'شغل مضمون ومتابعة'),
          ('pct', 'خصم 30%', 'أول طلب من التطبيق'), ('bolt', 'نفس اليوم', 'يوصلكم في مكة وجدة')]

def ease(x): x = max(0.0, min(1.0, x)); return 1 - (1 - x) ** 3

def is_photo(src):
    """صورة حقيقية (مش تصميم عليه كلام): التصميمات فيها مساحات لون واحد كبيرة"""
    q = src.convert('RGB').resize((96, 96)).quantize(12); h = sorted(q.histogram()[:12], reverse=True)
    return sum(h[:3]) / (96 * 96) < 0.55
def photo_part(src):
    """الجزء الصورة من التصميم (لو تحته كلام بيتشال) — أو None لو مفيش صورة حقيقية"""
    w, h = src.size
    if is_photo(src) and is_photo(src.crop((0, int(h * .6), w, h))): return src
    top = src.crop((0, 0, w, int(h * .58)))
    return top if is_photo(top) else None
def hero_bg(src, W, H, top=0.62, bot=0.55):
    im = ImageOps.fit(src.convert('RGB'), (W, H), Image.LANCZOS).convert('RGBA')
    def a(y):
        if y < 100: return 0.84
        if y < 150: return 0.84 + (0.2 - 0.84) * (y - 100) / 50
        if y < 175: return 0.2
        return 0.2 + (bot + 0.3 - 0.2) * (y - 175) / 81
    g = Image.new('L', (1, 256)); g.putdata([int(255 * min(1, a(y))) for y in range(256)])
    im.paste(NAVY0 + (255,), (0, 0), g.resize((W, H), Image.BILINEAR)); return im

# ---------------- post image ----------------
SERV = [('wrench', 'صيانة'), ('tools', 'إصلاح'), ('soap', 'غسيل'), ('ok', 'تركيب')]
def serv_row(W, accent):
    """شريط الخدمات + شريط العروض"""
    im = Image.new('RGBA', (W, 230), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, W - 1, 78), 39, fill=CORAL + (240,))
    d.text((W // 2, 37), '🔥  عروض • خصومات • تخفيضات  🔥'.replace('🔥', '').strip(), font=F(9, 42), fill=WHITE, anchor='mm', direction='rtl')
    im.alpha_composite(emo('fire', 52), (W - 80, 13)); im.alpha_composite(emo('fire', 52), (28, 13))
    cw = (W - 3 * 16) // 4
    for i, (e, t) in enumerate(SERV):
        x = W - (i + 1) * cw - i * 16; d.rounded_rectangle((x, 100, x + cw, 222), 26, fill=CARD + (235,), outline=accent + (160,), width=3)
        im.alpha_composite(emo(e, 54), (x + cw // 2 - 27, 108)); d.text((x + cw // 2, 192), t, font=F(9, 36), fill=WHITE, anchor='mm', direction='rtl')
    return im
def call_box(size=210):
    from illus import qr
    q = qr('tel:+966549423050', size - 30); im = Image.new('RGBA', (size, size + 46), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, size - 1, size - 1), 24, fill=(255, 255, 255, 255)); im.alpha_composite(q, (15, 15))
    d.text((size // 2, size + 22), 'للاتصال', font=F(7, 28), fill=WHITE, anchor='mm', direction='rtl'); return im
def post_illus(src, logo, j, W, H):
    im = bg(W, H); _fx(im, j)
    HH = 470; cy = {'gas': .36, 'tools': .28, 'outdoor': .34, 'cooling': .08, 'install': .1, 'cold': .22, 'saudi': .4, 'hotel': .36, 'eid': .22, 'ramadan': .16}.get(j.get('illus'), .2); sq = ImageOps.fit(src.convert('RGB'), (W, W), Image.LANCZOS).crop((0, int(W * cy), W, int(W * cy) + HH)).convert('RGBA')
    m = Image.new('L', (1, HH)); m.putdata([int(255 * min(1, y / 60, (HH - y) / 60)) for y in range(HH)]); sq.putalpha(m.resize((W, HH)))
    im.alpha_composite(sq, (0, 410)); _head(im, j, W - 70, 30, 84); _sticker(im, j, 40, 600)
    sr = serv_row(W - 140, TEAL); im.alpha_composite(sr, (70, 880))
    cb = call_box(170); im.alpha_composite(cb, (70, 1125))
    d = ImageDraw.Draw(im); d.rounded_rectangle((270, 1125, W - 70, 1185), 30, fill=TEAL + (255,)); d.text(((270 + W - 70) // 2, 1153), 'اتصلوا الآن — الفني يوصلكم في نفس اليوم', font=F(9, 32), fill=NAVY0, anchor='mm', direction='rtl')
    pb = phone_bar(W - 70 - 270); im.alpha_composite(pb, (270, 1200)); return _jpg(im)

def post(src, logo, j, W=1080, H=1350):
    apply_pal(j.get('pal', 'teal')); lay = j.get('layout', 'card')
    if j.get('illus'): return post_illus(src, logo, j, W, H)
    if lay == 'hero':
        pp = photo_part(src)
        if pp is not None: return post_hero(pp, logo, j, W, H)
        lay = 'card'
    if lay == 'split': return post_split(src, logo, j, W, H)
    im = bg(W, H); _fx(im, j); _head(im, j, W - 70, 70)
    c = photo_card(src, 900, 520); im.alpha_composite(c, ((W - c.width) // 2, 445))
    _sticker(im, j, W - 70 - 215, 500)
    o1, o2 = OFFERS[j.get('k', 0) % 4], OFFERS[(j.get('k', 0) + 1) % 4]
    for i, o in enumerate((o1, o2)):
        cc = chip_card(o[0], o[1], o[2], 460, (TEAL, CORAL)[i]); im.alpha_composite(cc, (W - 70 - cc.width - i * 480, 1052))
    _foot(im, logo, W); return _jpg(im)

def _fx(im, j):
    """إفكتات الخلفية: شعاع نور + نقط تلج/لمعة"""
    W, H = im.size; im.alpha_composite(streak(W, H, 0.62)); draw_particles(im, particles(W, H, 38, j.get('id', 'x')), style=PSTYLE.get(j.get('topic', ''), 'snow'))
def _sticker(im, j, x, y):
    st = sticker(*STICKERS[(j.get('k', 0) + 2) % 4], s=215); im.alpha_composite(st, (x, y))
def _head(im, j, R, y, size=92):
    p = pill(j['pill'], e=TOPIC_E.get(j.get('topic', ''), 'snow')); im.alpha_composite(p, (R - p.width, y))
    h1 = text_layer(j['l1'], F(9, fit(j['l1'], R - 80, size)), WHITE); im.alpha_composite(h1, (R - h1.width + 10, y + 80))
    h2 = glow_text(j['l2'], F(9, fit(j['l2'], R - 80, size)), TEAL, TEAL); im.alpha_composite(h2, (R - h2.width + 40, y + 80 + int(size * 1.3) - 30))
    s = text_layer(j['sub'], F(5, 38), MUTED); im.alpha_composite(s, (R - s.width + 10, y + 80 + int(size * 2.8) + 14))
def _foot(im, logo, W):
    pb = phone_bar(W - 140 - 120); im.alpha_composite(pb, (70, 1210))
    ld = logo_disc(logo, 104); im.alpha_composite(ld, (W - 70 - ld.width, 1200))
def _jpg(im): b = io.BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=90); return b.getvalue()
def post_hero(src, logo, j, W, H):
    im = hero_bg(src, W, H); draw_particles(im, particles(W, H, 26, j.get('id', 'x'), 0, H * .4)); _head(im, j, W - 70, 70); _sticker(im, j, 60, 560)
    k = j.get('k', 0)
    for i in range(2):
        o = OFFERS[(k + i) % 4]; cc = chip_card(o[0], o[1], o[2], 460, (TEAL, CORAL)[i]); im.alpha_composite(cc, (W - 70 - cc.width - i * 480, 1052))
    _foot(im, logo, W); return _jpg(im)
def post_split(src, logo, j, W, H):
    im = bg(W, H, (0.2, 0.15)); _fx(im, j); _head(im, j, W - 70, 70)
    c = photo_card(src, 520, 640); im.alpha_composite(c, (10, 470)); _sticker(im, j, 360, 930)
    k = j.get('k', 0)
    for i in range(3):
        o = OFFERS[(k + i) % 4]; cc = chip_card(o[0], o[1], o[2], 470, (TEAL, CORAL)[i % 2]); im.alpha_composite(cc, (W - 70 - cc.width, 520 + i * 160))
    _foot(im, logo, W); return _jpg(im)

# ---------------- reel ----------------
def reel(src, logo, j, out, W=1080, H=1920, fps=30, T=15.0, stills=None):
    apply_pal(j.get('pal', 'teal')); R = W - 80; pp = None if j.get('illus') else (photo_part(src) if j.get('layout') == 'hero' else None); hero = pp is not None
    # scene A: blurred photo bg + headline + photo card (hero: the photo itself, sharp, under a gradient)
    if hero: A_bg = hero_bg(pp, W, H, 0.7, 0.2)
    else:
        A_bg = ImageOps.fit(src.convert('RGB'), (W, H), Image.LANCZOS).filter(ImageFilter.GaussianBlur(22))
        A_bg = Image.blend(A_bg, Image.new('RGB', (W, H), NAVY0), 0.62).convert('RGBA')
        fade = Image.linear_gradient('L').resize((W, H)).point(lambda v: int(v * 0.9)); A_bg.paste((*NAVY0, 255), (0, 0), fade)
    A_l2 = glow_text(j['l2'], F(9, fit(j['l2'], W - 200, 120)), TEAL, TEAL)
    A = [(pill(j['pill'], 38, e=TOPIC_E.get(j.get('topic', ''), 'snow')), 380, 0.2),
         (text_layer(j['sub'], F(5, 46), MUTED), 835, 1.0)]
    A_card = photo_card(src, 900, 760)
    # scene B: offers cards
    B_bg = bg(W, H, (0.15, 0.2))
    B = [(pill('ليش أكسجين؟', 38, CORAL), 330, 5.3), (two_tone('شغل', 'مضمون', F(9, 120)), 410, 5.5), (text_layer('وفي نفس اليوم', F(9, 120), CORAL), 560, 5.7)]
    B_cards = [(chip_card(*o, W - 160, (TEAL, CORAL)[i % 2]), 800 + i * 190, 6.0 + i * 0.35) for i, o in enumerate(OFFERS)]
    # scene C: logo + CTA
    C_bg = bg(W, H, (0.5, 0.35)); C_logo = logo_disc(logo, 330)
    C = [(text_layer('أكسجين للصيانة', F(9, 104), WHITE), 1010, 10.6), (text_layer('صيانة • إصلاح • تركيب غرف التبريد' if j.get('topic') == 'cold-maint' else 'غسيل • صيانة • إصلاح • تركيب', F(7, 44), TEAL), 1170, 10.9),
         (text_layer('مكة • جدة — تواصلوا معنا الآن', F(5, 44), MUTED), 1250, 11.2)]
    C_phone = phone_bar(W - 160); C_qr = call_box(230)
    P = particles(W, H, 55, j.get('id', 'x')); PS = PSTYLE.get(j.get('topic', ''), 'snow')
    import zlib; hsh = zlib.crc32(str(j.get('id', 'x')).encode()); TR = ['fade', 'slide', 'zoom', 'wipe'][hsh % 4]
    s1 = fit(j['l1'], W - 200, 120); words = j['l1'].split(); WL = [text_layer(w, F(9, s1), WHITE) for w in words]; SP = int(s1 * 0.25)
    ST = sticker(*STICKERS[(j.get('k', 0) + 2) % 4], s=250)
    FALL = [(e, x, sp, ph) for e, x, sp, ph in zip(['snow', 'wind', 'spark', 'snow', 'ice', 'spark'], [70, 170, 930, 1010, 110, 970], [90, 120, 70, 110, 80, 100], [0, 300, 700, 150, 500, 900])]
    def shine(lay, t, t0):
        """لمعة بتعدّي على الكلام"""
        e = (t - t0) / 0.9
        if not 0 < e < 1: return lay
        w, h = lay.size; band = Image.new('L', (w, h), 0); x = int(-200 + (w + 400) * e)
        ImageDraw.Draw(band).polygon([(x, 0), (x + 90, 0), (x + 30, h), (x - 60, h)], fill=200); band = band.filter(ImageFilter.GaussianBlur(14))
        m = Image.composite(band, Image.new('L', (w, h), 0), lay.getchannel('A').point(lambda v: 255 if v > 128 else 0))
        o = lay.copy(); o.paste((255, 255, 255, 255), (0, 0), m); return o
    def pop(fr, lay, cx, cy, t0, t):
        x = (t - t0) / 0.5
        if x <= 0: return
        x = min(1, x); sc = 1 + 2.7 * (x - 1) ** 3 + 1.7 * (x - 1) ** 2; sc = max(0.05, sc)
        l = lay.resize((max(1, int(lay.width * sc)), max(1, int(lay.height * sc))), Image.BILINEAR)
        fr.alpha_composite(l, (int(cx - l.width / 2), int(cy - l.height / 2)))

    def put(fr, lay, x, y, t0, t, dy=50):
        e = ease((t - t0) / 0.6)
        if e <= 0: return
        l = lay if e >= 1 else lay.copy()
        if e < 1: l.putalpha(l.getchannel('A').point(lambda a: int(a * e)))
        fr.alpha_composite(l, (x, int(y + dy * (1 - e))))

    def scene(t):
        if t < 5.0:
            z = 1 + 0.06 * t / 5; bgz = A_bg.resize((int(W * z), int(H * z)), Image.BILINEAR)
            fr = bgz.crop(((bgz.width - W) // 2, (bgz.height - H) // 2, (bgz.width - W) // 2 + W, (bgz.height - H) // 2 + H))
            for l, y, t0 in A: put(fr, l, R - l.width + 10, y, t0, t)
            xr = R + 10
            for i, wl in enumerate(WL): xr -= wl.width - 20; put(fr, wl, xr, 460, 0.4 + i * 0.18, t, 40); xr -= SP   # كلمة كلمة
            put(fr, shine(A_l2, t, 1.6), R - A_l2.width + 40, 580, 0.7, t)
            if not hero: put(fr, A_card, (W - A_card.width) // 2, 920, 1.4, t, 120)
            pop(fr, ST, 230, 1050, 2.2, t)
        elif t < 10.2:
            fr = B_bg.copy()
            for l, y, t0 in B: put(fr, l, R - l.width + 10, y, t0, t)
            for l, y, t0 in B_cards: put(fr, l, 80, y, t0, t, 80)
            pop(fr, ST, W - 220, 1640, 7.6, t)
        else:
            fr = C_bg.copy(); e = ease((t - 10.2) / 0.7); s = max(1, int(C_logo.width * (0.6 + 0.4 * e)))
            lg = C_logo.resize((s, s), Image.LANCZOS)
            if e < 1: lg.putalpha(lg.getchannel('A').point(lambda a: int(a * e)))
            fr.alpha_composite(lg, ((W - s) // 2, 790 - s // 2))
            for l, y, t0 in C: put(fr, l, (W - l.width) // 2, y, t0, t)
            if t < 12.2: put(fr, C_phone, 80, 1420, 11.6, t, 60)
            else: pz = 1 + 0.035 * math.sin((t - 12.2) * 6); cp = C_phone.resize((int(C_phone.width * pz), int(C_phone.height * pz)), Image.BILINEAR); fr.alpha_composite(cp, ((W - cp.width) // 2, 1420 - (cp.height - C_phone.height) // 2))
            put(fr, C_qr, (W - C_qr.width) // 2, 1580, 12.0, t, 40)
            for e, x, sp, ph in FALL:
                y = (ph + (t - 10.2) * sp) % (H + 200) - 100; ic = emo(e, 70); ic2 = ic.copy(); ic2.putalpha(ic.getchannel('A').point(lambda a: a * 3 // 5)); fr.alpha_composite(ic2, (x - 35, int(y)))
        draw_particles(fr, P, dy=t * 70, H=H, style=PS)
        return fr

    if stills:
        for t in stills: scene(t).convert('RGB').save(f'{out}-{t}.jpg', quality=85)
        return
    tmp = out + '.tmp.mp4'
    p = subprocess.Popen(['nice', '-n', '15', 'ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(fps), '-i', '-',
                          '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-threads', '1', '-x264-params', 'rc-lookahead=8:sync-lookahead=0', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', tmp], stdin=subprocess.PIPE)
    n = int(T * fps); XF = 0.45
    for i in range(n):
        t = i / fps
        fr = scene(t)
        for b in (5.0, 10.2):   # انتقال بين المشاهد: fade / slide / zoom / wipe
            if b - XF < t < b:
                nx = scene(b + 0.001); e = ease((t - (b - XF)) / XF)
                if TR == 'slide': o = fr.copy(); o.alpha_composite(nx, (int(W * (1 - e)), 0)); fr = o
                elif TR == 'zoom': z = 1 + 0.25 * e; zz = fr.resize((int(W * z), int(H * z)), Image.BILINEAR).crop((int(W * (z - 1) / 2), int(H * (z - 1) / 2), int(W * (z - 1) / 2) + W, int(H * (z - 1) / 2) + H)); fr = Image.blend(zz, nx, e)
                elif TR == 'wipe': m = Image.new('L', (W, H), 0); ImageDraw.Draw(m).rectangle((W - int(W * e), 0, W, H), fill=255); fr = Image.composite(nx, fr, m)
                else: fr = Image.blend(fr, nx, e)
        if t > T - 0.5: fr = Image.blend(fr, Image.new('RGBA', (W, H), NAVY0 + (255,)), (t - (T - 0.5)) / 0.5 * 0.0)
        p.stdin.write(fr.convert('RGB').tobytes())
    p.stdin.close()
    if p.wait() != 0: raise RuntimeError('ffmpeg failed')
    mix(tmp, out, T, j.get('audio_file'), TR)
    return out

def sfx():
    """مؤثرات صوتية بتتولد مرة واحدة (مش موسيقى): ووش للانتقال، بوب للستيكر، دينج للأرقام"""
    D = '/tmp/dz_sfx'; os.makedirs(D, exist_ok=True)
    spec = {'whoosh': "anoisesrc=d=0.7:c=pink:a=0.6,highpass=f=300,lowpass=f=4000,afade=t=in:d=0.25,afade=t=out:st=0.3:d=0.4",
            'pop': "sine=f=900:d=0.12,afade=t=out:d=0.12,volume=0.7",
            'ding': "sine=f=1320:d=0.9,afade=t=out:st=0.05:d=0.85,volume=0.45",
            'rise': "anoisesrc=d=1.0:c=white:a=0.35,bandpass=f=2500:width_type=o:w=2,afade=t=in:d=0.8,afade=t=out:st=0.85:d=0.15"}
    for k, v in spec.items():
        f = f'{D}/{k}.wav'
        if not os.path.exists(f): subprocess.run(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'lavfi', '-i', v, '-ar', '44100', '-ac', '2', f], check=True)
    return D
def mix(vid, out, T, nasheed, tr):
    D = sfx(); ev = [('rise', 0.1), ('pop', 2.2), ('whoosh', 4.6), ('pop', 7.6), ('whoosh', 9.8), ('ding', 11.6), ('pop', 12.4)]
    cmd = ['ffmpeg', '-y', '-loglevel', 'error', '-i', vid]; fc = []; lab = []
    if nasheed: cmd += ['-stream_loop', '-1', '-i', nasheed]
    for k, _ in ev: cmd += ['-i', f'{D}/{k}.wav']
    base = 2 if nasheed else 1
    if nasheed: fc.append(f'[1:a]atrim=0:{T},volume=0.85,afade=t=in:d=0.6,afade=t=out:st={T - 1.5}:d=1.5[n]'); lab.append('[n]')
    for i, (k, at) in enumerate(ev): ms = int(at * 1000); fc.append(f'[{base + i}:a]adelay={ms}|{ms},volume={0.55 if nasheed else 0.9}[s{i}]'); lab.append(f'[s{i}]')
    fc.append(''.join(lab) + f'amix=inputs={len(lab)}:normalize=0:duration=longest,atrim=0:{T}[a]')
    cmd += ['-filter_complex', ';'.join(fc), '-map', '0:v', '-map', '[a]', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '128k', '-t', str(T), '-movflags', '+faststart', out + '.mix.mp4']
    r = subprocess.run(cmd, capture_output=True)
    if r.returncode != 0: os.replace(vid, out); return   # الصوت فشل: الفيديو يطلع صامت وسيرفر الأناشيد يركّب عليه بعدين
    os.replace(out + '.mix.mp4', out); os.remove(vid)
