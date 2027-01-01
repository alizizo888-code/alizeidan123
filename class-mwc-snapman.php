<?php
/**
 * 👻 إدارة سناب شات (علي 2026-12-29 «ما بعرفش أشتغل على السناب، عايزك تدير التحكم بتاعه»):
 * - كل يوم 5 دفعات لكل حساب (10 / 15 / 25 منشور على حسب المعدل: سبوتلايت + ستوري فيديو + ستوري صورة) + إشعار، والدفعة بتتشارك مرة واحدة من الموبايل.
 * - تجهيز البروفايل خطوة بخطوة بنصوص وصور جاهزة، والقصص المحفوظة، والتتبع (اللي نزل، الزيارات من سناب، المتابعين).
 * - النشر الآلي الرسمي (Public Profile API) مبني وجاهز: بيشتغل أول ما Snap توافق على التطبيق ويتربط الحساب.
 *   Snap ما بتسمحش بتعديل البروفايل من بره («read only»)، فالتجهيز بيتعمل من التطبيق مرة واحدة.
 */
if (!defined('ABSPATH')) exit;
class MWC_Snapman {
    const OPT = 'mwc_snapman'; const B = 'https://businessapi.snapchat.com'; const T = 'https://accounts.snapchat.com/login/oauth2/';
    const SLOTS = [['h' => 10, 't' => '☀️ دفعة الصبح'], ['h' => 13, 't' => '🕐 دفعة الظهر'], ['h' => 16, 't' => '🌤️ دفعة العصر'], ['h' => 19, 't' => '🌆 دفعة المغرب'], ['h' => 22, 't' => '🌙 دفعة الليل']];
    const MIX = ['spot', 'image', 'story', 'story', 'image']; const LVL = [2, 3, 5];   // كل دفعة أول N من الخلطة: 10 / 15 / 25 في اليوم
    /** ردود جاهزة للرسايل على سناب (سناب ما بيفتحش الردود لأي نظام بره) */
    const SAY = [
        ['سأل عن السعر', 'حياك الله 🌟 السعر على حسب نوع المكيف وحالته. كم مكيف عندك وإيش المشكلة؟ والكشف مجاني لحد مكيفين.'],
        ['فين مكانكم؟', 'نخدم مكة وجدة بكل الأحياء 📍 أرسل لنا حيّك ورقمك وننسق معاك.'],
        ['المكيف ما يبرّد', 'سلامتك من الحر 😅 طفّيه شوية ونظّف الفلتر. إذا بقى زي ما هو كلّمنا نفحصه لك: 0549423050'],
        ['ينقّط موية', 'غالبًا مجرى التصريف مسدود. طفّيه لا يخرب الجدار، وكلّمنا نفتحه لك: 0536554731'],
        ['يبغى غسيل', 'أبشر 🧼 نغسل الوحدة الداخلية والخارجية. كم مكيف عندك ومن أي نوع؟'],
        ['يبغى تركيب أو نقل', 'حاضرين 🔧 نفك وننقل ونركّب سبليت وشباك ودولابي ومركزي. أرسل لنا صورة المكان.'],
        ['غرفة تبريد أو ثلاجة مطعم', 'نصلّح ونركّب غرف التبريد والتجميد وثلاجات المطاعم ❄️ كم درجة الحرارة عندك دحين؟'],
        ['شكر أو تعليق حلو', 'الله يسعدك 💙 وجودك معانا يهمنا، وأي وقت تحتاجنا نحنا حاضرين.'],
        ['شكوى', 'حقك علينا 🙏 أرسل لنا رقمك واسمك ونتابع موضوعك بأنفسنا.'],
    ];
    const STEPS = [
        ['pub', 'فعّل الملف العام', 'افتح سناب ← دوس على صورتك فوق ← «ملفي العام» My Public Profile ← ابدأ. لازم العمر 18+ والحساب مفتوح من فترة.', ''],
        ['pic', 'صورة الحساب', 'من نفس الصفحة ← تعديل ← صورة الملف. نزّل الصورة دي وحطها.', 'avatar'],
        ['cov', 'صورة الغلاف', 'تعديل ← صورة الغلاف. نزّل دي وحطها.', 'cover'],
        ['name', 'الاسم', 'تعديل ← الاسم. انسخ والصق.', 'أكسجين للصيانة | مكة وجدة'],
        ['bio', 'النبذة', 'تعديل ← النبذة. انسخ والصق.', "صيانة وغسيل وتركيب مكيفات وغرف تبريد ❄️ مكة وجدة\nالكشف مجاني لحد مكيفين 📞 0549423050"],
        ['loc', 'المكان', 'تعديل ← الموقع. اكتب:', 'مكة المكرمة'],
        ['web', 'الرابط', 'تعديل ← الموقع الإلكتروني (لو ظاهر عندك). الرابط ده بيعدّ اللي جايين من سناب.', 'link'],
        ['tg', 'مين يشوف القصة', 'الإعدادات ← الخصوصية ← «عرض قصتي» ← الجميع. و«تواصل معي» ← الجميع عشان العملاء يراسلوك.', ''],
        ['hi', 'القصص المحفوظة', 'في ملفك العام ← «قصص محفوظة» ← اعمل الخمسة دول، وكل ستوري تنزّلها ضيفها على القصة بتاعتها.', "غسيل مكيفات\nصيانة وإصلاح\nتركيب ونقل\nغرف تبريد وتجميد\nنصايح ومعلومات"],
    ];
    static function auth($q) { return call_user_func(['MWC_Rest', 'auth'], $q); }
    static function routes() {
        $r = function ($p, $m, $f) { register_rest_route(MWC_NS, $p, ['methods' => $m, 'callback' => [__CLASS__, $f], 'permission_callback' => [__CLASS__, 'auth']]); };
        $r('/snap', 'GET', 'state'); $r('/snap', 'POST', 'save');
    }
    static function o() { $o = get_option(self::OPT, []); return array_merge(['acc' => [], 'day' => '', 'clicks' => [], 'rem' => []], is_array($o) ? $o : []); }
    static function put($x) { update_option(self::OPT, array_merge(self::o(), $x), false); }
    static function accs() { return array_values(array_filter(MWC_Social::chans(), function ($c) { return $c['p'] === 'snapchat'; })); }
    static function packs() { $p = get_option(MWC_Social::PACK, []); return is_array($p) ? $p : []; }

