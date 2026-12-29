<?php
/**
 * 📅 تقويم المناسبات (علي 2026-12-22):
 * - كل مناسبة ليها ميعاد بداية ونهاية: صور + ريلز + بوستات نصية + هاشتاجات خاصة بيها.
 * - بتتجهز على السيرفر قبل ميعادها بـ PREP أيام (حالتها «مجدولة»)، وتنزل في أوقات ثابتة، وتتجدد كل يوم طول المناسبة.
 * - زيادة فوق النشر اليومي العادي (مش بدل منه): الدور العادي ما بياخدش أي تصميم موسمي.
 * - بعد النهاية: ممنوع نشرها تاني نهائي (حتى لو حد رجّعها من الأرشيف)، واللي اتنشر يفضل مكانه على المنصات.
 * سنة جديدة = ضيف مناسبات بتواريخها. التواريخ الهجرية متوقعة (أم القرى) والمالك يقدر يزحزحها من لوحة التصميمات.
 */
if (!defined('ABSPATH')) exit;

class MWC_Season {
    const CFG = 'mwc_season_cfg';
    const PREP = 5;
    /** n اسم، from/to، day يوم المناسبة (للعد التنازلي)، gap كل كام يوم، img/vid/txt مواعيد النشر، tags، lines بوستات نصية، heads [القسم، سطر أبيض، سطر ملون، سطر صغير، تيكت] */
    const CAL = [
        'winter27' => ['n' => '🍃 الشتاء', 'from' => '2026-12-22', 'to' => '2027-01-20', 'gap' => 2, 'img' => '17:30', 'vid' => '20:30', 'txt' => '12:30', 'tags' => ['#شتاء_مكة', '#شتاء_جدة', '#غسيل_مكيفات_الشتاء', '#الشتاء'],
            'lines' => ['🍃 الجو حلو والمكيف مرتاح؟ هذا أنسب وقت لغسيله.', '🍃 غسيل المكيف في الشتاء يجهّزه لك قبل يرجع الحر.'],
            'heads' => [['ac-wash', 'الشتاء أنسب وقت', 'لغسيل المكيف', 'غسيل عميق قبل يرجع الحر', 'غسيل مكيفات الشتاء'], ['ac-maint', 'قبل يرجع الحر', 'افحصي مكيفك الحين', 'فحص مجاني لحد مكيفين', 'صيانة الشتاء'],
                ['tips-general', 'قفلتي المكيف', 'للشتاء؟ نظفيه أول', 'الغبار والرطوبة يسببون ريحة', 'نصيحة الشتاء'], ['ac-install', 'ناوية تغيّرين', 'مكيفات البيت؟', 'نركّب بهدوء قبل زحمة الصيف', 'تركيب مكيفات الشتاء']]],
        'preram27' => ['scene' => 'ramadan', 'n' => '🌙 التجهيز لرمضان', 'from' => '2027-01-25', 'to' => '2027-02-07', 'day' => '2027-02-08', 'dn' => 'رمضان', 'gap' => 1, 'img' => '17:00', 'vid' => '21:00', 'txt' => '12:30', 'tags' => ['#رمضان_1448', '#تجهيزات_رمضان', '#استعدادات_رمضان', '#رمضان_قرب'],
            'lines' => ['🌙 جهّزي بيتك للشهر الكريم، ومكيفات البيت علينا.', '🌙 عزايم رمضان تبي مجلس بارد وهواء نظيف. احجزي موعدك بدري.', '🌙 غسيل وفحص المكيفات قبل رمضان يريّحك طول الشهر.'],
            'heads' => [['ac-wash', 'قبل رمضان', 'اغسلي مكيفات البيت', 'هواء نظيف لبيتك في الشهر الكريم', 'تجهيز رمضان'], ['ac-wash', 'عزايم رمضان', 'تبي هواء نظيف', 'نجهّز مكيفات المجلس والصالة', 'تجهيز رمضان'],
                ['ac-maint', 'رمضان قريب', 'ومكيفك جاهز؟', 'فحص وصيانة قبل الشهر الكريم', 'صيانة قبل رمضان'], ['ac-install', 'قبل رمضان', 'ركّبي مكيف المجلس', 'تركيب مرتب بضمان في مكة وجدة', 'تركيب قبل رمضان'],
                ['cold-maint', 'موسم رمضان', 'وثلاجاتك جاهزة؟', 'للمطاعم والبقالات والمستودعات', 'غرف تبريد رمضان'], ['tips-guide', 'قائمة رمضان', 'لا تنسين المكيف', 'غسيل وفحص قبل زحمة الشهر', 'تجهيزات رمضان']]],
        'ram27' => ['scene' => 'ramadan', 'n' => '🌙 رمضان', 'from' => '2027-02-08', 'to' => '2027-03-08', 'gap' => 1, 'img' => '16:00', 'vid' => '22:30', 'txt' => '14:00', 'tags' => ['#رمضان_كريم', '#رمضان_1448', '#رمضان_مكة', '#رمضان_جدة'],
            'lines' => ['🌙 رمضان كريم. بيتك بارد ومرتاح مع أكسجين.', '🌙 المكيف وقف وانتي صايمة؟ تواصلي معنا في مكة وجدة.', '🌙 قبل عزيمة الفطور تأكدي إن مكيف المجلس يبرّد صح.', '🌙 تقبّل الله طاعتكم. أكسجين معكم طول الشهر الكريم.'],
            'heads' => [['brand', 'رمضان كريم', 'وبيتك مرتاح', 'أكسجين معكم طول الشهر الكريم', 'رمضان كريم'], ['ac-maint', 'المكيف وقف', 'قبل الفطور؟', 'فني يوصلكم في مكة وجدة', 'صيانة في رمضان'],
                ['ac-wash', 'عزيمة فطور؟', 'مجلسك بارد ونظيف', 'غسيل مكيفات المجلس والصالة', 'غسيل في رمضان'], ['tips-general', 'سهرات رمضان', 'وفاتورة أقل', 'المكيف النظيف يوفّر في الكهرباء', 'نصيحة رمضان'],
                ['cold-maint', 'مطعمك في رمضان', 'ما يتحمل عطل', 'صيانة غرف التبريد والتجميد', 'غرف تبريد رمضان'], ['ac-maint', 'صوت المكيف', 'يزعجك بعد السحور؟', 'نكشف السبب ونوضحه لك', 'صيانة في رمضان'],
                ['brand', 'راحة صيامك', 'تبدأ من بيتك', 'غسيل • صيانة • تركيب', 'رمضان كريم']]],
        'found27' => ['scene' => 'saudi', 'top' => 1, 'n' => '🇸🇦 يوم التأسيس', 'from' => '2027-02-20', 'to' => '2027-02-22', 'gap' => 1, 'img' => '18:30', 'vid' => '21:30', 'txt' => '13:00', 'tags' => ['#يوم_التأسيس', '#يوم_بدينا', '#السعودية'],
            'lines' => ['🇸🇦 يوم التأسيس. كل عام والوطن بخير وعز.'], 'heads' => [['brand', 'يوم التأسيس', 'كل عام والوطن بخير', 'أكسجين للصيانة — مكة وجدة', 'يوم التأسيس'], ['brand', 'وطن نفخر فيه', 'ويوم نعتز فيه', 'أكسجين للصيانة — مكة وجدة', 'يوم التأسيس']]],
        'eidprep27' => ['scene' => 'eid', 'n' => '✨ التجهيز لعيد الفطر', 'from' => '2027-02-26', 'to' => '2027-03-08', 'day' => '2027-03-09', 'dn' => 'العيد', 'gap' => 1, 'img' => '17:30', 'vid' => '22:30', 'txt' => '15:00', 'tags' => ['#تجهيزات_العيد', '#عيد_الفطر', '#العيد_قرب'],
            'lines' => ['✨ العيد قرّب. جهّزي مجلس الضيوف ومكيفاته من بدري.', '✨ ضيوف العيد يستاهلون مجلس بارد وهواء نظيف.'],
            'heads' => [['ac-wash', 'قبل العيد', 'جهّزي مجلس الضيوف', 'غسيل مكيفات المجلس والصالة', 'تجهيز العيد'], ['ac-maint', 'ضيوف العيد', 'ومكيفك ما يبرّد؟', 'افحصيه قبل زحمة العيد', 'صيانة قبل العيد'], ['ac-install', 'مجلس جديد', 'للعيد؟ مكيفه علينا', 'تركيب مرتب بضمان', 'تركيب قبل العيد']]],
        'eid27' => ['scene' => 'eid', 'top' => 1, 'n' => '🎉 عيد الفطر', 'from' => '2027-03-09', 'to' => '2027-03-12', 'gap' => 1, 'img' => '10:00', 'vid' => '19:00', 'txt' => '09:00', 'tags' => ['#عيد_الفطر', '#عيدكم_مبارك', '#عيد_سعيد'],
            'lines' => ['🎉 عيدكم مبارك وكل عام وأنتم بخير.'], 'heads' => [['brand', 'عيدكم مبارك', 'وكل عام وأنتم بخير', 'أكسجين للصيانة — مكة وجدة', 'عيد الفطر'], ['brand', 'فرحة العيد', 'في بيت بارد', 'معكم في مكة وجدة', 'عيدكم مبارك']]],
        'summer27' => ['n' => '☀️ التجهيز للصيف', 'from' => '2027-03-20', 'to' => '2027-05-31', 'gap' => 2, 'img' => '17:30', 'vid' => '20:30', 'txt' => '12:30', 'tags' => ['#صيف_جدة', '#صيف_مكة', '#تجهيز_الصيف'],
            'lines' => ['☀️ الحر على الأبواب. احجزي غسيل مكيفك قبل الزحمة.', '☀️ فحص بسيط الحين يريّحك من عطل في عز الصيف.'],
            'heads' => [['ac-wash', 'الحر على الأبواب', 'غسلتي مكيفك؟', 'احجزي قبل زحمة الصيف', 'تجهيز الصيف'], ['ac-maint', 'قبل يشتد الحر', 'افحصي مكيفات البيت', 'فحص مجاني لحد مكيفين', 'صيانة قبل الصيف'], ['ac-install', 'صيف جديد', 'مكيف جديد', 'نركّبه لك صح من أول مرة', 'تركيب قبل الصيف'],
                ['tips-general', 'صيف بارد', 'وفاتورة أقل', 'ابدئي بفلتر نظيف', 'نصيحة الصيف']]],
        'hajj27' => ['scene' => 'hotel', 'n' => '🕋 موسم الحج', 'from' => '2027-04-20', 'to' => '2027-05-12', 'gap' => 2, 'img' => '13:00', 'vid' => '19:30', 'txt' => '11:00', 'tags' => ['#موسم_الحج', '#فنادق_مكة', '#حج_1448'],
            'lines' => ['🕋 تجهيز مكيفات الفنادق والعمائر في مكة قبل موسم الحج.', '🕋 مطبخك المركزي جاهز للموسم؟ نفحص غرف التبريد والتجميد.'],
            'heads' => [['ac-maint', 'سكن الحجاج', 'مكيفاته جاهزة؟', 'فحص وصيانة العمائر والفنادق في مكة', 'تجهيز موسم الحج'], ['cold-maint', 'موسم الحج', 'وغرف التبريد جاهزة؟', 'صيانة للمطاعم والمستودعات في مكة', 'غرف تبريد موسم الحج'], ['ac-wash', 'فندقك في الموسم', 'مكيفاته نظيفة؟', 'غسيل بالكميات للعمائر والفنادق', 'تجهيز موسم الحج']]],
        'adhaprep27' => ['scene' => 'eid', 'n' => '🐑 التجهيز لعيد الأضحى', 'from' => '2027-05-02', 'to' => '2027-05-15', 'day' => '2027-05-16', 'dn' => 'عيد الأضحى', 'gap' => 1, 'img' => '17:30', 'vid' => '21:00', 'txt' => '12:30', 'tags' => ['#عيد_الأضحى', '#تجهيزات_العيد', '#العيد_قرب'],
            'lines' => ['🐑 عيد الأضحى قرّب. جهّزي المجلس ومكيفاته من بدري.'],
            'heads' => [['ac-wash', 'قبل عيد الأضحى', 'جهّزي مكيفات البيت', 'غسيل عميق قبل تجمع العايلة', 'تجهيز العيد'], ['ac-maint', 'جمعة العيد', 'ومكيفك جاهز؟', 'فحص قبل زحمة العيد', 'صيانة قبل العيد'], ['cold-maint', 'لحوم العيد', 'تبي تجميد مضبوط', 'صيانة غرف التجميد والملاحم', 'غرف تجميد العيد']]],
        'adha27' => ['scene' => 'eid', 'top' => 1, 'n' => '🎉 عيد الأضحى', 'from' => '2027-05-16', 'to' => '2027-05-19', 'gap' => 1, 'img' => '10:00', 'vid' => '19:00', 'txt' => '09:00', 'tags' => ['#عيد_الأضحى', '#عيدكم_مبارك', '#أضحى_مبارك'],
            'lines' => ['🎉 أضحى مبارك وكل عام وأنتم بخير.'], 'heads' => [['brand', 'أضحى مبارك', 'وكل عام وأنتم بخير', 'أكسجين للصيانة — مكة وجدة', 'عيد الأضحى'], ['brand', 'عيدكم أحلى', 'في بيت بارد', 'معكم في مكة وجدة', 'عيد الأضحى']]],
        'national27' => ['scene' => 'saudi', 'top' => 1, 'n' => '🇸🇦 اليوم الوطني', 'from' => '2027-09-20', 'to' => '2027-09-23', 'gap' => 1, 'img' => '18:00', 'vid' => '21:00', 'txt' => '13:00', 'tags' => ['#اليوم_الوطني_السعودي', '#اليوم_الوطني_97', '#السعودية'],
            'lines' => ['🇸🇦 كل عام والسعودية بخير وعز.'], 'heads' => [['brand', 'دام عزك', 'يا وطن', 'أكسجين للصيانة — مكة وجدة', 'اليوم الوطني'], ['brand', 'كل عام', 'والسعودية بخير', 'أكسجين للصيانة — مكة وجدة', 'اليوم الوطني']]],
    ];

