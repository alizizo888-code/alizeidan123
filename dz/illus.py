# رسومات أكسجين (علي 2026-12-21): مشاهد مرسومة جديدة بستايل بوستات فنيين التكييف (عدادات الفريون، مكيفات، عدة، غرف تبريد…)
# كل مشهد بيتغير مع الـseed (ألوان وأماكن وزوايا) فبيطلع منه صور كتير مختلفة. مفيش أشخاص.
import math, random, io
import cairocffi as cairo
from PIL import Image, ImageFilter

def _surf(S):
    s = cairo.ImageSurface(cairo.FORMAT_ARGB32, S, S); return s, cairo.Context(s)
def _pil(s):
    s.flush(); w, h = s.get_width(), s.get_height()
    return Image.frombuffer('RGBA', (w, h), bytes(s.get_data()), 'raw', 'BGRA', 0, 1).copy()
def rgb(h): h = h.lstrip('#'); return tuple(int(h[i:i + 2], 16) / 255 for i in (0, 2, 4))
def rr(c, x, y, w, h, r):
    c.new_sub_path(); c.arc(x + w - r, y + r, r, -math.pi / 2, 0); c.arc(x + w - r, y + h - r, r, 0, math.pi / 2)
    c.arc(x + r, y + h - r, r, math.pi / 2, math.pi); c.arc(x + r, y + r, r, math.pi, 3 * math.pi / 2); c.close_path()
def lin(c, x0, y0, x1, y1, stops):
    g = cairo.LinearGradient(x0, y0, x1, y1)
    for o, col in stops: g.add_color_stop_rgba(o, *(col if len(col) == 4 else (*col, 1)))
    c.set_source(g)
def rad(c, x, y, r, stops):
    g = cairo.RadialGradient(x, y, 0, x, y, r)
    for o, col in stops: g.add_color_stop_rgba(o, *(col if len(col) == 4 else (*col, 1)))
    c.set_source(g)

PALS = [('#0b2a6b', '#1d4ed8', '#f59e0b', '#ea580c'), ('#062c43', '#0ea5e9', '#22c55e', '#facc15'), ('#1e1b4b', '#6366f1', '#f43f5e', '#fb923c'),
        ('#042f2e', '#14b8a6', '#38bdf8', '#a3e635'), ('#111827', '#3b82f6', '#ef4444', '#f97316'), ('#0c4a6e', '#06b6d4', '#e879f9', '#fde047')]

# ---------------- خلفيات ----------------
def bg_smoke(c, S, R, pal):
    lin(c, 0, 0, 0, S, [(0, rgb(pal[0])), (1, tuple(v * .45 for v in rgb(pal[0])))]); c.paint()
    for i in range(14):
        x = R.uniform(-.1, 1.1) * S; y = R.uniform(-.1, .75) * S; r = R.uniform(.18, .38) * S
        col = rgb(pal[1] if x < S * .5 else pal[2]) if R.random() < .75 else rgb(pal[3])
        rad(c, x, y, r, [(0, (*col, .55)), (1, (*col, 0))]); c.arc(x, y, r, 0, 2 * math.pi); c.fill()
