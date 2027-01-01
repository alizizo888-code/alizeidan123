<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎚️ استوديو الصوت (علي 2026-12-30): كل الصوت من سيرفرنا (مشروع mq-voice على الـVPS)، من غير API ولا توكن ولا حصة.
 * - نص ← صوت بنبرة وتخن وهيبة. - تسجيل ← نص ← نفس صوت الشركة، أو نفس أداء علي بعد التظبيط. - مكتبة لكل اللي اتعمل. - ردود بيتعلمها من رد الفريق على العملاء.
 * الإيقاف: option mwc_voice[on]=0 (كل حاجة ترجع لـGemini زي الأول). الرجوع الكامل: امسح الملف ده وstudio.js.
 */
class MWC_Voice {
    const URL = 'https://vps.oxygen11.com', OPT = 'mwc_voice', DB = 1, MAX = 1500;
    const DEF = ['on' => 1, 'voice' => 9, 'tone' => 'friendly', 'thick' => 2, 'awe' => 0, 'speed' => 1, 'keep' => 1, 'fallback' => 0, 'learn' => 1, 'auto' => 1, 'hear' => 0];
    const VOICES = [9 => ['عبدالعزيز', 'تخين وفخم'], 6 => ['سالم', 'عميق وثابت'], 7 => ['ناصر', 'غليظ ومتصل'], 8 => ['خالد', 'هادي ومتزن']], ENG = 2;   // رجالي بس. ENG بيزيد مع كل تعديل في المحرك عشان الجمل القديمة تتعمل من جديد
    const TONES = ['friendly' => 'ودودة', 'formal' => 'رسمية', 'system' => 'نظامية', 'sharp' => 'حادة', 'comic' => 'كوميدية'];

    /* ---------- الإعدادات ---------- */
    static function cfg() { $o = get_option(self::OPT, []); return array_merge(self::DEF, is_array($o) ? $o : []); }
    static function on() { return !empty(self::cfg()['on']) && (string) get_option('mwc_pdf_key', '') !== ''; }
    /** أي إعدادات جاية من الشاشة بتتقص على المسموح */
    static function clean($p, $base = null) {
        $b = $base ?: self::cfg(); $n = function ($k, $a, $z) use ($p, $b) { $v = isset($p[$k]) && is_numeric($p[$k]) ? (float) $p[$k] : (float) $b[$k]; return round(max($a, min($z, $v)), 2); };
        $v = isset($p['voice']) ? (int) $p['voice'] : (int) $b['voice']; $t = (string) ($p['tone'] ?? $b['tone']);
        return ['voice' => isset(self::VOICES[$v]) ? $v : 9, 'tone' => isset(self::TONES[$t]) ? $t : 'friendly', 'thick' => $n('thick', 0, 10), 'awe' => $n('awe', 0, 10), 'speed' => $n('speed', .7, 1.4)];
    }