    static $t = 0;   // للاختبار بس
    static function now() { return self::$t ?: time(); }
    static function today() { return gmdate('Y-m-d', self::now() + 3 * 3600); }
    static function o() { $c = get_option(self::CFG, []); return is_array($c) ? $c : []; }
    /** المناسبات بعد تعديلات المالك (تشغيل/إيقاف وزحزحة التاريخ) */
    static function all() {
        $c = self::o(); $out = [];
        foreach (self::CAL as $k => $s) { $x = $c[$k] ?? []; $s['on'] = !isset($x['on']) || !empty($x['on']);
            if (!empty($x['from'])) { $d = (int) round((strtotime($x['from']) - strtotime($s['from'])) / 86400); if (!empty($s['day'])) $s['day'] = gmdate('Y-m-d', strtotime($s['day']) + $d * 86400); $s['from'] = $x['from']; }
            if (!empty($x['to'])) $s['to'] = $x['to']; $out[$k] = $s; }
        return $out;
    }
    static function in($s, $day = '') { $day = $day ?: self::today(); return !empty($s['on']) && $day >= $s['from'] && $day <= $s['to']; }
    /** ممنوع النشر: تصميم مناسبة لسه ميعادها ما جاش، أو خلصت، أو اتقفلت، أو اتشالت من التقويم */
    static function blocked($m) { if (empty($m['season'])) return false; $a = self::all(); return !isset($a[$m['season']]) || !self::in($a[$m['season']]); }
    static function active() { return array_filter(self::all(), function ($s) { return self::in($s); }); }