def bg_room(c, S, R, pal, wall='#1e3a5f'):
    lin(c, 0, 0, 0, S, [(0, rgb(wall)), (1, tuple(v * .6 for v in rgb(wall)))]); c.paint()
    c.set_line_width(3); c.set_source_rgba(0, 0, 0, .18)
    for row in range(0, int(S * .72), 46):
        c.move_to(0, row); c.line_to(S, row); c.stroke()
        off = 0 if (row // 46) % 2 else 60
        for x in range(off, S, 120): c.move_to(x, row); c.line_to(x, row + 46); c.stroke()
    lin(c, 0, S * .72, 0, S, [(0, rgb('#334155')), (1, rgb('#0f172a'))]); c.rectangle(0, S * .72, S, S * .28); c.fill()
    rad(c, S * .5, S * .3, S * .6, [(0, (*rgb(pal[1]), .25)), (1, (*rgb(pal[1]), 0))]); c.paint()

# ---------------- عناصر ----------------
def snowflake(c, x, y, r, a=.9, col=(1, 1, 1)):
    c.save(); c.translate(x, y); c.set_source_rgba(*col, a); c.set_line_width(max(2, r / 7)); c.set_line_cap(cairo.LINE_CAP_ROUND)
    for i in range(6):
        c.rotate(math.pi / 3); c.move_to(0, 0); c.line_to(0, -r); c.move_to(0, -r * .55); c.line_to(-r * .25, -r * .8); c.move_to(0, -r * .55); c.line_to(r * .25, -r * .8)
    c.stroke(); c.restore()
def drop(c, x, y, r, a=.85):
    c.save(); c.translate(x, y); c.move_to(0, -r * 1.6); c.curve_to(r * .9, -r * .3, r, r * .4, 0, r); c.curve_to(-r, r * .4, -r * .9, -r * .3, 0, -r * 1.6)
    lin(c, -r, -r, r, r, [(0, (.75, .93, 1, a)), (1, (.15, .55, .95, a))]); c.fill()
    c.set_source_rgba(1, 1, 1, .7); c.arc(-r * .3, -r * .1, r * .22, 0, 2 * math.pi); c.fill(); c.restore()
def bubble(c, x, y, r):
    c.set_source_rgba(.8, .95, 1, .18); c.arc(x, y, r, 0, 2 * math.pi); c.fill_preserve(); c.set_source_rgba(.9, .98, 1, .7); c.set_line_width(2); c.stroke()
    c.set_source_rgba(1, 1, 1, .8); c.arc(x - r * .35, y - r * .35, r * .18, 0, 2 * math.pi); c.fill()
def gauge(c, cx, cy, r, col, R):
    c.save()
    for i in range(36):   # حرف مسنن
        a = i * math.pi / 18; c.arc(cx + math.cos(a) * r * 1.02, cy + math.sin(a) * r * 1.02, r * .09, 0, 2 * math.pi)
    c.set_source_rgb(*[v * .8 for v in rgb(col)]); c.fill()
    rad(c, cx - r * .3, cy - r * .3, r * 1.4, [(0, tuple(min(1, v * 1.3) for v in rgb(col))), (1, rgb(col))]); c.arc(cx, cy, r, 0, 2 * math.pi); c.fill()
    rad(c, cx, cy - r * .2, r, [(0, (1, 1, 1)), (1, (.86, .9, .95))]); c.arc(cx, cy, r * .8, 0, 2 * math.pi); c.fill()
    c.set_source_rgb(.15, .15, .2)
    for i in range(41):
        a = math.radians(135 + i * 270 / 40); l = r * (.12 if i % 5 == 0 else .06); c.set_line_width(3 if i % 5 == 0 else 1.5)
        c.move_to(cx + math.cos(a) * r * .74, cy + math.sin(a) * r * .74); c.line_to(cx + math.cos(a) * (r * .74 - l), cy + math.sin(a) * (r * .74 - l)); c.stroke()
    c.set_source_rgba(*rgb('#dc2626'), .9); c.set_line_width(r * .04); c.arc(cx, cy, r * .56, math.radians(300), math.radians(405)); c.stroke()
    c.set_source_rgb(.1, .1, .15); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(r * .16)
    for t, dy in (('psi', .32), ('bar', .48)): e = c.text_extents(t); c.move_to(cx - e[2] / 2, cy + r * dy); c.show_text(t)
    a = math.radians(R.uniform(200, 340)); c.set_line_width(r * .05); c.set_line_cap(cairo.LINE_CAP_ROUND)
    c.move_to(cx, cy); c.line_to(cx + math.cos(a) * r * .62, cy + math.sin(a) * r * .62); c.stroke()
    c.arc(cx, cy, r * .09, 0, 2 * math.pi); c.fill()
    c.set_source_rgba(1, 1, 1, .35); c.arc(cx - r * .25, cy - r * .35, r * .35, math.pi, 1.8 * math.pi); c.set_line_width(r * .06); c.stroke()
    c.restore()
def hose(c, pts, col, w):
    c.set_line_cap(cairo.LINE_CAP_ROUND); c.move_to(*pts[0]); c.curve_to(*pts[1], *pts[2], *pts[3])
    c.set_source_rgb(*[v * .6 for v in rgb(col)]); c.set_line_width(w + 6); c.stroke_preserve(); c.set_source_rgb(*rgb(col)); c.set_line_width(w); c.stroke_preserve()
    c.set_source_rgba(1, 1, 1, .35); c.set_line_width(w * .25); c.stroke()
def brass(c, x, y, w, h):
    lin(c, x, 0, x + w, 0, [(0, rgb('#a16207')), (.4, rgb('#fde68a')), (1, rgb('#92400e'))]); c.rectangle(x, y, w, h); c.fill()
    c.set_source_rgba(0, 0, 0, .25); c.set_line_width(1.5)
    for k in range(int(h // 6)): c.move_to(x, y + k * 6); c.line_to(x + w, y + k * 6); c.stroke()
def manifold(c, cx, cy, s, R):
    hw = s * .48
    # الخراطيم
    for i, col in enumerate(('#2563eb', '#facc15', '#dc2626')):
        x = cx + (i - 1) * s * .2; hose(c, [(x, cy + s * .2), (x + (i - 1) * s * .15, cy + s * .7), (x + (i - 1) * s * .5 + R.uniform(-60, 60), cy + s * .9), (x + (i - 1) * s * .7, cy + s * 1.6)], col, s * .075)
    for i in range(3): brass(c, cx + (i - 1) * s * .2 - s * .04, cy + s * .1, s * .08, s * .16)
    lin(c, 0, cy - s * .12, 0, cy + s * .14, [(0, rgb('#3b82f6')), (1, rgb('#1e3a8a'))]); rr(c, cx - hw, cy - s * .12, hw * 2, s * .26, s * .06); c.fill()
    c.set_source_rgb(1, 1, 1); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(s * .07); e = c.text_extents('OXYGEN'); c.move_to(cx - e[2] / 2, cy - s * .02); c.show_text('OXYGEN')
    for side, col, t in ((-1, '#2563eb', 'LOW'), (1, '#dc2626', 'HIGH')):
        kx = cx + side * hw * .78; rad(c, kx - 10, cy - 10, s * .16, [(0, tuple(min(1, v * 1.4) for v in rgb(col))), (1, rgb(col))]); c.arc(kx, cy, s * .13, 0, 2 * math.pi); c.fill()
        c.set_source_rgb(1, 1, 1); c.set_line_width(3); c.arc(kx, cy, s * .09, 0, 2 * math.pi); c.stroke(); c.set_font_size(s * .045); e = c.text_extents(t); c.move_to(kx - e[2] / 2, cy + e[3] / 2); c.show_text(t)
    c.set_source_rgb(*rgb('#cbd5e1')); c.set_line_width(s * .03); c.move_to(cx, cy - s * .12); c.curve_to(cx, cy - s * .6, cx + s * .35, cy - s * .62, cx + s * .3, cy - s * .35); c.stroke()
    gauge(c, cx - s * .27, cy - s * .38, s * .27, '#2563eb', R); gauge(c, cx + s * .27, cy - s * .38, s * .27, '#dc2626', R)
def ac_indoor(c, x, y, w, R, open_=False):
    h = w * .3; c.save()
    c.set_source_rgba(0, 0, 0, .3); rr(c, x + 10, y + 18, w, h, h * .25); c.fill()
    lin(c, 0, y, 0, y + h, [(0, rgb('#ffffff')), (.7, rgb('#e2e8f0')), (1, rgb('#94a3b8'))]); rr(c, x, y, w, h, h * .25); c.fill()
    c.set_source_rgba(0, 0, 0, .12); c.set_line_width(2)
    for k in range(5): c.move_to(x + w * .06, y + h * (.18 + k * .1)); c.line_to(x + w * .94, y + h * (.18 + k * .1)); c.stroke()
    c.set_source_rgb(*rgb('#1e293b')); rr(c, x + w * .1, y + h * .72, w * .8, h * .14, h * .07); c.fill()
    c.set_source_rgb(*rgb('#0f172a')); rr(c, x + w * .72, y + h * .22, w * .15, h * .26, 8); c.fill()
    c.set_source_rgb(*rgb('#22d3ee')); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(h * .2); c.move_to(x + w * .735, y + h * .42); c.show_text(f'{R.choice([16, 18, 20, 22])}°')
    if open_:
        c.set_source_rgba(*rgb('#94a3b8'), .9); rr(c, x + w * .05, y - h * .55, w * .9, h * .6, 18); c.fill()
        c.set_source_rgba(0, 0, 0, .25); c.set_line_width(3)
        for k in range(30): xx = x + w * .08 + k * w * .84 / 30; c.move_to(xx, y - h * .5); c.line_to(xx, y); c.stroke()
    c.restore()
def airflow(c, x, y, w, R, col=(.6, .9, 1)):
    c.set_line_cap(cairo.LINE_CAP_ROUND)
    for k in range(7):
        xx = x + w * (.1 + k * .13); c.move_to(xx, y)
        c.curve_to(xx + R.uniform(-40, 40), y + 120, xx + R.uniform(-80, 80), y + 220, xx + R.uniform(-120, 120), y + 330)
        c.set_source_rgba(*col, .5); c.set_line_width(R.uniform(5, 10)); c.stroke()
def ac_outdoor(c, x, y, w, R):
    h = w * .72; c.set_source_rgba(0, 0, 0, .35); rr(c, x + 14, y + 20, w, h, 18); c.fill()
    lin(c, x, y, x + w, y + h, [(0, rgb('#f8fafc')), (1, rgb('#cbd5e1'))]); rr(c, x, y, w, h, 18); c.fill()
    cx, cy, r = x + w * .4, y + h * .5, h * .38
    c.set_source_rgb(*rgb('#1e293b')); c.arc(cx, cy, r, 0, 2 * math.pi); c.fill()
    c.set_source_rgba(1, 1, 1, .5); c.set_line_width(3)
    for k in range(1, 7): c.arc(cx, cy, r * k / 7, 0, 2 * math.pi); c.stroke()
    for k in range(12): a = k * math.pi / 6; c.move_to(cx, cy); c.line_to(cx + math.cos(a) * r, cy + math.sin(a) * r); c.stroke()
    c.set_source_rgb(*rgb('#475569'))
    for k in range(3): a = k * 2 * math.pi / 3 + R.random(); c.move_to(cx, cy); c.curve_to(cx + math.cos(a) * r * .9, cy + math.sin(a) * r * .9, cx + math.cos(a + .6) * r * .9, cy + math.sin(a + .6) * r * .9, cx, cy); c.fill()
    c.set_source_rgb(*rgb('#e2e8f0')); c.arc(cx, cy, r * .12, 0, 2 * math.pi); c.fill()
    c.set_source_rgba(0, 0, 0, .2); c.set_line_width(4)
    for k in range(9): yy = y + h * (.15 + k * .085); c.move_to(x + w * .8, yy); c.line_to(x + w * .95, yy); c.stroke()
def wrench(c, x, y, L, ang):
    c.save(); c.translate(x, y); c.rotate(ang)
    lin(c, 0, -L * .05, 0, L * .05, [(0, rgb('#f1f5f9')), (.5, rgb('#94a3b8')), (1, rgb('#475569'))]); rr(c, 0, -L * .05, L, L * .1, L * .05); c.fill()
    c.set_line_width(L * .09); c.set_line_cap(cairo.LINE_CAP_ROUND); c.arc(L * 1.02, 0, L * .1, .7, 2 * math.pi - .7); c.stroke()
    c.set_source_rgb(*rgb('#f59e0b')); rr(c, L * .08, -L * .055, L * .4, L * .11, L * .05); c.fill(); c.restore()
def cylinder(c, x, y, h, col, label):
    w = h * .45; c.set_source_rgba(0, 0, 0, .3); rr(c, x + 10, y + 14, w, h, w * .35); c.fill()
    lin(c, x, 0, x + w, 0, [(0, tuple(v * .7 for v in rgb(col))), (.35, tuple(min(1, v * 1.25) for v in rgb(col))), (1, tuple(v * .6 for v in rgb(col)))]); rr(c, x, y, w, h, w * .35); c.fill()
    c.set_source_rgb(*rgb('#cbd5e1')); rr(c, x + w * .3, y - h * .12, w * .4, h * .14, 6); c.fill(); c.set_source_rgb(*rgb('#1e293b')); c.arc(x + w * .5, y - h * .14, w * .14, 0, 2 * math.pi); c.fill()
    c.set_source_rgb(1, 1, 1); rr(c, x + w * .1, y + h * .35, w * .8, h * .22, 8); c.fill()
    c.set_source_rgb(.1, .1, .15); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(w * .22); e = c.text_extents(label); c.move_to(x + w / 2 - e[2] / 2, y + h * .5); c.show_text(label)
def coil(c, x, y, r):
    for k in range(9):
        c.set_source_rgb(*[min(1, v * (0.8 + k * .03)) for v in rgb('#c2410c')]); c.set_line_width(r * .09)
        c.save(); c.translate(x, y); c.scale(1, .45); c.arc(0, -k * r * .06 / .45, r, 0, 2 * math.pi); c.restore(); c.stroke()
    c.set_source_rgba(1, .85, .6, .5); c.set_line_width(r * .025)
    c.save(); c.translate(x, y); c.scale(1, .45); c.arc(0, 0, r * .98, math.pi * 1.1, math.pi * 1.6); c.restore(); c.stroke()
def multimeter(c, x, y, w):
    h = w * 1.6; lin(c, 0, y, 0, y + h, [(0, rgb('#facc15')), (1, rgb('#ca8a04'))]); rr(c, x, y, w, h, 18); c.fill()
    c.set_source_rgb(*rgb('#1f2937')); rr(c, x + w * .1, y + h * .08, w * .8, h * .82, 12); c.fill()
    c.set_source_rgb(*rgb('#a7f3d0')); rr(c, x + w * .18, y + h * .14, w * .64, h * .2, 8); c.fill()
    c.set_source_rgb(.1, .2, .15); c.select_font_face('DejaVu Sans Mono', 0, 1); c.set_font_size(w * .2); c.move_to(x + w * .24, y + h * .29); c.show_text('220V')
    c.set_source_rgb(*rgb('#475569')); c.arc(x + w * .5, y + h * .58, w * .22, 0, 2 * math.pi); c.fill(); c.set_source_rgb(1, 1, 1); c.set_line_width(5); c.move_to(x + w * .5, y + h * .58); c.line_to(x + w * .62, y + h * .48); c.stroke()
def toolbox(c, x, y, w, col='#ea580c'):
    h = w * .5; lin(c, 0, y, 0, y + h, [(0, rgb(col)), (1, tuple(v * .6 for v in rgb(col)))]); rr(c, x, y, w, h, 14); c.fill()
    c.set_source_rgb(*rgb('#1f2937')); c.rectangle(x, y + h * .35, w, h * .12); c.fill(); c.set_line_width(14); c.arc(x + w / 2, y, w * .18, math.pi, 2 * math.pi); c.stroke()
def drill(c, x, y, s):
    lin(c, 0, y, 0, y + s * .4, [(0, rgb('#14b8a6')), (1, rgb('#0f766e'))]); rr(c, x, y, s, s * .38, s * .12); c.fill()
    rr(c, x + s * .45, y + s * .3, s * .22, s * .6, s * .06); c.fill(); c.set_source_rgb(*rgb('#1f2937')); rr(c, x + s * .4, y + s * .85, s * .32, s * .18, 10); c.fill()
    c.set_source_rgb(*rgb('#94a3b8')); c.rectangle(x - s * .45, y + s * .15, s * .45, s * .06); c.fill()
def thermo(c, x, y, h, txt, col='#38bdf8'):
    w = h * .5; c.set_source_rgb(*rgb('#0f172a')); rr(c, x, y, w * 2.2, h * .7, 16); c.fill()
    c.set_source_rgb(*rgb(col)); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(h * .38); e = c.text_extents(txt); c.set_font_size(h * .38 * min(1, w * 1.8 / max(1, e[2]))); e = c.text_extents(txt); c.move_to(x + w * 1.1 - e[2] / 2, y + h * .5); c.show_text(txt)
def box(c, x, y, w, h, col='#b45309'):
    lin(c, x, y, x + w, y + h, [(0, rgb(col)), (1, tuple(v * .65 for v in rgb(col)))]); c.rectangle(x, y, w, h); c.fill()
    c.set_source_rgba(1, 1, 1, .25); c.rectangle(x + w * .42, y, w * .16, h); c.fill()
def sparkle(c, x, y, r, col=(1, 1, 1)):
    c.set_source_rgba(*col, .9); c.move_to(x, y - r); c.curve_to(x, y, x, y, x + r, y); c.curve_to(x, y, x, y, x, y + r); c.curve_to(x, y, x, y, x - r, y); c.curve_to(x, y, x, y, x, y - r); c.fill()

# ---------------- المشاهد ----------------
def scene_gauges(c, S, R, pal):
    bg_smoke(c, S, R, pal); ac_outdoor(c, -S * .08, S * .22, S * .45, R); toolbox(c, S * .68, S * .66, S * .32)
    wrench(c, S * .58, S * .9, S * .38, -.35); c.save(); c.translate(S * .52, S * .6); c.rotate(R.uniform(-.12, .12)); manifold(c, R.uniform(-.04, .04) * S, 0, S * R.uniform(.52, .62), R); c.restore()
def scene_cooling(c, S, R, pal):
    bg_room(c, S, R, pal, R.choice(['#1e3a5f', '#14324a', '#2d2a5a'])); ac_indoor(c, S * .12, S * .14, S * .76, R); airflow(c, S * .12, S * .38, S * .76, R)
    for _ in range(16): snowflake(c, R.uniform(.05, .95) * S, R.uniform(.4, .85) * S, R.uniform(14, 34), R.uniform(.5, .95))
    thermo(c, S * .08, S * .78, S * .16, f'{R.choice([16, 18, 20])}°C')
def scene_wash(c, S, R, pal):
    bg_room(c, S, R, pal, '#0c4a6e'); ac_indoor(c, S * .14, S * .3, S * .72, R, open_=True)
    for _ in range(26): drop(c, R.uniform(.1, .9) * S, R.uniform(.5, .95) * S, R.uniform(8, 20))
    for _ in range(18): bubble(c, R.uniform(0, 1) * S, R.uniform(.05, .9) * S, R.uniform(10, 40))
    for _ in range(6): sparkle(c, R.uniform(.1, .9) * S, R.uniform(.1, .5) * S, R.uniform(14, 28))
    # مسدس الرش
    c.save(); c.translate(S * .82, S * .7); c.rotate(-.5); lin(c, 0, 0, 0, 60, [(0, rgb('#f43f5e')), (1, rgb('#9f1239'))]); rr(c, 0, 0, S * .2, S * .06, 14); c.fill(); rr(c, S * .14, 0, S * .05, S * .14, 10); c.fill()
    c.set_source_rgb(*rgb('#cbd5e1')); c.rectangle(-S * .08, S * .02, S * .08, S * .02); c.fill(); c.restore()
def scene_install(c, S, R, pal):
    bg_room(c, S, R, pal, '#3f3f46'); ac_indoor(c, S * .2, S * .16, S * .6, R)
    c.set_source_rgb(*rgb('#c2410c')); c.set_line_width(14); c.move_to(S * .78, S * .3); c.curve_to(S * .9, S * .32, S * .92, S * .5, S * .92, S * .72); c.stroke()
    c.set_source_rgb(*rgb('#e2e8f0')); c.set_line_width(20); c.move_to(S * .74, S * .3); c.curve_to(S * .86, S * .33, S * .87, S * .5, S * .87, S * .72); c.stroke()
    drill(c, S * .12, S * .62, S * .24); coil(c, S * .62, S * .86, S * .14); wrench(c, S * .3, S * .92, S * .3, .2)
    c.set_source_rgb(*rgb('#facc15')); rr(c, S * .2, S * .5, S * .6, S * .05, 8); c.fill(); c.set_source_rgb(*rgb('#22c55e')); rr(c, S * .47, S * .507, S * .06, S * .035, 6); c.fill()
def scene_cold(c, S, R, pal):
    lin(c, 0, 0, S, S, [(0, rgb('#e0f2fe')), (1, rgb('#7dd3fc'))]); c.paint()
    lin(c, 0, 0, 0, S, [(0, rgb('#f8fafc')), (1, rgb('#cbd5e1'))]); rr(c, S * .22, S * .1, S * .56, S * .72, 20); c.fill()
    c.set_source_rgba(0, 0, 0, .15); c.set_line_width(3)
    for k in range(1, 6): c.move_to(S * .22, S * (.1 + k * .12)); c.line_to(S * .78, S * (.1 + k * .12)); c.stroke()
    c.set_source_rgb(*rgb('#475569')); rr(c, S * .68, S * .38, S * .05, S * .2, 10); c.fill()
    thermo(c, S * .36, S * .16, S * .175, f'-{R.choice([18, 20, 22])}°C', '#f43f5e')
    for i in range(4): box(c, S * (.02 + i * .07), S * (.74 - (i % 2) * .1), S * .16, S * .16, R.choice(['#b45309', '#92400e', '#a16207']))
    for i in range(3): box(c, S * (.8 + (i % 2) * .05), S * (.7 - i * .14), S * .16, S * .14, '#0369a1')
    for _ in range(30): snowflake(c, R.uniform(0, 1) * S, R.uniform(0, .7) * S, R.uniform(10, 30), R.uniform(.5, .95), rgb('#0ea5e9'))
def scene_gas(c, S, R, pal):
    bg_room(c, S, R, pal, '#1e3a8a'); labs = [('R410A', '#f472b6'), ('R32', '#38bdf8'), ('R22', '#4ade80'), ('R134a', '#5eead4')]; R.shuffle(labs)
    for i, (t, col) in enumerate(labs[:3]): cylinder(c, S * (.06 + i * .3), S * (.42 + (i % 2) * .06), S * .4, col, t)
    coil(c, S * .8, S * .88, S * .13); gauge(c, S * .78, S * .2, S * .11, '#dc2626', R); gauge(c, S * .55, S * .2, S * .11, '#2563eb', R)
def scene_tools(c, S, R, pal):
    bg_room(c, S, R, pal, '#1f2937'); c.set_source_rgb(*rgb('#374151')); rr(c, S * .06, S * .06, S * .88, S * .55, 16); c.fill()
    c.set_source_rgba(0, 0, 0, .35)
    for i in range(16):
        for j in range(10): c.arc(S * (.1 + i * .053), S * (.1 + j * .052), 3.5, 0, 2 * math.pi); c.fill()
    for i in range(3): wrench(c, S * (.12 + i * .08), S * .14, S * .32, math.pi / 2)
    gauge(c, S * .55, S * .24, S * .1, '#2563eb', R); gauge(c, S * .78, S * .24, S * .1, '#dc2626', R); coil(c, S * .66, S * .5, S * .1)
    multimeter(c, S * .08, S * .64, S * .17); toolbox(c, S * .34, S * .76, S * .3, R.choice(['#ea580c', '#dc2626', '#2563eb'])); cylinder(c, S * .74, S * .56, S * .36, '#f472b6', 'R410A')
def scene_outdoor(c, S, R, pal):
    lin(c, 0, 0, 0, S, [(0, rgb('#f59e0b')), (.5, rgb('#fb923c')), (1, rgb('#7c2d12'))]); c.paint()
    rad(c, S * .8, S * .15, S * .3, [(0, (1, 1, .8, 1)), (1, (1, .8, .3, 0))]); c.paint()
    c.set_source_rgba(1, 1, 1, .25); c.set_line_width(6)
    for k in range(5): y = S * (.08 + k * .06); c.move_to(S * .05, y); c.curve_to(S * .2, y - 20, S * .3, y + 20, S * .45, y); c.stroke()
    ac_outdoor(c, S * .12, S * .4, S * .7, R)
    for _ in range(10): snowflake(c, R.uniform(.15, .8) * S, R.uniform(.4, .85) * S, R.uniform(12, 24), .8)
    wrench(c, S * .62, S * .93, S * .3, -.2)
# ---------------- مشاهد المناسبات (2026-12-22) ----------------
def crescent(c, S, x, y, r, col='#fde68a'):
    rad(c, x, y, r * 2.4, [(0, (*rgb(col), .35)), (1, (*rgb(col), 0))]); c.arc(x, y, r * 2.4, 0, 2 * math.pi); c.fill()
    d = r * .5; h = math.sqrt(r * r - (d / 2) ** 2); a = math.atan2(h, d / 2)   # هلال = دايرة ناقص دايرة
    c.save(); c.translate(x, y); c.rotate(-.45); c.new_path(); c.arc(0, 0, r, a, 2 * math.pi - a); c.arc_negative(d, 0, r, math.pi + a, math.pi - a); c.close_path()
    lin(c, -r, -r, r, r, [(0, rgb('#fffbeb')), (1, rgb(col))]); c.fill(); c.restore()
def stars(c, S, R, n=46, ymax=.6):
    for _ in range(n): c.set_source_rgba(1, 1, 1, R.uniform(.35, .95)); c.arc(R.random() * S, R.random() * S * ymax, R.uniform(1.5, 4), 0, 2 * math.pi); c.fill()
def lantern(c, x, y0, y, w, col):
    """فانوس متعلق"""
    c.set_source_rgba(*rgb('#fcd34d'), .8); c.set_line_width(4); c.move_to(x, y0); c.line_to(x, y - w * .62); c.stroke(); g = rgb('#f59e0b'); h = w * 1.25
    rad(c, x, y + h * .5, w * 1.7, [(0, (1, .8, .3, .5)), (1, (1, .8, .3, 0))]); c.arc(x, y + h * .5, w * 1.7, 0, 2 * math.pi); c.fill()
    c.set_source_rgb(*g); c.set_line_width(5); c.arc(x, y - w * .52, w * .1, 0, 2 * math.pi); c.stroke()
    c.move_to(x - w * .42, y); c.curve_to(x - w * .36, y - w * .34, x - w * .1, y - w * .3, x, y - w * .45); c.curve_to(x + w * .1, y - w * .3, x + w * .36, y - w * .34, x + w * .42, y); c.close_path(); lin(c, x - w * .4, y, x + w * .4, y, [(0, rgb('#b45309')), (.5, rgb('#fde68a')), (1, rgb('#b45309'))]); c.fill()
    c.move_to(x - w * .4, y); c.line_to(x - w * .5, y + h * .45); c.line_to(x - w * .34, y + h); c.line_to(x + w * .34, y + h); c.line_to(x + w * .5, y + h * .45); c.line_to(x + w * .4, y); c.close_path()
    rad(c, x, y + h * .5, w * .7, [(0, (1, .97, .75, 1)), (.55, (*rgb(col), .95)), (1, (*rgb(col), .8))]); c.fill_preserve(); c.set_source_rgb(*g); c.set_line_width(6); c.stroke()
    for k in (-.17, .17): c.move_to(x + w * k, y); c.line_to(x + w * k * 1.3, y + h * .45); c.line_to(x + w * k * .9, y + h); c.set_line_width(4); c.stroke()
    c.move_to(x - w * .5, y + h * .45); c.line_to(x + w * .5, y + h * .45); c.stroke(); rr(c, x - w * .4, y + h, w * .8, w * .14, 6); c.set_source_rgb(*g); c.fill()
def mosque(c, S, yb, col, R):
    c.set_source_rgba(*rgb(col), 1); c.rectangle(0, yb, S, S - yb); c.fill()
    for x, w, h in [(.02, .2, .07), (.3, .3, .1), (.68, .24, .08)]:
        X, W_, H_ = x * S, w * S, h * S; c.rectangle(X, yb - H_, W_, H_ + 4); c.fill(); r = W_ * .3; cx = X + W_ / 2
        c.move_to(cx - r, yb - H_); c.curve_to(cx - r * 1.25, yb - H_ - r * .9, cx - r * .3, yb - H_ - r * 1.15, cx, yb - H_ - r * 1.6); c.curve_to(cx + r * .3, yb - H_ - r * 1.15, cx + r * 1.25, yb - H_ - r * .9, cx + r, yb - H_); c.close_path(); c.fill()
    for x in (.25, .63, .95):
        X = x * S; w = S * .022; H_ = S * R.uniform(.24, .28); c.rectangle(X - w / 2, yb - H_, w, H_ + 4); c.fill(); c.rectangle(X - w, yb - H_ * .72, w * 2, S * .012); c.fill()
        c.move_to(X - w * .8, yb - H_); c.line_to(X, yb - H_ - S * .05); c.line_to(X + w * .8, yb - H_); c.close_path(); c.fill()
def scene_ramadan(c, S, R, pal):
    a, b, m = R.choice([('#1e1b4b', '#5b21b6', '#0f0a2e'), ('#0c1f4a', '#1d4ed8', '#071230'), ('#052e2b', '#0f766e', '#031a19')])
    lin(c, 0, 0, 0, S, [(0, rgb(a)), (.62, rgb(b)), (1, rgb(m))]); c.paint(); stars(c, S, R); mosque(c, S, S * .72, m, R)
    crescent(c, S, S * .8, S * .32, S * .085); ac_indoor(c, S * .3, S * .3, S * .36, R)
    cols = ['#f97316', '#22d3ee', '#f43f5e', '#a3e635']; R.shuffle(cols)
    for i, (x, y, w) in enumerate([(.1, .3, .12), (.22, .17, .075), (.93, .5, .085)]): lantern(c, x * S, 0, y * S, w * S, cols[i])
    for _ in range(8): snowflake(c, R.uniform(.34, .64) * S, R.uniform(.47, .6) * S, R.uniform(9, 17), .75)
def balloon(c, x, y, r, col):
    c.set_source_rgba(1, 1, 1, .6); c.set_line_width(3); c.move_to(x, y + r * 1.2); c.curve_to(x - r * .4, y + r * 2, x + r * .4, y + r * 2.6, x, y + r * 3.6); c.stroke()
    c.save(); c.translate(x, y); c.scale(1, 1.18); c.arc(0, 0, r, 0, 2 * math.pi); c.restore(); rad(c, x - r * .3, y - r * .4, r * 1.6, [(0, (1, 1, 1, .95)), (.35, rgb(col)), (1, tuple(v * .6 for v in rgb(col)))]); c.fill()
def scene_eid(c, S, R, pal):
    a, b = R.choice([('#0f766e', '#042f2e'), ('#7c3aed', '#1e1b4b'), ('#be185d', '#3b0a24'), ('#0369a1', '#082f49')]); lin(c, 0, 0, 0, S, [(0, rgb(b)), (.5, rgb(a)), (1, rgb(b))]); c.paint(); stars(c, S, R, 24, .4)
    P = ['#fde047', '#fb7185', '#38bdf8', '#a3e635', '#fff7ed']
    for k, y0 in enumerate((.2, .24)):   # زينة مثلثات
        for i in range(13):
            t = i / 12; x = t * S; y = S * (y0 + .07 * math.sin(math.pi * ((t * 2) % 1))); w = S * .032; c.move_to(x - w, y); c.line_to(x + w, y); c.line_to(x, y + w * 1.7); c.close_path(); c.set_source_rgb(*rgb(P[(i + k * 2) % 5])); c.fill()
    crescent(c, S, S * .84, S * .42, S * .07); ac_indoor(c, S * .3, S * .36, S * .4, R)
    for x, y, r in [(.1, .4, .062), (.2, .5, .05), (.93, .62, .05), (.78, .68, .045)]: balloon(c, x * S, y * S, r * S, R.choice(P[:4]))
    for _ in range(70):
        c.save(); c.translate(R.random() * S, R.uniform(.18, .98) * S); c.rotate(R.random() * 6); c.set_source_rgba(*rgb(R.choice(P)), .9); c.rectangle(-7, -4, 14, 8); c.fill(); c.restore()
def palm(c, x, yb, h, col='#052e16'):
    c.set_source_rgb(*rgb(col)); c.move_to(x - h * .035, yb); c.curve_to(x - h * .02, yb - h * .5, x + h * .03, yb - h * .8, x + h * .03, yb - h); c.line_to(x + h * .06, yb - h); c.curve_to(x + h * .07, yb - h * .8, x + h * .03, yb - h * .5, x + h * .045, yb); c.close_path(); c.fill()
    tx, ty = x + h * .045, yb - h
    for ang in (-2.9, -2.5, -2.05, -1.57, -1.1, -.64, -.25, .1, 3.05):
        L = h * .42; ex, ey = tx + math.cos(ang) * L, ty + math.sin(ang) * L + h * .12; mx, my = tx + math.cos(ang) * L * .55, ty + math.sin(ang) * L * .8 - h * .05
        c.move_to(tx, ty); c.curve_to(mx, my - h * .03, mx, my - h * .03, ex, ey); c.curve_to(mx, my + h * .06, mx, my + h * .06, tx, ty); c.close_path(); c.fill()
def scene_saudi(c, S, R, pal):
    lin(c, 0, 0, 0, S, [(0, rgb('#064e3b')), (.45, rgb('#059669')), (.7, rgb('#a7f3d0')), (1, rgb('#065f46'))]); c.paint(); stars(c, S, R, 20, .25)
    rad(c, S * .5, S * .56, S * .34, [(0, (1, 1, .9, .95)), (.35, (1, .95, .7, .5)), (1, (1, .95, .7, 0))]); c.paint()
    c.set_source_rgb(*rgb('#0b6b4f'))   # بيوت طين نجدية
    for x, w, h in [(.3, .16, .12), (.44, .12, .19), (.55, .18, .1)]:
        X, W_, Y = x * S, w * S, S * (.68 - h); c.rectangle(X, Y, W_, h * S + 20); c.fill(); n = max(3, int(W_ / 34))
        for i in range(n): xx = X + W_ * (i + .5) / n; c.move_to(xx - 13, Y); c.line_to(xx, Y - 24); c.line_to(xx + 13, Y); c.close_path(); c.fill()
    c.set_source_rgba(1, .95, .7, .85)
    for x, y in [(.35, .61), (.4, .61), (.49, .55), (.49, .62), (.6, .63), (.67, .63)]: c.move_to(x * S - 9, y * S); c.line_to(x * S, y * S - 14); c.line_to(x * S + 9, y * S); c.close_path(); c.fill()
    for y, col, k in [(.7, '#047857', 0), (.78, '#065f46', 2), (.88, '#064e3b', 4)]:
        c.move_to(0, S); c.line_to(0, S * y); c.curve_to(S * .3, S * (y - .07 + k * .01), S * .6, S * (y + .08), S, S * (y - .02)); c.line_to(S, S); c.close_path(); c.set_source_rgb(*rgb(col)); c.fill()
    for x, yb, h in [(.12, .8, .42), (.24, .77, .28), (.86, .8, .46), (.76, .77, .26)]: palm(c, x * S, yb * S, h * S)
def scene_hotel(c, S, R, pal):
    lin(c, 0, 0, 0, S, [(0, rgb('#0b1b3a')), (.7, rgb('#1e4b8f')), (1, rgb('#0b1b3a'))]); c.paint(); stars(c, S, R, 30, .4); x = 0
    while x < S:
        w = R.uniform(.12, .19) * S; h = R.uniform(.36, .62) * S; Y = S * .84 - h; col = R.choice(['#12305c', '#173a6e', '#0f284d']); c.set_source_rgb(*rgb(col)); c.rectangle(x, Y, w, h); c.fill()
        for i in range(4):
            for k in range(int(h / 52)):
                lit = R.random() < .55; c.set_source_rgba(*(rgb('#fde68a') if lit else rgb('#0b1b3a')), .95 if lit else .6); c.rectangle(x + w * (.1 + i * .22), Y + 18 + k * 52, w * .13, 28); c.fill()
        x += w + S * .012
    c.set_source_rgb(*rgb('#0f172a')); c.rectangle(0, S * .82, S, S * .18); c.fill(); ac_outdoor(c, S * .5, S * .38, S * .42, R)
    for _ in range(8): snowflake(c, R.uniform(.1, .9) * S, R.uniform(.3, .8) * S, R.uniform(10, 20), .8)
def scene_vrf(c, S, R, pal):
    """تكييف مركزي: وحدات VRF على السطح + دكت"""
    a, b = R.choice([('#0ea5e9', '#bae6fd'), ('#0f766e', '#99f6e4'), ('#1d4ed8', '#bfdbfe')]); lin(c, 0, 0, 0, S, [(0, rgb(a)), (.75, rgb(b)), (1, (1, 1, 1))]); c.paint()
    x = 0
    while x < S: w = R.uniform(.07, .13) * S; h = R.uniform(.12, .3) * S; c.set_source_rgba(1, 1, 1, .28); c.rectangle(x, S * .6 - h, w, h); c.fill(); x += w + 8
    lin(c, 0, S * .58, 0, S, [(0, rgb('#cbd5e1')), (1, rgb('#94a3b8'))]); c.rectangle(0, S * .58, S, S * .42); c.fill()
    for i in range(3):   # وحدات VRF
        X, Y, W_, H_ = S * (.05 + i * .225), S * .16, S * .205, S * .44
        c.set_source_rgba(0, 0, 0, .18); rr(c, X + 10, Y + 14, W_, H_, 14); c.fill(); lin(c, X, Y, X + W_, Y, [(0, (1, 1, 1)), (1, rgb('#dbe4ee'))]); rr(c, X, Y, W_, H_, 14); c.fill()
        c.set_source_rgb(*rgb('#334155')); rr(c, X + W_ * .1, Y - S * .022, W_ * .8, S * .026, 6); c.fill()
        for k in (0, 1):
            cx, cy, r = X + W_ / 2, Y + H_ * (.24 + k * .4), W_ * .36; c.set_source_rgb(*rgb('#1e293b')); c.arc(cx, cy, r, 0, 2 * math.pi); c.fill(); t0 = R.random() * 6
            for q in range(5):
                t = t0 + q * 2 * math.pi / 5; c.move_to(cx, cy); c.arc(cx, cy, r * .86, t, t + .62); c.close_path(); c.set_source_rgb(*rgb('#64748b')); c.fill()
            c.set_line_width(2.5); c.set_source_rgba(.8, .87, .95, .8)
            for q in (.4, .65, .92): c.arc(cx, cy, r * q, 0, 2 * math.pi); c.stroke()
            c.set_source_rgb(*rgb('#e2e8f0')); c.arc(cx, cy, r * .15, 0, 2 * math.pi); c.fill()
        c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(S * .026); c.set_source_rgb(*rgb('#0369a1')); e = c.text_extents('VRF'); c.move_to(X + W_ / 2 - e[2] / 2, Y + H_ * .955); c.show_text('VRF')
    for k, col in ((0, '#c2703d'), (1, '#e2e8f0')):   # مواسير
        c.set_source_rgb(*rgb(col)); c.set_line_width(S * .014); y = S * (.625 + k * .025); c.move_to(S * .08, y); c.line_to(S * .79, y); c.stroke()
    lin(c, S * .77, 0, S * .97, 0, [(0, rgb('#f1f5f9')), (.5, rgb('#cbd5e1')), (1, rgb('#94a3b8'))]); c.rectangle(S * .77, S * .28, S * .19, S * .34); c.fill()   # دكت
    c.set_source_rgba(.28, .35, .45, .55); c.set_line_width(4)
    for k in range(1, 5): c.move_to(S * .77, S * (.28 + k * .068)); c.line_to(S * .96, S * (.28 + k * .068)); c.stroke()
    c.set_source_rgb(*rgb('#64748b')); rr(c, S * .75, S * .235, S * .23, S * .05, 8); c.fill()
SCENES = {'gauges': scene_gauges, 'cooling': scene_cooling, 'wash': scene_wash, 'install': scene_install, 'cold': scene_cold, 'gas': scene_gas, 'tools': scene_tools, 'outdoor': scene_outdoor, 'ramadan': scene_ramadan, 'eid': scene_eid, 'saudi': scene_saudi, 'hotel': scene_hotel, 'vrf': scene_vrf}
TOPIC = {'gauges': 'ac-maint', 'cooling': 'brand', 'wash': 'ac-wash', 'install': 'ac-install', 'cold': 'cold-maint', 'gas': 'ac-maint', 'tools': 'ac-maint', 'outdoor': 'tips-general'}

def render(scene, seed, S=1080):
    R = random.Random(f'{scene}-{seed}'); pal = PALS[R.randrange(len(PALS))]
    s, c = _surf(S); SCENES[scene](c, S, R, pal); return _pil(s)

def qr(data, size=220):
    import qrcode
    q = qrcode.QRCode(border=2, box_size=10, error_correction=qrcode.constants.ERROR_CORRECT_M); q.add_data(data); q.make(fit=True)
    return q.make_image(fill_color='black', back_color='white').convert('RGBA').resize((size, size), Image.NEAREST)
