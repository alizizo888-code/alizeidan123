<?php
/**
 * «عميل رقم» (علي 2026-12-27): كل عميل كلّمنا ليه رقم ثابت + علامات (عليه فلوس / محتاج شغل / ممنوع) + قرار البوت + تحويل لطلب.
 *  - الرقم في جدول لوحده (mwc_num) ومش بيتكتب في اسم العميل، عشان البوت ما يقولش للعميل «أهلًا عميل 12».
 *  - قرار البوت: موظف رد على العميل ← البوت بيقف (ده شغل wa-hub) ← كارت «رجّع البوت / إيقاف نهائي / طنّش».
 *    طنّش = يفضل واقف، ولو العميل كتب بعد 24 ساعة البوت يرجع يرد لوحده.
 *  - نية الطلب: كارت + إشعار، والضغطة تفتح واتساب الجوال (?wa=1)، ولو مش موجود المحادثة مفتوحة في المركز تحتها.
 */
if (!defined('ABSPATH')) exit;

class MWC_Num {
    const DB = '1', FLAGS = ['money' => 'عليه فلوس', 'work' => 'محتاج شغل', 'ban' => 'ممنوع التعامل'], BOT = 'المساعد الذكي', BACK = 86400, BK = 'mwc_num_bk_';
    const SVC = ['wash' => ['غسيل مكيفات', 'ac', 'wash'], 'repair' => ['صيانة مكيفات', 'ac', 'repair'], 'install' => ['تركيب مكيفات', 'ac', 'install'], 'move' => ['فك وتركيب مكيفات', 'ac', 'move'], 'cold' => ['صيانة غرفة تبريد أو تجميد', '', ''], 'other' => ['خدمة أخرى', '', '']];