    /* ---------- التجهيز والتجديد والمنع ---------- */
    static function heads_of($k, $s) { $o = []; foreach ($s['heads'] as $x) $o[] = MWC_Design::mk($x[0], [$x[1], $x[2]], $x[3], $x[4]) + ['season' => $k]; return $o; }
    static function job($h, $k, $i) {
        $sc = array_keys(array_filter(MWC_Design::SCENES, function ($t) use ($h) { return $t === $h['f']; })) ?: ['cooling', 'outdoor']; $pal = array_keys(MWC_Design::PALS);
        $os = self::CAL[$k]['scene'] ?? ''; if ($os) $sc = $h['f'] === 'brand' || $h['f'] === 'tips-guide' || !empty(self::CAL[$k]['top']) ? [$os] : ($i % 2 ? $sc : [$os]);   // مشهد المناسبة (فوانيس/زينة/نخيل/فنادق) بالتبادل مع مشهد الخدمة
        return ['k' => 'illus/' . $sc[$i % count($sc)], 'top' => $h['f'], 'season' => $k, 'v' => ['lay' => 'illus', 'pal' => $pal[$i % count($pal)], 'h' => $h['id']], 'vid' => 1, 'seed' => mt_rand(1, 999999), 'st' => 'wait', 't' => 0, 'tries' => 0, 'at' => time()];
    }
    /** مرة في اليوم */
    static function daily() {
        $day = self::today(); if (get_option('mwc_season_run') === $day . '|1') return; update_option('mwc_season_run', $day . '|1', false);
        $H = MWC_Design::heads(); $have = []; foreach ($H as $i => $h) $have[$h['id']] = $i; $q = MWC_Design::o(MWC_Design::Q); $front = []; $hc = false; $rep = [];
        $all = MWC_Status::metas(); $mc = false; $S = self::all(); $cnt = []; $hs = []; foreach ($H as $h) if (!empty($h['season'])) $hs[$h['id']] = $h['season'];
        foreach ($all as $mk => &$m) {
            if (($m['src'] ?? '') !== 'design') continue; $hid = $m['v']['h'] ?? '';
            if (empty($m['season']) && isset($hs[$hid])) { $m['season'] = $hs[$hid]; $mc = true; }
            if (empty($m['season'])) continue; $k = $m['season']; $over = !isset($S[$k]) || $day > $S[$k]['to'];
            if ($over && ($m['state'] ?? '') !== 'archived') { $m['state'] = 'archived'; $m['why'] = 'season-end'; $mc = true; $rep[$k] = 'خلصت واتأرشفت'; }
            $cnt[$k][$hid] = ($cnt[$k][$hid] ?? 0) + 1;
        }
        unset($m); if ($mc) update_option(MWC_Status::META, $all, false);
        foreach ($q as $id => $x) { if (empty($x['season']) && isset($hs[$x['v']['h'] ?? ''])) $x['season'] = $q[$id]['season'] = $hs[$x['v']['h']]; if (empty($x['season'])) continue; if (!isset($S[$x['season']]) || $day > $S[$x['season']]['to']) unset($q[$id]); else { $z = $x['v']['h'] ?? ''; $cnt[$x['season']][$z] = ($cnt[$x['season']][$z] ?? 0) + 1; } }
        foreach ($S as $k => $s) {
            if (!$s['on'] || $day > $s['to'] || $day < gmdate('Y-m-d', strtotime($s['from']) - self::PREP * 86400)) continue;
            $L = self::heads_of($k, $s); foreach ($L as $h) { if (!isset($have[$h['id']])) { $have[$h['id']] = count($H); $H[] = $h; $hc = true; } elseif (empty($H[$have[$h['id']]]['season'])) { $H[$have[$h['id']]]['season'] = $k; $hc = true; } }
            usort($L, function ($a, $b) use ($cnt, $k) { return ($cnt[$k][$a['id']] ?? 0) <=> ($cnt[$k][$b['id']] ?? 0); });
            $first = array_values(array_filter($L, function ($h) use ($cnt, $k) { return empty($cnt[$k][$h['id']]); }));   // أول مرة: كل العناوين
            $n = count($first); if (!$n && $day >= $s['from'] && $day < $s['to'] && (int) floor((strtotime($day) - strtotime($s['from'])) / 86400) % $s['gap'] === 0) $first = [$L[0]];   // تجديد: تصميم جديد لكل يوم نشر
            foreach ($first as $i => $h) $front[substr(sha1($h['id'] . $i . microtime()), 0, 16)] = self::job($h, $k, $i + array_sum($cnt[$k] ?? []));
            if ($first) $rep[$k] = ($n ? 'بتتجهز ' : 'تجديد ') . count($first) . ' تصميم (صورة + ريل)';
        }
        if ($hc) update_option(MWC_Design::HEADS_O, $H, false);
        update_option(MWC_Design::Q, $front + $q, false);
        foreach ($rep as $k => $t) MWC_Design::logx('📅 ' . ($S[$k]['n'] ?? $k) . ': ' . $t);
    }

