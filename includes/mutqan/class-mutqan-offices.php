<?php
if (!defined('ABSPATH')) { exit; }
/**
 * «المكاتب» — the in-house bot, the AI's third line of defence (owner, 2026-12-05).
 *
 * Line 1 is the free providers (Gemini, Groq, …), line 2 the owner's Claude subscription through the VPS. When both
 * are out, every customer door (WhatsApp, the VPS hub's conversation, the order's chat) asks this class instead of
 * saying «busy». It is built like a company: offices by field (AC, commercial cooling, appliances, plumbing,
 * electricity, other services, orders, prices and payment, warranty, complaints, the company, safety), each with desks
 * by kind of question, each desk a set of situations — the words customers use and the answer a seasoned agent gives.
 *
 * In order, the first that knows:
 *   1. the customer's own order and the official price table (Mutqan_Concierge — no model needed),
 *   2. the offices (data/offices.json, written from our own fields and replies),
 *   3. what the offices learned: questions they could not answer are kept as gaps; while line 1 or 2 is up, a nightly
 *      pass has the model write the answer, and it goes live — unless it carries a number (a price or a duration is a
 *      promise), then it waits for the owner,
 *   4. what the rule bot remembered from the model (Mutqan_Brain) and the service encyclopedia (Mutqan_Lore),
 *   5. nothing: a person is told, and the customer gets a short, human holding line — never silence.
 * An answer from an office may carry a link to one of our own articles on the subject (the network's 2,600 posts).
 */
final class Mutqan_Offices {
    const GAPS = '_offices_gaps';
    const LEARNED = '_offices_learned';
    const HOLD = 'أهلًا بيك 🌷 وصلتني رسالتك، ثواني ويرد عليك أحد الزملاء بنفسه.';
    const STOP = ['في', 'من', 'على', 'عن', 'الى', 'الي', 'او', 'و', 'يا', 'ي', 'هل', 'ممكن', 'لو', 'انا', 'عندي', 'عندكم', 'ابغى', 'ابي', 'عايز', 'محتاج', 'السلام', 'عليكم', 'مرحبا', 'اهلا', 'شكرا', 'الله', 'لو سمحت', 'سمحت', 'بس', 'كده', 'كذا', 'هذا', 'ده', 'دي', 'اللي', 'الي', 'ايش', 'وش', 'ايه', 'كيف', 'ازاي', 'متى', 'امتى'];

    private static $data = null;

    private static function sys() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user', 'name' => 'المكاتب']; }
    public static function norm($s) { return class_exists('Mutqan_Playbook') ? Mutqan_Playbook::norm($s) : trim(preg_replace('/\s+/u', ' ', mb_strtolower((string) $s))); }

    /** The offices, with every phrase normalised once. */
    public static function data() {
        if (self::$data !== null) { return self::$data; }
        $raw = json_decode((string) @file_get_contents(__DIR__ . '/data/offices.json'), true);
        $offices = is_array($raw['offices'] ?? null) ? $raw['offices'] : [];
        foreach ($offices as $oi => $o) {
            foreach ((array) ($o['desks'] ?? []) as $di => $d) {
                foreach ((array) ($d['entries'] ?? []) as $ei => $e) {
                    // once each after normalising: «تأجيل» and «تاجيل» are one phrase, not two points
                    $offices[$oi]['desks'][$di]['entries'][$ei]['nk'] = array_values(array_unique(array_filter(array_map([__CLASS__, 'norm'], (array) ($e['k'] ?? [])), 'strlen')));
                }
            }
        }
        return self::$data = $offices;
    }

    /** Which field the words point to (the hub's own service vocabulary). */
    private static function spec_of($n) {
        if (!class_exists('Mutqan_Hub') || !defined('Mutqan_Hub::SPEC_WORDS')) { return ''; }
        foreach (Mutqan_Hub::SPEC_WORDS as $spec => $words) { foreach ($words as $w) { if (mb_strpos($n, self::norm($w)) !== false) { return $spec; } } }
        return '';
    }

