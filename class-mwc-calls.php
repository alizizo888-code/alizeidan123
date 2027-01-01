<?php
if (!defined('ABSPATH')) exit;
if (is_file(__DIR__ . '/class-mwc-money.php')) require_once __DIR__ . '/class-mwc-money.php';   // 💵 التحويلات من إشعارات البنك
if (is_file(__DIR__ . '/class-mwc-pay.php')) require_once __DIR__ . '/class-mwc-pay.php';   // 🧾 الإيصال + البنك + الطلب
if (is_file(__DIR__ . '/class-mwc-photos.php')) require_once __DIR__ . '/class-mwc-photos.php';   // 🖼️ صور التليفون
if (is_file(__DIR__ . '/class-mwc-phone.php')) require_once __DIR__ . '/class-mwc-phone.php'; if (is_file(__DIR__ . '/class-mwc-cc.php')) { require_once __DIR__ . '/class-mwc-cc.php'; require_once __DIR__ . '/class-mwc-sys.php'; require_once __DIR__ . '/class-mwc-deal.php'; require_once __DIR__ . '/class-mwc-cont.php'; } if (is_file(__DIR__ . '/class-mwc-ring.php')) require_once __DIR__ . '/class-mwc-ring.php';   // 🔔 الرن من زرار الموقع
// 📱 الوسيط والمساعد والتسجيلات
/**
 * 📞 سجل المكالمات (علي 2026-12-29): مكالمات الخطوط بتوصل من تطبيق «مكالمات أكسجين» (calls-app/) اللي على تليفونات الشغل،
 * وهنا بتتربط بالعميل (واتساب / «عميل رقم») وبالطلب وبالإعلان. الشاشة: /calls/ (page-calls.php).
 *  - الجهاز بيتربط بكود لمرة واحدة، والتوكن متخزن مشفّر (sha256). صاحب التليفون بيختار الشريحة، والشريحة «الشخصية» ما بتتبعتش أصلًا.
 *  - مفيش تسجيل صوت: الرقم والوقت والمدة والاتجاه واسم جهة الاتصال بس.
 *  - «شغل» = دليل (طلب، أو كلّمنا واتساب، أو حد علّم عليه بإيده). غير كده «محتاج تصنيف»، وما بيتعدّش شغل.
 *  - المصدر ليه درجة: sure من الواتساب/الطلب/بالإيد، likely = ضغطة اتصال واحدة على صفحة الإعلان قصاد مكالمة واحدة، maybe = أكتر من احتمال.
 *  - رقم تاني لنفس العميل: nums.main = الرقم الأساسي، والاتنين بيتعدّوا شخص واحد.
 *  - «شخصي»: مكالمات الرقم بتتمسح وما بتتسجلش تاني.
 */
class MWC_Calls {
    const APP = '3.9';   // نسخة التطبيق اللي على اللينك (Sync.VER)
    const DB = '1', BEFORE = 90, AFTER = 15;
    const KINDS = ['work' => 'شغل', 'other' => 'مش شغل', 'staff' => 'من الفريق', 'private' => 'شخصي'];
    const SRCS = ['إعلان ممول', 'خرائط جوجل', 'مقالات وبحث جوجل', 'تيك توك', 'سناب شات', 'فيسبوك وإنستجرام', 'حراج', 'ترشيح من عميل', 'عميل قديم', 'ترويج واتساب'];
    const TOOLS = [
        'calls_report' => 'مكالمات التليفون (مش واتساب): كام مكالمة جات، كام منها شغل، الأرقام، جم منين، ومين فايت ما اترجعش عليه. لأسئلة «كام واحد اتصل / مين رن عليا / هات أرقام المتصلين». kind اختياري: work أو ask (محتاج تصنيف) أو back (فايتة). {"from":"YYYY-MM-DD","to":"YYYY-MM-DD","kind":"","phone":""}',
        'call_tag' => 'يسجّل عن رقم اتصل: شغل/مش شغل، كان بيتكلم عن إيه، اسمه، أو إنه رقم تاني لعميل موجود (same_as = جوال العميل أو «عميل 12»)، أو رقم طلبه. {"phone":"","kind":"work|other|staff","topic":"","name":"","same_as":"","order":""}',
    ];

