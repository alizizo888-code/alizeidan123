<?php
/**
 * سيستم النشر لكل حساب منفصل (MWC_WS): نفس الكود بيشتغل لـESOO ولأي حساب جديد، وكل حساب بخياراته وملفاته. `$w` = الحساب الحالي، و`on($w, fn)` بتشغّل حاجة جوه حساب معين.
 * سيستم ESOO (علي 2026-12-24): مركز ESOO thrapist للعناية بالشعر والبشرة — الرحمانية، البحيرة، مصر.
 * معزول بالكامل عن أكسجين/متقن: حساباته، مكتبته (uploads/esoo)، نصوصه وهاشتاجاته، جدوله (توقيت القاهرة)، طابوره وسجله، وصفحته /esoo/.
 * المشترك الوحيد: دوال رفع البوست لكل منصة ومفاتيح تطبيقات المطورين في MWC_Social (نفس رابط الرجوع المسجل عند المنصات).
 * MWC_Social::chans() ما بقاش فيها أي حساب من هنا، فمفيش محرك من محركات أكسجين (تصميمات/حكايات/مواسم/نصوص) يقدر ينشر عليه.
 */
if (!defined('ABSPATH')) exit;

class MWC_Esoo {
    const CH = 'esoo_channels', LIB = 'esoo_lib', Q = 'esoo_queue', LOG = 'esoo_log', CFG = 'esoo_cfg', SNAP = 'esoo_snap';
    const PAGE = '1021482004375111';
    const TZ = 'Africa/Cairo';
    const P = ['facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'tiktok' => 'تيك توك', 'youtube' => 'يوتيوب', 'snapchat' => 'سناب شات', 'wagroup' => 'جروب واتساب', 'wastatus' => 'حالة واتساب'];
    const F = ['hair' => 'فرد وتنعيم', 'repair' => 'علاج الشعر التالف', 'skin' => 'عناية بالبشرة', 'tips' => 'نصايح وروتين', 'bride' => 'عرايس ومناسبات', 'offers' => 'عروض وحجز'];
    const EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'mov' => 'video/quicktime'];
    const MAX = 100 * 1024 * 1024;

    /* ---------- التخزين ---------- */
    static $w = 'esoo';
    static function on($w, $fn) { $o = self::$w; self::$w = $w; try { return $fn(); } finally { self::$w = $o; } }
    static function wss() { return array_keys(MWC_WS::extra()); }
    static function k($k) { return self::$w . substr($k, 4); }   // esoo_channels ← الثابت، و<حساب>_channels لغيره
    static function get($k) { $v = get_option(self::k($k), []); return is_array($v) ? $v : []; }
    static function put($k, $v) { update_option(self::k($k), $v, false); }
    /** أقسام المكتبة: بتاعة ESOO جاهزة، والحساب الجديد بيكتب أقسامه من إعداداته */
    static function folders() { if (self::$w === 'esoo') return self::F; $f = self::get(self::CFG)['folders'] ?? []; return is_array($f) && $f ? $f : ['tips' => 'نصايح', 'work' => 'خدماتنا', 'offers' => 'عروض']; }
    static function cfg() {
        if (self::$w !== 'esoo') return array_merge(['name' => MWC_WS::extra()[self::$w]['name'] ?? '', 'phone' => '', 'place' => '', 'offer' => '', 'offer_on' => 0, 'tags' => '', 'lines' => '', 'auto' => '', 'from' => 11, 'to' => 22], self::get(self::CFG));
        return array_merge(['auto' => '', 'tags' => '', 'lines' => '', 'name' => 'ESOO thrapist', 'phone' => '01035350894', 'place' => 'درشابة، مركز الرحمانية، البحيرة — خلف المدرسة الابتدائي', 'areas' => 'درشابة، سمخراط، كفر غنيم، الرحمانية، كفر الشيخ حسن',
            'offer' => 'عروض وخصومات بتوصل لـ 50%', 'offer_on' => 1, 'from' => 11, 'to' => 22], self::get(self::CFG));
    }
    static function log($ch, $t, $ok, $msg = '') { $l = self::get(self::LOG); array_unshift($l, ['at' => time(), 'ch' => $ch, 't' => $t, 'ok' => $ok ? 1 : 0, 'msg' => mb_substr((string) $msg, 0, 220)]); self::put(self::LOG, array_slice($l, 0, 200)); }
    static function base() { $u = wp_upload_dir(); return ['dir' => rtrim($u['basedir'], '/') . '/' . (self::$w === 'esoo' ? 'esoo' : 'mwcws-' . self::$w), 'url' => rtrim($u['baseurl'], '/') . '/' . (self::$w === 'esoo' ? 'esoo' : 'mwcws-' . self::$w)]; }
    static function is_video($n) { return in_array(strtolower(pathinfo((string) $n, PATHINFO_EXTENSION)), ['mp4', 'mov'], true); }
    static function item($id) { foreach (self::get(self::LIB) as $x) if ($x['id'] === $id) return $x; return null; }
    static function guard() { return MWC_Users::can('settings') ? null : new WP_Error('mwc_perm', 'سيستم ESOO للمالك بس', ['status' => 403]); }

    /** أول تشغيل: انقل حساب ESOO من قايمة أكسجين لهنا (بنفس الربط)، وحط التصميمات الأولى في المكتبة */
    static function boot() {
        if (get_option('esoo_ready')) return;
        if (!add_option('esoo_ready', time(), '', false)) return;
        $main = (array) get_option(MWC_Social::CH, []); $keep = [];
        foreach ($main as $c) {
            if (($c['p'] ?? '') === 'facebook' && (string) ($c['ext'] ?? '') === self::PAGE) self::add('facebook', self::PAGE, $c['name'], (array) ($c['auth'] ?? []));
            else $keep[] = $c;
        }
        if (count($keep) !== count($main)) MWC_Social::put_chans($keep);
        self::seed();
    }
    const SEED_V = 3;   // زوّده لما ملفات esoo/ في الإضافة تتغير أو تزيد
    static function seed() {
        $b = self::base(); wp_mkdir_p($b['dir']); $L = self::get(self::LIB); $have = array_column($L, 'src'); $caps = json_decode((string) @file_get_contents(__DIR__ . '/esoo/caps.json'), true) ?: [];
        foreach ((array) glob(__DIR__ . '/esoo/*.jpg') as $f) {
            $n = basename($f); $k = explode('-', $n)[0]; if (!isset(self::folders()[$k])) continue;
            if (@filesize($b['dir'] . '/' . $n) !== filesize($f) || @md5_file($b['dir'] . '/' . $n) !== md5_file($f)) { if (!@copy($f, $b['dir'] . '/' . $n)) continue; }   // نسخة أحدث من نفس التصميم
            if (in_array('seed:' . $n, $have, true)) continue;
            $L[] = ['id' => 's' . substr(md5($n), 0, 9), 'file' => $n, 'f' => $k, 'cap' => (string) ($caps[$n] ?? ''), 'src' => 'seed:' . $n, 'at' => time(), 'used' => []];
        }
        self::put(self::LIB, $L); update_option('esoo_seed_v', self::SEED_V, false);
    }
    static function reseed() { if (self::$w === 'esoo' && (int) get_option('esoo_seed_v') < self::SEED_V && !get_transient('esoo_seeding')) { set_transient('esoo_seeding', 1, 300); self::seed(); } }

