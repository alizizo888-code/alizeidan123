<?php
if (!defined('ABSPATH')) exit;
if (is_file(__DIR__ . '/class-mwc-find.php')) require_once __DIR__ . '/class-mwc-find.php';   // البحث عن عميل وكارته
/**
 * 🤖 «كلّم نفسك» على خط المكتب (علي 2026-12-29): المالك بيكتب لنفسه على الرقم اللي آخره 31 (0536554731)،
 * والرد بيجيله في نفس المحادثة من ذكاء اصطناعي كامل: Claude من اشتراك علي (الـrelay على الـVPS، نفس «Claude من الاشتراك» بتاع الموقع)،
 * ومعاه كل أدوات السيستم اللي بيستعملها مدير ChatGPT (Mutqan_GPT): عروض أسعار، فواتير، طلبات، فنيين، رسايل واتساب، تقارير، الموقع…
 * - Claude بيرد JSON: كلام + أداة واحدة في الخطوة، والسيستم بينفذها ويرجّعله النتيجة، لحد 6 خطوات في الرسالة.
 * - أي حاجة بتبعت لعميل أو بتطلع ورقة مترقّمة أو بتغيّر فلوس/طلب (CONFIRM بتاع Mutqan_GPT) بتتكتب لعلي ويستنى «أيوه».
 * - ذاكرة واحدة للمحادثة (آخر 30 رسالة) في option mwc_self_mem.
 * - لو الاشتراك مش متاح: نفس الطلب بيروح لمحرك الذكاء بتاع الموقع (المجاني).
 * - الريكورد الصوتي بيتسمع (Mutqan_AI::transcribe) ويتعامل زي الكتابة، والرد أوله الكلام اللي اتفهم.
 * - بيشتغل على محادثة الرقم مع نفسه بس (mwc_self_lines، الافتراضي 536554731). الرد بيبدأ بـ 🤖 وما بيتردش عليه.
 * - سؤال عن عميل: customer_find (class-mwc-find.php)، والرد كارت كامل، وبعده الرقم لوحده في رسالة عشان يتنسخ بضغطة.
 * - الإيقاف: option mwc_self_on = 0.
 */
class MWC_Self {
    const MARK = '🤖 ', MEM = 'mwc_self_mem', PEND = 'mwc_self_pend', STEPS = 6;
    static function lines() { $l = get_option('mwc_self_lines', ['536554731']); return array_values(array_filter(array_map(function ($x) { return substr(preg_replace('/\D/', '', (string) $x), -9); }, (array) $l))); }
    static function t9($p) { return substr(preg_replace('/\D/', '', (string) $p), -9); }

    /** رسالة من الجوال: هي محادثة الخط مع نفسه؟ */
    static function from_phone($m, $chat, $acc) {
        if (get_option('mwc_self_on', '1') === '0' || !$chat || !$acc) return;
        $own = self::t9($acc['phone'] ?? ''); if ($own === '' || !in_array($own, self::lines(), true) || self::t9($chat['wa_id'] ?? '') !== $own) return;
        if (in_array($m['type'] ?? '', ['voice', 'audio'], true)) { self::later((int) $chat['id'], '', '', ['url' => (string) ($m['media_url'] ?? ''), 'mime' => (string) ($m['mime'] ?? '')]); return; }   // الريكورد بيتسمع (علي 2026-12-29)
        if (($m['type'] ?? '') !== 'text') return;
        $t = trim((string) ($m['body'] ?? '')); if ($t === '' || strpos($t, trim(self::MARK)) === 0 || get_transient('mwc_self_n_' . md5($t))) return;   // الرقم اللي بعتناه للنسخ مش سؤال
        self::later((int) $chat['id'], $t);
    }

