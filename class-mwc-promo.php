<?php
/**
 * 📢 ترويج مكة الأسبوعي (علي 2026-12-22، 1.19.0): كل عميل في مكة رسالة واحدة في الأسبوع (صورة + نص)،
 * والفنادق والمطاعم رسالتين (تكييف / غرف تبريد). من كل الأرقام المتصلة ما عدا 0536554731 و0549423050.
 * بيبني دفعة يومية فوق «الحملات» الموجودة (كل يوم 9 الصبح – 8 بالليل) من غير ما يعدّل ملفات المركز.
 */
if (!defined('ABSPATH')) exit;
class MWC_Promo {
    const CFG = 'mwc_promo'; const TAG = 'ترويج مكة'; const CITY = 'مكة';
    const SKIP = ['536554731', '549423050'];           // أرقام مستثناة من الإرسال (آخر 9)
    const WEEK = 7; const GAP = 3; const ROUNDS = 4;   // أسبوع لنفس النوع، 3 أيام بين النوعين، وبعد 4 رسايل من غير رد بنقف عن العميل

    static function cfg() { $c = get_option(self::CFG, []); return array_merge(['on' => 1, 'start' => '2026-12-22', 'day' => '', 'runs' => 0, 'max' => 40, 'note' => '', 'yes' => 0, 'no' => 0], is_array($c) ? $c : []); }
    static function put($b) { $c = array_merge(self::cfg(), $b); update_option(self::CFG, $c, false); return $c; }
    /** تدريج: 20 لكل رقم أول 3 أيام، 30 بعدها، وبعدين الحد */
    static function cap($runs, $max) { return min($max, $runs < 3 ? 20 : ($runs < 6 ? 30 : 40)); }

    /** نوع النشاط من تصنيف خرائط جوجل → [القطاع، الأنواع اللي تتبعتله] */
    static function seg($cat, $name = '') {
        $r = self::seg0($cat);   // التصنيف مش واضح والاسم بيقول إنها منشأة → شركات (عشان ما نفوّتش مصنع أو إعاشة متسجلين «متجر»)
        if ($r[0] === 'biz' && !preg_match('/سكني|منازل|منزلي|شاليه|فيلا|فلل/u', (string) $cat) && preg_match('/مصنع|مصانع|إعاشة|اعاشة|تموين|مستشفى|فندق|مستودع|شركة|حكوم|أمانة|بلدية|وزارة|هيئة/u', (string) $name)) return ['org', ['ac', 'cold']];
        return $r;
    }
    static function seg0($cat) {
        $c = (string) $cat;
        if ($c === '' || preg_match('/تكييف|تبريد|تدفئة|إصلاح|تصليح|صيانة|قطع غيار الأجهزة|التخزين البارد|كهربائي|سباكة|عميل واتساب|مسجد|طبيب|متحف|تاريخي/u', $c)) return [null, []];   // منافسين أو ملهمش لازمة
        if (preg_match('/سكني|منازل|منزلي|شاليه|فيلا|فلل/u', $c)) return ['home', ['ac']];   // بيوت: ممنوع غرف التبريد والتجميد (علي 2026-12-22)
        if (preg_match('/فندق|فندقية|مخدومة|منتجع|هوستيل|سكن ذو خدمات/u', $c)) return ['hotel', ['ac', 'cold']];
        if (preg_match('/مطعم|كافيه|مقهى|بوفيه|المأكولات|إعاشة|اعاشة|تموين|تقديم طعام|مطبخ/u', $c)) return ['food', ['ac', 'cold']];
        if (preg_match('/مخبز|حلويات|الحلويات|فطائر|معجنات|المعجنات|ملحمة|لحوم|اللحوم|جزارة|سوبر|سوپر|بقالة|سوق ضخمة|أسماك|الدواجن|بوظة|شيكولاتة|مجمدة|المجمّدة|غذائية|الغذائية|فواكه|خضار|خضروات|الماشية/u', $c)) return ['shop', ['cold']];
        if (preg_match('/مستشفى|مصنع|مستودع|مَسبك|مؤسسة$|قاعة|شركة|الشركات|حكوم|بلدية|وزارة|أمانة|هيئة|مركز تسوق/u', $c)) return ['org', ['ac', 'cold']];   // منشآت كبيرة: التبريد والتجميد ليهم (علي 2026-12-22)
        if (preg_match('/مستشفى|طبي|عياد|عِياد|مستوصف|جراحة|مدرسة|المدرسة|المدارس|المرحلة|تعليم|رياض أطفال|حضانة|حكوم|بلدية|وزارة|مؤسسة|مصنع|مستودع|مَسبك|قاعة|مركز تسوق|مجمع|مكتب الشركات|مركز/u', $c)) return ['org', ['ac']];
        return ['biz', ['ac']];
    }

