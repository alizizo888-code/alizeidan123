"""تجهيز النص العربي للنطق: أرقام، جوالات، ساعات، عملة، وماركات. من غير ذكاء اصطناعي ولا إنترنت."""
import re

ONES = ['صفر', 'واحد', 'اثنين', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة', 'أحد عشر', 'اثنا عشر', 'ثلاثة عشر', 'أربعة عشر', 'خمسة عشر', 'ستة عشر', 'سبعة عشر', 'ثمانية عشر', 'تسعة عشر']
TENS = ['', '', 'عشرين', 'ثلاثين', 'أربعين', 'خمسين', 'ستين', 'سبعين', 'ثمانين', 'تسعين']
HUND = ['', 'مية', 'مئتين', 'ثلاث مية', 'أربع مية', 'خمس مية', 'ست مية', 'سبع مية', 'ثمان مية', 'تسع مية']
HOURS = ['', 'واحدة', 'ثنتين', 'ثلاثة', 'أربعة', 'خمسة', 'ستة', 'سبعة', 'ثمانية', 'تسعة', 'عشرة', 'أحد عشر', 'اثنا عشر']
BRANDS = {'lg': 'إل جي', 'gree': 'قري', 'samsung': 'سامسونج', 'midea': 'ميديا', 'carrier': 'كاريير', 'york': 'يورك', 'general': 'جنرال', 'mitsubishi': 'ميتسوبيشي', 'daikin': 'دايكن', 'panasonic': 'باناسونيك', 'haier': 'هاير', 'hisense': 'هايسنس', 'tcl': 'تي سي إل', 'toshiba': 'توشيبا', 'zamil': 'الزامل', 'classpro': 'كلاس برو', 'fuji': 'فوجي', 'whatsapp': 'واتساب', 'google': 'جوجل', 'tiktok': 'تيك توك', 'instagram': 'انستقرام', 'snapchat': 'سناب شات', 'ok': 'أوكي', 'vip': 'في آي بي', 'ac': 'مكيف', 'split': 'سبليت', 'oxygen': 'أكسجين', 'vrf': 'في آر إف', 'btu': 'وحدة', 'esoo': 'إيسو', 'sms': 'رسالة'}


def num(n):
    n = int(n)
    if n < 0: return 'سالب ' + num(-n)
    if n < 20: return ONES[n]
    if n < 100: return (ONES[n % 10] + ' و' if n % 10 else '') + TENS[n // 10]
    if n < 1000: return HUND[n // 100] + (' و' + num(n % 100) if n % 100 else '')
    for size, one, two, few, many in ((10 ** 9, 'مليار', 'مليارين', 'مليارات', 'مليار'), (10 ** 6, 'مليون', 'مليونين', 'ملايين', 'مليون'), (1000, 'ألف', 'ألفين', 'آلاف', 'ألف')):
        if n >= size:
            q, r = divmod(n, size)
            head = one if q == 1 else two if q == 2 else num(q) + ' ' + (few if q <= 10 else many)
            return head + (' و' + num(r) if r else '')


def digits(d):
    """رقم جوال أو رقم طويل: رقم رقم، وبينهم وقفة صغيرة كل 3"""
    w = [ONES[int(c)] for c in d]
    return '، '.join(' '.join(w[i:i + 3]) for i in range(0, len(w) if len(w) % 3 != 1 else len(w) - 4, 3)) + ('' if len(w) % 3 != 1 else ('، ' if len(w) > 4 else '') + ' '.join(w[-4:-2]) + '، ' + ' '.join(w[-2:]))


def clock(h, m):
    h, m = int(h), int(m)
    if h > 24 or m > 59: return num(h) + ' و' + num(m)
    t = HOURS[(h - 1) % 12 + 1]
    return t + {0: '', 15: ' وربع', 20: ' وثلث', 30: ' ونص', 45: ' إلا ربع'}.get(m, ' و' + num(m) + ' دقيقة') if m != 45 else HOURS[h % 12 + 1] + ' إلا ربع'


def prepare(t):
    t = str(t).translate(str.maketrans('٠١٢٣٤٥٦٧٨٩٫٪', '0123456789.%'))
    t = re.sub(r'https?://\S+|www\.\S+', ' الرابط المرفق ', t)
    t = re.sub('[\U0001F000-\U0001FAFF\u2600-\u27BF\uFE0F\u200D\u200E\u200F\u2B50\u2B55*_~`#<>|{}\\[\\]]', ' ', t)
    t = re.sub(r'ر\.\s?س\.?|\bSAR\b|\bSR\b|﷼', ' ريال ', t, flags=re.I)
    t = re.sub(r'(?<!\d)(\d{1,2}):(\d{2})(?!\d)', lambda m: ' ' + clock(m[1], m[2]) + ' ', t)
    t = re.sub(r'(?<=\d)[,٬](?=\d{3}(?!\d))', '', t)
    t = re.sub(r'\+?\d(?:[ \-]?\d){7,}', lambda m: ' ' + digits(re.sub(r'\D', '', re.sub(r'^\+?966', '0', re.sub(r'[ \-]', '', m[0])))) + ' ', t)
    t = re.sub(r'(الساعة|الساعه)\s+(\d{1,2})(?!\d)', lambda m: m[1] + ' ' + (HOURS[int(m[2])] if 1 <= int(m[2]) <= 12 else num(m[2])), t)
    t = re.sub(r'(\d+)\s*%', lambda m: num(m[1]) + ' بالمية', t)
    t = re.sub(r'(\d+)\s*[x×]\s*(\d+)', lambda m: num(m[1]) + ' في ' + num(m[2]), t, flags=re.I)
    t = re.sub(r'(\d+)\s*[-–]\s*(\d+)', lambda m: num(m[1]) + ' إلى ' + num(m[2]), t)
    t = re.sub(r'(\d+)\.(\d+)', lambda m: num(m[1]) + ' فاصلة ' + num(m[2]), t)
    t = re.sub(r'\d+', lambda m: ' ' + (digits(m[0]) if len(m[0]) > 7 or (len(m[0]) > 2 and m[0][0] == '0') else num(m[0])) + ' ', t)
    t = re.sub(r'[A-Za-z]+', lambda m: BRANDS.get(m[0].lower(), m[0]), t)
    t = t.replace('&', ' و ').replace('+', ' زائد ').replace('=', ' يساوي ').replace('/', ' ').replace('\u0640', '')
    t = re.sub(r'[ \t]+', ' ', t); t = re.sub(r' +([،.؟!؛:])', r'\1', t)
    return re.sub(r'\n{2,}', '\n', t).strip()


def sentences(t, cap=170):
    """جمل قصيرة: كل جملة بنفسها، والطويلة بتتقسم عند الفاصلة"""
    out = []
    for s in re.split(r'(?<=[.!؟?؛])\s+|\n+', t):
        s = s.strip()
        while len(s) > cap:
            k = max(s.rfind('،', 0, cap), s.rfind(',', 0, cap)); k = k + 1 if k > 40 else (s.rfind(' ', 0, cap) if s.rfind(' ', 0, cap) > 40 else cap)
            out.append(s[:k].strip()); s = s[k:].strip()
        if re.search(r'\w', s): out.append(s if s[-1] in '.!؟?؛،' else s + '.')
    # جملة من كلمة واحدة بتطلع مقطوعة، فبتلزق في اللي بعدها
    m = []
    for s in out:
        if m and (len(m[-1]) < 14 or len(s) < 8) and len(m[-1]) + len(s) < cap: m[-1] += ' ' + s
        else: m.append(s)
    return m
