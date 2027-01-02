<?php
/**
 * عناوين المقالات الجديدة (علي 2027-01-01): كلمات العميل اللي بيشتري + الحي + المدينة: غسيل/صيانة/تغيير… وأفضل شركة/فني/مهندس.
 * الأسئلة قليلة: نوعين من 12 في كل حي (question, search) بيفضلوا بعنوان سؤال. ملف واحد بيقراه محرك الأحياء (أكسجين ومتقن) و oxy-fields.php.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('Oxy_Titles')) {
final class Oxy_Titles {
    const AC = ['غسيل مكيفات', 'صيانة مكيفات', 'تركيب مكيفات', 'تنظيف مكيفات سبليت', 'إصلاح مكيفات', 'تعبئة فريون مكيفات', 'فك ونقل مكيفات', 'تغيير كمبروسر مكيف', 'صيانة تكييف مركزي', 'غسيل مكيفات شباك', 'تغيير مروحة مكيف', 'صيانة مكيفات سبليت', 'كشف تسريب فريون', 'تغيير لوحة مكيف', 'تمديد مواسير مكيفات'];
    const FIELD = [
        'tank' => ['تنظيف خزانات', 'غسيل خزانات', 'تعقيم خزانات', 'عزل خزانات', 'كشف تسرب خزانات', 'تنظيف خزانات أرضية', 'تنظيف خزانات علوية'],
        'clean' => ['تنظيف شقق', 'تنظيف فلل', 'تنظيف منازل', 'تنظيف كنب وسجاد', 'تنظيف بعد البناء', 'تنظيف مجالس', 'تنظيف مطابخ'],
        'core' => ['تخريم خرسانة بالكور', 'قص خرسانة', 'كور تخريم خرسانة', 'فتحات مكيفات في الخرسانة', 'فتحات دكت في الخرسانة', 'فتحات صرف في الخرسانة', 'تخريم أسقف خرسانة'],
        'move' => ['نقل عفش', 'نقل أثاث', 'فك وتركيب أثاث', 'تغليف أثاث', 'نقل عفش شقق', 'نقل عفش فلل', 'نقل أثاث مكاتب'],
    ];
    const P = ['أفضل شركة {s} {c} في حي {d}', '{s} {c} حي {d} — اطلب الفني الآن', 'أفضل فني {s} {c} في حي {d}', '{s} في حي {d} {c} — احجز موعدك', 'أفضل مهندس {s} {c} في حي {d}', 'شركة {s} {c} حي {d}', 'رقم {s} {c} حي {d} — اتصل الآن'];
    const QUESTIONS = ['question', 'search'];

    static function used($t) { global $wpdb; return (bool) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_status IN ('publish','future','draft') AND post_type IN ('post','page') LIMIT 1", $t)); }
    /** أول عنوان مناسب: خدمة ما اتكتبتش في الحي ده قبل كده، وصياغة بتلف، ومش مستخدم على الموقع. */
    static function pick($S, $d, $in, $seed, $have, $pat = null, $max = 62) {
        $n = count($S); $pat = $pat ?: self::P; $np = count($pat); $seed = abs((int) $seed);
        foreach ([true, false] as $fresh) { for ($i = 0; $i < $n; $i++) { $s = $S[($seed + $i) % $n]; if ($fresh && array_filter($have, function ($h) use ($s) { return mb_strpos((string) $h, $s) !== false; })) { continue; }
            for ($j = 0; $j < $np; $j++) { $t = str_replace(['{s}', '{c}', '{d}'], [$s, $in, $d], $pat[($seed + $i * 3 + $j) % $np]); if (mb_strlen($t) >= 20 && mb_strlen($t) <= $max && !in_array($t, $have, true) && !self::used($t)) { return ['t' => $t, 's' => $s]; } } } }
        return null;
    }
    /** محرك الأحياء. null = النوع ده يفضل سؤال. */
    static function ac($city, $d, $item, $have) {
        if (in_array($item, self::QUESTIONS, true)) { return null; }
        $keys = ['order', 'tip', 'guide', 'problem', 'experts', 'motivate', 'formal', 'compare', 'question2', 'systematic', 'local', 'tip2', 'search2']; $k = array_search($item, $keys, true);
        return self::pick(self::AC, $d, $city === 'mk' ? 'بمكة' : 'بجدة', crc32('t|' . home_url('/') . $city . $d) % 9973 + (int) $k, $have);
    }
    static function field($k, $d, $n, $have) { return $n % 6 === 5 ? null : self::pick(self::FIELD[$k], $d, 'بمكة', $n + crc32(home_url('/')) % 7, $have, array_values(array_filter(self::P, function ($p) { return mb_strpos($p, 'مهندس') === false; })), 70); }
    static function prompt($x, $d, $in) {
        return "العنوان ثابت ولا تغيّره: «{$x['t']}».\nالمقالة كلها عن خدمة «{$x['s']}»: متى يحتاجها العميل، ماذا تشمل، كيف يتم العمل خطوة بخطوة، وكيف يطلبها. اكتبها لعميل يريد أن يطلب الآن: نبرة ترويجية واثقة تشجعه على التواصل، دون ادعاءات أو مقارنة بشركات أخرى. اذكر «{$x['s']} {$in}» و«حي {$d}» في أول جملة، ونوّع الصياغة بعدها.\nطريقة الطلب الحقيقية فقط: اتصال أو واتساب أو زر الطلب في الصفحة أو المساعد الآلي على الخط الساخن. ممنوع ذكر تطبيق للشركة أو نموذج حجز أو بريد إلكتروني أو رسالة نصية أو تقرير مكتوب أو معاينة مجانية أو إشراف مهندس أو ضمان أو مدة تنفيذ بالساعات أو سرعة وصول.\n";
    }
}
}