    /* ---------- النشر في المواعيد (فوق النشر اليومي) ---------- */
    static function tick() {
        $A = self::active(); if (!$A || !class_exists('MWC_Social')) return;
        $day = self::today(); $hm = gmdate('H:i', self::now() + 3 * 3600);
        uasort($A, function ($a, $b) { return (strtotime($a['to']) - strtotime($a['from'])) <=> (strtotime($b['to']) - strtotime($b['from'])); });   // القصيرة (العيد/التأسيس) الأول
        $V = MWC_Status::VF; $lib = ['img' => [], 'vid' => []];
        foreach (MWC_Social::lib('designs') as $x) { $k = MWC_Status::meta_of('designs', $x['name'])['season'] ?? ''; if ($k) $lib['img'][$k][] = $x['name']; }
        foreach (MWC_Status::videos() as $x) { $k = MWC_Status::meta_of($V, $x['name'])['season'] ?? ''; if ($k) $lib['vid'][$k][] = $x['name']; }
        $c = MWC_Social::chans(); $q = get_option(MWC_Social::Q, []); $q = is_array($q) ? $q : []; $ch_ = false;
        foreach ($c as &$ch) {
            if (empty($ch['on']) || MWC_Social::held($ch) || $ch['p'] === 'haraj') continue;
            foreach (['img', 'vid', 'txt'] as $sl) {
                if ($sl === 'img' && !in_array($ch['p'], ['facebook', 'instagram', 'threads'], true)) continue;   // يوتيوب وتيك توك فيديو بس
                if ($sl === 'vid' && $ch['p'] === 'x') continue; if ($sl === 'txt' && !in_array($ch['p'], ['facebook', 'x', 'threads'], true)) continue;
                if (($ch['sz'][$sl] ?? '') === $day) continue;
                // المناسبات اللي عليها الدور النهارده وعندها محتاج جديد؛ لو متداخلة (رمضان + تجهيز العيد) يتقاسموا الأيام
                $f = $sl === 'vid' ? $V : 'designs'; $E = [];
                foreach ($A as $k => $s) {
                    $dn = (int) floor((strtotime($day) - strtotime($s['from'])) / 86400); if ($dn % ($sl === 'txt' ? $s['gap'] * 2 : $s['gap']) !== 0) continue;
                    $free = $sl === 'txt' ? [''] : array_values(array_diff($lib[$sl][$k] ?? [], (array) ($ch['used'][$f] ?? []))); if ($free) $E[] = [$k, $s, $free[0]];
                }
                $T = array_values(array_filter($E, function ($e) { return !empty($e[1]['top']); })); if ($T) $E = $T;   // العيد ويوم التأسيس واليوم الوطني ليهم الأولوية في أيامهم
                if (!$E) continue; [$k, $s, $n] = $E[(int) floor(strtotime($day) / 86400) % count($E)]; if ($hm < $s[$sl]) continue;
                $ch['sz'][$sl] = $day; $ch_ = true;
                if ($sl === 'txt') { $q[] = ['ch' => $ch['id'], 'f' => 'texts', 'n' => 'مناسبة', 'why' => 'season', 'fmt' => 'info', 'topic' => 'brand', 'season' => $k]; continue; }
                $ch['used'][$f][] = $n; MWC_Social::push($q, $ch, $f, $n, 'season');
            }
        }
        unset($ch); if ($ch_) { MWC_Social::put_chans($c); update_option(MWC_Social::Q, $q, false); }
    }

