import os, sys, json, time, random, base64, subprocess, datetime, urllib.request, urllib.error, threading
E = "evolution-evolution-1"
M, D = "/media", "/data"
ALL = ["ac-maint", "ac-wash", "ac-install", "cold-maint", "brand", "tips-general", "tips-guide", "designs"]
DEF_PLAN = [{"h": 8, "f": "ac-maint"}, {"h": 10, "f": "ac-wash"}, {"h": 12, "f": "ac-install"}, {"h": 14, "f": "cold-maint"}, {"h": 16, "f": "brand"}, {"h": 18, "f": "tips-general"}, {"h": 20, "f": "tips-guide"}]
CAP = {"brand": "أكسجين للصيانة والمقاولات العامة — راسلنا على الواتساب", "tips-general": "نصيحة من أكسجين — راسلنا على الواتساب", "tips-guide": "تنبيه من أكسجين — راسلنا على الواتساب","ac-maint": "صيانة مكيفات في مكة وجدة — راسلنا على الواتساب",
       "ac-wash": "غسيل مكيفات في مكة وجدة — راسلنا على الواتساب",
       "ac-install": "تركيب مكيفات في مكة وجدة — راسلنا على الواتساب",
       "cold-maint": "صيانة غرف تبريد وتجميد في مكة وجدة — راسلنا على الواتساب"}
SLOTS = [int(x) for x in os.getenv("SLOTS", "8 13 19").split()]
FEED = os.getenv("FEED", "https://oxygen11.com/wp-json/mwc/v1/status-media/feed")
EXT = (".jpg", ".jpeg", ".png", ".webp")
MIME = {".jpg": "image/jpeg", ".jpeg": "image/jpeg", ".png": "image/png", ".webp": "image/webp"}

LK = threading.Lock()
def log(*a):
    line = datetime.datetime.now(datetime.timezone.utc).replace(tzinfo=None).strftime("%Y-%m-%dT%H:%M:%SZ") + " " + " ".join(str(x) for x in a)
    with LK:
        print(line, flush=True)
        with open(D + "/log.txt", "a") as f: f.write(line + "\n")

def api(method, path, body=None):
    cmd = 'wget -qO- --header="apikey: $AUTHENTICATION_API_KEY" --header="Content-Type: application/json" '
    if body is not None: cmd += '--post-file=/dev/stdin '
    cmd += '"http://localhost:8080' + path + '"'
    r = subprocess.run(["docker", "exec", "-i", E, "sh", "-c", cmd], input=(json.dumps(body) if body is not None else "").encode(),
                       capture_output=True, timeout=180)
    out = r.stdout.decode("utf-8", "replace")
    if r.returncode != 0: raise RuntimeError("http fail rc=%s %s" % (r.returncode, (out or r.stderr.decode())[:200]))
    return json.loads(out) if out.strip().startswith(("{", "[")) else out

CAP_N = int(os.getenv("STATUS_CAP", "80"))
CHUNK = int(os.getenv("STATUS_CHUNK", "8"))
def audience(name, own):
    """WhatsApp drops a status sent to a whole big contact list (stays PENDING, nobody sees it): our own lines first,
    then the most recently active real contacts, up to CAP_N."""
    try: L = api("POST", "/chat/findContacts/" + name, {})
    except Exception as e: log("contacts fail", name, str(e)[:120]); L = []
    L = [c for c in (L if isinstance(L, list) else []) if str(c.get("remoteJid", "")).endswith("@s.whatsapp.net")]
    L.sort(key=lambda c: str(c.get("updatedAt") or ""), reverse=True)
    out = list(dict.fromkeys(own))
    for c in L:
        j = c["remoteJid"]
        if j not in out: out.append(j)
        if len(out) >= CAP_N: break
    return out

OWN = []
def accounts():
    seen, out = set(), []
    OWN.clear()
    for i in api("GET", "/instance/fetchInstances"):
        jid = i.get("ownerJid")
        if jid and jid not in OWN: OWN.append(jid)
        if i.get("connectionStatus") == "open" and jid and jid not in seen:
            seen.add(jid); out.append(i["name"])
    return sorted(out)

def get(url, t=60):
    req = urllib.request.Request(url, headers={"User-Agent": "wa-status/1.1"})
    with urllib.request.urlopen(req, timeout=t) as r: return r.read()

def feed():
    try: return json.loads(get(FEED + "?t=" + str(int(time.time()))))
    except Exception as e: log("feed error", str(e)[:160]); return None

def folders(fd=None):
    if fd and fd.get("enabled"): return [f for f in fd["enabled"] if f in ALL or f.startswith("x-")]
    f = ["ac-maint", "ac-wash", "ac-install"]
    if os.getenv("ENABLE_COLD", "0") == "1": f.append("cold-maint")
    return f

def sync(fd, folder):
    os.makedirs(M + "/" + folder, exist_ok=True)
    """الصور اللي على الموقع (فولدرات الستوري في مركز الواتساب) بتتنزل هنا مرة واحدة، واللي اتمسح من الموقع بيتمسح هنا."""
    if not fd or folder not in fd.get("folders", {}): return
    d = M + "/" + folder; want = {x["name"]: x["url"] for x in fd["folders"][folder]}
    for n in os.listdir(d):
        if n.lower().endswith(EXT) and n not in want: os.remove(d + "/" + n)
    for n, u in want.items():
        if not os.path.exists(d + "/" + n):
            try: open(d + "/" + n, "wb").write(get(u, 120))
            except Exception as e: log("download fail", n, str(e)[:120])

def state():
    try: return json.load(open(D + "/state.json"))
    except Exception: return {"done": {}, "cursor": {}}

def save(s): json.dump(s, open(D + "/state.json", "w"))

def pick(folder, files, meta, name, i):
    own = [f for f in files if meta.get(f, {}).get("acc", "") in ("", name)]   # صورة متربوطة برقم = تتنشر على الرقم ده بس
    return own[i % len(own)] if own else None

