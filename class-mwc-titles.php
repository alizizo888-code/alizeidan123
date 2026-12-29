<?php
/** 🎯 العناوين الخاطفة (علي 2026-12-29 «اعتمد على العناوين والأسماء الخاطفة واللافتة للانتباه ف العناوين والأسماء وكلمات البحث»):
 *  كل عنوان = جملة تشد من جوه المحتوى نفسه + كلمة البحث. hk (الجملة) وq (بحث الناس) محسوبين في story-bank.json من tools/story/poem/titles.py.
 *  بيغذّي: عنوان يوتيوب، اسم الملف، معرض الموقع وخريطة الصور في جوجل، أول سطر في البوست، وعناوين يوتيوب القديمة بالتدريج. */
if (!defined('ABSPATH')) exit;
class MWC_Titles {
    const OPT = 'mwc_titles_v2', DAY = 40;   // عناوين قديمة في اليوم لكل القنوات
    static $hook = ''; static $q = ''; static $loc = '';
    static function b($sk) { return $sk !== '' && class_exists('MWC_Story') ? (MWC_Story::bank()[(string) $sk] ?? []) : []; }
    static function clean($t) { return trim((string) preg_replace(['~https?://\S+|#[^\s#]+|[\x{2190}-\x{2BFF}\x{FE0F}\x{20E3}\x{200D}\x{1F000}-\x{1FAFF}]~u', '~\s+~u'], ['', ' '], (string) $t), " \t\n:-–—"); }
    static function cut($t, $n) { if (mb_strlen($t) <= $n) return $t; $c = mb_substr($t, 0, $n + 1); $s = (int) mb_strrpos($c, ' '); $c = $s > 10 ? mb_substr($c, 0, $s) : mb_substr($t, 0, $n); return (string) preg_replace('~(?:\s+(?:في|من|على|و|عن|مع|أو|لا|ما|كل|إلى|بس|اللي|إذا|لما|بعد|قبل|وما|بدون))?[\s.،:]*$~u', '', $c); }
    /** الجملة الخاطفة لأي ملف: الحكاية ← جملتها، التصميم ← عنوانه المكتوب عليه، غير كده ← أول سطر في كلامه */
    static function hook($m) {
        $sk = (string) ($m['story'] ?? ''); if (!empty(self::b($sk)['hk'])) return (string) self::b($sk)['hk'];
        $l = self::clean(strtok((string) (class_exists('MWC_Design') ? MWC_Design::lead($m) : ''), "\n") ?: ''); if ($l !== '') return self::cut($l, 52);
        return self::cut(self::clean(strtok((string) ($m['caption'] ?? ''), "\n") ?: ''), 52);
    }
    /** يوتيوب: الحكاية بتتعرف من الكلام نفسه، عشان العنوان ما يتلخبطش مع فيديو تاني في نفس الدورة */
    static function of_cap($cap) { $s = class_exists('MWC_Clean') ? MWC_Clean::story($cap) : ''; $b = self::b($s); self::$hook = (string) ($b['hk'] ?? ''); self::$q = (string) ($b['q'] ?? ''); self::$loc = (string) ($b['loc'] ?? ''); return (string) ($b['kw'] ?? ''); }
    static function search($m) { return (string) (self::b((string) ($m['story'] ?? ''))['q'] ?? ''); }
    /** «جملة خاطفة | كلمة البحث + المكان» في حدود الطول. كلمة البحث ما بتتقصش */
    static function join($h, $kw, $max) { $h = self::clean($h); if ($h === '' || mb_strpos($h, $kw) === 0) return $h !== '' && mb_strlen($h) <= $max ? $h : $kw; $r = $max - mb_strlen($kw) - 3; return $r < 14 ? $kw : self::cut($h, $r) . ' | ' . $kw; }
    /** أول سطر عام («حكاية فني»، «محادثة»..) بيتشال، فالبوست يبدأ بالجملة الخاطفة على طول */
    static function first($m, $own) {
        $h = (string) (self::b((string) ($m['story'] ?? ''))['hk'] ?? ''); if ($h === '' || trim($own) === '') return $own; $p = explode("\n", $own, 2);
        return isset($p[1]) && trim($p[1]) !== '' && preg_match('~^(?:حكاية فني|حكاية زبون|سباق مع الوقت|لو المكيف يتكلم|محادثة|قروب مكيفات.*)$~u', self::clean($p[0])) ? ltrim($p[1]) : $own;
    }
    /** جزء من اسم الملف (صور وفيديوهات جوجل بتقرا الاسم) */
    static function slug($h, $n = 34) { return trim((string) preg_replace('~[^\p{L}\p{N}]+~u', '-', preg_replace('~[\x{064B}-\x{0652}]~u', '', self::cut(self::clean($h), $n))), '-'); }

