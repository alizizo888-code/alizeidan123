<?php
if (!defined('ABSPATH')) { exit; }
/**
 * Article plan of the 10 satellite sites. One code base, ten different plans:
 *  - service mix: 70% A/C + cold / freezer rooms, 30% every other field;
 *  - place mix:   70% Makkah (the city and its districts), 30% Jeddah and the rest of the Kingdom;
 *  - each site has its own rotation (different service/place order, title wording, hook and angle salt), its own key namespace
 *    `oxy-net-<id>-…` (so no article can ever collide with another site's or with the two core sites'), and
 *  - a gradual volume: it starts small and rises on a schedule (option `oxygen_net_seo`), so ten sites never switch on at full speed.
 * The article body itself comes from the same builder as the core sites (Oxygen_SEO_Engine::build), rotated by the site's salt.
 */
final class Oxygen_Network_SEO {
    const OPT = 'oxygen_net_seo';
    const TOTAL = 3000;        // plan length per site (6 burst days + months of steady publishing)

    // owner 2026-12-11: no site is a specialist — every site carries every A/C and cold-room specialty (maintenance, repair, wash, cleaning, install, used buy & sell; cold rooms: maintenance, repair, install)
    const FOCUS = ['ac-maint', 'ac-wash', 'ac-repair', 'cold-room', 'ac-install', 'ac-buysell', 'ac-clean', 'cold-repair', 'freezer-room', 'cold-install', 'ac-central', 'ac-wash', 'ac-maint', 'fridge', 'cold-room'];
    /** the A/C + cold-room-only sites (registry 'only' => 'cooling', owner 2026-12-11): every article from this list */
    const COOLING = ['ac-maint', 'ac-wash', 'ac-repair', 'ac-install', 'ac-clean', 'ac-buysell', 'ac-central', 'cold-room', 'cold-install', 'cold-repair', 'freezer-room', 'ac-repair', 'ac-wash', 'cold-room'];
    const OTHER = ['plumbing', 'electric', 'appliances', 'pest', 'tanks', 'locks', 'cameras', 'solar', 'paint', 'tiling', 'cleaning', 'moving', 'corporate', 'general', 'contracting'];

    /** one selling angle per site, used inside titles so ten sites never share a headline */
    const HOOKS = [
        'motakhases' => 'تخصص دقيق وخبرة ميدانية', 'muhandis' => 'إشراف هندسي على كل زيارة', 'aqsa' => 'خدمة بلا حدود وسرعة وصول',
        'raad' => 'سرعة تنفيذ تسبق الحاجة', 'mutamakkin' => 'تمكّن وإتقان في التنفيذ', 'khabeer' => 'رأي الخبير قبل أي إصلاح',
        'homeservice' => 'خدمة منزلية بسعر واضح', 'ibtikar' => 'حلول مبتكرة تمنحك الراحة', 'mutamad' => 'فنيون معتمدون وضمان مكتوب', 'misriya' => 'خبرة مصرية وجودة موثوقة',
        'nukhba' => 'نخبة الفنيين في كل زيارة', 'riyada' => 'ريادة وسرعة استجابة', 'baraa' => 'براعة فنية وتشطيب نظيف',
        'safwa' => 'صفوة الفنيين وأفضل المواد', 'tamayuz' => 'تميز في الخدمة وضمان أطول', 'nasmat' => 'نسمة تبريد تدوم',
        'wahat' => 'واحة راحة لبيتك ومنشأتك', 'amaan' => 'أمان وثقة في كل عمل', 'kafaa' => 'كفاءة عالية وتكلفة أقل', 'jawda' => 'جودة مضمونة بالمعاينة',
        'itqan' => 'إتقان في كل تفصيلة', 'amana' => 'أمانة في البيت وصدق في السعر', 'sareea' => 'نوصلك اليوم وبأسرع وقت', 'hijaz' => 'خدمة أهل الحجاز لأهلها', 'burooj' => 'حلول للفلل والأبراج والعمائر', 'nakheel' => 'خدمة سعودية بروح بيتك', 'rawabi' => 'راحة الأحياء السكنية', 'fajr' => 'مواعيد بدري وطوارئ على مدار اليوم', 'marsa' => 'خدمة جدة من البحر للجبل', 'thiqa' => 'ضمان مكتوب وثقة تدوم',
    ];
    /** title / keyword wording — every site walks this list from a different start */
    const TPL = [
        ['{n} في {c} — {h}', '{n} في {c}'],
        ['أفضل خدمة {n} في {c} | {h}', 'أفضل {n} {c}'],
        ['{n} {c}: فنيون محترفون وأسعار واضحة', '{n} {c} أسعار'],
        ['احجز {n} في {c} اليوم — {h}', 'حجز {n} في {c}'],
        ['شركة {n} في {c} بضمان معتمد', 'شركة {n} {c}'],
        ['{n} على مدار الساعة في {c}', '{n} {c} 24 ساعة'],
        ['كم تكلفة {n} في {c}؟ دليلك مع {h}', 'تكلفة {n} {c}'],
        ['خدمة {n} للمنازل والمنشآت في {c}', '{n} للمنازل والشركات {c}'],
        ['{n} في {c}: زيارة سريعة وتقرير بعد الصيانة', '{n} {c} زيارة'],
        ['صيانة وإصلاح: {n} في {c} — {h}', 'إصلاح {n} {c}'],
        ['لماذا تختار متخصصي {n} في {c}؟', 'أفضل شركة {n} في {c}'],
        ['{n} في {c} — فحص مجاني للمعاينة مع {h}', '{n} {c} معاينة'],
    ];

