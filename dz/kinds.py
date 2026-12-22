# كل أنواع المكيفات وغرف التبريد والتجميد — رسم كل نوع في مربع 300×140 (علي 2026-12-22)
import math, random
import cairocffi as cairo
from illus import rr, lin, rgb, snowflake
P2 = 2 * math.pi
def _sh(c, x, y, w, h, r=8): c.set_source_rgba(.05, .15, .3, .16); rr(c, x + 4, y + 6, w, h, r); c.fill()
def _body(c, x, y, w, h, r=8, a='#ffffff', b='#cfd9e4'):
    _sh(c, x, y, w, h, r); lin(c, x, y, x + w, y + h, [(0, rgb(a)), (1, rgb(b))]); rr(c, x, y, w, h, r); c.fill_preserve(); c.set_source_rgba(.35, .45, .57, .55); c.set_line_width(1.6); c.stroke()
def _lines(c, x, y, w, h, n, col=(.28, .36, .47, .55), v=False, lw=2):
    c.set_source_rgba(*col); c.set_line_width(lw)
    for i in range(n):
        t = (i + .5) / n
        if v: c.move_to(x + w * t, y); c.line_to(x + w * t, y + h)
        else: c.move_to(x, y + h * t); c.line_to(x + w, y + h * t)
        c.stroke()
def _lcd(c, x, y, w, h, t, col='#22d3ee'):
    c.set_source_rgb(*rgb('#0f172a')); rr(c, x, y, w, h, 4); c.fill(); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(h * .66); e = c.text_extents(t); c.set_source_rgb(*rgb(col)); c.move_to(x + (w - e[2]) / 2 - e[0], y + (h + e[3]) / 2); c.show_text(t)
def _fan(c, cx, cy, r, sy=1.0):
    c.save(); c.translate(cx, cy); c.scale(1, sy); c.set_source_rgb(*rgb('#1e293b')); c.arc(0, 0, r, 0, P2); c.fill(); c.set_source_rgb(*rgb('#7b8ca3'))
    for q in range(5): t = q * P2 / 5; c.move_to(0, 0); c.arc(0, 0, r * .86, t, t + .66); c.close_path(); c.fill()
    c.set_source_rgba(.85, .91, .97, .75); c.set_line_width(1.4)
    for q in (.5, .9): c.arc(0, 0, r * q, 0, P2); c.stroke()
    c.set_source_rgb(1, 1, 1); c.arc(0, 0, r * .16, 0, P2); c.fill(); c.restore()
def _air(c, x, y, w, n=5, L=30):
    c.set_line_cap(cairo.LINE_CAP_ROUND); c.set_source_rgba(.22, .68, .96, .75); c.set_line_width(3.4)
    for i in range(n): xx = x + w * (i + .5) / n; c.move_to(xx, y); c.curve_to(xx + 8, y + L * .35, xx - 8, y + L * .65, xx + 3, y + L); c.stroke()
def split(c, R):
    _body(c, 40, 24, 220, 68, 16); _lines(c, 54, 32, 192, 30, 5, (.35, .45, .57, .22)); c.set_source_rgb(*rgb('#1e293b')); rr(c, 60, 74, 180, 9, 4.5); c.fill(); _lcd(c, 200, 38, 40, 21, '18°'); _air(c, 70, 98, 160, 6, 32)
def window(c, R):
    _body(c, 68, 18, 164, 106, 10); c.set_source_rgb(*rgb('#e8eef5')); rr(c, 78, 28, 104, 86, 6); c.fill(); _lines(c, 82, 32, 96, 78, 10, lw=3)
    _lcd(c, 190, 32, 34, 20, '18°'); c.set_source_rgb(*rgb('#475569'))
    for y in (72, 98): c.arc(207, y, 9, 0, P2); c.fill()
    c.set_source_rgb(1, 1, 1); c.set_line_width(2.5)
    for y in (72, 98): c.move_to(207, y); c.line_to(207, y - 7); c.stroke()
