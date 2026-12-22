<?php
/**
 * 🎞️ ريلز طويلة + صور بالشكل البسيط (علي 2026-12-22: «زود المعدل وادمجهم في فيديوهات وريلزات طويلة»، 1.23.0).
 * كل ريل 8–10 شرايح (45–60 ثانية) من مواضيع مختلفة، وبيتعمل على السيرفر (dz/simple.py) من نفس طابور التصميمات.
 */
if (!defined('ABSPATH')) exit;
class MWC_Long {
    const DAILY = 3, DAILY_IMG = 8;
    const ACC = ['blue', 'teal', 'orange', 'green', 'purple'];
    const TILES = [
        'ac' => [['soap', 'غسيل عميق'], ['wrench', 'صيانة دورية'], ['tools', 'إصلاح الأعطال'], ['ok', 'تركيب وفك'], ['thermo', 'تعبئة فريون'], ['check', 'فحص مجاني']],
        'big' => [['soap', 'غسيل عميق'], ['wrench', 'صيانة دورية'], ['ok', 'تركيب وفك'], ['tools', 'إصلاح الأعطال'], ['shield', 'ضمان على الشغل'], ['check', 'فحص مجاني']],
        'cold' => [['ok', 'تركيب غرف جديدة'], ['wrench', 'صيانة دورية'], ['tools', 'إصلاح الأعطال'], ['thermo', 'ضبط الحرارة'], ['wind', 'كشف التسريب'], ['shield', 'ضمان على الشغل']],
    ];
    /** الشرايح: [المشهد، القسم، سطر1، سطر2، السطر الصغير، بلاطات (اسم مجموعة أو 3 سطور)] */
    const S = [
        'wash1' => ['wash', 'ac-wash', 'مكيف نظيف', 'وهواء يريّح', 'غسيل عميق لمكيفات البيت', 'ac'],
        'wash2' => ['wash', 'ac-wash', 'وش نغسل', 'في مكيفك؟', 'مو بس الفلتر', [['soap', 'الفلتر والمبخر'], ['wind', 'المروحة الداخلية'], ['check', 'مجرى تصريف الموية']]],
        'wash3' => ['wash', 'ac-wash', 'متى تغسلين', 'مكيفك؟', 'غبار مكة وجدة عالي', [['hour', 'كل 3 إلى 6 شهور'], ['warn', 'لو فيه ريحة'], ['snow', 'لو التبريد ضعف']]],
        'fix1' => ['gauges', 'ac-maint', 'المكيف ضعيف؟', 'نرجّع برودته', 'صيانة وإصلاح في مكة وجدة', 'ac'],
        'fix2' => ['tools', 'ac-maint', 'علامات تقول', 'مكيفك يحتاج فحص', 'لا تنتظرين العطل يكبر', [['warn', 'صوت عالي'], ['thermo', 'ينقّط موية جوّا'], ['bolt', 'يفصل من نفسه']]],
        'fix3' => ['gas', 'ac-maint', 'الفريون ناقص؟', 'فيه تسريب', 'نكشفه قبل التعبئة', [['check', 'كشف التسريب'], ['tools', 'إصلاح السبب'], ['snow', 'تعبئة بالكمية الصح']]],
        'inst1' => ['install', 'ac-install', 'مكيف جديد؟', 'التركيب علينا', 'تركيب وفك ونقل بضمان', 'ac'],
        'inst2' => ['install', 'ac-install', 'تركيب صح', 'من أول مرة', 'شغل مرتب ونظيف', [['ok', 'مستوى مضبوط'], ['wrench', 'تمديد وعزل مرتب'], ['check', 'تجربة قبل نمشي']]],
        'tip1' => ['cooling', 'tips-general', 'فاتورة أقل', 'بخطوات بسيطة', 'نصايح توفير الكهرباء', [['thermo', 'خلي الحرارة على 24'], ['soap', 'نظفي الفلتر كل أسبوعين'], ['bolt', 'سكّري الأبواب والشبابيك']]],
        'tip2' => ['outdoor', 'tips-general', 'الوحدة الخارجية', 'لا تنسينها', 'نص المشكلة منها', [['wind', 'خلي حولها فاضي'], ['soap', 'غسيلها مع الداخلية'], ['warn', 'صوتها العالي علامة عطل']]],
        'tip3' => ['wash', 'tips-guide', 'كيف تنظفين', 'فلتر المكيف؟', 'خمس دقايق بس', [['bolt', 'افصلي الكهرباء'], ['soap', 'اغسليه بموية فاترة'], ['check', 'يجف زين ورجّعيه']]],
        'tip4' => ['cooling', 'tips-guide', 'قبل تنامين', 'ضبطي مكيفك', 'نوم مريح وتوفير', [['thermo', 'وضع النوم Sleep'], ['wind', 'وجهي الهوا لفوق'], ['snow', 'حرارة بين 23 و25']]],
        'offer' => ['cooling', 'brand', 'عروض أكسجين', 'لا تفوّتينها', 'لأهل مكة وجدة', [['check', 'فحص مجاني لحد مكيفين'], ['gift', 'خصم 30% أول طلب من التطبيق'], ['shield', 'ضمان على الشغل']]],
        'hotel' => ['types', 'ac-maint', 'مكيفات فندقكم', 'وغرف التبريد والتجميد', 'صيانة وإصلاح وغسيل جميع الأنواع', 'big'],
        'food' => ['types', 'ac-wash', 'مطعم بارد', 'وزباين مرتاحين', 'للمطاعم والمقاهي', 'ac'],
        'vrf' => ['types', 'ac-maint', 'صيانة وإصلاح وغسيل', 'جميع أنواع المكيفات', 'وغرف التبريد والتجميد بمكة المكرمة وجدة', 'big'],
        'org' => ['types', 'ac-maint', 'جميع أنواع المكيفات', 'وغرف التبريد والتجميد', 'صيانة وإصلاح وغسيل للشركات والمصانع والمستشفيات', 'big'],
        'shop' => ['types', 'ac-install', 'محل بارد', 'وزبون مرتاح', 'للمحلات والمعارض', 'ac'],
        'cold1' => ['cold', 'cold-maint', 'غرف التبريد', 'والتجميد', 'للفنادق والمطاعم والمستودعات', 'cold'],
        'cold2' => ['cold', 'cold-maint', 'بضاعتكم باردة', 'وشغلكم ماشي', 'للشركات والمصانع والمستشفيات', 'cold'],
        'cold3' => ['cold', 'cold-maint', 'غرفة التبريد', 'تعطيكم علامات', 'اطلبوا الفحص بدري', [['snow', 'ثلج متراكم على المبخر'], ['thermo', 'الحرارة ترتفع'], ['warn', 'كاوتش الباب تالف']]],
        'cold4' => ['cold', 'cold-maint', 'حافظوا على', 'برودة الغرفة', 'نصايح للمحلات والمستودعات', [['hour', 'قللوا فتح الباب'], ['wind', 'اتركوا مسافة للهوا'], ['wrench', 'صيانة دورية ثابتة']]],
    ];
    /** المواضيع: [القسم، شريحة البداية، شرايح ثابتة، شرايح من الدور، أول سطر في البوست] */
    const T = [
        'all' => ['brand', ['types', 'صيانة وإصلاح وغسيل', 'جميع أنواع المكيفات', 'وغرف التبريد والتجميد بمكة المكرمة وجدة'], ['wash1', 'fix1', 'inst1', 'vrf', 'cold1', 'offer'], ['wash2', 'fix2', 'inst2', 'tip1'], "❄️ كل خدمات التكييف والتبريد في فيديو واحد\nغسيل وصيانة وتركيب وغرف تبريد وتجميد."],
        'biz' => ['ac-maint', ['types', 'صيانة وإصلاح وغسيل', 'جميع أنواع المكيفات', 'وغرف التبريد والتجميد للشركات والمنشآت'], ['org', 'vrf', 'hotel', 'food', 'cold1'], ['cold2', 'shop', 'cold3', 'inst2'], "🏢 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد\nللشركات والفنادق والمصانع والمستشفيات\nأسعار خاصة للكميات."],
        'cold' => ['cold-maint', ['cold', 'كل شي عن', 'غرف التبريد', 'للمطاعم والفنادق والمستودعات'], ['cold1', 'cold3', 'cold4', 'cold2'], ['food', 'hotel', 'org'], "🧊 غرف التبريد والتجميد: صيانة وتركيب ونصايح تحافظ على بضاعتكم."],
        'tips' => ['tips-general', ['cooling', 'نصايح توفّر عليك', 'وتطوّل عمر مكيفك', 'احفظي الفيديو وارجعي له'], ['tip1', 'tip3', 'tip2', 'tip4', 'wash3', 'fix2'], ['wash2', 'fix3', 'offer'], "💡 نصايح مكيفات تفرق في الفاتورة والبرودة\nاحفظي الفيديو وارجعي له."],
        'home' => ['ac-wash', ['wash', 'مكيفات بيتك', 'علينا', 'من الغسيل للتركيب'], ['wash1', 'wash2', 'fix1', 'inst1', 'offer'], ['tip1', 'wash3', 'fix2', 'tip3', 'inst2'], "🏠 مكيفات بيتك علينا من الغسيل للتركيب\nفحص مجاني لحد مكيفين."],
        'fix' => ['ac-maint', ['gauges', 'مكيفك ما يبرّد؟', 'هذي الأسباب', 'والحل عندنا'], ['fix2', 'fix3', 'wash3', 'tip2', 'fix1'], ['wash2', 'offer', 'tip3', 'inst2'], "🔧 المكيف شغال وما يبرّد؟ هذي أشهر الأسباب والحل."],
    ];
    static function slide($k, $acc) { $s = self::S[$k]; return ['illus' => $s[0], 'l1' => $s[2], 'l2' => $s[3], 'sub' => $s[4], 'tiles' => is_array($s[5]) ? $s[5] : self::TILES[$s[5]], 'acc' => $acc, 'seed' => mt_rand(1, 99999)]; }
    /** ريل كامل: بداية + ثابت + من الدور + ختام */
    static function build($t, $n = 9) {
        $x = self::T[$t]; $m = $x[3]; shuffle($m); $ks = array_slice(array_unique(array_merge($x[2], $m)), 0, max(4, $n - 2)); $A = self::ACC; shuffle($A); $i = 0;
        $o = [['illus' => $x[1][0], 'l1' => $x[1][1], 'l2' => $x[1][2], 'sub' => $x[1][3], 'tiles' => $t === 'cold' ? self::TILES['cold'] : ($t === 'biz' ? self::TILES['big'] : self::TILES['ac']), 'acc' => $A[$i++], 'seed' => mt_rand(1, 99999), 'dur' => 4.6]];
        foreach ($ks as $k) $o[] = self::slide($k, $A[$i++ % count($A)]);
        $o[] = ['kind' => 'end', 'l1' => 'تواصلوا معنا الآن', 'l2' => 'مكة المكرمة • جدة', 'acc' => 'blue', 'dur' => 5, 'tiles' => [['check', 'فحص مجاني لحد مكيفين'], ['shield', 'ضمان على الشغل'], ['bolt', 'خدمة في نفس اليوم']]];
        return $o;
    }
    static function add($job) { $q = MWC_Design::o(MWC_Design::Q); $id = substr(sha1(json_encode($job) . microtime()), 0, 16); $q[$id] = $job + ['v' => ['lay' => 'simple', 'pal' => 'teal', 'h' => ''], 'st' => 'wait', 't' => 0, 'tries' => 0, 'at' => time()]; update_option(MWC_Design::Q, $q, false); return $id; }
    static function wave($n) {
        if (class_exists('MWC_Story')) return 0;   // علي 2026-12-22: مش شرايح صور، الحكايات المتحركة بدالها
        $K = array_keys(self::T); $i = (int) get_option('mwc_long_i', 0);
        for ($j = 0; $j < $n; $j++, $i++) { $t = $K[$i % count($K)]; self::add(['k' => 'illus/cooling', 'top' => self::T[$t][0], 'vid' => 1, 'long' => self::build($t, mt_rand(9, 10)), 'cap' => self::T[$t][4]]); }
        update_option('mwc_long_i', $i, false); return $n;
    }
    /** صور وريل «كل الأنواع» مرة واحدة */
    static function types() {
        foreach (['org', 'vrf', 'hotel'] as $i => $k) { $s = self::S[$k]; self::add(['k' => 'illus/' . $s[0], 'top' => $s[1], 'vid' => 0, 'simple' => self::slide($k, self::ACC[$i % count(self::ACC)]), 'cap' => $s[2] . ' ' . $s[3] . "\n" . $s[4] . '.']); }
        self::add(['k' => 'illus/cooling', 'top' => self::T['biz'][0], 'vid' => 1, 'long' => self::build('biz', 9), 'cap' => self::T['biz'][4]]); return 4;
    }
    static function images($n) {
        $K = array_keys(self::S); $i = (int) get_option('mwc_simple_i', 0);
        for ($j = 0; $j < $n; $j++, $i++) { $k = $K[($i * 5) % count($K)]; $s = self::S[$k]; self::add(['k' => 'illus/' . $s[0], 'top' => $s[1], 'vid' => 0, 'simple' => self::slide($k, self::ACC[(intdiv($i, count($K)) + $i) % count(self::ACC)]), 'cap' => $s[2] . ' ' . $s[3] . "\n" . $s[4] . '.']); }
        update_option('mwc_simple_i', $i, false); return $n;
    }
    static function tick() {
        if (!class_exists('MWC_Design') || empty(MWC_Design::cfg()['on'])) return; $day = MWC_Store::riyadh('Y-m-d'); $d = (string) get_option('mwc_long_day', '');
        if ($d === $day || ($d !== '' && (int) MWC_Store::riyadh('G') < 2)) return; update_option('mwc_long_day', $day, false);
        $a = self::wave($d === '' ? 6 : self::DAILY); $b = self::images($d === '' ? 12 : self::DAILY_IMG); MWC_Design::logx("🎞️ ريلز طويلة $a • صور بالشكل البسيط $b");
        if ($d === '') self::rates();
    }
    /** مرة واحدة: زيادة معدل النشر (علي). انستجرام زيادة خفيفة عشان بيرجّع «too many actions»، وتيك توك واقف على موافقة التطبيق */
    static function rates() {
        $c = MWC_Social::chans(); $to = ['facebook' => 6, 'instagram' => 4, 'youtube' => 5, 'threads' => 6];
        foreach ($c as &$x) if (!empty($x['on']) && !empty($x['per_day']) && isset($to[$x['p']])) $x['per_day'] = max((int) $x['per_day'], $to[$x['p']]); unset($x); MWC_Social::put_chans($c);
    }
}
add_action('mwc_tick', ['MWC_Long', 'tick'], 7);
