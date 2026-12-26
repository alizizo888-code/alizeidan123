<?php
if (!defined('ABSPATH')) exit;
/**
 * ⏳ عروض أكسجين التشويقية (علي 2026-12-26): «العرض محدود، الحق قبل ما يخلص» من غير تاريخ ولا عدد أيام، عشان الفيديو يفضل صالح طول ما هو منشور.
 * العروض بتتكتب مرة واحدة في «العروض» بتاعة لوحة متقن وتفضل مفتوحة، فالموقع وصفحة الطلب والمساعد الذكي على نفس السعر. لو علي قفل عرض أو غيّر سعره من اللوحة: فيديوهاته القديمة تقف لوحدها.
 * الأسعار من كلام علي: مكيفين بـ100، و5 أو 6 مكيفات بـ200. أي عرض مش أرخص فعلًا من جدول الأسعار الرسمي ما بيتعلنش.
 */
class MWC_Offers {
    const OPT = 'mwc_offers', V = 6;
    const PLAN = [[6, 200], [2, 100], [5, 200]];
    const QW = [2 => 'مكيفين', 3 => 'ثلاث مكيفات', 4 => 'أربع مكيفات', 5 => 'خمس مكيفات', 6 => 'ست مكيفات', 7 => 'سبع مكيفات'];
    const PW = [100 => 'مية ريال', 150 => 'مية وخمسين ريال', 200 => 'ميتين ريال', 300 => 'ثلاثمية ريال'];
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
    /** العروض المفتوحة في اللوحة دلوقتي وأرخص فعلًا من الجدول: [العدد => [السعر، قبل]] */
    static function live() {
        $r = []; if (!class_exists('Mutqan_Store')) return $r;
        foreach (self::PLAN as $x) { try { $d = Mutqan_Store::get_raw('offers', 'auto-offer-' . $x[0]); } catch (Throwable $e) { $d = null; } $p = (int) ($d['price'] ?? 0); $old = (int) self::official($x[0]); if ($d && !empty($d['active']) && $p > 0 && $old > $p) $r[$x[0]] = [$p, $old]; }
        return $r;
    }
    static function key($q, $p, $v) { return 'offer-' . $q . '-' . $p . '-' . $v; }
    /** حكاية عرض واحدة في اليوم، قبل باقي الحكايات: كل يوم عرض مختلف، و6 نسخ لكل عرض */
    static function story() {
        $L = self::live(); if (!$L || !class_exists('MWC_Story')) return []; $o = self::o(); $td = gmdate('Ymd', time() + 10800); $done = (array) (MWC_Story::o()['done'] ?? []);
        $all = []; for ($v = 0; $v < self::V; $v++) foreach ($L as $q => $x) $all[self::key($q, $x[0], $v)] = [$q, $x[0], $x[1], $v];
        $k = (string) $o['key']; if (($o['day'] !== $td && (isset($done[$k]) || !isset($all[$k]))) || !isset($all[$k])) { $k = ''; foreach ($all as $a => $_) if (!isset($done[$a])) { $k = $a; break; } if ($k === '') return []; self::put(['day' => $td, 'key' => $k]); }
        return [$k => self::build(...$all[$k])];
    }
    static function build($q, $p, $old, $v) {
        $qw = self::QW[$q] ?? self::qn($q); $pw = self::PW[$p] ?? $p . ' ريال'; $s = $v + $q;
        $A = [['dirty-split', 'المكيفات كلها غبرة.. والغسيل يخوّف الجيب!'], ['drip-split', 'أجّلت الغسيل.. إلين المكيف صار يعطس!'], ['dirty-split', 'مين غسل مكيفاته هذا الشهر؟ لا تكذب!'], ['dirty-window', 'الفلتر صار سجادة.. لا تدوس عليه!'], ['smell-split', 'ريحة المكيف وصلت قبل الضيوف!'], ['hero-split', 'في سر عندنا.. بس لا تقول لأحد!']][$s % 6];
        $B = ['غسيل ' . $qw . ' سبليت.. ب' . $pw . ' بس!', $qw . '.. ب' . $pw . '! إيوه سمعت صح', 'مفاجأة أكسجين.. ' . $qw . ' ب' . $pw . '!'][$v % 3];
        $C = ['غسيل داخلي وخارجي.. والضمان خمستعشر يوم', 'نجيك لحد عندك.. ونغسلها قدامك', 'الكويل يلمع.. والهوا يرجع زي أول', 'فاتورة وضمان.. وشغل على أصوله'][$v % 4];
        $D = ['العرض محدود.. الحق قبل ما يخلص!', 'المواعيد محدودة.. واللي يسبق يحجز!', 'لا تقول ما دريت.. الحق المفاجأة!', 'لا تخلّي جارك يسبقك!', 'اسأل عن العرض.. قبل ما نقفله!'][$v % 5];
        $E = ['اتصل الحين واسأل عن العرض', 'رنّة وحدة.. واحجز العرض', 'اتصل.. وقل أبغى عرض أكسجين'][($v + $q) % 3];
        $X = ['q' => self::qn($q), 'p' => (string) $p, 'old' => (string) $old, 'hl' => ['الحق قبل ما يخلص', 'المواعيد محدودة', 'الحق المفاجأة'][$v % 3]];
        $T = [['s' => 'hq', 'w' => 'c', 'ar' => $A[1], 'n' => $A[0], 'st' => 'funny, exaggerated, light comedy', 'm' => 'gold', 'tip' => 'اجمع مكيفات البيت في زيارة غسيل وحدة', 'ti' => ['عرض محدود', 'غسيل ' . self::qn($q)], 'pl' => 'عرض محدود'],
              ['s' => 'offer', 'w' => 't', 'ar' => $B, 'st' => 'excited, big announcement', 'of' => $X], ['s' => 'hq', 'w' => 't', 'ar' => $C, 'n' => 'wash-split', 'st' => 'warm, confident expert'],
              ['s' => 'offer', 'w' => 't', 'ar' => $D, 'st' => 'urgent, energetic, playful', 'cd' => 1, 'of' => $X],
              ['s' => 'end', 'w' => 't', 'ar' => $E, 'tags' => '#غسيل_مكيفات  #عروض_مكة  #عروض_جدة', 'of' => ['غسيل ' . self::qn($q) . ' بـ' . $p . ' ريال', 'العرض محدود.. اتصل واسأل عنه']]];
        $cap = '⏳ عرض محدود: غسيل ' . self::qn($q) . ' سبليت بـ' . $p . " ريال بدل {$old}\n🔥 " . trim($D, '!') . "!\n✅ غسيل داخلي وخارجي + ضمان 15 يوم + فاتورة\n📞 اتصل واسأل عن العرض والباقات\n📌 لزيارة وحدة ونفس العنوان، والسعر قبل الضريبة.";
        return ['f' => 'ac-wash', 'sp' => 'hq', 'v' => ['Iapetus', 'Orus'][$v % 2], 'l' => $T, 'cap' => $cap];
    }
    /** عرض علي قفله أو غيّر سعره: فيديوهاته وصوره بتتأرشف (مش بتتمسح) وما تنزلش تاني */
    static function sweep() {
        $L = self::live(); $dead = function ($sk) use ($L) { if (!preg_match('/^offer-(\d+)(?:-(\d+)-\d+)?$/', (string) $sk, $z)) return false; return empty($z[2]) || !isset($L[(int) $z[1]]) || $L[(int) $z[1]][0] !== (int) $z[2]; };
        $all = MWC_Status::metas(); $bad = []; foreach ($all as $k => $m) if (($m['state'] ?? '') !== 'archived' && $dead($m['story'] ?? '')) { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'offer-end'; $bad[$k] = 1; }
        if ($bad) { update_option(MWC_Status::META, $all, false); if (class_exists('MWC_Social')) { $q = get_option(MWC_Social::Q, []); if (is_array($q)) { $c = count($q); $q = array_values(array_filter($q, function ($x) use ($bad) { return !isset($bad[($x['f'] ?? '') . '/' . ($x['n'] ?? '')]); })); if (count($q) !== $c) update_option(MWC_Social::Q, $q, false); } } }
        if (class_exists('MWC_Design')) { $q = MWC_Design::o(MWC_Design::Q); $c = count($q); foreach ($q as $i => $x) if ($dead($x['sk'] ?? '')) unset($q[$i]); if (count($q) !== $c) update_option(MWC_Design::Q, $q, false); }
    }
}
add_action('mwc_tick', ['MWC_Offers', 'tick'], 8);