    /** المالك، حتى لو فاتح من محوّل الحسابات (MWC_WS بيبدّل دوره مؤقتًا) */
    static function boss() { return MWC_Users::is_owner() || (class_exists('MWC_WS') && MWC_WS::$own); }
    static function t() { return MWC_Store::t('num'); }
    static function install() {
        if (get_option('mwc_num_db') === self::DB) return;
        global $wpdb; $c = $wpdb->get_charset_collate();
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . " (contact_id BIGINT UNSIGNED NOT NULL, no INT UNSIGNED NULL, skip_no TINYINT(1) NOT NULL DEFAULT 0, flags VARCHAR(40) NOT NULL DEFAULT '',
            amt DECIMAL(10,2) NOT NULL DEFAULT 0, note VARCHAR(255) NOT NULL DEFAULT '', bot_prev VARCHAR(8) NOT NULL DEFAULT '', lead_prev VARCHAR(16) NOT NULL DEFAULT '', st VARCHAR(8) NOT NULL DEFAULT '', st_at INT UNSIGNED NOT NULL DEFAULT 0,
            card VARCHAR(8) NOT NULL DEFAULT '', card_at INT UNSIGNED NOT NULL DEFAULT 0, card_chat BIGINT UNSIGNED NOT NULL DEFAULT 0, card_txt VARCHAR(255) NOT NULL DEFAULT '', hist TEXT NULL,
            created INT UNSIGNED NOT NULL DEFAULT 0, updated INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (contact_id), UNIQUE KEY no (no), KEY card (card)) $c");
        if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t() . "'")) update_option('mwc_num_db', self::DB);
    }
    static function tail($p) { $d = preg_replace('/\D/', '', (string) $p); return strlen($d) >= 9 ? substr($d, -9) : ''; }
    /** أرقامنا وأرقام الفنيين والفريق: مش عملاء */
    static function ours() {
        static $o = null; if ($o !== null) return $o; $o = [];
        foreach (MWC_Store::accounts() as $a) if ($x = self::tail($a['phone'])) $o[$x] = 1;
        $r = get_option('mwc_routing', []); foreach ((array) ($r['technicians'] ?? []) as $x) if ($x = self::tail($x['phone'] ?? '')) $o[$x] = 1;
        if ($x = self::tail($r['room_phone'] ?? '')) $o[$x] = 1;
        $l = get_option('mutqan_lines'); if (is_array($l)) array_walk_recursive($l, function ($v, $k) use (&$o) { if (is_string($v) && preg_match('/^\+?(966|0)5\d{8}$/', trim($v))) $o[self::tail($v)] = 1; });
        return $o;
    }
    static function accs() { $o = []; foreach (MWC_Store::accounts() as $a) if (!class_exists('MWC_WS') || MWC_WS::mine($a['id'])) $o[] = (int) $a['id']; return $o ? implode(',', $o) : '0'; }

    /* ================= الترقيم ================= */
    static function row($cid) { global $wpdb; return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE contact_id=%d', $cid), ARRAY_A); }
    static function put($cid, $f) {
        global $wpdb; $f['updated'] = time();
        if (self::row($cid)) $wpdb->update(self::t(), $f, ['contact_id' => $cid]); else $wpdb->insert(self::t(), $f + ['contact_id' => $cid, 'created' => time()]);
    }
    /** اللي كلّمونا ولسه من غير رقم، الأقدم الأول */
    static function assign($cid = 0) {
        global $wpdb; self::install(); $K = MWC_Store::t('contacts'); $C = MWC_Store::t('chats'); $M = MWC_Store::t('messages'); $N = self::t();
        if (!$wpdb->get_var("SELECT GET_LOCK('mwc_num', 5)")) return 0;
        try {
            $rows = $wpdb->get_results("SELECT k.id, k.wa_id, MIN(m.ts) f FROM $K k JOIN $C c ON c.contact_id=k.id AND c.account_id IN (" . self::accs() . ") JOIN $M m ON m.chat_id=c.id AND m.direction='in' LEFT JOIN $N n ON n.contact_id=k.id
                WHERE (n.contact_id IS NULL OR (n.no IS NULL AND n.skip_no=0))" . ($cid ? ' AND k.id=' . (int) $cid : '') . " GROUP BY k.id, k.wa_id ORDER BY f, k.id LIMIT 3000", ARRAY_A);
            $ours = self::ours(); $no = (int) $wpdb->get_var("SELECT MAX(no) FROM $N"); $n = 0;
            foreach ($rows ?: [] as $r) {
                if (strpos($r['wa_id'], 'lid:') !== 0 && (isset($ours[self::tail($r['wa_id'])]) || !preg_match('/^\d{9,15}$/', $r['wa_id']))) continue;
                self::put((int) $r['id'], ['no' => ++$no]); $n++;
            }
            return $n;
        } finally { $wpdb->query("SELECT RELEASE_LOCK('mwc_num')"); }
    }
    static function out($r) {
        return ['no' => (int) $r['no'], 'skip' => (int) $r['skip_no'], 'flags' => $r['flags'] === '' ? [] : explode(',', $r['flags']), 'amt' => (float) $r['amt'], 'note' => $r['note'], 'st' => $r['st'],
            'card' => (int) $r['card_at'] > time() - 2 * DAY_IN_SECONDS ? $r['card'] : '', 'card_at' => (int) $r['card_at'], 'card_chat' => (int) $r['card_chat'], 'card_txt' => $r['card_txt']];
    }
    static function name($c) { return trim((string) (($c['name'] ?? '') ?: ($c['push_name'] ?? ''))); }
    /** «عميل 12 · أم خالد» للفريق بس */
    static function label($c, $r = null) { $r = $r ?: self::row((int) $c['id']); $n = self::name($c); return $r && $r['no'] ? 'عميل ' . (int) $r['no'] . ($n !== '' ? ' · ' . $n : '') : ($n ?: '+' . $c['wa_id']); }
    /** آخر 9 أرقام ← رقم العميل وآخر محادثة ليه */
    static function by_tail($t) {
        global $wpdb; $t = self::tail($t); if ($t === '' || get_option('mwc_num_db') !== self::DB) return null;
        $r = $wpdb->get_row($wpdb->prepare('SELECT c.id chat, n.no FROM ' . MWC_Store::t('contacts') . ' k JOIN ' . self::t() . ' n ON n.contact_id=k.id JOIN ' . MWC_Store::t('chats') . ' c ON c.contact_id=k.id WHERE n.no IS NOT NULL AND k.wa_id IN (%s,%s) ORDER BY c.last_ts DESC LIMIT 1', '966' . $t, $t), ARRAY_A);
        return $r ? ['chat' => (int) $r['chat'], 'no' => (int) $r['no']] : null;
    }
    static function phone_label($phone) {
        global $wpdb; $t = self::tail($phone); if ($t === '' || get_option('mwc_num_db') !== self::DB) return '';
        $c = $wpdb->get_row($wpdb->prepare('SELECT k.* FROM ' . MWC_Store::t('contacts') . ' k JOIN ' . self::t() . ' n ON n.contact_id=k.id WHERE n.no IS NOT NULL AND k.wa_id IN (%s,%s) LIMIT 1', '966' . $t, $t), ARRAY_A);
        return $c ? self::label($c) : '';
    }

    /* ================= رسالة جاية / موظف رد ================= */
    const WANT = '/(^|\s)(ا?بغى|ابغا|أبغى|ابي|أبي|ابا|محتاج|محتاجين|اريد|أريد|عايز|نبغى|نبي|ممكن)\s.{0,40}(غسيل|غسل|تنظيف|صيان|تصليح|اصلاح|إصلاح|تركيب|فك|نقل|كشف|فني|موعد|مكيف|سبل|شباك|غرف|تبريد|تجميد|فريون)|(بكم|كم\s+(سعر|تكلف|حساب)|كم)\s.{0,30}(غسيل|تركيب|صيان|مكيف|سبل|شباك|فك|نقل|كشف|غرف)|(مكيف|سبلت|سبليت|الغرفة|الثلاجة|الفريزر)\S*\s.{0,20}(ما\s?يبرد|لا\s?يبرد|مش\s?بيبرد|خربان|عطلان|يسرب|ينقط|يهرب|واقف|يفصل)|احجز|أحجز/u';
    static function wants($m) { if (($m['type'] ?? '') === 'location') return 'بعت اللوكيشن'; $b = trim((string) ($m['body'] ?? '')); return ($m['type'] ?? '') === 'text' && mb_strlen($b) <= 400 && preg_match(self::WANT, $b) ? mb_substr($b, 0, 200) : ''; }

    /** جه منين: رسالة صفحة الإعلان فيها «عميل من إعلان ممول»، ومصدرها كان بيتسجل «واتساب مباشر» */
    static function source($cid, $m, $chat) {
        $b = (string) ($m['body'] ?? ''); if (!preg_match('/عميل من إعلان ممول|إعلان ممول/u', $b)) return; global $wpdb;
        $n = preg_match('/الحملة\s*[:：]?\s*([^\n]{2,80})/u', $b, $x) ? trim($x[1]) : ''; $wpdb->update(MWC_Store::t('contacts'), ['source' => mb_substr('إعلان ممول' . ($n !== '' ? ' — ' . $n : ''), 0, 250), 'updated' => time()], ['id' => $cid]);
    }
    static function incoming($m, $chat, $acc) {
        if (class_exists('MWC_WS') && !MWC_WS::mine($acc['id'])) return;
        $cid = (int) $chat['contact_id']; self::source($cid, $m, $chat); self::assign($cid); $r = self::row($cid); if (!$r || !$r['no']) return;
        // «طنّش»: كتب بعد يوم أو أكتر ← البوت بيرجع يرد لوحده (القاعدة نفسها في wa-hub)
        if ($r['st'] === 'ignore' && time() - (int) $r['st_at'] >= self::BACK) { self::put($cid, ['st' => '']); $r['st'] = ''; }
        if (strpos($r['flags'], 'ban') !== false || ($acc['role'] ?? '') === 'outreach') return;
        $w = self::wants($m); if ($w === '' || ($r['card'] === 'order' && time() - (int) $r['card_at'] < DAY_IN_SECONDS)) return;
        self::card($cid, 'order', (int) $chat['id'], $w);
        // البوت الشغال بيبعت إشعار «طلب خدمة جديد» بنفسه؛ لو واقف نبعته إحنا
        if (!MWC_Rest::bot_allowed($chat, $acc) || in_array($r['st'], ['ignore', 'stop'], true) || $r['card'] === 'bot') self::alert('order', '🛠 ' . self::label(['id' => $cid, 'wa_id' => $chat['wa_id'], 'name' => $chat['name'], 'push_name' => $chat['push_name']], $r) . ' عايز يطلب', $w, (int) $chat['id'], 'عندك طلب جديد');
    }
    /** موظف رد بنفسه: من المركز (mwc_sent) أو من الجوال (mwc_from_phone) */
    static function human($m, $chat, $acc) {
        if (!$m || !$chat || (class_exists('MWC_WS') && !MWC_WS::mine($acc['id']))) return;
        $who = (string) ($m['sender'] ?? ''); if ($who === self::BOT || preg_match('/^(حملة|ترويج|النظام)/u', $who) || ($acc['role'] ?? '') === 'outreach') return;
        if (time() - (int) $chat['last_in_ts'] > 3 * DAY_IN_SECONDS) return;
        $cid = (int) $chat['contact_id']; $r = self::row($cid); if (!$r || !$r['no'] || strpos($r['flags'], 'ban') !== false) return;
        if ($r['st'] === 'on') { self::put($cid, ['st' => '']); $r['st'] = ''; }
        if (in_array($r['st'], ['ignore', 'stop'], true) || $r['card'] === 'bot' || ($chat['bot'] ?? '') === 'ai' || !MWC_Rest::bot_allowed($chat, $acc)) return;
        // الكارت لعميل طالب حاجة بجد بس (علي 2026-12-28)، ومرة في اليوم لكل عميل
        global $wpdb; if ((int) $r['card_at'] > time() - DAY_IN_SECONDS && $r['card'] === '') return; $last = $wpdb->get_results($wpdb->prepare('SELECT type, body FROM ' . MWC_Store::t('messages') . " WHERE chat_id=%d AND direction='in' AND ts>%d ORDER BY id DESC LIMIT 6", (int) $chat['id'], time() - 3 * DAY_IN_SECONDS), ARRAY_A) ?: []; $ok = !class_exists('MWC_Line') || !class_exists('MWC_Promo'); foreach ($last as $x) if (!$ok && MWC_Line::real($x)) $ok = true; if (!$ok) return;
        self::card($cid, 'bot', (int) $chat['id'], mb_substr((string) $chat['preview'], 0, 200));
// الإشعار نفسه بيبعته البوت (chat_alert) ورابطه بيفتح صفحة القرار هنا
    }
    static function card($cid, $k, $chat, $txt) { self::put($cid, ['card' => $k, 'card_at' => time(), 'card_chat' => $chat, 'card_txt' => mb_substr(preg_replace('/\s+/u', ' ', $txt), 0, 250)]); }
    /** نفس قايمة إشعارات المركز اللي التطبيق بيسحب منها كل 15 ثانية */
    static function alert($stage, $title, $body, $chat, $speak) {
        $L = get_option('mwc_stage_alerts', []); $L = is_array($L) ? $L : []; $id = (int) get_option('mwc_stage_seq', 0) + 1; update_option('mwc_stage_seq', $id, false);
        $L[] = ['id' => $id, 'ts' => time(), 'stage' => $stage, 'title' => mb_substr($title, 0, 120), 'body' => mb_substr($body, 0, 400), 'speak' => $speak, 'chat' => $chat];
        update_option('mwc_stage_alerts', array_slice(array_values(array_filter($L, function ($a) { return (int) $a['ts'] > time() - 86400; })), -80), false);
        $c = MWC_Store::chat($chat); if ($c && class_exists('MWC_Push')) try { MWC_Push::notify_account((int) $c['account_id'], ['title' => $title, 'body' => $body, 'tag' => 's' . $id, 'url' => self::url($chat, $stage === 'order'), 'icon' => MWC_URL . 'app/icon-192.png', 'badge' => MWC_URL . 'app/icon-192.png']); } catch (\Throwable $e) {}
    }
    static function is_order($a) { return ($a['stage'] ?? '') === 'order' || strpos((string) ($a['title'] ?? ''), 'طلب خدمة جديد') !== false; }
    static function url($chat, $order) { return home_url('/wa-center/?chat=' . (int) $chat . ($order ? '&wa=1' : '&ask=1')); }
    /** إشعارات البوت نفسه («طلب خدمة جديد») تعمل نفس الكارت */
    static function hub_alert($old, $new) {
        $a = is_array($new) ? end($new) : null; if (!$a || ($a['stage'] ?? '') === 'order' || !self::is_order($a) || empty($a['chat'])) return;
        $c = MWC_Store::chat((int) $a['chat']); if (!$c) return; $r = self::row((int) $c['contact_id']); if (!$r || !$r['no'] || ($r['card'] === 'order' && time() - (int) $r['card_at'] < DAY_IN_SECONDS)) return;
        self::card((int) $c['contact_id'], 'order', (int) $c['id'], (string) preg_replace('/^.*?\n/u', '', (string) $a['body']));
    }
    /** رابط الإشعار في التطبيق: الطلب يفتح واتساب الجوال، والبوت يفتح صفحة القرار */
    static function push_urls($res, $h, $req) {
        if (!is_array($res) || empty($res['data']['items']) || strpos($req->get_route(), '/' . MWC_NS . '/') !== 0) return $res;
        $S = []; foreach ((array) get_option('mwc_stage_alerts', []) as $a) $S['mwcs' . $a['id']] = $a;
        foreach ($res['data']['items'] as &$i) {   // العنوان برقم العميل، والطلب بيفتح واتساب الجوال
            if (!preg_match('/[?&]chat=(\d+)/', (string) ($i['url'] ?? ''), $m) || !($c = MWC_Store::chat((int) $m[1])) || !($r = self::row((int) $c['contact_id'])) || !$r['no']) continue;
            $n = self::name($c); $l = 'عميل ' . (int) $r['no'];
            if (isset($S[$i['id'] ?? ''])) { $a = $S[$i['id']]; if ($a['stage'] !== 'order') $i['title'] = $a['title'] . ' — ' . $l; $i['url'] = self::url($m[1], self::is_order($a)); }
            else $i['title'] = $l . ' · ' . $i['title'];
        }
        return $res;
    }
    /** أمر للبوت على السيرفر: resume / block / ignore */
    static function ctl($wa, $a) {
        $h = class_exists('MWC_Route') ? MWC_Route::hub() : []; if (empty($h['url']) || empty($h['key'])) return;
        $r = wp_remote_post(rtrim($h['url'], '/') . '/center/ctl', ['timeout' => 8, 'headers' => ['Content-Type' => 'application/json', 'X-Mwc-Key' => $h['key']], 'body' => wp_json_encode(['phone' => $wa, 'a' => $a])]);
        if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) throw new Exception('البوت ما ردش — جرّب تاني بعد دقيقة');
    }
    static function bot($cid, $v) { global $wpdb; $wpdb->update(MWC_Store::t('contacts'), ['bot' => $v, 'updated' => time()], ['id' => $cid]); self::touch($cid); }
    static function touch($cid) { global $wpdb; $wpdb->query($wpdb->prepare('UPDATE ' . MWC_Store::t('chats') . ' SET changed=%d WHERE contact_id=%d', time(), $cid)); }

    /* ================= الواجهة ================= */
    static function guard($cid, $perm = 'chat_view') {
        global $wpdb; if (!MWC_Users::can($perm)) throw new Exception('مالكش صلاحية');
        $c = MWC_Store::contact((int) $cid); if (!$c) throw new Exception('العميل مش موجود'); $al = MWC_Users::allowed_accounts();
        if ($al !== null) { $mine = array_map('intval', $wpdb->get_col($wpdb->prepare('SELECT account_id FROM ' . MWC_Store::t('chats') . ' WHERE contact_id=%d', $cid))); if (!array_intersect($mine, $al)) throw new Exception('العميل ده مش على أرقامك'); }
        return $c;
    }
    static function rest_list($b) {
        global $wpdb; if (!MWC_Users::can('chat_view')) throw new Exception('مالكش صلاحية'); self::assign(); $al = MWC_Users::allowed_accounts(); $since = max(0, (int) ($b['since'] ?? 0) - 3);
        $w = $al === null ? '' : ' AND n.contact_id IN (SELECT contact_id FROM ' . MWC_Store::t('chats') . ' WHERE account_id IN (' . ($al ? implode(',', array_map('intval', $al)) : '0') . '))';
        $o = []; foreach ($wpdb->get_results($wpdb->prepare('SELECT n.* FROM ' . self::t() . " n WHERE n.updated>=%d $w", $since), ARRAY_A) ?: [] as $r) $o[$r['contact_id']] = self::out($r);
        return ['rows' => (object) $o, 'now' => time(), 'flags' => self::FLAGS, 'svc' => array_map(function ($x) { return $x[0]; }, self::SVC), 'edit' => MWC_Users::can('contacts_edit'), 'owner' => self::boss()];
    }
    /** بحث في كل العملاء (الشاشة عندها آخر 400 محادثة بس) */
    static function rest_find($b) {
        global $wpdb; if (!MWC_Users::can('chat_view')) throw new Exception('مالكش صلاحية');
        $q = trim(strtr((string) ($b['q'] ?? ''), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])); $fl = isset(self::FLAGS[$b['flag'] ?? '']) ? $b['flag'] : ''; if ($q === '' && $fl === '') return ['chats' => []];
        $al = MWC_Users::allowed_accounts(); $w = 'c.account_id IN (' . ($al === null ? self::accs() : ($al ? implode(',', array_map('intval', $al)) : '0')) . ')';
        if ($fl !== '') $x = "FIND_IN_SET('$fl', n.flags)"; elseif (preg_match('/^(عميل\s*(رقم)?\s*#?|#)\s*(\d{1,7})$/u', $q, $m) || preg_match('/^()()(\d{1,5})$/', $q, $m)) $x = $wpdb->prepare('n.no=%d', $m[3]);
        else { $d = ltrim(preg_replace('/\D/', '', $q), '0'); $l = '%' . $wpdb->esc_like($q) . '%'; $x = $wpdb->prepare('(k.name LIKE %s OR k.push_name LIKE %s' . (strlen($d) >= 4 ? ' OR k.wa_id LIKE %s' : '') . ')', ...array_merge([$l, $l], strlen($d) >= 4 ? ['%' . $d . '%'] : [])); }
        $ids = $wpdb->get_col('SELECT c.id FROM ' . MWC_Store::t('chats') . ' c JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id LEFT JOIN ' . self::t() . " n ON n.contact_id=k.id WHERE $w AND $x ORDER BY c.last_ts DESC LIMIT " . ($fl !== '' ? 300 : 40));
        return ['chats' => array_map(function ($i) { return MWC_Rest::chat_out(MWC_Store::chat($i)); }, $ids ?: [])];
    }
    static function lead($wa, $st) { global $wpdb; $wpdb->update(MWC_Store::t('leads'), ['status' => $st, 'updated' => time()], ['phone' => $wa]); }
    static function rest_save($b) {
        global $wpdb; $cid = (int) ($b['cid'] ?? 0); $c = self::guard($cid, 'contacts_edit'); self::install(); $r = self::row($cid) ?: ['no' => null, 'skip_no' => 0, 'flags' => '', 'hist' => '', 'bot_prev' => '', 'lead_prev' => '']; $f = []; $log = [];
        if (array_key_exists('no', $b) && (int) $b['no'] !== (int) $r['no']) {
            $no = (int) $b['no']; if ($no < 1 || $no > 9999999) throw new Exception('اكتب رقم صحيح');
            if ($o = $wpdb->get_var($wpdb->prepare('SELECT contact_id FROM ' . self::t() . ' WHERE no=%d AND contact_id<>%d', $no, $cid))) throw new Exception('رقم ' . $no . ' مستخدم لـ «' . (self::name((array) MWC_Store::contact($o)) ?: 'عميل تاني') . '»');
            $f['no'] = $no; $f['skip_no'] = 0; $log[] = 'رقم ' . (int) $r['no'] . ' ← ' . $no;
        }
        if (!empty($b['skip'])) { $f['no'] = null; $f['skip_no'] = 1; $f['card'] = ''; $log[] = 'اتشال من العملاء (كان ' . (int) $r['no'] . ')'; }
        if (isset($b['phone'])) {
            $p = MWC_Leads::norm($b['phone']); if ($p === '' || strlen($p) < 9) throw new Exception('رقم الجوال مش مظبوط');
            if ($p !== $c['wa_id']) { if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . MWC_Store::t('contacts') . ' WHERE wa_id=%s', $p))) throw new Exception('الجوال ده مسجل لعميل تاني'); if (isset(self::ours()[self::tail($p)])) throw new Exception('ده رقم من أرقام الشركة'); $wpdb->update(MWC_Store::t('contacts'), ['wa_id' => $p, 'updated' => time()], ['id' => $cid]); $log[] = 'الجوال ' . $c['wa_id'] . ' ← ' . $p; $c['wa_id'] = $p; }
        }
        if (isset($b['name'])) $wpdb->update(MWC_Store::t('contacts'), ['name' => mb_substr(sanitize_text_field($b['name']), 0, 150), 'updated' => time()], ['id' => $cid]);
        if (isset($b['note'])) $f['note'] = mb_substr(sanitize_text_field($b['note']), 0, 250);
        if (isset($b['amt'])) $f['amt'] = max(0, min(9999999, (float) $b['amt']));
        if (isset($b['flags'])) {
            $fl = array_values(array_intersect(array_keys(self::FLAGS), (array) $b['flags'])); $was = strpos($r['flags'], 'ban') !== false; $is = in_array('ban', $fl, true); $f['flags'] = implode(',', $fl); if (!in_array('money', $fl, true)) $f['amt'] = 0;
            // ممنوع التعامل: البوت ما يردش والحملات ما تبعتلوش؛ ولما تتشال بيرجع زي ما كان
            if ($is && !$was) { $f['bot_prev'] = $c['bot']; $f['lead_prev'] = (string) $wpdb->get_var($wpdb->prepare('SELECT status FROM ' . MWC_Store::t('leads') . ' WHERE phone=%s', $c['wa_id'])); $f['card'] = ''; self::bot($cid, 'off'); self::lead($c['wa_id'], 'blocked'); $log[] = 'ممنوع التعامل'; }
            if (!$is && $was) { self::bot($cid, $r['bot_prev'] ?: 'default'); if ($r['lead_prev'] !== '' && $r['lead_prev'] !== 'blocked') self::lead($c['wa_id'], $r['lead_prev']); $log[] = 'اتشال المنع'; }
        }
        if ($log) { $h = json_decode((string) $r['hist'], true) ?: []; $h[] = ['at' => time(), 'by' => MWC_Rest::who(), 't' => implode('، ', $log)]; $f['hist'] = wp_json_encode(array_slice($h, -30), JSON_UNESCAPED_UNICODE); MWC_Store::log('num', self::label($c, $r + ['no' => 0]) . ': ' . implode('، ', $log)); }
        self::put($cid, $f); self::touch($cid); $c = MWC_Store::contact($cid);
        return ['row' => self::out(self::row($cid)), 'name' => $c['name'], 'wa_id' => $c['wa_id'], 'bot' => $c['bot']];
    }
    /** قرار الكارت: resume رجّع البوت، stop إيقاف نهائي، ignore طنّش، done خلصت من كارت الطلب */
    static function rest_decide($b) {
        $cid = (int) ($b['cid'] ?? 0); self::guard($cid, 'chat_send'); $d = (string) ($b['do'] ?? ''); $f = ['card' => ''];
        $c = MWC_Store::contact($cid);
        if ($d === 'resume') { self::ctl($c['wa_id'], 'resume'); if ($c['bot'] === 'off') self::bot($cid, 'default'); $f += ['st' => 'on', 'st_at' => time()]; }
        elseif ($d === 'stop') { self::ctl($c['wa_id'], 'block'); self::bot($cid, 'off'); $f += ['st' => 'stop', 'st_at' => time()]; }
        elseif ($d === 'ignore') { self::ctl($c['wa_id'], 'ignore'); $f += ['st' => 'ignore', 'st_at' => time()]; }
        elseif ($d !== 'done') throw new Exception('اختيار غير معروف');
        self::put($cid, $f); $c = MWC_Store::contact($cid); return ['row' => self::out(self::row($cid)), 'bot' => $c['bot']];
    }

    /* ================= تحويل لطلب ================= */
    static function loc($cid) {
        global $wpdb; $l = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT m.body FROM ' . MWC_Store::t('messages') . ' m JOIN ' . MWC_Store::t('chats') . " c ON c.id=m.chat_id WHERE c.contact_id=%d AND m.type='location' AND m.direction='in' ORDER BY m.id DESC LIMIT 1", $cid)), true);
        return is_numeric($l['lat'] ?? null) && is_numeric($l['lng'] ?? null) ? [(float) $l['lat'], (float) $l['lng']] : null;
    }
    static function open_order($wa) {
        global $wpdb; $t = self::tail($wa); if ($t === '' || !class_exists('Mutqan_Store')) return null;
        foreach ($wpdb->get_col($wpdb->prepare('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND data LIKE %s ORDER BY pk DESC LIMIT 5", '%' . $t . '%')) ?: [] as $d) { $o = json_decode($d, true); if (self::tail($o['clientPhone'] ?? '') === $t && !in_array($o['status'] ?? '', ['completed', 'closed', 'cancelled', 'canceled', 'rejected'], true) && empty($o['deleted'])) return $o; }
        return null;
    }
    static function rest_order($b) {
        $cid = (int) ($b['cid'] ?? 0); $c = self::guard($cid, 'chat_send'); $r = self::row($cid);
        if (!class_exists('Mutqan_Store')) throw new Exception('السستم مش على الموقع ده'); if (!($t = self::tail($c['wa_id'])) || strpos($c['wa_id'], 'lid:') === 0) throw new Exception('رقم العميل مخفي — عدّل الجوال الأول');
        if ($r && strpos($r['flags'], 'ban') !== false) throw new Exception('العميل ده «ممنوع التعامل» — شيل العلامة الأول'); $loc = self::loc($cid);
        if (!empty($b['peek'])) { $o = self::open_order($c['wa_id']); return ['open' => $o ? (string) ($o['number'] ?? '') : '', 'loc' => (bool) $loc]; }
        $s = self::SVC[$b['svc'] ?? ''] ?? null; if (!$s) throw new Exception('اختار الخدمة'); $x = function ($k, $n) use ($b) { return mb_substr(trim(sanitize_text_field((string) ($b[$k] ?? ''))), 0, $n); };
        if (!$loc && $x('address', 160) === '') throw new Exception('اكتب العنوان، أو اطلب من العميل اللوكيشن');
        if (empty($b['again']) && ($o = self::open_order($c['wa_id']))) throw new Exception('فيه طلب مفتوح للعميل ده رقم ' . ($o['number'] ?? ''));
        $lk = 'mwc_num_ord_' . $cid; if (get_transient($lk)) throw new Exception('الطلب لسه بيتسجل'); set_transient($lk, 1, 20);
        $chat = MWC_Store::chat((int) ($b['chat'] ?? 0)); $acc = $chat && (int) $chat['contact_id'] === $cid ? MWC_Store::account($chat['account_id']) : null; $q = max(0, min(99, (int) ($b['qty'] ?? 0)));
        $o = array_filter(['status' => 'new', 'source' => 'whatsapp', 'clientName' => mb_substr(self::name($c), 0, 80), 'clientPhone' => preg_match('/^5\d{8}$/', $t) ? '966' . $t : $c['wa_id'], 'service' => trim($s[0] . ($q ? ' × ' . $q : '') . ($x('detail', 120) !== '' ? ' — ' . $x('detail', 120) : '')),
            'specialtyId' => $s[1] ?: null, 'svcMode' => $s[2] ?: null, 'qty' => $q ?: null, 'address' => $x('address', 160), 'preferredTime' => $x('time', 120) ?: 'أقرب وقت ممكن', 'brand' => strpos((string) ($acc['config']['brand'] ?? ''), 'متقن') !== false || ($acc['config']['brand'] ?? '') === 'mutqan' ? 'mutqan' : 'oxygen',
            'lat' => $loc[0] ?? null, 'lng' => $loc[1] ?? null, 'waLine' => $acc ? (string) $acc['phone'] : '', 'note' => trim(($r && $r['no'] ? 'عميل ' . (int) $r['no'] : '') . ($x('note', 300) !== '' ? "\n" . $x('note', 300) : '')), 'clientNo' => $r && $r['no'] ? (int) $r['no'] : null,
            'createdAt' => gmdate('c'), 'statusHistory' => [['status' => 'new', 'at' => gmdate('c'), 'by' => 'whatsapp']]], function ($v) { return $v !== null && $v !== ''; });
        try { $d = Mutqan_Store::insert('orders', $o, null, [], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { delete_transient($lk); throw $e; }
        self::put($cid, ['card' => '']); $n = (string) ($d['number'] ?? ''); MWC_Store::log('num', self::label($c, $r) . ': اتحول لطلب ' . $n); return ['number' => $n, 'id' => (string) ($d['id'] ?? ''), 'row' => self::out(self::row($cid))];
    }

    /* ================= التصدير والنسخ والشرايح ================= */
    static function rows($b = []) {
        global $wpdb; $al = MWC_Users::allowed_accounts(); $w = ['n.no IS NOT NULL']; $ac = $al === null ? self::accs() : ($al ? implode(',', array_map('intval', $al)) : '0'); if ($i = (int) ($b['acc'] ?? 0)) $ac = in_array((string) $i, explode(',', $ac), true) ? (string) $i : '0';
        $f = (string) ($b['flag'] ?? ''); if (isset(self::FLAGS[$f])) $w[] = "FIND_IN_SET('$f', n.flags)"; if (!empty($b['send'])) $w[] = "NOT FIND_IN_SET('ban', n.flags) AND k.wa_id NOT LIKE 'lid:%' AND COALESCE(l.status,'') NOT IN ('blocked','invalid')";
        if ($d = (int) ($b['quiet'] ?? 0)) $h = 'HAVING last_ts < ' . (time() - $d * DAY_IN_SECONDS); else $h = '';
        return $wpdb->get_results('SELECT k.id, n.no, n.flags, n.amt, n.note, k.wa_id, k.name, k.push_name, k.source, k.tags, k.created, l.city, l.status lead, MAX(c.last_ts) last_ts, GROUP_CONCAT(DISTINCT a.label) line FROM ' . self::t() . ' n JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=n.contact_id JOIN ' . MWC_Store::t('chats') . " c ON c.contact_id=k.id AND c.account_id IN ($ac) JOIN " . MWC_Store::t('accounts') . ' a ON a.id=c.account_id LEFT JOIN ' . MWC_Store::t('leads') . ' l ON l.phone=k.wa_id WHERE ' . implode(' AND ', $w) . " GROUP BY k.id $h ORDER BY n.no", ARRAY_A) ?: [];
    }
    static function local($p) { return preg_match('/^966(\d{9})$/', $p, $m) ? '0' . $m[1] : (strpos($p, 'lid:') === 0 ? '' : $p); }
    static function xlsx($R) {
        if (!class_exists('ZipArchive')) throw new Exception('ZipArchive مش متاح على السيرفر');
        $e = function ($s) { return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $s), ENT_QUOTES | ENT_XML1, 'UTF-8'); };
        $L = [['رقم العميل', 'الاسم أو الوصف', 'الجوال', 'الدولي', 'العلامات', 'المبلغ', 'ملاحظة', 'المدينة', 'الخط', 'المصدر', 'آخر تواصل']];
        foreach ($R as $r) $L[] = [(int) $r['no'], self::name($r), self::local($r['wa_id']), strpos($r['wa_id'], 'lid:') === 0 ? '' : '+' . $r['wa_id'], implode('، ', array_map(function ($f) { return self::FLAGS[$f] ?? $f; }, array_filter(explode(',', $r['flags'])))), (float) $r['amt'], $r['note'], (string) $r['city'], $r['line'], $r['source'], MWC_Store::riyadh('Y-m-d', (int) $r['last_ts'])];
        $x = ''; foreach ($L as $i => $c) { $x .= '<row r="' . ($i + 1) . '">'; foreach ($c as $j => $v) { $a = chr(65 + $j) . ($i + 1); $x .= is_string($v) ? "<c r=\"$a\" t=\"inlineStr\"><is><t xml:space=\"preserve\">" . $e($v) . '</t></is></c>' : "<c r=\"$a\"><v>$v</v></c>"; } $x .= '</row>'; }
        $f = tempnam(sys_get_temp_dir(), 'num'); $z = new ZipArchive(); $z->open($f, ZipArchive::OVERWRITE); $h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'; $n = 'http://schemas.openxmlformats.org/';
        $z->addFromString('[Content_Types].xml', $h . "<Types xmlns=\"{$n}package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/></Types>");
        $z->addFromString('_rels/.rels', $h . "<Relationships xmlns=\"{$n}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$n}officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $z->addFromString('xl/workbook.xml', $h . "<workbook xmlns=\"{$n}spreadsheetml/2006/main\" xmlns:r=\"{$n}officeDocument/2006/relationships\"><sheets><sheet name=\"العملاء\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
        $z->addFromString('xl/_rels/workbook.xml.rels', $h . "<Relationships xmlns=\"{$n}package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$n}officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>");
        $z->addFromString('xl/worksheets/sheet1.xml', $h . "<worksheet xmlns=\"{$n}spreadsheetml/2006/main\"><sheetViews><sheetView rightToLeft=\"1\" workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews><cols><col min=\"1\" max=\"1\" width=\"11\" customWidth=\"1\"/><col min=\"2\" max=\"2\" width=\"32\" customWidth=\"1\"/><col min=\"3\" max=\"11\" width=\"18\" customWidth=\"1\"/></cols><sheetData>$x</sheetData></worksheet>");
        $z->close(); $d = file_get_contents($f); unlink($f); return $d;
    }
    static function vcf($R) {
        $e = function ($s) { return str_replace(['\\', ';', ',', "\r", "\n"], ['\\\\', '\\;', '\\,', '', ' '], (string) $s); }; $o = '';
        foreach ($R as $r) if (strpos($r['wa_id'], 'lid:') !== 0) { $n = $e(self::label($r, $r)); $o .= "BEGIN:VCARD\r\nVERSION:3.0\r\nN:;$n;;;\r\nFN:$n\r\nTEL;TYPE=CELL:+{$r['wa_id']}\r\nEND:VCARD\r\n"; } return $o;
    }
    static function rest_export($b) {
        if (!self::boss()) throw new Exception('التصدير للمالك بس'); $R = self::rows($b); if (!$R) throw new Exception('مفيش عملاء بالاختيار ده'); $v = ($b['as'] ?? '') === 'vcf'; $d = $v ? self::vcf($R) : self::xlsx($R);
        MWC_Store::log('num', 'تصدير ' . count($R) . ' عميل'); return ['n' => count($R), 'name' => 'customers-' . MWC_Store::riyadh('Y-m-d') . ($v ? '.vcf' : '.xlsx'), 'data' => 'data:' . ($v ? 'text/vcard' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') . ';base64,' . base64_encode($d)];
    }
    static function rest_segment($b) {
        global $wpdb; if (!MWC_Users::can('leads')) throw new Exception('مالكش صلاحية'); $n = trim(str_replace(',', ' ', sanitize_text_field((string) ($b['name'] ?? '')))); $R = self::rows(['send' => 1] + $b); if (!empty($b['count'])) return ['n' => count($R)];
        if ($n === '') throw new Exception('اكتب اسم الشريحة'); if (!$R) throw new Exception('مفيش عملاء بالاختيار ده'); $tag = 'شريحة ' . mb_substr($n, 0, 40);
        MWC_Leads::import(array_map(function ($r) { return ['phone' => $r['wa_id'], 'name' => self::name($r)]; }, $R), ['source' => 'عملاؤنا المرقمين', 'category' => 'عميل واتساب', 'tags' => $tag]); return ['n' => count($R), 'tag' => $tag];
    }
    /** نسخة كل يوم لو فيه جديد. النسخ ما بتتمسحش. */
    static function backup($force = false) {
        global $wpdb; if (get_option('mwc_num_db') !== self::DB) return ''; $d = MWC_Store::riyadh('Y-m-d'); if (!$force && get_option('mwc_num_bk_day') === $d) return ''; update_option('mwc_num_bk_day', $d, false);
        $R = $wpdb->get_results('SELECT k.wa_id, k.name, n.no, n.skip_no, n.flags, n.amt, n.note, n.created FROM ' . self::t() . ' n JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=n.contact_id ORDER BY n.no', ARRAY_A); if (!$R) return '';
        $j = wp_json_encode($R, JSON_UNESCAPED_UNICODE); if (get_option('mwc_num_bk_md5') === md5($j) && !$force) return ''; $k = self::BK . MWC_Store::riyadh('Ymd_His'); update_option($k, ['n' => count($R), 'at' => time(), 'z' => base64_encode(gzcompress($j, 9))], false); update_option('mwc_num_bk_md5', md5($j), false); return $k;
    }
    static function rest_backups($b) {
        global $wpdb; if (!self::boss()) throw new Exception('للمالك بس'); if (!empty($b['now'])) self::backup(true); $o = [];
        if ($k = (string) ($b['restore'] ?? '')) {
            $x = preg_match('/^' . self::BK . '\d{8}_\d{6}$/', $k) ? get_option($k) : null; $R = $x ? json_decode((string) gzuncompress(base64_decode($x['z'])), true) : null; if (!$R) throw new Exception('النسخة مش مقروءة'); self::backup(true); $n = 0;
            $id = []; foreach ($wpdb->get_results('SELECT id, wa_id FROM ' . MWC_Store::t('contacts'), ARRAY_A) as $c) $id[$c['wa_id']] = (int) $c['id'];
            $wpdb->query('UPDATE ' . self::t() . ' SET no=NULL, skip_no=0'); foreach ($R as $r) if (isset($id[$r['wa_id']])) { self::put($id[$r['wa_id']], ['no' => $r['no'] === null ? null : (int) $r['no'], 'skip_no' => (int) $r['skip_no'], 'flags' => $r['flags'], 'amt' => $r['amt'], 'note' => $r['note']]); $n++; } self::assign(); $o['restored'] = $n; MWC_Store::log('num', 'استرجاع نسخة أرقام العملاء (' . $n . ')');
        }
        foreach ($wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name DESC LIMIT 60", $wpdb->esc_like(self::BK . '2') . '%')) ?: [] as $k) { $x = get_option($k); $o['list'][] = ['k' => $k, 'n' => $x['n'], 'at' => $x['at']]; }
        return $o + ['list' => []];
    }
    /** الديسك: جوالات ← «عميل 12 · الاسم» + المحادثة. بحث: عميل 12 ← جواله. */
    static $desk = false;
    /** الديسك له دخول لوحده: جلسة المالك/العمليات/المشرف في السستم تكفي لقراءة أرقام العملاء (وبس) */
    static function auth_labels($req) {
        $a = MWC_Rest::auth($req); if (!is_wp_error($a) || !class_exists('Mutqan_Auth')) return $a; $t = (string) $req->get_param('token'); if (!preg_match('/^[a-f0-9]{64}$/', $t)) return $a;
        $req->set_header('X-Mutqan-Token', $t); Mutqan_Auth::reset_memo(); $p = Mutqan_Auth::principal($req); if (!in_array($p['role'] ?? null, ['owner', 'operations', 'supervisor'], true)) return $a; return self::$desk = true;
    }
    static function rest_labels($b, $req) {
        global $wpdb; if (!self::$desk && !MWC_Users::can('chat_view')) throw new Exception('مالكش صلاحية'); $w = []; $P = json_decode((string) $req->get_param('phones'), true); foreach (array_slice((array) $P, 0, 300) as $p) if ($t = self::tail($p)) { $w[] = "'966$t'"; $w[] = "'$t'"; }
        $x = (int) $req->get_param('no') ? 'n.no=' . (int) $req->get_param('no') : ($w ? 'k.wa_id IN (' . implode(',', $w) . ')' : '0=1'); $al = self::$desk ? null : MWC_Users::allowed_accounts(); $ac = $al === null ? self::accs() : ($al ? implode(',', array_map('intval', $al)) : '0'); $o = [];
        foreach ($wpdb->get_results('SELECT k.id, k.wa_id, k.name, k.push_name, n.no, n.flags, n.amt, (SELECT c.id FROM ' . MWC_Store::t('chats') . " c WHERE c.contact_id=k.id AND c.account_id IN ($ac) ORDER BY c.last_ts DESC LIMIT 1) chat FROM " . self::t() . ' n JOIN ' . MWC_Store::t('contacts') . " k ON k.id=n.contact_id WHERE n.no IS NOT NULL AND $x LIMIT 400", ARRAY_A) ?: [] as $r) if ($r['chat']) { $ln = class_exists('MWC_Line') ? MWC_Line::chat_for(self::tail($r['wa_id'])) : null; if ($ln && $al === null) $r['chat'] = $ln['id']; $o[self::tail($r['wa_id'])] = ['no' => (int) $r['no'], 'name' => self::name($r), 'flags' => array_values(array_filter(explode(',', $r['flags']))), 'amt' => (float) $r['amt'], 'chat' => (int) $r['chat'], 'phone' => self::local($r['wa_id'])] + ($ln && $al === null ? ['line' => MWC_Line::no($ln['account_id']), 'w' => MWC_Line::link($ln['id'])] : []); }
        return ['rows' => (object) $o];
    }

    static function routes() {
        foreach (['list', 'find', 'save', 'decide', 'order', 'export', 'segment', 'backups', 'labels'] as $p) register_rest_route(MWC_NS, '/num/' . $p, ['methods' => 'POST', 'permission_callback' => $p === 'labels' ? [__CLASS__, 'auth_labels'] : ['MWC_Rest', 'auth'], 'callback' => function ($req) use ($p) {
            nocache_headers(); try { return call_user_func([__CLASS__, 'rest_' . $p], $req->get_json_params() ?: [], $req); } catch (\Throwable $e) { return new WP_Error('num', $e->getMessage(), ['status' => 400]); } }]);
    }
}
add_action('rest_api_init', ['MWC_Num', 'routes']);
add_action('mwc_incoming', ['MWC_Num', 'incoming'], 4, 3);
add_action('mwc_sent', ['MWC_Num', 'human'], 20, 3);
add_action('mwc_from_phone', ['MWC_Num', 'human'], 20, 3);
add_action('update_option_mwc_stage_alerts', ['MWC_Num', 'hub_alert'], 10, 2);
add_action('mwc_tick', function () { MWC_Num::assign(); MWC_Num::backup(); }, 30);
add_filter('rest_request_after_callbacks', ['MWC_Num', 'push_urls'], 20, 3);