    /** الرد بعد ما الواتساب ياخد رده (الويبهوك ما يستناش الذكاء) */
    static function later($chat_id, $text, $fixed = '', $voice = null) {
        register_shutdown_function(function () use ($chat_id, $text, $fixed, $voice) {
            if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            @set_time_limit(280); @ignore_user_abort(true);
            $head = '';
            if ($voice) {   // الريكورد ← كلام (Whisper على Groq، وبعده جيميناي)، وبعدها نفس الشغل بالظبط
                $text = self::hear($voice['url'], $voice['mime']);
                if ($text === '') { self::send($chat_id, 'ما قدرتش أسمع الريكورد ده. ابعته تاني أو اكتبه 🙏'); return; }
                $head = '🎤 «' . mb_substr($text, 0, 300) . "»\n\n";
            }
            self::$cards = [];
            try { $r = $fixed !== '' ? $fixed : self::turn($text); } catch (Throwable $e) { $r = 'حصل خطأ: ' . mb_substr($e->getMessage(), 0, 160); }
            if ($head !== '' && trim((string) $r) !== '') $r = $head . $r;
            if (trim((string) $r) !== '') self::send($chat_id, $r);
            foreach (self::$cards as $c) { self::send($chat_id, $c['text']); self::send($chat_id, $c['phone'], true); }
        });
    }
    /** ريكورد المركز (ملف في uploads) ← كلامه */
    static function hear($url, $mime, $wait = 5) {
        if (!class_exists('Mutqan_AI') || !method_exists('Mutqan_AI', 'transcribe')) return '';
        $up = wp_upload_dir(); $base = trailingslashit((string) $up['baseurl']); $url = preg_replace('~^http://~', 'https://', (string) $url); $base2 = preg_replace('~^http://~', 'https://', $base);
        if ($url === '' || strpos($url, '..') !== false || strpos($url, $base2) !== 0) return '';
        $path = trailingslashit((string) $up['basedir']) . rawurldecode(substr($url, strlen($base2)));
        for ($i = 0; $i < $wait && !is_file($path); $i++) sleep(2);   // الملف ممكن يكون لسه بيتحفظ
        if (!is_file($path) || filesize($path) > 15 * 1024 * 1024) return '';
        try { return trim((string) Mutqan_AI::transcribe((string) file_get_contents($path), (string) $mime)); } catch (Throwable $e) { return ''; }
    }
    static $cards = [], $found = [];
    /** $bare: الرسالة رقم بس من غير 🤖، فالضغطة المطوّلة «نسخ» بتاخد الرقم نضيف */
    static function send($chat_id, $r, $bare = false) {
        if (!class_exists('MWC_Rest')) return; $b = $bare ? trim((string) $r) : self::MARK . mb_substr(trim((string) $r), 0, 3800); if ($bare) set_transient('mwc_self_n_' . md5($b), 1, 90);
        $keep = function () use ($b) { return $b; }; add_filter('mwc_send_body', $keep, 999);   // ذيل إشعارات العمليات («جاي من / محادثة العميل») كان بيتزاد هنا على عميل غلط
        try { MWC_Rest::do_send($chat_id, ['type' => 'text', 'body' => $b], 'المساعد الذكي'); } finally { remove_filter('mwc_send_body', $keep, 999); }
    }

    /* ------------------------------------------------------------ the conversation */

    static function mem() { $m = get_option(self::MEM, []); return is_array($m) ? $m : []; }
    static function remember($role, $text) { $m = self::mem(); $m[] = ['r' => $role, 't' => mb_substr((string) $text, 0, 2500), 'at' => time()]; update_option(self::MEM, array_slice($m, -30), false); }
    static function yes($t) { return (bool) preg_match('~^\s*(أيوه|ايوه|ايوا|أيوا|اه|آه|نعم|تمام|نفذ|نفّذ|اعتمد|موافق|ابعت|اوكي|اوك|ok|yes)\s*[.!؟]*\s*$~iu', $t); }
    static function no($t) { return (bool) preg_match('~^\s*(لا|لأ|لاء|الغي|إلغي|الغاء|بلاش|لا تنفذ|cancel|no)\s*[.!؟]*\s*$~iu', $t); }