    /* ---------- الحسابات ---------- */
    /** الجدول اليومي (علي 2026-12-24): 10 صور + 10 ريلز + 10 تعليقات والحالات. تيك توك 4 فيديوهات وصورة: 5 ده حد المسودات في اليوم للتطبيق اللي لسه ما اتوافقش عليه. سناب بيتشارك باليد */
    const PLAN = ['facebook' => ['per_day' => 10, 'vid_day' => 10, 'com_day' => 10, 'story' => 1], 'instagram' => ['per_day' => 10, 'vid_day' => 10, 'com_day' => 10, 'story' => 1], 'tiktok' => ['per_day' => 1, 'vid_day' => 4], 'youtube' => ['per_day' => 0, 'vid_day' => 5], 'snapchat' => ['per_day' => 5, 'vid_day' => 5]];
    /** يوم الافتتاح: صورة وريل بالتبادل كل 12 دقيقة لحد نص الليل. بترجع true لو الحساب ده ماشي بنظام الافتتاح دلوقتي */
    static function launch($ch) {
        if (self::$w !== 'esoo' || !in_array($ch['p'], ['facebook', 'instagram'], true)) return false;
        $o = get_option('esoo_launch', []); if (!is_array($o) || ($o['until'] ?? 0) <= time()) return false; $id = $ch['id']; $n = (int) ($o['n'][$id] ?? 0);
        if ($n >= $o['cap'] || time() - (int) ($o['at'][$id] ?? 0) < $o['gap'] || (int) ($ch['hold'] ?? 0) > time()) return true;
        $it = self::pick($ch, [], $n % 2 === 0) ?: self::pick($ch, [], false); if (!$it) return true;
        $o['n'][$id] = $n + 1; $o['at'][$id] = time(); update_option('esoo_launch', $o, false); self::enqueue($ch, $it); return true;
    }
    static function chans() { return array_map(function ($c) { return $c + ['vid_day' => 0, 'com_day' => 0]; }, self::get(self::CH)); }
    static function plan_up() {   // الحسابات المربوطة قبل الجدول الجديد بتاخده مرة واحدة
        if (self::$w !== 'esoo') return;
        if ((int) get_option('esoo_plan10') === 1) {   // تيك توك فيديو أكتر من الصور
            update_option('esoo_plan10', 2, false); self::put(self::CH, array_map(function ($c) { return $c['p'] === 'tiktok' ? array_merge($c, self::PLAN['tiktok']) : $c; }, self::get(self::CH)));
        }
        if (!get_option('esoo_plan10')) {   // علي 2026-12-24: 10 صور + 10 ريلز + الحالات على مدار اليوم، وأول يوم دفعة كبيرة
            update_option('esoo_plan10', 2, false); update_option('esoo_plan5', 1, false);
            self::put(self::CH, array_map(function ($c) { return array_merge($c, self::PLAN[$c['p']] ?? []); }, self::get(self::CH)));
            self::put(self::CFG, ['from' => 9, 'to' => 24] + self::get(self::CFG));
            $end = (new DateTime('tomorrow', new DateTimeZone(self::TZ)))->getTimestamp(); update_option('esoo_launch', ['until' => $end, 'gap' => 720, 'cap' => 20, 'n' => [], 'at' => []], false);
        }
        if (get_option('esoo_plan5')) return; update_option('esoo_plan5', 1, false);
        self::put(self::CH, array_map(function ($c) { return array_merge($c, self::PLAN[$c['p']] ?? []); }, self::get(self::CH)));
    }
    static function has($p, $ext) { foreach (self::chans() as $c) if ($c['p'] === $p && (string) $c['ext'] === (string) $ext) return true; return false; }
    static function add($p, $ext, $name, $auth) {
        $c = self::chans(); $f = false;
        foreach ($c as &$x) if ($x['p'] === $p && (string) $x['ext'] === (string) $ext) { $x['name'] = $name; $x['auth'] = $auth; $x['note'] = ''; unset($x['hold']); $f = true; }
        unset($x);
        if (!$f) $c[] = ['id' => $p . '-' . $ext, 'p' => $p, 'ext' => (string) $ext, 'name' => $name, 'auth' => $auth, 'added' => time(), 'on' => in_array($p, ['instagram', 'youtube'], true) ? 1 : 0, 'story' => $p === 'instagram' ? 1 : 0] + (self::PLAN[$p] ?? ['per_day' => 2]);   // مقفول لحد ما علي يشغّله
        self::put(self::CH, $c);
    }
    static function save_ch($ch) { $c = self::chans(); foreach ($c as &$x) if ($x['id'] === $ch['id']) foreach (['auth', 'tt_mode', 'note', 'last', 'hold', 'com_off'] as $k) if (isset($ch[$k])) $x[$k] = $ch[$k]; unset($x); self::put(self::CH, $c); }
    /**
     * حارس العزل، بيتنادى من MWC_Social::upsert قبل أي حفظ. true = الحساب ده بتاع أكسجين كمّل عادي.
     * $ws = «esoo» لو الربط اتفتح من صفحة ESOO، و$pg = صفحة الفيسبوك اللي الانستجرام مربوط بيها.
     */
    static function route($p, $ext, $name, $auth, $ws, $pg) {
        $own = '';
        foreach (self::wss() as $w) if (self::on($w, function () use ($p, $ext, $pg) { return self::has($p, $ext) || ($p === 'instagram' && $pg && self::has('facebook', $pg)); })) $own = $w;
        if ($own === '' && (($p === 'facebook' && (string) $ext === self::PAGE) || ($p === 'instagram' && (string) $pg === self::PAGE))) $own = 'esoo';
        if ($own === '' && $ws === '' && $p === 'instagram' && $pg === '' && preg_match('~esoo~i', (string) $name)) $own = 'esoo';   // ربط مباشر بيوزر إيسو من صفحة أكسجين: يروح لإيسو
        if ($own !== '') {
            if ($ws !== '' && $ws !== $own && in_array($p, ['tiktok', 'youtube'], true)) throw new Exception('الحساب ده مربوط بـ«' . (MWC_WS::all()[$own]['name'] ?? $own) . '». سجّل خروج من تيك توك، ادخل بالحساب الصح، واربط تاني.');
            self::on($own, function () use ($p, $ext, $name, $auth) { self::add($p, $ext, $name, $auth); }); return false;
        }
        if ($ws === '' || !isset(MWC_WS::extra()[$ws])) return true;
        foreach (MWC_Social::chans() as $c) if ($c['p'] === $p && (string) ($c['ext'] ?? '') === (string) $ext) {
            if ($p === 'youtube') throw new Exception('دي قناة «' . $c['name'] . '» بتاعة أكسجين مش «' . (MWC_WS::extra()[$ws]['name'] ?? '') . '». اربط تاني واختار قناة الحساب ده.');
            if ($p === 'tiktok') throw new Exception('ده حساب «' . $c['name'] . '» بتاع أكسجين مش «' . (MWC_WS::extra()[$ws]['name'] ?? '') . '». سجّل خروج من تيك توك في المتصفح، ادخل بالحساب الصح، واربط تاني.');
            if ($p === 'instagram' && $pg === '') throw new Exception('ده حساب «' . $c['name'] . '» بتاع أكسجين مش «' . (MWC_WS::extra()[$ws]['name'] ?? '') . '». سجّل خروج من انستجرام، ادخل بالحساب الصح، واربط تاني.');
            return true;   // صفحات أكسجين بترجع مع نفس موافقة ميتا: توكنها يتجدد مكانها
        }
        if ($p === 'tiktok' || $p === 'youtube' || ($p === 'instagram' && $pg === '') || ($ws !== 'esoo' && ($p === 'facebook' || $p === 'instagram'))) self::on($ws, function () use ($p, $ext, $name, $auth) { self::add($p, $ext, $name, $auth); });
        return false;   // أي صفحة تانية مش بتاعتنا هنا ما تتضافش في أي مكان
    }