    const IMG = ['hotel' => ['hotel-5', 'hotel-6'], 'food' => ['food-5', 'food-6'], 'org' => ['org-5', 'org-6'], 'biz' => ['biz-7', 'biz-8'], 'home' => ['biz-5', 'biz-6'], 'shop' => ['shop-5', 'shop-6'], 'cold' => ['cold-1', 'cold-2']];
    const HI = "{السلام عليكم ورحمة الله 🌷|حياكم الله 🌷|السلام عليكم، أسعد الله أوقاتكم 🌷}\n{إدارة|فريق} {name}\n\n";
    const END = "\n\n🌐 احجزوا من متقن:\nhttps://mutqan.oxygen11.com\n\n%s\n\n❓ *{يهمكم العرض؟|هل العرض يناسبكم؟}*\n1️⃣ أرسلوا *1* — يهمني، تواصلوا معي\n2️⃣ أرسلوا *2* — ما يهمني، ونوقف مراسلتكم احترامًا لرغبتكم 🙏";
    /** وجهة الكلام (علي 2026-12-22) — غرف التبريد ما تطلعش للمحلات والبيوت */
    const LEAD = ['ac' => "🔧🧼 *صيانة وإصلاح وغسيل جميع أنواع المكيفات بمكة المكرمة*\n\n", 'all' => "🔧🧼 *صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة*\n\n"];
    const BODY = [
        'hotel' => ["❄️ نزيلكم أول ما يدخل الغرفة يحس بالمكيف!\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ أسعار خاصة للكميات وعدد الغرف\n🎁 فحص مجاني لحد مكيفين\n🛡️ ضمان على الشغل\n\n💡 نصيحة: غسيل فلاتر الغرف كل أسبوعين يقلل الشكاوى ويوفّر الكهرباء.",
                    "🏨 غرف باردة = نزلاء مرتاحين 😍\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ عرض خاص للفنادق حسب عدد المكيفات\n🎁 نبدأ بفحص مجاني لحد مكيفين\n\nℹ️ معلومة: المكيف المتسخ يسحب كهرباء أكثر ويبرّد أقل."],
        'food' => ["😋 الأكل لذيذ… والجو لازم يكون أبرد! ❄️\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ أسعار خاصة لو عندكم أكثر من مكيف أو فرع\n🎁 فحص مجاني لحد مكيفين\n🛡️ ضمان على الشغل\n\n💡 نصيحة: دهون المطبخ تسد فلتر المكيف بسرعة، نظفوه كل أسبوعين.",
                   "☕ زباينكم يطولون القعدة لما الجو بارد ونظيف 😍\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ عرض خاص للمطاعم والمقاهي في مكة\n🎁 فحص مجاني لحد مكيفين\n\nℹ️ معلومة: لو المكيف ينقّط موية جوّا الصالة، غالبًا مجرى التصريف مسدود."],
        'org' => ["🏢 مكيفات منشأتكم تحت المتابعة ✅\nنخدم الشركات والمصانع والمستشفيات والجهات الحكومية\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ أسعار خاصة للكميات\n🎁 فحص مجاني لحد مكيفين\n🛡️ ضمان على الشغل\n\n💡 نصيحة: جدول صيانة ثابت أوفر من إصلاح عطل مفاجئ.",
                  "✨ بيئة نظيفة تبدأ من هواء نظيف ❄️\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ عرض خاص حسب عدد الأجهزة\n🎁 نبدأ بفحص مجاني لحد مكيفين\n\nℹ️ معلومة: الفلتر المتسخ يوزّع الغبار في المكان كله."],
        'biz' => ["🛍️ محل بارد ونظيف يخلي الزبون يرتاح ❄️\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🎁 فحص مجاني لحد مكيفين\n📲 خصم 30% على أول طلب من التطبيق\n🛡️ ضمان على الشغل\n\n💡 نصيحة: نظفوا الفلتر كل أسبوعين، يبرّد أسرع ويوفّر.",
                  "❄️ مكيف المحل ما يبرّد زي أول؟ 🤔\n\nنفحصه لكم ونوضح السبب قبل أي شغل\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🎁 فحص مجاني لحد مكيفين\n📲 خصم 30% على أول طلب من التطبيق\n\nℹ️ معلومة: ضعف التبريد أحيانًا سببه بس اتساخ الوحدة الخارجية."],
        'home' => ["🏠 سكن بارد ونظيف يريّح أهله ❄️\n\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي\n🎁 فحص مجاني لحد مكيفين\n📲 خصم 30% على أول طلب من التطبيق\n🛡️ ضمان على الشغل\n\n💡 نصيحة: نظفوا الفلتر كل أسبوعين، يبرّد أسرع ويوفّر.",
                  "❄️ المكيف ما يبرّد زي أول؟ 🤔\n\nنفحصه لكم ونوضح السبب قبل أي شغل\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي\n🎁 فحص مجاني لحد مكيفين\n📲 خصم 30% على أول طلب من التطبيق\n\nℹ️ معلومة: ضعف التبريد أحيانًا سببه بس اتساخ الوحدة الخارجية."],
        'shop' => ["🛒 غرف التبريد والمكيفات مع فريق واحد ✅\n\n🧊 غرف التبريد والتجميد: صيانة وإصلاح وتركيب\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n🏷️ أسعار خاصة للكميات والفروع\n🛡️ ضمان على الشغل\n\n💡 نصيحة: لو تراكم الثلج على المبخر، اطلبوا فحص قبل يوقف التبريد.",
                   "🥩🧊 بضاعتكم أمانة… لا يوقف التبريد!\n\n🧊 غرف التبريد والتجميد: صيانة وإصلاح وتركيب\n❄️ سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF\n⚡ متابعة سريعة للأعطال\n🏷️ أسعار خاصة للفروع\n\nℹ️ معلومة: كاوتش الباب التالف يهرّب البرودة ويرفع فاتورة الكهرباء."],
        'cold' => ["🧊 بضاعتكم أمانة… لا يوقف التجميد!\n\n❄️ غرف التبريد والتجميد في مكة:\n🔧 صيانة  🛠️ إصلاح  👌 تركيب\n🏷️ عروض خاصة للفنادق والمطاعم والإعاشة والمصانع والمستشفيات\n🛡️ ضمان على الشغل\n\n💡 نصيحة: لو تراكم الثلج على المبخر، اطلبوا فحص قبل يوقف التبريد.",
                   "🥩🧊 غرفة التبريد هي قلب شغلكم ❤️\n\nنركّب ونصين ونصلّح غرف التبريد والتجميد في مكة\n⚡ متابعة سريعة للأعطال\n🏷️ أسعار خاصة للكميات والفروع\n\nℹ️ معلومة: كاوتش الباب التالف يهرّب البرودة ويرفع فاتورة الكهرباء."],
    ];
    const TAGS = [
        'hotel' => '#فنادق_مكة #صيانة_مكيفات_مكة {#غسيل_مكيفات|#عروض_الفنادق} #متقن', 'food' => '#مطاعم_مكة #غسيل_مكيفات_مكة {#كافيهات_مكة|#صيانة_مكيفات} #متقن',
        'org' => '#صيانة_مكيفات_مكة {#تكييف_مركزي|#VRF|#مصانع_مكة|#مستشفيات_مكة} #عروض_الكميات #متقن', 'biz' => '#مكة #غسيل_مكيفات_مكة {#صيانة_مكيفات|#محلات_مكة} #متقن', 'home' => '#مكة #غسيل_مكيفات_مكة #صيانة_مكيفات #متقن', 'shop' => '#غرف_تبريد_مكة #صيانة_مكيفات_مكة {#سوبرماركت_مكة|#غرف_تجميد} #متقن',
        'cold' => '#غرف_تبريد_مكة #غرف_تجميد {#صيانة_غرف_التبريد|#تركيب_غرف_تبريد} #متقن'];

    static function msg($seg, $stream, $n) { $k = $stream === 'cold' && $seg !== 'shop' ? 'cold' : $seg; $b = self::BODY[$k]; return [self::HI . ($k === 'cold' ? '' : self::LEAD[$k === 'home' ? 'ac' : 'all']) . $b[$n % count($b)] . sprintf(self::END, self::TAGS[$k]), self::IMG[$k][$n % 2]]; }

    /** الاختيار لوحده عشان يتجرب. $leads: [id,category,last_sent] • $hist: [lead_id][stream] => [آخر إرسال، العدد] */
    static function choose($leads, $hist, $n, $now) {
        $q = [];
        foreach ($leads as $l) {
            [$seg, $st] = self::seg($l['category'], $l['name'] ?? ''); if (!$seg) continue;
            if ((int) $l['last_sent'] > $now - self::GAP * 86400 + 7200) continue;
            $best = null;
            foreach ($st as $s) { [$at, $c] = $hist[$l['id']][$s] ?? [0, 0]; if ($c >= self::ROUNDS || $at > $now - self::WEEK * 86400 + 7200) continue; if ($best === null || $at < $best[1]) $best = [$s, $at]; }
            if ($best) $q[$seg . ':' . $best[0]][] = [$best[1], (int) $l['last_sent'], (int) $l['id']];
        }
        foreach ($q as &$x) sort($x); unset($x);
        $out = []; $left = $n;   // بالدور بين القطاعات بنسبة حجمها عشان الكل يخلص مع بعض
        $tot = array_sum(array_map('count', $q)); if (!$tot) return [];
        foreach ($q as $k => $x) { $t = min(count($x), (int) floor($n * count($x) / $tot)); $out[$k] = array_splice($q[$k], 0, $t); $left -= $t; }
        while ($left > 0) { $moved = false; foreach ($q as $k => $x) if ($left > 0 && $q[$k]) { $out[$k][] = array_shift($q[$k]); $left--; $moved = true; } if (!$moved) break; }
        return array_filter(array_map(function ($x) { return array_column($x, 2); }, $out));
    }