    /** facet wording: a symptom, an audience or an appliance brand makes the topic itself different, not only the headline */
    const FTPL = [
        'sign' => [['{n}: حل مشكلة «{f}» في {c} | {h}', 'حل {f} {c}'], ['«{f}» في {c}؟ {n} على يد فنيين معتمدين', '{f} {n} {c}'], ['{n} عند «{f}» في {c}', 'إصلاح {f} {c}']],
        'who' => [['{n} {f} في {c} — {h}', '{n} {f} {c}'], ['خدمة {n} {f} في {c} بضمان معتمد', '{n} {f} في {c}'], ['{n} {f} في {c}: زيارة سريعة وسعر واضح', 'سعر {n} {f} {c}']],
        'brand' => [['{n} {f} في {c} — {h}', '{n} {f} في {c}'], ['صيانة وإصلاح {f}: {n} في {c}', 'صيانة {f} {c}'], ['أعطال {f} الشائعة و{n} في {c}', 'أعطال {f} {c}']],
    ];
    const WHO = ['للفلل', 'للشقق', 'للمطاعم', 'للمحلات التجارية', 'للشركات والمكاتب', 'للمستشفيات والعيادات', 'للمدارس', 'للفنادق والشقق المفروشة', 'للمستودعات', 'للمنازل القديمة', 'للمجمعات السكنية', 'الطارئة ليلاً'];

    private static function facets($sid, $svc) {
        static $c = [];
        if (isset($c[$sid])) { return $c[$sid]; }
        $f = [];
        foreach ((array) ($svc[$sid]['signs'] ?? []) as $x) { $f[] = ['sign', $x]; }
        foreach (self::WHO as $x) { $f[] = ['who', $x]; }
        foreach (self::data('brands') as $b => $ids) { if (in_array($sid, (array) $ids, true)) { $f[] = ['brand', $b]; } }
        return $c[$sid] = $f;
    }

    private static function data($name) { static $c = []; if (!isset($c[$name])) { $c[$name] = include __DIR__ . '/seo/data-' . $name . '.php'; } return $c[$name]; }
    private static function rot($a, $k) { $n = count($a); if (!$n) { return $a; } $k = $k % $n; return array_merge(array_slice($a, $k), array_slice($a, 0, $k)); }