    /** The best situation for these words: [office, desk, entry, score] or null. */
    public static function match($text) {
        $n = ' ' . self::norm($text) . ' ';
        if (trim($n) === '') { return null; }
        $spec = self::spec_of($n);
        $best = null;
        foreach (self::data() as $o) {
            foreach ((array) ($o['desks'] ?? []) as $d) {
                foreach ((array) ($d['entries'] ?? []) as $e) {
                    $score = 0;
                    foreach ($e['nk'] as $k) { if (mb_strpos($n, $k) !== false) { $score += 1 + substr_count($k, ' '); } }
                    if ($score === 0) { continue; }
                    // a complaint or a danger always wins over a price or a service question in the same message
                    if (!empty($o['handoff']) || !empty($e['handoff'])) { $score += 3; }
                    if (($o['id'] ?? '') === 'safety') { $score += 5; }
                    // the field the customer named decides between two offices that share words («الفرن ما يشتغل» is not the AC's)
                    $os = (array) ($o['spec'] ?? []);   // an office may cover several fields («الخدمات الأخرى»)
                    if ($spec !== '' && $os) { $score += in_array($spec, $os, true) ? 2 : -2; }
                    if ($score <= 0) { continue; }
                    if (!$best || $score > $best[3]) { $best = [$o, $d, $e, $score]; }
                }
            }
        }
        return $best;
    }

    /** True when the message asks a price (the money office's words): those belong to the official price table. */
    public static function asks_price($text) {
        $n = ' ' . self::norm(is_scalar($text) ? (string) $text : '') . ' ';
        foreach (self::data() as $o) { if (($o['id'] ?? '') !== 'money') { continue; }
            foreach ($o['desks'] as $d) { if ($d['id'] !== 'money_price') { continue; } foreach ($d['entries'] as $i => $e) { if ($i > 0) { break; } foreach ($e['nk'] as $k) { if (mb_strpos($n, $k) !== false) { return true; } } } } }
        return false;
    }

