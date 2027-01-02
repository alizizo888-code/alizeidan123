<?php
/**
 * Plugin Name: Oxygen – new fields (Makkah)
 * Description: علي 2027-01-01: تنظيف الخزانات، تنظيف الشقق والفلل، تخريم الخرسانة بالكور. مكة بس. ونقل العفش (2027-01-02). صفحة لكل خدمة + 8 مقالات في اليوم لكل موقع (أكسجين ومتقن)،
 * كل مقالة موضوع مختلف، وما بتنزلش لو تشابهها 25% أو أكتر. بتتحسب جوه حصة اليوم في محرك الأحياء. الإيقاف: امسح الملف.
 */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/oxy-titles.php';
if (is_readable(__DIR__ . '/oxy-new-map.php')) { require_once __DIR__ . '/oxy-new-map.php'; }
require_once __DIR__ . '/oxy-article-skin.php';   // متقن بيقرا الملف ده من هنا
final class Oxy_Fields {
    const OPT = 'oxy_fields', CRON = 'oxy_fields_tick', MAX = 0.25, MAPS = [['oxygen11.com', [7, 9, 11, 13, 15, 17, 19, 21], 0], ['mutqan.oxygen11.com', [8, 10, 12, 14, 16, 18, 20, 22], 1]];
    const ANG = ['في الفلل والبيوت المستقلة', 'في العمائر والشقق السكنية', 'في الفنادق والمطاعم والمنشآت'];
    const F = [
        'tank' => ['n' => 'تنظيف خزانات المياه', 'page' => 'تنظيف خزانات المياه بمكة المكرمة', 'slug' => 'tank-cleaning-makkah', 'cta' => 'اطلب تنظيف خزان', 'word' => 'خزان',
            'svc' => 'تنظيف الخزان الأرضي، تنظيف الخزان العلوي، التعقيم والشطف، كشف التسريب، العزل من الداخل',
            'q' => ['طعم الماء تغيّر في البيت: هل الخزان هو السبب؟', 'علامات تقول إن خزانك لم يُنظف منذ زمن', 'تنظيف الخزان الأرضي: ماذا يحدث من التفريغ إلى الشطف', 'الخزان العلوي تحت الشمس: لماذا تنمو الطحالب فيه', 'تعقيم الخزان بعد الغسيل: خطوة يتجاهلها كثيرون', 'خزان يفرغ أسرع من المعتاد: كيف تكتشف التسريب', 'حشرات قرب فتحة الخزان: كيف تمنع دخولها', 'صدأ في ماء الحنفية: من الخزان أم من المواسير', 'تنظيف الخزان بنفسك: ما الخطر الذي لا تراه', 'شقوق جدار الخزان الخرساني: متى يكفي العزل', 'كيف تجهز بيتك قبل يوم تنظيف الخزان', 'مضخة الماء تسحب رواسب: ماذا تفعل', 'خزان مشترك في عمارة: من المسؤول عن تنظيفه', 'بعد التنظيف مباشرة: متى تستخدم الماء', 'رمل في قاع الخزان: من أين يأتي وكيف يُزال', 'جدول سنوي بسيط للعناية بخزان الماء', 'انقطاع الماء ثم عودته عكراً: دور الخزان', 'خزان السيارة والوايت: ماذا يدخل مع الماء', 'خزان فوق السطح بلا ظل: أثر الحرارة على الماء', 'خزان المطعم أو الفندق: لماذا يختلف جدول تنظيفه', 'فحص العوامة ومحبس الخزان أثناء التنظيف', 'خزان مهجور في بيت قديم: ماذا يفعل الفريق قبل تشغيله', 'ترسبات الأملاح على جدار الخزان: سببها وأثرها', 'أسئلة تطرحها على شركة تنظيف الخزانات قبل الاتفاق']],
        'clean' => ['n' => 'تنظيف الشقق والفلل', 'page' => 'تنظيف شقق وفلل بمكة المكرمة', 'slug' => 'home-cleaning-makkah', 'cta' => 'اطلب خدمة تنظيف', 'word' => 'تنظيف',
            'svc' => 'تنظيف عميق للشقق، تنظيف الفلل والواجهات، تنظيف بعد البناء والدهان، غسيل الكنب والسجاد، تنظيف المطابخ والحمامات',
            'q' => ['بيت جديد مليء بغبار البناء: من أي غرفة تبدأ', 'كيف تعرف أن شقتك تحتاج تنظيفاً عميقاً', 'بقع القهوة على الكنب: تصرف صحيح في أول دقائق', 'شفاط المطبخ مغطى بالدهون: طريقة آمنة لتنظيفه', 'فواصل السيراميك السوداء: هل تعود بيضاء', 'تنظيف خزائن المطبخ الخشبية دون إفساد لونها', 'واجهة الفيلا مغبرة: متى تحتاج معدات خاصة', 'رائحة رطوبة في الغرفة المغلقة: مصدرها وعلاجها', 'تنظيف الشقة بين مستأجر وآخر: قائمة عملية', 'المراتب والمخدات: ما الذي يتجمع فيها', 'زجاج النوافذ بعد الأمطار والغبار', 'حوش الفيلا والدرج الخارجي: تنظيف يدوم', 'أدوات التنظيف القذرة: كيف تنقل الأوساخ', 'ترتيب التنظيف من الأعلى إلى الأسفل: لماذا', 'الأرضيات الخشبية والباركيه: ماء قليل أم كثير', 'خطة تنظيف أسبوعية لبيت فيه أطفال', 'استلام شقة مفروشة: ما الذي يُنظف أولاً', 'مجلس الضيوف قبل المناسبة: ترتيب العمل', 'تنظيف الستائر الثقيلة: متى تُفك ومتى تبقى', 'بيت فيه مرضى حساسية: أماكن الغبار المخفية', 'تنظيف الثلاجة والفرن من الداخل: ما الذي يُهمل', 'مكتب أو عيادة صغيرة: تنظيف خارج وقت الدوام', 'آثار الدهان على الرخام: لماذا تحتاج متخصصاً', 'أسئلة تطرحها على شركة التنظيف قبل الاتفاق']],
        'core' => ['n' => 'تخريم الخرسانة بالكور', 'page' => 'كور تخريم خرسانة بمكة المكرمة', 'slug' => 'concrete-coring-makkah', 'cta' => 'اطلب تخريم كور', 'word' => 'خرسان',
            'svc' => 'فتحات مواسير التكييف، فتحات الصرف والسباكة، فتحات الدكت والشفاط، تمديدات الكهرباء، قص الجدران الخرسانية',
            'q' => ['تحتاج فتحة في جدار خرساني: لماذا لا يكفي الدريل', 'كيف يُحدد مكان الفتحة قبل تشغيل الكور', 'فتحة ماسورة التكييف: القطر والميول الصحيحان', 'تخريم سقف الحمام للصرف: فحوصات قبل البدء', 'أسياخ الحديد داخل الجدار: كيف تُكتشف', 'الكور المائي والكور الجاف: متى يُختار كل واحد', 'تكسير يدوي أم تخريم كور: أثر كل منهما على المبنى', 'فتحات الدكت الكبيرة: كيف تُنفذ على مراحل', 'الأعمدة والجسور: لماذا يُمنع التخريم فيها دون مهندس', 'إغلاق الفتحة حول الماسورة ومنع التسريب', 'تخريم في بيت مسكون: كيف تحمي الأثاث', 'فتحة خاطئة في الخرسانة: هل يمكن معالجتها', 'سماكة الجدار ونوعه: معلومات يحتاجها الفني', 'تخريم خرسانة الأرضيات: ما الذي قد يمر تحتها', 'قص فتحة باب أو نافذة في جدار خرساني', 'ترتيب أعمال التخريم مع السباك وفني التكييف', 'فتحة شفاط الحمام في جدار خارجي: ما الذي يحدد مكانها', 'تمديد ماسورة صرف جديدة في دور سكني: دور الكور', 'تخريم جدار بين محلين: موافقات وترتيبات', 'لماذا يهم قياس سماكة البلاطة قبل العمل', 'فتحات الكاميرات والكابلات في الخرسانة: قطر صغير ودقة', 'ماء التبريد أثناء التخريم: أين يذهب', 'فتحات متجاورة: ما المسافة التي يراعيها الفني', 'أسئلة تطرحها على فني الكور قبل الاتفاق']],
        'move' => ['n' => 'نقل العفش والأثاث', 'page' => 'نقل عفش بمكة المكرمة', 'slug' => 'furniture-moving-makkah', 'cta' => 'اطلب نقل عفش', 'word' => 'أثاث',
            'svc' => 'نقل أثاث الشقق، نقل أثاث الفلل، نقل أثاث المكاتب، فك وتركيب غرف النوم والمطابخ، تغليف الأثاث والزجاج',
            'q' => ['نقل شقة في يوم واحد: كيف يُرتب العمل', 'ماذا تفرز قبل وصول فريق نقل العفش', 'تغليف الأثاث الخشبي: كيف يُحمى من الخدوش', 'فك غرفة النوم وتركيبها: أين تضيع القطع', 'نقل الثلاجة والغسالة: تجهيز يسبق الحركة', 'عفش في دور علوي بلا مصعد: كيف يُخطط النزول', 'تغليف الزجاج والتحف: طبقات الحماية الصحيحة', 'الكنب الكبير لا يمر من الباب: ما الحلول', 'ترقيم الكراتين: طريقة توفر ساعات في البيت الجديد', 'نقل مكتب دون تعطيل العمل: خطة مرحلية', 'المطر والغبار يوم النقل: كيف يُحمى العفش', 'ستائر وثريات ومرايا: ما الذي يُفك أولاً', 'تخزين الأثاث بين بيتين: ماذا تنتبه له', 'سيارة صغيرة أم كبيرة: كيف تُقدّر حجم العفش', 'نقل مطبخ: ما يُفك وما يبقى', 'مواقف السيارة ومدخل العمارة: ترتيب قبل النقل', 'سجاد ومفارش: لف وحماية من الرطوبة', 'فحص الأثاث عند الاستلام: قائمة قصيرة', 'نقل عفش داخل الحي نفسه: هل يحتاج تغليفاً كاملاً', 'أجهزة إلكترونية وشاشات: تغليف ونقل آمن', 'مقتنيات ثمينة ووثائق: لماذا تنقلها بنفسك', 'يوم النقل مع الأطفال: كيف تنظم البيت', 'ترتيب العفش داخل السيارة: لماذا الثقيل أولاً', 'أسئلة تطرحها على شركة نقل العفش قبل الاتفاق']],
    ];
    // سلامة (2027-01-01): المقال ما يعلّمش الناس ينزلوا خزان أو يخلطوا كيماويات أو يخرموا خرسانة، وما يخترعش جرعات ولا كلام سكان
    const SAFE = [
        'tank' => "السلامة أولاً: الدخول إلى الخزان خطر اختناق قد يقتل، والعمل لفريق مجهز فقط. ممنوع تماماً أن تشرح للقارئ كيف ينظف الخزان أو يعقمه أو يدخله بنفسه، أو أن تقول إن ذلك ممكن. اشرح ما يفعله الفريق بصيغة الغائب. ممنوع ذكر أي جرعة أو كمية أو تركيز للكلور أو لأي مادة. لا تقل إن الماء صالح للشرب بعد فحص منزلي.\n",
        'clean' => "السلامة أولاً: لا تقترح خلط أي منظفين معاً، ونبّه أن الكلور لا يُخلط مع الأحماض أو الأمونيا. ممنوع ذكر جرعات أو تركيزات؛ قل: حسب تعليمات العبوة. لا تقترح تنظيف الواجهات أو الأماكن المرتفعة أو فك الأجهزة للقارئ بنفسه.\n",
        'core' => "السلامة أولاً: التخريم والقص عمل فني مختص. ممنوع أن تشرح للقارئ كيف يخرم بنفسه. نبّه أن الأعمدة والجسور لا تُخرم دون مهندس، وأن الكهرباء والمواسير تُكشف قبل العمل.\n",
        'move' => "استخدم كلمتي عفش وأثاث معاً. لا تذكر تأميناً أو تعويضاً أو تخزيناً لدى الشركة أو عدد سيارات أو عمال أو أوناش. نبّه أن رفع القطع الثقيلة للفريق المجهز، وأن العميل يحتفظ بالمقتنيات الثمينة والوثائق معه.\n",
    ];
    /** علي 2027-01-02: كل تخصص مرتين في اليوم = 8 لكل موقع. الموعد رقم i بتاع التخصص i%4. */
    static function slots() { $h = self::me()[1]; $n = []; foreach ($h as $i => $x) { $n[$i] = [$x, array_keys(self::F)[$i % count(self::F)]]; } return $n; }
    /** فلتر مشترك مع محرك المكيفات: سبب الرفض، أو فاضي. */
    static function gate($b) { $b = preg_replace('/[\x{064B}-\x{0652}]/u', '', $b); if ($c = self::claim($b)) { return 'ادعاء: ' . $c; } if (preg_match('/(?:كثير|عدد|بعض) من (?:ال)?سكان|لاحظ (?:ال)?سكان|سكان[^.]{0,30}لاحظوا/u', $b)) { return 'كلام منسوب لسكان'; } return preg_match('/بالبخار/u', $b) ? 'غسيل بالبخار' : ''; }
    /** ادعاء عن الشركة مش ثابت: اتقال في أول مقالتين (12444 و12447) */
    static function claim($b) { return preg_match('/(?<!\p{L})(?:ال)?مجان(?:ي|ية|ا|اً)(?!\p{L})|(?:تحت|ب)\s?إشراف (?:\p{L}+ ){0,2}?مهندس|(?:ال)?ضمانات|نموذج (?:ال)?حجز|تطبيق (?:ال)?(?:هاتف|جوال|مراسلة)|البريد الإلكتروني|(?:معتمدة|معتمد) من (?:شركة )?(?:أكسجين|متقن)/u', preg_replace('/[\x{064B}-\x{0652}]/u', '', $b), $m) ? $m[0] : ''; }
    static function unsafe($b, $k) {
        $b = preg_replace('/[\x{064B}-\x{0652}]/u', '', $b);
        if (preg_match('/ملغ|ملجم|ملليجرام|ملي ?غرام|ppm|جزء (?:في|من) المليون|[0-9٠-٩]+\s?(?:مل|لتر|ملعقة|كوب|جرام|غرام)\s/ui', $b, $m)) { return 'جرعة: ' . $m[0]; }
        if (preg_match('/(?:كثير|عدد|بعض) من (?:ال)?سكان|لاحظ (?:ال)?سكان|سكان[^.]{0,30}لاحظوا/u', $b)) { return 'كلام منسوب لسكان'; }
        if ($k === 'tank' && preg_match('/ابدأ بإفراغ|ارتد (?:قفاز|ال)|(?<!\p{L})(?:انزل|ادخل) (?:إلى|الى|في) الخزان|اشطف الخزان|عقم الخزان|افرك|(?:يمكنك|تستطيع|بإمكانك)[^.،]{0,25}(?:تنظيف|تعقيم|غسل|دخول)/u', $b, $m)) { return 'شرح تنظيف خزان للقارئ: ' . $m[0]; }
        if ($k === 'core' && preg_match('/(?:يمكنك|تستطيع|بإمكانك)[^.،]{0,20}(?:تخريم|التخريم|قص)/u', $b)) { return 'شرح تخريم للقارئ'; }
        return '';
    }
    static function mem($id) {   // بصمة المقال في ذاكرة التشابه، عشان اللي بعده يتقارن بيه
        if (!class_exists('Mutqan_Fp') || get_post_meta($id, '_oxyf_fp', true)) { return; } $p = get_post($id); if (!$p || $p->post_status !== 'publish') { return; }
        $r = Mutqan_Fp::call('add', ['site' => self::me()[2] ? 'mutqan' : 'oxygen', 'url' => (string) get_permalink($id), 'key' => 'field:' . $id, 'text' => $p->post_content, 'at' => $p->post_date_gmt]); if (is_array($r)) { update_post_meta($id, '_oxyf_fp', 1); }
    }
    static function me() { $h = preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)); foreach (self::MAPS as $m) { if ($m[0] === $h) { return $m; } } return null; }
    static function boot() {
        if (!self::me()) { return; }
        add_action('init', function () { if (!wp_next_scheduled(self::CRON)) { wp_schedule_event(time() + 180, 'hourly', self::CRON); } }, 6);
        add_action(self::CRON, [__CLASS__, 'tick']);
        add_shortcode('oxy_field_links', [__CLASS__, 'links']);
        add_filter('oxy_field_status', [__CLASS__, 'o']);
    }
    static function o() { $o = get_option(self::OPT, []); return array_merge(['page' => [], 'n' => [], 'day' => '', 'done' => [], 'log' => [], 'bad' => []], is_array($o) ? $o : []); }
    static function save($o) { $o['log'] = array_slice($o['log'], 0, 120); update_option(self::OPT, $o, false); }
    static function tick($force = false) {
        if (!class_exists('Oxy_Districts') || get_transient('oxy_fields_lock')) { return; } set_transient('oxy_fields_lock', 1, 900);
        try {
            $o = self::o(); $m = self::me(); $d = wp_date('Y-m-d'); $h = (int) wp_date('G'); if ($o['day'] !== $d) { $o['day'] = $d; $o['done'] = []; self::save($o); }
            $ks = array_keys(self::F); foreach (array_merge(array_values($o['page']), get_posts(['post_type' => 'post', 'numberposts' => 5, 'meta_key' => '_oxyf', 'fields' => 'ids'])) as $x) { self::mem((int) $x); }
            $no = array_values(array_filter($ks, function ($k) use ($o) { return empty($o['page'][$k]) || get_post_status($o['page'][$k]) !== 'publish'; }));
            if ($no && !get_transient('oxy_fields_pg')) { set_transient('oxy_fields_pg', 1, 5400); self::page($no[0]); return; }   // صفحات الخدمات الأول، ولو صفحة اترفضت ما توقفش باقي التخصصات
            $due = []; foreach (self::slots() as $i => $x) { if ($h >= $x[0] && empty($o['done']['s' . $i]) && !in_array($x[1], $no, true)) { $due[] = ['s' . $i, $x[1]]; } }   // لو تخصص اترفض، الساعة الجاية بتاخد غيره
            if ($due) { $x = $due[$h % count($due)]; self::article($x[1], $x[0]); }
        } catch (Throwable $e) { $o = self::o(); array_unshift($o['log'], [time(), 'err', mb_substr($e->getMessage(), 0, 160)]); self::save($o); }
        finally { delete_transient('oxy_fields_lock'); }
    }
    static function c($t) { return trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags((string) $t))); }
    static function rules($k, $d = '') {
        $f = self::F[$k];
        return "اكتب بالعربية الفصحى المبسطة المفهومة لأهل مكة. الموضوع: {$f['n']} في مكة المكرمة فقط" . ($d ? "، واذكر حي {$d} داخل النص" : '') . ". لا تذكر جدة ولا أي مدينة أخرى.\nاسم الشركة: " . get_bloginfo('name') . ".\n"
            . "ممنوع: الأسعار والأرقام المالية والنسب، أرقام الهواتف، الوعود الزمنية، الادعاءات (خبرة سنوات، تراخيص، ضمانات، تقييمات)، قصص عملاء حقيقية، اختراع شوارع أو معالم، الحشو وتكرار الكلمات، والحديث عن المكيفات إلا إذا كان صلب الموضوع.\nمطلوب: معلومات فنية صحيحة، وتحذيرات السلامة عند وجود خطر. لا تنسب ملاحظات أو آراء إلى سكان أي حي. لا تقل إن شيئاً مجاني، ولا إن العمل تحت إشراف مهندس، ولا تذكر ضمانات أو نموذج حجز أو تطبيق هاتف أو بريداً إلكترونياً أو رسالة نصية أو موافقات وشهادات؛ الطلب بالاتصال أو الواتساب فقط.\n" . self::SAFE[$k];
    }
    static function ok($a, $title, $min, $k) {
        $b = self::c(($a['lead'] ?? '') . ' ' . wp_json_encode([$a['sections'] ?? [], $a['services'] ?? [], $a['faq'] ?? []], JSON_UNESCAPED_UNICODE)); $w = count(preg_split('/\s+/u', $b, -1, PREG_SPLIT_NO_EMPTY));
        if ($w < $min) { throw new RuntimeException("قصيرة $w"); } if (mb_strpos($title . $b, self::F[$k]['word']) === false) { throw new RuntimeException('بره الموضوع'); }
        if (preg_match('/ريال|ر\.س|[0-9٠-٩]+\s?(%|٪)|(?:\+?966|05)[0-9٠-٩\s-]{8,}|مرخص|ترخيص|ضمان\s+[0-9٠-٩]|سنوات\s+(?:من\s+)?الخبرة|جدة/u', $b)) { throw new RuntimeException('كلام ممنوع'); } if (self::c($a['lead'] ?? '') === '') { throw new RuntimeException('من غير مقدمة'); } $bl = array_filter(array_map(function ($x) { return wp_json_encode($x['bullets'] ?? []); }, (array) ($a['sections'] ?? [])), function ($x) { return strlen($x) > 4; }); if (count($bl) !== count(array_unique($bl))) { throw new RuntimeException('نقاط مكررة بين الأقسام'); } if ($u = self::claim($b)) { throw new RuntimeException('ادعاء: ' . $u); } if ($u = self::unsafe($b, $k)) { throw new RuntimeException('خطر: ' . $u); }
    }
    static function sim($html) { if (!class_exists('Mutqan_Fp')) { throw new RuntimeException('فحص التشابه مش متاح'); } $r = Mutqan_Fp::call('check', ['text' => $html]); if (!is_array($r) || !isset($r['sim'])) { throw new RuntimeException('فحص التشابه ما ردش'); } return (float) $r['sim']; }
    static function li($b) { $b = array_filter(array_map([__CLASS__, 'c'], (array) $b)); return $b ? '<ul><li>' . implode('</li><li>', array_map('esc_html', $b)) . '</li></ul>' : ''; }
    static function body($a, $k, $v, $page) {
        $f = self::F[$k]; $h = '<nav class="oxyd-crumbs"><a href="' . esc_url(home_url('/')) . '">الرئيسية</a>' . ($page ? ' › <a href="' . esc_url(get_permalink($page)) . '">' . esc_html($f['page']) . '</a>' : '') . '</nav><div class="oxyd"><p class="oxyd-lead">' . esc_html(self::c($a['lead'] ?? '')) . '</p>';
        if (!empty($a['services'])) { $h .= '<div class="oxyd-grid">'; foreach ((array) $a['services'] as $s) { $h .= '<div class="oxyd-card"><h3>' . esc_html(self::c($s['name'] ?? '')) . '</h3><p>' . esc_html(self::c($s['p'] ?? '')) . '</p></div>'; } $h .= '</div>'; }
        $S = []; foreach ((array) ($a['sections'] ?? []) as $s) { $S[] = '<h2>' . esc_html(self::c($s['h'] ?? '')) . '</h2><p>' . esc_html(self::c($s['p'] ?? '')) . '</p>' . self::li($s['bullets'] ?? []); }
        if ($v === 1) { $h .= '<ol class="oxyd-steps"><li>' . implode('</li><li>', $S) . '</li></ol>'; } elseif ($v === 2) { $h .= '<div class="oxyd-card">' . implode('</div><div class="oxyd-card">', $S) . '</div>'; } elseif ($v === 3 && $S) { $x = array_shift($S); $h .= '<div class="oxyd-box">' . $x . '</div>' . implode('', $S); } else { $h .= implode('', $S); }
        if ($page) { $h .= '<div class="oxyd-cta"><strong>' . esc_html($f['n'] . ' في مكة') . '</strong><a class="oxyd-btn" href="' . esc_url(get_permalink($page)) . '">' . esc_html($f['cta']) . '</a></div>'; }
        $q = ''; foreach ((array) ($a['faq'] ?? []) as $x) { if (!empty($x['q']) && !empty($x['a'])) { $q .= '<details class="oxyd-q"><summary>' . esc_html(self::c($x['q'])) . '</summary><p>' . esc_html(self::c($x['a'])) . '</p></details>'; } }
        return $h . ($q ? '<h2>أسئلة شائعة</h2>' . $q : '') . '</div>[oxy_field_links k="' . $k . '"]';
    }
    static function page($k) {
        $f = self::F[$k]; $o = self::o();
        if ($p = get_page_by_path($f['slug'])) { $o['page'][$k] = $p->ID; self::save($o); return; }
        $a = Oxy_Districts::ai(self::rules($k) . "هذه الصفحة الرئيسية للخدمة. الخدمات: {$f['svc']}.\nالطول 900 إلى 1200 كلمة، كل خدمة 50 كلمة على الأقل، وكل قسم فقرة من 110 كلمات ثم نقاط: كيف يتم العمل، متى تحتاج الخدمة، السلامة، ماذا تجهز قبل الزيارة.\nأعد JSON فقط: {\"excerpt\":\"وصف 140-155 حرفاً\",\"lead\":\"فقرة افتتاحية من 40 كلمة\",\"services\":[{\"name\":\"\",\"p\":\"\"}],\"sections\":[{\"h\":\"\",\"p\":\"\",\"bullets\":[\"\"]}],\"faq\":[{\"q\":\"\",\"a\":\"\"}]} — 5 خدمات، 4 أقسام، 5 أسئلة.", 5000);
        self::ok($a, $f['page'], 450, $k); $h = self::body($a, $k, 0, 0); if (($s = self::sim($h)) >= self::MAX) { throw new RuntimeException("صفحة $k متشابهة $s"); }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $f['page'], 'post_name' => $f['slug'], 'post_content' => $h, 'post_excerpt' => self::c($a['excerpt'] ?? '')], true); if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
        update_post_meta($id, '_oxyd', ['type' => 'field', 'k' => $k]); $o = self::o(); $o['page'][$k] = $id; array_unshift($o['log'], [time(), 'page', $f['page'], $id, $s]); self::save($o);
    }
    static function article($k, $slot) {
        $f = self::F[$k]; $o = self::o(); $m = self::me(); $n = (int) ($o['n'][$k] ?? 0); $half = count($f['q']) / 2; $lap = intdiv($n, $half);
        if ($lap >= count(self::ANG)) { $o['done'][$slot] = 1; array_unshift($o['log'], [time(), 'end', "مواضيع {$f['n']} خلصت"]); self::save($o); return; }
        $q = $f['q'][($n % $half) * 2 + $m[2]]; $all = array_values(array_diff(Oxy_Districts::districts('mk'), ['المشاعر', 'منى', 'عرفات', 'مزدلفة'])); $d = $all[($n * 7 + $m[2] * 11 + strlen($k)) % count($all)]; $ang = self::ANG[($n + $lap) % 3];
        try {
            $have = array_map('get_the_title', get_posts(['post_type' => 'post', 'numberposts' => 60, 'meta_key' => '_oxyf', 'meta_value' => $k, 'fields' => 'ids'])); $x = Oxy_Titles::field($k, $d, $n, array_filter($have, function ($h) use ($d) { return mb_strpos((string) $h, $d) !== false; }));
            $a = Oxy_Districts::ai(self::rules($k, $d) . ($x ? Oxy_Titles::prompt($x, $d, 'بمكة') . "اجعل قسماً واحداً يجيب عن: «{$q}»، وركز على الحالة: {$ang}." : "موضوع المقالة: «{$q}»، وركز على الحالة: {$ang}.\nالعنوان من 35 إلى 62 حرفاً، صادق وواضح، يبدأ بالمشكلة أو السؤال، وفيه كلمة «مكة» وكلمة «{$f['word']}»، بدون «|» وبدون اسم الشركة.") . "\nالطول 650 إلى 900 كلمة، كل قسم فقرة من 90 إلى 130 كلمة ثم نقاط.\nأعد JSON فقط: {\"title\":\"\",\"excerpt\":\"وصف 140-155 حرفاً\",\"lead\":\"فقرة افتتاحية من 40 كلمة\",\"sections\":[{\"h\":\"\",\"p\":\"\",\"bullets\":[\"\"]}],\"faq\":[{\"q\":\"\",\"a\":\"\"}]} — من 4 إلى 6 أقسام، و3 أسئلة.");
            if ($x) { $a['title'] = $x['t']; } $t = self::c($a['title'] ?? ''); $l = mb_strlen($t); if ($l < 20 || $l > 75 || mb_strpos($t, 'مكة') === false) { throw new RuntimeException("عنوان مش مظبوط: $t"); }
            self::ok($a, $t, 380, $k); global $wpdb; if ($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title=%s AND post_status='publish' LIMIT 1", $t))) { throw new RuntimeException('عنوان مكرر'); }
            $h = self::body($a, $k, ($n + $m[2]) % 4, (int) $o['page'][$k]); if (($s = self::sim($h)) >= self::MAX) { throw new RuntimeException("متشابهة $s"); }
        } catch (Oxy_Dist_Wait $e) { return; }   // الذكاء مشغول: الساعة الجاية
        catch (RuntimeException $e) { $o = self::o(); $o['bad'][$k] = (int) ($o['bad'][$k] ?? 0) + 1; if ($o['bad'][$k] >= 3) { $o['n'][$k] = $n + 1; $o['bad'][$k] = 0; } array_unshift($o['log'], [time(), 'no', $k . ': ' . mb_substr($e->getMessage(), 0, 120)]); self::save($o); return; }
        $c = get_term_by('name', $f['n'] . ' مكة', 'category'); $cid = $c ? (int) $c->term_id : 0; if (!$cid) { $x = wp_insert_term($f['n'] . ' مكة', 'category', ['slug' => $f['slug']]); $cid = is_wp_error($x) ? 0 : (int) $x['term_id']; }
        $id = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => $t, 'post_content' => $h, 'post_excerpt' => self::c($a['excerpt'] ?? ''), 'post_category' => $cid ? [$cid] : []], true); if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
        update_post_meta($id, '_oxyd', ['type' => 'field', 'k' => $k, 'd' => $d]); update_post_meta($id, '_oxyf', $k); update_post_meta($id, '_oxy_district_page', 1);   // تصميمها الخاص، مش قالب المكيفات
        $o = self::o(); $o['n'][$k] = $n + 1; $o['bad'][$k] = 0; $o['done'][$slot] = $id; array_unshift($o['log'], [time(), 'new', $t, $id, $s]); self::save($o);
        if (class_exists('Oxygen_SEO_Engine') && method_exists('Oxygen_SEO_Engine', 'indexnow')) { try { Oxygen_SEO_Engine::indexnow([get_permalink($id)]); } catch (Throwable $e) {} }
        Oxy_Districts::log('new', $id, $t, ['k' => 'field:' . $k, 'c' => 'mk', 'd' => $d]);   // بتتحسب من حصة اليوم
    }
    static function links($at) {
        $k = (string) ($at['k'] ?? ''); if (!isset(self::F[$k])) { return ''; } $out = ''; foreach (get_posts(['post_type' => 'post', 'numberposts' => 8, 'meta_key' => '_oxyf', 'meta_value' => $k, 'exclude' => [get_the_ID()], 'fields' => 'ids']) as $id) { $out .= '<li><a href="' . esc_url(get_permalink($id)) . '">' . esc_html(get_the_title($id)) . '</a></li>'; }
        return $out ? '<aside class="oxyd-links"><h2>' . esc_html('اقرأ أيضاً عن ' . self::F[$k]['n']) . '</h2><ul>' . $out . '</ul></aside>' : '';
    }
}
Oxy_Fields::boot();