    /* ---------- الكلام والهاشتاجات ---------- */
    static function pack($k, $seed) {
        $s = self::all()[$k] ?? null; if (!$s) return null; $h = crc32((string) $seed); $l = $s['lines'][$h % count($s['lines'])];
        if (!empty($s['day'])) { $d = (int) round((strtotime($s['day']) - strtotime(self::today())) / 86400); if ($d > 1) $l .= "\n⏳ باقي على " . $s['dn'] . ' حوالي ' . ($d === 2 ? 'يومين' : $d . ($d <= 10 ? ' أيام' : ' يوم')) . '.'; }
        $t = $s['tags']; $i = intdiv($h, 7) % count($t); return ['line' => $l, 'tags' => array_merge(array_slice($t, $i), array_slice($t, 0, $i))];
    }
    static function text($k, $platform) {
        $p = self::pack($k, self::today() . $platform); if (!$p) return ''; $greet = strpos($k, 'eid27') === 0 || strpos($k, 'adha27') === 0 || strpos($k, 'found') === 0 || strpos($k, 'national') === 0;
        $t = $p['line'] . ($greet ? "\nأكسجين للصيانة — مكة وجدة" : "\n✅ " . trim(preg_replace('~^\S+\s~u', '', MWC_PostLib::details('brand', self::today())['offer']))) . "\n📞 " . implode(' — ', MWC_PostLib::PHONES) . "\n" . implode(' ', array_slice($p['tags'], 0, $platform === 'threads' ? 1 : 3));
        return mb_substr($t, 0, $platform === 'x' ? 280 : 1500);
    }