    /* ---------- مهام اليوم ---------- */
    static function pick(&$c, $k, $no = [], $again = false) {
        $skip = array_flip((array) ($c['snap_used'] ?? []));
        if ($k === 'image') {
            $L = []; foreach (array_unique([class_exists('MWC_Snap') ? MWC_Snap::F : 'designs', 'designs']) as $f) foreach (array_column(MWC_Social::lib($f), 'name') as $n) $L[] = [$f, $n]; if (!$L) return null;
            foreach ($L as $x) if (!isset($skip[$x[1]])) return $x;
            $c['snap_used'] = array_values(array_diff((array) ($c['snap_used'] ?? []), array_diff(array_column($L, 1), $no))); foreach ($L as $x) if (!in_array($x[1], $no, true)) return $x; return null;   // خلصت كلها: دورة جديدة
        }
        $b = ''; $bs = -1; $ty = (array) ($c['snap_ty'] ?? []);   // الأحدث، ومن نوع لسه ما نزلش قريب
        foreach (MWC_Status::metas() as $key => $m) { if (strpos($key, MWC_Status::VF . '/') !== 0 || empty($m['story']) || ($m['state'] ?? '') === 'archived' || !empty($m['season']) || (class_exists('MWC_Check') && !MWC_Check::ok($m))) continue;
            $n = substr($key, strlen(MWC_Status::VF) + 1); $t = MWC_Story::type($m['story']); if ($t === 'comp' || in_array($n, $no, true) || (!$again && isset($skip[$n])) || !self::fits(MWC_Status::base()['dir'] . '/' . $key)) continue; $s = ($again ? (int) array_search($n, array_reverse(array_values((array) ($c['snap_used'] ?? [])))) * DAY_IN_SECONDS : (int) ($m['added'] ?? 0)) - (isset($ty[$t]) ? 30 * DAY_IN_SECONDS - min(30 * DAY_IN_SECONDS, time() - $ty[$t]) : 0); if ($s > $bs || $b === '') { $bs = $s; $b = $n; $bt = $t; } }
        if ($b === '') return $again ? null : self::pick($c, $k, $no, true); $c['snap_ty'][$bt] = time(); return [MWC_Status::VF, $b];
    }
    /** سناب بياخد 5 لـ 60 ثانية. الطول من رأس ملف MP4 نفسه */
    static function fits($f) {
        $sz = (int) @filesize($f); if (!$sz) return false; $k = 'mwc_sec_' . md5($f . $sz); $s = get_transient($k); if ($s !== false) return $s >= 5 && $s <= 60;
        $s = 0; $h = @fopen($f, 'rb'); if ($h) { $b = (string) fread($h, 262144); $p = strpos($b, 'mvhd'); if ($p === false) { fseek($h, max(0, $sz - 1048576)); $b = (string) stream_get_contents($h); $p = strpos($b, 'mvhd'); } fclose($h);
            if ($p !== false) { $v = ord($b[$p + 4]); $x = unpack('N', substr($b, $p + ($v ? 24 : 16), 4))[1]; $d = $v ? unpack('J', substr($b, $p + 28, 8))[1] : unpack('N', substr($b, $p + 20, 4))[1]; $s = $x ? $d / $x : 0; } }
        set_transient($k, round($s, 1), 30 * DAY_IN_SECONDS); return $s >= 5 && $s <= 60;
    }
    static function lvl($id) { $n = (int) (self::o()['acc'][$id]['lvl'] ?? 3); return in_array($n, self::LVL, true) ? $n : 3; }
    /** مهام اليوم: اللي نزل يفضل، واللي لسه يتكتب من جديد على المعدل الحالي */
    static function make($h, $day) {
        $cs = MWC_Social::chans(); $new = []; $base = MWC_Status::base()['url']; $keep = []; $dn = []; $no0 = []; $back = [];
        foreach (self::packs() as $x) { if (($x['p'] ?? '') !== 'snapchat' || !empty($x['done'])) { $keep[] = $x; if (($x['day'] ?? '') === $day) { $dn[$x['cid']][$x['slot']][] = $x['kind'] ?? 'story'; $no0[$x['cid']][] = $x['n']; } } elseif (isset($x['cid'])) $back[$x['cid']][] = $x['n']; }
        foreach ($cs as &$c) { if ($c['p'] !== 'snapchat' || empty($c['on'])) continue; $c['snap_used'] = array_values(array_diff((array) ($c['snap_used'] ?? []), $back[$c['id']] ?? [])); $no = $no0[$c['id']] ?? [];
            foreach (self::SLOTS as $i => $s) { if ($s['h'] < $h - 2) continue;
                $K = array_slice(self::MIX, 0, self::lvl($c['id'])); foreach ($dn[$c['id']][$i] ?? [] as $g) { $z = array_search($g, $K, true); if ($z !== false) unset($K[$z]); }
                foreach ($K as $k) { $p = self::pick($c, $k === 'image' ? 'image' : 'video', $no); if (!$p) continue; $no[] = $p[1]; $c['snap_used'] = array_slice(array_merge(array_diff($c['snap_used'], [$p[1]]), [$p[1]]), -600);
                    $new[] = ['id' => wp_generate_password(8, false), 'at' => time(), 'p' => 'snapchat', 'ch' => $c['name'], 'cid' => $c['id'], 'f' => $p[0], 'n' => $p[1], 'url' => $base . '/' . $p[0] . '/' . rawurlencode($p[1]), 'cap' => MWC_Social::caption($p[0], $p[1], 'snapchat'), 'done' => 0, 'day' => $day, 'slot' => $i, 'kind' => $k]; } } }
        unset($c); self::put(['day' => $day . '|2']); if ($new) MWC_Social::put_chans($cs); update_option(MWC_Social::PACK, array_slice(array_merge($new, $keep), 0, 250), false);
    }
    static function tick() {
        $h = (int) MWC_Store::riyadh('G'); $day = MWC_Store::riyadh('Y-m-d'); $o = self::o();
        if ($h >= 9 && $h < 23 && $o['day'] !== $day . '|2') { self::make($h, $day); return; }
        foreach (self::SLOTS as $i => $s) {
            if ($h !== $s['h'] || ($o['rem'][$i] ?? '') === $day) continue; $o['rem'][$i] = $day; self::put(['rem' => $o['rem']]); $left = 0;
            foreach (self::packs() as $x) if (($x['day'] ?? '') === $day && (int) ($x['slot'] ?? -1) === $i && empty($x['done'])) { $c = self::chan($x['cid'] ?? ''); if ($c && !empty($c['auth']['token'])) { self::auto($c, $x); continue; } $left++; }
            if ($left && class_exists('MWC_Watch')) MWC_Watch::push(['app' => 'owner', 'tag' => 'snap' . $i, 'title' => '👻 ' . $s['t'] . ' جاهزة', 'body' => $left . ' منشورات. افتح ودوس «انشر الدفعة».', 'url' => home_url('/publish/?snap=1')]);
            return;
        }
    }
    static function chan($id) { foreach (MWC_Social::chans() as $c) if ($c['id'] === $id) return $c; return null; }
    static function done($id, $msg = '') { $p = self::packs(); foreach ($p as &$x) if ($x['id'] === $id) { $x['done'] = 1; $x['done_at'] = time(); $cid = $x['cid'] ?? ''; $r = $x; } unset($x); if (empty($r)) return; update_option(MWC_Social::PACK, $p, false);
        $o = self::o(); $d = MWC_Store::riyadh('Y-m-d'); $o['acc'][$cid]['post'][$d] = (int) ($o['acc'][$cid]['post'][$d] ?? 0) + 1; $o['acc'][$cid]['post'] = array_slice($o['acc'][$cid]['post'], -60, null, true); self::put(['acc' => $o['acc']]); MWC_Social::log($r['ch'], $r['f'], $r['n'], true, $msg ?: '👻 سناب (من الموبايل)');
        $c = MWC_Social::chans(); foreach ($c as &$y) if ($y['id'] === $cid) $y['last'] = ['at' => time(), 'ok' => 1, 'msg' => '']; unset($y); MWC_Social::put_chans($c); }

