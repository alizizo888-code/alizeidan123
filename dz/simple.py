# الشكل البسيط الفاتح (علي 2026-12-22): صورة 1080x1350 + ريل طويل من شرايح متحركة 1080x1920
import io, os, subprocess
from PIL import Image, ImageDraw
import design as D, illus
INK, GR = (12, 35, 64), (84, 104, 128)
ACC = {'blue': (2, 119, 189), 'teal': (0, 137, 123), 'orange': (230, 81, 0), 'green': (46, 125, 50), 'purple': (94, 53, 177), 'red': (198, 40, 40)}
CY = {'vrf': .13, 'cold': .09, 'gauges': .12, 'outdoor': .26, 'gas': .3, 'tools': .22, 'hotel': .3}
def txt(d, xy, t, w, size, fill, maxw, anchor='mm'):
    f = D.F(w, size)
    while size > 22 and D.tw(t, f) > maxw: size -= 2; f = D.F(w, size)
    d.text(xy, t, font=f, fill=fill, anchor=anchor, direction='rtl')
def bg(W, H, acc):
    im = Image.new('RGB', (W, H), (255, 255, 255)); t = tuple(int(255 - (255 - c) * .16) for c in acc); g = Image.new('L', (1, 256)); g.putdata(range(256))
    im.paste(t, (0, 0), g.resize((W, H))); return im.convert('RGBA')
def brand(im, logo, y):
    W = im.width; d = ImageDraw.Draw(im); ld = D.logo_disc(logo, 96); x = W - 60 - ld.width; im.alpha_composite(ld, (x, y))
    d.text((x - 18, y + 40), 'أكسجين للصيانة', font=D.F(9, 38), fill=INK, anchor='rm', direction='rtl'); d.text((x - 18, y + 84), 'مكة المكرمة • جدة', font=D.F(5, 30), fill=GR, anchor='rm', direction='rtl')
