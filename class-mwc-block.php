<?php
/**
 * 🚫 الحظر (علي 2027-01-02: «سيرفر: رقم ممنوع يرن عليا نهائي، وسيرفر: أرقام ممنوع ترد عليها رد آلي، وسيرفر: تفتح عليه وتديله رسالة الخط مشغول أو الرقم غير متاح بنبرة السيستم القديم»).
 *  - no: التليفون بيرفضها قبل ما ترن (CallScreeningService)، والموقع والسنترال ما بيقبلوهاش. ai: بترن عادي والآلي ما بيردش ولا بيبعت. busy/off: التليفون بيفتح من غير رنة، يقول الرسالة مرتين، ويقفل.
 *  - القايمة متخزنة على التليفون نفسه، فالحظر شغال من غير نت. الرسالة من غير اسم أي شركة اتصالات، والمكالمة دي ما بتتسجلش.
 */
if (!defined('ABSPATH')) exit;

class MWC_Block {
    const OPT = 'mwc_block', KINDS = ['no' => 'ما يرنش نهائي', 'ai' => 'من غير رد آلي', 'busy' => 'رسالة: الخط مشغول', 'off' => 'رسالة: الرقم غير متاح'];
    const SAY = ['busy' => 'عذرًا، الرقم الذي تحاول الاتصال به مشغول الآن. الرجاء المحاولة في وقت لاحق.', 'off' => 'عذرًا، الرقم المطلوب غير متاح الآن. الرجاء المحاولة في وقت لاحق.'];
    const STYLE = 'اقرأ الجملة دي بالفصحى زي الرسالة المسجلة في مقسم التليفونات: نبرة رسمية محايدة، بطيئة وواضحة، من غير أي مشاعر أو ابتسامة:';
    static function all() { return array_filter((array) get_option(self::OPT, []), 'is_array'); }
    /** نوع الحظر على الرقم، أو فاضي. الرقم التاني لنفس الشخص محظور معاه */
    static function of($t) { $t = (string) $t; $A = self::all(); if ($t === '' || !$A) return ''; if (isset($A[$t])) return $A[$t]['k']; $m = MWC_Calls::nums([$t])[$t]['main'] ?? ''; return $m !== '' && isset($A[$m]) ? $A[$m]['k'] : ''; }
    /** لما الرقم الأساسي للشخص معروف: من غير أي سؤال لقاعدة البيانات */
    static function hit($t, $m) { $A = self::all(); return $A[(string) $t]['k'] ?? ($A[(string) $m]['k'] ?? ''); }
    /** حظر كامل: يتعامل معاه السيستم كله «ممنوع التعامل» */
    static function full($t, $m) { return !in_array(self::hit($t, $m), ['', 'ai'], true); }
    static function set($p, $k, $note = '') {
        if (!isset(self::KINDS[$k])) throw new Exception('نوع الحظر غير معروف'); $t = preg_match('/عميل|#/u', (string) $p) ? MWC_Calls::find($p) : MWC_Calls::key($p); if (strlen($t) < 3 || strlen($t) > 15) throw new Exception('اكتب الرقم كامل'); if (isset((class_exists('MWC_Num') ? MWC_Num::ours() : [])[$t])) throw new Exception('ده رقم من أرقامنا، فما ينفعش يتحظر');
        $A = self::all(); $m = MWC_Calls::nums([$t])[$t]['main'] ?? ''; if ($m !== '') $t = $m; if (!isset($A[$t]) && count($A) >= 2000) throw new Exception('القايمة مليانة (2000 رقم)'); $A[$t] = ['k' => $k, 'at' => time(), 'who' => mb_substr(MWC_Rest::who(), 0, 60), 'note' => MWC_Calls::s($note, 120)] + ($A[$t] ?? []) + ['n' => 0, 'last' => 0]; update_option(self::OPT, $A, false);
        if ($k !== 'ai') foreach (MWC_Deal::all() as $d) if ($d['tail'] === $t && $d['st'] === 'wait') MWC_Deal::stop($d['id']); MWC_Hand::log($t, '', 'حظر: ' . self::KINDS[$k]); return $t;
    }
    static function del($t) { $t = (string) $t; $A = self::all(); if (!isset($A[$t])) { $t = MWC_Calls::nums([$t])[$t]['main'] ?? ''; if (!isset($A[$t])) throw new Exception('الرقم ده مش محظور'); } unset($A[$t]); update_option(self::OPT, $A, false); MWC_Hand::log($t, '', 'شال الحظر'); }

