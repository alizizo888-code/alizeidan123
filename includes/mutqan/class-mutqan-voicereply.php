<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «الرد الصوتي» (owner 2026-11-29): the WhatsApp assistant answers a customer with a voice note in a man's voice instead
 * of text — Saudi or Egyptian, as the owner / operations choose — and in English when the customer talks English.
 *
 *   mode  off     → always text
 *         mirror  → a voice note back only when the customer himself sent a voice note (the default)
 *         always  → voice is the default way to answer every customer
 *   dialect saudi | egyptian      english 1 = answer an English-speaking customer in English (text and voice)
 *
 * The hub (wa-hub on the VPS) asks prep() for every reply it is about to send to a customer: the reply comes back in the
 * customer's language, and — when it should be spoken — rewritten in the chosen dialect and turned into a voice file on
 * this site (Gemini TTS, free; the same sentence is never generated twice). A reply carrying a link stays text: a link
 * can't be heard. Nothing works → the plain text goes out, never silence.
 */
final class Mutqan_VoiceReply {
    const OPT = 'mutqan_voice_reply';
    const DEF = ['mode' => 'mirror', 'dialect' => 'saudi', 'english' => 1];

    public static function cfg() {
        $c = get_option(self::OPT, []);
        $c = (is_array($c) ? $c : []) + self::DEF;
        if (!in_array($c['mode'], ['off', 'mirror', 'always'], true)) { $c['mode'] = 'mirror'; }
        if (!in_array($c['dialect'], ['saudi', 'egyptian'], true)) { $c['dialect'] = 'saudi'; }
        $c['english'] = (int) !empty($c['english']);
        return ['mode' => $c['mode'], 'dialect' => $c['dialect'], 'english' => $c['english']];
    }

    /** Owner and operations only. */
    public static function set($in, $p) {
        if (!in_array($p['role'] ?? '', ['owner', 'operations'], true)) { throw new Mutqan_Error('forbidden', 'الإعداد ده للمالك والعمليات.', 403); }
        $c = self::cfg();
        foreach (['mode', 'dialect'] as $k) { if (isset($in[$k]) && is_scalar($in[$k])) { $c[$k] = (string) $in[$k]; } }
        if (isset($in['english'])) { $c['english'] = (int) !empty($in['english']); }
        update_option(self::OPT, $c, false);
        return self::cfg();
    }

    /** «en» when the text is mostly Latin letters, else «ar». */
    public static function lang_of($text) {
        $t = (string) $text;
        $lat = preg_match_all('/[A-Za-z]/u', $t);
        $ar = preg_match_all('/\p{Arabic}/u', $t);
        return ($lat >= 4 && $lat > 2 * $ar) ? 'en' : 'ar';
    }

