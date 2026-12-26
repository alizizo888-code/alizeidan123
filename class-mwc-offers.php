<?php
if (!defined('ABSPATH')) exit;
/**
 * ⏳ عروض أكسجين المحدودة (علي 2026-12-26): عرض غسيل واحد كل مرة، 3 أيام وبعدين بيقفل بجد، ويوم راحة، وبعده عرض تاني.
 * العرض بيتكتب في «العروض» بتاعة لوحة متقن، فالموقع وصفحة الطلب والمساعد الذكي بيشتغلوا على نفس السعر. لو علي وقفه من اللوحة بيفضل واقف.
 * الأسعار من كلام علي: مكيفين بـ100، و5 أو 6 مكيفات بـ200. أي عرض مش أرخص فعلًا من جدول الأسعار الرسمي بيتخطى لوحده.
 */
class MWC_Offers {
    const OPT = 'mwc_offers', DOC = 'auto-offer', DAYS = 3, REST = 1;
    const PLAN = [[6, 200], [2, 100], [5, 200]];
    const QW = [2 => 'مكيفين', 3 => 'ثلاث مكيفات', 4 => 'أربع مكيفات', 5 => 'خمس مكيفات', 6 => 'ست مكيفات', 7 => 'سبع مكيفات'];
    const PW = [100 => 'مية ريال', 150 => 'مية وخمسين ريال', 200 => 'ميتين ريال', 300 => 'ثلاثمية ريال'];
    const DW = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    const MN = [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['on' => 1, 'i' => 0, 's' => 0, 'e' => 0, 'q' => 0, 'p' => 0, 'old' => 0, 'st' => ''], is_array($o) ? $o : []); }
    static function put($b) { $o = array_merge(self::o(), $b); update_option(self::OPT, $o, false); return $o; }
    static function sys() { return ['kind' => 'user', 'role' => 'owner', 'id' => 'system', 'powers' => ['read', 'write', 'manage']]; }
    /** السعر الرسمي لغسيل عدد من السبليت، من جدول علي */
    static function official($q) {
        if (!class_exists('Mutqan_Store')) return 0; $r = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
        if ($q <= 3) return (float) ($r['split' . $q] ?? 0);
        return class_exists('Mutqan_PriceCenter') ? (float) (Mutqan_PriceCenter::wash_split($q, true, $r) ?? 0) : 0;
    }
    static function day($t) { $t += 10800; return self::DW[(int) gmdate('w', $t)] . ' ' . (int) gmdate('j', $t) . ' ' . self::MN[(int) gmdate('n', $t)]; }
    static function qn($q) { return $q === 2 ? 'مكيفين' : $q . ' مكيفات'; }
    static function tick() {
        if (!class_exists('Mutqan_Store') || !class_exists('MWC_Status')) return; $o = self::o(); $now = time();
        self::sweep();
        $d = null; try { $d = Mutqan_Store::get_raw('offers', self::DOC); } catch (Throwable $e) { return; }   // علي وقف العرض من اللوحة = النظام كله يقف، ولو شغّله تاني يرجع
        if ($o['st'] === 'on' && $now < $o['e'] && !empty($o['on']) && empty($d['active'])) { self::put(['on' => 0]); if (class_exists('MWC_Design')) MWC_Design::logx('⏸️ العروض الأوتوماتيك وقفت من لوحة متقن'); return; }
        if (empty($o['on']) && !empty($d['active'])) $o = self::put(['on' => 1]);
        if ($o['e'] && $now >= $o['e'] && $o['st'] === 'on') { self::shut(); $o = self::put(['st' => 'rest']); }
        if (empty($o['on']) || ($o['e'] && $now < $o['e'] + self::REST * 86400)) return;
        for ($k = 0; $k < count(self::PLAN); $k++) {
            $i = ((int) $o['i'] + $k) % count(self::PLAN); [$q, $p] = self::PLAN[$i]; $old = self::official($q); if ($old <= $p) continue;   // مفيش خصم وهمي
            $end = (intdiv($now + 10800, 86400) + self::DAYS) * 86400 - 10800;   // نص الليل بتوقيت مكة
            $d = ['title' => 'عرض محدود: غسيل ' . self::qn($q) . ' سبليت', 'acMode' => 'wash', 'acType' => 'سبليت', 'qty' => $q, 'price' => $p, 'oldPrice' => $old, 'badge' => 'ينتهي ' . self::day($end - 60) . ' ⏳', 'warranty' => '15 يوم', 'active' => true, 'sort' => 0, 'specialtyId' => 'ac',
                  'terms' => 'غسيل داخلي وخارجي لـ' . self::qn($q) . ' سبليت في زيارة واحدة لنفس العنوان. السعر قبل الضريبة. العرض ساري لنهاية يوم ' . self::day($end - 60) . '.', 'days' => self::DAYS, 'startAt' => gmdate('Y-m-d\TH:i:s\Z', $end - self::DAYS * 86400), 'renew' => false, 'kind' => 'price', 'extras' => [], 'image' => ''];
            try { Mutqan_Store::upsert('offers', $d, self::DOC, ['groupId' => 'main', 'writableBy' => 'admins'], self::sys()); delete_transient('mq_hub_cfg'); }
            catch (Throwable $e) { if (class_exists('MWC_Design')) MWC_Design::logx('⚠️ العرض ما اتسجلش في اللوحة: ' . mb_substr($e->getMessage(), 0, 120)); self::put(['e' => $now - self::REST * 86400 + 3600]); return; }   // من غير تسجيل في اللوحة = مفيش إعلان
            self::put(['i' => $i + 1, 's' => $now, 'e' => $end, 'q' => $q, 'p' => $p, 'old' => $old, 'st' => 'on']);
            if (class_exists('MWC_Design')) MWC_Design::logx('⏳ عرض جديد: غسيل ' . self::qn($q) . ' بـ' . $p . ' بدل ' . (int) $old . ' لحد ' . self::day($end - 60)); return;
        }
    }
    static function shut() { try { if (Mutqan_Store::get_raw('offers', self::DOC)) Mutqan_Store::update('offers', self::DOC, ['active' => false], self::sys()); delete_transient('mq_hub_cfg'); } catch (Throwable $e) {} }
    /** العرض الشغال فعلًا: وقته ساري ولسه مفتوح في لوحة متقن وبنفس السعر */
    static function live() {
        static $r = false; if ($r !== false) return $r; $o = self::o(); if ($o['st'] !== 'on' || time() >= $o['e'] || !class_exists('Mutqan_Store')) return $r = null;
        try { $d = Mutqan_Store::get_raw('offers', self::DOC); } catch (Throwable $e) { $d = null; }
        return $r = ($d && !empty($d['active']) && (float) ($d['price'] ?? 0) === (float) $o['p'] && (int) ($d['qty'] ?? 0) === (int) $o['q']) ? $o : null;
    }
    /** حكاية اليوم للعرض: بتتسجل قبل أي حكاية تانية. آخر ساعتين في النهار ما فيش وقت تنزل فيهم */
    static function story() {
        $o = self::live(); if (!$o) return []; $h = (int) gmdate('G', time() + 10800); if ($h >= 21) return []; $today = gmdate('Ymd', time() + 10800); $left = (int) ceil(($o['e'] - time()) / 86400); $q = (int) $o['q']; $p = (int) $o['p']; $old = (int) $o['old'];
        $qw = self::QW[$q] ?? self::qn($q); $pw = self::PW[$p] ?? $p . ' ريال'; $dn = self::DW[(int) gmdate('w', $o['e'] - 60 + 10800)]; $v = (int) (strtotime(substr($today, 0, 4) . '-' . substr($today, 4, 2) . '-' . substr($today, 6)) / 86400);
        $A = [['dirty-split', 'المكيفات كلها غبرة.. والغسيل يخوّف الجيب!'], ['drip-split', 'أجّلت الغسيل.. إلين المكيف صار يعطس!'], ['dirty-split', 'مين غسل مكيفاته هذا الشهر؟ لا تكذب!'], ['dirty-window', 'الفلتر صار سجادة.. لا تدوس عليه!']][$v % 4];
        $B = ['غسيل ' . $qw . ' سبليت.. ب' . $pw . ' بس!', 'اليوم عندنا ' . $qw . '.. ب' . $pw . '!'][$v % 2];
        $C = ['غسيل داخلي وخارجي.. والضمان خمستعشر يوم', 'نغسلها قدامك.. ومعاها ضمان خمستعشر يوم', 'الكويل يلمع.. والهوا يرجع زي أول'][$v % 3];
        $D = $left <= 1 ? ['اليوم آخر يوم.. الحق قبل ما يقفل!', 'العرض يقفل الليلة.. لا تقول ما قلت لكم!'][$v % 2] : ['العرض محدود.. ويقفل يوم ' . $dn . '!', 'العدّاد شغال.. وآخر يوم ' . $dn . '!'][$v % 2];
        $X = ['q' => self::qn($q), 'p' => (string) $p, 'old' => (string) $old, 'ends' => (int) $o['e'], 'day' => self::day($o['e'] - 60), 'last' => $left <= 1 ? 1 : 0];
        $L = [['s' => 'hq', 'w' => 'c', 'ar' => $A[1], 'n' => $A[0], 'st' => 'funny, exaggerated, light comedy', 'm' => 'gold', 'tip' => 'اجمع مكيفات البيت في زيارة غسيل وحدة', 'ti' => ['عرض محدود', 'غسيل ' . self::qn($q)], 'pl' => 'عرض محدود'],
              ['s' => 'offer', 'w' => 't', 'ar' => $B, 'st' => 'excited, big announcement', 'of' => $X], ['s' => 'hq', 'w' => 't', 'ar' => $C, 'n' => 'wash-split', 'st' => 'warm, confident expert'],
              ['s' => 'offer', 'w' => 't', 'ar' => $D, 'st' => 'urgent, energetic', 'cd' => 1, 'of' => $X],
              ['s' => 'end', 'w' => 't', 'ar' => ['اتصل الحين واحجز دورك', 'رنّة وحدة.. واحجز العرض', 'اتصل.. وقل أبغى العرض'][$v % 3], 'tags' => '#غسيل_مكيفات  #عروض_مكة  #عروض_جدة', 'of' => ['غسيل ' . self::qn($q) . ' بـ' . $p . ' ريال', 'العرض ينتهي ' . self::day($o['e'] - 60)]]];
        $cap = '⏳ عرض محدود: غسيل ' . self::qn($q) . ' سبليت بـ' . $p . " ريال بدل {$old}\n" . ($left <= 1 ? '🔥 اليوم آخر يوم! الحق قبل نهاية العرض' : '⏰ الحق قبل نهاية العرض: ينتهي ' . self::day($o['e'] - 60)) . "\n✅ غسيل داخلي وخارجي + ضمان 15 يوم\n📌 لزيارة وحدة ونفس العنوان، والسعر قبل الضريبة.";
        return ['offer-' . $today => ['f' => 'ac-wash', 'sp' => 'hq', 'v' => ['Iapetus', 'Orus'][$v % 2], 'l' => $L, 'cap' => $cap]];
    }
    /** فيديو أو صورة عرض عدّى يومها: بتتأرشف (مش بتتمسح) عشان ما ينزلش عرض خلص */
    static function sweep() {
        $o = self::o(); $live = self::live(); $td = gmdate('Ymd', time() + 10800); $all = MWC_Status::metas(); $n = 0; $bad = [];
        foreach ($all as $k => $m) if (preg_match('/^offer-(\d{8})$/', (string) ($m['story'] ?? ''), $z) && ($m['state'] ?? '') !== 'archived' && (!$live || $z[1] !== $td)) { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'offer-end'; $bad[$k] = 1; $n++; }
        if ($n) { update_option(MWC_Status::META, $all, false); if (class_exists('MWC_Social')) { $q = get_option(MWC_Social::Q, []); if (is_array($q)) { $c = count($q); $q = array_filter($q, function ($x) use ($bad) { return !isset($bad[($x['f'] ?? '') . '/' . ($x['n'] ?? '')]); }); if (count($q) !== $c) update_option(MWC_Social::Q, $q, false); } } }
        if (class_exists('MWC_Design')) { $q = MWC_Design::o(MWC_Design::Q); $c = count($q); foreach ($q as $i => $x) if (preg_match('/^offer-(\d{8})$/', (string) ($x['sk'] ?? ''), $z) && (!$live || $z[1] !== $td)) unset($q[$i]); if (count($q) !== $c) update_option(MWC_Design::Q, $q, false); }
    }
}
add_action('mwc_tick', ['MWC_Offers', 'tick'], 8);