def phone(im, y, acc):
    W = im.width; d = ImageDraw.Draw(im); d.rounded_rectangle((60, y, W - 60, y + 100), 50, fill=acc + (255,)); d.text((W // 2 - 30, y + 48), D.PHONES[1] + '   •   ' + D.PHONES[0], font=D.F(9, 50), fill=(255, 255, 255), anchor='mm')
    d.ellipse((W - 148, y + 12, W - 72, y + 88), fill=(255, 255, 255, 255)); im.alpha_composite(D.emo('phone', 48), (W - 134, y + 26))
def types(h):
    """كل أنواع المكيفات وغرف التبريد والتجميد، كل نوع باسمه (علي 2026-12-22)"""
    import kinds
    im = Image.new('RGBA', (960, h), (255, 255, 255, 255)); d = ImageDraw.Draw(im); n = 5 if h < 480 else 3; g = 10; r = -(-9 // n); cw = (960 - g * (n + 1)) // n; ch = (h - g * (r + 1)) // r; lb = 40 if n == 5 else 50
    for i, k in enumerate(kinds.ALL):
        row = i // n; cnt = min(n, 9 - row * n); x0 = (960 + cnt * cw + (cnt - 1) * g) // 2; x = x0 - (i % n + 1) * cw - (i % n) * g; y = g + row * (ch + g); cold = k in ('cool', 'freeze')
        d.rounded_rectangle((x, y, x + cw, y + ch), 22, fill=(214, 238, 255, 255) if cold else (241, 246, 251, 255)); aw = min(cw - 12, int((ch - lb - 14) * 300 / 140)); a = kinds.art(k, aw)
        im.alpha_composite(a, (x + (cw - aw) // 2, y + (ch - lb - a.height) // 2 + 4)); txt(d, (x + cw // 2, y + ch - lb // 2 - 5), kinds.K[k][0], 9, 27 if n == 5 else 34, INK, cw - 14)
    return im.convert('RGB')
def scene(name, seed, h):
    if name == 'types': return D.shadowed(D.rounded(types(h), 44), 44, 24, 70)
    s = illus.render(name, seed).convert('RGB').resize((960, 960), Image.LANCZOS); y = min(int(960 * CY.get(name, .1)), 960 - h); return D.shadowed(D.rounded(s.crop((0, y, 960, y + h)), 44), 44, 24, 70)
def tile(e, t, w, h, acc):
    im = Image.new('RGBA', (w, h), (0, 0, 0, 0)); d = ImageDraw.Draw(im); d.rounded_rectangle((1, 1, w - 2, h - 2), 28, fill=(255, 255, 255, 255), outline=acc + (255,), width=3)
    if w > 500: es = int(h * .52); im.alpha_composite(D.emo(e, es), (w - es - 34, (h - es) // 2)); txt(d, (w - es - 62, h // 2 - 2), t, 9, 42, INK, w - es - 110, 'rm')
    else: im.alpha_composite(D.emo(e, 56), (w // 2 - 28, 12)); txt(d, (w // 2, h - 34), t, 9, 34, INK, w - 20)
    return im
def rows(tiles, acc, gap=18):
    """6 بلاطات = صفين × 3، و3 = سطور عريضة"""
    out = []
    if len(tiles) > 4:
        w = (960 - 40) // 3
        for r in range(0, len(tiles), 3):
            im = Image.new('RGBA', (960, 130), (0, 0, 0, 0))
            for i, (e, t) in enumerate(tiles[r:r + 3]): im.alpha_composite(tile(e, t, w, 130, acc), (960 - (i + 1) * w - i * 20, 0))
            out.append(im)
    else: out = [tile(e, t, 960, 100, acc) for e, t in tiles]
    return out
def post(j, logo):
    W, H = 1080, 1350; acc = ACC.get(j.get('acc'), ACC['blue']); im = bg(W, H, acc); brand(im, logo, 40); d = ImageDraw.Draw(im)
    txt(d, (W // 2, 240), j['l1'], 9, 96, INK, W - 120); txt(d, (W // 2, 358), j['l2'], 9, 96, acc, W - 120); txt(d, (W // 2, 446), j['sub'], 7, 38, GR, W - 120)
    R = rows(j['tiles'], acc); hh = sum(r.height for r in R) + 18 * (len(R) - 1); sh = scene(j['illus'], j.get('seed', 1), 1192 - hh - 505 - 30); im.alpha_composite(sh, ((W - sh.width) // 2, 505 - 48)); y = 1192 - hh
    for r in R: im.alpha_composite(r, (60, y)); y += r.height + 18
    phone(im, 1212, acc); return D._jpg(im)
def _run(cmd):
    r = subprocess.run(cmd, capture_output=True, timeout=900)
    if r.returncode: raise RuntimeError('ffmpeg ' + r.stderr.decode()[-160:])
def slide(s, logo, i, n, out, tmp, DUR):
    """شريحة: الكلام ثابت، الرسمة بتدخل من الجنب وبتتحرك بهدوء، والبلاطات بتظهر واحدة ورا التانية"""
    W, H = 1080, 1920; acc = ACC.get(s.get('acc'), ACC['blue']); im = bg(W, H, acc); kind = s.get('kind', '')
    d = ImageDraw.Draw(im); L = []
    if kind == 'end':
        l = D.logo_disc(logo, 330); L.append((l, (W - l.width) // 2, 330, 0)); txt(d, (W // 2, 790), 'أكسجين للصيانة', 9, 110, INK, W - 120); txt(d, (W // 2, 930), s['l1'], 9, 72, acc, W - 120); txt(d, (W // 2, 1030), s['l2'], 7, 46, GR, W - 120)
        R = rows(s['tiles'], acc); y = 1110
    else:
        brand(im, logo, 170); txt(d, (W // 2, 372), s['l1'], 9, 104, INK, W - 110); txt(d, (W // 2, 504), s['l2'], 9, 104, acc, W - 110); txt(d, (W // 2, 604), s['sub'], 7, 42, GR, W - 110)
        R = rows(s['tiles'], acc); hh = sum(r.height for r in R) + 18 * (len(R) - 1); sh = scene(s['illus'], s.get('seed', i + 1), 1440 - hh - 660 - 26); L.append((sh, (W - sh.width) // 2, 660 - 48, 1)); y = 1440 - hh
    for r in R: L.append((r, 60, y, 0)); y += r.height + 18
    phone(im, 1470, acc); d = ImageDraw.Draw(im); w = min(60, 800 // n)
    for k in range(n): x = W // 2 + (n * w) // 2 - (k + 1) * w; d.rounded_rectangle((x + 6, 1606, x + w - 6, 1616), 5, fill=(acc if k <= i else (203, 213, 225)) + (255,))
    im.convert('RGB').save(tmp + 'b.png', compress_level=1); cmd = ['nice', '-n', '15', 'ffmpeg', '-y', '-loglevel', 'error', '-loop', '1', '-framerate', '30', '-t', str(DUR), '-i', tmp + 'b.png']; fc = ''; last = '0:v'
    for k, (l, x, y, mv) in enumerate(L):
        l.save(tmp + f'{k}.png', compress_level=1); cmd += ['-loop', '1', '-framerate', '30', '-t', str(DUR), '-i', tmp + f'{k}.png']; st = .15 + k * .38
        X = f"{x}+max(0\\,1-(t-{st:.2f})/0.5)*max(0\\,1-(t-{st:.2f})/0.5)*{260 if mv else 120}"; Y = f"{y}+9*sin(t*1.5)" if mv or kind == 'end' and k == 0 else str(y)
        fc += f"[{k + 1}:v]format=yuva420p,fade=t=in:st={st:.2f}:d=0.35:alpha=1[l{k}];[{last}][l{k}]overlay=x='{X}':y='{Y}'[o{k}];"; last = f'o{k}'
    fc += f"[{last}]fade=t=in:st=0:d=0.22:color=white,fade=t=out:st={DUR - .22:.2f}:d=0.22:color=white,format=yuv420p[v]"
    _run(cmd + ['-filter_complex', fc, '-map', '[v]', '-t', str(DUR), '-r', '30', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '22', '-threads', '1', '-x264-params', 'rc-lookahead=8:sync-lookahead=0', out])
def long(j, logo, out):
    S = j['slides']; tmp = out + '.t-'; fs = []; T = 0
    for i, s in enumerate(S):
        DUR = float(s.get('dur', 5.6)); f = f'{tmp}{i}.mp4'; slide(s, logo, i, len(S), f, tmp, DUR); fs.append(f); T += DUR
    open(tmp + 'l.txt', 'w').write(''.join(f"file '{f}'\n" for f in fs)); a = j.get('audio_file')
    cmd = ['ffmpeg', '-y', '-loglevel', 'error', '-f', 'concat', '-safe', '0', '-i', tmp + 'l.txt'] + (['-stream_loop', '-1', '-i', a] if a else ['-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo'])
    _run(cmd + ['-map', '0:v', '-map', '1:a', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '128k', '-ar', '44100', '-af', f'afade=t=in:d=0.6,afade=t=out:st={T - 1.6:.2f}:d=1.5', '-t', f'{T:.2f}', '-movflags', '+faststart', out])
    for f in fs: os.remove(f)
    return T