    /** places grouped: [Makkah list (70% of articles), Jeddah (30%)], rotated per site. Owner order 2026-11-09: Makkah and Jeddah only, no other cities. */
    public static function places($slot) {
        $mk = [['مكة المكرمة', ''], ['مكة', '']];
        foreach (self::data('districts') as $d) { $mk[] = ['حي ' . $d . ' بمكة المكرمة', $d]; }
        $jd = [['جدة', '']]; foreach (self::data('districts-jeddah') as $d) { $jd[] = ['حي ' . $d . ' بجدة', $d]; }
        $cities = [];   // other Saudi cities are switched off (owner order 2026-11-09: the network works in Makkah and Jeddah only)
        $B = []; $m = max(count($jd), count($cities));
        for ($i = 0; $i < $m; $i++) { if (isset($jd[$i])) { $B[] = $jd[$i]; } if (isset($jd[$i + 1]) && $i % 2) { $B[] = $jd[$i + 1]; } if (isset($cities[$i])) { $B[] = $cities[$i]; } }
        return [self::rot($mk, $slot * 5), self::rot($B, $slot * 3)];
    }

    public static function plan($id = null) {
        static $cache = [];
        $id = $id ?: Oxygen_Network::current_id();
        if (isset($cache[$id])) { return $cache[$id]; }
        $slot = Oxygen_Network::slot($id);
        if ($slot < 0) { return $cache[$id] = []; }
        $name = Oxygen_Network::registry()[$id]['name'];
        $hook = self::HOOKS[$id] ?? 'خدمة موثوقة';
        $svc = array_merge(self::data('services'), self::data('net-services'));
        list($A, $B) = self::places($slot);
        $only = (Oxygen_Network::registry()[$id]['only'] ?? '') === 'cooling';
        $F = self::rot($only ? self::COOLING : self::FOCUS, $slot * 3); $O = self::rot(self::OTHER, $slot * 2);
        $fi = $oi = $ai = $bi = 0; $plan = []; $seen = []; $usedT = [];
        for ($p = 0; $p < self::TOTAL; $p++) {
            $focus = $only || (($p * 7 + $slot) % 10) < 7;
            $makkah = (($p * 3 + $slot * 7) % 10) < 7;
            $sid = $focus ? $F[$fi++ % count($F)] : $O[$oi++ % count($O)];
            if (!isset($svc[$sid])) { continue; }
            $pl = $makkah ? $A[$ai++ % count($A)] : $B[$bi++ % count($B)];
            // five of every six articles carry a facet (a symptom, an audience or an appliance brand) so the TOPIC differs between sites; the rest use plain wording.
            $FC = self::facets($sid, $svc); $facet = null; $key = '';
            // 70% of the plan is buy-intent wording ("أفضل شركة غسيل مكيفات", "فني اصلاح تكيفات", "معلم مكيفات"...): it makes the reader call or order.
            // The other 30% keeps the older mix (symptoms, audiences, brands, plain wording) so the sites stay varied.
            $buy = class_exists('Oxygen_SEO_Mega') && (($p * 3 + $slot * 5) % 10) < 7;
            if ($buy) {
                $CT = Oxygen_SEO_Mega::commercial(); $nc = count($CT); $c0 = ($p + $slot * 7) % $nc;
                // two of every three buy-intent articles also carry an audience or an appliance brand ("فني صيانة مكيفات للفلل", "معلم صيانة مكيفات كاريير"), so two sites never publish the same thing in the same place
                $BF = array_values(array_filter($FC, function ($x) { return $x[0] === 'brand' || ($x[0] === 'who' && mb_substr($x[1], 0, 1) === 'ل'); }));
                $bf = $BF && (($p * 5 + $slot) % 3) !== 0 ? $BF[(int) (($p * 7 + $slot * 11 + intdiv($p, count($BF))) % count($BF))] : null;
                for ($b = 0; $b < $nc; $b++) {
                    $ci = ($c0 + $b) % $nc;
                    $k = 'oxy-net-' . $id . '-' . $sid . '-' . substr(md5($pl[0]), 0, 6) . '-c' . $ci . ($bf ? '-f' . substr(md5($bf[1]), 0, 5) : '');
                    if (!isset($seen[$k])) {
                        $v = Oxygen_SEO_Mega::variant($sid, $pl[0] . $ci) . ($bf ? ' ' . $bf[1] : '');
                        $full = str_replace(['{v}', '{P}'], [$v, $pl[0]], $CT[$ci][0]);
                        if (mb_strlen($full) > 82 || isset($usedT[$full])) { continue; }   // readable in a search result, and never the same headline twice on one site (cold-room and freezer-room share wording)
                        $usedT[$full] = 1;
                        $key = $k; $tt = str_replace(['{v}', '{P}'], [$v, $pl[0]], $CT[$ci][0]); $kk = str_replace(['{v}', '{P}'], [$v, $pl[0]], $CT[$ci][1]); $facet = $bf ?: ['buy', Oxygen_SEO_Mega::variant($sid, $pl[0] . $ci) . '#' . $ci]; break;
                    }
                }
            }
            $useF = $key === '' && $FC && (($p * 5 + $slot) % 6) !== 0;
            if ($useF) {
                $f0 = (int) (($p * 7 + $slot * 11 + intdiv($p, count($FC))) % count($FC));
                for ($b = 0; $b < count($FC); $b++) {
                    $cand = $FC[($f0 + $b) % count($FC)];
                    $ft = self::FTPL[$cand[0]]; $tix = ($p + $slot) % count($ft);
                    $k = 'oxy-net-' . $id . '-' . $sid . '-' . substr(md5($pl[0]), 0, 6) . '-f' . substr(md5($cand[1]), 0, 5);
                    if (!isset($seen[$k])) { $key = $k; $facet = $cand; $tt = $ft[$tix][0]; $kk = $ft[$tix][1]; break; }
                }
            }
            if ($key === '') {
                $ti0 = ($p + $slot * 7) % count(self::TPL);
                for ($b = 0; $b < count(self::TPL); $b++) {
                    $ti = ($ti0 + $b) % count(self::TPL);
                    $k = 'oxy-net-' . $id . '-' . $sid . '-' . substr(md5($pl[0]), 0, 6) . '-t' . $ti;
                    if (!isset($seen[$k])) { $key = $k; list($tt, $kk) = self::TPL[$ti]; break; }
                }
            }
            if ($key === '') { continue; }
            $seen[$key] = 1;
            $n = $svc[$sid]['n'];
            $rep = ['{n}' => $n, '{c}' => $pl[0], '{h}' => $hook, '{f}' => $facet ? $facet[1] : ''];
            $it = ['key' => $key, 'track' => 'commercial', 'kind' => 'seo', 'sid' => $sid, 'city' => $pl[0], 'alt' => ($p % 5) + 1,
                'title' => strtr($tt, $rep) . ' | ' . $name, 'kw' => strtr($kk, $rep), 'dom' => $svc[$sid]['spec'] ?? 'general', 'idx' => $p,
                'focus' => $focus, 'local' => $makkah, 'facet' => $facet ? $facet[1] : ''];
            if ($pl[1] !== '') { $it['district'] = $pl[1]; }
            $plan[] = $it;
        }
        return $cache[$id] = Oxygen_SEO_Engine::cooling_first($plan);   // A/C + cold rooms first (owner order 2026-11-19)
    }