    /* ---------- النصوص: مصري، لجمهور البحيرة ---------- */
    const LEAD = [
        'hair' => ['شعرك منكوش ومتعبك كل يوم الصبح؟ 🙈', 'نعومة تبان من أول ما تلمسي شعرك ✨', 'فرد الشعر مش كله زي بعضه 💁‍♀️', 'هيشان الشعر ليه حل، بس على حسب نوع شعرك 🌿', 'سيبي المكواة ترتاح شوية 😅', 'الشعر الناعم بيبدأ من تشخيص صح 🔎'],
        'repair' => ['شعرك بيتقصف من الصبغة والحرارة؟ 💔', 'الشعر التالف محتاج علاج مش مجرد كريم 🧴', 'أطراف ناشفة ولون باهت؟ دي رسالة من شعرك 📩', 'رجّعي لشعرك حيويته واحدة واحدة 🌱', 'لو شعرك بيشرب أي زيت ويفضل ناشف، يبقى محتاج جلسة ترطيب 💧', 'قبل ما تقصيه... اسألي الأول ✂️'],
        'skin' => ['بشرتك محتاجة تتنفس 🫧', 'النضارة مش فلتر ✨', 'اعرفي نوع بشرتك قبل ما تشتري أي منتج 🧴', 'تنضيف البشرة الصح بيفرق من جواها 🌸', 'الرؤوس السودا مش بتروح بالعصر 🙅‍♀️', 'دلّعي بشرتك، تستاهل 💗'],
        'tips' => ['معلومة صغيرة هتفرق مع شعرك 💡', 'غلطة بنعملها كلنا مع شعرنا 🙈', 'روتين بسيط تقدري تعمليه من بيتك 🏡', 'احفظي البوست ده هتحتاجيه 📌', 'جرّبيها أسبوعين وقولّيلنا 😍', 'نصيحة النهارده من ESOO 🌿'],
        'bride' => ['فرحك قرب؟ ابدأي بدري 👰', 'العروسة الشاطرة بتجهز شعرها وبشرتها قبلها بشهر 💍', 'عندك مناسبة؟ خلّي شعرك جاهز 🎉', 'إطلالة المناسبة بتبدأ من شعر صحي ✨', 'خطوبة ولا فرح؟ احنا معاكي 💗'],
        'offers' => ['احجزي معادك وسيبي الباقي علينا 💗', 'دلّعي نفسك النهارده 🌸', 'مستنيينك في ESOO ✨', 'معاد واحد يفرق في شعرك 💁‍♀️', 'اسألي قبل ما تقرري، الاستشارة أهم خطوة 📞'],
    ];
    const BODY = [
        'hair' => ['بنشوف نوع شعرك وحالته الأول، وبعدها نقولك الفرد المناسب ليه، عشان النتيجة تبقى طبيعية والشعر يفضل صحي.', 'لو شعرك مصبوغ أو معمول له فرد قبل كده، قوليلنا من الأول. ده بيغيّر الاختيار والمدة.', 'بعد الفرد: شامبو من غير سلفات، وابعدي عن الحرارة العالية، وبلسم مع كل غسلة.', 'النعومة بتطول لما تهتمي بيها في البيت. هنقولك على الروتين خطوة بخطوة.'],
        'repair' => ['المعالجة الحرارية مع الترطيب بتساعد الشعر الناشف يرجع أنعم ويتسرّح أسهل، وعدد الجلسات على حسب الحالة.', 'قللي المكواة والسشوار، وقصي الأطراف المتقصفة كل فترة، والباقي علينا.', 'الشعر التعبان من الصبغة محتاج ترطيب وبروتين بتوازن، مش واحد فيهم بس.', 'هنفحص شعرك ونقولك بصراحة هو محتاج إيه، وإيه اللي مالوش لازمة.'],
        'skin' => ['تنضيف، ترطيب، وماسك مناسب لنوع بشرتك. ولو عندك حساسية أو حبوب ملتهبة قوليلنا قبل الجلسة.', 'البشرة الدهنية محتاجة ترطيب برضه، بس بمنتج خفيف.', 'واقي الشمس كل يوم، حتى في الشتا وحتى لو مش خارجة كتير.', 'ما تجربيش 5 منتجات مرة واحدة. منتج واحد واستني أسبوعين.'],
        'tips' => ['اغسلي شعرك بمية فاترة مش سخنة، وخلّي آخر شطفة أبرد شوية.', 'سرّحي شعرك من الأطراف لفوق، بمشط واسع، وهو مبلول ببلسم.', 'غيّري كيس المخدة لقماش ناعم زي الستان، الاحتكاك أقل والهيشان أقل.', 'البلسم على الأطراف مش على الفروة، عشان الشعر ما يدهننش بسرعة.', 'ما تربطيش شعرك وهو مبلول، بيبقى أضعف وبيتقطع أسهل.', 'اشربي مية كفاية ونامي كويس، الشعر والبشرة بيبان عليهم.'],
        'bride' => ['قبلها بشهر: ترطيب ومعالجة. قبلها بأسبوعين: تنضيف بشرة. آخر يومين: ما تجربيش أي منتج جديد.', 'نعمل لك خطة بالمواعيد على حسب تاريخ المناسبة.', 'لو ناوية على فرد أو صبغة، سيبي وقت كفاية قبل المناسبة عشان تتطمني على النتيجة.'],
        'offers' => ['كلمينا وقوليلنا مشكلة شعرك أو بشرتك، ونحدد لك المعاد والخدمة المناسبة.', 'فرد وتنعيم، معالجة للشعر التالف، وعناية بالبشرة في مكان واحد.', 'ابعتي سؤالك وهنرد عليكي بالتفاصيل قبل ما تيجي.'],
    ];
    const ASK = ['إيه أكتر حاجة بتضايقك في شعرك؟ اكتبيها في الكومنتات 👇', 'منشني صاحبتك اللي محتاجة الكلام ده 😄', 'احفظي البوست عشان ترجعي له 📌', 'عندك سؤال؟ اكتبيه وهنرد عليكي 💬', 'شعرك أنهي نوع: ناعم ولا كيرلي ولا هايش؟ 👇', 'جربتيها قبل كده؟ قوليلنا 👇'];
    const TAGS = [
        'hair' => ['#فرد_شعر', '#تنعيم_الشعر', '#بروتين_الشعر', '#شعر_ناعم', '#كيراتين', '#هيشان_الشعر'], 'repair' => ['#علاج_الشعر', '#الشعر_التالف', '#ترطيب_الشعر', '#معالجة_حرارية', '#تقصف_الشعر', '#بلسم'],
        'skin' => ['#العناية_بالبشرة', '#تنظيف_بشرة', '#نضارة', '#بشرة_صحية', '#ماسكات', '#سكين_كير'], 'tips' => ['#نصائح_للشعر', '#روتين_العناية', '#نصائح_جمال', '#عناية_بالشعر', '#شعر_صحي', '#هير_كير'],
        'bride' => ['#عروسة', '#تجهيز_عروسة', '#عرايس_2027', '#عرايس_البحيرة', '#فرح', '#ميكب_وشعر'], 'offers' => ['#عروض', '#خصومات', '#احجزي_دلوقتي', '#مركز_تجميل', '#بيوتي_سنتر', '#دلعي_نفسك']];
    /** هاشتاجات من موضوع البوست نفسه (علي 2026-12-24): كلمة في النص ← هاشتاجاتها، والأقرب لأول النص الأول */
    const TOPIC = [
        'كيرلي' => ['#شعر_كيرلي', '#العناية_بالكيرلي', '#نصائح_للشعر'], 'كهرب|شعرك في الشتا' => ['#كهرباء_الشعر', '#العناية_بالشعر', '#نصائح_الشتا'], 'بعد الولادة' => ['#تساقط_الشعر_بعد_الولادة', '#العناية_بالشعر', '#أمهات'], 'وأنا حامل' => ['#الحمل', '#فرد_شعر', '#العناية_بالشعر'],
        'المكياج|مكياجك' => ['#تنظيف_البشرة', '#إزالة_المكياج', '#روتين_الليل'], 'شفايف' => ['#العناية_بالشفاه', '#ترطيب_الشفاه', '#نصائح_الشتا'], 'القمل' => ['#نظافة_الشعر', '#أمهات', '#نصائح_للشعر'], 'شعر بنتك|الأطفال' => ['#شعر_الأطفال', '#أمهات', '#تسريحات_بنات'], 'كام مرة في الأسبوع|كام مرة؟|غسيل الشعر' => ['#غسيل_الشعر', '#روتين_الشعر', '#العناية_بالشعر'],
        'أول مرة تيجي|هتكلفني' => ['#احجزي_دلوقتي', '#مركز_تجميل', '#العناية_بالشعر'], 'وعدس|من طبقك' => ['#تغذية_الشعر', '#شعر_صحي', '#نصائح_للشعر'], 'منتجات ومفيش' => ['#عروض_التجميل', '#العناية_بالشعر', '#خصومات'],
        'خصومات|خصم|عرض النهارده|باقات' => ['#خصومات', '#باقات_العناية_بالشعر', '#عروض_التجميل'], 'عروسة|فرحك|الفرح' => ['#تجهيز_عروسة', '#عروسة', '#عناية_العروسة'],
        'قشرة على|شامبو قشرة|قشرة دهنية' => ['#قشرة_الشعر', '#علاج_القشرة', '#فروة_الرأس'], 'بيقع(?!د)|وقوع الشعر|الوقوع' => ['#تساقط_الشعر', '#علاج_تساقط_الشعر', '#شعر_صحي'],
        'بيزيّت|جذور دهنية|جذورك دهنية' => ['#الشعر_الدهني', '#فروة_الرأس', '#غسيل_الشعر'], 'صبغة|تصبغي|المصبوغ|لون شعرك' => ['#صبغة_الشعر', '#الشعر_المصبوغ', '#عناية_بعد_الصبغة'],
        'حنة' => ['#حنة_الشعر', '#صبغة_الشعر', '#نصائح_للشعر'], 'متقصف|تقصف|أطراف شعرك|الأطراف المتقصفة' => ['#تقصف_الشعر', '#قص_الأطراف', '#علاج_الشعر'],
        'مكواة|الحرارة العالية|السشوار' => ['#مكواة_الشعر', '#واقي_حرارة', '#حماية_الشعر'], 'بعد الفرد|الفرد راح|عملتي فرد' => ['#بعد_الفرد', '#العناية_بعد_الفرد', '#شامبو_خالي_من_السلفات'],
        'فرد ولا|بين الفرد' => ['#فرد_ولا_بروتين', '#بروتين_الشعر', '#فرد_شعر'], 'هايش|هيشان|بينفش|منفوش|منكوش' => ['#هيشان_الشعر', '#تنعيم_الشعر', '#فرد_شعر'],
        'ناشف|ماسك ترطيب|حمام زيت|ترطيب الشعر' => ['#ترطيب_الشعر', '#الشعر_الجاف', '#ماسك_الشعر'], 'التسريح|بتسرّحي|سرّحي|مشط' => ['#تسريح_الشعر', '#تكسر_الشعر', '#نصائح_للشعر'],
        'مبلول|مخدتك|مخدة' => ['#العناية_بالشعر', '#روتين_الليل', '#شعر_صحي'], 'الطرحة|تحت الحجاب' => ['#شعر_المحجبات', '#العناية_بالشعر', '#محجبات'],
        'رؤوس سودا|الرؤوس السودا|المسام' => ['#الرؤوس_السوداء', '#تنظيف_البشرة', '#المسام'], 'حباية|حبوب' => ['#حب_الشباب', '#البشرة_الدهنية', '#روتين_البشرة'],
        'واقي شمس|الشمس|بقع' => ['#واقي_الشمس', '#تصبغات_البشرة', '#العناية_بالبشرة'], 'بتقشّر|بشرتك بتشد|بشرة جافة|جفاف البشرة' => ['#البشرة_الجافة', '#ترطيب_البشرة', '#عناية_الشتا'],
        'بشرتي دهنية|بشرتك دهنية' => ['#البشرة_الدهنية', '#روتين_البشرة', '#ترطيب_البشرة'], 'الفرد بيقعد' => ['#فرد_شعر', '#بعد_الفرد', '#تنعيم_الشعر'], 'هالات|تحت العين' => ['#الهالات_السوداء', '#العناية_بالبشرة', '#روتين_البشرة'], 'إيدك بتنشف|إيديكي|المواعين' => ['#العناية_باليدين', '#ترطيب_البشرة', '#نصائح_جمال'], 'ليمون|ماسكات البيت' => ['#ماسكات_طبيعية', '#العناية_بالبشرة', '#نصائح_للبشرة'], 'غسول|بشرتك' => ['#روتين_البشرة', '#العناية_بالبشرة', '#بشرة_صحية']];
    static function topic($t) {
        $b = []; foreach (self::TOPIC as $re => $x) if (preg_match('~' . $re . '~u', $t, $m, PREG_OFFSET_CAPTURE)) $b[] = [$m[0][1], $x]; usort($b, function ($x, $y) { return $x[0] <=> $y[0]; });
        $o = []; foreach (array_slice($b, 0, 2) as $i => $x) $o = array_merge($o, array_slice($x[1], 0, $i ? 1 : 2)); return array_slice(array_values(array_unique($o)), 0, 3);
    }
    const LOCAL = ['#درشابة', '#سمخراط', '#كفر_غنيم', '#الرحمانية', '#كفر_الشيخ_حسن'];   // مناطق ESOO بس (علي 2026-12-24)
    const TAGMAX = 5;
    const WIDE = ['#البحيرة', '#بنات_البحيرة', '#مصر', '#بنات_مصر'];
    /** كلام الدعوة لكل منصة (علي 2026-12-26): فيسبوك شرح ودعوة للحجز، تيك توك سطر سريع */
    const PROMO = [
        'facebook' => ["💚 في إيسو بنشوف حالتك الأول، وبعدين نقولك اللي يناسبك.\nاتصلي، احكيلنا مشكلتك، واحجزي معادك.", "🌿 النصيحة دي بداية، والباقي بيتحدد لما نشوفك.\nكلمينا واحجزي معادك في إيسو.", "✨ محتارة تبدأي منين؟ احكيلنا في التليفون ونرتبلك أول زيارة.", "📌 احفظي البوست وابعتيه لصاحبتك اللي محتاجاه.\nوللحجز في إيسو كلمينا على الرقم اللي تحت.", "🤍 كل شعر وكل بشرة ليهم طريقة. تعالي نعرف طريقتك إنتي، واحجزي معادك.", "💸 أسعارنا على قد الإيد، والجودة ما بنهزرش فيها.\nقارني براحتك، وكلمينا نقولك عرض النهارده.", "🤫 لسه في تفصيلة صغيرة بتفرق على حسب حالتك.\nكلمينا ونقولك عليها."],
        'tiktok' => ['👇 احكيلنا مشكلتك في الكومنتات، أو كلمينا واحجزي', '💚 احفظي الفيديو وابعتيه لصاحبتك، وللحجز كلمينا', '✨ عايزة تعرفي اللي يناسبك إنتي؟ كلمينا', '🌿 تابعينا، كل يوم نصيحة جديدة، وللحجز كلمينا', '💸 سعر على قد الإيد وجودة تفرح. كلمينا', '🤫 الباقي بيتقال على التليفون. كلمينا']];
    const REACH = ['#اكسبلور', '#نصائح_جمال', '#تيك_توك_مصر'];   // تيك توك: واحد بس للوصول
    static function nth($L, $h, $n = 1) { $L = array_values($L); $c = count($L); $o = []; for ($i = 0; $i < min($n, $c); $i++) $o[] = $L[($h + $i) % $c]; return $o; }
    /** $turn = كام مرة الصورة دي اتنشرت: كل إعادة بتاخد نص مختلف */
    static function caption($it, $p, $turn = 0) {
        $g = self::cfg(); $f = isset(self::folders()[$it['f']]) ? $it['f'] : array_key_first(self::folders()); $h = crc32($it['id']) % 9973 + $turn; $own = trim((string) ($it['cap'] ?? ''));
        $T = array_values(array_filter(preg_split('~[\s,،]+~u', (string) ($g['tags'] ?? '')))); $T = array_map(function ($x) { return '#' . ltrim($x, '#'); }, $T);
        if (self::$w !== 'esoo') {   // حساب جديد: كلامه وهاشتاجاته من إعداداته بس، من غير أي كلام جاهز من حساب تاني
            $L = array_values(array_filter(array_map('trim', explode("\n", (string) ($g['lines'] ?? ''))))); $o = [$own !== '' ? $own : ($L ? self::nth($L, $h)[0] : $g['name'])];
            if (!empty($g['offer_on']) && trim($g['offer']) !== '') $o[] = '🎁 ' . $g['offer']; $c = trim(($g['place'] ? '📍 ' . $g['place'] : '') . ($g['phone'] ? "\n📞 " . $g['phone'] : '')); if ($c !== '') $o[] = $c;
            if ($T) $o[] = implode(' ', self::nth($T, $h, self::TAGMAX)); return implode("\n\n", $o);
        }
        $o = [$own !== '' ? $own : self::nth(self::LEAD[$f], $h)[0] . "\n\n" . self::nth(self::BODY[$f], $h + intdiv($h, 7))[0]];
        if (!empty($g['offer_on']) && trim($g['offer']) !== '' && $own === '' && ($f === 'offers' || $h % 3 === 0)) $o[] = '🎁 ' . $g['offer'];
        if ($own !== '' && !empty($g['offer_on']) && trim($g['offer']) !== '' && $p === 'facebook' && $h % 3 === 0 && !preg_match('~خصم|خصومات|عرض|عروض~u', $own)) $o[] = '🎁 ' . $g['offer'];
        if ($own === '') $o[] = self::nth(self::ASK, $h + 2)[0]; elseif (isset(self::PROMO[$p]) && !preg_match('~احجزي|كلمينا~u', $own)) $o[] = self::nth(self::PROMO[$p], $h)[0];
        $ar = trim((string) ($g['areas'] ?? '')); $snap = $p === 'snapchat';
        if ($snap) {   // سناب: جملة ومكان ورقم وهاشتاجين، 160 حرف بالكتير
            $t = $own !== '' ? trim((string) preg_replace(['~#\S+~u', '~\s+~u'], ['', ' '], $own)) : self::nth(self::LEAD[$f], $h)[0];
            $tail = "\n📍 درشابة، البحيرة\n📞 " . $g['phone'] . "\n" . self::nth(self::TAGS[$f], $h)[0] . ' ' . self::nth(self::LOCAL, $h)[0]; $room = 160 - mb_strlen($tail);
            if (mb_strlen($t) > $room) { $q = mb_substr($t, 0, $room); $sp = (int) mb_strrpos($q, ' '); $t = $sp > 15 ? mb_substr($q, 0, $sp) : $q; } return $t . $tail;
        }
        $o[] = $p === 'tiktok' ? "📞 للحجز: " . $g['phone'] . "\n📍 " . $g['place'] : "📍 " . $g['place'] . ($ar !== '' ? "\n🚗 قريبين من: " . $ar : '') . "\n📞 للحجز: " . $g['phone'];
        $n = ['facebook' => [3, 2], 'instagram' => [6, 5], 'tiktok' => [3, 2], 'snapchat' => [2, 1], 'wagroup' => [0, 0], 'wastatus' => [0, 0]][$p] ?? [3, 2];
        if ($n[0]) {   // 5 هاشتاجات بالكتير على أي منصة (علي 2026-12-24، وده حد تيك توك وانستجرام): خدمتين + بلدين + واحد من إعدادات الحساب أو المحافظة
            $tp = self::topic($o[0]); $tg = array_merge($tp ?: self::nth(self::TAGS[$f], $h, 2), self::nth(self::LOCAL, $h, count($tp) > 2 ? 1 : 2), $T ? self::nth($T, $h) : self::nth(self::WIDE, $h)); if ($p === 'tiktok') { $tg = array_values(array_unique($tg)); array_splice($tg, self::TAGMAX - 1, 0, self::nth(self::REACH, $h)); }
            $o[] = implode(' ', array_slice(array_values(array_unique($tg)), 0, self::TAGMAX));
        }
        return implode("\n\n", $o);
    }

