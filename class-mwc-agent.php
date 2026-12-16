<?php
if (!defined('ABSPATH')) exit;

/**
 * «🤖 مساعد الواتساب» (علي 2026-12-17): مساعد جوه مركز الواتساب بس — مالوش دعوة بالموقع ولا العمليات.
 * بينفّذ أوامر: يدوّر على عميل/كلمة، يبعت رسالة لحد، رسالة جماعية (كل العملاء / اللي تواصلنا معاهم / فترة) وتختار مين يستلم،
 * يوقف/يشغّل الرد الآلي (للكل، للمحادثات الجديدة بس، لرقم، لعميل) لمدة (النهارده، بكرة، ساعات) أو لحد ما ترجّعه.
 * الأوامر المعروفة بتتفهم بقواعد ثابتة (شغالة حتى لو الذكاء الاصطناعي واقع)، والباقي بيروح للذكاء الاصطناعي يحوّله لنفس الأوامر.
 * أي إرسال أو تغيير بيرجع «كارت تأكيد» الأول، وما بيتنفذش غير بعد «تنفيذ».
 */
class MWC_Agent {
    const PAUSE = 'mwc_bot_pause';     // ['on'=>1,'scope'=>'all|new','until'=>ts|0,'accounts'=>[ids],'by'=>'','at'=>ts]
    const QUEUE = 'mwc_agent_queue';   // جماعي: [['chat'=>id,'text'=>...,'job'=>id], ...]
    const JOBS = 'mwc_agent_jobs';

    static function boot() {
        add_action('rest_api_init', function () {
            $auth = ['MWC_Rest', 'auth'];
            register_rest_route(MWC_NS, '/agent', ['methods' => 'POST', 'callback' => [__CLASS__, 'chat'], 'permission_callback' => $auth]);
            register_rest_route(MWC_NS, '/agent/confirm', ['methods' => 'POST', 'callback' => [__CLASS__, 'confirm'], 'permission_callback' => $auth]);
            register_rest_route(MWC_NS, '/agent/state', ['methods' => 'GET', 'callback' => [__CLASS__, 'state_rest'], 'permission_callback' => $auth]);
        });
        // إيقاف الرد الآلي: قبل ما البوت ياخد الرسالة (أولوية 1) بنشيل مستمعيه للرسالة دي بس، ونرجّعهم بعدها (أولوية 99)
        add_action('mwc_bot_incoming', [__CLASS__, 'gate_before'], 1, 3);
        add_action('mwc_bot_incoming', [__CLASS__, 'gate_after'], 99, 3);
        add_action('mwc_tick', [__CLASS__, 'drain']);
    }

    /* ======================= الرد الآلي ======================= */
    static function pause() {
        $p = get_option(self::PAUSE, []); $p = is_array($p) ? $p : [];
        if (!empty($p['on']) && !empty($p['until']) && time() >= (int) $p['until']) { delete_option(self::PAUSE); return []; }
        return !empty($p['on']) ? $p : [];
    }
    static function paused_for($chat, $acc) {
        $p = self::pause(); if (!$p) return false;
        if (!empty($p['accounts']) && !in_array((int) ($acc['id'] ?? 0), array_map('intval', $p['accounts']), true)) return false;
        if (($chat['bot'] ?? '') === 'ai' || ($chat['bot'] ?? '') === 'on') return false;   // عميل متعلّم عليه «الذكاء يتولى/مفعّل دايمًا» = استثناء صريح
        if (($p['scope'] ?? 'all') === 'new') {
            global $wpdb;   // جديدة = ما اتبعتلهاش منّا ولا رسالة قبل كده
            $out = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM ' . MWC_Store::t('messages') . " WHERE chat_id=%d AND direction='out'", (int) ($chat['id'] ?? 0)));
            return $out === 0;
        }
        return true;
    }
    private static $held = null;
    static function gate_before($m, $chat, $acc) {
        if (!self::paused_for($chat, $acc)) return;
        global $wp_filter;
        $h = $wp_filter['mwc_bot_incoming'] ?? null;
        if (!$h || empty($h->callbacks)) return;
        self::$held = [];
        foreach ($h->callbacks as $prio => $cbs) {
            if ($prio <= 1 || $prio >= 99) continue;
            self::$held[$prio] = $cbs;
            remove_all_actions('mwc_bot_incoming', $prio);
        }
    }
    static function gate_after($m, $chat, $acc) {
        if (self::$held === null) return;
        foreach (self::$held as $prio => $cbs) foreach ($cbs as $cb) add_action('mwc_bot_incoming', $cb['function'], $prio, $cb['accepted_args']);
        self::$held = null;
    }
    static function pause_text($p = null) {
        $p = $p ?? self::pause();
        if (!$p) return '🟢 الرد الآلي شغال عادي.';
        $s = ($p['scope'] ?? 'all') === 'new' ? 'للمحادثات الجديدة بس' : 'لكل المحادثات';
        $a = !empty($p['accounts']) ? ' على ' . implode('، ', array_map(function ($id) { $x = MWC_Store::account((int) $id); return $x ? $x['label'] : '#' . $id; }, $p['accounts'])) : ' على كل الأرقام';
        $u = !empty($p['until']) ? ' لحد ' . wp_date('l j/n الساعة g:i a', (int) $p['until']) : ' لحد ما ترجّعه بنفسك';
        return '⏸ الرد الآلي واقف ' . $s . $a . $u . '.';
    }

