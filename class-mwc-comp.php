<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎞️ التجميعات (علي 2026-12-26 «جهز و طور و ارفع»): كل ما نوعية يبقى عندها حلقات كفاية متجهزة، بيتعمل منها فيديو طويل واحد
 * (مقدمة + الحلقات ورا بعض من غير شاشات الختام + ختام واحد). ليوتيوب وفيسبوك بس، واحدة في اليوم بالكتير، والتركيب بالليل عشان السيرفر.
 * الحلقات الأصلية ما بتتغيرش.
 */
class MWC_Comp {
    const OPT = 'mwc_comp', N = 6;
    const T = ['poem' => ['ديوان أكسجين', 'حكايات الثعلب بالشعر'], 'cat' => ['بيت مشمش', 'حكايات قطط الحارة'], 'veg' => ['حارة الخضار', 'مشاكل الحارة وحلولها'], 'ring' => ['مكيفك يتصل', 'أقوى المكالمات'], 'grp' => ['قروب المكيفات', 'خناقات القروب'], 'ntf' => ['إشعارات المكيف', 'رسايل ما تتطنّش'], 'rate' => ['المكيف يقيّمك', 'أصعب التقييمات'],
        'srch' => ['اسأل أكسجين', 'أسئلة المكيفات وإجاباتها'], 'bill' => ['فاتورة الإهمال', 'أغرب الفواتير'], 'cut' => ['من جوّا', 'المكيفات من الداخل'], 'hq' => ['أكسجين سينما', 'شغلنا خطوة خطوة'], 'skit' => ['نصايح غبية', 'لا تسوّيها أبدًا'], 'wise' => ['حكمة اليوم', 'حِكم المكيفات']];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['used' => [], 'n' => [], 'day' => '', 'last' => ''], is_array($o) ? $o : []); }
    /** ملفات الحلقات الجاهزة لكل نوعية ولسه ما دخلتش تجميعة */
    static function ready($o) {
        $r = []; $dir = MWC_Status::base()['dir'] . '/' . MWC_Status::VF . '/'; $seen = [];
        foreach (MWC_Status::metas() as $k => $m) { if (strpos($k, MWC_Status::VF . '/') !== 0 || empty($m['story']) || empty($m['enc']) || (string) ($m['spk'] ?? '') === '0' || ($m['state'] ?? '') === 'archived') continue; $sk = (string) $m['story']; $y = explode('-', $sk)[0]; $n = substr($k, strlen(MWC_Status::VF) + 1);
            if (!isset(self::T[$y]) || isset($o['used'][$sk]) || isset($seen[$sk]) || !is_file($dir . $n) || (int) filesize($dir . $n) > 30000000) continue; $seen[$sk] = 1; $r[$y][] = [$sk, $n, (string) ($m['topic'] ?? 'ac-maint')]; }
        return $r;
    }
    static function tick() {
        if (!class_exists('MWC_Design') || empty(MWC_Design::cfg()['on'])) return; $h = (int) MWC_Store::riyadh('G'); $day = MWC_Store::riyadh('Y-m-d'); $o = self::o(); if ($h < 1 || $h > 6 || $o['day'] === $day || get_transient('mwc_comp_w')) return;
        set_transient('mwc_comp_w', 1, 600); $r = array_filter(self::ready($o), function ($x) { return count($x) >= self::N; }); if (!$r) return;
        uksort($r, function ($a, $b) use ($o) { return [($o['n'][$a] ?? 0), $a === $o['last']] <=> [($o['n'][$b] ?? 0), $b === $o['last']]; });
        $y = array_key_first($r); $L = array_slice($r[$y], 0, self::N); $u = MWC_Status::base()['url'] . '/' . MWC_Status::VF . '/'; $i = (int) ($o['n'][$y] ?? 0) + 1; [$t, $s] = self::T[$y]; $B = MWC_Story::bank(); $ti = [];
        foreach ($L as $x) { $a = $B[$x[0]]['l'][0] ?? []; $q = $a['ti'][1] ?? ''; $q = in_array($y, ['cat', 'veg'], true) ? ($a['ti'][0] ?? '') : $q; if ($q !== '') $ti[] = $q; $o['used'][$x[0]] = 1; }
        $cap = "🎞️ {$t}: {$s} — " . count($L) . " حلقات ورا بعض\n" . implode("\n", array_map(function ($q, $k) { return ($k + 1) . '. ' . $q; }, $ti, array_keys($ti))) . "\n\nأي حلقة أقرب لبيتكم؟ اكتبوا رقمها 👇\n🔔 اشتركوا وفعّلوا الجرس.. وللصيانة اتصلوا علينا";
        MWC_Long::add(['k' => 'illus/story', 'top' => $L[0][2], 'vid' => 1, 'story' => [['s' => 'comp']], 'comp' => array_map(function ($x) use ($u) { return $u . rawurlencode($x[1]); }, $L), 'ti' => [$t, $s, count($L) . ' حلقات ورا بعض'], 'sk' => 'comp-' . $y . '-' . $i, 'cap' => $cap]);
        $o['n'][$y] = $i; $o['day'] = $day; $o['last'] = $y; update_option(self::OPT, $o, false); MWC_Design::logx('🎞️ تجميعة راحت للتركيب: ' . $t . ' (' . count($L) . ' حلقات)');
    }
    static function is($sk) { return strpos((string) $sk, 'comp-') === 0; }
    /** الطويل ليوتيوب وفيسبوك بس */
    static function to() { $r = []; foreach (MWC_Social::chans() as $c) if (in_array($c['p'], ['youtube', 'facebook'], true)) $r[] = $c['id']; return $r ?: ['none']; }
}
add_action('mwc_tick', ['MWC_Comp', 'tick'], 13);