    /* ---------- النشر الرسمي: بعد موافقة Snap ---------- */
    static function url($a, $cb, $state) { return self::T . 'authorize?' . http_build_query(['response_type' => 'code', 'client_id' => $a['id'], 'redirect_uri' => $cb, 'scope' => 'snapchat-profile-api', 'state' => $state], '', '&', PHP_QUERY_RFC3986); }
    static function link($a, $code, $cb) {
        $t = MWC_Social::http('POST', self::T . 'access_token', ['body' => ['grant_type' => 'authorization_code', 'client_id' => $a['id'], 'client_secret' => $a['secret'], 'code' => $code, 'redirect_uri' => $cb]]);
        try { $me = MWC_Social::http('GET', self::B . '/v1/public_profiles/my_profile', ['headers' => ['Authorization' => 'Bearer ' . $t['access_token']]]); }
        catch (Exception $e) { throw new Exception(strpos($e->getMessage(), 'HTTP 403') === 0 ? 'سناب لسه ما وافقش على التطبيق (قايمة السماح). ابعت طلب الموافقة من «إدارة سناب»، ولحد ما توصل: المهام اليومية من الموبايل شغالة.' : $e->getMessage()); }
        $p = $me['public_profile'] ?? $me['public_profiles'][0]['public_profile'] ?? []; if (empty($p['id'])) throw new Exception('الحساب ده مالوش ملف عام على سناب. فعّل «ملفي العام» من التطبيق الأول.');
        $u = strtolower((string) ($p['snap_user_name'] ?? $p['id'])); $au = ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? '', 'exp' => time() + (int) ($t['expires_in'] ?? 1800) - 120, 'pid' => $p['id']];
        $c = MWC_Social::chans(); foreach ($c as &$x) if ($x['p'] === 'snapchat' && $x['ext'] === $u) { $x['auth'] = $au; $x['note'] = ''; $hit = 1; } unset($x);
        if (empty($hit)) $c[] = self::fresh_acc($u) + ['auth' => $au]; MWC_Social::put_chans($c); return 1;
    }
    static function fresh_acc($u) { return ['id' => 'snapchat-' . $u, 'p' => 'snapchat', 'ext' => $u, 'name' => '@' . $u, 'on' => 1, 'mode' => 'custom', 'per_day' => 0, 'folders' => [], 'used' => [], 'round' => [], 'added' => time()]; }
    static function tok(&$c) {
        if (($c['auth']['exp'] ?? 0) > time()) return $c['auth']['token']; $a = MWC_Social::apps()['snapchat'] ?? [];
        $t = MWC_Social::http('POST', self::T . 'access_token', ['body' => ['grant_type' => 'refresh_token', 'client_id' => $a['id'] ?? '', 'client_secret' => $a['secret'] ?? '', 'refresh_token' => $c['auth']['refresh'] ?? '']]);
        $c['auth'] = ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? $c['auth']['refresh'], 'exp' => time() + (int) ($t['expires_in'] ?? 1800) - 120, 'pid' => $c['auth']['pid']]; $l = MWC_Social::chans(); foreach ($l as &$x) if ($x['id'] === $c['id']) $x['auth'] = $c['auth']; unset($x); MWC_Social::put_chans($l); return $c['auth']['token'];
    }
    static function ok($r) { if (($r['request_status'] ?? 'SUCCESS') !== 'SUCCESS') throw new Exception((string) ($r['display_message'] ?? $r['debug_message'] ?? $r['error_code'] ?? 'سناب رفض الطلب')); return $r; }
    /** تشفير AES-256-CBC ← حاوية ← رفع أجزاء ≤32 ميجا ← إنهاء ← ستوري أو سبوتلايت */
    static function publish(&$c, $file, $cap, $kind) {
        $h = ['Authorization' => 'Bearer ' . self::tok($c)]; $pid = $c['auth']['pid']; $vid = MWC_Status::is_video($file); $key = random_bytes(32); $iv = random_bytes(16);
        $enc = openssl_encrypt((string) file_get_contents($file), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv); if ($enc === false || $enc === '') throw new Exception('التشفير فشل');
        $m = self::ok(MWC_Social::http('POST', self::B . '/v1/public_profiles/' . $pid . '/media', ['headers' => $h + ['Content-Type' => 'application/json'], 'body' => wp_json_encode(['type' => $vid ? 'VIDEO' : 'IMAGE', 'name' => substr(md5($file . microtime()), 0, 16), 'key' => base64_encode($key), 'iv' => base64_encode($iv)])]));
        $up = function ($path, $f, $chunk = null) use ($h) { $b = 'mwc' . md5(uniqid('', true)); $d = ''; foreach ($f as $k => $v) $d .= "--$b\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n"; if ($chunk !== null) $d .= "--$b\r\nContent-Disposition: form-data; name=\"file\"; filename=\"m.enc\"\r\nContent-Type: application/octet-stream\r\n\r\n" . $chunk . "\r\n";
            return self::ok(MWC_Social::http('POST', self::B . '/' . ltrim($path, '/'), ['timeout' => 120, 'headers' => $h + ['Content-Type' => 'multipart/form-data; boundary=' . $b], 'body' => $d . "--$b--\r\n"])); };
        foreach (str_split($enc, 32 * 1024 * 1024) as $i => $p) $up($m['add_path'], ['action' => 'ADD', 'part_number' => $i + 1], $p); $up($m['finalize_path'], ['action' => 'FINALIZE']);
        $spot = $kind === 'spot' && $vid; $b = ['media_id' => $m['media_id']] + ($spot ? ['locale' => 'ar_SA', 'description' => mb_substr($cap, 0, 160)] : ['link' => home_url('/snap')]);
        $r = self::ok(MWC_Social::http('POST', self::B . '/v1/public_profiles/' . $pid . '/' . ($spot ? 'spotlights' : 'stories'), ['headers' => $h + ['Content-Type' => 'application/json'], 'body' => wp_json_encode($b)])); return (string) ($r['spotlight_id'] ?? $r['request_id'] ?? 'ok');
    }
    static function auto($c, $x) {
        try { $id = self::publish($c, MWC_Status::base()['dir'] . '/' . $x['f'] . '/' . $x['n'], $x['cap'], $x['kind']); self::done($x['id'], '👻 سناب آلي ' . $id); }
        catch (Throwable $e) { MWC_Social::log($x['ch'], $x['f'], $x['n'], false, '👻 سناب: ' . $e->getMessage()); $l = MWC_Social::chans(); foreach ($l as &$y) if ($y['id'] === $c['id']) $y['last'] = ['at' => time(), 'ok' => 0, 'msg' => mb_substr($e->getMessage(), 0, 180)]; unset($y); MWC_Social::put_chans($l); }
    }

    /* ---------- الصفحة ---------- */
    static function state() {
        if ($e = MWC_Social::guard()) return $e; $o = self::o(); $day = MWC_Store::riyadh('Y-m-d'); $pk = self::packs(); $img = plugins_url('snap/', __FILE__); $app = MWC_Social::apps()['snapchat'] ?? []; $A = [];
        foreach (self::accs() as $c) { $x = (array) ($o['acc'][$c['id']] ?? []); $T = [];
            foreach ($pk as $p) if (($p['cid'] ?? '') === $c['id'] && ($p['day'] ?? '') === $day) $T[] = ['id' => $p['id'], 'slot' => (int) $p['slot'], 'kind' => $p['kind'], 'url' => $p['url'], 'cap' => $p['cap'], 'done' => (int) $p['done']];
            usort($T, function ($a, $b) { return $a['slot'] <=> $b['slot']; }); $post = (array) ($x['post'] ?? []); $w = 0; $st = 0; $dd = function ($i) use ($post) { return (int) ($post[MWC_Store::riyadh('Y-m-d', time() - $i * DAY_IN_SECONDS)] ?? 0); };
            for ($i = 0; $i < 7; $i++) $w += $dd($i); for ($i = $dd(0) ? 0 : 1; $i < 60 && $dd($i); $i++) $st++;
            $A[] = ['id' => $c['id'], 'name' => $c['name'], 'user' => $c['ext'], 'on' => !empty($c['on']), 'auto' => !empty($c['auth']['token']), 'last' => $c['last'] ?? null, 'tasks' => $T, 'steps' => (object) ($x['steps'] ?? []), 'week' => $w, 'lvl' => self::lvl($c['id']), 'streak' => $st, 'nums' => array_slice((array) ($x['nums'] ?? []), -12), 'view' => 'https://www.snapchat.com/add/' . rawurlencode($c['ext'])]; }
        $ck = 0; foreach ((array) $o['clicks'] as $d => $n) if ($d >= MWC_Store::riyadh('Y-m-d', time() - 6 * DAY_IN_SECONDS)) $ck += $n;
        $S = array_map(function ($s) use ($img) { return ['k' => $s[0], 't' => $s[1], 'how' => $s[2], 'v' => in_array($s[3], ['avatar', 'cover'], true) ? '' : ($s[3] === 'link' ? home_url('/snap') : $s[3]), 'img' => in_array($s[3], ['avatar', 'cover'], true) ? $img . 'profile-' . $s[3] . '.jpg' : '']; }, self::STEPS);
        return ['acc' => $A, 'slots' => self::SLOTS, 'say' => self::SAY, 'steps' => $S, 'clicks' => $ck, 'hour' => (int) MWC_Store::riyadh('G'), 'app' => !empty($app['secret']), 'cid' => (string) ($app['id'] ?? ''), 'redirect' => MWC_Social::redirect('snapchat'),
            'ask' => "Hello Snap team,\n\nWe are Oxygen Group for Maintenance and General Contracting (https://oxygen11.com), an air-conditioning and cold-storage maintenance company serving Makkah and Jeddah, Saudi Arabia.\n\nWe request allowlisting for the Public Profile API.\nOAuth Client ID: " . ($app['id'] ?? '[CLIENT ID]') . "\nPublic Profile: @" . ($A[0]['user'] ?? '[USERNAME]') . "\nUse case: our own in-house scheduler publishes our own original videos and images (about 3 a day: Stories and Spotlight) to our own Public Profile, and reads our own profile stats. We do not access other users' profiles.\n\nThank you."];
    }
    static function save(WP_REST_Request $q) {
        if ($e = MWC_Social::guard()) return $e; $p = $q->get_json_params() ?: []; $o = self::o(); $id = (string) ($p['id'] ?? '');
        if (!empty($p['done'])) { foreach (array_slice((array) $p['done'], 0, 10) as $d) self::done((string) $d); return self::state(); }
        if (!empty($p['swap'])) {   // مش عاجبك؟ هات غيره
            $k = self::packs(); $cs = MWC_Social::chans(); foreach ($k as &$x) if ($x['id'] === $p['swap'] && empty($x['done'])) foreach ($cs as &$c) if ($c['id'] === ($x['cid'] ?? '')) { $n = self::pick($c, MWC_Status::is_video($x['n']) ? 'video' : 'image', array_column(array_filter($k, function ($y) use ($x) { return ($y['day'] ?? '') === ($x['day'] ?? '-') && ($y['cid'] ?? '') === $x['cid']; }), 'n')); if ($n) { $c['snap_used'][] = $n[1]; $x['f'] = $n[0]; $x['n'] = $n[1]; $x['url'] = MWC_Status::base()['url'] . '/' . $n[0] . '/' . rawurlencode($n[1]); $x['cap'] = MWC_Social::caption($n[0], $n[1], 'snapchat'); } } unset($x, $c); MWC_Social::put_chans($cs); update_option(MWC_Social::PACK, $k, false); return self::state();
        }
        if (!self::chan($id)) return new WP_Error('bad', 'الحساب مش موجود', ['status' => 400]);
        if (isset($p['lvl'])) { $o['acc'][$id]['lvl'] = in_array((int) $p['lvl'], self::LVL, true) ? (int) $p['lvl'] : 3; self::put(['acc' => $o['acc']]); $h = (int) MWC_Store::riyadh('G'); if ($h >= 9 && $h < 23) self::make($h, MWC_Store::riyadh('Y-m-d')); return self::state(); }
        if (isset($p['step'])) $o['acc'][$id]['steps'][sanitize_key((string) $p['step'])] = empty($p['v']) ? 0 : time();
        if (isset($p['subs'])) { $o['acc'][$id]['nums'][] = ['at' => time(), 'subs' => max(0, (int) $p['subs']), 'views' => max(0, (int) ($p['views'] ?? 0))]; $o['acc'][$id]['nums'] = array_slice($o['acc'][$id]['nums'], -60); }
        self::put(['acc' => $o['acc']]); return self::state();
    }
    /** oxygen11.com/snap: رابط البروفايل. بيعدّ الزيارات ويفتح الموقع */
    static function go() {
        if (rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/') !== '/snap') return;
        if (!preg_match('~bot|crawl|spider|preview|facebookexternal~i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) { $o = self::o(); $d = MWC_Store::riyadh('Y-m-d'); $o['clicks'][$d] = (int) ($o['clicks'][$d] ?? 0) + 1; self::put(['clicks' => array_slice($o['clicks'], -60, null, true)]); }
        nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); wp_safe_redirect(home_url('/?utm_source=snapchat&utm_medium=social'), 302); exit;
    }
}
add_action('rest_api_init', ['MWC_Snapman', 'routes']);
add_action('init', ['MWC_Snapman', 'go'], 1);
add_action('mwc_tick', ['MWC_Snapman', 'tick'], 13);
