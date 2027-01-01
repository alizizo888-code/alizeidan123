<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎭 حكايات أكسجين (علي 2026-12-22): ريل رسوم متحركة بصوت (زبون يشتكي ← فني أكسجين يصلّح ← نصيحة/تنبيه) + صورة «المشكلة والحل».
 * الحكايات في story-bank.json، الصوت من Gemini (صوتين رجال، لهجة حجازية)، والرسم على الـVPS (dz/story.py).
 */
class MWC_Story {
    /** أنواع ليها أولوية: النوع يرجع ينزل بعد عدد الساعات ده بدل ما يستنى لفة كل الأنواع. حدود النشر اليومية زي ما هي */
    const PRIO = ['hot' => 3, 'dst' => 3, 'spc' => 3, 'tst' => 4, 'buy' => 6, 'chk' => 5, 'pro' => 6, 'comp' => 20, 'srch' => 5, 'bill' => 6, 'ntf' => 4, 'rate' => 5, 'ring' => 3, 'grp' => 4, 'stop' => 8, 'poem' => 3, 'nsh' => 5, 'rid' => 5, 'dbt' => 6, 'cat' => 3, 'veg' => 3, 'cut' => 4, 'hq' => 6];
    const OPT = 'mwc_story', MAXS = 120, BATCH = 4;   // 120 حكاية في اليوم بالكتير (عشان الرسم على السيرفر)
    /** كل موديل صوت له رصيد مجاني يومي لوحده (حوالي 10 طلبات). 2.5-flash آخر واحد وبحد أقل لأنه بيخدم ردود الواتساب الصوتية. new = صيغة 3.8 (speech_metadata) */
    const MODELS = ['gemini-3.8-flash-tts' => ['max' => 7, 'new' => 1], 'gemini-3.8-flash-lite-tts' => ['max' => 7, 'new' => 1], 'gemini-3.1-flash-tts-preview' => ['max' => 2, 'new' => 0]];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['done' => [], 'day' => '', 'n' => 0, 'next' => 0, 'err' => ''], is_array($o) ? $o : []); }
    /** ديوان أكسجين: قصايد وأناشيد ومناظرات وفوازير موزونة (علي 2026-12-29). بتتسجل لوحدها عشان الإلقاء غير الحوار */
    static function verse($k) { return (bool) preg_match('/^(poem|nsh|dbt|rid)-/', (string) $k); }
    static function put($b) { $o = array_merge(self::o(), $b); update_option(self::OPT, $o, false); return $o; }
    static function bank() { static $b = null; if ($b === null) $b = (class_exists('MWC_Offers') ? MWC_Offers::story() : []) + (json_decode((string) file_get_contents(__DIR__ . '/story-bank.json'), true) ?: []); return $b; }

    static function tick() {
        if (!class_exists('MWC_Design') || empty(MWC_Design::cfg()['on'])) return;
        self::redo(); self::retire(); self::express();
        $o = self::o(); $day = self::pday(); if (($o['mday'] ?? '') !== $day) $o = self::put(['mday' => $day, 'mu' => [], 'mb' => [], 'sn' => 0]);
        $o = self::mute($o);
        if ((int) $o['sn'] >= self::MAXS || time() < (int) $o['next'] || self::backlog() >= 12) return;
        $m = ''; foreach (self::MODELS as $x => $c) if ((int) ($o['mu'][$x] ?? 0) < $c['max'] && time() >= (int) ($o['mb'][$x] ?? 0)) { $m = $x; break; }
        if ($m === '') return;
        $sz = max(1, min(self::BATCH, (int) ($o['sz'] ?? self::BATCH))); $ks = []; $B = self::bank(); foreach ($B as $x => $_) if (!isset($o['done'][$x]) && empty($_['mute'])) { $ln = ($ln ?? 0) + count($B[$x]['l']); if ($ks && ($ln > 36 || self::verse($x) !== self::verse($ks[0]))) break; $ks[] = $x; if (count($ks) >= $sz) break; }
        if (!$ks) return;
        $o['mu'][$m] = (int) ($o['mu'][$m] ?? 0) + 1; self::put(['next' => time() + 420, 'mu' => $o['mu']]);   // لو الطلب اتقطع ما نعيدش فورًا
        $vl = []; $at = []; foreach ($ks as $x) { $at[$x] = count($vl); foreach ($B[$x]['l'] as $z) $vl[] = $z['ar']; }
        $r = self::voice($ks, $B, $m);
        if (is_string($r) && strpos($r, 'http') === 0) {
            $u = wp_upload_dir(); $wf = rtrim($u['basedir'], '/') . '/mutqan-tts/' . basename($r);
            if (count($vl) > 12 && self::gaps($wf) < count($vl) - 1) {   // التسجيل من غير سكتات كفاية = الرسم مش هيعرف يقسم الجمل. نعيده بعدد أقل
                $o = self::o(); $try = (array) ($o['try'] ?? []); foreach ($ks as $x) $try[$x] = (int) ($try[$x] ?? 0) + 1; self::put(['try' => $try, 'sz' => max(1, intdiv(count($ks), 2)), 'next' => time() + 60]);
                MWC_Design::logx('🎧 تسجيل من غير سكتات كفاية، هيتعاد: ' . implode('، ', $ks)); return;
            }
            $qa = self::listen(rtrim($u['basedir'], '/') . '/mutqan-tts/' . basename($r), $vl, self::verse($ks[0])); $o = self::o(); $try = (array) ($o['try'] ?? []); $good = [];
            foreach ($ks as $x) {
                $w = 0; if ($qa) foreach ($qa[1] as $b_) if ($b_ > $at[$x] && $b_ <= $at[$x] + count($B[$x]['l'])) $w++;
                if ($qa && ($qa[0] < 5 || $w > 1) && (int) ($try[$x] ?? 0) < 2) { $try[$x] = (int) ($try[$x] ?? 0) + 1; continue; }
                $good[] = $x; self::enqueue($x, $r, $vl, $at[$x]);
            }
            $lg = (array) ($o['qa'] ?? []); array_unshift($lg, ['t' => time(), 'm' => $m, 'k' => implode(' ', $ks), 'ok' => count($good), 'r' => $qa]); $o = self::put(['try' => $try, 'qa' => array_slice($lg, 0, 20)]);
            if (count($good) < count($ks)) MWC_Design::logx('🎧 فحص الصوت رجّع ' . (count($ks) - count($good)) . ' حكاية للتسجيل: ' . ($qa[2] ?? '')); $ks = $good;
            foreach ($ks as $x) $o['done'][$x] = time(); self::put(['done' => $o['done'], 'sn' => (int) $o['sn'] + count($ks), 'next' => time() + 420, 'err' => '', 'sz' => self::BATCH, 'last' => $m]); MWC_Design::logx('🎭 حكايات جديدة بصوت: ' . implode('، ', $ks) . ' • ' . $m);
        } else {
            $o = self::o(); $r = (string) $r; $q = strpos($r, '429') !== false; $bad = (bool) preg_match('/HTTP 40[034]/', $r);
            // رصيد خلص أو الموديل مش متاح: نسيبه ونجرب اللي بعده. غير كده: نصغّر الطلب
            if ($q || $bad) $o['mb'][$m] = time() + ($q ? 3 * 3600 : 12 * 3600);
            self::put(['mb' => $o['mb'], 'next' => time() + ($q || $bad ? 60 : 900), 'sz' => $q || $bad ? $sz : max(1, intdiv($sz, 2)), 'err' => gmdate('H:i') . ' ' . $ks[0] . ' ' . mb_substr($r, 0, 260)]);
        }
    }
    /** حكايات كلامها مكتوب على الشاشة ومؤثرات بس (mute): بتروح للرسم على طول من غير رصيد الصوت، بالكتير 5 في اليوم */
    const MUTE = 5;
    static function mute($o) {
        $td = MWC_Store::riyadh('Y-m-d'); $n = ($o['mtd'] ?? '') === $td ? (int) ($o['mtn'] ?? 0) : 0; if ($n >= self::MUTE || self::backlog() >= 3) return $o;
        foreach (self::bank() as $k => $b) if (!empty($b['mute']) && !isset($o['done'][$k])) { self::enqueue($k, ''); $o['done'][$k] = time(); $o = self::put(['done' => $o['done'], 'mtd' => $td, 'mtn' => $n + 1]); MWC_Design::logx('💬 حكاية مكتوبة راحت للرسم: ' . $k); break; }
        return $o;
    }
    /** عدد السكتات (≥ ٠٫٢٢ ثانية تحت -٣٦ ديسيبل) جوه التسجيل، نفس مقياس الرسام */
    static function gaps($f) {
        $h = @fopen($f, 'rb'); if (!$h) return 999; $hd = fread($h, 44); $sr = strlen($hd) === 44 ? unpack('V', substr($hd, 24, 4))[1] : 24000; $n = max(200, intdiv($sr, 50)) * 2; $run = 0; $g = 0; $voice = false;
        while (($b = fread($h, $n)) !== false && strlen($b) > 1) { $q = true; foreach (unpack('s*', $b) as $v) if ($v > 519 || $v < -519) { $q = false; break; } if ($q) $run++; else { if ($run >= 11 && $voice) $g++; $run = 0; $voice = true; } }
        fclose($h); return $g;
    }
    /** فيديو تقسيم صوته طلع غلط: يتأرشف ويتسجل من جديد (مرة واحدة) */
    static function redo() {
        $o = self::o(); if (empty($o['redo2'])) { foreach (['tale-1', 'kitchen-1', 'regret-1', 'bakery-1'] as $x) unset($o['done'][$x]); self::put(['done' => $o['done'], 'redo2' => 1]); }   // التسجيل ده كان من غير سكتات وما اترسمش
        $o = self::o(); if (empty($o['redo4'])) { $d = (array) ($o['done'] ?? []); unset($d['signs-1']); self::put(['done' => $d, 'redo4' => 1]); }   // اتسجلت والفيديو وقع (عطل calm القديم): تتسجل من جديد
        $o = self::o(); if (empty($o['redo3'])) {   // فيديوهات اتعلّم عليها إنها نزلت وهي ما راحتش لأي منصة
            $all = MWC_Status::metas(); $z = 0; foreach ($all as $k => $m) if (preg_match('/20261222-(165733-62477a|171617-dda55d|172132-f7b01c)-/', $k) && !empty($m['xp'])) { unset($all[$k]['xp']); $z++; } if ($z) update_option(MWC_Status::META, $all, false); self::put(['redo3' => 1]);
        }
        $o = self::o(); if (!empty($o['redo1'])) return; $all = MWC_Status::metas(); foreach ($all as $k => $m) if (($m['story'] ?? '') === 'duct-1') { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'voice'; } update_option(MWC_Status::META, $all, false);
        unset($o['done']['duct-1']); self::put(['done' => $o['done'], 'redo1' => 1]);
    }
    /** يوم رصيد جوجل بيتجدد نص الليل بتوقيت المحيط الهادي */
    static function pday() { return (new DateTime('now', new DateTimeZone('America/Los_Angeles')))->format('Y-m-d'); }
    /** حكايات متسجلة ومستنية الرسم */
    static function backlog() { $n = 0; foreach (MWC_Design::o(MWC_Design::Q) as $x) if (!empty($x['story'])) $n++; return $n; }
    static function wav($pcm) { $z = strlen($pcm); return 'RIFF' . pack('V', 36 + $z) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16) . 'data' . pack('V', $z) . $pcm; }
    /** النطق الحجازي: تشكيل الكلمات اللي بتتقري فصحى أو غلط. للصوت بس، الكتابة على الشاشة ما بتتغيرش */
    const SAY = ['دحين' => 'دَحِينْ', 'ودحين' => 'ودَحِينْ', 'إيش' => 'إِيشْ', 'يبغى' => 'يِبْغَى', 'تبغى' => 'تِبْغَى', 'نبغى' => 'نِبْغَى', 'أبغى' => 'أَبْغَى', 'أبغاه' => 'أَبْغَاهْ', 'إحنا' => 'إِحْنَا', 'وإحنا' => 'وإِحْنَا', 'كويس' => 'كْوَيِّسْ', 'شوية' => 'شْوَيَّة', 'أبشر' => 'أَبْشِرْ', 'مو' => 'مُو', 'موية' => 'مُويَة', 'الموية' => 'المُويَة', 'والموية' => 'والمُويَة', 'مرة' => 'مَرَّة', 'يبرد' => 'يِبَرِّدْ', 'يبرّد' => 'يِبَرِّدْ', 'تبرّد' => 'تِبَرِّدْ', 'تبرد' => 'تِبَرِّدْ',
        'ينقّط' => 'يِنَقِّطْ', 'تنقّط' => 'تِنَقِّطْ', 'يفصل' => 'يِفْصِلْ', 'يثلّج' => 'يِثَلِّجْ', 'يزنّ' => 'يِزِنّْ', 'يطقطق' => 'يِطَقْطِقْ', 'يهتز' => 'يِهْتَزّْ', 'أكسجين' => 'أُكْسِجِينْ', 'سبليت' => 'سْبِلِتْ', 'السبليت' => 'السْبِلِتْ', 'الدكت' => 'الدَّكْتْ', 'دكت' => 'دَكْتْ', 'الكاسيت' => 'الكَاسِيتْ', 'كاسيت' => 'كَاسِيتْ', 'الكونسول' => 'الكُونْسُولْ', 'الشيلر' => 'التْشِيلَرْ', 'شيلر' => 'تْشِيلَرْ', 'الباكج' => 'البَاكِجْ', 'الكمبروسر' => 'الكُمْبِرِيسَرْ', 'كمبروسر' => 'كُمْبِرِيسَرْ', 'الكمبروسور' => 'الكُمْبِرِيسَرْ', 'الفريون' => 'الفِرْيُونْ', 'فريون' => 'فِرْيُونْ', 'الثرموستات' => 'الثِّرْمُوسْتَاتْ', 'الكونتاكتور' => 'الكُونْتَاكْتُورْ', 'الجوان' => 'الجِوَانْ', 'جوان' => 'جِوَانْ', 'البلي' => 'البِلِي', 'بلي' => 'بِلِي', 'الكويل' => 'الكُويِلْ', 'الفني' => 'الفَنِّي', 'فني' => 'فَنِّي', 'والفني' => 'والفَنِّي',
        'غسلنا' => 'غَسَلْنَا', 'غسلناه' => 'غَسَلْنَاهْ', 'وغسلنا' => 'وغَسَلْنَا', 'بدّلنا' => 'بَدَّلْنَا', 'بدّلناه' => 'بَدَّلْنَاهْ', 'ركّبنا' => 'رَكَّبْنَا', 'وركّبنا' => 'ورَكَّبْنَا', 'لحمنا' => 'لَحَمْنَا', 'عبّينا' => 'عَبِّينَا', 'وعبّينا' => 'وعَبِّينَا', 'سلّكنا' => 'سَلَّكْنَا', 'جايك' => 'جَايِّكْ', 'جايين' => 'جَايِّينْ', 'جايينكم' => 'جَايِّينْكُمْ', 'خلّ' => 'خَلّْ', 'خلّني' => 'خَلِّنِي', 'برّا' => 'بَرَّا', 'جوّا' => 'جُوَّا', 'قدام' => 'قِدَّامْ', 'دايم' => 'دَايِمْ', 'بكرة' => 'بُكْرَة', 'اطفيه' => 'اِطْفِيهْ', 'اطفي' => 'اِطْفِي', 'افصل' => 'اِفْصِلْ', 'افصله' => 'اِفْصِلُهْ', 'اتصلوا' => 'اِتَّصِلُوا', 'اتصل' => 'اِتَّصِلْ', 'واتصل' => 'واِتَّصِلْ', 'متقن' => 'مُتْقَنْ', 'رنّة' => 'رَنَّة', 'كلّمنا' => 'كَلِّمْنَا', 'مشمش' => 'مِشْمِشْ', 'قرقوش' => 'قَرْقُوشْ', 'سيامو' => 'سِيَامُو', 'ريحة' => 'رِيحَة', 'عيال' => 'عْيَالْ', ];
    static function spoken($t) { return preg_replace_callback('/[\x{0621}-\x{0652}]+/u', function ($m) { return self::SAY[$m[0]] ?? $m[0]; }, (string) $t); }
    /** فحص التسجيل قبل ما يترسم: Gemini يسمعه ويقارنه بالنص ويحكم على اللهجة. بيرجع [درجة، أرقام الجمل الغلط، ملاحظة] أو null لو الفحص ما اشتغلش */
    static function listen($file, $vl, $verse = false) {
        $c = (array) (Mutqan_AI::runtime()['providers']['gemini'] ?? []); if (empty($c['key']) || !is_file($file) || filesize($file) > 13000000) return null;
        $L = ''; foreach ($vl as $i => $x) $L .= ($i + 1) . ') ' . $x . "\n";
        $q = "The audio is a voice-over for Saudi ads. Expected lines in order:\n" . $L . "\nListen carefully and compare. Return JSON only: {\"score\": 1-10 (how natural the SAUDI / Hijazi dialect sounds; " . ($verse ? 'the lines are rhymed poetry in clear Arabic: judge the rhythm, the vowels and the warmth of the recitation' : 'Egyptian, Levantine or classical reading lowers it') . "), \"bad\": [numbers of lines that are missing, repeated, or have a wrongly pronounced or replaced word], \"note\": \"short reason in Arabic\"}";
        @set_time_limit(300); $r = null; foreach (array_unique(['gemini-2.5-flash', 'gemini-3.5-flash-lite', (string) $c['model']]) as $md) {   // رصيد الفحص بعيد عن رصيد البوت قدر الإمكان
        $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($md) . ':generateContent', ['timeout' => 70, 'headers' => ['x-goog-api-key' => $c['key'], 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => [['inlineData' => ['mimeType' => 'audio/wav', 'data' => base64_encode((string) file_get_contents($file))]], ['text' => $q]]]], 'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0]])]);
        if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) { self::put(['qae' => gmdate('H:i ') . $md . ' ' . (is_wp_error($r) ? $r->get_error_message() : wp_remote_retrieve_response_code($r) . ' ' . mb_substr((string) wp_remote_retrieve_body($r), 0, 200))]); $r = null; continue; }
            break;
        }
        if (!$r) return null;
        $j = json_decode(wp_remote_retrieve_body($r), true); $a = json_decode((string) ($j['candidates'][0]['content']['parts'][0]['text'] ?? ''), true); if (!is_array($a) || !isset($a['score'])) return null;
        return [(int) $a['score'], array_values(array_filter(array_map('intval', (array) ($a['bad'] ?? [])))), mb_substr((string) ($a['note'] ?? ''), 0, 160)];
    }
    /** الحوارات كلها في طلب واحد بصوتين → ملف wav في uploads/mutqan-tts */
    static function voice($ks, $B, $m) {
        $b = $B[$ks[0]]; if (!class_exists('Mutqan_AI')) return 'no_ai'; $new = !empty(self::MODELS[$m]['new']); $txt = ''; $parts = [];
        foreach ($ks as $k) {
            $L = $B[$k]['l']; $c = 0; $last = count($L) - 1;
            foreach ($L as $i => $x) {
                $t = $x['w'] === 't'; $txt .= ($t ? 'Technician' : 'Customer') . ': ' . self::spoken($x['ar']) . "\n";
$sc = $x['s'] ?? ''; $md = $x['mode'] ?? ''; $up = $sc === 'hot' || $md === 'bad'; $ok = in_array($sc, ['cool', 'ba'], true) || $md === 'ok';
                $st = $t ? ($i === $last ? 'warm, confident, inviting' : ($md === 'alert' ? 'serious, caring warning' : ($up ? 'storytelling, a bit concerned' : ($ok ? 'proud, happy storytelling' : 'confident, friendly, reassuring')))) : ($up ? 'upset, worried, complaining' : ($ok ? 'relieved, happy, grateful' : ($c ? 'natural conversational' : 'curious, conversational'))); $c++;
                if ($sc === 'wise') $st = 'wise, slow, deep, reflective'; elseif ($sc === 'spot' && $t) $st = 'warm, respectful, addressing a dear customer'; if (!empty($x['st'])) $st = $x['st']; if (!$t && !empty($x['age'])) $st = ($x['age'] === 'old' ? 'elderly man with an aged gentle voice, ' : 'energetic young man, ') . $st;
                if (self::verse($k) && ($x['s'] ?? '') === 'poem') { $parts[] = ['text' => $x['ar'] . ' <long pause>', 'speech_metadata' => ['speaker' => $t ? 'Technician' : 'Customer', 'style' => $st . ', clear Arabic with every written vowel pronounced, steady beat, both halves of the verse in one breath, no singing instruments']]; continue; }
                $parts[] = ['text' => self::spoken($x['ar']) . ' <long pause>', 'speech_metadata' => ['speaker' => $t ? 'Technician' : 'Customer', 'style' => $st . ', native Saudi man from Makkah speaking everyday Hijazi dialect (not Egyptian, not classical Arabic), lively natural pace']];
            }
            $txt .= "\n";
        }
        $u = wp_upload_dir(); $n = 'story-' . md5($m . $b['v'] . $txt . (int) (((array) (self::o()['try'] ?? []))[$ks[0]] ?? 0)) . '.wav'; $dir = rtrim($u['basedir'], '/') . '/mutqan-tts'; $url = rtrim($u['baseurl'], '/') . '/mutqan-tts/' . $n;
        if (is_file($dir . '/' . $n)) return $url;
        $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($key === '') return 'no_gemini'; @set_time_limit(300);
        $say = self::verse($ks[0]) ? "Recite these short Arabic children's poems aloud EXACTLY as written with every vowel, in a lively rhythmic storyteller voice that keeps the metre and the rhyme. Customer: the poet storyteller. Technician: a second warm male reciter. Each line is one verse with two halves: keep the halves close together, and leave a clear pause of about one second between lines. Do not read the speaker names.\n\n" . $txt : "Read the following " . count($ks) . " short separate Saudi Arabic (Hijazi accent) dialogue(s) aloud, one after another, EXACTLY as written, word for word, in natural acting voices. " . (preg_match('/^(veg|cat|ring|grp|stop|ntf|rate|srch|bill)-/m', implode("\n", $ks)) ? "Customer: a versatile Saudi comedy voice actor in a funny cartoon drama; he plays several exaggerated characters and changes his tone for each line: tearful, angry, pompous, sly, a talking air conditioner, a game show host, an energetic little boy, or old and wise." : (preg_match('/^(skit|mix|news|court|show|match|life|quiz|hero|cop|dr|class|cook|time|who|hara|info)-/m', implode("\n", $ks)) ? "Customer: a deadpan, dry comedic Saudi narrator giving silly advice with total seriousness; he raises his voice only on the word غلط." : "Customer: an adult Saudi man, worried and upset at the start of each dialogue, then happy and relieved at its end.")) . " Technician: an adult Saudi man, confident, warm and calm. Natural lively pace. Leave a clear pause of about one second between lines and between dialogues, and no long pause inside a line. Do not read the speaker names.\n\n" . $txt;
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
    static function hot($sk) { return (bool) preg_match('/^(offer|dst|spc|tst|buy|chk|pro|comp|srch|bill|ntf|rate|ring|grp|stop|poem|nsh|dbt|rid|esp|skit|mix|news|court|show|match|life|quiz|hero|cop|dr|class|cook|time|who|hara|info|hq|cut|cat|veg|toy|for|wise)-/', (string) $sk); }
    /** نوعيات الفيديو: skit نصايح غبية، news نشرة أخبار، court محكمة المكيفات، show لقاء مع المكيف، match المكيف ضد الحر، life يوميات، quiz مسابقة، hero كابتن أكسجين، cop المحقق، dr عيادة، class مدرسة، cook وصفة غلط، time آلة الزمن، who شخصيات الحارة، hara حارة أكسجين، info معلومة مع سعود، hq أكسجين سينما، cut من جوّا، veg حارة الخضار (مسلسل شخصيات)، cat بيت مشمش (عيلة القطط)، ring مكيفك يتصل، grp قروب المكيفات، stop أوقف الشاشة، offer عرض محدود، ntf إشعارات المكيف، rate المكيف يقيّمك، srch بحث الناس، comp تجميعة حلقات، bill فاتورة الإهمال، mix توليفة من الفصائل، toy كوميديا مجسّمة، wise حكمة، for رسالة لكل، talk المكيف يتكلم، chat محادثة، tale/regret/race روايات، myth صح ولا غلط، signs ٣ علامات، std شكوى وحل */
    static function type($sk) { $p = explode('-', (string) $sk)[0]; return in_array($p, ['hot', 'offer', 'dst', 'spc', 'tst', 'buy', 'chk', 'pro', 'comp', 'srch', 'bill', 'ntf', 'rate', 'ring', 'grp', 'stop', 'poem', 'nsh', 'dbt', 'rid', 'skit', 'mix', 'news', 'court', 'show', 'match', 'life', 'quiz', 'hero', 'cop', 'dr', 'class', 'cook', 'time', 'who', 'hara', 'info', 'hq', 'cut', 'cat', 'veg', 'toy', 'wise', 'for', 'talk', 'chat', 'tale', 'regret', 'race', 'myth', 'signs'], true) ? $p : 'std'; }
    static function enqueue($k, $voice, $vl = null, $vo = 0) {
        $b = self::bank()[$k];
        return MWC_Long::add(['k' => 'illus/story', 'top' => $b['f'], 'vid' => 1, 'story' => $b['l'], 'voice' => $voice, 'vl' => $vl, 'vo' => $vo, 'sk' => $k, 'cap' => $b['cap']]);
    }
    /** أول ما الحكاية تجهز تتنشر على طول (علي 2026-12-22)، زيادة على المعدل اليومي: واحدة كل نص ساعة، وبحد لكل منصة عشان ما تتحظرش */
    const XCAP = ['facebook' => 3, 'instagram' => 2, 'youtube' => 6, 'threads' => 12, 'tiktok' => 2]; const XWA = 4;
    /** حسابات نفس المنصة بالدور: اللي نشر أقل النهارده ياخد الجديد الأول، والباقي ياخد من المكتبة اللي لسه ما نزلتش عنده */
    static function turn($c, $x) { foreach ($c as $i => &$y) $y['_i'] = $i; unset($y); usort($c, function ($a, $b) use ($x) { return [(int) ($x[$a['id']] ?? 0), $a['_i']] <=> [(int) ($x[$b['id']] ?? 0), $b['_i']]; }); return $c; }
    static function unturn($c) { usort($c, function ($a, $b) { return $a['_i'] <=> $b['_i']; }); foreach ($c as &$y) unset($y['_i']); unset($y); return $c; }
    /** فيديو نزل على منصة تانية آخر 10 أيام ولسه ما وصلش للحساب ده: الشعر الأول، وبعده الأحدث */
    static function miss($ch, $used) {
        $u = array_flip($used); $b = ''; $bs = 0;
        foreach (MWC_Status::metas() as $k => $m) {
            if (strpos($k, MWC_Status::VF . '/') !== 0 || empty($m['story']) || empty($m['xp']) || $m['xp'] < time() - 10 * DAY_IN_SECONDS || ($m['state'] ?? '') === 'archived' || !empty($m['season'])) continue;
            $n = substr($k, strlen(MWC_Status::VF) + 1); if (isset($u[$n]) || !MWC_Status::goes_to($m, $ch['id']) || (class_exists('MWC_Check') && !MWC_Check::ok($m))) continue;
            $s = self::verse($m['story']) ? 9000000000 - $m['xp'] : $m['xp']; if ($s > $bs) { $bs = $s; $b = $n; }
        }
        return $b;
    }
    static function other($ch, $used, $skip) {
        $u = array_flip(array_merge($used, $skip)); $b = ''; $bw = PHP_INT_MAX; $ba = PHP_INT_MAX;
        foreach (MWC_Status::metas() as $k => $m) {
            if (strpos($k, MWC_Status::VF . '/') !== 0 || empty($m['story']) || empty($m['xp']) || $m['xp'] > time() - DAY_IN_SECONDS || ($m['state'] ?? '') === 'archived' || !empty($m['season'])) continue;
            $n = substr($k, strlen(MWC_Status::VF) + 1); if (isset($u[$n]) || !MWC_Status::goes_to($m, $ch['id']) || (class_exists('MWC_Check') && !MWC_Check::ok($m))) continue;
            $w = (int) ($ch['xty'][self::type($m['story'])] ?? 0); if ($w < $bw || ($w === $bw && $m['xp'] < $ba)) { $b = $n; $bw = $w; $ba = $m['xp']; }
        }
        return $b;
    }
    static function express() {
        $h = (int) MWC_Store::riyadh('G'); if ($h < 8 || $h >= 23 || !class_exists('MWC_Social')) return; $o = self::o(); if (time() < (int) ($o['xnext'] ?? 0)) return;
        // النوعيات بالدور: الأقدم نشرًا الأول، وجوه كل نوعية الأقدم في المكتبة
        $n = ''; $ty = ''; $best = PHP_INT_MAX; $xt = (array) ($o['xt'] ?? []); foreach (MWC_Status::metas() as $k => $m) if (strpos($k, MWC_Status::VF . '/') === 0 && !empty($m['story']) && empty($m['xp']) && ($m['state'] ?? '') !== 'archived' && (!class_exists('MWC_Check') || MWC_Check::ok($m))) { $y = self::type($m['story']); $w = (int) ($xt[$y] ?? 0); $ph = class_exists('MWC_Learn') ? MWC_Learn::hours($y, self::PRIO[$y] ?? 0) : (self::PRIO[$y] ?? 0); if ($w && $ph && time() - $w >= $ph * 3600) $w = 1; if ($y === 'offer') $w = 0; if ($w < $best) { $best = $w; $ty = $y; $n = substr($k, strlen(MWC_Status::VF) + 1); } }
        if ($n === '') return; $mt = MWC_Status::meta_of(MWC_Status::VF, $n); $day = MWC_Store::riyadh('Y-m-d'); $x = ($o['xday'] ?? '') === $day ? (array) $o['xn'] : []; $c = MWC_Social::chans(); $q = get_option(MWC_Social::Q, []); $q = is_array($q) ? $q : []; $p = 0;
        $mi = empty($o['xr']); self::put(['xr' => $mi ? 1 : 0]);   // مرة جديد، ومرة حاجة نزلت على منصة وما وصلتش للباقي (علي 2026-12-29: قصيدة الثعلب نزلت فيسبوك بس)
        $pd = []; $main = 0; $c = self::turn($c, $x);   // الأقل نشرًا النهارده الأول، فكل حساب ييجي عليه دور الفيديو الجديد
        foreach ($c as &$ch) {
            $bd = MWC_Social::budget($ch['p']); $mx = self::XCAP[$ch['p']] ?? 0; if ($bd) $mx = min($mx, (int) $bd['reel']);   // فوق حد المنصة الفيديو كان بيترمي وهو متعلّم عليه إنه نزل
            $cap = (int) ceil(MWC_Social::warm($ch, $mx) * min(1, ($h - 7) / 14)); if (empty($ch['on']) || MWC_Social::held($ch) || !MWC_Social::wants($ch, 'vid') || (int) ($x[$ch['id']] ?? 0) >= $cap) continue;
            if (!MWC_Status::goes_to($mt, $ch['id'])) continue;
            $u = (array) ($ch['used'][MWC_Status::VF] ?? []); $v = $n;
            if ($mi && ($a = self::miss($ch, array_merge($u, $pd[$ch['p']] ?? [])))) $v = $a;
            elseif (isset($pd[$ch['p']]) && ($a = self::other($ch, $u, $pd[$ch['p']]))) $v = $a;   // حساب تاني على نفس المنصة: فيديو مختلف
            if (in_array($v, $u, true)) continue; $pd[$ch['p']][] = $v; $ty2 = self::type(MWC_Status::meta_of(MWC_Status::VF, $v)['story'] ?? ''); $ch['xty'][$ty2] = time(); if ($v === $n) $main = 1;
            $u[] = $v; $ch['used'][MWC_Status::VF] = $u; $x[$ch['id']] = (int) ($x[$ch['id']] ?? 0) + 1; $p += (int) MWC_Social::push($q, $ch, MWC_Status::VF, $v, 'story');
        }
        unset($ch); $c = self::unturn($c); if ($p) { MWC_Social::put_chans($c); update_option(MWC_Social::Q, $q, false); }
        $wa = $ty !== 'comp' && (int) ($x['wa'] ?? 0) < (int) ceil(self::XWA * min(1, ($h - 7) / 14));
        if (!$p && !$wa) { self::put(['xnext' => time() + 1200]); return; }   // كل المنصات واصلة حد الساعة: الفيديو يستنى دوره وما يتحسبش إنه نزل
        if ($wa) { $x['wa'] = (int) ($x['wa'] ?? 0) + 1; $v = array_values(array_filter((array) get_option('mwc_vid_now', []), function ($z) { return ($z['ts'] ?? 0) > time() - 86400; })); $v[] = ['n' => $n, 'ts' => time()]; update_option('mwc_vid_now', $v, false); }
        if ($p && !$main && !$wa) { self::put(['xday' => $day, 'xn' => $x, 'xnext' => time() + 1800]); return; }   // الجديد لسه ما نزلش على أي حساب: يفضل في دوره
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