    /* ======================= فهم الأمر ======================= */
    static function norm($t) {
        $t = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', (string) $t);   // تشكيل وتطويل
        $t = str_replace(['أ', 'إ', 'آ', 'ى', 'ة'], ['ا', 'ا', 'ا', 'ي', 'ه'], $t);
        $t = strtr($t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        return preg_replace('/\s+/u', ' ', trim($t));
    }
    static function phones($t) {
        preg_match_all('/(?:\+?966|00966|0)?5\d{8}/', preg_replace('/[\s-]/', '', self::norm($t)), $m);
        return array_values(array_unique(array_map(function ($x) { return '966' . substr(preg_replace('/\D/', '', $x), -9); }, $m[0])));
    }
    /** الرسالة نفسها: بعد «:» أو بين علامات تنصيص أو بعد «وقوله/تقول/نصها/الرسالة». */
    static function msg_text($raw) {
        if (preg_match('/[«"“](.+?)[»"”]/us', $raw, $m)) return trim($m[1]);
        if (($i = mb_strpos($raw, ':')) !== false) return trim(mb_substr($raw, $i + 1));
        if (preg_match('/(?:وقوله|وقولهم|وقل(?:ه|هم)?|تقول|يقول|نصها|الرساله|الرسالة|مضمونها)\s*[:،]?\s*(.+)$/us', $raw, $m)) return trim($m[1]);
        return '';
    }
    static function duration($n) {
        $tz = wp_timezone();
        if (preg_match('/(\d+)\s*(ساعه|ساعات|ساعة)/u', $n, $m)) return time() + 3600 * max(1, (int) $m[1]);
        if (preg_match('/ساعتين/u', $n)) return time() + 7200;
        if (preg_match('/ساعه/u', $n) && !preg_match('/لحد الساعه/u', $n)) return time() + 3600;
        if (preg_match('/(\d+)\s*(دقيقه|دقايق|دقائق)/u', $n, $m)) return time() + 60 * max(5, (int) $m[1]);
        if (preg_match('/بكر[هة]|بكره|غدا/u', $n)) { $d = new DateTime('tomorrow 23:59:59', $tz); return $d->getTimestamp(); }
        if (preg_match('/النهارد|اليوم|خلال اليوم|الليله/u', $n)) { $d = new DateTime('today 23:59:59', $tz); return $d->getTimestamp(); }
        if (preg_match('/الاسبوع|اسبوع/u', $n)) return time() + 7 * 86400;
        return 0;   // لحد ما يرجّعه
    }
    static function accounts_in($n) {
        $ids = [];
        foreach (MWC_Store::accounts() as $a) {
            $tail = substr(preg_replace('/\D/', '', (string) $a['phone']), -4);
            if (($tail && preg_match('/(?<!\d)' . $tail . '(?!\d)/', $n)) || ($a['label'] !== '' && mb_strpos($n, self::norm($a['label'])) !== false)) $ids[] = (int) $a['id'];
        }
        return $ids;
    }

    /** قواعد ثابتة → ['do'=>..., ...] أو null */
    static function rules($raw) {
        $n = self::norm($raw);
        $bot = '(?:الرد الالي|الرد التلقائي|الرد الاوتوماتيك|البوت|الردود الاليه|الرد الآلي)';
        $help = '/^(مساعده|ساعدني|بتعمل ايه|اوامر|الاوامر|help|\?)$/u';
        if (preg_match($help, $n)) return ['do' => 'help'];
        if (preg_match('/(حاله الارسال|حاله الجماعي|الجماعي وصل|الرسايل الجماعيه|الحملات|وصلت لكام|اتبعت لكام)/u', $n)) return ['do' => 'jobs'];
        if (preg_match('/(وقف|الغي|الغاء|اقفل)\s*(الارسال|الجماعي|الحمله)/u', $n)) return ['do' => 'stop_queue'];
        // حالة الرد الآلي
        if (preg_match('/' . $bot . '/u', $n) && preg_match('/(حاله|شغال\s*\?|واقف\s*\?|وضع)/u', $n)) return ['do' => 'bot_status'];
        // إيقاف/تشغيل لعميل معيّن
        $ph = self::phones($raw);
        $isStop = preg_match('/(وقف|اوقف|اقفل|قفل|بطل|ايقاف|اسكت|سكت|عطل)/u', $n);
        $isStart = preg_match('/(شغل|فعل|رجع|افتح|تشغيل|تفعيل|ارجع)/u', $n);
        if (preg_match('/' . $bot . '/u', $n) && ($isStop || $isStart)) {
            if ($ph && preg_match('/(عميل|للرقم|الرقم|ده|دا|لـ|ل\s*05|عن)/u', $n) && !self::accounts_in($n)) return ['do' => 'bot_contact', 'phones' => $ph, 'mode' => $isStop ? 'off' : 'default'];
            if ($isStop && !preg_match('/^(شغل|فعل|رجع)/u', $n)) {
                return ['do' => 'bot_pause', 'scope' => preg_match('/(الجديده|الجداد|الجديد|جديده)/u', $n) ? 'new' : 'all', 'until' => self::duration($n), 'accounts' => self::accounts_in($n)];
            }
            return ['do' => 'bot_resume'];
        }
        // جماعي
        $isSend = preg_match('/^(ابعت|ارسل|راسل|بلغ|ابلغ|وصل)|\b(ابعت|ارسل)\b/u', $n);
        if ($isSend && preg_match('/(جماعي|للكل|لكل|كل العملاء|العملاء كلهم|العملاء اللي|كل اللي|لكل الناس|برودكاست|كل المحادثات)/u', $n)) {
            $who = preg_match('/(تواصلنا|كلمناهم|رد(ي)?نا عليهم|بعتنالهم|راسلناهم)/u', $n) ? 'contacted' : (preg_match('/(كلمونا|راسلونا|بعتولنا|تواصلوا)/u', $n) ? 'incoming' : 'all');
            $days = 0;
            if (preg_match('/(\d+)\s*(يوم|ايام)/u', $n, $m)) $days = (int) $m[1];
            elseif (preg_match('/النهارد|اليوم/u', $n)) $days = 1; elseif (preg_match('/امبارح/u', $n)) $days = 2;
            elseif (preg_match('/الاسبوع|اسبوع/u', $n)) $days = 7; elseif (preg_match('/الشهر|شهر/u', $n)) $days = 30;
            return ['do' => 'broadcast', 'who' => $who, 'days' => $days, 'accounts' => self::accounts_in($n), 'text' => self::msg_text($raw)];
        }
        // رسالة لحد
        if ($isSend && $ph) return ['do' => 'send', 'phones' => $ph, 'text' => self::msg_text($raw)];
        if ($isSend && preg_match('/^(?:ابعت|ارسل|راسل)\s+(?:رساله\s+)?(?:ل|الى|إلى|على)\s*([^:«"]{2,40}?)\s*(?:[:«"]|وقول|تقول|$)/u', $n, $m)) return ['do' => 'send', 'name' => trim($m[1]), 'text' => self::msg_text($raw)];
        // بحث
        if (preg_match('/^(ابحث|دور|دوّر|فين|هات|لاقي|شوف|عايز|محتاج)\s*(عن|على|علي)?\s*(.+)$/u', $n, $m)) return ['do' => 'search', 'q' => trim(preg_replace('/^(العميل|عميل|الرقم|رقم|رساله|كلمه|محادثه)\s+/u', '', $m[3]))];
        if ($ph && mb_strlen($n) < 20) return ['do' => 'search', 'q' => $ph[0]];
        return null;
    }

    /** اللي القواعد ما فهمتهوش: الذكاء الاصطناعي يحوّله لنفس الأوامر (لو متاح). */
    static function ai_parse($raw, $hist) {
        if (!class_exists('Mutqan_AI')) return null;
        $sys = "أنت مساعد أوامر داخل «مركز الواتساب» لشركة صيانة تكييف. شغلك الواتساب بس: محادثات، عملاء، رسايل، رد آلي. ما تتكلمش عن الموقع أو العمليات.\n"
            . "حوّل كلام المستخدم لأمر JSON واحد بس من دول:\n"
            . '{"do":"search","q":"اسم أو رقم أو كلمة"}' . "\n"
            . '{"do":"send","phones":["9665xxxxxxxx"],"name":"اسم لو مفيش رقم","text":"نص الرسالة"}' . "\n"
            . '{"do":"broadcast","who":"all|contacted|incoming","days":0,"text":"نص الرسالة"}  (contacted = اللي بعتنالهم، incoming = اللي كلمونا، days = آخر كام يوم، 0 = كله)' . "\n"
            . '{"do":"bot_pause","scope":"all|new","hours":0,"until":"today|tomorrow|manual"}' . "\n"
            . '{"do":"bot_resume"}  {"do":"bot_status"}  {"do":"bot_contact","phones":["9665..."],"mode":"off|default"}' . "\n"
            . '{"do":"say","text":"رد قصير بالعامية المصرية لو الكلام مش أمر أو ناقصه حاجة (زي نص الرسالة)"}' . "\n"
            . "ما تخترعش أرقام ولا نصوص رسايل المستخدم ما قالهاش. رجّع JSON بس.\n\nآخر الكلام:\n" . $hist . "\nالمستخدم: " . $raw;
        $p = ['id' => 'system', 'role' => 'owner', 'powers' => ['read'], 'kind' => 'user'];
        try { $r = Mutqan_AI::run($sys, ['json' => true, 'tier' => 'low', 'temperature' => 0.1, 'feature' => 'wa_agent', 'max_tokens' => 400, 'kb' => false], $p); }
        catch (\Throwable $e) { return ['do' => 'ai_down', 'why' => mb_substr($e->getMessage(), 0, 120)]; }
        $j = $r['json'] ?? null;
        if (!is_array($j) || empty($j['do'])) return null;
        if ($j['do'] === 'bot_pause') {
            $u = $j['until'] ?? 'manual'; $h = (int) ($j['hours'] ?? 0);
            $j['until'] = $h > 0 ? time() + 3600 * $h : ($u === 'today' ? self::duration('النهارده') : ($u === 'tomorrow' ? self::duration('بكره') : 0));
            $j['accounts'] = [];
        }
        if (!empty($j['phones'])) $j['phones'] = self::phones(implode(' ', (array) $j['phones']));
        return $j;
    }

    /* ======================= تنفيذ ======================= */
    static function deny($perm) { return MWC_Users::can($perm) ? null : 'مالكش صلاحية: ' . (MWC_Users::PERMS[$perm] ?? $perm); }
    static function own_tails() {
        $t = [];
        foreach (MWC_Store::accounts(true) as $a) $t[] = substr(preg_replace('/\D/', '', (string) $a['phone']), -9);
        $l = get_option('mutqan_lines'); if (is_array($l) && is_array($l['edits'] ?? null)) foreach (array_keys($l['edits']) as $p) $t[] = substr(preg_replace('/\D/', '', (string) $p), -9);
        return array_filter(array_unique($t));
    }
    static function row_out($r) {
        return ['chat' => (int) $r['id'], 'name' => $r['name'] ?: ($r['push_name'] ?: ''), 'phone' => (string) $r['wa_id'], 'acc' => (string) ($r['label'] ?? ''), 'last' => (int) $r['last_ts'], 'preview' => mb_substr((string) $r['preview'], 0, 80)];
    }
    static function allowed_sql() {
        $al = MWC_Users::allowed_accounts();
        return is_array($al) ? ($al ? ' AND c.account_id IN (' . implode(',', array_map('intval', $al)) . ')' : ' AND 0=1') : '';
    }

    static function do_search($q) {
        if ($e = self::deny('chat_view')) return ['text' => $e];
        global $wpdb; $C = MWC_Store::t('chats'); $K = MWC_Store::t('contacts'); $M = MWC_Store::t('messages'); $A = MWC_Store::t('accounts');
        $q = trim((string) $q); if ($q === '') return ['text' => 'تدوّر على إيه؟ اكتب اسم أو رقم أو كلمة.'];
        $dg = preg_replace('/\D/', '', self::norm($q));
        $like = '%' . $wpdb->esc_like($q) . '%';
        $w = "(k.name LIKE %s OR k.push_name LIKE %s OR k.notes LIKE %s OR k.tags LIKE %s" . (strlen($dg) >= 4 ? " OR k.wa_id LIKE %s" : '') . ')';
        $args = [$like, $like, $like, $like]; if (strlen($dg) >= 4) $args[] = '%' . substr($dg, -9) . '%';
        $rows = $wpdb->get_results($wpdb->prepare("SELECT c.id, c.last_ts, c.preview, k.wa_id, k.name, k.push_name, a.label FROM $C c JOIN $K k ON k.id=c.contact_id LEFT JOIN $A a ON a.id=c.account_id WHERE $w" . self::allowed_sql() . " ORDER BY c.last_ts DESC LIMIT 15", $args), ARRAY_A);
        $msgs = [];
        if (mb_strlen($q) >= 3 && strlen($dg) < 4) {
            $msgs = $wpdb->get_results($wpdb->prepare("SELECT m.chat_id, m.body, m.ts, m.direction, k.wa_id, k.name, k.push_name, a.label FROM $M m JOIN $C c ON c.id=m.chat_id JOIN $K k ON k.id=c.contact_id LEFT JOIN $A a ON a.id=c.account_id WHERE m.body LIKE %s AND m.deleted_at=0" . self::allowed_sql() . " ORDER BY m.ts DESC LIMIT 10", $like), ARRAY_A);
        }
        $list = array_map([__CLASS__, 'row_out'], $rows);
        $hits = array_map(function ($m) { return ['chat' => (int) $m['chat_id'], 'name' => $m['name'] ?: ($m['push_name'] ?: ''), 'phone' => $m['wa_id'], 'acc' => (string) $m['label'], 'last' => (int) $m['ts'], 'preview' => ($m['direction'] === 'out' ? '↩️ ' : '') . mb_substr((string) $m['body'], 0, 90)]; }, $msgs);
        if (!$list && !$hits) return ['text' => "مالقيتش حاجة عن «{$q}»."];
        return ['text' => '🔎 ' . (count($list) ? count($list) . ' عميل' : '') . ($hits ? (count($list) ? ' و' : '') . count($hits) . ' رسالة فيها «' . $q . '»' : '') . ':', 'chats' => array_merge($list, $hits)];
    }

    /** محادثة العميل: لو موجودة على أي رقم نستخدمها، غير كده نفتحها من الرقم المختار/أول رقم متصل */
    static function chat_for($phone, $acc_id = 0) {
        global $wpdb;
        $tail = substr(preg_replace('/\D/', '', $phone), -9);
        $row = $wpdb->get_row($wpdb->prepare('SELECT c.id FROM ' . MWC_Store::t('chats') . ' c JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id WHERE k.wa_id LIKE %s' . ($acc_id ? ' AND c.account_id=' . (int) $acc_id : '') . self::allowed_sql() . ' ORDER BY c.last_ts DESC LIMIT 1', '%' . $tail), ARRAY_A);
        if ($row) return (int) $row['id'];
        $acc = $acc_id ? MWC_Store::account($acc_id) : null;
        if (!$acc) foreach (MWC_Store::accounts() as $a) if ($a['active'] && $a['status'] === 'open' && $a['role'] !== 'outreach' && MWC_Users::can_account($a['id'])) { $acc = $a; break; }
        if (!$acc) return 0;
        $cid = MWC_Store::contact_upsert('966' . $tail, []);
        return MWC_Store::chat_get_or_create($acc['id'], $cid);
    }

    static function audience($who, $days, $accounts) {
        global $wpdb; $C = MWC_Store::t('chats'); $K = MWC_Store::t('contacts'); $M = MWC_Store::t('messages'); $A = MWC_Store::t('accounts');
        $w = ['c.archived=0'];
        if ($days > 0) $w[] = 'c.last_ts >= ' . (time() - $days * 86400);
        if ($accounts) $w[] = 'c.account_id IN (' . implode(',', array_map('intval', $accounts)) . ')';
        if ($who === 'contacted') $w[] = "EXISTS (SELECT 1 FROM $M o WHERE o.chat_id=c.id AND o.direction='out')";
        if ($who === 'incoming') $w[] = "EXISTS (SELECT 1 FROM $M i WHERE i.chat_id=c.id AND i.direction='in')";
        $rows = $wpdb->get_results("SELECT c.id, c.last_ts, c.preview, k.wa_id, k.name, k.push_name, k.bot, a.label FROM $C c JOIN $K k ON k.id=c.contact_id LEFT JOIN $A a ON a.id=c.account_id WHERE " . implode(' AND ', $w) . self::allowed_sql() . " ORDER BY c.last_ts DESC LIMIT 600", ARRAY_A);
        $own = self::own_tails(); $seen = []; $out = [];
        foreach ($rows as $r) {
            $d = preg_replace('/\D/', '', (string) $r['wa_id']); $t = substr($d, -9);
            if (strlen($d) < 9 || in_array($t, $own, true) || isset($seen[$t])) continue;   // أرقامنا ومكرر نفس العميل على أكتر من رقم = مرة واحدة
            $seen[$t] = 1; $out[] = self::row_out($r);
            if (count($out) >= 400) break;
        }
        return $out;
    }

    static function pend($action, $text, $extra = []) {
        $id = wp_generate_password(10, false);
        set_transient('mwc_agent_' . $id, ['a' => $action, 'u' => MWC_Users::current()['id'] ?? 'owner'], 1800);
        return ['text' => $text, 'pending' => array_merge(['id' => $id], $extra)];
    }

    static function run($cmd) {
        $do = $cmd['do'] ?? '';
        switch ($do) {
            case 'help': return ['text' => self::help()];
            case 'say': return ['text' => (string) ($cmd['text'] ?? '')];
            case 'ai_down': return ['text' => "الأمر ده ما فهمتهوش بالقواعد، والذكاء الاصطناعي مش متاح دلوقتي.\n\n" . self::help()];
            case 'search': return self::do_search($cmd['q'] ?? '');
            case 'bot_status': return ['text' => self::pause_text()];
            case 'jobs':
                $st = self::state(); if (!$st['jobs']) return ['text' => 'مفيش رسايل جماعية اتبعتت من المساعد لسه.'];
                return ['text' => "📣 آخر الرسايل الجماعية:\n" . implode("\n", array_map(function ($j) { return '• ' . wp_date('j/n g:i a', $j['at']) . ' — اتبعت ' . $j['sent'] . ' من ' . $j['n'] . ($j['failed'] ? ' (فشل ' . $j['failed'] . ')' : '') . ' — ' . $j['text']; }, $st['jobs'])) . ($st['queue'] ? "\nلسه في الطابور: " . $st['queue'] : '')];
            case 'stop_queue':
                if ($e = self::deny('campaigns')) return ['text' => $e];
                $n = count((array) get_option(self::QUEUE, [])); if (!$n) return ['text' => 'مفيش إرسال جماعي شغال.'];
                return self::pend(['do' => 'stop_queue'], 'تأكد:', ['summary' => '⛔ وقف الإرسال الجماعي (' . $n . ' رسالة لسه ما اتبعتتش)', 'kind' => 'bot']);
            case 'bot_pause':
                if ($e = self::deny('contacts_edit')) return ['text' => $e];
                $p = ['on' => 1, 'scope' => ($cmd['scope'] ?? 'all') === 'new' ? 'new' : 'all', 'until' => (int) ($cmd['until'] ?? 0), 'accounts' => array_values(array_map('intval', (array) ($cmd['accounts'] ?? []))), 'by' => MWC_Users::name(), 'at' => time()];
                return self::pend(['do' => 'bot_pause', 'p' => $p], 'هوقف الرد الآلي كده — تأكد:', ['summary' => str_replace('⏸ الرد الآلي واقف', '⏸ إيقاف الرد الآلي', self::pause_text($p)), 'kind' => 'bot']);
            case 'bot_resume':
                if ($e = self::deny('contacts_edit')) return ['text' => $e];
                if (!self::pause()) return ['text' => '🟢 الرد الآلي شغال أصلًا.'];
                return self::pend(['do' => 'bot_resume'], 'هرجّع الرد الآلي يشتغل — تأكد:', ['summary' => '▶️ تشغيل الرد الآلي لكل المحادثات', 'kind' => 'bot']);
            case 'bot_contact':
                if ($e = self::deny('contacts_edit')) return ['text' => $e];
                $ph = (array) ($cmd['phones'] ?? []); if (!$ph) return ['text' => 'لأنهي عميل؟ اكتب رقمه.'];
                $mode = ($cmd['mode'] ?? 'off') === 'off' ? 'off' : 'default';
                return self::pend(['do' => 'bot_contact', 'phones' => $ph, 'mode' => $mode], 'تأكد:', ['summary' => ($mode === 'off' ? '🚫 إيقاف الرد الآلي للعميل ' : '▶️ رجوع الرد الآلي للعميل ') . implode('، ', array_map(function ($p) { return '0' . substr($p, -9); }, $ph)), 'kind' => 'bot']);
            case 'send':
                if ($e = self::deny('chat_send')) return ['text' => $e];
                $text = trim((string) ($cmd['text'] ?? ''));
                $ph = (array) ($cmd['phones'] ?? []);
                if (!$ph && !empty($cmd['name'])) { $s = self::do_search($cmd['name']); if (!empty($s['chats'])) { $ph = [$s['chats'][0]['phone']]; } else return ['text' => 'مالقيتش عميل اسمه «' . $cmd['name'] . '» — اكتب رقمه.']; }
                if (!$ph) return ['text' => 'أبعت لمين؟ اكتب الرقم (05xxxxxxxx).'];
                if ($text === '') return ['text' => 'إيه نص الرسالة؟ اكتبها بعد «:» — مثلاً: ابعت لـ 05xxxxxxxx: الفني في الطريق.'];
                $list = array_map(function ($p) { return ['chat' => 0, 'name' => '', 'phone' => $p, 'acc' => '', 'last' => 0, 'preview' => '']; }, $ph);
                return self::pend(['do' => 'send', 'phones' => $ph, 'text' => $text], 'هبعت الرسالة دي — راجع وأكد:', ['summary' => $text, 'kind' => 'send', 'recipients' => $list]);
            case 'broadcast':
                if ($e = self::deny('campaigns')) return ['text' => $e];
                $text = trim((string) ($cmd['text'] ?? ''));
                if ($text === '') return ['text' => 'إيه نص الرسالة الجماعية؟ اكتبها بعد «:» — مثلاً: ابعت لكل العملاء اللي تواصلنا معاهم الأسبوع ده: عرض غسيل المكيفات… تقدر تكتب {name} مكان اسم العميل.'];
                $who = in_array($cmd['who'] ?? '', ['all', 'contacted', 'incoming'], true) ? $cmd['who'] : 'all';
                $days = max(0, (int) ($cmd['days'] ?? 0));
                $list = self::audience($who, $days, (array) ($cmd['accounts'] ?? []));
                if (!$list) return ['text' => 'مفيش عملاء ينطبق عليهم الكلام ده.'];
                $lbl = ['all' => 'كل العملاء', 'contacted' => 'العملاء اللي تواصلنا معاهم', 'incoming' => 'العملاء اللي كلمونا'][$who] . ($days ? ' (آخر ' . $days . ' يوم)' : '');
                return self::pend(['do' => 'broadcast', 'text' => $text, 'allowed' => array_column($list, 'chat')], "رسالة جماعية لـ {$lbl}: " . count($list) . " عميل. شيل علامة اللي مش عايزه يستلم، وبعدين «تنفيذ». بتتبعت بالتدريج (حوالي 3 في الدقيقة) عشان الأرقام ما تتحظرش.", ['summary' => $text, 'kind' => 'broadcast', 'recipients' => $list]);
        }
        return ['text' => self::help()];
    }

    static function help() {
        return "أنا مساعد الواتساب — بنفّذ جوه المركز بس. جرّب:\n"
            . "• دور على محمد  /  دور على 0551234567  /  دور على كلمة «فريون»\n"
            . "• ابعت لـ 0551234567: الفني في الطريق\n"
            . "• ابعت لكل العملاء اللي تواصلنا معاهم الأسبوع ده: عرض غسيل المكيفات… ({name} = اسم العميل)\n"
            . "• وقف الرد الآلي النهارده  /  لبكره  /  3 ساعات  /  لحد ما أرجّعه\n"
            . "• وقف الرد الآلي للمحادثات الجديدة  /  وقف الرد الآلي على رقم 8890\n"
            . "• وقف الرد الآلي للعميل 0551234567  /  شغّل الرد الآلي  /  حالة الرد الآلي\n"
            . "• حالة الإرسال  /  وقف الإرسال الجماعي";
    }

    /* ======================= REST ======================= */
    static function chat(WP_REST_Request $req) {
        $b = $req->get_json_params() ?: [];
        $raw = trim(mb_substr((string) ($b['text'] ?? ''), 0, 2000));
        if ($raw === '') return ['text' => self::help()];
        $hist = '';
        foreach (array_slice((array) ($b['history'] ?? []), -6) as $h) $hist .= (($h['role'] ?? '') === 'user' ? 'المستخدم: ' : 'المساعد: ') . mb_substr((string) ($h['text'] ?? ''), 0, 300) . "\n";
        $cmd = self::rules($raw) ?: self::ai_parse($raw, $hist) ?: ['do' => 'help'];
        $out = self::run($cmd);
        $out['state'] = self::state();
        return $out;
    }

    static function confirm(WP_REST_Request $req) {
        $b = $req->get_json_params() ?: [];
        $id = preg_replace('/[^A-Za-z0-9]/', '', (string) ($b['id'] ?? ''));
        $t = get_transient('mwc_agent_' . $id);
        if (!$t) return ['text' => 'الأمر ده انتهى (أكتر من نص ساعة) — اطلبه تاني.', 'state' => self::state()];
        delete_transient('mwc_agent_' . $id);
        if (!empty($b['cancel'])) return ['text' => 'اتلغى 👍', 'state' => self::state()];
        $a = $t['a'];
        switch ($a['do']) {
            case 'bot_pause':
                update_option(self::PAUSE, $a['p'], false);
                self::log('bot_pause', self::pause_text($a['p']));
                return ['text' => '✅ ' . self::pause_text(), 'state' => self::state()];
            case 'bot_resume':
                delete_option(self::PAUSE); self::log('bot_resume', 'الرد الآلي رجع');
                return ['text' => '✅ 🟢 الرد الآلي رجع شغال.', 'state' => self::state()];
            case 'stop_queue':
                $n = count((array) get_option(self::QUEUE, [])); update_option(self::QUEUE, [], false);
                return ['text' => '✅ الإرسال الجماعي وقف — ' . $n . ' رسالة ما اتبعتتش.', 'state' => self::state()];
            case 'bot_contact':
                foreach ($a['phones'] as $p) MWC_Store::contact_upsert($p, ['bot' => $a['mode']]);
                return ['text' => '✅ ' . ($a['mode'] === 'off' ? 'الرد الآلي اتقفل للعميل ده.' : 'الرد الآلي رجع للعميل ده زي إعداد الرقم.'), 'state' => self::state()];
            case 'send':
                $done = []; $bad = [];
                $pick = array_map('strval', (array) ($b['pick'] ?? $a['phones']));
                foreach ($a['phones'] as $p) {
                    if (!in_array((string) $p, $pick, true)) continue;
                    $cid = self::chat_for($p, (int) ($b['account'] ?? 0));
                    if (!$cid) { $bad[] = $p . ' (مفيش رقم متصل)'; continue; }
                    $r = MWC_Rest::do_send($cid, ['type' => 'text', 'body' => $a['text']]);
                    if (is_wp_error($r) || (($r['status'] ?? '') === 'failed')) $bad[] = '0' . substr($p, -9) . ': ' . (is_wp_error($r) ? $r->get_error_message() : ($r['error'] ?? 'فشل'));
                    else $done[] = $cid;
                }
                return ['text' => ($done ? '✅ اتبعتت.' : '') . ($bad ? "\n⚠️ ما اتبعتتش: " . implode('، ', $bad) : ''), 'open' => $done ? $done[0] : 0, 'state' => self::state()];
            case 'broadcast':
                $pick = array_values(array_intersect(array_map('intval', (array) ($b['pick'] ?? [])), array_map('intval', $a['allowed'])));
                if (!$pick) return ['text' => 'ما اخترتش حد.', 'state' => self::state()];
                $job = 'j' . time();
                $q = get_option(self::QUEUE, []); $q = is_array($q) ? $q : [];
                foreach ($pick as $c) $q[] = ['chat' => $c, 'text' => $a['text'], 'job' => $job];
                update_option(self::QUEUE, $q, false);
                $jobs = get_option(self::JOBS, []); $jobs = is_array($jobs) ? $jobs : [];
                $jobs[$job] = ['n' => count($pick), 'sent' => 0, 'failed' => 0, 'text' => mb_substr($a['text'], 0, 120), 'at' => time(), 'by' => MWC_Users::name()];
                update_option(self::JOBS, array_slice($jobs, -20, null, true), false);
                self::log('broadcast', count($pick) . ' عميل: ' . mb_substr($a['text'], 0, 80));
                self::drain(3);
                return ['text' => '✅ اتجدولت لـ ' . count($pick) . ' عميل — بتتبعت بالتدريج (حوالي 3 في الدقيقة، يعني ~' . max(1, (int) ceil(count($pick) / 3)) . ' دقيقة). اسألني «حالة الإرسال» في أي وقت.', 'state' => self::state()];
        }
        return ['text' => 'أمر غير معروف', 'state' => self::state()];
    }

    /** طابور الجماعي: بيتبعت على نبض المركز كل دقيقة (mwc_tick) */
    static function drain($max = 3) {
        $q = get_option(self::QUEUE, []); if (!is_array($q) || !$q) return;
        if (get_transient('mwc_agent_lock')) return; set_transient('mwc_agent_lock', 1, 55);
        $jobs = get_option(self::JOBS, []); $jobs = is_array($jobs) ? $jobs : [];
        $prev = $GLOBALS['mwc_user_obj'] ?? null;
        $GLOBALS['mwc_user_obj'] = MWC_Users::owner() + ['name' => 'حملة: المساعد'];
        for ($i = 0; $i < $max && $q; $i++) {
            $it = array_shift($q);
            update_option(self::QUEUE, $q, false);   // قبل الإرسال: لو الطلب وقع، الرسالة ما تتبعتش مرتين
            $chat = MWC_Store::chat((int) $it['chat']);
            $ok = false;
            if ($chat) {
                $name = trim((string) ($chat['name'] ?: $chat['push_name']));
                $text = trim(preg_replace('/\s+([،,.!])/u', '$1', str_replace('{name}', $name, (string) $it['text'])));
                $r = MWC_Rest::do_send((int) $it['chat'], ['type' => 'text', 'body' => $text], 'حملة: المساعد');
                $ok = !is_wp_error($r) && (($r['status'] ?? '') !== 'failed');
            }
            if (isset($jobs[$it['job']])) $jobs[$it['job']][$ok ? 'sent' : 'failed']++;
        }
        $GLOBALS['mwc_user_obj'] = $prev;
        update_option(self::JOBS, $jobs, false);
        delete_transient('mwc_agent_lock');
    }

    static function state() {
        $q = get_option(self::QUEUE, []); $jobs = get_option(self::JOBS, []);
        return ['bot' => self::pause_text(), 'paused' => (bool) self::pause(), 'queue' => is_array($q) ? count($q) : 0, 'jobs' => is_array($jobs) ? array_slice(array_reverse($jobs, true), 0, 5, true) : []];
    }
    static function state_rest() { return self::state(); }
    static function log($type, $text) {
        if (method_exists('MWC_Store', 'log')) { try { MWC_Store::log($type, $text); } catch (\Throwable $e) {} }
    }
}
MWC_Agent::boot();
