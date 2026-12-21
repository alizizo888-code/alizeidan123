<?php
/**
 * مكتبة البوستات والهاشتاجات (علي 2026-12-17):
 * - علي بيكتب الفكرة، والتوليد الآلي (Mutqan_AI) بيطلّع نصوص بوستات مختلفة لكل فولدر + هاشتاجات لكل مجموعة.
 * - وقت النشر كل صورة بتاخد نص من المكتبة بالدور + هاشتاجات مناسبة للفولدر وللمنصة (عدد وأسلوب مختلف لكل منصة).
 * - الكابشن المكتوب على الصورة نفسها له الأولوية دايماً.
 */
if (!defined('ABSPATH')) exit;

class MWC_PostLib {
    const POSTS = 'mwc_postlib_posts';
    const TAGS = 'mwc_postlib_tags';
    const CUR = 'mwc_postlib_cur';
    const GROUPS = ['maint' => 'صيانة', 'wash' => 'غسيل', 'install' => 'تركيب', 'cold' => 'غرف تبريد وتجميد', 'offers' => 'عروض', 'savings' => 'توفير',
        'orders' => 'طلبات وحجز', 'features' => 'مميزات', 'tips' => 'نصايح', 'guide' => 'تعليمات وتنبيهات', 'call' => 'اتصال وتواصل', 'knowledge' => 'معرفة',
        'trends' => 'ترند', 'local' => 'مكة وجدة', 'districts' => 'الأحياء والمناطق', 'brands' => 'الماركات', 'deals' => 'عروض وخصومات'];
    const PLATFORMS = ['whatsapp' => 'واتساب', 'facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'tiktok' => 'تيك توك', 'x' => 'X', 'youtube' => 'يوتيوب', 'threads' => 'ثريدز', 'haraj' => 'حراج'];
    /** عدد الهاشتاجات لكل منصة */
    const COUNT = ['whatsapp' => 3, 'facebook' => 7, 'instagram' => 15, 'tiktok' => 7, 'x' => 3, 'youtube' => 8, 'threads' => 5, 'haraj' => 6];
    const FMAP = ['ac-maint' => ['🔧 فني يجيلك البيت أو المحل في نفس اليوم، يكشف ويصلّح ويجرّب قدامك.', '🔧 تغيير كمبروسر ومراوح وكارت إلكتروني وشحن فريون أصلي بضمان.', 'maint', 'features', 'orders'], 'ac-wash' => ['🧼 غسيل عميق بيرجّع التبريد زي الجديد ويقلل الكهربا لحد كبير.', '🧼 غسيل مكيفات البيوت والمكاتب والمساجد والمحلات بنظافة وبدون بهدلة.', 'wash', 'savings', 'offers'], 'ac-install' => ['🛠️ فك وتركيب ونقل في نفس اليوم مع تجربة التبريد قبل ما الفني يمشي.', '🛠️ تركيب مكيفات جديدة ومستعملة مع خامات نحاس وعزل أصلية.', 'install', 'features', 'orders'],
        'cold-maint' => ['❄️ فنيين متخصصين في غرف التبريد والتجميد والثلاجات التجارية، والمتابعة دورية.', '❄️ خدمة طوارئ لغرف التبريد علشان بضاعتك ما تبوظش.', 'cold', 'maint', 'features'], 'brand' => ['🏆 آلاف العملاء في مكة وجدة بيثقوا في أكسجين للصيانة.', '🏆 شركة سعودية للصيانة والمقاولات العامة — مكيفات وتبريد وصيانة عامة.', 'offers', 'features', 'orders'], 'tips-general' => ['tips', 'knowledge', 'savings'], 'tips-guide' => ['guide', 'tips', 'knowledge']];
    const DEF = [
        'maint' => ['#صيانة_مكيفات', '#صيانة_تكييف', '#اصلاح_مكيفات', '#فني_تكييف', '#تصليح_مكيفات', '#صيانة_سبليت'],
        'wash' => ['#غسيل_مكيفات', '#تنظيف_مكيفات', '#غسيل_سبليت', '#تنظيف_التكييف'],
        'install' => ['#تركيب_مكيفات', '#تركيب_سبليت', '#فك_وتركيب_مكيفات', '#تأسيس_تكييف'],
        'cold' => ['#غرف_تبريد', '#غرف_تجميد', '#صيانة_غرف_التبريد', '#ثلاجات_تجارية'],
        'offers' => ['#عروض', '#عرض_خاص', '#خصومات', '#عروض_الصيف'],
        'savings' => ['#توفير_الكهرباء', '#فاتورة_الكهرباء', '#توفير', '#كفاءة_الطاقة'],
        'orders' => ['#احجز_الآن', '#اطلب_فني', '#خدمة_منزلية', '#حجز_موعد'],
        'features' => ['#ضمان', '#فنيين_محترفين', '#خدمة_سريعة', '#أسعار_مناسبة'],
        'tips' => ['#نصائح', '#نصيحة_اليوم', '#نصائح_التكييف', '#هل_تعلم'],
        'guide' => ['#تنبيه', '#تعليمات', '#سلامتك', '#إرشادات'],
        'call' => ['#اتصل_بنا', '#واتساب', '#تواصل_معنا', '#خدمة_العملاء'],
        'knowledge' => ['#معلومة', '#ثقافة_تكييف', '#اعرف_مكيفك', '#معلومات_مفيدة'],
        'trends' => ['#اكسبلور', '#السعودية', '#ترند', '#explore'],
        'local' => ['#مكة', '#جدة', '#مكة_المكرمة', '#جده', '#صيانة_مكيفات_مكة', '#صيانة_مكيفات_جدة', '#غسيل_مكيفات_مكة', '#غسيل_مكيفات_جدة', '#فني_مكيفات_مكة', '#فني_مكيفات_جدة', '#تركيب_مكيفات_جدة', '#غرف_تبريد_جدة'],
        'districts' => [],   // بتتبني من قايمة الأحياء (DISTRICTS)
        'brands' => [],      // بتتبني من قايمة الماركات (BRANDS)
        'deals' => ['#الحق_العرض', '#عرض_لفترة_محدودة', '#الباقة_الذهبية', '#باقات_التوفير', '#خصومات', '#عروض', '#عرض_اليوم', '#خصم', '#تخفيضات', '#عروض_مكة', '#عروض_جدة', '#كشف_مجاني', '#ضمان_الصيانة', '#عروض_الصيانة'],
        '_tiktok' => ['#fyp', '#foryou', '#تيك_توك'], '_instagram' => ['#reels', '#explorepage'], '_youtube' => ['#Shorts'], '_x' => [], '_facebook' => [], '_whatsapp' => [], '_haraj' => ['#حراج'],
    ];

    const PHONES = ['0549423050', '0536554731'];
    const BRAND = ['#أكسجين_للصيانة', '#اكسجين', '#oxygen11', '#أكسجين_للتكييف'];
    /** شرح الخدمة لكل فولدر (بالدور) */
    const INFO = [
        'ac-maint' => ['🔧 نصلّح كل أعطال المكيفات: سبليت وشباك ومركزي ودولابي — عدم التبريد، تنقيط المية، الصوت العالي، والفريون.', '🔧 فني متخصص يكشف العطل ويقولك السبب والحل قبل ما يبدأ، وقطع غيار أصلية.', '🔧 صيانة دورية تحافظ على عمر المكيف وتوفّر في فاتورة الكهرباء.'],
        'ac-wash' => ['🧼 غسيل الوحدة الداخلية والخارجية بالبخار والضغط، وتنظيف الفلاتر ومجاري التصريف.', '🧼 المكيف النظيف يبرد أسرع ويستهلك كهرباء أقل ويحمي من الروائح والحساسية.', '🧼 غسيل كامل للسبليت والشباك مع فحص الفريون والتصريف.'],
        'ac-install' => ['🛠️ تركيب وفك ونقل المكيفات بكل أنواعها، مع تمديد النحاس والعزل والتصريف بطريقة صحيحة.', '🛠️ تركيب احترافي يحمي المكيف من التسريب والأعطال من أول يوم.', '🛠️ تأسيس تكييف للفلل والشقق والمحلات والمكاتب.'],
        'cold-maint' => ['❄️ صيانة وإصلاح وتركيب غرف التبريد والتجميد للمطاعم والمستودعات والفنادق والسوبرماركت.', '❄️ كشف أعطال الكمبروسر والمراوح والتسريب وضبط الحرارة لغرف التبريد.', '❄️ عقود صيانة دورية لغرف التبريد والثلاجات التجارية.'],
        'brand' => ['🏆 مجموعة أكسجين للصيانة والمقاولات العامة: مكيفات وغرف تبريد وصيانة منزلية وتجارية في مكة وجدة.', '🏆 فنيين محترفين، مواعيد مضبوطة، وشغل بضمان.', '🏆 من الطلب للتنفيذ في نفس اليوم في مكة وجدة.'],
        'tips-general' => ['💡 نصيحة من فنيين أكسجين علشان مكيفك يعيش أطول ويبرد أحسن.', '💡 معلومة صغيرة توفر عليك عطل كبير وفاتورة عالية.'],
        'tips-guide' => ['⚠️ تنبيه مهم من أكسجين للصيانة — خليك متابع لمكيفك قبل الصيف.', '⚠️ إرشادات بسيطة تحميك وتحمي جهازك.'],
    ];
    /** عروض حقيقية بس (من غير أسعار مخترعة) */
    /** افتتاحية عرض قبل العرض (بالدور) */
    const DEAL_HEAD = ['🔥 عرض اليوم:', '💥 لفترة محدودة:', '✨ عروض أكسجين:', '🎯 لعملائنا في مكة وجدة:', '⭐ خصم خاص:'];
    const OFFERS = ['🎁 الكشف مجاني حتى مكيفين', '🎁 خصم 30% على أول طلب من تطبيق أكسجين', '🛡️ ضمان على الشغل وقطع الغيار', '⚡ خدمة في نفس اليوم في مكة وجدة', '🏢 عقود صيانة دورية للفنادق والمطاعم والشركات والمستودعات'];
    /** أحياء مكة وجدة (بالدور في النص والهاشتاجات) */
    const DISTRICTS = [
        'مكة' => ['العزيزية', 'الشوقية', 'العوالي', 'النسيم', 'الرصيفة', 'الزاهر', 'الشرائع', 'العتيبية', 'الكعكية', 'بطحاء قريش', 'النوارية', 'ولي العهد', 'الهجرة', 'العمرة', 'جرول', 'المسفلة', 'الزايدي', 'التنعيم', 'الخالدية', 'الحمراء', 'العدل', 'الملاوي', 'العكيشية', 'الشبيكة', 'الجميزة', 'الحجون', 'المعابدة', 'الروضة', 'العسيلة', 'الخنساء', 'السليمانية', 'الفيحاء', 'الرصيفة الجنوبية', 'الشرائع الجديدة', 'النورية', 'الضيافة', 'المرسلات', 'أجياد', 'الهنداوية', 'الطندباوي', 'ريع ذاخر', 'كدي', 'حي الملك فهد', 'الكوثر', 'البيبان', 'النزهة', 'الهدى', 'الزهراء', 'بخش', 'الشامية'],
        'جدة' => ['الصفا', 'المروة', 'السلامة', 'النعيم', 'الروضة', 'الحمدانية', 'أبحر الشمالية', 'أبحر الجنوبية', 'الفيصلية', 'الربوة', 'البوادي', 'الشاطئ', 'النزهة', 'الأجاويد', 'الرحاب', 'السامر', 'الواحة', 'المحمدية', 'الزهراء', 'الخالدية', 'الحمراء', 'الصالحية', 'السنابل', 'الريان', 'الأمير فواز', 'البساتين', 'النهضة', 'المرجان', 'الشرفية', 'العزيزية', 'الرويس', 'البغدادية', 'الكندرة', 'الهنداوية', 'الثغر', 'الجامعة', 'بني مالك', 'مشرفة', 'الفيحاء', 'الوزيرية', 'قويزة', 'الحرازات', 'السليمانية', 'الأندلس', 'الرحيلي', 'الشراع', 'طيبة', 'الياقوت', 'اللؤلؤ', 'الزمرد'],
    ];
    /** ماركات المكيفات */
    const BRANDS = ['سامسونج', 'إل جي', 'جري', 'كاريير', 'ميديا', 'توشيبا', 'شارب', 'هايسنس', 'يورك', 'زامل', 'جنرال', 'الخليج', 'تراين', 'دايكن', 'باناسونيك', 'هاير', 'ميتسوبيشي', 'فوجيتسو', 'هيتاشي', 'كلفينيتور', 'أوكس', 'تي سي إل', 'سوبر جنرال', 'وايت ويل', 'ليبهر', 'هوفر', 'بيكو', 'جيبسون', 'لينوكس', 'دكت ماكس', 'كوبلاند', 'بيتزر'];
    /** ألقاب رنانة (علي 2026-12-21) — بتتلف بالدور مع المدينة والحي */
    const TITLES = ['معلم مكيفات', 'مهندس مكيفات', 'فني مكيفات', 'شركة صيانة مكيفات', 'أفضل شركة صيانة مكيفات', 'أفضل فني تكييف', 'مهندس تكييف وتبريد', 'معلم تكييف شاطر', 'فني غرف تبريد', 'مهندس غرف تبريد وتجميد', 'شركة تكييف وتبريد', 'خبير مكيفات', 'محل صيانة مكيفات', 'ورشة صيانة مكيفات', 'فني تركيب مكيفات', 'فني غسيل مكيفات', 'مؤسسة صيانة مكيفات', 'أقرب فني مكيفات', 'فني مكيفات 24 ساعة', 'فني مكيفات اسبليت', 'فني مكيفات شباك', 'فني تكييف مركزي', 'مقاول تكييف'];
    static function tagify($s) { return '#' . preg_replace('~\s+~u', '_', trim($s)); }
    static function seeded_pick($arr, $seed, $n) { return array_slice(self::seeded($arr, $seed), 0, $n); }
    /** سطر الأحياء + الماركات + هاشتاجاتهم لكل بوست */
    static function locale($seed) {
        $mk = self::seeded_pick(self::DISTRICTS['مكة'], $seed . 'm', 3); $jd = self::seeded_pick(self::DISTRICTS['جدة'], $seed . 'j', 3); $br = self::seeded_pick(self::BRANDS, $seed . 'b', 4);
        $ti = self::seeded_pick(self::TITLES, $seed . 't', 3);
        $tags = [self::tagify($ti[0] . '_مكة'), self::tagify('مكيفات_' . $mk[0]), self::tagify($ti[1] . '_جدة'), self::tagify('صيانة_' . $br[0]), self::tagify('حي_' . $jd[0]), self::tagify('مكيفات_' . $br[1]), self::tagify($ti[2])];
        return ['line' => '🔧 ' . $ti[0] . ' في مكة • ' . $ti[1] . ' في جدة • ' . $ti[2] . "\n📍 نخدم كل أحياء مكة (" . implode('، ', $mk) . ') وجدة (' . implode('، ', $jd) . ')' . "\n🏷️ كل الماركات: " . implode('، ', $br) . ' وغيرها', 'tags' => $tags];
    }
    static function contact() { return "📞 للتواصل والحجز اتصل مباشرة:\n📲 " . implode(' — ', self::PHONES) . "\n👆 اضغط واتصل: https://oxygen11.com/call\n💬 واتساب: https://oxygen11.com/wa"; }
    /* ---------- 📣 نظام الدعاية (علي 2026-12-21): عروض بعد تنازلي + باقات برونزي/فضي/ذهبي — المالك بيعدّلها من «📝 بوستات النص» ---------- */
    const PROMOS = 'mwc_promos';
    static function promo_defaults() {
        $end = gmdate('Y-m-t');   // آخر الشهر — المالك يغيّره
        return [
            ['t' => 'عرض الشهر على غسيل المكيفات', 'd' => 'غسيل شامل للوحدة الداخلية والخارجية + فحص الفريون مجانًا', 'end' => $end, 'on' => 1],
            ['t' => '🥉 الباقة البرونزية', 'd' => 'غسيل المكيف + تنظيف الفلاتر + فحص عام', 'end' => '', 'on' => 1],
            ['t' => '🥈 الباقة الفضية', 'd' => 'غسيل شامل + صيانة وقائية + فحص الفريون والكهرباء', 'end' => '', 'on' => 1],
            ['t' => '🥇 الباقة الذهبية', 'd' => 'غسيل شامل + صيانة كاملة + تعبئة فريون تكميلية + ضمان وزيارة متابعة', 'end' => '', 'on' => 1],
            ['t' => '💼 باقات التوفير للشركات والفنادق', 'd' => 'عقود صيانة دورية بخصم على عدد الوحدات', 'end' => '', 'on' => 1],
        ];
    }
    static function promos() { $p = get_option(self::PROMOS, null); return is_array($p) ? $p : self::promo_defaults(); }
    /** عروض شغالة دلوقتي (اللي تاريخها خلص بتقف لوحدها) */
    static function live_promos() {
        $today = gmdate('Y-m-d');
        return array_values(array_filter(self::promos(), function ($x) use ($today) { return !empty($x['on']) && trim((string) ($x['t'] ?? '')) !== '' && (empty($x['end']) || $x['end'] >= $today); }));
    }
    /** سطر عرض: العنوان + التفاصيل + العد التنازلي لو له تاريخ نهاية */
    static function promo_line($seed) {
        $L = self::live_promos(); if (!$L) return '';
        $x = $L[crc32($seed . 'pr') % count($L)]; $line = '📣 ' . $x['t'] . ': ' . $x['d'];
        if (!empty($x['end'])) {
            $days = (int) floor((strtotime($x['end'] . ' 23:59:59 +03:00') - time()) / 86400);
            $cd = ['⏳ الحق العرض قبل ما يخلص', '⏰ العرض لفترة محدودة', '🔥 آخر فرصة'][crc32($seed . 'cd') % 3];
            $line .= "\n" . $cd . ($days <= 0 ? ' — آخر يوم النهارده!' : ' — باقي ' . $days . ($days === 1 ? ' يوم' : ($days <= 10 ? ' أيام' : ' يوم')));
        }
        return $line;
    }
    static function promos_rest(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
        if ($req->get_method() === 'POST') {
            $out = [];
            foreach ((array) ($req->get_json_params()['promos'] ?? []) as $x) {
                $t = mb_substr(sanitize_text_field((string) ($x['t'] ?? '')), 0, 80); if ($t === '') continue;
                $end = preg_match('~^\d{4}-\d{2}-\d{2}$~', (string) ($x['end'] ?? '')) ? (string) $x['end'] : '';
                $out[] = ['t' => $t, 'd' => mb_substr(sanitize_text_field((string) ($x['d'] ?? '')), 0, 200), 'end' => $end, 'on' => (int) !empty($x['on'])];
            }
            update_option(self::PROMOS, array_slice($out, 0, 20), false);
        }
        return ['promos' => self::promos(), 'live' => count(self::live_promos())];
    }
    static function details($folder, $seed) {
        $L = self::INFO[$folder] ?? self::INFO['brand']; $h = crc32($seed . 'd');
        return ['info' => $L[$h % count($L)], 'offer' => self::DEAL_HEAD[($h >> 5) % count(self::DEAL_HEAD)] . ' ' . self::OFFERS[($h >> 3) % count(self::OFFERS)] . ' • ' . self::OFFERS[(($h >> 3) + 2) % count(self::OFFERS)]];
    }

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $m, $cb) use ($auth) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $auth]); };
        $r('/postlib', 'GET', [__CLASS__, 'state']);
        $r('/postlib/generate', 'POST', [__CLASS__, 'generate']);
        $r('/postlib/save', 'POST', [__CLASS__, 'save']);
        $r('/postlib/preview', 'POST', [__CLASS__, 'preview']);
        $r('/postlib/promos', 'GET', [__CLASS__, 'promos_rest']);
        $r('/postlib/promos', 'POST', [__CLASS__, 'promos_rest']);
    }
    static function guard() { return MWC_Users::can('settings') || MWC_Users::can('campaigns') ? null : new WP_Error('mwc_perm', 'مكتبة البوستات للمالك والإدارة', ['status' => 403]); }
    static function posts() { $p = get_option(self::POSTS, []); return is_array($p) ? $p : []; }
    /** هاشتاجات زيادة (علي 2026-12-21 «طوّر الهاشتاجات») — بتتضاف على اللي المالك حافظه */
    const EXTRA = [
        'maint' => ['#فني_مكيفات', '#مهندس_تكييف', '#معلم_مكيفات', '#شركة_صيانة_مكيفات', '#صيانة_مكيفات_سبليت', '#اصلاح_تكييف', '#تعبئة_فريون', '#شحن_فريون', '#تغيير_كمبروسر', '#صيانة_مكيف_شباك', '#مكيف_ما_يبرد', '#صيانة_مركزي', '#فني_تبريد_وتكييف'],
        'wash' => ['#غسيل_مكيفات_سبليت', '#تنظيف_مكيفات_بالبخار', '#غسيل_مكيف_شباك', '#تعقيم_المكيفات', '#غسيل_الوحدة_الخارجية', '#تنظيف_فلاتر_المكيف', '#مكيف_نظيف'],
        'install' => ['#تركيب_مكيف_سبليت', '#نقل_مكيفات', '#فك_وتركيب', '#تمديد_نحاس', '#عزل_مواسير', '#تركيب_مكيفات_مكة', '#تركيب_دولابي'],
        'cold' => ['#صيانة_ثلاجات', '#ثلاجات_عرض', '#غرف_تبريد_مكة', '#تبريد_مستودعات', '#فني_غرف_تبريد', '#تبريد_مطاعم', '#كمبروسر_غرف_تبريد'],
        'offers' => ['#عروض_الصيانة', '#خصم_خاص', '#عرض_محدود', '#سعر_مميز', '#وفّر'],
        'savings' => ['#وفر_كهرباء', '#فاتورة_أقل', '#تبريد_أقوى', '#طاقة'],
        'orders' => ['#اطلب_الآن', '#احجز_فني', '#خدمة_سريعة', '#زيارة_منزلية', '#نفس_اليوم'],
        'features' => ['#ضمان_على_الشغل', '#فنيين_معتمدين', '#قطع_غيار_أصلية', '#شغل_مضمون', '#ثقة'],
        'tips' => ['#نصائح_مكيفات', '#معلومة_تكييف', '#وفر_فلوسك', '#صيف_السعودية'],
        'call' => ['#كلمنا', '#اتصل_الآن', '#راسلنا', '#واتساب_أكسجين'],
        'trends' => ['#fyp', '#explore', '#viral', '#reels', '#trending', '#اكسبلورر', '#الرياض', '#المملكة', '#صيف', '#حر'],
        'local' => ['#مكة_الآن', '#جدة_الآن', '#مكه', '#جدة_اليوم', '#العزيزية_مكة', '#شمال_جدة', '#جنوب_جدة', '#الطائف'],
        'deals' => ['#الحق_العرض_قبل_ما_يخلص', '#عروض_نهاية_الأسبوع', '#الباقة_الفضية', '#الباقة_البرونزية', '#عرض_اليوم_فقط', '#وفرها'],
    ];
    static function tags() { $t = get_option(self::TAGS, []); $t = is_array($t) ? $t : []; foreach (self::DEF as $g => $l) if (!isset($t[$g])) $t[$g] = $l; foreach (self::EXTRA as $g => $l) $t[$g] = array_values(array_unique(array_merge((array) ($t[$g] ?? []), $l))); return $t; }
    /** إيموجيز (علي 2026-12-21 «طوّر الإيموجيز»): سطر طاقة بعد البوست + فواصل */
    const VIBES = ['ac-wash' => ['🧼✨💦', '💨❄️✨', '🫧🧽✨', '🌬️💯❄️'], 'ac-maint' => ['🔧⚡✅', '🛠️🔥💯', '⚙️❄️👌', '🔩🧰✅'], 'ac-install' => ['🛠️📦✅', '🔩❄️💯', '🏠❄️👌'],
        'cold-maint' => ['❄️🧊🏪', '🌡️❄️✅', '🧊🚚💯'], 'tips-general' => ['💡✅🌡️', '💡💰❄️', '🧠💡✨'], 'tips-guide' => ['⚠️📅✅', '🔔🛠️💡', '📋✅❄️'], 'brand' => ['🏆❄️💯', '🤝⭐✅', '❄️🔥💪']];
    static function vibe($folder, $seed) { $L = self::VIBES[$folder] ?? self::VIBES['brand']; return $L[crc32($seed . 'v') % count($L)]; }
    static function state() {
        if ($e = self::guard()) return $e;
        return ['posts' => self::posts(), 'tags' => self::tags(), 'groups' => self::GROUPS, 'platforms' => self::PLATFORMS, 'count' => self::COUNT, 'fmap' => self::FMAP,
            'folders' => MWC_Status::all_folders(), 'ai' => class_exists('Mutqan_AI')];
    }
    static function save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        if (isset($p['posts'])) {
            $out = [];
            foreach ((array) $p['posts'] as $x) { $t = trim(wp_strip_all_tags((string) ($x['text'] ?? ''))); if ($t === '') continue;
                $out[] = ['id' => preg_replace('~\W~', '', (string) ($x['id'] ?? '')) ?: wp_generate_password(8, false), 'f' => (string) ($x['f'] ?? '*'), 'text' => mb_substr($t, 0, 1500), 'at' => (int) ($x['at'] ?? time())]; }
            update_option(self::POSTS, array_slice($out, 0, 800), false);
        }
        if (isset($p['tags']) && is_array($p['tags'])) {
            $t = [];
            foreach ($p['tags'] as $g => $l) { if (!isset(self::DEF[$g])) continue; $t[$g] = array_values(array_unique(array_filter(array_map([__CLASS__, 'tag'], (array) $l)))); }
            update_option(self::TAGS, $t, false);
        }
        return self::state();
    }
    static function tag($s) { $s = trim(preg_replace('~\s+~u', '_', trim((string) $s, " \t#،,"))); return $s === '' ? '' : '#' . mb_substr($s, 0, 40); }

    /** توليد آلي: الفكرة → بوستات مختلفة لكل فولدر + هاشتاجات لكل مجموعة (بتتضاف على الموجود) */
    static function generate(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        if (!class_exists('Mutqan_AI')) return new WP_Error('ai', 'التوليد الآلي مش متاح على الموقع ده', ['status' => 503]);
        $p = $req->get_json_params() ?: []; $idea = trim((string) ($p['idea'] ?? '')); $per = max(2, min(8, (int) ($p['per'] ?? 4)));
        $fs = array_values(array_intersect((array) ($p['folders'] ?? []), array_keys(MWC_Status::all_folders()))) ?: array_keys(MWC_Status::FOLDERS);
        $names = []; foreach ($fs as $f) $names[$f] = MWC_Status::all_folders()[$f];
        $sys = "انت كاتب محتوى سوشيال ميديا لشركة «أكسجين للصيانة والمقاولات العامة» (صيانة وغسيل وتركيب مكيفات وغرف تبريد وتجميد في مكة وجدة).\n"
            . "اكتب بالعربي السعودي البسيط، جمل قصيرة، من غير أرقام تليفونات ولا روابط ولا أسعار مش مذكورة، ومن غير ما تذكر نساء.\n"
            . "فكرة علي: " . ($idea !== '' ? $idea : 'بوستات متنوعة تجيب طلبات واتصالات') . "\n"
            . "1) لكل فولدر من دول اكتب {$per} بوستات مختلفة في الزاوية والأسلوب (عرض، توفير، ميزة، نصيحة، دعوة للطلب، معلومة): " . wp_json_encode($names, JSON_UNESCAPED_UNICODE) . "\n"
            . "كل بوست 1-3 سطور، آخره دعوة للتواصل على الواتساب.\n"
            . "2) هاشتاجات عربية (وبعضها إنجليزي للترند) لكل مجموعة من دول، 6-10 لكل مجموعة، بدون تكرار: " . wp_json_encode(self::GROUPS, JSON_UNESCAPED_UNICODE) . "\n"
            . "رجّع JSON بس بالشكل ده: {\"posts\":[{\"f\":\"مفتاح الفولدر\",\"text\":\"...\"}],\"tags\":{\"مفتاح المجموعة\":[\"#...\"]}}";
        $who = ['id' => 'system', 'role' => 'owner', 'powers' => ['read'], 'kind' => 'user'];
        try { $r = Mutqan_AI::run($sys, ['json' => true, 'tier' => 'low', 'temperature' => 0.9, 'feature' => 'postlib', 'max_tokens' => 3500, 'kb' => false], $who); }
        catch (\Throwable $e) { return new WP_Error('ai', 'التوليد ما اشتغلش: ' . mb_substr($e->getMessage(), 0, 140), ['status' => 502]); }
        $j = $r['json'] ?? null; if (!is_array($j)) return new WP_Error('ai', 'التوليد رجّع رد مش مفهوم — جرّب تاني', ['status' => 502]);
        $posts = self::posts(); $n = 0;
        foreach ((array) ($j['posts'] ?? []) as $x) { $f = (string) ($x['f'] ?? ''); $t = trim(wp_strip_all_tags((string) ($x['text'] ?? '')));
            if ($t === '' || !isset($names[$f])) continue; $t = preg_replace('~https?://\S+|\+?\d[\d\s-]{7,}~u', '', $t);
            $posts[] = ['id' => wp_generate_password(8, false), 'f' => $f, 'text' => mb_substr($t, 0, 1500), 'at' => time(), 'idea' => mb_substr($idea, 0, 120)]; $n++; }
        update_option(self::POSTS, array_slice($posts, -800), false);
        $tags = self::tags(); $m = 0;
        foreach ((array) ($j['tags'] ?? []) as $g => $l) { if (!isset(self::GROUPS[$g])) continue;
            foreach ((array) $l as $t) { $t = self::tag($t); if ($t && !in_array($t, $tags[$g], true)) { $tags[$g][] = $t; $m++; } } }
        update_option(self::TAGS, $tags, false);
        $s = self::state(); $s['text'] = "اتضاف {$n} بوست و{$m} هاشتاج جديد."; return $s;
    }

    /* ---------- التركيب وقت النشر ---------- */
    static function seeded($arr, $seed) { $arr = array_values($arr); $n = count($arr); $h = crc32((string) $seed);
        for ($i = $n - 1; $i > 0; $i--) { $h = ($h * 1103515245 + 12345) & 0x7fffffff; $j = $h % ($i + 1); [$arr[$i], $arr[$j]] = [$arr[$j], $arr[$i]]; } return $arr; }
    static function hashtags($platform, $folder, $seed) {
        $t = self::tags(); $gs = array_merge(self::FMAP[$folder] ?? [], ['deals', 'local', 'call', 'trends']); $out = [];
        $plat = self::seeded((array) ($t['_' . $platform] ?? []), $seed . 'p');
        $want = self::COUNT[$platform] ?? 4;
        // من كل مجموعة واحد بالدور لحد ما نوصل للعدد: الفولدر الأول، وبعدين اتصال ومكان وترند
        $pools = []; foreach ($gs as $g) $pools[$g] = self::seeded((array) ($t[$g] ?? []), $seed . $g);
        if ($plat) $out[] = array_shift($plat);
        for ($round = 0; count($out) < $want && $round < 12; $round++) foreach ($pools as $g => &$pl) { if (count($out) >= $want) break; $x = array_shift($pl); if ($x && !in_array($x, $out, true)) $out[] = $x; }
        unset($pl);
        return array_slice($out, 0, $want);
    }
    /** نص البوست للصورة دي على المنصة دي: كابشن الصورة لو مكتوب، وإلا بوست من المكتبة بالدور، وإلا كابشن الفولدر */
    /** بوستات جاهزة لما مكتبة البوستات تكون فاضية (علي 2026-12-21: «بتتنشر من غير بوستات») — المالك يقدر يضيف بتاعه من «#️⃣ مكتبة البوستات» */
    const DEFPOSTS = [
        'ac-wash' => ['🧼 مكيفك بيطلع هوا سخن أو ريحة؟ غالبًا محتاج غسيل.\nفريق أكسجين بيغسل الوحدة الداخلية والخارجية بالضغط، وينظف الفلتر والكويلات والمروحة، ويتأكد من التصريف قبل ما يمشي.',
                      '💨 تبريد أقوى من أول غسلة!\nالتراب اللي على الكويلات بيخلي المكيف يشتغل ضعف الوقت ويرفع فاتورة الكهربا. غسيل دوري كل 6 شهور بيرجّع له كفاءته.',
                      '✨ غسيل مكيفات سبليت وشباك ودولابي في مكة وجدة — شغل نضيف ومن غير بهدلة للبيت.'],
        'ac-maint' => ['🔧 المكيف شغال ومش بيبرّد؟ صوت عالي؟ مية بتنقّط؟\nفني أكسجين بيكشف العطل الحقيقي ويصلّحه من جذوره، مش مجرد تعبئة غاز.',
                       '⚡ صيانة مكيفات في نفس اليوم: كمبروسر • فريون • كهربا • تصريف — مع ضمان على الشغل.',
                       '🛠️ قبل ما العطل الصغير يبقى مصيبة كبيرة… كشف وصيانة دورية لمكيفك مع أكسجين.'],
        'ac-install' => ['🛠️ تركيب مكيفات على أصوله: مواسير نحاس وعزل وتشطيب نظيف، والتجربة قدامك قبل ما الفني يمشي.',
                         '📦 مكيف جديد؟ فك ونقل وتركيب سبليت وشباك ودولابي في مكة وجدة — بسرعة وبضمان.'],
        'cold-maint' => ['❄️ غرفة التبريد أو التجميد وقفت؟ بضاعتك ما تستناش!\nأكسجين بتصين وتركّب غرف التبريد والتجميد للمحلات والمطاعم والمستودعات.',
                         '🌡️ متابعة دورية لغرف التبريد: كشف تسريب، كمبروسر، حرارة مظبوطة 24 ساعة.'],
        'tips-general' => ['💡 نصيحة أكسجين: اضبط المكيف على 24 درجة ونضّف الفلتر كل أسبوعين — هتحس بالفرق في الفاتورة.',
                           '💡 هل تعلم؟ الفلتر المسدود ممكن يزوّد استهلاك الكهربا ويضعّف التبريد. خليك منتظم في الغسيل.'],
        'tips-guide' => ['⚠️ علامات إن مكيفك محتاج صيانة: هوا ضعيف، صوت غريب، مية بتنقّط، أو بيفصل لوحده. لو شفت واحدة منهم كلّمنا.',
                         '📅 جدول بسيط: تنظيف الفلتر كل أسبوعين، غسيل كامل كل 6 شهور، وكشف قبل الصيف.'],
        'brand' => ['🏷️ أكسجين للصيانة — معلم مكيفات في مكة وجدة.\nغسيل • صيانة • تركيب • غرف تبريد، وفني عندك في نفس اليوم.',
                    '🤝 شركة صيانة مكيفات بتهتم بشغلها: فحص مجاني لحد وحدتين، ضمان على الشغل، ومواعيد مظبوطة.'],
    ];
    static function text_for($folder, $fallback, $key) {
        $L = array_values(array_filter(self::posts(), function ($x) use ($folder) { return $x['f'] === $folder || $x['f'] === '*'; }));
        if (!$L) foreach (self::DEFPOSTS[$folder] ?? self::DEFPOSTS['brand'] as $t) $L[] = ['text' => str_replace('\n', "\n", $t)];
        $cur = get_option(self::CUR, []); $cur = is_array($cur) ? $cur : []; $i = (int) ($cur[$key] ?? 0); $cur[$key] = $i + 1; update_option(self::CUR, $cur, false);
        return $L[$i % count($L)]['text'];
    }
    static function compose($platform, $folder, $name, $own, $fallback, $key = null) {
        $seed = $platform . '|' . $folder . '|' . $name . '|' . gmdate('Ymd');
        $text = trim((string) $own) !== '' ? trim($own) : self::text_for($folder, $fallback, $key ?? ($platform . '|' . $folder));
        $tags = self::hashtags($platform, $folder, $seed);
        if ($platform === 'whatsapp') {   // حالة الواتساب (علي 2026-12-21): شرح + عرض/خصم + المناطق + هاشتاجات — من غير أرقام
            $d = self::details($folder, $seed); $lo = self::locale($seed); $pl = self::promo_line($seed);
            $tags = array_values(array_unique(array_merge($tags, array_slice($lo['tags'], 0, 3), [self::seeded_pick(self::tags()['deals'], $seed . 'dl', 1)[0] ?? '#عروض'])));
            return $text . ' ' . self::vibe($folder, $seed) . "\n\n" . $d['info'] . "\n" . ($pl !== '' ? $pl . "\n" : '') . $d['offer'] . "\n" . $lo['line'] . ($tags ? "\n\n" . implode(' ', $tags) : '');
        }
        // كل المنصات غير الواتساب (علي 2026-12-21): شرح + عرض + الرقمين ثابتين + هاشتاجات متنوعة
        $tags = array_values(array_unique(array_merge([self::BRAND[crc32($seed) % count(self::BRAND)]], $tags)));
        $text = preg_replace('~(?:\+?966|0)5\d(?:[\s-]?\d){7}~u', self::PHONES[0], $text);   // أي رقم تاني جوه النص بيتبدل بالرقم الثابت
        if ($platform === 'x') {
            $lo = self::locale($seed); $tags = array_values(array_unique(array_merge(array_slice($tags, 0, 2), [$lo['tags'][0]])));
            $contact = '📞 ' . implode(' - ', self::PHONES);
            $cap = ''; while ($tags !== null) { $t = $tags ? "\n" . implode(' ', $tags) : ''; $room = 270 - mb_strlen("\n" . $contact . $t);
                if ($room >= 80 || !$tags) { $cap = mb_substr(trim(preg_replace('~https?://\S+~u', '', $text)), 0, max(40, $room)) . "\n" . $contact . $t; break; } array_pop($tags); }
            return mb_substr($cap, 0, 280);
        }
        $d = self::details($folder, $seed); $lo = self::locale($seed);
        $tags = array_values(array_unique(array_merge($tags, array_slice($lo['tags'], 0, $platform === 'instagram' ? 7 : 4), [self::seeded_pick(self::tags()['deals'], $seed . 'dl', 1)[0] ?? '#عروض'])));
        // (2026-12-22) انستجرام حده الرسمي 5 هاشتاجات وثريدز 1، والحشو بيقلل الوصول: قليل ومحلي — مكة + حي + جدة + الخدمة + عرض
        $cap_n = ['instagram' => 5, 'facebook' => 4, 'threads' => 1, 'tiktok' => 5, 'youtube' => 5][$platform] ?? 0;
        if ($cap_n) { $svc = self::seeded((array) (self::tags()[(self::FMAP[$folder] ?? ['maint'])[count(self::FMAP[$folder] ?? [1]) > 3 ? 2 : 0]] ?? []), $seed . 'svc'); $l3 = array_slice($lo['tags'], 0, 3);
            $tags = array_slice(array_values(array_unique(array_filter([$l3[0] ?? '', $svc[0] ?? '', $l3[2] ?? '', $l3[1] ?? '', self::seeded_pick(self::tags()['deals'], $seed . 'dl', 1)[0] ?? '#عروض']))), 0, $cap_n); }
        $pl = self::promo_line($seed);
        $cap = $text . ' ' . self::vibe($folder, $seed) . "\n━━━━━━━━━━\n" . $d['info'] . "\n" . ($pl !== '' ? $pl . "\n" : '') . $d['offer'] . "\n" . $lo['line'] . "\n━━━━━━━━━━\n" . self::contact() . ($tags ? "\n\n" . implode(' ', $tags) : '');
        return $cap;
    }
    /** للواتساب على الـVPS: قايمة كابشنات جاهزة لكل فولدر (الـVPS بيختار منها بالدور) */
    static function pool($folder, $fallback, $n = 12) {
        $L = array_values(array_filter(self::posts(), function ($x) use ($folder) { return $x['f'] === $folder || $x['f'] === '*'; }));
        if (!$L) foreach (self::DEFPOSTS[$folder] ?? self::DEFPOSTS['brand'] as $t) $L[] = ['text' => str_replace('\n', "\n", $t)];
        $out = []; $d = gmdate('Ymd');
        for ($i = 0; $i < min($n, max(count($L), 3)); $i++) $out[] = self::compose('whatsapp', $folder, 'pool' . $d . $i, $L[$i % count($L)]['text'], $fallback);
        return $out;
    }
    static function preview(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $f = (string) ($p['folder'] ?? 'ac-maint'); $out = [];
        $fd = MWC_Status::feed(new WP_REST_Request()); $fb = $fd['captions'][$f] ?? 'أكسجين للصيانة';
        foreach (array_keys(self::PLATFORMS) as $pl) $out[$pl] = self::compose($pl, $f, 'preview' . wp_rand(1, 9999), '', $fb, 'preview|' . $f);
        return ['preview' => $out];
    }
}
add_action('rest_api_init', ['MWC_PostLib', 'routes']);