def cassette(c, R):
    c.set_source_rgba(.4, .5, .62, .3); c.set_line_width(2)   # بلاط السقف
    for p in ((40, 14, 20, 104), (260, 14, 280, 104)): c.move_to(*p[:2]); c.line_to(*p[2:]); c.stroke()
    q = lambda a, b, cc, d: (c.move_to(*a), c.line_to(*b), c.line_to(*cc), c.line_to(*d), c.close_path())
    c.set_source_rgba(.05, .15, .3, .16); q((82, 18), (226, 18), (258, 102), (50, 102)); c.fill()
    lin(c, 0, 12, 0, 98, [(0, rgb('#dfe7ef')), (1, (1, 1, 1))]); q((78, 12), (222, 12), (252, 96), (48, 96)); c.fill_preserve(); c.set_source_rgba(.35, .45, .57, .55); c.set_line_width(1.6); c.stroke()
    c.set_source_rgb(*rgb('#1e293b'))
    for z in (((94, 17), (206, 17), (209, 24), (91, 24)), ((78, 82), (222, 82), (225, 91), (75, 91)), ((82, 27), (90, 27), (76, 80), (64, 80)), ((210, 27), (218, 27), (236, 80), (224, 80))): q(*z); c.fill()
    c.set_source_rgb(*rgb('#e2e8f0')); q((98, 31), (202, 31), (215, 75), (85, 75)); c.fill(); c.set_source_rgba(.28, .36, .47, .6); c.set_line_width(2)
    for i in range(7): t = (i + .5) / 7; c.move_to(98 - 13 * t, 31 + 44 * t); c.line_to(202 + 13 * t, 31 + 44 * t); c.stroke()
    _air(c, 88, 104, 124, 5, 28)
def standing(c, R):
    _body(c, 108, 4, 84, 132, 12); c.set_source_rgb(*rgb('#e2e8f0')); rr(c, 118, 14, 64, 34, 5); c.fill(); _lines(c, 122, 16, 56, 30, 9, v=True, lw=2.6); _lcd(c, 130, 55, 40, 19, '16°'); _lines(c, 122, 86, 56, 40, 7, lw=2.4)
    c.set_line_cap(cairo.LINE_CAP_ROUND); c.set_line_width(3.4); c.set_source_rgba(.22, .68, .96, .75)
    for s in (-1, 1):
        for y in (18, 31, 44): x = 150 + s * 50; c.move_to(x, y); c.curve_to(x + s * 14, y - 8, x + s * 26, y + 10, x + s * 42, y + 2); c.stroke()
def duct(c, R):
    c.set_source_rgba(.4, .5, .62, .35); c.rectangle(16, 84, 268, 5); c.fill()   # السقف
    lin(c, 0, 26, 0, 72, [(0, rgb('#f1f5f9')), (.5, rgb('#cbd5e1')), (1, rgb('#94a3b8'))]); c.rectangle(110, 28, 172, 42); c.fill(); _lines(c, 110, 28, 172, 42, 6, v=True)
    _body(c, 22, 14, 94, 66, 6); _fan(c, 52, 47, 21); _lines(c, 82, 26, 26, 42, 6)
    for x in (146, 226):
        c.set_source_rgb(*rgb('#a8b5c4')); c.rectangle(x - 13, 70, 26, 15); c.fill(); _body(c, x - 27, 84, 54, 13, 3); _lines(c, x - 22, 86, 44, 9, 6, v=True); _air(c, x - 22, 102, 44, 3, 28)
def central(c, R):
    c.set_source_rgb(*rgb('#94a3b8')); c.rectangle(22, 122, 256, 8); c.fill(); _body(c, 32, 44, 176, 78, 6)
    for x in (72, 126, 178): c.set_source_rgb(*rgb('#64748b')); rr(c, x - 25, 32, 50, 14, 4); c.fill(); _fan(c, x, 31, 24, .38)
    _lines(c, 42, 56, 78, 56, 9, lw=3); c.set_source_rgba(.35, .45, .57, .6); c.set_line_width(1.8); c.rectangle(130, 54, 32, 60); c.stroke(); c.rectangle(167, 54, 32, 60); c.stroke()
    lin(c, 0, 54, 0, 98, [(0, rgb('#f1f5f9')), (1, rgb('#94a3b8'))]); c.rectangle(208, 56, 62, 38); c.fill(); c.rectangle(242, 56, 30, 66); c.fill(); _lines(c, 208, 56, 34, 38, 2, v=True); _lines(c, 242, 94, 30, 28, 2)