    /** Meaningful words of a question, for matching what was learned. */
    private static function words($n) {
        $w = array_filter(preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string) $n)), function ($x) { return mb_strlen($x) >= 2 && !in_array($x, self::STOP, true); });
        return array_values(array_unique(array_map([__CLASS__, 'stem'], $w)));
    }
    /** A light stem, so «الصالة / صالة», «مراوح / مروحة» and «حقتي / حقي» meet: no article, no common endings, no long vowels. */
    private static function stem($w) {
        $w = preg_replace('/^(وال|بال|فال|كال|لل|ال)(?=\p{L}{3})/u', '', $w);
        $w = preg_replace('/(ات|ين|ون|تي|ه|ي)$/u', '', $w);
        $s = preg_replace('/[اوي]/u', '', $w);
        return mb_strlen($s) >= 2 ? $s : $w;
    }

    private static function learned_for($n) {
        $q = self::words($n);
        if (count($q) < 2) { return null; }
        $best = null; $bs = 0;
        foreach (Mutqan_Store::select(self::LEARNED, ['status' => 'live'], ['limit' => 500], self::sys()) as $l) {
            $w = (array) ($l['words'] ?? []);
            if (!$w) { continue; }
            $w = array_values(array_unique(array_map([__CLASS__, 'stem'], $w)));   // learned before the stemming: stem again
            $common = count(array_intersect($q, $w));
            $s = $common / max(1, min(count($q), count($w)));   // most of the shorter question is in the other
            if ($common >= 2 && $s >= 0.6 && $s > $bs) { $best = $l; $bs = $s; }
        }
        return $best;
    }

    /** One of our own articles on the subject, to read more (cached a day per subject). */
    private static function article($q) {
        $q = trim((string) $q);
        if ($q === '' || !function_exists('get_posts') || !function_exists('get_permalink')) { return null; }
        $key = 'mq_off_art_' . md5($q);
        $c = get_transient($key);
        if (is_array($c)) { return $c ?: null; }
        $out = [];
        try {
            $p = get_posts(['s' => $q, 'numberposts' => 1, 'post_type' => 'post', 'post_status' => 'publish', 'suppress_filters' => false]);
            if ($p) { $out = ['title' => (string) get_the_title($p[0]), 'url' => (string) get_permalink($p[0])]; }
        } catch (Throwable $e) { $out = []; }
        set_transient($key, $out, DAY_IN_SECONDS);
        return $out ?: null;
    }

    /**
     * The answer for a customer's message, or null when nothing here knows (the caller then holds and calls a person).
     * $who: channel (wa | site | order), phone, userId, verified, brand — as for Mutqan_Concierge.
     * → ['reply', 'source', 'office', 'desk', 'handoff', 'next']
     */
    public static function answer($text, $who = []) {
        $text = trim(is_scalar($text) ? (string) $text : '');
        if ($text === '' || mb_strlen($text) > 1000) { return null; }
        // 1. his order / the official price — the facts beat any general answer
        if (class_exists('Mutqan_Concierge') && empty($who['noConcierge'])) {
            try { $c = Mutqan_Concierge::answer($text, $who + ['channel' => 'wa']); } catch (Throwable $e) { $c = null; }
            if ($c && is_string($c['reply'] ?? null) && trim($c['reply']) !== '') { return ['reply' => trim($c['reply']), 'source' => 'concierge', 'office' => 'orders', 'desk' => (string) ($c['kind'] ?? ''), 'handoff' => false, 'next' => '']; }
        }
        // 2. the offices
        $m = self::match($text);
        if ($m) {
            list($o, $d, $e) = $m;
            $reply = (string) $e['a'];
            if (!empty($e['next'])) { $reply .= "\n" . $e['next']; }
            if (!empty($e['read']) && ($a = self::article($e['read']))) { $reply .= "\n📖 اقرأ أكتر: " . $a['title'] . "\n" . $a['url']; }
            $reply = self::with_works($reply, $text);
            self::count_use($o['id'], $d['id']);
            return ['reply' => $reply, 'source' => 'office', 'office' => (string) $o['id'], 'desk' => (string) $d['id'], 'handoff' => !empty($e['handoff']) || !empty($o['handoff']), 'next' => (string) ($e['next'] ?? '')];
        }
        $n = self::norm($text);
        // 3. what the offices learned
        $l = self::learned_for($n);
        if ($l) {
            try { Mutqan_Store::update(self::LEARNED, (string) $l['id'], ['uses' => (int) ($l['uses'] ?? 0) + 1], self::sys()); } catch (Throwable $e) { }
            return ['reply' => (string) $l['a'], 'source' => 'learned', 'office' => (string) ($l['office'] ?? 'learned'), 'desk' => '', 'handoff' => false, 'next' => ''];
        }
        // 4. the rule bot's memory and the encyclopedia
        $said = class_exists('Mutqan_Brain') ? (string) Mutqan_Brain::fallback($text) : '';
        // the encyclopedia only when the message names one of our fields: on «تركيب مظلة سيارات» it answered about fitting an
        // AC because of the word «تركيب» — a wrong answer is worse than a person called
        if ($said === '' && class_exists('Mutqan_Lore') && self::spec_of(' ' . $n . ' ') !== '') { $said = (string) Mutqan_Lore::answer($text); }
        if ($said !== '') { return ['reply' => self::with_works($said, $text), 'source' => 'memory', 'office' => '', 'desk' => '', 'handoff' => false, 'next' => '']; }
        // 5. «إنتو مين / شغلكم إيه»: our work and the company file (Mutqan_Library)
        $w = class_exists('Mutqan_Library') ? Mutqan_Library::links_for($text) : null;
        if ($w && $w['folder'] === '') { return ['reply' => 'إحنا فريق صيانة تكييف وغرف تبريد وتجميد.' . "\n" . $w['text'], 'source' => 'works', 'office' => 'works', 'desk' => '', 'handoff' => false, 'next' => '']; }
        // 6. nothing knows: keep it as a gap to learn
        self::gap($text, $n);
        return null;
    }

    /** The folder of real work that shows what he asked about («بتغسلوا إزاي» → مكيفات/غسيل), when it has something in it. */
    private static function with_works($reply, $text) {
        if (!class_exists('Mutqan_Library')) { return $reply; }
        try { $w = Mutqan_Library::links_for($text); } catch (Throwable $e) { return $reply; }
        if (!$w || ($w['folder'] !== '' && $w['count'] < 1) || strpos($reply, '/a3malna/') !== false) { return $reply; }
        return $reply . "\n🖼 " . $w['text'];
    }

    /** answer(), or the holding line with a person called — what a door says when lines 1 and 2 are out. */
    public static function reply_or_hold($text, $who = []) {
        $a = self::answer($text, $who);
        return $a ?: ['reply' => self::HOLD, 'source' => 'hold', 'office' => '', 'desk' => '', 'handoff' => true, 'next' => ''];
    }

    private static function count_use($office, $desk) {
        $k = 'mq_off_use_' . gmdate('Ymd');
        $u = (array) get_option($k, []);
        $u[$office . '/' . $desk] = (int) ($u[$office . '/' . $desk] ?? 0) + 1;
        update_option($k, $u, false);
    }

    private static function gap($text, $n) {
        if (mb_strlen($n) < 6 || count(self::words($n)) < 2) { return; }
        $id = substr(md5(implode(' ', self::words($n))), 0, 16);
        try {
            $g = Mutqan_Store::get_raw(self::GAPS, $id);
            if ($g) { Mutqan_Store::update(self::GAPS, $id, ['n' => (int) ($g['n'] ?? 1) + 1, 'last' => gmdate('c'), 'text' => mb_substr($text, 0, 300)], self::sys()); }
            else { Mutqan_Store::upsert(self::GAPS, ['text' => mb_substr($text, 0, 300), 'words' => self::words($n), 'n' => 1, 'first' => gmdate('c'), 'last' => gmdate('c'), 'status' => 'open'], $id, ['expiresAt' => gmdate('c', time() + 60 * 86400)], self::sys()); }
        } catch (Throwable $e) { error_log('[mutqan] offices gap ' . $e->getMessage()); }
    }

    /* ------------------------------------------------------------------ learning */

    /**
     * Nightly, while line 1 or 2 is up: the most asked gaps get an answer from the model. Without a number it goes live
     * at once; with one (a price, a duration, a percentage) it waits for the owner. $max per night keeps the cost tiny.
     */
    public static function learn($max = 8) {
        if (!class_exists('Mutqan_AI') || !Mutqan_AI::any_enabled()) { return ['learned' => 0, 'skipped' => 'no_ai']; }
        $gaps = Mutqan_Store::select(self::GAPS, ['status' => 'open'], ['order' => '-n', 'limit' => 50], self::sys());
        $gaps = array_values(array_filter($gaps, function ($g) { return (int) ($g['n'] ?? 0) >= 2; }));
        $done = 0; $pending = 0; $errors = [];
        foreach (array_slice($gaps, 0, max(1, (int) $max)) as $g) {
            $offices = implode('، ', array_map(function ($o) { return $o['id'] . '=' . $o['name']; }, self::data()));
            $P = "إنت موظف خدمة عملاء خبير في شركة صيانة منزلية وتكييف في مكة وجدة، بلهجة سعودية بيضاء ودودة.\n"
                . "عميل سأل السؤال ده ومحدش عندنا عرف يرد عليه:\n«" . $g['text'] . "»\n"
                . "اكتب رد عام صحيح ومفيد في سطرين أو تلاتة، وفي آخره سؤال واحد يقرّب العميل من الطلب.\n"
                . "ممنوع: أي سعر أو رقم أو مدة أو نسبة أو وعد بوقت وصول، وأي معلومة مش متأكد منها — لو السؤال محتاج رقم قول إن الفني أو العمليات بيحددوه.\n"
                . "واختار المكتب الأنسب من: " . $offices . "\n"
                . 'رد بالـJSON ده بس: {"answer":"","office":"","skip":false}  — skip=true لو السؤال مش عن شغلنا.';
            try { $r = Mutqan_AI::run($P, ['json' => true, 'tier' => 'low', 'feature' => 'offices_learn', 'temperature' => 0.3, 'budget' => 30], self::sys()); }
            catch (Throwable $e) { $errors[] = $e->getMessage(); break; }   // the lines are out again: try tomorrow
            $j = is_array($r['json'] ?? null) ? $r['json'] : [];
            $a = is_string($j['answer'] ?? null) ? trim($j['answer']) : '';
            if (!empty($j['skip']) || $a === '' || mb_strlen($a) > 600) { Mutqan_Store::update(self::GAPS, (string) $g['id'], ['status' => 'skipped'], self::sys()); continue; }
            $hasNumber = (bool) preg_match('/[0-9٠-٩]|ريال|ر\.س|%|بالمي/u', $a);
            Mutqan_Store::insert(self::LEARNED, ['q' => (string) $g['text'], 'words' => (array) ($g['words'] ?? []), 'a' => $a, 'office' => is_string($j['office'] ?? null) ? mb_substr($j['office'], 0, 20) : '',
                'status' => $hasNumber ? 'pending' : 'live', 'by' => (string) ($r['provider'] ?? 'ai'), 'at' => gmdate('c'), 'uses' => 0, 'asked' => (int) ($g['n'] ?? 0)], null, [], self::sys());
            Mutqan_Store::update(self::GAPS, (string) $g['id'], ['status' => 'learned'], self::sys());
            $done++; if ($hasNumber) { $pending++; }
        }
        update_option('mutqan_offices_learn', ['at' => gmdate('c'), 'learned' => $done, 'pending' => $pending, 'errors' => array_slice($errors, 0, 3)], false);
        return ['learned' => $done, 'pending' => $pending, 'errors' => $errors];
    }

    public static function boot() {
        add_action('mutqan_offices_learn', function () { try { self::learn(); } catch (Throwable $e) { error_log('[mutqan] offices learn ' . $e->getMessage()); } });
        add_action('init', function () { if (function_exists('wp_next_scheduled') && !wp_next_scheduled('mutqan_offices_learn')) { wp_schedule_event(strtotime('tomorrow 00:30:00') ?: time() + 3600, 'daily', 'mutqan_offices_learn'); } }, 5);
    }

    /* ------------------------------------------------------------------ the owner's screen */

    public static function handle($in, $p) {
        $role = (string) ($p['role'] ?? '');
        if (!in_array($role, ['owner', 'operations'], true)) { throw new Mutqan_Error('forbidden', 'للمالك والعمليات.', 403); }
        $op = is_string($in['op'] ?? null) ? $in['op'] : 'map';
        if ($op === 'map') {
            $use = []; for ($i = 0; $i < 7; $i++) { foreach ((array) get_option('mq_off_use_' . gmdate('Ymd', time() - $i * 86400), []) as $k => $v) { $use[$k] = ($use[$k] ?? 0) + $v; } }
            $line = (array) get_option('mutqan_ai_line', []);
            return ['line' => $line, 'learn' => get_option('mutqan_offices_learn', null), 'offices' => array_map(function ($o) use ($use) {
                return ['id' => $o['id'], 'name' => $o['name'], 'icon' => $o['icon'] ?? '', 'desks' => array_map(function ($d) use ($o, $use) { return ['id' => $d['id'], 'name' => $d['name'], 'entries' => count((array) $d['entries']), 'week' => (int) ($use[$o['id'] . '/' . $d['id']] ?? 0)]; }, (array) $o['desks'])];
            }, self::data()), 'gaps' => count(Mutqan_Store::select(self::GAPS, ['status' => 'open'], ['limit' => 500], self::sys())),
               'learned' => count(Mutqan_Store::select(self::LEARNED, ['status' => 'live'], ['limit' => 500], self::sys())), 'pending' => count(Mutqan_Store::select(self::LEARNED, ['status' => 'pending'], ['limit' => 500], self::sys()))];
        }
        if ($op === 'ask') {   // try the bot as a customer would
            $t = is_string($in['text'] ?? null) ? $in['text'] : '';
            return self::reply_or_hold($t, ['channel' => 'site', 'noConcierge' => empty($in['concierge'])]);
        }
        if ($op === 'gaps') { return ['gaps' => Mutqan_Store::select(self::GAPS, ['status' => 'open'], ['order' => '-n', 'limit' => 100], self::sys())]; }
        if ($op === 'learned') { return ['learned' => Mutqan_Store::select(self::LEARNED, [], ['order' => '-at', 'limit' => 200], self::sys())]; }
        if ($op === 'approve' || $op === 'reject') {
            $id = is_scalar($in['id'] ?? null) ? (string) $in['id'] : '';
            if ($id === '' || !Mutqan_Store::get_raw(self::LEARNED, $id)) { throw new Mutqan_Error('not_found', 'الرد مش موجود.', 404); }
            $patch = ['status' => $op === 'approve' ? 'live' : 'rejected', 'reviewedBy' => (string) ($p['name'] ?? $role), 'reviewedAt' => gmdate('c')];
            if ($op === 'approve' && is_string($in['a'] ?? null) && trim($in['a']) !== '') { $patch['a'] = mb_substr(trim($in['a']), 0, 600); }
            Mutqan_Store::update(self::LEARNED, $id, $patch, self::sys());
            return ['ok' => true];
        }
        if ($op === 'teach') {   // the owner writes the answer himself (for a gap, or a new question)
            $q = is_string($in['q'] ?? null) ? trim($in['q']) : ''; $a = is_string($in['a'] ?? null) ? trim($in['a']) : '';
            if (mb_strlen($q) < 4 || mb_strlen($a) < 4) { throw new Mutqan_Error('bad_input', 'اكتب السؤال والرد.', 400); }
            $doc = Mutqan_Store::insert(self::LEARNED, ['q' => mb_substr($q, 0, 300), 'words' => self::words(self::norm($q)), 'a' => mb_substr($a, 0, 600), 'office' => '', 'status' => 'live', 'by' => 'owner', 'at' => gmdate('c'), 'uses' => 0], null, [], self::sys());
            if (is_scalar($in['gap'] ?? null) && (string) $in['gap'] !== '') { try { Mutqan_Store::update(self::GAPS, (string) $in['gap'], ['status' => 'learned'], self::sys()); } catch (Throwable $e) { } }
            return ['ok' => true, 'id' => $doc['id'] ?? null];
        }
        if ($op === 'learn_now' && $role === 'owner') { return self::learn(5); }
        throw new Mutqan_Error('bad_op', 'عملية غير معروفة.', 400);
    }
}