    /* ---------------- التليفون ---------------- */
    /** القايمة اللي بتتخزن على التليفون، وفيها كل أرقام الشخص الواحد */
    static function phone_list() { global $wpdb; $o = []; $A = self::all(); foreach ($A as $t => $x) $o[(string) $t] = $x['k']; foreach ($A ? ($wpdb->get_results('SELECT tail, main FROM ' . MWC_Store::t('call_nums') . " WHERE main<>''", ARRAY_A) ?: []) : [] as $r) if (isset($A[$r['main']]) && !isset($o[$r['tail']])) $o[(string) $r['tail']] = $A[$r['main']]['k']; ksort($o, SORT_STRING); return $o; }
    static function dev_block($b, $dev) {
        foreach (array_slice((array) ($b['hits'] ?? []), 0, 50) as $h) { if (!is_array($h)) continue; $t = MWC_Calls::key($h['n'] ?? ''); $A = self::all(); if (!isset($A[$t])) $t = MWC_Calls::nums([$t])[$t]['main'] ?? ''; if (!isset($A[$t])) continue; $A[$t]['n']++; $A[$t]['last'] = min(time(), max((int) $A[$t]['last'], intdiv((int) ($h['t'] ?? 0), 1000))); $A[$t]['how'] = MWC_Calls::s($h['how'] ?? '', 80); update_option(self::OPT, $A, false); }
        if (isset($b['role'])) { $S = (array) get_option('mwc_block_dev', []); $S[$dev['id']] = ['at' => time(), 'name' => $dev['name'], 'role' => (int) $b['role'], 'con' => (int) ($b['con'] ?? 0), 'line' => (int) ($b['line'] ?? 0), 'ver' => MWC_Calls::s($b['ver'] ?? '', 8)]; update_option('mwc_block_dev', $S, false); }
        if (isset($b['clip'])) { $k = (string) $b['clip']; if (!isset(self::SAY[$k]) || !is_readable($f = self::file($k))) throw new Exception('الرسالة لسه ما جهزتش'); return ['clip' => $k, 'b' => base64_encode((string) file_get_contents($f))]; }
        $L = self::phone_list(); $v = substr(md5(wp_json_encode($L)), 0, 12); $C = []; foreach (self::SAY as $k => $x) if (is_readable($f = self::file($k))) $C[$k] = substr(md5_file($f), 0, 12); return ['v' => $v, 'clips' => (object) $C] + (($b['v'] ?? '') === $v ? [] : ['list' => (object) $L]);
    }