    /* ---------- الدور والجدول ---------- */
    /** الأقل نشرًا على الحساب ده، والفيديو الجديد الأول، ومن قسم غير آخر قسم اتنشر */
    /** مكان النشر لكل ملف: '' الكل، soc المنصات بس، wa حالات وجروبات الواتساب بس (علي 2026-12-27) */
    static function fits($x, $p) { $t = (string) ($x['to'] ?? ''); return $t === '' || ($t === 'wa') === in_array($p, ['wagroup', 'wastatus'], true); }
    static function pick($ch, $skip = [], $vid = null) {
        $L = array_values(array_filter(self::get(self::LIB), function ($x) use ($skip, $ch) { return !in_array($x['id'], $skip, true) && empty($x['off']) && empty($x['mus']) && self::fits($x, $ch['p']); })); if (!$L) return null;
        $u = function ($x) use ($ch) { return (int) ($x['used'][$ch['id']] ?? 0); };
        if ($vid !== false) {
            $V = array_values(array_filter($L, function ($x) { return self::is_video($x['file']); }));
            $N = array_values(array_filter($V, function ($x) use ($u) { return !$u($x); }));
            if (!$N && $vid) $N = array_values(array_filter($V, function ($x) use ($ch) { return (int) ($x['lat'][$ch['id']] ?? 0) < time() - 14 * DAY_IN_SECONDS; }));   // الجديد خلص: يتعاد بس اللي عدى عليه أسبوعين، وبنص مختلف
            if ($N) { $L = $N; $vid = true; } elseif ($vid) return null;
        }
        if (!$vid) $L = array_values(array_filter($L, function ($x) { return !self::is_video($x['file']); })); if (!$L) return null;
        $min = min(array_map($u, $L)); $L = array_values(array_filter($L, function ($x) use ($u, $min) { return $u($x) === $min; }));
        // المميز (الحلقات 3D وصورها) بيسبق القديم، وبين كل اتنين ساعتين ونص على نفس القناة عشان يتوزعوا على اليوم
        $la = 0; foreach (self::get(self::LIB) as $x) if (!empty($x['top']) && self::is_video($x['file']) === (bool) $vid) $la = max($la, (int) ($x['lat'][$ch['id']] ?? 0));
        if ($la < time() - 9000) { $tp = array_values(array_filter($L, function ($x) { return !empty($x['top']); })); if ($tp) return $tp[0]; } elseif ($rs = array_values(array_filter($L, function ($x) { return empty($x['top']); }))) $L = $rs;
        $ks = array_keys(self::folders()); $at = array_search($ch['lastf'] ?? '', $ks, true); $at = $at === false ? -1 : $at;
        for ($i = 1; $i <= count($ks); $i++) foreach ($L as $x) if ($x['f'] === $ks[($at + $i) % count($ks)]) return $x;
        return $L[0];
    }
    /** اللي نزل آخر 24 ساعة على حساب تاني من نفس المنصة: الحساب ده ياخد غيره */
    static function sibs($ch) {
        $s = []; foreach (self::chans() as $c) if ($c['p'] === $ch['p'] && $c['id'] !== $ch['id']) $s[] = $c['id']; if (!$s) return []; $o = [];
        foreach (self::get(self::LIB) as $x) foreach ($s as $i) if ((int) ($x['lat'][$i] ?? 0) > time() - DAY_IN_SECONDS) { $o[] = $x['id']; break; } return $o;
    }
    static function mark($id, $ch) {
        $L = self::get(self::LIB); $f = '';
        foreach ($L as &$x) if ($x['id'] === $id) { $x['used'][$ch] = (int) ($x['used'][$ch] ?? 0) + 1; $x['lat'][$ch] = time(); $f = $x['f']; } unset($x); self::put(self::LIB, $L);
        $c = self::chans(); foreach ($c as &$y) if ($y['id'] === $ch) $y['lastf'] = $f; unset($y); self::put(self::CH, $c);
    }
    static function enqueue($ch, $it) {
        $turn = (int) ($it['used'][$ch['id']] ?? 0);
        if ($ch['p'] === 'snapchat') {   // سناب: باقة جاهزة للمشاركة من الموبايل لحد ما Snap توافق على الـAPI
            $S = self::get(self::SNAP); array_unshift($S, ['id' => wp_generate_password(8, false), 'it' => $it['id'], 'cap' => self::caption($it, 'snapchat', $turn), 'at' => time(), 'done' => 0]); self::put(self::SNAP, array_slice($S, 0, 60));
        } else {
            $q = self::get(self::Q); $v = self::is_video($it['file']);
            $q[] = ['ch' => $ch['id'], 'it' => $it['id'], 'fmt' => $v ? 'reel' : 'post', 'turn' => $turn];
            if (!empty($ch['story']) && in_array($ch['p'], ['facebook', 'instagram'], true)) $q[] = ['ch' => $ch['id'], 'it' => $it['id'], 'fmt' => 'story', 'turn' => $turn];
            self::put(self::Q, $q);
        }
        self::mark($it['id'], $ch['id']);
    }
    static function due($n, $mins, $from, $to, $off = 0) { if ($n < 1) return 0; $step = max(1, ($to - $from) * 60 / $n); $m = $mins - $from * 60 - $off * $step; return $m < 0 ? 0 : min($n, (int) floor($m / $step) + 1); }
    static function tick() { foreach (self::wss() as $w) self::on($w, function () { try { self::tick1(); } catch (Throwable $e) { self::log('', 'النظام', false, $e->getMessage()); } }); }
    static function tick1() {
        self::plan_up(); self::reseed(); self::fresh(); self::calm(); self::upgrade(); self::refill(); $g = self::cfg(); $now = new DateTime('now', new DateTimeZone(self::TZ)); $day = $now->format('Y-m-d'); $mins = (int) $now->format('G') * 60 + (int) $now->format('i');
        foreach (self::chans() as $ch) {
            if (empty($ch['on'])) continue;
            if (self::launch($ch)) continue;
            // البوستات والريلز كل واحد بعدّاده، والريلز في نص المسافة بين البوستات عشان ما ينزلوش مع بعض
            foreach ([['per_day', 'n', 0, false], ['vid_day', 'nv', .5, true]] as [$k, $cnt, $off, $vid]) {
                $due = $mins >= (int) $g['to'] * 60 ? 0 : self::due(MWC_Social::warm($ch, $ch[$k]), $mins, (int) $g['from'], (int) $g['to'], $off);
                $done = ($ch['day'] ?? '') === $day ? (int) ($ch[$cnt] ?? 0) : 0; if ($done >= $due) continue;
                $c = self::chans(); foreach ($c as &$x) if ($x['id'] === $ch['id']) { if (($x['day'] ?? '') !== $day) { $x['n'] = $x['nv'] = $x['nc'] = 0; } $x['day'] = $day; $x[$cnt] = $due; $ch = $x; } unset($x); self::put(self::CH, $c);   // اللي فات ما يتعوضش دفعة واحدة
                if ((int) ($ch['hold'] ?? 0) > time()) continue;
                if ($it = self::pick($ch, self::sibs($ch), $vid) ?: self::pick($ch, [], $vid)) self::enqueue($ch, $it);
            }
        }
        self::drain();
    }
    static function drain() {
        $q = self::get(self::Q); if (!$q || get_transient('esoo_lock')) return; set_transient('esoo_lock', 1, 170); @set_time_limit(170); @ignore_user_abort(true);
        $hd = []; foreach (self::chans() as $c) $hd[$c['id']] = (int) ($c['hold'] ?? 0); $sa = (array) get_option(self::k('esoo_st_at'), []);   // المنصة واصلة حدها: الدور يستنى ما يضيعش، والحالات بينها 4 دقايق مهما اتداس على الزرار
        $i = null; foreach ($q as $k => $x) if (($x['due'] ?? 0) <= time() && ($hd[$x['ch']] ?? 0) <= time() && time() - (int) ($sa[($x['fmt'] === 'story' ? '' : ($x['fmt'] === 'comment' ? 'c:' : 'p:')) . $x['ch']] ?? 0) >= (['story' => 145, 'comment' => 0][$x['fmt']] ?? (count($q) > 6 && strpos($x['ch'], 'facebook') === 0 ? 290 : 0))) { $i = $k; break; }
        if ($i === null) { delete_transient('esoo_lock'); return; }
        $j = $q[$i]; if ($j['fmt'] !== 'comment') { $sa[($j['fmt'] === 'story' ? '' : 'p:') . $j['ch']] = time(); update_option(self::k('esoo_st_at'), $sa, false); } unset($q[$i]); self::put(self::Q, array_values($q));
        $ch = null; foreach (self::chans() as $c) if ($c['id'] === $j['ch']) $ch = $c; $it = self::item($j['it']);
        if ($ch && $it) {
            $t = (self::is_video($it['file']) ? '🎬 ' : '') . ['post' => 'بوست', 'reel' => 'ريلز', 'story' => 'ستوري', 'comment' => 'تعليق'][$j['fmt']] . ' • ' . (self::folders()[$it['f']] ?? '');
            try {
                $id = $j['fmt'] === 'comment' ? self::comment($ch, $it, $j) : self::send($ch, $it, $j); if (in_array($j['fmt'], ['post', 'reel'], true)) self::comment_later($ch, $it, $j, (string) $id); $ch['last'] = ['at' => time(), 'ok' => 1, 'msg' => '']; self::log($ch['name'] . ' (' . self::P[$ch['p']] . ')', $t, true, (string) $id);
            } catch (MWC_Later $l) {
                $j = array_merge($j, $l->data); $j['due'] = time() + $l->wait; $j['tries'] = (int) ($j['tries'] ?? 0) + 1;
                if ($j['tries'] < 30) { $q = self::get(self::Q); $q[] = $j; self::put(self::Q, $q); } else self::log($ch['name'], $t, false, 'المنصة ما خلّصتش تجهيز الملف');
            } catch (Throwable $e) {
                if ($j['fmt'] === 'comment') {   // التعليق ما يوقفش النشر: لو الصلاحية ناقصة بيقف لوحده ويقول السبب
                    $ch['com_off'] = time() + DAY_IN_SECONDS; if (preg_match('~permission|صلاحي|#200|#10~iu', $e->getMessage())) $ch['note'] = 'التعليقات محتاجة صلاحية «إدارة تفاعل الصفحة» من فيسبوك'; self::save_ch($ch); self::log($ch['name'] . ' (' . self::P[$ch['p']] . ')', $t, false, $e->getMessage()); delete_transient('esoo_lock'); return;
                }
                $hr = strpos($e->getMessage(), '(#4)') !== false ? 1.25 : MWC_Social::limit_hours($e->getMessage());   // حد فيسبوك للتطبيق بيتحسب على آخر ساعة
                if ($hr) { $ch['hold'] = time() + (int) ($hr * 3600); if ((int) ($j['lt'] ?? 0) < 4) { $j['lt'] = (int) ($j['lt'] ?? 0) + 1; $q = self::get(self::Q); array_unshift($q, $j); self::put(self::Q, $q); } }
                $ch['last'] = ['at' => time(), 'ok' => 0, 'msg' => mb_substr($e->getMessage(), 0, 200)]; self::log($ch['name'] . ' (' . self::P[$ch['p']] . ')', $t, false, $e->getMessage());
            }
            self::save_ch($ch);
        }
        delete_transient('esoo_lock');
    }
    /* ---------- أول تعليق من الصفحة نفسها على بوستها: سؤال يفتح كلام ---------- */
    const COM = [
        'hair' => ['شعرك أنهي نوع: ناعم ولا كيرلي ولا هايش؟ اكتبيلنا 👇', 'آخر مرة عملتي فرد كانت إمتى؟ 💬', 'إيه أكتر حاجة بتخليكي تترددي في الفرد؟ اسألينا هنا', 'شعرك مصبوغ؟ قوليلنا الأول قبل ما تختاري'],
        'repair' => ['شعرك بيتقصف من الأطراف ولا بينشف كله؟ 👇', 'بتستخدمي مكواة كام مرة في الأسبوع؟ بصراحة 😅', 'جربتي حمام زيت قبل كده؟ فرق معاكي؟', 'احكيلنا مشكلة شعرك في كلمتين 💬'],
        'skin' => ['بشرتك دهنية ولا جافة ولا مختلطة؟ 👇', 'بتحطي واقي شمس كل يوم؟ أيوه ولا لأ 🙈', 'إيه أول منتج بتستخدميه الصبح؟ 💬', 'عندك سؤال عن بشرتك؟ اكتبيه هنا'],
        'tips' => ['كنتي عارفة المعلومة دي قبل كده؟ 👇', 'جربيها وارجعي قوليلنا 😍', 'أنهي نصيحة تحبي نتكلم عنها المرة الجاية؟', 'منشني صاحبتك اللي بتعمل الغلطة دي 😄'],
        'bride' => ['فرحك إمتى؟ اكتبي الشهر ونقولك تبدأي منين 💍', 'أكتر حاجة قلقاكي في تجهيزات العروسة؟ 👇', 'مبروك مقدمًا لكل عروسة هنا 🎉 معادكم إمتى؟', 'منشني العروسة اللي في المجموعة 👰'],
        'offers' => ['عايزة تعرفي التفاصيل؟ اكتبي «مهتمة» 💗', 'تحبي معاد الصبح ولا العصر؟ 👇', 'عندك سؤال قبل الحجز؟ اكتبيه هنا', 'إنتي من أنهي منطقة؟ درشابة ولا سمخراط ولا الرحمانية؟ 📍']];
    static function comment_later($ch, $it, $j, $pid) {
        if ((int) $ch['com_day'] < 1 || !in_array($ch['p'], ['facebook', 'instagram'], true) || !preg_match('~^\d+(_\d+)?$~', $pid) || (int) ($ch['com_off'] ?? 0) > time()) return;
        $day = (new DateTime('now', new DateTimeZone(self::TZ)))->format('Y-m-d'); $go = false;
        $c = self::chans(); foreach ($c as &$x) if ($x['id'] === $ch['id'] && (($x['cday'] ?? '') !== $day || (int) ($x['nc'] ?? 0) < (int) $x['com_day'])) { $x['nc'] = ($x['cday'] ?? '') === $day ? (int) ($x['nc'] ?? 0) + 1 : 1; $x['cday'] = $day; $x['ci'] = (int) ($x['ci'] ?? 0) + 1; $go = $x['ci']; } unset($x);
        if (!$go) return; self::put(self::CH, $c); $q = self::get(self::Q); $q[] = ['ch' => $ch['id'], 'it' => $it['id'], 'fmt' => 'comment', 'pid' => $pid, 'turn' => $go, 'due' => time() + 420]; self::put(self::Q, $q);
    }
    static function comment($ch, $it, $j) {
        $L = self::COM[$it['f']] ?? null; if (!$L || self::$w !== 'esoo') return '-';
        $r = MWC_Social::http('POST', MWC_Social::gc($ch, $j['pid'] . '/comments'), ['body' => ['message' => $L[((int) $j['turn']) % count($L)], 'access_token' => $ch['auth']['token'] ?? '']]); return $r['id'] ?? 'ok';
    }
    /** علي 2026-12-25: «حرّك الطابور وانشر الجديد». المكرر بيتبدل بالجديد اللي لسه ما نزلش، والمواعيد المتأخرة بتتقرب، و10 صور جديدة بوستات */
    static function refill() {
        if (self::$w !== 'esoo' || get_option('esoo_refill1')) return; update_option('esoo_refill1', time(), false); $L = self::get(self::LIB); $q = self::get(self::Q); $seen = []; $has = []; foreach ($q as $j) $has[$j['it']] = 1;
        $N = array_values(array_filter($L, function ($x) use (&$has) { return !self::is_video($x['file']) && empty($x['off']) && empty($has[$x['id']]) && !array_sum((array) $x['used']); })); usort($N, function ($a, $b) { return $b['at'] <=> $a['at']; }); $o = [];
        foreach ($q as $j) { $k = $j['ch'] . $j['it'] . $j['fmt']; if ($j['fmt'] !== 'comment' && isset($seen[$k])) { if (!$N) continue; $j['it'] = array_shift($N)['id']; $j['turn'] = 0; $k = $j['ch'] . $j['it'] . $j['fmt']; } $seen[$k] = 1; if ($j['fmt'] === 'story') unset($j['due']); $o[] = $j; }
        foreach (self::chans() as $c) if ($c['p'] === 'facebook' && !empty($c['on'])) foreach (array_splice($N, 0, 10) as $x) { $o[] = ['ch' => $c['id'], 'it' => $x['id'], 'fmt' => 'post', 'turn' => 0]; self::mark($x['id'], $c['id']); }
        self::put(self::Q, $o);
    }
    /** صور الأيقونة القديمة بتقف أول ما صور المشكلة والعلاج تبقى 18 أو أكتر */
    static function upgrade() {
        if (self::$w !== 'esoo' || get_option('esoo_up2')) return; $L = self::get(self::LIB); $n = 0; foreach ($L as $x) if (!self::is_video($x['file']) && empty($x['off']) && preg_match('~^u[a-z0-9]{9}\.jpg$~', $x['file'])) $n++; if ($n < 18) return;
        update_option('esoo_up2', time(), false); $V = []; foreach ($L as &$x) if (preg_match('~^(hair|repair|skin|tips|bride|offers)-\d\d\.jpg$~', $x['file'])) { $x['off'] = 1; $V[] = $x['id']; } unset($x); self::put(self::LIB, $L);
        $N = []; foreach ($L as $x) if (!self::is_video($x['file']) && empty($x['off'])) $N[] = $x['id']; $i = 0; self::put(self::Q, array_map(function ($j) use ($V, $N, &$i) { if (in_array($j['it'], $V, true) && $N) $j['it'] = $N[$i++ % count($N)]; return $j; }, self::get(self::Q)));
    }
    /** دفعة الافتتاح خلّصت حد طلبات فيسبوك في الساعة: بتقف، والنشر يرجع لجدول اليوم */
    static function calm() {
        if (self::$w !== 'esoo' || get_option('esoo_calm')) return; update_option('esoo_calm', time(), false); update_option('esoo_launch', [], false);
        $c = self::chans(); foreach ($c as &$x) if ($x['p'] === 'facebook' && (int) ($x['hold'] ?? 0) > time()) $x['hold'] = min((int) $x['hold'], max(time() + 600, (int) ($x['last']['at'] ?? time()) + 4500)); unset($x); self::put(self::CH, $c);
    }
    /** علي 2026-12-24 (بالليل): لا أناشيد ولا صور متحولة لفيديو ولا فوازير وحكايات ورسايل. مرة واحدة: كل الفيديوهات القديمة بتقف وطوابير الأناشيد بتتفضى */
    static function fresh() {
        if (self::$w !== 'esoo' || get_option('esoo_fresh')) return; update_option('esoo_fresh', time(), false); $L = self::get(self::LIB); $V = [];
        $no = ['skin-15', 'tips-15', 'tips-14', 'hair-14', 'repair-14', 'repair-15', 'hair-11', 'tips-11', 'tips-12', 'tips-13', 'skin-11', 'hair-12'];   // فوازير وأمثال وحكايات
        foreach ($L as &$x) if (self::is_video($x['file']) || in_array(pathinfo($x['file'], PATHINFO_FILENAME), $no, true)) { $x['off'] = 1; $V[] = $x['id']; } unset($x); self::put(self::LIB, $L);
        self::put(self::Q, array_values(array_filter(self::get(self::Q), function ($j) use ($V) { return $j['fmt'] === 'comment' || !in_array($j['it'], $V, true); })));
        if (class_exists('MWC_Audio')) { $J = get_option(MWC_Audio::JOBS, []); if (is_array($J)) update_option(MWC_Audio::JOBS, array_filter($J, function ($x) { return empty($x['path']); }), false); }
        if (class_exists('MWC_Social')) { $J = get_option(MWC_Social::VID, []); if (is_array($J)) update_option(MWC_Social::VID, array_filter($J, function ($x) { return ($x['f'] ?? '') !== 'esoo'; }), false); }
    }
    /** علي 2026-12-24: من غير موسيقى خالص. أي فيديو عليه علامة mus ما يتنشرش لحد ما صوته يتبدل بنشيد على الـVPS */
    static function nomusic() {
        if (self::$w !== 'esoo' || !class_exists('MWC_Audio')) return; $L = self::get(self::LIB);
        if (!get_option('esoo_nomusic')) { update_option('esoo_nomusic', time(), false); foreach ($L as &$x) if (self::is_video($x['file'])) $x['mus'] = 1; unset($x); self::put(self::LIB, $L); }
        $W = array_filter($L, function ($x) { return !empty($x['mus']); }); if (!$W) return; $J = get_option(MWC_Audio::JOBS, []); $J = is_array($J) ? $J : []; $b = self::base(); $ch = false;
        foreach ($W as $x) { $id = 'e' . substr(sha1($x['id']), 0, 16); if (isset($J[$id]) || !is_file($b['dir'] . '/' . $x['file'])) continue; $J[$id] = ['type' => 'dub', 'n' => '', 'path' => $b['dir'] . '/' . $x['file'], 'url' => $b['url'] . '/' . rawurlencode($x['file']), 'it' => $x['id'], 'force' => 1, 'at' => time()]; $ch = true; }
        if ($ch) update_option(MWC_Audio::JOBS, $J, false);
    }
    static function cleaned($id) {   // مسودات تيك توك اللي كانت بموسيقى بيتبعت بدالها النسخة النضيفة
        $L = self::get(self::LIB); foreach ($L as &$x) if ($x['id'] === $id) { unset($x['mus']); foreach (array_keys((array) $x['used']) as $k) if (strpos($k, 'tiktok-') === 0) $x['used'][$k] = 0; } unset($x); self::put(self::LIB, $L);
    }
    /** الصورة بتتحول لفيديو قصير بنشيد (علي 2026-12-24): حالات فيسبوك وانستجرام وصور تيك توك. الرسم على الـVPS بنفس خط فيديوهات الصور، والأناشيد مفتوحة الترخيص. بيرجع اسم الملف أو null لو لسه بيتعمل */
    static function nash($it) {
        $b = self::base(); $id = md5('nash|' . self::$w . '|' . $it['id']); $n = 'nash-' . $id . '.mp4'; if (is_file($b['dir'] . '/' . $n)) return $n;
        $out = MWC_Social::vid_path($id); if (is_file($out)) { if (@rename($out, $b['dir'] . '/' . $n) || (@copy($out, $b['dir'] . '/' . $n) && @unlink($out))) return $n; return null; }
        $j = get_option(MWC_Social::VID, []); $j = is_array($j) ? $j : []; if (empty($j[$id])) { $u = $b['url'] . '/' . rawurlencode($it['file']); $j[$id] = ['f' => 'esoo', 'n' => 'nash-' . $it['id'], 'path' => $b['dir'] . '/' . $it['file'], 'url' => $u, 'urls' => [$u, $u, $u, $u], 'at' => time()]; update_option(MWC_Social::VID, $j, false); }
        return null;
    }
    /** تجهيز بدري: 4 صور في المرة عشان طابور أكسجين ما يتأخرش */
    static function nash_warm() {
        if (self::$w !== 'esoo' || !class_exists('MWC_Audio')) return; $k = 0; foreach ((array) get_option(MWC_Social::VID, []) as $x) if (($x['f'] ?? '') === 'esoo') $k++;
        foreach (self::get(self::LIB) as $it) { if ($k >= 4) return; if (self::is_video($it['file']) || !empty($it['off'])) continue; $id = md5('nash|' . self::$w . '|' . $it['id']); if (is_file(self::base()['dir'] . '/nash-' . $id . '.mp4')) continue; $done = is_file(MWC_Social::vid_path($id)); self::nash($it); if (!$done) $k++; }
    }
    /** حالات بس، دلوقتي: n صورة بنشيد كل كام دقيقة، من غير ما تتحسب على البوستات */
    static function stories(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $n = max(1, min(20, (int) ($p['n'] ?? 10))); $k = 0; $L = array_values(array_filter(self::get(self::LIB), function ($x) { return !self::is_video($x['file']) && empty($x['off']); }));
        foreach (self::chans() as $ch) {
            if (empty($ch['on']) || !in_array($ch['p'], ['facebook', 'instagram'], true)) continue; $key = 'st:' . $ch['id'];
            usort($L, function ($a, $b) use ($key) { return [(int) ($a['used'][$key] ?? 0), -$a['at'], $a['id']] <=> [(int) ($b['used'][$key] ?? 0), -$b['at'], $b['id']]; });
            foreach (array_slice($L, 0, $n) as $i => $it) { $Q = self::get(self::Q); $Q[] = ['ch' => $ch['id'], 'it' => $it['id'], 'fmt' => 'story', 'turn' => 0, 'due' => time() + $i * 240]; self::put(self::Q, $Q); $all = self::get(self::LIB); foreach ($all as &$x) if ($x['id'] === $it['id']) $x['used'][$key] = (int) ($x['used'][$key] ?? 0) + 1; unset($x); self::put(self::LIB, $all); $k++; }
        }
        return $k ? self::state() + ['stories' => $k] : new WP_Error('bad', 'مفيش حساب فيسبوك أو انستجرام شغال', ['status' => 400]);
    }
    /** حارس العزل: كلام مكيفات أو مدن السعودية ما ينزلش على ESOO مهما حصل */
    const FOREIGN = '~أكسجين|اكسجين|مكيف|تكييف|غرف.?تبريد|(?<!\p{L})(?:ال|ب|ل|و)?(?:مكة|جدة)(?!\p{L})|oxygen|0549423050|0536554731~iu';
    static function send(&$ch, $it, $j) {
        $b = self::base(); $file = $b['dir'] . '/' . $it['file']; if (!is_file($file)) throw new Exception('الملف مش موجود في المكتبة');
        $url = $b['url'] . '/' . rawurlencode($it['file']); $cap = self::caption($it, $ch['p'], (int) ($j['turn'] ?? 0)); $v = self::is_video($it['file']);
        if (!empty($it['mus'])) throw new Exception('اتوقف: الفيديو لسه فيه موسيقى');
        if (self::$w === 'esoo' && preg_match(self::FOREIGN, $cap)) throw new Exception('اتمنع: النص فيه كلام خاص بأكسجين');
        if ($v && !empty($it['off'])) throw new Exception('اتوقف: الفيديو ده متشال من النشر');
        $k = 0; $cap = trim((string) preg_replace_callback('~[ \t]*#[^\s#]+~u', function ($m) use (&$k) { return ++$k > self::TAGMAX ? '' : $m[0]; }, $cap));   // حتى لو كاتب هاشتاجات بإيدك
        if ($ch['p'] === 'wagroup' || $ch['p'] === 'wastatus') return self::wa_send($ch, $it, $url, $cap, $v);
        if ($ch['p'] === 'tiktok') { MWC_Social::tt_fresh($ch); return $v ? MWC_Social::tt_video($ch, $url, $cap) : MWC_Social::tt_post($ch, $url, $cap); }
        if ($ch['p'] === 'youtube') return self::yt($ch, $file, $cap, $v);
        $id = MWC_Social::media($ch, $j, $file, $url, $cap, $v, $j['fmt']); if ($id === false) throw new Exception('المنصة دي مالهاش النوع ده'); return $id;
    }

