<?php
if (!defined('ABSPATH')) exit;
/**
 * ⏳ عروض أكسجين التشويقية (علي 2026-12-26): «العرض محدود، الحق قبل ما يخلص» من غير تاريخ ولا عدد أيام، عشان الفيديو يفضل صالح طول ما هو منشور.
 * العروض بتتكتب مرة واحدة في «العروض» بتاعة لوحة متقن وتفضل مفتوحة، فالموقع وصفحة الطلب والمساعد الذكي على نفس السعر. لو علي قفل عرض أو غيّر سعره من اللوحة: فيديوهاته القديمة تقف لوحدها.
 * الأسعار من كلام علي: مكيفين بـ100، و5 أو 6 مكيفات بـ200. أي عرض مش أرخص فعلًا من جدول الأسعار الرسمي ما بيتعلنش.
 */
class MWC_Offers {
    const OPT = 'mwc_offers', V = 12;
    const PLAN = [[6, 200], [2, 100], [5, 200]];
    const QW = [2 => 'مكيفين', 3 => 'ثلاث مكيفات', 4 => 'أربع مكيفات', 5 => 'خمس مكيفات', 6 => 'ست مكيفات', 7 => 'سبع مكيفات'];
    const PW = [100 => 'مية ريال', 150 => 'مية وخمسين ريال', 200 => 'ميتين ريال', 120 => 'مية وعشرين ريال', 130 => 'مية وثلاثين ريال', 170 => 'مية وسبعين ريال', 180 => 'مية وثمانين ريال', 220 => 'ميتين وعشرين ريال', 230 => 'ميتين وثلاثين ريال', 240 => 'ميتين وأربعين ريال', 250 => 'ميتين وخمسين ريال', 260 => 'ميتين وستين ريال', 270 => 'ميتين وسبعين ريال', 280 => 'ميتين وثمانين ريال', 290 => 'ميتين وتسعين ريال', 300 => 'ثلاثمية ريال'];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['made' => 0, 'day' => '', 'key' => '', 'i' => 0], is_array($o) ? $o : []); }
    static function put($b) { $o = array_merge(self::o(), $b); update_option(self::OPT, $o, false); return $o; }
    static function sys() { return ['kind' => 'user', 'role' => 'owner', 'id' => 'system', 'powers' => ['read', 'write', 'manage']]; }
    /** السعر الرسمي لغسيل عدد من السبليت، من جدول علي */
    static function official($q) {
        if (!class_exists('Mutqan_Store')) return 0; $r = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
        if ($q <= 3) return (float) ($r['split' . $q] ?? 0);
        return class_exists('Mutqan_PriceCenter') ? (float) (Mutqan_PriceCenter::wash_split($q, true, $r) ?? 0) : 0;
    }
    static function qn($q) { return $q === 2 ? 'مكيفين' : $q . ' مكيفات'; }
    static function tick() {
        if (!class_exists('Mutqan_Store') || !class_exists('MWC_Status')) return;
        if (empty(self::o()['made'])) {   // مرة واحدة: بعدها اللوحة هي المرجع
            try {
                if (Mutqan_Store::get_raw('offers', 'auto-offer')) Mutqan_Store::delete('offers', 'auto-offer', self::sys());   // النسخة الأولى اللي كانت بتاريخ
                foreach (self::PLAN as $i => $x) { [$q, $p] = $x; $old = self::official($q); if ($old <= $p) continue;
                    Mutqan_Store::upsert('offers', ['title' => 'عرض محدود: غسيل ' . self::qn($q) . ' سبليت', 'acMode' => 'wash', 'acType' => 'سبليت', 'qty' => $q, 'price' => $p, 'oldPrice' => $old, 'badge' => 'الحق قبل ما يخلص ⏳', 'warranty' => '15 يوم', 'active' => true, 'sort' => $i, 'specialtyId' => 'ac',
                        'terms' => 'غسيل داخلي وخارجي.. ' . self::qn($q) . ' سبليت في زيارة واحدة لنفس العنوان. السعر قبل الضريبة. العرض محدود.', 'days' => 0, 'startAt' => '', 'renew' => false, 'kind' => 'price', 'extras' => [], 'image' => ''], 'auto-offer-' . $q, ['groupId' => 'main', 'writableBy' => 'admins'], self::sys()); }
                delete_transient('mq_hub_cfg'); update_option(self::OPT, ['made' => time()], false); if (class_exists('MWC_Design')) MWC_Design::logx('⏳ العروض المحدودة اتفتحت في لوحة متقن من غير تاريخ نهاية');
            } catch (Throwable $e) { if (class_exists('MWC_Design')) MWC_Design::logx('⚠️ العروض ما اتسجلتش في اللوحة: ' . mb_substr($e->getMessage(), 0, 120)); return; }
        }
        self::sweep();
    }
    /**
     * كل عروض غسيل السبليت المفتوحة في اللوحة دلوقتي (علي 2026-12-29): أي عرض يفتحه أو يقفله أو يغيّر سعره بيتقري من اللوحة لوحده.
     * اللي ليه عدد أيام ما بيتعملوش فيديو، عشان الفيديو يفضل صالح. المفتاح «5i» = 5 مكيفات داخلي فقط، و«5f» = داخلي وخارجي.
     */
    static function live() {
        static $r = null; if ($r !== null) return $r; $r = []; global $wpdb;
        foreach ((array) $wpdb->get_col("SELECT data FROM {$wpdb->prefix}mutqan_docs WHERE coll = 'offers' LIMIT 60") as $j) {
            $d = json_decode((string) $j, true); if (!is_array($d) || empty($d['active']) || ($d['acMode'] ?? '') !== 'wash' || trim((string) ($d['acType'] ?? '')) !== 'سبليت' || (int) ($d['days'] ?? 0) > 0 || ($d['kind'] ?? 'price') !== 'price') continue;
            $q = (int) ($d['qty'] ?? 0); $p = (int) ($d['price'] ?? 0); $old = (int) ($d['oldPrice'] ?? 0); if (!isset(self::QW[$q], self::PW[$p]) || $old <= $p) continue;
            $k = $q . (mb_strpos((string) $d['title'] . (string) ($d['terms'] ?? ''), 'فقط') !== false ? 'i' : 'f'); if (!isset($r[$k]) || $p < $r[$k][0]) $r[$k] = [$p, $old];
        }
        ksort($r, SORT_STRING); return $r;
    }
    static function key($q, $p, $v) { return 'offer-' . $q . '-' . $p . '-' . $v; }
    /** حكايتين عرض في اليوم (الصبح والعصر)، قبل باقي الحكايات: كل مرة عرض مختلف، و12 نسخة لكل عرض */
    static function story() {
        $L = self::live(); if (!$L || !class_exists('MWC_Story')) return []; $o = self::o(); $t = time() + 10800; $td = gmdate('Ymd', $t) . ((int) gmdate('G', $t) >= 15 ? 'b' : 'a'); $done = (array) (MWC_Story::o()['done'] ?? []);
        $all = []; for ($v = 0; $v < self::V; $v++) foreach ($L as $q => $x) $all[self::key($q, $x[0], $v)] = [$q, $x[0], $x[1], $v];
        $k = (string) $o['key']; if (($o['day'] !== $td && (isset($done[$k]) || !isset($all[$k]))) || !isset($all[$k])) { $k = ''; foreach ($all as $a => $_) if (!isset($done[$a])) { $k = $a; break; } if ($k === '') return []; self::put(['day' => $td, 'key' => $k]); }
        return [$k => self::build(...$all[$k])];
    }
    const HOOK = [['dirty-split', 'المكيفات كلها غبرة.. والغسيل يخوّف الجيب!'], ['drip-split', 'أجّلت الغسيل.. إلين المكيف صار يعطس!'], ['dirty-split', 'مين غسل مكيفاته هذا الشهر؟ لا تكذب!'], ['dirty-window', 'الفلتر صار سجادة.. لا تدوس عليه!'], ['smell-split', 'ريحة المكيف وصلت قبل الضيوف!'], ['hero-split', 'في سر عندنا.. بس لا تقول لأحد!'],
        ['dirty-split', 'مكيفك يقول: آخر مرة استحميت متى؟'], ['scan-split', 'لا تغسل مكيف واحد.. قبل ما تسمع هذا!'], ['hero-split', 'أم البيت قالت: المكيفات اليوم يعني اليوم!'], ['smell-split', 'حطيت بخور.. والمكيف غلب البخور!'], ['dirty-split', 'هوا المكيف صار طعمه تراب؟'], ['drip-split', 'الغبار ساكن في مكيفك.. ومن غير إيجار!'], ['hero-split', 'ثلاث أشياء ما تنتظر: القهوة والضيف وهذا العرض!']];
    static function build($k, $p, $old, $v) {
        $k = (string) $k; $q = (int) $k; $in = substr($k, -1) === 'i'; $qw = self::QW[$q]; $pw = self::PW[$p]; $s = $v + $q + ($in ? 0 : 5); $kind = $in ? 'داخلي فقط' : 'داخلي وخارجي';
        $A = self::HOOK[$s % count(self::HOOK)];
        $B = ['غسيل ' . $qw . ' سبليت.. ب' . $pw . ' بس!', $qw . '.. ب' . $pw . '! إيوه سمعت صح', 'مفاجأة أكسجين.. ' . $qw . ' ب' . $pw . '!', 'احسبها معايا.. ' . $qw . ' ب' . $pw . '!'][$v % 4];
        $C = $in ? ['غسيل الوحدة الداخلية.. والضمان خمستعشر يوم', 'الوحدات الداخلية كلها.. ونغسلها قدامك', 'الفلتر والكويل والحوض.. للوحدة الداخلية', 'السعر للداخلية فقط.. وفاتورة وضمان']
                  : ['غسيل داخلي وخارجي.. والضمان خمستعشر يوم', 'من جوّا ومن برا.. ونغسلها قدامك', 'الداخلية والخارجية.. والكويل يلمع', 'فاتورة وضمان.. داخلي وخارجي']; $C = $C[$v % 4];
        $D = ['العرض محدود.. الحق قبل ما يخلص!', 'المواعيد محدودة.. واللي يسبق يحجز!', 'لا تقول ما دريت.. الحق المفاجأة!', 'لا تخلّي جارك يسبقك!', 'اسأل عن العرض.. قبل ما نقفله!'][$v % 5];
        $E = ['اتصل الحين واسأل عن العرض', 'رنّة وحدة.. واحجز العرض', 'اتصل.. وقل أبغى عرض أكسجين'][($v + $q) % 3];
        $X = ['q' => self::qn($q), 'p' => (string) $p, 'old' => (string) $old, 'sub' => $kind . ' • ضمان 15 يوم • السعر قبل الضريبة', 'hl' => ['الحق قبل ما يخلص', 'المواعيد محدودة', 'الحق المفاجأة'][$v % 3]];
        $M = [null, ['wash-split', 'كل المكيفات في زيارة وحدة.. ونفس العنوان'], ['cool-split', 'والهوا يرجع نظيف وبارد'], ['open-split', 'نشيل الغبار من جوّا.. مو مسحة من برا!']][$v % 4];   // لقطة زيادة بتتغيّر
        $T = [['s' => 'hq', 'w' => 'c', 'ar' => $A[1], 'n' => $A[0], 'st' => 'funny, exaggerated, light comedy', 'm' => ['gold', 'pulse', 'fire'][$v % 3], 'tip' => 'اجمع مكيفات البيت في زيارة غسيل وحدة', 'ti' => ['عرض محدود', 'غسيل ' . self::qn($q)], 'pl' => 'عرض محدود'],
              ['s' => 'offer', 'w' => 't', 'ar' => $B, 'st' => 'excited, big announcement', 'of' => $X], ['s' => 'hq', 'w' => 't', 'ar' => $C, 'n' => 'wash-split', 'st' => 'warm, confident expert']];
        if ($M) $T[] = ['s' => 'hq', 'w' => 't', 'ar' => $M[1], 'n' => $M[0], 'st' => 'confident, friendly expert'];
        $T[] = ['s' => 'offer', 'w' => 't', 'ar' => $D, 'st' => 'urgent, energetic, playful', 'cd' => 1, 'of' => $X];
        $T[] = ['s' => 'end', 'w' => 't', 'ar' => $E, 'tags' => '#غسيل_مكيفات  #عروض_مكة  #عروض_جدة', 'of' => ['غسيل ' . self::qn($q) . ' بـ' . $p . ' ريال', 'العرض محدود.. اتصل واسأل عنه']];
        $cap = '⏳ عرض محدود: غسيل ' . self::qn($q) . ' سبليت (' . $kind . ') بـ' . $p . " ريال بدل {$old}\n🔥 " . trim($D, '!') . "!\n✅ غسيل " . $kind . " + ضمان 15 يوم + فاتورة\n📞 اتصل واسأل عن العرض والباقات\n📌 لزيارة وحدة ونفس العنوان، والسعر قبل الضريبة.";
        return ['f' => 'ac-wash', 'sp' => 'hq', 'v' => ['Iapetus', 'Orus', 'Fenrir'][$v % 3], 'l' => $T, 'cap' => $cap, 'kw' => 'غسيل مكيفات سبليت', 'hk' => rtrim($A[1], '!') . '!', 'q' => 'عروض غسيل مكيفات'];
    }
    /** عرض علي قفله أو غيّر سعره: فيديوهاته وصوره بتتأرشف (مش بتتمسح) وما تنزلش تاني */
    static function sweep() {
        $L = self::live(); $dead = function ($sk) use ($L) { if (!preg_match('/^offer-(\d+[if]?)(?:-(\d+)-\d+)?$/', (string) $sk, $z)) return false; return empty($z[2]) || !isset($L[$z[1]]) || $L[$z[1]][0] !== (int) $z[2]; };
        $all = MWC_Status::metas(); $bad = []; foreach ($all as $k => $m) if (($m['state'] ?? '') !== 'archived' && $dead($m['story'] ?? '')) { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'offer-end'; $bad[$k] = 1; }
        if ($bad) { update_option(MWC_Status::META, $all, false); if (class_exists('MWC_Social')) { $q = get_option(MWC_Social::Q, []); if (is_array($q)) { $c = count($q); $q = array_values(array_filter($q, function ($x) use ($bad) { return !isset($bad[($x['f'] ?? '') . '/' . ($x['n'] ?? '')]); })); if (count($q) !== $c) update_option(MWC_Social::Q, $q, false); } } }
        if (class_exists('MWC_Design')) { $q = MWC_Design::o(MWC_Design::Q); $c = count($q); foreach ($q as $i => $x) if ($dead($x['sk'] ?? '')) unset($q[$i]); if (count($q) !== $c) update_option(MWC_Design::Q, $q, false); }
    }
}
add_action('mwc_tick', ['MWC_Offers', 'tick'], 8);
