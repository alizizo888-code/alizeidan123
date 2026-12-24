<?php
/** صوت فيديوهات ESOO: ستات مصريات (شرح أو حوار) بمفتاح Gemini بتاع الموقع. علي وافق بنفسه 2026-12-24 («أيوه، استخدمه لـ ESOO»).
 *  الحصة اليومية مشتركة مع أكسجين (MWC_Story::MODELS)، فبنعدّ في نفس العدّاد. من غير موسيقى. */
if (!defined('ABSPATH')) exit;
class MWC_EsooVoice {
    const OPT = 'esoo_voice'; const SR = 24000; const MAX = 18;   // نداءات ESOO في اليوم
    static function o() { $o = get_option(self::OPT, []); return is_array($o) ? $o : []; }
    static function dir() { $b = MWC_Esoo::on('esoo', function () { return MWC_Esoo::base(); }); wp_mkdir_p($b['dir'] . '/v'); return ['dir' => $b['dir'] . '/v', 'url' => $b['url'] . '/v']; }
    static function routes() {
        foreach (['/esoo/voice' => 'make', '/esoo/voice-mix' => 'mix', '/esoo/voice-plan' => 'plan'] as $p => $cb) register_rest_route(MWC_NS, $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => [self::class, $cb]]);
    }
    static function key($p) { return preg_replace('~[^a-z0-9-]~', '', (string) ($p['k'] ?? '')); }
    /** {k, va, vb, l:[{w:a|b, t, st}], redo} ← مدة كل جملة بالثانية */
    static function make(WP_REST_Request $q) { return self::rec($q->get_json_params() ?: []); }
    static function rec($p) {
        $k = self::key($p); $L = array_slice(array_values((array) ($p['l'] ?? [])), 0, 24); if ($k === '' || !$L) return new WP_Error('bad', 'النص ناقص', ['status' => 400]);
        $h = md5(wp_json_encode([$L, $p['va'] ?? '', $p['vb'] ?? '', (int) ($p['redo'] ?? 0)])); $o = self::o(); $d = self::dir(); $f = $d['dir'] . '/' . $k . '.pcm';
        if (($o['k'][$k]['h'] ?? '') === $h && is_file($f)) return self::out($o['k'][$k], 1);
        if (!class_exists('Mutqan_AI') || !class_exists('MWC_Story')) return new WP_Error('ai', 'محرك الصوت مش متاح', ['status' => 503]);
        $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($key === '') return new WP_Error('ai', 'مفتاح Gemini مش محفوظ', ['status' => 503]);
        $day = MWC_Story::pday(); if (($o['day'] ?? '') !== $day) { $o['day'] = $day; $o['n'] = 0; } if ((int) $o['n'] >= self::MAX) return new WP_Error('quota', 'حصة صوت ESOO النهارده خلصت', ['status' => 429]);
        $s = MWC_Story::o(); if (($s['mday'] ?? '') !== $day) $s = MWC_Story::put(['mday' => $day, 'mu' => [], 'mb' => [], 'sn' => 0]);
        @set_time_limit(280); @ignore_user_abort(true); $two = in_array('b', array_column($L, 'w'), true); $va = preg_replace('~\W~', '', (string) ($p['va'] ?? 'Sulafat')); $vb = preg_replace('~\W~', '', (string) ($p['vb'] ?? 'Leda')); $err = 'حصة الصوت النهارده خلصت';
        foreach (MWC_Story::MODELS as $m => $c) {
            if ((int) ($s['mu'][$m] ?? 0) >= $c['max'] || time() < (int) ($s['mb'][$m] ?? 0)) continue; $parts = []; $txt = '';
            foreach ($L as $x) { $w = ($x['w'] ?? 'a') === 'b' ? 'Client' : 'Expert'; $t = sanitize_text_field((string) $x['t']); $st = sanitize_text_field((string) ($x['st'] ?? 'warm')); $txt .= $w . ': ' . $t . "\n"; $parts[] = ['text' => $t . ' <long pause>', 'speech_metadata' => ['speaker' => $w, 'style' => $st . ', native Egyptian woman speaking everyday Egyptian colloquial Arabic (Cairo and Delta accent, not Gulf, not classical), natural human rhythm']]; }
            $say = "Read these Egyptian Arabic lines aloud EXACTLY as written, one after another, in everyday Egyptian colloquial accent (not Gulf, not classical). Expert: an adult Egyptian woman, " . sanitize_text_field((string) ($L[0]['st'] ?? 'warm')) . ". Client: a young Egyptian woman. Leave a clear pause of about one second between lines and no long pause inside a line. Do not read speaker names.\n\n" . $txt;
            $v = function ($n) { return ['prebuiltVoiceConfig' => ['voiceName' => $n]]; };
            $sc = $two || !empty($c['new']) ? ['multiSpeakerVoiceConfig' => ['speakerVoiceConfigs' => [['speaker' => 'Expert', 'voiceConfig' => $v($va)], ['speaker' => 'Client', 'voiceConfig' => $v($vb)]]]] : ['voiceConfig' => $v($va)];
            $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent', ['timeout' => 200, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => !empty($c['new']) ? $parts : [['text' => $say]]]], 'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => $sc]])]);
            $s = MWC_Story::o(); $mu = (array) ($s['mu'] ?? []); $mu[$m] = (int) ($mu[$m] ?? 0) + 1; $mb = (array) ($s['mb'] ?? []); $code = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r); if ($code === 429) $mb[$m] = time() + 3600; $s = MWC_Story::put(['mu' => $mu, 'mb' => $mb]);
            $o['n'] = (int) $o['n'] + 1; $j = is_wp_error($r) ? [] : json_decode(wp_remote_retrieve_body($r), true); $a = ''; foreach ((array) ($j['candidates'][0]['content']['parts'] ?? []) as $y) if (!empty($y['inlineData']['data'])) $a .= base64_decode($y['inlineData']['data']);
            if ($a === '') { $err = $m . ' ' . $code . ' ' . (is_wp_error($r) ? $r->get_error_message() : mb_substr((string) ($j['error']['message'] ?? ($j['candidates'][0]['finishReason'] ?? '')), 0, 120)); continue; }
            if (substr($a, 0, 4) === 'RIFF') { $i = strpos($a, 'data'); $a = substr($a, $i + 8); }
            $g = self::cut($a, count($L)); if (!$g) { $err = $m . ' الجمل ما اتفصلتش'; continue; }
            file_put_contents($f, $a); $o['k'][$k] = ['h' => $h, 'g' => $g, 'm' => $m]; update_option(self::OPT, $o, false); return self::out($o['k'][$k], 0);
        }
        update_option(self::OPT, $o, false); return new WP_Error('tts', $err, ['status' => 503]);
    }
    static function out($x, $c) { return ['d' => array_map(function ($g) { return round($g[1] - $g[0], 2); }, $x['g']), 'm' => $x['m'], 'cached' => $c]; }
    /** يفصل التسجيل لـ n جملة على أطول n-1 سكتة */
    static function cut($a, $n) {
        $w = 480; $B = $w * 2; $T = intdiv(strlen($a), $B); $e = []; for ($i = 0; $i < $T; $i++) { $s = 0; foreach (unpack('v*', substr($a, $i * $B, $B)) as $k => $v) if ($k % 4 === 0) { if ($v > 32767) $v -= 65536; $s += $v * $v; } $e[$i] = sqrt($s / ($w / 4)); }
        if (!$e) return null; $q = $e; sort($q); $th = max(90, $q[(int) (count($q) * .92)] * .045); $i0 = 0; while ($i0 < $T && $e[$i0] < $th) $i0++; $i1 = $T - 1; while ($i1 > $i0 && $e[$i1] < $th) $i1--; $G = []; $st = -1;
        for ($i = $i0; $i <= $i1; $i++) { if ($e[$i] < $th) { if ($st < 0) $st = $i; } elseif ($st >= 0) { if ($i - $st >= 12) $G[] = [$i - $st, $st, $i]; $st = -1; } }
        if (count($G) < $n - 1) return null; usort($G, function ($x, $y) { return $y[0] <=> $x[0]; }); $G = array_slice($G, 0, $n - 1); usort($G, function ($x, $y) { return $x[1] <=> $y[1]; });
        $o = []; $s = $i0; foreach ($G as $g) { $o[] = [$s, $g[1]]; $s = $g[2]; } $o[] = [$s, $i1 + 1]; $f = $w / self::SR;
        return array_map(function ($x) use ($f, $T) { return [round(max(0, $x[0] - 3) * $f, 3), round(min($T, $x[1] + 6) * $f, 3)]; }, $o);
    }
    /** {k, id, at:[ثانية بداية كل جملة], sw:[بداية كل مشهد], T} ← الصوت بيتركب على الفيديو، والـVPS بيلزقه */
    static function mix(WP_REST_Request $q) { return self::put_on($q->get_json_params() ?: []); }
    static function put_on($p) {
        $k = self::key($p); $x = self::o()['k'][$k] ?? null; $d = self::dir(); $f = $d['dir'] . '/' . $k . '.pcm'; $T = min(90, (float) ($p['T'] ?? 0)); $at = array_values((array) ($p['at'] ?? []));
        if (!$x || !is_file($f) || $T < 5 || count($at) !== count($x['g'])) return new WP_Error('bad', 'الصوت أو التوقيت ناقص', ['status' => 400]);
        $it = MWC_Esoo::on('esoo', function () use ($p) { return MWC_Esoo::item((string) ($p['id'] ?? '')); }); if (!$it || !MWC_Esoo::is_video($it['file'])) return new WP_Error('bad', 'الفيديو مش موجود', ['status' => 404]);
        @set_time_limit(120); $a = file_get_contents($f); $o = str_repeat("\0\0", (int) ($T * self::SR));
        foreach ((array) ($p['sw'] ?? []) as $t) { $n = 7200; $y = 0; $b = ''; for ($i = 0; $i < $n; $i++) { $y += .12 * (mt_rand(-1000, 1000) / 1000 - $y); $b .= pack('v', (int) round($y * sin(M_PI * $i / $n) ** 2 * 5200) & 0xffff); } $z = 2 * (int) (max(0, (float) $t - .1) * self::SR); if ($z + strlen($b) <= strlen($o)) $o = substr_replace($o, $b, $z, strlen($b)); }
        $pe = 0; foreach ($x['g'] as $i => $g) { $s = substr($a, 2 * (int) ($g[0] * self::SR), 2 * (int) (($g[1] - $g[0]) * self::SR)); $sl = (float) ($p['sl'][$i] ?? 0); if ($sl > 0 && strlen($s) / 2 / self::SR > $sl) $s = self::faster($s, min(1.3, strlen($s) / 2 / self::SR / $sl)); $t0 = max((float) $at[$i], $pe ?? 0); $z = 2 * (int) ($t0 * self::SR); $pe = $t0 + strlen($s) / 2 / self::SR + .08; $s = substr($s, 0, max(0, strlen($o) - $z)); $o = substr_replace($o, $s, $z, strlen($s)); }
        $n = $k . '-' . substr(md5($o), 0, 8) . '.wav'; file_put_contents($d['dir'] . '/' . $n, MWC_Story::wav($o));
        return MWC_Esoo::on('esoo', function () use ($it, $d, $n) {
            $L = MWC_Esoo::get(MWC_Esoo::LIB); foreach ($L as &$y) if ($y['id'] === $it['id']) { $y['mus'] = 1; unset($y['off']); $y['v'] = 1; } unset($y); MWC_Esoo::put(MWC_Esoo::LIB, $L); $b = MWC_Esoo::base();
            $J = get_option(MWC_Audio::JOBS, []); $J = is_array($J) ? $J : []; $J['e' . substr(sha1($it['id']), 0, 16)] = ['type' => 'dub', 'n' => '', 'path' => $b['dir'] . '/' . $it['file'], 'url' => $b['url'] . '/' . rawurlencode($it['file']), 'audio' => $d['url'] . '/' . $n, 'it' => $it['id'], 'force' => 1, 'at' => time()]; update_option(MWC_Audio::JOBS, $J, false);
            return ['ok' => 1, 'audio' => $d['url'] . '/' . $n];
        });
    }
    /** تسريع بسيط من غير ما نبرة الصوت تتغير (WSOLA) */
    static function faster($pcm, $f) {
        if ($f <= 1.01) return $pcm; $x = array_values(unpack('v*', $pcm)); foreach ($x as &$v) if ($v > 32767) $v -= 65536; unset($v); $N = count($x); $w = 720; $h = 360; $R = 180; $o = array_slice($x, 0, $w); $n = count($o); $pos = 0;
        for ($k = 1; ; $k++) {
            $c = (int) ($k * $h * $f); if ($c + $w + $R >= $N) break; $b = $c; $bs = -INF; $ref = $pos + $h;
            for ($d = -$R; $d <= $R; $d += 6) { $q = $c + $d; if ($q < 0) continue; $s = 0; for ($i = 0; $i < $h; $i += 8) $s += $x[$ref + $i] * $x[$q + $i]; if ($s > $bs) { $bs = $s; $b = $q; } }
            $z = $n - $h; for ($i = 0; $i < $h; $i++) { $g = $i / $h; $o[$z + $i] = $o[$z + $i] * (1 - $g) + $x[$b + $i] * $g; } for ($i = $h; $i < $w; $i++) $o[] = $x[$b + $i]; $n = count($o); $pos = $b;
        }
        $r = ''; foreach ($o as $v) $r .= pack('v', max(-32768, min(32767, (int) round($v))) & 0xffff); return $r;
    }
    /** خطة الفيديو: النص والتوقيت. السيرفر بيسجل ويركّب وينشر لوحده أول ما الحصة تتجدد {k, id, va, vb, l, at, sl, sw, T} */
    static function plan(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $k = self::key($p); $it = MWC_Esoo::on('esoo', function () use ($p) { return MWC_Esoo::item((string) ($p['id'] ?? '')); });
        if ($k === '' || !$it || count((array) ($p['l'] ?? [])) !== count((array) ($p['at'] ?? []))) return new WP_Error('bad', 'الخطة ناقصة', ['status' => 400]);
        MWC_Esoo::on('esoo', function () use ($p) { $L = MWC_Esoo::get(MWC_Esoo::LIB); foreach ($L as &$y) if ($y['id'] === $p['id']) { $y['mus'] = 1; unset($y['off']); $y['v'] = 1; } unset($y); MWC_Esoo::put(MWC_Esoo::LIB, $L); });
        $P = get_option('esoo_voice_plan', []); $P = is_array($P) ? $P : []; $P[$k] = $p + ['tries' => 0]; update_option('esoo_voice_plan', $P, false); return ['ok' => 1, 'n' => count($P)];
    }
    static function tick() {
        $P = get_option('esoo_voice_plan', []); if (!is_array($P) || !$P || get_transient('esoo_voice_lock')) return; set_transient('esoo_voice_lock', 1, 290); $k = array_key_first($P); $p = $P[$k];
        try { $r = self::rec($p); if (!is_wp_error($r)) $r = self::put_on($p); } catch (\Throwable $e) { $r = new WP_Error('x', $e->getMessage()); }
        $ok = !is_wp_error($r); $wait = !$ok && in_array($r->get_error_code(), ['quota', 'tts', 'ai'], true); $P = get_option('esoo_voice_plan', []); unset($P[$k]);
        $bad = !$ok && preg_match('~ما اتفصلتش~u', $r->get_error_message()); if (!$ok && ($p['tries'] ?? 0) < ($wait && !$bad ? 200 : 3)) { $p['tries'] = (int) ($p['tries'] ?? 0) + 1; if ($bad) $p['redo'] = $p['tries']; $P[$k] = $p; }
        update_option('esoo_voice_plan', $P, false); $o = self::o(); $o['last'] = ['at' => time(), 'k' => $k, 'ok' => $ok ? 1 : 0, 'msg' => $ok ? '' : $r->get_error_message()]; update_option(self::OPT, $o, false);
        if ($ok) { MWC_Esoo::on('esoo', function () use ($k) { MWC_Esoo::log('', '🎙️ صوت الشرح اتسجل: ' . $k, true); }); delete_transient('esoo_voice_lock'); } elseif ($wait && !$bad) set_transient('esoo_voice_lock', 1, 900);
    }
}
add_action('rest_api_init', ['MWC_EsooVoice', 'routes']);
add_action('mwc_tick', ['MWC_EsooVoice', 'tick'], 4);   // قبل حكايات أكسجين عشان ياخد دوره من الحصة