    /** Publishing rhythm: the first BURST_DAYS days run at the core sites' pace, then every site settles at STEADY per day. */
    public static function settings() {
        $o = get_option(self::OPT, []); if (!is_array($o)) { $o = []; }
        $reg = Oxygen_Network::registry(); $cur = Oxygen_Network::current_id();
        $s = array_merge(['burst' => 180, 'burst_days' => isset($reg[$cur]['twin']) ? 5 : 6, 'steady' => 10, 'since' => 0], $o);   // first company: 6 days at the core pace; its twin: 5 days
        if (empty($s['since'])) { $s['since'] = time(); update_option(self::OPT, $s, false); }
        return $s;
    }
    public static function day_no($now = null) { $s = self::settings(); return max(0, (int) floor((($now ?: time()) - (int) $s['since']) / 86400)); }
    public static function phase($now = null) { return self::day_no($now) < (int) self::settings()['burst_days'] ? 'burst' : 'steady'; }
    public static function quota($now = null) { $s = self::settings(); return max(0, (int) ($s[self::phase($now) === 'burst' ? 'burst' : 'steady'])); }
    public static function tick() {
        if (!Oxygen_Network::is_satellite()) { return; }
        $quota = self::quota();
        $allowed = min($quota, (int) ceil($quota * ((int) wp_date('G') + 1) / 24));
        for ($i = 0; $i < 8 && Oxygen_SEO_Engine::today_count('new_seo') < $allowed; $i++) { if (!Oxygen_SEO_Engine::create_next(null, 'seo')) { break; } }
    }
}