    /** كلمة البحث المناسبة لموضوع الفيديو (بعد الجملة الخاطفة في عنوان يوتيوب) */
    static function ykw($cap) {
        if (self::$w !== 'esoo') return ''; $x = strtok($cap, "\n") . ' ' . mb_substr($cap, 0, 260);
        foreach (['قشرة|قشور' => 'علاج قشرة الشعر', 'تساقط|بيقع' => 'تساقط الشعر', 'عروسة|فرحي|فرحها' => 'تجهيز العروسة', 'فرد' => 'فرد الشعر', 'بروتين|بيض ومايونيز|خلطة' => 'وصفات الشعر التالف', 'صبغ|حنة' => 'العناية بالشعر المصبوغ', 'مقص|قصّت|قصة أطراف|تقصف|بيقصف' => 'علاج تقصف الشعر', 'عقدة|مشط' => 'فك تشابك الشعر', 'شامبو|غسيل|غسلة' => 'طريقة غسل الشعر', 'زيت|ناشف|جفاف|ترطيب|رطبي|هايش' => 'ترطيب الشعر الجاف', 'بقع|ليمون|اسمرار' => 'بقع الوجه', 'واقي' => 'واقي شمس للوجه', 'رؤوس السودا|الرؤوس' => 'الرؤوس السوداء', 'حب|عصر' => 'حبوب الوجه', 'مسام|فلتر' => 'المسام الواسعة', 'بشر|وش' => 'العناية بالبشرة'] as $r => $k) if (preg_match('~' . $r . '~u', $x)) return $k; return 'العناية بالشعر والبشرة';
    }
    /** يوتيوب (Shorts) بعنوان وكلمات الحساب نفسه: MWC_Social::yt_upload بيكتب كلمات أكسجين، فما بيتنادَاش من هنا */
    static function yt(&$c, $file, $cap, $v) {
        if (!$v) throw new Exception('يوتيوب بياخد فيديوهات بس');
        if (($c['auth']['exp'] ?? 0) < time()) {
            $a = MWC_Social::apps()['google'] ?? []; if (empty($c['auth']['refresh'])) throw new Exception('الربط انتهى، اربط يوتيوب تاني');
            $t = MWC_Social::g_token(['client_id' => $a['id'], 'client_secret' => $a['secret'], 'refresh_token' => $c['auth']['refresh'], 'grant_type' => 'refresh_token']);
            $c['auth']['token'] = $t['access_token']; $c['auth']['exp'] = time() + (int) ($t['expires_in'] ?? 3600) - 120;
        }
        preg_match_all('~#([^\s#]+)~u', $cap, $m); $tags = array_values(array_unique(array_map(function ($x) { return str_replace('_', ' ', $x); }, $m[1])));
        $t = trim((string) preg_replace('~\s+~u', ' ', preg_replace('~https?://\S+|#[^\s#]+|[<>]|[\x{2190}-\x{2BFF}\x{FE0F}\x{1F000}-\x{1FAFF}]~u', '', strtok($cap, "\n"))));
        if (mb_strlen($t) > 88) { $q = mb_substr($t, 0, 88); $sp = (int) mb_strrpos($q, ' '); $t = $sp > 20 ? mb_substr($q, 0, $sp) : $q; }
        $kw = self::ykw($cap); if ($kw !== '') { $t = class_exists('MWC_Titles') ? MWC_Titles::join($t, $kw, 88) : $t; array_unshift($tags, $kw); }
        $h = ['Authorization' => 'Bearer ' . $c['auth']['token']]; $mime = strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mov' ? 'video/quicktime' : 'video/mp4';
        $r = wp_remote_post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', ['timeout' => 60, 'headers' => $h + ['Content-Type' => 'application/json; charset=UTF-8', 'X-Upload-Content-Type' => $mime, 'X-Upload-Content-Length' => (string) filesize($file)],
            'body' => wp_json_encode(['snippet' => ['title' => ($t !== '' ? $t : self::cfg()['name']) . ' #Shorts', 'description' => str_replace(['<', '>'], '', $cap), 'tags' => array_slice($tags, 0, 12), 'categoryId' => '26', 'defaultLanguage' => 'ar', 'defaultAudioLanguage' => 'ar'], 'status' => ['privacyStatus' => 'public', 'selfDeclaredMadeForKids' => false]])]);
        if (is_wp_error($r)) throw new Exception($r->get_error_message());
        $loc = wp_remote_retrieve_header($r, 'location'); if (!$loc) { $b = json_decode(wp_remote_retrieve_body($r), true); throw new Exception('HTTP ' . wp_remote_retrieve_response_code($r) . ': ' . mb_substr((string) ($b['error']['message'] ?? ''), 0, 180)); }
        $o = MWC_Social::http('PUT', $loc, ['timeout' => 160, 'headers' => $h + ['Content-Type' => $mime], 'body' => file_get_contents($file)]);
        $c['note'] = ($o['status']['privacyStatus'] ?? '') === 'public' ? '' : 'يوتيوب نزّل الفيديو «خاص» لحد ما جوجل يراجع التطبيق.';
        return $o['id'] ?? 'ok';
    }

    /* ---------- واتساب الحساب: جروب وحالات، من أرقام الحساب نفسه بس ---------- */
    static function wa_acc($id) { foreach (MWC_Store::accounts(true) as $a) if ((int) $a['id'] === (int) $id && MWC_WS::of($a['id']) === self::$w && !empty($a['active'])) return $a; throw new Exception('رقم الواتساب ده مش مضاف للحساب'); }
    static function evo($acc, $method, $path, $body = null) {
        $e = MWC_Status::evo_cfg($acc); if ($e['base'] === '' || $e['key'] === '') throw new Exception('إعدادات سيرفر الواتساب ناقصة');
        $r = wp_remote_request($e['base'] . str_replace('{i}', rawurlencode($e['inst']), $path), ['method' => $method, 'timeout' => 90, 'headers' => ['apikey' => $e['key'], 'Content-Type' => 'application/json'], 'body' => $body === null ? null : wp_json_encode($body)]);
        if (is_wp_error($r)) throw new Exception($r->get_error_message()); $c = (int) wp_remote_retrieve_response_code($r); $j = json_decode((string) wp_remote_retrieve_body($r), true);
        if ($c >= 300) throw new Exception('واتساب ' . $c . ': ' . mb_substr(wp_json_encode($j['response']['message'] ?? $j['message'] ?? $j, JSON_UNESCAPED_UNICODE), 0, 160)); return is_array($j) ? $j : [];
    }
    static function wa_send($ch, $it, $url, $cap, $v) {
        $a = self::wa_acc($ch['auth']['acc'] ?? 0); if (($a['status'] ?? '') !== 'open') throw new Exception('رقم الواتساب مش متصل. اربطه بالـQR');
        if ($ch['p'] === 'wastatus') { $r = MWC_Status::send_status($a, $url, $cap); if ($r !== true && $r !== '' && $r !== null) throw new Exception((string) $r); return 'حالة'; }
        $r = self::evo($a, 'POST', '/message/sendMedia/{i}', ['number' => $ch['ext'], 'mediatype' => $v ? 'video' : 'image', 'mimetype' => $v ? 'video/mp4' : 'image/jpeg', 'caption' => $cap, 'media' => $url, 'fileName' => $it['file']]);
        return $r['key']['id'] ?? 'ok';
    }
    /** ربط جروب بلينك الدعوة: لو الرقم عضو فيه بيتربط على طول، ولو لأ بيدخل باللينك الأول */
    static function wa_link($p) {
        $a = self::wa_acc($p['acc'] ?? 0); $ph = '0' . substr(preg_replace('/\D/', '', (string) $a['phone']), -10);
        if ($p['app'] === 'wastatus') { self::add('wastatus', (string) $a['id'], $a['label'] ?: $ph, ['acc' => (int) $a['id']]); return; }
        if (!preg_match('~chat\.whatsapp\.com/(?:invite/)?([A-Za-z0-9]{16,})~', (string) ($p['link'] ?? ''), $m)) throw new Exception('حط لينك دعوة الجروب (chat.whatsapp.com/...)');
        $i = self::evo($a, 'GET', '/group/inviteInfo/{i}?inviteCode=' . $m[1]); $jid = (string) ($i['id'] ?? ''); if (strpos($jid, '@g.us') === false) throw new Exception('واتساب ما رجّعش بيانات الجروب');
        try { self::evo($a, 'GET', '/group/findGroupInfos/{i}?groupJid=' . rawurlencode($jid)); } catch (Exception $e) { self::evo($a, 'GET', '/group/acceptInviteCode/{i}?inviteCode=' . $m[1]); }
        self::add('wagroup', $jid, (string) ($i['subject'] ?? 'جروب'), ['acc' => (int) $a['id']]);
    }

    /* ---------- REST ---------- */
    static function routes() {
        foreach (['' => 'state', '/check' => 'check', '/connect' => 'connect', '/channel' => 'channel', '/cfg' => 'cfg_save', '/upload' => 'upload', '/item' => 'item_save', '/now' => 'now', '/stories' => 'stories', '/snap' => 'snap_done'] as $p => $cb)
            register_rest_route(MWC_NS, '/esoo' . $p, ['methods' => $p === '' ? 'GET' : 'POST', 'permission_callback' => ['MWC_Rest', 'auth'],
                'callback' => function (WP_REST_Request $r) use ($cb) { if ($e = MWC_Esoo::guard()) return $e; $w = (string) $r->get_param('mwc_ws'); if (!isset(MWC_WS::extra()[$w])) $w = 'esoo'; return MWC_Esoo::on($w, function () use ($cb, $r) { return MWC_Esoo::$cb($r); }); }]);
    }
    static function state() {
        $b = self::base(); $a = MWC_Social::apps(); $L = [];
        foreach (array_reverse(self::get(self::LIB)) as $x) $L[] = ['id' => $x['id'], 'f' => $x['f'], 'cap' => $x['cap'], 'to' => (string) ($x['to'] ?? ''), 'off' => empty($x['off']) ? 0 : 1, 'mus' => empty($x['mus']) ? 0 : 1, 'v' => empty($x['v']) ? 0 : 1, 'top' => empty($x['top']) ? 0 : 1, 'vid' => self::is_video($x['file']) ? 1 : 0, 'url' => $b['url'] . '/' . rawurlencode($x['file']), 'used' => array_sum((array) $x['used']), 'text' => self::caption($x, 'facebook', max(0, ...array_values(array_map('intval', (array) $x['used']) ?: [0])))];
        $C = array_map(function ($c) { return ['id' => $c['id'], 'p' => $c['p'], 'name' => $c['name'], 'on' => (int) !empty($c['on']), 'per_day' => (int) $c['per_day'], 'vid_day' => (int) $c['vid_day'], 'com_day' => (int) $c['com_day'], 'story' => (int) !empty($c['story']), 'note' => (string) ($c['note'] ?? ''), 'last' => $c['last'] ?? null, 'hold' => max(0, (int) ($c['hold'] ?? 0) - time()) > 0 ? (int) $c['hold'] : 0, 'view' => in_array($c['p'], ['wagroup', 'wastatus'], true) ? '' : ($c['p'] === 'snapchat' ? 'https://www.snapchat.com/add/' . rawurlencode($c['ext']) : MWC_Social::view_url($c))]; }, self::chans());
        $S = []; foreach (self::get(self::SNAP) as $s) if (empty($s['done']) && ($x = self::item($s['it']))) $S[] = ['id' => $s['id'], 'cap' => $s['cap'], 'url' => $b['url'] . '/' . rawurlencode($x['file']), 'vid' => self::is_video($x['file']) ? 1 : 0];
        $W = []; foreach (MWC_Store::accounts() as $x) if (!empty($x['active']) && MWC_WS::of($x['id']) === self::$w) $W[] = ['id' => (int) $x['id'], 'label' => (string) $x['label'], 'phone' => (string) $x['phone'], 'status' => (string) $x['status']];
        return ['ws' => self::$w, 'title' => MWC_WS::extra()[self::$w]['name'] ?? '', 'wa' => $W, 'channels' => $C, 'folders' => self::folders(), 'items' => $L, 'snap' => $S, 'cfg' => self::cfg(), 'queue' => count(self::get(self::Q)), 'qd' => array_count_values(array_map(function ($j) { return explode('-', $j['ch'])[0] . ':' . $j['fmt'] . (self::is_video(self::item($j['it'])['file'] ?? '') ? ':v' : ''); }, self::get(self::Q))), 'log' => array_slice(self::get(self::LOG), 0, 40), 'apps' => ['meta' => !empty($a['meta']['secret']), 'instagram' => !empty($a['instagram']['secret']), 'google' => !empty($a['google']['secret']), 'tiktok' => !empty($a['tiktok']['secret'])]];
    }
    /** فحص حي للربط، ولو انستجرام اتوصل بالصفحة من إعدادات فيسبوك بيتضاف لوحده من غير تسجيل دخول تاني */
    static function check() {
        $o = [];
        foreach (self::chans() as $c) {
            if ($c['p'] !== 'facebook') continue;
            try {
                $r = MWC_Social::http('GET', MWC_Social::g($c['ext']) . '?' . http_build_query(['fields' => 'name,instagram_business_account{id,username}', 'access_token' => $c['auth']['token'] ?? '']), ['timeout' => 15]);
                $o[] = ['ok' => 1, 't' => 'فيسبوك «' . $r['name'] . '»: الربط شغال']; $ig = $r['instagram_business_account'] ?? null;
                if (!empty($ig['id'])) { self::add('instagram', $ig['id'], '@' . ($ig['username'] ?? $ig['id']), $c['auth']); $o[] = ['ok' => 1, 't' => 'انستجرام @' . ($ig['username'] ?? '') . ': اتربط']; }
                else $o[] = ['ok' => 0, 't' => 'انستجرام: مفيش حساب احترافي موصول بالصفحة على فيسبوك لسه'];
            } catch (Exception $e) { $o[] = ['ok' => 0, 't' => 'فيسبوك: ' . $e->getMessage()]; }
        }
        return ['checks' => $o, 'state' => self::state()];
    }
    static function connect(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $k = (string) ($p['app'] ?? '');
        if ($k === 'snapchat') {
            $u = strtolower(preg_replace('~[^A-Za-z0-9._-]~', '', ltrim(trim((string) ($p['name'] ?? '')), '@'))); if (strlen($u) < 3) return new WP_Error('bad', 'اكتب يوزر سناب شات صح', ['status' => 400]);
            self::add('snapchat', $u, '@' . $u, []); return self::state();
        }
        if ($k === 'wagroup' || $k === 'wastatus') { try { self::wa_link($p); } catch (Exception $e) { return new WP_Error('wa', $e->getMessage(), ['status' => 400]); } return self::state(); }
        if (!in_array($k, ['meta', 'instagram', 'tiktok', 'google'], true)) return new WP_Error('bad', 'منصة غير معروفة', ['status' => 400]);
        MWC_Social::$ws = self::$w; return MWC_Social::connect($q);
    }
    static function channel(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $c = self::chans();
        foreach ($c as $i => &$x) { if ($x['id'] !== ($p['id'] ?? '')) continue; if (!empty($p['remove'])) { unset($c[$i]); break; }
            foreach (['on', 'story'] as $k) if (isset($p[$k])) $x[$k] = (int) !empty($p[$k]); foreach (['per_day', 'vid_day', 'com_day'] as $k) if (isset($p[$k])) $x[$k] = max(0, min(15, (int) $p[$k])); }
        unset($x); self::put(self::CH, array_values($c)); return self::state();
    }
    static function cfg_save(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $g = self::cfg();
        foreach (['name', 'phone', 'place', 'areas', 'offer'] as $k) if (isset($p[$k])) $g[$k] = mb_substr(sanitize_text_field((string) $p[$k]), 0, 160);
        foreach (['auto' => 700, 'lines' => 6000, 'tags' => 1500] as $k => $z) if (isset($p[$k])) $g[$k] = mb_substr(sanitize_textarea_field((string) $p[$k]), 0, $z);
        if (isset($p['folders']) && self::$w !== 'esoo') { $f = []; foreach (preg_split('~[\n,،]+~u', (string) $p['folders']) as $n) if (($n = trim(sanitize_text_field($n))) !== '') { $old = array_search($n, self::folders(), true); $f[$old !== false ? $old : 'f' . substr(md5($n), 0, 6)] = mb_substr($n, 0, 40); } if ($f) $g['folders'] = array_slice($f, 0, 12, true); }
        if (isset($p['offer_on'])) $g['offer_on'] = (int) !empty($p['offer_on']);
        if (isset($p['from'], $p['to'])) { $g['from'] = max(0, min(22, (int) $p['from'])); $g['to'] = max($g['from'] + 1, min(24, (int) $p['to'])); }
        self::put(self::CFG, $g); return self::state();
    }
    static function upload(WP_REST_Request $q) {
        $f = $q->get_file_params()['file'] ?? null; $k = (string) $q->get_param('f'); if (!isset(self::folders()[$k])) $k = array_key_first(self::folders());
        if (!$f || !empty($f['error']) || !is_uploaded_file($f['tmp_name'])) return new WP_Error('bad', 'الملف ما وصلش (ممكن يكون أكبر من حد السيرفر)', ['status' => 400]);
        $e = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)); $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::EXT[$e]) || self::EXT[$e] !== $mime) return new WP_Error('bad', 'المسموح: JPG وPNG وWEBP وMP4 وMOV', ['status' => 415]);
        if (filesize($f['tmp_name']) > self::MAX) return new WP_Error('big', 'الملف أكبر من 100 ميجا', ['status' => 413]);
        $L = self::get(self::LIB); $sha = sha1_file($f['tmp_name']); if (in_array('up:' . $sha, array_column($L, 'src'), true)) return new WP_Error('dup', 'الملف ده موجود في المكتبة', ['status' => 409]);
        $b = self::base(); wp_mkdir_p($b['dir']); $id = 'u' . strtolower(wp_generate_password(9, false)); $v = self::is_video($f['name']); $n = $id . '.' . ($v ? $e : 'jpg');
        if ($v) $ok = move_uploaded_file($f['tmp_name'], $b['dir'] . '/' . $n);
        else {   // انستجرام بيقبل JPEG بس
            $tmp = $b['dir'] . '/' . $id . '-t.' . $e; if (!move_uploaded_file($f['tmp_name'], $tmp)) return new WP_Error('io', 'الحفظ فشل', ['status' => 500]);
            $ed = wp_get_image_editor($tmp); $ok = !is_wp_error($ed); if ($ok) { if (method_exists($ed, 'maybe_exif_rotate')) $ed->maybe_exif_rotate(); $ed->resize(1440, 1920, false); $ed->set_quality(90); $ok = !is_wp_error($ed->save($b['dir'] . '/' . $n, 'image/jpeg')); } @unlink($tmp);
        }
        if (!$ok) return new WP_Error('io', 'الحفظ فشل', ['status' => 500]);
        $L[] = ['id' => $id, 'file' => $n, 'f' => $k, 'cap' => '', 'src' => 'up:' . $sha, 'at' => time(), 'used' => []] + ($q->get_param('off') ? ['off' => 1] : []) + (in_array($q->get_param('to'), ['soc', 'wa'], true) ? ['to' => $q->get_param('to')] : []); self::put(self::LIB, $L); return self::state();
    }
    static function item_save(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $L = self::get(self::LIB);
        foreach ($L as &$x) if ($x['id'] === ($p['id'] ?? '')) { if (isset($p['f']) && isset(self::folders()[$p['f']])) $x['f'] = $p['f']; if (isset($p['cap'])) $x['cap'] = mb_substr(sanitize_textarea_field((string) $p['cap']), 0, 1500); if (isset($p['off'])) $x['off'] = (int) !empty($p['off']); if (isset($p['top'])) $x['top'] = (int) !empty($p['top']); if (isset($p['to'])) $x['to'] = in_array($p['to'], ['soc', 'wa'], true) ? $p['to'] : ''; }
        unset($x); self::put(self::LIB, $L); return self::state();
    }
    /** نشر فوري: صورة معينة أو اللي عليها الدور، على حساب واحد بيتحدد بالاسم */
    static function now(WP_REST_Request $q) {
        $p = $q->get_json_params() ?: []; $ch = null; foreach (self::chans() as $c) if ($c['id'] === ($p['ch'] ?? '')) $ch = $c; if (!$ch) return new WP_Error('bad', 'اختار الحساب', ['status' => 400]);
        $it = !empty($p['id']) ? self::item((string) $p['id']) : self::pick($ch, [], $ch['p'] === 'youtube' ? true : null); if (!$it) return new WP_Error('bad', 'المكتبة فاضية', ['status' => 400]);
        self::enqueue($ch, $it); self::drain(); return self::state();
    }
    static function snap_done(WP_REST_Request $q) { $id = (string) (($q->get_json_params() ?: [])['id'] ?? ''); $S = self::get(self::SNAP); foreach ($S as &$x) if ($x['id'] === $id) $x['done'] = 1; unset($x); self::put(self::SNAP, $S); return self::state(); }
}
add_action('rest_api_init', ['MWC_Esoo', 'routes']);
add_action('init', ['MWC_Esoo', 'boot'], 5);
add_action('mwc_tick', ['MWC_Esoo', 'tick'], 20);
add_action('init', function () {
    if (in_array(rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/'), ['/esoo', '/hesab'], true)) { require __DIR__ . '/page-esoo.php'; exit; }
}, 6);