    static function t($n) { return MWC_Store::t($n); }
    static function install() {
        if (get_option('mwc_calls_db') === self::DB) return; global $wpdb; $c = $wpdb->get_charset_collate();
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t('call_devs') . " (id INT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(80) NOT NULL DEFAULT '', model VARCHAR(80) NOT NULL DEFAULT '', hash CHAR(64) NOT NULL, ver VARCHAR(12) NOT NULL DEFAULT '',
            sims VARCHAR(500) NOT NULL DEFAULT '', active TINYINT(1) NOT NULL DEFAULT 1, created INT UNSIGNED NOT NULL DEFAULT 0, seen INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (id), UNIQUE KEY hash (hash)) $c");
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t('calls') . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, dev INT UNSIGNED NOT NULL, account_id BIGINT UNSIGNED NOT NULL DEFAULT 0, tail VARCHAR(20) NOT NULL DEFAULT '', phone VARCHAR(32) NOT NULL DEFAULT '',
            dir VARCHAR(8) NOT NULL DEFAULT 'in', ts INT UNSIGNED NOT NULL, ms BIGINT UNSIGNED NOT NULL, dur INT UNSIGNED NOT NULL DEFAULT 0, name VARCHAR(120) NOT NULL DEFAULT '', PRIMARY KEY (id), UNIQUE KEY one (dev, ms, tail), KEY ts (ts), KEY tail (tail)) $c");
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t('call_nums') . " (tail VARCHAR(20) NOT NULL, main VARCHAR(20) NOT NULL DEFAULT '', kind VARCHAR(8) NOT NULL DEFAULT '', name VARCHAR(120) NOT NULL DEFAULT '', topic VARCHAR(500) NOT NULL DEFAULT '', src VARCHAR(80) NOT NULL DEFAULT '',
            ord VARCHAR(20) NOT NULL DEFAULT '', who VARCHAR(80) NOT NULL DEFAULT '', updated INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (tail), KEY main (main)) $c");
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t('call_clicks') . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ts INT UNSIGNED NOT NULL, sid VARCHAR(24) NOT NULL DEFAULT '', land VARCHAR(12) NOT NULL DEFAULT '', ad TINYINT(1) NOT NULL DEFAULT 0, camp VARCHAR(60) NOT NULL DEFAULT '', PRIMARY KEY (id), KEY ts (ts)) $c");
        if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t('call_clicks') . "'")) update_option('mwc_calls_db', self::DB);
    }

    /* ---------------- أدوات ---------------- */
    static function digits($s) { return preg_replace('/\D/', '', strtr((string) $s, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])); }
    /** سعودي = آخر 9 أرقام. دولي (مصر مثلًا) = الرقم كامل بكود الدولة، عشان ما يتلخبطش مع رقم سعودي. القصير زي ما هو، والمخفي فاضي */
    static function key($p) { $d = preg_replace('/^00/', '', self::digits($p)); if (preg_match('/^9660?(\d{9})$/', $d, $m)) return $m[1]; return strlen($d) >= 11 && $d[0] !== '0' ? $d : (strlen($d) >= 9 ? substr($d, -9) : $d); }
    static function s($v, $n) { return mb_substr(trim(sanitize_text_field((string) $v)), 0, $n); }
    static function local($p) { $k = self::key($p); return preg_match('/^[15]\d{8}$/', $k) ? '0' . $k : (strlen($k) > 9 ? '+' . $k : $k); }
    static function intl($p) { $k = self::key($p); return preg_match('/^[15]\d{8}$/', $k) ? '966' . $k : (strlen($k) > 9 ? $k : ''); }
    static function lines() {
        $o = []; foreach (MWC_Store::accounts() as $a) if (!empty($a['active']) && self::key($a['phone']) !== '' && (!class_exists('MWC_WS') || MWC_WS::mine($a['id']))) {
            $n = class_exists('MWC_Line') ? MWC_Line::no($a['id']) : 0; $o[(int) $a['id']] = ($n ? "واتس $n · " : '') . self::local($a['phone']); }
        return $o;
    }
    static function nums($tails) {
        global $wpdb; $tails = array_values(array_unique(array_filter(array_map('strval', $tails), 'strlen'))); $o = [];
        foreach (array_chunk($tails, 400) as $T) foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('call_nums') . ' WHERE tail IN (' . implode(',', array_fill(0, count($T), '%s')) . ')', ...$T), ARRAY_A) ?: [] as $r) $o[$r['tail']] = $r;
        return $o;
    }
    static function put($tail, $f) {
        global $wpdb; $f += ['who' => self::$who ?: MWC_Rest::who(), 'updated' => time()]; $f['who'] = mb_substr($f['who'], 0, 80);
        if ($wpdb->get_var($wpdb->prepare('SELECT tail FROM ' . self::t('call_nums') . ' WHERE tail=%s', $tail)) !== null) $wpdb->update(self::t('call_nums'), $f, ['tail' => $tail]); else $wpdb->insert(self::t('call_nums'), $f + ['tail' => $tail]);
    }
    static $who = '';

    /* ---------------- ربط التليفون ---------------- */
    static function rest_code($b) {
        if (!MWC_Users::is_owner()) throw new Exception('ربط التليفونات للمالك بس'); self::install(); $n = self::s($b['name'] ?? '', 80); if ($n === '') throw new Exception('اكتب اسم للتليفون (مثلًا: تليفون العمليات)');
        $c = (string) random_int(10000000, 99999999); set_transient('mwc_callpair_' . $c, $n, 15 * MINUTE_IN_SECONDS); return ['code' => $c, 'min' => 15];
    }
    static function pair($b) {
        $k = 'mwc_callfail_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? 'x')); $f = (int) get_transient($k); if ($f >= 8) throw new Exception('محاولات كتير، جرّب بعد ربع ساعة', 429);
        $c = self::digits($b['code'] ?? ''); $n = strlen($c) === 8 ? get_transient('mwc_callpair_' . $c) : false;
        if (!$n) { set_transient($k, $f + 1, 15 * MINUTE_IN_SECONDS); throw new Exception('الكود غلط أو انتهى. طلّع كود جديد من صفحة سجل المكالمات', 403); }
        delete_transient('mwc_callpair_' . $c); self::install(); global $wpdb; $t = bin2hex(random_bytes(32));
        $wpdb->insert(self::t('call_devs'), ['name' => $n, 'model' => self::s($b['model'] ?? '', 80), 'hash' => hash('sha256', $t), 'created' => time(), 'seen' => time(), 'ver' => self::s($b['ver'] ?? '', 12)]);
        MWC_Store::log('calls', 'تليفون جديد اتربط بسجل المكالمات: ' . $n, 'النظام'); return ['token' => $t, 'name' => $n, 'lines' => self::line_list()];
    }
    static function line_list() { $o = []; foreach (self::lines() as $i => $l) $o[] = ['id' => $i, 'label' => $l]; return $o; }
    static function dev($req) {
        $t = (string) $req->get_header('x_call_token'); if (!preg_match('/^[a-f0-9]{64}$/', $t) || get_option('mwc_calls_db') !== self::DB) return null; global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t('call_devs') . ' WHERE hash=%s AND active=1', hash('sha256', $t)), ARRAY_A);
    }

    /* ---------------- استقبال المكالمات ---------------- */
    const DIR = [1 => 'in', 2 => 'out', 3 => 'miss', 5 => 'miss', 6 => 'miss', 7 => 'in'];   // 5 مرفوضة و6 محظورة = ما اترديش عليها
    /** تليفون عليه نسخة قديمة: إشعار واحد للمالك فيه لينك النسخة الجديدة */
    /** من 3.7 التطبيق بينزّل التحديث ويثبّته من جواه */
    static function self_up($v) { return version_compare((string) $v, '3.7', '>='); }
    /** مرة مع كل نسخة: ملف التحديث بينزل سليم من بره؟ والتليفونات على أنهي نسخة؟ */
    static function app_check() { if (get_option('mwc_app_chk') === MWCA_VER) return; update_option('mwc_app_chk', MWCA_VER, false); $a = self::app_ver(); $r = wp_remote_get(home_url('/calls/app-' . self::APP . '.apk'), ['timeout' => 20, 'redirection' => 0]); $v = wp_remote_post(home_url('/wp-json/mwc/v1/calls/app_ver'), ['timeout' => 20, 'headers' => ['Content-Type' => 'application/json'], 'body' => '{}']); $b = is_wp_error($r) ? '' : wp_remote_retrieve_body($r); $d = is_wp_error($v) ? [] : (array) json_decode(wp_remote_retrieve_body($v), true); global $wpdb; error_log('[calls] التحديث ' . self::APP . ': الملف ' . (hash('sha256', $b) === $a['sha'] && ($d['sha'] ?? '') === $a['sha'] && ($d['app'] ?? '') === self::APP ? 'سليم' : 'مش مطابق (' . strlen($b) . ')') . ' | التليفونات ' . wp_json_encode($wpdb->get_results('SELECT id,ver,seen FROM ' . self::t('call_devs') . ' WHERE active=1', ARRAY_A))); }
    static function app_ver() { $f = __DIR__ . '/calls-app.apk'; if (!is_file($f)) throw new Exception('ملف التطبيق مش موجود', 404); return ['app' => self::APP, 'size' => filesize($f), 'sha' => hash_file('sha256', $f)]; }
    /** المالك داس «حدّثه» في الموقع: التليفون بياخد الأمر مع أول سؤال منه، ويتعاد 3 مرات لو كان في مكالمة */
    static function up_ask($id) { global $wpdb; $v = (string) $wpdb->get_var($wpdb->prepare('SELECT ver FROM ' . self::t('call_devs') . ' WHERE id=%d AND active=1', $id)); if (!self::self_up($v)) throw new Exception('النسخة اللي عليه قديمة. حمّل آخر نسخة من التليفون نفسه المرة دي بس'); $o = (array) get_option('mwc_app_go', []); $o[$id] = ['v' => self::APP, 'n' => 0, 'at' => 0, 'exp' => time() + DAY_IN_SECONDS]; update_option('mwc_app_go', $o, false); }
    static function up_due($id, $v) { $o = (array) get_option('mwc_app_go', []); $g = $o[$id] ?? null; if (!$g) return 0; if ($g['n'] >= 3 || $g['exp'] < time() || version_compare((string) $v, self::APP, '>=')) { unset($o[$id]); update_option('mwc_app_go', $o, false); return 0; } if ($g['at'] > time() - 600) return 0; $o[$id]['n']++; $o[$id]['at'] = time(); update_option('mwc_app_go', $o, false); return 1; }
    static function old_app($v, $dev) { if ($v === '' || version_compare((string) $v, self::APP, '>=') || !class_exists('Mutqan_Store')) return; $k = 'mwc_app_told'; $o = (array) get_option($k, []); if (($o[$dev['id']] ?? '') === self::APP) return; $o[$dev['id']] = self::APP; update_option($k, $o, false); try { Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => '⬇️ حدّث تطبيق «' . $dev['name'] . '» لنسخة ' . self::APP, 'body' => 'عليه نسخة ' . self::s($v, 8) . '. ' . (self::self_up($v) ? 'افتح تطبيق أكسجين عليه ودوس «تحديث التطبيق».' : 'افتح الإشعار من التليفون نفسه ونزّل النسخة الجديدة. بعدها كل تحديث بزرار من جوه التطبيق.'), 'url' => home_url(self::self_up($v) ? '/calls/?devs=1' : '/calls/app-' . self::APP . '.apk'), 'sound' => 'bell', 'priority' => 'high', 'event' => 'app_update', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 7 * DAY_IN_SECONDS)], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[calls] ' . $e->getMessage()); } }
    static function push($b, $dev) {
        global $wpdb; $now = time(); $skew = $now - (int) floor((float) ($b['now'] ?? 0) / 1000); if (abs($skew) <= 30 || empty($b['now'])) $skew = 0; $L = self::lines(); $new = []; $miss = []; $n = 0;
        $C = array_slice((array) ($b['calls'] ?? []), 0, 200); $K = self::nums(array_map(function ($c) { return self::key($c['n'] ?? ''); }, $C));
        foreach ($C as $c) {
            $d = self::DIR[(int) ($c['k'] ?? 0)] ?? ''; $ms = (int) ($c['t'] ?? 0); $a = (int) ($c['line'] ?? 0); $ts = intdiv($ms, 1000) + $skew; $tail = self::key($c['n'] ?? '');
            if ($d === '' || !isset($L[$a]) || $ts < $now - 400 * DAY_IN_SECONDS || $ts > $now + 300 || ($K[$tail]['kind'] ?? '') === 'private') continue; $dur = max(0, min(86400, (int) ($c['d'] ?? 0)));
            $r = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . self::t('calls') . ' (dev, account_id, tail, phone, dir, ts, ms, dur, name) VALUES (%d,%d,%s,%s,%s,%d,%s,%d,%s)', $dev['id'], $a, $tail, self::s($c['n'] ?? '', 32), $d, $ts, (string) $ms, $dur, self::s($c['nm'] ?? '', 120)));
            if ($r) { $n++; if ($tail !== '' && $ts + $dur > $now - 900) $new[$tail] = ['ts' => $ts, 'dir' => $d]; if ($d === 'miss' && $tail !== '') $miss[$tail] = [$a, $ts]; }
        }
        if ($miss && class_exists('MWC_CC')) foreach ($miss as $t => $x) try { MWC_CC::missed((string) $t, $x[0], $x[1]); } catch (\Throwable $e) { error_log('[calls] ' . $e->getMessage()); }
        $wpdb->update(self::t('call_devs'), ['seen' => $now, 'ver' => self::s($b['ver'] ?? '', 12), 'sims' => self::s($b['sims'] ?? '', 500)], ['id' => $dev['id']]); if (!empty($b['odd']) && $b['odd'] !== '[]') update_option('mwc_call_odd', self::s($b['odd'], 300), false);
        self::old_app($b['ver'] ?? '', $dev); $cards = []; if ($new) { uasort($new, function ($x, $y) { return $y['ts'] <=> $x['ts']; }); $new = array_slice($new, 0, 3, true); $P = self::people(array_map('strval', array_keys($new)));
            foreach ($new as $t => $x) { $p = $P[$t]; if (in_array($p['kind'], ['staff', 'other'], true)) continue;
                $cards[] = ['n' => self::local($t), 'title' => ($x['dir'] === 'miss' ? 'مكالمة فايتة: ' : 'مكالمة: ') . $p['label'], 'text' => implode(' · ', array_filter([$p['basis'], $p['src'] !== '' ? 'جاي من ' . $p['src'] : '', $p['topic']])) ?: 'رقم جديد. المكالمة كانت عن إيه؟', 'ask' => $p['kind'] === '']; } }
        return ['ok' => true, 'app' => self::APP, 'saved' => $n, 'got' => count($C), 'lines' => self::line_list(), 'rec' => class_exists('MWC_Rec') ? MWC_Rec::cfg() : null, 'folders' => class_exists('MWC_Photos') ? MWC_Photos::folders() : [], 'cards' => $cards];
    }
    /** والتليفون بيرن: مين ده. من التليفون المربوط بس، وبحد في الساعة عشان ما يتحولش لأداة بحث */
    static function dev_who($b, $dev) {
        global $wpdb; self::install(); $t = self::key($b['n'] ?? ''); if (strlen($t) < 7) throw new Exception('رقم مخفي'); $k = 'mwc_who_' . $dev['id']; $c = (int) get_transient($k); if ($c >= 150) throw new Exception('استنى شوية'); set_transient($k, $c + 1, HOUR_IN_SECONDS);
        $p = self::people([$t], self::match_clicks(time() - 7 * DAY_IN_SECONDS, time()))[$t]; if ($p['kind'] === 'private') return ['ok' => true, 'title' => '', 'text' => '', 'known' => false];
        $L = $wpdb->get_row($wpdb->prepare('SELECT name, ts FROM ' . self::t('calls') . " WHERE tail=%s ORDER BY (name<>'') DESC, ts DESC LIMIT 1", $t), ARRAY_A); $o = $p['orders'][0] ?? null; $title = $p['label']; if ($p['name'] === '' && $L && $L['name'] !== '') $title = $L['name'];
        $x = array_filter([$p['ban'] ? 'ممنوع التعامل' : '', $o ? 'طلب ' . $o['no'] . ($o['service'] !== '' ? ': ' . $o['service'] : '') : $p['basis'], $p['src'] !== '' ? 'جاي من ' . $p['src'] : '', $p['topic'], $L ? 'آخر مكالمة ' . MWC_Store::riyadh('d/m H:i', (int) $L['ts']) : 'أول مرة يتصل']);
        return ['ok' => true, 'title' => $title, 'text' => implode(' · ', $x), 'known' => $p['name'] !== '' || $p['kind'] !== ''];
    }
    /** من إشعار التليفون: على رقم كلّم التليفون ده بس */
    static function dev_tag($b, $dev) {
        global $wpdb; $t = self::key($b['n'] ?? ''); if ($t === '' || !$wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::t('calls') . ' WHERE dev=%d AND tail=%s LIMIT 1', $dev['id'], $t))) throw new Exception('الرقم ده مش في مكالمات التليفون ده');
        self::$who = 'تليفون ' . $dev['name']; $f = []; if (in_array($b['kind'] ?? '', ['work', 'other'], true)) $f['kind'] = $b['kind']; if (isset($b['topic'])) $f['topic'] = $b['topic']; self::tag($t, $f); return ['ok' => true];
    }

    /* ---------------- ضغطة «اتصال» على صفحات الإعلان ---------------- */
    static function click($res, $h, $req) {
        try {
            if (strpos((string) $req->get_route(), '/mutqan/v1/adv') !== 0) return $res; $b = json_decode((string) $req->get_body(), true); if (!is_array($b) || ($b['type'] ?? '') !== 'call' || !class_exists('Mutqan_AdVisits')) return $res;
            $sid = substr(preg_replace('/[^a-z0-9]/i', '', (string) ($b['sid'] ?? '')), 0, 24); $land = strtolower((string) ($b['land'] ?? '')); $L = get_option(Mutqan_AdVisits::LOG, []); $v = is_array($L) ? ($L["$sid:$land"] ?? null) : null; if (!$v || !empty($v['bot'])) return $res;
            self::install(); global $wpdb; if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::t('call_clicks') . ' WHERE sid=%s AND ts>%d LIMIT 1', $sid, time() - 20))) return $res;   // ضغطتين ورا بعض
            $wpdb->insert(self::t('call_clicks'), ['ts' => time(), 'sid' => $sid, 'land' => $land, 'ad' => !empty($v['ad']) || ($v['ch'] ?? '') === 'ad' ? 1 : 0, 'camp' => mb_substr((string) ($v['camp'] ?? ''), 0, 60)]);
        } catch (\Throwable $e) { error_log('[mwc-calls] ' . $e->getMessage()); }
        return $res;
    }
    static function click_src($c) { $l = ['ac' => 'صفحة المكيفات', 'cold' => 'صفحة التبريد'][$c['land']] ?? $c['land']; return ($c['ad'] ? 'إعلان ممول' : 'زائر') . ' — ' . $l . ($c['camp'] !== '' ? ' (' . $c['camp'] . ')' : ''); }
    /** مكالمة ← ضغطة قبلها بلحظات. واحد لواحد = likely، غير كده = maybe */
    static function match_clicks($from, $to) {
        global $wpdb; $K = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('call_clicks') . ' WHERE ts BETWEEN %d AND %d ORDER BY ts', $from - self::BEFORE, $to + self::BEFORE), ARRAY_A) ?: []; if (!$K) return [];
        // نافذة الأرقام أوسع من الفترة المطلوبة عشان مكالمة على الحد ما تتحسبش «واحدة لوحدها» بالغلط
        $R = $wpdb->get_results($wpdb->prepare('SELECT tail, ts FROM ' . self::t('calls') . " WHERE dir<>'out' AND tail<>'' AND ts BETWEEN %d AND %d", $from - 2 * self::BEFORE, $to + 2 * self::BEFORE), ARRAY_A) ?: []; $byk = []; $byt = [];
        foreach ($K as $i => $k) foreach ($R as $r) if ((int) $r['ts'] >= (int) $k['ts'] - self::AFTER && (int) $r['ts'] <= (int) $k['ts'] + self::BEFORE) { $byk[$i][$r['tail']] = 1; $byt[$r['tail']][$i] = 1; }
        $o = []; foreach ($byt as $t => $I) { $i = array_key_last($I); $sids = array_unique(array_map(function ($x) use ($K) { return $K[$x]['sid']; }, array_keys($I))); $one = count($sids) === 1; foreach (array_keys($I) as $x) if (count($byk[$x]) > 1) $one = false; $o[$t] = ['src' => self::click_src($K[$i]), 'conf' => $one ? 'likely' : 'maybe']; }
        return $o;
    }

    /* ---------------- مين ده؟ ---------------- */
    static $ORD = null;
    static function orders() {
        if (self::$ORD !== null) return self::$ORD; $m = ['t' => [], 'n' => []]; if (!class_exists('Mutqan_Store')) return $m; global $wpdb;
        foreach ($wpdb->get_results('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' ORDER BY pk DESC LIMIT 3000", ARRAY_A) ?: [] as $d) {
            $o = json_decode((string) $d['data'], true); if (!is_array($o) || !empty($o['deleted'])) continue; $t = self::key($o['clientPhone'] ?? '');
            $x = ['id' => (string) $d['doc_id'], 'paid' => ($o['paymentStatus'] ?? '') === 'paid', 'bm' => is_array($o['bankMatch'] ?? null) ? $o['bankMatch'] : null, 'no' => (string) ($o['number'] ?? ''), 'tail' => $t, 'at' => (int) strtotime((string) ($o['createdAt'] ?? '')), 'name' => (string) ($o['clientName'] ?? ''), 'service' => mb_substr((string) ($o['service'] ?? ''), 0, 90), 'status' => (string) ($o['status'] ?? ''), 'price' => self::price($o), 'src' => self::order_src($o)];
            if ($x['no'] !== '') $m['n'][$x['no']] = $x; if ($t !== '') $m['t'][$t][] = $x;
        }
        return self::$ORD = $m;
    }
    /** نفس ترتيب Mutqan_Ops::amount وorderAmount في التطبيق */
    static function price($o) { foreach ([$o['price'] ?? null, $o['agreedPrice'] ?? null, $o['priceQuote']['total'] ?? null, $o['acQuote']['total'] ?? null] as $v) if (is_numeric($v) && (float) $v > 0) return (float) $v; return 0.0; }
    static function order_src($o) {
        if (!class_exists('Mutqan_Rest') || !method_exists('Mutqan_Rest', 'source_kind_text')) return ''; try { $s = Mutqan_Rest::source_kind_text($o); } catch (\Throwable $e) { return ''; }
        if (!preg_match('/جاي (?:من|عن طريق)\s+(.+)$/u', $s, $m) || $m[1] === 'واتساب') return ''; return trim($m[1]);   // «واتساب» و«يدوي» مش مصدر
    }
    /** مصدر المركز بكلام واحد؛ «واتساب مباشر» يعني مش معروف */
    static function wa_src($s) { $s = trim((string) $s); if ($s === '' || strpos($s, 'واتساب مباشر') === 0) return ''; return strpos($s, 'حملة') === 0 ? 'ترويج واتساب' : mb_substr($s, 0, 90); }
    static function bucket($s) {
        foreach (['/إعلان ممول|إعلان/u' => 'إعلان ممول', '/خرائط/u' => 'خرائط جوجل', '/ترويج/u' => 'ترويج واتساب', '/بحث|مقال|مدونة|شبكة/u' => 'مقالات وبحث جوجل', '/تيك/u' => 'تيك توك', '/سناب/u' => 'سناب شات', '/فيس|إنستا|انستا/u' => 'فيسبوك وإنستجرام', '/حراج/u' => 'حراج', '/زائر|موقع|مباشر/u' => 'الموقع مباشرة'] as $r => $b) if (preg_match($r, $s)) return $b;
        return $s === '' ? 'مش معروف' : $s;
    }
    static function group($p) { return $p['conf'] === 'maybe' ? 'احتمال مش مؤكد' : self::bucket($p['src']); }
    static function people($tails, $clicks = []) {
        global $wpdb; $tails = array_values(array_unique(array_map('strval', $tails))); $N = self::nums($tails); $main = []; foreach ($tails as $t) $main[$t] = ($N[$t]['main'] ?? '') !== '' ? $N[$t]['main'] : $t;
        $all = array_values(array_unique(array_merge($tails, array_values($main)))); $N += self::nums(array_values($main)); $K = []; $O = self::orders(); $ours = class_exists('MWC_Num') ? MWC_Num::ours() : []; $num = class_exists('MWC_Num') && get_option('mwc_num_db');
        foreach (array_chunk(array_filter($all, function ($t) { return strlen($t) >= 9; }), 300) as $T) { $in = []; foreach ($T as $t) { if (strlen($t) === 9) $in[] = "'966" . esc_sql($t) . "'"; $in[] = "'" . esc_sql($t) . "'"; }
            foreach ($wpdb->get_results('SELECT k.id, k.wa_id, k.name, k.push_name, k.source, MAX(c.last_in_ts) lin' . ($num ? ', n.no, n.skip_no, n.flags' : ', NULL no, 0 skip_no, \'\' flags') . ' FROM ' . self::t('contacts') . ' k LEFT JOIN ' . self::t('chats') . ' c ON c.contact_id=k.id' . ($num ? ' LEFT JOIN ' . self::t('num') . ' n ON n.contact_id=k.id' : '') . ' WHERE k.wa_id IN (' . implode(',', $in) . ') GROUP BY k.id', ARRAY_A) ?: [] as $r) $K[self::key($r['wa_id'])] = $r; }
        $D = []; foreach (array_chunk(array_filter($all, function ($t) use ($K) { return strlen($t) >= 9 && empty($K[$t]['name']); }), 300) as $T) { $in = []; foreach ($T as $t) $in[] = $wpdb->prepare('%s', strlen($t) === 9 ? '966' . $t : $t); foreach ($wpdb->get_results('SELECT phone, name, category, city FROM ' . self::t('leads') . ' WHERE phone IN (' . implode(',', $in) . ')', ARRAY_A) ?: [] as $r) $D[self::key($r['phone'])] = $r; }   // دليل المحلات اللي اتسحب من الخرائط
        $o = [];
        foreach ($tails as $t) {
            $m = $main[$t]; $a = $N[$t] ?? []; $b = $N[$m] ?? []; $k = $K[$m] ?? ($K[$t] ?? null); $g = function ($f) use ($a, $b) { return (string) (($b[$f] ?? '') !== '' ? $b[$f] : ($a[$f] ?? '')); };
            $ord = $O['t'][$m] ?? []; if ($m !== $t) $ord = array_merge($ord, $O['t'][$t] ?? []); if (($x = $g('ord')) !== '' && isset($O['n'][$x]) && !in_array($x, array_column($ord, 'no'), true)) array_unshift($ord, $O['n'][$x]);
            $kind = $g('kind'); $basis = $kind !== '' ? 'متعلّم بالإيد: ' . (self::KINDS[$kind] ?? $kind) : ''; $wrote = $k && (int) $k['lin'] > 0 && empty($k['skip_no']);
            if ($kind === '') { if (isset($ours[$m]) || isset($ours[$t])) { $kind = 'staff'; $basis = 'رقم من أرقامنا'; } elseif ($ord) { $kind = 'work'; $basis = 'ليه طلب ' . $ord[0]['no']; } elseif ($wrote) { $kind = 'work'; $basis = 'كلّمنا واتساب'; } }
            $nm = $g('name'); if ($nm === '' && $k) $nm = trim((string) ($k['name'] ?: $k['push_name'])); if ($nm === '' && $ord) $nm = $ord[0]['name']; $d = $D[$m] ?? ($D[$t] ?? null); if ($d && trim($d['name']) !== '') { if ($nm === '') $nm = trim($d['name']); if ($basis === '') $basis = 'من دليل الخرائط' . (($x = implode('، ', array_filter([trim($d['category']), trim($d['city'])]))) !== '' ? ': ' . $x : ''); } $no = $k ? (int) $k['no'] : 0;
            $src = $g('src'); $conf = $src !== '' ? 'sure' : ''; if ($src === '') foreach (array_reverse($ord) as $x) if ($x['src'] !== '') { $src = $x['src']; $conf = 'sure'; break; } if ($src === '' && $k && ($src = self::wa_src($k['source'])) !== '') $conf = 'sure'; if ($src === '' && ($c = $clicks[$t] ?? ($clicks[$m] ?? null))) { $src = $c['src']; $conf = $c['conf']; }
            $ph = self::local($m); $o[$t] = ['id' => $m, 'phone' => $ph, 'no' => $no, 'name' => $nm, 'label' => ($no ? 'عميل ' . $no . ($nm !== '' ? ' · ' . $nm : '') : ($nm !== '' ? $nm : ($ph !== '' ? $ph : 'رقم مخفي'))), 'kind' => $kind, 'basis' => $basis, 'manual' => $g('kind') !== '', 'topic' => $g('topic'), 'src' => $src, 'conf' => $conf, 'ban' => $k && strpos((string) $k['flags'], 'ban') !== false, 'orders' => array_slice($ord, 0, 5), 'wa' => $k && (int) $k['lin'] > 0];
        }
        return $o;
    }

    /* ---------------- التقرير ---------------- */
    static function day($s, $end = false) { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $s)) return 0; try { return (new DateTime($s . ($end ? ' 23:59:59' : ' 00:00:00'), new DateTimeZone('Asia/Riyadh')))->getTimestamp(); } catch (\Throwable $e) { return 0; } }
    static function span($b) { $today = MWC_Store::riyadh('Y-m-d'); $from = self::day($b['from'] ?? '') ?: self::day($today); $to = self::day($b['to'] ?? '', true) ?: self::day($today, true); if ($to < $from) [$from, $to] = [self::day(MWC_Store::riyadh('Y-m-d', $to)), self::day(MWC_Store::riyadh('Y-m-d', $from), true)]; if ($to - $from > 190 * DAY_IN_SECONDS) $from = $to - 190 * DAY_IN_SECONDS + 1; return [$from, $to]; }
    static function report($b) {
        global $wpdb; self::install(); [$from, $to] = self::span($b);
        $al = MWC_Users::allowed_accounts(); $L = self::lines(); $ids = array_keys($L); if ($al !== null) $ids = array_values(array_intersect($ids, $al)); if ($x = (int) ($b['line'] ?? 0)) $ids = array_values(array_intersect($ids, [$x])); $in = $ids ? implode(',', array_map('intval', $ids)) : '0';
        $R = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('calls') . " WHERE account_id IN ($in) AND ts BETWEEN %d AND %d ORDER BY ts DESC LIMIT 20000", $from, $to), ARRAY_A) ?: [];
        $clk = self::match_clicks($from, $to); $W = self::people(array_column($R, 'tail'), $clk); $P = []; $tot = ['in' => 0, 'miss' => 0, 'out' => 0, 'hidden' => 0, 'talk' => 0, 'work_calls' => 0]; $days = []; $byl = [];
        foreach ($R as $r) {
            $t = $r['tail']; $rec = $r['dir'] !== 'out'; if ($rec) $tot['in']++; if ($r['dir'] === 'miss') $tot['miss']++; if (!$rec) $tot['out']++; if ($r['dir'] === 'in') $tot['talk'] += (int) $r['dur']; if ($t === '') { $tot['hidden']++; continue; }
            $w = $W[$t]; $i = $w['id']; if (!isset($P[$i])) $P[$i] = $w + ['nums' => [], 'in' => 0, 'miss' => 0, 'out' => 0, 'last' => (int) $r['ts'], 'first' => 0, 'last_in' => 0, 'last_ok' => 0, 'lines' => [], 'saved' => '']; $p = &$P[$i];
            if ($p['src'] === '' && $w['src'] !== '') { $p['src'] = $w['src']; $p['conf'] = $w['conf']; } $p['nums'][self::local($r['phone']) ?: $t] = 1; $p['lines'][$L[(int) $r['account_id']] ?? ''] = 1; if ($p['saved'] === '') $p['saved'] = $r['name'];
            if ($rec) { $p['in']++; $p['first'] = (int) $r['ts']; if (!$p['last_in']) $p['last_in'] = (int) $r['ts']; } if ($r['dir'] === 'miss') $p['miss']++; if (!$rec) $p['out']++; if (!$p['last_ok'] && ($r['dir'] === 'in' || !$rec)) $p['last_ok'] = (int) $r['ts'];
            if ($rec && $w['kind'] !== 'staff') { $d = MWC_Store::riyadh('Y-m-d', (int) $r['ts']); $days[$d] = ($days[$d] ?? ['all' => 0, 'work' => 0]); $days[$d]['all']++; if ($w['kind'] === 'work') { $days[$d]['work']++; $tot['work_calls']++; $l = $L[(int) $r['account_id']] ?? '—'; $byl[$l] = ($byl[$l] ?? 0) + 1; } } unset($p);
        }
        $okm = []; foreach ($wpdb->get_results($wpdb->prepare('SELECT tail, MAX(ts) m FROM ' . self::t('calls') . " WHERE dir<>'miss' AND ts>=%d GROUP BY tail", $from), ARRAY_A) ?: [] as $x) { $i = $W[$x['tail']]['id'] ?? $x['tail']; $okm[$i] = max($okm[$i] ?? 0, (int) $x['m']); }   // رجعنا عليه بعد الفترة = خلاص
        $n = ['people' => 0, 'work' => 0, 'ask' => 0, 'back' => 0, 'ordered' => 0]; $src = []; $ad = ['sure' => 0, 'likely' => 0, 'maybe' => 0]; $list = [];
        foreach ($P as $p) {
            if ($p['name'] === '' && $p['saved'] !== '' && !$p['no']) $p['label'] = $p['saved']; $p['nums'] = array_map('strval', array_keys($p['nums'])); $p['lines'] = array_keys($p['lines']); $p['back'] = $p['last_in'] > 0 && max($p['last_ok'], $okm[$p['id']] ?? 0) < $p['last_in'] && !in_array($p['kind'], ['staff', 'other'], true) && !$p['ban'];
            $p['ordered'] = ''; if ($p['in']) foreach ($p['orders'] as $o) if ($o['at'] >= $p['first']) $p['ordered'] = $o['no'];
            if ($p['in'] && $p['kind'] !== 'staff') { $n['people']++; if ($p['kind'] === 'work') { $n['work']++; $s = self::group($p); $src[$s] = ($src[$s] ?? 0) + 1; } if ($p['kind'] === '') $n['ask']++; if ($p['back']) $n['back']++; if ($p['ordered'] !== '') $n['ordered']++; if ($p['kind'] !== 'other' && self::bucket($p['src']) === 'إعلان ممول') $ad[$p['conf']]++; }
            unset($p['first'], $p['last_in'], $p['last_ok']); $list[] = $p;
        }
        // نفس الفترة على الواتساب: كام واحد كتبلنا، ومين فيهم اتصل كمان
        $wt = array_filter(array_map([__CLASS__, 'key'], $wpdb->get_col($wpdb->prepare('SELECT DISTINCT k.wa_id FROM ' . self::t('messages') . ' m JOIN ' . self::t('chats') . ' c ON c.id=m.chat_id JOIN ' . self::t('contacts') . " k ON k.id=c.contact_id WHERE m.direction='in' AND c.account_id IN ($in) AND k.wa_id NOT LIKE 'lid:%%' AND m.ts BETWEEN %d AND %d", $from, $to)) ?: []));
        $wm = self::nums($wt); $our = class_exists('MWC_Num') ? MWC_Num::ours() : []; $wi = []; foreach ($wt as $x) if (!isset($our[$x])) $wi[($wm[$x]['main'] ?? '') ?: $x] = 1; $n['wa'] = count($wi); $n['both'] = count(array_filter(array_keys($wi), function ($x) use ($P) { return !empty($P[$x]['in']); }));
        arsort($src); ksort($days); $clicks = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . self::t('call_clicks') . ' WHERE ad=1 AND ts BETWEEN %d AND %d', $from, $to));
        return ['from' => MWC_Store::riyadh('Y-m-d', $from), 'to' => MWC_Store::riyadh('Y-m-d', $to), 'calls' => $tot, 'n' => $n, 'src' => $src, 'ad' => $ad + ['clicks' => $clicks, 'cost' => self::cost($from, $to)], 'days' => $days, 'by_line' => $byl, 'lines' => self::line_list(), 'cut' => count($R) >= 20000, 'people' => $list];
    }
    /** صرف الإعلان زي ما علي كتبه في «زوار الإعلانات» */
    static function cost($from, $to) { if (!class_exists('Mutqan_AdVisits')) return 0; $a = MWC_Store::riyadh('Y-m-d', $from); $z = MWC_Store::riyadh('Y-m-d', $to); $c = 0; foreach ((array) get_option(Mutqan_AdVisits::SPEND, []) as $L) foreach ((array) $L as $d => $x) if ($d >= $a && $d <= $z) $c += (float) ($x['cost'] ?? 0); return round($c, 2); }

    static function rest_list($b) {
        if (!MWC_Users::can('chat_view')) throw new Exception('مالكش صلاحية'); $r = self::report($b); $all = $r['people']; $f = (string) ($b['f'] ?? ''); $q = trim((string) ($b['q'] ?? '')); $qd = ltrim(self::digits($q), '0');
        $r['people'] = array_values(array_filter($all, function ($p) use ($f, $q, $qd) {
            if ($f === 'work' && !($p['kind'] === 'work' && $p['in'])) return false; if ($f === 'ask' && !($p['kind'] === '' && $p['in'])) return false; if ($f === 'back' && !$p['back']) return false; if ($f === 'ordered' && $p['ordered'] === '') return false; if ($f === 'other' && !in_array($p['kind'], ['other', 'staff'], true)) return false;
            if (strpos($f, 'src:') === 0 && !($p['kind'] === 'work' && $p['in'] && self::group($p) === substr($f, 4))) return false;
            return $q === '' || mb_stripos($p['label'] . ' ' . $p['topic'] . ' ' . $p['saved'], $q) !== false || (strlen($qd) >= 3 && strpos(implode(' ', $p['nums']) . ' ' . $p['phone'], $qd) !== false); }));
        $r['shown'] = count($r['people']); $r['people'] = array_slice($r['people'], 0, 300); foreach ($r['people'] as &$p) $p['at'] = MWC_Store::riyadh('d/m H:i', $p['last']); unset($p);
        return $r + ['owner' => MWC_Users::is_owner(), 'cc' => class_exists('MWC_CC') && MWC_CC::can('view'), 'edit' => MWC_Users::can('contacts_edit'), 'srcs' => self::SRCS, 'kinds' => self::KINDS];
    }
    /** كارت الرقم: كل مكالماته ومحادثته وطلباته */
    static function rest_one($b) {
        global $wpdb; if (!MWC_Users::can('chat_view')) throw new Exception('مالكش صلاحية'); $t = self::key($b['id'] ?? ''); if ($t === '') throw new Exception('رقم مخفي'); $p = self::people([$t], self::match_clicks(time() - 60 * DAY_IN_SECONDS, time()))[$t]; $m = $p['id'];
        $T = array_unique(array_merge([$m], $wpdb->get_col($wpdb->prepare('SELECT tail FROM ' . self::t('call_nums') . ' WHERE main=%s', $m)) ?: [])); $al = MWC_Users::allowed_accounts(); $L = self::lines(); $ids = $al === null ? array_keys($L) : array_intersect(array_keys($L), $al);
        $R = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('calls') . ' WHERE tail IN (' . implode(',', array_fill(0, count($T), '%s')) . ') AND account_id IN (' . ($ids ? implode(',', array_map('intval', $ids)) : '0') . ') ORDER BY ts DESC LIMIT 60', ...array_values($T)), ARRAY_A) ?: []; if (!$R) throw new Exception('مفيش مكالمات للرقم ده على خطوطك');
        $p['nums'] = array_map([__CLASS__, 'local'], array_values($T)); $p['calls'] = array_map(function ($r) use ($L) { return ['at' => MWC_Store::riyadh('d/m/Y H:i', (int) $r['ts']), 'dir' => $r['dir'], 'dur' => (int) $r['dur'], 'line' => $L[(int) $r['account_id']] ?? '', 'phone' => self::local($r['phone']), 'name' => $r['name']]; }, $R);
        $c = class_exists('MWC_Line') ? MWC_Line::chat_for($m) : null; if ($c && ($al === null || in_array((int) $c['account_id'], $al, true))) $p['chat'] = (int) $c['id']; $p['intl'] = self::intl($m); $p['money'] = class_exists('MWC_Money') ? MWC_Money::of(array_values(array_map('strval', $T))) : []; return $p;
    }
    static function find($x) {   // جوال، أو «عميل 12»
        $x = trim((string) $x); if (preg_match('/^(?:عميل\s*(?:رقم)?\s*#?|#)\s*([\d٠-٩]{1,7})$/u', $x, $m)) { global $wpdb; $w = $wpdb->get_var($wpdb->prepare('SELECT k.wa_id FROM ' . self::t('num') . ' n JOIN ' . self::t('contacts') . ' k ON k.id=n.contact_id WHERE n.no=%d', self::digits($m[1]))); if (!$w || strpos($w, 'lid:') === 0) throw new Exception('مفيش عميل بالرقم ده، أو جواله مخفي'); return self::key($w); }
        $t = self::key($x); if (strlen($t) < 9) throw new Exception('اكتب جوال العميل كامل، أو «عميل 12»'); return $t;
    }
    static function tag($t, $b) {
        global $wpdb; self::install(); if ($t === '') throw new Exception('رقم مخفي، ما ينفعش يتربط'); $cur = self::nums([$t])[$t] ?? []; $m = ($cur['main'] ?? '') !== '' ? $cur['main'] : $t; $f = [];
        if (isset($b['kind'])) { if ($b['kind'] !== '' && !isset(self::KINDS[$b['kind']])) throw new Exception('نوع غير معروف'); $f['kind'] = $b['kind']; }
        if (isset($b['topic'])) $f['topic'] = self::s($b['topic'], 500); if (isset($b['name'])) $f['name'] = self::s($b['name'], 120); if (isset($b['src'])) $f['src'] = self::s($b['src'], 80);
        if (isset($b['order'])) { $o = self::digits($b['order']); if ($o !== '' && !isset(self::orders()['n'][$o])) throw new Exception('مفيش طلب رقم ' . $o); $f['ord'] = $o; }
        if (($f['kind'] ?? '') === 'private') {
            $T = array_merge([$m], $wpdb->get_col($wpdb->prepare('SELECT tail FROM ' . self::t('call_nums') . ' WHERE main=%s', $m)) ?: []); $n = 0;
            foreach (array_unique($T) as $x) { $n += (int) $wpdb->query($wpdb->prepare('DELETE FROM ' . self::t('calls') . ' WHERE tail=%s', $x)); self::put($x, ['kind' => 'private', 'main' => '', 'name' => '', 'topic' => '', 'src' => '', 'ord' => '']); } return ['deleted' => $n];
        }
        if ($f) self::put($m, $f);
        if (isset($b['same_as'])) {
            if (trim((string) $b['same_as']) === '') { if (isset($cur['main'])) self::put($t, ['main' => '']); }
            else { $x = self::find($b['same_as']); $y = self::nums([$x])[$x] ?? []; if (($y['main'] ?? '') !== '') $x = $y['main']; if ($x === $m) { if ($m === $t) throw new Exception('ده نفس الرقم'); return ['main' => $x]; }
                // كل اللي كان متربط بالرقم ده بيتنقل معاه، وكلامه بيتزاد على العميل الأساسي لو مكانه فاضي
                $z = self::nums([$m, $x]); $a = $z[$m] ?? []; $c = $z[$x] ?? []; $g = []; foreach (['kind', 'topic', 'src', 'ord', 'name'] as $k) if (($c[$k] ?? '') === '' && ($a[$k] ?? '') !== '') $g[$k] = $a[$k]; self::put($x, $g);
                $wpdb->update(self::t('call_nums'), ['main' => $x], ['main' => $m]); self::put($m, ['main' => $x]); MWC_Store::log('calls', self::local($m) . ' اتربط كرقم تاني لـ ' . self::local($x), self::$who); return ['main' => $x]; }
        }
        return ['main' => $m];
    }
    static function rest_tag($b) { if (!MWC_Users::can('contacts_edit')) throw new Exception('مالكش صلاحية'); if (($b['kind'] ?? '') === 'private' && !MWC_Users::is_owner()) throw new Exception('«شخصي» للمالك بس، عشان بيمسح المكالمات'); self::rest_one($b); return ['ok' => true] + self::tag(self::key($b['id'] ?? ''), $b); }
    static function rest_devs($b) {
        if (!MWC_Users::is_owner()) throw new Exception('للمالك بس'); global $wpdb; self::install(); if (!empty($b['up'])) self::up_ask((int) $b['up']); if ($i = (int) ($b['off'] ?? 0)) { $wpdb->update(self::t('call_devs'), ['active' => 0], ['id' => $i]); if (class_exists('MWC_Photos')) MWC_Photos::dev_off($i); MWC_Store::log('calls', 'اتفصل تليفون من سجل المكالمات (' . $i . ')'); }
        $go = (array) get_option('mwc_app_go', []); return ['app' => self::APP, 'list' => array_map(function ($d) use ($go) { return ['up' => $d['ver'] !== '' && version_compare($d['ver'], self::APP, '<') ? (!self::self_up($d['ver']) ? 'old' : (isset($go[$d['id']]) ? 'sent' : 'can')) : '', 'id' => (int) $d['id'], 'name' => $d['name'], 'model' => $d['model'], 'ver' => $d['ver'], 'sims' => $d['sims'], 'seen' => MWC_Store::riyadh('d/m H:i', (int) $d['seen']), 'late' => time() - (int) $d['seen'] > (version_compare($d['ver'], '2.6', '>=') ? 900 : 6 * HOUR_IN_SECONDS)]; }, $wpdb->get_results('SELECT * FROM ' . self::t('call_devs') . ' WHERE active=1 ORDER BY id', ARRAY_A) ?: [])];
    }
    static function rest_export($b) {
        if (!MWC_Users::is_owner()) throw new Exception('التصدير للمالك بس'); $r = self::report($b); $R = [['الاسم', 'الجوال', 'أرقام تانية', 'النوع', 'السبب', 'جاي منين', 'التأكيد', 'كلّمنا عن', 'جاية', 'منها فايتة', 'طالعة', 'محتاج نرجع عليه', 'الطلب', 'الخط', 'آخر مكالمة']]; $cf = ['sure' => 'مؤكد', 'likely' => 'على الأغلب', 'maybe' => 'احتمال', '' => ''];
        foreach ($r['people'] as $p) $R[] = [$p['label'], $p['phone'], implode('، ', array_diff($p['nums'], [$p['phone']])), self::KINDS[$p['kind']] ?? 'محتاج تصنيف', $p['basis'], $p['src'], $cf[$p['conf']], $p['topic'], $p['in'], $p['miss'], $p['out'], $p['back'] ? 'أيوه' : '', $p['orders'][0]['no'] ?? '', implode('، ', $p['lines']), MWC_Store::riyadh('Y-m-d H:i', $p['last'])];
        if (count($R) < 2) throw new Exception('مفيش مكالمات في الفترة دي'); MWC_Store::log('calls', 'تصدير ' . (count($R) - 1) . ' رقم'); return ['name' => 'calls-' . $r['from'] . '-' . $r['to'] . '.xlsx', 'data' => base64_encode(self::xlsx($R))];
    }
    static function xlsx($R) {
        if (!class_exists('ZipArchive')) throw new Exception('ZipArchive مش متاح على السيرفر'); $x = ''; $e = function ($s) { return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $s), ENT_QUOTES | ENT_XML1, 'UTF-8'); };
        foreach ($R as $i => $c) { $x .= '<row r="' . ($i + 1) . '">'; foreach ($c as $j => $v) { $a = chr(65 + $j) . ($i + 1); $x .= is_int($v) ? "<c r=\"$a\"><v>$v</v></c>" : "<c r=\"$a\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . $e($v) . '</t></is></c>'; } $x .= '</row>'; }
        $f = tempnam(sys_get_temp_dir(), 'cl'); $z = new ZipArchive(); $z->open($f, ZipArchive::OVERWRITE); $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'; $n = 'http://schemas.openxmlformats.org/'; $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $z->addFromString('[Content_Types].xml', "$h<Types xmlns=\"{$n}package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"{$ct}sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"{$ct}worksheet+xml\"/></Types>");
        $z->addFromString('_rels/.rels', "$h<Relationships xmlns=\"{$n}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$n}officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $z->addFromString('xl/workbook.xml', "$h<workbook xmlns=\"{$n}spreadsheetml/2006/main\" xmlns:r=\"{$n}officeDocument/2006/relationships\"><sheets><sheet name=\"المكالمات\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $z->addFromString('xl/_rels/workbook.xml.rels', "$h<Relationships xmlns=\"{$n}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$n}officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>");
        $z->addFromString('xl/worksheets/sheet1.xml', "$h<worksheet xmlns=\"{$n}spreadsheetml/2006/main\"><sheetViews><sheetView rightToLeft=\"1\" workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews><cols><col min=\"1\" max=\"15\" width=\"20\" customWidth=\"1\"/></cols><sheetData>$x</sheetData></worksheet>");
        $z->close(); $d = file_get_contents($f); unlink($f); return $d;
    }

    /* ---------------- مساعد واتس 31 ---------------- */
    static function tool($t, $in) {
        if ($t === 'money_report') return MWC_Money::tool($in);
        if ($t === 'phone_call') return MWC_Phone::tool($in);
        if ($t === 'deal_call') return MWC_Deal::tool($in);
        if ($t === 'call_tag') { self::$who = 'علي (المساعد)'; $f = array_intersect_key($in, array_flip(['kind', 'topic', 'name', 'same_as', 'order'])); $f = array_filter($f, function ($v) { return is_scalar($v) && trim((string) $v) !== ''; }); if (($f['kind'] ?? '') === 'private') throw new Exception('«شخصي» بيمسح المكالمات، من صفحة سجل المكالمات بس'); if (!$f) throw new Exception('قولي أسجل إيه عن الرقم'); $k = self::find($in['phone'] ?? ''); self::tag($k, $f); $p = self::people([$k])[$k]; return ['saved' => $p['label'], 'kind' => self::KINDS[$p['kind']] ?? 'محتاج تصنيف', 'topic' => $p['topic']]; }
        $r = self::rest_list(['from' => $in['from'] ?? '', 'to' => $in['to'] ?? '', 'f' => $in['kind'] ?? '', 'q' => $in['phone'] ?? '']); $c = ['sure' => 'مؤكد', 'likely' => 'على الأغلب', 'maybe' => 'احتمال', '' => ''];
        return ['from' => $r['from'], 'to' => $r['to'], 'incoming_calls' => $r['calls']['in'], 'missed' => $r['calls']['miss'], 'callers' => $r['n']['people'], 'work_callers' => $r['n']['work'], 'need_tagging' => $r['n']['ask'], 'missed_not_called_back' => $r['n']['back'], 'orders_after_call' => $r['n']['ordered'], 'wrote_on_whatsapp' => $r['n']['wa'], 'whatsapp_and_called' => $r['n']['both'], 'work_sources' => $r['src'], 'link' => home_url('/calls/'), 'note' => 'need_tagging = لسه مش معروف شغل ولا لأ، ما تحسبهمش شغل',
            'numbers' => array_map(function ($p) use ($c) { return array_filter(['name' => $p['label'], 'phone' => $p['phone'], 'kind' => self::KINDS[$p['kind']] ?? 'محتاج تصنيف', 'from' => $p['src'] !== '' ? $p['src'] . ' (' . $c[$p['conf']] . ')' : '', 'topic' => $p['topic'], 'calls' => $p['in'], 'missed' => $p['miss'], 'order' => $p['orders'][0]['no'] ?? '', 'last' => $p['at']]); }, array_slice($r['people'], 0, 40))];
    }

    static function routes() {
        $wrap = function ($f) { return function ($q) use ($f) { nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); try { return $f($q); } catch (\Throwable $e) { $c = (int) $e->getCode(); return new WP_Error('calls', $e->getMessage(), ['status' => $c >= 400 && $c < 500 ? $c : 400]); } }; };
        foreach (['list', 'one', 'tag', 'devs', 'code', 'export'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) use ($p) { return call_user_func([__CLASS__, 'rest_' . $p], $q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/pair', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) { return self::pair($q->get_json_params() ?: []); })]);
        if (class_exists('MWC_Phone')) {
            foreach (['hub_feed', 'hub_done', 'hub_ask', 'hub_ans'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) use ($p) { if (!self::dev($q)) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 403); return call_user_func(['MWC_Phone', $p], $q->get_json_params() ?: []); })]);
            foreach (['recs', 'rec_cfg', 'rec_get', 'rec_log', 'rec_save'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) use ($p) { return call_user_func(['MWC_Rec', 'rest_' . $p], $q->get_json_params() ?: []); })]);
            register_rest_route(MWC_NS, '/calls/dev_rec', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) { $d = self::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return MWC_Rec::dev_rec($q->get_json_params() ?: [], $d); })]);
        }
        foreach (['photos', 'photo_want', 'photo_get'] as $p) if (class_exists('MWC_Photos')) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) use ($p) { return call_user_func(['MWC_Photos', 'rest_' . $p], $q->get_json_params() ?: []); })]);
        foreach (['dev_index', 'dev_wants', 'dev_full', 'dev_share'] as $p) if (class_exists('MWC_Photos')) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) use ($p) { $d = self::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return call_user_func(['MWC_Photos', $p], $q->get_json_params() ?: [], $d); })]);
        if (class_exists('MWC_Pay')) register_rest_route(MWC_NS, '/calls/money_undo', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) { return MWC_Pay::rest_money_undo($q->get_json_params() ?: []); })]);
        foreach (['money', 'money_link'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) use ($p) { return call_user_func(['MWC_Money', 'rest_' . $p], $q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/dev_money', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) { $d = self::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return MWC_Money::push($q->get_json_params() ?: [], $d); })]);
        if (class_exists('MWC_CC')) foreach (['dev_ring', 'dev_sim', 'dev_log', 'dev_beat', 'dev_diag'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) use ($p) { $d = self::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return call_user_func(['MWC_CC', $p], $q->get_json_params() ?: [], $d); })]);
        if (class_exists('MWC_Deal')) register_rest_route(MWC_NS, '/calls/deals', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $wrap(function ($q) { return MWC_Deal::rest($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/app_ver', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function () { return self::app_ver(); })]);
        foreach (['push', 'dev_tag', 'dev_who'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $wrap(function ($q) use ($p) { $d = self::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return call_user_func([__CLASS__, $p], $q->get_json_params() ?: [], $d); })]);
    }
}
add_action('rest_api_init', ['MWC_Calls', 'routes']);
add_filter('rest_request_after_callbacks', ['MWC_Calls', 'click'], 20, 3);
