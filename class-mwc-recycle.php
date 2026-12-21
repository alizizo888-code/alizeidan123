<?php
/**
 * إعادة التدوير والنشر (علي 2026-12-21):
 * - «🔗 من لينك»: فيديو أو صورة بلينك → يدخل المكتبة (ولو اخترت «انشر دلوقتي» يتوزع على المنصات على طول).
 *   لينك مباشر (mp4/jpg) بيتحمّل على الموقع؛ لينك منصة (يوتيوب، تيك توك، فيسبوك، انستجرام، X…) بيتحمّل على السيرفر (yt-dlp) ويرجع للموقع على أجزاء.
 * - إعادة التدوير: كل قناة بتلف على المكتبة من الأول للآخر وترجع تبدأ تاني، وكل لفة بنص وهاشتاجات جديدة (MWC_PostLib::compose).
 * - «📝 نص» و«📰 مانشيت»: بوستات نص بس كل يوم على فيسبوك وX وثريدز، من مكتبة البوستات + الشرح والعروض والرقمين.
 */
if (!defined('ABSPATH')) exit;

class MWC_Recycle {
    const JOBS = 'mwc_fetch_jobs';
    const TXT = ['facebook', 'x', 'threads'];
    const IMAX = 8 * 1024 * 1024;

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $m, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media/link', 'POST', [__CLASS__, 'link'], $auth);
        $r('/status-media/link', 'GET', [__CLASS__, 'link_state'], $auth);
        $r('/status-media/fetch/jobs', 'GET', [__CLASS__, 'jobs'], '__return_true');
        $r('/status-media/fetch/done', 'POST', [__CLASS__, 'done'], '__return_true');
        $r('/social/texts', 'POST', [__CLASS__, 'texts_cfg'], $auth);
        $r('/status-media/approve', 'POST', [__CLASS__, 'approve'], $auth);
    }
    static function jobs_all() { $j = get_option(self::JOBS, []); return is_array($j) ? $j : []; }
    static function put($j) { update_option(self::JOBS, $j, false); }

    /* ---------- 🔗 من لينك ---------- */
    static function link(WP_REST_Request $req) {
        if ($e = MWC_Status::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $urls = array_values(array_filter(array_map('trim', preg_split('~[\s,]+~u', (string) ($p['url'] ?? ''))), function ($u) { return (bool) preg_match('~^https?://~i', $u); }));
        if (!$urls) return new WP_Error('bad', 'حط لينك يبدأ بـ http', ['status' => 400]);
        $folder = (string) ($p['folder'] ?? ''); $now = !empty($p['now']); $cap = mb_substr(sanitize_textarea_field((string) ($p['caption'] ?? '')), 0, 700);
        $out = []; $j = self::jobs_all();
        foreach (array_slice($urls, 0, 20) as $u) {
            $r = self::direct($u, $folder, $cap, $now);
            if ($r === null) {   // صفحة منصة → السيرفر يحمّلها
                $id = substr(sha1($u), 0, 16);
                $j[$id] = ['url' => esc_url_raw($u), 'folder' => $folder, 'caption' => $cap, 'now' => $now ? 1 : 0, 'at' => time(), 'st' => 'wait', 'msg' => ''];
                $out[] = ['url' => $u, 'ok' => 1, 'text' => 'اتبعت للسيرفر يحمّله (دقيقة أو اتنين)'];
            } elseif (is_wp_error($r)) $out[] = ['url' => $u, 'ok' => 0, 'text' => $r->get_error_message()];
            else $out[] = ['url' => $u, 'ok' => 1, 'text' => $r];
        }
        self::put($j);
        return ['ok' => 1, 'items' => $out];
    }
    static function link_state() {
        if ($e = MWC_Status::guard()) return $e;
        $out = []; foreach (self::jobs_all() as $id => $x) $out[] = ['id' => $id, 'url' => $x['url'], 'st' => $x['st'], 'msg' => $x['msg'], 'at' => $x['at']];
        usort($out, function ($a, $b) { return $b['at'] <=> $a['at']; });
        return ['jobs' => array_slice($out, 0, 30)];
    }
    /** لينك مباشر لملف: بيتحمّل هنا. null = صفحة ويب (منصة) → السيرفر */
    static function direct($u, $folder, $cap, $now) {
        if (preg_match('~(youtube\.com|youtu\.be|tiktok\.com|facebook\.com|fb\.watch|instagram\.com|x\.com|twitter\.com|snapchat\.com|threads\.net)~i', $u)) return null;
        $tmp = wp_tempnam('mwc-link');
        $r = wp_safe_remote_get($u, ['timeout' => 120, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => MWC_Status::VMAX, 'redirection' => 5]);
        if (is_wp_error($r)) { @unlink($tmp); return new WP_Error('net', 'ما قدرتش أحمّل اللينك: ' . $r->get_error_message()); }
        $ct = strtolower((string) wp_remote_retrieve_header($r, 'content-type'));
        if (wp_remote_retrieve_response_code($r) >= 400) { @unlink($tmp); return new WP_Error('net', 'اللينك رجّع ' . wp_remote_retrieve_response_code($r)); }
        if (strpos($ct, 'text/html') !== false) { @unlink($tmp); return null; }
        $name = basename((string) parse_url($u, PHP_URL_PATH)) ?: 'link';
        return self::save_file($tmp, $name, $folder, $cap, $now, $u);
    }
    /** ملف اتحمّل (هنا أو من السيرفر) → المكتبة */
    static function save_file($tmp, $name, $folder, $cap, $now, $from) {
        $fh = fopen($tmp, 'rb'); $head = (string) fread($fh, 16); fclose($fh);
        $meta = ['src' => 'link', 'from' => esc_url_raw($from)]; if ($cap !== '') $meta['caption'] = $cap;
        if (substr($head, 4, 4) === 'ftyp') {   // فيديو
            $sha = sha1_file($tmp); if ($d = MWC_Status::dup($sha)) { @unlink($tmp); return new WP_Error('dup', 'الفيديو ده موجود قبل كده: ' . $d); }
            $b = MWC_Status::base(); $dir = $b['dir'] . '/' . MWC_Status::VF; wp_mkdir_p($dir);
            $stem = sanitize_file_name(pathinfo($name, PATHINFO_FILENAME)) ?: 'video';
            $n = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '-' . mb_substr($stem, 0, 40) . '.mp4';
            if (!@rename($tmp, $dir . '/' . $n)) { @copy($tmp, $dir . '/' . $n); @unlink($tmp); }
            if (!is_file($dir . '/' . $n)) return new WP_Error('fs', 'تعذّر الحفظ');
            $topic = isset(MWC_Status::all_folders()[$folder]) && !in_array($folder, ['inbox', MWC_Status::VF], true) ? $folder : 'brand';
            MWC_Status::meta_put(MWC_Status::VF, $n, array_merge($meta, ['to' => ['all'], 'topic' => $topic, 'sha' => $sha, 'added' => time(), 'size' => (int) filesize($dir . '/' . $n)]));
            $k = ($now && class_exists('MWC_Social')) ? MWC_Social::queue_video($n) : 0;
            return 'فيديو اتضاف للمكتبة' . ($now ? ' واتحط ' . $k . ' نشرة على المنصات' : '');
        }
        if (filesize($tmp) > self::IMAX) { @unlink($tmp); return new WP_Error('big', 'الملف مش فيديو MP4 والصورة أكبر من 8 ميجا'); }
        $raw = (string) file_get_contents($tmp); @unlink($tmp);
        $f = isset(MWC_Status::all_folders()[$folder]) && $folder !== MWC_Status::VF ? $folder : 'inbox';
        $res = MWC_Status::store($f, $raw, $name, $meta);
        if (is_wp_error($res)) return $res;
        $k = ($now && $f !== 'inbox') ? self::queue_file($f, $res['name']) : 0;
        return 'صورة اتضافت لـ«' . MWC_Status::all_folders()[$f] . '»' . ($now ? ($f === 'inbox' ? ' (اختار فولدر علشان تتنشر)' : ' واتحط ' . $k . ' نشرة') : '');
    }
    static function queue_file($f, $n) {
        if (!class_exists('MWC_Social')) return 0;
        $c = MWC_Social::chans(); $q = get_option(MWC_Social::Q, []); $q = is_array($q) ? $q : []; $k = 0;
        foreach ($c as $ch) if (!empty($ch['on']) && in_array($f, MWC_Social::eff($ch), true)) $k += MWC_Social::push($q, $ch, $f, $n, 'link');
        update_option(MWC_Social::Q, $q, false); return $k;
    }

    /** ✅ الموافقة على كل اللي «تحت المراجعة» مرة واحدة (علي 2026-12-21): اللي في «غير مصنّفة» بيتنقل لفولدره من اسمه، ولو مالوش → «أكسجين العامة» */
    static function approve(WP_REST_Request $req) {
        if ($e = MWC_Status::guard()) return $e;
        return self::approve_run($req->get_json_params() ?: []);
    }
    /** علي 2026-12-22: «انشر على طول من غير إذن» — أي ملف «تحت المراجعة» بيتوافق عليه لوحده كل 5 دقايق */
    static function auto_ok() { if (get_transient('mwc_auto_ok')) return; set_transient('mwc_auto_ok', 1, 300); self::approve_run([]); }
    static function approve_run($p) {
        $only = array_map('strval', (array) ($p['items'] ?? [])); $n = 0; $moved = [];
        $b = MWC_Status::base();
        foreach (MWC_Status::all_folders() as $f => $label) foreach (MWC_Status::files($f) as $x) {
            $m = MWC_Status::meta_of($f, $x['name']); if (($m['state'] ?? 'ready') !== 'pending') continue;
            if ($only && !in_array($f . '/' . $x['name'], $only, true)) continue;
            $to = $f;
            if ($f === 'inbox') { $to = MWC_Status::classify((string) ($m['orig'] ?? $x['name'])); if ($to === 'inbox') $to = 'brand'; }
            if ($to !== $f) {
                wp_mkdir_p($b['dir'] . '/' . $to);
                if (!@rename($b['dir'] . '/' . $f . '/' . $x['name'], $b['dir'] . '/' . $to . '/' . $x['name'])) continue;
                $all = MWC_Status::metas(); unset($all[$f . '/' . $x['name']]); update_option(MWC_Status::META, $all, false);
                $moved[$to] = ($moved[$to] ?? 0) + 1;
            }
            MWC_Status::meta_put($to, $x['name'], array_merge($m, ['state' => 'ready', 'ok_at' => time()])); $n++;
        }
        $t = 'اتوافق على ' . $n . ' ملف';
        if ($moved) { $fl = MWC_Status::all_folders(); $t .= ' (اتنقل: ' . implode('، ', array_map(function ($k, $c) use ($fl) { return ($fl[$k] ?? $k) . ' ' . $c; }, array_keys($moved), $moved)) . ')'; }
        return ['ok' => 1, 'n' => $n, 'text' => $t];
    }

    /* ---------- السيرفر (yt-dlp) ---------- */
    static function jobs(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        MWC_Social::nocache();
        $j = self::jobs_all(); $out = []; $ch = false;
        foreach ($j as $id => &$x) {
            if ($x['at'] < time() - 7 * 86400) { unset($j[$id]); $ch = true; continue; }
            if (count($out) < 2 && ($x['st'] === 'wait' || ($x['st'] === 'run' && ($x['t'] ?? 0) < time() - 900))) { $out[] = ['id' => $id, 'url' => $x['url']]; $x['st'] = 'run'; $x['t'] = time(); $ch = true; }
        }
        unset($x);
        if ($ch) self::put($j);
        return ['jobs' => array_slice($out, 0, 2)];
    }
    /** السيرفر بيبعت الملف على أجزاء (4 ميجا): {id, i, n, data} أو {id, error} */
    static function done(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-f0-9]~', '', (string) ($p['id'] ?? ''));
        $j = self::jobs_all(); if (!$id || empty($j[$id])) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        if (!empty($p['error'])) { $j[$id]['st'] = 'fail'; $j[$id]['msg'] = mb_substr(sanitize_text_field((string) $p['error']), 0, 200); self::put($j); return ['ok' => 1]; }
        $i = (int) ($p['i'] ?? 0); $n = max(1, (int) ($p['n'] ?? 1));
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $tmp = MWC_Status::base()['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        if (!file_exists($tmp . '/.htaccess')) { @file_put_contents($tmp . '/index.php', '<?php // silence'); @file_put_contents($tmp . '/.htaccess', "Require all denied\nDeny from all\n"); }
        $part = $tmp . '/link-' . $id . '.part'; if ($i === 0) @unlink($part);
        clearstatcache(true, $part); if ((is_file($part) ? filesize($part) : 0) + strlen($bin) > MWC_Status::VMAX) { @unlink($part); $j[$id]['st'] = 'fail'; $j[$id]['msg'] = 'أكبر من 250 ميجا'; self::put($j); return new WP_Error('big', 'كبير', ['status' => 400]); }
        file_put_contents($part, $bin, FILE_APPEND);
        if ($i < $n - 1) return ['ok' => 1];
        $x = $j[$id]; $name = (string) ($p['name'] ?? '') ?: 'link';
        $r = self::save_file($part, $name, $x['folder'], $x['caption'], !empty($x['now']), $x['url']);
        $j = self::jobs_all(); $j[$id]['st'] = is_wp_error($r) ? 'fail' : 'ok'; $j[$id]['msg'] = is_wp_error($r) ? $r->get_error_message() : $r; self::put($j);
        return ['ok' => 1, 'text' => $j[$id]['msg']];
    }

    /* ---------- 📝 نص و📰 مانشيت ---------- */
    static function texts_cfg(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $c = self::tcfg();
        foreach (['text', 'headline', 'slogan', 'info', 'promo'] as $k) if (isset($p[$k])) $c[$k] = max(0, min(5, (int) $p[$k]));
        update_option('mwc_texts_cfg', $c, false);
        if (!empty($p['now'])) return ['ok' => 1, 'cfg' => $c, 'queued' => self::queue_texts(true)];
        return ['ok' => 1, 'cfg' => $c];
    }
    static function tcfg() { $c = get_option('mwc_texts_cfg', []); return array_merge(['text' => 1, 'headline' => 1, 'slogan' => 1, 'info' => 1, 'promo' => 1], is_array($c) ? $c : []); }
    static function queue_texts($force = false) {
        $now = new DateTime('now', new DateTimeZone('Asia/Riyadh'));
        if (!$force && ((int) $now->format('G') < 9 || get_option('mwc_texts_day') === $now->format('Y-m-d'))) return 0;
        if (!$force) update_option('mwc_texts_day', $now->format('Y-m-d'), false);
        $cfg = self::tcfg(); $q = get_option(MWC_Social::Q, []); $q = is_array($q) ? $q : []; $k = 0;
        $fs = class_exists('MWC_Status') ? array_values(array_diff(MWC_Status::enabled(), [MWC_Status::VF])) : ['brand'];
        foreach (MWC_Social::chans() as $ci => $ch) {
            if (empty($ch['on']) || !in_array($ch['p'], self::TXT, true) || (isset($ch['texts']) && empty($ch['texts'])) || (strpos((string) ($ch['last']['msg'] ?? ''), 'HTTP 402') === 0 && ($ch['last']['at'] ?? 0) > time() - 86400)) continue;   // X من غير رصيد: محاولة واحدة في اليوم   // X من غير رصيد: ما نضيعش محاولات
            foreach (['text' => 'نص', 'headline' => 'مانشيت', 'slogan' => 'شعار', 'info' => 'معلومة', 'promo' => 'عرض'] as $fmt => $lbl) for ($i = 0; $i < (int) $cfg[$fmt]; $i++) {
                $topic = $fs ? $fs[(crc32($now->format('Ymd') . $ch['id'] . $fmt) + $i) % count($fs)] : 'brand';
                $q[] = ['ch' => $ch['id'], 'f' => 'texts', 'n' => $lbl, 'why' => $force ? 'manual' : 'daily', 'fmt' => $fmt, 'topic' => $topic]; $k++;
            }
        }
        update_option(MWC_Social::Q, $q, false);
        return $k;
    }
    const SLOGANS = ['أكسجين… نفَس جديد لمكيفك ❄️', 'برودة تدوم مع أكسجين 💨', 'مكيفك في أيدٍ أمينة مع أكسجين 🛡️', 'صيانة تحس بفرقها من أول ساعة ⚡', 'أكسجين — الاسم اللي بتثق فيه مكة وجدة 🏆', 'بردك علينا… وراحتك هدفنا ❄️', 'غرف تبريدك أمانة عندنا 🧊', 'خبرة • ضمان • سرعة — هذه أكسجين ✅', 'من أول مكالمة لحد ما يبرد… أكسجين معاك 📞', 'صيفك أبرد مع أكسجين ☀️❄️'];
    const FACTS = [
        '💡 تنظيف فلتر المكيف كل أسبوعين بيوفّر في الكهرباء وبيطوّل عمر الكمبروسر.', '💡 درجة 24 هي الأنسب للتبريد والتوفير في نفس الوقت.',
        '💡 الفريون ما بيخلصش لوحده — لو نقص يبقى فيه تسريب لازم يتصلح الأول.', '💡 في مكة وجدة الغبار عالي: المكيف محتاج غسيل كل 3 لـ 6 شهور.',
        '💡 تنقيط المية من المكيف غالبًا سببه انسداد التصريف أو فلتر وسخ.', '💡 الصوت العالي في الوحدة الخارجية علامة إن المروحة أو الكمبروسر محتاجين فحص.',
        '🧊 غرف التجميد بتشتغل على حوالي 18- درجة، وأي ارتفاع بيأثر على البضاعة.', '🧊 غرف تبريد الخضار والفاكهة بتحتاج حرارة بين 2 و8 درجات تقريبًا.',
        '🧊 الثلج على المبخر في غرفة التبريد معناه مشكلة في الإذابة أو الباب أو الفريون.', '🧊 صيانة غرف التبريد الدورية بتحمي من خسارة البضاعة وقت الحر.',
    ];
    static function compose($platform, $topic, $fmt) {
        $fd = MWC_Status::feed(new WP_REST_Request()); $fb = $fd['captions'][$topic] ?? 'أكسجين للصيانة — مكة وجدة';
        if ($fmt === 'promo') {
            $pl = MWC_PostLib::promo_line(gmdate('Ymd') . $platform . wp_rand(1, 999)); if ($pl === '') $pl = '📣 ' . MWC_PostLib::details('brand', gmdate('Ymd'))['offer'];
            $lo = MWC_PostLib::locale(gmdate('Ymd') . 'pr');
            $tags = array_slice(array_values(array_unique(array_merge(['#الحق_العرض', '#عروض_مكة', '#عروض_جدة'], [$lo['tags'][0]]))), 0, $platform === 'x' ? 2 : 5);
            return mb_substr($pl . "\n📞 احجز الآن: " . implode(' — ', MWC_PostLib::PHONES) . "\n" . implode(' ', $tags), 0, $platform === 'x' ? 280 : 1500);
        }
        if ($fmt === 'slogan' || $fmt === 'info') {
            $h = crc32(gmdate('Ymd') . $platform . $fmt . wp_rand(1, 999)); $L = $fmt === 'slogan' ? self::SLOGANS : self::FACTS;
            $lo = MWC_PostLib::locale(gmdate('Ymd') . $fmt);
            $tags = array_slice(array_values(array_unique(array_merge(MWC_PostLib::hashtags($platform, $fmt === 'info' ? (strpos($L[$h % count($L)], '🧊') === 0 ? 'cold-maint' : 'tips-general') : 'brand', gmdate('Ymd') . $fmt), [$lo['tags'][0], $lo['tags'][2]]))), 0, $platform === 'x' ? 3 : 7);
            $txt = $L[$h % count($L)] . ($fmt === 'slogan' ? "\n" . MWC_PostLib::details('brand', gmdate('Ymd') . 'sl')['offer'] : '') . "\n📞 " . implode(' — ', MWC_PostLib::PHONES) . "\n" . implode(' ', $tags);
            return mb_substr($txt, 0, $platform === 'x' ? 280 : 1500);
        }
        if ($fmt === 'text') return MWC_PostLib::compose($platform, $topic, 'text-' . wp_rand(1, 99999), '', $fb, $platform . '|text|' . $topic);
        // مانشيت: سطر عريض قصير + عرض + الرقمين + هاشتاجات قليلة
        $t = MWC_PostLib::text_for($topic, $fb, $platform . '|hl|' . $topic);
        $t = trim(preg_replace('~https?://\S+~u', '', preg_replace('~(?:\+?966|0)5\d(?:[\s-]?\d){7}~u', MWC_PostLib::PHONES[0], $t)));
        $line = preg_split('~(?<=[.!؟?\n])~u', $t)[0] ?? $t; $line = mb_substr(trim($line), 0, 110);
        $d = MWC_PostLib::details($topic, gmdate('Ymd') . $platform . 'hl');
        $tags = array_slice(MWC_PostLib::hashtags($platform, $topic, gmdate('Ymd') . 'hl'), 0, $platform === 'x' ? 2 : 4);
        $txt = '🔥 ' . $line . "\n" . $d['offer'] . "\n📞 " . implode(' — ', MWC_PostLib::PHONES) . ($tags ? "\n" . implode(' ', $tags) : '');
        return mb_substr($txt, 0, $platform === 'x' ? 280 : 1500);
    }
    /** بيرجّع رقم البوست، أو false لو المنصة مالهاش بوست نص */
    static function text_post(&$ch, $it) {
        if (!in_array($ch['p'], self::TXT, true)) return false;
        $msg = self::compose($ch['p'], (string) ($it['topic'] ?? 'brand'), (string) $it['fmt']);
        if ($ch['p'] === 'facebook') { $r = MWC_Social::http('POST', MWC_Social::g($ch['ext'] . '/feed'), ['body' => ['message' => $msg, 'access_token' => $ch['auth']['token']]]); return $r['id'] ?? 'ok'; }
        if ($ch['p'] === 'x') {
            MWC_Social::x_fresh($ch);
            $t = MWC_Social::http('POST', 'https://api.x.com/2/tweets', ['headers' => ['Authorization' => 'Bearer ' . $ch['auth']['token'], 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['text' => $msg])]);
            return $t['data']['id'] ?? 'ok';
        }
        MWC_Social::th_fresh($ch); $g = 'https://graph.threads.net/v1.0/';
        $m = MWC_Social::http('POST', $g . $ch['ext'] . '/threads', ['body' => ['media_type' => 'TEXT', 'text' => mb_substr($msg, 0, 500), 'access_token' => $ch['auth']['token']]]);
        if (empty($m['id'])) throw new Exception('ثريدز ما رجعش رقم البوست');
        $p = MWC_Social::http('POST', $g . $ch['ext'] . '/threads_publish', ['body' => ['creation_id' => $m['id'], 'access_token' => $ch['auth']['token']]]);
        return $p['id'] ?? 'ok';
    }
}
add_action('rest_api_init', ['MWC_Recycle', 'routes']);
add_action('mwc_tick', ['MWC_Recycle', 'auto_ok'], 4);
add_action('mwc_tick', function () { if (class_exists('MWC_Social') && MWC_Social::chans()) MWC_Recycle::queue_texts(); }, 5);
