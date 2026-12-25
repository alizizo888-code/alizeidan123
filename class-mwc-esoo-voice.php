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
    static function make(WP_REST_Request $q) { $p = $q->get_json_params() ?: []; if (!empty($p['check'])) return self::check(['k' => $p['check'], 'l' => $p['l'] ?? []]); if (!empty($p['env'])) return self::env((string) $p['env'], (int) ($p['fps'] ?? 12)); if (!empty($p['go'])) return self::batch((int) ($p['n'] ?? 4), !empty($p['spare'])); return self::rec([$p], !empty($p['spare'])); }
    /** حركة البق: قوة الصوت لكل كادر (0-9) لكل جملة */
    static function env($k, $fps) {
        $k = self::key(['k' => $k]); $x = self::o()['k'][$k] ?? null; $f = self::dir()['dir'] . '/' . $k . '.pcm'; if (!$x || !is_file($f)) return new WP_Error('bad', 'مفيش تسجيل', ['status' => 404]);
        $a = file_get_contents($f); $st = intdiv(self::SR, max(6, min(30, $fps))); $o = []; $mx = 1; foreach ($x['g'] as $g) { $r = []; for ($i = (int) ($g[0] * self::SR); $i < $g[1] * self::SR; $i += $st) { $s = 0; $c = 0; foreach (unpack('v*', (string) substr($a, 2 * $i, 2 * $st)) ?: [0] as $n => $v) if ($n % 5 === 0) { if ($v > 32767) $v -= 65536; $s += $v * $v; $c++; } $r[] = $e = sqrt($s / max(1, $c)); $mx = max($mx, $e); } $o[] = $r; }
        return ['e' => array_map(function ($r) use ($mx) { return implode('', array_map(function ($v) use ($mx) { return min(9, (int) (sqrt($v / $mx) * 9.6)); }, $r)); }, $o)];
    }
    static function hash($p) { return md5(wp_json_encode([array_map(function ($x) { return [$x['w'] ?? 'a', $x['t'] ?? '', $x['st'] ?? '']; }, (array) $p['l']), $p['va'] ?? '', $p['vb'] ?? ''])); }
    static function info() { $s = MWC_Story::o(); $r = []; foreach (MWC_Story::MODELS as $m => $c) $r[$m] = (int) ($s['mu'][$m] ?? 0) . '/' . $c['max'] . ((int) ($s['mb'][$m] ?? 0) > time() ? ' وقف لحد ' . gmdate('H:i', $s['mb'][$m] + 10800) : ''); return $r; }
    /** تسجيل كذا فيديو في نداء واحد (نفس الصوتين) ← مدد الجمل. spare = يستخدم آخر نداء احتياطي في اليوم */
    static function rec($P, $spare = false) {
        $L = []; foreach ($P as $p) { if (self::key($p) === '' || empty($p['l'])) return new WP_Error('bad', 'النص ناقص', ['status' => 400]); foreach ($p['l'] as $x) $L[] = $x; } if (count($L) > 60) return new WP_Error('bad', 'النص طويل', ['status' => 400]);
        if (!class_exists('Mutqan_AI') || !class_exists('MWC_Story')) return new WP_Error('ai', 'محرك الصوت مش متاح', ['status' => 503]);
        $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($key === '') return new WP_Error('ai', 'مفتاح Gemini مش محفوظ', ['status' => 503]);
        $o = self::o(); $d = self::dir(); $day = MWC_Story::pday(); if (($o['day'] ?? '') !== $day) { $o['day'] = $day; $o['n'] = 0; } if ((int) $o['n'] >= self::MAX) return new WP_Error('quota', 'حصة صوت ESOO النهارده خلصت', ['status' => 429]);
        $s = MWC_Story::o(); if (($s['mday'] ?? '') !== $day) $s = MWC_Story::put(['mday' => $day, 'mu' => [], 'mb' => [], 'sn' => 0]);
        @set_time_limit(290); @ignore_user_abort(true); $va = preg_replace('~\W~', '', (string) ($P[0]['va'] ?? 'Sulafat')); $vb = preg_replace('~\W~', '', (string) ($P[0]['vb'] ?? 'Leda')); $err = 'حصة الصوت النهارده خلصت ' . wp_json_encode(self::info(), JSON_UNESCAPED_UNICODE);
        foreach (MWC_Story::MODELS as $m => $c) {
            if ((int) ($s['mu'][$m] ?? 0) >= $c['max'] + ($spare ? 3 : 0) || (!$spare && time() < (int) ($s['mb'][$m] ?? 0))) continue; $parts = []; $txt = '';
            foreach ($L as $x) { $w = ($x['w'] ?? 'a') === 'b' ? 'Client' : 'Expert'; $t = sanitize_text_field((string) $x['t']); $st = sanitize_text_field((string) ($x['st'] ?? 'warm')); $txt .= $w . ': ' . $t . "\n"; $parts[] = ['text' => $t . ' <long pause>', 'speech_metadata' => ['speaker' => $w, 'style' => $st . ', native Egyptian woman speaking everyday Egyptian colloquial Arabic (Cairo and Delta accent, not Gulf, not classical), natural human rhythm']]; }
            $say = "Read these Egyptian Arabic lines aloud EXACTLY as written, one after another, in everyday Egyptian colloquial accent (not Gulf, not classical). Expert: an adult Egyptian woman, warm and confident. Client: a young Egyptian woman, expressive. Leave a clear pause of about one second between lines and no long pause inside a line. Do not read speaker names.\n\n" . $txt;
            $v = function ($n) { return ['prebuiltVoiceConfig' => ['voiceName' => $n]]; };
            $sc = ['multiSpeakerVoiceConfig' => ['speakerVoiceConfigs' => [['speaker' => 'Expert', 'voiceConfig' => $v($va)], ['speaker' => 'Client', 'voiceConfig' => $v($vb === $va ? 'Leda' : $vb)]]]];
            $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent', ['timeout' => 240, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => !empty($c['new']) ? $parts : [['text' => $say]]]], 'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => $sc]])]);
            $s = MWC_Story::o(); $mu = (array) ($s['mu'] ?? []); $mb = (array) ($s['mb'] ?? []); $code = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r); if ($code === 200) $mu[$m] = (int) ($mu[$m] ?? 0) + 1; if ($code === 429) $mb[$m] = time() + 3600; $s = MWC_Story::put(['mu' => $mu, 'mb' => $mb]);
            if ($code === 200) $o['n'] = (int) $o['n'] + 1; $j = is_wp_error($r) ? [] : json_decode(wp_remote_retrieve_body($r), true); $a = ''; foreach ((array) ($j['candidates'][0]['content']['parts'] ?? []) as $y) if (!empty($y['inlineData']['data'])) $a .= base64_decode($y['inlineData']['data']);
            if ($a === '') { $err = $m . ' ' . $code . ' ' . (is_wp_error($r) ? $r->get_error_message() : mb_substr((string) ($j['error']['message'] ?? ($j['candidates'][0]['finishReason'] ?? '')), 0, 160)); continue; }
            if (substr($a, 0, 4) === 'RIFF') { $i = strpos($a, 'data'); $a = substr($a, $i + 8); }
            file_put_contents($d['dir'] . '/last.wav', MWC_Story::wav($a)); $g = self::cut($a, array_map(function ($x) { return self::est($x['t']); }, $L)); if (!$g) { $err = $m . ' الجمل ما اتفصلتش (' . round(strlen($a) / 48000) . ' ث، ' . count($L) . ' جملة)'; update_option(self::OPT, $o, false); return new WP_Error('split', $err, ['status' => 503]); }
            $i = 0; $res = []; foreach ($P as $p) { $k = self::key($p); $n = count($p['l']); $G = array_slice($g, $i, $n); $i += $n; $z = max(0, $G[0][0] - .05); $f = 2 * (int) ($z * self::SR); $t = 2 * (int) (($G[$n - 1][1] + .05) * self::SR); file_put_contents($d['dir'] . '/' . $k . '.pcm', substr($a, $f, $t - $f)); $o['k'][$k] = ['h' => self::hash($p), 'm' => $m, 'g' => array_map(function ($y) use ($z) { return [round($y[0] - $z, 3), round($y[1] - $z, 3)]; }, $G)]; $res[$k] = self::out($o['k'][$k], 0); }
            update_option(self::OPT, $o, false); return $res;
        }
        update_option(self::OPT, $o, false); return new WP_Error('tts', $err, ['status' => 503]);
    }
    static function est($t) { return max(.9, mb_strlen(preg_replace('~[^\p{L}\p{N} ]~u', '', (string) $t)) / 13.5); }
    /** Gemini يسمع كل جملة متقطعة ويقارنها بالنص واللهجة ← [درجة، الجمل الغلط، ملاحظة]، ومعاها هل الصوت اتركب على الفيديو */
    static function check($p) {
        $k = self::key($p); $x = self::o()['k'][$k] ?? null; $f = self::dir()['dir'] . '/' . $k . '.pcm'; if (!$x || !is_file($f)) return new WP_Error('bad', 'مفيش تسجيل', ['status' => 404]);
        $c = (array) (Mutqan_AI::runtime()['providers']['gemini'] ?? []); $L = ''; foreach ((array) $p['l'] as $i => $y) $L .= ($i + 1) . ') ' . sanitize_text_field((string) $y['t']) . "\n"; $a = file_get_contents($f); $o = '';
        foreach ($x['g'] as $g) $o .= substr($a, 2 * (int) ($g[0] * self::SR), 2 * (int) (($g[1] - $g[0]) * self::SR)) . str_repeat("\0\0", 24000);
        $q = "The audio is an Egyptian Arabic voice-over cut into " . count($x['g']) . " clips with one second of silence between clips. Expected clips in order:\n" . $L . "\nReturn JSON only: {\"score\": 1-10 (how natural the EGYPTIAN colloquial dialect sounds; Gulf or classical lowers it), \"bad\": [numbers of clips that do not contain exactly their expected sentence, are cut mid-word, or have a clearly mispronounced word], \"female\": true if all speakers are women, \"note\": \"short reason in Arabic\"}";
        @set_time_limit(200); $e = ''; foreach (['gemini-2.5-flash', 'gemini-2.5-flash-lite', (string) ($c['model'] ?? '')] as $m) { if ($m === '') continue;
            $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($m) . ':generateContent', ['timeout' => 90, 'headers' => ['x-goog-api-key' => (string) $c['key'], 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => [['inlineData' => ['mimeType' => 'audio/wav', 'data' => base64_encode(MWC_Story::wav($o))]], ['text' => $q]]]], 'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0]])]);
            if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) { $e = is_wp_error($r) ? $r->get_error_message() : (string) wp_remote_retrieve_response_code($r); continue; }
            $j = json_decode(wp_remote_retrieve_body($r), true); $z = json_decode((string) ($j['candidates'][0]['content']['parts'][0]['text'] ?? ''), true); if (is_array($z)) return $z; $e = 'json'; }
        return new WP_Error('qa', $e, ['status' => 503]);
    }
    /** يسجل أول n خطط بنفس الصوتين في نداء واحد ويركّبهم */
    static function batch($n = 4, $spare = false) {
        $P = get_option('esoo_voice_plan', []); if (!is_array($P) || !$P) return ['left' => 0]; $B = []; $v = null; $c = 0; $o = self::o(); $done = [];
        foreach ($P as $k => $p) { if (is_file(self::dir()['dir'] . '/' . $k . '.pcm') && ($o['k'][$k]['h'] ?? '') === self::hash($p)) { $r = self::put_on($p); if (!is_wp_error($r)) { unset($P[$k]); $done[] = $k; } continue; } $y = $p['va'] . $p['vb']; if ($v === null) $v = $y; if ($y === $v && count($B) < max(1, $n) && $c + count($p['l']) <= 48) { $B[$k] = $p; $c += count($p['l']); } }
        if ($done) update_option('esoo_voice_plan', $P, false); if (!$B) return ['left' => count($P), 'done' => $done]; $r = self::rec(array_values($B), $spare); if (is_wp_error($r)) return $r;
        $P = get_option('esoo_voice_plan', []); foreach ($B as $k => $p) { $x = self::put_on($p); if (!is_wp_error($x)) { unset($P[$k]); $done[] = $k; } } update_option('esoo_voice_plan', $P, false); return ['left' => count($P), 'done' => $done, 'd' => $r];
    }
    static function out($x, $c) { return ['d' => array_map(function ($g) { return round($g[1] - $g[0], 2); }, $x['g']), 'm' => $x['m'], 'cached' => $c]; }
    /** يفصل التسجيل لجمل: بيختار السكتات اللي تخلّي مدة كل جملة أقرب لطول نصها (برمجة ديناميكية) */
    static function cut($a, $E) {
        $n = count($E); $w = 480; $B = $w * 2; $T = intdiv(strlen($a), $B); $e = []; for ($i = 0; $i < $T; $i++) { $s = 0; $c = 0; foreach (unpack('v*', substr($a, $i * $B, $B)) as $k => $v) if ($k % 6 === 0) { if ($v > 32767) $v -= 65536; $s += $v * $v; $c++; } $e[$i] = sqrt($s / max(1, $c)); }
        if (!$e) return null; $q = $e; sort($q); $th = max(90, $q[(int) (count($q) * .92)] * .045); $i0 = 0; while ($i0 < $T && $e[$i0] < $th) $i0++; $i1 = $T - 1; while ($i1 > $i0 && $e[$i1] < $th) $i1--; $G = []; $st = -1;
        for ($i = $i0; $i <= $i1; $i++) { if ($e[$i] < $th) { if ($st < 0) $st = $i; } elseif ($st >= 0) { if ($i - $st >= 10) $G[] = [$st, $i, $i - $st]; $st = -1; } }
        $M = count($G); if ($M < $n - 1) return null; $f = $w / self::SR; $sp = ($i1 - $i0) * $f; foreach ($G as $g) if ($g[2] >= 25) $sp -= $g[2] * $f; $r = max(.6, min(1.7, $sp / array_sum($E)));
        // نقطة j = بداية بعد السكتة j (0 = أول التسجيل)، وآخر نقطة = النهاية
        $S = [$i0]; $F = [null]; foreach ($G as $g) { $S[] = $g[1]; $F[] = $g[0]; } $D = [0 => [0, null]]; $tr = [];
        for ($k = 1; $k <= $n; $k++) {
            $N = []; foreach ($D as $j => $x) for ($h = $j + 1; $h <= $M + 1; $h++) { if ($k === $n) $h = $M + 1; elseif ($h > $M) break; $en = $h > $M ? $i1 + 1 : $F[$h]; $du = ($en - $S[$j]) * $f; $q = log(max(.05, $du) / ($E[$k - 1] * $r)); if ($q > 1.5) break; $c = $x[0] + $q * $q * 3 - ($h <= $M ? min(1.2, $G[$h - 1][2] * $f) * 1.2 : 0); if (!isset($N[$h]) || $c < $N[$h][0]) $N[$h] = [$c, $j]; }
            $tr[$k] = $N; $D = $N; if (!$D) return null;
        }
        if (!isset($D[$M + 1])) return null; $o = []; $h = $M + 1; for ($k = $n; $k >= 1; $k--) { $j = $tr[$k][$h][1]; $en = $h > $M ? $i1 + 1 : $F[$h]; $o[] = [$S[$j], $en]; $h = $j; } $o = array_reverse($o); $bad = 0;
        foreach ($o as $k => $x) { $q = ($x[1] - $x[0]) * $f / ($E[$k] * $r); if ($q < .42 || $q > 2.4) $bad++; } if ($bad) return null;
        return array_map(function ($x) use ($f, $T) { return [round(max(0, $x[0] - 3) * $f, 3), round(min($T, $x[1] + 6) * $f, 3)]; }, $o);
    }
    /** {k, id, at:[ثانية بداية كل جملة], sw:[بداية كل مشهد], T} ← الصوت بيتركب على الفيديو، والـVPS بيلزقه */
    static function mix(WP_REST_Request $q) { return self::put_on($q->get_json_params() ?: []); }
    static function put_on($p) {
        $k = self::key($p); $x = self::o()['k'][$k] ?? null; $d = self::dir(); $f = $d['dir'] . '/' . $k . '.pcm'; if (!empty($p['src'])) { $x = ['g' => []]; $f = $d['dir'] . '/' . $k . '.pcm'; $buf = ''; foreach ((array) $p['src'] as $y) { $sk = self::key(['k' => $y[0]]); $g = self::o()['k'][$sk]['g'][(int) $y[1]] ?? null; if (!$g) return new WP_Error('bad', 'جملة ناقصة ' . $sk, ['status' => 400]); if (isset($y[2])) $g[0] += (float) $y[2]; if (!empty($y[3])) $g[1] = min($g[1], $g[0] + (float) $y[3]);   // قص جزء من الجملة
            $z = strlen($buf) / 2 / self::SR; $buf .= substr((string) file_get_contents($d['dir'] . '/' . $sk . '.pcm'), 2 * (int) ($g[0] * self::SR), 2 * (int) (($g[1] - $g[0]) * self::SR)); $x['g'][] = [$z, strlen($buf) / 2 / self::SR]; } file_put_contents($f, $buf); } $T = min(90, (float) ($p['T'] ?? 0)); $at = array_values((array) ($p['at'] ?? []));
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
        $P = get_option('esoo_voice_plan', []); if (!is_array($P) || !$P || get_transient('esoo_voice_lock')) return; set_transient('esoo_voice_lock', 1, 290); $o = self::o(); $n = max(1, (int) ($o['bn'] ?? 4));
        try { $r = self::batch($n); } catch (\Throwable $e) { $r = new WP_Error('x', $e->getMessage()); } $ok = !is_wp_error($r); $o = self::o(); $o['last'] = ['at' => time(), 'ok' => $ok ? 1 : 0, 'msg' => $ok ? implode('، ', $r['done'] ?? []) : $r->get_error_message()];
        $o['bn'] = !$ok && $r->get_error_code() === 'split' ? max(1, $n - 1) : ($ok ? 4 : $n); update_option(self::OPT, $o, false); if ($ok) delete_transient('esoo_voice_lock'); elseif ($r->get_error_code() !== 'split') set_transient('esoo_voice_lock', 1, 900);
        MWC_Esoo::on('esoo', function () use ($ok, $o) { static $x; if ($ok) MWC_Esoo::log('', '🎙️ صوت الشرح اتسجل', true, $o['last']['msg']); });
    }
}
add_action('rest_api_init', ['MWC_EsooVoice', 'routes']);
add_action('mwc_tick', ['MWC_EsooVoice', 'tick'], 4);   // قبل حكايات أكسجين عشان ياخد دوره من الحصة