    static function turn($text) {
        if (!class_exists('Mutqan_GPT')) return 'أدوات السيستم مش متحمّلة على الموقع ده.';
        self::$found = []; self::$cards = []; self::remember('علي', $text);
        $pend = get_option(self::PEND, []);
        if (is_array($pend) && !empty($pend['tool']) && time() - (int) ($pend['at'] ?? 0) < 1800) {
            if (self::yes($text)) { delete_option(self::PEND); $r = self::exec($pend['tool'], (array) $pend['input'], (string) $pend['token']); $out = !empty($r['ok']) ? '✅ اتنفذ: ' . $pend['summary'] . self::brief($r['result'] ?? []) : 'ما اتنفذش: ' . ($r['error'] ?? 'خطأ'); self::remember('المساعد', $out); return $out; }
            if (self::no($text)) { delete_option(self::PEND); self::remember('المساعد', 'اتلغى.'); return 'تمام، لغيت. مفيش حاجة اتنفذت.'; }
            delete_option(self::PEND);   // كلام جديد: الأمر اللي مستني بيتلغى وما بيتنفذش بالغلط
        }
        $log = []; $say = '';
        for ($i = 0; $i < self::STEPS; $i++) {
            $j = self::think($log);
            $say = trim((string) ($j['say'] ?? ''));
            $tool = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($j['tool'] ?? '')));
            if ($tool === '' || $tool === 'null' || $tool === 'none') break;
            $in = is_array($j['input'] ?? null) ? $j['input'] : [];
            $r = self::exec($tool, $in, '');
            if (!empty($r['needs_confirmation'])) {
                update_option(self::PEND, ['tool' => $tool, 'input' => $in, 'token' => (string) $r['confirm_token'], 'summary' => (string) $r['summary'], 'at' => time()], false);
                $out = ($say !== '' ? $say . "\n\n" : '') . '📝 ' . $r['summary'] . "\n\nأنفّذ؟ ابعت «أيوه» أو «لأ».";
                self::remember('المساعد', $out); return $out;
            }
            $log[] = ['tool' => $tool, 'input' => $in, 'result' => !empty($r['ok']) ? ($r['result'] ?? []) : ['error' => $r['error'] ?? 'خطأ']];
        }
        if (class_exists('MWC_Find')) foreach (array_slice((array) ($j['cards'] ?? []), 0, 3) as $x) {   // كروت العملاء: من نتايج البحث اللي فوق بس
            $id = (int) (is_array($x) ? ($x['chat'] ?? 0) : $x); if (!isset(self::$found[$id])) continue; unset(self::$found[$id]); if ($c = MWC_Find::card($id, is_array($x) ? $x : [])) self::$cards[] = $c;
        }
        if (self::$cards) { if ($say === '') $say = 'لقيته 👇'; self::remember('المساعد', $say . "\n" . implode("\n\n", array_column(self::$cards, 'text'))); return $say; }
        if ($say === '') $say = $log ? 'خلصت.' : 'مش فاهم قصدك، وضّحلي أكتر.';
        self::remember('المساعد', $say); return $say;
    }

    static function exec($tool, $in, $token) {
        if ($tool === 'customer_find' && class_exists('MWC_Find')) { try { $r = MWC_Find::search($in); foreach ($r['customers'] ?? [] as $c) self::$found[(int) $c['chat']] = 1; return ['ok' => true, 'result' => $r]; } catch (Throwable $e) { return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 300)]; } }
        try { return Mutqan_GPT::run(['tool' => $tool, 'input' => $in] + ($token !== '' ? ['confirm_token' => $token] : [])); }
        catch (Throwable $e) { return ['ok' => false, 'error' => mb_substr($e->getMessage(), 0, 300)]; }
    }
    static function brief($res) {
        $L = []; foreach (['number' => 'رقم', 'viewUrl' => 'الرابط', 'open' => 'افتح', 'to' => 'إلى'] as $k => $lbl) if (!empty($res[$k]) && is_scalar($res[$k])) $L[] = $lbl . ': ' . $res[$k];
        if (!empty($res['totals']['net'])) $L[] = 'الإجمالي: ' . $res['totals']['net'] . ' ر.س';
        return $L ? "\n" . implode("\n", $L) : '';
    }

    /* ------------------------------------------------------------ Claude */

    static $cat = null;
    static function catalog() {
        if (self::$cat !== null) return self::$cat;
        $L = class_exists('MWC_Find') ? [MWC_Find::tool()] : [];
        foreach (Mutqan_GPT::catalog() as $t) { $props = array_keys((array) ($t['input']['properties'] ?? [])); $L[] = '- ' . $t['name'] . ($t['confirm'] ? ' [تأكيد]' : '') . ': ' . mb_substr((string) $t['description'], 0, 220) . ($props ? ' | مدخلات: ' . wp_json_encode($t['input'], JSON_UNESCAPED_UNICODE) : ''); }
        return self::$cat = mb_substr(implode("\n", $L), 0, 26000);
    }
    static function prompt($log) {
        $sit = class_exists('Mutqan_Agent') ? mb_substr((string) Mutqan_Agent::situation(), 0, 2500) : '';
        $hist = []; foreach (array_slice(self::mem(), -16) as $m) $hist[] = $m['r'] . ': ' . mb_substr($m['t'], 0, 700);
        $done = []; foreach ($log as $x) $done[] = 'أداة ' . $x['tool'] . ' ' . wp_json_encode($x['input'], JSON_UNESCAPED_UNICODE) . "\nالنتيجة: " . mb_substr(wp_json_encode($x['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, $x['tool'] === 'customer_find' ? 16000 : 2500);
        return "أنت المساعد الذكي الشخصي لعلي، صاحب «مجموعة أكسجين للصيانة والمقاولات العامة» و«متقن» (تكييف وغرف تبريد، مكة وجدة). علي بيكلمك من الواتساب على رقم المكتب، وإنت ماسك السيستم كله بالأدوات اللي تحت: عروض أسعار، فواتير، طلبات وأوامر شغل، فنيين، عملاء، رسايل واتساب، تقارير، المواقع.\n"
            . "## طريقتك\n- نفّذ اللي علي بيطلبه بنفسك بالأدوات، ما تقولش «روح افتح» ولا تديله خطوات. لو ناقصك معلومة لازمة (زي اسم العميل أو السعر) اسأله سؤال واحد قصير.\n- دوّر بأداة القراءة الأول لو محتاج (عميل بآخر رقمه، طلب، فاتورة) وبعدين نفّذ.\n- الأدوات المعلّمة [تأكيد] السيستم هيعرضها على علي ويستنى موافقته، فما تقولش إنها اتعملت.\n- ردك بالعامية المصرية، قصير ومنظم يتقري على الواتساب (سطور قصيرة، من غير جداول).\n"
            . "## لما علي يسأل عن عميل أو حد كلّمه\n- استعمل customer_find الأول (مش wa_inbox). words: كل صفة قالها في مجموعة لوحدها بمرادفاتها السعودية والمصرية. الريكورد ممكن يتسمع غلط (مثال: «الماسات» = «المقاسات»)، فحط الكلمة الصح كمان. «امبارح» = from و to بتاريخ امبارح.\n"
            . "- اقرا talk بتاع كل نتيجة وقارنه بكلام علي. لو واحد مطابق بوضوح ابعت كارته لوحده. لو محتار بين كذا واحد ابعت لحد 3 كروت وقول ليه محتار. ما تبعتش حد مالوش علاقة لمجرد إنه بعت لوكيشن. لو مفيش، جرّب مرة كمان بكلمات أوسع قبل ما تقول مفيش.\n"
            . "- الكارت: cards = [{\"chat\": رقم chat من النتيجة, \"need\": \"طالب إيه بالتفصيل\", \"time\": \"الموعد لو اتقال\", \"deal\": \"اللي اتفقوا عليه: السعر أو المعاينة أو الخطوة الجاية\"}]. اللي مش مكتوب في talk أو order سيبه فاضي وما تخمّنش. السيستم بيزود لوحده الرقم والعنوان واللوكيشن والمصدر ولينك المحادثة، فما تكررهمش في say.\n"
            . "## الرد\nرد بـ JSON بس، من غير أي كلام قبله أو بعده:\n{\"say\": \"كلامك لعلي\", \"tool\": \"اسم الأداة أو null\", \"input\": {}, \"cards\": []}\nأداة واحدة في الرد. لو استعملت أداة هبعتلك نتيجتها وتكمّل. لما تخلص خلي tool = null وقول النتيجة في say.\n\n"
            . "## الأدوات\n" . self::catalog() . "\n\n"
            . ($sit !== '' ? "## الوضع دلوقتي\n$sit\n\n" : '')
            . '## التاريخ ' . wp_date('Y-m-d H:i l', null, new DateTimeZone('Asia/Riyadh')) . " بتوقيت السعودية\n\n## المحادثة\n" . implode("\n", $hist)
            . ($done ? "\n\n## اللي اتنفذ في الرسالة دي\n" . implode("\n\n", $done) : '');
    }
    static function think($log) {
        $p = self::prompt($log); if (mb_strlen($p) > 58000) $p = mb_substr($p, 0, 20000) . "\n…\n" . mb_substr($p, -37000);
        $t = self::claude($p);
        if ($t === null && class_exists('Mutqan_AI')) {   // الاشتراك مش متاح: محرك الموقع
            try { $r = Mutqan_AI::run($p, ['json' => true, 'tier' => 'high', 'temperature' => 0.2, 'feature' => 'office_line'], ['id' => 'office', 'role' => 'owner', 'kind' => 'user', 'powers' => ['read', 'write', 'manage']]); if (is_array($r['json'] ?? null)) return $r['json']; $t = (string) ($r['text'] ?? ''); } catch (Throwable $e) { return ['say' => 'الذكاء مش متاح دلوقتي: ' . mb_substr($e->getMessage(), 0, 120)]; }
        }
        $j = self::json((string) $t);
        return $j ?: ['say' => trim((string) $t)];
    }
    static function json($t) { if (preg_match('~\{.*\}~su', $t, $m)) { $j = json_decode($m[0], true); if (is_array($j)) return $j; } return null; }
    /** «Claude من الاشتراك» (الـrelay على الـVPS) — نفس الإعدادات اللي الموقع بيستعملها */
    static function claude($prompt) {
        if (!class_exists('Mutqan_AI')) return null;
        $c = (array) (Mutqan_AI::settings()['providers']['claude_sub'] ?? []);
        if (strlen((string) ($c['key'] ?? '')) < 32 || !preg_match('#^https://#', (string) ($c['url'] ?? ''))) return null;
        $raw = wp_json_encode(['ts' => time(), 'prompt' => $prompt, 'json' => true, 'model' => get_option('mwc_self_model', 'claude-sonnet-5-5'), 'max' => 110]);
        $r = wp_remote_post(rtrim((string) $c['url'], '/') . '/ask', ['timeout' => 125, 'headers' => ['Content-Type' => 'application/json', 'x-mq-sig' => hash_hmac('sha256', $raw, (string) $c['key'])], 'body' => $raw]);
        if (is_wp_error($r)) return null;
        $d = json_decode((string) wp_remote_retrieve_body($r), true);
        if ((int) wp_remote_retrieve_response_code($r) === 200 && !empty($d['ok']) && is_string($d['text'] ?? null)) { update_option('mwc_self_acct', ['n' => (int) ($d['acct'] ?? 1), 'at' => time()], false); return $d['text']; }   // أنهي حساب Claude رد (1 أو 2)
        return null;
    }
}
add_action('mwc_from_phone', ['MWC_Self', 'from_phone'], 30, 3);