    /** What is read aloud: no emoji, no WhatsApp *bold*, currency said in words. */
    public static function speakable($text) {
        $t = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}\x{2B50}\x{2705}\x{274C}]/u', '', (string) $text);
        $t = str_replace(['*', '_', '~', '`'], '', $t);
        $t = preg_replace('/ر\.س\b|ر\.س/u', 'ريال', $t);
        return trim(preg_replace('/[ \t]+/u', ' ', $t));
    }

    public static function style($dialect, $lang) {
        if ($lang === 'en') {
            return 'You are the voice of a friendly male customer-service agent. Read the English text below aloud EXACTLY as written, word for word. Adult male voice, clear neutral accent, calm warm tone, natural pace. Text:';
        }
        $acc = $dialect === 'egyptian' ? 'Egyptian (Cairene) Arabic accent' : 'Saudi (Hijazi) Arabic accent';
        return 'You are the voice of a customer-service man. Read the Arabic text below aloud EXACTLY as written, word for word: do not add, drop, translate or change any word. Always the same adult male voice, ' . $acc . ', calm warm tone, medium-low pitch, steady natural pace, no singing. Text:';
    }

    private static function ai($prompt) {
        if (!class_exists('Mutqan_AI') || !Mutqan_AI::any_enabled()) { return ''; }
        try { $r = Mutqan_AI::run($prompt, ['tier' => 'low', 'temperature' => 0.2, 'feature' => 'voice_reply'], ['role' => null, 'kind' => 'guest', 'id' => 'voice']); return trim((string) ($r['text'] ?? '')); }
        catch (Throwable $e) { return ''; }
    }

    public static function to_english($text) {
        $out = self::ai("Translate this WhatsApp reply from a maintenance company (A/C, Makkah & Jeddah) into short, natural, polite English. Keep every number, price, order number and link exactly as it is. Return only the translated text.\n\n" . $text);
        return $out !== '' ? $out : (string) $text;
    }

    /** An English-speaking customer's message → Arabic, so the assistant (which thinks in Arabic) understands him. */
    public static function to_arabic($text) {
        $out = self::ai("ترجم رسالة العميل دي لعربي بسيط زي ما عميل سعودي يكتبها لشركة صيانة عامة، بنفس المعنى بالظبط، وسيب الأرقام والعناوين والأسماء زي ما هي. اكتب الترجمة بس.\n\n" . $text);
        return $out !== '' ? $out : (string) $text;
    }

    public static function to_dialect($text, $dialect) {
        $d = $dialect === 'egyptian' ? 'مصرية قاهرية' : 'سعودية حجازية';
        $out = self::ai("أعد كتابة رد خدمة العملاء ده بلهجة {$d} طبيعية للكلام بصوت (رسالة صوتية واتساب)، بنفس المعنى بالظبط، من غير إيموجي، ومن غير ما تغيّر أي رقم أو سعر أو اسم أو معلومة، ومن غير ما تزود حاجة. اكتب الرد بس.\n\n" . $text);
        return ($out !== '' && mb_strlen($out) < 3 * mb_strlen((string) $text) + 40) ? $out : (string) $text;
    }

    /**
     * One reply the hub is about to send. $voice = the hub's own decision for this chat (mode + what the customer sent).
     * @return array ['text' => the reply in his language, 'url' => voice file or '', 'lang' => 'ar'|'en']
     */
    public static function prep($text, $lang = 'ar', $voice = false) {
        $c = self::cfg();
        $text = (string) $text;
        $lang = ($lang === 'en' && $c['english']) ? 'en' : 'ar';
        if ($lang === 'en' && self::lang_of($text) !== 'en') { $text = self::to_english($text); }
        $out = ['text' => $text, 'url' => '', 'lang' => $lang];
        if (!$voice || $c['mode'] === 'off' || preg_match('#https?://#i', $text) || mb_strlen($text) > 700) { return $out; }
        $say = self::speakable($lang === 'en' ? $text : self::to_dialect($text, $c['dialect']));
        if ($say === '') { return $out; }
        $r = class_exists('Mutqan_AI') ? Mutqan_AI::tts($say, 'Charon', self::style($c['dialect'], $lang)) : ['ok' => false];
        if (!empty($r['ok']) && !empty($r['url'])) { $out['url'] = (string) $r['url']; $out['spoken'] = $say; }
        return $out;
    }

    /**
     * «جرّب الصوت» (owner 2026-11-30): owner / operations hear a sample in the chosen dialect (or English) — and, with a
     * number, get it as a real WhatsApp voice note through the WhatsApp center. Says exactly what failed, if anything.
     */
    public static function test($in, $p) {
        if (!in_array($p['role'] ?? '', ['owner', 'operations'], true)) { throw new Mutqan_Error('forbidden', 'التجربة للمالك والعمليات.', 403); }
        $lang = ($in['lang'] ?? '') === 'en' ? 'en' : 'ar';
        $dialect = in_array($in['dialect'] ?? '', ['saudi', 'egyptian'], true) ? $in['dialect'] : self::cfg()['dialect'];
        $text = is_scalar($in['text'] ?? null) ? mb_substr(trim((string) $in['text']), 0, 700) : '';
        if ($text === '') {
            $text = $lang === 'en' ? 'Hello, this is Oxygen maintenance. Your technician is on the way and will call you in a few minutes. Thank you for choosing us.'
                : ($dialect === 'egyptian' ? 'أهلًا بحضرتك، معاك أكسجين للصيانة. الفني في الطريق ليك وهيكلمك كمان دقايق. نورتنا.' : 'هلا والله، معك أكسجين للصيانة. الفني بالطريق لك وبيكلمك خلال دقايق. أبشر بعزك.');
        }
        $out = ['text' => $text, 'lang' => $lang, 'dialect' => $dialect, 'url' => '', 'sent' => null, 'error' => ''];
        if (!class_exists('Mutqan_AI')) { $out['error'] = 'محرك الذكاء الاصطناعي مش متحمّل.'; return $out; }
        $r = Mutqan_AI::tts(self::speakable($text), 'Charon', self::style($dialect, $lang));
        if (empty($r['ok'])) { $out['error'] = 'الصوت ما اتعملش: ' . (string) ($r['error'] ?? 'مفتاح Gemini مش متضاف أو خلص حده اليومي'); return $out; }
        $out['url'] = (string) ($r['url'] ?? '');
        $to = preg_replace('/\D/', '', is_scalar($in['sendTo'] ?? null) ? (string) $in['sendTo'] : '');
        if ($to !== '' && $out['url'] !== '') {
            if (!class_exists('MWC_Route') || !class_exists('WP_REST_Request')) { $out['sent'] = false; $out['error'] = 'مركز الواتساب مش على نفس الموقع ده.'; return $out; }
            $h = MWC_Route::hub();
            $q = new WP_REST_Request('POST', '/mwc/v1/ext/send');
            $q->set_header('x_mwc_key', (string) ($h['key'] ?? ''));
            $q->set_header('content-type', 'application/json');
            $q->set_body(wp_json_encode(['phone' => $to, 'text' => '🎤 ' . $text, 'audio' => $out['url'], 'force' => 1]));
            $res = MWC_Route::ext_send($q);
            if (is_wp_error($res)) { $out['sent'] = false; $out['error'] = 'الإرسال على الواتساب فشل: ' . $res->get_error_message() . ' (غالبًا مفيش رقم واتساب متوصل دلوقتي)'; }
            else { $out['sent'] = !empty($res['ok']); if (!$out['sent']) { $out['error'] = 'الواتساب رفض الإرسال: ' . (string) ($res['error'] ?? ($res['skipped'] ?? '')); } }
        }
        return $out;
    }
}