    /* ---------- عناوين يوتيوب اللي نزلت قبل كده: بتتغير بالتدريج، والقديم محفوظ في السجل ---------- */
    static function o() { $o = get_option(self::OPT, []); return array_merge(['done' => [], 'd' => '', 'n' => 0, 'list' => [], 'at' => 0, 'e' => ''], is_array($o) ? $o : []); }
    static function tick() {
        return;   // علي 2026-12-29: المنشور ما بيتعدلش أبدًا، الشغل جديد بس
        if (get_transient('mwc_titles_w') || !class_exists('MWC_Comments') || !class_exists('MWC_Clean') || substr(MWC_Status::base()['dir'], -19) !== '/uploads/mwc-status') return; set_transient('mwc_titles_w', 1, 1500);
        $h = (int) MWC_Store::riyadh('G'); if ($h < 9 || $h > 22) return; $o = self::o(); $day = MWC_Store::riyadh('Y-m-d'); if ($o['d'] !== $day) { $o['d'] = $day; $o['n'] = 0; } if ($o['n'] >= self::DAY) return;
        if (empty($o['both'])) { $o['both'] = 1; $o['at'] = 0; }   // جولة على كل العناوين: أي عنوان فيه مدينة واحدة يبقى مكة وجدة (علي 2026-12-29)
        $C = []; foreach (MWC_Social::chans() as $c) if ($c['p'] === 'youtube') $C[$c['id']] = $c; if (!$C) return;
        if ($o['at'] < time() - 6 * DAY_IN_SECONDS) {   // قايمة الفيديوهات مرة كل أسبوع
            $o['at'] = time(); $o['list'] = []; $ours = (array) get_option('mwc_yt_titles', []); $hid = array_filter((array) (MWC_Clean::o()['yt'] ?? []), function ($x) { return $x['act'] === 'private'; });
            foreach ($C as $c) try { foreach (MWC_Comments::info_list($c) as $x) {
                if (isset($hid[$x['id']]) || isset($o['done'][$x['id']]) && self::two($x['t']) || (!isset($ours[$x['id']]) && strpos($x['d'], 'oxygen-gallery') === false)) continue;
                $s = MWC_Clean::story($x['t'] . ' ' . $x['d']); $hk = (string) (self::b($s)['hk'] ?? ''); if (self::two($x['t']) && ($hk === '' || mb_strpos($x['t'], mb_substr($hk, 0, 12)) === 0)) continue; $o['list'][$x['id']] = ['c' => $c['id'], 's' => $s];
            } } catch (Throwable $e) { $o['e'] = mb_substr($e->getMessage(), 0, 160); }
            update_option(self::OPT, $o, false); return;
        }
        $k = 0; foreach ($o['list'] as $id => $x) { if ($k >= 2 || $o['n'] >= self::DAY) break; $k++; $o['n']++; unset($o['list'][$id]); if (!isset($C[$x['c']])) continue;
            try { $o['done'][$id] = self::retitle($C[$x['c']], $id, $x['s']) + ['at' => time()]; } catch (Throwable $e) { $o['e'] = gmdate('m-d H:i ') . mb_substr($e->getMessage(), 0, 160); if (stripos($o['e'], 'quota') !== false) { $o['list'][$id] = $x; $o['n'] = self::DAY; } break; } }
        $o['done'] = array_slice($o['done'], -900, null, true); update_option(self::OPT, $o, false);
    }
    static function two($t) { return mb_strpos($t, 'مكة') !== false && mb_strpos($t, 'جدة') !== false; }
    /** عنوان من غير حكاية معروفة: «حي كذا مكة» أو «جدة» لوحدها ← «مكة وجدة» والباقي زي ما هو */
    static function widen($t, $sh) {
        $t = trim(str_replace('#Shorts', '', $t)); if (self::two($t)) return $t . $sh; $n = (string) preg_replace('~(?:(?<= )حي [\p{L} ]+? )?(?<!\p{L})(?:مكة المكرمة|مكة|جدة)(?!\p{L})~u', 'مكة وجدة', $t, 1, $k);
        return ($k ? self::cut($n, 90) : self::cut($t, 78) . ' | مكة وجدة') . $sh;
    }
    static function retitle($c, $id, $sk) {
        $v = MWC_Comments::yt('GET', 'videos', ['part' => 'snippet', 'id' => $id], $c)['items'][0]['snippet'] ?? null; $b = self::b($sk); if (!$v) return ['t' => 'gone'];
        $old = (string) $v['title']; $sh = strpos($old, '#Shorts') !== false ? ' #Shorts' : ''; $t = !empty($b['hk']) ? self::join($b['hk'], $b['kw'] . ' ' . (($b['loc'] ?? '') ?: MWC_PostLib::area($id, 52 - mb_strlen($b['kw']))), 90) . $sh : self::widen($old, $sh); if ($t === $old) return ['t' => 'same'];
        $s = array_intersect_key($v, array_flip(['categoryId', 'tags', 'defaultLanguage', 'defaultAudioLanguage'])); $s['title'] = $t; $q = (string) ($b['q'] ?? ''); $s['description'] = $q !== '' && mb_strpos((string) $v['description'], $q) === false ? '🔎 ' . $q . "\n" . $v['description'] : (string) $v['description'];
        if ($q !== '') { $g = array_values(array_unique(array_merge([$q], (array) ($s['tags'] ?? [])))); while (mb_strlen(implode(',', $g)) + 2 * count($g) > 440 && count($g) > 3) array_pop($g); $s['tags'] = $g; }
        MWC_Comments::yt('PUT', 'videos', ['part' => 'snippet'], $c, ['id' => $id, 'snippet' => $s]); $T = (array) get_option('mwc_yt_titles', []); $T[$id] = trim(str_replace('#Shorts', '', $t)); update_option('mwc_yt_titles', array_slice($T, -500, null, true), false);
        return ['t' => $t, 'old' => $old];
    }
}
add_action('mwc_tick', ['MWC_Titles', 'tick'], 16);