    /* ---------- اللوحة ---------- */
    static function plan() {
        $day = self::today(); $n = []; foreach (MWC_Status::metas() as $mk => $m) if (!empty($m['season']) && ($m['src'] ?? '') === 'design') { $t = strpos($mk, MWC_Status::VF . '/') === 0 ? 'vid' : 'img'; $n[$m['season']][$t] = ($n[$m['season']][$t] ?? 0) + 1; }
        $w = []; foreach (MWC_Design::o(MWC_Design::Q) as $x) if (!empty($x['season'])) $w[$x['season']] = ($w[$x['season']] ?? 0) + 1;
        $o = []; foreach (self::all() as $k => $s) $o[] = ['k' => $k, 'n' => $s['n'], 'from' => $s['from'], 'to' => $s['to'], 'on' => $s['on'] ? 1 : 0, 'gap' => $s['gap'], 'img' => $s['img'], 'vid' => $s['vid'], 'txt' => $s['txt'], 'imgs' => $n[$k]['img'] ?? 0, 'vids' => $n[$k]['vid'] ?? 0, 'wait' => $w[$k] ?? 0,
            'st' => !$s['on'] ? 'off' : ($day > $s['to'] ? 'done' : ($day >= $s['from'] ? 'live' : ($day >= gmdate('Y-m-d', strtotime($s['from']) - self::PREP * 86400) ? 'prep' : 'soon'))), 'heads' => array_map(function ($h) { return $h[1] . ' ' . $h[2]; }, $s['heads']), 'tags' => $s['tags']];
        usort($o, function ($a, $b) { return strcmp($a['from'], $b['from']); }); return $o;
    }
    static function save($p) {
        $k = (string) ($p['k'] ?? ''); if (!isset(self::CAL[$k])) return; $c = self::o(); $x = $c[$k] ?? [];
        if (isset($p['on'])) $x['on'] = empty($p['on']) ? 0 : 1;
        foreach (['from', 'to'] as $f) if (isset($p[$f]) && preg_match('~^\d{4}-\d\d-\d\d$~', (string) $p[$f])) $x[$f] = $p[$f];
        $s = array_merge(self::CAL[$k], array_intersect_key($x, ['from' => 1, 'to' => 1])); if ($s['from'] > $s['to']) return;
        $c[$k] = $x; update_option(self::CFG, $c, false); delete_option('mwc_season_run');
    }
}
add_action('mwc_tick', function () { MWC_Season::daily(); MWC_Season::tick(); }, 8);