def vrf(c, R):
    for x in (48, 119, 190):
        _body(c, x, 10, 62, 122, 6); _fan(c, x + 31, 39, 23); _fan(c, x + 31, 88, 23); c.select_font_face('DejaVu Sans', 0, 1); c.set_font_size(12); c.set_source_rgb(*rgb('#0369a1')); e = c.text_extents('VRF'); c.move_to(x + 31 - e[2] / 2, 126); c.show_text('VRF')
def _room(c, R, t, col, frz):
    _body(c, 36, 8, 228, 124, 6, '#f8fafc', '#c3d0de'); _lines(c, 36, 8, 228, 124, 6, (.35, .45, .57, .2), v=True)
    lin(c, 62, 0, 148, 0, [(0, rgb('#bfe4fb' if not frz else '#8fc7f3')), (1, rgb('#eaf6fe'))]); c.rectangle(62, 24, 88, 108); c.fill()
    for y in (62, 94, 126): c.set_source_rgb(*rgb('#7b8ca3')); c.rectangle(64, y, 84, 4); c.fill()
    for k, y in enumerate((62, 94, 126)):
        for i in range(4):
            x = 68 + i * 20
            if frz: c.set_source_rgb(*rgb(('#e0f2fe', '#7dd3fc', '#38bdf8')[(i + k) % 3])); rr(c, x, y - 17, 17, 17, 3); c.fill()
            else: c.set_source_rgb(*rgb(('#ef4444', '#22c55e', '#f59e0b', '#84cc16')[(i + k) % 4])); c.arc(x + 8, y - 8, 8, 0, P2); c.fill()
    _sh(c, 152, 20, 58, 112, 4); lin(c, 152, 0, 210, 0, [(0, (1, 1, 1)), (1, rgb('#d5dfe9'))]); rr(c, 152, 20, 58, 112, 4); c.fill_preserve(); c.set_source_rgb(*rgb('#64748b')); c.set_line_width(2.4); c.stroke(); c.set_source_rgb(*rgb('#475569')); rr(c, 159, 66, 7, 30, 3); c.fill()
    snowflake(c, 188, 54, 13, 1, rgb('#0ea5e9')); _lcd(c, 216, 28, 44, 22, t, col)
    if frz:
        c.set_source_rgba(1, 1, 1, .95)
        for i in range(8): x = 62 + i * 11; c.move_to(x, 24); c.line_to(x + 11, 24); c.line_to(x + 5.5, 24 + (9, 15, 11, 17)[i % 4]); c.close_path(); c.fill()
        for x, y, r in ((22, 34, 11), (18, 84, 9), (280, 78, 11), (278, 120, 9)): snowflake(c, x, y, r, .95, rgb('#0284c7'))
def cool(c, R): _room(c, R, '+3°', '#4ade80', False)
def freeze(c, R): _room(c, R, '-18°', '#38bdf8', True)
K = {'split': ('سبليت', split), 'window': ('شباك', window), 'cassette': ('كاسيت', cassette), 'standing': ('دولابي', standing), 'duct': ('مخفي (دكت)', duct), 'central': ('تكييف مركزي', central), 'vrf': ('أنظمة VRF', vrf), 'cool': ('غرف تبريد', cool), 'freeze': ('غرف تجميد', freeze)}
AC = ['split', 'window', 'cassette', 'standing', 'duct', 'central']; ALL = AC + ['vrf', 'cool', 'freeze']
def art(k, w):
    """رسمة نوع واحد بعرض w وخلفية شفافة"""
    from PIL import Image
    h = round(w * 140 / 300); s = cairo.ImageSurface(cairo.FORMAT_ARGB32, w, h); c = cairo.Context(s); c.scale(w / 300, w / 300); K[k][1](c, random.Random(k)); s.flush()
    return Image.frombuffer('RGBa', (w, h), bytes(s.get_data()), 'raw', 'BGRa', s.get_stride(), 1).convert('RGBA')