    static function lines() {
        return array_values(array_filter((array) MWC_Store::accounts(true), function ($a) {
            return MWC_WS::mine($a['id']) && !empty($a['active']) && ($a['provider'] ?? '') === 'evolution' && ($a['status'] ?? '') === 'open' && !in_array(substr(preg_replace('/\D/', '', (string) $a['phone']), -9), self::SKIP, true);
        }));
    }
    static function live() { return array_values(array_filter(MWC_Campaigns::all(), function ($c) { return strpos($c['name'], self::TAG) === 0 && in_array($c['status'], ['running', 'paused'], true); })); }
    static function hist() {
        global $wpdb; $h = [];
        foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT i.lead_id, c.name, MAX(i.sent_at) at, COUNT(*) n FROM ' . MWC_Store::t('items') . ' i JOIN ' . MWC_Store::t('campaigns') . " c ON c.id=i.campaign_id WHERE i.status='sent' AND c.name LIKE %s GROUP BY i.lead_id, c.name", $wpdb->esc_like(self::TAG) . '%'), ARRAY_A) as $r) {
            $s = strpos($r['name'], '🧊') !== false ? 'cold' : 'ac'; $o = $h[$r['lead_id']][$s] ?? [0, 0]; $h[$r['lead_id']][$s] = [max($o[0], (int) $r['at']), $o[1] + (int) $r['n']];
        }
        return $h;
    }

    static function tick() {
        $c = self::cfg(); if (empty($c['on'])) return;
        $GLOBALS['mwc_user_obj'] = MWC_Users::owner() + ['name' => 'النظام'];
        self::art();
        self::guard();
        self::find();
        $day = MWC_Store::riyadh('Y-m-d'); $h = (int) MWC_Store::riyadh('Gi');
        if ($c['day'] === $day || $day < $c['start'] || $h < 830 || $h >= 1900) return;
        self::put(['day' => $day]); self::build($day);
    }

    /** صور وكلام «كل الأنواع» (علي 2026-12-22) في الدفعات اللي لسه بتتبعت: الباقي من النهاردة ينزل بالجديد */
    static function art() {
        if ((int) get_option('mwc_promo_art') === 4) return; update_option('mwc_promo_art', 4, false);
        global $wpdb; $names = ['فنادق' => 'hotel', 'مطاعم' => 'food', 'منشآت' => 'org', 'محلات' => 'biz', 'أغذية' => 'shop', 'سكني' => 'home']; $n = 0;
        foreach (self::live() as $o) {
            if (!preg_match('/— (\S+) \d{4}-/u', $o['name'], $m) || !isset($names[$m[1]])) continue; if (strpos($o['name'], '🧊') !== false && $names[$m[1]] !== 'shop') continue;
            if ($names[$m[1]] === 'biz') foreach ((array) $wpdb->get_results($wpdb->prepare('SELECT i.id, l.category, l.name FROM ' . MWC_Store::t('items') . ' i JOIN ' . MWC_Store::t('leads') . " l ON l.id=i.lead_id WHERE i.campaign_id=%d AND i.status='queued'", $o['id']), ARRAY_A) as $x)
                if (self::seg($x['category'], $x['name'])[0] === 'home') $wpdb->update(MWC_Store::t('items'), ['status' => 'skipped', 'error' => 'سكني: رسالته من غير غرف تبريد'], ['id' => (int) $x['id']]);
            [$txt, $img] = self::msg($names[$m[1]], 'ac', $n); $d = $o['data'];
            $d['attachments'] = [['type' => 'image', 'url' => plugins_url('promo/' . $img . '.jpg', __FILE__), 'mime' => 'image/jpeg', 'name' => $img . '.jpg', 'caption' => $txt]];
            $wpdb->update(MWC_Store::t('campaigns'), ['data' => wp_json_encode($d, JSON_UNESCAPED_UNICODE)], ['id' => (int) $o['id']]); $n++;
        }
        MWC_Store::log('campaign', '📢 ' . self::TAG . ": صور كل أنواع التكييف اتركبت في $n دفعة", 'النظام');
    }

    static function build($day) {
        global $wpdb; $c = self::cfg();
        foreach (self::live() as $o) MWC_Campaigns::set_status($o['id'], 'stopped');   // باقي امبارح يرجع الطابور
        $L = self::lines(); if (!$L) { self::put(['note' => 'مفيش رقم متصل للإرسال', 'day' => '']); return; }
        $cap = self::cap((int) $c['runs'], (int) $c['max']);
        $leads = $wpdb->get_results($wpdb->prepare('SELECT id, category, name, last_sent FROM ' . MWC_Store::t('leads') . " WHERE city=%s AND kind='mobile' AND name<>'' AND status IN ('new','sent') ORDER BY id", self::CITY), ARRAY_A);
        $pick = self::choose((array) $leads, self::hist(), $cap * count($L), time());
        $ids = array_map('intval', array_column($L, 'id')); $n = 0; $names = ['hotel' => 'فنادق', 'food' => 'مطاعم', 'shop' => 'أغذية', 'org' => 'منشآت', 'biz' => 'محلات', 'home' => 'سكني'];
        foreach ($pick as $k => $lead_ids) {
            [$seg, $st] = explode(':', $k); [$txt, $img] = self::msg($seg, $st, (int) $c['runs'] + strlen($seg));
            $acc = array_merge(array_slice($ids, $n % count($ids)), array_slice($ids, 0, $n % count($ids)));   // عشان الحمل يتوزع بالتساوي
            $r = MWC_Campaigns::save(['name' => self::TAG . ' ' . ($st === 'cold' ? '🧊 تبريد' : '❄️ تكييف') . ' — ' . $names[$seg] . ' ' . $day, 'data' => [
                'accounts' => $acc, 'texts' => [], 'attachments' => [['type' => 'image', 'url' => plugins_url('promo/' . $img . '.jpg', __FILE__), 'mime' => 'image/jpeg', 'name' => $img . '.jpg', 'caption' => $txt]],
                'filter' => ['ids' => $lead_ids], 'avoid_days' => 0, 'daily_cap' => $cap, 'delay_min' => 480, 'delay_max' => 1200, 'window_start' => 9, 'window_end' => 20]]);
            if (!$r) continue; $s = MWC_Campaigns::start($r['id']); if (!is_wp_error($s)) $n += count($lead_ids);
        }
        self::put(['runs' => (int) $c['runs'] + 1, 'note' => "دفعة $day: $n رسالة على " . count($L) . ' أرقام']);
        MWC_Store::log('campaign', '📢 ' . self::TAG . ": $n رسالة على " . count($L) . " أرقام (حد $cap لكل رقم)", 'النظام');
    }

    /** سحب منشآت مكة اللي مش في قايمة المركز (علي 2026-12-22): 8 في اليوم، بعد ما الجدول الأساسي يفضّي الدور */
    const FIND = ['مصانع', 'شركات إعاشة وتموين', 'مستشفيات', 'جهات حكومية', 'شركات', 'مستودعات', 'فنادق'];
    static function find() {
        global $wpdb; $c = self::cfg(); $d = MWC_Store::riyadh('Y-m-d'); $n = ($c['find_day'] ?? '') === $d ? (int) ($c['find_n'] ?? 0) : 0; if ($n >= 8 || !class_exists('MWC_Maps')) return;
        if ((int) $wpdb->get_var('SELECT COUNT(*) FROM ' . MWC_Store::t('jobs') . " WHERE status IN ('working','pending')")) return;
        $A = MWC_Maps::AREAS[self::CITY] ?? []; if (!$A) return; $i = (int) ($c['find_i'] ?? 0); $f = count(self::FIND); $k = self::FIND[$i % $f]; $a = $A[intdiv($i, $f) % count($A)];
        self::put(['find_day' => $d, 'find_n' => $n + 1, 'find_i' => $i + 1]);
        MWC_Maps::create(['keywords' => "$k $a " . self::CITY, 'city' => self::CITY, 'category' => $k, 'tags' => 'خرائط,منشآت,' . $a, 'depth' => 5]);
    }

    /** رقم اتفصل → يخرج من الإرسال. فشل كتير → وقف وإشعار */
    static function guard() {
        global $wpdb; $L = self::live(); if (!$L) return;
        $ok = array_map('intval', array_column(self::lines(), 'id')); $ids = [];
        foreach ($L as $o) {
            $ids[] = (int) $o['id']; if ($o['status'] !== 'running') continue;
            $a = array_values(array_intersect(array_map('intval', $o['data']['accounts']), $ok));
            if (!$a) { MWC_Campaigns::set_status($o['id'], 'paused'); continue; }
            if (count($a) !== count($o['data']['accounts'])) $wpdb->update(MWC_Store::t('campaigns'), ['data' => wp_json_encode(array_merge($o['data'], ['accounts' => $a]), JSON_UNESCAPED_UNICODE)], ['id' => $o['id']]);
        }
        $last = $wpdb->get_results('SELECT status, error FROM ' . MWC_Store::t('items') . ' WHERE campaign_id IN (' . implode(',', $ids) . ") AND status IN ('sent','failed') ORDER BY sent_at DESC LIMIT 12", ARRAY_A);
        if (!self::bad((array) $last)) return;
        foreach ($L as $o) if ($o['status'] === 'running') MWC_Campaigns::set_status($o['id'], 'paused');
        self::put(['on' => 0, 'note' => 'وقف لوحده: رسايل كتير فشلت ورا بعض']);
        if (class_exists('MWC_Watch')) MWC_Watch::push(['tag' => 'promo', 'title' => '⚠️ ترويج مكة وقف', 'body' => 'رسايل كتير فشلت ورا بعض، فوقفت الإرسال حماية للأرقام.']);
    }
    static function bad($last) { $f = 0; foreach ($last as $i) if ($i['status'] === 'failed' && !preg_match('/exist|not.*whatsapp|not registered|غير مسجل|131026/i', (string) $i['error'])) $f++; return $f >= 6; }

    /* ---------------- رد العميل: 1 مهتم / 2 إيقاف (علي 2026-12-22) ---------------- */
    const OPS = '966536554731';   // غرفة العمليات
    /** 1 مهتم، 2 مش مهتم، 0 كلام عادي (يكمّل مع الرد الآلي) */
    static function answer($t) {
        $t = strtr((string) $t, ['١' => '1', '٢' => '2', 'أ' => 'ا', 'إ' => 'ا', 'ة' => 'ه']);
        $t = trim(preg_replace('/[^\p{L}\p{N} ]+/u', '', preg_replace('/\x{FE0F}|\x{20E3}/u', '', $t)));
        if (in_array($t, ['1', 'واحد', 'نعم', 'يهمني', 'مهتم', 'رقم 1', 'عرض', 'نعم يهمني', 'يهمني تواصلوا معي', '1 يهمني تواصلوا معي'], true)) return 1;
        if (in_array($t, ['2', 'اثنين', 'اتنين', 'لا', 'لا شكرا', 'ما يهمني', 'مايهمني', 'غير مهتم', 'مو مهتم', 'مش مهتم', 'رقم 2', 'ايقاف', 'الغاء', 'stop', 'Stop', 'STOP'], true)) return 2;
        return 0;
    }
    const SVC = ['ac' => [1 => 'غسيل مكيفات', 2 => 'صيانة مكيفات', 3 => 'تركيب مكيفات', 4 => 'تكييف مركزي وأنظمة VRF'], 'cold' => [1 => 'صيانة غرف تبريد وتجميد', 2 => 'تركيب غرف تبريد وتجميد']];
    /** القوايم: من غير سؤال عن المكان ولا التخصص، العميل يختار بس (علي 2026-12-22). البيوت والمحلات ما تشوفش غرف التبريد */
    static function menu($k, $big = false) {
        if ($k === 'dept') return ["حياكم الله 🌷\nاختاروا الخدمة:\n\n1️⃣ تكييف ❄️\n2️⃣ غرف تبريد وتجميد 🧊\n\nأرسلوا الرقم بس 👍", 'ترويج: قسم'];
        if ($k === 'ac') return ["❄️ *خدمات التكييف*\nاختاروا:\n\n1️⃣ غسيل\n2️⃣ صيانة\n3️⃣ تركيب" . ($big ? "\n4️⃣ تكييف مركزي وVRF" : '') . "\n\nأرسلوا الرقم بس 👍", 'ترويج: خدمة ac'];
        return ["🧊 *غرف التبريد والتجميد*\nاختاروا:\n\n1️⃣ صيانة\n2️⃣ تركيب\n\nأرسلوا الرقم بس 👍", 'ترويج: خدمة cold'];
    }
    /** رد آلي؟ كلام طويل في أول دقيقة ونص، أو صيغة ترحيب معروفة في أول 10 دقايق */
    static function auto($t, $age) {
        $t = trim((string) $t); if (self::answer($t)) return false; if (self::robot($t)) return true;
        $need = preg_match('/عند(ي|نا)|[اأ]?[حن]تاج|محتاج|[اأن]بغ|[أا]بي|نبي|عايز|عاوز|[أا]ريد/u', $t) && preg_match('/مكيف|سبليت|شباك|غسيل|صيان|تركيب|تبريد|تجميد|ثلاج|فني/u', $t) && mb_strlen($t) < 200;   // عميل كتب طلبه بسرعة
        return ($age < 90 && mb_strlen($t) > 45 && !$need) || preg_match('/لسنا متوفرين|غير متوفرين|غير متواجدين|على رسالتك.{0,60}(سنرد|نرد|الرد)|(سنرد|نرد|الرد) عليك.{0,20}أسرع وقت/u', $t) || ($age < 600 && preg_match('/شكر\S*\s*(لك|لكم)?\s*(على|ل)\s*\S*(تواصل|اتصال)|رد آلي|الرد الآلي|سنرد|سيتم الرد|نرد عليك|خارج أوقات|ساعات العمل|أوقات العمل|كيف (يمكننا|نقدر|أقدر) (خدمتك|نخدمك|مساعدتك)|thank you for (contacting|your message)|how can we help|away/iu', $t));
    }
    /** اختيار العميل داخل قايمة: رقم أو كلمة → [القسم، رقم الخدمة أو 0] أو null */
    static function pick($t, $stage, $cold) {
        $t = trim(strtr((string) preg_replace('/\x{FE0F}|\x{20E3}/u', '', (string) $t), ['١' => '1', '٢' => '2', '٣' => '3', '٤' => '4']));
        $n = preg_match('/^\D{0,6}([1-4])\D{0,2}$/u', $t, $x) ? (int) $x[1] : 0;
        if ($stage === 'dept' && $n) return $n === 1 ? ['ac', 0] : ($n === 2 && $cold ? ['cold', 0] : null);
        if ($stage !== 'dept' && $n) return isset(self::SVC[$stage][$n]) && ($n < 4 || $cold) ? [$stage, $n] : null;
        $d = $cold && preg_match('/تبريد|تجميد|ثلاج|فريزر/u', $t) ? 'cold' : (preg_match('/تكييف|مكيف|سبليت|شباك/u', $t) ? 'ac' : ($stage === 'dept' ? '' : $stage));
        $w = preg_match('/غسيل|غسل|تنظيف/u', $t) ? 'wash' : (preg_match('/تركيب|فك|نقل/u', $t) ? 'inst' : (preg_match('/صيان|صلاح|اصلاح|إصلاح|تصليح|عطل|خربان/u', $t) ? 'fix' : ''));
        if ($cold && preg_match('/مركزي|vrf|vrv|دكت|شيلر/iu', $t)) return ['ac', 4];
        if ($w === 'wash') return ['ac', 1]; if ($d === '') return $w ? ($cold ? null : ['ac', $w === 'fix' ? 2 : 3]) : null;
        if (!$w) return $stage === $d ? null : [$d, 0];
        return $d === 'ac' ? ['ac', $w === 'fix' ? 2 : 3] : ['cold', $w === 'fix' ? 1 : 2];
    }
    static function say($chat, $msg, $who) { MWC_Rest::do_send((int) $chat['id'], ['type' => 'text', 'body' => $msg], $who); }
    /** رد آلي أو ترحيب منشأة أو بوت شركة تانية، مهما اتأخر (من ردود ديسمبر الحقيقية). عميل كاتب بنفسه بيكون كلامه أقصر ومن غير الصيغ دي */
    static function robot($t) {
        $t = trim((string) preg_replace('/[\x{200E}\x{200F}\x{064B}-\x{0652}\x{0640}*_~]/u', '', (string) $t)); if (preg_match('/^\[\w+Message\]$/', $t)) return true;
        if (class_exists('MWC_Lex') && MWC_Lex::on() && ($l = MWC_Lex::label($t)) !== '') { if ($l === 'auto' || $l === 'no') return true; if ($l !== 'chat') return false; }   // المعجم واللي اتعلمه
        if (self::asks($t) && mb_strlen($t) < 150) return false; if (self::formal($t)) return true; if (mb_strlen($t) < 25) return false;
        return (bool) preg_match('/شكر\S*\s*(لك|لكم)?\s*(على)?\s*ل?\s*(تواصل|رسالت)|نشكر\S*\s*(لكم)?\s*(على)?\s*(ال)?تواصل|(رد|الرد)\s*(ال)?[آا]لي|لسنا متوفرين|(تم استلام|استلمنا) رسالت|(سنرد|نرد|الرد|التواصل|سنتواصل|نتواصل)\s*(عليك|عليكم|معك|معكم|معاكم).{0,40}(وقت|فرصة)|كيف (يمكننا|نقدر|اقدر|أقدر) (خدمت|نخدم|مساعد)|يرجى إخبارنا|(أوقات|اوقات|مواعيد) (العمل|الدوام|عملنا)|(مرحب|[أا]هل|حياك|سهل)\S*\s.{0,30}\s(في|عملاء)\s.{3,}|يسعدنا (خدمت|تواصل|الإجابة)|سعداء ب(خدم|تواصل)|مو من عندنا|(وش|ايش) تحتاج من|كل الموديلات المتوفرة|thank you for (contacting|your message)|how can we help/iu', $t);
    }
    /** كلام منشأة عن نفسها: شكر على التواصل، ترحيب باسمها، أو توجيه لرقم تاني («تواصلوا مع الشيف محمد على…»). علي 2026-12-29: ده رد سيستم، مش عميل محتاج خدمة */
    static function formal($t) {
        if (self::asks($t)) return false;   // «كلموني»، «تواصل معي»: بني آدم بيطلب
        return preg_match('/(شاكرين|شاكرون|نشكر\S*|ممتنين|نقد[ّ]?ر)\s*(لكم|لك)?\s*(على)?\s*(ل|ال)?(كم|ك)?\s*(تواصل|اتصال|اهتمام|رسالت|انتظار)|(يرحب|ترحب|نرحب|يرحبون)\S*\s+ب(كم|ك)|(عزيز|عميل|ضيف|مستفيد|عملا[ئؤ])\S*\s*(ي|نا|تي)?\s*(العميل|الكرام|العزيز)|عملا[ئؤ]نا|تشرّ?ف\S*\s*بخدمت|(يتابع|يخدم|يتواصل|بيتواصل|سيتواصل)\s*(معكم|معاكم|كم)|كيف\s*(حاب|حابب|ممكن|بإمكان\S*|نقدر|[أا]قدر)?\s*([أا]ساعد|[أا]خدم|نخدم|نساعد|[أا]حدم|حدم)\S*|wa\.me\/c\/|view our catalogue|(لل|ال)(طلبات|حجوزات)|الحجز المسبق|رفع طلبكم|يوجد لدينا|\d+\s*ريال.{2,120}\d+\s*ريال/iu', $t)
            || (preg_match('/(للتواصل|للاستفسار|للطلب|للحجز|بخصوص|لخدمة|تواصلوا?|التواصل|الاتصال|اتصلوا?)\s.{0,60}(مع|على|عبر)\s/u', $t) && preg_match('/5\d{8}|https?:/', self::ar($t)))
            || preg_match_all('/(?<!\d)(?:\+?966|0)5\d{8}(?!\d)/', self::ar($t)) > 1 || substr_count(strtolower($t), 'http') > 1;
    }
    static function ar($t) { return strtr((string) $t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']); }
    /** بيطلب لنفسه: كلموني، اتصل بي، تواصل معي، عايز فني */
    static function asks($t) { return (bool) preg_match('/كلم(ني|وني|نا|ونا)|اتصل(وا)?\s*(بي|علي|فيني)(?!\p{L})|تواصل(وا)?\s*(معي|معاي|معايا)(?!\p{L})|(ابغى|أبغى|ابي|أبي|نبغى|عايز|اريد|أريد).{0,15}(فني|مهندس|موظف|المسؤول|المدير|الشركة|احد|أحد|حد)(?!\p{L})/u', (string) $t); }
    /** شكر أو مجاملة أو موافقة من غير طلب */
    static function thanks($t) { $t = trim((string) preg_replace('/[^\p{L}\p{N} ]+/u', '', (string) $t)); return $t === '' || (mb_strlen($t) <= 45 && preg_match('/^((ال)?ف?\s*(شكرا|شكر|مشكور\S*|يعطيك\S*|يعطيكم|العافيه|العافية|الله|يعافيك\S*|يسعدك\S*|يبارك|فيك\S*|بارك|جزاك\S*|خير\S*|جزيلا|جزيل|الشكر|لك|لكم|تسلم\S*|تمام|طيب|اوك|اوكي|ok|okay|thanks|thank|you|موافق|غير|مهتم|ان شاء|إن شاء|حاضر|تم|نعم|لا|وعليكم|السلام|عليكم|ورحمة|ورحمه|وبركاته|هلا|اهلا|أهلا|وسهلا|حياك\S*|حياكم|كل|عام|وانتم|بخير)\s*)+$/iu', $t)); }

    /** عايز حد يكلمه أو ساب رقم: يتحول لعلي على طول */
    static function call_me($t) { $t = (string) $t; if (self::robot($t)) return false; return self::asks($t) || preg_match('/(?<!\d)(?:\+?966|0)5\d{8}(?!\d)/', strtr($t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])) || preg_match('/كلم(ني|وني|نا|ونا)|اتصل(وا)?\s*(بي|بنا|علي|فيني)|تواصل(وا)?\s*(معي|معنا|معاي|معايا)|(ابغى|أبغى|ابي|أبي|نبغى|عايز|اريد|أريد).{0,15}(فني|مهندس|موظف|المسؤول|المدير|الشركة|احد|أحد|حد)|كلم.{0,6}(فني|موظف|مسؤول)/u', $t); }

    /* بعد اختيار الخدمة: سؤال واحد عن العدد والنوع، وبعده رسالة واحدة لعلي فيها كل حاجة (علي 2026-12-28).
     * ما ردش في 10 دقايق؟ الطلب بيوصل لعلي بالخدمة بس. */
    /** كلامه، ولو ساب رقم تاني يبان لوحده */
    static function wrote($t) { $n = preg_match('/(?<!\d)(?:\+?966|0)(5\d{8})(?!\d)/', strtr($t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']), $x) ? "☎️ *كلّمه على: 0$x[1]*\nhttps://wa.me/966$x[1]\n" : ''; return $n . '📝 كتب: «' . mb_substr($t, 0, 250) . '»'; }
    const WAIT = 'mwc_promo_wait';
    static function wait($id = 0, $v = null) { $w = get_option(self::WAIT, []); $w = is_array($w) ? $w : []; if (!$id) return $w; if ($v === null) unset($w[$id]); else $w[$id] = $v; update_option(self::WAIT, $w, false); return $w; }
    static function ask($svc) {
        $q = ['غسيل مكيفات' => "كم مكيف عندكم، وإيش نوعها؟\n(مثال: 4 سبليت و2 شباك)", 'صيانة مكيفات' => "إيش المشكلة، وكم مكيف ونوعها؟\n(مثال: 2 سبليت ما تبرد)", 'تركيب مكيفات' => "كم مكيف ونوعها؟ جديدة ولا فك ونقل؟", 'تكييف مركزي وأنظمة VRF' => "صيانة ولا تركيب؟ وكم وحدة تقريبًا؟",
            'صيانة غرف تبريد وتجميد' => "إيش المشكلة، وكم غرفة؟ تبريد ولا تجميد؟", 'تركيب غرف تبريد وتجميد' => "تبريد ولا تجميد؟ والمقاس التقريبي؟"][$svc] ?? 'اكتبوا التفاصيل باختصار';
        return "تم ✅ سجلنا طلبكم: *$svc*\n\nعشان نجهز لكم السعر:\n$q";
    }
    /** سعر الغسيل من جدول المالك (سبليت وشباك). فوق 8 مكيفات: سعر كمية، بيحدده علي */
    static function price($svc, $t) {
        if ($svc !== 'غسيل مكيفات' || !class_exists('Mutqan_Service') || !class_exists('Mutqan_Hub')) return null; $u = (array) Mutqan_Service::units($t);
        if (!$u || array_diff(array_keys($u), ['split', 'window'])) return null; try { $p = Mutqan_Hub::ac_price($u); } catch (\Throwable $e) { return null; }
        return empty($p['total']) ? null : ['label' => $p['label'], 'total' => (int) $p['total'], 'n' => array_sum($u)];
    }
    /** اللي اختار ومارديش على السؤال */
    static function flush() {
        foreach (self::wait() as $id => $w) { if (time() - (int) $w['at'] < 600) continue; self::wait($id); $chat = MWC_Store::chat((int) $id); $acc = $chat ? MWC_Store::account((int) $chat['account_id']) : null; if (!$acc) continue;
            global $wpdb; if ((string) $wpdb->get_var($wpdb->prepare('SELECT sender FROM ' . MWC_Store::t('messages') . " WHERE chat_id=%d AND direction='out' ORDER BY id DESC LIMIT 1", (int) $id)) !== 'ترويج: تفاصيل') continue;   // علي رد بنفسه: خلاص
            $GLOBALS['mwc_user_obj'] = MWC_Users::owner() + ['name' => 'النظام']; self::ops($acc, $chat, MWC_Leads::by_phone($chat['wa_id']), '✅ *عميل طلب خدمة*', "🛠️ عايز: *{$w['svc']}*\n📝 لسه ما كتبش العدد ولا التفاصيل، كلّمه"); }
    }
    /* ---------------- محدش رد؟ (علي 2027-01-02): عميل طلب من الترويج والتنبيه وصل وسط الزحمة ومحدش كلمه. تذكير بعد نص ساعة وبعد 3 ساعات، 8 الصبح – 10 بالليل، وبيقف أول ما حد يكلم العميل من أي رقم ---------------- */
    const DUE = 'mwc_promo_due'; static $again = false;
    static function dues() { $d = get_option(self::DUE, []); return is_array($d) ? $d : []; }
    /** حد من الفريق كلّم العميل بعد الوقت ده؟ من أي واتس، أو اتصل بيه */
    static function handled($chat, $at) {
        global $wpdb; $m = MWC_Store::t('messages'); $c = MWC_Store::t('chats'); $k = MWC_Store::t('contacts');
        foreach ((array) $wpdb->get_col($wpdb->prepare("SELECT DISTINCT m.sender FROM $m m JOIN $c c ON c.id=m.chat_id JOIN $k k ON k.id=c.contact_id WHERE k.wa_id=%s AND m.direction='out' AND m.ts>=%d", $chat['wa_id'], $at)) as $s) if (!self::bot($s)) return true;
        $t = MWC_Store::t('calls'); return class_exists('MWC_Calls') && $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) === $t && (bool) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE tail=%s AND dir='out' AND ts>=%d", substr($chat['wa_id'], -9), $at));
    }
    static function bot($s) { return $s === 'المساعد الذكي' || (bool) preg_match('/^(حملة|ترويج|النظام|طلب أسعار)/u', (string) $s); }
    static function remind() {
        $D = self::dues(); if (!$D) return; $h = (int) MWC_Store::riyadh('G'); $was = $D;
        foreach ($D as $id => $d) {
            if (time() - (int) $d['at'] < [1800, 10800][(int) $d['n']]) continue;
            $chat = MWC_Store::chat((int) $id); $acc = $chat ? MWC_Store::account((int) $chat['account_id']) : null;
            if (!$acc || ($chat['bot'] ?? '') === 'block' || self::handled($chat, (int) $d['at'])) { unset($D[$id]); continue; }
            if ($h < 8 || $h >= 22) continue;
            $D[$id]['n'] = (int) $d['n'] + 1; if ($D[$id]['n'] >= 2) unset($D[$id]);
            $GLOBALS['mwc_user_obj'] = MWC_Users::owner() + ['name' => 'النظام']; self::$again = true;
            try { self::ops($acc, $chat, MWC_Leads::by_phone($chat['wa_id']), '💬 *عميل محتاج رد*', '⏰ *لسه محدش كلّمه* من ' . MWC_Store::riyadh('H:i', (int) $d['at']) . "\n" . $d['line']); } catch (\Throwable $e) {}
            self::$again = false;
        }
        if ($D !== $was) update_option(self::DUE, $D, false);
    }
    /* ---------------- رقم لسه داخل الترويج: 10 في اليوم أول 3 أيام، 20 لحد الأسبوع، وبعدها زي الباقي (عشان ما يتحظرش) ---------------- */
    const SEEN = 'mwc_promo_seen';
    static function warm($days) { return $days < 3 ? 10 : ($days < 7 ? 20 : 999); }
    static function slow($st) {
        if (!is_array($st)) $st = []; $seen = get_option(self::SEEN, null); $ids = array_map('intval', array_column(self::lines(), 'id')); $new = is_array($seen) ? $seen : array_fill_keys($ids, 0);
        foreach ($ids as $i) if (!isset($new[$i])) $new[$i] = time(); if ($new !== $seen) update_option(self::SEEN, $new, false);
        $day = MWC_Store::riyadh('Y-m-d');
        foreach ($new as $i => $at) if ($at && isset($st[$i]) && ($st[$i]['day'] ?? '') === $day && (int) $st[$i]['n'] >= self::warm((time() - (int) $at) / 86400)) $st[$i]['n'] = max(1000, (int) $st[$i]['n']);
        return $st;
    }
    static function ops($acc, $chat, $l, $title, $line) {
        if (class_exists('MWC_Line')) MWC_Line::wake($chat);
        if (!self::$again) { $d = self::dues(); $d[(int) $chat['id']] = ['at' => time(), 'n' => 0, 'line' => mb_substr((string) $line, 0, 300)]; update_option(self::DUE, $d, false); }   // لو محدش رد: تذكير
        $rt = class_exists('MWC_Line') ? MWC_Line::sender() : null; $cid = MWC_Store::contact_upsert(self::OPS, ['_auto' => 1]); if (!$cid) return;   // ترويج الواتساب ← 31
        MWC_Rest::do_send(MWC_Store::chat_get_or_create($rt ? $rt['id'] : $acc['id'], $cid), ['type' => 'text', 'body' => "$title\n" . $line . "\n🏢 " . ($l['name'] ?? $chat['name'] ?? '') . (!empty($l['category']) ? ' — ' . $l['category'] : '') . "\n📱 +" . $chat['wa_id']], 'ترويج: تنبيه');
    }

    static function reply($m, $chat, $acc) {
        global $wpdb; $mt = MWC_Store::t('messages');   // المرحلة بتتعرف من آخر رسالة مننا في المحادثة، عشان «1» ما تتفهمش غلط
        $last = $wpdb->get_row($wpdb->prepare("SELECT sender, ts FROM $mt WHERE chat_id=%d AND direction='out' ORDER BY id DESC LIMIT 1", $chat['id']), ARRAY_A);
        $by = (string) ($last['sender'] ?? ''); $age = time() - (int) ($last['ts'] ?? 0); $body = ($m['type'] ?? '') === 'text' ? (string) ($m['body'] ?? '') : '';
        $promo = strpos($by, 'حملة: ' . self::TAG) === 0; $stage = $by === 'ترويج: قسم' ? 'dept' : ($by === 'ترويج: خدمة ac' ? 'ac' : ($by === 'ترويج: خدمة cold' ? 'cold' : ''));
        if ($by === 'ترويج: إيقاف' && $age < 7 * 86400 && $body !== '' && (self::answer($body) === 1 || (preg_match('/يهمن|مهتم|عفوا|بالغلط|غلط/u', $body) && !preg_match('/(ما|مو|مش|غير|لا)\s*(يهم|مهتم)/u', $body)))) {   // ضغط 2 بالغلط ورجع قال 1: يرجع عميل (علي 2027-01-02)
            $wpdb->update(MWC_Store::t('contacts'), ['bot' => 'default'], ['wa_id' => $chat['wa_id']]); $wpdb->update(MWC_Store::t('leads'), ['status' => 'interested', 'updated' => time()], ['phone' => $chat['wa_id']]);
            remove_all_actions('mwc_bot_incoming'); if (class_exists('MWC_Line')) MWC_Line::wake($chat); [$t, $who] = self::menu('dept'); self::say($chat, $t, $who); return;
        }
        if (class_exists('MWC_Cold') && MWC_Cold::reply($m, $chat, $acc, $by, $age)) return;   // غرف التبريد: التفاصيل سؤال سؤال
        if ($by === 'ترويج: تفاصيل' && $age < 12 * 3600) {   // رد على سؤال العدد والنوع: السعر للعميل، ورسالة واحدة كاملة لعلي
            remove_all_actions('mwc_bot_incoming'); $w = self::wait()[(int) $chat['id']] ?? null; $svc = (string) ($w['svc'] ?? ''); self::wait((int) $chat['id']);
            $p = self::price($svc, $body); $big = $p && $p['n'] > 8; $said = $body !== '' ? '«' . mb_substr($body, 0, 250) . '»' : 'بعت ' . (['voice' => 'رسالة صوتية', 'audio' => 'رسالة صوتية', 'image' => 'صورة', 'location' => 'اللوكيشن', 'video' => 'فيديو'][$m['type'] ?? ''] ?? 'مرفق');
            self::say($chat, $p && !$big ? "تمام ✅\n{$p['label']}: *{$p['total']} ر.س* (داخلي وخارجي)\nفريقنا يتواصل معكم لتأكيد الموعد 🌷" : "وصلت التفاصيل ✅\nفريقنا يجهز لكم السعر ويتواصل معكم 🌷", 'ترويج: تم');
            self::ops($acc, $chat, MWC_Leads::by_phone($chat['wa_id']), '✅ *عميل طلب خدمة*', '🛠️ عايز: *' . ($svc ?: 'خدمة من الترويج') . "*\n📝 قال: $said\n" . ($p ? ($big ? "💰 السعر: ⚠️ كمية، ما قلتلوش سعر (الجدول {$p['total']} ر.س)" : "💰 السعر اللي قلته للعميل: *{$p['total']} ر.س* ({$p['label']})") : '💰 السعر: ⚠️ لسه ما اتقالش للعميل')); return;
        }
        if ($by === 'ترويج: تم' && $age < 12 * 3600 && self::call_me($body)) { remove_all_actions('mwc_bot_incoming'); self::ops($acc, $chat, MWC_Leads::by_phone($chat['wa_id']), '📞 *عميل عايز حد يكلمه*', self::wrote($body)); return; }
        if ($by === 'ترويج: تم' && $age < 12 * 3600) { remove_all_actions('mwc_bot_incoming'); return; }   // الطلب اتسجل: الفريق بيكمّل، والبوت ما يسألش
        if (!$promo && !$stage && $by === 'المساعد الذكي' && preg_match('/^\D{0,3}[12١٢]\D{0,3}$/u', trim($body))) {   // البوت رد على كلام قبلها، والعميل رجع جاوب على سؤال الإعلان
            $p2 = $wpdb->get_row($wpdb->prepare("SELECT ts FROM $mt WHERE chat_id=%d AND direction='out' AND sender LIKE %s ORDER BY id DESC LIMIT 1", $chat['id'], $wpdb->esc_like('حملة: ' . self::TAG) . '%'), ARRAY_A);
            if ($p2 && (int) $p2['ts'] > time() - 2 * 86400) $promo = true;
        }
        if ((!$promo && !$stage) || $age > 30 * 86400) return;
        if ($promo && self::auto($body, $age)) {   // رد آلي من المنشأة نفسها: ما نردش عليه، والعميل يفضل في الجدول
            remove_all_actions('mwc_bot_incoming'); if (!empty($chat['wa_id'])) {
                $wpdb->query($wpdb->prepare('UPDATE ' . MWC_Store::t('leads') . " SET status='sent' WHERE phone=%s AND status='replied'", $chat['wa_id']));
                $wpdb->query($wpdb->prepare('UPDATE ' . MWC_Store::t('items') . " SET status='sent' WHERE phone=%s AND status='replied' AND sent_at>%d", $chat['wa_id'], time() - 7 * 86400)); }
            return;
        }
        $lt = MWC_Store::t('leads'); $l = MWC_Leads::by_phone($chat['wa_id']); $c = self::cfg(); $cold = self::seg($l['category'] ?? '', $l['name'] ?? '')[0] !== 'home';   // الكل منشآت، والسكني بس من غير غرف تبريد (علي)
        $a = $body === '' ? 0 : self::answer($body); $word = trim($body) !== '' && !preg_match('/^\D{0,2}[1-4١-٤]\D{0,2}$/u', trim($body));
        if ($a === 2 && ($promo || $word)) {
            remove_all_actions('mwc_bot_incoming');
            if ($l) $wpdb->update($lt, ['status' => 'blocked', 'updated' => time()], ['id' => $l['id']]);
            $wpdb->query($wpdb->prepare('UPDATE ' . MWC_Store::t('items') . " SET status='skipped', error='طلب الإيقاف' WHERE phone=%s AND status='queued'", $chat['wa_id']));
            self::put(['no' => (int) ($c['no'] ?? 0) + 1]);
            self::say($chat, "تم ✅\nأوقفنا الرسائل الدعائية عنكم بناءً على رغبتكم، ونعتذر عن الإزعاج 🌷\nوإذا احتجتم خدمتنا بأي وقت، حياكم الله.", 'ترويج: إيقاف');
            MWC_Store::log('optout', 'العميل ' . $chat['wa_id'] . ' اختار 2 — اتمنع من الترويج', 'النظام'); return;
        }
        $p = $promo && $a === 1 ? [$cold ? 'dept' : 'ac', 0] : ($body === '' ? null : self::pick($body, $stage ?: 'dept', $cold));
        if ($promo && self::thanks($body) && $body !== '' && !$a) { remove_all_actions('mwc_bot_incoming'); return; }   // «شكرا جزيلا»: لا رد ولا رسالة لعلي
        if ($body !== '' && $a === 0 && !($p && $p[1]) && self::call_me($body)) {   // «كلموني على الرقم ده»: يتحول على طول
            remove_all_actions('mwc_bot_incoming'); self::say($chat, "وصلت رسالتكم ✅\nفريقنا يتواصل معكم 🌷", 'ترويج: تم'); self::ops($acc, $chat, $l, self::asks($body) ? '📞 *عميل عايز حد يكلمه*' : '↪️ *حوّلك على رقم المسؤول*', self::wrote($body)); return;
        }
        if ($promo && $a !== 1 && !$p) {   // سؤال عادي على الإعلان → الرد الآلي المعتاد، وعلي يعرف فورًا («بتنظفو دكات» ضاعت يوم 2 يناير)
            if (class_exists('MWC_Line') && MWC_Line::real($m) && !isset(self::dues()[(int) $chat['id']])) self::ops($acc, $chat, $l, '💬 *عميل محتاج رد*', $body !== '' ? '📝 كتب: «' . mb_substr($body, 0, 250) . '»' : '📎 بعت ' . (['voice' => 'رسالة صوتية', 'audio' => 'رسالة صوتية', 'location' => 'اللوكيشن', 'image' => 'صورة'][$m['type'] ?? ''] ?? 'مرفق'));
            return;
        }
        remove_all_actions('mwc_bot_incoming');
        if ($promo) {
            if ($l) $wpdb->update($lt, ['tags' => implode(',', array_unique(array_filter(array_merge(explode(',', (string) $l['tags']), ['مهتم'])))), 'updated' => time()], ['id' => $l['id']]);
            self::put(['yes' => (int) ($c['yes'] ?? 0) + 1]); MWC_Store::log('campaign', '🔥 مهتم من ترويج مكة: ' . ($l['name'] ?? '') . ' ' . $chat['wa_id'], 'النظام');
            // «1 مهتم» بس ما بيتبعتش لعلي (2026-12-28): لما يختار خدمة أو يطلب حد
        }
        if (!$promo && $body !== '' && !$p && (self::robot($body) || self::thanks($body) || $a)) return;   // جوه القايمة ورد بشكر أو رد آلي
        if ($p && !$p[1]) { [$t, $who] = self::menu($p[0], $cold); self::say($chat, $t, $who); return; }
        $svc = $p ? self::SVC[$p[0]][$p[1]] : '';
        if ($svc && class_exists('MWC_Cold') && $svc === MWC_Cold::SVC) { MWC_Cold::start($chat, $body); return; }
        if ($svc) { self::say($chat, self::ask($svc), 'ترويج: تفاصيل'); self::wait((int) $chat['id'], ['svc' => $svc, 'at' => time()]); return; }
        self::say($chat, "وصلت رسالتكم ✅\nفريقنا يتواصل معكم 🌷", 'ترويج: تم');
        self::ops($acc, $chat, $l, '💬 *عميل محتاج رد*', '📝 كتب: ' . mb_substr($body ?: 'مرفق', 0, 200));
    }

    static function state() {
        $c = self::cfg(); $L = self::lines(); $T = ['total' => 0, 'sent' => 0, 'failed' => 0, 'replied' => 0]; $list = [];
        foreach (MWC_Campaigns::all() as $o) if (strpos($o['name'], self::TAG) === 0) { foreach ($T as $k => $v) $T[$k] += $o[$k]; if (count($list) < 14) $list[] = ['name' => $o['name'], 'status' => $o['status'], 'total' => $o['total'], 'sent' => $o['sent'], 'failed' => $o['failed'], 'replied' => $o['replied']]; }
        $s = []; foreach (['hotel:ac', 'food:ac', 'org:ac', 'biz:ac', 'shop:cold', 'food:cold'] as $k) { [$a, $b] = explode(':', $k); [$t, $i] = self::msg($a, $b, (int) $c['runs'] + strlen($a)); $s[] = ['img' => plugins_url('promo/' . $i . '.jpg', __FILE__), 'text' => MWC_Campaigns::spin($t, ['name' => 'اسم المنشأة'])]; }
        return ['cfg' => $c, 'cap' => self::cap((int) $c['runs'], (int) $c['max']), 'lines' => array_map(function ($a) { return $a['label']; }, $L), 'sum' => $T, 'list' => $list, 'samples' => $s];
    }
    static function save(WP_REST_Request $q) {
        if (!MWC_Users::can('campaigns')) return new WP_Error('mwc_perm', 'مش مسموح', ['status' => 403]);
        $b = $q->get_json_params() ?: []; $u = [];
        if (isset($b['on'])) { $u['on'] = $b['on'] ? 1 : 0; foreach (self::live() as $o) MWC_Campaigns::set_status($o['id'], $u['on'] ? 'running' : 'paused'); }
        if (isset($b['max'])) $u['max'] = max(5, min(60, (int) $b['max']));
        if ($u) self::put($u); return self::state();
    }
}
add_action('mwc_tick', ['MWC_Promo', 'flush'], 8);
add_action('mwc_tick', ['MWC_Promo', 'remind'], 8);
add_filter('option_mwc_send_state', ['MWC_Promo', 'slow']);
add_action('mwc_tick', ['MWC_Promo', 'tick'], 9);
add_action('mwc_incoming', ['MWC_Promo', 'reply'], 3, 3);
add_action('rest_api_init', function () {
    register_rest_route(MWC_NS, '/promo', [['methods' => 'GET', 'callback' => ['MWC_Promo', 'state'], 'permission_callback' => ['MWC_Rest', 'auth']], ['methods' => 'POST', 'callback' => ['MWC_Promo', 'save'], 'permission_callback' => ['MWC_Rest', 'auth']]]);
});

/** صور الترويج في مكتبة النشر (علي 2026-12-22): مرة واحدة، وبتاخد أولوية في دور «تصميمات أكسجين» على كل المنصات */
class MWC_PromoLib {
    const L = [   // ملف => [القسم، أول سطر في البوست]
        'hotel-5' => ['ac-maint', "🏨 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللفنادق والشقق المخدومة: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'hotel-6' => ['cold-maint', "🏨 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللفنادق والشقق المخدومة: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'food-5' => ['ac-maint', "🍽️ صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللمطاعم والمقاهي والإعاشة: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'food-6' => ['cold-maint', "☕ صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللمطاعم والمقاهي والإعاشة: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'org-5' => ['ac-maint', "🏢 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللشركات والمصانع والمستشفيات والجهات الحكومية: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'org-6' => ['cold-maint', "🏢 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللشركات والمصانع والمستشفيات والجهات الحكومية: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'biz-5' => ['ac-wash', "❄️ صيانة وإصلاح وغسيل جميع أنواع المكيفات بمكة المكرمة وجدة\nكل الأنواع: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي."],
        'biz-6' => ['ac-maint', "❄️ صيانة وإصلاح وغسيل جميع أنواع المكيفات بمكة المكرمة وجدة\nكل الأنواع: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي."],
        'biz-7' => ['ac-maint', "🏬 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللمحلات والمعارض والمؤسسات: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'biz-8' => ['cold-maint', "🏬 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللمحلات والمعارض والمؤسسات: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'shop-5' => ['cold-maint', "🛒 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللسوبرماركت ومحلات الأغذية والمستودعات: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'shop-6' => ['cold-maint', "🛒 صيانة وإصلاح وغسيل جميع أنواع المكيفات وغرف التبريد والتجميد بمكة المكرمة وجدة\nللسوبرماركت ومحلات الأغذية والمستودعات: سبليت • شباك • كاسيت • دولابي • مخفي • مركزي • VRF • غرف تبريد وتجميد."],
        'cold-1' => ['cold-maint', "🧊 غرف التبريد والتجميد\nصيانة وتركيب للفنادق والمطاعم والمستودعات."], 'cold-2' => ['cold-maint', "🧊 بضاعتكم باردة وشغلكم ماشي\nصيانة وتركيب غرف التبريد للشركات والمصانع والمستشفيات."],
        'home-1' => ['ac-wash', "✨ مكيف نظيف وهواء يريّح\nغسيل عميق لمكيفات البيت."], 'home-2' => ['ac-maint', "🔧 المكيف ضعيف؟ نرجّع برودته\nصيانة وإصلاح في مكة وجدة."],
        'home-3' => ['ac-install', "🛠️ مكيف جديد؟ التركيب علينا\nتركيب وفك ونقل بضمان."], 'home-4' => ['tips-general', "💡 بيتك بارد وفاتورة أقل\nنظفي فلتر المكيف كل أسبوعين، يبرّد أسرع ويصرف أقل."]];
    /** اللي بيوضح نوع واحد بس بيتأرشف (مش بيتمسح)، وبيتعمل بداله بكل الأنواع */
    static function swap($d) {
        foreach (['hotel', 'food', 'org', 'biz'] as $s) foreach ([1, 2, 3, 4] as $i) { $f = $d["$s-$i"] ?? ''; if ($f && MWC_Status::meta_of(MWC_Design::FD, $f)) MWC_Status::meta_put(MWC_Design::FD, $f, ['state' => 'archived', 'why' => 'types']); }
        $n = 0; foreach (MWC_Status::metas() as $k => $m) {
            if (($m['src'] ?? '') !== 'design' || ($m['state'] ?? '') === 'archived') continue; [$f, $x] = explode('/', $k, 2);
            if (in_array($m['illus'] ?? '', ['vrf', 'types'], true) || (!empty($m['long']) && strpos((string) ($m['caption'] ?? ''), 'تكييف وتبريد للشركات') !== false)) { MWC_Status::meta_put($f, $x, ['state' => 'archived', 'why' => 'types']); $n++; }
        }
        $q = MWC_Design::o(MWC_Design::Q); foreach ($q as $id => $x) if (($x['simple']['illus'] ?? '') === 'types' || ($x['long'][0]['illus'] ?? '') === 'types') unset($q[$id]);
        update_option(MWC_Design::Q, $q, false);
        if (class_exists('MWC_Long')) $n .= ' • بدالهم ' . MWC_Long::types();
        MWC_Design::logx('🧩 صور كل أنواع التكييف والتبريد: اتأرشف ' . $n);
    }
    static function seed() {
        $d = get_option('mwc_promolib', []); if (!is_array($d)) $d = []; if (!array_diff_key(self::L, $d) || !class_exists('MWC_Design')) return;
        if ($d && !isset($d['org-5'])) self::swap($d);
        foreach (self::L as $k => $x) {
            if (isset($d[$k])) continue; $raw = @file_get_contents(__DIR__ . '/lib/' . $k . '.jpg'); if (!$raw) continue;
            $r = MWC_Status::store(MWC_Design::FD, $raw, str_replace(' ', '-', MWC_Design::kw($x[0], $k)) . '-' . $k . '.jpg', ['src' => 'promo', 'topic' => $x[0], 'to' => ['all'], 'state' => 'ready', 'cat' => 'ads', 'caption' => $x[1], 'first' => 1, 'v' => ['lay' => 'card', 'pal' => 'teal', 'h' => '']]);
            $d[$k] = is_wp_error($r) ? $r->get_error_message() : $r['name'];
        }
        update_option('mwc_promolib', $d, false);
    }
}
add_action('mwc_tick', ['MWC_PromoLib', 'seed'], 3);