    /* ---------- الكلام مع السيرفر ---------- */
    static function call($path, $data, $timeout = 60) {
        $pem = (string) get_option('mwc_pdf_key', ''); if ($pem === '') throw new Exception('استوديو الصوت مش متربط');
        for ($k = 0; ; $k++) {
            $raw = wp_json_encode(['ts' => time(), 'n' => wp_generate_password(12, false), 'kind' => 'voice', 'path' => '/studio/' . $path] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); $sig = '';
            if (!openssl_sign($raw, $sig, $pem, OPENSSL_ALGO_SHA256)) throw new Exception('توقيع الطلب فشل');
            $r = wp_remote_post(self::URL . '/studio/' . $path, ['timeout' => $timeout, 'headers' => ['Content-Type' => 'application/json', 'x-mq-sig' => base64_encode($sig)], 'body' => $raw]);
            $c = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r); $j = $c ? json_decode((string) wp_remote_retrieve_body($r), true) : null;
            if ($c === 200 && !empty($j['ok'])) return $j; $e = (string) ($j['error'] ?? '');
            if ($c === 400) throw new Exception($e === 'long' ? 'التسجيل أطول من دقيقتين' : ($e === 'text' ? 'اكتب كلام يتقال' : 'الملف ده مش تسجيل صوتي مفهوم'));
            if ($k || !in_array($c, [502, 503, 504], true)) throw new Exception($e === 'busy' ? 'الاستوديو مشغول دلوقتي، جرّب بعد دقيقة' : 'سيرفر الصوت مش بيرد دلوقتي، جرّب بعد دقيقة');
            sleep(2);
        }
    }

    /* ---------- الملفات ---------- */
    static function dir() { $u = wp_upload_dir(); return [rtrim($u['basedir'], '/') . '/mwc-studio', rtrim($u['baseurl'], '/') . '/mwc-studio']; }
    static function wav_dur($f) { $h = (string) @file_get_contents($f, false, null, 0, 44); $r = strlen($h) === 44 ? (unpack('V', substr($h, 28, 4))[1] ?? 0) : 0; return $r > 0 ? round((filesize($f) - 44) / $r, 1) : 0; }
    static function store($b64, $name) {
        [$d, $u] = self::dir(); if (!is_dir($d)) { wp_mkdir_p($d); @file_put_contents("$d/index.html", ''); @file_put_contents("$d/.htaccess", "Options -Indexes\n"); }
        $raw = base64_decode((string) $b64); if (strlen($raw) < 2000 || substr($raw, 0, 4) !== 'RIFF') throw new Exception('الصوت رجع ناقص، جرّب تاني'); $t = "$d/$name.tmp" . wp_generate_password(5, false);
        if (@file_put_contents($t, $raw) === false || !@rename($t, "$d/$name")) throw new Exception('الصوت اتعمل بس ما اتحفظش على الموقع'); return ['url' => "$u/$name", 'dur' => self::wav_dur("$d/$name")];
    }
    static function say($t) { $t = class_exists('Mutqan_VoiceReply') ? Mutqan_VoiceReply::speakable($t) : $t; return trim(mb_substr(preg_replace('/[*_#`]/u', '', (string) $t), 0, self::MAX)); }
    /** اسم الملف من الكلام والإعدادات: نفس الجملة بنفس الإعدادات = نفس الملف */
    static function name($say, $o) { return substr(hash_hmac('sha256', self::ENG . '|' . $say . '|' . wp_json_encode($o), wp_salt()), 0, 32) . '.wav'; }
    static function have($say, $o) { [$d, $u] = self::dir(); $n = self::name($say, $o); return is_readable("$d/$n") ? ['url' => "$u/$n", 'dur' => self::wav_dur("$d/$n")] : null; }
    static function make($text, $o = null, $timeout = 60) {
        $o = self::clean((array) $o); $say = self::say($text); if ($say === '') throw new Exception('اكتب كلام يتقال'); if ($f = self::have($say, $o)) return $f + ['cached' => true];
        return self::store(self::call('tts', ['text' => $say] + $o, $timeout)['audio'], self::name($say, $o));
    }

    /* ---------- الربط بالنظام كله ---------- */
    /** صوت الرسالة الجاهزة: القديم المسجّل (لو «سيب القديم» شغالة) أو صوت الاستوديو بالإعدادات المعتمدة */
    static function pick($text, $old) { if (!self::on() || ($old && !empty(self::cfg()['keep']))) return $old; $f = self::have(self::say($text), self::clean([])); return $f ? ['url' => $f['url'], 'dur' => max(1, (int) round($f['dur']))] : null; }
    /** بديل MWC_Status::tts. null = الاستوديو مقفول، أو واقع ومسموح بـGemini احتياطي */
    static function quick($text) {
        if (!self::on()) return null; try { $f = self::make($text, null, 45); return ['ok' => true, 'url' => $f['url'], 'cached' => !empty($f['cached'])]; }
        catch (\Throwable $e) { return empty(self::cfg()['fallback']) ? ['ok' => false, 'error' => $e->getMessage()] : null; }
    }
    /** أي صوت راجل بيتطلب من Gemini في الموقع (رد صوتي، تنبيهات، زر استماع) بيتعمل عندنا. أصوات ESOO والحكايات برّه */
    static function shim($pre, $args, $url) {
        if ($pre !== false || strpos((string) $url, 'generativelanguage.googleapis.com') === false || strpos((string) $url, 'generateContent') === false) return $pre; $raw = $args['body'] ?? ''; if (!is_string($raw) || strpos($raw, 'prebuiltVoiceConfig') === false || !self::on()) return $pre;
        $j = json_decode($raw, true); $v = (string) ($j['generationConfig']['speechConfig']['voiceConfig']['prebuiltVoiceConfig']['voiceName'] ?? ''); $t = (string) ($j['contents'][0]['parts'][0]['text'] ?? '');
        if (!in_array($v, ['Charon', 'Orus', 'Iapetus'], true) || !preg_match('/^You are (?:the|a) [^\n]*?(?:Text|Sentence):[ \t]*\n(.+)$/su', $t, $m)) return $pre;
        $o = self::clean([]); if ($v === 'Orus') $o = ['tone' => 'sharp', 'awe' => max(3, $o['awe'])] + $o; elseif ($v === 'Iapetus') $o = ['tone' => 'formal'] + $o;
        try { $a = self::call('tts', ['text' => self::say($m[1]), 'rate' => 24000, 'fmt' => 'pcm'] + $o, max(20, min(60, (int) ($args['timeout'] ?? 45)))); }
        catch (\Throwable $e) { return empty(self::cfg()['fallback']) ? new WP_Error('mwc_voice', $e->getMessage()) : $pre; }
        return ['headers' => [], 'body' => wp_json_encode(['candidates' => [['content' => ['parts' => [['inlineData' => ['mimeType' => 'audio/L16;codec=pcm;rate=24000', 'data' => $a['audio']]]]]]]]), 'response' => ['code' => 200, 'message' => 'OK'], 'cookies' => [], 'filename' => null];
    }

    /* ---------- صياغة النبرة: قواعد ثابتة، من غير ذكاء ---------- */
    static function dress($t, $tone) {
        $t = trim((string) $t); if ($t === '') return ''; $W = [
            'formal' => ['الحين' => 'الآن', 'ياليت' => 'نأمل منك', 'وش' => 'ما', 'إيش' => 'ما', 'ايش' => 'ما', 'وين' => 'أين', 'نبغى' => 'نرغب', 'تبغى' => 'ترغب', 'عشان' => 'لأجل', 'بكره' => 'غداً', 'أبشر' => 'على الرحب والسعة', 'زي' => 'مثل'],
            'friendly' => ['الآن' => 'الحين', 'غداً' => 'بكره', 'نرغب' => 'نبغى', 'ترغب' => 'تبغى', 'أين' => 'وين'], 'comic' => ['الآن' => 'الحين', 'غداً' => 'بكره', 'ترغب' => 'تبغى', 'أين' => 'وين']];
        foreach ($W[$tone] ?? [] as $a => $b) $t = preg_replace('/(?<![\p{L}\p{M}])' . $a . '(?![\p{L}\p{M}])/u', $b, $t);
        $hi = (bool) preg_match('/^\s*(?:السلام عليكم|و?عليكم السلام|أهلا|اهلا|هلا|مرحب|حياك|يا هلا|عميلنا|تنبيه|عزيزي|خبر عاجل|المكيف يسلّم)/u', $t); $end = preg_match('/[.!؟?]$/u', $t) ? $t : $t . '.'; $tail = (bool) preg_match('/شاكرين|شكرا|في أمان|مع تحيات|بخدمتك|في الخدمة/u', $t);
        if ($tone === 'formal') return ($hi ? '' : 'السلام عليكم ورحمة الله وبركاته. ') . $end . ($tail ? '' : ' شاكرين لك ثقتك.');
        if ($tone === 'friendly') return ($hi ? '' : 'يا هلا والله، ') . $end . ($tail ? '' : ' وحنا بخدمتك في أي وقت.');
        if ($tone === 'system') return ($hi ? '' : 'عميلنا العزيز. ') . $end;
        if ($tone === 'sharp') return ($hi ? '' : 'تنبيه مهم. ') . $end;
        if ($tone === 'comic') { $A = ['المكيف يسلّم عليك ويقول: ', 'خبر عاجل من عالم التكييف! ', 'يا هلا باللي مكيفه مزعّله! ']; return ($hi ? '' : $A[crc32($t) % 3]) . $end; }
        return $end;
    }

    /* ---------- المكتبة ---------- */
    static function tb() { return MWC_Store::t('voice'); }
    static function install() {
        if ((int) get_option('mwc_voice_db', 0) >= self::DB) return; global $wpdb; if (!function_exists('dbDelta')) require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta('CREATE TABLE ' . self::tb() . " (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            kind VARCHAR(8) NOT NULL DEFAULT 'gen',
            title VARCHAR(120) NOT NULL DEFAULT '',
            body TEXT NULL,
            url VARCHAR(400) NOT NULL DEFAULT '',
            dur DECIMAL(6,1) NOT NULL DEFAULT 0,
            opts VARCHAR(255) NOT NULL DEFAULT '',
            fav TINYINT(1) NOT NULL DEFAULT 0,
            hits INT NOT NULL DEFAULT 0,
            h CHAR(32) NOT NULL DEFAULT '',
            who VARCHAR(80) NOT NULL DEFAULT '',
            ts INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY h (h),
            KEY kind (kind, ts)
        ) " . $wpdb->get_charset_collate() . ';'); update_option('mwc_voice_db', self::DB, false);
    }
    /** kind: gen = من الاستوديو، rec = تسجيل متظبط، learn = رد مقترح مستني قرار، no = مرفوض (عشان ما يرجعش) */
    static function put($kind, $title, $body, $f, $o, $x = []) {
        global $wpdb; self::install(); $h = md5($kind === 'learn' ? 'L|' . self::norm($body) : (string) ($f['url'] ?? '') . '|' . $body); $id = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::tb() . ' WHERE h=%s', $h));
        $t = mb_substr($title !== '' ? $title : preg_replace('/\s+/u', ' ', (string) $body), 0, $title !== '' ? 100 : 34); $row = ['kind' => $kind, 'title' => $t, 'body' => mb_substr((string) $body, 0, self::MAX), 'url' => (string) ($f['url'] ?? ''), 'dur' => (float) ($f['dur'] ?? 0), 'opts' => wp_json_encode($o), 'ts' => time()] + $x;
        if ($id) $wpdb->update(self::tb(), ['ts' => time()], ['id' => $id]); else { $wpdb->insert(self::tb(), $row + ['h' => $h, 'who' => (string) MWC_Users::name()]); $id = (int) $wpdb->insert_id; } return self::get($id);
    }
    static function get($id) { global $wpdb; $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::tb() . ' WHERE id=%d', (int) $id), ARRAY_A); return $r ? self::out($r) : null; }
    static function out($r) { return ['id' => (int) $r['id'], 'kind' => $r['kind'], 'title' => $r['title'], 'text' => (string) $r['body'], 'url' => $r['url'], 'dur' => (float) $r['dur'], 'opts' => json_decode((string) $r['opts'], true) ?: null, 'fav' => (int) $r['fav'], 'hits' => (int) $r['hits'], 'ts' => (int) $r['ts']]; }
    static function items($kinds, $n = 200) { global $wpdb; self::install(); $k = "'" . implode("','", array_map('sanitize_key', $kinds)) . "'"; return array_map([__CLASS__, 'out'], (array) $wpdb->get_results('SELECT * FROM ' . self::tb() . " WHERE kind IN ($k) ORDER BY fav DESC, " . (in_array('learn', $kinds, true) ? 'hits DESC' : 'ts DESC') . ', id DESC LIMIT ' . (int) $n, ARRAY_A)); }

    /* ---------- بيتعلم من ردود الفريق ---------- */
    static function norm($t) { $t = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', (string) $t); $t = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $t); return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($t))); }
    static function like($a, $b) { $i = count(array_intersect($a, $b)); return $i / max(1, count($a) + count($b) - $i); }
    const TOPIC = ['الترحيب' => 'سلام|مرحب|هلا|صباح|مساء', 'السعر' => 'بكم|بكام|كم |سعر|تكلف|عرض|خصم', 'الموعد' => 'متي|موعد|اليوم|بكره|الحين|الساعه|وقت', 'الموقع' => 'موقع|وين|فين|حي |شارع|لوكيشن', 'العطل' => 'يبرد|خربان|عطل|ينقط|مويه|صوت|ريحه|صيانه|يشتغل', 'الغسيل' => 'غسيل|تنظيف|غسل', 'التركيب' => 'تركيب|فك|نقل', 'غرف التبريد' => 'غرف|تبريد|تجميد|ثلاج', 'التأخير' => 'تاخر|وينكم|ما وصل|انتظر', 'الضمان' => 'ضمان', 'الدفع' => 'تحويل|حساب|ادفع|كاش|شبكه', 'الشكر' => 'شكر|تسلم|يعطيك'];
    static function topic($q) { $q = self::norm($q) . ' '; foreach (self::TOPIC as $k => $r) if (preg_match('/(?:^| )(?:ال|و|ب|لل)?(?:' . $r . ')/u', $q)) return $k; return 'عام'; }
    /** «٤ دقايق» و«ساعتين» بتبقى خانة وقت، فالرد ينفع كل مرة */
    static function slot($t) { return trim(preg_replace('/(?:[\d٠-٩]+|ربع|نص|نصف|ثلث)\s*(?:دقيقه|دقيقة|دقايق|دقائق|دقيقتين|ساعه|ساعة|ساعات)(?![\p{L}])|(?<![\p{L}])(?:ساعتين|دقيقتين)(?![\p{L}])/u', '{time}', (string) $t)); }
    /** رد ينفع يتقال لأي عميل: مفيهوش أرقام ولا لينكات ولا عناوين */
    static function general($t) { $n = mb_strlen($t); return $n >= 12 && $n <= 240 && !preg_match('~[\d٠-٩@]|https?:|www\.|/~u', $t) && preg_match('/\p{Arabic}{3}/u', $t) && count(explode(' ', self::norm($t))) >= 3; }
    /** أزواج (كلام العميل، رد الفريق) ← مجموعات ردود متشابهة اتقالت لأكتر من عميل. $rows مترتبة بالمحادثة والوقت */
    static function mine($rows, $skip) {
        $q = []; $G = []; $cur = 0;
        foreach ($rows as $r) {
            $c = (int) $r['chat_id']; if ($c !== $cur) { $cur = $c; $q = []; } $b = trim((string) $r['body']); $heard = strpos($b, self::EAR) === 0; if ($heard) $b = trim(mb_substr($b, mb_strlen(self::EAR)));
            if ($r['direction'] === 'in') { $q[] = [$b, (int) $r['ts']]; if (count($q) > 4) array_shift($q); continue; }
            $who = (string) $r['sender']; $human = $who === '' || !preg_match('/المساعد|البوت|النظام|حملة|ترويج|الذكاء/u', $who); $ask = $q && $r['ts'] - end($q)[1] < 12 * 3600 ? implode(' ', array_column($q, 0)) : ''; $q = [];
            if (!$human || $ask === '') continue; foreach (array_filter([trim((string) ($r['name'] ?? '')), trim((string) ($r['push_name'] ?? ''))], function ($x) { return mb_strlen($x) > 2; }) as $nm) $b = trim(preg_replace('/\s*(?:يا\s+)?' . preg_quote($nm, '/') . '/u', '', $b)); $b = self::slot($b);
            if (!self::general($b)) continue; $w = array_values(array_unique(explode(' ', self::norm($b)))); $hit = -1; $best = .6; foreach ($G as $i => $g) { $s = self::like($w, $g['w']); if ($s >= $best) { $best = $s; $hit = $i; } }
            if ($hit < 0) { $G[] = ['w' => $w, 't' => $heard ? [] : [$b => 1], 'h' => $heard ? [$b => 1] : [], 'c' => [$c => 1], 'k' => $heard ? [] : [$c => 1], 'q' => [self::topic($ask) => 1]]; continue; }
            $z = $heard ? 'h' : 't'; $G[$hit][$z][$b] = ($G[$hit][$z][$b] ?? 0) + 1; $G[$hit]['c'][$c] = 1; if (!$heard) $G[$hit]['k'][$c] = 1; $k = self::topic($ask); $G[$hit]['q'][$k] = ($G[$hit]['q'][$k] ?? 0) + 1;
        }
        $S = array_map(function ($t) { return array_values(array_unique(explode(' ', self::norm($t)))); }, $skip); $out = [];
        foreach ($G as $g) { if (count($g['c']) < 2) continue; foreach ($S as $s) if (self::like($g['w'], $s) >= .7) continue 2; $T = $g['t'] ?: $g['h']; arsort($T); arsort($g['q']); $out[] = ['text' => (string) array_key_first($T), 'topic' => (string) array_key_first($g['q']), 'n' => count($g['c']), 'sure' => count($g['k'])]; }
        usort($out, function ($a, $b) { return $b['n'] <=> $a['n']; }); return array_slice($out, 0, 40);
    }
    static function learn($days = 60) {
        global $wpdb; self::install(); $M = MWC_Store::t('messages'); $C = MWC_Store::t('chats'); $K = MWC_Store::t('contacts'); $A = MWC_Store::t('accounts');
        $ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT m.chat_id FROM $M m JOIN $C c ON c.id=m.chat_id JOIN $A a ON a.id=c.account_id WHERE m.direction='in' AND m.ts>%d AND a.role<>'outreach' GROUP BY m.chat_id ORDER BY MAX(m.ts) DESC LIMIT 900", time() - $days * 86400))); if (!$ids) return 0; $rows = [];
        foreach (array_chunk($ids, 150) as $p) $rows = array_merge($rows, (array) $wpdb->get_results($wpdb->prepare("SELECT m.chat_id, m.direction, m.sender, m.ts, LEFT(m.body,400) body, k.name, k.push_name FROM $M m JOIN $C c ON c.id=m.chat_id JOIN $K k ON k.id=c.contact_id WHERE m.chat_id IN (" . implode(',', $p) . ") AND (m.type='text' OR (m.type='voice' AND (m.direction='in' OR m.body<>''))) AND m.deleted_at=0 AND m.ts>%d ORDER BY m.chat_id, m.ts, m.id LIMIT 12000", time() - $days * 86400), ARRAY_A));
        $skip = array_column(MWC_Status::ready_list(), 'text'); foreach ($wpdb->get_col('SELECT body FROM ' . self::tb() . " WHERE kind IN ('learn','no')") as $t) $skip[] = $t; $n = 0;
        $mine = count(array_filter(MWC_Status::ready_list(), function ($r) { return strpos((string) $r['key'], 'auto') === 0; })); $new = 0;
        foreach (self::mine($rows, $skip) as $x) {   // مكتوب واتقال لـ3 عملاء أو أكتر: يدخل المكتبة لوحده. أقل من كده أو متفرّغ من تسجيل (ممكن فيه كلمة غلط): مقترح
            $n++; if (!empty(self::cfg()['auto']) && $x['sure'] >= 3 && $mine + $new < 30 && $new < 5) { $t = mb_substr(trim(str_replace('{time}', '', preg_replace('/\s+/u', ' ', $x['text']))), 0, 26); $r = MWC_Status::ready_one(['put' => ['key' => 'auto' . substr(md5(self::norm($x['text'])), 0, 10), 'title' => $t, 'text' => $x['text']]]); if (!is_wp_error($r)) { $new++; continue; } }
            self::put('learn', $x['topic'], $x['text'], null, null, ['hits' => $x['n']]);
        }
        return $n;
    }
    const EAR = '🎧 ';
    /** مقفول (2027-01-01): Whisper small بيغلط كتير في كلام الفريق باللهجة. ما يتفتحش غير مع موديل أدق. تسجيلات الفريق من الجوال بتتفرّغ على سيرفرنا بالليل (1 لـ9 الصبح، واحد كل دقيقة)، والكلام بيتكتب تحت التسجيل وبيدخل في البحث والتعلم */
    static function hear() {
        global $wpdb; $M = MWC_Store::t('messages'); $q = 'SELECT id, media_url, duration FROM ' . $M . " WHERE direction='out' AND type='voice' AND body='' AND sender='' AND media_url<>'' AND deleted_at=0 AND id>%d AND ts>%d AND duration BETWEEN 2 AND 60 ORDER BY id LIMIT 1";
        $r = $wpdb->get_row($wpdb->prepare($q, (int) get_option('mwc_voice_ear', 0), time() - 45 * 86400), ARRAY_A); if (!$r) return false;
        $u = wp_upload_dir(); $b = rtrim($u['baseurl'], '/') . '/'; $f = strpos($r['media_url'], $b) === 0 ? rtrim($u['basedir'], '/') . '/' . substr($r['media_url'], strlen($b)) : ''; $ok = $f !== '' && strpos($f, '..') === false && is_readable($f) && filesize($f) < 6000000;
        if ($ok) { $t = trim((string) self::call('stt', ['audio' => base64_encode((string) file_get_contents($f))], 110)['text']); if (mb_strlen($t) > 3) $wpdb->update($M, ['body' => self::EAR . mb_substr($t, 0, 1200)], ['id' => (int) $r['id'], 'body' => '']); }
        update_option('mwc_voice_ear', (int) $r['id'], false); return true;
    }
    /** كل دقيقة: صوت واحد ناقص يتجهز. وكل يوم بعد 9 الصبح (بعد ما التفريغ يخلص): يتعلم من الجديد */
    static function tick() {
        if (!self::on()) return; $c = self::cfg(); $h = (int) MWC_Store::riyadh('G'); $day = MWC_Store::riyadh('Y-m-d');
        if (!empty($c['learn']) && get_option('mwc_voice_day') !== $day && $h >= 9) { update_option('mwc_voice_day', $day, false); self::learn(); return; }
        if (!empty($c['hear']) && $h >= 1 && $h < 9 && !get_transient('mwc_voice_deaf')) {
            try { if (self::hear()) return; set_transient('mwc_voice_deaf', 1, 30 * MINUTE_IN_SECONDS); } catch (\Throwable $e) { if (strpos($e->getMessage(), 'الملف ده') === 0) { global $wpdb; update_option('mwc_voice_ear', (int) $wpdb->get_var($wpdb->prepare('SELECT MIN(id) FROM ' . MWC_Store::t('messages') . " WHERE direction='out' AND type='voice' AND body='' AND sender='' AND media_url<>'' AND deleted_at=0 AND id>%d AND ts>%d AND duration BETWEEN 2 AND 60", (int) get_option('mwc_voice_ear', 0), time() - 45 * 86400)), false); } else set_transient('mwc_voice_deaf', 1, 10 * MINUTE_IN_SECONDS); return; }
        }
        if (get_transient('mwc_voice_rest')) return;
        try {
            foreach (MWC_Status::ready_list() as $x) { if (preg_match('/\{(tech|time|fault|order)\}/', (string) $x['text']) || !class_exists('MWC_Ready_Warm')) continue; $t = MWC_Ready_Warm::text((string) $x['text']); if ($t === '' || MWC_Status::tts_file($t)) continue; self::make($t); return; }
            global $wpdb; self::install(); $r = $wpdb->get_row('SELECT id, body FROM ' . self::tb() . " WHERE kind='learn' AND url='' ORDER BY hits DESC LIMIT 1", ARRAY_A); if ($r) { $f = self::make($r['body']); $wpdb->update(self::tb(), ['url' => $f['url'], 'dur' => $f['dur'], 'opts' => wp_json_encode(self::clean([]))], ['id' => (int) $r['id']]); return; }
            set_transient('mwc_voice_rest', 1, 15 * MINUTE_IN_SECONDS);
        } catch (\Throwable $e) { set_transient('mwc_voice_rest', 1, 10 * MINUTE_IN_SECONDS); }
    }

    /* ---------- الشاشة ---------- */
    static function rest(WP_REST_Request $q) {
        $no = function ($m, $c = 403) { return new WP_Error('mwc_voice', $m, ['status' => $c]); }; if (!MWC_Users::can('chat_send')) return $no('مالكش صلاحية الإرسال'); $own = MWC_Users::can('settings');
        if ($q->get_method() !== 'POST' && $q->get_param('lite')) return ['cfg' => self::cfg(), 'tones' => self::TONES, 'items' => self::items(['gen', 'rec'], 80)];
        if ($q->get_method() !== 'POST') { $h = wp_remote_get(self::URL . '/studio/health', ['timeout' => 6]); return ['cfg' => self::cfg(), 'up' => !is_wp_error($h) && (int) wp_remote_retrieve_response_code($h) === 200, 'own' => $own, 'voices' => array_map(function ($k, $v) { return ['id' => $k, 'name' => $v[0], 'about' => $v[1]]; }, array_keys(self::VOICES), self::VOICES), 'tones' => self::TONES, 'items' => self::items(['gen', 'rec']), 'drafts' => $own ? self::items(['learn'], 60) : []]; }
        $p = $q->get_json_params() ?: []; $o = self::clean((array) ($p['opts'] ?? [])); $id = (int) ($p['id'] ?? 0); @set_time_limit(200);
        try {
            switch ((string) ($p['op'] ?? '')) {
                case 'dress': return ['text' => self::dress(mb_substr((string) ($p['text'] ?? ''), 0, self::MAX), $o['tone'])];
                case 'make': $t = trim(mb_substr(sanitize_textarea_field((string) ($p['text'] ?? '')), 0, self::MAX)); $f = self::make($t, $o, 90); return ['item' => self::put('gen', '', $t, $f, $o)];
                case 'stt': case 'recolor':
                    $a = (string) ($p['audio'] ?? ''); if ($a === '' || strlen($a) > 13000000) return $no('التسجيل فاضي أو كبير', 400); if (!preg_match('~^[A-Za-z0-9+/=]+$~', $a)) return $no('الملف مش مفهوم', 400);
                    if ($p['op'] === 'stt') { $t = trim((string) self::call('stt', ['audio' => $a], 180)['text']); return $t === '' ? $no('ما سمعتش كلام واضح في التسجيل', 400) : ['text' => $t]; }
                    $f = self::store(self::call('recolor', ['audio' => $a] + $o, 90)['audio'], substr(hash_hmac('sha256', md5($a) . wp_json_encode($o), wp_salt()), 0, 32) . '.wav'); return ['item' => self::put('rec', mb_substr(sanitize_text_field((string) ($p['title'] ?? '')), 0, 100) ?: 'تسجيلي ' . MWC_Store::riyadh('j/n G:i'), '', $f, $o)];
                case 'edit': global $wpdb; $x = self::get($id); if (!$x) return $no('مش موجود', 404); $u = []; if (isset($p['title'])) $u['title'] = mb_substr(sanitize_text_field((string) $p['title']), 0, 100) ?: $x['title']; if (isset($p['fav'])) $u['fav'] = $p['fav'] ? 1 : 0; if ($u) $wpdb->update(self::tb(), $u, ['id' => $id]); return ['item' => self::get($id)];
                case 'del': global $wpdb; if (!$own) return $no('المسح للمالك والإدارة'); $wpdb->query($wpdb->prepare('DELETE FROM ' . self::tb() . " WHERE id=%d AND kind IN ('gen','rec')", $id)); return ['ok' => 1];   // الملف بيفضل: ممكن يكون اتبعت لعميل
                case 'yes': case 'no': global $wpdb; if (!$own) return $no('الاعتماد للمالك والإدارة'); $x = self::get($id); if (!$x || $x['kind'] !== 'learn') return $no('مش موجود', 404);
                    if ($p['op'] === 'yes') { $r = MWC_Status::ready_one(['put' => ['title' => (string) ($p['title'] ?? ''), 'text' => (string) (($p['text'] ?? '') ?: $x['text'])]]); if (is_wp_error($r)) return $r; delete_transient('mwc_voice_rest'); } $wpdb->update(self::tb(), ['kind' => 'no'], ['id' => $id]); return ['ok' => 1];
                case 'learn': if (!$own) return $no('للمالك والإدارة'); $n = self::learn(); delete_transient('mwc_voice_rest'); return ['n' => $n, 'drafts' => self::items(['learn'], 60)];
                case 'cfg': if (!$own) return $no('الصوت المعتمد بيغيّره المالك والإدارة'); $c = self::cfg(); foreach (['on', 'keep', 'fallback', 'learn', 'auto'] as $k) if (isset($p[$k])) $c[$k] = $p[$k] ? 1 : 0; if (isset($p['opts'])) $c = self::clean((array) $p['opts'], $c) + $c; update_option(self::OPT, $c, false); delete_transient('mwc_voice_rest'); return ['cfg' => self::cfg()];
            }
        } catch (\Throwable $e) { return $no($e->getMessage(), 503); }
        return $no('طلب مش معروف', 400);
    }
    static function js() { return plugins_url('studio.js', __FILE__) . '?v=' . (int) @filemtime(__DIR__ . '/studio.js'); }
}
add_filter('pre_http_request', ['MWC_Voice', 'shim'], 10, 3);
add_action('mwc_tick', ['MWC_Voice', 'tick'], 95);
add_action('rest_api_init', function () { register_rest_route(MWC_NS, '/studio', ['methods' => 'GET, POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => ['MWC_Voice', 'rest']]); });
/* شاشة الاستوديو جوه المركز: نفس شرط حقن ready.js في الملف الرئيسي */
add_action('init', function () {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? ''); $app = strpos($uri, '/wa-center') === 0 || (isset($_GET['mwc_app']) && !isset($_GET['versions']));
    if (!$app || is_admin() || strpos($uri, 'sw.js') !== false || isset($_GET['mwc_sw']) || isset($_GET['mwc_manifest']) || !is_file(__DIR__ . '/studio.js')) return; $src = MWC_Voice::js();
    ob_start(function ($h) use ($src) { return stripos($h, '</body>') === false || strpos($h, 'mutqan-wa-addon/studio.js') !== false ? $h : str_ireplace('</body>', '<script src="' . esc_url($src) . '"></script></body>', $h); });
}, 0);