    /* ---------------- صوت الرسالة: نبرة المقسم القديم ---------------- */
    static function file($k) { $u = wp_upload_dir(); return rtrim($u['basedir'], '/') . '/mutqan-tts/block-' . $k . '-1.ul'; }
    static function tone($hz, $sec, $amp = .22) { $o = []; $n = (int) ($sec * 16000); for ($i = 0; $i < $n; $i++) { $g = min(1, $i / 80, ($n - $i) / 80); $o[] = $hz ? $g * $amp * sin(2 * M_PI * $hz * $i / 16000) : 0.0; } return $o; }
    /** صوت 24 كيلو ← 16 كيلو بنطاق التليفون (300–3400)، وبمستوى ثابت */
    static function phone_band($pcm) {
        $x = array_values(unpack('s*', $pcm)); $M = 72; $h = []; for ($i = 0; $i <= $M; $i++) { $d = $i - $M / 2; $w = .54 - .46 * cos(2 * M_PI * $i / $M); $f = function ($c) use ($d) { return $d == 0 ? 2 * $c : sin(2 * M_PI * $c * $d) / (M_PI * $d); }; $h[] = $w * ($f(3400 / 24000) - $f(300 / 24000)); }
        $n = count($x); $a = 0; while ($a < $n && abs($x[$a]) < 300) $a++; while ($n > $a && abs($x[$n - 1]) < 300) $n--; if ($n - $a < 24000) return []; $o = []; $pk = 1; for ($p = (float) $a; $p < $n; $p += 1.5) { $c = (int) round($p); $s = 0.0; for ($i = 0; $i <= $M; $i++) { $j = $c + $i - 36; if ($j >= $a && $j < $n) $s += $x[$j] * $h[$i]; } $o[] = $s; $pk = max($pk, abs($s)); } foreach ($o as &$v) $v = $v / $pk * .8; return $o;
    }
    static function ulaw($x) { $o = ''; foreach ($x as $f) { $v = (int) round(max(-1, min(1, $f)) * 32767); $s = $v < 0 ? 128 : 0; $v = min(32635, abs($v)) + 132; $e = 7; for ($m = 0x4000; $e > 0 && !($v & $m); $m >>= 1) $e--; $o .= chr(~($s | $e << 4 | ($v >> ($e + 3) & 15)) & 255); } return $o; }
    static function mix($k, $v) { $q = self::tone(0, .8); $b = []; for ($i = 0; $i < 3; $i++) $b = array_merge($b, self::tone(425, .5), self::tone(0, .5)); return $k === 'busy' ? array_merge(self::tone(0, .4), $v, $q, $v, self::tone(0, .5), $b) : array_merge(self::tone(0, .4), self::tone(950, .33), self::tone(1400, .33), self::tone(1800, .33), self::tone(0, .5), $v, $q, $v, self::tone(0, .4)); }
    static function norm($s) { return trim(preg_replace(['/[\x{064B}-\x{0652}\x{0640}]/u', '/[أإآ]/u', '/ة/u', '/ى/u', '/[^\p{L}]+/u'], ['', 'ا', 'ه', 'ي', ' '], (string) $s)); }
    /** رسالة واحدة في المرة، وما بتتحفظش غير لما اللي اتقال يطلع هو المكتوب */
    static function make() {
        foreach (self::SAY as $k => $t) {
            if (is_readable(self::file($k)) || get_transient('mwc_block_tts')) continue; set_transient('mwc_block_tts', 1, 10 * MINUTE_IN_SECONDS); $key = MWC_CC::gem(); if ($key === '') return; $e = '';
            foreach (['gemini-2.5-flash-preview-tts', 'gemini-3.1-flash-tts-preview'] as $m) {
                $h = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent', ['timeout' => 45, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => [['text' => self::STYLE . "\n" . $t]]]], 'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => 'Kore']]]]])]);
                if (is_wp_error($h)) { $e = $h->get_error_message(); continue; } $raw = base64_decode((string) (json_decode(wp_remote_retrieve_body($h), true)['candidates'][0]['content']['parts'][0]['inlineData']['data'] ?? '')); if (strlen($raw) < 48000) { $e = 'HTTP ' . (int) wp_remote_retrieve_response_code($h); continue; } if (substr($raw, 0, 4) === 'RIFF') $raw = substr($raw, 44); $raw = substr($raw, 0, strlen($raw) & ~1);
                $w = ''; try { $w = (string) Mutqan_AI::transcribe('RIFF' . pack('V', 36 + strlen($raw)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16) . 'data' . pack('V', strlen($raw)) . $raw, 'audio/wav'); } catch (\Throwable $x) { $e = $x->getMessage(); } similar_text(self::norm($w), self::norm($t), $pc); if ($pc < 75) { $e = 'قال كلام مختلف ' . (int) $pc . '%: ' . mb_substr($w, 0, 60); continue; }
                $v = self::phone_band($raw); if (!$v) { $e = 'الصوت قصير'; continue; } $f = self::file($k); wp_mkdir_p(dirname($f)); if (@file_put_contents($f, self::ulaw(self::mix($k, $v))) === false) { $e = 'ما اتحفظش'; continue; } $e = ''; break;
            }
            update_option('mwc_block_err', $e, false); return;
        }
    }

    /* ---------------- الشاشة ---------------- */
    static function rest_block($b) {
        MWC_Hand::can(true); if (is_array($b['set'] ?? null)) self::set($b['set']['phone'] ?? '', (string) ($b['set']['k'] ?? ''), $b['set']['note'] ?? ''); if (isset($b['del'])) self::del($b['del']);
        $A = self::all(); $P = $A ? MWC_Calls::people(array_map('strval', array_keys($A))) : []; $L = []; foreach ($A as $t => $x) $L[] = ['t' => (string) $t, 'label' => $P[$t]['label'], 'phone' => MWC_Calls::local((string) $t), 'k' => $x['k'], 'n' => (int) $x['n'], 'last' => MWC_Hand::at((int) $x['last']), 'note' => $x['note'] ?? '', 'at' => (int) $x['at'], 'how' => $x['how'] ?? '']; usort($L, function ($a, $b) { return $b['at'] <=> $a['at']; });
        $D = []; foreach ((array) get_option('mwc_block_dev', []) as $d) if ($d['at'] > time() - 7 * DAY_IN_SECONDS) $D[] = ['name' => $d['name'], 'role' => $d['role'], 'con' => $d['con'], 'line' => $d['line'], 'live' => (int) ($d['at'] > time() - 420)]; $C = []; foreach (self::SAY as $k => $x) $C[$k] = (int) is_readable(self::file($k)); return ['kinds' => self::KINDS, 'list' => $L, 'devs' => $D, 'clips' => $C, 'say' => self::SAY];
    }
    static function routes() {
        $w = function ($f) { return function ($q) use ($f) { try { return $f($q); } catch (\Throwable $e) { $c = (int) $e->getCode(); return new WP_Error('mwc', $e->getMessage(), ['status' => in_array($c, [401, 403], true) ? $c : 400]); } }; };
        register_rest_route(MWC_NS, '/calls/block', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) { return self::rest_block($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/dev_block', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { $d = MWC_Calls::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return self::dev_block($q->get_json_params() ?: [], $d); })]);
    }
}
add_action('rest_api_init', ['MWC_Block', 'routes']); add_action('mwc_tick', ['MWC_Block', 'make'], 99);
