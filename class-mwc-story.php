<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎭 حكايات أكسجين (علي 2026-12-22): ريل رسوم متحركة بصوت (زبون يشتكي ← فني أكسجين يصلّح ← نصيحة/تنبيه) + صورة «المشكلة والحل».
 * الحكايات في story-bank.json، الصوت من Gemini (صوتين رجال، لهجة حجازية)، والرسم على الـVPS (dz/story.py).
 */
class MWC_Story {
    const OPT = 'mwc_story', MAXS = 60, BATCH = 4;   // 60 حكاية في اليوم بالكتير (عشان الرسم على السيرفر)
    /** كل موديل صوت له رصيد مجاني يومي لوحده (حوالي 10 طلبات). 2.5-flash آخر واحد وبحد أقل لأنه بيخدم ردود الواتساب الصوتية. new = صيغة 3.8 (speech_metadata) */
    const MODELS = ['gemini-3.8-flash-tts' => ['max' => 9, 'new' => 1], 'gemini-3.8-flash-lite-tts' => ['max' => 9, 'new' => 1], 'gemini-3.1-flash-tts-preview' => ['max' => 9, 'new' => 0], 'gemini-2.5-flash-preview-tts' => ['max' => 6, 'new' => 0]];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['done' => [], 'day' => '', 'n' => 0, 'next' => 0, 'err' => ''], is_array($o) ? $o : []); }
    static function put($b) { $o = array_merge(self::o(), $b); update_option(self::OPT, $o, false); return $o; }
    static function bank() { static $b = null; if ($b === null) $b = json_decode((string) file_get_contents(__DIR__ . '/story-bank.json'), true) ?: []; return $b; }

    static function tick() {
        if (!class_exists('MWC_Design') || empty(MWC_Design::cfg()['on'])) return;
        self::redo(); self::retire(); self::express();
        $o = self::o(); $day = self::pday(); if (($o['mday'] ?? '') !== $day) $o = self::put(['mday' => $day, 'mu' => [], 'mb' => [], 'sn' => 0]);
        if ((int) $o['sn'] >= self::MAXS || time() < (int) $o['next'] || self::backlog() >= 12) return;
        $m = ''; foreach (self::MODELS as $x => $c) if ((int) ($o['mu'][$x] ?? 0) < $c['max'] && time() >= (int) ($o['mb'][$x] ?? 0)) { $m = $x; break; }
        if ($m === '') return;
        $sz = max(1, min(self::BATCH, (int) ($o['sz'] ?? self::BATCH))); $ks = []; $B = self::bank(); foreach ($B as $x => $_) if (!isset($o['done'][$x])) { $ks[] = $x; if (count($ks) >= $sz) break; }
        if (!$ks) return;
        $o['mu'][$m] = (int) ($o['mu'][$m] ?? 0) + 1; self::put(['next' => time() + 420, 'mu' => $o['mu']]);   // لو الطلب اتقطع ما نعيدش فورًا
        $vl = []; $at = []; foreach ($ks as $x) { $at[$x] = count($vl); foreach ($B[$x]['l'] as $z) $vl[] = $z['ar']; }
        $r = self::voice($ks, $B, $m);
        if (is_string($r) && strpos($r, 'http') === 0) {
            foreach ($ks as $x) self::enqueue($x, $r, $vl, $at[$x]);
            $o = self::o(); foreach ($ks as $x) $o['done'][$x] = time(); self::put(['done' => $o['done'], 'sn' => (int) $o['sn'] + count($ks), 'next' => time() + 420, 'err' => '', 'sz' => self::BATCH, 'last' => $m]); MWC_Design::logx('🎭 حكايات جديدة بصوت: ' . implode('، ', $ks) . ' • ' . $m);
        } else {
            $o = self::o(); $r = (string) $r; $q = strpos($r, '429') !== false; $bad = (bool) preg_match('/HTTP 40[034]/', $r);
            // رصيد خلص أو الموديل مش متاح: نسيبه ونجرب اللي بعده. غير كده: نصغّر الطلب
            if ($q || $bad) $o['mb'][$m] = time() + ($q ? 3 * 3600 : 12 * 3600);
            self::put(['mb' => $o['mb'], 'next' => time() + ($q || $bad ? 60 : 900), 'sz' => $q || $bad ? $sz : max(1, intdiv($sz, 2)), 'err' => gmdate('H:i') . ' ' . $ks[0] . ' ' . mb_substr($r, 0, 260)]);
        }
    }
    /** فيديو تقسيم صوته طلع غلط: يتأرشف ويتسجل من جديد (مرة واحدة) */
    static function redo() {
        $o = self::o(); if (!empty($o['redo1'])) return; $all = MWC_Status::metas(); foreach ($all as $k => $m) if (($m['story'] ?? '') === 'duct-1') { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'voice'; } update_option(MWC_Status::META, $all, false);
        unset($o['done']['duct-1']); self::put(['done' => $o['done'], 'redo1' => 1]);
    }
    /** يوم رصيد جوجل بيتجدد نص الليل بتوقيت المحيط الهادي */
    static function pday() { return (new DateTime('now', new DateTimeZone('America/Los_Angeles')))->format('Y-m-d'); }
    /** حكايات متسجلة ومستنية الرسم */
    static function backlog() { $n = 0; foreach (MWC_Design::o(MWC_Design::Q) as $x) if (!empty($x['story'])) $n++; return $n; }
    static function wav($pcm) { $z = strlen($pcm); return 'RIFF' . pack('V', 36 + $z) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16) . 'data' . pack('V', $z) . $pcm; }
    /** الحوارات كلها في طلب واحد بصوتين → ملف wav في uploads/mutqan-tts */
    static function voice($ks, $B, $m) {
        $b = $B[$ks[0]]; if (!class_exists('Mutqan_AI')) return 'no_ai'; $new = !empty(self::MODELS[$m]['new']); $txt = ''; $parts = [];
        foreach ($ks as $k) {
            $L = $B[$k]['l']; $c = 0; $last = count($L) - 1;
            foreach ($L as $i => $x) {
                $t = $x['w'] === 't'; $txt .= ($t ? 'Technician' : 'Customer') . ': ' . $x['ar'] . "\n";
$sc = $x['s'] ?? ''; $md = $x['mode'] ?? ''; $up = $sc === 'hot' || $md === 'bad'; $ok = in_array($sc, ['cool', 'ba'], true) || $md === 'ok';
                $st = $t ? ($i === $last ? 'warm, confident, inviting' : ($md === 'alert' ? 'serious, caring warning' : ($up ? 'storytelling, a bit concerned' : ($ok ? 'proud, happy storytelling' : 'confident, friendly, reassuring')))) : ($up ? 'upset, worried, complaining' : ($ok ? 'relieved, happy, grateful' : ($c ? 'natural conversational' : 'curious, conversational'))); $c++;
                if ($sc === 'wise') $st = 'wise, slow, deep, reflective'; elseif ($sc === 'spot' && $t) $st = 'warm, respectful, addressing a dear customer'; if (!empty($x['st'])) $st = $x['st']; if (!$t && !empty($x['age'])) $st = ($x['age'] === 'old' ? 'elderly man with an aged gentle voice, ' : 'energetic young man, ') . $st;
                $parts[] = ['text' => $x['ar'] . ' <long pause>', 'speech_metadata' => ['speaker' => $t ? 'Technician' : 'Customer', 'style' => $st . ', Saudi Hijazi dialect, lively pace']];
            }
            $txt .= "\n";
        }
        $u = wp_upload_dir(); $n = 'story-' . md5($m . $b['v'] . $txt) . '.wav'; $dir = rtrim($u['basedir'], '/') . '/mutqan-tts'; $url = rtrim($u['baseurl'], '/') . '/mutqan-tts/' . $n;
        if (is_file($dir . '/' . $n)) return $url;
        $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($key === '') return 'no_gemini'; @set_time_limit(300);
        $say = "Read the following " . count($ks) . " short separate Saudi Arabic (Hijazi accent) dialogue(s) aloud, one after another, EXACTLY as written, word for word, in natural acting voices. Customer: an adult Saudi man, worried and upset at the start of each dialogue, then happy and relieved at its end. Technician: an adult Saudi man, confident, warm and calm. Natural lively pace. Leave a clear pause of about one second between lines and between dialogues, and no long pause inside a line. Do not read the speaker names.\n\n" . $txt;
        $v = function ($s, $n) { return ['speaker' => $s, 'voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $n]]]; };
        $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $m . ':generateContent', ['timeout' => 200, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode([
            'contents' => [['role' => 'user', 'parts' => $new ? $parts : [['text' => $say]]]],
            'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['multiSpeakerVoiceConfig' => ['speakerVoiceConfigs' => [$v('Customer', $b['v']), $v('Technician', 'Charon')]]]]])]);
        if (is_wp_error($r)) return $m . ' ' . $r->get_error_message();
        $j = json_decode(wp_remote_retrieve_body($r), true); $a = ''; foreach ((array) ($j['candidates'][0]['content']['parts'] ?? []) as $p) if (!empty($p['inlineData']['data'])) { $a = $p['inlineData']['data']; break; }
        if ($a === '') return 'HTTP ' . wp_remote_retrieve_response_code($r) . ' ' . $m . ' ' . mb_substr((string) ($j['error']['message'] ?? ($j['candidates'][0]['finishReason'] ?? '')), 0, 200);
        $raw = base64_decode($a); if (strlen($raw) < 24000 * 2 * 8 * count($ks)) return $m . ' short audio ' . strlen($raw);
        wp_mkdir_p($dir); if (@file_put_contents($dir . '/' . $n, substr($raw, 0, 4) === 'RIFF' ? $raw : self::wav($raw)) === false) return 'fs'; return $url;
    }
    /** الرسايل الموجهة والحِكم ليها الأولوية في الرسم والنشر (علي 2026-12-22) */
    static function hot($sk) { return (bool) preg_match('/^(toy|for|wise)-/', (string) $sk); }
    /** نوعيات الفيديو: toy كوميديا مجسّمة، wise حكمة، for رسالة لكل، talk المكيف يتكلم، chat محادثة، tale/regret/race روايات، myth صح ولا غلط، signs ٣ علامات، std شكوى وحل */
    static function type($sk) { $p = explode('-', (string) $sk)[0]; return in_array($p, ['toy', 'wise', 'for', 'talk', 'chat', 'tale', 'regret', 'race', 'myth', 'signs'], true) ? $p : 'std'; }
    static function enqueue($k, $voice, $vl = null, $vo = 0) {
        $b = self::bank()[$k];
        return MWC_Long::add(['k' => 'illus/story', 'top' => $b['f'], 'vid' => 1, 'story' => $b['l'], 'voice' => $voice, 'vl' => $vl, 'vo' => $vo, 'sk' => $k, 'cap' => $b['cap']]);
    }
    /** أول ما الحكاية تجهز تتنشر على طول (علي 2026-12-22)، زيادة على المعدل اليومي: واحدة كل نص ساعة، وبحد لكل منصة عشان ما تتحظرش */
    const XCAP = ['facebook' => 8, 'instagram' => 4, 'youtube' => 3, 'threads' => 6, 'tiktok' => 1]; const XWA = 4;
    static function express() {
        $h = (int) MWC_Store::riyadh('G'); if ($h < 8 || $h >= 23 || !class_exists('MWC_Social')) return; $o = self::o(); if (time() < (int) ($o['xnext'] ?? 0)) return;
        // النوعيات بالدور: الأقدم نشرًا الأول، وجوه كل نوعية الأقدم في المكتبة
        $n = ''; $ty = ''; $best = PHP_INT_MAX; $xt = (array) ($o['xt'] ?? []); foreach (MWC_Status::metas() as $k => $m) if (strpos($k, MWC_Status::VF . '/') === 0 && !empty($m['story']) && empty($m['xp']) && ($m['state'] ?? '') !== 'archived') { $y = self::type($m['story']); $w = (int) ($xt[$y] ?? 0); if ($w < $best) { $best = $w; $ty = $y; $n = substr($k, strlen(MWC_Status::VF) + 1); } }
        if ($n === '') return; $day = MWC_Store::riyadh('Y-m-d'); $x = ($o['xday'] ?? '') === $day ? (array) $o['xn'] : []; $c = MWC_Social::chans(); $q = get_option(MWC_Social::Q, []); $q = is_array($q) ? $q : []; $p = 0;
        foreach ($c as &$ch) {
            $cap = self::XCAP[$ch['p']] ?? 0; if (empty($ch['on']) || MWC_Social::held($ch) || !MWC_Social::wants($ch, 'vid') || (int) ($x[$ch['id']] ?? 0) >= $cap) continue;
            $u = (array) ($ch['used'][MWC_Status::VF] ?? []); if (in_array($n, $u, true)) continue;
            $u[] = $n; $ch['used'][MWC_Status::VF] = $u; $x[$ch['id']] = (int) ($x[$ch['id']] ?? 0) + 1; $p += (int) MWC_Social::push($q, $ch, MWC_Status::VF, $n, 'story');
        }
        unset($ch); if ($p) { MWC_Social::put_chans($c); update_option(MWC_Social::Q, $q, false); }
        if ((int) ($x['wa'] ?? 0) < self::XWA) { $x['wa'] = (int) ($x['wa'] ?? 0) + 1; $v = array_values(array_filter((array) get_option('mwc_vid_now', []), function ($z) { return ($z['ts'] ?? 0) > time() - 86400; })); $v[] = ['n' => $n, 'ts' => time()]; update_option('mwc_vid_now', $v, false); }
        MWC_Status::meta_put(MWC_Status::VF, $n, ['xp' => time()]); $xt[$ty] = time(); self::put(['xday' => $day, 'xn' => $x, 'xnext' => time() + 1800, 'xt' => $xt]); MWC_Design::logx('🚀 حكاية نزلت على طول: ' . $n . ' • ' . $p . ' نشرة');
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
