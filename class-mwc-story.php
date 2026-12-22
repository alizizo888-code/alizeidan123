<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎭 حكايات أكسجين (علي 2026-12-22): ريل رسوم متحركة بصوت (زبون يشتكي ← فني أكسجين يصلّح ← نصيحة/تنبيه) + صورة «المشكلة والحل».
 * الحكايات في story-bank.json، الصوت من Gemini (صوتين رجال، لهجة حجازية)، والرسم على الـVPS (dz/story.py).
 */
class MWC_Story {
    const OPT = 'mwc_story', DAILY = 8;   // حد الصوت اليومي: نفس حصة Gemini بتاعة ردود الواتساب الصوتية
    static function o() { $o = get_option(self::OPT, []); return array_merge(['done' => [], 'day' => '', 'n' => 0, 'next' => 0, 'err' => ''], is_array($o) ? $o : []); }
    static function put($b) { $o = array_merge(self::o(), $b); update_option(self::OPT, $o, false); return $o; }
    static function bank() { static $b = null; if ($b === null) $b = json_decode((string) file_get_contents(__DIR__ . '/story-bank.json'), true) ?: []; return $b; }

    static function tick() {
        if (!class_exists('MWC_Design') || empty(MWC_Design::cfg()['on'])) return;
        self::retire();
        $o = self::o(); $day = MWC_Store::riyadh('Y-m-d'); $n = $o['day'] === $day ? (int) $o['n'] : 0;
        if ($n >= self::DAILY || time() < (int) $o['next']) return;
        $k = ''; foreach (self::bank() as $x => $_) if (!isset($o['done'][$x])) { $k = $x; break; }
        if ($k === '') return;
        self::put(['next' => time() + 600]);   // لو الطلب اتقطع ما نعيدش فورًا
        $r = self::voice($k, self::bank()[$k]);
        if (is_string($r) && strpos($r, 'http') === 0) {
            self::enqueue($k, $r); $o = self::o(); $o['done'][$k] = time(); self::put(['done' => $o['done'], 'day' => $day, 'n' => $n + 1, 'next' => time() + 100, 'err' => '']); MWC_Design::logx('🎭 حكاية جديدة بصوت: ' . $k);
        } else self::put(['next' => time() + (strpos((string) $r, '429') !== false ? 3 * 3600 : 1500), 'err' => gmdate('H:i') . ' ' . $k . ' ' . mb_substr((string) $r, 0, 220)]);
    }
    /** الحوار كله في طلب واحد بصوتين → ملف wav في uploads/mutqan-tts */
    static function voice($k, $b) {
        if (!class_exists('Mutqan_AI')) return 'no_ai';
        $txt = ''; foreach ($b['l'] as $x) $txt .= ($x['w'] === 't' ? 'Technician' : 'Customer') . ': ' . $x['ar'] . "\n";
        $u = wp_upload_dir(); $n = 'story-' . md5($b['v'] . $txt) . '.wav'; $dir = rtrim($u['basedir'], '/') . '/mutqan-tts'; $url = rtrim($u['baseurl'], '/') . '/mutqan-tts/' . $n;
        if (is_file($dir . '/' . $n)) return $url;
        $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($key === '') return 'no_gemini'; @set_time_limit(240); $why = '';
        $say = "Read this short Saudi Arabic (Hijazi accent) dialogue aloud EXACTLY as written, word for word, in natural acting voices. Customer: an adult Saudi man, worried and upset at first, then happy and relieved. Technician: an adult Saudi man, confident, warm and calm. Natural lively pace. Leave a clear pause of about one second between lines and no long pause inside a line. Do not read the speaker names.\n\n" . $txt;
        $v = function ($s, $n) { return ['speaker' => $s, 'voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $n]]]; };
        foreach (['gemini-2.5-flash-preview-tts', 'gemini-2.5-pro-preview-tts'] as $m) {
            $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent', ['timeout' => 100, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode([
                'contents' => [['role' => 'user', 'parts' => [['text' => $say]]]],
                'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['multiSpeakerVoiceConfig' => ['speakerVoiceConfigs' => [$v('Customer', $b['v']), $v('Technician', 'Charon')]]]]])]);
            if (is_wp_error($r)) { $why = $m . ' ' . $r->get_error_message(); continue; }
            $j = json_decode(wp_remote_retrieve_body($r), true); $a = $j['candidates'][0]['content']['parts'][0]['inlineData']['data'] ?? '';
            if ($a === '') { $why = 'HTTP ' . wp_remote_retrieve_response_code($r) . ' ' . $m . ' ' . mb_substr((string) ($j['error']['message'] ?? ($j['candidates'][0]['finishReason'] ?? '')), 0, 140); continue; }
            $pcm = base64_decode($a); $z = strlen($pcm); if ($z < 24000 * 2 * 6) { $why = 'short audio'; continue; }
            $wav = 'RIFF' . pack('V', 36 + $z) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16) . 'data' . pack('V', $z) . $pcm; wp_mkdir_p($dir);
            if (@file_put_contents($dir . '/' . $n, $wav) === false) return 'fs'; return $url;
        }
        return $why;
    }
    static function enqueue($k, $voice) {
        $b = self::bank()[$k];
        return MWC_Long::add(['k' => 'illus/story', 'top' => $b['f'], 'vid' => 1, 'story' => $b['l'], 'voice' => $voice, 'sk' => $k, 'cap' => $b['cap']]);
    }
    /** علي: «مش صور متركبة» — الريلز المعمولة من صور ثابتة بتتأرشف (مش بتتمسح) أول ما يبقى عندنا 6 حكايات جاهزة */
    static function retire() {
        $o = self::o(); if (empty($o['off'])) { $c = MWC_Design::o(MWC_Design::CFG); $c['vid'] = 0; update_option(MWC_Design::CFG, $c, false); $q = MWC_Design::o(MWC_Design::Q); foreach ($q as $i => $x) if (!empty($x['long'])) unset($q[$i]); update_option(MWC_Design::Q, $q, false); self::put(['off' => 1]); }
        if (!empty($o['ret'])) return; $all = MWC_Status::metas(); $rd = 0; $old = [];
        foreach ($all as $k => $m) { if (strpos($k, MWC_Status::VF . '/') !== 0 || ($m['src'] ?? '') !== 'design' || ($m['state'] ?? '') === 'archived') continue; if (!empty($m['story'])) $rd++; else $old[] = $k; }
        if ($rd < 6) return; foreach ($old as $k) { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'slides'; } update_option(MWC_Status::META, $all, false); self::put(['ret' => count($old)]); MWC_Design::logx('🎭 الحكايات بدأت: اتأرشف ' . count($old) . ' ريل من الصور الثابتة');
    }
}
add_action('mwc_tick', ['MWC_Story', 'tick'], 12);