def post(name, folder, fn, fd, meta, aud):
    ext = os.path.splitext(fn)[1].lower()
    b64 = base64.b64encode(open(M + "/" + folder + "/" + fn, "rb").read()).decode()
    pool = ((fd or {}).get("cap_pool") or {}).get(folder) or []   # مكتبة البوستات والهاشتاجات (من الموقع)
    pick = pool[(sum(map(ord, fn + name)) + int(time.time() // 86400)) % len(pool)] if pool else None
    cap = meta.get(fn, {}).get("caption") or pick or ((fd or {}).get("captions") or {}).get(folder) or CAP.get(folder) or "أكسجين للصيانة — راسلنا على الواتساب"
    # واتساب بيسقّط الحالة لما قايمة المستلمين تكبر (اللي اتشافت فعلاً كانت 7–8 مستلمين بس)،
    # فالحالة بتتبعت على دفعات صغيرة: أول دفعة خطوطنا، وبعدها العملاء CHUNK CHUNK — كل مستلم بيوصله نسخة واحدة.
    parts = [aud[i:i + CHUNK] for i in range(0, len(aud), CHUNK)] if aud else [None]
    ok_n = 0
    for j, part in enumerate(parts):
        body = {"type": "image", "content": "data:%s;base64,%s" % (MIME[ext], b64), "caption": cap}
        if part: body["statusJidList"] = part
        else: body["allContacts"] = True
        try:
            r = api("POST", "/message/sendStatus/" + name, body)
            if isinstance(r, dict) and (r.get("key") or r.get("status") in ("PENDING", "SERVER_ACK")): ok_n += 1
            else: log("check", name, folder, fn, "part", j, json.dumps(r, ensure_ascii=False)[:120])
        except Exception as e:
            log("fail", name, folder, fn, "part", j, str(e)[:200])
        if j < len(parts) - 1: time.sleep(random.randint(2, 4))
    log("sent", name, folder, fn, "parts", ok_n, "/", len(parts), "to", len(aud))

VLK = threading.Lock()   # فيديو واحد بس في اللحظة على سيرفر الواتساب: الـ7 أرقام مع بعض كانوا بيوقّعوه
def wa_up(name, t=150):
    """يستنى سيرفر الواتساب يقوم والرقم يبقى متصل"""
    end = time.time() + t
    while time.time() < end:
        try:
            if any(i.get("name") == name and i.get("connectionStatus") == "open" for i in api("GET", "/instance/fetchInstances")): return True
        except Exception: pass
        time.sleep(6)
    return False
def send_part(name, body, what):
    """True لو اتبعت. لو السيرفر وقع: يستناه ويعيد الدفعة دي بس (3 محاولات)، ولو رد برقم رسالة قبل ما يقع ما نعيدش عشان ما تتكررش."""
    for k in range(3):
        try:
            with VLK:
                for _ in range(10):
                    if mem_free() > 500: break
                    time.sleep(6)
                r = api("POST", "/message/sendStatus/" + name, body)
            if isinstance(r, dict) and (r.get("key") or r.get("status") in ("PENDING", "SERVER_ACK")): return True
            log("check video", name, what, json.dumps(r, ensure_ascii=False)[:120]); return False
        except Exception as e:
            m = str(e)
            if '"key"' in m and '"id"' in m: log("video cut reply, counted as sent", name, what); wa_up(name); return True
            log("retry video" if k < 2 else "fail video", name, what, "try", k + 1, m[:140].replace("\n", " "))
            if k < 2: wa_up(name); time.sleep(random.randint(4, 9))
    return False

def post_video(name, v, fd, aud):
    """حالة فيديو: نفس الفيديو اللي بيتنشر ريلز وستوري على المنصات — على دفعات صغيرة زي الصور."""
    pool = ((fd or {}).get("cap_pool") or {}).get(v.get("topic") or "brand") or []
    pk = pool[(sum(map(ord, v["name"] + name)) + int(time.time() // 86400)) % len(pool)] if pool else None
    cap = v.get("caption") or pk or CAP.get(v.get("topic")) or "أكسجين للصيانة — راسلنا على الواتساب"
    parts = [aud[i:i + CHUNK] for i in range(0, len(aud), CHUNK)] if aud else [None]
    ok_n = 0
    for j, part in enumerate(parts):
        body = {"type": "video", "content": v["url"], "caption": cap}
        if part: body["statusJidList"] = part
        else: body["allContacts"] = True
        if send_part(name, body, v["name"] + " part " + str(j)): ok_n += 1
        if j < len(parts) - 1: time.sleep(random.randint(3, 6))
    log("sent video", name, v["name"], "parts", ok_n, "/", len(parts), "to", len(aud))

def vids_for(fd, name):
    return [v for v in ((fd or {}).get("videos") or []) if "*" in v.get("wa", []) or name in v.get("wa", [])]

def lib_key(n):
    """ترتيب المكتبة: وقت الرفع (أول 14 رقم في الاسم)، وبعدين اسم الصورة نفسه (أ←ي) جوه نفس الدفعة."""
    p = n.split("-", 2)
    return (p[0], p[2] if len(p) > 2 else n) if len(p) > 1 and p[0].isdigit() else ("~", n)

def burst(s, fd, why):
    """كل الأرقام في نفس الوقت: كل رقم بياخد صورة من كل فولدر، وكل رقم صورته مختلفة عن اللي جنبه."""
    accf = (fd or {}).get("acc_folders") or {}
    base = folders(fd)
    flds = list(dict.fromkeys(base + [f for v in accf.values() for f in v if f in ((fd or {}).get("folders") or {})]))
    data = {}
    for f in flds:
        sync(fd, f)
        files = sorted(x for x in os.listdir(M + "/" + f) if x.lower().endswith(EXT))
        meta = {x["name"]: x for x in ((fd or {}).get("folders", {}).get(f) or [])}
        if fd: files = [x for x in files if x in meta]
        if files: data[f] = (files, meta)
    accs = accounts()
    log("burst", why, "folders", {f: len(v[0]) for f, v in data.items()}, "accounts", len(accs))
    plan = {n: [] for n in accs}
    for f, (files, meta) in data.items():
        order = sorted(files, key=lambda x: (0 if meta.get(x, {}).get("first") else 1, lib_key(x)))   # المكتبة من الأول للآخر: الأقدم رفعاً الأول، والجديد بيتضاف في الآخر
        used = set(s.setdefault("used", {}).get(f, [])) & set(order)
        rnd = s.setdefault("round", {}).get(f, 1)
        taken = set()
        for name in accs:
            if f not in (accf.get(name) or base): continue   # الرقم ده «مخصص» والفولدر مش من فولدراته
            own = [x for x in order if meta.get(x, {}).get("acc", "") in ("", name)]   # صورة متربوطة برقم = للرقم ده بس
            if not own: continue
            if all(x in used for x in own):   # الدورة خلصت للرقم ده: نبدأ من الأول
                used -= set(own); rnd += 1; log("cycle", f, "round", rnd)
            pick_ = next((x for x in own if x not in used and x not in taken), None) or next(x for x in own if x not in used)
            taken.add(pick_); used.add(pick_); plan[name].append((f, pick_, meta))
        s["used"][f] = sorted(used); s["round"][f] = rnd
        log("library", f, "round", rnd, "done", len(used), "of", len(order))
    vplan = {}
    allv = sorted({v["name"]: v for n in accs for v in vids_for(fd, n)}.values(), key=lambda v: (0 if v.get("first") else 1, lib_key(v["name"])))
    if allv:
        vused = set(s.setdefault("vused", [])) & {v["name"] for v in allv}; vtaken = set()
        for name in accs:
            own = [v for v in allv if v in vids_for(fd, name)]
            if not own: continue
            if all(v["name"] in vused for v in own): vused -= {v["name"] for v in own}; log("video cycle", name)
            pk = next((v for v in own if v["name"] not in vused and v["name"] not in vtaken), None) or next(v for v in own if v["name"] not in vused)
            vtaken.add(pk["name"]); vused.add(pk["name"]); vplan[name] = pk
        s["vused"] = sorted(vused)
        log("videos", len(allv), "planned", len(vplan))
    def one(name):
        aud = audience(name, OWN)
        for f, fn, meta in plan[name]:
            post(name, f, fn, fd, meta, aud); time.sleep(random.randint(4, 9))
        if name in vplan: post_video(name, vplan[name], fd, aud)
    th = [threading.Thread(target=one, args=(n,)) for n in accs]
    for t in th: t.start()
    for t in th: t.join()
    log("burst done", why)

def run_slot(folder, s, fd, only=None):
    sync(fd, folder)
    files = sorted(x for x in os.listdir(M + "/" + folder) if x.lower().endswith(EXT))
    meta = {x["name"]: x for x in ((fd or {}).get("folders", {}).get(folder) or [])}
    if fd: files = [f for f in files if f in meta]   # تحت المراجعة / مؤرشفة = مش في القايمة
    if not files: log("skip", folder, "no approved images"); return
    c = s["cursor"].get(folder, 0)
    accs = accounts()
    log("slot", folder, "files", len(files), "accounts", len(accs))
    if only: accs = [a for a in accs if a in only]
    th = []
    for k, name in enumerate(accs):
        fn = pick(folder, files, meta, name, c + k)
        if not fn: log("skip", name, folder, "no image for this number"); continue
        t = threading.Thread(target=post, args=(name, folder, fn, fd, meta, audience(name, OWN))); t.start(); th.append(t)
    for t in th: t.join()
    s["cursor"][folder] = c + len(accs)

BURST_H = int(os.getenv("BURST_HOUR", "8"))
RKEY = os.getenv("RENDER_KEY", "")
RJOBS = FEED.replace("/status-media/feed", "/social/render/jobs")
RDONE = FEED.replace("/status-media/feed", "/social/render/done")

def render():
    """يوتيوب Shorts: الموقع بيطلب فيديو لكل صورة، والسيرفر هنا بيعمله عرض لأكتر من صورة (علي 2026-12-21) 1080x1920 ويرجّعه للموقع."""
    if not RKEY: return
    try: jobs = json.loads(get(RJOBS + "?key=" + RKEY + "&t=" + str(int(time.time())), 30)).get("jobs", [])
    except Exception as e: log("render jobs error", str(e)[:120]); return
    for j in jobs[:3]:
        out = "/tmp/r.mp4"
        try:
            urls = (j.get("urls") or [j["url"]])[:6]; srcs = []
            for i, u in enumerate(urls):
                try: open("/tmp/r%d.img" % i, "wb").write(get(u, 60)); srcs.append("/tmp/r%d.img" % i)
                except Exception as e: log("render img skip", u[-40:], str(e)[:60])
            if not srcs: raise RuntimeError("no images")
            D1, X = 3.5, 0.6
            cmd = ["ffmpeg", "-y", "-loglevel", "error"]
            for sp in srcs: cmd += ["-loop", "1", "-framerate", "30", "-t", str(D1), "-i", sp]
            aud = None
            if j.get("audio"):
                try: open("/tmp/ra.m4a", "wb").write(get(j["audio"], 60)); aud = cut("/tmp/ra.m4a", len(srcs) * 3.5)
                except Exception as e: log("render audio skip", str(e)[:60])
            cmd += (["-stream_loop", "-1", "-i", aud] if aud else ["-f", "lavfi", "-i", "anullsrc=r=44100:cl=stereo"])
            fc = ";".join("[%d:v]scale=1080:1920:force_original_aspect_ratio=decrease,pad=1080:1920:(ow-iw)/2:(oh-ih)/2:color=0x0b1f2a,setsar=1,fps=30,format=yuv420p[v%d]" % (i, i) for i in range(len(srcs)))
            last = "v0"
            for i in range(1, len(srcs)):
                fc += ";[%s][v%d]xfade=transition=%s:duration=%s:offset=%.2f[x%d]" % (last, i, ["fade", "slideleft", "circleopen", "wipeup", "smoothleft"][i % 5], X, i * (D1 - X), i); last = "x%d" % i
            total = len(srcs) * D1 - (len(srcs) - 1) * X
            if aud: fc += ";[%d:a]afade=t=in:d=0.5,afade=t=out:st=%.2f:d=1.2[au]" % (len(srcs), max(0, total - 1.2))
            cmd += ["-filter_complex", fc, "-map", "[" + last + "]", "-map", "[au]" if aud else "%d:a" % len(srcs), "-t", "%.2f" % total, "-c:v", "libx264", "-preset", "veryfast", "-crf", "23",
                    "-c:a", "aac", "-b:a", "64k", "-shortest", "-movflags", "+faststart", out]
            r = subprocess.run(cmd, capture_output=True, timeout=300)
            if r.returncode != 0: log("render ffmpeg fail", j["id"], r.stderr.decode()[-200:]); continue
            body = json.dumps({"id": j["id"], "data": base64.b64encode(open(out, "rb").read()).decode()}).encode()
            req = urllib.request.Request(RDONE + "?key=" + RKEY, data=body, headers={"Content-Type": "application/json"}, method="POST")
            urllib.request.urlopen(req, timeout=120).read()
            log("render done", j["id"], len(srcs), "imgs", os.path.getsize(out))
        except Exception as e:
            log("render error", j.get("id"), str(e)[:160])

AVJOBS = FEED.replace("/status-media/feed", "/status-media/av/jobs")
AVDONE = FEED.replace("/status-media/feed", "/status-media/av/done")
def avpost(body):
    req = urllib.request.Request(AVDONE + "?key=" + RKEY, data=json.dumps(body).encode(), headers={"Content-Type": "application/json"}, method="POST")
    return urllib.request.urlopen(req, timeout=180).read()
def has_audio(fn):
    r = subprocess.run(["ffprobe", "-v", "error", "-select_streams", "a", "-show_entries", "stream=index", "-of", "csv=p=0", fn], capture_output=True, timeout=60)
    return bool(r.stdout.strip())
def dur(fn):
    r = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "format=duration", "-of", "csv=p=0", fn], capture_output=True, timeout=60)
    try: return float(r.stdout.strip() or 0)
    except Exception: return 0
def sound(fn):
    """الفيديو بيتفتح من أوله لآخره من غير أخطاء؟"""
    r = subprocess.run(["ffmpeg", "-v", "error", "-xerror", "-i", fn, "-f", "null", "-"], capture_output=True, timeout=300)
    return r.returncode == 0 and not r.stderr.strip()
def send_chunks(post, jid, fn, name):
    """على أجزاء 4 ميجا + الحجم والبصمة: الموقع بيتأكد إن الملف وصل كامل، ولو ناقص بيتبعت من الأول (3 مرات)"""
    import hashlib
    C = 4 * 1024 * 1024; size = os.path.getsize(fn); n = max(1, (size + C - 1) // C)
    if fn.endswith(".mp4") and not sound(fn): raise RuntimeError("damaged video, not uploaded")
    h = hashlib.sha1(open(fn, "rb").read()).hexdigest()
    for k in range(3):
        try:
            with open(fn, "rb") as fh:
                for i in range(n): post({"id": jid, "i": i, "n": n, "name": name, "size": size, "sum": h, "data": base64.b64encode(fh.read(C)).decode()})
            return size
        except urllib.error.HTTPError as e:
            if e.code == 404 or k == 2: raise
            log("upload again", jid, e.code); time.sleep(5)
        except Exception as e:
            if k == 2: raise
            log("upload again", jid, str(e)[:80]); time.sleep(5)
def cut(fn, need):
    """يبدأ الأنشودة من مكان عشوائي عشان نفس الأنشودة ما تطلعش بنفس المقطع كل مرة"""
    try:
        import random
        d = dur(fn); room = d - need - 1
        if room < 3: return fn
        out = fn + ".cut.m4a"
        r = subprocess.run(["ffmpeg", "-y", "-loglevel", "error", "-ss", "%.2f" % random.uniform(0, room), "-i", fn, "-vn", "-c:a", "aac", "-b:a", "128k", out], capture_output=True, timeout=120)
        return out if r.returncode == 0 else fn
    except Exception: return fn
def vol(fn, af):
    import re
    r = subprocess.run(["ffmpeg", "-hide_banner", "-i", fn, "-vn", "-af", af + "volumedetect", "-f", "null", "-"], capture_output=True, timeout=180)
    m = re.search(r"mean_volume: (-?[\d.]+)", r.stderr.decode()); return float(m.group(1)) if m else 0.0
def nasheed_open(j):
    """أنشودة مفتوحة الترخيص: تحميل + فحص الترددات المنخفضة (إيقاع/باص) + توحيد الصوت"""
    src, out = "/tmp/op.mp3", "/tmp/op.m4a"
    open(src, "wb").write(get(j["url"], 120)); d = dur(src)
    if d < 8: raise RuntimeError("short/invalid %.1f" % d)
    low = round(vol(src, "") - vol(src, "lowpass=f=60,lowpass=f=60,"), 1)   # كل ما زاد = باص أقل
    if low < 12: avpost({"id": j["id"], "skip": "bass"}); log("av open: bass, skipped", j["id"], low); return
    r = subprocess.run(["ffmpeg", "-y", "-loglevel", "error", "-i", src, "-vn", "-af", "loudnorm=I=-16:TP=-1.5", "-ar", "44100", "-c:a", "aac", "-b:a", "128k", "-movflags", "+faststart", out], capture_output=True, timeout=300)
    if r.returncode != 0: raise RuntimeError(r.stderr.decode()[-160:])
    log("av open done", j["id"], "sec %.0f" % d, "low", low, send_chunks(lambda b: avpost(dict(b, low=low)), j["id"], out, "nasheed.m4a"))
def measure(f):
    """🔎 الترميز والصوت وسواد الصورة"""
    import re
    o = {"size": os.path.getsize(f)}
    r = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "stream=codec_name,profile,pix_fmt,width,height,has_b_frames,sample_rate,channels,start_time,duration", "-of", "csv=p=0", f], capture_output=True, text=True, timeout=60); o["fmt"] = (r.stdout + r.stderr)[:400].replace("\n", " | ")
    r = subprocess.run(["ffmpeg", "-hide_banner", "-nostdin", "-i", f, "-vf", "fps=2,blackdetect=d=1:pix_th=0.06", "-af", "silencedetect=n=-45dB:d=1,volumedetect", "-f", "null", "-"], capture_output=True, text=True, errors="ignore", timeout=300).stderr
    o["mean"] = (re.findall(r"mean_volume: (-?[\d.]+)", r) or ["none"])[0]; o["max"] = (re.findall(r"max_volume: (-?[\d.]+)", r) or ["none"])[0]
    o["sil"] = round(sum(float(x) for x in re.findall(r"silence_duration: ([\d.]+)", r)), 1); o["black"] = round(sum(float(x) for x in re.findall(r"black_duration:([\d.]+)", r)), 1); o["clean"] = int(sound(f)); return o
def hear(f):
    r = subprocess.run(["ffmpeg", "-nostdin", "-loglevel", "error", "-i", f, "-vn", "-t", "40", "-ac", "1", "-ar", "24000", "-b:a", "48k", "-f", "mp3", "-"], capture_output=True, timeout=120).stdout; return base64.b64encode(r).decode()
def probe(j):
    f = "/tmp/pb.mp4"; open(f, "wb").write(get(j["video"], 300)); o = measure(f); log("probe", j["id"], j.get("n", ""), json.dumps(o)); avpost({"id": j["id"], "probe": o, "hear": hear(f)}); os.remove(f)
def safe_ok(f):
    r = subprocess.run(["ffprobe", "-v", "error", "-show_entries", "stream=has_b_frames,sample_rate,start_time", "-of", "json", f], capture_output=True, text=True, timeout=60).stdout; S = json.loads(r or "{}").get("streams", [])
    return len(S) == 2 and all(not s.get("has_b_frames") and s.get("sample_rate", "48000") == "48000" for s in S)
def safe(j, v):
    """🛡️ نفس الفيديو بالصيغة المتوافقة مع كل المنصات (من غير B-frames ولا edit list، صوت 48k) + قياس النتيجة"""
    from urllib.parse import unquote
    n = unquote(j["video"].rsplit("/", 1)[-1]); f = v; t0 = time.time()
    if safe_ok(v): m = measure(f); avpost({"id": j["id"], "skip": "ok"})
    else:
        f = "/tmp/safe.mp4"; r = subprocess.run(["nice", "-n", "10", "ffmpeg", "-nostdin", "-y", "-loglevel", "error", "-i", v, "-map", "0:v:0", "-map", "0:a:0", "-vf", "scale=in_color_matrix=bt601:out_color_matrix=bt709:in_range=tv:out_range=tv,format=yuv420p", "-c:v", "libx264", "-preset", "veryfast", "-crf", "23", "-profile:v", "high", "-level", "4.0", "-bf", "0", "-g", "60", "-flags", "+cgop",
                            "-color_primaries", "bt709", "-color_trc", "bt709", "-colorspace", "bt709", "-color_range", "tv", "-threads", "2", "-c:a", "aac", "-b:a", "160k", "-ar", "48000", "-ac", "2", "-shortest", "-movflags", "+faststart", "-use_editlist", "0", f], capture_output=True, timeout=900)
        if r.returncode: raise RuntimeError("safe " + r.stderr.decode()[-160:])
        if abs((dur(f) or 0) - (dur(v) or 0)) > .5: raise RuntimeError("safe length")
        m = measure(f); send_chunks(avpost, j["id"], f, "safe.mp4")
    log("safe", n[-30:], "took", round(time.time() - t0), json.dumps(m)); avpost({"id": j["id"], "n": n, "probe": m, "hear": hear(f)})
def av():
    """🎵 الأناشيد: يسحب الصوت من فيديوهات اللينكات، ويركّب أنشودة على الفيديو الصامت."""
    if not RKEY: return
    try: jobs = json.loads(get(AVJOBS + "?key=" + RKEY + "&t=" + str(int(time.time())), 30)).get("jobs", [])
    except Exception as e: log("av jobs error", str(e)[:120]); return
    for j in jobs[:7]:
        v, a, o = "/tmp/av.mp4", "/tmp/av_a.m4a", "/tmp/av_out"
        try:
            if j["type"] == "open": nasheed_open(j); continue
            if j["type"] == "probe": probe(j); continue
            open(v, "wb").write(get(j["video"], 300))
            if j["type"] == "safe": safe(j, v); continue
            if j["type"] == "extract":
                if not has_audio(v): avpost({"id": j["id"], "skip": "no_audio"}); log("av extract: no audio", j["id"]); continue
                r = subprocess.run(["ffmpeg", "-y", "-loglevel", "error", "-i", v, "-vn", "-c:a", "aac", "-b:a", "128k", "-movflags", "+faststart", o + ".m4a"], capture_output=True, timeout=300)
                if r.returncode != 0: raise RuntimeError(r.stderr.decode()[-160:])
                log("av extract done", j["id"], send_chunks(avpost, j["id"], o + ".m4a", "nasheed.m4a"))
            else:
                if has_audio(v) and not j.get("force"): avpost({"id": j["id"], "skip": "has_audio"}); log("av dub: already has audio", j["id"]); continue
                open(a, "wb").write(get(j["audio"], 120)); d = dur(v) or 30; a = cut(a, d)
                r = subprocess.run(["ffmpeg", "-y", "-loglevel", "error", "-i", v, "-stream_loop", "-1", "-i", a, "-map", "0:v", "-map", "1:a", "-c:v", "copy", "-c:a", "aac", "-b:a", "128k",
                                    "-af", "afade=t=in:d=0.5,afade=t=out:st=%.2f:d=1.5" % max(0, d - 1.5), "-t", "%.2f" % d, "-movflags", "+faststart", o + ".mp4"], capture_output=True, timeout=600)
                if r.returncode != 0: raise RuntimeError(r.stderr.decode()[-160:])
                log("av dub done", j["id"], send_chunks(avpost, j["id"], o + ".mp4", "dub.mp4"))
        except Exception as e:
            log("av error", j.get("id"), str(e)[:160])
            try: avpost({"id": j["id"], "error": str(e)[:180]} if j.get("type") != "probe" else {"id": j["id"], "probe": {"error": str(e)[:180]}})
            except Exception: pass

FJOBS = FEED.replace("/status-media/feed", "/status-media/fetch/jobs")
FDONE = FEED.replace("/status-media/feed", "/status-media/fetch/done")
def fpost(body):
    req = urllib.request.Request(FDONE + "?key=" + RKEY, data=json.dumps(body).encode(), headers={"Content-Type": "application/json"}, method="POST")
    return urllib.request.urlopen(req, timeout=180).read()
def fetch():
    """«🔗 من لينك»: فيديو من يوتيوب/تيك توك/فيسبوك/انستجرام/سناب/X بيتحمّل هنا (yt-dlp) ويرجع للموقع على أجزاء 4 ميجا."""
    if not RKEY: return
    try: jobs = json.loads(get(FJOBS + "?key=" + RKEY + "&t=" + str(int(time.time())), 30)).get("jobs", [])
    except Exception as e: log("fetch jobs error", str(e)[:120]); return
    for j in jobs[:2]:
        for f in os.listdir("/tmp"):
            if f.startswith("dl."): os.remove("/tmp/" + f)
        try:
            r = subprocess.run(["yt-dlp", "--no-playlist", "--no-progress", "-q", "--max-filesize", "240M", "-f", "b[ext=mp4]/bv*[ext=mp4]+ba[ext=m4a]/b",
                                "--merge-output-format", "mp4", "--remux-video", "mp4", "-o", "/tmp/dl.%(ext)s", j["url"]], capture_output=True, timeout=900)
            got = [f for f in os.listdir("/tmp") if f.startswith("dl.") and not f.endswith(".part")]
            if r.returncode != 0 or not got: raise RuntimeError((r.stderr.decode() or "no file")[-180:])
            fn = "/tmp/" + got[0]; size = os.path.getsize(fn); C = 4 * 1024 * 1024; n = max(1, (size + C - 1) // C)
            with open(fn, "rb") as fh:
                for i in range(n): fpost({"id": j["id"], "i": i, "n": n, "name": "link-video.mp4", "data": base64.b64encode(fh.read(C)).decode()})
            log("fetch done", j["id"], size)
        except Exception as e:
            log("fetch error", j.get("id"), str(e)[:160])
            try: fpost({"id": j["id"], "error": str(e)[:180]})
            except Exception: pass
def vid_now(s, fd):
    """«📤 وزّع دلوقتي» من فولدر الفيديوهات: الفيديو ده حالة على كل رقم متعلّم عليه."""
    last = int(s.get("vid_now_ts", 0)); new = [x for x in ((fd or {}).get("vid_now") or []) if int(x.get("ts", 0)) > last]
    if not new: return
    s["vid_now_ts"] = max(int(x["ts"]) for x in new); save(s)
    accs = accounts(); byname = {v["name"]: v for v in ((fd or {}).get("videos") or [])}
    for x in new:
        v = byname.get(x.get("n"))
        if not v: log("vid_now missing", x.get("n")); continue
        th = [threading.Thread(target=lambda n=n: post_video(n, v, fd, audience(n, OWN))) for n in accs if v in vids_for(fd, n)]
        log("vid_now", v["name"], "numbers", len(th))
        for t in th: t.start()
        for t in th: t.join()

DZJOBS = FEED.replace("/status-media/feed", "/status-media/design/jobs")
DZDONE = FEED.replace("/status-media/feed", "/status-media/design/done")
DZ = "/opt/dz"; DZRAW = "https://raw.githubusercontent.com/alizizo888-code/alizeidan123/wa-status-dist/dz/"
def dz_ready():
    """🎨 تصميمات أكسجين: Pillow (مع raqm للعربي) + الخطوط + اللوجو + design.py من الفرع"""
    if getattr(dz_ready, "ok", None) is not None: return dz_ready.ok
    try:
        os.makedirs(DZ + "/fonts", exist_ok=True)
        subprocess.run(["apk", "add", "-q", "--no-cache", "fribidi", "harfbuzz", "freetype", "cairo", "fontconfig", "font-dejavu"], capture_output=True, timeout=300)
        subprocess.run(["pip", "install", "-q", "--no-cache-dir", "cairocffi", "qrcode"], capture_output=True, timeout=600)
        try: import PIL  # noqa
        except Exception: subprocess.run(["pip", "install", "-q", "--no-cache-dir", "Pillow"], capture_output=True, timeout=600)
        os.makedirs(DZ + "/emoji", exist_ok=True)
        for f in ["design.py", "illus.py", "simple.py", "kinds.py", "poem.py", "story.py", "logo.png", "fonts/Amiri_700.ttf", "fonts/Ruqaa_700.ttf", "fonts/Cairo_500Medium.ttf", "fonts/Cairo_700Bold.ttf", "fonts/Cairo_900Black.ttf"] + ["emoji/" + e for e in ['1f321-fe0f.png', '1f381.png', '1f3c6.png', '1f3f7-fe0f.png', '1f44c.png', '1f4a1.png', '1f4a8.png', '1f4af.png', '1f4b0.png', '1f4cd.png', '1f4de.png', '1f4f2.png', '1f525.png', '1f527.png', '1f6e0-fe0f.png', '1f6e1-fe0f.png', '1f9ca.png', '1f9fc.png', '23f3.png', '26a0-fe0f.png', '26a1.png', '2705.png', '2728.png', '2744-fe0f.png', '2b50.png']]:
            open(DZ + "/" + f, "wb").write(get(DZRAW + f + "?t=" + str(int(time.time())), 120))
        import sys; sys.path.insert(0, DZ)
        from PIL import features
        if not features.check("raqm"): log("dz: no raqm — Arabic shaping unavailable"); dz_ready.ok = False; return False
        import design; dz_ready.mod = design; dz_ready.ok = True; log("dz ready")
    except Exception as e: log("dz setup error", str(e)[:160]); dz_ready.ok = None; return False
    return dz_ready.ok
def dzpost(body):
    req = urllib.request.Request(DZDONE + "?key=" + RKEY, data=json.dumps(body).encode(), headers={"Content-Type": "application/json"}, method="POST")
    return urllib.request.urlopen(req, timeout=180).read()
def mem_free():
    try: return int([l for l in open("/proc/meminfo") if l.startswith("MemAvailable")][0].split()[1]) // 1024
    except Exception: return 9999
def comp(j):
    """🎞️ تجميعة: مقدمة + الحلقات من غير شاشات الختام + ختام واحد. نسخ من غير إعادة ضغط لما الترميز واحد"""
    import story, shutil
    d = "/tmp/comp"; shutil.rmtree(d, ignore_errors=True); os.makedirs(d); t0 = time.time(); P = []
    ff = lambda a, t=900: subprocess.run(["nice", "-n", "15", "ffmpeg", "-nostdin", "-y", "-loglevel", "error"] + a, capture_output=True, timeout=t)
    key = lambda f: subprocess.run(["ffprobe", "-v", "error", "-show_entries", "stream=extradata_hash,width,height,r_frame_rate,sample_rate,channels", "-show_data_hash", "md5", "-of", "csv=p=0", f], capture_output=True, text=True, timeout=60).stdout.strip()
    try:
        for i, u in enumerate(j["comp"][:8]):
            f = "%s/s%d.mp4" % (d, i)
            try: open(f, "wb").write(get(u, 300))
            except Exception as e: log("comp skip", i, str(e)[:80]); continue
            T = dur(f) or 0
            if T < 12 or not sound(f): log("comp skip bad", i, T); continue
            o = "%s/p%d.mp4" % (d, i); r = ff(["-i", f, "-t", "%.2f" % (T - 5.05), "-c", "copy", "-avoid_negative_ts", "make_zero", o]); os.remove(f)
            if r.returncode == 0: P.append(o)
        if len(P) < 3: raise RuntimeError("comp: %d parts" % len(P))
        ff(["-ss", "2.5", "-i", P[0], "-frames:v", "1", d + "/bg.png"]); K = key(P[0]); ends = None
        for q in (22, 26):   # المقدمة والختام بنفس ترميز الحلقات
            story.make([dict(s="cin", ar=j["ti"][0], ti=j["ti"], bg=d + "/bg.png", T=2.6, m="gold"), dict(s="end", ar="اتصل", T=.1)], d + "/i.mp4", crf=q); story.make([dict(s="end", ar="اتصل علينا الحين", T=5.0, m="gold", tags="#أكسجين_للصيانة  #مكة  #جدة")], d + "/e.mp4", crf=q)
            if key(d + "/e.mp4") == K: break
        ff(["-i", d + "/i.mp4", "-t", "2.55", "-c", "copy", d + "/i2.mp4"]); L = [d + "/i2.mp4"] + P + [d + "/e.mp4"]; same = len({key(x) for x in L}) == 1
        open(d + "/l.txt", "w").write("".join("file '%s'\n" % x for x in L)); a = ["-f", "concat", "-safe", "0", "-i", d + "/l.txt"]
        r = ff(a + (["-c", "copy"] if same else ["-vf", "scale=1080:1920,fps=30,format=yuv420p", "-c:v", "libx264", "-preset", "veryfast", "-crf", "24", "-profile:v", "high", "-level", "4.0", "-bf", "0", "-g", "60", "-threads", "2", "-c:a", "aac", "-b:a", "160k", "-ar", "48000", "-ac", "2"]) + ["-movflags", "+faststart", "-use_editlist", "0", d + "/out.mp4"], 2400)
        if r.returncode: raise RuntimeError("comp " + r.stderr.decode()[-160:])
        T = dur(d + "/out.mp4") or 0; want = sum(dur(x) or 0 for x in L)
        if abs(T - want) > 2.5: raise RuntimeError("comp length %.1f / %.1f" % (T, want))
        open(d + "/c.jpg", "wb").write(story.poster([dict(s="cin", ar=j["ti"][0], ti=j["ti"], bg=d + "/bg.png", T=3)]))
        send_chunks(lambda b: dzpost(dict(b, kind="img")), j["id"], d + "/c.jpg", "post.jpg"); send_chunks(lambda b: dzpost(dict(b, kind="vid")), j["id"], d + "/out.mp4", "reel.mp4")
        log("comp", j["ti"][0], len(P), "parts", round(T), "sec", os.path.getsize(d + "/out.mp4"), "copy" if same else "encode", "took", round(time.time() - t0))
    finally: story._C.clear(); shutil.rmtree(d, ignore_errors=True)
def design():
    if not RKEY or not dz_ready(): return
    try: jobs = json.loads(get(DZJOBS + "?key=" + RKEY + "&cap=veg,cat,offer,x1,x2,x3,x4,x5&t=" + str(int(time.time())), 30)).get("jobs", [])
    except Exception as e: log("dz jobs error", str(e)[:120]); return
    if not jobs: return
    import io
    from PIL import Image
    Dm = dz_ready.mod; logo = Image.open(DZ + "/logo.png")
    for j in jobs[:2]:
        if mem_free() < 600: log("dz wait: low memory", mem_free()); return   # الواتساب أولى بالذاكرة
        try:
            if j.get("comp"): comp(j); log("dz done", j["id"]); continue
            if j.get("story"):
                import story
                wav = None
                if j.get("voice"): open("/tmp/st_v.wav", "wb").write(get(j["voice"], 90)); wav = "/tmp/st_v.wav"
                t0 = time.time(); st = j["story"]; log("story start", j["id"], len(st), [s.get("s") for s in st])
                import faulthandler; faulthandler.dump_traceback_later(max(270, 50 * len(st)), exit=True)   # لو الرسم علّق: يطبع مكانه ويقوم من جديد بدل ما يوقف كل حاجة
                try:
                    open("/tmp/dz.jpg", "wb").write(story.poster(st)); T = story.make(st, "/tmp/dz.mp4", wav, None, j.get("vl"), int(j.get("vo") or 0))
                    send_chunks(lambda b: dzpost(dict(b, kind="img")), j["id"], "/tmp/dz.jpg", "post.jpg"); send_chunks(lambda b: dzpost(dict(b, kind="vid")), j["id"], "/tmp/dz.mp4", "reel.mp4")
                    log("story", round(T, 1), "sec", os.path.getsize("/tmp/dz.mp4"), "took", round(time.time() - t0), "voice", [round(s.get("v", 0), 1) for s in st])
                finally: faulthandler.cancel_dump_traceback_later(); story._C.clear()
                log("dz done", j["id"]); continue
            if j.get("long") or j.get("simple"):
                import simple
                if j.get("simple"):
                    open("/tmp/dz.jpg", "wb").write(simple.post(j["simple"], logo)); send_chunks(lambda b: dzpost(dict(b, kind="img")), j["id"], "/tmp/dz.jpg", "post.jpg")
                else:
                    a = None
                    if j.get("audio"):
                        try: open("/tmp/dz_a.m4a", "wb").write(get(j["audio"], 60)); a = cut("/tmp/dz_a.m4a", 60)
                        except Exception as e: log("dz audio skip", str(e)[:60])
                    t0 = time.time(); T = simple.long({"slides": j["long"], "audio_file": a}, logo, "/tmp/dz.mp4")
                    send_chunks(lambda b: dzpost(dict(b, kind="vid")), j["id"], "/tmp/dz.mp4", "reel.mp4"); log("long reel", round(T), "sec", os.path.getsize("/tmp/dz.mp4"), "took", round(time.time() - t0))
                log("dz done", j["id"]); continue
            if j.get("illus"):
                import illus; src = illus.render(j["illus"], j.get("seed", 1))
            else: src = Image.open(io.BytesIO(get(j["url"], 60))); src.load()
            j["audio_file"] = None
            if j.get("vid") and j.get("audio"):
                try: open("/tmp/dz_a.m4a", "wb").write(get(j["audio"], 60)); j["audio_file"] = cut("/tmp/dz_a.m4a", 20)
                except Exception as e: log("dz audio skip", str(e)[:60])
            if j.get("img"):
                open("/tmp/dz.jpg", "wb").write(Dm.post(src, logo, j))
                send_chunks(lambda b: dzpost(dict(b, kind="img")), j["id"], "/tmp/dz.jpg", "post.jpg")
            if j.get("vid"):
                Dm.reel(src, logo, j, "/tmp/dz.mp4")
                send_chunks(lambda b: dzpost(dict(b, kind="vid")), j["id"], "/tmp/dz.mp4", "reel.mp4")
            log("dz done", j["id"])
        except Exception as e:
            log("dz error", j.get("id"), str(e)[:160])
            try: dzpost({"id": j["id"], "error": str(e)[:180]})
            except Exception: pass

def tame():
    """سحب الخرائط بياخد المعالج كله؛ حد 60% وأولوية أقل من الواتساب (من غير إعادة تشغيل، ويترجع بـ docker update --cpus 0)"""
    r = subprocess.run(["docker", "update", "--cpus", "0.6", "--cpu-shares", "256", "wa-tools-maps-1"], capture_output=True, timeout=60)
    log("maps cpu cap", "ok" if r.returncode == 0 else r.stderr.decode()[-150:])

def main():
    try: tame()
    except Exception as e: log("tame error", str(e)[:120])
    for f in ALL: os.makedirs(M + "/" + f, exist_ok=True)
    fd = feed(); main.fd = fd; log("start burst mode, daily at", BURST_H, "feed", "ok" if fd else "none")
    while True:
        now = datetime.datetime.now(datetime.timezone.utc).replace(tzinfo=None) + datetime.timedelta(hours=3)  # Riyadh
        s = state()
        f2 = feed()
        if f2: main.fd = f2
        fd = main.fd
        h = int((fd or {}).get("burst_hour", BURST_H))
        req = int((fd or {}).get("burst", 0) or 0)
        why = None
        if os.path.exists(D + "/resend"):
            os.remove(D + "/resend"); why = "manual-file"
        elif req and req > int(s.get("burst_req", 0)):
            s["burst_req"] = req; why = "site-button"
        else:
            key = now.strftime("%Y-%m-%d") + "-burst"
            if now.hour >= h and key not in s["done"]: s["done"][key] = int(time.time()); why = "daily"
        if why:
            save(s)
            try: burst(s, fd, why)
            except Exception as e: log("burst error", str(e)[:200])
        try: vid_now(s, fd)
        except Exception as e: log("vid_now error", str(e)[:200])
        s["done"] = {k: v for k, v in s["done"].items() if v > time.time() - 7 * 86400}; save(s)
        render()
        try: fetch()
        except Exception as e: log("fetch loop error", str(e)[:160])
        try: av()
        except Exception as e: log("av loop error", str(e)[:160])
        try: design()
        except Exception as e: log("dz loop error", str(e)[:160])
        time.sleep(60)

# ---- عمليتين (علي 2026-12-27): النشر لوحده، والتحويل والرسم في عملية تانية بأولوية أقل.
# كانوا في طابور واحد: الحالة تستنى التحويل، ولو الرسم علّق (faulthandler) كان بيوقع النشر معاه. الرجوع: SPLIT=0
FLAG, HEAVY = "/tmp/publishing", ("render", "fetch", "av", "design")
PN = [0]
def pub_off():
    try: os.remove(FLAG)
    except OSError: pass
def flagged(f):   # النشر بيتداخل (دفعة جواها فيديوهات على كذا رقم)، فالعلامة بتتشال مع آخر واحد
    def w(*a, **k):
        with LK: PN[0] += 1; open(FLAG, "w").close()
        try: return f(*a, **k)
        finally:
            with LK:
                PN[0] -= 1
                if not PN[0]: pub_off()
    return w
def busy():   # علامة أقدم من نص ساعة = عملية وقعت
    try: return time.time() - os.path.getmtime(FLAG) < 1800
    except OSError: return False
def worker():
    os.nice(10); log("worker start")
    while True:
        for k in HEAVY:
            while busy(): time.sleep(5)   # ما نبدأش شغل تقيل وسيرفر الواتساب بيرفع حالات
            try: globals()[k]()
            except Exception as e: log(k, "loop error", str(e)[:160])
        time.sleep(30)
def keeper():
    while True:
        r = subprocess.run([sys.executable, "-u", os.path.abspath(__file__), "worker"]).returncode
        log("worker stopped rc", r, "restarting"); time.sleep(15)

if "worker" in sys.argv: worker()
else:
    if os.getenv("SPLIT", "1") != "0":
        pub_off()
        for k in HEAVY: globals()[k] = lambda *a: None
        burst, post_video = flagged(burst), flagged(post_video)
        threading.Thread(target=keeper, daemon=True).start()
    main()
