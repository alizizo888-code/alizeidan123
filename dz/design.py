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
def two_tone(a, b, f, ca=WHITE, cb=TEAL):
    """سطر واحد: كلمة بيضا + كلمة ملونة (اليمين للأبيض)"""
    la, lb = text_layer(a, f, ca), text_layer(b, f, cb); sp = int(f.size * 0.25)
    im = Image.new('RGBA', (la.width + lb.width + sp - 20, max(la.height, lb.height)), (0, 0, 0, 0))
    im.alpha_composite(la, (im.width - la.width, 0)); im.alpha_composite(lb, (0, 0)); return im

def pill(t, s=34, col=TEAL):
    f = F(7, s); w = tw(t, f) + s * 2 + 30; h = int(s * 2.1)
    im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle((0, 0, w - 1, h - 1), h // 2, fill=col + (38,), outline=col + (150,), width=2)
    d.ellipse((w - s - 6, h // 2 - 7, w - s + 8, h // 2 + 7), fill=col)
    d.text((w - s - 22, h // 2), t, font=f, fill=col, anchor='rm', direction='rtl'); return im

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
    icon(d, ic, w - 22 - b / 2, y0 + b / 2, b * .5, accent)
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
    d.text((w // 2, h // 2 - 4), '  •  '.join(PHONES[::-1]), font=F(9, 54), fill=WHITE, anchor='mm'); return im

OFFERS = [('check', 'فحص مجاني', 'لحد وحدتين في الزيارة'), ('star', 'ضمان على الشغل', 'شغل مضمون ومتابعة'),
          ('pct', 'خصم 30%', 'أول طلب من التطبيق'), ('bolt', 'نفس اليوم', 'فني عندك في مكة وجدة')]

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
def post(src, logo, j, W=1080, H=1350):
    apply_pal(j.get('pal', 'teal')); lay = j.get('layout', 'card')
    if lay == 'hero':
        pp = photo_part(src)
        if pp is not None: return post_hero(pp, logo, j, W, H)
        lay = 'card'
    if lay == 'split': return post_split(src, logo, j, W, H)
    im = bg(W, H); R = W - 70
    p = pill(j['pill']); im.alpha_composite(p, (R - p.width, 70))
    h1 = text_layer(j['l1'], F(9, 92), WHITE); im.alpha_composite(h1, (R - h1.width + 10, 150))
    h2 = text_layer(j['l2'], F(9, 92), TEAL); im.alpha_composite(h2, (R - h2.width + 10, 270))
    s = text_layer(j['sub'], F(5, 38), MUTED); im.alpha_composite(s, (R - s.width + 10, 410))
    c = photo_card(src, 900, 520); im.alpha_composite(c, ((W - c.width) // 2, 445))
    o1, o2 = OFFERS[j.get('k', 0) % 4], OFFERS[(j.get('k', 0) + 1) % 4]
    for i, o in enumerate((o1, o2)):
        cc = chip_card(o[0], o[1], o[2], 460, (TEAL, CORAL)[i]); im.alpha_composite(cc, (W - 70 - cc.width - i * 480, 1052))
    pb = phone_bar(W - 140 - 120); im.alpha_composite(pb, (70, 1230 - 20))
    ld = logo_disc(logo, 104); im.alpha_composite(ld, (W - 70 - ld.width, 1200))
    b = io.BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=90); return b.getvalue()

def _head(im, j, R, y, size=92):
    p = pill(j['pill']); im.alpha_composite(p, (R - p.width, y))
    h1 = text_layer(j['l1'], F(9, size), WHITE); im.alpha_composite(h1, (R - h1.width + 10, y + 80))
    h2 = text_layer(j['l2'], F(9, size), TEAL); im.alpha_composite(h2, (R - h2.width + 10, y + 80 + int(size * 1.3)))
    s = text_layer(j['sub'], F(5, 38), MUTED); im.alpha_composite(s, (R - s.width + 10, y + 80 + int(size * 2.8)))
def _foot(im, logo, W):
    pb = phone_bar(W - 140 - 120); im.alpha_composite(pb, (70, 1210))
    ld = logo_disc(logo, 104); im.alpha_composite(ld, (W - 70 - ld.width, 1200))
def _jpg(im): b = io.BytesIO(); im.convert('RGB').save(b, 'JPEG', quality=90); return b.getvalue()
def post_hero(src, logo, j, W, H):
    im = hero_bg(src, W, H); _head(im, j, W - 70, 70)
    k = j.get('k', 0)
    for i in range(2):
        o = OFFERS[(k + i) % 4]; cc = chip_card(o[0], o[1], o[2], 460, (TEAL, CORAL)[i]); im.alpha_composite(cc, (W - 70 - cc.width - i * 480, 1052))
    _foot(im, logo, W); return _jpg(im)
def post_split(src, logo, j, W, H):
    im = bg(W, H, (0.2, 0.15)); _head(im, j, W - 70, 70)
    c = photo_card(src, 520, 640); im.alpha_composite(c, (10, 470))
    k = j.get('k', 0)
    for i in range(3):
        o = OFFERS[(k + i) % 4]; cc = chip_card(o[0], o[1], o[2], 470, (TEAL, CORAL)[i % 2]); im.alpha_composite(cc, (W - 70 - cc.width, 520 + i * 160))
    _foot(im, logo, W); return _jpg(im)

# ---------------- reel ----------------
def reel(src, logo, j, out, W=1080, H=1920, fps=30, T=15.0, stills=None):
    apply_pal(j.get('pal', 'teal')); R = W - 80; pp = photo_part(src) if j.get('layout') == 'hero' else None; hero = pp is not None
    # scene A: blurred photo bg + headline + photo card (hero: the photo itself, sharp, under a gradient)
    if hero: A_bg = hero_bg(pp, W, H, 0.7, 0.2)
    else:
        A_bg = ImageOps.fit(src.convert('RGB'), (W, H), Image.LANCZOS).filter(ImageFilter.GaussianBlur(22))
        A_bg = Image.blend(A_bg, Image.new('RGB', (W, H), NAVY0), 0.62).convert('RGBA')
        fade = Image.linear_gradient('L').resize((W, H)).point(lambda v: int(v * 0.9)); A_bg.paste((*NAVY0, 255), (0, 0), fade)
    A = [(pill(j['pill'], 38), 380, 0.2), (text_layer(j['l1'], F(9, 120), WHITE), 460, 0.45), (text_layer(j['l2'], F(9, 120), TEAL), 610, 0.7),
         (text_layer(j['sub'], F(5, 46), MUTED), 790, 1.0)]
    A_card = photo_card(src, 900, 760)
    # scene B: offers cards
    B_bg = bg(W, H, (0.15, 0.2))
    B = [(pill('ليه أكسجين؟', 38, CORAL), 330, 5.3), (two_tone('شغل', 'مضمون', F(9, 120)), 410, 5.5), (text_layer('وفي نفس اليوم', F(9, 120), CORAL), 560, 5.7)]
    B_cards = [(chip_card(*o, W - 160, (TEAL, CORAL)[i % 2]), 800 + i * 190, 6.0 + i * 0.35) for i, o in enumerate(OFFERS)]
    # scene C: logo + CTA
    C_bg = bg(W, H, (0.5, 0.35)); C_logo = logo_disc(logo, 330)
    C = [(text_layer('أكسجين للصيانة', F(9, 104), WHITE), 1010, 10.6), (text_layer('غسيل • صيانة • تركيب • غرف تبريد', F(7, 44), TEAL), 1170, 10.9),
         (text_layer('مكة • جدة — كلّمنا دلوقتي', F(5, 44), MUTED), 1250, 11.2)]
    C_phone = phone_bar(W - 160)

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
            if not hero: put(fr, A_card, (W - A_card.width) // 2, 880, 1.4, t, 120)
        elif t < 10.2:
            fr = B_bg.copy()
            for l, y, t0 in B: put(fr, l, R - l.width + 10, y, t0, t)
            for l, y, t0 in B_cards: put(fr, l, 80, y, t0, t, 80)
        else:
            fr = C_bg.copy(); e = ease((t - 10.2) / 0.7); s = max(1, int(C_logo.width * (0.6 + 0.4 * e)))
            lg = C_logo.resize((s, s), Image.LANCZOS)
            if e < 1: lg.putalpha(lg.getchannel('A').point(lambda a: int(a * e)))
            fr.alpha_composite(lg, ((W - s) // 2, 790 - s // 2))
            for l, y, t0 in C: put(fr, l, (W - l.width) // 2, y, t0, t)
            put(fr, C_phone, 80, 1420, 11.6, t, 60)
        return fr

    if stills:
        for t in stills: scene(t).convert('RGB').save(f'{out}-{t}.jpg', quality=85)
        return
    tmp = out + '.tmp.mp4'
    p = subprocess.Popen(['ffmpeg', '-y', '-loglevel', 'error', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', str(fps), '-i', '-',
                          '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '21', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', tmp], stdin=subprocess.PIPE)
    n = int(T * fps); XF = 0.35
    for i in range(n):
        t = i / fps
        fr = scene(t)
        for b in (5.0, 10.2):   # crossfade
            if b - XF < t < b: fr = Image.blend(fr, scene(b + 0.001), (t - (b - XF)) / XF)
        if t > T - 0.5: fr = Image.blend(fr, Image.new('RGBA', (W, H), NAVY0 + (255,)), (t - (T - 0.5)) / 0.5 * 0.0)
        p.stdin.write(fr.convert('RGB').tobytes())
    p.stdin.close()
    if p.wait() != 0: raise RuntimeError('ffmpeg failed')
    os.replace(tmp, out)
    return out
